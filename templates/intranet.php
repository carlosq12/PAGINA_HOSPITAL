<?php
session_start();

require_once __DIR__ . "/../config/app.php";

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["usuario_nombre"])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

function e($valor) {
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}

function imagen_url($ruta) {
    $ruta = trim($ruta ?? "");

    if ($ruta === "") {
        return "";
    }

    if (
        str_starts_with($ruta, "http://") ||
        str_starts_with($ruta, "https://") ||
        str_starts_with($ruta, "data:")
    ) {
        return $ruta;
    }

    $ruta = str_replace("\\", "/", $ruta);

    // Quitar rutas relativas antiguas
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);

    // Normalizar slash inicial
    $ruta = ltrim($ruta, "/");

    if (str_starts_with($ruta, "src/img/")) {
        return rtrim(BASE_URL, "/") . "/" . $ruta;
    }

    if (str_starts_with($ruta, "img/")) {
        return rtrim(BASE_URL, "/") . "/src/" . $ruta;
    }

    $posicionImg = strpos($ruta, "img/");

    if ($posicionImg !== false) {
        $ruta = substr($ruta, $posicionImg);

        return rtrim(BASE_URL, "/") . "/src/" . $ruta;
    }

    return rtrim(BASE_URL, "/") . "/src/img/" . basename($ruta);
}

function enlace_url($enlace) {
    $enlace = trim($enlace ?? "");

    if ($enlace === "") {
        return "#";
    }

    if (
        str_starts_with($enlace, "http://") ||
        str_starts_with($enlace, "https://") ||
        str_starts_with($enlace, "#")
    ) {
        return $enlace;
    }

    $enlace = ltrim($enlace, "/");

    return BASE_URL . "/" . $enlace;
}

$nombreUsuario = $_SESSION["usuario_nombre"];
$runUsuario = $_SESSION["usuario_run"] ?? "No disponible";

date_default_timezone_set("America/Santiago");

$hora = date("H");
$saludo = ($hora < 12) ? "Buenos días" : (($hora < 20) ? "Buenas tardes" : "Buenas noches");
$fechaActual = date("d/m/Y");

$accesosRapidos = $pdo->query("
    SELECT *
    FROM intranet_accesos_rapidos
    WHERE activo = 1
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$modulos = $pdo->query("
    SELECT *
    FROM intranet_modulos
    WHERE activo = 1
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intranet - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/intranet.css">
</head>

<body>

<header class="topbar intranet-topbar">
    <div class="container intranet-nav">

        <a href="<?= BASE_URL ?>/intranet.php" class="brand intranet-brand">
            <img class="brand-img" src="<?= BASE_URL ?>/src/img/logo_hospital.png" alt="Hospital de Curepto">
        </a>

        <h2 class="intranet-title">
            INTRANET HOSPITAL DE CUREPTO
        </h2>

        <a href="<?= BASE_URL ?>/logout.php" class="intranet-logout">
            🚪 Salir
        </a>

    </div>
</header>

<main class="intranet-main">

    <section class="container intranet-welcome">

        <div class="welcome-text">
            <span class="intranet-tag">Acceso funcionario</span>

            <h1>
                <?= e($saludo); ?>,
                <?= e(ucwords($nombreUsuario)); ?> 👋
            </h1>
        </div>

        <div class="user-panel">
            <span>Usuario activo</span>
            <strong><?= e(ucwords($nombreUsuario)); ?></strong>
            <small>RUN: <?= e($runUsuario); ?></small>
            <small>Fecha: <?= e($fechaActual); ?></small>
        </div>

    </section>

    <section class="container featured-access">

        <?php foreach ($accesosRapidos as $acceso): ?>
            <a href="<?= e(enlace_url($acceso["enlace"] ?? '#')); ?>" class="featured-card">

                <?php if (!empty($acceso["imagen"])): ?>

                    <img src="<?= e(imagen_url($acceso["imagen"])); ?>"
                         alt="<?= e($acceso["titulo"] ?? 'Acceso rápido'); ?>"
                         class="featured-img">

                <?php else: ?>

                    <span><?= e($acceso["icono"] ?? '🔗'); ?></span>

                    <div>
                        <h3><?= e($acceso["titulo"] ?? 'Acceso'); ?></h3>
                        <p><?= e($acceso["descripcion"] ?? ''); ?></p>
                    </div>

                <?php endif; ?>

            </a>
        <?php endforeach; ?>

    </section>

    <section class="container intranet-layout">

        <div class="access-area">

            <div class="section-title">
                <h2>Módulos de Intranet</h2>
                <p>Selecciona el área que necesitas utilizar.</p>
            </div>

            <div class="intranet-grid">

                <?php foreach ($modulos as $modulo): ?>
                    <a href="<?= e(enlace_url($modulo["enlace"] ?? '#')); ?>" class="intranet-card">

                        <?php if (!empty($modulo["imagen"])): ?>

                            <img src="<?= e(imagen_url($modulo["imagen"])); ?>"
                                 alt="<?= e($modulo["titulo"] ?? 'Módulo'); ?>"
                                 class="module-img">

                        <?php else: ?>

                            <div class="icon"><?= e($modulo["icono"] ?? '🔗'); ?></div>
                            <h3><?= e($modulo["titulo"] ?? 'Módulo'); ?></h3>
                            <p><?= e($modulo["descripcion"] ?? ''); ?></p>

                        <?php endif; ?>

                    </a>
                <?php endforeach; ?>

            </div>

        </div>

    </section>

</main>

</body>
</html>