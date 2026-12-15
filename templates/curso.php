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
    $ruta = trim((string)($ruta ?? ""));

    if ($ruta === "") {
        return "";
    }

    // URLs externas
    if (
        str_starts_with($ruta, "http://") ||
        str_starts_with($ruta, "https://") ||
        str_starts_with($ruta, "data:")
    ) {
        return $ruta;
    }

    // Normalizar barras
    $ruta = str_replace("\\", "/", $ruta);

    // Eliminar ../ y ./
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);

    // Eliminar slash inicial
    $ruta = ltrim($ruta, "/");

    $base = rtrim(BASE_URL, "/");

    // Ruta nueva correcta
    if (str_starts_with($ruta, "src/img/")) {
        return $base . "/" . $ruta;
    }

    // Ruta antigua: img/campus/archivo.png
    if (str_starts_with($ruta, "img/")) {
        return $base . "/src/" . $ruta;
    }

    // Recuperar rutas que contengan img/
    $posicion = strpos($ruta, "img/");

    if ($posicion !== false) {
        $ruta = substr($ruta, $posicion);

        return $base . "/src/" . $ruta;
    }

    // Si solamente viene el nombre del archivo
    return $base . "/src/img/campus/" . basename($ruta);
}

function enlace_url($enlace) {
    $enlace = trim($enlace ?? "");

    if ($enlace === "") return "#";

    if (
        str_starts_with($enlace, "http://") ||
        str_starts_with($enlace, "https://") ||
        str_starts_with($enlace, "#")
    ) {
        return $enlace;
    }

    return BASE_URL . "/" . ltrim($enlace, "/");
}

function convertirYoutubeEmbed($url) {
    if (empty($url)) return "";

    if (strpos($url, "youtube.com/watch?v=") !== false) {
        $partes = explode("v=", $url);
        $id = explode("&", $partes[1])[0];
        return "https://www.youtube.com/embed/" . $id;
    }

    if (strpos($url, "youtu.be/") !== false) {
        $partes = explode("youtu.be/", $url);
        $id = explode("?", $partes[1])[0];
        return "https://www.youtube.com/embed/" . $id;
    }

    return $url;
}

$nombreUsuario = $_SESSION["usuario_nombre"];
$runUsuario = $_SESSION["usuario_run"] ?? "No disponible";

$idCurso = intval($_GET["id"] ?? 0);

if ($idCurso <= 0) {
    header("Location: " . BASE_URL . "/campus.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT c.*, cat.nombre AS categoria_nombre, cat.icono AS categoria_icono
    FROM campus_cursos c
    LEFT JOIN campus_categorias cat ON c.categoria_id = cat.id
    WHERE c.id = :id AND c.activo = 1
    LIMIT 1
");

$stmt->execute([":id" => $idCurso]);
$curso = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$curso) {
    header("Location: " . BASE_URL . "/campus.php");
    exit;
}

$videoEmbed = convertirYoutubeEmbed($curso["video_url"] ?? "");
$tipoContenido = $curso["tipo_contenido"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($curso["titulo"]); ?> - Campus Virtual</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/intranet.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/campus.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/curso.css">
</head>

<body>

<header class="topbar intranet-topbar">
    <div class="container intranet-nav">
        <a href="<?= BASE_URL ?>/campus.php" class="brand intranet-brand">
            <img class="brand-img" src="<?= BASE_URL ?>/src/img/logo_hospital.png" alt="Hospital de Curepto">
        </a>

        <h2 class="intranet-title">CURSO VIRTUAL</h2>

        <a href="<?= BASE_URL ?>/campus.php" class="intranet-logout">← Volver</a>
    </div>
</header>

<main class="curso-main">

    <section class="container curso-hero">
        <div>
            <span class="curso-tag">
                <?= e($curso["categoria_icono"] ?? "📚"); ?>
                <?= e($curso["categoria_nombre"] ?? "Campus Virtual"); ?>
            </span>

               <h1><?= e($curso["titulo"]); ?></h1>

            <p>
                <?= e($curso["descripcion"] ?? "Curso disponible en el Campus Virtual."); ?>
            </p>

            <div class="curso-meta">
                <span>⏱️ <?= e($curso["duracion"] ?? "Duración no indicada"); ?></span>
                <span>🎯 Aprobación <?= e($curso["puntaje_aprobacion"]); ?>%</span>
                <span>👤 <?= e(ucwords($nombreUsuario)); ?></span>
            </div>
        </div>

        <div class="curso-user-card">
            <span>Funcionario/a</span>
            <strong><?= e(ucwords($nombreUsuario)); ?></strong>
            <small>RUN: <?= e($runUsuario); ?></small>
        </div>
    </section>

    <section class="container curso-layout">

        <div class="curso-content">

            <?php if (!empty($curso["imagen"])): ?>
                <div class="curso-cover">
                    <img src="<?= e(imagen_url($curso["imagen"])); ?>" alt="<?= e($curso["titulo"]); ?>">
                </div>
            <?php endif; ?>

            <?php if (!empty($videoEmbed) && in_array($tipoContenido, ["video", "video_pdf", "curso_interactivo"])): ?>
                <section class="curso-card">
                    <h2>Video de capacitación</h2>

                    <div class="video-box">
                        <iframe
                            src="<?= e($videoEmbed); ?>"
                            title="Video del curso"
                            frameborder="0"
                            allowfullscreen>
                        </iframe>
                    </div>
                </section>
            <?php endif; ?>

            <?php if (!empty($curso["documento_url"]) && in_array($tipoContenido, ["pdf", "documento", "video_pdf", "curso_interactivo"])): ?>
                <section class="curso-card">
                    <h2>Material descargable</h2>

                    <p>Revisa el documento de apoyo antes de realizar la evaluación.</p>

                    <a href="<?= e(enlace_url($curso["documento_url"])); ?>" target="_blank" class="curso-btn">
                        📄 Abrir documento
                    </a>
                </section>
            <?php endif; ?>

            <?php if (!empty($curso["contenido"])): ?>
                <section class="curso-card">
                    <h2>Contenido del curso</h2>

                    <div class="curso-texto">
                        <?= nl2br(e($curso["contenido"])); ?>
                    </div>
                </section>
            <?php endif; ?>

        </div>

        <aside class="curso-side">

            <div class="curso-side-card">
                <h3>Tu avance</h3>

                <div class="curso-progress-info">
                    <span>Progreso actual</span>
                    <strong>0%</strong>
                </div>

                <div class="curso-progress-bar">
                    <div style="width:0%;"></div>
                </div>

                <p>Completa el contenido y luego realiza la evaluación del curso.</p>

                <a href="<?= BASE_URL ?>/evaluacion.php?curso=<?= (int)$curso["id"]; ?>" class="curso-btn full">
                    Realizar evaluación
                </a>
            </div>

            <div class="curso-side-card">
                <h3>Información</h3>

                <ul>
                    <li>Tipo: <?= e($tipoContenido); ?></li>
                    <li>Duración: <?= e($curso["duracion"] ?? "No indicada"); ?></li>
                    <li>Aprobación: <?= e($curso["puntaje_aprobacion"]); ?>%</li>
                </ul>
            </div>

        </aside>

    </section>

</main>

</body>
</html>