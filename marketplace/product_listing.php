<?php
require_once __DIR__ . '/listing_helpers.php';

$sql = "SELECT p.*, f.product_id AS sale_id, f.price,
               e.product_id AS exchange_id, e.desired_item
        FROM product p
        LEFT JOIN forsale f ON p.product_id = f.product_id
        LEFT JOIN forexchange e ON p.product_id = e.product_id
        ORDER BY p.product_id DESC";

$products = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
$categoryNames = categories($conn);
$demo = local_demo();
$message = $_SESSION['listing_message'] ?? '';
unset($_SESSION['listing_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product Listings | Thrift Store</title>
    <link rel="stylesheet" href="listing_style.css">
</head>
<body>
<main>
    <nav><a href="index.php">Home</a><?php if ($demo): ?><a class="button" href="manage_product.php">Add Product</a><?php endif; ?></nav>
    <h1>Product Listings</h1>
    <?php if ($demo): ?>
        <p class="note">Local demonstration for seller #<?= DEMO_SELLER_ID ?>. Admin approval is not implemented yet.</p>
    <?php endif; ?>
    <?php if ($message): ?><p class="notice"><?= h($message) ?></p><?php endif; ?>

    <?php if (empty($products)): ?>
        <p>No products available.</p>
    <?php else: ?>
        <section class="products">
        <?php foreach ($products as $product):
            $id = (int)$product['product_id'];
            $photos = product_photos($conn, $id);
            $validPhotos = array_values(array_filter(array_map('safe_photo_src', $photos)));
        ?>
            <article class="product">
                <?php if ($validPhotos): ?>
                    <div class="photos">
                    <?php foreach ($validPhotos as $photo): ?>
                        <a href="<?= h($photo) ?>" target="_blank" rel="noopener">
                            <img src="<?= h($photo) ?>" alt="<?= h($product['title']) ?>" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-photo">No product photo</div>
                <?php endif; ?>
                <div class="details">
                    <h2><?= h($product['title']) ?></h2>
                    <p><?= nl2br(h($product['description'])) ?></p>
                    <?php if ($product['sale_id'] !== null): ?>
                        <p class="price">For Sale — BDT <?= h(number_format((float)$product['price'], 2)) ?></p>
                    <?php endif; ?>
                    <?php if ($product['exchange_id'] !== null): ?>
                        <p><strong>For Exchange:</strong> <?= h($product['desired_item']) ?></p>
                    <?php endif; ?>
                    <?php if ($product['sale_id'] === null && $product['exchange_id'] === null): ?>
                        <p>Other listing type</p>
                    <?php endif; ?>
                    <dl>
                        <dt>Category</dt><dd><?= h($categoryNames[(int)$product['category_id']] ?? $product['category_id']) ?></dd>
                        <dt>Condition</dt><dd><?= h($product['condition']) ?></dd>
                        <dt>Brand</dt><dd><?= h($product['brand'] ?: 'Not specified') ?></dd>
                        <dt>Origin</dt><dd><?= h($product['origin'] ?: 'Not specified') ?></dd>
                        <dt>Size</dt><dd><?= h($product['size'] ?: 'Not specified') ?></dd>
                        <dt>Status</dt><dd><?= h($product['status'] ?? 'Not specified') ?></dd>
                        <dt>Listing date</dt><dd><?= h($product['listing_date']) ?></dd>
                    </dl>
                    <?php if ($demo && (int)$product['user_id_seller'] === DEMO_SELLER_ID): ?>
                        <a class="button secondary" href="manage_product.php?id=<?= $id ?>">Edit / Delete</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
