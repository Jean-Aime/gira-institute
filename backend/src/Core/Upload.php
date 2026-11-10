<?php

declare(strict_types=1);

namespace Gira\Core;

use RuntimeException;

/**
 * Secure upload intake.
 *
 * Files are stored outside the document root with randomised names; the
 * database records the disk path and original name, and downloads are served
 * through an authorising endpoint (never by direct URL).
 */
final class Upload
{
    /** Allowed extension => MIME types. */
    private const ALLOWED = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'gif' => ['image/gif'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'docx' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain'],
        'xlsx' => ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'pptx' => ['application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'mp4' => ['video/mp4'],
        'webm' => ['video/webm'],
        'txt' => ['text/plain'],
        'csv' => ['text/plain', 'text/csv', 'application/csv'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
    ];

    private const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /**
     * @param array{name:string,type:string,tmp_name:string,error:int,size:int} $file
     * @return array{id:int,path:string,name:string,mime:string,size:int}
     */
    public static function store(
        array $file,
        string $bucket,
        int $ownerId,
        string $relatedType = 'general',
        ?int $relatedId = null,
        bool $imagesOnly = false
    ): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new ValidationException('The file could not be uploaded.');
        }
        $maxBytes = UPLOAD_MAX_MB * 1024 * 1024;
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            throw new ValidationException('Files must be smaller than ' . UPLOAD_MAX_MB . ' MB.');
        }

        $original = basename((string) $file['name']);
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$extension])) {
            throw new ValidationException('This file type is not permitted.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file((string) $file['tmp_name']);
        if (!in_array($mime, self::ALLOWED[$extension], true)) {
            throw new ValidationException('The file content does not match its extension.');
        }
        if ($imagesOnly && !in_array($mime, self::IMAGE_TYPES, true)) {
            throw new ValidationException('Please upload a JPG, PNG, WebP or GIF image.');
        }

        if (!preg_match('/^[a-z0-9-]{1,32}$/', $bucket)) {
            throw new RuntimeException('Invalid upload bucket.');
        }
        $directory = UPLOAD_PATH . '/' . $bucket . '/' . date('Y/m');
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Upload directory is not writable.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $directory . '/' . $storedName;
        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new RuntimeException('The uploaded file could not be saved.');
        }
        @chmod($target, 0640);

        $relative = $bucket . '/' . date('Y/m') . '/' . $storedName;
        $id = Database::insert('uploaded_files', [
            'disk_path' => $relative,
            'original_name' => mb_substr($original, 0, 255),
            'mime_type' => $mime,
            'size_bytes' => (int) $file['size'],
            'bucket' => $bucket,
            'owner_id' => $ownerId,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return ['id' => $id, 'path' => $relative, 'name' => $original, 'mime' => $mime, 'size' => (int) $file['size']];
    }

    public static function absolutePath(string $relative): string
    {
        $normalized = str_replace('\\', '/', $relative);
        if (str_contains($normalized, '..') || str_starts_with($normalized, '/')) {
            throw new RuntimeException('Invalid stored path.');
        }
        return UPLOAD_PATH . '/' . $normalized;
    }
}
