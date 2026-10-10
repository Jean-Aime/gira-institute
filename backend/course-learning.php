<?php
session_start();
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Verify enrollment
$query = "SELECT e.*, c.title, c.description, c.image_url 
          FROM enrollments e
          JOIN courses c ON e.course_id = c.id
          WHERE e.user_id = ? AND e.course_id = ? AND e.access_granted = 1";
$stmt = $conn->prepare($query);
$stmt->execute([$user_id, $course_id]);
$enrollment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enrollment) {
    header('Location: dashboard.php');
    exit();
}

// Helper functions
function sanitizeOutput($content) {
    if (empty($content)) return '';
    
    $allowed_tags = '<p><br><strong><em><u><h1><h2><h3><h4><h5><h6><ul><ol><li><blockquote><span><div><table><thead><tbody><tr><th><td>';
    $content = strip_tags($content, $allowed_tags);
    
    $dangerous_attributes = [
        'onclick', 'onload', 'onerror', 'onmouseover', 'onkeypress', 
        'onkeydown', 'onkeyup', 'onfocus', 'onblur', 'onsubmit', 'onchange'
    ];
    
    foreach ($dangerous_attributes as $attr) {
        $content = preg_replace('/' . preg_quote($attr, '/') . '=[\'"][^\'"]*[\'"]/', '', $content);
        $content = str_ireplace($attr, '', $content);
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
                        'created_at' => $section_info['created_at'] ?? ''
                    ];
                }
            }
        }
    }
    
    return $sections;
}

function getSectionDisplayInfo($section_type, $custom_title = '') {
    $section_data = [
        'introduction' => ['number' => '1.0', 'title' => 'INTRODUCTION', 'icon' => '📚'],
        'objectives' => ['number' => '2.0', 'title' => 'OBJECTIVES', 'icon' => '🎯'],
        'main_content' => ['number' => '3.0', 'title' => 'MAIN CONTENT', 'icon' => '📖'],
        'conclusion' => ['number' => '4.0', 'title' => 'CONCLUSION', 'icon' => '✅'],
        'summary' => ['number' => '5.0', 'title' => 'SUMMARY', 'icon' => '📝'],
        'assignment' => ['number' => '6.0', 'title' => 'TUTOR MARKED ASSIGNMENT', 'icon' => '📋'],
        'references' => ['number' => '7.0', 'title' => 'REFERENCES', 'icon' => '📚']
    ];
    
    $data = $section_data[$section_type] ?? ['number' => 'Sec', 'title' => ucfirst(str_replace('_', ' ', $section_type)), 'icon' => '📄'];
    
    if (!empty($custom_title)) {
        $data['title'] = $custom_title;
    }
    
    return $data;
}

// Get course structure
$query = "SELECT * FROM course_chapters WHERE course_id = ? AND is_active = 1 ORDER BY display_order, chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$course_structure = [];
$total_sections = 0;
$completed_sections = 0;

foreach ($modules as $module) {
    $query = "SELECT cs.*,
              (SELECT COUNT(*) FROM user_section_progress WHERE section_id = cs.id AND section_type = 'subheader' AND user_id = ? AND is_completed = 1) as is_completed
              FROM course_subheaders cs 
              WHERE cs.chapter_id = ? AND cs.is_active = 1 ORDER BY cs.display_order, cs.subheader_number";
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id, $module['id']]);
    $units = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $module_units = [];
    foreach ($units as $unit) {
        $sections = parseSectionsFromContent($unit['content']);
        
        $module_units[] = [
            'unit' => $unit,
            'sections' => $sections
        ];
        
        $total_sections++;
        if ($unit['is_completed']) $completed_sections++;
        
        foreach ($sections as $section) {
            $total_sections++;
        }
    }
    
    $course_structure[] = [
        'module' => $module,
        'units' => $module_units
    ];
}

$progress = $total_sections > 0 ? round(($completed_sections / $total_sections) * 100) : 0;

// Get current content
$current_content = '';
$current_title = 'Welcome to ' . htmlspecialchars($enrollment['title']);
$current_type = 'welcome';

if (!empty($course_structure)) {
    $first_module = $course_structure[0];
    if (!empty($first_module['units'])) {
        $first_unit = $first_module['units'][0];
        if (!empty($first_unit['sections'])) {
            $first_section = $first_unit['sections'][0];
            $current_content = sanitizeOutput($first_section['content']);
            $current_title = $first_section['title'];
            $current_type = 'section';
        } else {
            $current_content = sanitizeOutput($first_unit['unit']['content']);
            $current_title = $first_unit['unit']['title'];
            $current_type = 'unit';
        }
    }
}

// Update last accessed
$query = "UPDATE enrollments SET last_accessed = NOW() WHERE user_id = ? AND course_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$user_id, $course_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - Learn</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --primary-gold: #D4AF37;
        --primary-gold-dark: #B8942F;
        --primary-gold-light: #E5C55F;
        --secondary-blue: #1C355E;
        --secondary-blue-dark: #162B4A;
        --secondary-blue-light: #2E4A6B;
        --accent-gold: #C9A34E;
        --success-color: #059669;
        --warning-color: #f59e0b;
        --info-color: #06b6d4;
        --danger-color: #dc2626;
        --gray-light: #f8fafc;
        --gray-border: #e2e8f0;
        --text-dark: #1f2937;
        --text-light: #6b7280;
        --bg-primary: #ffffff;
        --bg-secondary: #f8fafc;
        --bg-tertiary: #f1f5f9;
        --gradient-primary: linear-gradient(135deg, var(--primary-gold) 0%, var(--primary-gold-light) 100%);
        --gradient-secondary: linear-gradient(135deg, var(--secondary-blue) 0%, var(--secondary-blue-light) 100%);
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        --border-radius: 12px;
        --border-radius-sm: 8px;
    }
    
    * { box-sizing: border-box; }
    
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        background: var(--bg-secondary);
        margin: 0;
        padding: 0;
        color: var(--text-dark);
        line-height: 1.6;
    }
    
    .learning-container { 
        display: flex; 
        min-height: 100vh;
        background: #fff;
        gap: 0;
    }
    
    .sidebar { 
        width: 380px; 
        background: var(--bg-primary); 
        border-right: 1px solid var(--gray-border); 
        overflow-y: auto; 
        max-height: 100vh;
        display: flex;
        flex-direction: column;
        box-shadow: var(--shadow-sm);
    }
    
    .content-area { 
        flex: 1; 
        padding: 2.5rem; 
        overflow-y: auto; 
        max-height: 100vh;
        background: var(--bg-primary);
    }
    
    .progress-section {
        padding: 1.5rem;
        background: var(--gradient-secondary);
        color: white;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    
    .progress-bar { 
        height: 10px; 
        background: rgba(255, 255, 255, 0.2); 
        border-radius: 10px; 
        overflow: hidden; 
        margin: 1rem 0;
    }
    
    .progress-fill {
        height: 100%;
        background: var(--gradient-primary);
        border-radius: 10px;
        transition: width 0.5s ease;
    }
    
    .navigation-content {
        flex: 1;
        overflow-y: auto;
        padding: 1rem;
        background: var(--bg-primary);
    }
    
    .module-item { 
        margin-bottom: 1rem; 
        background: var(--bg-primary);
        border-radius: var(--border-radius-sm);
        border: 1px solid var(--gray-border);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
        transition: all 0.3s ease;
    }
    
    .module-header { 
        padding: 1.25rem; 
        background: var(--bg-primary); 
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .module-header:hover { background: var(--bg-tertiary); }
    
    .unit-list { 
        margin: 0; 
        display: none; 
        background: var(--bg-secondary);
    }
    
    .unit-list.expanded { display: block; }
    
    .unit-item { 
        padding: 1rem 1.25rem; 
        background: var(--bg-secondary); 
        border-bottom: 1px solid var(--gray-border);
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .unit-item:hover { background: var(--bg-tertiary); }
    
    .section-list { 
        margin: 0; 
        display: none; 
        background: var(--bg-primary);
    }
    
    .section-list.expanded { display: block; }
    
    .section-item {
        padding: 1rem 1.25rem 1rem 3rem;
        background: var(--bg-primary);
        border-bottom: 1px solid var(--gray-border);
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 0.9rem;
    }

    .section-item:hover { background: var(--bg-tertiary); }
    
    .section-item.active {
        background: var(--gradient-primary);
        color: white;
    }
    
    .content-header {
        background: var(--bg-primary);
        padding: 2rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-md);
        margin-bottom: 2rem;
        border-left: 6px solid var(--primary-gold);
    }
    
    .content-body { 
        line-height: 1.8; 
        font-size: 16px;
        background: var(--bg-primary);
        padding: 2.5rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-md);
        border: 1px solid var(--gray-border);
    }
    
    .content-body h1, .content-body h2, .content-body h3, .content-body h4 { 
        color: var(--text-dark); 
        margin-top: 2rem; 
        margin-bottom: 1rem; 
        font-weight: 600;
    }
    
    .content-body h1 {
        font-size: 2.25rem;
        border-bottom: 3px solid var(--primary-gold);
        padding-bottom: 0.75rem;
        margin-top: 0;
        color: var(--secondary-blue);
    }

    .content-body h2 {
        font-size: 1.75rem;
        color: var(--primary-gold);
        border-left: 4px solid var(--primary-gold);
        padding-left: 1rem;
    }
    
    .content-body h3 {
        font-size: 1.4rem;
        color: var(--secondary-blue);
        background: var(--bg-secondary);
        padding: 1rem 1.5rem;
        border-radius: var(--border-radius-sm);
        border-left: 4px solid var(--primary-gold);
    }
    
    .content-body p { 
        margin-bottom: 1.5rem; 
        text-align: justify;
        color: var(--text-dark);
    }
    
    .section-badge {
        background: var(--bg-tertiary);
        color: var(--text-dark);
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.75rem;
        text-transform: uppercase;
        font-weight: 700;
        margin-right: 0.75rem;
    }
    
    .progress-indicator { 
        width: 32px; 
        height: 32px; 
        border-radius: 50%; 
        background: var(--gray-border); 
        display: inline-flex; 
        align-items: center;
        justify-content: center;
        margin-right: 1rem;
        font-size: 0.8rem;
        font-weight: 700;
        transition: all 0.3s ease;
        flex-shrink: 0;
    }
    
    .progress-indicator.completed { 
        background: var(--success-color); 
        color: white;
    }
    
    .progress-indicator.current {
        background: var(--gradient-primary);
        color: white;
    }
    
    .toggle-icon { 
        transition: transform 0.3s ease;
        color: var(--text-light);
    }
    
    .toggle-icon.expanded { transform: rotate(90deg); }
    
    .navigation-controls {
        padding: 1.5rem;
        border-top: 1px solid var(--gray-border);
        background: var(--bg-primary);
        display: flex;
        justify-content: space-between;
        gap: 1rem;
    }
    
    .empty-content {
        text-align: center;
        padding: 3rem 2rem;
        color: var(--text-light);
        background: var(--bg-primary);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-md);
        margin: 2rem 0;
    }
    
    .empty-content i {
        font-size: 4rem;
        color: var(--gray-border);
        margin-bottom: 1.5rem;
        opacity: 0.5;
    }
    
    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: var(--border-radius-sm);
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
        box-shadow: var(--shadow-sm);
    }
    
    .btn-primary {
        background: var(--gradient-primary);
        color: white;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }
    
    .btn-outline {
        background: transparent;
        color: var(--text-dark);
        border: 2px solid var(--gray-border);
    }
    
    .btn-outline:hover {
        border-color: var(--primary-gold);
        color: var(--primary-gold);
        transform: translateY(-2px);
    }
    
    .btn-sm {
        padding: 0.6rem 1.2rem;
        font-size: 0.85rem;
    }
    
    .navigation-footer {
        background: var(--bg-primary);
        padding: 2rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-md);
        margin-top: 2rem;
        border: 1px solid var(--gray-border);
    }
    
    @media (max-width: 1024px) {
        .learning-container { flex-direction: column; }
        .sidebar { width: 100%; max-height: 400px; }
        .content-area { padding: 1.5rem; }
    }
    </style>
</head>
<body>
    <div class="learning-container">
        <div class="sidebar">
            <div class="progress-section">
                <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                    <?php if ($enrollment['image_url']): ?>
                    <img src="<?php echo htmlspecialchars($enrollment['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($enrollment['title']); ?>" 
                         style="width: 60px; height: 60px; border-radius: 12px; object-fit: cover;">
                    <?php else: ?>
                    <div style="width: 60px; height: 60px; border-radius: 12px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <?php endif; ?>
                    <div style="flex: 1;">
                        <h3 style="margin: 0; font-size: 1.2rem; color: white; font-weight: 600;"><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                        <p style="margin: 0.25rem 0 0 0; color: rgba(255,255,255,0.8); font-size: 0.9rem;">Your Learning Progress</p>
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem;">
                    <span style="font-size: 0.9rem; color: rgba(255,255,255,0.9);">
                        <?php echo $completed_sections; ?> of <?php echo $total_sections; ?> sections completed
                    </span>
                    <strong style="color: var(--primary-gold-light); font-size: 1.1rem;"><?php echo $progress; ?>%</strong>
                </div>
            </div>

            <div class="navigation-content">
                <?php if (empty($course_structure)): ?>
                <div class="empty-content">
                    <i class="fas fa-book-open"></i>
                    <h4>No Content Available</h4>
                    <p>Course content is being prepared. Please check back later.</p>
                </div>
                <?php else: ?>
                <?php foreach ($course_structure as $structure): ?>
                <div class="module-item">
                    <div class="module-header" onclick="toggleModule(<?php echo $structure['module']['id']; ?>)">
                        <div style="display: flex; align-items: center; flex: 1;">
                            <span class="progress-indicator" id="module-progress-<?php echo $structure['module']['id']; ?>">
                                <?php echo $structure['module']['chapter_number']; ?>
                            </span>
                            <div style="flex: 1;">
                                <strong style="display: block; font-size: 1rem;">Module <?php echo $structure['module']['chapter_number']; ?></strong>
                                <div style="font-size: 0.9rem; margin-top: 0.25rem; color: var(--text-light);"><?php echo htmlspecialchars($structure['module']['title']); ?></div>
                            </div>
                        </div>
                        <span class="toggle-icon" id="toggle-<?php echo $structure['module']['id']; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </span>
                    </div>

                    <div class="unit-list" id="units-<?php echo $structure['module']['id']; ?>">
                        <?php foreach ($structure['units'] as $unit_data): ?>
                        <?php $unit = $unit_data['unit']; ?>
                        <div class="unit-item" onclick="toggleUnit(<?php echo $unit['id']; ?>, event)">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; flex: 1;">
                                    <span class="progress-indicator <?php echo $unit['is_completed'] ? 'completed' : ''; ?>" id="unit-progress-<?php echo $unit['id']; ?>">
                                        <?php echo $unit['subheader_number']; ?>
                                    </span>
                                    <div style="flex: 1;">
                                        <strong style="display: block; font-size: 0.95rem;">Unit <?php echo $unit['subheader_number']; ?></strong>
                                        <div style="font-size: 0.85rem; margin-top: 0.25rem; color: var(--text-light);">
                                            <?php echo htmlspecialchars($unit['title']); ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="toggle-icon" id="toggle-unit-<?php echo $unit['id']; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </span>
                            </div>
                        </div>

                        <div class="section-list" id="sections-<?php echo $unit['id']; ?>">
                            <?php if (!empty($unit_data['sections'])): ?>
                            <?php foreach ($unit_data['sections'] as $index => $section): ?>
                            <?php $section_info = getSectionDisplayInfo($section['section_type'], $section['title']); ?>
                            <div class="section-item" onclick="loadSectionContent(<?php echo $unit['id']; ?>, <?php echo $index; ?>, '<?php echo htmlspecialchars($section_info['title']); ?>', `<?php echo htmlspecialchars(str_replace(['`', "\n", "\r"], ['\\`', '\\n', '\\r'], $section['content'])); ?>`)">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; flex: 1;">
                                        <span class="section-icon"><?php echo $section_info['icon']; ?></span>
                                        <span class="section-badge <?php echo htmlspecialchars($section['section_type'] ?? ''); ?>">
                                            <?php echo $section_info['number']; ?>
                                        </span>
                                        <span style="font-size: 0.85rem; font-weight: 500;"><?php echo htmlspecialchars($section_info['title']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="navigation-controls">
                <button class="btn btn-outline btn-sm" onclick="previousSection()" id="sidebar-prev-btn">
                    <i class="fas fa-arrow-left"></i> Previous
                </button>
                <button class="btn btn-primary btn-sm" onclick="nextSection()" id="sidebar-next-btn">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <div class="content-area">
            <?php if ($current_type === 'welcome'): ?>
            <div class="content-header">
                <h1 style="color: var(--secondary-blue); margin-bottom: 1rem;"><?php echo htmlspecialchars($current_title); ?></h1>
                <p style="color: var(--text-light); font-size: 1.2rem; line-height: 1.6; margin-bottom: 2rem;">
                    <?php echo htmlspecialchars($enrollment['description']); ?>
                </p>
            </div>
            <div class="content-body">
                <div class="empty-content">
                    <i class="fas fa-graduation-cap" style="color: var(--primary-gold);"></i>
                    <h3 style="color: var(--secondary-blue);">Welcome to Your Learning Journey</h3>
                    <p style="font-size: 1.1rem; max-width: 500px; margin: 0 auto 2rem auto;">Select a section from the sidebar to start your learning experience.</p>
                    <?php if (!empty($course_structure)): ?>
                    <button class="btn btn-primary" onclick="startLearning()" style="padding: 1rem 2rem; font-size: 1.1rem;">
                        <i class="fas fa-play"></i> Start Learning Now
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="content-header">
                <h1 id="content-title" style="margin: 0.5rem 0 1rem 0; color: var(--secondary-blue);"><?php echo htmlspecialchars($current_title); ?></h1>
            </div>
            <div class="content-body" id="content-body">
                <?php echo $current_content; ?>
            </div>
            
            <div class="navigation-footer">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <button class="btn btn-outline" onclick="previousSection()" id="prev-btn">
                        <i class="fas fa-arrow-left"></i> Previous Section
                    </button>
                    <button class="btn btn-primary" onclick="nextSection()" id="next-btn">
                        Next Section <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    let currentSectionIndex = 0;
    let sections = [];

    function toggleModule(moduleId) {
        const unitList = document.getElementById('units-' + moduleId);
        const toggleIcon = document.getElementById('toggle-' + moduleId);
        
        unitList.classList.toggle('expanded');
        toggleIcon.classList.toggle('expanded');
    }

    function toggleUnit(unitId, event) {
        if (event && event.stopPropagation) {
            event.stopPropagation();
        }
        const sectionList = document.getElementById('sections-' + unitId);
        const toggleIcon = document.getElementById('toggle-unit-' + unitId);
        
        sectionList.classList.toggle('expanded');
        toggleIcon.classList.toggle('expanded');
    }

    function loadSectionContent(unitId, sectionIndex, title, content) {
        try {
            document.getElementById('content-title').textContent = title;
            document.getElementById('content-body').innerHTML = content;

            // Remove active class from all sections
            document.querySelectorAll('.section-item').forEach(item => {
                item.classList.remove('active');
            });

            // Add active class to current section
            event.target.closest('.section-item').classList.add('active');

            // Update current section index
            const allSections = document.querySelectorAll('.section-item');
            currentSectionIndex = Array.from(allSections).indexOf(event.target.closest('.section-item'));

            // Update navigation buttons
            updateNavigation();

            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });

        } catch (error) {
            console.error('Error loading section content:', error);
        }
    }

    function updateNavigation() {
        const allSections = document.querySelectorAll('.section-item');
        const prevBtns = document.querySelectorAll('#prev-btn, #sidebar-prev-btn');
        const nextBtns = document.querySelectorAll('#next-btn, #sidebar-next-btn');

        prevBtns.forEach(btn => {
            btn.disabled = currentSectionIndex <= 0;
            btn.style.opacity = currentSectionIndex <= 0 ? '0.5' : '1';
        });

        nextBtns.forEach(btn => {
            btn.disabled = currentSectionIndex >= allSections.length - 1;
            btn.style.opacity = currentSectionIndex >= allSections.length - 1 ? '0.5' : '1';
        });
    }

    function previousSection() {
        const allSections = document.querySelectorAll('.section-item');
        if (currentSectionIndex > 0) {
            allSections[currentSectionIndex - 1].click();
        }
    }

    function nextSection() {
        const allSections = document.querySelectorAll('.section-item');
        if (currentSectionIndex < allSections.length - 1) {
            allSections[currentSectionIndex + 1].click();
        }
    }

    function startLearning() {
        const firstSection = document.querySelector('.section-item');
        if (firstSection) {
            firstSection.click();
        }
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        updateNavigation();
    });
    </script>
</body>
</html>