<?php
/**
 * Get display info for a variant (stock and custom price)
 * @param array $variant Variant data
 * @param float|null $custom_price Optional custom price override
 * @return array
 */
function getVariantDisplayInfo($variant, $custom_price = null) {
    return [
        'variant_id' => $variant['variant_id'] ?? $variant['id'] ?? null,
        'sku' => $variant['sku'] ?? '',
        'name' => $variant['name'] ?? '',
        'inventory_level' => getVariantStock($variant),
        'price' => $custom_price !== null ? $custom_price : ($variant['price'] ?? 0),
        'options' => $variant['options'] ?? [],
    ];
}
/**
 * Map address and custom fields to BigCommerce API format
 * @param array $address Raw address (may include custom fields)
 * @return array Mapped address
 */
function mapAddressForBigCommerce($address) {
    $mapped = [
        'first_name' => $address['first_name'] ?? '',
        'last_name' => $address['last_name'] ?? '',
        'company' => $address['company'] ?? '',
        'address1' => $address['street_1'] ?? ($address['address1'] ?? ''),
        'address2' => $address['street_2'] ?? ($address['address2'] ?? ''),
        'city' => $address['city'] ?? '',
        'state_or_province' => $address['state'] ?? ($address['state_or_province'] ?? ''),
        'postal_code' => $address['zip'] ?? ($address['postal_code'] ?? ''),
        'country' => $address['country'] ?? '',
        'country_iso2' => $address['country_iso2'] ?? '',
        'phone' => $address['phone'] ?? '',
    ];
    // Merge custom form fields if present
    if (isset($address['form_fields']) && is_array($address['form_fields'])) {
        foreach ($address['form_fields'] as $field) {
            $mapped[$field['name']] = $field['value'];
        }
    }
    return $mapped;
}

/**
 * Validate required address fields for BigCommerce
 * @param array $address Mapped address
 * @return array List of missing fields
 */
function validateBigCommerceAddress($address) {
    $required = ['first_name', 'last_name', 'address1', 'city', 'state_or_province', 'postal_code', 'country_iso2', 'phone'];
    $missing = [];

    foreach ($required as $field) {
        if (empty($address[$field])) {
            error_log("Missing field '$field' - value: '" . ($address[$field] ?? 'NULL') . "'");
            $missing[] = $field;
        }
    }

    return $missing;
}

/**
 * Enforce stock check for variant before adding to order/cart
 * @param array $variant
 * @param int $quantity
 * @return bool
 */
function canAddVariantToOrder($variant, $quantity) {
    return isVariantInStock($variant) && $quantity <= getVariantStock($variant);
}

/**
 * Checks if a variant is in stock
 * @param array $variant Variant data (must include 'inventory_level')
 * @return bool
 */
function isVariantInStock($variant) {
    return isset($variant['inventory_level']) && $variant['inventory_level'] > 0;
}

/**
 * Get accurate stock for a variant
 * @param array $variant
 * @return int
 */
function getVariantStock($variant) {
    return isset($variant['inventory_level']) ? (int)$variant['inventory_level'] : 0;
}

/**
 * Attempts to add a variant to cart, blocks if out of stock
 * @param array $variant Variant data
 * @param int $quantity Quantity to add
 * @return array Result [success => bool, message => string]
 */
function addVariantToCart($variant, $quantity) {
    if (!isVariantInStock($variant)) {
        return [
            'success' => false,
            'message' => 'Variant is out of stock and cannot be added to cart.'
        ];
    }
    if ($quantity > getVariantStock($variant)) {
        return [
            'success' => false,
            'message' => 'Requested quantity exceeds available stock.'
        ];
    }
    // Add to cart logic here (pseudo-code)
    // cartAdd($variant['id'], $quantity);
    return [
        'success' => true,
        'message' => 'Variant added to cart.'
    ];
}

/**
 * Fetch full address details from BigCommerce API
 * @param int $addressId Address ID to fetch
 * @return array|null Full address details or null if not found
 */
function fetchFullAddressDetails($addressId) {
    $apiUrl = "https://api.bigcommerce.com/stores/{store_hash}/v2/addresses/$addressId";
    $headers = [
        'X-Auth-Token: ' . BIGCOMMERCE_API_TOKEN,
        'Content-Type: application/json'
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        return json_decode($response, true);
    }

    error_log("Failed to fetch address details. HTTP Code: $httpCode");
    return null;
}
