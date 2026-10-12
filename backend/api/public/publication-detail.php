<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }

try {
    $stmt = $conn->prepare("SELECT id, title, excerpt, content, category, author, featured_image, attachment_path, views_count, is_featured, created_at FROM publications WHERE id=? AND is_published=1");
    $stmt->execute([$id]);
    $pub = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $pub = null; }

if (!$pub) { http_response_code(404); echo json_encode(['error' => 'Not found']); exit; }

try { $conn->prepare("UPDATE publications SET views_count = views_count + 1 WHERE id=?")->execute([$id]); } catch (PDOException $e) {}

$pub['id']          = (int)$pub['id'];
$pub['views_count'] = (int)$pub['views_count'];
$pub['is_featured'] = (bool)$pub['is_featured'];

$images = [];
try {
    $stmt = $conn->prepare("SELECT image_path FROM publication_images WHERE publication_id=? ORDER BY display_order");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {}

$related = [];
try {
    $stmt = $conn->prepare("SELECT id, title, featured_image, category, created_at FROM publications WHERE category=? AND id!=? AND is_published=1 ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$pub['category'], $id]);
    $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($related as &$r) $r['id'] = (int)$r['id'];
} catch (PDOException $e) {}

echo json_encode(['publication' => $pub, 'images' => $images, 'related' => $related]);
