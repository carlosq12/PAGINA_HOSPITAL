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

    // URLs externas
    if (
        strpos($ruta, "http://") === 0 ||
        strpos($ruta, "https://") === 0 ||
        strpos($ruta, "data:") === 0
    ) {
        return $ruta;
    }

    // Normalizar separadores
    $ruta = str_replace("\\", "/", $ruta);

    // Eliminar rutas relativas antiguas
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);

    // Eliminar slash inicial
    $ruta = ltrim($ruta, "/");

    $base = rtrim(BASE_URL, "/");

    // Ruta correcta actual
    if (strpos($ruta, "src/img/") === 0) {
        return $base . "/" . $ruta;
    }

    // Ruta antigua: img/archivo.png
    if (strpos($ruta, "img/") === 0) {
        return $base . "/src/" . $ruta;
    }

    // Recuperar cualquier ruta que contenga img/
    $posicion = strpos($ruta, "img/");

    if ($posicion !== false) {
        $ruta = substr($ruta, $posicion);

        return $base . "/src/" . $ruta;
    }

    // Cuando solo viene el nombre del archivo
    return $base . "/src/img/" . basename($ruta);
}

$qs = $pdo->query("
    SELECT *
    FROM quienes_somos
    WHERE id = 1
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if (!$qs) {
    die("No existe información cargada para Quiénes Somos.");
}

$directivos = $pdo->query("
    SELECT *
    FROM directivos
    WHERE activo = 1
    ORDER BY orden ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¿Quiénes Somos? - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/quienessomos.css">
    
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css?v=5">
<link rel="stylesheet" href="<?= BASE_URL ?>/src/css/quienessomos.css?v=2">
</head>

<body>

<header class="topbar">
  <div class="container nav-container">

    <a href="<?= BASE_URL ?>/index.php" class="brand">
        <img class="brand-img"
             src="<?= BASE_URL ?>/src/img/logo_hospital.png"
             alt="Hospital de Curepto">
    </a>

    <!-- Botón hamburguesa (solo celular) -->
    <button class="menu-toggle"
            id="menuToggle"
            aria-label="Abrir menú">
        ☰
    </button>

    <nav class="menu" id="menuPrincipal">
    <a href="<?= BASE_URL ?>/index.php">Inicio</a>
    <a href="<?= BASE_URL ?>/quienessomos.php">¿Quiénes somos?</a>
    <a href="<?= BASE_URL ?>/index.php#noticias">Noticias</a>
    <a href="<?= BASE_URL ?>/galeria.php">Galería</a>
    <a href="<?= BASE_URL ?>/index.php#contacto">Contacto</a>
    <a href="<?= BASE_URL ?>/login.php"
       class="login-icon"
       aria-label="Panel de Administración">
        👤
    </a>
</nav>
</div>
</header>

<main>

    <section class="qs-hero">
        <div class="container qs-hero-content">
            <span>Hospital de Curepto</span>
            <h1><?= e($qs["titulo_hero"]); ?></h1>
            <p><?= nl2br(e($qs["texto_hero"])); ?></p>
        </div>
    </section>

    <section class="container qs-section">
        <div class="qs-intro">
            <div>
                <h2>Nuestra Historia</h2>
                <p><?= nl2br(e($qs["historia"])); ?></p>
            </div>

            <div class="qs-image-box">
                <img src="<?= e(imagen_url($qs["imagen_principal"])); ?>" alt="Hospital de Curepto">
            </div>
        </div>
    </section>

    <section class="container qs-section">
        <div class="qs-cards">
            <article class="qs-card">
                <h2>Misión</h2>
                <p><?= nl2br(e($qs["mision"])); ?></p>
            </article>

            <article class="qs-card">
                <h2>Visión</h2>
                <p><?= nl2br(e($qs["vision"])); ?></p>
            </article>
        </div>
    </section>

    <section class="container qs-section">
        <div class="section-header">
            <h2>Equipo Directivo</h2>
        </div>

        <div class="directivos-grid">
            <?php foreach ($directivos as $directivo): ?>
                <div class="directivo-card">
                    <img src="<?= e(imagen_url($directivo["imagen"])); ?>" 
                         alt="<?= e($directivo["cargo"]); ?>">

                    <h3><?= e($directivo["nombre"]); ?></h3>
                    <span><?= e($directivo["cargo"]); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container qs-section valores-img-section">
        <div class="section-header">
            <h2>Valores Institucionales</h2>
        </div>

        <div class="valores-img-grid">
            <div class="valor-img-card">
                <img src="<?= BASE_URL ?>/src/img/RESPETO.png" alt="Respeto">
            </div>

            <div class="valor-img-card">
                <img src="<?= BASE_URL ?>/src/img/COMPROMISO.png" alt="Compromiso">
            </div>

            <div class="valor-img-card">
                <img src="<?= BASE_URL ?>/src/img/CALIDAD.png" alt="Calidad">
            </div>

            <div class="valor-img-card">
                <img src="<?= BASE_URL ?>/src/img/HUMANIZACION.png" alt="Humanización">
            </div>
        </div>
    </section>

    <section class="container qs-section">
        <div class="qs-community">
            <div>
                <h2>Nuestro Compromiso</h2>
                <p><?= nl2br(e($qs["compromiso"])); ?></p>
            </div>

            <a href="<?= BASE_URL ?>/index.php#contacto" class="btn btn-primary">Contáctanos</a>
        </div>
    </section>

</main>

<footer class="footer">
    <div class="container footer-content">
        <div>
            <h3>Hospital de Curepto</h3>
            <p>Servicio de Salud Maule</p>
        </div>

        <p>© 2026 Hospital de Curepto. Todos los derechos reservados.</p>
    </div>
</footer>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const menu = document.getElementById("menuPrincipal");

    if (!menuToggle || !menu) {
        return;
    }

    function cerrarMenu() {
        menu.classList.remove("menu-open");
        menuToggle.textContent = "☰";
        menuToggle.setAttribute("aria-label", "Abrir menú");
        menuToggle.setAttribute("aria-expanded", "false");
    }

    menuToggle.addEventListener("click", function (evento) {
        evento.stopPropagation();

        const abierto = menu.classList.toggle("menu-open");

        menuToggle.textContent = abierto ? "✕" : "☰";
        menuToggle.setAttribute(
            "aria-label",
            abierto ? "Cerrar menú" : "Abrir menú"
        );
        menuToggle.setAttribute(
            "aria-expanded",
            abierto ? "true" : "false"
        );
    });

    document.querySelectorAll("#menuPrincipal a").forEach(function (item) {
        item.addEventListener("click", cerrarMenu);
    });

    menu.addEventListener("click", function (evento) {
        evento.stopPropagation();
    });

    document.addEventListener("click", cerrarMenu);

    window.addEventListener("resize", function () {
        if (window.innerWidth > 768) {
            cerrarMenu();
        }
    });
});
</script>
</body>
</html>