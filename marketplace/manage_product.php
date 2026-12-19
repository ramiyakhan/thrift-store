<?php
require_once __DIR__ . '/listing_helpers.php';

// Temporary local-only seller mode. Do not expose it as a production login.
if (!local_demo()) {
    http_response_code(403);
    exit('The demonstration seller tools are available only on localhost.');
}
$seller = db($conn, 'SELECT user_id FROM seller WHERE user_id = ?', 'i', DEMO_SELLER_ID)
          ->get_result()->fetch_assoc();
if (!$seller) {
    http_response_code(403);
    exit('Demo seller #1 does not exist.');
}

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($id === false) {
    http_response_code(400);
    exit('Invalid product ID.');
}
$categoryNames = categories($conn);
$existing = $id ? product_for_edit($conn, $id) : null;
if ($id && !$existing) {
    http_response_code(404);
    exit('Product not found for demo seller.');
}

$form = [
    'title' => $existing['title'] ?? '',
    'description' => $existing['description'] ?? '',
    'condition' => $existing['condition'] ?? '',
    'brand' => $existing['brand'] ?? '',
    'origin' => $existing['origin'] ?? '',
    'size' => $existing['size'] ?? '',
    'category_id' => $existing['category_id'] ?? '',
    'price' => $existing['price'] ?? '',
    'desired_item' => $existing['desired_item'] ?? ''
];
$sale = isset($existing['sale_id']);
$exchange = isset($existing['exchange_id']);
$photos = $id ? product_photos($conn, $id) : [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPaths = [];
    $removed = [];
    $inTransaction = false;

    try {
        check_csrf();
        $action = field('action');

        if ($action === 'delete') {
            if (!$id) throw new InvalidArgumentException('Select an existing listing first.');
            $conn->begin_transaction();
            $inTransaction = true;
            owned_product_lock($conn, $id);
            $removed = product_photos($conn, $id);

            // Delete dependent records before deleting the main product.
            db($conn, 'DELETE FROM image_url WHERE product_id = ?', 'i', $id);
            db($conn, 'DELETE FROM forsale WHERE product_id = ?', 'i', $id);
            db($conn, 'DELETE FROM forexchange WHERE product_id = ?', 'i', $id);
            db($conn, 'DELETE FROM product WHERE product_id = ? AND user_id_seller = ?', 'ii', $id, DEMO_SELLER_ID);

            $conn->commit();
            $inTransaction = false;
            foreach ($removed as $path) remove_uploaded_file($path);
            $_SESSION['listing_message'] = 'Product deleted successfully.';
            header('Location: product_listing.php');
            exit;
        }
        if ($action !== 'save') throw new InvalidArgumentException('Invalid form action.');

        // Retrieve and validate the submitted values.
        foreach (array_keys($form) as $key) $form[$key] = field($key);
        $sale = isset($_POST['for_sale']);
        $exchange = isset($_POST['for_exchange']);

        if ($form['title'] === '' || $form['condition'] === '') {
            throw new InvalidArgumentException('Title and condition are required.');
        }
        foreach (['title'=>100, 'condition'=>30, 'brand'=>50, 'origin'=>50, 'size'=>20, 'desired_item'=>255] as $key => $limit) {
            if (length_of($form[$key]) > $limit) throw new InvalidArgumentException($key . ' is too long.');
        }
        $category = filter_var($form['category_id'], FILTER_VALIDATE_INT);
        if ($category === false || !array_key_exists($category, $categoryNames)) {
            throw new InvalidArgumentException('Select a valid category.');
        }
        if (!$sale && !$exchange) throw new InvalidArgumentException('Choose For Sale, For Exchange, or both.');
        if ($sale && (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $form['price']) || (float)$form['price'] <= 0)) {
            throw new InvalidArgumentException('Enter a valid positive sale price with up to two decimal places.');
        }
        if ($exchange && $form['desired_item'] === '') {
            throw new InvalidArgumentException('Enter the item you want in exchange.');
        }

        upload_photos($newPaths);
        $conn->begin_transaction();
        $inTransaction = true;
        if ($id) {
            owned_product_lock($conn, $id);
            db($conn, 'UPDATE product SET title=?, description=?, `condition`=?, brand=?, origin=?, size=?, category_id=?
                       WHERE product_id=? AND user_id_seller=?',
               'ssssssiii', $form['title'], $form['description'], $form['condition'], $form['brand'],
               $form['origin'], $form['size'], $category, $id, DEMO_SELLER_ID);
            $productId = $id;
        } else {
            db($conn, "INSERT INTO product (title, description, `condition`, brand, origin, size,
                                             listing_date, status, user_id_seller, category_id, user_id_admin)
                       VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'Available', ?, ?, NULL)",
               'ssssssii', $form['title'], $form['description'], $form['condition'], $form['brand'],
               $form['origin'], $form['size'], DEMO_SELLER_ID, $category);
            $productId = $conn->insert_id;
        }

        // Store subtype attributes in the tables defined by the EER diagram.
        if ($sale) {
            db($conn, 'INSERT INTO forsale (product_id, price) VALUES (?, ?)
                       ON DUPLICATE KEY UPDATE price=VALUES(price)', 'is', $productId, $form['price']);
        } else {
            db($conn, 'DELETE FROM forsale WHERE product_id=?', 'i', $productId);
        }
        if ($exchange) {
            db($conn, 'INSERT INTO forexchange (product_id, desired_item) VALUES (?, ?)
                       ON DUPLICATE KEY UPDATE desired_item=VALUES(desired_item)', 'is', $productId, $form['desired_item']);
        } else {
            db($conn, 'DELETE FROM forexchange WHERE product_id=?', 'i', $productId);
        }

        // Remove only images attached to this product, then add the new pictures.
        $requestedRemovals = $_POST['remove_images'] ?? [];
        if (is_array($requestedRemovals)) {
            foreach (product_photos($conn, $productId) as $path) {
                if (in_array($path, $requestedRemovals, true)) {
                    db($conn, 'DELETE FROM image_url WHERE product_id=? AND images=?', 'is', $productId, $path);
                    $removed[] = $path;
                }
            }
        }
        foreach ($newPaths as $path) {
            db($conn, 'INSERT INTO image_url (product_id, images) VALUES (?, ?)', 'is', $productId, $path);
        }
        $conn->commit();
        $inTransaction = false;
        foreach ($removed as $path) remove_uploaded_file($path);
        $_SESSION['listing_message'] = $id ? 'Product updated successfully.' : 'Product listed successfully.';
        header('Location: product_listing.php');
        exit;

    } catch (Throwable $exception) {
        if ($inTransaction) $conn->rollback();
        foreach ($newPaths as $path) remove_uploaded_file($path);
        if ($exception instanceof InvalidArgumentException) {
            $error = $exception->getMessage();
        } else {
            error_log($exception->getMessage());
            $error = 'Could not save this listing. Check the XAMPP/PHP error log, or whether other records reference this product.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $id ? 'Edit Product' : 'Add Product' ?> | Thrift Store</title>
    <link rel="stylesheet" href="listing_style.css">
</head>
<body>
<main class="editor">
    <nav><a href="product_listing.php">Back to Listings</a></nav>
    <h1><?= $id ? 'Edit Product' : 'Add Product' ?></h1>
    <p class="note">Local demonstration — seller #<?= DEMO_SELLER_ID ?></p>
    <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>

    <form method="post" action="manage_product.php<?= $id ? '?id=' . $id : '' ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <label>Title <input type="text" name="title" maxlength="100" required value="<?= h($form['title']) ?>"></label>
        <label>Description and measurements
            <textarea name="description" rows="4" placeholder="Describe the item and add any measurements."><?= h($form['description']) ?></textarea>
        </label>
        <label>Condition <input type="text" name="condition" maxlength="30" required placeholder="e.g. Good" value="<?= h($form['condition']) ?>"></label>
        <div class="fields">
            <label>Brand <input type="text" name="brand" maxlength="50" value="<?= h($form['brand']) ?>"></label>
            <label>Origin <input type="text" name="origin" maxlength="50" value="<?= h($form['origin']) ?>"></label>
            <label>Size <input type="text" name="size" maxlength="20" placeholder="e.g. M" value="<?= h($form['size']) ?>"></label>
        </div>
        <label>Category
            <select name="category_id" required>
                <option value="">Choose a category</option>
                <?php foreach ($categoryNames as $key => $name): ?>
                    <option value="<?= $key ?>" <?= (string)$key === (string)$form['category_id'] ? 'selected' : '' ?>><?= h($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <fieldset>
            <legend>Listing type</legend>
            <label class="check"><input type="checkbox" name="for_sale" <?= $sale ? 'checked' : '' ?>> For Sale</label>
            <label>Price (BDT, if for sale)
                <input type="number" name="price" min="0.01" max="99999999.99" step="0.01" value="<?= h($form['price']) ?>">
            </label>
            <label class="check"><input type="checkbox" name="for_exchange" <?= $exchange ? 'checked' : '' ?>> For Exchange</label>
            <label>Desired item (if for exchange)
                <input type="text" name="desired_item" maxlength="255" value="<?= h($form['desired_item']) ?>">
            </label>
            <p class="note">You may select both options, as permitted by the overlapping product subtypes in the EER diagram.</p>
        </fieldset>

        <?php if ($photos): ?>
            <fieldset>
                <legend>Existing images</legend>
                <?php foreach ($photos as $path): ?>
                    <label class="check photo-remove">
                        <?php if ($src = safe_photo_src($path)): ?><img src="<?= h($src) ?>" alt="Product image"><?php endif; ?>
                        <input type="checkbox" name="remove_images[]" value="<?= h($path) ?>"> Remove <?= h(basename($path)) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endif; ?>
        <label>Add photos (JPG, PNG, WebP; up to five at a time)
            <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
        </label>
        <p class="note">5 MB per image, subject to XAMPP's PHP upload limits.</p>
        <button type="submit"><?= $id ? 'Save Changes' : 'Publish Demo Listing' ?></button>
    </form>

    <?php if ($id): ?>
        <form method="post" action="manage_product.php?id=<?= $id ?>" class="delete-form"
              onsubmit="return confirm('Delete this product and its sale, exchange and image records?');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="danger">Delete Product</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
