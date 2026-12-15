<?php
session_start();

require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/claveunica.php";

$autenticadoCon = $_SESSION["autenticado_con"] ?? "";

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $parametros["path"] ?? "/",
        $parametros["domain"] ?? "",
        (bool) ($parametros["secure"] ?? true),
        (bool) ($parametros["httponly"] ?? true)
    );
}

session_destroy();

if ($autenticadoCon === "claveunica") {
    $urlLogoutClaveUnica = CLAVEUNICA_LOGOUT_URL . "?" . http_build_query(
        [
            "redirect" => CLAVEUNICA_LOGOUT_URI
        ],
        "",
        "&",
        PHP_QUERY_RFC3986
    );

    header("Location: " . $urlLogoutClaveUnica, true, 302);
    exit;
}

header("Location: " . BASE_URL . "/login.php", true, 302);
exit;