<?php
/**
 * Clear Customer Session Cache
 * Enhanced utility to clear cached customer data and addresses
 */

session_start();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'clear':
        unset($_SESSION['selected_customer']);
        $response = ['success' => true, 'message' => 'Customer cache cleared'];
        break;
        
    case 'clear_all':
        // Clear everything - customer, addresses, cart
        unset($_SESSION['selected_customer']);
        unset($_SESSION['cart']);
        
        // Initialize empty cart
        $_SESSION['cart'] = [];
        
        $response = [
            'success' => true, 
            'message' => 'All session data cleared',
            'cleared' => ['customer', 'addresses', 'cart']
        ];
        break;
        
    case 'refresh':
        if (isset($_SESSION['selected_customer']['id'])) {
            $customer_id = $_SESSION['selected_customer']['id'];
            unset($_SESSION['selected_customer']);
            $response = ['success' => true, 'message' => "Customer $customer_id cache cleared - please re-select"];
        } else {
            $response = ['success' => false, 'message' => 'No customer to refresh'];
        }
        break;
        
    case 'clear_addresses':
        if (isset($_SESSION['selected_customer'])) {
            unset($_SESSION['selected_customer']['selected_address']);
            unset($_SESSION['selected_customer']['addresses']);
            $response = ['success' => true, 'message' => 'Address data cleared'];
        } else {
            $response = ['success' => false, 'message' => 'No customer data to clear addresses from'];
        }
        break;
        
    case 'clear_cart':
        $_SESSION['cart'] = [];
        $response = ['success' => true, 'message' => 'Cart cleared'];
        break;
        
    case 'check':
        $hasCustomer = isset($_SESSION['selected_customer']);
        $hasAddress = isset($_SESSION['selected_customer']['selected_address']);
        $hasCustomFields = isset($_SESSION['selected_customer']['selected_address']['form_fields']);
        $cartCount = count($_SESSION['cart'] ?? []);
        
        $response = [
            'success' => true,
            'has_customer' => $hasCustomer,
            'has_address' => $hasAddress,
            'has_custom_fields' => $hasCustomFields,
            'cart_count' => $cartCount,
            'customer_id' => $_SESSION['selected_customer']['id'] ?? null,
            'session_id' => session_id()
        ];
        break;
        
    default:
        $response = ['success' => false, 'message' => 'Invalid action'];
}

header('Content-Type: application/json');
echo json_encode($response);
?>
