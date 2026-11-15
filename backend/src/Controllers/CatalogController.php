<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Database;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Settings;

/** Public catalog: courses, services, products and publications. */
final class CatalogController
{
    public function courses(): void
    {
        $page = max(1, Request::queryInt('page', 1));
        $perPage = min(48, max(1, Request::queryInt('per_page', 12)));
        $offset = ($page - 1) * $perPage;

        $where = ['c.is_active = 1'];
        $params = [];

        $search = Request::query('q');
        if ($search !== null && $search !== '') {
            $where[] = '(c.title LIKE ? OR c.description LIKE ? OR c.detailed_description LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        $category = Request::queryInt('category', 0);
        if ($category > 0) {
            $where[] = 'c.category_id = ?';
            $params[] = $category;
        }
        $level = Request::query('level');
        if (in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
            $where[] = 'c.course_level = ?';
            $params[] = $level;
        }
        $mode = Request::query('mode');
        if (in_array($mode, ['online', 'physical', 'hybrid'], true)) {
            $where[] = 'c.delivery_mode = ?';
            $params[] = $mode === 'physical' ? 'in-person' : $mode;
        }
        $featured = Request::query('featured');
        if ($featured === '1') {
            $where[] = 'c.is_featured = 1';
        }
        $maxPrice = Request::queryInt('max_price', 0);
        if ($maxPrice > 0) {
            $where[] = 'c.price <= ?';
            $params[] = $maxPrice;
        }

        $clause = implode(' AND ', $where);
        $total = (int) Database::scalar("SELECT COUNT(*) FROM courses c WHERE $clause", $params);
        $rows = Database::all(
            "SELECT c.*, cat.name AS category_name
             FROM courses c LEFT JOIN categories cat ON cat.id = c.category_id
             WHERE $clause
             ORDER BY c.is_featured DESC, c.title ASC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        Response::json([
            'items' => array_map([self::class, 'courseCard'], $rows),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'pages' => (int) ceil($total / $perPage)],
        ]);
    }

    public function course(array $params): void
    {
        // Public addresses use the course slug (/courses/academic-writing);
        // numeric ids keep working for older links and portal navigation.
        $key = trim((string) ($params['course'] ?? ''));
        if ($key === '') {
            Response::notFound('This course could not be found.');
        }
        $row = Database::one(
            'SELECT c.*, cat.name AS category_name FROM courses c
             LEFT JOIN categories cat ON cat.id = c.category_id
             WHERE (c.slug = ? OR c.id = ?) AND c.is_active = 1 LIMIT 1',
            [$key, ctype_digit($key) ? (int) $key : 0]
        );
        if (!$row) {
            Response::notFound('This course could not be found.');
        }
        $course = self::courseCard($row);
        $course['curriculum'] = $this->publicCurriculum((int) $row['id']);
        $course['enrollment_count'] = (int) Database::scalar(
            'SELECT COUNT(*) FROM enrollments WHERE course_id = ? AND status IN ("active","completed")',
            [(int) $row['id']]
        );

        Response::json($course);
    }

    public function courseCategories(): void
    {
        $rows = Database::all(
            'SELECT c.id, c.name, c.description,
                    (SELECT COUNT(*) FROM courses co WHERE co.category_id = c.id AND co.is_active = 1) AS course_count
             FROM categories c WHERE c.is_active = 1 ORDER BY c.name'
        );
        Response::json(array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => $r['name'],
            'description' => $r['description'],
            'course_count' => (int) $r['course_count'],
        ], $rows));
    }

    public function services(): void
    {
        $where = ['s.is_active = 1'];
        $params = [];
        $search = Request::query('q');
        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(s.name LIKE ? OR s.description LIKE ? OR s.subservice_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $categoryKey = trim((string) Request::query('category', ''));
        if ($categoryKey !== '') {
            $categoryId = ctype_digit($categoryKey)
                ? (int) $categoryKey
                : self::categoryIdForSlug($categoryKey);
            if ($categoryId === null) {
                Response::json([]);
                return;
            }
            $where[] = 's.category_id = ?';
            $params[] = $categoryId;
        }
        $clause = implode(' AND ', $where);
        $rows = Database::all(
            "SELECT s.*, sc.name AS category_name FROM services s
             LEFT JOIN service_categories sc ON sc.id = s.category_id
             WHERE $clause ORDER BY s.category_id, s.name",
            $params
        );
        Response::json(array_map([self::class, 'serviceCard'], $rows));
    }

    public function service(array $params): void
    {
        $key = trim((string) ($params['service'] ?? $params['id'] ?? ''));
        if ($key === '') {
            Response::notFound('This service could not be found.');
        }

        // Public service addresses use readable category/service slugs. Numeric
        // ids remain supported for legacy links and portal navigation.
        $row = null;
        if (ctype_digit($key)) {
            $row = Database::one(
                'SELECT s.*, sc.name AS category_name FROM services s
                 LEFT JOIN service_categories sc ON sc.id = s.category_id
                 WHERE s.id = ? AND s.is_active = 1 LIMIT 1',
                [(int) $key]
            );
        } else {
            $needle = self::serviceSlug($key);
            $categoryKey = strtolower(trim((string) Request::query('category', '')));
            $candidates = Database::all(
                'SELECT s.id, s.category_id, s.name, s.subservice_name, sc.name AS category_name
                 FROM services s LEFT JOIN service_categories sc ON sc.id = s.category_id
                 WHERE s.is_active = 1'
            );
            foreach ($candidates as $candidate) {
                $title = trim((string) (($candidate['subservice_name'] ?? '') ?: $candidate['name']));
                if (self::serviceSlug($title) !== $needle) {
                    continue;
                }
                if ($categoryKey !== '') {
                    $candidateCategory = self::categorySlug((string) ($candidate['category_name'] ?? ''));
                    $matchesCategory = ctype_digit($categoryKey)
                        ? (int) $candidate['category_id'] === (int) $categoryKey
                        : $candidateCategory === $categoryKey;
                    if (!$matchesCategory) {
                        continue;
                    }
                }
                $row = Database::one(
                    'SELECT s.*, sc.name AS category_name FROM services s
                     LEFT JOIN service_categories sc ON sc.id = s.category_id
                     WHERE s.id = ? AND s.is_active = 1 LIMIT 1',
                    [(int) $candidate['id']]
                );
                break;
            }
        }
        if (!$row) {
            Response::notFound('This service could not be found.');
        }
        $service = self::serviceCard($row);
        $service['description'] = (string) ($row['detailed_description'] ?: $row['description']);
        $service['requirements'] = $row['requirements'];
        $service['pricing_unit'] = $row['pricing_unit'];
        $service['pricing_notes'] = $row['pricing_notes'];
        $service['features'] = self::listValue($row['features']);

        Response::json($service);
    }

    public function serviceCategories(): void
    {
        $rows = Database::all(
            'SELECT sc.id, sc.name, sc.description, sc.display_order,
                    (SELECT COUNT(*) FROM services s WHERE s.category_id = sc.id AND s.is_active = 1) AS service_count
             FROM service_categories sc WHERE sc.is_active = 1
             ORDER BY sc.display_order ASC, sc.name ASC'
        );
        Response::json(array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'slug' => self::categorySlug((string) $r['name']),
            'url' => '/services/' . self::categorySlug((string) $r['name']),
            'name' => $r['name'],
            'description' => $r['description'],
            'service_count' => (int) $r['service_count'],
        ], $rows));
    }

    public function products(): void
    {
        $where = ['p.is_active = 1'];
        $params = [];
        $search = Request::query('q');
        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $category = Request::query('category');
        if ($category !== null && $category !== '') {
            $where[] = 'p.category = ?';
            $params[] = $category;
        }
        $clause = implode(' AND ', $where);
        $rows = Database::all("SELECT p.* FROM products p WHERE $clause ORDER BY p.name", $params);
        $categories = Database::all("SELECT DISTINCT category FROM products WHERE is_active = 1 AND category IS NOT NULL AND category <> '' ORDER BY category");

        Response::json([
            'items' => array_map([self::class, 'productCard'], $rows),
            'categories' => array_column($categories, 'category'),
        ]);
    }

    public function product(array $params): void
    {
        $row = Database::one('SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1', [(int) $params['id']]);
        if (!$row) {
            Response::notFound('This product could not be found.');
        }
        Response::json(self::productCard($row));
    }

    public function publications(): void
    {
        $page = max(1, Request::queryInt('page', 1));
        $perPage = min(36, max(1, Request::queryInt('per_page', 9)));
        $offset = ($page - 1) * $perPage;

        $where = ['is_published = 1'];
        $params = [];
        $search = Request::query('q');
        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(title LIKE ? OR excerpt LIKE ? OR content LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $category = Request::query('category');
        if (in_array($category, [
            'news', 'events', 'research', 'blog',
            'trade-briefs', 'research-tips', 'legal-tips', 'articles',
        ], true)) {
            $where[] = 'category = ?';
            $params[] = $category;
        }
        $clause = implode(' AND ', $where);
        $total = (int) Database::scalar("SELECT COUNT(*) FROM publications WHERE $clause", $params);
        $rows = Database::all(
            "SELECT * FROM publications WHERE $clause
             ORDER BY is_featured DESC, created_at DESC LIMIT $perPage OFFSET $offset",
            $params
        );

        Response::json([
            'items' => array_map([self::class, 'publicationCard'], $rows),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'pages' => (int) ceil($total / $perPage)],
        ]);
    }

    public function publication(array $params): void
    {
        $row = Database::one('SELECT * FROM publications WHERE id = ? AND is_published = 1 LIMIT 1', [(int) $params['id']]);
        if (!$row) {
            Response::notFound('This publication could not be found.');
        }
        Database::execute('UPDATE publications SET views_count = views_count + 1 WHERE id = ?', [(int) $row['id']]);

        $publication = self::publicationCard($row);
        $publication['content'] = (string) $row['content'];
        $publication['author'] = $row['author'];
        $publication['views_count'] = (int) $row['views_count'] + 1;
        $publication['attachment_url'] = $row['attachment_path'];

        $related = Database::all(
            'SELECT * FROM publications WHERE is_published = 1 AND category = ? AND id <> ?
             ORDER BY created_at DESC LIMIT 3',
            [$row['category'], (int) $row['id']]
        );
        $publication['related'] = array_map([self::class, 'publicationCard'], $related);

        Response::json($publication);
    }

    // -----------------------------------------------------------------------
    // Presenters
    // -----------------------------------------------------------------------

    /** @param array<string,mixed> $row */
    public static function courseCard(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'slug' => ($row['slug'] ?? '') !== '' ? (string) $row['slug'] : null,
            'url' => '/courses/' . (($row['slug'] ?? '') !== '' ? (string) $row['slug'] : (string) (int) $row['id']),
            'title' => (string) $row['title'],
            'summary' => (string) ($row['description'] ?? ''),
            'description' => (string) (($row['detailed_description'] ?? '') ?: ($row['description'] ?? '')),
            'level' => (string) ($row['course_level'] ?? ''),
            'delivery_mode' => ($row['delivery_mode'] ?? '') === 'in-person' ? 'physical' : (string) ($row['delivery_mode'] ?? ''),
            'price' => (float) ($row['price'] ?? 0),
            'currency' => Settings::get('currency', 'RWF'),
            'image_url' => ($row['image_url'] ?? null) ?: null,
            'duration' => $row['duration'] ?? null,
            'learning_objectives' => self::listValue($row['learning_objectives'] ?? null),
            'prerequisites' => $row['prerequisites'] ?? null,
            'target_audience' => $row['target_audience'] ?? null,
            'is_featured' => (int) ($row['is_featured'] ?? 0) === 1,
            'max_students' => isset($row['max_students']) && $row['max_students'] !== null ? (int) $row['max_students'] : null,
            'category' => [
                'id' => (int) ($row['category_id'] ?? 0),
                'name' => (string) ($row['category_name'] ?? $row['category'] ?? 'General'),
            ],
        ];
    }

    /** @param array<string,mixed> $row */
    public static function serviceCard(array $row): array
    {
        $title = (string) (($row['subservice_name'] ?? '') ?: $row['name']);
        $categoryName = (string) ($row['category_name'] ?? 'Advisory');
        $categorySlug = self::categorySlug($categoryName);
        $serviceSlug = self::serviceSlug($title);

        return [
            'id' => (int) $row['id'],
            'slug' => $serviceSlug,
            'url' => '/services/' . $categorySlug . '/' . $serviceSlug,
            'name' => (string) $row['name'],
            'title' => $title,
            'summary' => (string) ($row['description'] ?? ''),
            'base_price' => isset($row['base_price']) && $row['base_price'] !== null ? (float) $row['base_price'] : null,
            'price_min' => isset($row['price_range_min']) && $row['price_range_min'] !== null ? (float) $row['price_range_min'] : null,
            'price_max' => isset($row['price_range_max']) && $row['price_range_max'] !== null ? (float) $row['price_range_max'] : null,
            'currency' => Settings::get('currency', 'RWF'),
            'duration' => $row['duration'] ?? null,
            'delivery_method' => $row['delivery_method'] ?? null,
            'features' => self::listValue($row['features'] ?? null),
            'category' => [
                'id' => (int) ($row['category_id'] ?? 0),
                'slug' => $categorySlug,
                'name' => $categoryName,
            ],
        ];
    }

    /** @param array<string,mixed> $row */
    public static function productCard(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'description' => (string) ($row['description'] ?? ''),
            'price' => (float) ($row['price'] ?? 0),
            'currency' => Settings::get('currency', 'RWF'),
            'image_url' => ($row['image_url'] ?? null) ?: null,
            'category' => (string) ($row['category'] ?? 'General'),
            'stock_quantity' => (int) ($row['stock_quantity'] ?? 0),
            'in_stock' => (int) ($row['stock_quantity'] ?? 0) > 0,
        ];
    }

    /** @param array<string,mixed> $row */
    public static function publicationCard(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'kind' => (string) ($row['category'] ?? ''),
            'excerpt' => (string) ($row['excerpt'] ?? ''),
            'image_url' => ($row['featured_image'] ?? null) ?: null,
            'author' => $row['author'] ?? null,
            'published_at' => (string) ($row['created_at'] ?? ''),
            'views_count' => (int) ($row['views_count'] ?? 0),
        ];
    }

    /** Compact, stable category slug: "Editorial Services" -> editorialservices. */
    public static function categorySlug(string $name): string
    {
        $slug = preg_replace('/[^a-z0-9]+/', '', strtolower(trim($name))) ?? '';
        return $slug !== '' ? $slug : 'services';
    }

    /** Readable service slug: "Technical & Scientific Editing" -> technical-and-scientific-editing. */
    public static function serviceSlug(string $title): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/&/', ' and ', $slug) ?? $slug;
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug !== '' ? $slug : 'service';
    }

    private static function categoryIdForSlug(string $slug): ?int
    {
        $slug = strtolower(trim($slug));
        $rows = Database::all('SELECT id, name FROM service_categories WHERE is_active = 1');
        foreach ($rows as $row) {
            if (self::categorySlug((string) $row['name']) === $slug) {
                return (int) $row['id'];
            }
        }
        return null;
    }

    /** Split a JSON array or newline list stored in a longtext column. @return list<string> */
    public static function listValue(mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $decoded)));
        }
        $lines = preg_split('/\r\n|\r|\n/', $value) ?: [];
        return array_values(array_filter(array_map(static fn (string $v): string => trim(preg_replace('/^[-*•]\s*/', '', $v) ?? $v), $lines)));
    }

    /**
     * Public course outline. Content bodies are excluded.
     * @return list<array<string,mixed>>
     */
    private function publicCurriculum(int $courseId): array
    {
        $chapters = Database::all(
            'SELECT id, chapter_number, title, description, display_order, lesson_count
             FROM course_chapters WHERE course_id = ? AND is_active = 1
             ORDER BY display_order ASC, chapter_number ASC',
            [$courseId]
        );

        if ($chapters === []) {
            // Fallback to the legacy chapters/lessons pair used by older imports.
            $legacy = Database::all(
                'SELECT id, title, description, display_order FROM chapters
                 WHERE course_id = ? AND is_active = 1 ORDER BY display_order, id',
                [$courseId]
            );
            return array_map(static fn (array $chapter): array => [
                'id' => (int) $chapter['id'],
                'number' => null,
                'title' => (string) $chapter['title'],
                'summary' => (string) ($chapter['description'] ?? ''),
                'lessons' => array_map(static fn (array $lesson): array => [
                    'id' => (int) $lesson['id'],
                    'title' => (string) $lesson['title'],
                    'duration' => $lesson['duration'] !== null ? (int) $lesson['duration'] : null,
                    'is_free' => (bool) $lesson['is_free'],
                ], Database::all(
                    'SELECT id, title, duration, is_free FROM lessons WHERE chapter_id = ? AND is_active = 1 ORDER BY display_order, id',
                    [(int) $chapter['id']]
                )),
            ], $legacy);
        }

        return array_map(function (array $chapter) use ($courseId): array {
            $lessons = Database::all(
                'SELECT id, title, duration, video_url FROM course_lessons
                 WHERE chapter_id = ? ORDER BY id',
                [(int) $chapter['id']]
            );
            $subheaders = Database::all(
                'SELECT id, subheader_number, title FROM course_subheaders
                 WHERE chapter_id = ? AND is_active = 1 ORDER BY display_order, id',
                [(int) $chapter['id']]
            );
            return [
                'id' => (int) $chapter['id'],
                'number' => $chapter['chapter_number'] !== null ? (int) $chapter['chapter_number'] : null,
                'title' => (string) $chapter['title'],
                'summary' => (string) ($chapter['description'] ?? ''),
                'lessons' => array_map(static fn (array $lesson): array => [
                    'id' => (int) $lesson['id'],
                    'title' => (string) $lesson['title'],
                    'duration' => $lesson['duration'] !== null ? (int) $lesson['duration'] : null,
                    'has_video' => !empty($lesson['video_url']),
                ], $lessons),
                'subheaders' => array_map(static fn (array $sub): array => [
                    'id' => (int) $sub['id'],
                    'number' => $sub['subheader_number'] !== null ? (int) $sub['subheader_number'] : null,
                    'title' => (string) $sub['title'],
                ], $subheaders),
            ];
        }, $chapters);
    }
}
