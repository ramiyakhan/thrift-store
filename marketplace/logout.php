<?php
require_once __DIR__ . '/listing_helpers.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { try { check_csrf(); } catch (Throwable $e) {} }
$_SESSION = [];
if (ini_get('session.use_cookies')) { $params = session_get_cookie_params(); setcookie(session_name(), '', time()-42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']); }
session_destroy();
header('Location: homepage.php'); exit;
