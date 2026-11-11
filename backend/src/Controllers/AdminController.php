<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Audit;
use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\Reference;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Settings;
use Gira\Core\Upload;
use Gira\Core\Validator;

/**
 * Staff operations. Administrators hold every permission; managers are limited
 * to the permissions stored against their account.
 */
final class AdminController
{
    // -----------------------------------------------------------------------
    // Dashboards and reporting
    // -----------------------------------------------------------------------

    public function dashboard(): void
    {
        Auth::requireUser();
        if (!Auth::isStaff()) {
            Response::error('Staff access is required.', 403);
        }

        $stats = [
            'students' => (int) Database::scalar("SELECT COUNT(*) FROM users WHERE role = 'student'"),
            'students_active' => (int) Database::scalar("SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = 1"),
            'courses' => (int) Database::scalar('SELECT COUNT(*) FROM courses'),
            'courses_active' => (int) Database::scalar('SELECT COUNT(*) FROM courses WHERE is_active = 1'),
            'enrollments' => (int) Database::scalar('SELECT COUNT(*) FROM enrollments'),
            'enrollments_pending' => (int) Database::scalar("SELECT COUNT(*) FROM enrollments WHERE status = 'pending'"),
            'orders' => (int) Database::scalar('SELECT COUNT(*) FROM orders'),
            'payments_pending' => (int) Database::scalar("SELECT COUNT(*) FROM orders WHERE payment_status = 'pending'"),
            'payments_awaiting_confirmation' => (int) Database::scalar("SELECT COUNT(*) FROM orders WHERE payment_status = 'pending' AND transaction_id IS NOT NULL AND transaction_id <> ''"),
            'product_orders' => (int) Database::scalar('SELECT COUNT(*) FROM product_orders'),
            'service_requests' => (int) Database::scalar('SELECT COUNT(*) FROM service_requests'),
            'service_requests_open' => (int) Database::scalar("SELECT COUNT(*) FROM service_requests WHERE status IN ('pending','assigned','in_progress')"),
            'unread_messages' => (int) Database::scalar("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'"),
            'open_tickets' => (int) Database::scalar("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')"),
            'products_active' => (int) Database::scalar('SELECT COUNT(*) FROM products WHERE is_active = 1'),
            'low_stock' => (int) Database::scalar('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= 5'),
            'revenue' => (float) Database::scalar("SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status = 'paid'")
                + (float) Database::scalar("SELECT COALESCE(SUM(total_amount),0) FROM product_orders WHERE payment_status = 'paid'"),
            'revenue_30d' => (float) Database::scalar("SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status = 'paid' AND created_at >= (NOW() - INTERVAL 30 DAY)"),
        ];

        $recentOrders = Database::all(
            'SELECT o.id, o.invoice_number, o.amount, o.currency, o.payment_status, o.order_status, o.order_type,
                    o.created_at, u.full_name AS student, c.title AS course_title
             FROM orders o LEFT JOIN users u ON u.id = o.user_id LEFT JOIN courses c ON c.id = o.course_id
             ORDER BY o.created_at DESC LIMIT 8'
        );

        Response::json([
            'stats' => $stats,
            'recent_orders' => $recentOrders,
            'recent_activity' => Audit::recent(12),
            'monthly_revenue' => $this->revenueSeries(6),
        ]);
    }

    public function analytics(): void
    {
        Auth::requirePermission('view_analytics');
        $days = min(365, max(7, Request::queryInt('range', 30)));
        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));

        $orders = Database::all(
            "SELECT DATE(created_at) AS day, COUNT(*) AS orders, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END),0) AS revenue
             FROM orders WHERE created_at >= ? GROUP BY DATE(created_at) ORDER BY day",
            [$since]
        );
        $enrollments = Database::all(
            'SELECT DATE(enrollment_date) AS day, COUNT(*) AS total FROM enrollments
             WHERE enrollment_date >= ? GROUP BY DATE(enrollment_date) ORDER BY day',
            [$since]
        );
        $views = Database::all(
            'SELECT DATE(created_at) AS day, COUNT(*) AS total FROM site_analytics
             WHERE created_at >= ? GROUP BY DATE(created_at) ORDER BY day',
            [$since]
        );
        $topPages = Database::all(
            'SELECT page_url, COUNT(*) AS views FROM site_analytics
             WHERE created_at >= ? GROUP BY page_url ORDER BY views DESC LIMIT 8',
            [$since]
        );
        $topCourses = Database::all(
            'SELECT c.id, c.title, COUNT(e.id) AS enrollments,
                    COALESCE(SUM(CASE WHEN e.payment_status = "completed" THEN c.price ELSE 0 END),0) AS revenue
             FROM courses c LEFT JOIN enrollments e ON e.course_id = c.id
             GROUP BY c.id ORDER BY enrollments DESC LIMIT 8'
        );
        $topServices = Database::all(
            'SELECT s.id, s.name, COUNT(sr.id) AS requests
             FROM services s LEFT JOIN service_requests sr ON sr.service_id = s.id
             GROUP BY s.id ORDER BY requests DESC LIMIT 8'
        );
        $productSales = Database::all(
            'SELECT p.id, p.name, COALESCE(SUM(oi.quantity),0) AS units_sold, COALESCE(SUM(oi.total_price),0) AS revenue
             FROM products p LEFT JOIN order_items oi ON oi.product_id = p.id
             GROUP BY p.id HAVING units_sold > 0 ORDER BY units_sold DESC LIMIT 8'
        );
        $totals = [
            'revenue' => (float) Database::scalar(
                "SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status = 'paid' AND created_at >= ?",
                [$since]
            ),
            'orders' => (int) Database::scalar('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [$since]),
            'enrollments' => (int) Database::scalar('SELECT COUNT(*) FROM enrollments WHERE enrollment_date >= ?', [$since]),
            'new_students' => (int) Database::scalar("SELECT COUNT(*) FROM users WHERE role = 'student' AND created_at >= ?", [$since]),
            'page_views' => (int) Database::scalar('SELECT COUNT(*) FROM site_analytics WHERE created_at >= ?', [$since]),
        ];

        Response::json([
            'range_days' => $days,
            'totals' => $totals,
            'series' => [
                'orders' => $orders,
                'enrollments' => $enrollments,
                'page_views' => $views,
            ],
            'top_pages' => $topPages,
            'top_courses' => $topCourses,
            'top_services' => $topServices,
            'product_sales' => $productSales,
        ]);
    }

    public function auditLog(): void
    {
        Auth::requireAdmin();
        Response::json(['items' => Audit::recent(min(100, max(1, Request::queryInt('limit', 40))))]);
    }

    // -----------------------------------------------------------------------
    // Orders
    // -----------------------------------------------------------------------

    public function orders(): void
    {
        Auth::requirePermission('manage_orders');
        $page = max(1, Request::queryInt('page', 1));
        $perPage = min(50, max(1, Request::queryInt('per_page', 20)));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];
        $q = Request::query('q');
        if ($q !== null && $q !== '') {
            $where[] = '(o.invoice_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR c.title LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $payment = Request::query('payment_status');
        if (in_array($payment, ['pending', 'paid', 'failed', 'refunded'], true)) {
            $where[] = 'o.payment_status = ?';
            $params[] = $payment;
        }
        $status = Request::query('order_status');
        if (in_array($status, ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'], true)) {
            $where[] = 'o.order_status = ?';
            $params[] = $status;
        }
        $type = Request::query('type');
        if (in_array($type, ['course', 'service'], true)) {
            $where[] = 'o.order_type = ?';
            $params[] = $type;
        }
        $clause = implode(' AND ', $where);

        $total = (int) Database::scalar(
            "SELECT COUNT(*) FROM orders o LEFT JOIN users u ON u.id = o.user_id LEFT JOIN courses c ON c.id = o.course_id WHERE $clause",
            $params
        );
        $rows = Database::all(
            "SELECT o.*, u.full_name AS student, u.email AS student_email, c.title AS course_title, s.name AS service_name
             FROM orders o LEFT JOIN users u ON u.id = o.user_id
             LEFT JOIN courses c ON c.id = o.course_id LEFT JOIN services s ON s.id = o.service_id
             WHERE $clause ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset",
            $params
        );

        Response::json([
            'items' => array_map([StudentController::class, 'mapOrder'], $rows),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'pages' => (int) ceil($total / $perPage)],
        ]);
    }

    /**
     * Manual payment queue. Two explicit buckets so staff know exactly where to
     * start: transfers the student has already reported (verify first, oldest
     * first) and orders still waiting for the student to pay.
     */
    public function paymentQueue(): void
    {
        Auth::requirePermission('manage_payments');

        $select = 'SELECT o.*, u.full_name AS student, u.email AS student_email, u.phone AS student_phone,
                          c.title AS course_title, s.name AS service_name
                   FROM orders o
                   LEFT JOIN users u ON u.id = o.user_id
                   LEFT JOIN courses c ON c.id = o.course_id
                   LEFT JOIN services s ON s.id = o.service_id';

        $declared = Database::all(
            $select . " WHERE o.payment_status = 'pending'
                        AND o.transaction_id IS NOT NULL AND o.transaction_id <> ''
                        ORDER BY o.payment_declared_at ASC, o.id ASC LIMIT 100"
        );
        $awaiting = Database::all(
            $select . " WHERE o.payment_status = 'pending'
                        AND (o.transaction_id IS NULL OR o.transaction_id = '')
                        ORDER BY o.created_at DESC LIMIT 100"
        );
        $decided = Database::all(
            $select . " WHERE o.payment_status IN ('paid','failed')
                        ORDER BY o.updated_at DESC LIMIT 20"
        );

        Response::json([
            'awaiting_confirmation' => array_map([StudentController::class, 'mapOrder'], $declared),
            'awaiting_payment' => array_map([StudentController::class, 'mapOrder'], $awaiting),
            'recently_decided' => array_map([StudentController::class, 'mapOrder'], $decided),
            'counts' => [
                'awaiting_confirmation' => count($declared),
                'awaiting_payment' => count($awaiting),
            ],
        ]);
    }

    public function order(array $params): void
    {
        Auth::requirePermission('manage_orders');
        $order = Database::one(
            'SELECT o.*, u.full_name AS student, u.email AS student_email, u.phone AS student_phone,
                    c.title AS course_title, s.name AS service_name
             FROM orders o LEFT JOIN users u ON u.id = o.user_id
             LEFT JOIN courses c ON c.id = o.course_id LEFT JOIN services s ON s.id = o.service_id
             WHERE o.id = ?',
            [(int) $params['id']]
        );
        if (!$order) {
            Response::notFound('Order not found.');
        }
        $payload = StudentController::mapOrder($order);
        $payload['student'] = $order['student'];
        $payload['student_email'] = $order['student_email'];
        $payload['audit'] = Database::all(
            'SELECT a.action, a.created_at, u.full_name AS admin FROM order_audit_log a
             LEFT JOIN users u ON u.id = a.admin_id WHERE a.order_id = ? ORDER BY a.created_at DESC',
            [(int) $order['id']]
        );
        $payload['enrollment'] = Database::one(
            'SELECT id, status, payment_status, access_granted, progress_percentage FROM enrollments WHERE order_id = ? LIMIT 1',
            [(int) $order['id']]
        );
        Response::json($payload);
    }

    public function updateOrderPayment(array $params): void
    {
        $admin = Auth::requirePermission('manage_payments');
        $data = Request::body();
        $errors = Validator::check($data, [
            'payment_status' => 'required|in:pending,paid,failed,refunded',
            'note' => 'max:1000',
        ]);
        Validator::abortIfInvalid($errors);

        $order = Database::one('SELECT * FROM orders WHERE id = ?', [(int) $params['id']]);
        if (!$order) {
            Response::notFound('Order not found.');
        }

        $newStatus = (string) $data['payment_status'];
        Database::transaction(function () use ($order, $newStatus, $admin, $data): void {
            Database::update('orders', [
                'payment_status' => $newStatus,
                'paid_at' => $newStatus === 'paid' ? date('Y-m-d H:i:s') : null,
                'offline_payment_verified_by' => $newStatus === 'paid' ? $admin['id'] : null,
                'offline_payment_verified_at' => $newStatus === 'paid' ? date('Y-m-d H:i:s') : null,
                'reject_reason' => $newStatus === 'failed'
                    ? (trim((string) ($data['note'] ?? '')) !== ''
                        ? trim((string) $data['note'])
                        : 'The institute could not verify this payment. Please check the reference and submit it again.')
                    : null,
                'updated_at' => date('Y-m-d H:i:s'),
                'order_status' => $newStatus === 'paid' ? 'confirmed' : $order['order_status'],
                'status' => $newStatus === 'paid' ? 'completed' : $order['status'],
            ], 'id = ?', [(int) $order['id']]);

            if ($order['order_type'] === 'course') {
                $enrollment = Database::one('SELECT * FROM enrollments WHERE order_id = ? LIMIT 1', [(int) $order['id']]);
                if ($enrollment) {
                    if ($newStatus === 'paid') {
                        Database::update('enrollments', [
                            'status' => 'active',
                            'payment_status' => 'completed',
                            'access_granted' => 1,
                            'enrollment_date' => date('Y-m-d H:i:s'),
                        ], 'id = ?', [(int) $enrollment['id']]);
                        Notify::user(
                            (int) $order['user_id'],
                            'Enrollment activated',
                            'Your payment has been confirmed. You now have full access to "' . (string) Database::scalar('SELECT title FROM courses WHERE id = ?', [(int) $order['course_id']]) . '".',
                            'payment',
                            '/my-courses',
                            (int) $order['course_id'],
                            'course'
                        );
                    } elseif ($newStatus === 'failed') {
                        Database::update('enrollments', ['payment_status' => 'failed'], 'id = ?', [(int) $enrollment['id']]);
                    }
                }
            }

            if ($order['order_type'] === 'service' && $order['service_id']) {
                Database::execute(
                    "UPDATE service_requests SET payment_status = ?, updated_at = NOW() WHERE service_id = ? AND user_id = ? AND payment_status <> 'paid'",
                    [$newStatus === 'paid' ? 'paid' : 'pending', (int) $order['service_id'], (int) $order['user_id']]
                );
            }

            Database::insert('order_audit_log', [
                'order_id' => (int) $order['id'],
                'admin_id' => $admin['id'],
                'action' => 'Payment status set to ' . $newStatus . (isset($data['note']) && $data['note'] !== '' ? ': ' . trim((string) $data['note']) : ''),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        });

        if ($newStatus !== 'paid') {
            $reason = trim((string) ($data['note'] ?? ''));
            $message = $newStatus === 'failed'
                ? 'We could not confirm your payment for ' . ($order['invoice_number'] ?: '#' . $order['id']) . '. '
                    . ($reason !== '' ? $reason . ' ' : '')
                    . 'Please check the reference and submit your payment details again.'
                : 'Your payment for ' . ($order['invoice_number'] ?: '#' . $order['id']) . ' is now marked ' . $newStatus . '.';
            Notify::user((int) $order['user_id'], 'Payment update', $message, 'payment', '/orders');
        }
        Audit::log($admin['id'], 'order.payment.' . $newStatus, 'order', (int) $order['id']);

        Response::json(['order' => StudentController::mapOrder(
            Database::one(
                'SELECT o.*, c.title AS course_title, s.name AS service_name FROM orders o
                 LEFT JOIN courses c ON c.id = o.course_id LEFT JOIN services s ON s.id = o.service_id WHERE o.id = ?',
                [(int) $order['id']]
            ) ?? []
        )]);
    }

    public function updateOrderStatus(array $params): void
    {
        $admin = Auth::requirePermission('manage_orders');
        $data = Request::body();
        $errors = Validator::check($data, [
            'order_status' => 'required|in:pending,confirmed,in_progress,completed,cancelled',
            'note' => 'max:1000',
        ]);
        Validator::abortIfInvalid($errors);

        $order = Database::one('SELECT * FROM orders WHERE id = ?', [(int) $params['id']]);
        if (!$order) {
            Response::notFound('Order not found.');
        }
        Database::update('orders', [
            'order_status' => (string) $data['order_status'],
            'updated_at' => date('Y-m-d H:i:s'),
            'status' => $data['order_status'] === 'cancelled' ? 'cancelled' : $order['status'],
        ], 'id = ?', [(int) $order['id']]);
        Database::insert('order_audit_log', [
            'order_id' => (int) $order['id'],
            'admin_id' => $admin['id'],
            'action' => 'Order status set to ' . (string) $data['order_status'] . (isset($data['note']) && $data['note'] !== '' ? ': ' . trim((string) $data['note']) : ''),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log($admin['id'], 'order.status', 'order', (int) $order['id'], ['status' => $data['order_status']]);
        Notify::user((int) $order['user_id'], 'Order update', 'Order ' . ($order['invoice_number'] ?: $order['id']) . ' is now ' . str_replace('_', ' ', (string) $data['order_status']) . '.', 'order', '/orders');

        Response::json(['updated' => true]);
    }

    // -----------------------------------------------------------------------
    // Students, enrollments, managers
    // -----------------------------------------------------------------------

    public function students(): void
    {
        Auth::requirePermission('manage_students');
        $q = Request::query('q');
        $status = Request::query('status');
        $where = ["u.role = 'student'"];
        $params = [];
        if ($q !== null && $q !== '') {
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if ($status === 'active') {
            $where[] = 'u.is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'u.is_active = 0';
        }
        $clause = implode(' AND ', $where);
        $rows = Database::all(
            "SELECT u.id, u.username, u.email, u.full_name, u.phone, u.is_active, u.created_at,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id) AS enrollments,
                    (SELECT COALESCE(SUM(o.amount),0) FROM orders o WHERE o.user_id = u.id AND o.payment_status = 'paid') AS spent
             FROM users u WHERE $clause ORDER BY u.created_at DESC LIMIT 200",
            $params
        );
        Response::json(array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'username' => $r['username'],
            'email' => $r['email'],
            'full_name' => $r['full_name'],
            'phone' => $r['phone'],
            'is_active' => (bool) $r['is_active'],
            'created_at' => $r['created_at'],
            'enrollments' => (int) $r['enrollments'],
            'spent' => (float) $r['spent'],
        ], $rows));
    }

    public function student(array $params): void
    {
        Auth::requirePermission('manage_students');
        $student = Database::one(
            "SELECT id, username, email, full_name, phone, bio, is_active, email_verified, created_at
             FROM users WHERE id = ? AND role = 'student'",
            [(int) $params['id']]
        );
        if (!$student) {
            Response::notFound('Student not found.');
        }
        Response::json([
            'student' => $student,
            'enrollments' => Database::all(
                'SELECT e.id, e.status, e.payment_status, e.access_granted, e.progress_percentage, e.enrollment_date,
                        c.id AS course_id, c.title
                 FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? ORDER BY e.enrollment_date DESC',
                [(int) $student['id']]
            ),
            'orders' => Database::all(
                'SELECT id, invoice_number, order_type, amount, currency, payment_status, order_status, created_at
                 FROM orders WHERE user_id = ? ORDER BY created_at DESC',
                [(int) $student['id']]
            ),
            'service_requests' => Database::all(
                'SELECT id, title, status, payment_status, created_at FROM service_requests WHERE user_id = ? ORDER BY created_at DESC',
                [(int) $student['id']]
            ),
        ]);
    }

    public function updateStudent(array $params): void
    {
        $admin = Auth::requirePermission('manage_students');
        $student = Database::one("SELECT id FROM users WHERE id = ? AND role = 'student'", [(int) $params['id']]);
        if (!$student) {
            Response::notFound('Student not found.');
        }
        $data = Request::body();
        $updates = [];
        if (array_key_exists('full_name', $data)) {
            $name = trim((string) $data['full_name']);
            if (mb_strlen($name) < 2) {
                Response::error('Please provide a valid name.', 422, ['full_name' => 'Name is too short.']);
            }
            $updates['full_name'] = $name;
        }
        if (array_key_exists('phone', $data)) {
            $updates['phone'] = trim((string) $data['phone']) ?: null;
        }
        if (array_key_exists('is_active', $data)) {
            $updates['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if ($updates === []) {
            Response::error('No supported fields were supplied.', 422);
        }
        $updates['updated_at'] = date('Y-m-d H:i:s');
        Database::update('users', $updates, 'id = ?', [(int) $student['id']]);
        Audit::log($admin['id'], 'student.updated', 'user', (int) $student['id'], $updates);
        Response::json(['updated' => true]);
    }

    public function enrollments(): void
    {
        Auth::requirePermission('manage_enrollments');
        $where = ['1=1'];
        $params = [];
        $q = Request::query('q');
        if ($q !== null && $q !== '') {
            $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR c.title LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        $status = Request::query('status');
        if (in_array($status, ['pending', 'active', 'completed', 'cancelled', 'paused'], true)) {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }
        $clause = implode(' AND ', $where);
        $rows = Database::all(
            "SELECT e.*, u.full_name AS student, u.email, c.title AS course_title, c.price
             FROM enrollments e LEFT JOIN users u ON u.id = e.user_id LEFT JOIN courses c ON c.id = e.course_id
             WHERE $clause ORDER BY e.enrollment_date DESC LIMIT 200",
            $params
        );
        Response::json(array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'student_id' => (int) $r['user_id'],
            'student' => $r['student'],
            'email' => $r['email'],
            'course_id' => (int) $r['course_id'],
            'course_title' => $r['course_title'],
            'status' => $r['status'],
            'payment_status' => $r['payment_status'],
            'access_granted' => (bool) $r['access_granted'],
            'progress' => min(100, (int) $r['progress_percentage']),
            'enrolled_at' => $r['enrollment_date'],
            'order_id' => $r['order_id'] !== null ? (int) $r['order_id'] : null,
        ], $rows));
    }

    public function updateEnrollment(array $params): void
    {
        $admin = Auth::requirePermission('manage_enrollments');
        $enrollment = Database::one('SELECT * FROM enrollments WHERE id = ?', [(int) $params['id']]);
        if (!$enrollment) {
            Response::notFound('Enrollment not found.');
        }
        $data = Request::body();
        $updates = [];
        if (isset($data['status'])) {
            if (!in_array($data['status'], ['pending', 'active', 'completed', 'cancelled', 'paused'], true)) {
                Response::error('Unsupported enrollment status.', 422);
            }
            $updates['status'] = (string) $data['status'];
        }
        if (isset($data['payment_status'])) {
            if (!in_array($data['payment_status'], ['pending', 'completed', 'failed'], true)) {
                Response::error('Unsupported payment status.', 422);
            }
            $updates['payment_status'] = (string) $data['payment_status'];
        }
        if (array_key_exists('access_granted', $data)) {
            $updates['access_granted'] = filter_var($data['access_granted'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if ($updates === []) {
            Response::error('No supported fields were supplied.', 422);
        }
        Database::update('enrollments', $updates, 'id = ?', [(int) $enrollment['id']]);
        Audit::log($admin['id'], 'enrollment.updated', 'enrollment', (int) $enrollment['id'], $updates);
        Notify::user((int) $enrollment['user_id'], 'Enrollment updated', 'Your enrollment status is now ' . ($updates['status'] ?? $enrollment['status']) . '.', 'enrollment', '/my-courses');
        Response::json(['updated' => true]);
    }

    public function managers(): void
    {
        Auth::requireAdmin();
        $rows = Database::all(
            "SELECT u.id, u.username, u.email, u.full_name, u.phone, u.is_active, u.created_at, m.permissions, m.id AS manager_id
             FROM users u LEFT JOIN managers m ON m.user_id = u.id
             WHERE u.role = 'manager' ORDER BY u.created_at DESC"
        );
        Response::json(array_map(static function (array $r): array {
            $permissions = [];
            if (is_string($r['permissions'])) {
                $decoded = json_decode($r['permissions'], true);
                $permissions = is_array($decoded) ? array_values(array_intersect(Auth::PERMISSIONS, array_map('strval', $decoded))) : [];
            }
            return [
                'id' => (int) $r['id'],
                'username' => $r['username'],
                'email' => $r['email'],
                'full_name' => $r['full_name'],
                'phone' => $r['phone'],
                'is_active' => (bool) $r['is_active'],
                'permissions' => $permissions,
                'created_at' => $r['created_at'],
            ];
        }, $rows));
    }

    public function createManager(): void
    {
        $admin = Auth::requireAdmin();
        $data = Request::body();
        $errors = Validator::check($data, [
            'full_name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|min:8|max:72|confirmed:password_confirmation',
            'permissions' => 'array',
        ]);
        Validator::abortIfInvalid($errors);
        $email = strtolower(trim((string) $data['email']));
        if (Database::scalar('SELECT id FROM users WHERE LOWER(email) = ?', [$email])) {
            Response::error('An account already exists with this email address.', 409, ['email' => 'This email is already registered.']);
        }
        $permissions = array_values(array_intersect(Auth::PERMISSIONS, array_map('strval', (array) ($data['permissions'] ?? []))));

        $managerId = Database::transaction(function () use ($data, $email, $permissions, $admin): int {
            $userId = Database::insert('users', [
                'username' => 'mgr' . bin2hex(random_bytes(3)),
                'email' => $email,
                'password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                'role' => 'manager',
                'full_name' => trim((string) $data['full_name']),
                'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                'user_type' => 'staff',
                'is_approved' => 1,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            Database::insert('managers', [
                'user_id' => $userId,
                'permissions' => json_encode($permissions),
                'created_by' => $admin['id'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return $userId;
        });
        Audit::log($admin['id'], 'manager.created', 'user', $managerId, ['permissions' => $permissions]);
        Response::json(['id' => $managerId, 'permissions' => $permissions], 201);
    }

    public function updateManager(array $params): void
    {
        $admin = Auth::requireAdmin();
        $manager = Database::one("SELECT * FROM users WHERE id = ? AND role = 'manager'", [(int) $params['id']]);
        if (!$manager) {
            Response::notFound('Manager not found.');
        }
        $data = Request::body();
        $updates = [];
        if (array_key_exists('full_name', $data)) {
            $updates['full_name'] = trim((string) $data['full_name']);
        }
        if (array_key_exists('phone', $data)) {
            $updates['phone'] = trim((string) $data['phone']) ?: null;
        }
        if (array_key_exists('is_active', $data)) {
            $updates['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if (array_key_exists('password', $data) && (string) $data['password'] !== '') {
            if (mb_strlen((string) $data['password']) < 8) {
                Response::error('Passwords must be at least 8 characters.', 422, ['password' => 'Too short.']);
            }
            $updates['password'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        }
        if ($updates !== []) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
            Database::update('users', $updates, 'id = ?', [(int) $manager['id']]);
        }
        if (isset($data['permissions']) && is_array($data['permissions'])) {
            $permissions = array_values(array_intersect(Auth::PERMISSIONS, array_map('strval', $data['permissions'])));
            $existing = Database::scalar('SELECT id FROM managers WHERE user_id = ?', [(int) $manager['id']]);
            if ($existing) {
                Database::update('managers', [
                    'permissions' => json_encode($permissions),
                    'updated_at' => date('Y-m-d H:i:s'),
                ], 'user_id = ?', [(int) $manager['id']]);
            } else {
                Database::insert('managers', [
                    'user_id' => (int) $manager['id'],
                    'permissions' => json_encode($permissions),
                    'created_by' => $admin['id'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        Audit::log($admin['id'], 'manager.updated', 'user', (int) $manager['id']);
        Response::json(['updated' => true]);
    }

    public function toggleManager(array $params): void
    {
        $admin = Auth::requireAdmin();
        $manager = Database::one("SELECT id, is_active FROM users WHERE id = ? AND role = 'manager'", [(int) $params['id']]);
        if (!$manager) {
            Response::notFound('Manager not found.');
        }
        $next = (int) $manager['is_active'] === 1 ? 0 : 1;
        Database::execute('UPDATE users SET is_active = ? WHERE id = ?', [$next, (int) $manager['id']]);
        Audit::log($admin['id'], 'manager.toggled', 'user', (int) $manager['id'], ['is_active' => $next]);
        Response::json(['is_active' => (bool) $next]);
    }

    // -----------------------------------------------------------------------
    // Messages and support
    // -----------------------------------------------------------------------

    public function messages(): void
    {
        Auth::requirePermission('manage_messages');
        $rows = Database::all('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 200');
        $tickets = Database::all(
            'SELECT t.*, u.full_name AS student FROM support_tickets t
             LEFT JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC LIMIT 200'
        );
        Response::json([
            'messages' => array_map(static fn (array $r): array => [
                'id' => (int) $r['id'],
                'name' => $r['name'],
                'email' => $r['email'],
                'subject' => $r['subject'],
                'message' => $r['message'],
                'status' => $r['status'],
                'created_at' => $r['created_at'],
            ], $rows),
            'tickets' => array_map(static fn (array $r): array => [
                'id' => (int) $r['id'],
                'name' => $r['name'],
                'email' => $r['email'],
                'subject' => $r['subject'],
                'category' => $r['category'],
                'message' => $r['message'],
                'status' => $r['status'],
                'priority' => $r['priority'],
                'student' => $r['student'],
                'created_at' => $r['created_at'],
            ], $tickets),
        ]);
    }

    public function updateMessage(array $params): void
    {
        $admin = Auth::requirePermission('manage_messages');
        $data = Request::body();
        if (!in_array($data['status'] ?? null, ['unread', 'read', 'replied'], true)) {
            Response::error('Unsupported message status.', 422);
        }
        Database::execute('UPDATE contact_messages SET status = ? WHERE id = ?', [(string) $data['status'], (int) $params['id']]);
        Audit::log($admin['id'], 'contact_message.status', 'contact_message', (int) $params['id'], ['status' => $data['status']]);
        Response::json(['updated' => true]);
    }

    public function replySupportTicket(array $params): void
    {
        $admin = Auth::requirePermission('manage_messages');
        $ticket = Database::one('SELECT * FROM support_tickets WHERE id = ?', [(int) $params['id']]);
        if (!$ticket) {
            Response::notFound('Support ticket not found.');
        }
        $message = trim((string) Request::input('message', ''));
        if ($message === '') {
            Response::error('A reply message is required.', 422);
        }
        Database::insert('support_replies', [
            'ticket_id' => (int) $ticket['id'],
            'user_id' => $admin['id'],
            'author_name' => $admin['full_name'],
            'message' => $message,
            'is_staff' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Database::execute("UPDATE support_tickets SET status = 'in_progress', updated_at = NOW() WHERE id = ?", [(int) $ticket['id']]);
        if ($ticket['user_id']) {
            Notify::user((int) $ticket['user_id'], 'Support reply', mb_substr($message, 0, 180), 'support', '/support');
        }
        Audit::log($admin['id'], 'support.replied', 'support_ticket', (int) $ticket['id']);
        Response::json(['replied' => true]);
    }

    // -----------------------------------------------------------------------
    // Advisory requests and payments
    // -----------------------------------------------------------------------

    public function serviceRequests(): void
    {
        Auth::requirePermission('manage_service_requests');
        $where = ['1=1'];
        $params = [];
        $status = Request::query('status');
        if (in_array($status, ['pending', 'assigned', 'in_progress', 'completed', 'cancelled'], true)) {
            $where[] = 'sr.status = ?';
            $params[] = $status;
        }
        $q = Request::query('q');
        if ($q !== null && $q !== '') {
            $where[] = '(sr.title LIKE ? OR u.full_name LIKE ? OR s.name LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        $clause = implode(' AND ', $where);
        $rows = Database::all(
            "SELECT sr.*, u.full_name AS client, u.email AS client_email, s.name AS service_name,
                    a.full_name AS assignee
             FROM service_requests sr
             LEFT JOIN users u ON u.id = sr.user_id
             LEFT JOIN services s ON s.id = sr.service_id
             LEFT JOIN users a ON a.id = sr.assigned_to
             WHERE $clause ORDER BY sr.created_at DESC LIMIT 200",
            $params
        );
        Response::json(array_map(static fn (array $r): array => StudentController::mapServiceRequest($r) + [
            'client' => $r['client'],
            'client_email' => $r['client_email'],
            'assignee' => $r['assignee'],
            'assigned_to' => $r['assigned_to'] !== null ? (int) $r['assigned_to'] : null,
        ], $rows));
    }

    public function serviceRequest(array $params): void
    {
        Auth::requirePermission('manage_service_requests');
        $row = Database::one(
            'SELECT sr.*, u.full_name AS client, u.email AS client_email, s.name AS service_name, a.full_name AS assignee
             FROM service_requests sr LEFT JOIN users u ON u.id = sr.user_id
             LEFT JOIN services s ON s.id = sr.service_id LEFT JOIN users a ON a.id = sr.assigned_to
             WHERE sr.id = ?',
            [(int) $params['id']]
        );
        if (!$row) {
            Response::notFound('Service request not found.');
        }
        $payload = StudentController::mapServiceRequest($row) + [
            'client' => $row['client'],
            'client_email' => $row['client_email'],
            'assignee' => $row['assignee'],
            'admin_notes' => $row['admin_notes'],
            'assigned_to' => $row['assigned_to'] !== null ? (int) $row['assigned_to'] : null,
        ];
        $payload['timeline'] = Database::all(
            'SELECT action, description, created_at FROM request_timeline WHERE request_id = ? ORDER BY created_at ASC, id ASC',
            [(int) $row['id']]
        );
        $payload['payments'] = Database::all('SELECT * FROM service_payments WHERE service_request_id = ? ORDER BY payment_date DESC', [(int) $row['id']]);
        $payload['deliverables'] = Database::all(
            'SELECT sr.id, sr.title, sr.description, sr.file_type, sr.created_at, up.id AS file_id, up.original_name
             FROM service_resources sr LEFT JOIN uploaded_files up ON up.disk_path = sr.file_path
             WHERE sr.service_request_id = ? ORDER BY sr.created_at DESC',
            [(int) $row['id']]
        );
        Response::json($payload);
    }

    public function updateServiceRequest(array $params): void
    {
        $admin = Auth::requirePermission('manage_service_requests');
        $request = Database::one('SELECT * FROM service_requests WHERE id = ?', [(int) $params['id']]);
        if (!$request) {
            Response::notFound('Service request not found.');
        }
        $data = Request::body();
        $updates = [];
        if (isset($data['status'])) {
            if (!in_array($data['status'], ['pending', 'assigned', 'in_progress', 'completed', 'cancelled'], true)) {
                Response::error('Unsupported request status.', 422);
            }
            $updates['status'] = (string) $data['status'];
            if ($data['status'] === 'completed') {
                $updates['completed_at'] = date('Y-m-d H:i:s');
            }
        }
        if (array_key_exists('assigned_to', $data)) {
            $assignee = $data['assigned_to'] === null ? null : (int) $data['assigned_to'];
            if ($assignee !== null) {
                $exists = Database::scalar("SELECT id FROM users WHERE id = ? AND role IN ('admin','manager') AND is_active = 1", [$assignee]);
                if (!$exists) {
                    Response::error('The selected assignee is not an active staff member.', 422);
                }
                $updates['assigned_at'] = date('Y-m-d H:i:s');
            }
            $updates['assigned_to'] = $assignee;
        }
        if (array_key_exists('admin_notes', $data)) {
            $updates['admin_notes'] = trim((string) $data['admin_notes']);
        }
        if (isset($data['payment_status'])) {
            if (!in_array($data['payment_status'], ['pending', 'paid', 'failed'], true)) {
                Response::error('Unsupported payment status.', 422);
            }
            $updates['payment_status'] = (string) $data['payment_status'];
            if ($data['payment_status'] === 'paid') {
                $updates['payment_date'] = date('Y-m-d H:i:s');
            }
        }
        if ($updates === []) {
            Response::error('No supported fields were supplied.', 422);
        }
        $updates['updated_at'] = date('Y-m-d H:i:s');
        Database::update('service_requests', $updates, 'id = ?', [(int) $request['id']]);

        if (isset($updates['status'])) {
            Database::insert('request_timeline', [
                'request_id' => (int) $request['id'],
                'action' => $updates['status'],
                'description' => 'Request status updated to ' . str_replace('_', ' ', $updates['status']) . '.',
                'created_by' => $admin['id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        Audit::log($admin['id'], 'service_request.updated', 'service_request', (int) $request['id'], $updates);
        Notify::user((int) $request['user_id'], 'Advisory request update', 'Request ' . Reference::serviceRequest((int) $request['id']) . ' is now ' . str_replace('_', ' ', (string) ($updates['status'] ?? $request['status'])) . '.', 'service_request', '/my-services');
        Response::json(['updated' => true]);
    }

    public function addServiceRequestUpdate(array $params): void
    {
        $admin = Auth::requirePermission('manage_service_requests');
        $request = Database::one('SELECT * FROM service_requests WHERE id = ?', [(int) $params['id']]);
        if (!$request) {
            Response::notFound('Service request not found.');
        }
        $description = trim((string) Request::input('description', ''));
        if ($description === '') {
            Response::error('An update message is required.', 422);
        }
        Database::insert('request_timeline', [
            'request_id' => (int) $request['id'],
            'action' => 'note',
            'description' => $description,
            'created_by' => $admin['id'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Database::execute('UPDATE service_requests SET updated_at = NOW() WHERE id = ?', [(int) $request['id']]);
        Notify::user((int) $request['user_id'], 'Update on your advisory request', mb_substr($description, 0, 180), 'service_request', '/my-services');
        Audit::log($admin['id'], 'service_request.note', 'service_request', (int) $request['id']);
        Response::json(['created' => true], 201);
    }

    public function uploadDeliverable(array $params): void
    {
        $admin = Auth::requirePermission('manage_service_requests');
        $request = Database::one('SELECT * FROM service_requests WHERE id = ?', [(int) $params['id']]);
        if (!$request) {
            Response::notFound('Service request not found.');
        }
        $file = Request::file('file');
        if (!$file) {
            Response::error('Choose a file to upload.', 422, ['file' => 'A file is required.']);
        }
        $title = trim((string) Request::input('title', 'Deliverable'));
        try {
            $stored = Upload::store($file, 'service', $admin['id'], 'service_request', (int) $request['id']);
        } catch (\Gira\Core\ValidationException $e) {
            Response::error($e->getMessage(), 422, $e->fields());
        }

        Database::insert('service_resources', [
            'service_request_id' => (int) $request['id'],
            'title' => mb_substr($title, 0, 255),
            'description' => trim((string) Request::input('description', '')),
            'file_path' => $stored['path'],
            'file_type' => $stored['mime'],
            'shared_by' => $admin['id'],
            'shared_by_role' => 'admin',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Database::insert('request_timeline', [
            'request_id' => (int) $request['id'],
            'action' => 'deliverable',
            'description' => 'Deliverable uploaded: ' . $title . '.',
            'created_by' => $admin['id'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Notify::user((int) $request['user_id'], 'New deliverable available', $title . ' is now available in your advisory workspace.', 'resource', '/my-services');
        Audit::log($admin['id'], 'service_request.deliverable', 'service_request', (int) $request['id'], ['file' => $stored['name']]);

        Response::json(['file' => $stored, 'title' => $title], 201);
    }

    public function servicePayments(): void
    {
        Auth::requirePermission('manage_payments');
        $rows = Database::all(
            'SELECT sp.*, u.full_name AS client, sr.title AS request_title
             FROM service_payments sp
             LEFT JOIN users u ON u.id = sp.user_id
             LEFT JOIN service_requests sr ON sr.id = sp.service_request_id
             ORDER BY sp.payment_date DESC LIMIT 200'
        );
        Response::json([
            'items' => array_map(static fn (array $r): array => [
                'id' => (int) $r['id'],
                'service_request_id' => (int) $r['service_request_id'],
                'request_reference' => Reference::serviceRequest((int) $r['service_request_id']),
                'request_title' => $r['request_title'],
                'client' => $r['client'],
                'amount' => (float) $r['amount'],
                'currency' => Settings::get('currency', 'RWF'),
                'payment_method' => $r['payment_method'],
                'payment_reference' => $r['payment_reference'],
                'payment_date' => $r['payment_date'],
                'status' => $r['status'],
            ], $rows),
            'currency' => Settings::get('currency', 'RWF'),
        ]);
    }

    public function confirmServicePayment(array $params): void
    {
        $admin = Auth::requirePermission('manage_payments');
        $payment = Database::one('SELECT * FROM service_payments WHERE id = ?', [(int) $params['id']]);
        if (!$payment) {
            Response::notFound('Payment record not found.');
        }
        $status = (string) Request::input('status', 'completed');
        if (!in_array($status, ['completed', 'failed'], true)) {
            Response::error('Unsupported payment status.', 422);
        }
        Database::transaction(function () use ($payment, $status, $admin): void {
            Database::update('service_payments', ['status' => $status], 'id = ?', [(int) $payment['id']]);
            if ($status === 'completed') {
                Database::execute(
                    "UPDATE service_requests SET payment_status = 'paid', payment_date = NOW(), updated_at = NOW() WHERE id = ?",
                    [(int) $payment['service_request_id']]
                );
                Database::insert('request_timeline', [
                    'request_id' => (int) $payment['service_request_id'],
                    'action' => 'payment_confirmed',
                    'description' => 'Payment of ' . number_format((float) $payment['amount']) . ' ' . Settings::get('currency', 'RWF') . ' confirmed.',
                    'created_by' => $admin['id'],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });
        Notify::user(
            (int) $payment['user_id'],
            'Service payment ' . $status,
            'Your payment for request ' . Reference::serviceRequest((int) $payment['service_request_id']) . ' has been ' . $status . '.',
            'service_payment',
            '/my-services'
        );
        Audit::log($admin['id'], 'service_payment.' . $status, 'service_payment', (int) $payment['id']);
        Response::json(['status' => $status]);
    }

    public function productOrders(): void
    {
        Auth::requirePermission('manage_product_orders');
        $rows = Database::all(
            'SELECT po.*, u.full_name AS customer, u.email FROM product_orders po
             LEFT JOIN users u ON u.id = po.user_id ORDER BY po.created_at DESC LIMIT 200'
        );
        foreach ($rows as &$row) {
            $row['items'] = Database::all(
                'SELECT oi.id, oi.product_id, oi.quantity, oi.unit_price, oi.total_price, p.name
                 FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?',
                [(int) $row['id']]
            );
        }
        unset($row);
        Response::json(['items' => $rows, 'currency' => Settings::get('currency', 'RWF')]);
    }

    public function updateProductOrder(array $params): void
    {
        $admin = Auth::requirePermission('manage_product_orders');
        $order = Database::one('SELECT * FROM product_orders WHERE id = ?', [(int) $params['id']]);
        if (!$order) {
            Response::notFound('Product order not found.');
        }
        $data = Request::body();
        $updates = [];
        if (isset($data['status'])) {
            if (!in_array($data['status'], ['pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
                Response::error('Unsupported order status.', 422);
            }
            $updates['status'] = (string) $data['status'];
        }
        if (isset($data['payment_status'])) {
            if (!in_array($data['payment_status'], ['pending', 'paid', 'failed', 'refunded'], true)) {
                Response::error('Unsupported payment status.', 422);
            }
            $updates['payment_status'] = (string) $data['payment_status'];
        }
        if (array_key_exists('notes', $data)) {
            $updates['notes'] = trim((string) $data['notes']);
        }
        if ($updates === []) {
            Response::error('No supported fields were supplied.', 422);
        }
        $updates['updated_at'] = date('Y-m-d H:i:s');
        Database::update('product_orders', $updates, 'id = ?', [(int) $order['id']]);
        Audit::log($admin['id'], 'product_order.updated', 'product_order', (int) $order['id'], $updates);
        Notify::user((int) $order['user_id'], 'Order update', 'Order ' . $order['order_number'] . ' is now ' . str_replace('_', ' ', $updates['status'] ?? $order['status']) . '.', 'order', '/orders');
        Response::json(['updated' => true]);
    }

    // -----------------------------------------------------------------------
    // Settings and uploads
    // -----------------------------------------------------------------------

    public function getSettings(): void
    {
        Auth::requirePermission('manage_settings');
        Response::json(['settings' => Settings::all()]);
    }

    public function updateSettings(): void
    {
        $admin = Auth::requirePermission('manage_settings');
        $data = Request::body();
        $values = $data['settings'] ?? $data;
        if (!is_array($values)) {
            Response::error('Settings must be submitted as a key/value map.', 422);
        }
        $clean = [];
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match('/^[a-z0-9_]{2,100}$/', $key) && is_scalar($value)) {
                $clean[$key] = mb_substr((string) $value, 0, 5000);
            }
        }
        if ($clean === []) {
            Response::error('No valid settings were supplied.', 422);
        }
        Settings::setMany($clean);
        Audit::log($admin['id'], 'settings.updated', 'platform_settings', null, ['keys' => array_keys($clean)]);
        Response::json(['settings' => Settings::all()]);
    }

    public function upload(): void
    {
        $admin = Auth::requireStaff();
        $bucket = (string) Request::input('bucket', 'public');
        if (!in_array($bucket, ['public', 'course', 'service', 'order', 'resource'], true)) {
            Response::error('Unsupported upload destination.', 422);
        }
        $file = Request::file('file');
        if (!$file) {
            Response::error('Choose a file to upload.', 422, ['file' => 'A file is required.']);
        }
        try {
            $stored = Upload::store(
                $file,
                $bucket,
                $admin['id'],
                (string) Request::input('related_type', $bucket),
                Request::int('related_id', 0) ?: null,
                $bucket === 'public'
            );
        } catch (\Gira\Core\ValidationException $e) {
            Response::error($e->getMessage(), 422, $e->fields());
        }

        Response::json([
            'file' => $stored,
            'url' => $bucket === 'public' ? '/media/' . $stored['path'] : null,
        ], 201);
    }

    // -----------------------------------------------------------------------

    /** @return list<array{month:string,revenue:float}> */
    private function revenueSeries(int $months): array
    {
        $rows = Database::all(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END),0) AS revenue
             FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
             GROUP BY month ORDER BY month",
            [$months]
        );
        return array_map(static fn (array $r): array => [
            'month' => (string) $r['month'],
            'revenue' => (float) $r['revenue'],
        ], $rows);
    }
}
