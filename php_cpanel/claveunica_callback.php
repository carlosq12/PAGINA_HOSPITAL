<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

startSecureSession();

function failClaveUnica(string $mensaje): never
{
    $_SESSION['login_error'] = $mensaje;
    header('Location: ' . urlLocal('login.php'));
    exit;
}

if (CLAVEUNICA_CLIENT_ID === '' || CLAVEUNICA_CLIENT_SECRET === '' || CLAVEUNICA_REDIRECT_URI === '') {
    failClaveUnica('ClaveÚnica no está configurada en el servidor.');
}

if (!empty($_GET['error'])) {
    failClaveUnica('Autenticación cancelada o rechazada por ClaveÚnica.');
}

$code = trim((string)($_GET['code'] ?? ''));
$state = trim((string)($_GET['state'] ?? ''));
$expectedState = (string)($_SESSION['cu_state'] ?? '');
$stateCreated = (int)($_SESSION['cu_state_created'] ?? 0);

unset($_SESSION['cu_state'], $_SESSION['cu_state_created']);

if (
    $code === ''
    || $state === ''
    || $expectedState === ''
    || !hash_equals($expectedState, $state)
    || (time() - $stateCreated) > 600
) {
    failClaveUnica('La sesión de validación con ClaveÚnica expiró. Intenta nuevamente.');
}

// Intercambio de código por access_token
$postData = http_build_query([
    'client_id' => CLAVEUNICA_CLIENT_ID,
    'client_secret' => CLAVEUNICA_CLIENT_SECRET,
    'redirect_uri' => CLAVEUNICA_REDIRECT_URI,
    'grant_type' => 'authorization_code',
    'code' => $code,
    'state' => $state,
]);

$tokenResponse = false;
if (function_exists('curl_init')) {
    $ch = curl_init('https://accounts.claveunica.gob.cl/openid/token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $tokenResponse = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($tokenResponse === false || $httpCode < 200 || $httpCode >= 300) {
        failClaveUnica('No fue posible validar el token de ClaveÚnica.');
    }
} else {
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $postData,
            'timeout' => 10,
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $tokenResponse = @file_get_contents('https://accounts.claveunica.gob.cl/openid/token', false, $ctx);
    if ($tokenResponse === false) {
        failClaveUnica('No fue posible conectar con el servicio de ClaveÚnica.');
    }
}

$tokenJson = json_decode((string)$tokenResponse, true);
$accessToken = is_array($tokenJson) ? trim((string)($tokenJson['access_token'] ?? '')) : '';
if ($accessToken === '') {
    failClaveUnica('Respuesta inválida al autenticar con ClaveÚnica.');
}

// Obtener datos del usuario desde userinfo
$userInfo = httpGetJson(
    'https://accounts.claveunica.gob.cl/openid/userinfo',
    ['Authorization: Bearer ' . $accessToken],
    10
);

if (!is_array($userInfo) || empty($userInfo['RolUnico']['numero']) || !isset($userInfo['RolUnico']['DV'])) {
    failClaveUnica('No se pudo obtener tu RUN desde ClaveÚnica.');
}

$runNormalizado = normalizarRun((string)$userInfo['RolUnico']['numero'] . '-' . (string)$userInfo['RolUnico']['DV']);

// Buscar funcionario autorizado y activo en la tabla usuarios
$pdo = db();
$rows = $pdo->query('SELECT id, nombre, usuario, rut, correo, cargo, unidad, rol, activo FROM usuarios WHERE activo = 1')->fetchAll();

$usuarioAutorizado = null;
foreach ($rows as $row) {
    if (normalizarRun((string)($row['rut'] ?? '')) === $runNormalizado) {
        $usuarioAutorizado = $row;
        break;
    }
}

if (!$usuarioAutorizado) {
    failClaveUnica('Tu RUN (' . $runNormalizado . ') no se encuentra autorizado para ingresar a la Intranet del Hospital de Curepto.');
}

$nombresCu = implode(' ', (array)($userInfo['name']['nombres'] ?? []));
$apellidosCu = implode(' ', (array)($userInfo['name']['apellidos'] ?? []));
$nombreCompleto = trim($nombresCu . ' ' . $apellidosCu);
if ($nombreCompleto === '') {
    $nombreCompleto = (string)($usuarioAutorizado['nombre'] ?: 'Funcionario');
}

session_regenerate_id(true);
$_SESSION['usuario_id'] = (int)$usuarioAutorizado['id'];
$_SESSION['nombre'] = $nombreCompleto;
$_SESSION['usuario'] = (string)$usuarioAutorizado['usuario'];
$_SESSION['rut'] = $runNormalizado;
$_SESSION['correo'] = (string)($usuarioAutorizado['correo'] ?? '');
$_SESSION['cargo'] = (string)($usuarioAutorizado['cargo'] ?? '');
$_SESSION['unidad'] = (string)($usuarioAutorizado['unidad'] ?? '');
$_SESSION['rol'] = (string)($usuarioAutorizado['rol'] ?: 'funcionario');
$_SESSION['claveunica_login'] = true;
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

header('Location: ' . urlLocal('intranet.php'));
exit;
