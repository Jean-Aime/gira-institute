<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
}

$db   = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

/* ── GET ─────────────────────────────────────────────────── */
if ($method === 'GET') {
    $search   = trim($_GET['search'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $status   = $_GET['status'] ?? '';          // '' | '1' | '0'
    $page     = max(1, (int)($_GET['page'] ?? 1));
    $limit    = 20;
    $offset   = ($page - 1) * $limit;

    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[]  = '(name LIKE ? OR description LIKE ? OR category LIKE ?)';
        $like     = "%$search%";
        $params   = array_merge($params, [$like, $like, $like]);
    }
    if ($category !== '') {
        $where[]  = 'category = ?';
        $params[] = $category;
    }
    if ($status !== '') {
        $where[]  = 'is_active = ?';
        $params[] = (int)$status;
    }

    $sql = implode(' AND ', $where);

    $total = (int)$db->prepare("SELECT COUNT(*) FROM products WHERE $sql")
                     ->execute($params) ? $db->prepare("SELECT COUNT(*) FROM products WHERE $sql") : 0;
    $countStmt = $db->prepare("SELECT COUNT(*) FROM products WHERE $sql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $db->prepare("SELECT * FROM products WHERE $sql ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as &$p) {
        $p['id']             = (int)$p['id'];
        $p['price']          = (float)$p['price'];
        $p['stock_quantity'] = (int)$p['stock_quantity'];
        $p['is_active']      = (int)$p['is_active'];
    }

    // distinct categories for filter
    $cats = $db->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category")
               ->fetchAll(PDO::FETCH_COLUMN);

    // summary
    $sum = $db->query("SELECT
        COUNT(*) as total,
        SUM(is_active=1) as active,
        SUM(is_active=0) as inactive,
        SUM(stock_quantity) as total_stock,
        SUM(price * stock_quantity) as inventory_value
        FROM products")->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'products'   => $products,
        'total'      => $total,
        'pages'      => max(1, (int)ceil($total / $limit)),
        'page'       => $page,
        'categories' => $cats,
        'summary'    => $sum,
    ]);
    exit;
}

/* ── POST (create) ───────────────────────────────────────── */
if ($method === 'POST') {
    $image_url = '';
    if (!empty($_FILES['image']['tmp_name'])) {
        $dir = '../../uploads/products/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $ext      = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $filename = uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $dir . $filename)) {
            $image_url = 'uploads/products/' . $filename;
        }
    }

    $name     = trim($_POST['name']           ?? '');
    $desc     = trim($_POST['description']    ?? '');
    $price    = (float)($_POST['price']       ?? 0);
    $category = trim($_POST['category']       ?? '');
    $stock    = (int)($_POST['stock_quantity'] ?? 0);

    if (!$name) { http_response_code(422); echo json_encode(['error' => 'Name required']); exit; }

    $stmt = $db->prepare("INSERT INTO products (name, description, price, image_url, category, stock_quantity, is_active, created_at)
                          VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
    $stmt->execute([$name, $desc, $price, $image_url, $category, $stock]);
    echo json_encode(['id' => (int)$db->lastInsertId(), 'ok' => true]);
    exit;
}

/* ── PUT (update) ────────────────────────────────────────── */
if ($method === 'PUT') {
    // multipart PUT via POST override
    parse_str(file_get_contents('php://input'), $body);
    $id = (int)($_GET['id'] ?? $body['id'] ?? 0);
    if (!$id) { http_response_code(422); echo json_encode(['error' => 'ID required']); exit; }

    // fetch current
    $cur = $db->prepare("SELECT * FROM products WHERE id=?")->execute([$id])
        ? $db->prepare("SELECT * FROM products WHERE id=?") : null;
    $curStmt = $db->prepare("SELECT * FROM products WHERE id=?");
    $curStmt->execute([$id]);
    $cur = $curStmt->fetch(PDO::FETCH_ASSOC);
    if (!$cur) { http_response_code(404); echo json_encode(['error' => 'Not found']); exit; }

    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $name      = trim($data['name']           ?? $cur['name']);
    $desc      = trim($data['description']    ?? $cur['description']);
    $price     = (float)($data['price']       ?? $cur['price']);
    $category  = trim($data['category']       ?? $cur['category']);
    $stock     = (int)($data['stock_quantity'] ?? $cur['stock_quantity']);
    $is_active = isset($data['is_active']) ? (int)$data['is_active'] : (int)$cur['is_active'];
    $image_url = $cur['image_url'];

    $db->prepare("UPDATE products SET name=?, description=?, price=?, image_url=?, category=?, stock_quantity=?, is_active=?, updated_at=NOW() WHERE id=?")
       ->execute([$name, $desc, $price, $image_url, $category, $stock, $is_active, $id]);

    echo json_encode(['ok' => true]);
    exit;
}

/* ── DELETE (toggle active) ──────────────────────────────── */
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { http_response_code(422); echo json_encode(['error' => 'ID required']); exit; }
    // soft-delete: toggle is_active
    $db->prepare("UPDATE products SET is_active = 1 - is_active WHERE id=?")->execute([$id]);
    $row = $db->prepare("SELECT is_active FROM products WHERE id=?");
    $row->execute([$id]);
    echo json_encode(['is_active' => (int)$row->fetchColumn()]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
