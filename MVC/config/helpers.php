<?php
// small helpers used across the app

// base url - auto-detected from the script location so the app works whether
// it's served at the document root (http://host/) or in a subfolder
// (http://host/Online_Food_Blog/MVC/)
if (!defined('BASE_URL')) {
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    define('BASE_URL', rtrim($base === '/' ? '' : $base, '/'));
}

// build a url to an app route, e.g. url('restaurants/5') -> /Online_Food_Blog/MVC/restaurants/5
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

// build a url to a static asset under public/, e.g. asset('css/style.css')
function asset($path) {
    return BASE_URL . '/public/' . ltrim($path, '/');
}

// turn a stored upload path (which may start with / or public/) into a browser-safe url
function upload_url($stored) {
    if (!$stored) return '';
    // already absolute http(s) url - leave it
    if (preg_match('#^https?://#i', $stored)) return $stored;
    return BASE_URL . '/' . ltrim($stored, '/');
}

// escape for html output
function e($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// flash message - set or get
function flash($key, $val = null) {
    if ($val === null) {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
    $_SESSION[$key] = $val;
}

function redirect($url) {
    // prefix BASE_URL for app-relative paths so callers can keep passing "/login" etc.
    if (isset($url[0]) && $url[0] === '/' && substr($url, 0, 2) !== '//') {
        $url = BASE_URL . $url;
    }
    header("Location: $url");
    exit;
}

// json response helper for ajax endpoints
function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// true when the browser talked to us over https (also behind a proxy such as Vercel/Render)
function is_https() {
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') return true;
    $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    return strtolower(trim(explode(',', $proto)[0])) === 'https';
}

// state-changing pages (deletes) must be POSTed with a csrf token
function require_post() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        die('Method not allowed.');
    }
    csrf_check();
}

// where uploads go: "fs" = public/uploads folder (local / Apache with a disk),
// "db" = app_uploads table (serverless hosts like Vercel have no lasting disk)
function upload_driver() {
    return getenv('UPLOAD_DRIVER') === 'db' ? 'db' : 'fs';
}

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;

// upload an image file, returns stored path, false (no file) or ['error' => msg]
function upload_image($file, $folder, $pdo = null) {
    if (!isset($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return false;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'File too big. Max 2MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Upload failed. Please try again.'];
    }
    // size cap 2MB
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        return ['error' => 'File too big. Max 2MB.'];
    }
    // mime check
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($allowed[$mime])) {
        return ['error' => 'Only JPEG/PNG allowed.'];
    }
    if (!preg_match('/^[a-z]+$/', $folder)) {
        return ['error' => 'Failed to save upload.'];
    }

    if (upload_driver() === 'db') {
        $pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
        if (!$pdo || !is_uploaded_file($file['tmp_name'])) {
            return ['error' => 'Failed to save upload.'];
        }
        $stmt = $pdo->prepare("INSERT INTO app_uploads (folder, mime, data) VALUES (?, ?, ?)");
        $stmt->bindValue(1, $folder);
        $stmt->bindValue(2, $mime);
        $stmt->bindValue(3, file_get_contents($file['tmp_name']), PDO::PARAM_LOB);
        $stmt->execute();
        return '/media/' . (int)$pdo->lastInsertId();
    }

    $ext = $allowed[$mime];
    $target_dir = __DIR__ . '/../public/uploads/' . $folder . '/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0775, true);
    }
    $filename = uniqid('img_', true) . '.' . $ext;
    $dest = $target_dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['error' => 'Failed to save upload.'];
    }
    // return path that will work from web root
    return '/public/uploads/' . $folder . '/' . $filename;
}

// little colour from a name (for avatar bubbles)
function color_from_name($name) {
    $hash = crc32($name);
    $hue = $hash % 360;
    return "hsl($hue, 55%, 60%)";
}

// short date format
function nice_date($ts) {
    return date('M j, Y g:i a', strtotime($ts));
}
