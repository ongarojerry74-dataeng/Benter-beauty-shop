<?php
require_once __DIR__ . '/mail.php';

function avatar_url(?string $file): ?string { return $file ? url('uploads/avatars/' . $file) : null; }
function valid_name(string $n): bool { return (bool) preg_match("/^[\p{L}][\p{L} .'-]{1,98}$/u", $n); }
function strong_password(string $p): bool { return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p); }

/** Resizes to a 400x400 JPEG (also strips metadata). Returns [bool ok, string filenameOrError] */
function save_avatar(array $f, int $uid): array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [false, 'Choose a photo first.'];
    if ($f['error'] !== UPLOAD_ERR_OK) return [false, 'Upload failed. Try a smaller image.'];
    if (($f['size'] ?? 0) > 2 * 1024 * 1024) return [false, 'Photo must be 2 MB or smaller.'];
    $tmp = (string) ($f['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) return [false, 'Invalid upload.'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) return [false, 'Could not inspect the photo.'];
    $mime = finfo_file($finfo, $tmp);
    finfo_close($finfo);
    if ($mime === false) return [false, 'Could not inspect the photo.'];
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return [false, 'Use a JPG, PNG or WebP image.'];
    if (!function_exists('imagecreatefromstring')) return [false, 'Enable the "gd" extension in php.ini to upload photos.'];

    $contents = file_get_contents($tmp);
    if ($contents === false) return [false, 'Could not read the photo.'];
    $img = @imagecreatefromstring($contents);
    if (!$img) return [false, 'That file is not a valid image.'];
    $w = imagesx($img); $h = imagesy($img); $s = min($w, $h);
    if ($w < 1 || $h < 1) {
        imagedestroy($img);
        return [false, 'That file is not a valid image.'];
    }
    $dst = imagecreatetruecolor(400, 400);
    if (!$dst) {
        imagedestroy($img);
        return [false, 'Could not process the photo.'];
    }
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    $resampled = imagecopyresampled($dst, $img, 0, 0, intdiv($w - $s, 2), intdiv($h - $s, 2), 400, 400, $s, $s);
    imagedestroy($img);
    if (!$resampled) {
        imagedestroy($dst);
        return [false, 'Could not process the photo.'];
    }

    $dir = dirname(__DIR__) . '/uploads/avatars';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        imagedestroy($dst);
        return [false, 'Could not prepare the photo directory.'];
    }
    $name = "u{$uid}_" . bin2hex(random_bytes(6)) . '.jpg';
    $saved = imagejpeg($dst, "$dir/$name", 85);
    imagedestroy($dst);
    if (!$saved) return [false, 'Could not save the photo.'];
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