<?php
// newpos/v4/addtogroup.php
// ------------------------------------------------------------------
// Webhook handler: logs all steps and uses the correct nested V3
// endpoint for form-field-values.
// ------------------------------------------------------------------

// 0) Full error reporting & catch fatals
ini_set('display_errors',    1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
register_shutdown_function(function(){
    $err = error_get_last();
    if ($err) {
        file_put_contents(__DIR__ . '/webhook-debug.log',
            "[".date('c')."] FATAL: ". json_encode($err) ."\n",
            FILE_APPEND
        );
    }
});

// 1) Logger
$logFile = __DIR__ . '/webhook-debug.log';
function dlog($msg) {
    global $logFile;
    file_put_contents($logFile, "[".date('c')."] ".$msg."\n", FILE_APPEND);
}

// 2) Load config
dlog("Loading config/v4/config/api.php");
require_once __DIR__ . '/config/api.php';  // defines STORE_HASH, ACCESS_TOKEN, API_BASE_V3, DEBUG_MODE
dlog("Config loaded: STORE_HASH=".STORE_HASH."   API_BASE_V3=".API_BASE_V3);

// 3) Inbound request
$raw = file_get_contents('php://input');
$hdr = function_exists('getallheaders') ? getallheaders() : [];
dlog("Incoming headers: ".json_encode($hdr));
dlog("Raw payload: $raw");

$hook = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    dlog("JSON parse error: ".json_last_error_msg());
    http_response_code(400);
    exit('Invalid JSON');
}
if (($hook['scope'] ?? '') !== 'store/customer/created') {
    dlog("Wrong scope: ".($hook['scope'] ?? '<none>'));
    http_response_code(400);
    exit('Wrong scope');
}
if (empty($hook['data']['id'])) {
    dlog("Missing data.id");
    http_response_code(400);
    exit('Missing customer ID');
}
$customerId = (int)$hook['data']['id'];
dlog("Processing customer ID: {$customerId}");

// 4) Fetch form‐field‐values via nested endpoint
$ffUrl = API_BASE_V3 . "customers/form-field-values?customer_id={$customerId}";
dlog("GET $ffUrl");
$ch = curl_init($ffUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'X-Auth-Token: '.ACCESS_TOKEN,
        'Accept: application/json',
    ],
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
dlog("FormField fetch HTTP {$code}, response: {$resp}");

if ($code !== 200) {
    dlog("Error fetching form-field-values");
    http_response_code(502);
    exit('Error fetching form fields');
}

$fields = json_decode($resp, true)['data'] ?? [];
if (!is_array($fields) || count($fields) === 0) {
    dlog("No form-field-values returned");
    http_response_code(422);
    exit('No form fields');
}

// 5) Extract “School” (case-insensitive)
$groupId = null;
foreach ($fields as $f) {
    dlog("Field entry: ".json_encode($f));
    if (isset($f['name']) && strcasecmp($f['name'], 'School') === 0) {
        $groupId = (int)$f['value'];
        dlog("Found School => {$f['value']}");
        break;
    }
}
if (!$groupId) {
    dlog("School field missing or empty");
    http_response_code(422);
    exit('School field missing');
}
dlog("Resolved groupId = {$groupId}");

// 6) Update customer via V3 (batch PUT format)
$updateUrl = API_BASE_V3 . "customers";
$payload   = json_encode([[
    'id'                => $customerId,
    'customer_group_id' => $groupId
]]);
dlog("PUT {$updateUrl} payload: {$payload}");

$ch = curl_init($updateUrl);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => 'PUT',
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'X-Auth-Token: '.ACCESS_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json',
    ],
]);
$updResp  = curl_exec($ch);
$updCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
dlog("Update HTTP {$updCode}, response: {$updResp}");

if ($updCode >= 200 && $updCode < 300) {
    dlog("SUCCESS: Customer {$customerId} assigned to group {$groupId}");
    http_response_code(200);
    echo 'OK';
} else {
    dlog("ERROR: Failed to update customer (HTTP {$updCode})");
    http_response_code(500);
    echo 'Error updating customer';
}
