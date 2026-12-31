<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

sendSecurityHeaders();
$pdo = db();

$todasNoticias = $pdo->query("SELECT id, titulo, resumen, contenido, imagen, categoria, color_tag, DATE_FORMAT(fecha, '%Y-%m-%d') AS fecha, activo FROM noticias WHERE activo = 1 ORDER BY fecha DESC, id DESC")->fetchAll();

$idParam = (int)($_GET['id'] ?? 0);
$noticia = null;
$indiceActual = -1;

if ($idParam > 0) {
    foreach ($todasNoticias as $idx => $n) {
        if ((int)$n['id'] === $idParam) {
            $noticia = $n;
            $indiceActual = $idx;
            break;
        }
    }
} elseif (!empty($todasNoticias)) {
    $noticia = $todasNoticias[0];
    $indiceActual = 0;
}

if (!$noticia) {
    http_response_code(404);
    header('Location: ' . urlLocal('index.php#noticias'));
    exit;
}

$noticiaSiguiente = ($indiceActual > 0) ? $todasNoticias[$indiceActual - 1] : null;
$noticiaAnterior = ($indiceActual >= 0 && $indiceActual < count($todasNoticias) - 1) ? $todasNoticias[$indiceActual + 1] : null;

$relacionadas = array_values(array_filter(
    $todasNoticias,
    static fn(array $n): bool => (int)$n['id'] !== (int)$noticia['id']
));
$relacionadas = array_slice($relacionadas, 0, 3);

$contacto = $pdo->query('SELECT id, nombre, direccion, telefono, correo, mapa FROM contacto ORDER BY id ASC LIMIT 1')->fetch() ?: [
    'nombre' => 'Hospital de Curepto',
    'telefono' => '',
    'correo' => '',
];

$imgNoticia = imagenUrl($noticia['imagen'] ?? '');
$categoriaNoticia = trim((string)($noticia['categoria'] ?: 'Institucional'));
$tiempoLectura = calcularTiempoLectura((string)($noticia['contenido'] ?: $noticia['resumen'] ?: ''));

$parrafosRaw = preg_split('/\r?\n\s*\r?\n/', (string)($noticia['contenido'] ?? '')) ?: [];
$parrafos = array_values(array_filter(array_map('trim', $parrafosRaw), static fn(string $p): bool => $p !== ''));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($noticia['titulo']) ?> - Hospital de Curepto</title>
    <meta name="description" content="<?= e($noticia['resumen'] ?? '') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/noticia_editorial.css?v=1')) ?>">
</head>

<body class="noticia-page">

<div class="reading-progress-track" aria-hidden="true">
    <div class="reading-progress-bar" id="readingProgressBar"></div>
</div>

<header class="topbar">
    <div class="container nav-container">
        <a href="<?= e(urlLocal('index.php')) ?>" class="brand">
            <img class="brand-img" src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="Hospital de Curepto">
        </a>

        <button class="menu-toggle"
                id="menuToggle"
                aria-label="Abrir menú"
                aria-expanded="false">
            ☰
        </button>

        <nav class="menu" id="menuPrincipal">
            <a href="<?= e(urlLocal('index.php')) ?>">Inicio</a>
            <a href="<?= e(urlLocal('quienessomos.php')) ?>">¿Quiénes somos?</a>
            <a href="<?= e(urlLocal('index.php#noticias')) ?>">Noticias</a>
            <a href="<?= e(urlLocal('galeria.php')) ?>">Galería</a>
            <a href="<?= e(urlLocal('index.php#contacto')) ?>">Contacto</a>
            <a href="<?= e(urlLocal('login.php')) ?>" class="login-icon" aria-label="Panel de Administración">👤</a>
        </nav>
    </div>
</header>

<main class="container noticia-main">

    <header class="editorial-header">
        <nav class="editorial-breadcrumb" aria-label="Ruta de navegación">
            <a href="<?= e(urlLocal('index.php')) ?>">Inicio</a>
            <span class="editorial-breadcrumb-sep" aria-hidden="true">/</span>
            <a href="<?= e(urlLocal('index.php#noticias')) ?>">Noticias</a>
            <span class="editorial-breadcrumb-sep" aria-hidden="true">/</span>
            <span class="editorial-breadcrumb-current"><?= e($categoriaNoticia) ?></span>
        </nav>

        <div class="editorial-meta-line">
            <span class="editorial-category-text"><?= e($categoriaNoticia) ?></span>
            <span class="editorial-meta-sep" aria-hidden="true">·</span>
            <time datetime="<?= e($noticia['fecha'] ?? '') ?>"><?= e(formatFecha($noticia['fecha'] ?? '')) ?></time>
            <span class="editorial-meta-sep" aria-hidden="true">·</span>
            <span><?= (int)$tiempoLectura ?> min de lectura</span>
        </div>

        <h1 class="editorial-title"><?= e($noticia['titulo']) ?></h1>

        <?php if (!empty($noticia['resumen'])): ?>
            <p class="editorial-deck"><?= e($noticia['resumen']) ?></p>
        <?php endif; ?>

        <div class="editorial-utility-bar">
            <div class="editorial-byline">
                <span class="editorial-byline-emblem" aria-hidden="true">
                    <img src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="">
                </span>
                <div class="editorial-byline-text">
                    <span class="editorial-byline-author">Hospital de Curepto</span>
                    <span class="editorial-byline-role">Comunicaciones Institucionales · Servicio de Salud Maule</span>
                </div>
            </div>

            <div class="editorial-tools">
                <div class="editorial-font-group" role="group" aria-label="Ajustar tamaño del texto">
                    <button type="button" class="editorial-font-btn" id="btnFontDown" aria-label="Reducir tamaño de letra">A-</button>
                    <button type="button" class="editorial-font-btn" id="btnFontUp" aria-label="Aumentar tamaño de letra">A+</button>
                </div>

                <button type="button" class="editorial-tool-btn" id="btnCompartirNoticia">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="18" cy="5" r="3"></circle>
                        <circle cx="6" cy="12" r="3"></circle>
                        <circle cx="18" cy="19" r="3"></circle>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                    </svg>
                    <span id="labelCompartir">Copiar enlace</span>
                </button>

                <button type="button" class="editorial-tool-btn" id="btnImprimirNoticia">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    <span>Imprimir</span>
                </button>
            </div>
        </div>
    </header>

    <?php if ($imgNoticia !== ''): ?>
        <figure class="editorial-hero-figure">
            <div class="editorial-hero-frame"
                 id="heroImageTrigger"
                 tabindex="0"
                 role="button"
                 aria-label="Ampliar fotografía de la noticia">
                <img src="<?= e($imgNoticia) ?>"
                     alt="<?= e($noticia['titulo']) ?>"
                     referrerpolicy="no-referrer">
                <span class="editorial-zoom-hint" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <polyline points="9 21 3 21 3 15"></polyline>
                        <line x1="21" y1="3" x2="14" y2="10"></line>
                        <line x1="3" y1="21" x2="10" y2="14"></line>
                    </svg>
                    Ampliar fotografía
                </span>
            </div>
            <figcaption class="editorial-hero-caption">
                <span>Registro institucional · <?= e($noticia['titulo']) ?></span>
                <span>Hospital de Curepto · <?= e($categoriaNoticia) ?></span>
            </figcaption>
        </figure>
    <?php endif; ?>

    <div class="editorial-layout">
        <article class="editorial-article-body" id="cuerpoNoticia">
            <div class="editorial-prose" id="editorialProse">
                <?php if (!empty($parrafos)): ?>
                    <?php foreach ($parrafos as $p): ?>
                        <p><?= nl2brSafe($p) ?></p>
                    <?php endforeach; ?>
                <?php elseif (!empty($noticia['resumen'])): ?>
                    <p><?= e($noticia['resumen']) ?></p>
                <?php endif; ?>
            </div>

            <div class="editorial-article-footer">
                <?php if ($noticiaAnterior || $noticiaSiguiente): ?>
                    <nav class="editorial-prev-next" aria-label="Otras publicaciones">
                        <?php if ($noticiaAnterior): ?>
                            <a href="<?= e(urlLocal('noticia.php?id=' . (int)$noticiaAnterior['id'])) ?>" class="editorial-nav-card">
                                <span class="editorial-nav-label">← Noticia anterior</span>
                                <span class="editorial-nav-title"><?= e($noticiaAnterior['titulo']) ?></span>
                            </a>
                        <?php else: ?>
                            <div></div>
                        <?php endif; ?>

                        <?php if ($noticiaSiguiente): ?>
                            <a href="<?= e(urlLocal('noticia.php?id=' . (int)$noticiaSiguiente['id'])) ?>" class="editorial-nav-card is-next">
                                <span class="editorial-nav-label">Noticia siguiente →</span>
                                <span class="editorial-nav-title"><?= e($noticiaSiguiente['titulo']) ?></span>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

                <div class="editorial-back-row">
                    <a href="<?= e(urlLocal('index.php#noticias')) ?>" class="editorial-back-btn">
                        ← Volver a noticias
                    </a>

                    <a href="<?= e(urlLocal('galeria.php')) ?>" class="editorial-gallery-link">
                        Explorar galería fotográfica →
                    </a>
                </div>
            </div>
        </article>

        <aside class="editorial-sidebar" aria-label="Información de la publicación">
            <section class="editorial-side-block">
                <h2 class="editorial-side-title">Ficha de publicación</h2>
                <dl class="editorial-facts-list">
                    <div class="editorial-fact-row">
                        <dt>Sección</dt>
                        <dd><?= e($categoriaNoticia) ?></dd>
                    </div>
                    <div class="editorial-fact-row">
                        <dt>Fecha</dt>
                        <dd><?= e(formatFecha($noticia['fecha'] ?? '')) ?></dd>
                    </div>
                    <div class="editorial-fact-row">
                        <dt>Lectura</dt>
                        <dd><?= (int)$tiempoLectura ?> min</dd>
                    </div>
                    <div class="editorial-fact-row">
                        <dt>Fuente</dt>
                        <dd>Hospital de Curepto</dd>
                    </div>
                </dl>
            </section>

            <?php if (!empty($relacionadas)): ?>
                <section class="editorial-side-block">
                    <h2 class="editorial-side-title">También te puede interesar</h2>
                    <div class="editorial-side-news-list">
                        <?php foreach ($relacionadas as $rel): ?>
                            <a href="<?= e(urlLocal('noticia.php?id=' . (int)$rel['id'])) ?>" class="editorial-side-news-item">
                                <span class="editorial-side-thumb">
                                    <img src="<?= e(imagenUrl($rel['imagen'] ?? '')) ?>"
                                         alt="<?= e($rel['titulo'] ?? '') ?>"
                                         loading="lazy"
                                         referrerpolicy="no-referrer">
                                </span>
                                <span>
                                    <span class="editorial-side-news-meta"><?= e(formatFecha($rel['fecha'] ?? '')) ?></span>
                                    <span class="editorial-side-news-title"><?= e($rel['titulo'] ?? '') ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="editorial-side-block">
                <h2 class="editorial-side-title">Información a la comunidad</h2>
                <p class="editorial-contact-note">
                    ¿Tienes consultas sobre actividades, campañas o prestaciones del establecimiento?
                </p>
                <div class="editorial-contact-links">
                    <?php if (!empty($contacto['telefono'])): ?>
                        <a href="tel:<?= e(preg_replace('/[^+\d]/', '', (string)$contacto['telefono'])) ?>"><?= e($contacto['telefono']) ?></a>
                    <?php endif; ?>
                    <?php if (!empty($contacto['correo'])): ?>
                        <a href="mailto:<?= e($contacto['correo']) ?>"><?= e($contacto['correo']) ?></a>
                    <?php endif; ?>
                    <a href="<?= e(urlLocal('index.php#contacto')) ?>">Ver ubicación y horarios →</a>
                </div>
            </section>
        </aside>
    </div>

    <?php if (!empty($relacionadas)): ?>
        <section class="editorial-related-section" aria-labelledby="tituloOtrasNoticias">
            <div class="editorial-related-head">
                <h2 id="tituloOtrasNoticias">Otras noticias del Hospital</h2>
                <a href="<?= e(urlLocal('index.php#noticias')) ?>" class="editorial-gallery-link">Ver todas →</a>
            </div>

            <div class="editorial-related-grid">
                <?php foreach ($relacionadas as $rel): ?>
                    <a href="<?= e(urlLocal('noticia.php?id=' . (int)$rel['id'])) ?>" class="editorial-related-card">
                        <div class="editorial-related-media">
                            <img src="<?= e(imagenUrl($rel['imagen'] ?? '')) ?>"
                                 alt="<?= e($rel['titulo'] ?? '') ?>"
                                 loading="lazy"
                                 referrerpolicy="no-referrer">
                        </div>
                        <div class="editorial-related-body">
                            <div class="editorial-related-meta">
                                <span class="editorial-related-cat"><?= e($rel['categoria'] ?: 'Institucional') ?></span>
                                <span aria-hidden="true">·</span>
                                <span><?= e(formatFecha($rel['fecha'] ?? '')) ?></span>
                            </div>
                            <h3><?= e($rel['titulo'] ?? '') ?></h3>
                            <p><?= e($rel['resumen'] ?? '') ?></p>
                            <span class="editorial-related-cta">Leer noticia →</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

</main>

<footer class="footer">
    <div class="container footer-content">
        <div>
            <h3><?= e($contacto['nombre'] ?: 'Hospital de Curepto') ?></h3>
            <p>Servicio de Salud Maule</p>
        </div>

        <p>© 2026 Hospital de Curepto. Todos los derechos reservados.</p>
    </div>
</footer>

<?php if ($imgNoticia !== ''): ?>
    <div class="noticia-lightbox" id="noticiaLightbox" role="dialog" aria-modal="true" aria-label="Fotografía ampliada">
        <button type="button" class="noticia-lightbox-close" id="btnCerrarNoticiaLightbox" aria-label="Cerrar imagen">&times;</button>
        <div class="noticia-lightbox-inner" id="noticiaLightboxInner">
            <img src="<?= e($imgNoticia) ?>" alt="<?= e($noticia['titulo']) ?>" referrerpolicy="no-referrer">
            <p class="noticia-lightbox-caption"><?= e($noticia['titulo']) ?></p>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const menuToggle = document.getElementById("menuToggle");
    const menu = document.getElementById("menuPrincipal");
    if (menuToggle && menu) {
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
    }

    const progressBar = document.getElementById("readingProgressBar");
    const articleBody = document.getElementById("cuerpoNoticia");
    let progressRaf = 0;

    function updateReadingProgress() {
        progressRaf = 0;
        if (!progressBar || !articleBody) return;
        const rect = articleBody.getBoundingClientRect();
        const total = Math.max(articleBody.offsetHeight - window.innerHeight * 0.45, 1);
        const passed = Math.max(0, window.innerHeight * 0.35 - rect.top);
        const ratio = Math.max(0, Math.min(1, passed / total));
        progressBar.style.transform = "scaleX(" + ratio.toFixed(4) + ")";
    }

    window.addEventListener("scroll", function () {
        if (!progressRaf) progressRaf = window.requestAnimationFrame(updateReadingProgress);
    }, { passive: true });
    window.addEventListener("resize", updateReadingProgress, { passive: true });
    updateReadingProgress();

    const prose = document.getElementById("editorialProse");
    const btnDown = document.getElementById("btnFontDown");
    const btnUp = document.getElementById("btnFontUp");
    let fontSizePx = 17;

    function applyFontSize() {
        if (prose) prose.style.setProperty("--reading-size", fontSizePx + "px");
    }

    if (btnDown) {
        btnDown.addEventListener("click", function () {
            fontSizePx = Math.max(15, fontSizePx - 1.5);
            applyFontSize();
        });
    }
    if (btnUp) {
        btnUp.addEventListener("click", function () {
            fontSizePx = Math.min(22, fontSizePx + 1.5);
            applyFontSize();
        });
    }

    const btnCompartir = document.getElementById("btnCompartirNoticia");
    const labelCompartir = document.getElementById("labelCompartir");
    if (btnCompartir && labelCompartir) {
        btnCompartir.addEventListener("click", function () {
            const url = window.location.href;
            const onCopied = function () {
                btnCompartir.classList.add("is-copied");
                labelCompartir.textContent = "Enlace copiado";
                setTimeout(function () {
                    btnCompartir.classList.remove("is-copied");
                    labelCompartir.textContent = "Copiar enlace";
                }, 2200);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(onCopied).catch(function () {});
            } else {
                const ta = document.createElement("textarea");
                ta.value = url;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand("copy"); onCopied(); } catch (_) {}
                document.body.removeChild(ta);
            }
        });
    }

    const btnImprimir = document.getElementById("btnImprimirNoticia");
    if (btnImprimir) {
        btnImprimir.addEventListener("click", function () {
            window.print();
        });
    }

    const heroTrigger = document.getElementById("heroImageTrigger");
    const lightbox = document.getElementById("noticiaLightbox");
    const lightboxInner = document.getElementById("noticiaLightboxInner");
    const btnCerrarLb = document.getElementById("btnCerrarNoticiaLightbox");

    function abrirLightbox() {
        if (!lightbox) return;
        lightbox.classList.add("is-open");
        document.body.style.overflow = "hidden";
    }

    function cerrarLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove("is-open");
        document.body.style.overflow = "";
    }

    if (heroTrigger) {
        heroTrigger.addEventListener("click", abrirLightbox);
        heroTrigger.addEventListener("keydown", function (e) {
            if (e.key === "Enter" || e.key === " ") {
                e.preventDefault();
                abrirLightbox();
            }
        });
    }
    if (btnCerrarLb) btnCerrarLb.addEventListener("click", cerrarLightbox);
    if (lightbox) lightbox.addEventListener("click", cerrarLightbox);
    if (lightboxInner) {
        lightboxInner.addEventListener("click", function (e) {
            e.stopPropagation();
        });
    }
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && lightbox && lightbox.classList.contains("is-open")) {
            cerrarLightbox();
        }
    });
});
</script>
</body>
</html>
