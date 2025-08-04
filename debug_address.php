<?php
/**
 * Debug Address Page - Quick tool to check address validation
 */

session_start();

// Include necessary files
require_once 'config/api.php';
require_once 'includes/functions.php';
require_once 'includes/customer_functions.php';
require_once 'includes/api_functions.php';
require_once 'includes/cart_functions.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Address Debug Tool</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #1e7e34;
        }
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background: #e0a800;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .result-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 15px;
            margin-top: 15px;
            max-height: 500px;
            overflow-y: auto;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        @media (max-width: 768px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }
        .status-valid {
            color: #28a745;
            font-weight: bold;
        }
        .status-invalid {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Address Debug Tool</h1>
        <p>This tool helps you debug address validation issues for cart creation.</p>
        
        <div class="grid">
            <div>
                <h3>Quick Actions</h3>
                <button class="btn btn-success" onclick="debugCurrentAddress()">Debug Current Session Address</button>
                <button class="btn btn-warning" onclick="testSampleAddress()">Test Sample Address</button>
                <button class="btn" onclick="clearSession()">Clear Session</button>
                <button class="btn btn-danger" onclick="testCartCreation()">Test Cart Creation</button>
            </div>
            
            <div>
                <h3>Session Info</h3>
                <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
                <p><strong>Selected Customer:</strong> 
                    <?php echo isset($_SESSION['selected_customer']['id']) ? 'Yes (ID: ' . $_SESSION['selected_customer']['id'] . ')' : 'No'; ?>
                </p>
                <p><strong>Selected Address:</strong> 
                    <?php echo isset($_SESSION['selected_customer']['selected_address']) ? 'Yes' : 'No'; ?>
                </p>
                <p><strong>Cart Items:</strong> 
                    <?php echo count($_SESSION['cart'] ?? []); ?>
                </p>
            </div>
        </div>
    </div>

    <div class="container">
        <h3>Manual Address Testing</h3>
        <form onsubmit="testManualAddress(event)">
            <div class="grid">
                <div>
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" id="first_name" value="John" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" id="last_name" value="Doe" required>
                    </div>
                    <div class="form-group">
                        <label>Address 1 *</label>
                        <input type="text" id="address1" value="123 Main Street" required>
                    </div>
                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" id="city" value="London" required>
                    </div>
                </div>
                <div>
                    <div class="form-group">
                        <label>State/Province *</label>
                        <input type="text" id="state_or_province" value="England" required>
                    </div>
                    <div class="form-group">
                        <label>Postal Code *</label>
                        <input type="text" id="postal_code" value="SW1A 1AA" required>
                    </div>
                    <div class="form-group">
                        <label>Country Code *</label>
                        <select id="country_code" required>
                            <option value="GB">United Kingdom (GB)</option>
                            <option value="US">United States (US)</option>
                            <option value="CA">Canada (CA)</option>
                            <option value="AU">Australia (AU)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" id="phone" value="+44 20 7946 0958">
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-success">Test This Address</button>
        </form>
    </div>

    <div class="container">
        <h3>Results</h3>
        <div id="results" class="result-box">
            <p><em>Click any button above to see results here...</em></p>
        </div>
    </div>

    <script>
        function debugCurrentAddress() {
            showLoading();
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=debug_address_html'
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('results').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('results').innerHTML = '<p style="color: red;">Error: ' + error.message + '</p>';
            });
        }

        function testSampleAddress() {
            showLoading();
            // Create a sample session address by setting it in session
            fetch('test_sample_address.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('results').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('results').innerHTML = '<p style="color: red;">Sample address test error: ' + error.message + '</p>';
            });
        }

        function testCartCreation() {
            showLoading();
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=create_cart'
            })
            .then(response => response.json())
            .then(data => {
                let html = '<h4>Cart Creation Test Result</h4>';
                if (data.success) {
                    html += '<p class="status-valid">✅ SUCCESS: Cart created successfully!</p>';
                    html += '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
                } else {
                    html += '<p class="status-invalid">❌ FAILED: ' + (data.error || 'Unknown error') + '</p>';
                    html += '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
                }
                document.getElementById('results').innerHTML = html;
            })
            .catch(error => {
                document.getElementById('results').innerHTML = '<p style="color: red;">Cart creation test error: ' + error.message + '</p>';
            });
        }

        function testManualAddress(event) {
            event.preventDefault();
            showLoading();

            const address = {
                first_name: document.getElementById('first_name').value,
                last_name: document.getElementById('last_name').value,
                address1: document.getElementById('address1').value,
                city: document.getElementById('city').value,
                state_or_province: document.getElementById('state_or_province').value,
                postal_code: document.getElementById('postal_code').value,
                country_code: document.getElementById('country_code').value,
                phone: document.getElementById('phone').value
            };

            fetch('test_manual_address.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(address)
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('results').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('results').innerHTML = '<p style="color: red;">Manual address test error: ' + error.message + '</p>';
            });
        }

        function clearSession() {
            showLoading();
            fetch('clear_session.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('results').innerHTML = '<h4>Session Cleared</h4><p>All session data has been cleared.</p>';
                // Refresh the page info
                setTimeout(() => location.reload(), 1000);
            })
            .catch(error => {
                document.getElementById('results').innerHTML = '<p style="color: red;">Clear session error: ' + error.message + '</p>';
            });
        }

        function showLoading() {
            document.getElementById('results').innerHTML = '<p><em>⏳ Loading...</em></p>';
        }
    </script>
</body>
</html>
