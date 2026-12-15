<?php
require_once __DIR__ . "/../config/db.php";

require_once __DIR__ . "/../config/app.php";

function e($valor) {
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}

function imagen_url($ruta) {
    $ruta = trim((string)($ruta ?? ""));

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
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);
    $ruta = ltrim($ruta, "/");

    $base = rtrim((string) BASE_URL, "/");

    if (str_starts_with($ruta, "src/img/")) {
        return $base . "/" . $ruta;
    }

    if (str_starts_with($ruta, "img/")) {
        return $base . "/src/" . $ruta;
    }

    $posicion = strpos($ruta, "img/");

    if ($posicion !== false) {
        $ruta = substr($ruta, $posicion);

        return $base . "/src/" . $ruta;
    }

    return $base . "/src/img/" . basename($ruta);
}

$id = intval($_GET["id"] ?? 0);

$stmt = $pdo->prepare("
    SELECT *
    FROM noticias
    WHERE id = :id AND activo = 1
    LIMIT 1
");

$stmt->execute([":id" => $id]);
$noticia = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$noticia) {
    die("La noticia no existe o no está disponible.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= e($noticia["titulo"]); ?> - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css">
</head>

<body>

<header class="topbar">
    <div class="container nav-container">
        <a href="<?= BASE_URL ?>/index.php" class="brand">
            <img class="brand-img" src="<?= BASE_URL ?>/src/img/logo_hospital.png" alt="Hospital de Curepto">
        </a>

        <nav class="menu">
            <a href="<?= BASE_URL ?>/index.php">Inicio</a>
            <a href="<?= BASE_URL ?>/quienessomos.php">¿Quiénes somos?</a>
            <a href="<?= BASE_URL ?>/index.php#noticias">Noticias</a>
            <a href="<?= BASE_URL ?>/galeria.php">Galería</a>
            <a href="<?= BASE_URL ?>/index.php#contacto">Contacto</a>
            <a href="<?= BASE_URL ?>/login.php" class="login-icon">👤</a>
        </nav>
    </div>
</header>

<main class="container section">

    <article class="noticia-detalle">
        <span class="badge badge-<?= e($noticia["color_tag"] ?? "default"); ?>">
            <?= e($noticia["categoria"] ?? "General"); ?>
        </span>

        <h1><?= e($noticia["titulo"]); ?></h1>

        <small><?= date("d/m/Y", strtotime($noticia["fecha"])); ?></small>

        <img src="<?= e(imagen_url($noticia["imagen"])); ?>" 
             alt="<?= e($noticia["titulo"]); ?>">

        <p class="noticia-resumen">
            <?= e($noticia["resumen"]); ?>
        </p>

        <div class="noticia-contenido">
            <?= nl2br(e($noticia["contenido"])); ?>
        </div>

        <a href="<?= BASE_URL ?>/index.php#noticias" class="btn btn-primary">← Volver a noticias</a>
    </article>

</main>

</body>
</html>