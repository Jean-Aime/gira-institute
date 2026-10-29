<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-track page views
if (file_exists(__DIR__ . '/../config/database.php') && file_exists(__DIR__ . '/analytics.php')) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/analytics.php';
    try {
        $database = new Database();
        $conn = $database->getConnection();
        $page_title = basename($_SERVER['PHP_SELF'], '.php');
        trackEvent($conn, 'page_view', ['page_title' => ucfirst(str_replace('-', ' ', $page_title))]);
    } catch (Exception $e) {
        // Silent fail
    }
}

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? null;

// Determine base path - use absolute paths from web root
$scriptName = $_SERVER['SCRIPT_NAME'];
$basePath = '';

// If we're in a subdirectory, adjust the base path
if (strpos($scriptName, '/new/admin/') !== false) {
    $basePath = '/new/';
} elseif (strpos($scriptName, '/new/student/') !== false) {
    $basePath = '/new/';
} elseif (strpos($scriptName, '/new/') !== false) {
    $basePath = '/new/';
}

// Add Font Awesome if not already included
if (!isset($fontAwesomeIncluded)) {
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">';
    $fontAwesomeIncluded = true;
}
?>

<?php include __DIR__ . '/csrf-assets.php'; ?>

<!-- Top Header -->
<div class="top-header">
    <div class="container">
        <div style="display: flex; align-items: center; justify-content: center; gap: 1rem; padding: 1rem 0; text-align: center;">
            <img src="<?php echo $basePath; ?>assets/images/logo.png" alt="GIRA Logo" style="width: 120px; height: 120px; object-fit: contain;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 0.25rem;">Global Institute of Research & Advisory</h1>
                <p style="font-size: 1rem; font-weight: 600; color: var(--primary-blue); margin: 0;">Empowering Global Potential with Innovative Research and Strategic Solutions</p>
            </div>
        </div>
    </div>
</div>

<header class="header">
    <div class="container">
        <nav class="nav">
            
            <div class="search-bar">
                <form action="<?php echo $basePath; ?>search.php" method="GET" style="width: 100%;">
                    <input type="text" name="q" placeholder="Search for anything" id="searchInput" autocomplete="off">
                    <div id="searchResults" class="search-results" style="display: none;"></div>
                </form>
            </div>
            
            <button class="mobile-menu-btn">
                <span></span>
                <span></span>
                <span></span>
            </button>
            
            <ul class="nav-links">
                <li><a href="<?php echo $basePath; ?>index.php">Home</a></li>
                <li><a href="<?php echo $basePath; ?>about.php">About</a></li>
                <li><a href="<?php echo $basePath; ?>focus-areas.php">Focus Areas</a></li>
                <li><a href="<?php echo $basePath; ?>services.php">Services</a></li>
                <li><a href="<?php echo $basePath; ?>courses.php">Training</a></li>
                <li><a href="<?php echo $basePath; ?>products.php">Products</a></li>
                <li><a href="<?php echo $basePath; ?>publications.php">Publications</a></li>
                <li><a href="<?php echo $basePath; ?>contact.php">Contact</a></li>
                <?php if ($isLoggedIn): ?>
                    <?php if ($userRole === 'admin'): ?>
                        <li><a href="<?php echo $basePath; ?>admin/dashboard.php">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo $basePath; ?>student/dashboard-pro.php">My Learning</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo $basePath; ?>logout.php">Logout</a></li>
                <?php else: ?>
                    <li><button onclick="openJoinModal()" class="btn">Join Now</button></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<!-- Join Now Modal -->
<div id="joinModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 16px; width: 90%; max-width: 800px; overflow: hidden; box-shadow: var(--shadow-xl);">
        <!-- Modal Header -->
        <div style="background: var(--gradient-primary); color: white; padding: 1.5rem; text-align: center; position: relative;">
            <h2 style="margin: 0; font-size: 1.5rem;">Join GIRA Learning</h2>
            <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; opacity: 0.9;">Empowering Global Potential with Innovative Research</p>
            <button onclick="closeJoinModal()" style="position: absolute; top: 1rem; right: 1rem; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        
        <!-- Main Content -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; min-height: 400px;">
            <!-- Left Side - GIRA Info -->
            <div style="background: var(--bg-secondary); padding: 2rem; display: flex; flex-direction: column; justify-content: center;">
                <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                    <div style="width: 50px; height: 50px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.2rem;">G</div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-primary);">Global Institute of Research & Advisory</h3>
                        <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">Premier institution for research & consulting</p>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
                    <div style="padding: 1rem; background: white; border-radius: 12px; border-left: 4px solid var(--primary-blue);">
                        <div style="color: var(--primary-blue); font-weight: 700; margin-bottom: 0.5rem;">✓ Excellence</div>
                        <div style="color: var(--text-secondary); font-size: 0.9rem;">Quality & Professionalism</div>
                    </div>
                    <div style="padding: 1rem; background: white; border-radius: 12px; border-left: 4px solid var(--secondary-green);">
                        <div style="color: var(--secondary-green); font-weight: 700; margin-bottom: 0.5rem;">✓ Innovation</div>
                        <div style="color: var(--text-secondary); font-size: 0.9rem;">Cutting-edge Solutions</div>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Forms -->
            <div style="background: white;">
                <!-- Modal Tabs -->
                <div style="display: flex; background: var(--bg-secondary); border-bottom: 1px solid var(--border-light);">
                    <button id="loginTab" onclick="switchTab('login')" style="flex: 1; padding: 1rem; border: none; background: var(--bg-primary); color: var(--primary-blue); font-weight: 600; cursor: pointer;">Login</button>
                    <button id="signupTab" onclick="switchTab('signup')" style="flex: 1; padding: 1rem; border: none; background: var(--bg-secondary); color: var(--text-secondary); font-weight: 600; cursor: pointer;">Sign Up</button>
                </div>
        
                <!-- Login Form -->
                <div id="loginForm" style="padding: 2rem;">
                    <form action="<?php echo $basePath; ?>login.php" method="POST">
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Email</label>
                            <input type="email" name="email" required style="width: 100%; padding: 0.75rem; border: 2px solid var(--border-color); border-radius: 8px; font-size: 1rem;">
                        </div>
                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Password</label>
                            <input type="password" name="password" required style="width: 100%; padding: 0.75rem; border: 2px solid var(--border-color); border-radius: 8px; font-size: 1rem;">
                        </div>
                        <button type="submit" style="width: 100%; padding: 0.875rem; background: var(--gradient-primary); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">Login</button>
                    </form>
                </div>
                
                <!-- Signup Form -->
                <div id="signupForm" style="display: none; padding: 2rem;">
                    <form action="<?php echo $basePath; ?>register.php" method="POST">
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Full Name</label>
                            <input type="text" name="full_name" required style="width: 100%; padding: 0.75rem; border: 2px solid var(--border-color); border-radius: 8px; font-size: 1rem;">
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Email</label>
                            <input type="email" name="email" required style="width: 100%; padding: 0.75rem; border: 2px solid var(--border-color); border-radius: 8px; font-size: 1rem;">
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Password</label>
                            <input type="password" name="password" required style="width: 100%; padding: 0.75rem; border: 2px solid var(--border-color); border-radius: 8px; font-size: 1rem;">
                        </div>
                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Confirm Password</label>
                            <input type="password" name="confirm_password" required style="width: 100%; padding: 0.75rem; border: 2px solid var(--border-color); border-radius: 8px; font-size: 1rem;">
                        </div>
                        <button type="submit" style="width: 100%; padding: 0.875rem; background: var(--gradient-secondary); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">Sign Up</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.basePath = '<?php echo $basePath; ?>';
    window.searchApiPath = '<?php echo $basePath; ?>api/search.php';
    
    function openJoinModal() {
        document.getElementById('joinModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    function closeJoinModal() {
        document.getElementById('joinModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    function switchTab(tab) {
        const loginTab = document.getElementById('loginTab');
        const signupTab = document.getElementById('signupTab');
        const loginForm = document.getElementById('loginForm');
        const signupForm = document.getElementById('signupForm');
        
        if (tab === 'login') {
            loginTab.style.background = 'var(--bg-primary)';
            loginTab.style.color = 'var(--primary-blue)';
            signupTab.style.background = 'var(--bg-secondary)';
            signupTab.style.color = 'var(--text-secondary)';
            loginForm.style.display = 'block';
            signupForm.style.display = 'none';
        } else {
            signupTab.style.background = 'var(--bg-primary)';
            signupTab.style.color = 'var(--secondary-green)';
            loginTab.style.background = 'var(--bg-secondary)';
            loginTab.style.color = 'var(--text-secondary)';
            signupForm.style.display = 'block';
            loginForm.style.display = 'none';
        }
    }
    
    // Close modal when clicking outside
    document.getElementById('joinModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeJoinModal();
        }
    });
</script>