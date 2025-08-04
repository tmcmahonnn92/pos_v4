<?php
session_start();
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/api_functions.php';

// Get checkout URL from session or redirect parameter
$checkout_url = $_GET['checkout_url'] ?? null;
$customer_group_id = $_GET['customer_group'] ?? ($_SESSION['customer_group_data']['group_id'] ?? null);

if (!$checkout_url) {
    echo "No checkout URL provided";
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout with Customer Group Logo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; padding: 0; font-family: Arial, sans-serif; }
        .checkout-container { width: 100%; height: 100vh; }
        .checkout-frame { width: 100%; height: 100%; border: none; }
        .loading { text-align: center; padding: 50px; }
    </style>
</head>
<body>
    <div class="checkout-container">
        <div class="loading" id="loading">Loading checkout...</div>
        <iframe id="checkoutFrame" class="checkout-frame" src="<?php echo htmlspecialchars($checkout_url); ?>" style="display: none;"></iframe>
    </div>

    <?php if ($customer_group_id): ?>
    <!-- Customer Group Logo Script -->
    <script>
    (function() {
        // Customer Group Logo Integration for Checkout
        console.log('Initializing customer group logo for group ID: <?php echo $customer_group_id; ?>');
        
        var groupId = '<?php echo $customer_group_id; ?>';
        var exts = ['jpg','png','jpeg','gif','webp'];
        var baseUrl = 'https://store-yxlcgmwudp.mybigcommerce.com/content/';
        var i = 0;

        function tryNext() {
            if (i >= exts.length) {
                console.log('No logo found for customer group', groupId);
                return;
            }
            var ext = exts[i++];
            var img = new Image();
            img.onload = function() {
                img.style.maxWidth    = '250px';
                img.style.maxHeight   = '100px';
                img.style.marginLeft  = '1rem';
                img.alt               = 'Customer Group Logo';

                // Try to inject into iframe (if same origin)
                try {
                    var iframe = document.getElementById('checkoutFrame');
                    if (iframe && iframe.contentDocument) {
                        var iframeDoc = iframe.contentDocument;
                        
                        // Append to any span with .header-logo-text in iframe
                        var logoTextSpans = iframeDoc.querySelectorAll('.header-logo-text');
                        logoTextSpans.forEach(function(span) {
                            var existingLogo = span.parentNode.querySelector('img[alt="Customer Group Logo"]');
                            if (!existingLogo) {
                                span.parentNode.insertBefore(img.cloneNode(true), span.nextSibling);
                                console.log('Appended customer group logo to iframe checkout');
                            }
                        });

                        // Also try other common logo locations in checkout
                        var checkoutHeaders = iframeDoc.querySelectorAll('.checkout-header, .header-logo, .site-logo');
                        checkoutHeaders.forEach(function(header) {
                            var existingLogo = header.querySelector('img[alt="Customer Group Logo"]');
                            if (!existingLogo) {
                                var logoClone = img.cloneNode(true);
                                logoClone.style.display = 'inline-block';
                                logoClone.style.verticalAlign = 'middle';
                                header.appendChild(logoClone);
                            }
                        });
                    }
                } catch (e) {
                    console.log('Cannot access iframe content (cross-origin):', e.message);
                    // Fallback: add logo to parent page
                    document.body.appendChild(img);
                    img.style.position = 'fixed';
                    img.style.top = '10px';
                    img.style.right = '10px';
                    img.style.zIndex = '9999';
                    console.log('Added customer group logo to parent page as fallback');
                }

                console.log('Successfully loaded customer group logo:', img.src);
            };
            img.onerror = function() {
                console.log('Failed to load customer group logo:', img.src);
                tryNext();
            };
            img.src = baseUrl + groupId + '_logo.' + ext;
            console.log('Trying to load customer group logo:', img.src);
        }

        // Wait for iframe to load, then try to inject logo
        var iframe = document.getElementById('checkoutFrame');
        iframe.onload = function() {
            document.getElementById('loading').style.display = 'none';
            iframe.style.display = 'block';
            
            // Try to inject logo after iframe loads
            setTimeout(tryNext, 500);
            setTimeout(tryNext, 2000);
            setTimeout(tryNext, 5000);
        };

        // Also try immediately in case checkout content loads quickly
        tryNext();
    })();
    </script>
    <?php else: ?>
    <script>
    // No customer group - just show iframe
    document.getElementById('checkoutFrame').onload = function() {
        document.getElementById('loading').style.display = 'none';
        document.getElementById('checkoutFrame').style.display = 'block';
    };
    </script>
    <?php endif; ?>
</body>
</html>
