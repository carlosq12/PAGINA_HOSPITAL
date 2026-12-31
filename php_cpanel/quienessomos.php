<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

sendSecurityHeaders();
$pdo = db();

$qs = $pdo->query('SELECT id, titulo_hero, texto_hero, historia, mision, vision, compromiso, imagen_principal FROM quienes_somos ORDER BY id ASC LIMIT 1')->fetch() ?: [
    'titulo_hero' => '¿Quiénes somos?',
    'texto_hero' => '',
    'historia' => '',
    'mision' => '',
    'vision' => '',
    'compromiso' => '',
    'imagen_principal' => '',
];

$directivos = $pdo->query('SELECT id, nombre, cargo, imagen, orden, activo FROM directivos WHERE activo = 1 ORDER BY orden ASC, id ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¿Quiénes Somos? - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/quienessomos.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
</head>

<body>

<header class="topbar">
  <div class="container nav-container">

    <a href="<?= e(urlLocal('index.php')) ?>" class="brand">
        <img class="brand-img"
             src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>"
             alt="Hospital de Curepto">
    </a>

    <button class="menu-toggle"
            id="menuToggle"
            aria-label="Abrir menú">
        ☰
    </button>

    <nav class="menu" id="menuPrincipal">
        <a href="<?= e(urlLocal('index.php')) ?>">Inicio</a>
        <a href="<?= e(urlLocal('quienessomos.php')) ?>">¿Quiénes somos?</a>
        <a href="<?= e(urlLocal('index.php#noticias')) ?>">Noticias</a>
        <a href="<?= e(urlLocal('galeria.php')) ?>">Galería</a>
        <a href="<?= e(urlLocal('index.php#contacto')) ?>">Contacto</a>
        <a href="<?= e(urlLocal('login.php')) ?>"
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
            <h1><?= e($qs['titulo_hero'] ?? '') ?></h1>
            <p><?= nl2brSafe($qs['texto_hero'] ?? '') ?></p>
        </div>
    </section>

    <section class="container qs-section">
        <div class="qs-intro">
            <div>
                <h2>Nuestra Historia</h2>
                <p><?= nl2brSafe($qs['historia'] ?? '') ?></p>
            </div>

            <div class="qs-image-box">
                <img src="<?= e(imagenUrl($qs['imagen_principal'] ?? '')) ?>" alt="Hospital de Curepto">
            </div>
        </div>
    </section>

    <section class="container qs-section">
        <div class="qs-cards">
            <article class="qs-card">
                <h2>Misión</h2>
                <p><?= nl2brSafe($qs['mision'] ?? '') ?></p>
            </article>

            <article class="qs-card">
                <h2>Visión</h2>
                <p><?= nl2brSafe($qs['vision'] ?? '') ?></p>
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
                    <img src="<?= e(imagenUrl($directivo['imagen'] ?? '')) ?>"
                         alt="<?= e($directivo['cargo'] ?? '') ?>">

                    <h3><?= e($directivo['nombre'] ?? '') ?></h3>
                    <span><?= e($directivo['cargo'] ?? '') ?></span>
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
                <img src="<?= e(urlLocal('src/img/RESPETO.png')) ?>" alt="Respeto">
            </div>

            <div class="valor-img-card">
                <img src="<?= e(urlLocal('src/img/COMPROMISO.png')) ?>" alt="Compromiso">
            </div>

            <div class="valor-img-card">
                <img src="<?= e(urlLocal('src/img/CALIDAD.png')) ?>" alt="Calidad">
            </div>

            <div class="valor-img-card">
                <img src="<?= e(urlLocal('src/img/HUMANIZACION.png')) ?>" alt="Humanización">
            </div>
        </div>
    </section>

    <section class="container qs-section">
        <div class="qs-community">
            <div>
                <h2>Nuestro Compromiso</h2>
                <p><?= nl2brSafe($qs['compromiso'] ?? '') ?></p>
            </div>

            <a href="<?= e(urlLocal('index.php#contacto')) ?>" class="btn btn-primary">Contáctanos</a>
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

    if (!menuToggle || !menu) return;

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
        menuToggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú");
        menuToggle.setAttribute("aria-expanded", abierto ? "true" : "false");
    });

    document.querySelectorAll("#menuPrincipal a").forEach(function (item) {
        item.addEventListener("click", cerrarMenu);
    });

    menu.addEventListener("click", function (evento) {
        evento.stopPropagation();
    });

    document.addEventListener("click", cerrarMenu);

    window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) cerrarMenu();
    });
});
</script>
</body>
</html>
