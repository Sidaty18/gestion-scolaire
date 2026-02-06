<?php
require_once __DIR__ . '/../config/auth.php';
// Empêcher la mise en cache de cette page
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
// Destroy session and cookies then redirect to login
if (session_status() === PHP_SESSION_NONE) session_start();
// Unset session variables
$_SESSION = [];
// Delete session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
}
// Destroy session
session_destroy();

header('Location: index.php' . urlencode(''));
exit;
