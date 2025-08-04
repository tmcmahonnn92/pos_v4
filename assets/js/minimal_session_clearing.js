/**
 * MINIMAL Session Clearing for Custom Fields - UPDATED
 * Reduced automatic clearing to prevent interference with fixed system
 */

// Simple function to clear session for custom fields issue
async function clearForCustomFields() {
    try {
        const response = await fetch('clear_session.php?action=clear');
        console.log('🔄 Session cleared for fresh custom fields');
        return true;
    } catch (error) {
        console.error('Error clearing session:', error);
        return false;
    }
}

// DISABLED: Auto-clear on page load to prevent interference with new fixed system
// Only clear session on manual request to prevent interference
let sessionClearedOnLoad = false;

// Manual clear function for troubleshooting
function manualClearSession() {
    clearForCustomFields();
    
    // Reset customer dropdown
    if ($('#customerSelect').length) {
        $('#customerSelect').val(null).trigger('change');
    }
    
    // Hide customer info
    const customerInfo = document.getElementById('currentCustomer');
    if (customerInfo) {
        customerInfo.style.display = 'none';
    }
    
    const noCustomerInfo = document.getElementById('noCustomerInfo');
    if (noCustomerInfo) {
        noCustomerInfo.style.display = 'block';
    }
    
    console.log('🗑️ Manual session clear completed');
    return true;
}

// Add keyboard shortcut for manual clearing (Ctrl+Alt+C)
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.altKey && e.code === 'KeyC') {
        manualClearSession();
        
        // Show temporary message
        const message = document.createElement('div');
        message.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            z-index: 10000;
            font-family: Arial, sans-serif;
        `;
        message.textContent = '✅ Session cleared manually';
        document.body.appendChild(message);
        
        setTimeout(() => {
            message.remove();
        }, 3000);
    }
});

// Export for global use
window.clearForCustomFields = clearForCustomFields;
window.manualClearSession = manualClearSession;

console.log('✅ Minimal session clearing loaded (auto-clear disabled)');
console.log('📋 Usage: Ctrl+Alt+C to manually clear session');
