<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration Tools - POS System</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            background: #f0f2f5;
        }
        
        .tools-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .tools-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .tools-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 36px;
        }
        
        .tools-header p {
            color: #7f8c8d;
            font-size: 18px;
        }
        
        .tools-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .tool-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .tool-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 25px rgba(0,0,0,0.12);
            border-color: #3498db;
        }
        
        .tool-icon {
            font-size: 48px;
            margin-bottom: 20px;
            display: block;
        }
        
        .tool-card h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 24px;
        }
        
        .tool-card p {
            color: #555;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .tool-link {
            display: inline-block;
            padding: 12px 24px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .tool-link:hover {
            background: #2980b9;
            transform: translateX(5px);
        }
        
        .tool-link.primary {
            background: #27ae60;
        }
        
        .tool-link.primary:hover {
            background: #229954;
        }
        
        .tool-link.secondary {
            background: #8e44ad;
        }
        
        .tool-link.secondary:hover {
            background: #7d3c98;
        }
        
        .tool-link.info {
            background: #e67e22;
        }
        
        .tool-link.info:hover {
            background: #d35400;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .status-badge.new {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .status-badge.recommended {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .status-badge.beta {
            background: #fff3cd;
            color: #f57c00;
        }
        
        .documentation-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        
        .documentation-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        .doc-links {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .doc-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            background: #f8f9fa;
            border-radius: 6px;
            text-decoration: none;
            color: #555;
            transition: all 0.3s;
        }
        
        .doc-link:hover {
            background: #e9ecef;
            color: #333;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }
        
        .feature-list li {
            padding: 5px 0;
            padding-left: 25px;
            position: relative;
            color: #666;
            font-size: 14px;
        }
        
        .feature-list li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #27ae60;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .tools-grid {
                grid-template-columns: 1fr;
            }
            
            .doc-links {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="tools-container">
        <div class="tools-header">
            <h1>🛠️ Customer Registration Tools</h1>
            <p>Complete suite of tools for managing customer registration with BigCommerce</p>
        </div>
        
        <div class="tools-grid">
            <!-- Main Registration Form -->
            <div class="tool-card">
                <span class="status-badge recommended">RECOMMENDED</span>
                <span class="tool-icon">📝</span>
                <h2>Customer Registration</h2>
                <p>Dynamic registration form that automatically loads all custom fields from your BigCommerce store.</p>
                <ul class="feature-list">
                    <li>Auto-discovers form fields</li>
                    <li>Smart field validation</li>
                    <li>Password strength meter</li>
                    <li>Address support</li>
                </ul>
                <a href="custom_signup.php" class="tool-link primary">Open Form →</a>
            </div>
            
            <!-- Demo & Testing -->
            <div class="tool-card">
                <span class="status-badge new">NEW</span>
                <span class="tool-icon">🚀</span>
                <h2>Demo & Testing</h2>
                <p>Interactive demo page with system tests and quick diagnostics for your registration setup.</p>
                <ul class="feature-list">
                    <li>System health check</li>
                    <li>API connectivity test</li>
                    <li>Field discovery test</li>
                    <li>Quick troubleshooting</li>
                </ul>
                <a href="signup_demo.php" class="tool-link secondary">View Demo →</a>
            </div>
            
            <!-- Field Inspector -->
            <div class="tool-card">
                <span class="tool-icon">🔍</span>
                <h2>Field Inspector</h2>
                <p>View all available form fields from your BigCommerce configuration with detailed information.</p>
                <ul class="feature-list">
                    <li>Field categorization</li>
                    <li>Type information</li>
                    <li>Required/optional status</li>
                    <li>Raw JSON viewer</li>
                </ul>
                <a href="test_storefront_fields.php" class="tool-link info">Inspect Fields →</a>
            </div>
            
            <!-- Legacy School Signup -->
            <div class="tool-card">
                <span class="tool-icon">🏫</span>
                <h2>School Registration</h2>
                <p>Specialized registration form for school sports fitting appointments with multi-child support.</p>
                <ul class="feature-list">
                    <li>Multi-child registration</li>
                    <li>School selection</li>
                    <li>Delivery preferences</li>
                    <li>Fitting appointments</li>
                </ul>
                <a href="signup.html" class="tool-link">School Form →</a>
            </div>
            
            <!-- Address Creator -->
            <div class="tool-card">
                <span class="tool-icon">🏠</span>
                <h2>Address Manager</h2>
                <p>Create and manage customer addresses with support for custom address fields.</p>
                <ul class="feature-list">
                    <li>Create new addresses</li>
                    <li>Custom field support</li>
                    <li>Multiple addresses</li>
                    <li>Validation</li>
                </ul>
                <a href="test_address_fields.html" class="tool-link">Manage Addresses →</a>
            </div>
            
            <!-- Form Fields Demo -->
            <div class="tool-card">
                <span class="tool-icon">📋</span>
                <h2>Form Fields Demo</h2>
                <p>Visual demonstration of how form fields work and appear in the POS system.</p>
                <ul class="feature-list">
                    <li>Interactive examples</li>
                    <li>Field type showcase</li>
                    <li>Validation demos</li>
                    <li>Best practices</li>
                </ul>
                <a href="form_fields_demo.html" class="tool-link">View Examples →</a>
            </div>
        </div>
        
        <div class="documentation-section">
            <h2>📚 Documentation & Resources</h2>
            <div class="doc-links">
                <a href="CUSTOM_SIGNUP_README.md" class="doc-link">
                    <span>📄</span>
                    <span>Signup Form Guide</span>
                </a>
                <a href="SIGNUP_SYSTEM_GUIDE.md" class="doc-link">
                    <span>📖</span>
                    <span>Complete System Guide</span>
                </a>
                <a href="FORM_FIELDS_README.md" class="doc-link">
                    <span>📝</span>
                    <span>Form Fields Documentation</span>
                </a>
                <a href="https://developer.bigcommerce.com/api-docs" class="doc-link" target="_blank">
                    <span>🔗</span>
                    <span>BigCommerce API Docs</span>
                </a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>