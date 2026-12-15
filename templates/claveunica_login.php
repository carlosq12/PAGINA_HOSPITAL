<?php
session_start();

require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/claveunica.php";

/*
|--------------------------------------------------------------------------
| Validación de configuración
|--------------------------------------------------------------------------
*/

if (empty(CLAVEUNICA_CLIENT_ID)) {
    error_log("ClaveÚnica: CLAVEUNICA_CLIENT_ID no está configurado.");
    http_response_code(500);
    exit("No fue posible iniciar la autenticación.");
}

/*
|--------------------------------------------------------------------------
| State dinámico contra CSRF
|--------------------------------------------------------------------------
*/

$state = bin2hex(random_bytes(32));

$_SESSION["claveunica_state"] = $state;
$_SESSION["claveunica_state_creado"] = time();

/*
|--------------------------------------------------------------------------
| Solicitud de autorización
|--------------------------------------------------------------------------
*/

$parametros = [
    "client_id"     => CLAVEUNICA_CLIENT_ID,
    "response_type" => "code",
    "scope"         => "openid run name",
    "redirect_uri"  => CLAVEUNICA_REDIRECT_URI,
    "state"         => $state
];

$urlAutorizacion =
    CLAVEUNICA_AUTHORIZE_URL . "?" .
    http_build_query($parametros, "", "&", PHP_QUERY_RFC3986);

header("Location: " . $urlAutorizacion, true, 302);
exit;