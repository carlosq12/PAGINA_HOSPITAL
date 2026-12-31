<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

$user = requireIntranet();
$pdo = db();

$hora = (int)date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches');
$nombreUsuario = mb_convert_case((string)($user['nombre'] ?: $user['usuario'] ?: 'Funcionario'), MB_CASE_TITLE, 'UTF-8');
$runUsuario = (string)($user['rut'] ?: 'No registrado');
$fechaActual = date('d/m/Y');

$accesosRapidos = [];
try {
    $accesosRapidos = $pdo->query('SELECT id, titulo, descripcion, icono, imagen, enlace, orden, activo FROM intranet_accesos_rapidos WHERE activo = 1 ORDER BY orden ASC, id DESC')->fetchAll();
} catch (Throwable $e) {
    $accesosRapidos = [];
}

$modulos = [];
try {
    $modulos = $pdo->query('SELECT id, titulo, descripcion, icono, imagen, enlace, orden, activo FROM intranet_modulos WHERE activo = 1 ORDER BY orden ASC, id DESC')->fetchAll();
} catch (Throwable $e) {
    $modulos = [];
}

$documentos = [];
try {
    $documentos = $pdo->query("SELECT id, titulo, descripcion, categoria, archivo, nombre_original, formato, tamano, DATE_FORMAT(fecha_actualizacion, '%Y-%m-%d') AS fecha_actualizacion, orden, activo FROM intranet_documentos WHERE activo = 1 ORDER BY orden ASC, id DESC")->fetchAll();
} catch (Throwable $e) {
    $documentos = [];
}

$catMap = [];
foreach ($documentos as $doc) {
    $cat = trim((string)($doc['categoria'] ?? ''));
    if ($cat !== '') {
        $catMap[mb_strtolower($cat)] = $cat;
    }
}
$categoriasDocumentos = array_values($catMap);
sort($categoriasDocumentos, SORT_NATURAL | SORT_FLAG_CASE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intranet - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/intranet.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/intranet_modern.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
</head>

<body>

<header class="topbar intranet-topbar">
    <div class="container intranet-nav">

        <a href="<?= e(urlLocal('intranet.php')) ?>" class="brand intranet-brand">
            <img class="brand-img" src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="Hospital de Curepto">
            <h2 class="intranet-title">Intranet Hospital de Curepto</h2>
        </a>

        <nav class="intranet-desktop-links" aria-label="Navegación de Intranet">
            <a href="<?= e(urlLocal('intranet.php')) ?>">Inicio</a>
            <?php if (!empty($modulos)): ?>
                <a href="#modulos">Módulos y Sistemas</a>
            <?php endif; ?>
            <a href="#documentos">Documentos</a>
            <a href="<?= e(urlLocal('campus.php')) ?>">Campus Virtual</a>
        </nav>

        <a href="<?= e(urlLocal('logout.php')) ?>" class="intranet-logout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>Salir</span>
        </a>

        <button type="button"
                class="intranet-menu-toggle"
                id="intranetMenuToggle"
                aria-label="Abrir menú"
                aria-expanded="false">
            ☰
        </button>

        <nav class="intranet-mobile-drawer" id="intranetMobileDrawer">
            <a href="<?= e(urlLocal('intranet.php')) ?>">Inicio Intranet</a>
            <?php if (!empty($modulos)): ?>
                <a href="#modulos">Módulos y Sistemas</a>
            <?php endif; ?>
            <a href="#documentos">Documentos y formatos</a>
            <a href="<?= e(urlLocal('campus.php')) ?>">Campus Virtual</a>
            <a href="<?= e(urlLocal('logout.php')) ?>" class="drawer-danger">Cerrar sesión</a>
        </nav>

    </div>
</header>

<main class="intranet-main">

    <section class="container intranet-welcome">

        <div class="welcome-text">
            <span class="intranet-tag">Acceso funcionario · Hospital de Curepto</span>

            <h1>
                <?= e($saludo) ?>,
                <?= e($nombreUsuario) ?>
            </h1>

            <p class="welcome-subtitle">
                Accede a tus sistemas internos, capacitación continua y descarga los formatos institucionales vigentes.
            </p>
        </div>

        <div class="user-panel">
            <span>Sesión activa</span>
            <strong><?= e($nombreUsuario) ?></strong>
            <small>RUN: <?= e($runUsuario) ?></small>
            <small>Fecha: <?= e($fechaActual) ?></small>
        </div>

    </section>

    <?php if (!empty($accesosRapidos)): ?>
    <section class="container featured-access" aria-label="Accesos rápidos">

        <?php foreach ($accesosRapidos as $acceso):
            $accKey = mb_strtolower((string)($acceso['titulo'] ?? '') . ' ' . (string)($acceso['enlace'] ?? ''));
            $hrefAcc = enlaceUrl($acceso['enlace'] ?? '#');
            $isExtAcc = str_starts_with($hrefAcc, 'http');
        ?>
            <a href="<?= e($hrefAcc) ?>"
               <?= $isExtAcc ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
               class="featured-card">

                <?php if (!empty($acceso['imagen'])): ?>
                    <img src="<?= e(imagenUrl($acceso['imagen'])) ?>"
                         alt="<?= e($acceso['titulo'] ?: 'Acceso rápido') ?>"
                         class="featured-img">
                <?php else: ?>
                    <span class="featured-icon-box" aria-hidden="true">
                        <?php if (!empty($acceso['icono'])): ?>
                            <?= e((string)$acceso['icono']) ?>
                        <?php elseif (str_contains($accKey, 'campus') || str_contains($accKey, 'curso') || str_contains($accKey, 'capacit')): ?>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                        <?php elseif (str_contains($accKey, 'correo') || str_contains($accKey, 'mail')): ?>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        <?php elseif (str_contains($accKey, 'sirh') || str_contains($accKey, 'personal') || str_contains($accKey, 'rrhh')): ?>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <?php else: ?>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <?php endif; ?>
                    </span>

                    <div>
                        <h3><?= e($acceso['titulo'] ?: 'Acceso') ?></h3>
                        <p><?= e($acceso['descripcion'] ?? '') ?></p>
                    </div>
                <?php endif; ?>

            </a>
        <?php endforeach; ?>

    </section>
    <?php endif; ?>

    <?php if (!empty($modulos)): ?>
    <section class="container intranet-layout" id="modulos" aria-label="Módulos y sistemas internos">

        <div class="section-title">
            <div>
                <h2>Módulos y Sistemas Internos</h2>
                <p>Plataformas, aplicaciones y herramientas institucionales para funcionarios del Hospital de Curepto.</p>
            </div>
            <span class="section-meta"><?= count($modulos) ?> <?= count($modulos) === 1 ? 'módulo' : 'módulos' ?></span>
        </div>

        <div class="intranet-grid">
            <?php foreach ($modulos as $mod):
                $hrefMod = enlaceUrl($mod['enlace'] ?? '#');
                $isExtMod = str_starts_with($hrefMod, 'http');
            ?>
                <a href="<?= e($hrefMod) ?>"
                   <?= $isExtMod ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                   class="intranet-card<?= !empty($mod['imagen']) ? ' has-image' : '' ?>">

                    <?php if (!empty($mod['imagen'])): ?>
                        <div class="intranet-card-media">
                            <img src="<?= e(imagenUrl($mod['imagen'])) ?>"
                                 alt="<?= e($mod['titulo'] ?: 'Módulo') ?>"
                                 class="module-img">
                        </div>
                        <?php if (!empty($mod['titulo']) || !empty($mod['descripcion'])): ?>
                            <div class="intranet-card-body">
                                <?php if (!empty($mod['titulo'])): ?>
                                    <h3><?= e((string)$mod['titulo']) ?></h3>
                                <?php endif; ?>
                                <?php if (!empty($mod['descripcion'])): ?>
                                    <p><?= e((string)$mod['descripcion']) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="intranet-card-icon" aria-hidden="true">
                            <?= e($mod['icono'] ?: '🏥') ?>
                        </div>
                        <div class="intranet-card-body">
                            <h3><?= e($mod['titulo'] ?: 'Módulo') ?></h3>
                            <?php if (!empty($mod['descripcion'])): ?>
                                <p><?= e((string)$mod['descripcion']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </a>
            <?php endforeach; ?>
        </div>

    </section>
    <?php endif; ?>

    <section class="container intranet-docs-section" id="documentos" aria-label="Documentos y formatos descargables">

        <div class="section-title">
            <div>
                <h2>Documentos y Formatos Tipo</h2>
                <p>Descarga las plantillas y formularios institucionales disponibles para todos los funcionarios.</p>
            </div>
        </div>

        <?php if (!empty($documentos)): ?>

            <div class="docs-toolbar">
                <div class="docs-search-wrap">
                    <span class="docs-search-icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                    <input type="search"
                           id="docsSearchInput"
                           class="docs-search-input"
                           placeholder="Buscar documento o formato..."
                           aria-label="Buscar documento o formato">
                </div>

                <?php if (count($categoriasDocumentos) > 1): ?>
                    <div class="docs-filter-group" role="tablist" aria-label="Filtrar documentos por categoría">
                        <button type="button" class="docs-filter-btn active" data-category="all">Todos</button>
                        <?php foreach ($categoriasDocumentos as $cat): ?>
                            <button type="button" class="docs-filter-btn" data-category="<?= e(mb_strtolower($cat)) ?>">
                                <?= e($cat) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="docs-panel" id="docsList">
                <?php foreach ($documentos as $doc):
                    $fmt = strtoupper((string)($doc['formato'] ?: 'DOC'));
                    $fmtClass = '';
                    if ($fmt === 'PDF') {
                        $fmtClass = 'fmt-pdf';
                    } elseif (in_array($fmt, ['DOC', 'DOCX', 'ODT', 'RTF'], true)) {
                        $fmtClass = 'fmt-word';
                    } elseif (in_array($fmt, ['XLS', 'XLSX', 'CSV', 'ODS'], true)) {
                        $fmtClass = 'fmt-sheet';
                    } elseif (in_array($fmt, ['PPT', 'PPTX'], true)) {
                        $fmtClass = 'fmt-slide';
                    }
                    $tamanoTxt = is_numeric($doc['tamano'] ?? null)
                        ? formatBytes((int)$doc['tamano'])
                        : ((string)($doc['tamano'] ?: '1 KB'));
                    $searchTxt = mb_strtolower(trim(($doc['titulo'] ?? '') . ' ' . ($doc['descripcion'] ?? '') . ' ' . ($doc['categoria'] ?? '') . ' ' . $fmt));
                ?>
                    <article class="doc-row"
                             data-category="<?= e(mb_strtolower((string)($doc['categoria'] ?? ''))) ?>"
                             data-search="<?= e($searchTxt) ?>">

                        <div class="doc-file-icon <?= e($fmtClass) ?>" aria-hidden="true">
                            <?php if ($fmtClass === 'fmt-sheet'): ?>
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                            <?php else: ?>
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            <?php endif; ?>
                        </div>

                        <div class="doc-body">
                            <h3><?= e($doc['titulo'] ?? '') ?></h3>
                            <?php if (!empty($doc['descripcion'])): ?>
                                <p><?= e($doc['descripcion']) ?></p>
                            <?php endif; ?>
                            <div class="doc-meta">
                                <span><?= e($doc['categoria'] ?: 'General') ?></span>
                                <span class="doc-meta-sep" aria-hidden="true">·</span>
                                <span class="doc-meta-fmt"><?= e($fmt) ?></span>
                                <span class="doc-meta-sep" aria-hidden="true">·</span>
                                <span><?= e($tamanoTxt) ?></span>
                                <?php if (!empty($doc['fecha_actualizacion'])): ?>
                                    <span class="doc-meta-sep" aria-hidden="true">·</span>
                                    <span>Actualizado <?= e(formatFecha($doc['fecha_actualizacion'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <a href="<?= e(urlLocal('intranet_documento.php?id=' . (int)$doc['id'])) ?>"
                           class="doc-download-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <span>Descargar</span>
                        </a>

                    </article>
                <?php endforeach; ?>

                <div class="docs-empty" id="docsNoResults" style="display:none;">
                    No se encontraron documentos que coincidan con tu búsqueda.
                </div>
            </div>

        <?php else: ?>

            <div class="docs-panel">
                <div class="docs-empty">
                    Aún no hay documentos tipo publicados. Los archivos que se suban desde el panel de administración aparecerán aquí para descarga inmediata.
                </div>
            </div>

        <?php endif; ?>

    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.getElementById("intranetMenuToggle");
    const drawer = document.getElementById("intranetMobileDrawer");
    if (toggle && drawer) {
        function cerrar() {
            drawer.classList.remove("menu-open");
            toggle.textContent = "☰";
            toggle.setAttribute("aria-label", "Abrir menú");
            toggle.setAttribute("aria-expanded", "false");
        }

        toggle.addEventListener("click", function (e) {
            e.stopPropagation();
            const abierto = drawer.classList.toggle("menu-open");
            toggle.textContent = abierto ? "✕" : "☰";
            toggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú");
            toggle.setAttribute("aria-expanded", abierto ? "true" : "false");
        });

        drawer.querySelectorAll("a").forEach(function (item) {
            item.addEventListener("click", cerrar);
        });

        drawer.addEventListener("click", function (e) { e.stopPropagation(); });
        document.addEventListener("click", cerrar);
        window.addEventListener("resize", function () {
            if (window.innerWidth > 1024) cerrar();
        });
    }

    const searchInput = document.getElementById("docsSearchInput");
    const filterButtons = document.querySelectorAll(".docs-filter-btn");
    const docRows = document.querySelectorAll("#docsList .doc-row");
    const noResults = document.getElementById("docsNoResults");

    let activeCategory = "all";

    function filterDocs() {
        if (!docRows.length) return;
        const query = (searchInput ? searchInput.value : "").trim().toLowerCase();
        let visible = 0;

        docRows.forEach(function (row) {
            const cat = row.getAttribute("data-category") || "";
            const haystack = row.getAttribute("data-search") || "";
            const matchesCat = activeCategory === "all" || cat === activeCategory;
            const matchesQuery = !query || haystack.includes(query);

            if (matchesCat && matchesQuery) {
                row.classList.remove("hidden");
                visible++;
            } else {
                row.classList.add("hidden");
            }
        });

        if (noResults) {
            noResults.style.display = visible === 0 ? "block" : "none";
        }
    }

    if (searchInput) searchInput.addEventListener("input", filterDocs);

    filterButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            filterButtons.forEach(function (b) { b.classList.remove("active"); });
            btn.classList.add("active");
            activeCategory = btn.getAttribute("data-category") || "all";
            filterDocs();
        });
    });
});
</script>
</body>
</html>
