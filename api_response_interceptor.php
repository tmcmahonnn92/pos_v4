<?php
/**
 * BigCommerce API Response Interceptor
 * Captures and analyzes actual API responses to see why addresses fail
 */

session_start();

// Include necessary files
require_once 'config/api.php';
require_once 'includes/functions.php';
require_once 'includes/api_functions.php';
require_once 'includes/cart_functions.php';

echo "<h1>🔍 BigCommerce API Response Interceptor</h1>";
echo "<p>Let's see exactly what BigCommerce says about our address data...</p>";

// Enhanced makeApiCall function that logs everything
function makeApiCallWithFullLogging($url, $method = 'GET', $data = null) {
    $debug_info = [
        'url' => $url,
        'method' => $method,
        'request_data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #ddd; border-radius: 4px; margin: 10px 0;'>";
    echo "<h3>📤 API Request Details</h3>";
    echo "<p><strong>URL:</strong> $url</p>";
    echo "<p><strong>Method:</strong> $method</p>";
    
    if ($data) {
        echo "<p><strong>Request Data:</strong></p>";
        echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";
    }
    
    // Make the actual API call
    $curl = curl_init();
    
    $headers = [
        'X-Auth-Token: ' . ACCESS_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_VERBOSE => true,
        CURLOPT_HEADER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    if ($data && ($method === 'POST' || $method === 'PUT')) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($curl);
    $header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    
    curl_close($curl);
    
    // Separate headers and body
    $headers_string = substr($response, 0, $header_size);
    $body = substr($response, $header_size);
    
    echo "<h3>📥 API Response Details</h3>";
    echo "<p><strong>HTTP Status Code:</strong> <span style='color: " . ($http_code >= 200 && $http_code < 300 ? 'green' : 'red') . "; font-weight: bold;'>$http_code</span></p>";
    
    if ($curl_error) {
        echo "<p><strong>CURL Error:</strong> <span style='color: red;'>$curl_error</span></p>";
    }
    
    echo "<details style='margin: 10px 0;'>";
    echo "<summary style='cursor: pointer; background: #e9ecef; padding: 5px; border-radius: 3px;'>Response Headers</summary>";
    echo "<pre style='background: white; padding: 10px; border: 1px solid #ddd; border-radius: 3px; margin-top: 5px;'>" . htmlspecialchars($headers_string) . "</pre>";
    echo "</details>";
    
    if ($body) {
        echo "<p><strong>Response Body:</strong></p>";
        $decoded = json_decode($body, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "<pre style='background: white; padding: 10px; border: 1px solid #ddd; border-radius: 3px;'>" . json_encode($decoded, JSON_PRETTY_PRINT) . "</pre>";
            
            // Analyze errors
            if (isset($decoded['status']) && $decoded['status'] >= 400) {
                echo "<div style='background: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; border-radius: 4px; margin: 10px 0;'>";
                echo "<h4 style='color: #721c24;'>❌ Error Analysis</h4>";
                
                if (isset($decoded['title'])) {
                    echo "<p><strong>Error Title:</strong> {$decoded['title']}</p>";
                }
                
                if (isset($decoded['detail'])) {
                    echo "<p><strong>Error Detail:</strong> {$decoded['detail']}</p>";
                }
                
                if (isset($decoded['errors']) && is_array($decoded['errors'])) {
                    echo "<p><strong>Specific Errors:</strong></p>";
                    echo "<ul>";
                    foreach ($decoded['errors'] as $error_key => $error_value) {
                        echo "<li><strong>$error_key:</strong> " . (is_array($error_value) ? implode(', ', $error_value) : $error_value) . "</li>";
                    }
                    echo "</ul>";
                }
                
                echo "</div>";
            }
        } else {
            echo "<pre style='background: white; padding: 10px; border: 1px solid #ddd; border-radius: 3px;'>" . htmlspecialchars($body) . "</pre>";
        }
    }
    
    echo "</div>";
    
    // Return in expected format
    $success = $http_code >= 200 && $http_code < 300;
    $decoded_body = json_decode($body, true);
    
    return [
        'success' => $success,
        'data' => $decoded_body,
        'error' => $success ? null : "HTTP $http_code: " . ($decoded_body['title'] ?? $decoded_body['detail'] ?? 'Unknown error'),
        'http_code' => $http_code,
        'full_response' => $response
    ];
}

// Test Cart Creation
echo "<h2>🧪 Test Cart Creation with Full Logging</h2>";

// Set up test data
$_SESSION['cart'] = [
    [
        'id' => 123,
        'name' => 'Debug Product',
        'price' => 19.99,
        'quantity' => 1,
        'sku' => 'DEBUG-123'
    ]
];

$_SESSION['selected_customer'] = [
    'id' => 999,
    'customer_data' => ['email' => 'debug@test.com'],
    'selected_address' => [
        'first_name' => 'Debug',
        'last_name' => 'Customer',
        'address1' => '123 Debug Street',
        'city' => 'Debug City',
        'state_or_province' => 'Debug State',
        'postal_code' => 'DEBUG123',
        'country_code' => 'GB',
        'phone' => '+44 1234 567890',
        'email' => 'debug@test.com'
    ]
];

if (function_exists('convertCartToBigCommerceFormat')) {
    $cart_data = convertCartToBigCommerceFormat(999);
    
    echo "<button onclick='testCartWithLogging()' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 10px;'>🚀 Test Cart Creation (Live API Call)</button>";
    echo "<button onclick='testOrderWithLogging()' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 10px;'>📋 Test Order Creation (Live API Call)</button>";
    
    echo "<div id='liveApiResult'></div>";
}

// Common address issues checker
echo "<h2>🔍 Common Address Issues Checker</h2>";

$test_scenarios = [
    'missing_email' => [
        'description' => 'Missing email in billing address',
        'cart_data' => [
            'line_items' => [['quantity' => 1, 'product_id' => 123]],
            'customer_id' => 999,
            'billing_address' => [
                'first_name' => 'Test',
                'last_name' => 'User',
                'address1' => '123 Test St',
                'city' => 'Test City',
                'state_or_province' => 'Test State',
                'postal_code' => 'TEST123',
                'country_code' => 'GB',
                'phone' => '+44 1234 567890'
                // Missing email
            ]
        ]
    ],
    'empty_required_field' => [
        'description' => 'Empty required field (postal_code)',
        'cart_data' => [
            'line_items' => [['quantity' => 1, 'product_id' => 123]],
            'customer_id' => 999,
            'billing_address' => [
                'first_name' => 'Test',
                'last_name' => 'User',
                'address1' => '123 Test St',
                'city' => 'Test City',
                'state_or_province' => 'Test State',
                'postal_code' => '', // Empty
                'country_code' => 'GB',
                'phone' => '+44 1234 567890',
                'email' => 'test@example.com'
            ]
        ]
    ],
    'wrong_country_code' => [
        'description' => 'Invalid country code',
        'cart_data' => [
            'line_items' => [['quantity' => 1, 'product_id' => 123]],
            'customer_id' => 999,
            'billing_address' => [
                'first_name' => 'Test',
                'last_name' => 'User',
                'address1' => '123 Test St',
                'city' => 'Test City',
                'state_or_province' => 'Test State',
                'postal_code' => 'TEST123',
                'country_code' => 'INVALID', // Invalid
                'phone' => '+44 1234 567890',
                'email' => 'test@example.com'
            ]
        ]
    ]
];

foreach ($test_scenarios as $scenario_key => $scenario) {
    echo "<h3>Scenario: {$scenario['description']}</h3>";
    echo "<div style='background: #fff3cd; padding: 10px; border: 1px solid #ffeaa7; border-radius: 4px; margin: 10px 0;'>";
    echo "<p><strong>Test Data:</strong></p>";
    echo "<pre>" . json_encode($scenario['cart_data'], JSON_PRETTY_PRINT) . "</pre>";
    echo "<button onclick='testScenario(\"$scenario_key\")' style='background: #ffc107; color: #212529; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;'>Test This Scenario</button>";
    echo "</div>";
}

?>

<script>
const testScenarios = <?php echo json_encode($test_scenarios); ?>;

function testCartWithLogging() {
    showLoading('liveApiResult');
    
    fetch('api_test_endpoint.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'test_cart_creation'
        })
    })
    .then(response => response.text())
    .then(data => {
        document.getElementById('liveApiResult').innerHTML = data;
    })
    .catch(error => {
        showError('liveApiResult', 'API Test Error', error.message);
    });
}

function testOrderWithLogging() {
    showLoading('liveApiResult');
    
    fetch('api_test_endpoint.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'test_order_creation'
        })
    })
    .then(response => response.text())
    .then(data => {
        document.getElementById('liveApiResult').innerHTML = data;
    })
    .catch(error => {
        showError('liveApiResult', 'API Test Error', error.message);
    });
}

function testScenario(scenarioKey) {
    const scenario = testScenarios[scenarioKey];
    
    fetch('api_test_endpoint.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'test_scenario',
            scenario: scenarioKey,
            cart_data: scenario.cart_data
        })
    })
    .then(response => response.text())
    .then(data => {
        // Show result in a new div
        const resultDiv = document.createElement('div');
        resultDiv.innerHTML = data;
        resultDiv.style.marginTop = '10px';
        event.target.parentNode.appendChild(resultDiv);
    })
    .catch(error => {
        console.error('Scenario test error:', error);
    });
}

function showLoading(elementId) {
    const element = document.getElementById(elementId);
    element.innerHTML = '<p>⏳ Making API call... Please wait...</p>';
    element.style.background = '#f8f9fa';
    element.style.border = '1px solid #ddd';
    element.style.padding = '15px';
    element.style.borderRadius = '4px';
    element.style.margin = '10px 0';
}

function showError(elementId, title, error) {
    const element = document.getElementById(elementId);
    element.innerHTML = `<h4 style="color: #721c24;">❌ ${title}</h4><p>${error}</p>`;
    element.style.background = '#f8d7da';
    element.style.border = '1px solid #f5c6cb';
    element.style.padding = '15px';
    element.style.borderRadius = '4px';
    element.style.margin = '10px 0';
}
</script>
