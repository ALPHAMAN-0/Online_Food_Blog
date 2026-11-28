<?php
// serve an uploaded image that is stored in the app_uploads table

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT mime, data FROM app_uploads WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$img = $stmt->fetch();

if (!$img || !in_array($img['mime'], ['image/jpeg', 'image/png'], true)) {
    http_response_code(404);
    header('Content-Type: text/plain');
    echo 'Image not found.';
    return;
}

// uploads are never changed in place (a new upload gets a new id)
header_remove('Pragma');
header_remove('Expires');
header('Content-Type: ' . $img['mime']);
header('Content-Length: ' . strlen($img['data']));
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
echo $img['data'];
