<?php
/**
 * DEBUG FILE - Use this to diagnose 500 errors
 * ⚠️ DELETE THIS FILE AFTER DEBUGGING!
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Debug - GIRA Admin</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .debug-section {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success {
            color: #22c55e;
            font-weight: bold;
        }
        .error {
            color: #ef4444;
            font-weight: bold;
        }
        .warning {
            color: #f59e0b;
            font-weight: bold;
        }
        h1 {
            color: #1f2937;
        }
        h2 {
            color: #4b5563;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 10px;
        }
        .info-row {
            padding: 8px 0;
            border-bottom: 1px solid #f3f4f6;
        }
        .label {
            display: inline-block;
            width: 200px;
            font-weight: bold;
            color: #6b7280;
        }
        code {
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
        .alert {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <h1>🔍 GIRA Admin - Server Debug Information</h1>
    
    <div class="alert">
        <strong>⚠️ SECURITY WARNING:</strong> This file displays sensitive server information. 
        <strong>DELETE THIS FILE</strong> after debugging!
    </div>

    <!-- PHP Information -->
    <div class="debug-section">
        <h2>📋 PHP Information</h2>
        <div class="info-row">
            <span class="label">PHP Version:</span>
            <code><?php echo phpversion(); ?></code>
            <?php if (version_compare(phpversion(), '7.4.0', '>=')): ?>
                <span class="success">✅ OK</span>
            <?php else: ?>
                <span class="error">❌ Too old (need 7.4+)</span>
            <?php endif; ?>
        </div>
        <div class="info-row">
            <span class="label">Server Software:</span>
            <code><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></code>
        </div>
        <div class="info-row">
            <span class="label">Document Root:</span>
            <code><?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?></code>
        </div>
        <div class="info-row">
            <span class="label">Current Script:</span>
            <code><?php echo __FILE__; ?></code>
        </div>
    </div>

    <!-- File Existence Check -->
    <div class="debug-section">
        <h2>📁 Required Files Check</h2>
        <?php
        $required_files = [
            'index.php' => 'Admin Index',
            'dashboard.php' => 'Admin Dashboard',
            '../config/database.php' => 'Database Config',
            '../includes/session.php' => 'Session Helper',
            '../includes/manager_permissions.php' => 'Permission Helper',
            '../login.php' => 'Login Page',
            '../assets/css/style.css' => 'Main Stylesheet'
        ];

        foreach ($required_files as $file => $description):
            $exists = file_exists($file);
            $readable = $exists ? is_readable($file) : false;
        ?>
            <div class="info-row">
                <span class="label"><?php echo $description; ?>:</span>
                <code><?php echo $file; ?></code>
                <?php if ($exists && $readable): ?>
                    <span class="success">✅ Exists & Readable</span>
                <?php elseif ($exists): ?>
                    <span class="warning">⚠️ Exists but not readable</span>
                <?php else: ?>
                    <span class="error">❌ Missing</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Database Connection Test -->
    <div class="debug-section">
        <h2>🗄️ Database Connection Test</h2>
        <?php
        try {
            if (file_exists('../config/database.php')) {
                require_once '../config/database.php';
                $database = new Database();
                $conn = $database->getConnection();
                
                if ($conn) {
                    echo '<div class="info-row">';
                    echo '<span class="label">Database Connection:</span>';
                    echo '<span class="success">✅ Connected Successfully</span>';
                    echo '</div>';
                    
                    // Test a simple query
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    echo '<div class="info-row">';
                    echo '<span class="label">Users Table:</span>';
                    echo '<span class="success">✅ Accessible (' . $result['count'] . ' users)</span>';
                    echo '</div>';
                } else {
                    echo '<div class="info-row">';
                    echo '<span class="label">Database Connection:</span>';
                    echo '<span class="error">❌ Connection failed</span>';
                    echo '</div>';
                }
            } else {
                echo '<div class="info-row">';
                echo '<span class="label">Database Config:</span>';
                echo '<span class="error">❌ config/database.php not found</span>';
                echo '</div>';
            }
        } catch (Exception $e) {
            echo '<div class="info-row">';
            echo '<span class="label">Database Error:</span>';
            echo '<span class="error">❌ ' . htmlspecialchars($e->getMessage()) . '</span>';
            echo '</div>';
        }
        ?>
    </div>

    <!-- Session Test -->
    <div class="debug-section">
        <h2>🔐 Session Test</h2>
        <?php
        try {
            if (!session_id()) {
                session_start();
            }
            echo '<div class="info-row">';
            echo '<span class="label">Session Status:</span>';
            echo '<span class="success">✅ Session started</span>';
            echo '</div>';
            
            echo '<div class="info-row">';
            echo '<span class="label">Session ID:</span>';
            echo '<code>' . session_id() . '</code>';
            echo '</div>';
            
            echo '<div class="info-row">';
            echo '<span class="label">Session Save Path:</span>';
            echo '<code>' . session_save_path() . '</code>';
            echo '</div>';
        } catch (Exception $e) {
            echo '<div class="info-row">';
            echo '<span class="label">Session Error:</span>';
            echo '<span class="error">❌ ' . htmlspecialchars($e->getMessage()) . '</span>';
            echo '</div>';
        }
        ?>
    </div>

    <!-- PHP Extensions -->
    <div class="debug-section">
        <h2>🔌 PHP Extensions</h2>
        <?php
        $required_extensions = [
            'pdo' => 'PDO',
            'pdo_mysql' => 'PDO MySQL',
            'mysqli' => 'MySQLi',
            'json' => 'JSON',
            'mbstring' => 'Multibyte String',
            'session' => 'Session'
        ];

        foreach ($required_extensions as $ext => $name):
            $loaded = extension_loaded($ext);
        ?>
            <div class="info-row">
                <span class="label"><?php echo $name; ?>:</span>
                <?php if ($loaded): ?>
                    <span class="success">✅ Loaded</span>
                <?php else: ?>
                    <span class="error">❌ Not loaded</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- File Permissions -->
    <div class="debug-section">
        <h2>🔒 File Permissions</h2>
        <?php
        $check_permissions = [
            '.' => 'Admin Directory',
            '../uploads' => 'Uploads Directory',
            '../config' => 'Config Directory'
        ];

        foreach ($check_permissions as $path => $description):
            if (file_exists($path)):
                $perms = fileperms($path);
                $perms_string = substr(sprintf('%o', $perms), -4);
                $writable = is_writable($path);
        ?>
            <div class="info-row">
                <span class="label"><?php echo $description; ?>:</span>
                <code><?php echo $perms_string; ?></code>
                <?php if ($writable): ?>
                    <span class="success">✅ Writable</span>
                <?php else: ?>
                    <span class="warning">⚠️ Not writable</span>
                <?php endif; ?>
            </div>
        <?php 
            endif;
        endforeach; 
        ?>
    </div>

    <!-- Recommendations -->
    <div class="debug-section">
        <h2>💡 Recommendations</h2>
        <ul>
            <li>If all checks pass ✅, the 500 error might be in specific page code</li>
            <li>If database fails ❌, check credentials in <code>config/database.php</code></li>
            <li>If files are missing ❌, upload them from your local development</li>
            <li>If permissions are wrong ⚠️, set files to 644 and folders to 755</li>
            <li><strong>DELETE THIS FILE after debugging!</strong></li>
        </ul>
    </div>

    <div class="alert">
        <strong>🔴 IMPORTANT:</strong> Delete this file immediately after debugging!<br>
        Command: <code>rm admin/debug.php</code> or delete via FTP/cPanel
    </div>

</body>
</html>
