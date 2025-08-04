# Enhanced BigCommerce POS System - Complete Technical Documentation

## System Overview

This is a comprehensive Point of Sale (POS) system integrated with BigCommerce API that provides:
- Customer selection and management
- Address handling with contamination prevention
- Product catalog with variant support
- Shopping cart functionality
- Two order creation methods (Draft Cart & Manual Orders)
- Customer-specific pricing
- Session management with contamination fixes

## Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                        POS SYSTEM ARCHITECTURE                 │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Frontend      │    │   Backend       │    │  BigCommerce    │
│   (JavaScript)  │◄──►│   (PHP)         │◄──►│     API         │
│                 │    │                 │    │                 │
│ • pos.js        │    │ • index.php     │    │ • V2 API        │
│ • Select2       │    │ • Functions     │    │ • V3 API        │
│ • jQuery        │    │ • Session Mgmt  │    │ • JWT Auth      │
│ • Bootstrap     │    │ • API Calls     │    │ • Webhooks      │
└─────────────────┘    └─────────────────┘    └─────────────────┘
        │                       │                       │
        │                       │                       │
        ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│  Session Cart   │    │  File System    │    │   Database      │
│                 │    │                 │    │                 │
│ • Items         │    │ • Logs          │    │ • Customers     │
│ • Customer      │    │ • Debug Files   │    │ • Products      │
│ • Address       │    │ • Config        │    │ • Orders        │
│ • Pricing       │    │ • Assets        │    │ • Addresses     │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

## Core Components

### 1. Main Entry Point (`index.php`)

**Purpose**: Main application controller handling all AJAX requests and rendering the UI.

**Key Functions**:
- **POST Request Routing**: Handles all AJAX actions via switch statement
- **Session Management**: Initializes and manages user sessions
- **Error Handling**: Comprehensive error reporting and debugging
- **Response Formatting**: JSON responses for frontend

**Main Actions Handled**:
```php
// Customer Management
'search_customers' => searchCustomers()
'select_customer' => selectCustomer() + getFreshCustomerAddresses()

// Product Management  
'search_products' => searchProducts()
'get_all_products' => getAllProducts()
'add_to_cart' => addToCart()

// Address Management
'select_address' => selectAddress()
'debug_address' => debugAddressData()

// Cart Operations
'create_cart_with_redirect' => createBigCommerceCartWithMetafields()
'create_manual_order' => createManualOrderWithVariants()
'clear_cart' => clearCart()

// Authentication
'generate_customer_login_token' => generateCustomerLoginTokenResponse()
```

### 2. Configuration Layer (`config/`)

#### `api.php`
```php
// BigCommerce Store Configuration
define('STORE_HASH', 'yxlcgmwudp');
define('ACCESS_TOKEN', 'h5bu2cehmrkewnkqnf0nvo54sh6eyl4');
define('CLIENT_SECRET', 'efb0f7e75ef3a3647344b9af4e446dec19e8a766027ff2408de29065b752403f');
define('CLIENT_ID', 's4yj473w0jel5j9zu5buktmrmxlv2cg');

// API Base URLs
define('API_BASE_V2', "https://api.bigcommerce.com/stores/STORE_HASH/v2/");
define('API_BASE_V3', "https://api.bigcommerce.com/stores/STORE_HASH/v3/");
```

#### `config.php`
- Consolidates configuration
- Sets error reporting levels
- Configures sessions and timezone
- Provides utility functions

### 3. Core Function Libraries (`includes/`)

#### A. `functions.php` - Core Utilities
```php
function sanitizeInput($input)        // Input sanitization
function validateEmail($email)        // Email validation  
function successResponse($data)       // Success response format
function errorResponse($message)      // Error response format
function logMessage($message)         // Debug logging system
function formatPrice($price)          // Price formatting
function calculateCartTotal()         // Cart total calculations
```

#### B. `api_functions.php` - BigCommerce API Interface
```php
// Product Management
function searchProducts($keyword, $page = 1, $limit = null)
function getAllProducts($page = 1, $limit = null)
function getProduct($product_id)
function processProductVariants($products)

// Order Management  
function createManualOrderWithVariants($billing_info, $customer_id, $payment_method)
function mapAddressForOrdersAPI($address)

// Pricing & Variants
function getCustomerProductPricingWithVariants($customer_id, $product_ids)
function getProductVariantDetails($product_id, $variant_id)
```

#### C. `customer_functions.php` - Customer Management
```php
function searchCustomers($search, $load_all = false) {
    // Multi-faceted customer search:
    // - Search by name (name:like)
    // - Search by email (email:like)  
    // - Pagination support
    // - Deduplication logic
}

function getCustomerAddresses($customer_id) {
    // Uses V2 API for address retrieval
    // Normalizes address structure
    // Adds form field support
}

function getCustomerPricing($customer_id) {
    // Retrieves customer group pricing
    // Calculates discount percentages
    // Handles price list integration
}
```

#### D. `cart_functions.php` - Cart & Order Management

**Core Cart Functions**:
```php
function addToCart($product_id, $name, $price, $sku, $quantity = 1, $original_price = null, $customer_price = null)

function removeFromCart($index)

function clearCart()

function calculateCartTotal()
```

**Address Contamination Prevention**:
```php
function getFreshCustomerAddresses($customer_id) {
    // Cache-busting API calls
    // Fresh address data retrieval
    // Contamination prevention headers
}

function createBigCommerceCartWithAddressIsolation($customer_id = null) {
    // Isolated cart creation
    // Address metafield injection
    // Session freshness validation
}
```

**Order Creation**:
```php
function createManualOrderWithVariants($billing_info, $customer_id = null, $payment_method = 'Manual') {
    // V2 Orders API integration
    // Variant support
    // Custom field mapping
    // Address isolation
}
```

#### E. `cart_metafields.php` - Metafield Management
```php
function addCartMetafield($cart_id, $namespace, $key, $value)
function addAddressMetafieldToCart($cart_id, $address_id)  
function createBigCommerceCartWithMetafields($customer_id = null)
function verifyCartMetafields($cart_id)
```

#### F. `jwt_functions.php` - Authentication
```php
function createJWT($header, $payload, $secret)
function generateCustomerLoginTokenResponse($customer_id, $cart_url)
```

### 4. Frontend Layer (`assets/`)

#### A. `pos.js` - Main JavaScript Controller

**Global State Management**:
```javascript
let currentCustomer = null;      // Selected customer object
let currentAddress = null;       // Selected address object  
let customerPricing = null;      // Customer pricing data
let cart = [];                   // Session cart items
let products = [];               // Product catalog
let requirementsMet = false;     // System readiness state
```

**Core Functions**:

**Initialization**:
```javascript
function initializePOS() {
    setupSelect2();           // Initialize Select2 dropdowns
    checkRequirements();      // Verify system requirements
    updateCartType();         // Set default cart type
}
```

**Customer Management**:
```javascript
async function handleCustomerSelection(data) {
    // AJAX call to select_customer endpoint
    // Updates currentCustomer global state
    // Triggers address population
    // Updates pricing information
}

function populateAddressDropdown(addresses) {
    // Populates address dropdown
    // Handles custom form fields
    // Sets default selections
}
```

**Product Management**:
```javascript
function refreshProducts() {
    // Loads product catalog
    // Applies customer pricing
    // Updates variant information
}

function addToCart(productId, variantId = null) {
    // Stock level validation
    // Price calculation with customer discounts
    // Variant option handling
    // Cart state updates
}

function showVariantSelector(productId) {
    // Dynamic variant selector modal
    // Option combination logic
    // Price preview updates
}
```

**Order Creation**:
```javascript
async function createCart() {
    // Two-step process:
    // 1. Create BigCommerce cart
    // 2. Generate JWT login URL
    // 3. Present customer checkout URL
}

async function createManualOrder() {
    // Creates order directly via Orders API
    // Payment method selection
    // Immediate order confirmation
}
```

#### B. `styles.css` - UI Styling
- Select2 customization
- Bootstrap theme overrides  
- POS-specific styling
- Responsive design rules

### 5. Handler Files (`handlers/`)

#### `create_manual_order.php`
Standalone order creation handler with validation:
```php
function createManualOrder($order_data)
function calculateOrderTotals($products)  
function validateOrderData($order_data)
```

## Data Flow Diagrams

### Customer Selection Flow
```
User Input → Select2 Search → searchCustomers() → BigCommerce API
     ↓
Customer Data ← API Response ← JSON Processing ← Address Fetching
     ↓
Session Storage → UI Update → Address Dropdown → Requirements Check
```

### Product Selection Flow  
```
Search/Browse → getAllProducts() → BigCommerce API → Product Processing
     ↓
Variant Detection → Price Calculation → Customer Pricing → Stock Check
     ↓
Add to Cart → Session Update → UI Refresh → Cart Display
```

### Order Creation Flow (Draft Cart)
```
Requirements Check → Session Cart → createBigCommerceCartWithMetafields()
     ↓
BigCommerce Cart API → Metafield Injection → JWT Generation
     ↓
Customer Login URL → User Presentation → Checkout Redirect
```

### Order Creation Flow (Manual)
```
Requirements Check → Session Cart → createManualOrderWithVariants()
     ↓
BigCommerce Orders API → Order Processing → Confirmation
     ↓
Session Clear → Success Display → System Reset
```

## Key Features & Capabilities

### 1. Customer Management
- **Search**: Multi-field search (name, email) with pagination
- **Selection**: Customer data caching with pricing integration
- **Address Management**: Multiple addresses with form field support
- **Pricing**: Customer group-based pricing with discount calculations

### 2. Product Catalog
- **Search & Browse**: Keyword search with pagination
- **Variants**: Full variant support (sizes, colors, etc.)
- **Pricing**: Customer-specific pricing with base price comparison
- **Stock**: Real-time inventory levels per variant

### 3. Shopping Cart
- **Session-Based**: Server-side cart storage
- **Variants**: Full variant support in cart
- **Pricing**: Customer pricing preservation
- **Validation**: Stock level validation

### 4. Order Processing
- **Draft Carts**: Customer-accessible checkout URLs with JWT authentication
- **Manual Orders**: Direct order creation via Orders API
- **Address Handling**: Contamination prevention between order types
- **Metafields**: Address and custom data preservation

### 5. Address Contamination Prevention
- **Cache Busting**: Prevents BigCommerce cache interference
- **Session Isolation**: Separate handling for manual vs draft orders
- **Fresh Data**: Real-time address validation
- **Metafield Storage**: Reliable address preservation

## API Integration Details

### BigCommerce V3 API Usage
```
/customers              - Customer search and management
/catalog/products       - Product catalog and variants
/carts                  - Cart creation and management
/carts/{id}/metafields  - Metafield management
```

### BigCommerce V2 API Usage  
```
/customers/{id}/addresses  - Address management
/orders                    - Manual order creation
```

### Authentication Methods
- **X-Auth-Token**: API token authentication
- **JWT**: Customer login tokens for cart access
- **Cache-Control**: Headers for contamination prevention

## Session Management

### Session Structure
```php
$_SESSION = [
    'cart' => [
        [
            'id' => 123,
            'name' => 'Product Name',
            'price' => 29.99,
            'quantity' => 2,
            'variant_id' => 456,
            'sku' => 'ABC123'
        ]
    ],
    'selected_customer' => [
        'id' => 789,
        'customer_group_id' => 2,
        'customer_data' => [...],
        'pricing_data' => [...],
        'addresses' => [...],
        'selected_address' => [...],
        'fetched_at' => 1640995200,
        'fresh_fetch' => true
    ]
];
```

## Error Handling & Debugging

### Logging System
- **Debug Mode**: Configurable debug output
- **File Logging**: `debug.log` file creation
- **Error Tracking**: Comprehensive error capture
- **API Response Logging**: Full API interaction logging

### Error Recovery
- **Session Recovery**: Automatic session restoration
- **Cache Clearing**: Manual and automatic cache clearing
- **Fallback URLs**: Backup checkout URL generation
- **Graceful Degradation**: System continues with reduced functionality

## Security Considerations

### Input Security
- **Sanitization**: All inputs sanitized via `sanitizeInput()`
- **Validation**: Email and data format validation
- **SQL Injection**: No direct SQL queries (API-based)

### API Security
- **Token Protection**: API tokens stored in configuration files
- **HTTPS**: All API calls over HTTPS
- **Rate Limiting**: Inherent BigCommerce rate limiting

### Session Security
- **Session Management**: Proper session lifecycle
- **Data Isolation**: Customer data isolation
- **Timeout Handling**: Session timeout management

## Performance Optimization

### Caching Strategy
- **Customer Data**: Cached in session
- **Product Data**: Cached during session
- **Address Data**: Cache-busting for accuracy

### API Efficiency
- **Batch Requests**: Multiple products in single requests
- **Pagination**: Efficient data loading
- **Selective Loading**: Only required data fields

## Configuration & Deployment

### Required Constants
```php
STORE_HASH        // BigCommerce store identifier
ACCESS_TOKEN      // API access token
CLIENT_SECRET     // JWT client secret
CLIENT_ID         // JWT client ID
DEBUG_MODE        // Debug flag
```

### File Structure
```
/                          # Root directory
├── index.php             # Main controller
├── config/               # Configuration files
│   ├── api.php          # API configuration
│   └── config.php       # Main configuration
├── includes/            # Core functions
│   ├── functions.php    # Utilities
│   ├── api_functions.php
│   ├── customer_functions.php
│   ├── cart_functions.php
│   ├── cart_metafields.php
│   └── jwt_functions.php
├── assets/              # Frontend assets
│   ├── css/styles.css   # Stylesheets
│   └── js/pos.js        # Main JavaScript
├── handlers/            # Specialized handlers
└── api/                 # API endpoints
```

## API Endpoints Reference

### Internal AJAX Endpoints
```
POST / 
    action=search_customers
    action=select_customer
    action=search_products  
    action=get_all_products
    action=add_to_cart
    action=select_address
    action=create_cart_with_redirect
    action=create_manual_order
    action=generate_customer_login_token
    action=clear_cart
    action=debug_address
```

## Troubleshooting Guide

### Common Issues

1. **422 API Errors**: Address contamination - solved via cache-busting
2. **Customer Selection Fails**: Check API token permissions
3. **Cart Creation Fails**: Verify customer and address selection
4. **JWT Generation Fails**: Check client credentials
5. **Product Loading Issues**: Verify API access to catalog

### Debug Tools
- Browser console logging
- `debug.log` file monitoring  
- Session debug endpoints
- API response debugging

## Future Enhancement Opportunities

1. **Offline Mode**: Local storage fallback
2. **Inventory Sync**: Real-time inventory updates
3. **Receipt Printing**: Thermal printer integration
4. **Payment Integration**: Direct payment processing
5. **Reporting**: Sales analytics and reporting
6. **Multi-Store**: Support for multiple BigCommerce stores
7. **Staff Management**: User roles and permissions

---

*This documentation covers the complete Enhanced BigCommerce POS System architecture, functionality, and implementation details. The system provides a robust, scalable solution for point-of-sale operations integrated with BigCommerce's e-commerce platform.*
