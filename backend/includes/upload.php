<?php
/**
 * Shared upload helper for the JSON API.
 *
 * One implementation for every admin upload (banners, publications, products,
 * team photos, resources). Each caller declares its own extension allowlist;
 * the helper additionally refuses anything that could ever execute, caps the
 * file size, verifies that claimed images really are images, and generates a
 * random file name (never the client-supplied one).
 *
 * Usage:
 *
 *     require_once __DIR__ . '/../../includes/upload.php';
 *     $saved = gira_store_upload($_FILES['image'] ?? [], '../../uploads/x/', ['jpg','png','webp'], 'img');
 *     if ($saved !== null) { $image = 'uploads/x/' . $saved; }
 */

/** Extensions that are refused even when the caller's allowlist is broad. */
const GIRA_FORBIDDEN_UPLOAD_EXTS = [
    'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar', 'pht', 'phtm',
    'shtml', 'cgi', 'pl', 'py', 'exe', 'com', 'bat', 'cmd', 'sh', 'js', 'mjs',
    'htaccess',
];

/** 25 MB cap for any single upload. */
const GIRA_MAX_UPLOAD_BYTES = 26214400;

if (!function_exists('gira_store_upload')) {

    /**
     * Validate and store an uploaded file.
     *
     * @param array    $file        One entry of $_FILES.
     * @param string   $targetDir   Directory to store into (created if missing).
     * @param string[] $allowedExts Lowercase extensions the caller accepts.
     * @param string   $prefix      File-name prefix for readability.
     *
     * @return string|null The stored file name, or null when the file is not
     *                     acceptable (callers then simply store no file).
     */
    function gira_store_upload(array $file, string $targetDir, array $allowedExts, string $prefix = 'upload'): ?string
    {
        if (!isset($file['tmp_name']) || !is_string($file['tmp_name']) || $file['tmp_name'] === '') {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > GIRA_MAX_UPLOAD_BYTES) {
            return null;
        }

        $original = (string)($file['name'] ?? '');
        $ext = strtolower((string)pathinfo($original, PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $allowedExts, true) || in_array($ext, GIRA_FORBIDDEN_UPLOAD_EXTS, true)) {
            return null;
        }

        // A claimed image must actually be an image; a renamed script fails here.
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)
            && @getimagesize($file['tmp_name']) === false
        ) {
            return null;
        }

        $dir = rtrim($targetDir, '/\\');
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return null;
        }

        $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        return move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name) ? $name : null;
    }
}
