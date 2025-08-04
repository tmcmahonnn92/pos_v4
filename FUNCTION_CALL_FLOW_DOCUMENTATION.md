# POS System - Detailed Function Call Flow & Interaction Diagrams

## Complete Function Call Map

### 1. System Initialization Flow

```mermaid
sequenceDiagram
    participant Browser
    participant index.php
    participant includes/functions.php
    participant Session
    participant BigCommerce

    Browser->>index.php: GET request
    index.php->>includes/functions.php: require_once (all includes)
    index.php->>Session: session_start()
    index.php->>includes/functions.php: initializeCart()
    includes/functions.php->>Session: $_SESSION['cart'] = []
    index.php->>Browser: Render HTML + JavaScript
```

### 2. Customer Search & Selection Flow

```mermaid
sequenceDiagram
    participant Frontend
    participant index.php
    participant customer_functions.php
    participant BigCommerce
    participant Session

    Frontend->>index.php: POST action=search_customers
    index.php->>customer_functions.php: searchCustomers($search, $load_all)
    customer_functions.php->>BigCommerce: GET /customers?name:like={term}
    customer_functions.php->>BigCommerce: GET /customers?email:like={term}
    BigCommerce-->>customer_functions.php: Customer data array
    customer_functions.php-->>index.php: successResponse(customers)
    index.php-->>Frontend: JSON response

    Frontend->>index.php: POST action=select_customer
    index.php->>customer_functions.php: getFreshCustomerAddresses($customer_id)
    customer_functions.php->>BigCommerce: GET /customers/{id}/addresses (V2)
    BigCommerce-->>customer_functions.php: Address array
    index.php->>customer_functions.php: getCustomerPricing($customer_id)
    customer_functions.php->>BigCommerce: Various pricing API calls
    index.php->>Session: Store customer + address + pricing data
    index.php-->>Frontend: Customer selection success
```

### 3. Product Search & Cart Management Flow

```mermaid
sequenceDiagram
    participant Frontend
    participant index.php
    participant api_functions.php
    participant cart_functions.php
    participant BigCommerce
    participant Session

    Frontend->>index.php: POST action=search_products
    index.php->>api_functions.php: searchProducts($keyword, $page, $limit)
    api_functions.php->>BigCommerce: GET /catalog/products?keyword={term}&include=variants,options
    BigCommerce-->>api_functions.php: Products with variants
    api_functions.php->>api_functions.php: processProductVariants($products)
    api_functions.php-->>index.php: Processed product data
    index.php-->>Frontend: Product search results

    Frontend->>index.php: POST action=add_to_cart
    index.php->>cart_functions.php: addToCart($product_id, $name, $price, $sku, $quantity)
    cart_functions.php->>Session: Add item to $_SESSION['cart']
    cart_functions.php->>includes/functions.php: logMessage("Added to cart...")
    cart_functions.php-->>index.php: Success response
    index.php-->>Frontend: Cart update confirmation
```

### 4. Order Creation Flow - Draft Cart

```mermaid
sequenceDiagram
    participant Frontend
    participant index.php
    participant cart_metafields.php
    participant jwt_functions.php
    participant BigCommerce
    participant Session

    Frontend->>index.php: POST action=create_cart_with_redirect
    index.php->>cart_metafields.php: createBigCommerceCartWithMetafields($customer_id)
    cart_metafields.php->>Session: Get cart items
    cart_metafields.php->>BigCommerce: POST /carts (create cart)
    BigCommerce-->>cart_metafields.php: Cart created with ID
    cart_metafields.php->>cart_metafields.php: addAddressMetafieldToCart($cart_id, $address_id)
    cart_metafields.php->>BigCommerce: POST /carts/{id}/metafields
    cart_metafields.php-->>index.php: Cart data with checkout URL

    index.php->>jwt_functions.php: generateCustomerLoginTokenResponse($customer_id, $checkout_url)
    jwt_functions.php->>jwt_functions.php: createJWT($header, $payload, $secret)
    jwt_functions.php-->>index.php: JWT login URL
    index.php-->>Frontend: Complete cart response with login URL
```

### 5. Order Creation Flow - Manual Order

```mermaid
sequenceDiagram
    participant Frontend
    participant index.php
    participant api_functions.php
    participant cart_functions.php
    participant BigCommerce
    participant Session

    Frontend->>index.php: POST action=create_manual_order
    index.php->>api_functions.php: createManualOrderWithVariants($billing_info, $customer_id, $payment_method)
    api_functions.php->>Session: Get cart items and address
    api_functions.php->>api_functions.php: mapAddressForOrdersAPI($selected_address)
    api_functions.php->>BigCommerce: POST /orders (V2 API)
    BigCommerce-->>api_functions.php: Order created
    api_functions.php->>Session: Clear cart and customer data
    api_functions.php-->>index.php: Order success response
    index.php-->>Frontend: Manual order confirmation
```

## Detailed Function Reference

### Core Functions by File

#### `index.php` - Main Controller Functions
```php
// AJAX Request Handlers
switch ($_POST['action']) {
    case 'search_customers':
        searchCustomers($search, $load_all)
    
    case 'select_customer':
        getFreshCustomerAddresses($customer_id)
        getCustomerPricing($customer_id)
        // Store in session
    
    case 'search_products':
        searchProducts($keyword, $page, $limit)
    
    case 'add_to_cart':
        addToCart($product_id, $name, $price, $sku, $quantity)
    
    case 'create_cart_with_redirect':
        createBigCommerceCartWithMetafields($customer_id)
        generateCustomerLoginTokenResponse($customer_id, $checkout_url)
    
    case 'create_manual_order':
        createManualOrderWithVariants($billing_info, $customer_id, $payment_method)
    
    case 'clear_cart':
        clearCart()
    
    case 'debug_address':
        debugAddressData()
}
```

#### `includes/functions.php` - Utility Functions
```php
function sanitizeInput($input)              // HTML entities, trim input
function validateEmail($email)              // FILTER_VALIDATE_EMAIL
function successResponse($data)             // ['success' => true, 'data' => $data]
function errorResponse($message, $debug)    // ['success' => false, 'error' => $message]
function logMessage($message, $data)        // Debug logging with timestamp
function formatPrice($price)                // Currency formatting
function initializeCart()                   // Initialize $_SESSION['cart']
function calculateCartTotal()               // Sum all cart item totals
function base64url_encode($data)           // JWT-safe base64 encoding
function base64url_decode($data)           // JWT-safe base64 decoding
```

#### `includes/customer_functions.php` - Customer Management
```php
function searchCustomers($search, $load_all = false) {
    // Multi-query search strategy:
    $search_queries = [
        ['url' => API_BASE_V3 . "customers?name:like=" . urlencode($search)],
        ['url' => API_BASE_V3 . "customers?email:like=" . urlencode($search)]
    ];
    
    // Execute each query, deduplicate results
    // Return paginated, sorted customer list
}

function getCustomerAddresses($customer_id) {
    // V2 API call: GET /customers/{id}/addresses
    // Normalize address structure
    // Add form field support
    // Return formatted address array
}

function getCustomerPricing($customer_id) {
    // Multi-step pricing calculation:
    // 1. Get customer group
    // 2. Get price lists
    // 3. Calculate effective pricing
    // 4. Return pricing structure
}

function getCustomerProductPricing($customer_id, $product_ids) {
    // Batch product pricing for customer
    // Handles variants and customer groups
    // Returns pricing matrix
}
```

#### `includes/api_functions.php` - BigCommerce API Interface
```php
function searchProducts($keyword, $page = 1, $limit = null) {
    // GET /catalog/products?keyword={term}&include=images,variants,options
    // Process variants via processProductVariants()
    // Return enhanced product data
}

function getAllProducts($page = 1, $limit = null) {
    // GET /catalog/products?include=images,variants,options
    // Pagination handling
    // Variant processing
}

function getProduct($product_id) {
    // GET /catalog/products/{id}?include=images,variants,options
    // Single product with full variant details
}

function processProductVariants($products) {
    // For each product:
    // - Detect variants
    // - Build option structure
    // - Create display-friendly variants
    // - Calculate pricing per variant
}

function createManualOrderWithVariants($billing_info, $customer_id, $payment_method) {
    // Complex order creation:
    // 1. Validate customer and address
    // 2. Process cart items with variants
    // 3. Map addresses for Orders API
    // 4. Calculate totals
    // 5. Create order via V2 API
    // 6. Clear session data
}

function mapAddressForOrdersAPI($address) {
    // Convert POS address format to Orders API format
    // Handle required fields
    // Add defaults for missing data
}

function makeApiCall($url, $method = 'GET', $data = null) {
    // cURL wrapper for BigCommerce API
    // Authentication headers
    // Error handling
    // Response parsing
}
```

#### `includes/cart_functions.php` - Cart & Session Management
```php
function addToCart($product_id, $name, $price, $sku, $quantity = 1, $original_price = null, $customer_price = null) {
    // Validate inputs
    // Create item structure:
    $item = [
        'id' => $product_id,
        'name' => $name,
        'price' => $price,
        'quantity' => $quantity,
        'sku' => $sku,
        'original_price' => $original_price,
        'customer_price' => $customer_price
    ];
    // Add to $_SESSION['cart']
}

function removeFromCart($index) {
    // Remove item at specific index
    // Reindex array
}

function clearCart() {
    // Reset $_SESSION['cart'] = []
}

function createBigCommerceCartWithAddressIsolation($customer_id = null) {
    // Address contamination prevention:
    // 1. Use cache-busting headers
    // 2. Fresh customer data only
    // 3. Isolated address handling
    // 4. Metafield injection
}

function getFreshCustomerAddresses($customer_id) {
    // Cache-busting customer address retrieval
    // Prevents contamination from manual BC orders
    // Uses timestamped API calls
}

function createManualOrderWithVariants($billing_info, $customer_id, $payment_method) {
    // Manual order via V2 Orders API
    // Full address mapping
    // Variant support
    // Custom field handling
}
```

#### `includes/cart_metafields.php` - Metafield Management
```php
function addCartMetafield($cart_id, $namespace, $key, $value, $permission_set = 'write_and_sf_access', $description = '') {
    // POST /carts/{id}/metafields
    // Structure: {namespace, key, value, permission_set, description}
    // Error handling for API limits
}

function addAddressMetafieldToCart($cart_id, $address_id) {
    // Specific metafield for address preservation
    // Namespace: 'pos_system'
    // Key: 'selected_address_id'
    // Value: address ID
}

function createBigCommerceCartWithMetafields($customer_id = null) {
    // Enhanced cart creation:
    // 1. Create cart with line items
    // 2. Add address metafield
    // 3. Add custom form field data
    // 4. Return comprehensive cart data
}

function verifyCartMetafields($cart_id) {
    // GET /carts/{id}/metafields
    // Verify metafield presence and accuracy
    // Return verification status
}
```

#### `includes/jwt_functions.php` - Authentication
```php
function createJWT($header, $payload, $secret) {
    // JWT creation following RFC 7519:
    // 1. Base64URL encode header
    // 2. Base64URL encode payload  
    // 3. Create signature with HMAC-SHA256
    // 4. Combine: header.payload.signature
}

function generateCustomerLoginTokenResponse($customer_id, $cart_url) {
    // BigCommerce JWT for automatic customer login:
    // 1. Build JWT payload with customer_id
    // 2. Sign with store credentials
    // 3. Create login URL: /login/token/{jwt}
    // 4. Return complete login URL
}
```

#### `assets/js/pos.js` - Frontend Controller

**Initialization Functions:**
```javascript
function initializePOS() {
    setupSelect2();           // Initialize searchable dropdowns
    checkRequirements();      // Verify customer + address selected
    updateCartType();         // Set default cart type
}

function setupSelect2() {
    // Customer dropdown with AJAX search
    $('#customerSelect').select2({
        ajax: {
            url: window.location.href,
            data: function (params) {
                return {
                    action: 'search_customers',
                    search: params.term || '',
                    load_all: !params.term
                };
            }
        }
    });
}

function checkRequirements() {
    // Verify customer and address selection
    // Update UI lock overlay
    // Enable/disable action buttons
}
```

**Customer Management Functions:**
```javascript
async function handleCustomerSelection(data) {
    // AJAX call to select customer
    const response = await $.post(window.location.href, {
        action: 'select_customer',
        customer_id: customer.id
    });
    
    // Update global state
    currentCustomer = response.customer_data;
    customerPricing = response.pricing_data;
    
    // Update UI
    displayCustomerInfo(currentCustomer);
    displayAddresses(response.addresses);
}

function displayCustomerInfo(customer) {
    // Populate customer information display
    // Show customer details panel
}

function populateAddressDropdown(addresses) {
    // Build address dropdown options
    // Handle form fields per address
}
```

**Product Management Functions:**
```javascript
function refreshProducts() {
    // Load product catalog
    $.post(window.location.href, {
        action: 'get_all_products',
        page: 1
    }).done(function(response) {
        products = response.data.data;
        displayProducts(products);
    });
}

function addToCart(productId, variantId = null) {
    // Find product in catalog
    // Calculate pricing with customer discounts
    // Validate stock levels
    // Add to local cart array
    // Update cart display
}

function showVariantSelector(productId) {
    // Build dynamic variant selector modal
    // Handle option combinations
    // Show pricing for each variant
}
```

**Order Creation Functions:**
```javascript
async function createCart() {
    // Two-step cart creation:
    
    // Step 1: Add items to session cart
    for (const item of cart) {
        await $.post(window.location.href, {
            action: 'add_to_cart',
            product_id: item.product_id,
            variant_id: item.variant_id,
            quantity: item.quantity,
            price: item.price
        });
    }
    
    // Step 2: Create BigCommerce cart
    const cartResponse = await $.post(window.location.href, {
        action: 'create_cart_with_redirect',
        customer_id: currentCustomer.id
    });
    
    // Step 3: Generate JWT login URL
    const jwtResponse = await $.post(window.location.href, {
        action: 'generate_customer_login_token',
        customer_id: currentCustomer.id,
        return_to: cartResponse.data.checkout_url
    });
    
    // Present results to user
    showResults('Draft Cart Created', loginURL);
}

async function createManualOrder() {
    // Add items to session cart
    // Create manual order
    const response = await $.post(window.location.href, {
        action: 'create_manual_order',
        payment_method: $('#paymentMethod').val()
    });
    
    // Show order confirmation
    showResults('Manual Order Created', orderDetails);
}
```

## Complete System Call Flow

### User Journey 1: Draft Cart Creation

```
1. User loads POS system
   ├── index.php loads and initializes
   ├── pos.js executes initializePOS()
   ├── setupSelect2() configures customer search
   └── checkRequirements() shows lock overlay

2. User searches for customer
   ├── Select2 triggers AJAX to 'search_customers'
   ├── searchCustomers() queries BigCommerce API
   ├── Results returned to Select2 dropdown
   └── User selects customer

3. Customer selection triggers
   ├── handleCustomerSelection() calls 'select_customer'
   ├── getFreshCustomerAddresses() fetches addresses
   ├── getCustomerPricing() gets pricing data
   ├── Session stores all customer data
   ├── UI updates with customer info
   └── Address dropdown populated

4. User selects address
   ├── handleAddressSelection() triggered
   ├── Session stores selected address
   ├── checkRequirements() passes
   └── Product section unlocked

5. User searches/browses products
   ├── refreshProducts() calls 'get_all_products'
   ├── searchProducts() or getAllProducts() called
   ├── processProductVariants() enhances data
   ├── Customer pricing applied
   └── Products displayed with variants

6. User adds products to cart
   ├── addToCart() validates stock and pricing
   ├── Cart array updated locally
   ├── displayCart() refreshes UI
   └── Cart totals calculated

7. User creates draft cart
   ├── createCart() initiates process
   ├── Items added to session via 'add_to_cart'
   ├── createBigCommerceCartWithMetafields() called
   ├── Cart created in BigCommerce
   ├── Address metafield added
   ├── generateCustomerLoginTokenResponse() creates JWT
   └── Customer checkout URL presented
```

### User Journey 2: Manual Order Creation

```
Steps 1-6 identical to Draft Cart Creation

7. User creates manual order
   ├── createManualOrder() initiates process
   ├── Items added to session via 'add_to_cart'
   ├── createManualOrderWithVariants() called
   ├── Address mapped via mapAddressForOrdersAPI()
   ├── Order created via V2 Orders API
   ├── Session cleared (cart + customer data)
   └── Order confirmation displayed
```

## Error Handling Flow

```mermaid
flowchart TD
    A[Function Call] --> B{Try Block}
    B -->|Success| C[Process Data]
    B -->|Exception| D[Catch Block]
    
    C --> E{Validation}
    E -->|Valid| F[Return Success]
    E -->|Invalid| G[Return Error]
    
    D --> H[Log Error]
    H --> I[Return Error Response]
    
    F --> J[Frontend Success Handler]
    G --> K[Frontend Error Handler]
    I --> K
    
    K --> L[Show Error Message]
    J --> M[Update UI]
```

## Session Data Flow

```mermaid
flowchart LR
    A[User Action] --> B[AJAX Request]
    B --> C[PHP Handler]
    C --> D{Session Check}
    D -->|Valid| E[Process Request]
    D -->|Invalid| F[Initialize Session]
    F --> E
    E --> G[Update Session]
    G --> H[Return Response]
    H --> I[Update Frontend State]
    I --> J[Update UI]
```

---

This comprehensive function call documentation provides complete visibility into how the POS system operates at every level, from user interaction through to BigCommerce API integration.
