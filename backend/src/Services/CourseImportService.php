<?php

declare(strict_types=1);

namespace Gira\Services;

use Gira\Core\Audit;
use Gira\Core\Database;
use Gira\Core\Upload;
use Gira\Core\ValidationException;
use Throwable;

/**
 * Staged document-to-course import.
 *
 * Extraction and chapter detection never touch the curriculum. They produce a
 * proposal stored in `course_documents`; only an explicit confirmation writes
 * chapters and lessons to the course. This is what keeps a badly formatted
 * document from producing a broken live course.
 */
final class CourseImportService
{
    public const MAX_CHAPTERS = 200;

    /**
     * Store an uploaded document, extract it and stage a proposed structure.
     * @param array{name:string,type:string,tmp_name:string,error:int,size:int} $file
     * @return array<string,mixed> staged document payload
     */
    public static function stage(int $courseId, array $file, string $importMode, int $userId): array
    {
        $stored = Upload::store($file, 'course', $userId, 'course_document', null);
        $absolute = Upload::absolutePath((string) $stored['path']);
        $extension = strtolower(pathinfo((string) $stored['name'], PATHINFO_EXTENSION));
        $documentId = Database::insert('course_documents', [
            'course_id' => $courseId,
            'uploaded_file_id' => (int) $stored['id'],
            'original_name' => mb_substr((string) $stored['name'], 0, 255),
            'format' => mb_substr($extension, 0, 16),
            'file_size' => (int) $stored['size'],
            'status' => 'processing',
            'import_mode' => $importMode === 'whole' ? 'whole' : 'chapter',
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        try {
            $structure = self::analyse($absolute, (string) $stored['name']);
        } catch (Throwable $e) {
            Database::update('course_documents', [
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 2000),
                'warnings_json' => [mb_substr($e->getMessage(), 0, 2000)],
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$documentId]);
            Audit::log($userId, 'course.document_failed', 'course_document', $documentId, ['course_id' => $courseId]);
            throw new ValidationException($e->getMessage());
        }

        $importable = self::hasContent($structure['chapters']);
        Database::update('course_documents', [
            'status' => $importable ? 'processed' : 'failed',
            'storage_path' => self::storeStructure($documentId, $structure),
            'extracted_json' => null,
            'warnings_json' => array_values($structure['warnings']),
            'detected_chapters' => count($structure['chapters']),
            'error_message' => $importable ? null : 'No text could be extracted from this document.',
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$documentId]);

        Audit::log($userId, 'course.document_uploaded', 'course_document', $documentId, [
            'course_id' => $courseId,
            'chapters' => count($structure['chapters']),
            'importable' => $importable,
        ]);

        return self::show($documentId) ?? [];
    }

    /** @return array<string,mixed>|null */
    public static function show(int $documentId): ?array
    {
        $row = Database::one(
            'SELECT d.*, c.title AS course_title FROM course_documents d
             JOIN courses c ON c.id = d.course_id WHERE d.id = ? LIMIT 1',
            [$documentId]
        );
        if (!$row) {
            return null;
        }
        $structure = self::structure($row);
        return [
            'document' => self::present($row),
            'structure' => $structure,
            'warnings' => self::warnings($row, $structure),
            'importable' => self::hasContent($structure['chapters']) && $row['status'] === 'processed',
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function forCourse(int $courseId): array
    {
        $rows = Database::all(
            'SELECT d.*, c.title AS course_title FROM course_documents d
             JOIN courses c ON c.id = d.course_id
             WHERE d.course_id = ? AND d.status <> \'discarded\'
             ORDER BY d.created_at DESC, d.id DESC',
            [$courseId]
        );
        return array_map([self::class, 'present'], $rows);
    }

    /** Save administrator edits to the staged structure. */
    public static function updateStructure(int $documentId, array $structure): array
    {
        $row = self::row($documentId);
        if ($row['status'] === 'confirmed') {
            throw new ValidationException('This document has already been imported. Upload a new document to import again.');
        }
        $normalised = self::normaliseStructure($structure);
        Database::update('course_documents', [
            'status' => self::hasContent($normalised['chapters']) ? 'processed' : 'failed',
            'storage_path' => self::storeStructure($documentId, $normalised),
            'extracted_json' => null,
            'warnings_json' => array_values($normalised['warnings']),
            'detected_chapters' => count($normalised['chapters']),
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$documentId]);
        return self::show($documentId) ?? [];
    }

    /**
     * Write the confirmed structure into the course.
     * @return array<string,mixed>
     */
    public static function commit(int $documentId, ?array $structure, bool $replaceExisting, int $userId): array
    {
        $row = self::row($documentId);
        if (!in_array($row['status'], ['processed', 'confirmed'], true)) {
            throw new ValidationException('This document has no confirmed structure to import.');
        }
        $courseId = (int) $row['course_id'];
        $payload = $structure !== null ? self::normaliseStructure($structure) : self::structure($row);
        $chapters = array_values(array_filter($payload['chapters'], static fn (array $c): bool => ($c['include'] ?? true) !== false));
        if ($chapters === []) {
            throw new ValidationException('Select at least one chapter to import.');
        }
        if (count($chapters) > self::MAX_CHAPTERS) {
            throw new ValidationException('A single import is limited to ' . self::MAX_CHAPTERS . ' chapters. Split the document and import it in parts.');
        }

        $warnings = $payload['warnings'];
        $result = Database::transaction(function () use ($courseId, $documentId, $row, $chapters, $payload, $replaceExisting, $userId, &$warnings): array {
            $course = Database::one('SELECT id, title FROM courses WHERE id = ? FOR UPDATE', [$courseId]);
            if (!$course) {
                throw new ValidationException('The course no longer exists.');
            }

            $existingChapters = (int) Database::scalar('SELECT COUNT(*) FROM course_chapters WHERE course_id = ?', [$courseId]);
            $replace = $replaceExisting && $existingChapters > 0;
            if ($replace && self::hasStudentProgress($courseId)) {
                $replace = false;
                $warnings[] = 'Existing chapters were kept because students already have progress in this course. The new chapters were appended so no learning history is lost.';
            }

            if ($replace) {
                Database::execute('DELETE FROM course_chapters WHERE course_id = ?', [$courseId]);
                $existingChapters = 0;
            }

            $nextNumber = (int) Database::scalar('SELECT COALESCE(MAX(chapter_number),0) FROM course_chapters WHERE course_id = ?', [$courseId]) + 1;
            $nextOrder = (int) Database::scalar('SELECT COALESCE(MAX(display_order),0) FROM course_chapters WHERE course_id = ?', [$courseId]) + 1;
            $createdChapters = [];
            $lessonTotal = 0;

            foreach ($chapters as $chapter) {
                $title = trim((string) ($chapter['title'] ?? ''));
                if ($title === '') {
                    $title = 'Chapter ' . $nextNumber;
                }
                $chapterId = Database::insert('course_chapters', [
                    'course_id' => $courseId,
                    'chapter_number' => $nextNumber,
                    'title' => mb_substr($title, 0, 255),
                    'description' => mb_substr(trim((string) ($chapter['description'] ?? '')), 0, 2000),
                    'content' => (string) ($chapter['content'] ?? ''),
                    'learning_objectives' => json_encode(array_values((array) ($chapter['objectives'] ?? [])), JSON_UNESCAPED_UNICODE),
                    'source_document_id' => $documentId,
                    'lesson_count' => 0,
                    'is_active' => 1,
                    'is_published' => 1,
                    'display_order' => $nextOrder,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $createdChapters[] = $chapterId;

                $lessonOrder = 0;
                $lessonCount = 0;
                foreach ((array) ($chapter['lessons'] ?? []) as $lesson) {
                    if (($lesson['include'] ?? true) === false) {
                        continue;
                    }
                    $lessonTitle = trim((string) ($lesson['title'] ?? ''));
                    $lessonContent = (string) ($lesson['content'] ?? '');
                    if ($lessonTitle === '' && trim($lessonContent) === '') {
                        continue;
                    }
                    $lessonOrder++;
                    Database::insert('course_lessons', [
                        'chapter_id' => $chapterId,
                        'title' => mb_substr($lessonTitle !== '' ? $lessonTitle : 'Lesson ' . $lessonOrder, 0, 255),
                        'content' => $lessonContent,
                        'video_url' => null,
                        'duration' => isset($lesson['duration']) && $lesson['duration'] !== '' ? max(0, (int) $lesson['duration']) : null,
                        'display_order' => $lessonOrder,
                        'is_required' => 1,
                        'is_published' => 1,
                        'learning_objectives' => json_encode(array_values((array) ($lesson['objectives'] ?? [])), JSON_UNESCAPED_UNICODE),
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $lessonCount++;
                }
                $lessonTotal += $lessonCount;
                Database::execute('UPDATE course_chapters SET lesson_count = ? WHERE id = ?', [$lessonCount, $chapterId]);
                $nextNumber++;
                $nextOrder++;
            }

            $updates = [
                'content_version' => (int) Database::scalar('SELECT content_version FROM courses WHERE id = ?', [$courseId]) + 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            $detectedTitle = trim((string) ($payload['course_title'] ?? ''));
            if ($existingChapters === 0 && $detectedTitle !== '' && trim((string) $course['title']) === '') {
                $updates['title'] = mb_substr($detectedTitle, 0, 255);
            }
            Database::update('courses', $updates, 'id = ?', [$courseId]);

            Database::update('course_documents', [
                'status' => 'confirmed',
                'chapter_id' => count($createdChapters) === 1 && $row['import_mode'] === 'chapter' ? $createdChapters[0] : ($row['chapter_id'] ?? null),
                'imported_chapter_ids' => json_encode($createdChapters, JSON_UNESCAPED_UNICODE),
                'detected_chapters' => count($createdChapters),
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$documentId]);

            Audit::log($userId, 'course.document_imported', 'course_document', $documentId, [
                'course_id' => $courseId,
                'chapters' => count($createdChapters),
                'lessons' => $lessonTotal,
                'replaced' => $replace,
            ]);

            return [
                'chapters_created' => count($createdChapters),
                'lessons_created' => $lessonTotal,
                'chapter_ids' => $createdChapters,
                'replaced' => $replace,
            ];
        });

        $result['warnings'] = array_values(array_unique($warnings));
        return $result;
    }

    /**
     * Replace the source file of an existing staged document and re-extract it.
     * @param array{name:string,type:string,tmp_name:string,error:int,size:int} $file
     */
    public static function replaceFile(int $documentId, array $file, int $userId): array
    {
        $row = self::row($documentId);
        if ($row['status'] === 'confirmed') {
            throw new ValidationException('Imported documents are kept as an audit record. Upload a new document instead.');
        }
        $stored = Upload::store($file, 'course', $userId, 'course_document', null);
        $structure = self::analyse(Upload::absolutePath((string) $stored['path']), (string) $stored['name']);
        $importable = self::hasContent($structure['chapters']);

        self::deleteStructure($row);
        Database::update('course_documents', [
            'uploaded_file_id' => (int) $stored['id'],
            'original_name' => mb_substr((string) $stored['name'], 0, 255),
            'format' => strtolower(pathinfo((string) $stored['name'], PATHINFO_EXTENSION)),
            'file_size' => (int) $stored['size'],
            'status' => $importable ? 'processed' : 'failed',
            'storage_path' => self::storeStructure($documentId, $structure),
            'extracted_json' => null,
            'warnings_json' => array_values($structure['warnings']),
            'detected_chapters' => count($structure['chapters']),
            'error_message' => $importable ? null : 'No text could be extracted from this document.',
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$documentId]);

        Audit::log($userId, 'course.document_replaced', 'course_document', $documentId, ['course_id' => (int) $row['course_id']]);
        return self::show($documentId) ?? [];
    }

    public static function discard(int $documentId, int $userId): void
    {
        $row = self::row($documentId);
        self::deleteStructure($row);
        Database::update('course_documents', [
            'status' => 'discarded',
            'storage_path' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$documentId]);
        Audit::log($userId, 'course.document_discarded', 'course_document', $documentId, ['course_id' => (int) $row['course_id']]);
    }

    /** @return array<string,mixed> */
    private static function analyse(string $absolutePath, string $originalName): array
    {
        $extracted = DocumentTextExtractor::extract($absolutePath, $originalName);
        $detected = ChapterDetector::detect($extracted['blocks'], (string) $extracted['format']);
        $warnings = array_values(array_unique(array_merge(
            array_map('strval', (array) $extracted['warnings']),
            array_map('strval', (array) $detected['warnings'])
        )));

        $chapters = [];
        foreach ($detected['chapters'] as $index => $chapter) {
            $lessons = [];
            foreach ((array) ($chapter['lessons'] ?? []) as $lessonIndex => $lesson) {
                $lessons[] = [
                    'title' => (string) ($lesson['title'] ?? 'Lesson ' . ($lessonIndex + 1)),
                    'content' => (string) ($lesson['content'] ?? ''),
                    'objectives' => array_values((array) ($lesson['objectives'] ?? [])),
                    'duration' => isset($lesson['duration']) ? (int) $lesson['duration'] : null,
                    'include' => true,
                ];
            }
            $chapters[] = [
                'title' => (string) ($chapter['title'] ?? 'Chapter ' . ($index + 1)),
                'number' => isset($chapter['number']) ? (int) $chapter['number'] : null,
                'description' => (string) ($chapter['description'] ?? ''),
                'content' => (string) ($chapter['content'] ?? ''),
                'objectives' => array_values((array) ($chapter['objectives'] ?? [])),
                'lessons' => $lessons,
                'include' => true,
            ];
        }

        return self::utf8([
            'course_title' => $detected['course_title'] !== null ? (string) $detected['course_title'] : null,
            'format' => (string) $extracted['format'],
            'stats' => (array) $detected['stats'] + (array) $extracted['meta'],
            'chapters' => $chapters,
            'warnings' => $warnings,
        ]);
    }

    /**
     * Force every extracted string to valid UTF-8 up front.
     *
     * PDF text comes out of arbitrary font encodings; one invalid byte would
     * make the whole staged structure unencodable and unusable.
     * @param array<string,mixed> $value
     * @return array<string,mixed>
     */
    private static function utf8(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::utf8($item);
            } elseif (is_string($item) && !mb_check_encoding($item, 'UTF-8')) {
                $value[$key] = mb_scrub($item, 'UTF-8');
            }
        }
        return $value;
    }

    /** @return array<string,mixed> */
    private static function normaliseStructure(array $structure): array
    {
        $chapters = [];
        foreach ((array) ($structure['chapters'] ?? []) as $index => $chapter) {
            if (!is_array($chapter)) {
                continue;
            }
            $lessons = [];
            foreach ((array) ($chapter['lessons'] ?? []) as $lessonIndex => $lesson) {
                if (!is_array($lesson)) {
                    continue;
                }
                $lessons[] = [
                    'title' => mb_substr(trim((string) ($lesson['title'] ?? '')), 0, 255),
                    'content' => (string) ($lesson['content'] ?? ''),
                    'objectives' => array_values(array_filter(array_map(
                        static fn ($value): string => trim((string) $value),
                        (array) ($lesson['objectives'] ?? [])
                    ))),
                    'duration' => isset($lesson['duration']) && $lesson['duration'] !== '' ? max(0, (int) $lesson['duration']) : null,
                    'include' => ($lesson['include'] ?? true) !== false,
                ];
            }
            $chapters[] = [
                'title' => mb_substr(trim((string) ($chapter['title'] ?? '')), 0, 255),
                'number' => isset($chapter['number']) ? (int) $chapter['number'] : $index + 1,
                'description' => (string) ($chapter['description'] ?? ''),
                'content' => (string) ($chapter['content'] ?? ''),
                'objectives' => array_values(array_filter(array_map(
                    static fn ($value): string => trim((string) $value),
                    (array) ($chapter['objectives'] ?? [])
                ))),
                'lessons' => $lessons,
                'include' => ($chapter['include'] ?? true) !== false,
            ];
        }

        $warnings = array_values(array_filter(array_map(
            static fn ($value): string => trim((string) $value),
            (array) ($structure['warnings'] ?? [])
        )));

        return [
            'course_title' => isset($structure['course_title']) && trim((string) $structure['course_title']) !== ''
                ? mb_substr(trim((string) $structure['course_title']), 0, 255)
                : null,
            'format' => (string) ($structure['format'] ?? 'pdf'),
            'stats' => (array) ($structure['stats'] ?? []),
            'chapters' => $chapters,
            'warnings' => $warnings,
        ];
    }

    /** @param list<array<string,mixed>> $chapters */
    private static function hasContent(array $chapters): bool
    {
        foreach ($chapters as $chapter) {
            if (trim((string) ($chapter['content'] ?? '')) !== '') {
                return true;
            }
            foreach ((array) ($chapter['lessons'] ?? []) as $lesson) {
                if (trim((string) ($lesson['content'] ?? '')) !== '' || trim((string) ($lesson['title'] ?? '')) !== '') {
                    return true;
                }
            }
        }
        return false;
    }

    private static function hasStudentProgress(int $courseId): bool
    {
        $sections = (bool) Database::scalar(
            'SELECT usp.id FROM user_section_progress usp
             JOIN course_chapters cc ON cc.id = usp.section_id AND usp.section_type = \'chapter\'
             WHERE cc.course_id = ? LIMIT 1',
            [$courseId]
        );
        if ($sections) {
            return true;
        }
        if ((bool) Database::scalar('SELECT id FROM user_chapter_progress WHERE course_id = ? LIMIT 1', [$courseId])) {
            return true;
        }
        if ((bool) Database::scalar("SELECT id FROM user_quiz_attempts WHERE course_id = ? LIMIT 1", [$courseId])) {
            return true;
        }
        return (bool) Database::scalar(
            'SELECT usp.id FROM user_section_progress usp
             JOIN course_lessons cl ON cl.id = usp.section_id AND usp.section_type = \'lesson\'
             JOIN course_chapters cc ON cc.id = cl.chapter_id
             WHERE cc.course_id = ? LIMIT 1',
            [$courseId]
        );
    }

    /**
     * Keep the staged proposal as a private file beside the original upload.
     *
     * A large document produces a multi-megabyte JSON payload; writing that in
     * one longtext statement can exceed MariaDB's `max_allowed_packet`, so the
     * database row only records where the proposal is stored.
     * @param array<string,mixed> $structure
     */
    private static function storeStructure(int $documentId, array $structure): string
    {
        $json = json_encode($structure, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            throw new \RuntimeException('The extracted structure could not be encoded: ' . json_last_error_msg());
        }
        $relative = 'imports/course-document-' . $documentId . '.json';
        $absolute = Upload::absolutePath($relative);
        $directory = dirname($absolute);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('The staged-import directory could not be created.');
        }
        if (file_put_contents($absolute, $json, LOCK_EX) === false) {
            throw new \RuntimeException('The staged structure could not be written to storage.');
        }
        @chmod($absolute, 0640);
        return $relative;
    }

    /** @param array<string,mixed> $row */
    private static function deleteStructure(array $row): void
    {
        $path = (string) ($row['storage_path'] ?? '');
        if ($path === '') {
            return;
        }
        $absolute = Upload::absolutePath($path);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    /** @return array<string,mixed> */
    private static function row(int $documentId): array
    {
        $row = Database::one('SELECT * FROM course_documents WHERE id = ?', [$documentId]);
        if (!$row) {
            throw new ValidationException('The document could not be found.');
        }
        return $row;
    }

    /** @return array{chapters:list<array<string,mixed>>,course_title:?string,format:string,stats:array<string,mixed>,warnings:list<string>} */
    private static function structure(array $row): array
    {
        $decoded = null;
        $path = (string) ($row['storage_path'] ?? '');
        if ($path !== '') {
            $absolute = Upload::absolutePath($path);
            if (is_file($absolute)) {
                $decoded = json_decode((string) file_get_contents($absolute), true);
            }
        }
        if (!is_array($decoded)) {
            // Rows staged before large proposals moved to private storage.
            $decoded = json_decode((string) ($row['extracted_json'] ?? ''), true);
        }
        if (!is_array($decoded)) {
            $decoded = ['chapters' => [], 'warnings' => [], 'stats' => []];
        }
        $decoded['chapters'] = array_values((array) ($decoded['chapters'] ?? []));
        $decoded['warnings'] = array_values((array) ($decoded['warnings'] ?? []));
        $decoded['stats'] = (array) ($decoded['stats'] ?? []);
        $decoded['course_title'] = $decoded['course_title'] ?? null;
        $decoded['format'] = (string) ($decoded['format'] ?? $row['format'] ?? 'pdf');
        return $decoded;
    }

    /** @return array<string,mixed> */
    private static function present(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'course_id' => (int) $row['course_id'],
            'chapter_id' => $row['chapter_id'] !== null ? (int) $row['chapter_id'] : null,
            'uploaded_file_id' => $row['uploaded_file_id'] !== null ? (int) $row['uploaded_file_id'] : null,
            'original_name' => (string) $row['original_name'],
            'format' => (string) $row['format'],
            'file_size' => (int) $row['file_size'],
            'status' => (string) $row['status'],
            'import_mode' => (string) $row['import_mode'],
            'detected_chapters' => (int) $row['detected_chapters'],
            'error_message' => $row['error_message'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
            'imported_chapter_ids' => json_decode((string) ($row['imported_chapter_ids'] ?? '[]'), true) ?: [],
        ];
    }

    /** @return list<string> */
    private static function warnings(array $row, array $structure): array
    {
        $warnings = array_values((array) ($structure['warnings'] ?? []));
        $stored = json_decode((string) ($row['warnings_json'] ?? '[]'), true);
        if (is_array($stored)) {
            $warnings = array_merge($warnings, array_map('strval', $stored));
        }
        if (!empty($row['error_message'])) {
            $warnings[] = (string) $row['error_message'];
        }
        return array_values(array_unique(array_filter($warnings)));
    }
}
