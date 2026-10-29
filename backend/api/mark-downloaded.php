<?php
/**
 * Retired: download tracking for `shared_documents`.
 *
 * That table does not exist on any installed database — the document-sharing
 * feature it belonged to was replaced by course/service resources
 * (`api/student/resources.php`, `api/admin/resources.php`). Nothing in the SPA
 * or the legacy pages calls this endpoint, so it only ever produced a 500 when
 * something old tried it.
 *
 * `share-document.php` already answers the same question; this stub keeps the
 * URL honest rather than deleting it and leaving a 404 behind.
 */

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json');

http_response_code(410);
echo json_encode([
    'success' => false,
    'error'   => 'This endpoint has been retired.',
    'message' => 'shared_documents no longer exists. Resource downloads are recorded by the resources API.',
]);
