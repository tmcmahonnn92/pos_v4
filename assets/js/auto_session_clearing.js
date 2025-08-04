/**
 * Automatic Session Management - Clear session on key events
 * Ensures fresh customer data and prevents caching issues
 */

// Clear session on window refresh/reload
window.addEventListener('beforeunload', function() {
    clearCustomerSessionSync();
});

// Clear session when page loads (in case of refresh)
window.addEventListener('load', function() {
    clearCustomerSessionSync();
});

// Clear session when page becomes visible again (tab switching)
document.addEventListener('visibilitychange', function() {
    if (document.visibilityState === 'visible') {
        clearCustomerSessionSync();
    }
});

/**
 * Synchronous session clearing for immediate execution
 */
function clearCustomerSessionSync() {
    try {
        // Use sendBeacon for reliable clearing even during page unload
        if (navigator.sendBeacon) {
            navigator.sendBeacon('clear_session.php?action=clear_all');
        } else {
            // Fallback for older browsers
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'clear_session.php?action=clear_all', false); // Synchronous
            xhr.send();
        }
        
        console.log('🗑️ Session cleared (sync)');
    } catch (error) {
        console.error('❌ Error clearing session:', error);
    }
}

/**
 * Asynchronous session clearing for normal operations
 */
async function clearCustomerSessionAsync() {
    try {
        const response = await fetch('clear_session.php?action=clear_all');
        const result = await response.json();
        
        if (result.success) {
            console.log('🗑️ Session cleared (async)');
            return true;
        } else {
            console.error('❌ Failed to clear session:', result.message);
            return false;
        }
    } catch (error) {
        console.error('❌ Error clearing session:', error);
        return false;
    }
}

/**
 * Clear UI state to match cleared session
 */
function clearUIState() {
    // Clear customer info
    if (typeof clearCustomer === 'function') {
        clearCustomer();
    }
    
    // Clear address selection
    if (typeof clearAddressSelection === 'function') {
        clearAddressSelection();
    }
    
    // Clear cart
    if (typeof clearCart === 'function') {
        clearCart();
    }
    
    // Reset global variables
    if (typeof currentCustomer !== 'undefined') {
        currentCustomer = null;
    }
    if (typeof currentAddress !== 'undefined') {
        currentAddress = null;
    }
    if (typeof customerPricing !== 'undefined') {
        customerPricing = null;
    }
    
    // Clear any customer/address displays
    const customerInfo = document.getElementById('currentCustomer');
    if (customerInfo) {
        customerInfo.style.display = 'none';
    }
    
    const noCustomerInfo = document.getElementById('noCustomerInfo');
    if (noCustomerInfo) {
        noCustomerInfo.style.display = 'block';
    }
    
    const addressSection = document.getElementById('addressSection');
    if (addressSection) {
        addressSection.style.display = 'none';
    }
    
    const selectedAddressDetails = document.getElementById('selectedAddressDetails');
    if (selectedAddressDetails) {
        selectedAddressDetails.style.display = 'none';
    }
    
    // Clear Select2 dropdowns
    $('#customerSelect').val(null).trigger('change');
    
    console.log('🧹 UI state cleared');
}

/**
 * Enhanced customer selection with automatic session clearing
 */
async function selectCustomerWithAutoClearing(customerData) {
    console.log('🔄 Selecting customer with auto-clearing...', customerData);
    
    // First, clear any existing session data
    await clearCustomerSessionAsync();
    clearUIState();
    
    // Small delay to ensure clearing is complete
    await new Promise(resolve => setTimeout(resolve, 100));
    
    // Now proceed with fresh customer selection
    return await handleCustomerSelection(customerData);
}

/**
 * Enhanced cart creation with session clearing after success
 */
async function createCartWithClearing() {
    console.log('🛒 Creating cart with auto-clearing...');
    
    // Create the cart normally
    const result = await createCart();
    
    // If successful, clear the session to prevent re-use of stale data
    if (result && result.success) {
        console.log('✅ Cart created successfully - clearing session');
        await clearCustomerSessionAsync();
        clearUIState();
        
        // Show success message with URL
        if (result.data && result.data.redirect_url) {
            showCartSuccessMessage(result.data);
        }
    }
    
    return result;
}

/**
 * Enhanced manual order creation with session clearing after success
 */
async function createManualOrderWithClearing() {
    console.log('📋 Creating manual order with auto-clearing...');
    
    // Create the manual order normally
    const result = await createManualOrder();
    
    // If successful, clear the session
    if (result && result.success) {
        console.log('✅ Manual order created successfully - clearing session');
        await clearCustomerSessionAsync();
        clearUIState();
        
        // Show success message
        if (result.data && result.data.order_id) {
            showOrderSuccessMessage(result.data);
        }
    }
    
    return result;
}

/**
 * Show cart success message with URL
 */
function showCartSuccessMessage(cartData) {
    const message = `
        <div style="background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 10px 0;">
            <h3 style="color: #27ae60; margin: 0 0 10px 0;">✅ Cart Created Successfully!</h3>
            <p><strong>Cart ID:</strong> ${cartData.cart_id}</p>
            <p><strong>Cart URL:</strong> <a href="${cartData.redirect_url}" target="_blank" style="color: #2196F3; text-decoration: underline;">${cartData.redirect_url}</a></p>
            <p style="margin: 10px 0 0 0; font-size: 14px; color: #666;">
                📋 Session cleared - you can now select a new customer for the next order.
            </p>
        </div>
    `;
    
    if (typeof showModal === 'function') {
        showModal('Cart Created', message);
    } else if (typeof showTempMessage === 'function') {
        showTempMessage('Cart created successfully! Check console for URL.', 'success');
        console.log('🛒 Cart URL:', cartData.redirect_url);
    } else {
        alert(`Cart created! URL: ${cartData.redirect_url}`);
    }
}

/**
 * Show order success message
 */
function showOrderSuccessMessage(orderData) {
    const message = `
        <div style="background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 10px 0;">
            <h3 style="color: #27ae60; margin: 0 0 10px 0;">✅ Manual Order Created!</h3>
            <p><strong>Order ID:</strong> ${orderData.order_id}</p>
            <p><strong>Payment Method:</strong> ${orderData.payment_method || 'Manual'}</p>
            <p style="margin: 10px 0 0 0; font-size: 14px; color: #666;">
                📋 Session cleared - you can now select a new customer for the next order.
            </p>
        </div>
    `;
    
    if (typeof showModal === 'function') {
        showModal('Order Created', message);
    } else if (typeof showTempMessage === 'function') {
        showTempMessage(`Manual order created! Order ID: ${orderData.order_id}`, 'success');
    } else {
        alert(`Manual order created! Order ID: ${orderData.order_id}`);
    }
}

/**
 * Clear address selection specifically
 */
function clearAddressSelection() {
    if (typeof currentAddress !== 'undefined') {
        currentAddress = null;
    }
    
    // Clear UI elements
    const selectedAddressDetails = document.getElementById('selectedAddressDetails');
    if (selectedAddressDetails) {
        selectedAddressDetails.style.display = 'none';
    }
    
    const selectedAddressText = document.getElementById('selectedAddressText');
    if (selectedAddressText) {
        selectedAddressText.innerHTML = '';
    }
    
    // Remove active class from address cards
    document.querySelectorAll('.address-card').forEach(card => {
        card.classList.remove('active', 'selected');
    });
    
    console.log('📍 Address selection cleared');
}

/**
 * Override original functions to use auto-clearing versions
 */
document.addEventListener('DOMContentLoaded', function() {
    // Override customer selection
    const originalHandleCustomerSelection = window.handleCustomerSelection;
    if (originalHandleCustomerSelection) {
        window.handleCustomerSelection = selectCustomerWithAutoClearing;
    }
    
    // Override cart creation
    const originalCreateCart = window.createCart;
    if (originalCreateCart) {
        window.createCart = createCartWithClearing;
    }
    
    // Override manual order creation
    const originalCreateManualOrder = window.createManualOrder;
    if (originalCreateManualOrder) {
        window.createManualOrder = createManualOrderWithClearing;
    }
    
    console.log('🔄 Auto-session-clearing enabled for all operations');
});

/**
 * Clear session when a new customer search is initiated
 */
$(document).ready(function() {
    // Clear session when customer dropdown is opened
    $('#customerSelect').on('select2:open', function() {
        console.log('👤 Customer search opened - clearing previous session');
        clearCustomerSessionAsync();
        clearUIState();
    });
    
    // Clear session when dropdown is cleared
    $('#customerSelect').on('select2:clear', function() {
        console.log('🗑️ Customer selection cleared');
        clearCustomerSessionAsync();
        clearUIState();
    });
});

/**
 * Periodic session cleanup (every 5 minutes)
 */
setInterval(function() {
    // Only clear if no customer is actively selected
    if (!currentCustomer || !document.getElementById('currentCustomer')?.style.display !== 'none') {
        clearCustomerSessionAsync();
        console.log('🧹 Periodic session cleanup');
    }
}, 5 * 60 * 1000); // 5 minutes

console.log('✅ Automatic session management loaded');
console.log('📋 Session will be cleared on:');
console.log('   - Window refresh/reload');
console.log('   - New customer selection');
console.log('   - Cart creation success');
console.log('   - Manual order creation success');
console.log('   - Customer dropdown open/clear');
console.log('   - Page visibility changes');
