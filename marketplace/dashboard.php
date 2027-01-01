<?php
require_once __DIR__ . '/DBconnect.php';
require_once __DIR__ . '/dashboard_auth.php';

if (!dashboard_is_local_request()) {
    http_response_code(403);
    exit('The dashboard demo is available only on localhost.');
}

$user = dashboard_current_user();
if (!$user) {
    header('Location: dashboard_demo_login.php');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

function dh($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dash_table_exists(mysqli $conn, string $table): bool
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $exists = (int)$stmt->get_result()->fetch_assoc()['total'] > 0;
    $stmt->close();
    return $exists;
}

function dash_columns(mysqli $conn, string $table): array
{
    if (!dash_table_exists($conn, $table)) return [];
    $safe = str_replace('`', '``', $table);
    $result = $conn->query("SHOW COLUMNS FROM `{$safe}`");
    $columns = [];
    while ($row = $result->fetch_assoc()) $columns[] = $row['Field'];
    return $columns;
}

function dash_pick_column(array $columns, array $candidates): ?string
{
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $columns, true)) return $candidate;
    }
    return null;
}

function dash_fk_column(mysqli $conn, string $table, string $referencedTable, string $referencedColumn): ?string
{
    $stmt = $conn->prepare(
        'SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
           AND REFERENCED_TABLE_NAME = ? AND REFERENCED_COLUMN_NAME = ? LIMIT 1'
    );
    $stmt->bind_param('sss', $table, $referencedTable, $referencedColumn);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row['COLUMN_NAME'] ?? null;
}

function dash_count(mysqli $conn, string $sql, string $types = '', ...$values): int
{
    $stmt = $conn->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$values);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();
    return (int)($row[0] ?? 0);
}

function dash_order_config(mysqli $conn): array
{
    $columns = dash_columns($conn, 'order');
    if (!$columns) return ['available' => false];

    $id = dash_pick_column($columns, ['order_id', 'id']);
    $date = dash_pick_column($columns, ['order_date', 'created_at', 'created_date', 'date']);
    $total = dash_pick_column($columns, ['total_amount', 'total', 'amount', 'order_total']);
    $status = dash_pick_column($columns, ['order_status', 'status', 'current_status']);
    $address = dash_pick_column($columns, ['shipping_address', 'delivery_address', 'address']);
    $buyer = dash_fk_column($conn, 'order', 'user', 'user_id');
    if (!$buyer) $buyer = dash_pick_column($columns, ['user_id', 'buyer_id', 'user_id_buyer', 'buyer_user_id']);

    return [
        'available' => true,
        'columns' => $columns,
        'id' => $id,
        'date' => $date,
        'total' => $total,
        'status' => $status,
        'address' => $address,
        'buyer' => $buyer,
    ];
}

function dash_order_select(array $config, string $alias = 'o'): string
{
    $fields = [];
    foreach (['id' => 'order_id', 'date' => 'order_date', 'total' => 'total_amount', 'status' => 'order_status', 'address' => 'shipping_address'] as $key => $output) {
        if (!empty($config[$key])) {
            $column = str_replace('`', '``', $config[$key]);
            $fields[] = "{$alias}.`{$column}` AS `{$output}`";
        } else {
            $fields[] = "NULL AS `{$output}`";
        }
    }
    return implode(', ', $fields);
}

function dash_fetch_buyer_orders(mysqli $conn, array $config, int $userId): array
{
    if (empty($config['available']) || empty($config['buyer']) || empty($config['id'])) return [];
    $buyer = str_replace('`', '``', $config['buyer']);
    $id = str_replace('`', '``', $config['id']);
    $sort = !empty($config['date']) ? 'o.`' . str_replace('`', '``', $config['date']) . '` DESC' : "o.`{$id}` DESC";
    $sql = 'SELECT ' . dash_order_select($config) . " FROM `order` o WHERE o.`{$buyer}` = ? ORDER BY {$sort} LIMIT 30";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function dash_fetch_all_orders(mysqli $conn, array $config): array
{
    if (empty($config['available']) || empty($config['id'])) return [];
    $id = str_replace('`', '``', $config['id']);
    $sort = !empty($config['date']) ? 'o.`' . str_replace('`', '``', $config['date']) . '` DESC' : "o.`{$id}` DESC";
    return $conn->query('SELECT ' . dash_order_select($config) . " FROM `order` o ORDER BY {$sort} LIMIT 30")->fetch_all(MYSQLI_ASSOC);
}

function dash_fetch_seller_orders(mysqli $conn, array $config, int $sellerId): array
{
    if (empty($config['available']) || empty($config['id']) || !dash_table_exists($conn, 'includes')) return [];
    $includeColumns = dash_columns($conn, 'includes');
    $includeOrder = dash_fk_column($conn, 'includes', 'order', $config['id'])
        ?: dash_pick_column($includeColumns, ['order_id', 'order_order_id']);
    $includeProduct = dash_fk_column($conn, 'includes', 'product', 'product_id')
        ?: dash_pick_column($includeColumns, ['product_id', 'product_product_id']);
    if (!$includeOrder || !$includeProduct || !in_array('user_id_seller', dash_columns($conn, 'product'), true)) return [];

    $io = str_replace('`', '``', $includeOrder);
    $ip = str_replace('`', '``', $includeProduct);
    $orderId = str_replace('`', '``', $config['id']);
    $sort = !empty($config['date']) ? 'o.`' . str_replace('`', '``', $config['date']) . '` DESC' : "o.`{$orderId}` DESC";
    // Build a GROUP BY only from columns that exist in this database version.
    $group = ['o.`' . $orderId . '`'];
    foreach (['date', 'total', 'status', 'address'] as $key) {
        if (!empty($config[$key])) $group[] = 'o.`' . str_replace('`', '``', $config[$key]) . '`';
    }
    $sql = 'SELECT ' . dash_order_select($config) . ', GROUP_CONCAT(DISTINCT p.title ORDER BY p.title SEPARATOR ", ") AS product_titles
            FROM `order` o
            INNER JOIN `includes` i ON i.`' . $io . '` = o.`' . $orderId . '`
            INNER JOIN product p ON p.product_id = i.`' . $ip . '` 
            WHERE p.user_id_seller = ?
            GROUP BY ' . implode(', ', $group) . '
            ORDER BY ' . $sort . ' LIMIT 30';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $sellerId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function dash_is_pending(array $order): bool
{
    return stripos((string)($order['order_status'] ?? ''), 'pending') !== false;
}

function dash_image_path(?string $path): ?string
{
    if (!$path || !preg_match('~^uploads/[A-Za-z0-9_.-]+\.(jpg|jpeg|png|webp)$~i', $path)) return null;
    return is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path)) ? $path : null;
}

function dash_money($amount): string
{
    return $amount === null || $amount === '' ? '—' : 'BDT ' . number_format((float)$amount, 0);
}

$role = $user['role'];
$userId = (int)$user['user_id'];
$userName = $user['name'];
$ordersConfig = dash_order_config($conn);
$pendingOrders = [];
$orderHistory = [];
$sellerListings = [];
$adminPendingProducts = [];
$adminRecentOrders = [];
$stats = ['primary' => 0, 'secondary' => 0, 'tertiary' => 0];
$messages = [];

try {
    if ($role === 'buyer') {
        $buyerOrders = dash_fetch_buyer_orders($conn, $ordersConfig, $userId);
        foreach ($buyerOrders as $order) {
            if (dash_is_pending($order)) $pendingOrders[] = $order;
            else $orderHistory[] = $order;
        }
        $stats['primary'] = count($pendingOrders);
        $stats['secondary'] = count($orderHistory);
        $stats['tertiary'] = count($buyerOrders);
        if (empty($ordersConfig['buyer'])) $messages[] = 'The order table does not expose a buyer-to-user column yet, so purchase history cannot be linked to this demo buyer. The dashboard layout is ready; your team can confirm the order relationship from the database schema.';
    } elseif ($role === 'seller') {
        $sellerOrders = dash_fetch_seller_orders($conn, $ordersConfig, $userId);
        foreach ($sellerOrders as $order) {
            if (dash_is_pending($order)) $pendingOrders[] = $order;
            else $orderHistory[] = $order;
        }
        $productSql = "SELECT p.product_id, p.title, p.status, p.approval_status, p.listing_date, p.size,
                              c.category_name, f.price,
                              (SELECT iu.images FROM image_url iu WHERE iu.product_id = p.product_id ORDER BY iu.images LIMIT 1) AS image_path
                       FROM product p
                       LEFT JOIN category c ON c.category_id = p.category_id
                       LEFT JOIN forsale f ON f.product_id = p.product_id
                       WHERE p.user_id_seller = ?
                       ORDER BY p.listing_date DESC, p.product_id DESC LIMIT 30";
        $stmt = $conn->prepare($productSql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $sellerListings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $stats['primary'] = count($pendingOrders);
        $stats['secondary'] = count($orderHistory);
        $stats['tertiary'] = count($sellerListings);
        if (empty($sellerOrders) && !dash_table_exists($conn, 'includes')) $messages[] = 'The includes table was not found, so seller order details cannot yet be joined to products.';
    } else {
        $adminRecentOrders = dash_fetch_all_orders($conn, $ordersConfig);
        foreach ($adminRecentOrders as $order) if (dash_is_pending($order)) $pendingOrders[] = $order;
        $productColumns = dash_columns($conn, 'product');
        if (in_array('approval_status', $productColumns, true)) {
            $adminPendingProducts = $conn->query("SELECT p.product_id, p.title, p.status, p.approval_status, p.listing_date, u.name AS seller_name
                                                   FROM product p LEFT JOIN `user` u ON u.user_id = p.user_id_seller
                                                   WHERE LOWER(COALESCE(p.approval_status, '')) LIKE '%pending%'
                                                      OR LOWER(COALESCE(p.status, '')) LIKE '%pending%'
                                                   ORDER BY p.listing_date DESC, p.product_id DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
        } else {
            $adminPendingProducts = $conn->query("SELECT p.product_id, p.title, p.status, p.listing_date, u.name AS seller_name
                                                   FROM product p LEFT JOIN `user` u ON u.user_id = p.user_id_seller
                                                   WHERE LOWER(COALESCE(p.status, '')) LIKE '%pending%'
                                                   ORDER BY p.listing_date DESC, p.product_id DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
        }
        $stats['primary'] = count($adminPendingProducts);
        $stats['secondary'] = count($pendingOrders);
        $stats['tertiary'] = dash_count($conn, 'SELECT COUNT(*) FROM `user`');
    }
} catch (Throwable $exception) {
    error_log('Thrift Store dashboard data: ' . $exception->getMessage());
    $messages[] = 'Some dashboard information could not be loaded because the current database relationships need to be checked. The page itself loaded safely; please share the error log or table structure so we can adjust the query.';
}

function render_order_table(array $orders, string $emptyText): void
{
    if (!$orders) {
        echo '<div class="empty-state"><span class="empty-state-mark">—</span><p>' . dh($emptyText) . '</p></div>';
        return;
    }
    echo '<div class="table-wrap"><table><thead><tr><th>Order</th><th>Date</th><th>Products</th><th>Total</th><th>Status</th><th>Delivery address</th></tr></thead><tbody>';
    foreach ($orders as $order) {
        $status = (string)($order['order_status'] ?? 'Not specified');
        echo '<tr>';
        echo '<td>#' . dh($order['order_id'] ?? '—') . '</td>';
        echo '<td>' . dh($order['order_date'] ?? '—') . '</td>';
        echo '<td>' . dh($order['product_titles'] ?? 'Order details') . '</td>';
        echo '<td>' . dh(dash_money($order['total_amount'] ?? null)) . '</td>';
        echo '<td><span class="status-pill ' . (stripos($status, 'pending') !== false ? 'status-pending' : 'status-neutral') . '">' . dh($status) . '</span></td>';
        echo '<td>' . dh($order['shipping_address'] ?? '—') . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

function render_seller_listings(array $products): void
{
    if (!$products) {
        echo '<div class="empty-state"><span class="empty-state-mark">＋</span><p>You have not listed any products yet.</p><a class="inline-link" href="manage_product.php">Create your first listing →</a></div>';
        return;
    }
    echo '<div class="listing-grid">';
    foreach ($products as $product) {
        $image = dash_image_path($product['image_path'] ?? null);
        $status = (string)($product['approval_status'] ?? $product['status'] ?? 'Not specified');
        echo '<article class="listing-card">';
        if ($image) echo '<img src="' . dh($image) . '" alt="' . dh($product['title']) . '" loading="lazy">';
        else echo '<div class="listing-placeholder">THRIFT.</div>';
        echo '<div class="listing-card-body"><div class="listing-card-top"><span>' . dh($product['category_name'] ?? 'Pre-loved') . '</span><span class="status-pill ' . (stripos($status, 'accepted') !== false ? 'status-good' : (stripos($status, 'pending') !== false ? 'status-pending' : 'status-neutral')) . '">' . dh($status) . '</span></div>';
        echo '<h3>' . dh($product['title']) . '</h3><p>' . dh($product['size'] ?? 'Size not specified') . ' · ' . dh(dash_money($product['price'] ?? null)) . '</p>';
        echo '<a class="inline-link" href="manage_product.php?id=' . (int)$product['product_id'] . '">Manage listing →</a></div></article>';
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= ucfirst(dh($role)) ?> Dashboard | Thrift Store</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="dashboard-page">
<div class="dashboard-layout">
    <aside class="dashboard-sidebar">
        <a class="dash-brand" href="homepage.php">thrift<span>.</span><small>PRE-LOVED, RE-LOVED</small></a>
        <div class="sidebar-label">WORKSPACE</div>
        <nav class="sidebar-nav">
            <a class="active" href="dashboard.php"><span>▦</span> Overview</a>
            <?php if ($role === 'seller'): ?>
                <a href="#seller-listings"><span>◇</span> My listings</a>
                <a href="manage_product.php"><span>＋</span> Add a product</a>
                <a href="#seller-orders"><span>▤</span> Orders</a>
            <?php elseif ($role === 'buyer'): ?>
                <a href="#buyer-pending"><span>◷</span> Pending orders</a>
                <a href="#buyer-history"><span>▤</span> Buying history</a>
                <a href="product_listing.php"><span>⌕</span> Shop listings</a>
            <?php else: ?>
                <a href="#admin-approvals"><span>✓</span> Product approvals</a>
                <a href="#admin-orders"><span>▤</span> Orders</a>
                <a href="approval.php"><span>◇</span> Review products</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="demo-user-chip"><span class="avatar"><?= dh(strtoupper(substr($userName, 0, 1))) ?></span><div><strong><?= dh($userName) ?></strong><small><?= ucfirst(dh($role)) ?> · Demo</small></div></div>
            <a class="logout-link" href="dashboard_demo_logout.php">↗ Exit demo dashboard</a>
            <a class="back-home-link" href="homepage.php">← Back to storefront</a>
        </div>
    </aside>

    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div><span class="topbar-kicker">THRIFT STORE / <?= strtoupper(dh($role)) ?></span><h1>Good day, <?= dh($userName) ?>.</h1><p>Here's what's happening with your account today.</p></div>
            <span class="demo-mode-label">LOCAL DEMO MODE</span>
        </header>

        <?php foreach ($messages as $message): ?>
            <div class="dash-info" role="status"><?= dh($message) ?></div>
        <?php endforeach; ?>

        <?php if ($role === 'buyer'): ?>
            <section class="stat-grid">
                <article class="stat-card"><span>AWAITING UPDATES</span><strong><?= (int)$stats['primary'] ?></strong><small>Pending orders</small></article>
                <article class="stat-card"><span>COMPLETED / OTHER</span><strong><?= (int)$stats['secondary'] ?></strong><small>Purchase history</small></article>
                <article class="stat-card stat-card--dark"><span>ALL ORDERS</span><strong><?= (int)$stats['tertiary'] ?></strong><small>Your order records</small></article>
            </section>
            <section class="dashboard-panel" id="buyer-pending"><div class="panel-heading"><div><span class="panel-kicker">01 / NEED YOUR ATTENTION</span><h2>Pending orders</h2></div><span class="panel-count"><?= count($pendingOrders) ?> orders</span></div><?php render_order_table($pendingOrders, 'You have no pending orders at the moment.'); ?></section>
            <section class="dashboard-panel" id="buyer-history"><div class="panel-heading"><div><span class="panel-kicker">02 / YOUR PURCHASES</span><h2>Buying history</h2></div></div><?php render_order_table($orderHistory, 'Your completed or previous orders will appear here.'); ?></section>

        <?php elseif ($role === 'seller'): ?>
            <section class="stat-grid">
                <article class="stat-card"><span>NEW ACTIVITY</span><strong><?= (int)$stats['primary'] ?></strong><small>Pending orders</small></article>
                <article class="stat-card"><span>PAST SALES</span><strong><?= (int)$stats['secondary'] ?></strong><small>Selling history</small></article>
                <article class="stat-card stat-card--dark"><span>YOUR CATALOGUE</span><strong><?= (int)$stats['tertiary'] ?></strong><small>Currently listed products</small></article>
            </section>
            <section class="dashboard-panel" id="seller-orders"><div class="panel-heading"><div><span class="panel-kicker">01 / ORDERS FOR YOUR ITEMS</span><h2>Pending orders</h2></div><span class="panel-count"><?= count($pendingOrders) ?> orders</span></div><?php render_order_table($pendingOrders, 'No pending orders have been placed for your products.'); ?></section>
            <section class="dashboard-panel"><div class="panel-heading"><div><span class="panel-kicker">02 / COMPLETED ACTIVITY</span><h2>Selling history</h2></div></div><?php render_order_table($orderHistory, 'Your completed sales will appear here.'); ?></section>
            <section class="dashboard-panel" id="seller-listings"><div class="panel-heading"><div><span class="panel-kicker">03 / YOUR COLLECTION</span><h2>Currently listed products</h2></div><a class="panel-action" href="manage_product.php">＋ Add product</a></div><?php render_seller_listings($sellerListings); ?></section>

        <?php else: ?>
            <section class="stat-grid">
                <article class="stat-card"><span>REVIEW QUEUE</span><strong><?= (int)$stats['primary'] ?></strong><small>Pending product approvals</small></article>
                <article class="stat-card"><span>ORDER ACTIVITY</span><strong><?= (int)$stats['secondary'] ?></strong><small>Pending orders</small></article>
                <article class="stat-card stat-card--dark"><span>COMMUNITY</span><strong><?= (int)$stats['tertiary'] ?></strong><small>Registered users</small></article>
            </section>
            <section class="dashboard-panel" id="admin-approvals"><div class="panel-heading"><div><span class="panel-kicker">01 / MODERATION</span><h2>Pending product approvals</h2></div><a class="panel-action" href="approval.php">Open approval page →</a></div>
                <?php if (!$adminPendingProducts): ?><div class="empty-state"><span class="empty-state-mark">✓</span><p>There are no products waiting for approval.</p></div>
                <?php else: ?><div class="table-wrap"><table><thead><tr><th>Product</th><th>Seller</th><th>Listing date</th><th>Product status</th><th>Approval</th></tr></thead><tbody><?php foreach ($adminPendingProducts as $product): ?><tr><td><?= dh($product['title']) ?> <small>#<?= (int)$product['product_id'] ?></small></td><td><?= dh($product['seller_name'] ?? '—') ?></td><td><?= dh($product['listing_date'] ?? '—') ?></td><td><?= dh($product['status'] ?? '—') ?></td><td><span class="status-pill status-pending"><?= dh($product['approval_status'] ?? 'Pending') ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
            </section>
            <section class="dashboard-panel" id="admin-orders"><div class="panel-heading"><div><span class="panel-kicker">02 / PLATFORM ACTIVITY</span><h2>Recent orders</h2></div></div><?php render_order_table($adminRecentOrders, 'Order records will appear here when customers place orders.'); ?></section>
        <?php endif; ?>

        <footer class="dashboard-footer">THRIFT. · PRE-LOVED, RE-LOVED <span>This is a local demonstration dashboard. Production login will be connected by your teammate.</span></footer>
    </main>
</div>
</body>
</html>
