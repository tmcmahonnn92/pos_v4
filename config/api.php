<?php
/**
 * BigCommerce API Configuration
 * Contains API credentials and endpoint constants
 */

// BigCommerce Store Configuration
define('STORE_HASH', 'yxlcgmwudp');
define('ACCESS_TOKEN', 'h5bu2cehmrkewnkqnf0nvo54sh6eyl4');
define('CLIENT_SECRET', 'efb0f7e75ef3a3647344b9af4e446dec19e8a766027ff2408de29065b752403f');
define('CLIENT_ID', 's4yj473w0jel5j9zu5buktmrmxlv2cg');

// API Base URLs
define('API_BASE_V2', "https://api.bigcommerce.com/stores/" . STORE_HASH . "/v2/");
define('API_BASE_V3', "https://api.bigcommerce.com/stores/" . STORE_HASH . "/v3/");

// Debug Mode (set to false in production)
define('DEBUG_MODE', true);
?>
