<?php
/**
 * Shared notification writer.
 *
 * Two notification schemas exist in the wild:
 *
 *  - canonical (backend/migrations/create_notifications.sql): type/title/body/link
 *  - legacy (older installs): type ENUM/title/message/related_id/related_type
 *
 * `CREATE TABLE IF NOT EXISTS` cannot upgrade an existing table, so writes must
 * adapt to whichever columns are present instead of assuming the canonical shape.
 * Failures never bubble up: a missing or drifted notifications table must not
 * break order fulfilment.
 */

if (!function_exists('notify_user')) {
    /**
     * Persist a notification for one user, using the columns that actually exist.
     *
     * @param string $type  Canonical type, e.g. order_approved / order_shipped.
     * @param string $body  Longer message (stored in `body`, or `message` on legacy installs).
     * @param string $link  In-app target (ignored by legacy installs).
     */
    function notify_user(
        PDO $conn,
        int $userId,
        string $type,
        string $title,
        string $body,
        string $link
    ): void {
        static $columns = null;

        try {
            if ($columns === null) {
                try {
                    $columns = array_column(
                        $conn->query('SHOW COLUMNS FROM notifications')->fetchAll(PDO::FETCH_ASSOC),
                        'Field'
                    );
                } catch (Throwable $e) {
                    // No notifications table at all — create the canonical one.
                    $conn->exec("
                        CREATE TABLE IF NOT EXISTS `notifications` (
                            `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                            `user_id`    INT UNSIGNED NOT NULL,
                            `type`       VARCHAR(50)  NOT NULL,
                            `title`      VARCHAR(255) NOT NULL,
                            `body`       VARCHAR(500) NOT NULL DEFAULT '',
                            `link`       VARCHAR(255) NOT NULL DEFAULT '',
                            `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
                            `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                            PRIMARY KEY (`id`),
                            KEY `idx_user_read` (`user_id`, `is_read`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                    ");
                    $columns = ['id', 'user_id', 'type', 'title', 'body', 'link', 'is_read', 'created_at'];
                }
            }

            if (in_array('body', $columns, true)) {
                $conn->prepare(
                    'INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)'
                )->execute([$userId, $type, $title, $body, $link]);
                return;
            }

            if (in_array('message', $columns, true)) {
                // Legacy enum only accepts order / payment / course / system.
                $legacyType = str_contains($type, 'course') || $type === 'enrollment_active'
                    ? 'course'
                    : (str_contains($type, 'payment') ? 'payment' : 'order');

                $conn->prepare(
                    'INSERT INTO notifications (user_id, type, title, message, related_type) VALUES (?, ?, ?, ?, ?)'
                )->execute([$userId, $legacyType, $title, $body, $type]);
            }
        } catch (Throwable $e) {
            // Best effort by design.
        }
    }
}
