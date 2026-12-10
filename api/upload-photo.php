<?php
require_once __DIR__ . '/../includes/layout.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid request method'], 405);
}

$memberId = (int)($_POST['member_id'] ?? 0);
$isAdmin  = current_admin() !== null;

if ($memberId <= 0) {
    json_response(['ok' => false, 'error' => 'Invalid member'], 400);
}

$member = db_fetch_one("SELECT id, profile_photo FROM members WHERE id = ?", 'i', [$memberId]);
if (!$member) {
    json_response(['ok' => false, 'error' => 'Member not found'], 404);
}

$action = $_POST['action'] ?? 'upload';

// --- Handle REMOVE ---
if ($action === 'remove') {
    if (!$isAdmin) {
        json_response(['ok' => false, 'error' => 'Only admins can remove photos'], 403);
    }
    if ($member['profile_photo'] && is_file(PROFILES_PATH . '/' . $member['profile_photo'])) {
        @unlink(PROFILES_PATH . '/' . $member['profile_photo']);
    }
    db_exec("UPDATE members SET profile_photo = NULL WHERE id = ?", 'i', [$memberId]);
    json_response(['ok' => true, 'message' => 'Photo removed']);
}

// --- Handle UPLOAD ---
if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    json_response(['ok' => false, 'error' => 'No file uploaded or upload error'], 400);
}

$f = $_FILES['photo'];

// Validate size (2MB)
if ($f['size'] > 2 * 1024 * 1024) {
    json_response(['ok' => false, 'error' => 'File must be 2 MB or smaller'], 400);
}

// Validate MIME type
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $f['tmp_name']);
finfo_close($finfo);

if (!isset($allowed[$mime])) {
    json_response(['ok' => false, 'error' => 'Only JPEG, PNG, and WebP images are allowed'], 400);
}

// NOTE: We REMOVED the is_dir() and mkdir() here.
// InfinityFree blocks folder creation via PHP. 
// The folder /uploads/profiles/ MUST already exist on the server via FTP.

$ext = $allowed[$mime];
$filename = bin2hex(random_bytes(8)) . '.' . $ext;
$dest = PROFILES_PATH . '/' . $filename;

// InfinityFree open_basedir workaround
$tmp_name = $f['tmp_name'];
$is_moved = false;

if (@move_uploaded_file($tmp_name, $dest)) {
    $is_moved = true;
} elseif (@copy($tmp_name, $dest)) {
    @unlink($tmp_name);
    $is_moved = true;
}

if (!$is_moved) {
    json_response(['ok' => false, 'error' => 'Server permissions error. Please ensure /uploads/profiles/ exists and is writable.'], 500);
}

@chmod($dest, 0644);

// Delete old photo
if ($member['profile_photo'] && is_file(PROFILES_PATH . '/' . $member['profile_photo'])) {
    @unlink(PROFILES_PATH . '/' . $member['profile_photo']);
}

// Save to DB
db_exec("UPDATE members SET profile_photo = ? WHERE id = ?", 'si', [$filename, $memberId]);

json_response(['ok' => true, 'message' => 'Photo updated successfully']);