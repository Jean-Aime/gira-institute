<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Upload;
use Gira\Core\ValidationException;
use Gira\Services\CourseImportService;
use Throwable;

/**
 * Document-to-course import.
 *
 * Every operation is gated by the course-management permission. Extraction is
 * staged, reviewable and reversible; nothing reaches students until the
 * administrator confirms the structure.
 */
final class CourseImportController
{
    public function index(array $params): void
    {
        Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        $this->requireCourse($courseId);
        Response::json(CourseImportService::forCourse($courseId));
    }

    public function show(array $params): void
    {
        Auth::requirePermission('manage_courses');
        $payload = CourseImportService::show((int) $params['id']);
        if ($payload === null) {
            Response::notFound('Document not found.');
        }
        Response::json($payload);
    }

    public function store(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        $this->requireCourse($courseId);

        $file = Request::file('file');
        if (!$file) {
            Response::error('Choose a PDF or DOCX document to upload.', 422, ['file' => 'A document is required.']);
        }
        $mode = Request::string('import_mode', 'chapter');
        if (!in_array($mode, ['whole', 'chapter'], true)) {
            $mode = 'chapter';
        }

        try {
            $payload = CourseImportService::stage($courseId, $file, $mode, (int) $admin['id']);
        } catch (ValidationException $e) {
            Response::error($e->getMessage(), 422, $e->fields());
        } catch (Throwable $e) {
            Response::error('The document could not be processed: ' . $e->getMessage(), 422);
        }
        Response::json($payload, 201);
    }

    public function update(array $params): void
    {
        Auth::requirePermission('manage_courses');
        $structure = Request::input('structure');
        if (!is_array($structure)) {
            Response::error('The reviewed structure is required.', 422, ['structure' => 'Send the edited chapter structure.']);
        }
        try {
            $payload = CourseImportService::updateStructure((int) $params['id'], $structure);
        } catch (ValidationException $e) {
            Response::error($e->getMessage(), 409, $e->fields());
        }
        Response::json($payload);
    }

    public function commit(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $structure = Request::input('structure');
        $replace = filter_var(Request::input('replace_existing', false), FILTER_VALIDATE_BOOLEAN);
        try {
            $result = CourseImportService::commit(
                (int) $params['id'],
                is_array($structure) ? $structure : null,
                $replace,
                (int) $admin['id']
            );
        } catch (ValidationException $e) {
            Response::error($e->getMessage(), 422, $e->fields());
        }
        Response::json($result, 201);
    }

    public function replaceFile(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $file = Request::file('file');
        if (!$file) {
            Response::error('Choose a replacement document.', 422, ['file' => 'A document is required.']);
        }
        try {
            $payload = CourseImportService::replaceFile((int) $params['id'], $file, (int) $admin['id']);
        } catch (ValidationException $e) {
            Response::error($e->getMessage(), 422, $e->fields());
        } catch (Throwable $e) {
            Response::error('The replacement document could not be processed: ' . $e->getMessage(), 422);
        }
        Response::json($payload);
    }

    public function destroy(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        try {
            CourseImportService::discard((int) $params['id'], (int) $admin['id']);
        } catch (ValidationException $e) {
            Response::notFound($e->getMessage());
        }
        Response::json(['discarded' => true]);
    }

    public function download(array $params): void
    {
        Auth::requirePermission('manage_courses');
        $row = Database::one(
            'SELECT d.original_name, f.disk_path, f.mime_type
             FROM course_documents d LEFT JOIN uploaded_files f ON f.id = d.uploaded_file_id
             WHERE d.id = ? LIMIT 1',
            [(int) $params['id']]
        );
        if (!$row || !$row['disk_path']) {
            Response::notFound('The source document is not available.');
        }
        Response::file(
            Upload::absolutePath((string) $row['disk_path']),
            (string) $row['original_name'],
            (string) ($row['mime_type'] ?: 'application/octet-stream')
        );
    }

    private function requireCourse(int $courseId): void
    {
        if (!Database::scalar('SELECT id FROM courses WHERE id = ?', [$courseId])) {
            Response::notFound('Course not found.');
        }
    }
}
