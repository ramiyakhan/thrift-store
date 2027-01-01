<?php
/**
 * LOCAL DEMO AUTH ADAPTER.
 * Your teammate can replace the body of dashboard_current_user() with the
 * real authenticated session values when the final login module is ready.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function dashboard_is_local_request(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
}

function dashboard_current_user(): ?array
{
    // DEMO ONLY: these session keys are deliberately separate from the
    // eventual production login session keys.
    if (empty($_SESSION['dashboard_demo_logged_in'])) {
        return null;
    }

    $role = $_SESSION['dashboard_demo_role'] ?? '';
    $userId = (int)($_SESSION['dashboard_demo_user_id'] ?? 0);
    $name = (string)($_SESSION['dashboard_demo_name'] ?? 'Demo user');

    if ($userId < 1 || !in_array($role, ['buyer', 'seller', 'admin'], true)) {
        return null;
    }

    return ['user_id' => $userId, 'role' => $role, 'name' => $name];
}
