<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

startSecureSession();

$userActual = currentUser();
if ($userActual !== null) {
    $dest = $userActual['rol'] === 'admin' ? urlLocal('admin/index_adm.php') : urlLocal('intranet.php');
    header('Location: ' . $dest);
    exit;
}

$pdo = db();

// Verifica si ya existe algún administrador activo con contraseña segura hasheada
$admins = $pdo->query("SELECT id, usuario, clave FROM usuarios WHERE rol = 'admin' AND activo = 1")->fetchAll();
$needsAdminSetup = true;
foreach ($admins as $adm) {
    $hash = (string)($adm['clave'] ?? '');
    if (preg_match('/^\$(2[ayb]|argon2i|argon2id)\$/', $hash)) {
        $needsAdminSetup = false;
        break;
    }
}

$error = '';
if (!empty($_SESSION['login_error'])) {
    $error = (string)$_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

$activeTab = $needsAdminSetup ? 'admin' : 'claveunica';
if (isset($_GET['tab']) && $_GET['tab'] === 'admin') {
    $activeTab = 'admin';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activeTab = 'admin';
    requireCsrfPost();

    $accion = trim((string)($_POST['accion'] ?? ''));

    if ($accion === 'setup_admin') {
        if (!$needsAdminSetup) {
            $error = 'La configuración inicial de administrador ya fue completada.';
        } else {
            $claveNueva = (string)($_POST['clave_nueva'] ?? '');
            $claveConfirmar = (string)($_POST['clave_confirmar'] ?? '');

            if (strlen($claveNueva) < 8) {
                $error = 'La contraseña debe tener al menos 8 caracteres.';
            } elseif ($claveNueva !== $claveConfirmar) {
                $error = 'Las contraseñas no coinciden.';
            } else {
                $hash = password_hash($claveNueva, PASSWORD_DEFAULT);

                $existingAdmin = $pdo->query("SELECT id, nombre, usuario, rut, correo, cargo, unidad FROM usuarios WHERE rol = 'admin' ORDER BY id ASC LIMIT 1")->fetch();
                if ($existingAdmin) {
                    $upd = $pdo->prepare("UPDATE usuarios SET clave = ?, activo = 1 WHERE id = ?");
                    $upd->execute([$hash, (int)$existingAdmin['id']]);
                    $adminId = (int)$existingAdmin['id'];
                    $adminNombre = (string)($existingAdmin['nombre'] ?: 'Administrador');
                    $adminUsuario = (string)($existingAdmin['usuario'] ?: 'admin');
                    $adminRut = (string)($existingAdmin['rut'] ?? '');
                    $adminCorreo = (string)($existingAdmin['correo'] ?? '');
                    $adminCargo = (string)($existingAdmin['cargo'] ?? 'Administrador');
                    $adminUnidad = (string)($existingAdmin['unidad'] ?? 'TI');
                } else {
                    $ins = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, rut, correo, cargo, unidad, clave, rol, activo) VALUES ('Administrador', 'admin', '', '', 'Administrador', 'Informática', ?, 'admin', 1)");
                    $ins->execute([$hash]);
                    $adminId = (int)$pdo->lastInsertId();
                    $adminNombre = 'Administrador';
                    $adminUsuario = 'admin';
                    $adminRut = '';
                    $adminCorreo = '';
                    $adminCargo = 'Administrador';
                    $adminUnidad = 'Informática';
                }

                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $adminId;
                $_SESSION['nombre'] = $adminNombre;
                $_SESSION['usuario'] = $adminUsuario;
                $_SESSION['rut'] = $adminRut;
                $_SESSION['correo'] = $adminCorreo;
                $_SESSION['cargo'] = $adminCargo;
                $_SESSION['unidad'] = $adminUnidad;
                $_SESSION['rol'] = 'admin';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: ' . urlLocal('admin/index_adm.php'));
                exit;
            }
        }
    } else {
        $usuarioInput = trim((string)($_POST['usuario'] ?? ''));
        $claveInput = (string)($_POST['clave'] ?? '');

        if ($usuarioInput === '' || $claveInput === '') {
            $error = 'Debes ingresar tu usuario y contraseña.';
        } elseif (!checkLoginRateLimit($usuarioInput)) {
            $error = 'Demasiados intentos fallidos. Espera 15 minutos antes de volver a intentar.';
        } else {
            $stmt = $pdo->prepare("SELECT id, nombre, usuario, rut, correo, cargo, unidad, clave, rol, activo FROM usuarios WHERE LOWER(usuario) = LOWER(?) AND rol = 'admin' AND activo = 1 LIMIT 1");
            $stmt->execute([$usuarioInput]);
            $user = $stmt->fetch();

            $validPassword = false;
            if (is_array($user) && !empty($user['clave'])) {
                $validPassword = password_verify($claveInput, (string)$user['clave']);
            }

            if ($validPassword) {
                clearLoginFailures($usuarioInput);
                if (password_needs_rehash((string)$user['clave'], PASSWORD_DEFAULT)) {
                    $rehash = password_hash($claveInput, PASSWORD_DEFAULT);
                    $pdo->prepare('UPDATE usuarios SET clave = ? WHERE id = ?')->execute([$rehash, (int)$user['id']]);
                }

                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int)$user['id'];
                $_SESSION['nombre'] = (string)$user['nombre'];
                $_SESSION['usuario'] = (string)$user['usuario'];
                $_SESSION['rut'] = (string)($user['rut'] ?? '');
                $_SESSION['correo'] = (string)($user['correo'] ?? '');
                $_SESSION['cargo'] = (string)($user['cargo'] ?? '');
                $_SESSION['unidad'] = (string)($user['unidad'] ?? '');
                $_SESSION['rol'] = 'admin';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: ' . urlLocal('admin/index_adm.php'));
                exit;
            }

            recordLoginFailure($usuarioInput);
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - Hospital de Curepto</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/login.css?v=2')) ?>">
</head>

<body>

<main class="login-container">

    <section class="login-box" aria-labelledby="titulo-login">

        <header class="logo-area">
            <img src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="Hospital de Curepto">
            <h1 id="titulo-login">Portal de Acceso</h1>
            <p>Hospital de Curepto</p>
        </header>

        <?php if ($error !== ''): ?>
            <div class="error" role="alert" aria-live="polite">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="login-options" role="tablist" aria-label="Tipos de acceso">
            <button
                type="button"
                id="tab-claveunica"
                class="option-btn <?= $activeTab === 'claveunica' ? 'active' : '' ?>"
                role="tab"
                aria-selected="<?= $activeTab === 'claveunica' ? 'true' : 'false' ?>"
                aria-controls="login-claveunica"
                data-panel="claveunica"
            >
                ClaveÚnica
            </button>

            <button
                type="button"
                id="tab-admin"
                class="option-btn <?= $activeTab === 'admin' ? 'active' : '' ?>"
                role="tab"
                aria-selected="<?= $activeTab === 'admin' ? 'true' : 'false' ?>"
                aria-controls="login-admin"
                data-panel="admin"
            >
                Administrador
            </button>
        </div>

        <section
            id="login-claveunica"
            class="login-form-area <?= $activeTab === 'claveunica' ? 'active' : '' ?>"
            role="tabpanel"
            aria-labelledby="tab-claveunica"
            <?= $activeTab === 'claveunica' ? '' : 'hidden' ?>
        >
            <h2>Acceso de funcionarios</h2>
            <p>Accede de forma segura al portal institucional.</p>

            <a
                href="<?= e(urlLocal('claveunica_login.php')) ?>"
                class="btn-cu btn-m btn-color-estandar btn-fw rounded-middle"
                aria-label="Continuar con ClaveÚnica"
            >
                <span class="cl-claveunica" aria-hidden="true"></span>
                <span class="text" aria-hidden="true">ClaveÚnica</span>
            </a>

            <p class="claveunica-ayuda">
                Disponible únicamente para funcionarios autorizados en el sistema.
            </p>
        </section>

        <section
            id="login-admin"
            class="login-form-area <?= $activeTab === 'admin' ? 'active' : '' ?>"
            role="tabpanel"
            aria-labelledby="tab-admin"
            <?= $activeTab === 'admin' ? '' : 'hidden' ?>
        >
            <?php if ($needsAdminSetup): ?>
                <h2>Configuración inicial</h2>
                <p>Define la contraseña inicial para la cuenta <strong>admin</strong>. Luego podrás actualizarla desde el panel administrativo.</p>

                <form method="POST" action="<?= e(urlLocal('login.php')) ?>" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="accion" value="setup_admin">

                    <div class="form-group">
                        <label for="clave_nueva">Nueva contraseña de administrador</label>
                        <input
                            type="password"
                            id="clave_nueva"
                            name="clave_nueva"
                            autocomplete="new-password"
                            minlength="8"
                            placeholder="Mínimo 8 caracteres"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="clave_confirmar">Confirmar contraseña</label>
                        <input
                            type="password"
                            id="clave_confirmar"
                            name="clave_confirmar"
                            autocomplete="new-password"
                            minlength="8"
                            placeholder="Repite la contraseña"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-admin">
                        Guardar contraseña e ingresar
                    </button>
                </form>
            <?php else: ?>
                <h2>Panel Administrador</h2>
                <p>Acceso interno para la administración del portal web.</p>

                <form method="POST" action="<?= e(urlLocal('login.php')) ?>" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="form-group">
                        <label for="usuario">Usuario</label>
                        <input
                            type="text"
                            id="usuario"
                            name="usuario"
                            autocomplete="username"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="clave">Contraseña</label>
                        <input
                            type="password"
                            id="clave"
                            name="clave"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-admin">
                        Ingresar como administrador
                    </button>
                </form>
            <?php endif; ?>
        </section>

        <a href="<?= e(urlLocal('index.php')) ?>" class="volver">
            ← Volver al inicio
        </a>

    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const botones = document.querySelectorAll(".option-btn");
    const paneles = document.querySelectorAll(".login-form-area");

    function mostrarPanel(botonActivo) {
        const tipo = botonActivo.dataset.panel;
        const panelActivo = document.getElementById("login-" + tipo);

        botones.forEach((boton) => {
            const activo = boton === botonActivo;
            boton.classList.toggle("active", activo);
            boton.setAttribute("aria-selected", activo ? "true" : "false");
            boton.tabIndex = activo ? 0 : -1;
        });

        paneles.forEach((panel) => {
            const activo = panel === panelActivo;
            panel.classList.toggle("active", activo);
            panel.hidden = !activo;
        });

        if (tipo === "admin") {
            document.getElementById("usuario")?.focus();
        }
    }

    botones.forEach((boton, indice) => {
        boton.addEventListener("click", () => mostrarPanel(boton));

        boton.addEventListener("keydown", (evento) => {
            if (evento.key !== "ArrowLeft" && evento.key !== "ArrowRight") return;
            evento.preventDefault();
            const desplazamiento = evento.key === "ArrowRight" ? 1 : -1;
            const siguienteIndice = (indice + desplazamiento + botones.length) % botones.length;
            botones[siguienteIndice].focus();
            mostrarPanel(botones[siguienteIndice]);
        });
    });
});
</script>

</body>
</html>
