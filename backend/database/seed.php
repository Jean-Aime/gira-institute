<?php

declare(strict_types=1);

/**
 * Idempotent demo accounts for local evaluation.
 *
 *   php backend/database/seed.php
 *
 * Existing accounts (notably admin@gira.com) are never modified. Only the
 * three demo addresses below are created when they are absent, so this script
 * is safe to run repeatedly against the institution database.
 */

require dirname(__DIR__) . '/config/config.php';
require dirname(__DIR__) . '/src/Core/Request.php';
require dirname(__DIR__) . '/src/Core/Response.php';
require dirname(__DIR__) . '/src/Core/Database.php';
require dirname(__DIR__) . '/src/Core/Reference.php';
require dirname(__DIR__) . '/src/Core/Settings.php';

use Gira\Core\Database;

$passwordHash = password_hash('GiraDemo#2026', PASSWORD_DEFAULT);

$accounts = [
    [
        'email' => 'demo.admin@gira.test',
        'full_name' => 'Demo Administrator',
        'role' => 'admin',
        'user_type' => 'staff',
        'permissions' => null,
    ],
    [
        'email' => 'demo.manager@gira.test',
        'full_name' => 'Demo Operations Manager',
        'role' => 'manager',
        'user_type' => 'staff',
        'permissions' => [
            'manage_courses',
            'manage_enrollments',
            'manage_orders',
            'manage_students',
            'manage_service_requests',
            'manage_payments',
            'view_analytics',
            'manage_messages',
            'chat',
        ],
    ],
    [
        'email' => 'demo.student@gira.test',
        'full_name' => 'Demo Student',
        'role' => 'student',
        'user_type' => 'student',
        'permissions' => null,
    ],
];

$created = 0;
$existing = 0;

foreach ($accounts as $account) {
    $found = Database::one('SELECT id, role FROM users WHERE LOWER(email) = ?', [$account['email']]);
    if ($found) {
        $existing++;
        echo "exists  {$account['email']} (role: {$found['role']})\n";
        continue;
    }

    $userId = Database::transaction(function () use ($account, $passwordHash): int {
        $base = explode('@', $account['email'])[0];
        $username = preg_replace('/[^a-z0-9._-]/', '', $base) ?: 'demo';
        $suffix = 0;
        while (Database::scalar('SELECT id FROM users WHERE username = ?', [$username])) {
            $username = $base . (++$suffix);
        }

        $id = Database::insert('users', [
            'username' => $username,
            'email' => $account['email'],
            'password' => $passwordHash,
            'role' => $account['role'],
            'full_name' => $account['full_name'],
            'first_name' => explode(' ', $account['full_name'])[0],
            'last_name' => explode(' ', $account['full_name'], 2)[1] ?? null,
            'user_type' => $account['user_type'],
            'is_approved' => 1,
            'is_active' => 1,
            'email_verified' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($account['role'] === 'manager') {
            $creator = (int) Database::scalar("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
            Database::insert('managers', [
                'user_id' => $id,
                'permissions' => json_encode($account['permissions'] ?? []),
                'created_by' => $creator > 0 ? $creator : $id,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $id;
    });

    $created++;
    echo "created {$account['email']} (id {$userId}, role {$account['role']})\n";
}

echo "\nDemo accounts use the password: GiraDemo#2026\n";
echo "Created: {$created}, already present: {$existing}\n";
