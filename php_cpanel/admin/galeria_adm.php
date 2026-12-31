<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/conexion.php';
require_once __DIR__ . '/../src/config/helpers.php';
require_once __DIR__ . '/../src/config/security.php';

requireAdmin();
$pdo = db();

$mensaje = '';
$tipoMensaje = 'ok';
if (!empty($_SESSION['adm_flash_msg'])) {
    $mensaje = (string)$_SESSION['adm_flash_msg'];
    $tipoMensaje = (string)($_SESSION['adm_flash_type'] ?? 'ok');
    unset($_SESSION['adm_flash_msg'], $_SESSION['adm_flash_type']);
}

function redirectGaleria(string $msg, string $tab = 'fotos', string $type = 'ok'): never
{
    $_SESSION['adm_flash_msg'] = $msg;
    $_SESSION['adm_flash_type'] = $type;
    header('Location: ' . urlLocal('admin/galeria_adm.php?tab=' . rawurlencode($tab)));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();

    if (isset($_POST['cerrar_sesion'])) {
        header('Location: ' . urlLocal('logout.php'));
        exit;
    }

    if (isset($_POST['subir_imagen'])) {
        $imagenId = (int)($_POST['imagen_id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $categoria = trim((string)($_POST['categoria'] ?? 'General')) ?: 'General';
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($titulo === '') {
            redirectGaleria('El título de la imagen es obligatorio.', 'fotos', 'error');
        }

        $uploadErr = null;
        $nuevaImagen = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'galeria', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectGaleria($uploadErr, 'fotos', 'error');
        }

        if ($imagenId > 0) {
            $stmtCur = $pdo->prepare('SELECT imagen FROM galeria WHERE id = ? LIMIT 1');
            $stmtCur->execute([$imagenId]);
            $actual = $stmtCur->fetch();
            $rutaFinal = $nuevaImagen ?: (string)($actual['imagen'] ?? '');

            $upd = $pdo->prepare('UPDATE galeria SET titulo = ?, categoria = ?, descripcion = ?, imagen = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $categoria, $descripcion, $rutaFinal, $activo, $imagenId]);
            if ($nuevaImagen && !empty($actual['imagen']) && $actual['imagen'] !== $nuevaImagen) {
                safeDeleteLocalFile((string)$actual['imagen'], ['src/img']);
            }
            redirectGaleria('Imagen actualizada correctamente.', 'fotos');
        } else {
            if ($nuevaImagen === null) {
                redirectGaleria('Debes seleccionar un archivo fotográfico para subir.', 'fotos', 'error');
            }
            $ins = $pdo->prepare('INSERT INTO galeria (titulo, categoria, descripcion, imagen, activo) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$titulo, $categoria, $descripcion, $nuevaImagen, $activo]);
            redirectGaleria('Fotografía subida correctamente a la galería.', 'fotos');
        }
    }

    if (isset($_POST['subir_video'])) {
        $videoId = (int)($_POST['video_id'] ?? 0);
        $titulo = trim((string)($_POST['video_titulo'] ?? ''));
        $categoria = trim((string)($_POST['video_categoria'] ?? 'General')) ?: 'General';
        $youtubeUrl = trim((string)($_POST['youtube_url'] ?? ''));
        $descripcion = trim((string)($_POST['video_descripcion'] ?? ''));
        $activo = isset($_POST['video_activo']) ? 1 : 0;

        $ytId = extraerYoutubeId($youtubeUrl);
        if ($titulo === '' || $ytId === '') {
            redirectGaleria('Ingresa un título y un enlace válido de YouTube.', 'videos', 'error');
        }

        if ($videoId > 0) {
            $upd = $pdo->prepare('UPDATE videos_galeria SET titulo = ?, categoria = ?, descripcion = ?, youtube_url = ?, youtube_id = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $categoria, $descripcion, $youtubeUrl, $ytId, $activo, $videoId]);
            redirectGaleria('Video actualizado correctamente.', 'videos');
        } else {
            $ins = $pdo->prepare('INSERT INTO videos_galeria (titulo, categoria, descripcion, youtube_url, youtube_id, activo) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$titulo, $categoria, $descripcion, $youtubeUrl, $ytId, $activo]);
            redirectGaleria('Video agregado correctamente.', 'videos');
        }
    }
}

if (isset($_GET['eliminar_img'])) {
    requireCsrfQuery();
    $idDel = (int)$_GET['eliminar_img'];
    if ($idDel > 0) {
        $stmt = $pdo->prepare('SELECT imagen FROM galeria WHERE id = ? LIMIT 1');
        $stmt->execute([$idDel]);
        $row = $stmt->fetch();
        $pdo->prepare('DELETE FROM galeria WHERE id = ?')->execute([$idDel]);
        if ($row && !empty($row['imagen'])) {
            safeDeleteLocalFile((string)$row['imagen'], ['src/img']);
        }
    }
    redirectGaleria('Fotografía eliminada correctamente.', 'fotos');
}

if (isset($_GET['eliminar_video'])) {
    requireCsrfQuery();
    $idDel = (int)$_GET['eliminar_video'];
    if ($idDel > 0) {
        $pdo->prepare('DELETE FROM videos_galeria WHERE id = ?')->execute([$idDel]);
    }
    redirectGaleria('Video eliminado correctamente.', 'videos');
}

$tabActiva = ($_GET['tab'] ?? 'fotos') === 'videos' ? 'videos' : 'fotos';

$imgEdicion = null;
if (isset($_GET['editar_img'])) {
    $tabActiva = 'fotos';
    $stmt = $pdo->prepare('SELECT * FROM galeria WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_GET['editar_img']]);
    $imgEdicion = $stmt->fetch() ?: null;
}

$videoEdicion = null;
if (isset($_GET['editar_video'])) {
    $tabActiva = 'videos';
    $stmt = $pdo->prepare('SELECT * FROM videos_galeria WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_GET['editar_video']]);
    $videoEdicion = $stmt->fetch() ?: null;
}

$imagenes = $pdo->query('SELECT * FROM galeria ORDER BY id DESC')->fetchAll();
$videos = $pdo->query('SELECT * FROM videos_galeria ORDER BY id DESC')->fetchAll();

$categoriasFotos = array_values(array_unique(array_filter(array_map(static fn(array $r): string => trim((string)($r['categoria'] ?? '')), $imagenes))));
sort($categoriasFotos, SORT_NATURAL | SORT_FLAG_CASE);

$categoriasVideos = array_values(array_unique(array_filter(array_map(static fn(array $r): string => trim((string)($r['categoria'] ?? '')), $videos))));
sort($categoriasVideos, SORT_NATURAL | SORT_FLAG_CASE);

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galería - Panel Administrador | Hospital de Curepto</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/galeria_adm.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/admin_modern.css')) ?>">
</head>

<body class="admin-modern-body">

<header class="admin-header">
    <div class="admin-header-inner">
        <a href="<?= e(urlLocal('admin/index_adm.php')) ?>" class="admin-brand">
            <img src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="Hospital de Curepto">
            <span class="admin-brand-title">Hospital de Curepto</span>
        </a>

        <button type="button" class="admin-menu-toggle" id="adminMenuToggle" aria-label="Abrir menú" aria-expanded="false">☰</button>

        <nav class="admin-menu" id="adminMenu" aria-label="Navegación administrativa">
            <a href="<?= e(urlLocal('admin/index_adm.php')) ?>">Usuarios</a>
            <a href="<?= e(urlLocal('admin/galeria_adm.php')) ?>" class="active">Galería</a>
            <a href="<?= e(urlLocal('admin/inicio_adm.php')) ?>">Inicio</a>
            <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>">Quiénes somos</a>
            <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>">Administrar Intranet</a>
            <a href="<?= e(urlLocal('admin/campus_adm.php')) ?>">Campus Virtual</a>
            <form method="POST" action="<?= e(urlLocal('admin/galeria_adm.php')) ?>" class="admin-mobile-logout">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" name="cerrar_sesion" value="1" class="logout-btn">Cerrar sesión</button>
            </form>
        </nav>

        <form method="POST" action="<?= e(urlLocal('admin/galeria_adm.php')) ?>" class="admin-logout-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" name="cerrar_sesion" value="1" class="logout-btn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Cerrar sesión</span>
            </button>
        </form>
    </div>
</header>

<main class="admin-container">

    <section class="admin-hero" aria-label="Encabezado de gestión de galería">
        <div>
            <span class="admin-hero-kicker">Panel Administrativo · Hospital de Curepto</span>
            <h1>Galería Multimedia</h1>
            <p>Administra las fotografías institucionales, videos de YouTube y su clasificación por evento o categoría.</p>
        </div>

        <div class="admin-hero-actions">
            <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=fotos#formulario-galeria')) ?>" class="hero-action-primary">
                <span>Gestión de fotos</span>
            </a>
            <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=videos#formulario-galeria')) ?>" class="hero-action-secondary">
                <span>Gestión de videos</span>
            </a>
        </div>
    </section>

    <section class="admin-kpis" aria-label="Resumen multimedia">
        <div class="admin-kpi-card">
            <span class="admin-kpi-icon pink" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Imágenes en galería</span>
                <strong><?= count($imagenes) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon blue" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="23 7 16 12 23 17 23 7"></polygon>
                    <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Videos disponibles</span>
                <strong><?= count($videos) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon teal" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Categorías de fotos</span>
                <strong><?= count($categoriasFotos) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon navy" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 11a9 9 0 0 1 9 9"></path>
                    <path d="M4 4a16 16 0 0 1 16 16"></path>
                    <circle cx="5" cy="19" r="1"></circle>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Categorías de videos</span>
                <strong><?= count($categoriasVideos) ?></strong>
            </div>
        </div>
    </section>

    <?php if ($mensaje !== ''): ?>
        <div class="admin-alert <?= $tipoMensaje === 'error' ? 'is-error' : '' ?>" role="status" aria-live="polite">
            <span><?= e($mensaje) ?></span>
        </div>
    <?php endif; ?>

    <nav class="admin-tabs-bar" aria-label="Tipo de contenido multimedia">
        <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=fotos')) ?>" class="admin-tab-link <?= $tabActiva === 'fotos' ? 'active' : '' ?>">
            <span>Gestión de Fotos</span>
        </a>
        <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=videos')) ?>" class="admin-tab-link <?= $tabActiva === 'videos' ? 'active' : '' ?>">
            <span>Gestión de Videos</span>
        </a>
    </nav>

    <?php if ($tabActiva === 'fotos'): ?>
        <section class="admin-panel-card" id="formulario-galeria">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                    </span>
                    <div>
                        <h2><?= $imgEdicion ? 'Editar Imagen Seleccionada' : 'Subir Fotografía a la Galería' ?></h2>
                        <p>Sube imágenes institucionales y clasifícalas por categoría o evento.</p>
                    </div>
                </div>

                <?php if ($imgEdicion): ?>
                    <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=fotos')) ?>" class="adm-btn-secondary">Cancelar edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/galeria_adm.php?tab=fotos')) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="subir_imagen" value="1">
                <?php if ($imgEdicion): ?>
                    <input type="hidden" name="imagen_id" value="<?= (int)$imgEdicion['id'] ?>">
                <?php endif; ?>

                <div class="user-form-grid">
                    <div class="user-field">
                        <label for="img-titulo">Título de la imagen</label>
                        <input id="img-titulo" type="text" name="titulo" value="<?= e($imgEdicion['titulo'] ?? '') ?>" placeholder="Ej: Corrida familiar 2026" required>
                    </div>

                    <div class="user-field">
                        <label for="img-categoria">Categoría / Evento</label>
                        <input id="img-categoria" list="categorias_fotos" type="text" name="categoria" value="<?= e($imgEdicion['categoria'] ?? '') ?>" placeholder="Ej: Corrida familiar">
                        <datalist id="categorias_fotos">
                            <?php foreach ($categoriasFotos as $cat): ?>
                                <option value="<?= e($cat) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="user-field span-2">
                        <label for="img-archivo">
                            Archivo fotográfico
                            <?php if ($imgEdicion): ?>
                                <span class="field-hint">(dejar vacío para conservar la imagen actual)</span>
                            <?php endif; ?>
                        </label>
                        <input id="img-archivo" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" <?= $imgEdicion ? '' : 'required' ?>>
                    </div>

                    <div class="user-field span-2">
                        <label for="img-descripcion">Descripción</label>
                        <textarea id="img-descripcion" name="descripcion" rows="3" placeholder="Escriba detalles informativos breves..."><?= e($imgEdicion['descripcion'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <label class="user-check-toggle" for="img-activo">
                        <input id="img-activo" type="checkbox" name="activo" value="1" <?= (!$imgEdicion || (int)$imgEdicion['activo'] === 1) ? 'checked' : '' ?>>
                        <span>Visible en el portal</span>
                    </label>

                    <div class="form-actions-buttons">
                        <?php if ($imgEdicion): ?>
                            <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=fotos')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <?php endif; ?>
                        <button type="submit" class="adm-btn-primary">
                            <?= $imgEdicion ? 'Actualizar imagen' : 'Subir imagen' ?>
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <section class="admin-panel-card" id="listado-fotos">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon navy" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                    </span>
                    <div>
                        <h2>Imágenes habilitadas</h2>
                        <p>Lista oficial de fotografías guardadas en la galería del hospital.</p>
                    </div>
                </div>
                <span class="users-count-meta"><?= count($imagenes) ?> registros</span>
            </div>

            <?php if (empty($imagenes)): ?>
                <div class="users-empty-state">Aún no hay fotografías cargadas en la galería.</div>
            <?php else: ?>
                <div class="adm-items-grid">
                    <?php foreach ($imagenes as $img):
                        $activa = (int)$img['activo'] === 1;
                    ?>
                        <article class="adm-item-card <?= ($imgEdicion && (int)$imgEdicion['id'] === (int)$img['id']) ? 'is-editing' : '' ?>">
                            <div class="adm-item-media">
                                <img src="<?= e(imagenUrl($img['imagen'])) ?>" alt="<?= e($img['titulo']) ?>">
                            </div>

                            <div class="adm-item-body">
                                <div class="adm-item-meta">
                                    <span class="<?= $activa ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $activa ? 'Activo' : 'Inactivo' ?></span>
                                    <?php if (!empty($img['categoria'])): ?>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span class="adm-meta-accent"><?= e($img['categoria']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <h3><?= e($img['titulo']) ?></h3>
                                <?php if (!empty($img['descripcion'])): ?>
                                    <p><?= e($img['descripcion']) ?></p>
                                <?php endif; ?>

                                <div class="adm-item-actions">
                                    <a href="<?= e(urlLocal('admin/galeria_adm.php?editar_img=' . (int)$img['id'] . '#formulario-galeria')) ?>" class="tbl-btn-edit">Editar</a>
                                    <a href="<?= e(urlLocal('admin/galeria_adm.php?eliminar_img=' . (int)$img['id'] . '&csrf=' . rawurlencode($csrfToken))) ?>" class="tbl-btn-delete" onclick="return confirm('¿Deseas eliminar esta fotografía?');">Eliminar</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="admin-panel-card" id="formulario-galeria">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="23 7 16 12 23 17 23 7"></polygon>
                            <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                        </svg>
                    </span>
                    <div>
                        <h2><?= $videoEdicion ? 'Editar Video Seleccionado' : 'Registrar Video de YouTube' ?></h2>
                        <p>Agrega enlaces de YouTube y clasifícalos por categoría o evento.</p>
                    </div>
                </div>

                <?php if ($videoEdicion): ?>
                    <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=videos')) ?>" class="adm-btn-secondary">Cancelar edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/galeria_adm.php?tab=videos')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="subir_video" value="1">
                <?php if ($videoEdicion): ?>
                    <input type="hidden" name="video_id" value="<?= (int)$videoEdicion['id'] ?>">
                <?php endif; ?>

                <div class="user-form-grid">
                    <div class="user-field">
                        <label for="vid-titulo">Título del video</label>
                        <input id="vid-titulo" type="text" name="video_titulo" value="<?= e($videoEdicion['titulo'] ?? '') ?>" placeholder="Ej: Corrida familiar 2026" required>
                    </div>

                    <div class="user-field">
                        <label for="vid-categoria">Categoría / Evento</label>
                        <input id="vid-categoria" list="categorias_videos" type="text" name="video_categoria" value="<?= e($videoEdicion['categoria'] ?? '') ?>" placeholder="Ej: Corrida familiar">
                        <datalist id="categorias_videos">
                            <?php foreach ($categoriasVideos as $cat): ?>
                                <option value="<?= e($cat) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="user-field span-2">
                        <label for="vid-url">Enlace de YouTube</label>
                        <input id="vid-url" type="url" name="youtube_url" value="<?= e($videoEdicion['youtube_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=..." required>
                    </div>

                    <div class="user-field span-2">
                        <label for="vid-descripcion">Descripción</label>
                        <textarea id="vid-descripcion" name="video_descripcion" rows="3" placeholder="Escriba el contexto o resumen de la reproducción..."><?= e($videoEdicion['descripcion'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <label class="user-check-toggle" for="vid-activo">
                        <input id="vid-activo" type="checkbox" name="video_activo" value="1" <?= (!$videoEdicion || (int)$videoEdicion['activo'] === 1) ? 'checked' : '' ?>>
                        <span>Visible en el portal</span>
                    </label>

                    <div class="form-actions-buttons">
                        <?php if ($videoEdicion): ?>
                            <a href="<?= e(urlLocal('admin/galeria_adm.php?tab=videos')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <?php endif; ?>
                        <button type="submit" class="adm-btn-primary">
                            <?= $videoEdicion ? 'Actualizar video' : 'Guardar video' ?>
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <section class="admin-panel-card" id="listado-videos">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon navy" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="5 3 19 12 5 21 5 3"></polygon>
                        </svg>
                    </span>
                    <div>
                        <h2>Videos habilitados</h2>
                        <p>Lista oficial de enlaces de YouTube indexados en la galería.</p>
                    </div>
                </div>
                <span class="users-count-meta"><?= count($videos) ?> registros</span>
            </div>

            <?php if (empty($videos)): ?>
                <div class="users-empty-state">Aún no hay videos registrados en la galería.</div>
            <?php else: ?>
                <div class="adm-items-grid">
                    <?php foreach ($videos as $video):
                        $activo = (int)$video['activo'] === 1;
                    ?>
                        <article class="adm-item-card <?= ($videoEdicion && (int)$videoEdicion['id'] === (int)$video['id']) ? 'is-editing' : '' ?>">
                            <div class="adm-item-media">
                                <img src="https://img.youtube.com/vi/<?= e(rawurlencode((string)$video['youtube_id'])) ?>/hqdefault.jpg" alt="<?= e($video['titulo']) ?>" referrerpolicy="no-referrer">
                            </div>

                            <div class="adm-item-body">
                                <div class="adm-item-meta">
                                    <span class="<?= $activo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $activo ? 'Activo' : 'Inactivo' ?></span>
                                    <?php if (!empty($video['categoria'])): ?>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span class="adm-meta-accent"><?= e($video['categoria']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <h3><?= e($video['titulo']) ?></h3>
                                <?php if (!empty($video['descripcion'])): ?>
                                    <p><?= e($video['descripcion']) ?></p>
                                <?php endif; ?>

                                <div class="adm-item-actions">
                                    <a href="<?= e(urlLocal('admin/galeria_adm.php?editar_video=' . (int)$video['id'] . '#formulario-galeria')) ?>" class="tbl-btn-edit">Editar</a>
                                    <a href="<?= e(urlLocal('admin/galeria_adm.php?eliminar_video=' . (int)$video['id'] . '&csrf=' . rawurlencode($csrfToken))) ?>" class="tbl-btn-delete" onclick="return confirm('¿Deseas eliminar este video?');">Eliminar</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.getElementById("adminMenuToggle");
    const menu = document.getElementById("adminMenu");
    if (!toggle || !menu) return;

    function cerrar() {
        menu.classList.remove("menu-open");
        toggle.textContent = "☰";
        toggle.setAttribute("aria-label", "Abrir menú");
        toggle.setAttribute("aria-expanded", "false");
    }

    toggle.addEventListener("click", function (e) {
        e.stopPropagation();
        const abierto = menu.classList.toggle("menu-open");
        toggle.textContent = abierto ? "✕" : "☰";
        toggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú");
        toggle.setAttribute("aria-expanded", abierto ? "true" : "false");
    });

    menu.addEventListener("click", function (e) { e.stopPropagation(); });
    document.addEventListener("click", cerrar);
    window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) cerrar();
    });
});
</script>
</body>
</html>
