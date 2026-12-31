<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

$user = requireIntranet();
$pdo = db();

$nombreUsuario = mb_convert_case((string)($user['nombre'] ?: $user['usuario'] ?: 'Funcionario'), MB_CASE_TITLE, 'UTF-8');
$runUsuario = (string)($user['rut'] ?: $user['usuario'] ?: 'Sin RUN');
$fechaActual = date('d/m/Y');

$cursosActivos = $pdo->query(
    'SELECT c.*, cat.nombre AS categoria_nombre
     FROM campus_cursos c
     LEFT JOIN campus_categorias cat ON cat.id = c.categoria_id
     WHERE c.activo = 1
     ORDER BY c.orden ASC, c.id DESC'
)->fetchAll();

$categorias = $pdo->query(
    'SELECT cat.*,
            (SELECT COUNT(*) FROM campus_cursos c WHERE c.categoria_id = cat.id AND c.activo = 1) AS total_cursos
     FROM campus_categorias cat
     WHERE cat.activo = 1
     ORDER BY cat.orden ASC, cat.id ASC'
)->fetchAll();

$stmtCerts = $pdo->prepare(
    "SELECT cert.id, cert.curso_id, cert.codigo_certificado, DATE_FORMAT(cert.fecha_emision, '%Y-%m-%d') AS fecha_emision, c.titulo
     FROM campus_certificados cert
     INNER JOIN campus_cursos c ON c.id = cert.curso_id
     WHERE cert.usuario_run = ?
     ORDER BY cert.fecha_emision DESC, cert.id DESC"
);
$stmtCerts->execute([$runUsuario]);
$certificados = $stmtCerts->fetchAll();

$stmtAprob = $pdo->prepare(
    'SELECT COUNT(DISTINCT curso_id) FROM campus_resultados WHERE usuario_run = ? AND aprobado = 1'
);
$stmtAprob->execute([$runUsuario]);
$totalAprobados = (int)$stmtAprob->fetchColumn();

$totalActivos = count($cursosActivos);
$totalCertificados = count($certificados);
$avanceGeneral = $totalActivos > 0 ? min(100, (int)round(($totalAprobados / $totalActivos) * 100)) : 0;

$catalogThemes = ['theme-pink', 'theme-teal', 'theme-blue', 'theme-navy'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Virtual - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/intranet.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/campus.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/intranet_modern.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/campus_modern.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
</head>

<body>

<header class="topbar intranet-topbar">
    <div class="container intranet-nav">
        <a href="<?= e(urlLocal('campus.php')) ?>" class="brand intranet-brand">
            <img class="brand-img" src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="Hospital de Curepto">
            <h2 class="intranet-title">Campus Virtual</h2>
        </a>

        <nav class="intranet-desktop-links" aria-label="Navegación de Campus Virtual">
            <a href="#aprendizaje">Mi aprendizaje</a>
            <a href="#catalogo">Catálogo</a>
            <a href="#certificados">Certificados</a>
            <a href="<?= e(urlLocal('intranet.php')) ?>">Intranet</a>
        </nav>

        <a href="<?= e(urlLocal('intranet.php')) ?>" class="intranet-logout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Volver a Intranet</span>
        </a>

        <button type="button"
                class="intranet-menu-toggle"
                id="intranetMenuToggle"
                aria-label="Abrir menú"
                aria-expanded="false">
            ☰
        </button>

        <nav class="intranet-mobile-drawer" id="intranetMobileDrawer">
            <a href="#aprendizaje">Mi aprendizaje</a>
            <a href="#catalogo">Catálogo de cursos</a>
            <a href="#certificados">Certificados</a>
            <a href="<?= e(urlLocal('intranet.php')) ?>">Volver a Intranet</a>
            <a href="<?= e(urlLocal('logout.php')) ?>" class="drawer-danger">Cerrar sesión</a>
        </nav>
    </div>
</header>

<main class="campus-main">

    <section class="container campus-hero-modern">
        <div>
            <span class="campus-pill">Capacitación funcionaria · Hospital de Curepto</span>

            <h1>Bienvenido/a, <?= e($nombreUsuario) ?></h1>

            <p class="campus-hero-subtitle">
                Completa tus capacitaciones institucionales, rinde evaluaciones en línea y descarga tus certificados acreditados.
            </p>

            <div class="campus-hero-actions">
                <a href="#aprendizaje" class="campus-btn-primary">Continuar aprendizaje</a>
                <a href="#catalogo" class="campus-btn-secondary">Ver catálogo</a>
            </div>
        </div>

        <div class="campus-profile-card">
            <span>Funcionario/a</span>
            <strong><?= e($nombreUsuario) ?></strong>
            <small>RUN: <?= e($runUsuario) ?></small>
            <small>Fecha: <?= e($fechaActual) ?></small>
        </div>
    </section>

    <section class="container campus-kpis" aria-label="Resumen de capacitación">
        <div class="campus-kpi">
            <span class="kpi-icon-box pink" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </span>
            <div class="campus-kpi-body">
                <span>Cursos activos</span>
                <strong><?= $totalActivos ?></strong>
            </div>
        </div>

        <div class="campus-kpi">
            <span class="kpi-icon-box teal" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
            </span>
            <div class="campus-kpi-body">
                <span>Cursos aprobados</span>
                <strong><?= $totalAprobados ?></strong>
            </div>
        </div>

        <div class="campus-kpi">
            <span class="kpi-icon-box blue" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </span>
            <div class="campus-kpi-body">
                <span>Certificados</span>
                <strong><?= $totalCertificados ?></strong>
            </div>
        </div>

        <div class="campus-kpi">
            <span class="kpi-icon-box navy" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            </span>
            <div class="campus-kpi-body">
                <span>Avance general</span>
                <strong><?= $avanceGeneral ?>%</strong>
            </div>
        </div>
    </section>

    <section class="container campus-layout" id="aprendizaje">

        <div class="campus-learning">
            <div class="campus-section-title">
                <h2>Mi aprendizaje</h2>
                <p>Continúa tus cursos activos y revisa tu avance.</p>
            </div>

            <div class="learning-filter-bar" id="learningFilterBar" style="display:none;">
                <span>Mostrando área: <strong id="learningFilterName"></strong></span>
                <button type="button" class="learning-filter-reset" id="learningFilterReset">Ver todos</button>
            </div>

            <?php if (!empty($cursosActivos)): ?>

                <?php foreach ($cursosActivos as $curso): ?>
                    <div class="learning-card" data-category-id="<?= (int)$curso['categoria_id'] ?>">
                        <div class="learning-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                        </div>

                        <div class="learning-content">
                            <span class="learning-tag">
                                <?= e($curso['categoria_nombre'] ?: 'Capacitación disponible') ?>
                            </span>

                            <h3><?= e($curso['titulo'] ?? '') ?></h3>

                            <p><?= e($curso['descripcion'] ?: 'Curso disponible para realizar.') ?></p>

                            <div class="campus-progress">
                                <div class="campus-progress-info">
                                    <span>Avance</span>
                                    <strong>0%</strong>
                                </div>

                                <div class="campus-progress-bar">
                                    <div style="width:0%;"></div>
                                </div>
                            </div>
                        </div>

                        <a href="<?= e(urlLocal('curso.php?id=' . (int)$curso['id'])) ?>" class="campus-btn-secondary small">
                            Comenzar →
                        </a>
                    </div>
                <?php endforeach; ?>

                <div class="learning-card" id="learningFilterEmpty" style="display:none;">
                    <div class="learning-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="learning-content">
                        <span class="learning-tag">Sin cursos pendientes en esta área</span>
                        <h3>No hay cursos activos asignados en esta categoría</h3>
                        <p>Puedes revisar las demás áreas o volver a ver todos los cursos disponibles.</p>
                    </div>
                </div>

            <?php else: ?>

                <div class="learning-card">
                    <div class="learning-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>

                    <div class="learning-content">
                        <span class="learning-tag">Al día</span>
                        <h3>No tienes cursos pendientes</h3>
                        <p>Actualmente has completado los cursos asignados o no hay cursos activos disponibles.</p>
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <aside class="campus-achievements">
            <div class="campus-section-title">
                <h2>Mis logros</h2>
                <p>Resumen de avance funcionario.</p>
            </div>

            <div class="achievement-card">
                <span class="achievement-icon-box kpi-icon-box teal" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                </span>
                <div>
                    <strong><?= $totalAprobados ?> cursos aprobados</strong>
                    <small>Avance institucional registrado</small>
                </div>
            </div>

            <div class="achievement-card">
                <span class="achievement-icon-box kpi-icon-box blue" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </span>
                <div>
                    <strong><?= $totalCertificados ?> certificados</strong>
                    <small>Disponibles luego de aprobar cursos</small>
                </div>
            </div>

            <div class="achievement-card">
                <span class="achievement-icon-box kpi-icon-box pink" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </span>
                <div>
                    <strong><?= $avanceGeneral ?>% avance general</strong>
                    <small>Continúa para completar tu ruta</small>
                </div>
            </div>
        </aside>

    </section>

    <section class="container campus-catalog" id="catalogo">
        <div class="campus-section-title">
            <h2>Catálogo de capacitación</h2>
            <p>Explora las áreas de aprendizaje institucional y filtra tus cursos por temática.</p>
        </div>

        <div class="catalog-grid">
            <?php if (!empty($categorias)): ?>

                <?php foreach ($categorias as $idx => $cat):
                    $catKey = mb_strtolower((string)($cat['nombre'] ?? '') . ' ' . (string)($cat['descripcion'] ?? ''));
                    if (str_contains($catKey, 'calidad') || str_contains($catKey, 'iaas')) {
                        $themeClass = 'theme-pink';
                    } elseif (str_contains($catKey, 'trato') || str_contains($catKey, 'humaniz') || str_contains($catKey, 'amigo')) {
                        $themeClass = 'theme-teal';
                    } elseif (str_contains($catKey, 'informaci') || str_contains($catKey, 'digital') || str_contains($catKey, 'datos') || str_contains($catKey, 'clave')) {
                        $themeClass = 'theme-blue';
                    } else {
                        $themeClass = $catalogThemes[$idx % count($catalogThemes)];
                    }
                    $totalCatCursos = (int)($cat['total_cursos'] ?? 0);
                ?>
                    <a href="#aprendizaje"
                       class="catalog-card <?= e($themeClass) ?>"
                       data-filter-cat="<?= (int)$cat['id'] ?>"
                       data-filter-name="<?= e($cat['nombre'] ?? '') ?>">

                        <div class="catalog-card-banner" aria-hidden="true">
                            <span class="catalog-emblem">
                                <?php if (str_contains($catKey, 'calidad') || str_contains($catKey, 'iaas')): ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                <?php elseif (str_contains($catKey, 'trato') || str_contains($catKey, 'humaniz') || str_contains($catKey, 'usuario')): ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                                <?php elseif (str_contains($catKey, 'informaci') || str_contains($catKey, 'datos') || str_contains($catKey, 'digital') || str_contains($catKey, 'clave')): ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <?php elseif (str_contains($catKey, 'salud') || str_contains($catKey, 'clínic') || str_contains($catKey, 'clinic') || str_contains($catKey, 'urgencia')): ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                                <?php else: ?>
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                <?php endif; ?>
                            </span>
                            <span class="catalog-banner-meta">
                                <?= $totalCatCursos > 0 ? ($totalCatCursos . ' ' . ($totalCatCursos === 1 ? 'curso' : 'cursos')) : 'Área formativa' ?>
                            </span>
                        </div>

                        <div class="catalog-card-body">
                            <div>
                                <h3><?= e($cat['nombre'] ?? '') ?></h3>
                                <p><?= e($cat['descripcion'] ?? '') ?></p>
                            </div>

                            <div class="catalog-card-footer">
                                <span class="catalog-cta">
                                    <span>Explorar área</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </span>
                            </div>
                        </div>

                    </a>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="catalog-card theme-navy">
                    <div class="catalog-card-banner" aria-hidden="true">
                        <span class="catalog-emblem">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        </span>
                    </div>
                    <div class="catalog-card-body">
                        <div>
                            <h3>Sin categorías</h3>
                            <p>Aún no existen categorías activas en el campus.</p>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </section>

    <section class="container campus-certificates" id="certificados">
        <div class="campus-section-title">
            <h2>Mis certificados</h2>
            <p>Certificados disponibles luego de aprobar capacitaciones.</p>
        </div>

        <div class="certificate-list">

            <?php if (!empty($certificados)): ?>

                <?php foreach ($certificados as $cert): ?>
                    <div class="certificate-item">
                        <span aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                        </span>

                        <div>
                            <strong><?= e($cert['titulo'] ?? '') ?></strong>
                            <small>Emitido: <?= e(formatFecha($cert['fecha_emision'] ?? '')) ?></small>
                        </div>

                        <div class="certificate-actions">
                            <a href="<?= e(urlLocal('certificado.php?id=' . (int)$cert['id'])) ?>" target="_blank" rel="noopener noreferrer">Ver</a>
                            <a href="<?= e(urlLocal('certificado.php?id=' . (int)$cert['id'])) ?>" target="_blank" rel="noopener noreferrer">Descargar</a>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="certificate-item">
                    <span aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </span>

                    <div>
                        <strong>Sin certificados disponibles</strong>
                        <small>Cuando apruebes cursos, tus certificados aparecerán aquí listos para descargar.</small>
                    </div>

                    <a href="#aprendizaje">Ver cursos</a>
                </div>

            <?php endif; ?>

        </div>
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

        drawer.querySelectorAll("a").forEach(function (a) { a.addEventListener("click", cerrar); });
        drawer.addEventListener("click", function (e) { e.stopPropagation(); });
        document.addEventListener("click", cerrar);
        window.addEventListener("resize", function () {
            if (window.innerWidth > 1024) cerrar();
        });
    }

    const catalogLinks = document.querySelectorAll(".catalog-card[data-filter-cat]");
    const learningCards = document.querySelectorAll(".learning-card[data-category-id]");
    const filterBar = document.getElementById("learningFilterBar");
    const filterName = document.getElementById("learningFilterName");
    const filterReset = document.getElementById("learningFilterReset");
    const filterEmpty = document.getElementById("learningFilterEmpty");

    function applyCategoryFilter(catId, catName) {
        if (!learningCards.length) return;
        let visible = 0;

        learningCards.forEach(function (card) {
            const matches = !catId || card.getAttribute("data-category-id") === String(catId);
            card.style.display = matches ? "" : "none";
            if (matches) visible++;
        });

        if (filterBar && filterName) {
            if (catId) {
                filterName.textContent = catName || "";
                filterBar.style.display = "flex";
            } else {
                filterBar.style.display = "none";
            }
        }

        if (filterEmpty) filterEmpty.style.display = catId && visible === 0 ? "" : "none";

        catalogLinks.forEach(function (link) {
            const isSelected = catId && link.getAttribute("data-filter-cat") === String(catId);
            link.classList.toggle("is-active", Boolean(isSelected));
        });
    }

    catalogLinks.forEach(function (link) {
        link.addEventListener("click", function (e) {
            e.preventDefault();
            const catId = link.getAttribute("data-filter-cat");
            const catName = link.getAttribute("data-filter-name");
            applyCategoryFilter(catId, catName);
            document.getElementById("aprendizaje")?.scrollIntoView({ behavior: "smooth", block: "start" });
        });
    });

    if (filterReset) {
        filterReset.addEventListener("click", function () {
            applyCategoryFilter(null, "");
        });
    }
});
</script>
</body>
</html>
