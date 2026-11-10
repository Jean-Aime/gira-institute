<?php

declare(strict_types=1);

namespace Gira\Core;

/**
 * In-app notifications. Mail is queued through Mailer when SMTP is configured.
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
    public static function staff(string $title, string $message, string $type = 'general', ?string $link = null): void
    {
        $admins = Database::all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1");
        foreach ($admins as $admin) {
            self::user((int) $admin['id'], $title, $message, $type, $link);
        }
    }
}
