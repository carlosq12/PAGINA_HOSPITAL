<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

$user = requireIntranet();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . urlLocal('campus.php'));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT c.*, cat.nombre AS categoria_nombre
     FROM campus_cursos c
     LEFT JOIN campus_categorias cat ON cat.id = c.categoria_id
     WHERE c.id = ? AND c.activo = 1
     LIMIT 1'
);
$stmt->execute([$id]);
$curso = $stmt->fetch();

if (!$curso) {
    header('Location: ' . urlLocal('campus.php'));
    exit;
}

$documentosCurso = [];
try {
    $stmtDocs = $pdo->prepare(
        "SELECT id, curso_id, titulo, descripcion, archivo, nombre_original, formato, tamano, DATE_FORMAT(fecha_actualizacion, '%Y-%m-%d') AS fecha_actualizacion, orden, activo
         FROM campus_curso_documentos
         WHERE curso_id = ? AND activo = 1
         ORDER BY orden ASC, id DESC"
    );
    $stmtDocs->execute([$id]);
    $documentosCurso = $stmtDocs->fetchAll();
} catch (Throwable) {
    $documentosCurso = [];
}

$nombreUsuario = mb_convert_case((string)($user['nombre'] ?: $user['usuario'] ?: 'Funcionario'), MB_CASE_TITLE, 'UTF-8');
$runUsuario = (string)($user['rut'] ?: $user['usuario'] ?: 'Sin RUN');
$tipoContenido = (string)($curso['tipo_contenido'] ?: 'texto');
$videoEmbed = convertirYoutubeEmbed($curso['video_url'] ?? '');

$tipoEtiquetas = [
    'video' => 'Video formativo',
    'pdf' => 'Documento PDF',
    'documento' => 'Documento de apoyo',
    'video_pdf' => 'Video y documento',
    'curso_interactivo' => 'Curso interactivo',
    'texto' => 'Lectura guiada',
];
$tipoLegible = $tipoEtiquetas[$tipoContenido] ?? ($tipoContenido ?: 'Capacitación');

$mapGrupoFormato = static function (?string $rawFmt): array {
    $f = strtoupper((string)($rawFmt ?: 'DOC'));
    if ($f === 'PDF') return ['key' => 'pdf', 'label' => 'PDF', 'cls' => 'fmt-pdf'];
    if (in_array($f, ['DOC', 'DOCX', 'ODT', 'RTF'], true)) return ['key' => 'word', 'label' => 'Word', 'cls' => 'fmt-word'];
    if (in_array($f, ['XLS', 'XLSX', 'CSV', 'ODS'], true)) return ['key' => 'sheet', 'label' => 'Planillas', 'cls' => 'fmt-sheet'];
    if (in_array($f, ['PPT', 'PPTX'], true)) return ['key' => 'slide', 'label' => 'Presentaciones', 'cls' => 'fmt-slide'];
    return ['key' => 'other', 'label' => 'Otros', 'cls' => ''];
};

$gruposUnicos = [];
$seenGrupos = [];
foreach ($documentosCurso as $d) {
    $g = $mapGrupoFormato($d['formato'] ?? 'DOC');
    if (!isset($seenGrupos[$g['key']])) {
        $seenGrupos[$g['key']] = true;
        $gruposUnicos[] = $g;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($curso['titulo']) ?> - Campus Virtual</title>

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/intranet.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/campus.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/curso.css')) ?>">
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

        <nav class="intranet-desktop-links" aria-label="Navegación del curso">
            <a href="#documentos-curso">Documentos</a>
            <a href="<?= e(urlLocal('campus.php')) ?>">Campus Virtual</a>
            <a href="<?= e(urlLocal('intranet.php')) ?>">Intranet</a>
        </nav>

        <a href="<?= e(urlLocal('campus.php')) ?>" class="intranet-logout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Volver al Campus</span>
        </a>

        <button type="button"
                class="intranet-menu-toggle"
                id="intranetMenuToggle"
                aria-label="Abrir menú"
                aria-expanded="false">
            ☰
        </button>

        <nav class="intranet-mobile-drawer" id="intranetMobileDrawer">
            <a href="#documentos-curso">Documentos del curso</a>
            <a href="<?= e(urlLocal('campus.php')) ?>">Volver al Campus</a>
            <a href="<?= e(urlLocal('intranet.php')) ?>">Intranet</a>
            <a href="<?= e(urlLocal('logout.php')) ?>" class="drawer-danger">Cerrar sesión</a>
        </nav>
    </div>
</header>

<main class="curso-main">

    <section class="container curso-hero">
        <div>
            <span class="curso-tag">
                Campus Virtual · <?= e($curso['categoria_nombre'] ?: 'Capacitación funcionaria') ?>
            </span>

            <h1><?= e($curso['titulo']) ?></h1>

            <p><?= e($curso['descripcion'] ?: 'Curso disponible en el Campus Virtual.') ?></p>

            <div class="curso-meta">
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <?= e($curso['duracion'] ?: 'Duración no indicada') ?>
                </span>
                <span class="curso-meta-sep" aria-hidden="true">·</span>
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    Aprobación <?= (int)$curso['puntaje_aprobacion'] ?>%
                </span>
                <span class="curso-meta-sep" aria-hidden="true">·</span>
                <span><?= e($tipoLegible) ?></span>
            </div>
        </div>

        <div class="curso-user-card">
            <span>Funcionario/a</span>
            <strong><?= e($nombreUsuario) ?></strong>
            <small>RUN: <?= e($runUsuario) ?></small>
        </div>
    </section>

    <section class="container curso-layout">

        <div class="curso-content">

            <?php if (!empty($curso['imagen'])): ?>
                <div class="curso-cover">
                    <img src="<?= e(imagenUrl($curso['imagen'])) ?>" alt="<?= e($curso['titulo']) ?>">
                </div>
            <?php endif; ?>

            <?php if ($videoEmbed !== '' && in_array($tipoContenido, ['video', 'video_pdf', 'curso_interactivo'], true)): ?>
                <section class="curso-card">
                    <div class="curso-card-head">
                        <span class="curso-card-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        </span>
                        <h2>Video de capacitación</h2>
                    </div>

                    <div class="video-box">
                        <iframe
                            src="<?= e($videoEmbed) ?>"
                            title="Video del curso"
                            frameborder="0"
                            allowfullscreen>
                        </iframe>
                    </div>
                </section>
            <?php endif; ?>

            <section class="curso-card curso-docs-card" id="documentos-curso" aria-label="Documentos del curso">
                <div class="curso-card-head">
                    <span class="curso-card-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </span>
                    <div>
                        <h2>Catálogo de documentos del curso</h2>
                        <p class="curso-card-sub">Material descargable de apoyo en PDF, Word, planillas y otros formatos.</p>
                    </div>
                </div>

                <?php if (count($documentosCurso) > 1): ?>
                    <div class="curso-docs-toolbar">
                        <div class="curso-docs-search-wrap">
                            <span class="curso-docs-search-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            </span>
                            <input type="search"
                                   id="cursoDocsSearch"
                                   class="curso-docs-search-input"
                                   placeholder="Buscar material del curso..."
                                   aria-label="Buscar material del curso">
                        </div>

                        <?php if (count($gruposUnicos) > 1): ?>
                            <div class="curso-docs-filters" role="tablist" aria-label="Filtrar documentos por formato">
                                <button type="button" class="curso-doc-filter-btn active" data-fmt="all">Todos</button>
                                <?php foreach ($gruposUnicos as $g): ?>
                                    <button type="button" class="curso-doc-filter-btn" data-fmt="<?= e($g['key']) ?>">
                                        <?= e($g['label']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($documentosCurso) || !empty($curso['documento_url'])): ?>
                    <div class="curso-docs-list" id="cursoDocsList">
                        <?php foreach ($documentosCurso as $doc):
                            $fmt = strtoupper((string)($doc['formato'] ?: 'DOC'));
                            $grp = $mapGrupoFormato($fmt);
                            $tamanoTxt = is_numeric($doc['tamano'] ?? null)
                                ? formatBytes((int)$doc['tamano'])
                                : ((string)($doc['tamano'] ?: '1 KB'));
                            $searchDoc = mb_strtolower(trim(($doc['titulo'] ?? '') . ' ' . ($doc['descripcion'] ?? '') . ' ' . $fmt));
                        ?>
                            <article class="curso-doc-row"
                                     data-fmt="<?= e($grp['key']) ?>"
                                     data-search="<?= e($searchDoc) ?>">
                                <div class="curso-doc-icon <?= e($grp['cls']) ?>" aria-hidden="true">
                                    <?php if ($grp['key'] === 'sheet'): ?>
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                                    <?php else: ?>
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                    <?php endif; ?>
                                </div>

                                <div class="curso-doc-body">
                                    <h3><?= e($doc['titulo'] ?? '') ?></h3>
                                    <?php if (!empty($doc['descripcion'])): ?>
                                        <p><?= e($doc['descripcion']) ?></p>
                                    <?php endif; ?>
                                    <div class="curso-doc-meta">
                                        <span class="curso-doc-fmt"><?= e($fmt) ?></span>
                                        <span class="curso-doc-sep" aria-hidden="true">·</span>
                                        <span><?= e($tamanoTxt) ?></span>
                                        <?php if (!empty($doc['fecha_actualizacion'])): ?>
                                            <span class="curso-doc-sep" aria-hidden="true">·</span>
                                            <span>Actualizado <?= e(formatFecha($doc['fecha_actualizacion'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <a href="<?= e(urlLocal('curso_documento.php?id=' . (int)$doc['id'])) ?>"
                                   class="curso-doc-dl">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    <span>Descargar</span>
                                </a>
                            </article>
                        <?php endforeach; ?>

                        <?php if (!empty($curso['documento_url'])): ?>
                            <article class="curso-doc-row" data-fmt="other" data-search="enlace documento externo apoyo">
                                <div class="curso-doc-icon fmt-pdf" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                </div>
                                <div class="curso-doc-body">
                                    <h3>Documento complementario en línea</h3>
                                    <p>Enlace directo al material externo configurado para este curso.</p>
                                    <div class="curso-doc-meta">
                                        <span class="curso-doc-fmt">ENLACE</span>
                                    </div>
                                </div>
                                <a href="<?= e(enlaceUrl($curso['documento_url'])) ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="curso-doc-dl">
                                    <span>Abrir</span>
                                </a>
                            </article>
                        <?php endif; ?>

                        <div class="curso-docs-empty" id="cursoDocsEmpty" style="display:none;">
                            No se encontraron documentos con ese filtro o búsqueda.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="curso-docs-empty">
                        Este curso aún no tiene documentos adjuntos disponibles para descarga.
                    </div>
                <?php endif; ?>
            </section>

            <?php if (!empty($curso['contenido'])): ?>
                <section class="curso-card">
                    <div class="curso-card-head">
                        <span class="curso-card-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        </span>
                        <h2>Contenido del curso</h2>
                    </div>

                    <div class="curso-texto">
                        <?= nl2brSafe($curso['contenido']) ?>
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

                <p style="margin: 0; font-size: 14px; color: #526074; line-height: 1.5;">
                    Completa el contenido y luego rinde la evaluación para obtener tu certificado.
                </p>

                <a href="<?= e(urlLocal('evaluacion.php?curso=' . (int)$curso['id'])) ?>" class="curso-btn full">
                    <span>Realizar evaluación</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="curso-side-card">
                <h3>Información del curso</h3>

                <ul class="curso-info-list">
                    <li>
                        <span>Modalidad</span>
                        <strong><?= e($tipoLegible) ?></strong>
                    </li>
                    <li>
                        <span>Duración</span>
                        <strong><?= e($curso['duracion'] ?: 'No indicada') ?></strong>
                    </li>
                    <li>
                        <span>Aprobación mínima</span>
                        <strong><?= (int)$curso['puntaje_aprobacion'] ?>%</strong>
                    </li>
                    <li>
                        <span>Documentos de apoyo</span>
                        <strong><?= count($documentosCurso) ?></strong>
                    </li>
                </ul>
            </div>

        </aside>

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

    const searchInput = document.getElementById("cursoDocsSearch");
    const filterButtons = document.querySelectorAll(".curso-doc-filter-btn");
    const rows = document.querySelectorAll("#cursoDocsList .curso-doc-row");
    const emptyState = document.getElementById("cursoDocsEmpty");
    let activeFmt = "all";

    function filterCursoDocs() {
        if (!rows.length) return;
        const query = (searchInput ? searchInput.value : "").trim().toLowerCase();
        let visible = 0;

        rows.forEach(function (row) {
            const fmt = row.getAttribute("data-fmt") || "";
            const haystack = row.getAttribute("data-search") || "";
            const okFmt = activeFmt === "all" || fmt === activeFmt;
            const okQuery = !query || haystack.includes(query);
            if (okFmt && okQuery) {
                row.classList.remove("hidden");
                visible++;
            } else {
                row.classList.add("hidden");
            }
        });

        if (emptyState) emptyState.style.display = visible === 0 ? "block" : "none";
    }

    if (searchInput) searchInput.addEventListener("input", filterCursoDocs);

    filterButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            filterButtons.forEach(function (b) { b.classList.remove("active"); });
            btn.classList.add("active");
            activeFmt = btn.getAttribute("data-fmt") || "all";
            filterCursoDocs();
        });
    });
});
</script>
</body>
</html>
