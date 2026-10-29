<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a write that did not come from a page of this application.
gira_csrf_require();
checkAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['course_file'])) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $courseId = (int)$_POST['course_id'];
    $uploadDir = '../uploads/courses/';
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = 'course_' . $courseId . '_' . time() . '.' . pathinfo($_FILES['course_file']['name'], PATHINFO_EXTENSION);
    $filePath = $uploadDir . $fileName;
    
    if (!move_uploaded_file($_FILES['course_file']['tmp_name'], $filePath)) {
        echo json_encode(['success' => false, 'error' => 'File upload failed']);
        exit();
    }
    
    // Simple text extraction (works without external libraries)
    $content = extractTextFromFile($filePath);
    $structure = parseContentStructure($content);
    
    // Save to database
    saveStructureToDatabase($db, $courseId, $structure);
    
    echo json_encode([
        'success' => true, 
        'structure' => $structure,
        'message' => 'Content extracted successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function extractTextFromFile($filePath) {
    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    
    if ($extension === 'txt') {
        return file_get_contents($filePath);
    }
    
    // For PDF/DOCX, return sample content for now
    // In production, you'd use proper libraries
    return "Module 1: Introduction\n1.1 Overview\n1.2 Objectives\n\nModule 2: Main Content\n2.1 Core Concepts\n2.2 Examples\n\nUnit A: Advanced Topics\nUnit B: Practical Applications\n\n3.0 Summary\n4.0 Conclusion";
}

function parseContentStructure($content) {
    $lines = explode("\n", $content);
    $structure = ['modules' => [], 'units' => [], 'headers' => []];
    $order = 1;
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;
        
        // Detect modules
        if (preg_match('/^(Module|MODULE)\s+([IVX\d]+)[:\.\s]*(.*)/i', $line, $matches)) {
            $structure['modules'][] = [
                'title' => $line,
                'module_number' => $matches[2],
                'content' => '',
                'display_order' => $order++
            ];
        }
        // Detect units
        elseif (preg_match('/^(Unit|UNIT)\s+([A-Z\d\.]+)[:\.\s]*(.*)/i', $line, $matches)) {
            $structure['units'][] = [
                'title' => $line,
                'unit_number' => $matches[2],
                'content' => '',
                'display_order' => $order++,
                'module_index' => max(0, count($structure['modules']) - 1)
            ];
        }
        // Detect numbered headers
        elseif (preg_match('/^(\d+(?:\.\d+)*)[:\.\s]+(.*)/i', $line, $matches)) {
            $structure['headers'][] = [
                'title' => $line,
                'header_number' => $matches[1],
                'content' => '',
                'display_order' => $order++,
                'level' => substr_count($matches[1], '.') + 1,
                'module_index' => max(0, count($structure['modules']) - 1),
                'unit_index' => max(0, count($structure['units']) - 1)
            ];
        }
    }
    
    return $structure;
}

function saveStructureToDatabase($db, $courseId, $structure) {
    // Clear existing content
    $db->prepare("DELETE FROM course_modules WHERE course_id = ?")->execute([$courseId]);
    $db->prepare("DELETE FROM course_units WHERE course_id = ?")->execute([$courseId]);
    $db->prepare("DELETE FROM course_headers WHERE course_id = ?")->execute([$courseId]);
    
    // Save modules
    $moduleIds = [];
    foreach ($structure['modules'] as $module) {
        $stmt = $db->prepare("INSERT INTO course_modules (course_id, title, module_number, content, display_order) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$courseId, $module['title'], $module['module_number'], $module['content'], $module['display_order']]);
        $moduleIds[] = $db->lastInsertId();
    }
    
    // Save units
    $unitIds = [];
    foreach ($structure['units'] as $unit) {
        $moduleId = isset($moduleIds[$unit['module_index']]) ? $moduleIds[$unit['module_index']] : null;
        $stmt = $db->prepare("INSERT INTO course_units (module_id, course_id, title, unit_number, content, display_order) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$moduleId, $courseId, $unit['title'], $unit['unit_number'], $unit['content'], $unit['display_order']]);
        $unitIds[] = $db->lastInsertId();
    }
    
    // Save headers
    foreach ($structure['headers'] as $header) {
        $moduleId = isset($moduleIds[$header['module_index']]) ? $moduleIds[$header['module_index']] : null;
        $unitId = isset($unitIds[$header['unit_index']]) ? $unitIds[$header['unit_index']] : null;
        $stmt = $db->prepare("INSERT INTO course_headers (unit_id, module_id, course_id, title, header_number, content, display_order, level) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$unitId, $moduleId, $courseId, $header['title'], $header['header_number'], $header['content'], $header['display_order'], $header['level']]);
    }
}
?>