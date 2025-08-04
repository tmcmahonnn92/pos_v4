<?php
/**
 * Create Customer Group API Handler
 * Handles the creation of new customer groups in BigCommerce
 */

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['name']) || !isset($input['api_config'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

$groupName = $input['name'];
$apiConfig = $input['api_config'];

// Create customer group via BigCommerce API
$ch = curl_init($apiConfig['apiUrl']);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Auth-Token: ' . $apiConfig['accessToken'],
    'Accept: application/json',
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'name' => $groupName,
    'is_group_for_guests' => false
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 201) {
    $groupData = json_decode($response, true);
    echo json_encode([
        'success' => true,
        'group_id' => $groupData['id'],
        'name' => $groupData['name']
    ]);
} else {
    $error = '';
    if ($response) {
        $errorData = json_decode($response, true);
        if (isset($errorData['errors'])) {
            $error = is_array($errorData['errors']) ? implode(', ', $errorData['errors']) : $errorData['errors'];
        } elseif (isset($errorData['title'])) {
            $error = $errorData['title'];
        } else {
            $error = 'Unknown API error';
        }
    } else {
        $error = 'Failed to connect to API';
    }
    
    http_response_code($httpCode ?: 500);
    echo json_encode([
        'success' => false,
        'error' => $error,
        'http_code' => $httpCode
    ]);
}
?>