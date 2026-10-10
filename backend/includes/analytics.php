<?php
function trackEvent($conn, $event_type, $data = []) {
    $stmt = $conn->prepare("INSERT INTO site_analytics (event_type, page_url, page_title, search_query, user_id, ip_address, user_agent, referrer, session_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->execute([
        $event_type,
        $data['page_url'] ?? $_SERVER['REQUEST_URI'] ?? null,
        $data['page_title'] ?? null,
        $data['search_query'] ?? null,
        $_SESSION['user_id'] ?? null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        $_SERVER['HTTP_REFERER'] ?? null,
        session_id()
    ]);
}
?>
