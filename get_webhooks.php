<?php
require_once(__DIR__ . '/config/api.php'); // Adjust path if needed

$webhook_url = API_BASE_V3 . "hooks";

$ch = curl_init($webhook_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-Auth-Token: " . ACCESS_TOKEN,
    "Accept: application/json"
]);

$response = curl_exec($ch);
curl_close($ch);

echo "<pre>";
print_r(json_decode($response, true));
echo "</pre>";