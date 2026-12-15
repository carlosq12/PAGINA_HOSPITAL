<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/instagram.php";
require_once __DIR__ . "/facebook.php";

require_once __DIR__ . "/../config/app.php";

function e($valor) {
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}

function imagen_url($ruta) {
    $ruta = trim($ruta ?? "");

    if ($ruta === "") {
        return "";
    }

    // URLs externas o imágenes en base64
    if (
        str_starts_with($ruta, "http://") ||
        str_starts_with($ruta, "https://") ||
        str_starts_with($ruta, "data:")
    ) {
        return $ruta;
    }

    // Cambiar barras de Windows
    $ruta = str_replace("\\", "/", $ruta);

    // Quitar ./ y ../ del inicio
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);

    // Quitar slash inicial para normalizar
    $ruta = ltrim($ruta, "/");

    // Si la ruta ya contiene src/img
    if (str_starts_with($ruta, "src/img/")) {
        return rtrim(BASE_URL, "/") . "/" . $ruta;
    }

    // Si comienza en img/
    if (str_starts_with($ruta, "img/")) {
        return rtrim(BASE_URL, "/") . "/src/" . $ruta;
    }

    // Si contiene img/ en otra parte
    $posicionImg = strpos($ruta, "img/");

    if ($posicionImg !== false) {
        $ruta = substr($ruta, $posicionImg);

        return rtrim(BASE_URL, "/") . "/src/" . $ruta;
    }

    // Solo se guardó el nombre del archivo
    return rtrim(BASE_URL, "/") . "/src/img/" . basename($ruta);
}

$redes = $pdo->query("
    SELECT *
    FROM redes_sociales
    WHERE activo = 1
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$servicios = $pdo->query("
    SELECT *
    FROM servicios
    WHERE activo = 1
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$heroes = $pdo->query("
    SELECT *
    FROM inicio_hero
    WHERE activo = 1
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$accesos = $pdo->query("
    SELECT *
    FROM inicio_accesos
    WHERE activo = 1
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$noticias = $pdo->query("
    SELECT *
    FROM noticias
    WHERE activo = 1
    ORDER BY fecha DESC, id DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

$destacados = $pdo->query("
    SELECT *
    FROM accesos_destacados
    WHERE activo = 1
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$contacto = $pdo->query("
    SELECT *
    FROM contacto
    WHERE id = 1
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital de Curepto - Inicio</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/instagram.css">
    <link rel="stylesheet"
      href="<?= BASE_URL ?>/src/css/hospital.css?v=3">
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
        <a href="#noticias">Noticias</a>
        <a href="<?= BASE_URL ?>/galeria.php">Galería</a>
        <a href="#contacto">Contacto</a>
        <a href="<?= BASE_URL ?>/login.php"
           class="login-icon"
           aria-label="Panel de Administración">
            👤
        </a>
    </nav>
</div>
</header>

<main>

    <section class="hero-carousel">

        <?php foreach ($heroes as $i => $hero): ?>
            <div class="carousel-slide <?= $i === 0 ? 'active' : ''; ?>">
                <img src="<?= e(imagen_url($hero["imagen"])); ?>" 
                     alt="<?= e($hero["titulo"]); ?>">

                <div class="carousel-content">
                    <span class="tag">Hospital de Curepto</span>
                    <h1><?= e($hero["titulo"]); ?></h1>
                    <p><?= e($hero["subtitulo"]); ?></p>

                    <?php if (!empty($hero["texto_boton"])): ?>
                        <a href="<?= e($hero["enlace_boton"] ?? '#'); ?>" class="btn btn-primary">
                            <?= e($hero["texto_boton"]); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <button class="carousel-btn prev" onclick="moveSlide(-1)">❮</button>
        <button class="carousel-btn next" onclick="moveSlide(1)">❯</button>

        <div class="carousel-dots">
            <?php foreach ($heroes as $i => $hero): ?>
                <button class="dot <?= $i === 0 ? 'active' : ''; ?>" onclick="currentSlide(<?= $i; ?>)"></button>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container quick-links">
        <?php foreach ($accesos as $acceso): ?>
            <a href="<?= e($acceso["enlace"] ?? '#'); ?>" class="quick-card">

                <?php if (!empty($acceso["imagen"])): ?>
                    <img src="<?= e(imagen_url($acceso["imagen"])); ?>" 
                         alt="<?= e($acceso["titulo"]); ?>" 
                         class="quick-img">
                <?php else: ?>
                    <span class="quick-icon"><?= e($acceso["icono"] ?? ''); ?></span>
                    <div>
                        <h3><?= e($acceso["titulo"] ?? ''); ?></h3>
                        <p><?= e($acceso["descripcion"] ?? ''); ?></p>
                    </div>
                <?php endif; ?>

            </a>
        <?php endforeach; ?>
    </section>

    <section class="container section" id="noticias">
        <div class="home-layout">

            <div class="main-news">
                <div class="section-header">
                    <h2>Noticias Destacadas</h2>
                </div>

                <div class="news-grid">
                    <?php foreach ($noticias as $noticia): ?>
                        <article class="news-card">
                            <div class="news-image">
                                <span class="badge badge-<?= e($noticia["color_tag"] ?? 'default'); ?>">
                                    <?= e($noticia["categoria"] ?? 'General'); ?>
                                </span>

                                <img src="<?= e(imagen_url($noticia["imagen"])); ?>" 
                                     alt="<?= e($noticia["titulo"]); ?>">
                            </div>

                            <div class="news-body">
                                <small><?= date("d/m/Y", strtotime($noticia["fecha"])); ?></small>
                                <h3><?= e($noticia["titulo"]); ?></h3>
                                <p><?= e($noticia["resumen"]); ?></p>
                                <a href="<?= BASE_URL ?>/noticia.php?id=<?= (int)$noticia["id"]; ?>" class="read-more">Leer más →</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>

            <aside class="side-access">
                <?php foreach ($destacados as $d): ?>
                    <?php
                        $soloImagen = !empty($d["imagen"]) && empty($d["titulo"]) && empty($d["subtitulo"]);
                        $imgDestacado = imagen_url($d["imagen"] ?? "");
                    ?>

                    <?php if ($soloImagen): ?>

                        <a href="<?= e($d["enlace"] ?? '#'); ?>" class="side-card only-image">
                            <img src="<?= e($imgDestacado); ?>" alt="Acceso destacado">
                        </a>

                    <?php else: ?>

                        <a href="<?= e($d["enlace"] ?? '#'); ?>"
                           class="side-card"
                           style="<?= !empty($imgDestacado) ? "background-image:url('" . e($imgDestacado) . "')" : ""; ?>">

                            <?php if (!empty($d["subtitulo"])): ?>
                                <span><?= e($d["subtitulo"]); ?></span>
                            <?php endif; ?>

                            <?php if (!empty($d["titulo"])): ?>
                                <strong><?= e($d["titulo"]); ?></strong>
                            <?php endif; ?>

                        </a>

                    <?php endif; ?>

                <?php endforeach; ?>
            </aside>

        </div>
    </section>

    <?php if (!empty($publicacionesInstagram)): ?>
        <section class="container section instagram-section">
            <div class="section-header">
                <h2>Últimas Publicaciones en Redes Sociales</h2>
            </div>

            <div class="instagram-grid">
                <?php foreach ($publicacionesInstagram as $post): ?>
                    <a href="<?= e($post["permalink"] ?? '#'); ?>" target="_blank" class="instagram-card">
                        <img src="<?= e($post["media_url"] ?? ''); ?>" alt="Instagram">
                        <p><?= e(substr($post["caption"] ?? "", 0, 90)); ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($publicacionesFacebook)): ?>
        <section class="container section facebook-section">
            <div class="section-header">
                <h2>Últimas Publicaciones en Redes Sociales</h2>
            </div>

            <div class="instagram-grid">
                <?php foreach ($publicacionesFacebook as $post): ?>
                    <a href="<?= e($post["permalink_url"] ?? '#'); ?>" target="_blank" class="instagram-card">

                        <?php if (!empty($post["full_picture"])): ?>
                            <img src="<?= e($post["full_picture"]); ?>" alt="Facebook">
                        <?php endif; ?>

                        <p><?= e(substr($post["message"] ?? "Ver publicación en Facebook", 0, 120)); ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="container section services">
        <div class="section-header">
            <h2>Servicios Destacados</h2>
        </div>

        <div class="service-grid">
            <?php foreach ($servicios as $servicio): ?>
                <div class="service-card">
                    <?php if (!empty($servicio["imagen"])): ?>
                        <img src="<?= e(imagen_url($servicio["imagen"])); ?>" 
                             alt="<?= e($servicio["titulo"]); ?>">
                    <?php endif; ?>

                    <h3><?= e($servicio["titulo"]); ?></h3>
                    <p><?= e($servicio["descripcion"]); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container section contact" id="contacto">
        <div class="section-header">
            <h2>Contacto</h2>
        </div>

        <div class="contact-grid">
            <div>
                <h3><?= e($contacto["nombre"] ?? "Hospital de Curepto"); ?></h3>
                <p>Entregando salud y cuidado de calidad para todos los ciudadanos.</p>
                <p><strong>Teléfono:</strong> <?= e($contacto["telefono"] ?? ""); ?></p>
                <p><strong>Dirección:</strong> <?= e($contacto["direccion"] ?? ""); ?></p>
                <p><strong>Correo:</strong> <?= e($contacto["correo"] ?? ""); ?></p>
            </div>

            <div>
                <h3>Ubicación</h3>
                <div class="map-box">
                    <?php
                    $ubicacion = trim($contacto["mapa"] ?? "");

                    if (!empty($ubicacion) && strpos($ubicacion, ",") !== false):
                        $coords = explode(",", $ubicacion);
                        $lat = trim($coords[0]);
                        $lng = trim($coords[1]);
                    ?>
                        <iframe
                            src="https://maps.google.com/maps?q=<?= urlencode($lat); ?>,<?= urlencode($lng); ?>&t=&z=16&ie=UTF8&iwloc=&output=embed"
                            loading="lazy"
                            style="border:0; width:100%; height:100%; min-height:250px;"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

</main>

<footer class="footer">
    <div class="container footer-content">

        <div>
            <h3>Hospital de Curepto</h3>
            <p>Servicio de Salud Maule</p>
        </div>

      <p>
    © 2026 Hospital de Curepto. Todos los derechos reservados.
      </p>

        <div class="footer-social">
            <?php foreach ($redes as $red): ?>
                <a href="<?= e($red["enlace"] ?? '#'); ?>"
                   class="footer-social-btn <?= e(strtolower($red["nombre"] ?? '')); ?>"
                   target="_blank"
                   aria-label="<?= e($red["nombre"] ?? ''); ?>">

                    <span><?= e($red["icono"] ?? ''); ?></span>
                    <span><?= e($red["nombre"] ?? ''); ?></span>
                </a>
            <?php endforeach; ?>
        </div>

    </div>
</footer>
<script>
let slideIndex = 0;
const slides = document.querySelectorAll(".carousel-slide");
const dots = document.querySelectorAll(".dot");

function showSlide(index) {
    if (slides.length === 0) return;

    slides.forEach(slide => slide.classList.remove("active"));
    dots.forEach(dot => dot.classList.remove("active"));

    slideIndex = (index + slides.length) % slides.length;

    slides[slideIndex].classList.add("active");

    if (dots[slideIndex]) {
        dots[slideIndex].classList.add("active");
    }
}

function moveSlide(direction) {
    showSlide(slideIndex + direction);
}

function currentSlide(index) {
    showSlide(index);
}

if (slides.length > 0) {
    setInterval(() => {
        moveSlide(1);
    }, 6000);
}
</script>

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

        /* Evita que el clic llegue al documento */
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

    document.addEventListener("click", function () {
        cerrarMenu();
    });

    window.addEventListener("resize", function () {
        if (window.innerWidth > 768) {
            cerrarMenu();
        }
    });

});
</script>
</body>
</html>