<?php
require_once __DIR__ . '/listing_helpers.php';
if (is_logged_in()) { header('Location: homepage.php'); exit; }
$error = $_SESSION['login_error'] ?? ''; unset($_SESSION['login_error']);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Log in</title><link rel="stylesheet" href="listing_style.css"></head>
<body><main class="editor"><nav><a href="homepage.php">Home</a><a href="registration.php">Create Account</a></nav><h1>Log in</h1>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form action="login_backend.php" method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<label>Email<input type="email" name="email" maxlength="254" autocomplete="username" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button type="submit">Log in</button></form><p>New here? <a href="registration.php">Create an account</a>.</p></main></body></html>