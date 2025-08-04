<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

$store_hash = 'yxlcgmwudp';
$token = 'h5bu2cehmrkewnkqnf0nvo54sh6eyl4';
$api_url = "https://api.bigcommerce.com/stores/$store_hash/v2/customer_groups";

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Auth-Token: ' . $token,
    'Accept: application/json',
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpcode === 200) {
    $groups = json_decode($response, true);
    // v2 returns an array of groups, not under "data"
    $output = [];
    if (is_array($groups)) {
        foreach ($groups as $group) {
            $output[] = [
                'id' => $group['id'],
                'name' => $group['name']
            ];
        }
    }
    echo json_encode($output);
} else {
    echo json_encode([]);
}
?>
