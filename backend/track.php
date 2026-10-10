<?php
session_start();
require_once 'config/database.php';
require_once 'includes/analytics.php';

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_type = $_POST['event_type'] ?? '';
    $data = [];
    
    if ($event_type === 'search') {
        $data['search_query'] = $_POST['query'] ?? '';
    } elseif ($event_type === 'click') {
        $data['page_url'] = $_POST['url'] ?? '';
        $data['page_title'] = $_POST['title'] ?? '';
    }
    
    trackEvent($conn, $event_type, $data);
    echo json_encode(['success' => true]);
}
?>
