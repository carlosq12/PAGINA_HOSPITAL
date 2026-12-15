<?php
session_start();

require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/claveunica.php";

/*
|--------------------------------------------------------------------------
| FUNCIONES
|--------------------------------------------------------------------------
*/

function normalizarRun($run)
{
    return strtoupper(
        str_replace(
            [".", " ", "\t", "\n", "\r"],
            "",
            trim((string) $run)
        )
    );
}

function volverAlLogin($mensaje)
{
    $_SESSION["login_error"] = $mensaje;

    header("Location: " . BASE_URL . "/login.php", true, 302);
    exit;
}

function obtenerUrlLogoutClaveUnica()
{
    return CLAVEUNICA_LOGOUT_URL . "?" . http_build_query(
        [
            "redirect" => CLAVEUNICA_LOGOUT_URI
        ],
        "",
        "&",
        PHP_QUERY_RFC3986
    );
}

/*
|--------------------------------------------------------------------------
| RECIBIR RESPUESTA DE CLAVEÚNICA
|--------------------------------------------------------------------------
*/

$code = trim($_GET["code"] ?? "");
$stateRecibido = trim($_GET["state"] ?? "");

$stateSesion = $_SESSION["claveunica_state"] ?? "";
$stateCreado = (int) ($_SESSION["claveunica_state_creado"] ?? 0);

if ($code === "" || $stateRecibido === "") {
    volverAlLogin(
        "ClaveÚnica no entregó una respuesta válida. Intenta nuevamente."
    );
}

/*
|--------------------------------------------------------------------------
| VALIDAR STATE
|--------------------------------------------------------------------------
*/

if (
    $stateSesion === "" ||
    !hash_equals((string) $stateSesion, (string) $stateRecibido)
) {
    unset(
        $_SESSION["claveunica_state"],
        $_SESSION["claveunica_state_creado"]
    );

    volverAlLogin(
        "La validación de seguridad de ClaveÚnica no fue correcta."
    );
}

/*
|--------------------------------------------------------------------------
| VALIDAR EXPIRACIÓN DEL STATE
|--------------------------------------------------------------------------
| Se permite una duración máxima de 10 minutos.
|--------------------------------------------------------------------------
*/

if ($stateCreado <= 0 || (time() - $stateCreado) > 600) {
    unset(
        $_SESSION["claveunica_state"],
        $_SESSION["claveunica_state_creado"]
    );

    volverAlLogin(
        "La solicitud de autenticación expiró. Intenta nuevamente."
    );
}

/*
|--------------------------------------------------------------------------
| ELIMINAR STATE DESPUÉS DE VALIDARLO
|--------------------------------------------------------------------------
| Así no puede reutilizarse en una segunda solicitud.
|--------------------------------------------------------------------------
*/

unset(
    $_SESSION["claveunica_state"],
    $_SESSION["claveunica_state_creado"]
);

/*
|--------------------------------------------------------------------------
| VALIDAR CONFIGURACIÓN
|--------------------------------------------------------------------------
*/

if (
    !defined("CLAVEUNICA_CLIENT_ID") ||
    !defined("CLAVEUNICA_CLIENT_SECRET") ||
    CLAVEUNICA_CLIENT_ID === "" ||
    CLAVEUNICA_CLIENT_SECRET === ""
) {
    error_log(
        "ClaveÚnica: faltan las credenciales privadas del servicio."
    );

    http_response_code(500);

    exit(
        "No fue posible completar la autenticación. " .
        "La configuración de ClaveÚnica no está disponible."
    );
}

/*
|--------------------------------------------------------------------------
| INTERCAMBIAR CODE POR ACCESS TOKEN
|--------------------------------------------------------------------------
*/

$postToken = http_build_query(
    [
        "client_id" => CLAVEUNICA_CLIENT_ID,
        "client_secret" => CLAVEUNICA_CLIENT_SECRET,
        "redirect_uri" => CLAVEUNICA_REDIRECT_URI,
        "grant_type" => "authorization_code",
        "code" => $code,
        "state" => $stateRecibido
    ],
    "",
    "&",
    PHP_QUERY_RFC3986
);

$curlToken = curl_init(CLAVEUNICA_TOKEN_URL);

curl_setopt_array($curlToken, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $postToken,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/x-www-form-urlencoded; charset=UTF-8",
        "Accept: application/json"
    ],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2
]);

$respuestaToken = curl_exec($curlToken);

$errorCurlToken = curl_error($curlToken);

$codigoHttpToken = (int) curl_getinfo(
    $curlToken,
    CURLINFO_HTTP_CODE
);

curl_close($curlToken);

if ($respuestaToken === false || $errorCurlToken !== "") {
    error_log(
        "ClaveÚnica token CURL: " . $errorCurlToken
    );

    volverAlLogin(
        "No fue posible comunicarse con ClaveÚnica. Intenta nuevamente."
    );
}

$datosToken = json_decode($respuestaToken, true);

if (
    $codigoHttpToken < 200 ||
    $codigoHttpToken >= 300 ||
    !is_array($datosToken) ||
    empty($datosToken["access_token"])
) {
    error_log(
        "ClaveÚnica token HTTP " .
        $codigoHttpToken .
        ": " .
        substr((string) $respuestaToken, 0, 1000)
    );

    volverAlLogin(
        "No fue posible obtener el token de acceso de ClaveÚnica."
    );
}

$accessToken = trim((string) $datosToken["access_token"]);

/*
|--------------------------------------------------------------------------
| CONSULTAR USERINFO
|--------------------------------------------------------------------------
*/

$curlUsuario = curl_init(CLAVEUNICA_USERINFO_URL);

curl_setopt_array($curlUsuario, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => "",
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer " . $accessToken,
        "Accept: application/json"
    ],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2
]);

$respuestaUsuario = curl_exec($curlUsuario);

$errorCurlUsuario = curl_error($curlUsuario);

$codigoHttpUsuario = (int) curl_getinfo(
    $curlUsuario,
    CURLINFO_HTTP_CODE
);

curl_close($curlUsuario);

if (
    $respuestaUsuario === false ||
    $errorCurlUsuario !== ""
) {
    error_log(
        "ClaveÚnica userinfo CURL: " . $errorCurlUsuario
    );

    volverAlLogin(
        "No fue posible obtener los datos del usuario desde ClaveÚnica."
    );
}

$datosUsuario = json_decode($respuestaUsuario, true);

if (
    $codigoHttpUsuario < 200 ||
    $codigoHttpUsuario >= 300 ||
    !is_array($datosUsuario) ||
    empty($datosUsuario["RolUnico"]["numero"]) ||
    !isset($datosUsuario["RolUnico"]["DV"])
) {
    error_log(
        "ClaveÚnica userinfo HTTP " .
        $codigoHttpUsuario .
        ": " .
        substr((string) $respuestaUsuario, 0, 1000)
    );

    volverAlLogin(
        "ClaveÚnica no entregó un RUN válido."
    );
}

/*
|--------------------------------------------------------------------------
| CONSTRUIR RUN
|--------------------------------------------------------------------------
*/

$numeroRun = trim(
    (string) $datosUsuario["RolUnico"]["numero"]
);

$dvRun = strtoupper(
    trim((string) $datosUsuario["RolUnico"]["DV"])
);

$runClaveUnica = $numeroRun . "-" . $dvRun;
$runNormalizado = normalizarRun($runClaveUnica);

/*
|--------------------------------------------------------------------------
| OBTENER NOMBRE DESDE CLAVEÚNICA
|--------------------------------------------------------------------------
*/

$nombresClaveUnica = [];

if (
    isset($datosUsuario["name"]["nombres"]) &&
    is_array($datosUsuario["name"]["nombres"])
) {
    $nombresClaveUnica = array_merge(
        $nombresClaveUnica,
        $datosUsuario["name"]["nombres"]
    );
}

if (
    isset($datosUsuario["name"]["apellidos"]) &&
    is_array($datosUsuario["name"]["apellidos"])
) {
    $nombresClaveUnica = array_merge(
        $nombresClaveUnica,
        $datosUsuario["name"]["apellidos"]
    );
}

$nombreClaveUnica = trim(
    implode(" ", $nombresClaveUnica)
);

/*
|--------------------------------------------------------------------------
| BUSCAR USUARIO AUTORIZADO
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        nombre,
        rut,
        correo,
        cargo,
        unidad,
        rol,
        activo
    FROM usuarios
    WHERE activo = 1
");

$stmt->execute();

$usuarioAutorizado = null;

while ($usuario = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $runUsuarioSistema = normalizarRun(
        $usuario["rut"] ?? ""
    );

    if ($runUsuarioSistema === $runNormalizado) {
        $usuarioAutorizado = $usuario;
        break;
    }
}

/*
|--------------------------------------------------------------------------
| RUN NO AUTORIZADO
|--------------------------------------------------------------------------
| Se guarda el mensaje en sesión y se envía al logout de ClaveÚnica.
|--------------------------------------------------------------------------
*/

if (!$usuarioAutorizado) {
    $_SESSION["login_error"] =
        "Tu RUN no está registrado o no se encuentra activo en el sistema.";

    $_SESSION["logout_motivo"] = "usuario_no_autorizado";

    header(
        "Location: " . obtenerUrlLogoutClaveUnica(),
        true,
        302
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| CREAR SESIÓN LOCAL
|--------------------------------------------------------------------------
*/

session_regenerate_id(true);

$_SESSION["usuario_id"] =
    (int) $usuarioAutorizado["id"];

$_SESSION["usuario_nombre"] =
    !empty($usuarioAutorizado["nombre"])
        ? $usuarioAutorizado["nombre"]
        : $nombreClaveUnica;

$_SESSION["usuario_run"] =
    $usuarioAutorizado["rut"];

$_SESSION["usuario_rol"] =
    $usuarioAutorizado["rol"];

$_SESSION["usuario_correo"] =
    $usuarioAutorizado["correo"] ?? "";

$_SESSION["usuario_cargo"] =
    $usuarioAutorizado["cargo"] ?? "";

$_SESSION["usuario_unidad"] =
    $usuarioAutorizado["unidad"] ?? "";

$_SESSION["autenticado_con"] =
    "claveunica";

$_SESSION["claveunica_nombre"] =
    $nombreClaveUnica;

$_SESSION["claveunica_run"] =
    $runClaveUnica;

$_SESSION["fecha_inicio_sesion"] =
    date("Y-m-d H:i:s");

/*
|--------------------------------------------------------------------------
| PERMISO DE ADMINISTRADOR
|--------------------------------------------------------------------------
*/

if ($usuarioAutorizado["rol"] === "admin") {
    $_SESSION["admin"] = true;
} else {
    unset($_SESSION["admin"]);
}

/*
|--------------------------------------------------------------------------
| REDIRECCIÓN FINAL
|--------------------------------------------------------------------------
*/

header(
    "Location: " . BASE_URL . "/intranet.php",
    true,
    302
);

exit;