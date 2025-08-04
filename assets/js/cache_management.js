/**
 * Session Cache Management Utilities
 * Add this to your POS JavaScript to handle session caching issues
 */

// Clear customer session cache
async function clearCustomerCache() {
    try {
        const response = await fetch('clear_session.php?action=clear');
        const result = await response.json();
        
        if (result.success) {
            console.log('✅ Customer cache cleared');
            showTempMessage('Customer cache cleared - please re-select customer', 'success');
            
            // Clear UI
            if (typeof clearCustomer === 'function') {
                clearCustomer();
            }
            
            return true;
        } else {
            console.error('❌ Failed to clear cache:', result.message);
            return false;
        }
    } catch (error) {
        console.error('❌ Error clearing cache:', error);
        return false;
    }
}

// Check if current customer has custom fields
async function checkCustomerCustomFields() {
    try {
        const response = await fetch('clear_session.php?action=check');
        const result = await response.json();
        
        if (result.success) {
            console.log('📋 Cache status:', result);
            
            if (result.has_customer && !result.has_custom_fields) {
                console.warn('⚠️ Customer cached without custom fields');
                return false;
            }
            
            return result.has_custom_fields;
        }
    } catch (error) {
        console.error('❌ Error checking cache:', error);
    }
    
    return false;
}

// Force refresh customer data (clear cache and re-select)
async function forceRefreshCustomer() {
    try {
        const response = await fetch('clear_session.php?action=refresh');
        const result = await response.json();
        
        if (result.success) {
            console.log('🔄 Customer cache refreshed');
            showTempMessage('Customer data refreshed - please re-select customer', 'info');
            
            // Clear UI
            if (typeof clearCustomer === 'function') {
                clearCustomer();
            }
            
            return true;
        }
    } catch (error) {
        console.error('❌ Error refreshing customer:', error);
    }
    
    return false;
}

// Enhanced customer selection with cache management
async function selectCustomerWithCacheCheck(customerId) {
    console.log(`🔍 Selecting customer ${customerId} with cache check...`);
    
    // Check if this customer is already cached
    const cacheStatus = await checkCustomerCustomFields();
    
    if (!cacheStatus) {
        console.log('⚠️ Clearing cache before selecting customer');
        await clearCustomerCache();
    }
    
    // Proceed with normal customer selection
    if (typeof handleCustomerSelection === 'function') {
        return await handleCustomerSelection({ customer: { id: customerId } });
    }
    
    return false;
}

// Add cache management buttons to the UI
function addCacheManagementButtons() {
    const debugSection = document.querySelector('#debugSection') || document.body;
    
    if (!document.getElementById('cacheManagement')) {
        const cacheButtons = document.createElement('div');
        cacheButtons.id = 'cacheManagement';
        cacheButtons.style.cssText = `
            position: fixed;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 10px;
            border-radius: 5px;
            font-size: 12px;
            z-index: 10000;
            display: none;
        `;
        
        cacheButtons.innerHTML = `
            <div style="margin-bottom: 5px; font-weight: bold;">Cache Debug</div>
            <button onclick="clearCustomerCache()" style="margin: 2px; padding: 4px 8px; font-size: 11px;">Clear Cache</button>
            <button onclick="forceRefreshCustomer()" style="margin: 2px; padding: 4px 8px; font-size: 11px;">Refresh</button>
            <button onclick="checkCustomerCustomFields().then(r => alert('Has custom fields: ' + r))" style="margin: 2px; padding: 4px 8px; font-size: 11px;">Check</button>
            <button onclick="document.getElementById('cacheManagement').style.display='none'" style="margin: 2px; padding: 4px 8px; font-size: 11px;">Hide</button>
        `;
        
        debugSection.appendChild(cacheButtons);
    }
}

// Show cache debug panel when Ctrl+Shift+C is pressed
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.shiftKey && e.code === 'KeyC') {
        const panel = document.getElementById('cacheManagement');
        if (panel) {
            panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
        } else {
            addCacheManagementButtons();
            document.getElementById('cacheManagement').style.display = 'block';
        }
    }
});

// Auto-check for cache issues when customer is selected
const originalSelectCustomer = window.selectCustomer;
if (originalSelectCustomer) {
    window.selectCustomer = async function(customerId) {
        console.log(`🔍 Enhanced customer selection for ID: ${customerId}`);
        
        // Call original function
        const result = await originalSelectCustomer(customerId);
        
        // Check if custom fields are available after selection
        setTimeout(async () => {
            const hasCustomFields = await checkCustomerCustomFields();
            if (!hasCustomFields) {
                console.warn('⚠️ Customer selected but no custom fields found - may need cache refresh');
                
                if (typeof showTempMessage === 'function') {
                    showTempMessage('Customer may be missing custom fields. Press Ctrl+Shift+C for cache options.', 'warning');
                }
            }
        }, 1000);
        
        return result;
    };
}

// Auto-initialize cache management
document.addEventListener('DOMContentLoaded', function() {
    addCacheManagementButtons();
    console.log('📋 Cache management utilities loaded. Press Ctrl+Shift+C to show debug panel.');
});

console.log('✅ Session cache management utilities loaded');
