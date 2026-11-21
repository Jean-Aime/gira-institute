<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Audit;
use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Upload;
use Gira\Core\ValidationException;
use Gira\Services\Mailer;

/**
 * Whitelisted content administration for the editorial modules.
 *
 * A single controller backs the repetitive CRUD surfaces (categories, services,
 * products, publications, banners, team, videos, payment methods, Zoom classes,
 * resources, courses). Every resource declares its table, permission, fields and
 * searchable columns; nothing outside these definitions can be read or written.
 * Operational workflows (orders, enrollments, payments) have dedicated
 * controllers instead.
 */
final class ContentAdminController
{
    /**
     * @var array<string,array{
     *   table:string, permission:string, label:string, order:string,
     *   search:list<string>, fields:array<string,array{type:string,required?:bool,options?:list<string>}>,
     *   list_columns?:string
     * }>
     */
    private const RESOURCES = [
        'courses' => [
            'table' => 'courses',
            'permission' => 'manage_courses',
            'label' => 'Courses',
            'order' => 'is_active DESC, title ASC',
            'search' => ['title', 'description'],
            'fields' => [
                'title' => ['type' => 'text', 'required' => true],
                'description' => ['type' => 'textarea'],
                'detailed_description' => ['type' => 'textarea'],
                'category_id' => ['type' => 'int'],
                'price' => ['type' => 'decimal'],
                'duration' => ['type' => 'text'],
                'image_url' => ['type' => 'text'],
                'learning_objectives' => ['type' => 'textarea'],
                'prerequisites' => ['type' => 'textarea'],
                'target_audience' => ['type' => 'text'],
                'delivery_mode' => ['type' => 'select', 'options' => ['online', 'in-person', 'hybrid']],
                'course_level' => ['type' => 'select', 'options' => ['beginner', 'intermediate', 'advanced']],
                'max_students' => ['type' => 'int'],
                'is_active' => ['type' => 'bool'],
                'is_featured' => ['type' => 'bool'],
            ],
        ],
        'categories' => [
            'table' => 'categories',
            'permission' => 'manage_categories',
            'label' => 'Course categories',
            'order' => 'name ASC',
            'search' => ['name'],
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'description' => ['type' => 'textarea'],
                'is_active' => ['type' => 'bool'],
            ],
        ],
        'service-categories' => [
            'table' => 'service_categories',
            'permission' => 'manage_categories',
            'label' => 'Service categories',
            'order' => 'display_order ASC, name ASC',
            'search' => ['name'],
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'description' => ['type' => 'textarea'],
                'display_order' => ['type' => 'int'],
                'is_active' => ['type' => 'bool'],
            ],
        ],
        'services' => [
            'table' => 'services',
            'permission' => 'manage_services',
            'label' => 'Advisory services',
            'order' => 'name ASC',
            'search' => ['name', 'description', 'subservice_name'],
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'subservice_name' => ['type' => 'text'],
                'description' => ['type' => 'textarea'],
                'detailed_description' => ['type' => 'textarea'],
                'category_id' => ['type' => 'int'],
                'base_price' => ['type' => 'decimal'],
                'price_range_min' => ['type' => 'decimal'],
                'price_range_max' => ['type' => 'decimal'],
                'pricing_unit' => ['type' => 'select', 'options' => ['project', 'hour', 'session', 'document', 'course', 'month', 'day']],
                'pricing_notes' => ['type' => 'textarea'],
                'duration' => ['type' => 'text'],
                'features' => ['type' => 'textarea'],
                'requirements' => ['type' => 'textarea'],
                'delivery_method' => ['type' => 'select', 'options' => ['online', 'in-person', 'hybrid']],
                'is_active' => ['type' => 'bool'],
            ],
        ],
        'products' => [
            'table' => 'products',
            'permission' => 'manage_products',
            'label' => 'Products',
            'order' => 'name ASC',
            'search' => ['name', 'category'],
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'description' => ['type' => 'textarea'],
                'price' => ['type' => 'decimal', 'required' => true],
                'image_url' => ['type' => 'text'],
                'category' => ['type' => 'text'],
                'stock_quantity' => ['type' => 'int'],
                'is_active' => ['type' => 'bool'],
            ],
        ],
        'publications' => [
            'table' => 'publications',
            'permission' => 'manage_publications',
            'label' => 'Publications',
            'order' => 'created_at DESC',
            'search' => ['title', 'excerpt'],
            'fields' => [
                'title' => ['type' => 'text', 'required' => true],
                'content' => ['type' => 'textarea', 'required' => true],
                'excerpt' => ['type' => 'textarea'],
                'featured_image' => ['type' => 'text'],
                'category' => ['type' => 'select', 'options' => [
                    'trade-briefs', 'research-tips', 'legal-tips', 'articles', 'blog',
                    'news', 'events', 'research',
                ]],
                'author' => ['type' => 'text'],
                'is_published' => ['type' => 'bool'],
                'is_featured' => ['type' => 'bool'],
            ],
        ],
        'banners' => [
            'table' => 'advertisement_banners',
            'permission' => 'manage_banners',
            'label' => 'Banners',
            'order' => 'display_order ASC, id DESC',
            'search' => ['title', 'subtitle'],
            'fields' => [
                'title' => ['type' => 'text', 'required' => true],
                'subtitle' => ['type' => 'text'],
                'image_path' => ['type' => 'text'],
                'link_url' => ['type' => 'text'],
                'is_active' => ['type' => 'bool'],
                'display_order' => ['type' => 'int'],
            ],
        ],
        'team' => [
            'table' => 'team_members',
            'permission' => 'manage_team',
            'label' => 'Team members',
            'order' => 'display_order ASC, name ASC',
            'search' => ['name', 'position'],
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'position' => ['type' => 'text', 'required' => true],
                'bio' => ['type' => 'textarea'],
                'image_url' => ['type' => 'text'],
                'linkedin_url' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'is_active' => ['type' => 'bool'],
                'display_order' => ['type' => 'int'],
            ],
        ],
        'videos' => [
            'table' => 'hero_videos',
            'permission' => 'manage_videos',
            'label' => 'Hero videos',
            'order' => 'display_order ASC, id DESC',
            'search' => ['title'],
            'fields' => [
                'title' => ['type' => 'text', 'required' => true],
                'youtube_url' => ['type' => 'text', 'required' => true],
                'description' => ['type' => 'textarea'],
                'is_active' => ['type' => 'bool'],
                'display_order' => ['type' => 'int'],
            ],
        ],
        'payment-methods' => [
            'table' => 'payment_methods',
            'permission' => 'manage_settings',
            'label' => 'Payment methods',
            'order' => 'id ASC',
            'search' => ['name', 'description'],
            'fields' => [
                'name' => ['type' => 'select', 'required' => true, 'options' => ['mobile_money', 'bank_transfer']],
                'gateway_name' => ['type' => 'text'],
                'description' => ['type' => 'text'],
                'is_active' => ['type' => 'bool'],
                'is_online' => ['type' => 'bool'],
            ],
        ],
        'zoom' => [
            'table' => 'zoom_classes',
            'permission' => 'manage_zoom',
            'label' => 'Zoom classes',
            'order' => 'scheduled_datetime DESC',
            'search' => ['title'],
            'fields' => [
                'course_id' => ['type' => 'int', 'required' => true],
                'title' => ['type' => 'text', 'required' => true],
                'description' => ['type' => 'textarea'],
                'zoom_link' => ['type' => 'text', 'required' => true],
                'scheduled_datetime' => ['type' => 'datetime', 'required' => true],
                'duration_minutes' => ['type' => 'int'],
                'is_active' => ['type' => 'bool'],
            ],
        ],
    ];

    public function index(array $params): void
    {
        $resource = $this->definition($params['resource']);
        Auth::requirePermission($resource['permission']);

        if ($params['resource'] === 'resources') {
            $this->listResources();
            return;
        }

        $table = $resource['table'];
        $q = Request::query('q');
        $where = '';
        $bindings = [];
        if ($q !== null && $q !== '' && $resource['search'] !== []) {
            $parts = [];
            foreach ($resource['search'] as $column) {
                $parts[] = "`$column` LIKE ?";
                $bindings[] = '%' . $q . '%';
            }
            $where = 'WHERE ' . implode(' OR ', $parts);
        }
        $rows = Database::all("SELECT * FROM `$table` $where ORDER BY {$resource['order']} LIMIT 500", $bindings);

        if ($params['resource'] === 'zoom') {
            foreach ($rows as &$row) {
                $row['course_title'] = Database::scalar('SELECT title FROM courses WHERE id = ?', [(int) $row['course_id']]);
                $row['invited'] = (int) Database::scalar('SELECT COUNT(*) FROM zoom_class_students WHERE class_id = ?', [(int) $row['id']]);
            }
            unset($row);
        }

        Response::json([
            'items' => $rows,
            'resource' => $params['resource'],
            'label' => $resource['label'],
            'fields' => $resource['fields'],
        ]);
    }

    public function show(array $params): void
    {
        $resource = $this->definition($params['resource']);
        Auth::requirePermission($resource['permission']);
        $row = Database::one('SELECT * FROM `' . $resource['table'] . '` WHERE id = ?', [(int) $params['id']]);
        if (!$row) {
            Response::notFound($resource['label'] . ' record not found.');
        }
        Response::json($row);
    }

    public function store(array $params): void
    {
        $resource = $this->definition($params['resource']);
        $admin = Auth::requirePermission($resource['permission']);

        if ($params['resource'] === 'resources') {
            $this->storeResource($admin);
            return;
        }

        if ($params['resource'] === 'banners') {
            $bannerCount = (int) Database::scalar('SELECT COUNT(*) FROM advertisement_banners');
            if ($bannerCount >= 2) {
                Response::error('Only two homepage banners are allowed. Replace or delete an existing banner before adding another.', 422);
            }
        }

        $data = $this->payload($resource, true);
        if ($resource['table'] === 'courses' && !isset($data['slug'])) {
            $data['slug'] = $this->courseSlug((string) ($data['title'] ?? ''));
        }
        $id = Database::insert($resource['table'], $data);
        Audit::log($admin['id'], 'content.created', $resource['table'], $id, ['fields' => array_keys($data)]);
        $this->afterWrite($params['resource'], $id, $data);

        Response::json(['id' => $id, 'record' => Database::one('SELECT * FROM `' . $resource['table'] . '` WHERE id = ?', [$id])], 201);
    }

    public function update(array $params): void
    {
        $resource = $this->definition($params['resource']);
        $admin = Auth::requirePermission($resource['permission']);
        $existing = Database::one('SELECT * FROM `' . $resource['table'] . '` WHERE id = ?', [(int) $params['id']]);
        if (!$existing) {
            Response::notFound($resource['label'] . ' record not found.');
        }

        if ($params['resource'] === 'resources') {
            $updates = [];
            foreach (['title', 'description', 'external_link', 'video_url'] as $field) {
                if (array_key_exists($field, Request::body())) {
                    $updates[$field] = trim((string) Request::input($field, ''));
                }
            }
            if (array_key_exists('is_read', Request::body())) {
                $updates['is_read'] = filter_var(Request::input('is_read'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            }
            if ($updates === []) {
                Response::error('No supported fields were supplied.', 422);
            }
            Database::update('shared_resources', $updates, 'id = ?', [(int) $params['id']]);
            Response::json(['updated' => true]);
        }

        $data = $this->payload($resource, false);
        if ($data === []) {
            Response::error('No supported fields were supplied.', 422);
        }
        if ($resource['table'] === 'courses' && isset($data['title'])) {
            $data['slug'] = $this->courseSlug((string) $data['title'], (int) $params['id']);
        }
        Database::update($resource['table'], $data, 'id = ?', [(int) $params['id']]);
        Audit::log($admin['id'], 'content.updated', $resource['table'], (int) $params['id'], ['fields' => array_keys($data)]);
        $this->afterWrite($params['resource'], (int) $params['id'], $data, $existing);

        Response::json(['record' => Database::one('SELECT * FROM `' . $resource['table'] . '` WHERE id = ?', [(int) $params['id']])]);
    }

    public function destroy(array $params): void
    {
        $resource = $this->definition($params['resource']);
        $admin = Auth::requirePermission($resource['permission']);
        $id = (int) $params['id'];
        $existing = Database::one('SELECT * FROM `' . $resource['table'] . '` WHERE id = ?', [$id]);
        if (!$existing) {
            Response::notFound($resource['label'] . ' record not found.');
        }

        if ($params['resource'] === 'resources') {
            Database::execute('DELETE FROM shared_resources WHERE id = ?', [$id]);
            Audit::log($admin['id'], 'content.deleted', 'shared_resources', $id);
            Response::json(['deleted' => true]);
        }

        // Preserve operational history: records with downstream references are
        // archived (is_active = 0) rather than deleted.
        $archive = match ($params['resource']) {
            'courses' => (bool) Database::scalar('SELECT id FROM enrollments WHERE course_id = ? LIMIT 1', [$id]),
            'services' => (bool) Database::scalar('SELECT id FROM service_requests WHERE service_id = ? LIMIT 1', [$id]),
            'products' => (bool) Database::scalar('SELECT id FROM order_items WHERE product_id = ? LIMIT 1', [$id]),
            default => false,
        };
        if ($params['resource'] === 'categories') {
            $inUse = (int) Database::scalar('SELECT COUNT(*) FROM courses WHERE category_id = ?', [$id])
                + (int) Database::scalar('SELECT COUNT(*) FROM services WHERE category_id = ?', [$id]);
            if ($inUse > 0) {
                Response::error('This category is still used by courses or services. Reassign them first.', 409);
            }
        }

        if ($archive) {
            Database::update($resource['table'], ['is_active' => 0], 'id = ?', [$id]);
            Audit::log($admin['id'], 'content.archived', $resource['table'], $id);
            Response::json(['archived' => true, 'message' => 'This record has related history, so it was deactivated instead of deleted.']);
        }

        Database::execute('DELETE FROM `' . $resource['table'] . '` WHERE id = ?', [$id]);
        Audit::log($admin['id'], 'content.deleted', $resource['table'], $id);
        Response::json(['deleted' => true]);
    }

    // -----------------------------------------------------------------------

    /** @return array<string,mixed> */
    /** URL-safe, unique course slug used by the public /courses/{slug} address. */
    private function courseSlug(string $title, int $ignoreId = 0): string
    {
        $base = trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $title) ?? ''), '-');
        if ($base === '') {
            $base = 'course';
        }
        $slug = $base;
        $suffix = 2;
        while (Database::scalar('SELECT id FROM courses WHERE slug = ? AND id <> ? LIMIT 1', [$slug, $ignoreId])) {
            $slug = $base . '-' . $suffix++;
        }
        return $slug;
    }

    private function definition(string $name): array
    {
        if ($name === 'resources') {
            Auth::requirePermission('manage_resources');
            return [
                'table' => 'shared_resources',
                'permission' => 'manage_resources',
                'label' => 'Student resources',
                'order' => 'created_at DESC',
                'search' => ['title'],
                'fields' => [],
            ];
        }
        if (!isset(self::RESOURCES[$name])) {
            Response::notFound('Unknown administration resource.');
        }
        return self::RESOURCES[$name];
    }

    /** @param array<string,mixed> $resource @return array<string,mixed> */
    private function payload(array $resource, bool $creating): array
    {
        $body = Request::body();
        $data = [];
        $errors = [];

        foreach ($resource['fields'] as $field => $definition) {
            $present = array_key_exists($field, $body);
            if (!$present && !($creating && !empty($definition['required']))) {
                continue;
            }
            if ($creating && !empty($definition['required'])) {
                $raw = $body[$field] ?? null;
                if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                    continue;
                }
            }
            if (!$present) {
                continue;
            }

            $value = $body[$field];
            $data[$field] = match ($definition['type']) {
                'int' => $value === '' || $value === null ? null : (int) $value,
                'decimal' => $value === '' || $value === null ? null : round((float) $value, 2),
                'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'datetime' => $value === '' ? null : date('Y-m-d H:i:s', strtotime((string) $value)),
                'select' => (string) $value,
                default => is_scalar($value) ? (string) $value : null,
            };

            if ($definition['type'] === 'select' && !in_array((string) $value, $definition['options'] ?? [], true)) {
                $errors[$field] = 'Unsupported value for ' . str_replace('_', ' ', $field) . '.';
            }
        }

        if ($errors !== []) {
            Response::error('Please correct the highlighted fields.', 422, $errors);
        }

        // New courses/banners need sensible defaults for NOT NULL columns.
        if ($creating && $resource['table'] === 'courses') {
            $data += ['description' => '', 'price' => 0, 'is_active' => 1];
        }
        if ($creating && $resource['table'] === 'products') {
            $data += ['stock_quantity' => 0, 'is_active' => 1];
        }
        if ($creating && in_array($resource['table'], ['advertisement_banners', 'team_members', 'services', 'publications'], true)) {
            $data['is_active'] = $data['is_active'] ?? 1;
        }
        if ($creating && $resource['table'] === 'publications') {
            $data['is_published'] = $data['is_published'] ?? 0;
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        if ($resource['table'] === 'courses' || $resource['table'] === 'products' || $resource['table'] === 'services') {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        if ($creating && $resource['table'] === 'courses') {
            $data['created_at'] = date('Y-m-d H:i:s');
        }

        return $data;
    }

    /** @param array<string,mixed> $data */
    private function afterWrite(string $resource, int $id, array $data, ?array $existing = null): void
    {
        if ($resource !== 'zoom' || !isset($data['course_id'])) {
            return;
        }
        $class = Database::one('SELECT * FROM zoom_classes WHERE id = ?', [$id]);
        if (!$class || (int) $class['is_active'] !== 1) {
            return;
        }
        $scheduleChanged = $existing === null
            || (int) ($existing['course_id'] ?? 0) !== (int) $class['course_id']
            || (int) ($existing['is_active'] ?? 0) !== (int) $class['is_active']
            || (string) ($existing['zoom_link'] ?? '') !== (string) $class['zoom_link']
            || (string) ($existing['scheduled_datetime'] ?? '') !== (string) $class['scheduled_datetime']
            || (string) ($existing['title'] ?? '') !== (string) $class['title']
            || (string) ($existing['description'] ?? '') !== (string) $class['description']
            || (int) ($existing['duration_minutes'] ?? 0) !== (int) $class['duration_minutes'];
        if (!$scheduleChanged) {
            return;
        }

        $students = Database::all(
            "SELECT u.id AS user_id, u.email FROM enrollments e
             JOIN users u ON u.id = e.user_id
             WHERE e.course_id = ? AND e.access_granted = 1 AND u.is_active = 1 AND u.email <> ''",
            [(int) $data['course_id']]
        );
        $emailConfigured = Mailer::isConfigured();
        if (!$emailConfigured && $students !== []) {
            error_log('Zoom invitation emails were not sent because SMTP is not configured.');
        }
        foreach ($students as $student) {
            $exists = Database::scalar('SELECT id FROM zoom_class_students WHERE class_id = ? AND student_id = ?', [$id, (int) $student['user_id']]);
            if (!$exists) {
                Database::insert('zoom_class_students', [
                    'class_id' => $id,
                    'student_id' => (int) $student['user_id'],
                    'status' => 'invited',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $title = (string) $class['title'];
            $scheduled = (string) $class['scheduled_datetime'];
            $link = (string) $class['zoom_link'];
            Notify::user(
                (int) $student['user_id'],
                'Live class invitation: ' . $title,
                'Scheduled for ' . $scheduled . '. Join: ' . $link,
                'zoom',
                '/zoom-classes',
                $id,
                'zoom_class'
            );
            if ($emailConfigured) {
                try {
                    $duration = (int) $class['duration_minutes'];
                    $durationLine = $duration > 0 ? "Duration: $duration minutes\n" : '';
                    Mailer::sendMessage(
                        (string) $student['email'],
                        'Live class invitation: ' . $title,
                        "Hello,\n\nYou are invited to a live class.\n\nClass: $title\nScheduled: $scheduled\n"
                            . $durationLine . "\nJoin the Zoom class:\n$link\n"
                    );
                } catch (\Throwable $e) {
                    error_log('Zoom invitation email failed: ' . $e->getMessage());
                }
            }
        }
    }

    private function listResources(): void
    {
        $rows = Database::all(
            'SELECT sr.*, u.full_name AS student_name, u.email AS student_email, up.id AS file_id, up.original_name
             FROM shared_resources sr
             LEFT JOIN users u ON u.id = sr.student_id
             LEFT JOIN uploaded_files up ON up.disk_path = sr.file_path
             ORDER BY sr.created_at DESC LIMIT 300'
        );
        Response::json([
            'items' => $rows,
            'resource' => 'resources',
            'label' => 'Student resources',
            'fields' => [
                'student_id' => ['type' => 'int', 'required' => true],
                'title' => ['type' => 'text', 'required' => true],
                'resource_type' => ['type' => 'select', 'required' => true, 'options' => ['document', 'video', 'link']],
                'description' => ['type' => 'textarea'],
                'video_url' => ['type' => 'text'],
                'external_link' => ['type' => 'text'],
                'file' => ['type' => 'file'],
            ],
        ]);
    }

    /** @param array<string,mixed> $admin */
    private function storeResource(array $admin): void
    {
        $studentId = Request::int('student_id', 0);
        $title = trim((string) Request::input('title', ''));
        $type = (string) Request::input('resource_type', 'document');
        $errors = [];
        if ($studentId <= 0 || !Database::scalar("SELECT id FROM users WHERE id = ? AND role = 'student'", [$studentId])) {
            $errors['student_id'] = 'Select a valid student.';
        }
        if ($title === '') {
            $errors['title'] = 'A resource title is required.';
        }
        if (!in_array($type, ['document', 'video', 'link'], true)) {
            $errors['resource_type'] = 'Choose document, video or link.';
        }
        if ($errors !== []) {
            Response::error('Please correct the highlighted fields.', 422, $errors);
        }

        $stored = null;
        $file = Request::file('file');
        if ($file) {
            try {
                $stored = Upload::store($file, 'resource', $admin['id'], 'resource', $studentId);
            } catch (ValidationException $e) {
                Response::error($e->getMessage(), 422, $e->fields());
            }
        }
        if ($type === 'document' && $stored === null) {
            Response::error('Attach a document for this resource.', 422, ['file' => 'A document is required.']);
        }
        if ($type === 'link' && trim((string) Request::input('external_link', '')) === '') {
            Response::error('Provide the external link URL.', 422, ['external_link' => 'A URL is required.']);
        }
        if ($type === 'video' && trim((string) Request::input('video_url', '')) === '') {
            Response::error('Provide the video URL.', 422, ['video_url' => 'A URL is required.']);
        }

        $id = Database::insert('shared_resources', [
            'admin_id' => $admin['id'],
            'student_id' => $studentId,
            'title' => mb_substr($title, 0, 255),
            'description' => trim((string) Request::input('description', '')),
            'resource_type' => $type,
            'file_path' => $stored['path'] ?? null,
            'file_name' => $stored['name'] ?? null,
            'video_url' => trim((string) Request::input('video_url', '')) ?: null,
            'external_link' => trim((string) Request::input('external_link', '')) ?: null,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Notify::user($studentId, 'New learning resource', $title . ' has been shared with you.', 'resource', '/resources', $id, 'resource');
        Audit::log($admin['id'], 'resource.shared', 'shared_resources', $id, ['student_id' => $studentId]);
        Response::json(['id' => $id], 201);
    }
}
