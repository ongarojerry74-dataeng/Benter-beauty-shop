<?php
require_once __DIR__ . '/mail.php';

function avatar_url(?string $file): ?string { return $file ? url('uploads/avatars/' . $file) : null; }
function valid_name(string $n): bool { return (bool) preg_match("/^[\p{L}][\p{L} .'-]{1,98}$/u", $n); }
function strong_password(string $p): bool { return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p); }

/** Resizes to a 400x400 JPEG (also strips metadata). Returns [bool ok, string filenameOrError] */
function save_avatar(array $f, int $uid): array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [false, 'Choose a photo first.'];
    if ($f['error'] !== UPLOAD_ERR_OK) return [false, 'Upload failed. Try a smaller image.'];
    if ($f['size'] > 2 * 1024 * 1024) return [false, 'Photo must be 2 MB or smaller.'];
    if (!is_uploaded_file($f['tmp_name'])) return [false, 'Invalid upload.'];
    $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return [false, 'Use a JPG, PNG or WebP image.'];
    if (!function_exists('imagecreatefromstring')) return [false, 'Enable the "gd" extension in php.ini to upload photos.'];

    $img = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
    if (!$img) return [false, 'That file is not a valid image.'];
    $w = imagesx($img); $h = imagesy($img); $s = min($w, $h);
    $dst = imagecreatetruecolor(400, 400);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $img, 0, 0, intdiv($w - $s, 2), intdiv($h - $s, 2), 400, 400, $s, $s);

    $dir = dirname(__DIR__) . '/uploads/avatars';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = "u{$uid}_" . bin2hex(random_bytes(6)) . '.jpg';
    if (!imagejpeg($dst, "$dir/$name", 85)) return [false, 'Could not save the photo.'];
    return [true, $name];
}

function delete_avatar_file(?string $f): void {
    if ($f && preg_match('/^u\d+_[a-f0-9]+\.jpg$/', $f)) @unlink(dirname(__DIR__) . '/uploads/avatars/' . $f);
}

function password_changed_email(string $email, string $name): void {
    send_mail($email, $name, 'Your password was changed',
        '<p>Hi ' . htmlspecialchars($name) . ',</p>
         <p>Your Benter Beauty Shop password was successfully changed on <b>' . date('j M Y, g:i A') . '</b>.</p>
         <p>If this was you, no further action is needed.</p>
         <p style="color:#b91c1c"><b>If you did not do this</b>, reset your password immediately using “Forgot password” on the login page and contact the shop.</p>');
}