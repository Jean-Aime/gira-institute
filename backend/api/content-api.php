<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

$action = $_GET['action'] ?? '';
$courseId = $_GET['course_id'] ?? 0;
$userId = $_SESSION['user_id'] ?? 0;

switch ($action) {
    case 'get_structure':
        echo json_encode(getCourseStructure($db, $courseId, $userId));
        break;
    
    case 'get_content':
        $type = $_GET['type'] ?? '';
        $id = $_GET['id'] ?? 0;
        echo json_encode(getContent($db, $type, $id, $userId, $courseId));
        break;
    
    case 'mark_completed':
        $type = $_POST['type'] ?? '';
        $id = $_POST['id'] ?? 0;
        echo json_encode(markCompleted($db, $userId, $courseId, $type, $id));
        break;
    
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function getCourseStructure($db, $courseId, $userId) {
    $structure = [];
    
    // Get modules
    $stmt = $db->prepare("SELECT m.*, 
                         (SELECT COUNT(*) FROM user_progress up WHERE up.user_id = ? AND up.course_id = ? AND up.content_type = 'module' AND up.content_id = m.id AND up.is_completed = 1) as is_completed
                         FROM course_modules m WHERE m.course_id = ? ORDER BY m.display_order");
    $stmt->execute([$userId, $courseId, $courseId]);
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($modules as $module) {
        $moduleData = [
            'id' => $module['id'],
            'title' => $module['title'],
            'type' => 'module',
            'is_completed' => (bool)$module['is_completed'],
            'units' => [],
            'headers' => []
        ];
        
        // Get units for this module
        $stmt = $db->prepare("SELECT u.*, 
                             (SELECT COUNT(*) FROM user_progress up WHERE up.user_id = ? AND up.course_id = ? AND up.content_type = 'unit' AND up.content_id = u.id AND up.is_completed = 1) as is_completed
                             FROM course_units u WHERE u.module_id = ? ORDER BY u.display_order");
        $stmt->execute([$userId, $courseId, $module['id']]);
        $units = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($units as $unit) {
            $unitData = [
                'id' => $unit['id'],
                'title' => $unit['title'],
                'type' => 'unit',
                'is_completed' => (bool)$unit['is_completed'],
                'headers' => []
            ];
            
            // Get headers for this unit
            $stmt = $db->prepare("SELECT h.*, 
                                 (SELECT COUNT(*) FROM user_progress up WHERE up.user_id = ? AND up.course_id = ? AND up.content_type = 'header' AND up.content_id = h.id AND up.is_completed = 1) as is_completed
                                 FROM course_headers h WHERE h.unit_id = ? ORDER BY h.display_order");
            $stmt->execute([$userId, $courseId, $unit['id']]);
            $headers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($headers as $header) {
                $unitData['headers'][] = [
                    'id' => $header['id'],
                    'title' => $header['title'],
                    'type' => 'header',
                    'level' => $header['level'],
                    'is_completed' => (bool)$header['is_completed']
                ];
            }
            
            $moduleData['units'][] = $unitData;
        }
        
        // Get direct headers for this module (not under units)
        $stmt = $db->prepare("SELECT h.*, 
                             (SELECT COUNT(*) FROM user_progress up WHERE up.user_id = ? AND up.course_id = ? AND up.content_type = 'header' AND up.content_id = h.id AND up.is_completed = 1) as is_completed
                             FROM course_headers h WHERE h.module_id = ? AND h.unit_id IS NULL ORDER BY h.display_order");
        $stmt->execute([$userId, $courseId, $module['id']]);
        $headers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($headers as $header) {
            $moduleData['headers'][] = [
                'id' => $header['id'],
                'title' => $header['title'],
                'type' => 'header',
                'level' => $header['level'],
                'is_completed' => (bool)$header['is_completed']
            ];
        }
        
        $structure[] = $moduleData;
    }
    
    // If no modules, get direct headers
    if (empty($structure)) {
        $stmt = $db->prepare("SELECT h.*, 
                             (SELECT COUNT(*) FROM user_progress up WHERE up.user_id = ? AND up.course_id = ? AND up.content_type = 'header' AND up.content_id = h.id AND up.is_completed = 1) as is_completed
                             FROM course_headers h WHERE h.course_id = ? AND h.module_id IS NULL ORDER BY h.display_order");
        $stmt->execute([$userId, $courseId, $courseId]);
        $headers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($headers as $header) {
            $structure[] = [
                'id' => $header['id'],
                'title' => $header['title'],
                'type' => 'header',
                'level' => $header['level'],
                'is_completed' => (bool)$header['is_completed']
            ];
        }
    }
    
    return $structure;
}

function getContent($db, $type, $id, $userId, $courseId) {
    $table = '';
    switch ($type) {
        case 'module': $table = 'course_modules'; break;
        case 'unit': $table = 'course_units'; break;
        case 'header': $table = 'course_headers'; break;
        default: return ['error' => 'Invalid content type'];
    }
    
    $stmt = $db->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $content = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$content) {
        return ['error' => 'Content not found'];
    }
    
    // Check if completed
    $stmt = $db->prepare("SELECT is_completed FROM user_progress WHERE user_id = ? AND course_id = ? AND content_type = ? AND content_id = ?");
    $stmt->execute([$userId, $courseId, $type, $id]);
    $progress = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $content['is_completed'] = $progress ? (bool)$progress['is_completed'] : false;
    
    return $content;
}

function markCompleted($db, $userId, $courseId, $type, $id) {
    try {
        $stmt = $db->prepare("INSERT INTO user_progress (user_id, course_id, content_type, content_id, is_completed, completed_at) 
                             VALUES (?, ?, ?, ?, 1, NOW()) 
                             ON DUPLICATE KEY UPDATE is_completed = 1, completed_at = NOW()");
        $stmt->execute([$userId, $courseId, $type, $id]);
        
        return ['success' => true, 'message' => 'Marked as completed'];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
?>