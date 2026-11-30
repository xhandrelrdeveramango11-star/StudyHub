<?php
// Safe image uploads for profile pictures and post images.
// The browser already shrinks big photos (assets/js/image-preview.js). This is the server-side check.

function upload_error_text(int $code): string {
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return 'The image is too large for the server. Pick a smaller photo.';
    }
    return 'The upload failed. Please try again.';
}
function upload_present(?array $f): bool {
    return $f && isset($f['error']) && !is_array($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE;
}

// Returns [relative_path_or_null, error_or_null]. $kind is 'avatar' or 'post'.
function save_image(array $f, string $kind): array {
    if (!isset($f['error']) || is_array($f['error'])) return [null, 'Invalid upload.'];
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, upload_error_text($f['error'])];
    if ($f['size'] > SERVER_MAX_IMAGE_BYTES) return [null, 'The image is still larger than ' . (SERVER_MAX_IMAGE_BYTES / 1048576) . ' MB. Pick a smaller photo.'];
    if (!is_uploaded_file($f['tmp_name'])) return [null, 'Invalid upload.'];

    // Check the REAL file type (not the filename).
    $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
    $info = @getimagesize($f['tmp_name']);
    if ($info === false) return [null, 'That file is not a valid image.'];
    if ($mime === '' || $mime === false) $mime = $info['mime'];
    if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || $info['mime'] !== $mime) return [null, 'Only JPG, PNG and WebP images are allowed.'];

    [$w, $h] = $info;
    if ($w < 1 || $h < 1 || $w * $h > 25000000) return [null, 'The image dimensions are too large. Use a smaller photo.'];

    $dir_rel = $kind === 'avatar' ? UPLOAD_DIR_AVATARS : UPLOAD_DIR_POSTS;
    $max_px  = $kind === 'avatar' ? AVATAR_MAX_PX : POST_IMAGE_MAX_PX;
    $dir_abs = ROOT_PATH . '/' . $dir_rel;
    if (!is_dir($dir_abs) && !@mkdir($dir_abs, 0755, true)) return [null, 'Server folder for uploads is missing.'];

    $name = bin2hex(random_bytes(16));            // random name; the original name is never used
    $loaders = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    $loader = $loaders[$mime];

    // Preferred: re-encode with GD (resizes, strips hidden data, always saves a clean JPEG).
    if (extension_loaded('gd') && function_exists($loader) && function_exists('imagejpeg')) {
        $src = @$loader($f['tmp_name']);
        if ($src) {
            $scale = min(1, $max_px / max($w, $h));
            $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // white behind transparent PNGs
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $ok = imagejpeg($dst, $dir_abs . $name . '.jpg', 88);
            imagedestroy($src); imagedestroy($dst);
            if ($ok) return [$dir_rel . $name . '.jpg', null];
        }
    }
    // Fallback (GD missing): store the validated file with a safe extension.
    $ext = ALLOWED_IMAGE_TYPES[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir_abs . $name . '.' . $ext)) return [null, 'Could not save the image.'];
    return [$dir_rel . $name . '.' . $ext, null];
}

function delete_image(?string $rel): void {
    if (!$rel || strpos($rel, 'uploads/') !== 0 || strpos($rel, '..') !== false) return;
    $abs = ROOT_PATH . '/' . $rel;
    if (is_file($abs)) @unlink($abs);
}
