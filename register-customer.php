<?php
require_once __DIR__ . '/config/api.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !is_array($data) || !isset($data[0]['email'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$url = API_BASE_V3 . 'customers';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-Auth-Token: " . ACCESS_TOKEN,
    "Content-Type: application/json",
    "Accept: application/json"
]);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code >= 200 && $http_code < 300) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode([
        'success' => false,
        'error' => $response,
        'http_code' => $http_code,
        'debug_payload' => $data[0]
    ]);
}
