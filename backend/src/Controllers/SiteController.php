<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\RateLimiter;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Settings;
use Gira\Core\Validator;

final class SiteController
{
    /** Everything the public shell needs in one request. */
    public function bootstrap(): void
    {
        $settings = Settings::publicPayload();

        $banners = Database::all(
            'SELECT id, title, subtitle, image_path, link_url
             FROM advertisement_banners WHERE is_active = 1
             ORDER BY display_order ASC, id DESC LIMIT 6'
        );

        // Hero videos are optional content. A legacy install may not have the
        // table yet, so a missing table must not take the whole public site down.
        $videos = [];
        try {
            $videos = Database::all(
                'SELECT id, title, youtube_url, description
                 FROM hero_videos WHERE is_active = 1
                 ORDER BY display_order ASC, id DESC LIMIT 6'
            );
        } catch (\Throwable $e) {
            error_log('Hero videos unavailable: ' . $e->getMessage());
        }

        $team = Database::all(
            'SELECT id, name, position, bio, image_url, linkedin_url, email
             FROM team_members WHERE is_active = 1
             ORDER BY display_order ASC, id ASC LIMIT 24'
        );

        $focusAreas = Database::all(
            'SELECT sc.id, sc.name, sc.description,
                    (SELECT COUNT(*) FROM services s WHERE s.category_id = sc.id AND s.is_active = 1) AS service_count
             FROM service_categories sc
             WHERE sc.is_active = 1
             ORDER BY sc.display_order ASC, sc.name ASC LIMIT 12'
        );
        $focusAreas = array_map(
            static fn (array $area): array => $area + ['slug' => CatalogController::categorySlug((string) $area['name'])],
            $focusAreas
        );

        $featuredCourses = Database::all(
            "SELECT c.id, c.slug, c.title, c.description, c.price, c.image_url, c.course_level, c.delivery_mode,
                    cat.name AS category_name
             FROM courses c LEFT JOIN categories cat ON cat.id = c.category_id
             WHERE c.is_active = 1
             ORDER BY c.is_featured DESC, c.created_at DESC LIMIT 3"
        );

        $latestPublications = Database::all(
            "SELECT id, title, excerpt, category, featured_image, author, created_at
             FROM publications WHERE is_published = 1
             ORDER BY is_featured DESC, created_at DESC LIMIT 3"
        );

        $stats = [
            'students' => (int) Database::scalar("SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = 1"),
            'courses' => (int) Database::scalar('SELECT COUNT(*) FROM courses WHERE is_active = 1'),
            'services' => (int) Database::scalar('SELECT COUNT(*) FROM services WHERE is_active = 1'),
            'publications' => (int) Database::scalar('SELECT COUNT(*) FROM publications WHERE is_published = 1'),
            'enrollments' => (int) Database::scalar('SELECT COUNT(*) FROM enrollments'),
            'countries' => 0,
        ];

        Response::json([
            'settings' => $settings,
            'banners' => $banners,
            'videos' => $videos,
            'team' => $team,
            'focus_areas' => $focusAreas,
            'featured_courses' => array_map([CatalogController::class, 'courseCard'], $featuredCourses),
            'latest_publications' => array_map([CatalogController::class, 'publicationCard'], $latestPublications),
            'stats' => $stats,
            'payment_methods' => $this->activePaymentMethods(),
        ]);
    }

    public function contact(): void
    {
        RateLimiter::throttle('contact', 5);
        $data = Request::body();
        $errors = Validator::check($data, [
            'name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|min:3|max:500',
            'message' => 'required|min:10|max:5000',
        ]);
        Validator::abortIfInvalid($errors);

        $id = Database::insert('contact_messages', [
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'subject' => trim((string) $data['subject']),
            'message' => trim((string) $data['message']),
            'status' => 'unread',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Notify::staff(
            'New contact message',
            trim((string) $data['name']) . ' sent a message: ' . trim((string) $data['subject']),
            'contact_message',
            '/admin/messages'
        );

        Response::json(['id' => $id, 'message' => 'Thank you. Your message has reached the institute.'], 201);
    }

    public function support(): void
    {
        RateLimiter::throttle('support', 5);
        $data = Request::body();
        $errors = Validator::check($data, [
            'name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|min:3|max:255',
            'message' => 'required|min:10|max:5000',
            'category' => 'in:general,technical,billing,course,account',
        ]);
        Validator::abortIfInvalid($errors);

        $user = \Gira\Core\Auth::user();
        $id = Database::insert('support_tickets', [
            'user_id' => $user['id'] ?? null,
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'subject' => trim((string) $data['subject']),
            'category' => (string) ($data['category'] ?? 'general'),
            'message' => trim((string) $data['message']),
            'status' => 'open',
            'priority' => $data['category'] === 'technical' ? 'high' : 'normal',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        Notify::staff('New support ticket', 'Ticket #' . $id . ': ' . trim((string) $data['subject']), 'support_ticket', '/admin/messages');

        Response::json([
            'id' => $id,
            'reference' => 'SUP-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
            'message' => 'Your support request has been logged. Our team will respond by email.',
        ], 201);
    }

    public function pageView(): void
    {
        if (Settings::get('analytics_enabled', '1') !== '1') {
            Response::json(['tracked' => false]);
        }
        RateLimiter::throttle('analytics', 90);
        $data = Request::body();
        // Analytics paths are displayed to staff. Keep them to a same-site path
        // and strip control characters so the field cannot be abused as a
        // free-text payload.
        $path = trim((string) ($data['path'] ?? '/'));
        $path = mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $path), 0, 500);
        if ($path === '' || $path[0] !== '/') {
            $path = '/';
        }
        $event = (string) ($data['event'] ?? 'page_view');
        if (!in_array($event, ['page_view', 'search', 'course_view', 'product_view', 'service_view'], true)) {
            $event = 'page_view';
        }
        $sessionId = session_id() ?: null;

        try {
            Database::insert('site_analytics', [
                'session_id' => $sessionId,
                'ip_address' => Request::ip(),
                'event_type' => $event,
                'page_url' => $path,
                'search_query' => isset($data['query']) ? mb_substr((string) $data['query'], 0, 255) : null,
                'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('Analytics write failed: ' . $e->getMessage());
        }
        Response::json(['tracked' => true]);
    }

    public function search(): void
    {
        RateLimiter::throttle('search', 40);
        $query = mb_substr(trim((string) Request::query('q', '')), 0, 100);
        if (mb_strlen($query) < 2) {
            Response::json(['query' => $query, 'results' => [], 'groups' => []]);
        }
        $like = '%' . $query . '%';

        $courses = Database::all(
            'SELECT id, slug, title, description, image_url, price FROM courses
             WHERE is_active = 1 AND (title LIKE ? OR description LIKE ? OR detailed_description LIKE ?)
             ORDER BY title LIMIT 8',
            [$like, $like, $like]
        );
        $services = Database::all(
            'SELECT id, name, description FROM services
             WHERE is_active = 1 AND (name LIKE ? OR description LIKE ? OR subservice_name LIKE ?)
             ORDER BY name LIMIT 8',
            [$like, $like, $like]
        );
        $products = Database::all(
            'SELECT id, name, description, image_url, price FROM products
             WHERE is_active = 1 AND (name LIKE ? OR description LIKE ? OR category LIKE ?)
             ORDER BY name LIMIT 8',
            [$like, $like, $like]
        );
        $publications = Database::all(
            'SELECT id, title, excerpt, featured_image, category, created_at FROM publications
             WHERE is_published = 1 AND (title LIKE ? OR excerpt LIKE ? OR content LIKE ?)
             ORDER BY created_at DESC LIMIT 8',
            [$like, $like, $like]
        );

        $results = [];
        foreach ($courses as $row) {
            $results[] = ['type' => 'course', 'id' => (int) $row['id'], 'title' => $row['title'], 'subtitle' => mb_substr((string) $row['description'], 0, 120), 'href' => '/courses/' . (($row['slug'] ?? '') !== '' ? $row['slug'] : $row['id']), 'image' => $row['image_url']];
        }
        foreach ($services as $row) {
            $results[] = ['type' => 'service', 'id' => (int) $row['id'], 'title' => $row['name'], 'subtitle' => mb_substr((string) $row['description'], 0, 120), 'href' => '/services/detail/' . $row['id'], 'image' => null];
        }
        foreach ($products as $row) {
            $results[] = ['type' => 'product', 'id' => (int) $row['id'], 'title' => $row['name'], 'subtitle' => mb_substr((string) $row['description'], 0, 120), 'href' => '/products', 'image' => $row['image_url']];
        }
        foreach ($publications as $row) {
            $results[] = ['type' => 'publication', 'id' => (int) $row['id'], 'title' => $row['title'], 'subtitle' => mb_substr((string) $row['excerpt'], 0, 120), 'href' => '/publications/' . $row['id'], 'image' => $row['featured_image']];
        }

        Response::json([
            'query' => $query,
            'results' => $results,
            'groups' => [
                'courses' => array_map([CatalogController::class, 'courseCard'], $courses),
                'services' => array_map([CatalogController::class, 'serviceCard'], $services),
                'products' => array_map([CatalogController::class, 'productCard'], $products),
                'publications' => array_map([CatalogController::class, 'publicationCard'], $publications),
            ],
        ]);
    }

    public function paymentMethods(): void
    {
        Response::json(['payment_methods' => $this->activePaymentMethods()]);
    }

    public function verifyCertificate(array $params): void
    {
        // Verification is intentionally public, but throttled to make
        // certificate-number enumeration impractical.
        RateLimiter::throttle('certificate_verify', 20);
        $number = mb_substr(trim((string) $params['number']), 0, 100);
        $row = Database::one(
            'SELECT cert.certificate_number, cert.issue_date, cert.completion_date,
                    u.full_name AS holder_name, c.title AS course_title, c.duration
             FROM certificates cert
             JOIN users u ON u.id = cert.user_id
             JOIN courses c ON c.id = cert.course_id
             WHERE cert.certificate_number = ? LIMIT 1',
            [$number]
        );

        if (!$row) {
            Response::error('No certificate matches this verification number.', 404);
        }
        Response::json([
            'valid' => true,
            'certificate_number' => $row['certificate_number'],
            'holder' => $row['holder_name'],
            'course' => $row['course_title'],
            'issued_at' => $row['issue_date'],
            'completion_date' => $row['completion_date'],
            'duration' => $row['duration'],
            'institution' => Settings::get('institution_full_name', 'Global Institute of Research & Advisory'),
        ]);
    }

    /** @return list<array<string,mixed>> */
    private function activePaymentMethods(): array
    {
        $rows = Database::all(
            'SELECT name, description, is_online, config FROM payment_methods
             WHERE is_active = 1 ORDER BY is_online DESC, id ASC'
        );
        $unique = [];
        foreach ($rows as $row) {
            $key = (string) $row['name'];
            if (isset($unique[$key])) {
                continue;
            }
            $network = null;
            if (!empty($row['config']) && is_string($row['config'])) {
                $decoded = json_decode($row['config'], true);
                if (is_array($decoded) && isset($decoded['networks']) && is_array($decoded['networks'])) {
                    $network = implode(', ', array_map('strval', $decoded['networks']));
                } elseif (is_array($decoded) && isset($decoded['banks']) && is_array($decoded['banks'])) {
                    $network = implode(', ', array_map('strval', $decoded['banks']));
                }
            }
            $unique[$key] = [
                'name' => $key,
                'label' => $this->paymentLabel($key),
                'description' => $row['description'],
                'networks' => $network,
                'is_online' => (bool) $row['is_online'],
            ];
        }
        return array_values($unique);
    }

    private function paymentLabel(string $name): string
    {
        return match ($name) {
            'mobile_money' => 'Mobile Money',
            'bank_transfer' => 'Bank Transfer',
            'stripe', 'flutterwave_card' => 'Card payment',
            default => ucfirst(str_replace('_', ' ', $name)),
        };
    }
}
