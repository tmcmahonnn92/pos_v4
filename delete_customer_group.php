<?php
$data = json_decode(file_get_contents("php://input"), true);

$api_config = $data['api_config'];
$group_id = $data['group_id'];

$url = "https://api.bigcommerce.com/stores/{$api_config['storeHash']}/v2/customer_groups/{$group_id}";
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "X-Auth-Token: {$api_config['accessToken']}",
    "Accept: application/json"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

echo json_encode(['success' => $httpcode === 204]);
?>
