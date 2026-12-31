<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/conexion.php';
require_once __DIR__ . '/../src/config/helpers.php';
require_once __DIR__ . '/../src/config/security.php';

requireAdmin();
$pdo = db();

// Garantiza que las tablas de Intranet existan aunque aún no se haya importado el SQL
try {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS intranet_documentos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            titulo VARCHAR(200) NOT NULL,
            descripcion TEXT,
            categoria VARCHAR(100) DEFAULT 'General',
            archivo VARCHAR(255) NOT NULL,
            nombre_original VARCHAR(255) NOT NULL,
            formato VARCHAR(20) DEFAULT 'PDF',
            tamano INT UNSIGNED NOT NULL DEFAULT 0,
            fecha_actualizacion DATE NOT NULL,
            orden INT NOT NULL DEFAULT 1,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS intranet_accesos_rapidos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            titulo VARCHAR(160) NOT NULL,
            descripcion VARCHAR(255) DEFAULT '',
            icono VARCHAR(40) DEFAULT '',
            imagen VARCHAR(255) DEFAULT '',
            enlace VARCHAR(255) DEFAULT '#',
            orden INT NOT NULL DEFAULT 1,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS intranet_modulos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            titulo VARCHAR(160) NOT NULL,
            descripcion VARCHAR(255) DEFAULT '',
            icono VARCHAR(40) DEFAULT '',
            imagen VARCHAR(255) DEFAULT '',
            enlace VARCHAR(255) DEFAULT '#',
            orden INT NOT NULL DEFAULT 1,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
} catch (Throwable $e) {
    // Continuar si el usuario MySQL no tiene privilegio CREATE
}

$mensaje = '';
$tipoMensaje = 'ok';
if (!empty($_SESSION['adm_flash_msg'])) {
    $mensaje = (string)$_SESSION['adm_flash_msg'];
    $tipoMensaje = (string)($_SESSION['adm_flash_type'] ?? 'ok');
    unset($_SESSION['adm_flash_msg'], $_SESSION['adm_flash_type']);
}

function redirectIntranetAdm(string $msg, string $type = 'ok', string $hash = ''): void
{
    $_SESSION['adm_flash_msg'] = $msg;
    $_SESSION['adm_flash_type'] = $type;
    $dest = urlLocal('admin/intranet_adm.php') . ($hash !== '' ? '#' . ltrim($hash, '#') : '');
    header('Location: ' . $dest);
    exit;
}

function formatTamanoDoc($valor): string
{
    if (is_numeric($valor)) {
        return formatBytes((int)$valor);
    }
    $txt = trim((string)($valor ?? ''));
    return $txt !== '' ? $txt : '1 KB';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();

    if (isset($_POST['cerrar_sesion'])) {
        header('Location: ' . urlLocal('logout.php'));
        exit;
    }

    $accion = trim((string)($_POST['accion'] ?? ''));

    if ($accion === 'guardar_documento' || isset($_POST['guardar_documento'])) {
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $categoria = trim((string)($_POST['categoria'] ?? 'General')) ?: 'General';
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($titulo === '') {
            redirectIntranetAdm('El título del documento es obligatorio.', 'error', 'documentos');
        }

        $uploadErr = null;
        $docSubido = isset($_FILES['archivo']) ? uploadDocument($_FILES['archivo'], 'intranet', $uploadErr) : null;
        if ($uploadErr !== null || $docSubido === null) {
            redirectIntranetAdm($uploadErr ?: 'Debes adjuntar un archivo válido.', 'error', 'documentos');
        }

        $ins = $pdo->prepare('INSERT INTO intranet_documentos (titulo, descripcion, categoria, archivo, nombre_original, formato, tamano, fecha_actualizacion, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?)');
        $ins->execute([
            $titulo,
            $descripcion,
            $categoria,
            $docSubido['archivo'],
            $docSubido['nombre_original'],
            $docSubido['formato'],
            $docSubido['tamano'],
            $orden,
            $activo,
        ]);

        redirectIntranetAdm('Documento publicado correctamente en la Intranet.', 'ok', 'documentos');
    }

    if ($accion === 'actualizar_documento' || isset($_POST['actualizar_documento'])) {
        $id = (int)($_POST['id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $categoria = trim((string)($_POST['categoria'] ?? 'General')) ?: 'General';
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($id <= 0 || $titulo === '') {
            redirectIntranetAdm('Datos inválidos para actualizar el documento.', 'error', 'documentos');
        }

        $curStmt = $pdo->prepare('SELECT * FROM intranet_documentos WHERE id = ? LIMIT 1');
        $curStmt->execute([$id]);
        $actual = $curStmt->fetch();
        if (!$actual) {
            redirectIntranetAdm('El documento seleccionado no existe.', 'error', 'documentos');
        }

        $uploadErr = null;
        $docNuevo = isset($_FILES['archivo']) ? uploadDocument($_FILES['archivo'], 'intranet', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectIntranetAdm($uploadErr, 'error', 'documentos');
        }

        if ($docNuevo !== null) {
            $upd = $pdo->prepare('UPDATE intranet_documentos SET titulo = ?, descripcion = ?, categoria = ?, archivo = ?, nombre_original = ?, formato = ?, tamano = ?, fecha_actualizacion = CURDATE(), orden = ?, activo = ? WHERE id = ?');
            $upd->execute([
                $titulo,
                $descripcion,
                $categoria,
                $docNuevo['archivo'],
                $docNuevo['nombre_original'],
                $docNuevo['formato'],
                $docNuevo['tamano'],
                $orden,
                $activo,
                $id,
            ]);
            if (!empty($actual['archivo'])) {
                safeDeleteLocalFile((string)$actual['archivo'], ['documentos']);
            }
        } else {
            $upd = $pdo->prepare('UPDATE intranet_documentos SET titulo = ?, descripcion = ?, categoria = ?, orden = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $descripcion, $categoria, $orden, $activo, $id]);
        }

        redirectIntranetAdm('Documento actualizado correctamente.', 'ok', 'documentos');
    }

    if ($accion === 'guardar_acceso_rapido' || isset($_POST['guardar_acceso_rapido'])) {
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $icono = trim((string)($_POST['icono'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $enlace = trim((string)($_POST['enlace'] ?? '#')) ?: '#';
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        $uploadErr = null;
        $img = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'intranet_acc', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectIntranetAdm($uploadErr, 'error', 'accesos-rapidos');
        }

        $ins = $pdo->prepare('INSERT INTO intranet_accesos_rapidos (titulo, descripcion, icono, imagen, enlace, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$titulo, $descripcion, $icono, $img ?: '', $enlace, $orden, $activo]);
        redirectIntranetAdm('Acceso rápido creado correctamente.', 'ok', 'accesos-rapidos');
    }

    if ($accion === 'guardar_modulo' || isset($_POST['guardar_modulo'])) {
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $icono = trim((string)($_POST['icono'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $enlace = trim((string)($_POST['enlace'] ?? '#')) ?: '#';
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        $uploadErr = null;
        $img = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'intranet_mod', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectIntranetAdm($uploadErr, 'error', 'modulos');
        }

        $ins = $pdo->prepare('INSERT INTO intranet_modulos (titulo, descripcion, icono, imagen, enlace, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$titulo, $descripcion, $icono, $img ?: '', $enlace, $orden, $activo]);
        redirectIntranetAdm('Módulo de intranet creado correctamente.', 'ok', 'modulos');
    }

    if ($accion === 'actualizar_item' || isset($_POST['actualizar_item'])) {
        $id = (int)($_POST['id'] ?? 0);
        $tipo = trim((string)($_POST['tipo'] ?? 'rapido'));
        $tabla = $tipo === 'modulo' ? 'intranet_modulos' : 'intranet_accesos_rapidos';
        $hashDest = $tipo === 'modulo' ? 'modulos' : 'accesos-rapidos';

        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $icono = trim((string)($_POST['icono'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $enlace = trim((string)($_POST['enlace'] ?? '#')) ?: '#';
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        $curStmt = $pdo->prepare("SELECT imagen FROM {$tabla} WHERE id = ? LIMIT 1");
        $curStmt->execute([$id]);
        $actual = $curStmt->fetch();
        $imgFinal = (string)($actual['imagen'] ?? '');

        if (isset($_POST['eliminar_imagen']) && $imgFinal !== '') {
            safeDeleteLocalFile($imgFinal, ['src/img']);
            $imgFinal = '';
        }

        $uploadErr = null;
        $imgPrefix = $tipo === 'modulo' ? 'intranet_mod' : 'intranet_acc';
        $imgNueva = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], $imgPrefix, $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectIntranetAdm($uploadErr, 'error', $hashDest);
        }
        if ($imgNueva !== null) {
            if ($imgFinal !== '') {
                safeDeleteLocalFile($imgFinal, ['src/img']);
            }
            $imgFinal = $imgNueva;
        }

        $upd = $pdo->prepare("UPDATE {$tabla} SET titulo = ?, descripcion = ?, icono = ?, imagen = ?, enlace = ?, orden = ?, activo = ? WHERE id = ?");
        $upd->execute([$titulo, $descripcion, $icono, $imgFinal, $enlace, $orden, $activo, $id]);
        redirectIntranetAdm('Registro actualizado correctamente.', 'ok', $hashDest);
    }
}

if (isset($_GET['eliminar']) && isset($_GET['tipo'])) {
    requireCsrfQuery();
    $idDel = (int)$_GET['eliminar'];
    $tipoDel = (string)$_GET['tipo'];

    if ($idDel > 0) {
        if ($tipoDel === 'documento') {
            $stmt = $pdo->prepare('SELECT archivo FROM intranet_documentos WHERE id = ? LIMIT 1');
            $stmt->execute([$idDel]);
            $row = $stmt->fetch();
            $pdo->prepare('DELETE FROM intranet_documentos WHERE id = ?')->execute([$idDel]);
            if ($row && !empty($row['archivo'])) {
                safeDeleteLocalFile((string)$row['archivo'], ['documentos']);
            }
            redirectIntranetAdm('Documento eliminado correctamente.', 'ok', 'documentos');
        } elseif ($tipoDel === 'rapido') {
            $stmt = $pdo->prepare('SELECT imagen FROM intranet_accesos_rapidos WHERE id = ? LIMIT 1');
            $stmt->execute([$idDel]);
            $row = $stmt->fetch();
            $pdo->prepare('DELETE FROM intranet_accesos_rapidos WHERE id = ?')->execute([$idDel]);
            if ($row && !empty($row['imagen'])) {
                safeDeleteLocalFile((string)$row['imagen'], ['src/img']);
            }
            redirectIntranetAdm('Acceso rápido eliminado correctamente.', 'ok', 'accesos-rapidos');
        } elseif ($tipoDel === 'modulo') {
            $stmt = $pdo->prepare('SELECT imagen FROM intranet_modulos WHERE id = ? LIMIT 1');
            $stmt->execute([$idDel]);
            $row = $stmt->fetch();
            $pdo->prepare('DELETE FROM intranet_modulos WHERE id = ?')->execute([$idDel]);
            if ($row && !empty($row['imagen'])) {
                safeDeleteLocalFile((string)$row['imagen'], ['src/img']);
            }
            redirectIntranetAdm('Módulo eliminado correctamente.', 'ok', 'modulos');
        }
    }
}

$docEditar = null;
$itemEditar = null;
$tipoEditar = '';

if (isset($_GET['editar']) && isset($_GET['tipo'])) {
    $idEdit = (int)$_GET['editar'];
    $tipoEdit = (string)$_GET['tipo'];
    if ($idEdit > 0) {
        try {
            if ($tipoEdit === 'documento') {
                $stmt = $pdo->prepare('SELECT * FROM intranet_documentos WHERE id = ? LIMIT 1');
                $stmt->execute([$idEdit]);
                $docEditar = $stmt->fetch() ?: null;
            } elseif ($tipoEdit === 'rapido' || $tipoEdit === 'modulo') {
                $tabla = $tipoEdit === 'modulo' ? 'intranet_modulos' : 'intranet_accesos_rapidos';
                $stmt = $pdo->prepare("SELECT * FROM {$tabla} WHERE id = ? LIMIT 1");
                $stmt->execute([$idEdit]);
                $itemEditar = $stmt->fetch() ?: null;
                $tipoEditar = $tipoEdit;
            }
        } catch (Throwable $e) {
            $mensaje = 'No se pudo cargar el elemento para edición.';
            $tipoMensaje = 'error';
        }
    }
}

$documentos = [];
try {
    $documentos = $pdo->query("SELECT id, titulo, descripcion, categoria, archivo, nombre_original, formato, tamano, DATE_FORMAT(fecha_actualizacion, '%Y-%m-%d') AS fecha_actualizacion, orden, activo FROM intranet_documentos ORDER BY orden ASC, id DESC")->fetchAll();
} catch (Throwable $e) {
    $documentos = [];
    if ($mensaje === '') {
        $mensaje = 'Importa sql/actualizacion_cpanel.sql en phpMyAdmin para habilitar la tabla intranet_documentos.';
        $tipoMensaje = 'error';
    }
}

$accesos = [];
try {
    $accesos = $pdo->query('SELECT * FROM intranet_accesos_rapidos ORDER BY orden ASC, id DESC')->fetchAll();
} catch (Throwable $e) {
    $accesos = [];
}

$modulos = [];
try {
    $modulos = $pdo->query('SELECT * FROM intranet_modulos ORDER BY orden ASC, id DESC')->fetchAll();
} catch (Throwable $e) {
    $modulos = [];
}

$docsActivos = count(array_filter($documentos, static fn(array $d): bool => (int)($d['activo'] ?? 0) === 1));

$docFmtClass = static function (?string $fmt): string {
    $f = strtoupper((string)($fmt ?? ''));
    if ($f === 'PDF') return 'fmt-pdf';
    if (in_array($f, ['DOC', 'DOCX', 'ODT', 'RTF'], true)) return 'fmt-word';
    if (in_array($f, ['XLS', 'XLSX', 'ODS', 'CSV'], true)) return 'fmt-sheet';
    if (in_array($f, ['PPT', 'PPTX'], true)) return 'fmt-slide';
    return '';
};

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar Intranet - Panel Administrador | Hospital de Curepto</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/inicio_adm.css')) ?>">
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
            <a href="<?= e(urlLocal('admin/galeria_adm.php')) ?>">Galería</a>
            <a href="<?= e(urlLocal('admin/inicio_adm.php')) ?>">Inicio</a>
            <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>">Quiénes somos</a>
            <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>" class="active">Administrar Intranet</a>
            <a href="<?= e(urlLocal('admin/campus_adm.php')) ?>">Campus Virtual</a>
            <form method="POST" action="<?= e(urlLocal('admin/intranet_adm.php')) ?>" class="admin-mobile-logout">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" name="cerrar_sesion" value="1" class="logout-btn">Cerrar sesión</button>
            </form>
        </nav>

        <form method="POST" action="<?= e(urlLocal('admin/intranet_adm.php')) ?>" class="admin-logout-form">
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

    <section class="admin-hero" aria-label="Encabezado de administración de intranet">
        <div>
            <span class="admin-hero-kicker">Panel Administrativo · Hospital de Curepto</span>
            <h1>Administración de Intranet</h1>
            <p>Administra accesos rápidos, módulos y sistemas internos, además de documentos y formatos descargables para funcionarios.</p>
        </div>

        <div class="admin-hero-actions">
            <a href="#modulos" class="hero-action-primary"><span>Módulos internos</span></a>
            <a href="#documentos" class="hero-action-secondary"><span>Documentos</span></a>
        </div>
    </section>

    <section class="admin-kpis" aria-label="Resumen de contenidos de intranet">
        <div class="admin-kpi-card">
            <span class="admin-kpi-icon navy" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Módulos internos</span>
                <strong><?= count($modulos) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon blue" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Accesos rápidos</span>
                <strong><?= count($accesos) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon pink" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Documentos y formatos</span>
                <strong><?= count($documentos) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon teal" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Documentos visibles</span>
                <strong><?= $docsActivos ?></strong>
            </div>
        </div>
    </section>

    <nav class="admin-jump-bar" aria-label="Accesos a secciones de intranet">
        <span class="admin-jump-label">Secciones:</span>
        <a href="#modulos" class="admin-jump-link">Módulos y Sistemas</a>
        <a href="#accesos-rapidos" class="admin-jump-link">Accesos rápidos</a>
        <a href="#documentos" class="admin-jump-link">Documentos y Formatos</a>
    </nav>

    <?php if ($mensaje !== ''): ?>
        <div class="admin-alert <?= $tipoMensaje === 'error' ? 'is-error' : '' ?>" role="status" aria-live="polite">
            <span><?= e($mensaje) ?></span>
        </div>
    <?php endif; ?>

    <datalist id="categoriasDocList">
        <option value="Recursos Humanos">
        <option value="Calidad y Seguridad">
        <option value="Administración">
        <option value="Gestión Clínica">
        <option value="General">
    </datalist>

    <?php if ($docEditar): ?>
        <section class="admin-panel-card" id="editar-documento">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </span>
                    <div>
                        <h2>Editar documento descargable</h2>
                        <p>Actualiza el título, la categoría o reemplaza el archivo del formato seleccionado.</p>
                    </div>
                </div>
                <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/intranet_adm.php')) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="accion" value="actualizar_documento">
                <input type="hidden" name="id" value="<?= (int)$docEditar['id'] ?>">

                <div class="user-form-grid">
                    <div class="user-field">
                        <label for="edit-doc-titulo">Título del documento</label>
                        <input id="edit-doc-titulo" type="text" name="titulo" value="<?= e($docEditar['titulo'] ?? '') ?>" required>
                    </div>

                    <div class="user-field">
                        <label for="edit-doc-cat">Categoría</label>
                        <input id="edit-doc-cat" type="text" name="categoria" list="categoriasDocList" value="<?= e($docEditar['categoria'] ?: 'General') ?>" required>
                    </div>

                    <div class="user-field span-2">
                        <label for="edit-doc-desc">Descripción breve</label>
                        <textarea id="edit-doc-desc" name="descripcion" rows="2"><?= e($docEditar['descripcion'] ?? '') ?></textarea>
                    </div>

                    <div class="user-field span-2">
                        <div class="current-asset-bar">
                            <span>Archivo actual: <strong><?= e($docEditar['nombre_original']) ?></strong> · <?= e($docEditar['formato']) ?> · <?= e(formatTamanoDoc($docEditar['tamano'] ?? 0)) ?></span>
                            <a class="tbl-btn-download" href="<?= e(urlLocal('intranet_documento.php?id=' . (int)$docEditar['id'])) ?>">Descargar archivo actual</a>
                        </div>
                        <label for="edit-doc-archivo">Reemplazar archivo <span class="field-hint">(opcional, máx. 25 MB)</span></label>
                        <input id="edit-doc-archivo" type="file" name="archivo" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip">
                    </div>
                </div>

                <div class="form-actions-bar">
                    <div class="form-actions-left">
                        <div class="inline-field-group">
                            <label for="edit-doc-orden">Orden</label>
                            <input id="edit-doc-orden" type="number" name="orden" value="<?= (int)($docEditar['orden'] ?? 0) ?>">
                        </div>

                        <label class="user-check-toggle" for="edit-doc-activo">
                            <input id="edit-doc-activo" type="checkbox" name="activo" <?= (int)$docEditar['activo'] === 1 ? 'checked' : '' ?>>
                            <span>Visible en Intranet</span>
                        </label>
                    </div>

                    <div class="form-actions-buttons">
                        <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" name="actualizar_documento" value="1" class="adm-btn-primary">Guardar cambios</button>
                    </div>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($itemEditar): ?>
        <section class="admin-panel-card" id="editar-acceso">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </span>
                    <div>
                        <h2>Editar <?= $tipoEditar === 'rapido' ? 'acceso rápido' : 'módulo de intranet' ?></h2>
                        <p>Actualiza la información del registro seleccionado.</p>
                    </div>
                </div>
                <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/intranet_adm.php')) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="accion" value="actualizar_item">
                <input type="hidden" name="id" value="<?= (int)$itemEditar['id'] ?>">
                <input type="hidden" name="tipo" value="<?= e($tipoEditar) ?>">

                <div class="user-form-grid">
                    <div class="user-field">
                        <label for="edit-item-titulo">Título</label>
                        <input id="edit-item-titulo" type="text" name="titulo" value="<?= e($itemEditar['titulo'] ?? '') ?>">
                    </div>

                    <div class="user-field">
                        <label for="edit-item-icono">Ícono representativo</label>
                        <input id="edit-item-icono" type="text" name="icono" value="<?= e($itemEditar['icono'] ?? '') ?>">
                    </div>

                    <div class="user-field span-2">
                        <label for="edit-item-desc">Descripción corta</label>
                        <textarea id="edit-item-desc" name="descripcion" rows="2"><?= e($itemEditar['descripcion'] ?? '') ?></textarea>
                    </div>

                    <div class="user-field">
                        <label for="edit-item-img">Imagen opcional</label>
                        <?php if (!empty($itemEditar['imagen'])): ?>
                            <div class="current-thumb-box">
                                <img src="<?= e(imagenUrl($itemEditar['imagen'])) ?>" alt="<?= e($itemEditar['titulo'] ?: 'Imagen actual') ?>">
                                <label class="user-check-toggle">
                                    <input type="checkbox" name="eliminar_imagen">
                                    <span>Eliminar imagen actual</span>
                                </label>
                            </div>
                        <?php endif; ?>
                        <input id="edit-item-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                    </div>

                    <div class="user-field">
                        <label for="edit-item-enlace">Enlace destino</label>
                        <input id="edit-item-enlace" type="text" name="enlace" value="<?= e($itemEditar['enlace'] ?: '#') ?>">
                    </div>
                </div>

                <div class="form-actions-bar">
                    <div class="form-actions-left">
                        <div class="inline-field-group">
                            <label for="edit-item-orden">Orden</label>
                            <input id="edit-item-orden" type="number" name="orden" value="<?= (int)($itemEditar['orden'] ?? 0) ?>">
                        </div>

                        <label class="user-check-toggle" for="edit-item-activo">
                            <input id="edit-item-activo" type="checkbox" name="activo" <?= (int)$itemEditar['activo'] === 1 ? 'checked' : '' ?>>
                            <span>Activo</span>
                        </label>
                    </div>

                    <div class="form-actions-buttons">
                        <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" name="actualizar_item" value="1" class="adm-btn-primary">Guardar cambios</button>
                    </div>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="admin-panel-card" id="modulos">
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
                    <h2>Módulos y Sistemas de Intranet</h2>
                    <p>Gestiona las tarjetas principales de sistemas internos (Cometidos, Calidad, SIRH, Correo, etc.) visibles en la Intranet.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/intranet_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_modulo">

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="mod-titulo">Título del módulo</label>
                    <input id="mod-titulo" type="text" name="titulo" placeholder="Ej: Gestión de Cometidos">
                </div>

                <div class="user-field">
                    <label for="mod-icono">Ícono representativo</label>
                    <input id="mod-icono" type="text" name="icono" placeholder="Ej: 🏥">
                </div>

                <div class="user-field span-2">
                    <label for="mod-desc">Descripción corta</label>
                    <textarea id="mod-desc" name="descripcion" rows="2" placeholder="Ej: Plataforma de solicitudes y resoluciones de cometidos funcionarios"></textarea>
                </div>

                <div class="user-field">
                    <label for="mod-img">Imagen o banner del módulo (opcional)</label>
                    <input id="mod-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="user-field">
                    <label for="mod-enlace">Enlace destino</label>
                    <input id="mod-enlace" type="text" name="enlace" placeholder="Ej: https://cometidos.hospitaldecurepto.cl" value="#">
                </div>
            </div>

            <div class="form-actions-bar">
                <div class="form-actions-left">
                    <div class="inline-field-group">
                        <label for="mod-orden">Orden</label>
                        <input id="mod-orden" type="number" name="orden" value="0">
                    </div>

                    <label class="user-check-toggle" for="mod-activo">
                        <input id="mod-activo" type="checkbox" name="activo" checked>
                        <span>Módulo activo</span>
                    </label>
                </div>

                <div class="form-actions-buttons">
                    <button type="submit" name="guardar_modulo" value="1" class="adm-btn-primary">Guardar módulo</button>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Módulos configurados</h3>
            <span><?= count($modulos) ?> elementos</span>
        </div>

        <?php if (empty($modulos)): ?>
            <div class="users-empty-state">Aún no hay módulos registrados en la Intranet.</div>
        <?php else: ?>
            <div class="adm-items-grid">
                <?php foreach ($modulos as $m):
                    $activoMod = (int)($m['activo'] ?? 0) === 1;
                ?>
                    <article class="adm-item-card <?= ($itemEditar && $tipoEditar === 'modulo' && (int)$itemEditar['id'] === (int)$m['id']) ? 'is-editing' : '' ?>">
                        <?php if (!empty($m['imagen'])): ?>
                            <div class="adm-item-media">
                                <img src="<?= e(imagenUrl($m['imagen'])) ?>" alt="<?= e($m['titulo'] ?: 'Módulo') ?>">
                            </div>
                        <?php else: ?>
                            <div class="adm-item-icon-band">
                                <span class="adm-doc-emblem"><?= e($m['icono'] ?: '🏥') ?></span>
                                <span class="adm-doc-fmt-label">Orden <?= (int)($m['orden'] ?? 0) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="adm-item-body">
                            <div class="adm-item-meta">
                                <span class="<?= $activoMod ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $activoMod ? 'Activo' : 'Inactivo' ?></span>
                                <span class="adm-meta-sep" aria-hidden="true">·</span>
                                <span>Orden <?= (int)($m['orden'] ?? 0) ?></span>
                            </div>

                            <h3><?= e($m['titulo'] ?: 'Sin título') ?></h3>
                            <?php if (!empty($m['descripcion'])): ?>
                                <p><?= e((string)$m['descripcion']) ?></p>
                            <?php endif; ?>

                            <div class="adm-item-actions">
                                <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/intranet_adm.php?tipo=modulo&editar=' . (int)$m['id'] . '#editar-acceso')) ?>">Editar</a>
                                <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/intranet_adm.php?tipo=modulo&eliminar=' . (int)$m['id'] . '&csrf=' . rawurlencode($csrfToken))) ?>" onclick="return confirm('¿Deseas eliminar este módulo?');">Eliminar</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-panel-card" id="accesos-rapidos">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon navy" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                </span>
                <div>
                    <h2>Accesos rápidos de Intranet</h2>
                    <p>Administra los accesos principales visibles bajo el saludo del funcionario.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/intranet_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_acceso_rapido">

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="acc-rap-titulo">Título del acceso</label>
                    <input id="acc-rap-titulo" type="text" name="titulo" placeholder="Ej: Autoconsulta">
                </div>

                <div class="user-field">
                    <label for="acc-rap-icono">Ícono representativo</label>
                    <input id="acc-rap-icono" type="text" name="icono" placeholder="Ej: 📄">
                </div>

                <div class="user-field span-2">
                    <label for="acc-rap-desc">Descripción corta</label>
                    <textarea id="acc-rap-desc" name="descripcion" rows="2" placeholder="Ej: Liquidaciones y certificados"></textarea>
                </div>

                <div class="user-field">
                    <label for="acc-rap-img">Imagen opcional</label>
                    <input id="acc-rap-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="user-field">
                    <label for="acc-rap-enlace">Enlace destino</label>
                    <input id="acc-rap-enlace" type="text" name="enlace" placeholder="Ej: https://..." value="#">
                </div>
            </div>

            <div class="form-actions-bar">
                <div class="form-actions-left">
                    <div class="inline-field-group">
                        <label for="acc-rap-orden">Orden</label>
                        <input id="acc-rap-orden" type="number" name="orden" value="0">
                    </div>

                    <label class="user-check-toggle" for="acc-rap-activo">
                        <input id="acc-rap-activo" type="checkbox" name="activo" checked>
                        <span>Acceso activo</span>
                    </label>
                </div>

                <div class="form-actions-buttons">
                    <button type="submit" name="guardar_acceso_rapido" value="1" class="adm-btn-primary">Guardar acceso rápido</button>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Accesos configurados</h3>
            <span><?= count($accesos) ?> elementos</span>
        </div>

        <div class="adm-items-grid">
            <?php foreach ($accesos as $a):
                $activo = (int)($a['activo'] ?? 0) === 1;
            ?>
                <article class="adm-item-card <?= ($itemEditar && $tipoEditar === 'rapido' && (int)$itemEditar['id'] === (int)$a['id']) ? 'is-editing' : '' ?>">
                    <?php if (!empty($a['imagen'])): ?>
                        <div class="adm-item-media">
                            <img src="<?= e(imagenUrl($a['imagen'])) ?>" alt="<?= e($a['titulo'] ?: 'Acceso rápido') ?>">
                        </div>
                    <?php else: ?>
                        <div class="adm-item-icon-band">
                            <span class="adm-doc-emblem"><?= e($a['icono'] ?: '•') ?></span>
                            <span class="adm-doc-fmt-label">Orden <?= (int)($a['orden'] ?? 0) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="adm-item-body">
                        <div class="adm-item-meta">
                            <span class="<?= $activo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $activo ? 'Activo' : 'Inactivo' ?></span>
                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <span>Orden <?= (int)($a['orden'] ?? 0) ?></span>
                        </div>

                        <h3><?= e($a['titulo'] ?: 'Sin título') ?></h3>
                        <?php if (!empty($a['descripcion'])): ?>
                            <p><?= e((string)$a['descripcion']) ?></p>
                        <?php endif; ?>

                        <div class="adm-item-actions">
                            <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/intranet_adm.php?tipo=rapido&editar=' . (int)$a['id'] . '#editar-acceso')) ?>">Editar</a>
                            <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/intranet_adm.php?tipo=rapido&eliminar=' . (int)$a['id'] . '&csrf=' . rawurlencode($csrfToken))) ?>" onclick="return confirm('¿Deseas eliminar este acceso rápido?');">Eliminar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="admin-panel-card" id="documentos">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                </span>
                <div>
                    <h2>Documentos y Formatos Tipo</h2>
                    <p>Sube formularios, plantillas y documentos institucionales disponibles para descarga en la Intranet.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/intranet_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_documento">

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="new-doc-titulo">Título del documento</label>
                    <input id="new-doc-titulo" type="text" name="titulo" placeholder="Ej: Solicitud de Permiso Administrativo" required>
                </div>

                <div class="user-field">
                    <label for="new-doc-cat">Categoría</label>
                    <input id="new-doc-cat" type="text" name="categoria" list="categoriasDocList" placeholder="Ej: Recursos Humanos" value="Recursos Humanos" required>
                </div>

                <div class="user-field span-2">
                    <label for="new-doc-desc">Descripción breve</label>
                    <textarea id="new-doc-desc" name="descripcion" rows="2" placeholder="Ej: Formato oficial para tramitación ante Jefatura y RR.HH."></textarea>
                </div>

                <div class="user-field span-2">
                    <label for="new-doc-archivo">Archivo descargable</label>
                    <input id="new-doc-archivo" type="file" name="archivo" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip" required>
                    <p class="field-help-text">Formatos permitidos: PDF, Word, Excel, PowerPoint, CSV, TXT o ZIP (máx. 25 MB).</p>
                </div>
            </div>

            <div class="form-actions-bar">
                <div class="form-actions-left">
                    <div class="inline-field-group">
                        <label for="new-doc-orden">Orden</label>
                        <input id="new-doc-orden" type="number" name="orden" value="0">
                    </div>

                    <label class="user-check-toggle" for="new-doc-activo">
                        <input id="new-doc-activo" type="checkbox" name="activo" checked>
                        <span>Visible en Intranet</span>
                    </label>
                </div>

                <div class="form-actions-buttons">
                    <button type="submit" name="guardar_documento" value="1" class="adm-btn-primary">Subir documento</button>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Documentos cargados</h3>
            <span><?= count($documentos) ?> archivos</span>
        </div>

        <?php if (empty($documentos)): ?>
            <div class="users-empty-state">Aún no hay documentos cargados en la Intranet.</div>
        <?php else: ?>
            <div class="adm-items-grid">
                <?php foreach ($documentos as $doc):
                    $fmtCls = $docFmtClass($doc['formato'] ?? '');
                    $activo = (int)($doc['activo'] ?? 0) === 1;
                ?>
                    <article class="adm-item-card <?= ($docEditar && (int)$docEditar['id'] === (int)$doc['id']) ? 'is-editing' : '' ?>">
                        <div class="adm-item-icon-band">
                            <span class="adm-doc-emblem <?= e($fmtCls) ?>" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                </svg>
                            </span>
                            <span class="adm-doc-fmt-label"><?= e($doc['formato'] ?: 'DOC') ?></span>
                        </div>

                        <div class="adm-item-body">
                            <div class="adm-item-meta">
                                <span class="adm-meta-accent"><?= e($doc['categoria'] ?: 'General') ?></span>
                                <span class="adm-meta-sep" aria-hidden="true">·</span>
                                <span><?= e(formatTamanoDoc($doc['tamano'] ?? 0)) ?></span>
                                <span class="adm-meta-sep" aria-hidden="true">·</span>
                                <span class="<?= $activo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $activo ? 'Activo' : 'Oculto' ?></span>
                            </div>

                            <h3><?= e($doc['titulo'] ?: 'Sin título') ?></h3>
                            <?php if (!empty($doc['descripcion'])): ?>
                                <p><?= e((string)$doc['descripcion']) ?></p>
                            <?php endif; ?>

                            <div class="adm-item-actions">
                                <a class="tbl-btn-download" href="<?= e(urlLocal('intranet_documento.php?id=' . (int)$doc['id'])) ?>">Descargar</a>
                                <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/intranet_adm.php?tipo=documento&editar=' . (int)$doc['id'] . '#editar-documento')) ?>">Editar</a>
                                <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/intranet_adm.php?tipo=documento&eliminar=' . (int)$doc['id'] . '&csrf=' . rawurlencode($csrfToken))) ?>" onclick="return confirm('¿Deseas eliminar este documento?');">Eliminar</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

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
    menu.querySelectorAll("a").forEach(function (link) { link.addEventListener("click", cerrar); });
    document.addEventListener("click", cerrar);
    window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) cerrar();
    });
});
</script>
</body>
</html>
