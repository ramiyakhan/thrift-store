<?php
require_once __DIR__ . '/listing_helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: login.php'); exit; }
try {
    check_csrf();
    $email = field('email'); $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') throw new InvalidArgumentException('Enter a valid email and password.');
    $user = db($conn, 'SELECT u.user_id,u.name,u.email,u.password, (s.user_id IS NOT NULL) AS is_seller, (a.user_id IS NOT NULL) AS is_admin FROM `user` u LEFT JOIN seller s ON s.user_id=u.user_id LEFT JOIN admin a ON a.user_id=u.user_id WHERE u.email=? LIMIT 1', 's', $email)->get_result()->fetch_assoc();
    if (!$user || !password_verify($password, $user['password'])) throw new InvalidArgumentException('Incorrect email or password.');
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['user_id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['is_admin'] = (bool)$user['is_admin'];
    $_SESSION['is_seller'] = (bool)$user['is_seller'];
    $_SESSION['account_type'] = $user['is_seller'] ? 'seller' : 'buyer';
    $_SESSION['listing_message'] = 'Welcome back, ' . $user['name'] . '!';
    header('Location: homepage.php'); exit;
} catch (Throwable $e) {
    $_SESSION['login_error'] = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Login failed. Please check the database and try again.';
    if (!($e instanceof InvalidArgumentException)) error_log($e->getMessage());
    header('Location: login.php'); exit;
}
