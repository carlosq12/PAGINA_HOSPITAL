<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/conexion.php';
require_once __DIR__ . '/../src/config/helpers.php';
require_once __DIR__ . '/../src/config/security.php';

$adminActual = requireAdmin();
$pdo = db();

$mensaje = '';
$tipoMensaje = 'ok';

if (!empty($_SESSION['adm_flash_msg'])) {
    $mensaje = (string)$_SESSION['adm_flash_msg'];
    $tipoMensaje = (string)($_SESSION['adm_flash_type'] ?? 'ok');
    unset($_SESSION['adm_flash_msg'], $_SESSION['adm_flash_type']);
}

function redirectUsers(string $msg, string $type = 'ok'): never
{
    $_SESSION['adm_flash_msg'] = $msg;
    $_SESSION['adm_flash_type'] = $type;
    header('Location: ' . urlLocal('admin/index_adm.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();

    if (isset($_POST['cerrar_sesion'])) {
        header('Location: ' . urlLocal('logout.php'));
        exit;
    }

    $idEditar = (int)($_POST['usuario_id'] ?? 0);
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $rut = normalizarRun((string)($_POST['rut'] ?? ''));
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $correo = trim((string)($_POST['correo'] ?? ''));
    $cargo = trim((string)($_POST['cargo'] ?? ''));
    $unidad = trim((string)($_POST['unidad'] ?? ''));
    $rolInput = trim((string)($_POST['rol'] ?? 'funcionario'));
    $rol = in_array($rolInput, ['admin', 'editor', 'funcionario'], true) ? $rolInput : 'funcionario';
    $clave = (string)($_POST['clave'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;

    if ($nombre === '' || $usuario === '') {
        redirectUsers('El nombre completo y el usuario de acceso son obligatorios.', 'error');
    }

    if ($idEditar > 0) {
        if ($idEditar === (int)$adminActual['id'] && ($rol !== 'admin' || $activo !== 1)) {
            redirectUsers('No puedes desactivar ni quitar el rol administrador a tu propia cuenta.', 'error');
        }

        $dup = $pdo->prepare('SELECT id FROM usuarios WHERE LOWER(usuario) = LOWER(?) AND id <> ? LIMIT 1');
        $dup->execute([$usuario, $idEditar]);
        if ($dup->fetch()) {
            redirectUsers('Ya existe otro usuario registrado con ese nombre de acceso.', 'error');
        }

        if ($clave !== '') {
            if (strlen($clave) < 6) {
                redirectUsers('La nueva contraseña debe tener al menos 6 caracteres.', 'error');
            }
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE usuarios SET nombre = ?, rut = ?, usuario = ?, correo = ?, cargo = ?, unidad = ?, rol = ?, clave = ?, activo = ? WHERE id = ?');
            $upd->execute([$nombre, $rut, $usuario, $correo, $cargo, $unidad, $rol, $hash, $activo, $idEditar]);
        } else {
            $upd = $pdo->prepare('UPDATE usuarios SET nombre = ?, rut = ?, usuario = ?, correo = ?, cargo = ?, unidad = ?, rol = ?, activo = ? WHERE id = ?');
            $upd->execute([$nombre, $rut, $usuario, $correo, $cargo, $unidad, $rol, $activo, $idEditar]);
        }

        redirectUsers('Usuario actualizado correctamente.');
    } else {
        $dup = $pdo->prepare('SELECT id FROM usuarios WHERE LOWER(usuario) = LOWER(?) LIMIT 1');
        $dup->execute([$usuario]);
        if ($dup->fetch()) {
            redirectUsers('Ya existe un usuario con ese nombre de acceso.', 'error');
        }

        if (strlen($clave) < 6) {
            redirectUsers('Debes ingresar una contraseña de al menos 6 caracteres.', 'error');
        }

        $hash = password_hash($clave, PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO usuarios (nombre, rut, usuario, correo, cargo, unidad, rol, clave, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$nombre, $rut, $usuario, $correo, $cargo, $unidad, $rol, $hash, $activo]);

        redirectUsers('Usuario creado correctamente.');
    }
}

if (isset($_GET['eliminar'])) {
    requireCsrfQuery();
    $idEliminar = (int)$_GET['eliminar'];
    if ($idEliminar <= 0) {
        redirectUsers('ID de usuario inválido.', 'error');
    }
    if ($idEliminar === (int)$adminActual['id']) {
        redirectUsers('No puedes eliminar tu propia cuenta de administrador.', 'error');
    }
    $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$idEliminar]);
    redirectUsers('Usuario eliminado correctamente.');
}

$usuarioEdicion = null;
if (isset($_GET['editar'])) {
    $idEditGet = (int)$_GET['editar'];
    if ($idEditGet > 0) {
        $stmtEdit = $pdo->prepare('SELECT id, nombre, rut, usuario, correo, cargo, unidad, rol, activo FROM usuarios WHERE id = ? LIMIT 1');
        $stmtEdit->execute([$idEditGet]);
        $usuarioEdicion = $stmtEdit->fetch() ?: null;
    }
}

$usuarios = $pdo->query('SELECT id, nombre, rut, usuario, correo, cargo, unidad, rol, activo FROM usuarios ORDER BY id DESC')->fetchAll();
$totalUsuarios = count($usuarios);
$usuariosActivos = count(array_filter($usuarios, static fn(array $u): bool => (int)$u['activo'] === 1));
$usuariosGestion = count(array_filter($usuarios, static fn(array $u): bool => in_array($u['rol'], ['admin', 'editor'], true)));
$usuariosFuncionarios = count(array_filter($usuarios, static fn(array $u): bool => $u['rol'] === 'funcionario'));

$roleLabels = [
    'admin' => 'Administrador',
    'editor' => 'Editor',
    'funcionario' => 'Funcionario',
];
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Administrador - Usuarios | Hospital de Curepto</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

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

        <button type="button"
                class="admin-menu-toggle"
                id="adminMenuToggle"
                aria-label="Abrir menú"
                aria-expanded="false">
            ☰
        </button>

        <nav class="admin-menu" id="adminMenu" aria-label="Navegación administrativa">
            <a href="<?= e(urlLocal('admin/index_adm.php')) ?>" class="active">Usuarios</a>
            <a href="<?= e(urlLocal('admin/galeria_adm.php')) ?>">Galería</a>
            <a href="<?= e(urlLocal('admin/inicio_adm.php')) ?>">Inicio</a>
            <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>">Quiénes somos</a>
            <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>">Administrar Intranet</a>
            <a href="<?= e(urlLocal('admin/campus_adm.php')) ?>">Campus Virtual</a>
            <form method="POST" action="<?= e(urlLocal('admin/index_adm.php')) ?>" class="admin-mobile-logout">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" name="cerrar_sesion" value="1" class="logout-btn">Cerrar sesión</button>
            </form>
        </nav>

        <form method="POST" action="<?= e(urlLocal('admin/index_adm.php')) ?>" class="admin-logout-form">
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

    <section class="admin-hero" aria-label="Encabezado de gestión de usuarios">
        <div>
            <span class="admin-hero-kicker">Panel Administrativo · Hospital de Curepto</span>
            <h1>Gestión de Usuarios</h1>
            <p>Administra las cuentas habilitadas del portal, sus roles de acceso y la validación por RUN mediante ClaveÚnica.</p>
        </div>

        <div class="admin-hero-actions">
            <a href="#formulario-bloque" class="hero-action-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <line x1="19" y1="8" x2="19" y2="14"></line>
                    <line x1="22" y1="11" x2="16" y2="11"></line>
                </svg>
                <span><?= $usuarioEdicion ? 'Ir a edición' : 'Nuevo usuario' ?></span>
            </a>

            <a href="#listado-usuarios" class="hero-action-secondary">
                <span>Ver listado</span>
            </a>
        </div>
    </section>

    <section class="admin-kpis" aria-label="Resumen de cuentas">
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
                <span>Usuarios registrados</span>
                <strong><?= $totalUsuarios ?></strong>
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
                <span>Cuentas activas</span>
                <strong><?= $usuariosActivos ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon navy" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Administradores y editores</span>
                <strong><?= $usuariosGestion ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon blue" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                    <circle cx="9" cy="10" r="2"></circle>
                    <path d="M15 8h2"></path>
                    <path d="M15 12h2"></path>
                    <path d="M7 16h10"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Funcionarios</span>
                <strong><?= $usuariosFuncionarios ?></strong>
            </div>
        </div>
    </section>

    <?php if ($mensaje !== ''): ?>
        <div class="admin-alert <?= $tipoMensaje === 'error' ? 'is-error' : '' ?>" role="status" aria-live="polite">
            <?php if ($tipoMensaje === 'error'): ?>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            <?php else: ?>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            <?php endif; ?>
            <span><?= e($mensaje) ?></span>
        </div>
    <?php endif; ?>

    <section class="admin-panel-card" id="formulario-bloque">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <line x1="19" y1="8" x2="19" y2="14"></line>
                        <line x1="22" y1="11" x2="16" y2="11"></line>
                    </svg>
                </span>
                <div>
                    <h2><?= $usuarioEdicion ? 'Editar Usuario' : 'Registrar Nuevo Usuario' ?></h2>
                    <p>El RUN será usado para validar el acceso funcionario mediante ClaveÚnica.</p>
                </div>
            </div>

            <?php if ($usuarioEdicion): ?>
                <span class="panel-edit-note">Editando cuenta #<?= (int)$usuarioEdicion['id'] ?> · <?= e($usuarioEdicion['nombre']) ?></span>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/index_adm.php')) ?>" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <?php if ($usuarioEdicion): ?>
                <input type="hidden" name="usuario_id" value="<?= (int)$usuarioEdicion['id'] ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="campo-nombre">Nombre completo</label>
                    <input type="text"
                           id="campo-nombre"
                           name="nombre"
                           required
                           placeholder="Ej: María González Soto"
                           value="<?= e($usuarioEdicion['nombre'] ?? '') ?>">
                </div>

                <div class="user-field">
                    <label for="campo-rut">RUN / RUT</label>
                    <input type="text"
                           id="campo-rut"
                           name="rut"
                           class="mono-input"
                           required
                           placeholder="11.111.111-1"
                           value="<?= e($usuarioEdicion['rut'] ?? '') ?>">
                </div>

                <div class="user-field">
                    <label for="campo-usuario">Usuario login</label>
                    <input type="text"
                           id="campo-usuario"
                           name="usuario"
                           required
                           placeholder="Ej: mgonzalez"
                           value="<?= e($usuarioEdicion['usuario'] ?? '') ?>"
                           autocomplete="off">
                </div>

                <div class="user-field">
                    <label for="campo-correo">Correo electrónico</label>
                    <input type="email"
                           id="campo-correo"
                           name="correo"
                           placeholder="nombre@hospitalcurepto.cl"
                           value="<?= e($usuarioEdicion['correo'] ?? '') ?>">
                </div>

                <div class="user-field">
                    <label for="campo-cargo">Cargo</label>
                    <input type="text"
                           id="campo-cargo"
                           name="cargo"
                           placeholder="Ej: Encargado TIC"
                           value="<?= e($usuarioEdicion['cargo'] ?? '') ?>">
                </div>

                <div class="user-field">
                    <label for="campo-unidad">Unidad</label>
                    <input type="text"
                           id="campo-unidad"
                           name="unidad"
                           placeholder="Ej: TIC, SOME, Urgencia"
                           value="<?= e($usuarioEdicion['unidad'] ?? '') ?>">
                </div>

                <div class="user-field">
                    <label for="campo-rol">Rol</label>
                    <?php $rolActual = $usuarioEdicion['rol'] ?? 'funcionario'; ?>
                    <select id="campo-rol" name="rol">
                        <option value="admin" <?= $rolActual === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        <option value="editor" <?= $rolActual === 'editor' ? 'selected' : '' ?>>Editor</option>
                        <option value="funcionario" <?= $rolActual === 'funcionario' ? 'selected' : '' ?>>Funcionario</option>
                    </select>
                </div>

                <div class="user-field">
                    <label for="campo-clave">
                        Contraseña
                        <?php if ($usuarioEdicion): ?>
                            <span class="field-hint">(dejar vacío para conservar)</span>
                        <?php endif; ?>
                    </label>
                    <input type="password"
                           id="campo-clave"
                           name="clave"
                           placeholder="<?= $usuarioEdicion ? 'Sin cambios' : 'Ingrese contraseña de acceso' ?>"
                           <?= $usuarioEdicion ? '' : 'required' ?>
                           autocomplete="new-password">
                </div>
            </div>

            <div class="form-actions-bar">
                <label class="user-check-toggle" for="campo-activo">
                    <input type="checkbox"
                           id="campo-activo"
                           name="activo"
                           value="1"
                           <?= (!$usuarioEdicion || (int)$usuarioEdicion['activo'] === 1) ? 'checked' : '' ?>>
                    <span>Usuario activo</span>
                </label>

                <div class="form-actions-buttons">
                    <?php if ($usuarioEdicion): ?>
                        <a href="<?= e(urlLocal('admin/index_adm.php')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" class="adm-btn-primary">Actualizar usuario</button>
                    <?php else: ?>
                        <button type="submit" name="guardar_nuevo" value="1" class="adm-btn-primary">Guardar usuario</button>
                    <?php endif; ?>
                </div>
            </div>

        </form>
    </section>

    <section class="admin-panel-card" id="listado-usuarios">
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
                    <h2>Usuarios registrados</h2>
                    <p>Nómina oficial de funcionarios, editores y administradores habilitados en el portal.</p>
                </div>
            </div>

            <span class="users-count-meta" id="usersCountMeta">
                Mostrando <?= $totalUsuarios ?> de <?= $totalUsuarios ?>
            </span>
        </div>

        <div class="users-toolbar">
            <div class="users-search-wrap">
                <span class="users-search-icon" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </span>
                <input type="search"
                       id="usersSearchInput"
                       class="users-search-input"
                       placeholder="Buscar por nombre, RUN, usuario o unidad..."
                       aria-label="Buscar usuarios">
            </div>

            <div class="users-filter-group" role="tablist" aria-label="Filtrar usuarios">
                <button type="button" class="users-filter-btn active" data-filter="todos" role="tab" aria-selected="true">Todos</button>
                <button type="button" class="users-filter-btn" data-filter="activos" role="tab" aria-selected="false">Activos</button>
                <button type="button" class="users-filter-btn" data-filter="inactivos" role="tab" aria-selected="false">Inactivos</button>
                <button type="button" class="users-filter-btn" data-filter="gestion" role="tab" aria-selected="false">Admin y Editores</button>
                <button type="button" class="users-filter-btn" data-filter="funcionario" role="tab" aria-selected="false">Funcionarios</button>
            </div>
        </div>

        <div class="users-table-wrap">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Funcionario</th>
                        <th>RUN</th>
                        <th>Usuario</th>
                        <th>Cargo y unidad</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th class="col-actions">Acciones</th>
                    </tr>
                </thead>

                <tbody id="usersTableBody">
                    <?php foreach ($usuarios as $u):
                        $esActivo = (int)$u['activo'] === 1;
                        $rolTexto = $roleLabels[$u['rol']] ?? $u['rol'];
                        $enEdicion = $usuarioEdicion && (int)$usuarioEdicion['id'] === (int)$u['id'];
                        $searchHaystack = mb_strtolower(implode(' ', [
                            $u['nombre'] ?? '',
                            $u['rut'] ?? '',
                            $u['usuario'] ?? '',
                            $u['correo'] ?? '',
                            $u['cargo'] ?? '',
                            $u['unidad'] ?? '',
                            $rolTexto,
                        ]));
                    ?>
                        <tr class="user-data-row <?= $enEdicion ? 'is-editing' : '' ?>"
                            data-role="<?= e($u['rol']) ?>"
                            data-active="<?= $esActivo ? '1' : '0' ?>"
                            data-search="<?= e($searchHaystack) ?>">
                            <td class="user-id-cell">#<?= (int)$u['id'] ?></td>

                            <td>
                                <span class="user-primary-name"><?= e($u['nombre']) ?></span>
                                <span class="user-sub-meta"><?= e($u['correo'] ?: 'Sin correo registrado') ?></span>
                            </td>

                            <td><span class="user-rut-text"><?= e($u['rut'] ?: 'Sin RUN') ?></span></td>

                            <td><span class="user-login-text"><?= e($u['usuario']) ?></span></td>

                            <td>
                                <span class="user-cargo-text"><?= e($u['cargo'] ?: 'Sin cargo') ?></span>
                                <span class="user-sub-meta"><?= e($u['unidad'] ?: 'Sin unidad') ?></span>
                            </td>

                            <td>
                                <span class="user-role-text <?= $u['rol'] === 'admin' ? 'role-admin' : '' ?>"><?= e($rolTexto) ?></span>
                            </td>

                            <td>
                                <?php if ($esActivo): ?>
                                    <span class="user-status-text is-active">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                        <span>Activo</span>
                                    </span>
                                <?php else: ?>
                                    <span class="user-status-text is-inactive">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <line x1="18" y1="6" x2="6" y2="18"></line>
                                            <line x1="6" y1="6" x2="18" y2="18"></line>
                                        </svg>
                                        <span>Inactivo</span>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="user-row-actions">
                                    <a href="<?= e(urlLocal('admin/index_adm.php?editar=' . (int)$u['id'] . '#formulario-bloque')) ?>"
                                       class="tbl-btn-edit"
                                       aria-label="Editar usuario <?= e($u['nombre']) ?>">
                                        Editar
                                    </a>

                                    <a href="<?= e(urlLocal('admin/index_adm.php?eliminar=' . (int)$u['id'] . '&csrf=' . rawurlencode($csrfToken))) ?>"
                                       class="tbl-btn-delete"
                                       onclick="return confirm('¿Deseas eliminar esta cuenta?');"
                                       aria-label="Eliminar usuario <?= e($u['nombre']) ?>">
                                        Eliminar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="users-empty-state <?= $totalUsuarios > 0 ? 'is-hidden' : '' ?>" id="usersEmptyState">
                No se encontraron usuarios que coincidan con la búsqueda o filtro seleccionado.
            </div>
        </div>
    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.getElementById("adminMenuToggle");
    const menu = document.getElementById("adminMenu");

    if (toggle && menu) {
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
    }

    const searchInput = document.getElementById("usersSearchInput");
    const filterButtons = Array.from(document.querySelectorAll(".users-filter-btn"));
    const rows = Array.from(document.querySelectorAll(".user-data-row"));
    const emptyState = document.getElementById("usersEmptyState");
    const countMeta = document.getElementById("usersCountMeta");

    let activeFilter = "todos";

    function applyUserFilters() {
        const query = (searchInput ? searchInput.value : "").trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach(function (row) {
            const role = row.getAttribute("data-role") || "";
            const active = row.getAttribute("data-active") === "1";
            const haystack = row.getAttribute("data-search") || "";

            let matchesFilter = true;
            if (activeFilter === "activos") matchesFilter = active;
            else if (activeFilter === "inactivos") matchesFilter = !active;
            else if (activeFilter === "gestion") matchesFilter = role === "admin" || role === "editor";
            else if (activeFilter === "funcionario") matchesFilter = role === "funcionario";

            const matchesQuery = !query || haystack.indexOf(query) !== -1;
            const visible = matchesFilter && matchesQuery;

            row.classList.toggle("is-hidden", !visible);
            if (visible) visibleCount += 1;
        });

        if (countMeta) countMeta.textContent = "Mostrando " + visibleCount + " de " + rows.length;
        if (emptyState) emptyState.classList.toggle("is-hidden", visibleCount > 0);
    }

    if (searchInput) searchInput.addEventListener("input", applyUserFilters);

    filterButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            activeFilter = btn.getAttribute("data-filter") || "todos";
            filterButtons.forEach(function (item) {
                const isSelected = item === btn;
                item.classList.toggle("active", isSelected);
                item.setAttribute("aria-selected", isSelected ? "true" : "false");
            });
            applyUserFilters();
        });
    });
});
</script>
</body>
</html>
