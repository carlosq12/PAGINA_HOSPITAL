<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

startSecureSession();

$esClaveUnica = !empty($_SESSION['claveunica_login']);

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool)$params['secure'],
        (bool)$params['httponly']
    );
}

session_destroy();

if ($esClaveUnica && CLAVEUNICA_CLIENT_ID !== '') {
    $proto = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $returnUrl = $host !== '' ? ($proto . '://' . $host . urlLocal('index.php')) : urlLocal('index.php');
    $logoutCu = 'https://accounts.claveunica.gob.cl/api/v1/accounts/app/logout?redirect=' . rawurlencode($returnUrl);
    header('Location: ' . $logoutCu);
    exit;
}

header('Location: ' . urlLocal('login.php'));
exit;
