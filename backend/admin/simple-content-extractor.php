<?php
/**
 * Retired: the Word/PDF extractor for the module → unit → header model.
 *
 * It wrote `course_units (module_id, course_id, …)`, `course_headers (unit_id,
 * module_id, …)` and `course_modules.content`, columns the shipped schema does
 * not have (a unit belongs to a chapter, a header to a course, and a module
 * carries `description`). Every upload it accepted ended in a PDOException,
 * after the old rows had already been deleted for its "replace" behaviour.
 *
 * Nothing linked to it, and its job is done by the course builder and the
 * Word/PDF importers (`api/admin/extract-docx.php`, `api/admin/import-pdf.php`),
 * which write chapters and lessons. The URL answers honestly instead of
 * accepting an upload it cannot store.
 */

require_once __DIR__ . '/../includes/session.php';
checkAdmin();

header('Content-Type: application/json');

http_response_code(410);
echo json_encode([
    'success' => false,
    'error'   => 'This extractor has been retired.',
    'message' => 'Courses are built from chapters and lessons in the course builder, '
        . 'or imported from a Word/PDF document through the admin importer.',
]);
