<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

sendSecurityHeaders();
$pdo = db();

$heroes = $pdo->query('SELECT id, titulo, subtitulo, texto_boton, enlace_boton, imagen, orden, activo FROM inicio_hero WHERE activo = 1 ORDER BY orden ASC, id DESC')->fetchAll();
$accesos = $pdo->query('SELECT id, titulo, descripcion, icono, imagen, enlace, orden, activo FROM inicio_accesos WHERE activo = 1 ORDER BY orden ASC, id DESC')->fetchAll();
$noticias = $pdo->query("SELECT id, titulo, resumen, contenido, imagen, categoria, color_tag, DATE_FORMAT(fecha, '%Y-%m-%d') AS fecha, activo FROM noticias WHERE activo = 1 ORDER BY fecha DESC, id DESC")->fetchAll();
$destacados = $pdo->query('SELECT id, titulo, subtitulo, imagen, enlace, orden, activo FROM accesos_destacados WHERE activo = 1 ORDER BY orden ASC, id DESC')->fetchAll();
$servicios = $pdo->query('SELECT id, titulo, descripcion, imagen, orden, activo FROM servicios WHERE activo = 1 ORDER BY orden ASC, id DESC')->fetchAll();
$redes = $pdo->query('SELECT id, nombre, icono, enlace, activo FROM redes_sociales WHERE activo = 1 ORDER BY id ASC')->fetchAll();

$contacto = $pdo->query('SELECT id, nombre, direccion, telefono, correo, mapa FROM contacto ORDER BY id ASC LIMIT 1')->fetch() ?: [
    'nombre' => 'Hospital de Curepto',
    'direccion' => '',
    'telefono' => '',
    'correo' => '',
    'mapa' => '',
];

// Publicaciones de Instagram (validación numérica estricta del ID + Bearer header)
$publicacionesInstagram = [];
try {
    $igConfig = $pdo->query('SELECT instagram_id, access_token, activo FROM instagram_config ORDER BY id ASC LIMIT 1')->fetch();
    if (
        is_array($igConfig)
        && (int)($igConfig['activo'] ?? 0) === 1
        && preg_match('/^\d{5,30}$/', trim((string)($igConfig['instagram_id'] ?? '')))
        && trim((string)($igConfig['access_token'] ?? '')) !== ''
    ) {
        $igId = trim((string)$igConfig['instagram_id']);
        $igToken = trim((string)$igConfig['access_token']);
        $igUrl = 'https://graph.facebook.com/v21.0/' . rawurlencode($igId) . '/media?fields=id,caption,media_url,permalink,media_type,thumbnail_url&limit=6';
        $igRes = httpGetJson($igUrl, ['Authorization: Bearer ' . $igToken], 5);
        if (is_array($igRes) && !empty($igRes['data']) && is_array($igRes['data'])) {
            foreach ($igRes['data'] as $post) {
                $media = (string)($post['media_type'] === 'VIDEO' ? ($post['thumbnail_url'] ?? '') : ($post['media_url'] ?? ''));
                $permalink = (string)($post['permalink'] ?? '');
                if (isSafeHttpUrl($media) && isSafeHttpUrl($permalink)) {
                    $publicacionesInstagram[] = [
                        'media_url' => $media,
                        'permalink' => $permalink,
                        'caption' => (string)($post['caption'] ?? ''),
                    ];
                }
            }
        }
    }
} catch (Throwable) {
    $publicacionesInstagram = [];
}

// Publicaciones de Facebook (validación numérica estricta del ID + Bearer header)
$publicacionesFacebook = [];
try {
    $fbConfig = $pdo->query('SELECT page_id, access_token, activo FROM facebook_config ORDER BY id ASC LIMIT 1')->fetch();
    if (
        is_array($fbConfig)
        && (int)($fbConfig['activo'] ?? 0) === 1
        && preg_match('/^\d{5,30}$/', trim((string)($fbConfig['page_id'] ?? '')))
        && trim((string)($fbConfig['access_token'] ?? '')) !== ''
    ) {
        $pageId = trim((string)$fbConfig['page_id']);
        $fbToken = trim((string)$fbConfig['access_token']);
        $fbUrl = 'https://graph.facebook.com/v21.0/' . rawurlencode($pageId) . '/posts?fields=id,message,full_picture,permalink_url&limit=6';
        $fbRes = httpGetJson($fbUrl, ['Authorization: Bearer ' . $fbToken], 5);
        if (is_array($fbRes) && !empty($fbRes['data']) && is_array($fbRes['data'])) {
            foreach ($fbRes['data'] as $post) {
                $permalink = (string)($post['permalink_url'] ?? '');
                $picture = (string)($post['full_picture'] ?? '');
                if (isSafeHttpUrl($permalink)) {
                    $publicacionesFacebook[] = [
                        'permalink_url' => $permalink,
                        'full_picture' => isSafeHttpUrl($picture) ? $picture : '',
                        'message' => (string)($post['message'] ?? ''),
                    ];
                }
            }
        }
    }
} catch (Throwable) {
    $publicacionesFacebook = [];
}

$noticiasPorPagina = 4;
$noticiasPaginas = array_chunk($noticias, $noticiasPorPagina);
$tieneSliderNoticias = count($noticiasPaginas) > 1;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital de Curepto - Inicio</title>
    <meta name="description" content="Portal institucional, Intranet, Campus Virtual y Panel Administrativo del Hospital de Curepto.">
    <meta property="og:title" content="Hospital de Curepto">
    <meta property="og:description" content="Portal institucional, Intranet, Campus Virtual y Panel Administrativo del Hospital de Curepto.">

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/instagram.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/noticias_slider.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/noticias_stack.css?v=1')) ?>">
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
        <a href="#noticias">Noticias</a>
        <a href="<?= e(urlLocal('galeria.php')) ?>">Galería</a>
        <a href="#contacto">Contacto</a>
        <a href="<?= e(urlLocal('login.php')) ?>"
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
            <div class="carousel-slide <?= $i === 0 ? 'active' : '' ?>">
                <img src="<?= e(imagenUrl($hero['imagen'] ?? '')) ?>"
                     alt="<?= e($hero['titulo'] ?? '') ?>">

                <div class="carousel-content">
                    <span class="tag">Hospital de Curepto</span>
                    <h1><?= e($hero['titulo'] ?? '') ?></h1>
                    <p><?= e($hero['subtitulo'] ?? '') ?></p>

                    <?php if (!empty($hero['texto_boton'])):
                        $heroHref = enlaceUrl($hero['enlace_boton'] ?? '#');
                        $heroExt = str_starts_with($heroHref, 'http');
                    ?>
                        <a href="<?= e($heroHref) ?>"
                           <?= $heroExt ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                           class="btn btn-primary">
                            <?= e($hero['texto_boton']) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <button class="carousel-btn prev" onclick="moveSlide(-1)">❮</button>
        <button class="carousel-btn next" onclick="moveSlide(1)">❯</button>

        <div class="carousel-dots">
            <?php foreach ($heroes as $i => $hero): ?>
                <button class="dot <?= $i === 0 ? 'active' : '' ?>" onclick="currentSlide(<?= (int)$i ?>)"></button>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if (!empty($accesos)): ?>
    <section class="container quick-links">
        <?php foreach ($accesos as $acceso): ?>
            <a href="<?= e(enlaceUrl($acceso['enlace'] ?? '#')) ?>" class="quick-card">

                <?php if (!empty($acceso['imagen'])): ?>
                    <img src="<?= e(imagenUrl($acceso['imagen'])) ?>"
                         alt="<?= e($acceso['titulo'] ?? '') ?>"
                         class="quick-img">
                <?php else: ?>
                    <span class="quick-icon"><?= e($acceso['icono'] ?? '') ?></span>
                    <div>
                        <h3><?= e($acceso['titulo'] ?? '') ?></h3>
                        <p><?= e($acceso['descripcion'] ?? '') ?></p>
                    </div>
                <?php endif; ?>

            </a>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="container section" id="noticias">
        <div class="home-layout">

            <div class="main-news">
                <div class="section-header <?= $tieneSliderNoticias ? 'news-header-bar' : '' ?>">
                    <h2>Noticias Destacadas</h2>

                    <?php if ($tieneSliderNoticias): ?>
                        <div class="news-slider-controls" aria-label="Navegar noticias destacadas">
                            <button type="button"
                                    class="news-slider-btn"
                                    id="newsPrevBtn"
                                    aria-label="Noticias anteriores">❮</button>
                            <span class="news-slider-counter" id="newsCounter">1 / <?= count($noticiasPaginas) ?></span>
                            <button type="button"
                                    class="news-slider-btn"
                                    id="newsNextBtn"
                                    aria-label="Siguientes noticias">❯</button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($tieneSliderNoticias): ?>
                    <div class="news-slider-viewport" id="newsSliderViewport">
                        <div class="news-slider-track" id="newsSliderTrack">
                            <?php foreach ($noticiasPaginas as $pageIdx => $grupo): ?>
                                <div class="news-slider-page">
                                    <div class="news-grid">
                                        <?php foreach ($grupo as $itemIdx => $noticia):
                                            $stackIdx = $pageIdx * $noticiasPorPagina + $itemIdx;
                                            $colorTag = preg_replace('/[^a-z0-9_-]/i', '', (string)($noticia['color_tag'] ?? 'default')) ?: 'default';
                                        ?>
                                            <article class="news-card" style="--stack-index: <?= (int)$stackIdx ?>;">
                                                <div class="news-image">
                                                    <span class="badge badge-<?= e($colorTag) ?>">
                                                        <?= e($noticia['categoria'] ?: 'General') ?>
                                                    </span>

                                                    <img src="<?= e(imagenUrl($noticia['imagen'] ?? '')) ?>"
                                                         alt="<?= e($noticia['titulo'] ?? '') ?>">
                                                </div>

                                                <div class="news-body">
                                                    <small><?= e(formatFecha($noticia['fecha'] ?? '')) ?></small>
                                                    <h3><?= e($noticia['titulo'] ?? '') ?></h3>
                                                    <p><?= e($noticia['resumen'] ?? '') ?></p>
                                                    <a href="<?= e(urlLocal('noticia.php?id=' . (int)$noticia['id'])) ?>" class="read-more">Leer más →</a>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="news-slider-dots" id="newsSliderDots" aria-label="Páginas de noticias">
                        <?php foreach ($noticiasPaginas as $idx => $_): ?>
                            <button type="button"
                                    class="news-slider-dot <?= $idx === 0 ? 'active' : '' ?>"
                                    data-page="<?= (int)$idx ?>"
                                    aria-label="Ir a página <?= (int)($idx + 1) ?> de noticias"></button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="news-grid">
                        <?php foreach ($noticias as $itemIdx => $noticia):
                            $colorTag = preg_replace('/[^a-z0-9_-]/i', '', (string)($noticia['color_tag'] ?? 'default')) ?: 'default';
                        ?>
                            <article class="news-card" style="--stack-index: <?= (int)$itemIdx ?>;">
                                <div class="news-image">
                                    <span class="badge badge-<?= e($colorTag) ?>">
                                        <?= e($noticia['categoria'] ?: 'General') ?>
                                    </span>

                                    <img src="<?= e(imagenUrl($noticia['imagen'] ?? '')) ?>"
                                         alt="<?= e($noticia['titulo'] ?? '') ?>">
                                </div>

                                <div class="news-body">
                                    <small><?= e(formatFecha($noticia['fecha'] ?? '')) ?></small>
                                    <h3><?= e($noticia['titulo'] ?? '') ?></h3>
                                    <p><?= e($noticia['resumen'] ?? '') ?></p>
                                    <a href="<?= e(urlLocal('noticia.php?id=' . (int)$noticia['id'])) ?>" class="read-more">Leer más →</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="side-access">
                <?php foreach ($destacados as $d):
                    $imgDestacado = imagenUrl($d['imagen'] ?? '');
                    $soloImagen = $imgDestacado !== '' && empty($d['titulo']) && empty($d['subtitulo']);
                    $destHref = enlaceUrl($d['enlace'] ?? '#');
                    $isExt = str_starts_with($destHref, 'http');
                ?>

                    <?php if ($soloImagen): ?>
                        <a href="<?= e($destHref) ?>"
                           <?= $isExt ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                           class="side-card only-image">
                            <img src="<?= e($imgDestacado) ?>" alt="Acceso destacado">
                        </a>
                    <?php else: ?>
                        <a href="<?= e($destHref) ?>"
                           <?= $isExt ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                           class="side-card"
                           <?= $imgDestacado !== '' ? 'style="background-image:url(\'' . e(str_replace("'", '%27', $imgDestacado)) . '\')"' : '' ?>>

                            <?php if (!empty($d['subtitulo'])): ?>
                                <span><?= e($d['subtitulo']) ?></span>
                            <?php endif; ?>

                            <?php if (!empty($d['titulo'])): ?>
                                <strong><?= e($d['titulo']) ?></strong>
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
                    <a href="<?= e(enlaceUrl($post['permalink'])) ?>" target="_blank" rel="noopener noreferrer" class="instagram-card">
                        <img src="<?= e(imagenUrl($post['media_url'])) ?>" alt="Instagram">
                        <p><?= e(mb_substr((string)$post['caption'], 0, 90)) ?></p>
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
                    <a href="<?= e(enlaceUrl($post['permalink_url'])) ?>" target="_blank" rel="noopener noreferrer" class="instagram-card">

                        <?php if (!empty($post['full_picture'])): ?>
                            <img src="<?= e(imagenUrl($post['full_picture'])) ?>" alt="Facebook">
                        <?php endif; ?>

                        <p><?= e(mb_substr((string)($post['message'] ?: 'Ver publicación en Facebook'), 0, 120)) ?></p>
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
                    <?php if (!empty($servicio['imagen'])): ?>
                        <img src="<?= e(imagenUrl($servicio['imagen'])) ?>"
                             alt="<?= e($servicio['titulo'] ?? '') ?>">
                    <?php endif; ?>

                    <h3><?= e($servicio['titulo'] ?? '') ?></h3>
                    <p><?= e($servicio['descripcion'] ?? '') ?></p>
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
                <h3><?= e($contacto['nombre'] ?: 'Hospital de Curepto') ?></h3>
                <p>Entregando salud y cuidado de calidad para todos los ciudadanos.</p>
                <p><strong>Teléfono:</strong> <?= e($contacto['telefono'] ?? '') ?></p>
                <p><strong>Dirección:</strong> <?= e($contacto['direccion'] ?? '') ?></p>
                <p><strong>Correo:</strong> <?= e($contacto['correo'] ?? '') ?></p>
            </div>

            <div>
                <h3>Ubicación</h3>
                <div class="map-box">
                    <?php
                    $ubicacion = trim((string)($contacto['mapa'] ?? ''));
                    if ($ubicacion !== '' && str_contains($ubicacion, ',')):
                        $coords = explode(',', $ubicacion, 2);
                        $lat = rawurlencode(trim($coords[0]));
                        $lng = rawurlencode(trim($coords[1]));
                    ?>
                        <iframe
                            src="https://maps.google.com/maps?q=<?= e($lat) ?>,<?= e($lng) ?>&t=&z=16&ie=UTF8&iwloc=&output=embed"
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
            <?php foreach ($redes as $red):
                $redKey = strtolower(trim((string)($red['nombre'] ?? '')));
                $redClass = preg_replace('/[^a-z0-9_-]/', '', $redKey);
            ?>
                <a href="<?= e(enlaceUrl($red['enlace'] ?? '#')) ?>"
                   class="footer-social-btn <?= e($redClass) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="<?= e($red['nombre'] ?? '') ?>">

                    <span>
                        <?php if (str_contains($redKey, 'instagram')): ?>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                            </svg>
                        <?php elseif (str_contains($redKey, 'whatsapp')): ?>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm5.82 14.01c-.25.7-1.43 1.34-1.99 1.42-.51.08-1.15.11-1.86-.12-.43-.14-.99-.32-1.7-.63-2.99-1.29-4.94-4.3-5.09-4.5-.15-.2-1.21-1.61-1.21-3.07 0-1.46.76-2.18 1.04-2.48.27-.3.59-.37.79-.37.2 0 .4 0 .57.01.18.01.43-.07.67.51.25.6.85 2.07.92 2.22.08.15.13.32.02.52-.1.2-.15.32-.3.5-.15.17-.31.38-.45.51-.15.15-.3.31-.13.61.17.3.77 1.27 1.66 2.06 1.14 1.02 2.1 1.33 2.4 1.48.3.15.47.12.65-.08.18-.2.74-.87.94-1.16.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.35.08.12.08.72-.17 1.42z"/>
                            </svg>
                        <?php elseif (str_contains($redKey, 'facebook')): ?>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/>
                            </svg>
                        <?php elseif (str_contains($redKey, 'youtube')): ?>
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.55 12 3.55 12 3.55s-7.5 0-9.38.5A3.02 3.02 0 0 0 .5 6.19C0 8.07 0 12 0 12s0 3.93.5 5.81a3.02 3.02 0 0 0 2.12 2.14c1.88.5 9.38.5 9.38.5s7.5 0 9.38-.5a3.02 3.02 0 0 0 2.12-2.14C24 15.93 24 12 24 12s0-3.93-.5-5.81zM9.55 15.57V8.43L15.82 12l-6.27 3.57z"/>
                            </svg>
                        <?php else: ?>
                            <?= e($red['icono'] ?? '') ?>
                        <?php endif; ?>
                    </span>
                    <span><?= e($red['nombre'] ?? '') ?></span>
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

<script>
document.addEventListener("DOMContentLoaded", function () {
    const viewport = document.getElementById("newsSliderViewport");
    const track = document.getElementById("newsSliderTrack");
    const prevBtn = document.getElementById("newsPrevBtn");
    const nextBtn = document.getElementById("newsNextBtn");
    const counter = document.getElementById("newsCounter");
    const dots = document.querySelectorAll("#newsSliderDots .news-slider-dot");

    if (!viewport || !track) return;

    const totalPages = track.querySelectorAll(".news-slider-page").length;
    if (totalPages <= 1) return;

    let currentPage = 0;

    function isMobileOrTablet() {
        return window.innerWidth <= 1024;
    }

    function updateNewsSlider(index) {
        currentPage = Math.max(0, Math.min(index, totalPages - 1));
        if (isMobileOrTablet()) {
            track.style.transform = "";
        } else {
            track.style.transform = `translateX(-${currentPage * 100}%)`;
        }

        if (counter) counter.textContent = `${currentPage + 1} / ${totalPages}`;
        if (prevBtn) prevBtn.disabled = currentPage === 0;
        if (nextBtn) nextBtn.disabled = currentPage === totalPages - 1;
        dots.forEach((dot, idx) => dot.classList.toggle("active", idx === currentPage));
    }

    if (prevBtn) prevBtn.addEventListener("click", () => updateNewsSlider(currentPage - 1));
    if (nextBtn) nextBtn.addEventListener("click", () => updateNewsSlider(currentPage + 1));
    dots.forEach((dot) => {
        dot.addEventListener("click", () => {
            const page = Number.parseInt(dot.getAttribute("data-page") || "0", 10);
            updateNewsSlider(page);
        });
    });

    let touchStartX = 0;
    let touchStartY = 0;
    let isSwiping = false;

    viewport.addEventListener("touchstart", (e) => {
        if (isMobileOrTablet() || e.touches.length !== 1) return;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
        isSwiping = true;
    }, { passive: true });

    viewport.addEventListener("touchend", (e) => {
        if (!isSwiping || isMobileOrTablet() || e.changedTouches.length !== 1) return;
        isSwiping = false;
        const deltaX = e.changedTouches[0].clientX - touchStartX;
        const deltaY = e.changedTouches[0].clientY - touchStartY;

        if (Math.abs(deltaX) > 45 && Math.abs(deltaX) > Math.abs(deltaY)) {
            if (deltaX < 0 && currentPage < totalPages - 1) updateNewsSlider(currentPage + 1);
            else if (deltaX > 0 && currentPage > 0) updateNewsSlider(currentPage - 1);
        }
    }, { passive: true });

    let mouseDown = false;
    let mouseStartX = 0;

    viewport.addEventListener("mousedown", (e) => {
        if (isMobileOrTablet() || e.target.closest("a, button")) return;
        mouseDown = true;
        mouseStartX = e.clientX;
    });

    window.addEventListener("mouseup", (e) => {
        if (!mouseDown) return;
        mouseDown = false;
        if (isMobileOrTablet()) return;
        const deltaX = e.clientX - mouseStartX;
        if (Math.abs(deltaX) > 60) {
            if (deltaX < 0 && currentPage < totalPages - 1) updateNewsSlider(currentPage + 1);
            else if (deltaX > 0 && currentPage > 0) updateNewsSlider(currentPage - 1);
        }
    });

    window.addEventListener("resize", () => updateNewsSlider(currentPage));
    updateNewsSlider(0);
});
</script>

<script>
(function () {
    const cards = Array.from(document.querySelectorAll("#noticias .news-card"));
    if (cards.length < 2) return;

    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let rafId = 0;

    function resetCards() {
        cards.forEach((card) => {
            card.style.transform = "";
            card.style.filter = "";
        });
    }

    function updateStackDepth() {
        rafId = 0;
        if (window.innerWidth > 1024 || reduceMotion.matches) {
            resetCards();
            return;
        }

        const rects = cards.map((card) => card.getBoundingClientRect());

        for (let i = 0; i < cards.length; i++) {
            if (i === cards.length - 1) {
                cards[i].style.transform = "";
                cards[i].style.filter = "";
                continue;
            }

            const cur = rects[i];
            const next = rects[i + 1];
            const cardHeight = Math.max(cur.height, 260);
            const overlapStart = cur.top + cardHeight;
            const overlapEnd = cur.top + 14;
            const rawProgress = (overlapStart - next.top) / Math.max(overlapStart - overlapEnd, 1);
            const progress = Math.max(0, Math.min(1, rawProgress));

            const scale = 1 - progress * 0.045;
            const brightness = 1 - progress * 0.06;

            cards[i].style.transform = progress > 0.005 ? `scale(${scale.toFixed(4)})` : "";
            cards[i].style.filter = progress > 0.005 ? `brightness(${brightness.toFixed(3)})` : "";
        }
    }

    function scheduleUpdate() {
        if (!rafId) rafId = window.requestAnimationFrame(updateStackDepth);
    }

    window.addEventListener("scroll", scheduleUpdate, { passive: true });
    window.addEventListener("resize", scheduleUpdate, { passive: true });
    updateStackDepth();
})();
</script>
</body>
</html>
