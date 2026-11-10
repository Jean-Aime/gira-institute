<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Audit;
use Gira\Core\Auth;
use Gira\Core\Csrf;
use Gira\Core\Database;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Validator;

final class AuthController
{
    public function register(): void
    {
        $data = Request::body();
        $errors = Validator::check($data, [
            'full_name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|min:8|max:72|confirmed:password_confirmation',
        ]);
        Validator::abortIfInvalid($errors);

        $email = strtolower(trim((string) $data['email']));
        $fullName = trim((string) $data['full_name']);
        if (Database::scalar('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1', [$email])) {
            Response::error('An account already exists with this email address.', 409, [
                'email' => 'This email is already registered. Try signing in instead.',
            ]);
        }

        $parts = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        $username = $this->uniqueUsername($email, $parts[0] ?? 'member');

        $userId = Database::insert('users', [
            'username' => $username,
            'email' => $email,
            'password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role' => Auth::ROLE_STUDENT,
            'full_name' => $fullName,
            'first_name' => $parts[0] ?? null,
            'last_name' => $parts[1] ?? null,
            'user_type' => 'student',
            'is_approved' => 1,
            'is_active' => 1,
            'email_verified' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $_SESSION['user_id'] = $userId;
        session_regenerate_id(true);
        Csrf::rotate();

        $row = Database::one('SELECT * FROM users WHERE id = ?', [$userId]);
        Audit::log($userId, 'account.register', 'user', $userId);

        Response::json([
            'user' => Auth::present($row ?? []),
            'csrf_token' => Csrf::token(),
        ], 201);
    }

    public function login(): void
    {
        $data = Request::body();
        $errors = Validator::check($data, [
            'email' => 'required|email',
            'password' => 'required',
        ]);
        Validator::abortIfInvalid($errors);

        $user = Auth::login(strtolower(trim((string) $data['email'])), (string) $data['password']);
        Csrf::rotate();
        Audit::log($user['id'], 'account.login', 'user', $user['id']);

        Response::json(['user' => $user, 'csrf_token' => Csrf::token()]);
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user) {
            Audit::log($user['id'], 'account.logout', 'user', $user['id']);
        }
        Auth::logout();
        Response::json(['signed_out' => true]);
    }

    public function me(): void
    {
        Response::json(['user' => Auth::user(), 'csrf_token' => Csrf::token()]);
    }

    public function changePassword(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $errors = Validator::check($data, [
            'current_password' => 'required',
            'new_password' => 'required|min:8|max:72|confirmed:new_password_confirmation',
        ]);
        Validator::abortIfInvalid($errors);

        $hash = Database::scalar('SELECT password FROM users WHERE id = ?', [$user['id']]);
        if (!is_string($hash) || !password_verify((string) $data['current_password'], $hash)) {
            Response::error('Your current password is incorrect.', 422, [
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        Database::execute('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?', [
            password_hash((string) $data['new_password'], PASSWORD_DEFAULT),
            $user['id'],
        ]);
        Audit::log($user['id'], 'account.password_changed', 'user', $user['id']);

        Response::json(['updated' => true]);
    }

    public function updateProfile(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $errors = Validator::check($data, [
            'full_name' => 'required|min:2|max:255',
            'phone' => 'max:20',
            'bio' => 'max:2000',
        ]);
        Validator::abortIfInvalid($errors);

        $fullName = trim((string) $data['full_name']);
        $parts = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        Database::update('users', [
            'full_name' => $fullName,
            'first_name' => $parts[0] ?? null,
            'last_name' => $parts[1] ?? null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'bio' => trim((string) ($data['bio'] ?? '')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$user['id']]);

        Audit::log($user['id'], 'account.profile_updated', 'user', $user['id']);
        Response::json(['user' => Auth::present(Database::one('SELECT * FROM users WHERE id = ?', [$user['id']]) ?? [])]);
    }

    private function uniqueUsername(string $email, string $firstName): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9]+/i', '', $firstName) ?: 'member');
        $base = mb_substr($base, 0, 20);
        $candidate = $base;
        $suffix = 0;
        while (Database::scalar('SELECT id FROM users WHERE username = ? LIMIT 1', [$candidate])) {
            $suffix++;
            $candidate = mb_substr($base, 0, 18) . $suffix . random_int(10, 99);
            if ($suffix > 20) {
                $candidate = 'member' . bin2hex(random_bytes(4));
                break;
            }
        }
        return $candidate;
    }
}
