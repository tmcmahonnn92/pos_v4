<?php
// WebDAV config
$base_url = "https://store-ejnwdylglu.mybigcommerce.com/dav/";
$username = "tmcmahon.tom@gmail.com";
$password = "8da856fb3107e38c910fbde4afa3d32d";

// Determine current path
$subdir = isset($_GET['dir']) ? rtrim($_GET['dir'], '/') . '/' : '';
$current_url = $base_url . $subdir;

// Handle file upload
$upload_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload']) && isset($_POST['target_dir'])) {
    $file = $_FILES['upload'];
    $target_dir = rtrim($_POST['target_dir'], '/') . '/';
    $remote_path = $base_url . $target_dir . basename($file['name']);

    if ($file['error'] === UPLOAD_ERR_OK) {
        $fh = fopen($file['tmp_name'], 'rb');
        $ch = curl_init($remote_path);

        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_DIGEST);
        curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
        curl_setopt($ch, CURLOPT_PUT, true);
        curl_setopt($ch, CURLOPT_INFILE, $fh);
        curl_setopt($ch, CURLOPT_INFILESIZE, filesize($file['tmp_name']));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Expect:']); // Prevent 100-Continue issues

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($httpCode >= 200 && $httpCode < 300) {
            $upload_message = "<p style='color:green;'>✅ Upload successful to /$target_dir</p>";
        } else {
            $upload_message = "<p style='color:red;'>❌ Upload failed. HTTP $httpCode</p>";
        }

        curl_close($ch);
        fclose($fh);
    } else {
        $upload_message = "<p style='color:red;'>❌ File upload error: " . $file['error'] . "</p>";
    }
}

// List directory using PROPFIND
function list_webdav_dir($url, $username, $password) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_DIGEST);
    curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PROPFIND");
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Depth: 1",
        "Content-Type: application/xml"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, <<<XML
<?xml version="1.0"?>
<a:propfind xmlns:a="DAV:">
  <a:allprop/>
</a:propfind>
XML);

    $response = curl_exec($ch);
    curl_close($ch);

    if (!$response) return [];

    preg_match_all('/<d:href>(.*?)<\/d:href>/', $response, $matches);
    $items = array_map(function ($href) use ($url) {
        return urldecode(str_replace($url, '', htmlspecialchars_decode($href)));
    }, $matches[1]);

    return array_filter($items, fn($item) => $item !== '');
}

$items = list_webdav_dir($current_url, $username, $password);
?>

<!DOCTYPE html>
<html>
<head>
    <title>WebDAV File Manager</title>
</head>
<body>
    <h2>📁 WebDAV Manager (BigCommerce)</h2>
    <?php echo $upload_message; ?>

    <h3>Current Directory: /<?php echo htmlspecialchars($subdir); ?></h3>
    <ul>
        <?php if ($subdir): ?>
            <li><a href="?dir=<?php echo urlencode(dirname($subdir)); ?>">🔙 .. (up)</a></li>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
            <li>
                <?php if (substr($item, -1) === '/'): ?>
                    <a href="?dir=<?php echo urlencode($subdir . $item); ?>">📁 <?php echo htmlspecialchars($item); ?></a>
                <?php else: ?>
                    📄 <?php echo htmlspecialchars($item); ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <h3>📤 Upload File</h3>
    <form method="post" enctype="multipart/form-data">
        <label>Select file:
            <input type="file" name="upload" required>
        </label><br><br>
        <input type="hidden" name="target_dir" value="<?php echo htmlspecialchars($subdir); ?>">
        <button type="submit">Upload to /<?php echo htmlspecialchars($subdir); ?></button>
    </form>
</body>
</html>
