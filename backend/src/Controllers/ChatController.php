<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\Request;
use Gira\Core\Response;

/**
 * Student ↔ staff messaging.
 *
 * Conversation membership is derived from roles: students may message active
 * administrators and managers; staff may message students and each other.
 */
final class ChatController
{
    public function threads(): void
    {
        $user = Auth::requireUser();
        $isStaff = $user['role'] === 'admin' || $user['role'] === 'manager';

        if ($isStaff) {
            $partners = Database::all(
                "SELECT id, full_name, email, role FROM users
                 WHERE role = 'student' AND is_active = 1
                 ORDER BY (SELECT MAX(created_at) FROM chat_messages m
                           WHERE (m.sender_id = users.id AND m.receiver_id = ?)
                              OR (m.receiver_id = users.id AND m.sender_id = ?)) DESC,
                          full_name ASC
                 LIMIT 60",
                [$user['id'], $user['id']]
            );
        } else {
            $partners = Database::all(
                "SELECT id, full_name, email, role FROM users
                 WHERE role IN ('admin','manager') AND is_active = 1
                 ORDER BY role ASC, full_name ASC"
            );
        }

        $threads = [];
        foreach ($partners as $partner) {
            $last = Database::one(
                'SELECT message, created_at, sender_id, is_read FROM chat_messages
                 WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
                 ORDER BY id DESC LIMIT 1',
                [$user['id'], (int) $partner['id'], (int) $partner['id'], $user['id']]
            );
            $unread = (int) Database::scalar(
                'SELECT COUNT(*) FROM chat_messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0',
                [(int) $partner['id'], $user['id']]
            );
            $threads[] = [
                'user_id' => (int) $partner['id'],
                'name' => $partner['full_name'] ?: $partner['email'],
                'role' => $partner['role'],
                'last_message' => $last['message'] ?? null,
                'last_message_at' => $last['created_at'] ?? null,
                'unread' => $unread,
            ];
        }

        Response::json(['threads' => $threads, 'mode' => $isStaff ? 'staff' : 'student']);
    }

    public function messages(array $params): void
    {
        $user = Auth::requireUser();
        $otherId = (int) $params['userId'];

        $other = Database::one('SELECT id, full_name, email, role, is_active FROM users WHERE id = ?', [$otherId]);
        if (!$other) {
            Response::notFound('This contact does not exist.');
        }
        $this->assertCanMessage($user, $other);

        Database::execute(
            'UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0',
            [$otherId, $user['id']]
        );

        $rows = Database::all(
            'SELECT id, sender_id, receiver_id, message, is_read, created_at FROM (
                SELECT id, sender_id, receiver_id, message, is_read, created_at FROM chat_messages
                WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
                ORDER BY id DESC LIMIT 200
             ) recent ORDER BY id ASC',
            [$user['id'], $otherId, $otherId, $user['id']]
        );

        Response::json([
            'contact' => [
                'user_id' => (int) $other['id'],
                'name' => $other['full_name'] ?: $other['email'],
                'role' => $other['role'],
            ],
            'messages' => array_map(static fn (array $m): array => [
                'id' => (int) $m['id'],
                'sender_id' => (int) $m['sender_id'],
                'receiver_id' => (int) $m['receiver_id'],
                'message' => $m['message'],
                'is_read' => (bool) $m['is_read'],
                'created_at' => $m['created_at'],
                'mine' => (int) $m['sender_id'] === $user['id'],
            ], $rows),
        ]);
    }

    public function send(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $receiverId = (int) ($data['receiver_id'] ?? 0);
        $message = trim((string) ($data['message'] ?? ''));

        if ($receiverId <= 0 || $message === '') {
            Response::error('A recipient and a message are required.', 422);
        }
        if (mb_strlen($message) > 5000) {
            Response::error('Messages must be 5,000 characters or fewer.', 422);
        }
        if ($receiverId === $user['id']) {
            Response::error('You cannot message yourself.', 422);
        }

        $other = Database::one('SELECT id, full_name, email, role, is_active FROM users WHERE id = ?', [$receiverId]);
        if (!$other) {
            Response::notFound('This contact does not exist.');
        }
        $this->assertCanMessage($user, $other);

        $id = Database::insert('chat_messages', [
            'sender_id' => $user['id'],
            'receiver_id' => $receiverId,
            'message' => $message,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Maintain the legacy conversation index for compatibility.
        $studentId = $user['role'] === 'student' ? $user['id'] : ($other['role'] === 'student' ? $receiverId : null);
        $staffId = $user['role'] === 'student' ? $receiverId : ($other['role'] === 'student' ? $user['id'] : null);
        if ($studentId !== null && $staffId !== null) {
            $existing = Database::one('SELECT id FROM chat_conversations WHERE student_id = ? AND admin_id = ?', [$studentId, $staffId]);
            if ($existing) {
                Database::update('chat_conversations', ['last_message_id' => $id, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $existing['id']]);
            } else {
                Database::insert('chat_conversations', [
                    'student_id' => $studentId,
                    'admin_id' => $staffId,
                    'last_message_id' => $id,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        Notify::user(
            $receiverId,
            'New message from ' . $user['full_name'],
            mb_substr($message, 0, 180),
            'chat',
            ($other['role'] === 'student' ? '/admin/chat' : '/chat')
        );

        Response::json([
            'id' => $id,
            'sender_id' => $user['id'],
            'receiver_id' => $receiverId,
            'message' => $message,
            'is_read' => false,
            'created_at' => date('Y-m-d H:i:s'),
            'mine' => true,
        ], 201);
    }

    /** @param array<string,mixed> $user @param array<string,mixed> $other */
    private function assertCanMessage(array $user, array $other): void
    {
        if ((int) $other['is_active'] !== 1) {
            Response::error('This contact is not available.', 403);
        }
        $userIsStaff = in_array($user['role'], ['admin', 'manager'], true);
        $otherIsStaff = in_array($other['role'], ['admin', 'manager'], true);
        if (!$userIsStaff && !$otherIsStaff) {
            Response::error('Students can only message institute staff.', 403);
        }
    }
}
