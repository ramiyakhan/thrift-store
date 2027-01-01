<?php
require_once __DIR__ . '/dashboard_auth.php';

if (!dashboard_is_local_request()) {
    http_response_code(403);
    exit('The dashboard demo is available only on localhost.');
}

unset(
    $_SESSION['dashboard_demo_logged_in'],
    $_SESSION['dashboard_demo_user_id'],
    $_SESSION['dashboard_demo_role'],
    $_SESSION['dashboard_demo_name']
);
$_SESSION['dashboard_demo_csrf'] = bin2hex(random_bytes(32));
header('Location: dashboard_demo_login.php');
exit;
