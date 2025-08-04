/**
 * Debug Functions for POS Address Issues
 * Add these functions to test and debug address handling
 */

// Function to test address display
function testAddressDisplay() {
    console.log('=== TESTING ADDRESS DISPLAY ===');
    
    // Check current state
    console.log('1. selectedCustomerId:', selectedCustomerId);
    console.log('2. selectedCustomerAddresses:', selectedCustomerAddresses);
    console.log('3. selectedAddress:', selectedAddress);
    
    // Check DOM elements
    const addressSection = document.getElementById('addressSection');
    const addressList = document.getElementById('addressList');
    
    console.log('4. Address section display:', addressSection ? addressSection.style.display : 'NOT FOUND');
    console.log('5. Address list element:', !!addressList);
    
    // Check for address cards
    const addressCards = document.querySelectorAll('.address-card');
    console.log('6. Found address cards:', addressCards.length);
    
    addressCards.forEach((card, index) => {
        const addressId = card.getAttribute('data-address-id');
        const isSelected = card.classList.contains('selected');
        console.log(`   Card ${index + 1}: ID=${addressId}, Selected=${isSelected}`);
    });
    
    console.log('=== END ADDRESS DISPLAY TEST ===');
}

// Function to test cart validation
function testCartValidation() {
    console.log('=== TESTING CART VALIDATION ===');
    
    // Check address selection
    console.log('Selected customer ID:', selectedCustomerId);
    console.log('Selected address:', selectedAddress);
    
    if (!selectedCustomerId) {
        console.error('❌ No customer selected - cart creation will fail');
        return;
    }
    
    if (!selectedAddress) {
        console.warn('⚠️ No address selected - this might cause issues');
    } else {
        console.log('✅ Address is selected:', selectedAddress.id);
    }
    
    // Check session state
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=debug_cart'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Server cart debug:', data);
        
        if (data.success) {
            const cartData = data.data;
            console.log('Session cart items:', cartData.session_cart);
            console.log('Selected customer in session:', cartData.selected_customer);
            
            if (cartData.session_cart.length === 0) {
                console.error('❌ Cart is empty - add items first');
            } else {
                console.log('✅ Cart has', cartData.session_cart.length, 'items');
            }
            
            if (!cartData.selected_customer || !cartData.selected_customer.id) {
                console.error('❌ No customer in session');
            } else {
                console.log('✅ Customer in session:', cartData.selected_customer.id);
                
                if (!cartData.selected_customer.selected_address) {
                    console.warn('⚠️ No selected address in session');
                } else {
                    console.log('✅ Selected address in session:', cartData.selected_customer.selected_address.id);
                }
            }
        }
    })
    .catch(error => console.error('Cart validation error:', error));
    
    console.log('=== END CART VALIDATION TEST ===');
}

// Function to test the complete workflow
function testCompleteWorkflow() {
    console.log('=== TESTING COMPLETE WORKFLOW ===');
    
    const steps = [
        'Check if customer is selected',
        'Check customer addresses',
        'Check address selection',
        'Check cart contents',
        'Test cart creation'
    ];
    
    console.log('Testing steps:', steps);
    
    // Step 1: Check customer
    if (!selectedCustomerId) {
        console.error('❌ Step 1 failed: No customer selected');
        alert('Please select a customer first to test the complete workflow');
        return;
    }
    console.log('✅ Step 1 passed: Customer selected -', selectedCustomerId);
    
    // Step 2: Check addresses
    if (!selectedCustomerAddresses || selectedCustomerAddresses.length === 0) {
        console.error('❌ Step 2 failed: No addresses loaded');
        return;
    }
    console.log('✅ Step 2 passed: Customer has', selectedCustomerAddresses.length, 'addresses');
    
    // Step 3: Check selection
    if (!selectedAddress) {
        console.warn('⚠️ Step 3 warning: No address selected');
        
        // Try to auto-select first address for testing
        const firstAddress = selectedCustomerAddresses[0];
        if (firstAddress) {
            console.log('Auto-selecting first address for testing:', firstAddress.id);
            selectAddress(firstAddress.id);
            
            // Wait a bit then continue
            setTimeout(() => testCompleteWorkflow(), 1000);
            return;
        }
    } else {
        console.log('✅ Step 3 passed: Address selected -', selectedAddress.id);
    }
    
    // Step 4: Check cart
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=debug_cart'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.data.session_cart.length > 0) {
            console.log('✅ Step 4 passed: Cart has items');
            
            // Step 5: Test cart creation
            console.log('🚀 Step 5: Testing cart creation...');
            const proceed = confirm('Test cart creation? This will create an actual cart URL.');
            if (proceed) {
                createCartWithRedirect();
            }
        } else {
            console.error('❌ Step 4 failed: Cart is empty');
            alert('Please add items to cart first');
        }
    })
    .catch(error => {
        console.error('❌ Step 4 failed: Error checking cart -', error);
    });
    
    console.log('=== END COMPLETE WORKFLOW TEST ===');
}

// Enhanced debug for address selection issues
function debugAddressSelection() {
    console.log('=== DEBUGGING ADDRESS SELECTION ISSUES ===');
    
    // Check DOM structure
    console.log('1. Checking DOM structure...');
    
    const addressSection = document.getElementById('addressSection');
    const addressList = document.getElementById('addressList');
    
    if (!addressSection) {
        console.error('❌ addressSection element not found');
        return;
    }
    
    if (!addressList) {
        console.error('❌ addressList element not found');
        return;
    }
    
    console.log('✅ DOM elements found');
    console.log('Address section display:', addressSection.style.display);
    console.log('Address list innerHTML length:', addressList.innerHTML.length);
    
    // Check for clickable elements
    const clickableAddresses = document.querySelectorAll('.clickable-address');
    console.log('2. Found clickable addresses:', clickableAddresses.length);
    
    clickableAddresses.forEach((element, index) => {
        const addressId = element.getAttribute('data-address-id');
        
        console.log(`   Address ${index + 1}:`);
        console.log(`     - ID: ${addressId}`);
        console.log(`     - Classes: ${element.className}`);
    });
    
    // Check global variables
    console.log('3. Checking global variables...');
    console.log('selectedCustomerAddresses:', selectedCustomerAddresses);
    console.log('selectedAddress:', selectedAddress);
    console.log('selectedCustomerId:', selectedCustomerId);
    
    console.log('=== END ADDRESS SELECTION DEBUG ===');
}

// Add these functions to the global scope for easy access
window.testAddressDisplay = testAddressDisplay;
window.testCartValidation = testCartValidation;
window.testCompleteWorkflow = testCompleteWorkflow;
window.debugAddressSelection = debugAddressSelection;

// Quick test button creator
function createDebugButtons() {
    const debugContainer = document.createElement('div');
    debugContainer.style.cssText = `
        position: fixed;
        top: 10px;
        right: 10px;
        background: #fff;
        border: 2px solid #3498db;
        border-radius: 8px;
        padding: 15px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 9999;
        max-width: 250px;
    `;
    
    debugContainer.innerHTML = `
        <h4 style="margin: 0 0 10px 0; color: #3498db;">🔧 Debug Tools</h4>
        <button onclick="testAddressDisplay()" class="btn btn-sm" style="margin: 2px; font-size: 11px;">Test Address Display</button><br>
        <button onclick="testCartValidation()" class="btn btn-sm" style="margin: 2px; font-size: 11px;">Test Cart Validation</button><br>
        <button onclick="debugAddressSelection()" class="btn btn-sm" style="margin: 2px; font-size: 11px;">Debug Address Selection</button><br>
        <button onclick="testCompleteWorkflow()" class="btn btn-sm" style="margin: 2px; font-size: 11px;">Test Complete Workflow</button><br>
        <button onclick="document.body.removeChild(this.parentElement)" class="btn btn-sm" style="margin: 2px; font-size: 11px; background: #e74c3c; color: white;">Close</button>
    `;
    
    document.body.appendChild(debugContainer);
}

// Auto-create debug buttons when this script loads
window.createDebugButtons = createDebugButtons;

console.log('🔧 Debug functions loaded. Call createDebugButtons() to show debug panel.');
