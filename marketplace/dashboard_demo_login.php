<?php
require_once __DIR__ . '/DBconnect.php';
require_once __DIR__ . '/dashboard_auth.php';

if (!dashboard_is_local_request()) {
    http_response_code(403);
    exit('The dashboard demo login is available only on localhost.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$roles = [
    'buyer' => ['table' => 'buyer', 'email' => 'demo.buyer@thriftstore.test', 'label' => 'Buyer'],
    'seller' => ['table' => 'seller', 'email' => 'demo.seller@thriftstore.test', 'label' => 'Seller'],
    'admin' => ['table' => 'admin', 'email' => 'demo.admin@thriftstore.test', 'label' => 'Admin'],
];
$error = '';

if (empty($_SESSION['dashboard_demo_csrf'])) {
    $_SESSION['dashboard_demo_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    $postedRole = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';

    if (!hash_equals($_SESSION['dashboard_demo_csrf'], $postedToken)) {
        $error = 'The page expired. Refresh and try again.';
    } elseif (!isset($roles[$postedRole])) {
        $error = 'Please select a valid demonstration role.';
    } else {
        try {
            $config = $roles[$postedRole];
            $sql = "SELECT u.user_id, u.name, u.email
                    FROM `user` u
                    INNER JOIN `{$config['table']}` r ON r.user_id = u.user_id
                    WHERE u.email = ?
                    LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('s', $config['email']);
            $stmt->execute();
            $account = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$account) {
                $error = 'The demo account was not found. Import dashboard_demo_seed.sql into the thriftstore database first.';
            } else {
                session_regenerate_id(true);
                $_SESSION['dashboard_demo_logged_in'] = true;
                $_SESSION['dashboard_demo_user_id'] = (int)$account['user_id'];
                $_SESSION['dashboard_demo_role'] = $postedRole;
                $_SESSION['dashboard_demo_name'] = $account['name'];
                $_SESSION['dashboard_demo_csrf'] = bin2hex(random_bytes(32));
                header('Location: dashboard.php');
                exit;
            }
        } catch (Throwable $exception) {
            error_log('Dashboard demo login: ' . $exception->getMessage());
            $error = 'Unable to load the demo account. Check that the thriftstore database and role tables exist.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Preview | Thrift Store</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="dashboard-login-page">
    <main class="demo-login-shell">
        <a class="dash-brand" href="homepage.php">thrift<span>.</span><small>PRE-LOVED, RE-LOVED</small></a>
        <p class="dash-eyebrow">LOCAL DEVELOPMENT PREVIEW</p>
        <h1>Choose a dashboard</h1>
        <p class="login-intro">Use a temporary demonstration account to preview the Buyer, Seller and Admin dashboards. No password or real login is required.</p>

        <?php if ($error !== ''): ?>
            <div class="dash-alert" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="demo-role-grid">
            <?php foreach ($roles as $role => $config): ?>
                <form method="post" class="demo-role-card">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['dashboard_demo_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="role" value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="role-icon role-icon--<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>">
                        <?= $role === 'buyer' ? 'B' : ($role === 'seller' ? 'S' : 'A') ?>
                    </span>
                    <h2><?= htmlspecialchars($config['label'], ENT_QUOTES, 'UTF-8') ?> dashboard</h2>
                    <p><?= $role === 'buyer' ? 'View pending orders and purchase history.' : ($role === 'seller' ? 'View incoming orders and your product listings.' : 'Review platform activity and pending approvals.') ?></p>
                    <button type="submit" class="dash-button">Continue as <?= htmlspecialchars($config['label'], ENT_QUOTES, 'UTF-8') ?> <span>→</span></button>
                    <small><?= htmlspecialchars($config['email'], ENT_QUOTES, 'UTF-8') ?></small>
                </form>
            <?php endforeach; ?>
        </div>

        <p class="demo-warning">DEMO MODE ONLY · Localhost access · This role selector is temporary and must not be used as the production authentication system.</p>
        <a class="back-home" href="homepage.php">← Back to homepage</a>
    </main>
</body>
</html>
