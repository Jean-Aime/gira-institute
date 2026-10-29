<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_courses');
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get course details
$query = "SELECT * FROM courses WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit();
}

// ====== ENHANCED SECURITY FUNCTIONS ======
function sanitizeCourseContent($content) {
    if (empty($content)) return '';
    
    // Allow only safe HTML tags for course content
    $allowed_tags = '<p><br><strong><em><u><h1><h2><h3><h4><h5><h6><ul><ol><li><blockquote><span><div><table><thead><tbody><tr><th><td>';
    $content = strip_tags($content, $allowed_tags);
    
    // Enhanced dangerous attributes removal
    $dangerous_attributes = [
        'onclick', 'onload', 'onerror', 'onmouseover', 'onkeypress', 'onkeydown', 'onkeyup',
        'onfocus', 'onblur', 'onsubmit', 'onchange', 'javascript:', 'vbscript:', 'data:text/html'
    ];
    
    foreach ($dangerous_attributes as $attr) {
        $content = preg_replace('/' . preg_quote($attr, '/') . '=[\'"][^\'"]*[\'"]/i', '', $content);
        $content = str_ireplace($attr, '', $content);
    }
    
    // Remove any script tags that might have been missed
    $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);
    
    return trim($content);
}

function validateTextInput($input, $min_length = 1, $max_length = 1000, $field_name = "Input") {
    $input = trim($input);
    if (empty($input) && $min_length > 0) {
        throw new Exception("$field_name is required.");
    }
    
    if (strlen($input) < $min_length) {
        throw new Exception("$field_name must be at least $min_length characters long.");
    }
    
    if (strlen($input) > $max_length) {
        throw new Exception("$field_name cannot exceed $max_length characters.");
    }
    
    return $input;
}

// ====== ENHANCED CONTENT PARSING FUNCTIONS ======
function parseContentIntoSections($content) {
    $sections = [];
    
    if (empty(trim($content))) {
        return $sections;
    }

    // Enhanced section patterns with better matching
    $section_patterns = [
        'introduction' => '/^(1\.0|1\.)\s*INTRODUCTION\s*$/im',
        'objectives' => '/^(2\.0|2\.)\s*OBJECTIVES\s*$/im',
        'main_content' => '/^(3\.0|3\.)\s*MAIN\s+CONTENT\s*$/im',
        'conclusion' => '/^(4\.0|4\.)\s*CONCLUSION\s*$/im',
        'summary' => '/^(5\.0|5\.)\s*SUMMARY\s*$/im',
        'assignment' => '/^(6\.0|6\.)\s*TUTOR\s+MARKED\s+ASSIGNMENT\s*$/im',
        'references' => '/^(7\.0|7\.)\s*REFERENCES\s*(\/.*)?$/im'
    ];
    
    // Split content by lines while preserving structure
    $lines = preg_split('/(\r\n|\r|\n)/', $content);
    $current_section_type = null;
    $current_section_title = '';
    $current_content = [];
    $section_started = false;
    
    foreach ($lines as $line) {
        $trimmed_line = trim($line);
        
        if (empty($trimmed_line) && !$section_started) {
            continue;
        }
        
        $matched = false;
        foreach ($section_patterns as $type => $pattern) {
            if (preg_match($pattern, $trimmed_line)) {
                // Save previous section if exists
                if ($section_started && $current_section_type !== null) {
                    $section_content = implode("\n", array_filter($current_content));
                    if (!empty(trim($section_content))) {
                        $sections[] = [
                            'section_type' => $current_section_type,
                            'title' => $current_section_title,
                            'content' => trim($section_content),
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                    }
                }
                
                // Start new section
                $current_section_type = $type;
                $current_section_title = $trimmed_line;
                $current_content = [];
                $section_started = true;
                $matched = true;
                break;
            }
        }
        
        if (!$matched && $section_started) {
            // Enhanced sub-section detection
            if (preg_match('/^(\d+\.\d+(?:\.\d+)?)\s+(.+)$/', $trimmed_line, $matches)) {
                // This is a sub-section - wrap in appropriate heading tag
                $level = count(explode('.', $matches[1])) - 1;
                $heading_tag = $level <= 6 ? "h" . ($level + 3) : "h6";
                $current_content[] = "<{$heading_tag}>{$matches[1]} {$matches[2]}</{$heading_tag}>";
            } else if (!empty($trimmed_line)) {
                // Regular content line - preserve formatting
                $current_content[] = $line;
            }
        }
    }
    
    // Add the last section
    if ($section_started && $current_section_type !== null && !empty($current_content)) {
        $section_content = implode("\n", array_filter($current_content));
        if (!empty(trim($section_content))) {
            $sections[] = [
                'section_type' => $current_section_type,
                'title' => $current_section_title,
                'content' => trim($section_content),
                'created_at' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    return $sections;
}

function rebuildContentWithSections($sections) {
    if (empty($sections)) return '';
    
    $content = '';
    foreach ($sections as $section) {
        $section_data = [
            'section_type' => $section['section_type'] ?? '',
            'title' => $section['title'] ?? '',
            'created_at' => $section['created_at'] ?? date('Y-m-d H:i:s')
        ];
        
        $content .= "<!-- SECTION_START -->";
        $content .= "<!-- SECTION_DATA:" . json_encode($section_data) . " -->";
        $content .= "\n" . ($section['content'] ?? '');
        $content .= "\n<!-- SECTION_END -->\n\n";
    }
    
    return $content;
}

function parseSectionsFromContent($content) {
    $sections = [];
    
    if (empty($content)) {
        return $sections;
    }
    
    if (preg_match_all('/<!-- SECTION_START -->(.*?)<!-- SECTION_END -->/s', $content, $matches)) {
        foreach ($matches[1] as $section_data) {
            if (preg_match('/<!-- SECTION_DATA:({.*?}) -->/s', $section_data, $data_matches)) {
                $section_info = json_decode($data_matches[1], true);
                if ($section_info) {
                    $section_content = trim(str_replace($data_matches[0], '', $section_data));
                    $sections[] = [
                        'section_type' => $section_info['section_type'] ?? '',
                        'title' => $section_info['title'] ?? '',
                        'content' => $section_content,
                        'created_at' => $section_info['created_at'] ?? date('Y-m-d H:i:s')
                    ];
                }
            }
        }
    }
    
    return $sections;
}

// ====== ENHANCED HELPER FUNCTIONS ======
function getSectionDisplayNumber($section_type) {
    $section_numbers = [
        'introduction' => '1.0',
        'objectives' => '2.0',
        'main_content' => '3.0',
        'conclusion' => '4.0',
        'summary' => '5.0',
        'assignment' => '6.0',
        'references' => '7.0'
    ];
    
    return $section_numbers[$section_type] ?? 'Sec';
}

function getSectionDisplayTitle($section_type, $custom_title = '') {
    $section_titles = [
        'introduction' => 'INTRODUCTION',
        'objectives' => 'OBJECTIVES',
        'main_content' => 'MAIN CONTENT',
        'conclusion' => 'CONCLUSION',
        'summary' => 'SUMMARY',
        'assignment' => 'TUTOR MARKED ASSIGNMENT',
        'references' => 'REFERENCES / FURTHER READING'
    ];
    
    if (!empty($custom_title)) {
        return $custom_title;
    }
    
    $base_title = $section_titles[$section_type] ?? ucfirst(str_replace('_', ' ', $section_type));
    return getSectionDisplayNumber($section_type) . ' ' . $base_title;
}

// Initialize feedback messages
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Enhanced CSRF Protection (uncomment when ready)
        // if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        //     throw new Exception("Security validation failed. Please refresh the page and try again.");
        // }
        
        // ADD MODULE
        if (isset($_POST['add_module'])) {
            $title = validateTextInput($_POST['module_title'], 3, 255, 'Module title');
            $description = !empty($_POST['module_description']) ? 
                validateTextInput($_POST['module_description'], 0, 500, 'Module description') : '';
            $content = !empty($_POST['module_content']) ? 
                sanitizeCourseContent($_POST['module_content']) : '';

            // Get next module number
            $query = "SELECT MAX(chapter_number) as max_num FROM course_chapters WHERE course_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$course_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $next_module = ($result['max_num'] ?? 0) + 1;

            $query = "INSERT INTO course_chapters (course_id, chapter_number, title, description, content, display_order) 
                      VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $success = $stmt->execute([$course_id, $next_module, $title, $description, $content, $next_module]);

            if ($success) {
                $message = 'Module added successfully!';
            } else {
                throw new Exception("Failed to add module. Please try again.");
            }
        }

        // ADD UNIT
        elseif (isset($_POST['add_unit'])) {
            $chapter_id = intval($_POST['chapter_id']);
            $title = validateTextInput($_POST['unit_title'], 3, 255, 'Unit title');
            $content = !empty($_POST['unit_content']) ? 
                sanitizeCourseContent($_POST['unit_content']) : '';

            // Verify chapter belongs to course
            $query = "SELECT id FROM course_chapters WHERE id = ? AND course_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$chapter_id, $course_id]);
            if (!$stmt->fetch()) {
                throw new Exception("Invalid module selected!");
            }

            // Get next unit number
            $query = "SELECT MAX(subheader_number) as max_num FROM course_subheaders WHERE chapter_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$chapter_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $next_unit = ($result['max_num'] ?? 0) + 1;

            // Parse content into sections automatically
            $sections = parseContentIntoSections($content);
            $structured_content = rebuildContentWithSections($sections);

            $query = "INSERT INTO course_subheaders (course_id, chapter_id, subheader_number, title, content, display_order)
                      VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $success = $stmt->execute([$course_id, $chapter_id, $next_unit, $title, $structured_content, $next_unit]);

            if ($success) {
                $section_count = count($sections);
                $message = "Unit added successfully! " . 
                          ($section_count > 0 ? "Automatically parsed into $section_count sections." : "No sections detected.");
            } else {
                throw new Exception("Failed to add unit. Please try again.");
            }
        }

        // ADD UNIT SECTION
        elseif (isset($_POST['add_unit_section'])) {
            $subheader_id = intval($_POST['subheader_id']);
            $section_type = validateTextInput($_POST['section_type'], 1, 50, 'Section type');
            $title = !empty($_POST['section_title']) ? 
                validateTextInput($_POST['section_title'], 0, 255, 'Section title') : '';
            $content = sanitizeCourseContent($_POST['section_content']);

            if (empty($content)) {
                throw new Exception("Section content is required!");
            }

            // Verify subheader belongs to course
            $query = "SELECT cs.id, cs.content 
                      FROM course_subheaders cs 
                      JOIN course_chapters cc ON cs.chapter_id = cc.id 
                      WHERE cs.id = ? AND cc.course_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$subheader_id, $course_id]);
            $unit_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$unit_data) {
                throw new Exception("Invalid unit!");
            }

            // Get existing sections and add new one
            $existing_content = $unit_data['content'] ?? '';
            $sections = parseSectionsFromContent($existing_content);
            
            $new_section = [
                'section_type' => $section_type,
                'title' => $title ?: getSectionDisplayTitle($section_type),
                'content' => $content,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $sections[] = $new_section;
            $new_content = rebuildContentWithSections($sections);
            
            // Update the unit content
            $query = "UPDATE course_subheaders SET content = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            $success = $stmt->execute([$new_content, $subheader_id]);

            if ($success) {
                $message = 'Unit section added successfully!';
            } else {
                throw new Exception("Failed to add section. Please try again.");
            }
        }

        // UPDATE CONTENT
        elseif (isset($_POST['update_content'])) {
            $item_type = $_POST['item_type'];
            $item_id = intval($_POST['item_id']);
            $content = sanitizeCourseContent($_POST['content']);

            if ($item_type === 'module') {
                $query = "UPDATE course_chapters SET content = ?, updated_at = NOW() WHERE id = ? AND course_id = ?";
                $stmt = $conn->prepare($query);
                $success = $stmt->execute([$content, $item_id, $course_id]);
            } elseif ($item_type === 'unit') {
                // For units, parse content into sections automatically
                $sections = parseContentIntoSections($content);
                $structured_content = rebuildContentWithSections($sections);
                
                $query = "UPDATE course_subheaders SET content = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($query);
                $success = $stmt->execute([$structured_content, $item_id]);
            } elseif ($item_type === 'unit_section') {
                $section_id = intval($_POST['section_id']);
                $query = "SELECT content FROM course_subheaders WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$item_id]);
                $current_content = $stmt->fetch(PDO::FETCH_ASSOC)['content'] ?? '';
                
                $sections = parseSectionsFromContent($current_content);
                if (isset($sections[$section_id - 1])) {
                    $sections[$section_id - 1]['content'] = $content;
                    $updated_content = rebuildContentWithSections($sections);
                    $query = "UPDATE course_subheaders SET content = ?, updated_at = NOW() WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $success = $stmt->execute([$updated_content, $item_id]);
                } else {
                    throw new Exception("Section not found!");
                }
            } else {
                throw new Exception("Invalid item type!");
            }

            if ($success) {
                $message = 'Content updated successfully!';
            } else {
                throw new Exception("Failed to update content. Please try again.");
            }
        }

        // UPDATE TITLE
        elseif (isset($_POST['update_title'])) {
            $item_type = $_POST['item_type'];
            $item_id = intval($_POST['item_id']);
            $title = validateTextInput($_POST['title'], 3, 255, 'Title');

            if ($item_type === 'module') {
                $query = "UPDATE course_chapters SET title = ?, updated_at = NOW() WHERE id = ? AND course_id = ?";
                $stmt = $conn->prepare($query);
                $success = $stmt->execute([$title, $item_id, $course_id]);
            } elseif ($item_type === 'unit') {
                $query = "UPDATE course_subheaders SET title = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($query);
                $success = $stmt->execute([$title, $item_id]);
            } elseif ($item_type === 'unit_section') {
                $section_id = intval($_POST['section_id']);
                $query = "SELECT content FROM course_subheaders WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$item_id]);
                $current_content = $stmt->fetch(PDO::FETCH_ASSOC)['content'] ?? '';
                
                $sections = parseSectionsFromContent($current_content);
                if (isset($sections[$section_id - 1])) {
                    $sections[$section_id - 1]['title'] = $title;
                    $updated_content = rebuildContentWithSections($sections);
                    $query = "UPDATE course_subheaders SET content = ?, updated_at = NOW() WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $success = $stmt->execute([$updated_content, $item_id]);
                } else {
                    throw new Exception("Section not found!");
                }
            } else {
                throw new Exception("Invalid item type!");
            }

            if ($success) {
                $message = 'Title updated successfully!';
            } else {
                throw new Exception("Failed to update title. Please try again.");
            }
        }

        // DELETE ITEM
        elseif (isset($_POST['delete_item'])) {
            $item_type = $_POST['item_type'];
            $item_id = intval($_POST['item_id']);

            if ($item_type === 'module') {
                // Use transactions for data integrity
                $conn->beginTransaction();
                try {
                    $conn->prepare("DELETE FROM course_subheaders WHERE chapter_id = ?")->execute([$item_id]);
                    $stmt = $conn->prepare("DELETE FROM course_chapters WHERE id = ? AND course_id = ?");
                    $success = $stmt->execute([$item_id, $course_id]);
                    $conn->commit();
                } catch (Exception $e) {
                    $conn->rollBack();
                    throw $e;
                }
            } elseif ($item_type === 'unit') {
                $stmt = $conn->prepare("DELETE FROM course_subheaders WHERE id = ?");
                $success = $stmt->execute([$item_id]);
            } elseif ($item_type === 'unit_section') {
                $section_id = intval($_POST['section_id']);
                $query = "SELECT content FROM course_subheaders WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$item_id]);
                $current_content = $stmt->fetch(PDO::FETCH_ASSOC)['content'] ?? '';
                
                $sections = parseSectionsFromContent($current_content);
                if (isset($sections[$section_id - 1])) {
                    unset($sections[$section_id - 1]);
                    $sections = array_values($sections);
                    $updated_content = rebuildContentWithSections($sections);
                    $stmt = $conn->prepare("UPDATE course_subheaders SET content = ? WHERE id = ?");
                    $success = $stmt->execute([$updated_content, $item_id]);
                } else {
                    throw new Exception("Section not found!");
                }
            } else {
                throw new Exception("Invalid item type!");
            }

            if ($success) {
                $message = 'Item deleted successfully!';
            } else {
                throw new Exception("Failed to delete item. Please try again.");
            }
        }

        // AUTO-PARSE CONTENT
        elseif (isset($_POST['auto_parse_content'])) {
            $item_type = $_POST['item_type'];
            $item_id = intval($_POST['item_id']);
            $content = sanitizeCourseContent($_POST['content']);

            if ($item_type === 'unit') {
                // Parse content into sections automatically
                $sections = parseContentIntoSections($content);
                
                if (empty($sections)) {
                    throw new Exception("No sections detected in the content. Please ensure you're using the correct format (1.0 INTRODUCTION, 2.0 OBJECTIVES, etc.)");
                }
                
                $structured_content = rebuildContentWithSections($sections);
                
                $query = "UPDATE course_subheaders SET content = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($query);
                $success = $stmt->execute([$structured_content, $item_id]);
                
                if ($success) {
                    $message = 'Content successfully parsed into ' . count($sections) . ' sections!';
                } else {
                    throw new Exception("Failed to parse content. Please try again.");
                }
            } else {
                throw new Exception("Auto-parsing is only available for units.");
            }
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// ====== Fetch full course structure ======
$query = "SELECT * FROM course_chapters WHERE course_id = ? AND is_active = 1 ORDER BY display_order, chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$course_structure = [];
foreach ($modules as $module) {
    $stmt = $conn->prepare("SELECT * FROM course_subheaders WHERE chapter_id = ? AND is_active = 1 ORDER BY display_order, subheader_number");
    $stmt->execute([$module['id']]);
    $units = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $module_units = [];
    foreach ($units as $unit) {
        $sections = parseSectionsFromContent($unit['content']);
        $module_units[] = ['unit' => $unit, 'sections' => $sections];
    }

    $course_structure[] = ['module' => $module, 'units' => $module_units];
}

// Generate CSRF token for forms (uncomment if implementing CSRF)
// if (!isset($_SESSION['csrf_token'])) {
//     $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
// }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Content - <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.quilljs.com/1.3.6/quill.snow.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    /* Enhanced existing styles */
    .content-editor { 
        display: flex; 
        gap: 2rem; 
        min-height: 600px;
        background: #fff;
    }
    
    .structure-panel { 
        width: 450px; 
        background: #f8f9fa; 
        padding: 1rem; 
        border-radius: 8px; 
        overflow-y: auto; 
        max-height: 80vh;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .editor-panel { 
        flex: 1; 
        background: white; 
        border-radius: 8px; 
        padding: 1rem; 
        display: flex; 
        flex-direction: column;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .module-item { 
        margin-bottom: 1.5rem; 
        padding: 1rem; 
        background: white; 
        border-radius: 8px; 
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
    }
    
    .module-item:hover {
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .unit-item { 
        margin: 0.75rem 0 0.75rem 1rem; 
        padding: 1rem; 
        background: #f8f9fa; 
        border-radius: 6px; 
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
    }
    
    .unit-item:hover {
        background: #e9ecef;
    }
    
    .section-item { 
        margin: 0.5rem 0 0.5rem 2rem; 
        padding: 0.75rem; 
        background: #fff; 
        border-radius: 4px; 
        border: 1px solid #e2e8f0; 
        font-size: 0.9rem; 
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .section-item:hover { 
        background: #e9ecef; 
        transform: translateX(4px);
    }
    
    .active-item { 
        background: #667eea !important; 
        color: white; 
        border-color: #667eea;
        box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
    }
    
    .editor-toolbar { 
        border-bottom: 1px solid #dee2e6; 
        padding-bottom: 1rem; 
        margin-bottom: 1rem; 
    }
    
    .editor-content { 
        flex: 1; 
        display: flex;
        flex-direction: column;
    }
    
    .ql-editor { 
        min-height: 500px; 
        font-size: 16px; 
        line-height: 1.6; 
        font-family: 'Inter', sans-serif;
    }
    
    .section-actions { 
        display: flex; 
        gap: 0.5rem; 
        margin-top: 0.5rem; 
        flex-wrap: wrap; 
    }
    
    .btn-sm { 
        padding: 0.25rem 0.5rem; 
        font-size: 0.8rem; 
        border-radius: 4px;
    }
    
    /* Enhanced Modal Styles */
    .modal { 
        display: none; 
        position: fixed; 
        z-index: 1000; 
        left: 0; 
        top: 0; 
        width: 100%; 
        height: 100%; 
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(2px);
    }
    
    .modal-content { 
        background-color: white; 
        margin: 5% auto; 
        padding: 0; 
        border-radius: 12px; 
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        animation: modalSlideIn 0.3s ease-out;
    }
    
    @keyframes modalSlideIn {
        from { transform: translateY(-50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    .modal-header { 
        padding: 1.5rem; 
        border-bottom: 1px solid #e2e8f0; 
        display: flex; 
        justify-content: space-between; 
        align-items: center;
        background: #f8f9fa;
        border-radius: 12px 12px 0 0;
    }
    
    .modal-body { 
        padding: 1.5rem; 
        max-height: 60vh;
        overflow-y: auto;
    }
    
    .modal-footer { 
        padding: 1.5rem; 
        border-top: 1px solid #e2e8f0; 
        display: flex; 
        justify-content: flex-end; 
        gap: 0.5rem; 
    }
    
    .close { 
        font-size: 1.5rem; 
        font-weight: bold; 
        cursor: pointer; 
        color: #666; 
        transition: color 0.3s;
    }
    
    .close:hover { 
        color: #000; 
    }
    
    .form-group { 
        margin-bottom: 1.5rem; 
    }
    
    .form-group label { 
        display: block; 
        margin-bottom: 0.5rem; 
        font-weight: 600; 
        color: #374151; 
    }
    
    .form-control { 
        width: 100%; 
        padding: 0.75rem; 
        border: 1px solid #d1d5db; 
        border-radius: 0.375rem; 
        font-size: 0.875rem; 
        transition: border-color 0.3s, box-shadow 0.3s;
    }
    
    .form-control:focus { 
        outline: none; 
        border-color: #667eea; 
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); 
    }
    
    textarea.form-control { 
        min-height: 100px; 
        resize: vertical; 
        font-family: 'Courier New', monospace;
    }
    
    .module-header { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        margin-bottom: 0.5rem; 
    }
    
    .unit-header { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        margin-bottom: 0.5rem; 
    }
    
    .section-badge { 
        background: #e2e8f0; 
        color: #4a5568; 
        padding: 0.25rem 0.5rem; 
        border-radius: 4px; 
        font-size: 0.7rem; 
        text-transform: uppercase;
        font-weight: 600;
    }
    
    .section-badge.introduction { background: #fed7d7; color: #c53030; }
    .section-badge.objectives { background: #feebc8; color: #dd6b20; }
    .section-badge.main_content { background: #c6f6d5; color: #276749; }
    .section-badge.conclusion { background: #bee3f8; color: #2c5aa0; }
    .section-badge.summary { background: #e9d8fd; color: #6b46c1; }
    .section-badge.assignment { background: #fed7d7; color: #c53030; }
    .section-badge.references { background: #fbb6ce; color: #b83280; }
    
    .section-count { 
        background: #667eea; 
        color: white; 
        padding: 0.2rem 0.5rem; 
        border-radius: 12px; 
        font-size: 0.7rem; 
        margin-left: 0.5rem;
    }
    
    .parse-notice {
        background: #e6fffa;
        border: 1px solid #81e6d9;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
        font-size: 0.875rem;
    }
    
    .parse-notice h5 {
        margin: 0 0 0.5rem 0;
        color: #234e52;
        font-size: 1rem;
    }
    
    .parse-notice ul {
        margin: 0;
        padding-left: 1.5rem;
    }
    
    .parse-notice li {
        margin-bottom: 0.25rem;
        line-height: 1.4;
    }
    
    /* New enhanced styles */
    .content-stats {
        background: #f0fff4;
        border: 1px solid #9ae6b4;
        border-radius: 6px;
        padding: 0.75rem;
        margin-bottom: 1rem;
        font-size: 0.875rem;
    }
    
    .empty-content-guide {
        background: #f7fafc;
        border: 2px dashed #cbd5e0;
        border-radius: 8px;
        padding: 2rem;
        text-align: center;
        margin: 1rem 0;
    }
    
    .editor-stats {
        padding: 0.5rem;
        background: #f8f9fa;
        border-top: 1px solid #e2e8f0;
        font-size: 0.8rem;
        color: #666;
        display: flex;
        gap: 1rem;
    }
    
    .btn-pulse {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(102, 126, 234, 0); }
        100% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0); }
    }
    
    @media (max-width: 1024px) {
        .content-editor {
            flex-direction: column;
        }
        
        .structure-panel {
            width: 100%;
            max-height: 300px;
        }
    }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 2rem;">
                <div>
                    <h1 style="color: #1e40af; margin: 0;">Course Content Management</h1>
                    <p style="color: #666; margin: 0.5rem 0 0 0;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></p>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <a href="courses.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Courses
                    </a>
                    <a href="../course-learning.php?id=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $course_id; ?>" class="btn btn-success" target="_blank">
                        <i class="fas fa-eye"></i> Preview Course
                    </a>
                </div>
            </div>

            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($message): ?>
            <div class="alert alert-success alert-dismissible">
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($message); ?>
                <button type="button" class="close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>

            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($error): ?>
            <div class="alert alert-danger alert-dismissible">
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($error); ?>
                <button type="button" class="close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>

            <div class="content-editor">
                <!-- Course Structure Panel -->
                <div class="structure-panel">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3 style="margin: 0;">Course Structure</h3>
                        <button type="button" class="btn btn-sm btn-primary" onclick="showAddModuleModal()">
                            <i class="fas fa-plus"></i> Add Module
                        </button>
                    </div>

                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($course_structure)): ?>
                    <div class="empty-content-guide">
                        <i class="fas fa-book-open fa-3x" style="color: #cbd5e0; margin-bottom: 1rem;"></i>
                        <h4>No Content Yet</h4>
                        <p>Start building your course by adding the first module.</p>
                        <button type="button" class="btn btn-primary mt-2" onclick="showAddModuleModal()">
                            <i class="fas fa-plus"></i> Create First Module
                        </button>
                    </div>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                    <div class="content-stats">
                        <strong>Course Overview:</strong>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>

                        $total_modules = count($course_structure);
                        $total_units = 0;
                        $total_sections = 0;
                        
                        foreach ($course_structure as $structure) {
                            $total_units += count($structure['units']);
                            foreach ($structure['units'] as $unit_data) {
                                $total_sections += count($unit_data['sections']);
                            }
                        }
                        ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $total_modules; ?> Modules, 
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $total_units; ?> Units, 
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $total_sections; ?> Sections
                    </div>
                    
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($course_structure as $structure): ?>
                    <div class="module-item">
                        <div class="module-header">
                            <strong>Module <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['chapter_number']; ?>: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($structure['module']['title']); ?></strong>
                            <div class="section-actions">
                                <button class="btn btn-sm btn-outline-primary" 
                                        onclick="editTitle('module', <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($structure['module']['title']); ?>')"
                                        title="Edit Title">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-info" 
                                        onclick="loadContent('module', <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>, 'Module <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['chapter_number']; ?>: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($structure['module']['title']); ?>', `<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(str_replace('`', '\`', $structure['module']['content'] ?? '')); ?>`)"
                                        title="Edit Content">
                                    <i class="fas fa-file-alt"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-success" 
                                        onclick="showAddUnitModal(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>)"
                                        title="Add Unit">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteItem('module', <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($structure['module']['title']); ?>')"
                                        title="Delete Module">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>

                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($structure['module']['description']): ?>
                        <p style="margin: 0.5rem 0; font-size: 0.9rem; color: #666;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($structure['module']['description']); ?></p>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>

                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (!empty($structure['units'])): ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($structure['units'] as $unit_data): ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 $unit = $unit_data['unit']; ?>
                        <div class="unit-item">
                            <div class="unit-header">
                                <div style="display: flex; align-items: center;">
                                    <strong>Unit <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['subheader_number']; ?>: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($unit['title']); ?></strong>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (!empty($unit_data['sections'])): ?>
                                    <span class="section-count"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo count($unit_data['sections']); ?> sections</span>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                </div>
                                <div class="section-actions">
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="editTitle('unit', <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['id']; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($unit['title']); ?>')"
                                            title="Edit Title">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info" 
                                            onclick="showAddUnitSectionModal(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['id']; ?>)"
                                            title="Add Section">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning" 
                                            onclick="loadContent('unit', <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['id']; ?>, 'Unit <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['subheader_number']; ?>: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($unit['title']); ?>', `<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(str_replace('`', '\`', $unit['content'] ?? '')); ?>`)"
                                            title="Edit Content">
                                        <i class="fas fa-file-alt"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="deleteItem('unit', <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['id']; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($unit['title']); ?>')"
                                            title="Delete Unit">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (!empty($unit_data['sections'])): ?>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($unit_data['sections'] as $index => $section): ?>
                            <div class="section-item" 
                                 onclick="loadSectionContent(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['id']; ?>, <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $index + 1; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($section['title'] ?? getSectionDisplayTitle($section['section_type'])); ?>', `<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(str_replace('`', '\`', $section['content'] ?? '')); ?>`)">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span class="section-badge <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($section['section_type'] ?? ''); ?>">
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo getSectionDisplayNumber($section['section_type'] ?? ''); ?>
                                        </span>
                                        <span><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($section['title'] ?? getSectionDisplayTitle($section['section_type'])); ?></span>
                                    </div>
                                    <div class="section-actions">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="event.stopPropagation(); editSectionTitle(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['id']; ?>, <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $index + 1; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($section['title'] ?? ''); ?>')"
                                                title="Edit Title">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                onclick="event.stopPropagation(); deleteSection(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $unit['id']; ?>, <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $index + 1; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($section['title'] ?? getSectionDisplayTitle($section['section_type'])); ?>')"
                                                title="Delete Section">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                        </div>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                    </div>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                </div>

                <!-- Content Editor Panel -->
                <div class="editor-panel">
                    <div class="editor-toolbar">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h4 id="editor-title">Select a section to edit content</h4>
                            <div>
                                <button id="parse-btn" class="btn btn-warning" style="display: none;" onclick="autoParseContent()">
                                    <i class="fas fa-magic"></i> Auto-Parse Sections
                                </button>
                                <button id="preview-btn" class="btn btn-info" style="display: none;" onclick="previewContent()">
                                    <i class="fas fa-eye"></i> Preview
                                </button>
                                <button id="save-btn" class="btn btn-primary" style="display: none;" onclick="saveContent()">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="editor-content">
                        <div id="parse-notice" class="parse-notice" style="display: none;">
                            <h5><i class="fas fa-lightbulb"></i> Auto-Parse Feature Available</h5>
                            <p>When editing unit content, you can use the "Auto-Parse Sections" button to automatically structure your content. The system detects:</p>
                            <ul>
                                <li><strong>1.0 INTRODUCTION</strong> - Course introduction sections</li>
                                <li><strong>2.0 OBJECTIVES</strong> - Learning objectives and goals</li>
                                <li><strong>3.0 MAIN CONTENT</strong> - Main content with automatic sub-section detection (3.1, 3.2, etc.)</li>
                                <li><strong>4.0 CONCLUSION</strong> - Summary and concluding remarks</li>
                                <li><strong>5.0 SUMMARY</strong> - Key points summary</li>
                                <li><strong>6.0 TUTOR MARKED ASSIGNMENT</strong> - Assignments and exercises</li>
                                <li><strong>7.0 REFERENCES</strong> - References and further reading</li>
                            </ul>
                        </div>

                        <div id="editor-container" style="display: none; flex: 1; display: flex; flex-direction: column;">
                            <div id="quill-editor" style="flex: 1;"></div>
                            <div class="editor-stats">
                                <span id="word-count">0 words</span>
                                <span id="char-count">0 characters</span>
                            </div>
                        </div>

                        <div id="empty-state" style="text-align: center; padding: 3rem; color: #666;">
                            <i class="fas fa-edit fa-4x" style="color: #e2e8f0; margin-bottom: 1rem;"></i>
                            <h5>Content Editor</h5>
                            <p>Select a module, unit or section from the left panel to start editing content.</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- All existing modals remain exactly the same -->
    <!-- Add Module Modal -->
    <div id="addModuleModal" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h3>Add New Module</h3>
                <span class="close" onclick="closeModal('addModuleModal')">&times;</span>
            </div>
            <form method="POST">
                <!-- Add CSRF token if implemented -->
                <!-- <input type="hidden" name="csrf_token" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token'] ?? ''; ?>"> -->
                <div class="modal-body">
                    <div class="form-group">
                        <label for="module_title">Module Title *</label>
                        <input type="text" id="module_title" name="module_title" class="form-control" required placeholder="e.g., Module 1: Introduction to Research Methodology">
                    </div>
                    <div class="form-group">
                        <label for="module_description">Module Description</label>
                        <textarea id="module_description" name="module_description" class="form-control" placeholder="Brief description of this module..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="module_content">Module Content</label>
                        <textarea id="module_content" name="module_content" class="form-control" placeholder="Enter module content here..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModuleModal')">Cancel</button>
                    <button type="submit" name="add_module" class="btn btn-primary">Add Module</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Unit Modal -->
    <div id="addUnitModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h3>Add New Unit</h3>
                <span class="close" onclick="closeModal('addUnitModal')">&times;</span>
            </div>
            <form method="POST">
                <!-- <input type="hidden" name="csrf_token" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token'] ?? ''; ?>"> -->
                <input type="hidden" id="chapter_id" name="chapter_id" value="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="unit_title">Unit Title *</label>
                        <input type="text" id="unit_title" name="unit_title" class="form-control" required placeholder="e.g., Unit 1: Conceptual Framework of Research">
                    </div>
                    <div class="form-group">
                        <label for="unit_content">Unit Content *</label>
                        <textarea id="unit_content" name="unit_content" class="form-control" required placeholder="Enter unit content here. Use the following format for automatic section detection:

1.0 INTRODUCTION
Start your introduction here...

2.0 OBJECTIVES
List your learning objectives...

3.0 MAIN CONTENT
3.1 The Concept of Research
Content for concept of research...

3.2 Research Methodology
Content for research methodology...

4.0 CONCLUSION
Your conclusion here...

The system will automatically detect these sections and create the sidebar structure." style="min-height: 300px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addUnitModal')">Cancel</button>
                    <button type="submit" name="add_unit" class="btn btn-primary">Add Unit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Unit Section Modal -->
    <div id="addUnitSectionModal" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h3>Add Unit Section</h3>
                <span class="close" onclick="closeModal('addUnitSectionModal')">&times;</span>
            </div>
            <form method="POST">
                <!-- <input type="hidden" name="csrf_token" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token'] ?? ''; ?>"> -->
                <input type="hidden" id="subheader_id" name="subheader_id" value="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="section_type">Section Type *</label>
                        <select id="section_type" name="section_type" class="form-control" required>
                            <option value="introduction">1.0 INTRODUCTION</option>
                            <option value="objectives">2.0 OBJECTIVES</option>
                            <option value="main_content">3.0 MAIN CONTENT</option>
                            <option value="conclusion">4.0 CONCLUSION</option>
                            <option value="summary">5.0 SUMMARY</option>
                            <option value="assignment">6.0 TUTOR MARKED ASSIGNMENT</option>
                            <option value="references">7.0 REFERENCES</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="section_title">Section Title</label>
                        <input type="text" id="section_title" name="section_title" class="form-control" placeholder="e.g., 3.1 The Concept of Research">
                    </div>
                    <div class="form-group">
                        <label for="section_content">Section Content *</label>
                        <textarea id="section_content" name="section_content" class="form-control" required placeholder="Enter section content here..." style="min-height: 200px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addUnitSectionModal')">Cancel</button>
                    <button type="submit" name="add_unit_section" class="btn btn-primary">Add Section</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Title Modal -->
    <div id="editTitleModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Edit Title</h3>
                <span class="close" onclick="closeModal('editTitleModal')">&times;</span>
            </div>
            <form method="POST">
                <!-- <input type="hidden" name="csrf_token" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token'] ?? ''; ?>"> -->
                <input type="hidden" id="edit_item_type" name="item_type" value="">
                <input type="hidden" id="edit_item_id" name="item_id" value="">
                <input type="hidden" id="edit_section_id" name="section_id" value="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_title">Title *</label>
                        <input type="text" id="edit_title" name="title" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editTitleModal')">Cancel</button>
                    <button type="submit" name="update_title" class="btn btn-primary">Update Title</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            </div>
            <form method="POST">
                <!-- <input type="hidden" name="csrf_token" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token'] ?? ''; ?>"> -->
                <input type="hidden" id="delete_item_type" name="item_type" value="">
                <input type="hidden" id="delete_item_id" name="item_id" value="">
                <input type="hidden" id="delete_section_id" name="section_id" value="">
                <div class="modal-body">
                    <p>Are you sure you want to delete this item? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" name="delete_item" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Auto-Parse Modal -->
    <div id="autoParseModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Auto-Parse Content</h3>
                <span class="close" onclick="closeModal('autoParseModal')">&times;</span>
            </div>
            <form method="POST">
                <!-- <input type="hidden" name="csrf_token" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token'] ?? ''; ?>"> -->
                <input type="hidden" id="parse_item_type" name="item_type" value="">
                <input type="hidden" id="parse_item_id" name="item_id" value="">
                <input type="hidden" id="parse_content" name="content" value="">
                <div class="modal-body">
                    <p>This will automatically parse your content into structured sections based on detected section headers.</p>
                    <p><strong>Detected sections will be:</strong></p>
                    <ul>
                        <li>1.0 INTRODUCTION</li>
                        <li>2.0 OBJECTIVES</li>
                        <li>3.0 MAIN CONTENT (with sub-sections 3.1, 3.2, etc.)</li>
                        <li>4.0 CONCLUSION</li>
                        <li>5.0 SUMMARY</li>
                        <li>6.0 TUTOR MARKED ASSIGNMENT</li>
                        <li>7.0 REFERENCES</li>
                    </ul>
                    <p>Are you sure you want to proceed?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('autoParseModal')">Cancel</button>
                    <button type="submit" name="auto_parse_content" class="btn btn-warning">Auto-Parse Content</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <script>
    // Enhanced Quill Editor initialization
    const quill = new Quill('#quill-editor', {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                [{ 'indent': '-1'}, { 'indent': '+1' }],
                ['blockquote', 'code-block'],
                ['link', 'image', 'video'],
                [{ 'align': [] }],
                [{ 'color': [] }, { 'background': [] }],
                ['clean']
            ],
            history: {
                delay: 1000,
                maxStack: 100,
                userOnly: true
            }
        },
        placeholder: 'Start writing your content here...',
        formats: [
            'header', 'bold', 'italic', 'underline', 'strike',
            'list', 'bullet', 'indent', 'blockquote', 'code-block',
            'link', 'image', 'video', 'align', 'color', 'background'
        ]
    });

    // Enhanced current editing state
    let currentItem = {
        type: null,
        id: null,
        sectionId: null,
        originalContent: '',
        title: ''
    };
    
    let isModified = false;

    // Enhanced content statistics
    function updateContentStats() {
        const text = quill.getText();
        const words = text.trim() ? text.trim().split(/\s+/).length : 0;
        const characters = text.length;
        
        document.getElementById('word-count').textContent = `${words} words`;
        document.getElementById('char-count').textContent = `${characters} characters`;
    }

    // Enhanced save button state
    function updateSaveButton() {
        const saveBtn = document.getElementById('save-btn');
        if (saveBtn) {
            if (isModified) {
                saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Changes*';
                saveBtn.classList.add('btn-pulse');
            } else {
                saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
                saveBtn.classList.remove('btn-pulse');
            }
        }
    }

    // Track content changes
    quill.on('text-change', function() {
        updateContentStats();
        isModified = true;
        updateSaveButton();
    });

    // Enhanced modal functions
    function showAddModuleModal() {
        document.getElementById('addModuleModal').style.display = 'block';
        document.getElementById('module_title').focus();
    }

    function showAddUnitModal(chapterId) {
        document.getElementById('chapter_id').value = chapterId;
        document.getElementById('addUnitModal').style.display = 'block';
        document.getElementById('unit_title').focus();
    }

    function showAddUnitSectionModal(subheaderId) {
        document.getElementById('subheader_id').value = subheaderId;
        document.getElementById('addUnitSectionModal').style.display = 'block';
        document.getElementById('section_type').focus();
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    // Enhanced edit title functions
    function editTitle(itemType, itemId, currentTitle) {
        document.getElementById('edit_item_type').value = itemType;
        document.getElementById('edit_item_id').value = itemId;
        document.getElementById('edit_section_id').value = '';
        document.getElementById('edit_title').value = currentTitle;
        document.getElementById('editTitleModal').style.display = 'block';
        document.getElementById('edit_title').focus();
    }

    function editSectionTitle(unitId, sectionId, currentTitle) {
        document.getElementById('edit_item_type').value = 'unit_section';
        document.getElementById('edit_item_id').value = unitId;
        document.getElementById('edit_section_id').value = sectionId;
        document.getElementById('edit_title').value = currentTitle || '';
        document.getElementById('editTitleModal').style.display = 'block';
        document.getElementById('edit_title').focus();
    }

    // Enhanced delete functions with item names
    function deleteItem(itemType, itemId, itemName = '') {
        document.getElementById('delete_item_type').value = itemType;
        document.getElementById('delete_item_id').value = itemId;
        document.getElementById('delete_section_id').value = '';
        
        const modalBody = document.querySelector('#deleteModal .modal-body');
        if (itemName) {
            modalBody.innerHTML = `<p>Are you sure you want to delete "<strong>${itemName}</strong>"? This action cannot be undone.</p>`;
        } else {
            modalBody.innerHTML = '<p>Are you sure you want to delete this item? This action cannot be undone.</p>';
        }
        
        document.getElementById('deleteModal').style.display = 'block';
    }

    function deleteSection(unitId, sectionId, sectionName = '') {
        document.getElementById('delete_item_type').value = 'unit_section';
        document.getElementById('delete_item_id').value = unitId;
        document.getElementById('delete_section_id').value = sectionId;
        
        const modalBody = document.querySelector('#deleteModal .modal-body');
        if (sectionName) {
            modalBody.innerHTML = `<p>Are you sure you want to delete "<strong>${sectionName}</strong>"? This action cannot be undone.</p>`;
        } else {
            modalBody.innerHTML = '<p>Are you sure you want to delete this section? This action cannot be undone.</p>';
        }
        
        document.getElementById('deleteModal').style.display = 'block';
    }

    // Enhanced content loading functions
    function loadContent(itemType, itemId, title, content) {
        try {
            // Update UI
            document.getElementById('editor-title').textContent = title;
            document.getElementById('empty-state').style.display = 'none';
            document.getElementById('editor-container').style.display = 'flex';
            document.getElementById('save-btn').style.display = 'inline-block';
            document.getElementById('preview-btn').style.display = 'inline-block';

            // Show/hide parse button based on item type
            if (itemType === 'unit') {
                document.getElementById('parse-btn').style.display = 'inline-block';
                document.getElementById('parse-notice').style.display = 'block';
            } else {
                document.getElementById('parse-btn').style.display = 'none';
                document.getElementById('parse-notice').style.display = 'none';
            }

            // Set content in editor
            quill.root.innerHTML = content || '';

            // Update current item
            currentItem.type = itemType;
            currentItem.id = itemId;
            currentItem.sectionId = null;
            currentItem.originalContent = content || '';
            currentItem.title = title;
            isModified = false;

            updateContentStats();
            updateSaveButton();
            updateActiveState(itemType, itemId);

        } catch (error) {
            console.error('Error loading content:', error);
            showNotification('Error loading content', 'error');
        }
    }

    function loadSectionContent(unitId, sectionId, title, content) {
        try {
            // Update UI
            document.getElementById('editor-title').textContent = title;
            document.getElementById('empty-state').style.display = 'none';
            document.getElementById('editor-container').style.display = 'flex';
            document.getElementById('save-btn').style.display = 'inline-block';
            document.getElementById('preview-btn').style.display = 'inline-block';
            document.getElementById('parse-btn').style.display = 'none';
            document.getElementById('parse-notice').style.display = 'none';

            // Set content in editor
            quill.root.innerHTML = content || '';

            // Update current item
            currentItem.type = 'unit_section';
            currentItem.id = unitId;
            currentItem.sectionId = sectionId;
            currentItem.originalContent = content || '';
            currentItem.title = title;
            isModified = false;

            updateContentStats();
            updateSaveButton();
            updateActiveState('section', unitId, sectionId);

        } catch (error) {
            console.error('Error loading section content:', error);
            showNotification('Error loading section content', 'error');
        }
    }

    // Enhanced active state management
    function updateActiveState(itemType, itemId, sectionId = null) {
        // Remove active class from all items
        document.querySelectorAll('.module-item, .unit-item, .section-item').forEach(item => {
            item.classList.remove('active-item');
        });

        // Add active class to current item
        let activeElement = null;
        
        if (itemType === 'module') {
            activeElement = document.querySelector(`.module-item`);
        } else if (itemType === 'unit') {
            activeElement = document.querySelector(`.unit-item`);
        } else if (itemType === 'section' && sectionId) {
            activeElement = document.querySelector(`.section-item`);
        }

        if (activeElement) {
            activeElement.classList.add('active-item');
            activeElement.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    // Enhanced save content function
    function saveContent() {
        if (!currentItem.type || !currentItem.id) {
            showNotification('No item selected for editing.', 'error');
            return;
        }

        if (!isModified) {
            showNotification('No changes to save.', 'info');
            return;
        }

        try {
            const content = quill.root.innerHTML;
            
            // Create a form and submit
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            // Add CSRF token if implemented
            // const csrfToken = document.createElement('input');
            // csrfToken.type = 'hidden';
            // csrfToken.name = 'csrf_token';
            // csrfToken.value = '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token'] ?? ''; ?>';
            // form.appendChild(csrfToken);

            const itemType = document.createElement('input');
            itemType.type = 'hidden';
            itemType.name = 'item_type';
            itemType.value = currentItem.type;
            form.appendChild(itemType);

            const itemId = document.createElement('input');
            itemId.type = 'hidden';
            itemId.name = 'item_id';
            itemId.value = currentItem.id;
            form.appendChild(itemId);

            if (currentItem.sectionId) {
                const sectionId = document.createElement('input');
                sectionId.type = 'hidden';
                sectionId.name = 'section_id';
                sectionId.value = currentItem.sectionId;
                form.appendChild(sectionId);
            }

            const contentInput = document.createElement('input');
            contentInput.type = 'hidden';
            contentInput.name = 'content';
            contentInput.value = content;
            form.appendChild(contentInput);

            const submitBtn = document.createElement('input');
            submitBtn.type = 'hidden';
            submitBtn.name = 'update_content';
            submitBtn.value = '1';
            form.appendChild(submitBtn);

            document.body.appendChild(form);
            showNotification('Saving changes...', 'info');
            form.submit();

        } catch (error) {
            console.error('Error saving content:', error);
            showNotification('Error saving content', 'error');
        }
    }

    // Enhanced auto-parse content function
    function autoParseContent() {
        if (currentItem.type !== 'unit' || !currentItem.id) {
            showNotification('Auto-parsing is only available for units.', 'warning');
            return;
        }

        const content = quill.root.innerHTML;
        
        if (!content || content.trim().length < 10) {
            showNotification('Please add some content before auto-parsing.', 'warning');
            return;
        }

        document.getElementById('parse_item_type').value = currentItem.type;
        document.getElementById('parse_item_id').value = currentItem.id;
        document.getElementById('parse_content').value = content;
        
        document.getElementById('autoParseModal').style.display = 'block';
    }

    // Preview content function
    function previewContent() {
        const content = quill.root.innerHTML;
        const previewWindow = window.open('', '_blank');
        previewWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Content Preview</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 2rem; line-height: 1.6; }
                    h1, h2, h3, h4, h5, h6 { color: #333; }
                    p { margin-bottom: 1rem; }
                </style>
            </head>
            <body>
                ${content}
            </body>
            </html>
        `);
        previewWindow.document.close();
    }

    // Enhanced notification system
    function showNotification(message, type = 'info') {
        // Remove existing notifications
        const existingNotifications = document.querySelectorAll('.custom-notification');
        existingNotifications.forEach(notification => notification.remove());

        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} custom-notification`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideInRight 0.3s ease-out;
        `;
        
        notification.innerHTML = `
            ${message}
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        `;

        document.body.appendChild(notification);

        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }

    // Enhanced modal closing
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }

    // Enhanced keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            saveContent();
        }
        
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });

    function closeAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
    }

    // Before unload warning for unsaved changes
    window.addEventListener('beforeunload', function(e) {
        if (isModified) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            return e.returnValue;
        }
    });

    // Add CSS for animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .btn-pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(102, 126, 234, 0); }
            100% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0); }
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>