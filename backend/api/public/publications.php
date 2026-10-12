<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

$category = trim($_GET['category'] ?? '');
$search   = trim($_GET['search']   ?? '');

$where  = ['is_published = 1'];
$params = [];
if ($category) { $where[] = 'category = ?'; $params[] = $category; }
if ($search) {
    $where[] = '(title LIKE ? OR content LIKE ? OR excerpt LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$whereSQL = implode(' AND ', $where);

$publications = [];
$featured     = [];
try {
    $stmt = $conn->prepare("SELECT id, title, excerpt, content, category, author, featured_image, is_featured, created_at FROM publications WHERE $whereSQL ORDER BY is_featured DESC, created_at DESC");
    $stmt->execute($params);
    $publications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($publications as &$p) {
        $p['id']          = (int)$p['id'];
        $p['is_featured'] = (bool)$p['is_featured'];
        $p['excerpt']     = $p['excerpt'] ?: mb_substr(strip_tags($p['content']), 0, 150);
        unset($p['content']);
    }

    if (!$category && !$search) {
        $stmt = $conn->prepare("SELECT id, title, excerpt, content, category, author, featured_image, created_at FROM publications WHERE is_published=1 AND is_featured=1 ORDER BY created_at DESC LIMIT 3");
        $stmt->execute();
        $featured = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($featured as &$p) {
            $p['id']      = (int)$p['id'];
            $p['excerpt'] = $p['excerpt'] ?: mb_substr(strip_tags($p['content']), 0, 150);
            unset($p['content']);
        }
    }
} catch (PDOException $e) {}

echo json_encode(['publications' => $publications, 'featured' => $featured]);
