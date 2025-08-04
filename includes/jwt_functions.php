<?php
/**
 * BigCommerce JWT Customer Login Functions
 * Handles automatic customer login for cart URLs
 */

/**
 * Create JWT token from header, payload and secret
 * @param array $header JWT header
 * @param array $payload JWT payload  
 * @param string $secret JWT secret
 * @return string|false JWT token or false on failure
 */
function createJWT($header, $payload, $secret) {
    $header_encoded = base64url_encode(json_encode($header));
    $payload_encoded = base64url_encode(json_encode($payload));
    
    $signature = hash_hmac('sha256', $header_encoded . "." . $payload_encoded, $secret, true);
    $signature_encoded = base64url_encode($signature);
    
    return $header_encoded . "." . $payload_encoded . "." . $signature_encoded;
}

/**
 * REMOVED: createBigCommerceCartWithLogin() to prevent redeclaration error
 * This function is now handled in cart_functions.php with address isolation
 */

/**
 * Generate customer login token for existing cart URL (wrapper function)
 * @param int $customer_id Customer ID
 * @param string $cart_url Cart or checkout URL
 * @return array Response with login URL
 */
function generateCustomerLoginTokenResponse($customer_id, $cart_url) {
    $jwt_token = generateBigCommerceJWT(CLIENT_ID, CLIENT_SECRET, STORE_HASH, $customer_id, $cart_url);
    
    if ($jwt_token) {
        $login_url = "https://store-" . STORE_HASH . ".mybigcommerce.com/login/token/" . $jwt_token;
        
        return successResponse(array(
            'login_url' => $login_url,
            'jwt_token' => $jwt_token,
            'redirect_url' => $cart_url
        ));
    }
    
    return errorResponse('Failed to generate JWT token');
}

?>
