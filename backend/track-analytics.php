<?php
// Disable error display for tracking endpoint
ini_set('display_errors', 0);
error_reporting(0);

require_once 'config/database.php';

// Get tracking data
$data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if data is JSON or form data
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    
    if (strpos($contentType, 'application/json') !== false) {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true) ?? [];
    } else {
        $data = $_POST;
    }
}

// Validate required fields
if (empty($data['session_id']) || empty($data['event_type'])) {
    http_response_code(400);
    exit;
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Get IP address
    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (strpos($ip_address, ',') !== false) {
        $ip_address = trim(explode(',', $ip_address)[0]);
    }
    
    // Get user agent
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Prepare data
    $session_id = $data['session_id'];
    $event_type = $data['event_type'];
    $page_url = $data['page_url'] ?? null;
    $search_query = $data['search_query'] ?? null;
    
    // Insert tracking data
    $stmt = $conn->prepare("INSERT INTO site_analytics 
        (session_id, ip_address, event_type, page_url, search_query, user_agent, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())");
    
    $stmt->execute([
        $session_id,
        $ip_address,
        $event_type,
        $page_url,
        $search_query,
        $user_agent
    ]);
    
    http_response_code(204); // Success, no content
    
} catch (Exception $e) {
    http_response_code(500);
}

exit;
