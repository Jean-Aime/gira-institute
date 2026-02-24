<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: shared-resources.php');
    exit();
}

// Debug: Check if resource exists
if (isset($_GET['debug'])) {
    echo "<h3>Debug Resource Access</h3>";
    echo "Resource ID: " . $_GET['id'] . "<br>";
    echo "User ID: " . $_SESSION['user_id'] . "<br>";
}

$database = new Database();
$db = $database->getConnection();

// Get resource and mark as read
$query = "SELECT * FROM shared_resources WHERE id = ? AND student_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_GET['id'], $_SESSION['user_id']]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resource) {
    if (isset($_GET['debug'])) {
        echo "Resource not found. ID: " . $_GET['id'] . ", User: " . $_SESSION['user_id'];
        exit();
    }
    header('Location: shared-resources.php?error=not_found');
    exit();
}

// Mark as read
$query = "UPDATE shared_resources SET is_read = 1 WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$resource['id']]);

// Debug mode - show resource info
if (isset($_GET['debug'])) {
    echo "<h3>Resource Debug Info</h3>";
    echo "<pre>" . print_r($resource, true) . "</pre>";
    
    if ($resource['file_path']) {
        echo "<h4>File Path Tests:</h4>";
        $paths = [
            $resource['file_path'],
            '../' . $resource['file_path'],
            str_replace('../', '', $resource['file_path']),
            '../' . str_replace('../', '', $resource['file_path'])
        ];
        
        foreach ($paths as $path) {
            echo $path . " - " . (file_exists($path) ? 'EXISTS' : 'NOT FOUND') . "<br>";
        }
    }
    exit();
}

// Handle different resource types
if ($resource['resource_type'] === 'document' && $resource['file_path']) {
    // Local document file
    $file_path = '../' . str_replace('../', '', $resource['file_path']);
    if (file_exists($file_path)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
        readfile($file_path);
        exit();
    }
} elseif (($resource['resource_type'] === 'video' || $resource['resource_type'] === 'video_file') && $resource['file_path']) {
    // Local video file - serve directly
    $file_path = $resource['file_path'];
    
    // Try different path combinations
    $possible_paths = [
        $file_path,
        '../' . $file_path,
        str_replace('../', '', $file_path),
        '../' . str_replace('../', '', $file_path)
    ];
    
    $actual_file = null;
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            $actual_file = $path;
            break;
        }
    }
    
    if ($actual_file && file_exists($actual_file)) {
        $ext = strtolower(pathinfo($actual_file, PATHINFO_EXTENSION));
        $mime_types = [
            'mp4' => 'video/mp4',
            'avi' => 'video/x-msvideo', 
            'mov' => 'video/quicktime',
            'wmv' => 'video/x-ms-wmv',
            'webm' => 'video/webm'
        ];
        
        $mime_type = $mime_types[$ext] ?? 'video/mp4';
        
        header('Content-Type: ' . $mime_type);
        header('Content-Length: ' . filesize($actual_file));
        header('Accept-Ranges: bytes');
        
        // Handle range requests for video seeking
        if (isset($_SERVER['HTTP_RANGE'])) {
            $range = $_SERVER['HTTP_RANGE'];
            $size = filesize($actual_file);
            $start = 0;
            $end = $size - 1;
            
            if (preg_match('/bytes=(\d+)-(\d*)/', $range, $matches)) {
                $start = intval($matches[1]);
                if (!empty($matches[2])) {
                    $end = intval($matches[2]);
                }
            }
            
            header('HTTP/1.1 206 Partial Content');
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
            header('Content-Length: ' . ($end - $start + 1));
            
            $file = fopen($actual_file, 'rb');
            fseek($file, $start);
            echo fread($file, $end - $start + 1);
            fclose($file);
        } else {
            readfile($actual_file);
        }
        exit();
    }
} elseif (($resource['resource_type'] === 'video' || $resource['resource_type'] === 'video_url') && $resource['video_url']) {
    // YouTube or external video URL
    header('Location: ' . $resource['video_url']);
    exit();
} elseif ($resource['resource_type'] === 'link' && $resource['external_link']) {
    // External link
    header('Location: ' . $resource['external_link']);
    exit();
}

// If we get here, something went wrong - show debug info
if (isset($_GET['debug'])) {
    echo "<h3>Debug Info</h3>";
    echo "Resource Type: " . $resource['resource_type'] . "<br>";
    echo "File Path: " . $resource['file_path'] . "<br>";
    echo "Video URL: " . $resource['video_url'] . "<br>";
    echo "External Link: " . $resource['external_link'] . "<br>";
    
    if ($resource['file_path']) {
        $possible_paths = [
            $resource['file_path'],
            '../' . $resource['file_path'],
            str_replace('../', '', $resource['file_path']),
            '../' . str_replace('../', '', $resource['file_path'])
        ];
        
        echo "<h4>Checking Paths:</h4>";
        foreach ($possible_paths as $path) {
            echo $path . " - " . (file_exists($path) ? 'EXISTS' : 'NOT FOUND') . "<br>";
        }
    }
    exit();
}

header('Location: shared-resources.php?error=1');
exit();
?>