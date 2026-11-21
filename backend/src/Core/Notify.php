<?php

declare(strict_types=1);

namespace Gira\Core;

use Gira\Services\Mailer;

/**
 * In-app notifications and staff email delivery.
 */
final class Notify
{
    public static function user(
        int $userId,
        string $title,
        string $message,
        string $type = 'general',
        ?string $link = null,
        ?int $relatedId = null,
        ?string $relatedType = null
    ): void {
        try {
            Database::insert('notifications', [
                'user_id' => $userId,
                'title' => mb_substr($title, 0, 255),
                'message' => $message,
                'body' => mb_substr($message, 0, 500),
                'type' => mb_substr($type, 0, 50),
                'related_id' => $relatedId,
                'related_type' => $relatedType,
                'is_read' => 0,
                'link' => $link ?? '/dashboard',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('Notification failed: ' . $e->getMessage());
        }
    }

    /** Notify every active administrator (and optionally managers with a permission). */
    /** The slug when the course has one, so panel links use the course name. */
    public static function courseReference(int $courseId): string
    {
        $slug = Database::scalar('SELECT slug FROM courses WHERE id = ?', [$courseId]);
        return is_string($slug) && $slug !== '' ? $slug : (string) $courseId;
    }

    /** Student address for a course: /learn/{slug}, or the numeric id for un-slugged courses. */
    public static function learnLink(int $courseId): ?string
    {
        return $courseId > 0 ? '/learn/' . self::courseReference($courseId) : null;
    }

    public static function staff(string $title, string $message, string $type = 'general', ?string $link = null): void
    {
        $admins = Database::all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1");
        foreach ($admins as $admin) {
            self::user((int) $admin['id'], $title, $message, $type, $link);
        }
    }

    public static function staffEmail(string $title, string $message, ?string $link = null): void
    {
        if (!Mailer::isConfigured()) {
            error_log('Staff email notification was not sent because SMTP is not configured.');
            return;
        }

        $admins = Database::all("SELECT email FROM users WHERE role = 'admin' AND is_active = 1 AND email <> ''");
        if ($admins === []) {
            error_log('Staff email notification was not sent because there are no active administrator email addresses.');
            return;
        }

        $body = $message;
        if ($link !== null) {
            $body .= "\n\nOpen the admin panel: " . rtrim(APP_URL, '/') . $link;
        }
        foreach ($admins as $admin) {
            try {
                Mailer::sendMessage((string) $admin['email'], $title, $body);
            } catch (\Throwable $e) {
                error_log('Staff email notification failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Notify administrators and managers who hold `manage_courses`, linking
     * each role to its own course workspace.
     */
    public static function courseStaff(
        int $courseId,
        string $title,
        string $message,
        string $type = 'assessment',
        ?int $excludeUserId = null
    ): void {
        // Deep links follow the course name, the same address the browser uses.
        $reference = self::courseReference($courseId);

        $admins = Database::all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1");
        foreach ($admins as $admin) {
            if ($excludeUserId !== null && (int) $admin['id'] === $excludeUserId) continue;
            self::user((int) $admin['id'], $title, $message, $type, '/admin/courses/' . $reference, $courseId, 'course');
        }

        $managers = Database::all(
            "SELECT u.id, m.permissions FROM users u JOIN managers m ON m.user_id = u.id
             WHERE u.role = 'manager' AND u.is_active = 1"
        );
        foreach ($managers as $manager) {
            if ($excludeUserId !== null && (int) $manager['id'] === $excludeUserId) continue;
            $permissions = json_decode((string) ($manager['permissions'] ?? ''), true);
            if (is_array($permissions) && in_array('manage_courses', $permissions, true)) {
                self::user(
                    (int) $manager['id'],
                    $title,
                    $message,
                    $type,
                    '/manager/courses/' . $reference,
                    $courseId,
                    'course'
                );
            }
        }
    }
}
