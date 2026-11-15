<?php

declare(strict_types=1);

/**
 * GIRA Institute API — front controller.
 *
 * All JSON endpoints live under /api. Static media uploaded by administrators
 * is served from /media. Every state-changing request requires a session-bound
 * CSRF token; authentication uses PHP sessions.
 */

require dirname(__DIR__) . '/config/config.php';

$autoload = dirname(__DIR__) . '/src/autoload.php';
if (is_file($autoload)) {
    require $autoload;
}

require __DIR__ . '/../src/Core/Request.php';
require __DIR__ . '/../src/Core/Response.php';
require __DIR__ . '/../src/Core/Database.php';
require __DIR__ . '/../src/Core/Csrf.php';
require __DIR__ . '/../src/Core/Auth.php';
require __DIR__ . '/../src/Core/Validator.php';
require __DIR__ . '/../src/Core/RateLimiter.php';
require __DIR__ . '/../src/Core/Audit.php';
require __DIR__ . '/../src/Core/Notify.php';
require __DIR__ . '/../src/Core/Upload.php';
require __DIR__ . '/../src/Core/Settings.php';
require __DIR__ . '/../src/Core/Reference.php';
require __DIR__ . '/../src/Core/ValidationException.php';
require __DIR__ . '/../src/Core/Router.php';

foreach (glob(__DIR__ . '/../src/Services/*.php') ?: [] as $service) {
    require $service;
}

foreach (glob(__DIR__ . '/../src/Controllers/*.php') ?: [] as $controller) {
    require $controller;
}

use Gira\Core\Auth;
use Gira\Core\Csrf;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Router;
use Gira\Core\ValidationException;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
header_remove('X-Powered-By');
if (Request::isSecure()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

/**
 * Defence in depth for browser state-changing requests. The session-bound CSRF
 * token remains the primary control; this additionally rejects an explicitly
 * foreign Origin so a future cookie-policy change cannot silently open the API
 * to cross-site writes.
 */
(static function (): void {
    if (in_array(Request::method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $origin = Request::header('Origin');
    if ($origin === null || $origin === '') {
        return; // Non-browser client; CSRF still applies.
    }
    $originHost = parse_url($origin, PHP_URL_HOST);
    if (APP_DEBUG && in_array($originHost, ['localhost', '127.0.0.1', '::1'], true)) {
        return;
    }
    $allowed = [rtrim(APP_URL, '/')];
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host !== '') {
        $allowed[] = (Request::isSecure() ? 'https://' : 'http://') . $host;
    }
    if (!in_array(rtrim($origin, '/'), $allowed, true)) {
        Response::error('The request origin is not permitted.', 403);
    }
})();

set_exception_handler(static function (\Throwable $e): void {
    if ($e instanceof ValidationException) {
        Response::error($e->getMessage(), 422, $e->fields());
    }
    error_log(sprintf(
        "[%s] %s: %s in %s:%d\n%s",
        date('c'),
        $e::class,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    ));
    $message = APP_DEBUG ? $e->getMessage() : 'An unexpected server error occurred.';
    Response::error($message, 500);
});

Auth::boot();
Csrf::requireValid();

$router = new Router();

// ---------------------------------------------------------------------------
// Public site
// ---------------------------------------------------------------------------
$router->get('/api/health', static fn () => Response::json(['status' => 'ok', 'environment' => APP_ENV]));
$router->get('/api/csrf', static fn () => Response::json(['token' => Csrf::token()]));

$router->get('/api/site', [\Gira\Controllers\SiteController::class, 'bootstrap']);
$router->post('/api/contact', [\Gira\Controllers\SiteController::class, 'contact']);
$router->post('/api/support', [\Gira\Controllers\SiteController::class, 'support']);
$router->post('/api/analytics/pageview', [\Gira\Controllers\SiteController::class, 'pageView']);
$router->get('/api/search', [\Gira\Controllers\SiteController::class, 'search']);
$router->get('/api/payment-methods', [\Gira\Controllers\SiteController::class, 'paymentMethods']);
$router->get('/api/certificates/verify/{number}', [\Gira\Controllers\SiteController::class, 'verifyCertificate']);

$router->get('/api/courses', [\Gira\Controllers\CatalogController::class, 'courses']);
$router->get('/api/courses/{course}', [\Gira\Controllers\CatalogController::class, 'course']);
$router->get('/api/course-categories', [\Gira\Controllers\CatalogController::class, 'courseCategories']);
$router->get('/api/services', [\Gira\Controllers\CatalogController::class, 'services']);
$router->get('/api/services/{service}', [\Gira\Controllers\CatalogController::class, 'service']);
$router->get('/api/service-categories', [\Gira\Controllers\CatalogController::class, 'serviceCategories']);
$router->get('/api/products', [\Gira\Controllers\CatalogController::class, 'products']);
$router->get('/api/products/{id}', [\Gira\Controllers\CatalogController::class, 'product']);
$router->get('/api/publications', [\Gira\Controllers\CatalogController::class, 'publications']);
$router->get('/api/publications/{id}', [\Gira\Controllers\CatalogController::class, 'publication']);

// ---------------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------------
$router->post('/api/auth/register', [\Gira\Controllers\AuthController::class, 'register']);
$router->post('/api/auth/login', [\Gira\Controllers\AuthController::class, 'login']);
$router->post('/api/auth/verify-email', [\Gira\Controllers\AuthController::class, 'verifyEmail']);
$router->post('/api/auth/resend-verification', [\Gira\Controllers\AuthController::class, 'resendVerification']);
$router->post('/api/auth/forgot-password', [\Gira\Controllers\AuthController::class, 'forgotPassword']);
$router->post('/api/auth/reset-password', [\Gira\Controllers\AuthController::class, 'resetPassword']);
$router->post('/api/auth/logout', [\Gira\Controllers\AuthController::class, 'logout']);
$router->get('/api/auth/me', [\Gira\Controllers\AuthController::class, 'me']);
$router->post('/api/auth/password', [\Gira\Controllers\AuthController::class, 'changePassword']);
$router->patch('/api/auth/profile', [\Gira\Controllers\AuthController::class, 'updateProfile']);

// ---------------------------------------------------------------------------
// Shared authenticated features
// ---------------------------------------------------------------------------
$router->get('/api/notifications', [\Gira\Controllers\AccountController::class, 'notifications']);
$router->post('/api/notifications/{id}/read', [\Gira\Controllers\AccountController::class, 'readNotification']);
$router->post('/api/notifications/read-all', [\Gira\Controllers\AccountController::class, 'readAllNotifications']);
$router->get('/api/chat/threads', [\Gira\Controllers\ChatController::class, 'threads']);
$router->get('/api/chat/threads/{userId}/messages', [\Gira\Controllers\ChatController::class, 'messages']);
$router->post('/api/chat/messages', [\Gira\Controllers\ChatController::class, 'send']);
$router->get('/api/files/{id}', [\Gira\Controllers\FileController::class, 'download']);
$router->get('/media/{path...}', [\Gira\Controllers\FileController::class, 'media']);

// ---------------------------------------------------------------------------
// Student / customer portal
// ---------------------------------------------------------------------------
$router->get('/api/me/dashboard', [\Gira\Controllers\StudentController::class, 'dashboard']);
$router->get('/api/me/courses', [\Gira\Controllers\StudentController::class, 'courses']);
$router->get('/api/me/courses/{courseId}', [\Gira\Controllers\StudentController::class, 'course']);
$router->get('/api/me/courses/{courseId}/progress', [\Gira\Controllers\StudentController::class, 'progress']);
$router->post('/api/me/courses/{courseId}/access', [\Gira\Controllers\StudentController::class, 'recordAccess']);
$router->post('/api/me/sections/{type}/{sectionId}/complete', [\Gira\Controllers\StudentController::class, 'completeSection']);
$router->post('/api/me/lessons/{lessonId}/complete', [\Gira\Controllers\StudentController::class, 'completeLesson']);
$router->get('/api/me/lessons/{lessonId}', [\Gira\Controllers\StudentController::class, 'lesson']);
$router->get('/api/me/quizzes/{quizId}', [\Gira\Controllers\StudentController::class, 'quiz']);
$router->get('/api/me/quizzes/{quizId}/attempts', [\Gira\Controllers\StudentController::class, 'quizAttempts']);
$router->post('/api/me/quizzes/{quizId}/start', [\Gira\Controllers\StudentController::class, 'startQuiz']);
$router->post('/api/me/quizzes/{quizId}/attempts', [\Gira\Controllers\StudentController::class, 'submitQuiz']);
$router->post('/api/me/enrollments', [\Gira\Controllers\StudentController::class, 'enroll']);
$router->get('/api/me/orders', [\Gira\Controllers\StudentController::class, 'orders']);
$router->get('/api/me/orders/{id}', [\Gira\Controllers\StudentController::class, 'order']);
$router->post('/api/me/orders/{id}/payment', [\Gira\Controllers\StudentController::class, 'declarePayment']);
$router->get('/api/me/invoices/{id}', [\Gira\Controllers\OrderController::class, 'invoice']);
$router->post('/api/me/product-orders', [\Gira\Controllers\OrderController::class, 'createProductOrder']);
$router->get('/api/me/product-orders', [\Gira\Controllers\OrderController::class, 'productOrders']);
$router->get('/api/me/service-requests', [\Gira\Controllers\StudentController::class, 'serviceRequests']);
$router->post('/api/me/service-requests', [\Gira\Controllers\StudentController::class, 'createServiceRequest']);
$router->get('/api/me/service-requests/{id}', [\Gira\Controllers\StudentController::class, 'serviceRequest']);
$router->post('/api/me/service-requests/{id}/payments', [\Gira\Controllers\StudentController::class, 'payServiceRequest']);
$router->get('/api/me/resources', [\Gira\Controllers\StudentController::class, 'resources']);
$router->post('/api/me/resources/{id}/read', [\Gira\Controllers\StudentController::class, 'readResource']);
$router->get('/api/me/zoom', [\Gira\Controllers\StudentController::class, 'zoomClasses']);
$router->post('/api/me/zoom/{id}/rsvp', [\Gira\Controllers\StudentController::class, 'rsvpZoom']);
$router->get('/api/me/certificates', [\Gira\Controllers\StudentController::class, 'certificates']);

// ---------------------------------------------------------------------------
// Administrator portal
// ---------------------------------------------------------------------------
$router->get('/api/admin/dashboard', [\Gira\Controllers\AdminController::class, 'dashboard']);
$router->get('/api/admin/analytics', [\Gira\Controllers\AdminController::class, 'analytics']);
$router->get('/api/admin/audit', [\Gira\Controllers\AdminController::class, 'auditLog']);

$router->get('/api/admin/orders', [\Gira\Controllers\AdminController::class, 'orders']);
$router->get('/api/admin/orders/{id}', [\Gira\Controllers\AdminController::class, 'order']);
$router->get('/api/admin/payments/queue', [\Gira\Controllers\AdminController::class, 'paymentQueue']);
$router->post('/api/admin/orders/{id}/payment', [\Gira\Controllers\AdminController::class, 'updateOrderPayment']);
$router->post('/api/admin/orders/{id}/status', [\Gira\Controllers\AdminController::class, 'updateOrderStatus']);

$router->get('/api/admin/students', [\Gira\Controllers\AdminController::class, 'students']);
$router->get('/api/admin/students/{id}', [\Gira\Controllers\AdminController::class, 'student']);
$router->patch('/api/admin/students/{id}', [\Gira\Controllers\AdminController::class, 'updateStudent']);

$router->get('/api/admin/enrollments', [\Gira\Controllers\AdminController::class, 'enrollments']);
$router->patch('/api/admin/enrollments/{id}', [\Gira\Controllers\AdminController::class, 'updateEnrollment']);

$router->get('/api/admin/managers', [\Gira\Controllers\AdminController::class, 'managers']);
$router->post('/api/admin/managers', [\Gira\Controllers\AdminController::class, 'createManager']);
$router->patch('/api/admin/managers/{id}', [\Gira\Controllers\AdminController::class, 'updateManager']);
$router->post('/api/admin/managers/{id}/toggle', [\Gira\Controllers\AdminController::class, 'toggleManager']);

$router->get('/api/admin/messages', [\Gira\Controllers\AdminController::class, 'messages']);
$router->patch('/api/admin/messages/{id}', [\Gira\Controllers\AdminController::class, 'updateMessage']);
$router->post('/api/admin/support-tickets/{id}/reply', [\Gira\Controllers\AdminController::class, 'replySupportTicket']);

// Manager portal uses the same permission-checked staff operations.
$router->get('/api/manager/dashboard', [\Gira\Controllers\AdminController::class, 'dashboard']);

$router->get('/api/admin/service-requests', [\Gira\Controllers\AdminController::class, 'serviceRequests']);
$router->get('/api/admin/service-requests/{id}', [\Gira\Controllers\AdminController::class, 'serviceRequest']);
$router->patch('/api/admin/service-requests/{id}', [\Gira\Controllers\AdminController::class, 'updateServiceRequest']);
$router->post('/api/admin/service-requests/{id}/updates', [\Gira\Controllers\AdminController::class, 'addServiceRequestUpdate']);
$router->post('/api/admin/service-requests/{id}/deliverables', [\Gira\Controllers\AdminController::class, 'uploadDeliverable']);

$router->get('/api/admin/service-payments', [\Gira\Controllers\AdminController::class, 'servicePayments']);
$router->post('/api/admin/service-payments/{id}/confirm', [\Gira\Controllers\AdminController::class, 'confirmServicePayment']);
$router->get('/api/admin/product-orders', [\Gira\Controllers\AdminController::class, 'productOrders']);
$router->patch('/api/admin/product-orders/{id}', [\Gira\Controllers\AdminController::class, 'updateProductOrder']);

$router->get('/api/admin/settings', [\Gira\Controllers\AdminController::class, 'getSettings']);
$router->put('/api/admin/settings', [\Gira\Controllers\AdminController::class, 'updateSettings']);

$router->post('/api/admin/uploads', [\Gira\Controllers\AdminController::class, 'upload']);

// Course builder
$router->get('/api/admin/courses/{course}/builder', [\Gira\Controllers\CourseBuilderController::class, 'show']);
$router->post('/api/admin/courses/{id}/chapters', [\Gira\Controllers\CourseBuilderController::class, 'createChapter']);
$router->patch('/api/admin/chapters/{id}', [\Gira\Controllers\CourseBuilderController::class, 'updateChapter']);
$router->delete('/api/admin/chapters/{id}', [\Gira\Controllers\CourseBuilderController::class, 'deleteChapter']);
$router->post('/api/admin/chapters/{id}/lessons', [\Gira\Controllers\CourseBuilderController::class, 'createLesson']);
$router->patch('/api/admin/lessons/{id}', [\Gira\Controllers\CourseBuilderController::class, 'updateLesson']);
$router->delete('/api/admin/lessons/{id}', [\Gira\Controllers\CourseBuilderController::class, 'deleteLesson']);
$router->post('/api/admin/lessons/{id}/quizzes', [\Gira\Controllers\CourseBuilderController::class, 'createQuiz']);
$router->put('/api/admin/quizzes/{id}', [\Gira\Controllers\CourseBuilderController::class, 'updateQuiz']);
$router->delete('/api/admin/quizzes/{id}', [\Gira\Controllers\CourseBuilderController::class, 'deleteQuiz']);
$router->post('/api/admin/courses/{id}/quizzes', [\Gira\Controllers\CourseBuilderController::class, 'createCourseQuiz']);
$router->post('/api/admin/chapters/{id}/quizzes', [\Gira\Controllers\CourseBuilderController::class, 'createChapterQuiz']);
$router->post('/api/admin/quizzes/{id}/duplicate', [\Gira\Controllers\CourseBuilderController::class, 'duplicateQuiz']);
$router->post('/api/admin/quizzes/{id}/move', [\Gira\Controllers\CourseBuilderController::class, 'moveQuiz']);
$router->post('/api/admin/courses/{id}/reorder-chapters', [\Gira\Controllers\CourseBuilderController::class, 'reorderChapters']);
$router->post('/api/admin/chapters/{id}/reorder', [\Gira\Controllers\CourseBuilderController::class, 'reorderChapterItems']);
$router->post('/api/admin/lessons/{id}/move', [\Gira\Controllers\CourseBuilderController::class, 'moveLesson']);
$router->patch('/api/admin/courses/{id}/publish', [\Gira\Controllers\CourseBuilderController::class, 'updateCourseStatus']);
$router->post('/api/admin/courses/{id}/resources', [\Gira\Controllers\CourseBuilderController::class, 'createResource']);
$router->delete('/api/admin/course-resources/{id}', [\Gira\Controllers\CourseBuilderController::class, 'deleteResource']);

// Document import (staged: extract, review, confirm)
$router->get('/api/admin/courses/{id}/documents', [\Gira\Controllers\CourseImportController::class, 'index']);
$router->post('/api/admin/courses/{id}/documents', [\Gira\Controllers\CourseImportController::class, 'store']);
$router->get('/api/admin/documents/{id}', [\Gira\Controllers\CourseImportController::class, 'show']);
$router->patch('/api/admin/documents/{id}', [\Gira\Controllers\CourseImportController::class, 'update']);
$router->delete('/api/admin/documents/{id}', [\Gira\Controllers\CourseImportController::class, 'destroy']);
$router->post('/api/admin/documents/{id}/import', [\Gira\Controllers\CourseImportController::class, 'commit']);
$router->post('/api/admin/documents/{id}/file', [\Gira\Controllers\CourseImportController::class, 'replaceFile']);
$router->get('/api/admin/documents/{id}/download', [\Gira\Controllers\CourseImportController::class, 'download']);

// Learning progress monitoring and assessment review
$router->get('/api/admin/courses/{id}/students', [\Gira\Controllers\LearningProgressController::class, 'students']);
$router->get('/api/admin/courses/{id}/students/{userId}', [\Gira\Controllers\LearningProgressController::class, 'student']);
$router->get('/api/admin/courses/{id}/analytics', [\Gira\Controllers\LearningProgressController::class, 'analytics']);
$router->get('/api/admin/courses/{id}/quiz-attempts', [\Gira\Controllers\LearningProgressController::class, 'attempts']);
$router->post('/api/admin/quiz-attempts/{id}/review', [\Gira\Controllers\LearningProgressController::class, 'reviewAttempt']);

// Generic, whitelisted content administration
$router->get('/api/admin/{resource}', [\Gira\Controllers\ContentAdminController::class, 'index']);
$router->post('/api/admin/{resource}', [\Gira\Controllers\ContentAdminController::class, 'store']);
$router->get('/api/admin/{resource}/{id}', [\Gira\Controllers\ContentAdminController::class, 'show']);
$router->put('/api/admin/{resource}/{id}', [\Gira\Controllers\ContentAdminController::class, 'update']);
$router->patch('/api/admin/{resource}/{id}', [\Gira\Controllers\ContentAdminController::class, 'update']);
$router->delete('/api/admin/{resource}/{id}', [\Gira\Controllers\ContentAdminController::class, 'destroy']);

$router->dispatch();
