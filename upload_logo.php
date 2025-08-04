<?php
/**
 * WebDAV Logo Upload Handler
 * Handles uploading customer group logos to BigCommerce WebDAV
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set max execution time
set_time_limit(60);

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Check if file was uploaded
if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error: ' . ($_FILES['logo']['error'] ?? 'unknown')]);
    exit;
}

// Get parameters
$filename = $_POST['filename'] ?? null;
$webdavConfig = json_decode($_POST['webdav_config'] ?? '{}', true);

if (!$filename || empty($webdavConfig)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

// Get file info
$file = $_FILES['logo'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/jpg'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid file type. Only JPG files are allowed. Detected: ' . $mimeType]);
    exit;
}

// Setup WebDAV parameters
$base_url = rtrim($webdavConfig['url'], '/') . '/';
$username = $webdavConfig['username'];
$password = $webdavConfig['password'];
$target_dir = 'content/';
$remote_path = $base_url . $target_dir . $filename;

// Read file content
$fileContent = file_get_contents($file['tmp_name']);
if ($fileContent === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to read uploaded file']);
    exit;
}

// Setup cURL with the alternate method that works better
$ch = curl_init($remote_path);

// Set authentication
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_DIGEST);
curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");

// Use PUT with POSTFIELDS (more reliable than INFILE)
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// Set headers
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Expect:',
    'Content-Type: image/jpeg',
    'Content-Length: ' . strlen($fileContent)
]);

// Set timeout
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

// For debugging - capture verbose output
$verbose = fopen('php://temp', 'w+');
curl_setopt($ch, CURLOPT_STDERR, $verbose);
curl_setopt($ch, CURLOPT_VERBOSE, true);

// Execute request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
$errno = curl_errno($ch);

// Get verbose log
rewind($verbose);
$verboseLog = stream_get_contents($verbose);
fclose($verbose);

// Close cURL
curl_close($ch);

// Prepare debug info
$debug_info = [
    'http_code' => $httpCode,
    'curl_error' => $error,
    'curl_errno' => $errno,
    'remote_path' => $remote_path,
    'file_size' => strlen($fileContent),
    'verbose_log' => $verboseLog
];

// Return response
if ($httpCode >= 200 && $httpCode < 300) {
    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'path' => $target_dir . $filename,
        'url' => $remote_path,
        'http_code' => $httpCode,
        'debug' => $debug_info
    ]);
} else {
    http_response_code($httpCode ?: 500);
    echo json_encode([
        'success' => false,
        'error' => $error ?: 'Failed to upload file (HTTP ' . $httpCode . ')',
        'debug' => $debug_info
    ]);
}
?>