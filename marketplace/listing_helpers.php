<?php
// Shared functions for the local demonstration listing module.
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/DBconnect.php';
$conn->set_charset('utf8mb4');

const DEMO_SELLER_ID = 1; // Replace with the authenticated seller ID when login is implemented.

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function local_demo(): bool {
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
}

function csrf_token(): string {
    if (empty($_SESSION['listing_csrf'])) {
        $_SESSION['listing_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['listing_csrf'];
}

function check_csrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        throw new InvalidArgumentException('Your form expired. Please reload and try again.');
    }
}

// Run a prepared query. All values are bound instead of inserted into SQL strings.
function db(mysqli $conn, string $sql, string $types = '', ...$values): mysqli_stmt {
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$values);
    }
    $stmt->execute();
    return $stmt;
}

function categories(mysqli $conn): array {
    $rows = $conn->query('SELECT * FROM category ORDER BY category_id')->fetch_all(MYSQLI_ASSOC);
    $result = [];
    foreach ($rows as $row) {
        $result[(int)$row['category_id']] = $row['category_name'] ?? ('Category ' . $row['category_id']);
    }
    return $result;
}

function product_photos(mysqli $conn, int $id): array {
    $rows = db($conn, 'SELECT images FROM image_url WHERE product_id = ? ORDER BY images', 'i', $id)
            ->get_result()->fetch_all(MYSQLI_ASSOC);
    return array_column($rows, 'images');
}

function product_for_edit(mysqli $conn, int $id): ?array {
    $row = db($conn,
        'SELECT p.*, f.product_id AS sale_id, f.price,
                e.product_id AS exchange_id, e.desired_item
         FROM product p
         LEFT JOIN forsale f ON p.product_id = f.product_id
         LEFT JOIN forexchange e ON p.product_id = e.product_id
         WHERE p.product_id = ? AND p.user_id_seller = ?',
        'ii', $id, DEMO_SELLER_ID)->get_result()->fetch_assoc();
    return $row ?: null;
}

function owned_product_lock(mysqli $conn, int $id): void {
    $row = db($conn,
        'SELECT product_id FROM product WHERE product_id = ? AND user_id_seller = ? FOR UPDATE',
        'ii', $id, DEMO_SELLER_ID)->get_result()->fetch_assoc();
    if (!$row) {
        throw new InvalidArgumentException('This listing does not exist or does not belong to the demo seller.');
    }
}

function safe_photo_src(string $path): ?string {
    // Only use local image files from the uploads folder for this demo.
    if (preg_match('~^uploads/[A-Za-z0-9_.-]+\.(jpg|jpeg|png|webp)$~i', $path)
        && is_file(__DIR__ . '/' . $path)) {
        return $path;
    }
    return null;
}

function remove_uploaded_file(string $path): void {
    // Never delete an arbitrary path from the filesystem.
    if (preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|webp)$~', $path)) {
        $file = __DIR__ . '/' . $path;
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
    $directory = __DIR__ . '/uploads';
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
        if (!move_uploaded_file($tmp, __DIR__ . '/' . $path)) {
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
