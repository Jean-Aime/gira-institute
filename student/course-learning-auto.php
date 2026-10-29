<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$courseId = $_GET['id'] ?? 0;
$database = new Database();
$db = $database->getConnection();

// Get course details
$stmt = $db->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$courseId]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: my-courses.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - Learning</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            height: 100vh;
            overflow-y: auto;
            background: #f8f9fa;
            border-right: 1px solid #dee2e6;
        }
        .content-area {
            height: 100vh;
            overflow-y: auto;
            padding: 2rem;
        }
        .toc-item {
            padding: 0.5rem 1rem;
            cursor: pointer;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        .toc-item:hover {
            background: #e9ecef;
            border-left-color: #007bff;
        }
        .toc-item.active {
            background: #007bff;
            color: white;
            border-left-color: #0056b3;
        }
        .toc-item.completed {
            border-left-color: #28a745;
        }
        .toc-item.completed::after {
            content: '✓';
            float: right;
            color: #28a745;
            font-weight: bold;
        }
        .toc-item.active.completed::after {
            color: white;
        }
        .module-title {
            font-weight: bold;
            color: #495057;
            background: #e9ecef;
            margin: 0.5rem 0;
        }
        .unit-title {
            font-weight: 600;
            color: #6c757d;
            padding-left: 1.5rem;
        }
        .header-item {
            padding-left: 2rem;
            font-size: 0.9rem;
        }
        .header-item.level-2 { padding-left: 2.5rem; }
        .header-item.level-3 { padding-left: 3rem; }
        .progress-bar-container {
            position: sticky;
            top: 0;
            background: white;
            z-index: 100;
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }
        .loading {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
    </style>
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 sidebar">
                <div class="progress-bar-container">
                    <h6><?php echo htmlspecialchars($course['title']); ?></h6>
                    <div class="progress mb-2">
                        <div class="progress-bar" id="overall-progress" style="width: 0%"></div>
                    </div>
                    <small class="text-muted">Progress: <span id="progress-text">0%</span></small>
                </div>
                
                <div id="table-of-contents">
                    <div class="loading">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Loading course content...</p>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 content-area">
                <div id="content-display">
                    <div class="text-center py-5">
                        <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                        <h4>Welcome to the Course</h4>
                        <p class="text-muted">Select a topic from the sidebar to begin learning</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const courseId = <?php echo $courseId; ?>;
        let courseStructure = [];
        let currentContent = null;

        // Load course structure on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadCourseStructure();
        });

        async function loadCourseStructure() {
            try {
                const response = await fetch(`../api/content-api.php?action=get_structure&course_id=${courseId}`);
                const data = await response.json();
                
                if (data.error) {
                    throw new Error(data.error);
                }
                
                courseStructure = data;
                renderTableOfContents();
                updateProgress();
            } catch (error) {
                document.getElementById('table-of-contents').innerHTML = 
                    `<div class="alert alert-danger">Error loading content: ${error.message}</div>`;
            }
        }

        function renderTableOfContents() {
            const container = document.getElementById('table-of-contents');
            let html = '';

            courseStructure.forEach(item => {
                if (item.type === 'module') {
                    html += renderModule(item);
                } else if (item.type === 'header') {
                    html += renderHeader(item);
                }
            });

            container.innerHTML = html;
        }

        function renderModule(module) {
            let html = `<div class="toc-item module-title ${module.is_completed ? 'completed' : ''}" 
                            onclick="loadContent('module', ${module.id})">
                            <i class="fas fa-folder"></i> ${module.title}
                        </div>`;
            
            // Render units
            module.units.forEach(unit => {
                html += `<div class="toc-item unit-title ${unit.is_completed ? 'completed' : ''}" 
                             onclick="loadContent('unit', ${unit.id})">
                             <i class="fas fa-file-alt"></i> ${unit.title}
                         </div>`;
                
                // Render headers under unit
                unit.headers.forEach(header => {
                    html += renderHeader(header, true);
                });
            });
            
            // Render direct headers under module
            module.headers.forEach(header => {
                html += renderHeader(header);
            });
            
            return html;
        }

        function renderHeader(header, isUnderUnit = false) {
            const levelClass = `level-${header.level || 1}`;
            const baseClass = isUnderUnit ? 'header-item' : 'toc-item';
            
            return `<div class="${baseClass} ${levelClass} ${header.is_completed ? 'completed' : ''}" 
                         onclick="loadContent('header', ${header.id})">
                         <i class="fas fa-bookmark"></i> ${header.title}
                    </div>`;
        }

        async function loadContent(type, id) {
            // Update active state
            document.querySelectorAll('.toc-item').forEach(item => item.classList.remove('active'));
            event.target.classList.add('active');

            // Show loading
            document.getElementById('content-display').innerHTML = 
                '<div class="loading"><i class="fas fa-spinner fa-spin"></i><p>Loading content...</p></div>';

            try {
                const response = await fetch(`../api/content-api.php?action=get_content&type=${type}&id=${id}&course_id=${courseId}`);
                const content = await response.json();
                
                if (content.error) {
                    throw new Error(content.error);
                }
                
                currentContent = { type, id, ...content };
                renderContent(content);
            } catch (error) {
                document.getElementById('content-display').innerHTML = 
                    `<div class="alert alert-danger">Error loading content: ${error.message}</div>`;
            }
        }

        function renderContent(content) {
            const completedBadge = content.is_completed ? 
                '<span class="badge bg-success ms-2"><i class="fas fa-check"></i> Completed</span>' : '';
            
            const completeButton = !content.is_completed ? 
                `<button class="btn btn-success" onclick="markCompleted()">
                    <i class="fas fa-check"></i> Mark as Completed
                </button>` : 
                `<button class="btn btn-outline-success" disabled>
                    <i class="fas fa-check"></i> Completed
                </button>`;

            document.getElementById('content-display').innerHTML = `
                <div class="content-header mb-4">
                    <h2>${content.title} ${completedBadge}</h2>
                    <hr>
                </div>
                
                <div class="content-body mb-4">
                    ${content.content ? `<div class="content-text">${content.content.replace(/\n/g, '<br>')}</div>` : 
                      '<p class="text-muted">No content available for this section.</p>'}
                </div>
                
                <div class="content-actions">
                    ${completeButton}
                </div>
            `;
        }

        async function markCompleted() {
            if (!currentContent) return;

            try {
                const formData = new FormData();
                formData.append('type', currentContent.type);
                formData.append('id', currentContent.id);

                const response = await fetch(`../api/content-api.php?action=mark_completed&course_id=${courseId}`, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Update UI
                    currentContent.is_completed = true;
                    renderContent(currentContent);
                    
                    // Update sidebar
                    const activeItem = document.querySelector('.toc-item.active');
                    if (activeItem) {
                        activeItem.classList.add('completed');
                    }
                    
                    // Refresh structure and progress
                    await loadCourseStructure();
                } else {
                    alert('Error marking as completed: ' + result.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function updateProgress() {
            let totalItems = 0;
            let completedItems = 0;

            function countItems(items) {
                items.forEach(item => {
                    totalItems++;
                    if (item.is_completed) completedItems++;
                    
                    if (item.units) {
                        countItems(item.units);
                        item.units.forEach(unit => {
                            if (unit.headers) countItems(unit.headers);
                        });
                    }
                    if (item.headers) countItems(item.headers);
                });
            }

            countItems(courseStructure);
            
            const percentage = totalItems > 0 ? Math.round((completedItems / totalItems) * 100) : 0;
            
            document.getElementById('overall-progress').style.width = percentage + '%';
            document.getElementById('progress-text').textContent = percentage + '%';
        }
    </script>
</body>
</html>