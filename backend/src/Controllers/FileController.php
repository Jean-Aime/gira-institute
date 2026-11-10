<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Upload;

/** Authorised delivery of uploaded files. Stored files are never web-addressable. */
final class FileController
{
    public function download(array $params): void
    {
        $user = Auth::requireUser();
        $file = Database::one('SELECT * FROM uploaded_files WHERE id = ?', [(int) $params['id']]);
        if (!$file) {
            Response::notFound('File not found.');
        }
        if (!$this->mayAccess($user, $file)) {
            Response::error('You are not authorised to download this file.', 403);
        }
        Response::file(Upload::absolutePath((string) $file['disk_path']), (string) $file['original_name'], (string) $file['mime_type']);
    }

    /** Public images referenced by catalog content (course images, banners, etc). */
    public function media(array $params): void
    {
        $relative = ltrim((string) $params['path'], '/');
        if (str_contains($relative, '..') || !str_starts_with($relative, 'public/')) {
            Response::notFound('Media not found.');
        }
        $path = Upload::absolutePath($relative);
        if (!is_file($path)) {
            Response::notFound('Media not found.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!str_starts_with($mime, 'image/') && $mime !== 'application/pdf') {
            Response::notFound('Media not found.');
        }
        Response::stream($path, $mime);
    }

    /** @param array<string,mixed> $user @param array<string,mixed> $file */
    private function mayAccess(array $user, array $file): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }
        if ((int) ($file['owner_id'] ?? 0) === $user['id']) {
            return true;
        }
        if ($user['role'] === 'manager' && Auth::isStaff()) {
            return true;
        }
        if ($file['bucket'] === 'public') {
            return true;
        }

        $relatedId = (int) ($file['related_id'] ?? 0);
        return match ($file['bucket']) {
            'course' => (bool) Database::scalar(
                'SELECT id FROM enrollments WHERE user_id = ? AND course_id = ? AND access_granted = 1 LIMIT 1',
                [$user['id'], $relatedId]
            ),
            'service' => (bool) Database::scalar(
                'SELECT id FROM service_requests WHERE id = ? AND user_id = ? LIMIT 1',
                [$relatedId, $user['id']]
            ),
            'order' => (bool) Database::scalar(
                'SELECT id FROM orders WHERE id = ? AND user_id = ? LIMIT 1',
                [$relatedId, $user['id']]
            ),
            'resource' => (bool) Database::scalar(
                'SELECT id FROM shared_resources WHERE id = ? AND student_id = ? LIMIT 1',
                [$relatedId, $user['id']]
            ),
            default => false,
        };
    }
}
