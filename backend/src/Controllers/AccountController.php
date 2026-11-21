<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Request;
use Gira\Core\Response;

final class AccountController
{
    public function notifications(): void
    {
        $user = Auth::requireUser();
        $rows = Database::all(
            'SELECT id, title, message, type, link, related_id, related_type, is_read, created_at
             FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50',
            [$user['id']]
        );
        Response::json([
            'items' => array_map(static fn (array $r): array => [
                'id' => (int) $r['id'],
                'title' => $r['title'],
                'message' => $r['message'],
                'type' => $r['type'],
                'link' => $r['link'],
                'is_read' => (bool) $r['is_read'],
                'created_at' => $r['created_at'],
            ], $rows),
            'unread' => (int) Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]),
        ]);
    }

    public function readNotification(array $params): void
    {
        $user = Auth::requireUser();
        Database::execute(
            'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?',
            [(int) $params['id'], $user['id']]
        );
        Response::json(['read' => true]);
    }

    public function readAllNotifications(): void
    {
        $user = Auth::requireUser();
        Database::execute('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$user['id']]);
        Response::json(['read' => true]);
    }
}
