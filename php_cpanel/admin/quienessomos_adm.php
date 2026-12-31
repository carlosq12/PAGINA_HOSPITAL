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

function redirectQs(string $msg, string $type = 'ok'): never
{
    $_SESSION['adm_flash_msg'] = $msg;
    $_SESSION['adm_flash_type'] = $type;
    header('Location: ' . urlLocal('admin/quienessomos_adm.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();

    if (isset($_POST['cerrar_sesion'])) {
        header('Location: ' . urlLocal('logout.php'));
        exit;
    }

    $accion = trim((string)($_POST['accion'] ?? ''));

    if ($accion === 'guardar_qs' || isset($_POST['guardar_qs'])) {
        $tituloHero = trim((string)($_POST['titulo_hero'] ?? ''));
        $textoHero = trim((string)($_POST['texto_hero'] ?? ''));
        $historia = trim((string)($_POST['historia'] ?? ''));
        $mision = trim((string)($_POST['mision'] ?? ''));
        $vision = trim((string)($_POST['vision'] ?? ''));
        $compromiso = trim((string)($_POST['compromiso'] ?? ''));

        $qsActual = $pdo->query('SELECT id, imagen_principal FROM quienes_somos ORDER BY id ASC LIMIT 1')->fetch();
        $imagenFinal = (string)($qsActual['imagen_principal'] ?? '');

        $uploadErr = null;
        $nuevaImg = isset($_FILES['imagen_principal']) ? uploadImage($_FILES['imagen_principal'], 'quienessomos', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectQs($uploadErr, 'error');
        }
        if ($nuevaImg !== null) {
            $imagenFinal = $nuevaImg;
        }

        if ($qsActual) {
            $upd = $pdo->prepare('UPDATE quienes_somos SET titulo_hero = ?, texto_hero = ?, historia = ?, mision = ?, vision = ?, compromiso = ?, imagen_principal = ? WHERE id = ?');
            $upd->execute([$tituloHero, $textoHero, $historia, $mision, $vision, $compromiso, $imagenFinal, (int)$qsActual['id']]);
        } else {
            $ins = $pdo->prepare('INSERT INTO quienes_somos (titulo_hero, texto_hero, historia, mision, vision, compromiso, imagen_principal) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$tituloHero, $textoHero, $historia, $mision, $vision, $compromiso, $imagenFinal]);
        }

        redirectQs('Información institucional actualizada correctamente.');
    }

    if ($accion === 'guardar_directivo' || isset($_POST['guardar_directivo'])) {
        $dirId = (int)($_POST['directivo_id'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $cargo = trim((string)($_POST['cargo'] ?? ''));
        $orden = (int)($_POST['orden'] ?? 1);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '' || $cargo === '') {
            redirectQs('Nombre y cargo del directivo son obligatorios.', 'error');
        }

        $uploadErr = null;
        $nuevaFoto = isset($_FILES['imagen_directivo']) ? uploadImage($_FILES['imagen_directivo'], 'directivo', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectQs($uploadErr, 'error');
        }

        if ($dirId > 0) {
            $cur = $pdo->prepare('SELECT imagen FROM directivos WHERE id = ? LIMIT 1');
            $cur->execute([$dirId]);
            $row = $cur->fetch();
            $imgFinal = $nuevaFoto ?: (string)($row['imagen'] ?? '');

            $upd = $pdo->prepare('UPDATE directivos SET nombre = ?, cargo = ?, imagen = ?, orden = ?, activo = ? WHERE id = ?');
            $upd->execute([$nombre, $cargo, $imgFinal, $orden, $activo, $dirId]);
            redirectQs('Directivo actualizado correctamente.');
        } else {
            $ins = $pdo->prepare('INSERT INTO directivos (nombre, cargo, imagen, orden, activo) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$nombre, $cargo, $nuevaFoto ?: '', $orden, $activo]);
            redirectQs('Directivo agregado correctamente.');
        }
    }
}

if (isset($_GET['eliminar_directivo'])) {
    requireCsrfQuery();
    $idDel = (int)$_GET['eliminar_directivo'];
    if ($idDel > 0) {
        $stmt = $pdo->prepare('SELECT imagen FROM directivos WHERE id = ? LIMIT 1');
        $stmt->execute([$idDel]);
        $row = $stmt->fetch();
        $pdo->prepare('DELETE FROM directivos WHERE id = ?')->execute([$idDel]);
        if ($row && !empty($row['imagen'])) {
            safeDeleteLocalFile((string)$row['imagen'], ['src/img']);
        }
    }
    redirectQs('Directivo eliminado correctamente.');
}

$qs = $pdo->query('SELECT * FROM quienes_somos ORDER BY id ASC LIMIT 1')->fetch() ?: [
    'titulo_hero' => '¿Quiénes somos?',
    'texto_hero' => '',
    'historia' => '',
    'mision' => '',
    'vision' => '',
    'compromiso' => '',
    'imagen_principal' => '',
];

$directivos = $pdo->query('SELECT * FROM directivos ORDER BY orden ASC, id ASC')->fetchAll();
$directivosActivos = count(array_filter($directivos, static fn(array $d): bool => (int)$d['activo'] === 1));
$directivosOcultos = count($directivos) - $directivosActivos;

$directivoEditar = null;
if (isset($_GET['editar_directivo'])) {
    $stmt = $pdo->prepare('SELECT * FROM directivos WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_GET['editar_directivo']]);
    $directivoEditar = $stmt->fetch() ?: null;
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiénes Somos - Panel Administrador | Hospital de Curepto</title>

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
            <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>" class="active">Quiénes somos</a>
            <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>">Administrar Intranet</a>
            <a href="<?= e(urlLocal('admin/campus_adm.php')) ?>">Campus Virtual</a>
            <form method="POST" action="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>" class="admin-mobile-logout">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" name="cerrar_sesion" value="1" class="logout-btn">Cerrar sesión</button>
            </form>
        </nav>

        <form method="POST" action="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>" class="admin-logout-form">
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

    <section class="admin-hero" aria-label="Encabezado de gestión institucional">
        <div>
            <span class="admin-hero-kicker">Panel Administrativo · Hospital de Curepto</span>
            <h1>Identidad Institucional y Equipo Directivo</h1>
            <p>Edita la historia, misión, visión, valores institucionales, imagen principal y nómina de autoridades visibles en el portal.</p>
        </div>

        <div class="admin-hero-actions">
            <a href="#informacion-institucional" class="hero-action-primary"><span>Editar pilares</span></a>
            <a href="#equipo-directivo" class="hero-action-secondary"><span>Equipo directivo</span></a>
        </div>
    </section>

    <section class="admin-kpis cols-3" aria-label="Resumen de equipo directivo">
        <div class="admin-kpi-card">
            <span class="admin-kpi-icon pink" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Directivos registrados</span>
                <strong><?= count($directivos) ?></strong>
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
                <span>Visibles en el sitio web</span>
                <strong><?= $directivosActivos ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon navy" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                    <path d="M1 1l22 22"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Perfiles ocultos</span>
                <strong><?= $directivosOcultos ?></strong>
            </div>
        </div>
    </section>

    <?php if ($mensaje !== ''): ?>
        <div class="admin-alert <?= $tipoMensaje === 'error' ? 'is-error' : '' ?>" role="status" aria-live="polite">
            <span><?= e($mensaje) ?></span>
        </div>
    <?php endif; ?>

    <section class="admin-panel-card" id="informacion-institucional">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21h18"></path>
                        <path d="M5 21V7l8-4v18"></path>
                        <path d="M19 21V11l-6-4"></path>
                    </svg>
                </span>
                <div>
                    <h2>Gestor ¿Quiénes somos?</h2>
                    <p>Edita la información principal, historia y pilares estratégicos de la página institucional.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_qs">

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="qs-titulo">Título principal</label>
                    <input id="qs-titulo" type="text" name="titulo_hero" value="<?= e($qs['titulo_hero'] ?? '') ?>" required>
                </div>

                <div class="user-field">
                    <label for="qs-imagen">Actualizar imagen principal</label>
                    <input id="qs-imagen" type="file" name="imagen_principal" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="user-field span-2">
                    <label for="qs-intro">Texto de introducción corporativa</label>
                    <textarea id="qs-intro" name="texto_hero" rows="3" required><?= e($qs['texto_hero'] ?? '') ?></textarea>
                </div>

                <div class="user-field span-2">
                    <label for="qs-historia">Nuestra historia</label>
                    <textarea id="qs-historia" name="historia" rows="5" required><?= e($qs['historia'] ?? '') ?></textarea>
                </div>

                <div class="user-field">
                    <label for="qs-mision">Misión institucional</label>
                    <textarea id="qs-mision" name="mision" rows="5" required><?= e($qs['mision'] ?? '') ?></textarea>
                </div>

                <div class="user-field">
                    <label for="qs-vision">Visión institucional</label>
                    <textarea id="qs-vision" name="vision" rows="5" required><?= e($qs['vision'] ?? '') ?></textarea>
                </div>

                <div class="user-field span-2">
                    <label for="qs-compromiso">Nuestro compromiso y valores institucionales</label>
                    <textarea id="qs-compromiso" name="compromiso" rows="4" required><?= e($qs['compromiso'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions-bar align-end">
                <button type="submit" name="guardar_qs" value="1" class="adm-btn-primary">Guardar cambios corporativos</button>
            </div>
        </form>

        <?php if (!empty($qs['imagen_principal'])): ?>
            <div class="panel-subhead">
                <h3>Imagen corporativa actual</h3>
                <span>Portada institucional</span>
            </div>
            <div class="adm-preview-frame">
                <img src="<?= e(imagenUrl($qs['imagen_principal'])) ?>" alt="Imagen principal del Hospital de Curepto">
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-panel-card" id="editar-directivo">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </span>
                <div>
                    <h2><?= $directivoEditar ? 'Editar Miembro Directivo' : 'Agregar Miembro Directivo' ?></h2>
                    <p><?= $directivoEditar ? ('Modificando el perfil de ' . e($directivoEditar['nombre'])) : 'Registra un nuevo integrante del equipo directivo.' ?></p>
                </div>
            </div>

            <?php if ($directivoEditar): ?>
                <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_directivo">
            <?php if ($directivoEditar): ?>
                <input type="hidden" name="directivo_id" value="<?= (int)$directivoEditar['id'] ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="dir-nombre">Nombre completo</label>
                    <input id="dir-nombre" type="text" name="nombre" value="<?= e($directivoEditar['nombre'] ?? '') ?>" required>
                </div>

                <div class="user-field">
                    <label for="dir-cargo">Cargo / Jefatura</label>
                    <input id="dir-cargo" type="text" name="cargo" value="<?= e($directivoEditar['cargo'] ?? '') ?>" required>
                </div>

                <div class="user-field">
                    <label for="dir-foto">Fotografía de perfil</label>
                    <input id="dir-foto" type="file" name="imagen_directivo" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="user-field">
                    <label for="dir-orden">Prioridad / Orden de aparición</label>
                    <input id="dir-orden" type="number" name="orden" value="<?= (int)($directivoEditar['orden'] ?? (count($directivos) + 1)) ?>">
                </div>
            </div>

            <div class="form-actions-bar">
                <label class="user-check-toggle" for="dir-activo">
                    <input id="dir-activo" type="checkbox" name="activo" <?= (!$directivoEditar || (int)$directivoEditar['activo'] === 1) ? 'checked' : '' ?>>
                    <span>Visible en el sitio público</span>
                </label>

                <div class="form-actions-buttons">
                    <?php if ($directivoEditar): ?>
                        <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>" class="adm-btn-secondary">Cancelar</a>
                    <?php endif; ?>
                    <button type="submit" name="guardar_directivo" value="1" class="adm-btn-primary">
                        <?= $directivoEditar ? 'Actualizar directivo' : 'Guardar directivo' ?>
                    </button>
                </div>
            </div>
        </form>
    </section>

    <section class="admin-panel-card" id="equipo-directivo">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon navy" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
                <div>
                    <h2>Equipo Directivo Actual</h2>
                    <p>Administre los miembros del consejo técnico, jefaturas y autoridades visibles.</p>
                </div>
            </div>
            <span class="users-count-meta"><?= count($directivos) ?> miembros</span>
        </div>

        <div class="adm-items-grid">
            <?php foreach ($directivos as $d):
                $activo = (int)$d['activo'] === 1;
            ?>
                <article class="adm-item-card <?= ($directivoEditar && (int)$directivoEditar['id'] === (int)$d['id']) ? 'is-editing' : '' ?>">
                    <div class="adm-item-media is-portrait">
                        <img src="<?= e(imagenUrl($d['imagen'] ?? '')) ?>" alt="<?= e($d['nombre']) ?>">
                    </div>

                    <div class="adm-item-body">
                        <div class="adm-item-meta">
                            <span class="<?= $activo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $activo ? 'Activo en web' : 'Oculto' ?></span>
                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <span>Orden <?= (int)$d['orden'] ?></span>
                        </div>

                        <h3><?= e($d['nombre']) ?></h3>
                        <p><?= e($d['cargo']) ?></p>

                        <div class="adm-item-actions">
                            <a href="<?= e(urlLocal('admin/quienessomos_adm.php?editar_directivo=' . (int)$d['id'] . '#editar-directivo')) ?>" class="tbl-btn-edit">Editar</a>
                            <a href="<?= e(urlLocal('admin/quienessomos_adm.php?eliminar_directivo=' . (int)$d['id'] . '&csrf=' . rawurlencode($csrfToken))) ?>" class="tbl-btn-delete" onclick="return confirm('¿Deseas eliminar este directivo?');">Eliminar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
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
    document.addEventListener("click", cerrar);
    window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) cerrar();
    });
});
</script>
</body>
</html>
