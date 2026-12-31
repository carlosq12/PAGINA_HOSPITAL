<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

startSecureSession();

if (CLAVEUNICA_CLIENT_ID === '' || CLAVEUNICA_CLIENT_SECRET === '' || CLAVEUNICA_REDIRECT_URI === '') {
    $_SESSION['login_error'] = 'El acceso con ClaveÚnica aún no está configurado en src/config/config.local.php.';
    header('Location: ' . urlLocal('login.php'));
    exit;
}

$state = bin2hex(random_bytes(24));
$_SESSION['cu_state'] = $state;
$_SESSION['cu_state_created'] = time();

$params = http_build_query([
    'client_id' => CLAVEUNICA_CLIENT_ID,
    'response_type' => 'code',
    'scope' => 'openid run name',
    'redirect_uri' => CLAVEUNICA_REDIRECT_URI,
    'state' => $state,
], '', '&', PHP_QUERY_RFC3986);

header('Location: https://accounts.claveunica.gob.cl/openid/authorize/?' . $params);
exit;
