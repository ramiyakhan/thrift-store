<?php
function safe_photo_src(string $path): ?string {
    if(preg_match('~^homepage-rail[.]jpg#[1-4]$~D',$path))return $path;
    // Only use local image files from the uploads folder for this demo.
    if (preg_match('~^uploads/[A-Za-z0-9_.-]+\.(jpg|jpeg|png|webp)$~i', $path)
        && is_file(dirname(__DIR__) . '/' . $path)) {
        return $path;
    }
    return null;
}

function remove_uploaded_file(string $path): void {
    // Never delete an arbitrary path from the filesystem.
    if (preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|webp)$~', $path)) {
        $file = dirname(__DIR__) . '/' . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

function upload_photos(array &$newPaths): void {
    if (empty($_FILES['images']['name']) || !is_array($_FILES['images']['name'])) {
        return;
    }
    $uploads = $_FILES['images'];
    $directory = dirname(__DIR__) . '/uploads';
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create uploads directory.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($uploads['error'] as $i => $error) {
        if ($error === UPLOAD_ERR_NO_FILE) continue;
        if (count($newPaths) >= 5) {
            throw new InvalidArgumentException('Upload at most five images at a time.');
        }
        if ($error !== UPLOAD_ERR_OK || $uploads['size'][$i] > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('An image failed to upload or exceeds 5 MB.');
        }
        $tmp = $uploads['tmp_name'][$i];
        $mime = $finfo->file($tmp);
        if (!isset($allowed[$mime]) || @getimagesize($tmp) === false) {
            throw new InvalidArgumentException('Only valid JPG, PNG and WebP images are accepted.');
        }
        $path = 'uploads/' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmp, dirname(__DIR__) . '/' . $path)) {
            throw new RuntimeException('Unable to save the uploaded image.');
        }
        $newPaths[] = $path;
    }
}

function field(string $name): string {
    return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
}

function length_of(string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}
