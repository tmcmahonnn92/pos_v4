<?php
/**
 * Debug script for pricing issues
 */

// Start session and include necessary files
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include your existing files
try {
    include_once 'config/config.php';
    include_once 'includes/functions.php';
    include_once 'includes/customer_functions.php';
    include_once 'includes/api_functions.php';
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'error' => 'Include error: ' . $e->getMessage(),
        'debug' => 'Failed to include required files'
    ]);
    exit;
}

// Check if we can call the function
try {
    // Test with some sample data
    $customer_id = $_SESSION['selected_customer']['id'] ?? 1; // Use session or default
    $product_ids = [113, 114]; // Sample product IDs
    
    echo json_encode([
        'debug' => 'Testing getCustomerProductPricingWithVariants',
        'customer_id' => $customer_id,
        'product_ids' => $product_ids,
        'session_customer' => $_SESSION['selected_customer'] ?? 'Not set'
    ]);
    
    // Try to call the function
    $result = getCustomerProductPricingWithVariants($customer_id, $product_ids);
    
    echo json_encode([
        'success' => true,
        'function_result' => $result,
        'debug' => 'Function executed successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => 'Exception in function call',
        'trace' => $e->getTraceAsString()
    ]);
} catch (Error $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => 'Fatal error in function call',
        'trace' => $e->getTraceAsString()
    ]);
}
?>
