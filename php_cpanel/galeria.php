<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

sendSecurityHeaders();
$pdo = db();

$tieneColumnaVistas = tablaTieneColumna($pdo, 'galeria', 'vistas');

if ($tieneColumnaVistas) {
    $galeria = $pdo->query('SELECT id, titulo, categoria, descripcion, imagen, COALESCE(vistas, 0) AS vistas, activo FROM galeria WHERE activo = 1 ORDER BY id DESC')->fetchAll();
} else {
    $galeria = $pdo->query('SELECT id, titulo, categoria, descripcion, imagen, 0 AS vistas, activo FROM galeria WHERE activo = 1 ORDER BY id DESC')->fetchAll();
}

$videos = $pdo->query('SELECT id, titulo, categoria, descripcion, youtube_url, youtube_id, activo FROM videos_galeria WHERE activo = 1 ORDER BY id DESC')->fetchAll();

// Top 5 imágenes más vistas (desempate por más recientes)
$topMasVistas = $galeria;
usort($topMasVistas, static function (array $a, array $b): int {
    $diff = (int)($b['vistas'] ?? 0) - (int)($a['vistas'] ?? 0);
    if ($diff !== 0) {
        return $diff;
    }
    return (int)($b['id'] ?? 0) - (int)($a['id'] ?? 0);
});
$topMasVistas = array_slice($topMasVistas, 0, 5);

// Categorías únicas ordenadas
$catMap = [];
foreach ($galeria as $g) {
    $c = trim((string)($g['categoria'] ?? ''));
    if ($c !== '') {
        $catMap[mb_strtolower($c)] = $c;
    }
}
foreach ($videos as $v) {
    $c = trim((string)($v['categoria'] ?? ''));
    if ($c !== '') {
        $catMap[mb_strtolower($c)] = $c;
    }
}
$categorias = array_values($catMap);
sort($categorias, SORT_NATURAL | SORT_FLAG_CASE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galería - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/galeria.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/galeria_mosaico.css?v=4')) ?>">

    <style>
        .galeria-vacio {
            display: none;
            background: #fff;
            padding: 35px;
            border-radius: 20px;
            text-align: center;
            color: #4A4A4A;
            box-shadow: 0 10px 25px rgba(10,19,45,.08);
        }

        .ver-mas-wrap {
            text-align: center;
            margin-top: 10px;
            margin-bottom: 60px;
        }

        .btn-ver-mas {
            border: none;
            background: #0A132D;
            color: #fff;
            padding: 14px 28px;
            border-radius: 999px;
            font-weight: 800;
            cursor: pointer;
            font-size: 15px;
            box-shadow: 0 12px 25px rgba(10,19,45,.16);
            transition: transform 180ms cubic-bezier(0.16, 1, 0.3, 1);
        }

        .btn-ver-mas:hover {
            transform: translateY(-1px);
        }
    </style>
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

    <section class="galeria-hero">
        <div class="container">
            <span>Hospital de Curepto</span>
            <h1>Galería</h1>
            <p>Registro visual de nuestras actividades, campañas e hitos institucionales.</p>
        </div>
    </section>

    <?php if (!empty($topMasVistas)): ?>
        <section class="container galeria-mosaico-section" aria-labelledby="tituloTop5">
            <div class="mosaico-header">
                <div class="mosaico-heading-group">
                    <span class="mosaico-kicker">Selección destacada</span>
                    <h2 id="tituloTop5">Top 5 · Imágenes más vistas</h2>
                    <p>Los registros fotográficos que más han despertado el interés de nuestra comunidad y equipos de salud.</p>
                </div>

                <div class="mosaico-header-meta">
                    <span class="mosaico-summary-text"><?= count($galeria) ?> fotografías en archivo</span>
                    <button type="button" class="mosaico-jump-btn" id="btnVerMasVistasCatalogo">
                        Ver todas por vistas
                    </button>
                </div>
            </div>

            <div class="top5-bento-grid" id="top5Mosaic">
                <?php foreach ($topMasVistas as $idx => $item):
                    $rankNum = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
                    $imgTop = imagenUrl($item['imagen'] ?? '');
                    $catTop = trim((string)($item['categoria'] ?: 'Sin categoría'));
                    $vistasTop = (int)($item['vistas'] ?? 0);
                ?>
                    <article class="top5-tile top5-tile--rank-<?= (int)($idx + 1) ?> js-photo-trigger"
                             style="--stack-index: <?= (int)$idx ?>;"
                             tabindex="0"
                             role="button"
                             aria-label="Ver fotografía número <?= (int)($idx + 1) ?>: <?= e($item['titulo'] ?? '') ?>"
                             data-id="<?= (int)$item['id'] ?>"
                             data-src="<?= e($imgTop) ?>"
                             data-titulo="<?= e($item['titulo'] ?? '') ?>"
                             data-categoria="<?= e($catTop) ?>"
                             data-descripcion="<?= e($item['descripcion'] ?? '') ?>"
                             data-vistas="<?= $vistasTop ?>">

                        <img class="top5-tile-img"
                             src="<?= e($imgTop) ?>"
                             alt="<?= e($item['titulo'] ?? '') ?>"
                             loading="<?= $idx === 0 ? 'eager' : 'lazy' ?>"
                             referrerpolicy="no-referrer">

                        <div class="top5-tile-scrim" aria-hidden="true"></div>

                        <span class="top5-tile-rank" aria-label="Puesto <?= (int)($idx + 1) ?>"><?= e($rankNum) ?></span>

                        <span class="top5-tile-expand" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="15 3 21 3 21 9"></polyline>
                                <polyline points="9 21 3 21 3 15"></polyline>
                                <line x1="21" y1="3" x2="14" y2="10"></line>
                                <line x1="3" y1="21" x2="10" y2="14"></line>
                            </svg>
                        </span>

                        <div class="top5-tile-content">
                            <div class="top5-tile-meta">
                                <span><?= e($catTop) ?></span>
                                <span class="top5-meta-sep" aria-hidden="true">·</span>
                                <span class="top5-meta-views">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <span data-vista-id="<?= (int)$item['id'] ?>"><?= number_format($vistasTop, 0, ',', '.') ?></span> vistas
                                </span>
                            </div>

                            <h3 class="top5-tile-title"><?= e($item['titulo'] ?? '') ?></h3>

                            <?php if ($idx === 0 && !empty($item['descripcion'])): ?>
                                <p class="top5-tile-desc"><?= e($item['descripcion']) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="container" id="catalogoGaleria">
        <div class="galeria-filtros galeria-filtros--modern">
            <div class="filtro-grupo">
                <label for="filtroCategoria">Categoría / evento</label>
                <select id="filtroCategoria">
                    <option value="todas">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= e(mb_strtolower($cat)) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filtro-grupo">
                <label for="buscadorGaleria">Buscar</label>
                <input type="text" id="buscadorGaleria" placeholder="Buscar por título o descripción...">
            </div>

            <div class="filtro-grupo">
                <label for="ordenGaleria">Ordenar fotografías</label>
                <select id="ordenGaleria">
                    <option value="recientes">Más recientes</option>
                    <option value="vistas">Más vistas</option>
                </select>
            </div>

            <div class="contador-galeria">
                <span id="contadorItems">0</span> elementos
            </div>
        </div>
    </section>

    <section class="container galeria-section galeria-section--catalog">
        <div class="section-header">
            <h2>Catálogo fotográfico</h2>
            <p class="section-header-sub">Haz clic en cualquier imagen para verla en pantalla completa.</p>
        </div>

        <div class="galeria-grid" id="gridFotos">
            <?php foreach ($galeria as $index => $item):
                $imgGaleria = imagenUrl($item['imagen'] ?? '');
                $categoria = trim((string)($item['categoria'] ?: 'Sin categoría'));
                $textoBusqueda = mb_strtolower(trim(($item['titulo'] ?? '') . ' ' . ($item['descripcion'] ?? '') . ' ' . $categoria));
                $vistasItem = (int)($item['vistas'] ?? 0);
            ?>
                <article class="galeria-card galeria-card--modern item-filtrable js-photo-trigger"
                         tabindex="0"
                         role="button"
                         aria-label="Abrir imagen: <?= e($item['titulo'] ?? '') ?>"
                         data-id="<?= (int)$item['id'] ?>"
                         data-order="<?= (int)$index ?>"
                         data-vistas="<?= $vistasItem ?>"
                         data-categoria="<?= e(mb_strtolower($categoria)) ?>"
                         data-categoria-label="<?= e($categoria) ?>"
                         data-titulo="<?= e($item['titulo'] ?? '') ?>"
                         data-descripcion="<?= e($item['descripcion'] ?? '') ?>"
                         data-search="<?= e($textoBusqueda) ?>"
                         data-src="<?= e($imgGaleria) ?>">

                    <img src="<?= e($imgGaleria) ?>"
                         alt="<?= e($item['titulo'] ?? '') ?>"
                         loading="lazy"
                         referrerpolicy="no-referrer">

                    <div class="galeria-info">
                        <div class="galeria-card-meta">
                            <span><?= e($categoria) ?></span>
                            <span aria-hidden="true">·</span>
                            <span><strong data-vista-id="<?= (int)$item['id'] ?>"><?= number_format($vistasItem, 0, ',', '.') ?></strong> vistas</span>
                        </div>
                        <h3><?= e($item['titulo'] ?? '') ?></h3>

                        <?php if (!empty($item['descripcion'])): ?>
                            <p><?= e($item['descripcion']) ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container galeria-section">
        <div class="section-header">
            <h2>Videos destacados</h2>
        </div>

        <div class="videos-grid" id="gridVideos">
            <?php foreach ($videos as $video):
                $categoriaVideo = trim((string)($video['categoria'] ?: 'Sin categoría'));
                $textoBusquedaVideo = mb_strtolower(trim(($video['titulo'] ?? '') . ' ' . ($video['descripcion'] ?? '') . ' ' . $categoriaVideo));
                $ytId = extraerYoutubeId($video['youtube_id'] ?: ($video['youtube_url'] ?? ''));
            ?>
                <article class="video-card video-card--modern item-filtrable"
                         data-categoria="<?= e(mb_strtolower($categoriaVideo)) ?>"
                         data-search="<?= e($textoBusquedaVideo) ?>">

                    <a href="https://www.youtube.com/watch?v=<?= e(rawurlencode($ytId)) ?>" target="_blank" rel="noopener noreferrer">
                        <img src="https://img.youtube.com/vi/<?= e(rawurlencode($ytId)) ?>/hqdefault.jpg"
                             alt="<?= e($video['titulo'] ?? '') ?>"
                             loading="lazy"
                             referrerpolicy="no-referrer">
                    </a>

                    <div class="video-info">
                        <div class="video-meta-line"><?= e($categoriaVideo) ?></div>
                        <h3><?= e($video['titulo'] ?? '') ?></h3>
                        <p><?= e($video['descripcion'] ?? '') ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container galeria-section">
        <div class="galeria-vacio" id="mensajeVacio">
            <h3>No se encontraron resultados</h3>
            <p>Prueba con otra categoría o cambia el texto de búsqueda.</p>
        </div>
    </section>

    <section class="container ver-mas-wrap">
        <button id="btnVerMas" class="btn-ver-mas" type="button">
            Ver más
        </button>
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

<div id="modalImagen"
     class="modal-img modal-img--modern"
     role="dialog"
     aria-modal="true"
     aria-labelledby="lightboxTitulo">
    <button type="button" class="lightbox-close-btn" id="btnCerrarLightbox" aria-label="Cerrar imagen">&times;</button>

    <div class="lightbox-shell" id="lightboxShell">
        <div class="lightbox-stage">
            <button type="button" class="lightbox-nav-btn prev" id="btnPrevLightbox" aria-label="Imagen anterior">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </button>

            <img id="imagenGrande" src="" alt="Imagen ampliada" referrerpolicy="no-referrer">

            <button type="button" class="lightbox-nav-btn next" id="btnNextLightbox" aria-label="Imagen siguiente">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </div>

        <div class="lightbox-caption">
            <div class="lightbox-caption-main">
                <div class="lightbox-meta">
                    <span id="lightboxCategoria"></span>
                    <span aria-hidden="true">·</span>
                    <span><strong id="lightboxVistas">0</strong> vistas</span>
                </div>
                <h3 id="lightboxTitulo"></h3>
                <p id="lightboxDescripcion"></p>
            </div>
            <div class="lightbox-counter" id="lightboxContador"></div>
        </div>
    </div>
</div>

<script>
(function () {
    const endpointVista = <?= json_encode(urlLocal('galeria_vista.php'), JSON_UNESCAPED_SLASHES) ?>;
    const modal = document.getElementById("modalImagen");
    const shell = document.getElementById("lightboxShell");
    const imgGrande = document.getElementById("imagenGrande");
    const lbCategoria = document.getElementById("lightboxCategoria");
    const lbVistas = document.getElementById("lightboxVistas");
    const lbTitulo = document.getElementById("lightboxTitulo");
    const lbDescripcion = document.getElementById("lightboxDescripcion");
    const lbContador = document.getElementById("lightboxContador");
    const btnCerrar = document.getElementById("btnCerrarLightbox");
    const btnPrev = document.getElementById("btnPrevLightbox");
    const btnNext = document.getElementById("btnNextLightbox");

    const gridFotos = document.getElementById("gridFotos");
    const filtroCategoria = document.getElementById("filtroCategoria");
    const buscadorGaleria = document.getElementById("buscadorGaleria");
    const ordenGaleria = document.getElementById("ordenGaleria");
    const btnVerMasVistasCatalogo = document.getElementById("btnVerMasVistasCatalogo");
    const contadorItems = document.getElementById("contadorItems");
    const mensajeVacio = document.getElementById("mensajeVacio");
    const btnVerMas = document.getElementById("btnVerMas");

    const vistasRegistradas = new Set();
    let listaActiva = [];
    let indiceActual = -1;

    function formatearNumero(n) {
        return Number(n || 0).toLocaleString("es-CL");
    }

    function actualizarVistasEnDom(id, nuevasVistas) {
        document.querySelectorAll('[data-vista-id="' + id + '"]').forEach(function (el) {
            el.textContent = formatearNumero(nuevasVistas);
        });
        document.querySelectorAll('.js-photo-trigger[data-id="' + id + '"]').forEach(function (card) {
            card.dataset.vistas = String(nuevasVistas);
        });
        if (indiceActual >= 0 && listaActiva[indiceActual] && String(listaActiva[indiceActual].dataset.id) === String(id)) {
            lbVistas.textContent = formatearNumero(nuevasVistas);
        }
    }

    function registrarVista(id) {
        if (!id || vistasRegistradas.has(id)) return;
        vistasRegistradas.add(id);

        fetch(endpointVista + "?id=" + encodeURIComponent(id), {
            method: "POST",
            credentials: "same-origin",
            headers: { "Accept": "application/json" }
        })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (data && typeof data.vistas === "number") {
                    actualizarVistasEnDom(id, data.vistas);
                }
            })
            .catch(function () {});
    }

    function mostrarEnLightbox(idx) {
        if (!listaActiva.length) return;
        indiceActual = (idx + listaActiva.length) % listaActiva.length;
        const card = listaActiva[indiceActual];
        const id = card.dataset.id || "";
        const src = card.dataset.src || "";
        const titulo = card.dataset.titulo || "";
        const categoria = card.dataset.categoriaLabel || card.dataset.categoria || "";
        const descripcion = card.dataset.descripcion || "";
        const vistas = Number(card.dataset.vistas || 0);

        imgGrande.src = src;
        imgGrande.alt = titulo || "Imagen ampliada";
        lbTitulo.textContent = titulo;
        lbCategoria.textContent = categoria;
        lbDescripcion.textContent = descripcion;
        lbDescripcion.style.display = descripcion ? "" : "none";
        lbVistas.textContent = formatearNumero(vistas);
        lbContador.textContent = (indiceActual + 1) + " / " + listaActiva.length;

        const mostrarNav = listaActiva.length > 1;
        btnPrev.style.display = mostrarNav ? "inline-flex" : "none";
        btnNext.style.display = mostrarNav ? "inline-flex" : "none";

        modal.style.display = "flex";
        document.body.style.overflow = "hidden";
        registrarVista(id);
    }

    function abrirDesdeElemento(el) {
        const esMosaico = Boolean(el.closest("#top5Mosaic"));
        const selector = esMosaico
            ? "#top5Mosaic .js-photo-trigger"
            : "#gridFotos .js-photo-trigger";
        listaActiva = Array.from(document.querySelectorAll(selector)).filter(function (node) {
            return node.style.display !== "none";
        });
        const idx = listaActiva.indexOf(el);
        mostrarEnLightbox(idx >= 0 ? idx : 0);
    }

    function cerrarImagen() {
        modal.style.display = "none";
        document.body.style.overflow = "";
    }

    document.querySelectorAll(".js-photo-trigger").forEach(function (el) {
        el.addEventListener("click", function () {
            abrirDesdeElemento(el);
        });
        el.addEventListener("keydown", function (e) {
            if (e.key === "Enter" || e.key === " ") {
                e.preventDefault();
                abrirDesdeElemento(el);
            }
        });
    });

    btnCerrar.addEventListener("click", cerrarImagen);
    btnPrev.addEventListener("click", function (e) {
        e.stopPropagation();
        mostrarEnLightbox(indiceActual - 1);
    });
    btnNext.addEventListener("click", function (e) {
        e.stopPropagation();
        mostrarEnLightbox(indiceActual + 1);
    });
    shell.addEventListener("click", function (e) {
        e.stopPropagation();
    });
    modal.addEventListener("click", cerrarImagen);

    document.addEventListener("keydown", function (e) {
        if (modal.style.display !== "flex") return;
        if (e.key === "Escape") cerrarImagen();
        if (e.key === "ArrowLeft") mostrarEnLightbox(indiceActual - 1);
        if (e.key === "ArrowRight") mostrarEnLightbox(indiceActual + 1);
    });

    /* --- Filtrado, ordenamiento por vistas y paginación --- */
    const porPagina = 12;
    let paginaActual = 1;

    function aplicarOrdenFotos() {
        if (!gridFotos || !ordenGaleria) return;
        const modo = ordenGaleria.value;
        const cards = Array.from(gridFotos.querySelectorAll(".galeria-card"));

        cards.sort(function (a, b) {
            if (modo === "vistas") {
                const diff = Number(b.dataset.vistas || 0) - Number(a.dataset.vistas || 0);
                if (diff !== 0) return diff;
            }
            return Number(a.dataset.order || 0) - Number(b.dataset.order || 0);
        });

        cards.forEach(function (card) {
            gridFotos.appendChild(card);
        });
    }

    function filtrarGaleria() {
        aplicarOrdenFotos();

        const categoria = filtroCategoria.value.toLowerCase();
        const busqueda = buscadorGaleria.value.toLowerCase().trim();
        const items = document.querySelectorAll(".item-filtrable");

        const filtrados = [];

        items.forEach(function (item) {
            const itemCategoria = item.dataset.categoria || "";
            const itemSearch = item.dataset.search || "";

            const coincideCategoria = categoria === "todas" || itemCategoria === categoria;
            const coincideBusqueda = busqueda === "" || itemSearch.includes(busqueda);

            item.style.display = "none";

            if (coincideCategoria && coincideBusqueda) {
                filtrados.push(item);
            }
        });

        const total = filtrados.length;
        const fin = paginaActual * porPagina;

        filtrados.slice(0, fin).forEach(function (item) {
            item.style.display = "";
        });

        contadorItems.textContent = total;
        mensajeVacio.style.display = total === 0 ? "block" : "none";
        btnVerMas.style.display = fin < total ? "inline-flex" : "none";

        actualizarIndicesPilaFotos();
        programarProfundidadPila();
    }

    /* --- Efecto de apilado al deslizar (solo tablet y celular <= 1024px) --- */
    const top5Mosaic = document.getElementById("top5Mosaic");
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let stackRafId = 0;

    function obtenerFotosVisibles() {
        if (!gridFotos) return [];
        return Array.from(gridFotos.querySelectorAll(".galeria-card")).filter(function (card) {
            return card.style.display !== "none";
        });
    }

    function obtenerTop5Tiles() {
        if (!top5Mosaic) return [];
        return Array.from(top5Mosaic.querySelectorAll(".top5-tile"));
    }

    function actualizarIndicesPilaFotos() {
        const visibles = obtenerFotosVisibles();
        visibles.forEach(function (card, idx) {
            card.style.setProperty("--stack-index", String(idx));
        });
    }

    function limpiarListaPila(cards) {
        cards.forEach(function (card) {
            card.style.transform = "";
            card.style.filter = "";
        });
    }

    function limpiarProfundidadPila() {
        limpiarListaPila(obtenerTop5Tiles());
        if (gridFotos) {
            limpiarListaPila(Array.from(gridFotos.querySelectorAll(".galeria-card")));
        }
    }

    function aplicarProfundidadGrupo(cards) {
        if (cards.length < 2) {
            limpiarListaPila(cards);
            return;
        }

        const rects = cards.map(function (card) {
            return card.getBoundingClientRect();
        });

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
            const brightness = 1 - progress * 0.07;

            cards[i].style.transform = progress > 0.005 ? "scale(" + scale.toFixed(4) + ")" : "";
            cards[i].style.filter = progress > 0.005 ? "brightness(" + brightness.toFixed(3) + ")" : "";
        }
    }

    function actualizarProfundidadPila() {
        stackRafId = 0;
        if (window.innerWidth > 1024 || reduceMotion.matches) {
            limpiarProfundidadPila();
            return;
        }

        aplicarProfundidadGrupo(obtenerTop5Tiles());
        aplicarProfundidadGrupo(obtenerFotosVisibles());
    }

    function programarProfundidadPila() {
        if (!stackRafId) {
            stackRafId = window.requestAnimationFrame(actualizarProfundidadPila);
        }
    }

    window.addEventListener("scroll", programarProfundidadPila, { passive: true });
    window.addEventListener("resize", programarProfundidadPila, { passive: true });

    btnVerMas.addEventListener("click", function () {
        paginaActual++;
        filtrarGaleria();
    });

    filtroCategoria.addEventListener("change", function () {
        paginaActual = 1;
        filtrarGaleria();
    });

    buscadorGaleria.addEventListener("input", function () {
        paginaActual = 1;
        filtrarGaleria();
    });

    if (ordenGaleria) {
        ordenGaleria.addEventListener("change", function () {
            paginaActual = 1;
            filtrarGaleria();
        });
    }

    if (btnVerMasVistasCatalogo && ordenGaleria) {
        btnVerMasVistasCatalogo.addEventListener("click", function () {
            ordenGaleria.value = "vistas";
            paginaActual = 1;
            filtrarGaleria();
            document.getElementById("catalogoGaleria")?.scrollIntoView({ behavior: "smooth" });
        });
    }

    filtrarGaleria();
})();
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

    menuToggle.addEventListener("click", function (e) {
        e.stopPropagation();
        const abierto = menu.classList.toggle("menu-open");
        menuToggle.textContent = abierto ? "✕" : "☰";
        menuToggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú");
        menuToggle.setAttribute("aria-expanded", abierto ? "true" : "false");
    });

    document.querySelectorAll("#menuPrincipal a").forEach(function (item) {
        item.addEventListener("click", cerrarMenu);
    });

    menu.addEventListener("click", function (e) {
        e.stopPropagation();
    });

    document.addEventListener("click", cerrarMenu);

    window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) cerrarMenu();
    });
});
</script>
</body>
</html>
