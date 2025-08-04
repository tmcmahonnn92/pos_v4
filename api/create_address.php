<?php
/**
 * Create Address API Endpoint
 * Handles address creation for customers
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include necessary files
require_once '../config/api.php';
require_once '../includes/api_functions.php';

// Start session
session_start();

// Set content type to JSON
header('Content-Type: application/json');

// Function to return JSON response
function jsonResponse($status, $message, $data = null) {
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', 'Method not allowed');
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$requiredFields = ['customer_id', 'first_name', 'last_name', 'address1', 'city', 'country_code'];
foreach ($requiredFields as $field) {
    if (empty($input[$field])) {
        jsonResponse('error', "Missing required field: $field");
    }
}

// Initialize API
$bigcommerce = getBigCommerceAPI();

// Prepare address data
$addressData = [
    'first_name' => $input['first_name'],
    'last_name' => $input['last_name'],
    'company' => $input['company'] ?? '',
    'phone' => $input['phone'] ?? '',
    'street_1' => $input['address1'],
    'street_2' => $input['address2'] ?? '',
    'city' => $input['city'],
    'state' => $input['state_or_province'] ?? '',
    'zip' => $input['postal_code'] ?? '',
    'country' => $input['country_code'],
    'country_iso2' => $input['country_code']
];

try {
    // Create address using BigCommerce API
    $customerId = $input['customer_id'];
    $result = $bigcommerce->createResource(
        "/customers/{$customerId}/addresses",
        $addressData
    );
    
    if ($result) {
        // Update customer addresses in session
        if (isset($_SESSION['selected_customer_addresses'])) {
            $_SESSION['selected_customer_addresses'][] = $result;
        }
        
        jsonResponse('success', 'Address created successfully', $result);
    } else {
        jsonResponse('error', 'Failed to create address');
    }
    
} catch (Exception $e) {
    error_log('Error creating address: ' . $e->getMessage());
    jsonResponse('error', 'Error creating address: ' . $e->getMessage());
}
