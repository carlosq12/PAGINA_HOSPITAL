<?php
session_start();

require_once __DIR__ . "/../../config/app.php";

if (!isset($_SESSION["admin"])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

require_once __DIR__ . "/../../config/db.php";

function e($valor) {
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}

$mensaje = "";
$tipo_mensaje = "success";

if (isset($_SESSION["mensaje_usuario"])) {
    $mensaje = $_SESSION["mensaje_usuario"];
    unset($_SESSION["mensaje_usuario"]);
}

if (isset($_SESSION["tipo_mensaje_usuario"])) {
    $tipo_mensaje = $_SESSION["tipo_mensaje_usuario"];
    unset($_SESSION["tipo_mensaje_usuario"]);
}

/* CERRAR SESIÓN */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cerrar_sesion"])) {
    session_destroy();
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

/* ELIMINAR */
if (isset($_GET["eliminar"])) {
    $id_eliminar = intval($_GET["eliminar"]);

    if (isset($_SESSION["usuario_id"]) && $id_eliminar === intval($_SESSION["usuario_id"])) {
        $_SESSION["mensaje_usuario"] = "Error: No puedes eliminar tu propia cuenta.";
        $_SESSION["tipo_mensaje_usuario"] = "error";
    } else {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
        $stmt->execute([":id" => $id_eliminar]);

        $_SESSION["mensaje_usuario"] = "Usuario eliminado correctamente.";
        $_SESSION["tipo_mensaje_usuario"] = "success";
    }

    header("Location: " . BASE_URL . "/admin/index_adm.php");
    exit;
}

/* GUARDAR / ACTUALIZAR */
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["cerrar_sesion"])) {

    $nombre = trim($_POST["nombre"] ?? "");
    $usuario = trim($_POST["usuario"] ?? "");
    $rut = trim($_POST["rut"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $cargo = trim($_POST["cargo"] ?? "");
    $unidad = trim($_POST["unidad"] ?? "");
    $rol = $_POST["rol"] ?? "funcionario";
    $activo = isset($_POST["activo"]) ? 1 : 0;
    $clave = trim($_POST["clave"] ?? "");

    if (isset($_POST["usuario_id"]) && !empty($_POST["usuario_id"])) {

        $id_editar = intval($_POST["usuario_id"]);

        if (!empty($clave)) {
            $sql = "UPDATE usuarios SET
                        nombre = :nombre,
                        usuario = :usuario,
                        rut = :rut,
                        correo = :correo,
                        cargo = :cargo,
                        unidad = :unidad,
                        rol = :rol,
                        clave = :clave,
                        activo = :activo
                    WHERE id = :id";

            $params = [
                ":nombre" => $nombre,
                ":usuario" => $usuario,
                ":rut" => $rut,
                ":correo" => $correo,
                ":cargo" => $cargo,
                ":unidad" => $unidad,
                ":rol" => $rol,
                ":clave" => $clave,
                ":activo" => $activo,
                ":id" => $id_editar
            ];
        } else {
            $sql = "UPDATE usuarios SET
                        nombre = :nombre,
                        usuario = :usuario,
                        rut = :rut,
                        correo = :correo,
                        cargo = :cargo,
                        unidad = :unidad,
                        rol = :rol,
                        activo = :activo
                    WHERE id = :id";

            $params = [
                ":nombre" => $nombre,
                ":usuario" => $usuario,
                ":rut" => $rut,
                ":correo" => $correo,
                ":cargo" => $cargo,
                ":unidad" => $unidad,
                ":rol" => $rol,
                ":activo" => $activo,
                ":id" => $id_editar
            ];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $_SESSION["mensaje_usuario"] = "Usuario actualizado correctamente.";
        $_SESSION["tipo_mensaje_usuario"] = "success";

        header("Location: " . BASE_URL . "/admin/index_adm.php");
        exit;
    }

    if (isset($_POST["guardar_nuevo"])) {
        if (!empty($nombre) && !empty($usuario) && !empty($rut) && !empty($clave)) {
            $stmt = $pdo->prepare("
                INSERT INTO usuarios
                (nombre, usuario, rut, correo, cargo, unidad, clave, rol, activo)
                VALUES
                (:nombre, :usuario, :rut, :correo, :cargo, :unidad, :clave, :rol, :activo)
            ");

            $stmt->execute([
                ":nombre" => $nombre,
                ":usuario" => $usuario,
                ":rut" => $rut,
                ":correo" => $correo,
                ":cargo" => $cargo,
                ":unidad" => $unidad,
                ":clave" => $clave,
                ":rol" => $rol,
                ":activo" => $activo
            ]);

            $_SESSION["mensaje_usuario"] = "Nuevo usuario registrado correctamente.";
            $_SESSION["tipo_mensaje_usuario"] = "success";

            header("Location: " . BASE_URL . "/admin/index_adm.php");
            exit;
        } else {
            $_SESSION["mensaje_usuario"] = "Complete nombre, usuario, RUN y contraseña.";
            $_SESSION["tipo_mensaje_usuario"] = "error";

            header("Location: " . BASE_URL . "/admin/index_adm.php");
            exit;
        }
    }
}

/* EDITAR */
$usuario_modo_edicion = null;

if (isset($_GET["editar"])) {
    $id_url = intval($_GET["editar"]);
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id LIMIT 1");
    $stmt->execute([":id" => $id_url]);
    $usuario_modo_edicion = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* LISTADOS */
$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$total_usuarios = count($usuarios);

$total_noticias = $pdo->query("SELECT COUNT(*) FROM noticias")->fetchColumn() ?? 0;
$total_galeria = $pdo->query("SELECT COUNT(*) FROM galeria")->fetchColumn() ?? 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Administrador - Usuarios</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/inicio_adm.css">

    <style>
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-top: 15px;
        }

        .admin-form input,
        .admin-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .table-admin {
            width: 100%;
            border-collapse: collapse;
        }

        .table-admin th,
        .table-admin td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .rut-badge {
            background: #eef3f9;
            padding: 5px 9px;
            border-radius: 8px;
            font-weight: 800;
            color: #0a132d;
            display: inline-block;
        }

        @media (max-width: 900px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<header class="admin-header">
    <div class="admin-brand">
        <img src="<?= BASE_URL ?>/src/img/logo_hospital.png" alt="Hospital de Curepto">
        <div>
            <h1>Hospital de Curepto</h1>
            <span>Panel Administrativo</span>
        </div>
    </div>

    <nav class="admin-menu">
        <a href="<?= BASE_URL ?>/admin/index_adm.php" class="active">Usuarios</a>
        <a href="<?= BASE_URL ?>/admin/galeria_adm.php">Galería</a>
        <a href="<?= BASE_URL ?>/admin/inicio_adm.php">Inicio</a>
        <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php">Quiénes somos</a>
        <a href="<?= BASE_URL ?>/admin/intranet_adm.php">Administrar Intranet</a>
        <a href="<?= BASE_URL ?>/admin/campus_adm.php">Campus Virtual</a>
    </nav>

    <form method="POST">
        <button type="submit" name="cerrar_sesion" class="logout-btn">Cerrar sesión</button>
    </form>
</header>

<main class="admin-container">

    <section class="dashboard-cards">
        <div class="dashboard-card">
            <h3>USUARIOS HABILITADOS</h3>
            <span><?= $total_usuarios; ?></span>
        </div>

        <div class="dashboard-card">
            <h3>NOTICIAS PUBLICADAS</h3>
            <span><?= $total_noticias; ?></span>
        </div>

        <div class="dashboard-card">
            <h3>IMÁGENES EN GALERÍA</h3>
            <span><?= $total_galeria; ?></span>
        </div>

        <div class="dashboard-card">
            <h3>CONFIGURACIÓN</h3>
            <span style="font-size:24px;">Estable</span>
        </div>
    </section>

    <?php if ($mensaje): ?>
        <div class="mensaje-admin" style="<?= $tipo_mensaje === 'error' ? 'background:#FCE8E6;border-left-color:#DC3545;' : ''; ?>">
            <?= e($mensaje); ?>
        </div>
    <?php endif; ?>

    <section class="admin-card" id="formulario-bloque">
        <div class="card-header">
            <div>
                <h2><?= $usuario_modo_edicion ? "Editar Usuario" : "Registrar Nuevo Usuario"; ?></h2>
                <p>El RUN será usado para validar acceso mediante ClaveÚnica.</p>
            </div>
        </div>

        <!-- AQUÍ SE AGREGA EL AUTOCOMPLETE="OFF" AL FORMULARIO -->
        <form method="POST" class="admin-form" autocomplete="off">

            <?php if ($usuario_modo_edicion): ?>
                <input type="hidden" name="usuario_id" value="<?= e($usuario_modo_edicion["id"]); ?>">
            <?php endif; ?>

            <div class="form-row">
                <div>
                    <label>Nombre completo</label>
                    <input type="text" name="nombre" required value="<?= e($usuario_modo_edicion["nombre"] ?? ""); ?>">
                </div>

                <div>
                    <label>RUN / RUT</label>
                    <input type="text" name="rut" required placeholder="11.111.111-1" value="<?= e($usuario_modo_edicion["rut"] ?? ""); ?>">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Usuario login</label>
                    <!-- AQUÍ SE BLOQUEA EL AUTOCOMPLETADO DEL USUARIO -->
                    <input type="text" name="usuario" required value="<?= e($usuario_modo_edicion["usuario"] ?? ""); ?>" autocomplete="off">
                </div>

                <div>
                    <label>Correo electrónico</label>
                    <input type="email" name="correo" value="<?= e($usuario_modo_edicion["correo"] ?? ""); ?>">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Cargo</label>
                    <input type="text" name="cargo" placeholder="Ej: Encargado TIC" value="<?= e($usuario_modo_edicion["cargo"] ?? ""); ?>">
                </div>

                <div>
                    <label>Unidad</label>
                    <input type="text" name="unidad" placeholder="Ej: TIC, SOME, Urgencia" value="<?= e($usuario_modo_edicion["unidad"] ?? ""); ?>">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Rol</label>
                    <select name="rol">
                        <?php $rolActual = $usuario_modo_edicion["rol"] ?? "funcionario"; ?>
                        <option value="admin" <?= $rolActual === "admin" ? "selected" : ""; ?>>Administrador</option>
                        <option value="editor" <?= $rolActual === "editor" ? "selected" : ""; ?>>Editor</option>
                        <option value="funcionario" <?= $rolActual === "funcionario" ? "selected" : ""; ?>>Funcionario</option>
                    </select>
                </div>

                <div>
                    <label>Contraseña <?= $usuario_modo_edicion ? "(dejar vacío para no cambiar)" : ""; ?></label>
                    <!-- AQUÍ SE FUERZA AL NAVEGADOR A NO SUGERIR CLAVES GUARDADAS -->
                    <input type="password" name="clave" <?= $usuario_modo_edicion ? "" : "required"; ?> autocomplete="new-password">
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:24px; padding-top:15px; border-top:1px solid #e2e8f0;">
                <label class="check-label">
                    <input type="checkbox" name="activo" value="1"
                        <?= (!$usuario_modo_edicion || intval($usuario_modo_edicion["activo"]) === 1) ? "checked" : ""; ?>>
                    Usuario activo
                </label>

                <div style="display:flex; gap:10px;">
                    <?php if ($usuario_modo_edicion): ?>
                        <a href="<?= BASE_URL ?>/admin/index_adm.php" class="btn-primary" style="background:#64748b;text-decoration:none;">Cancelar</a>
                        <button type="submit" class="btn-primary">Actualizar usuario</button>
                    <?php else: ?>
                        <button type="submit" name="guardar_nuevo" class="btn-primary">Guardar usuario</button>
                    <?php endif; ?>
                </div>
            </div>

        </form>
    </section>

    <section class="admin-card">
        <div class="card-header">
            <div>
                <h2>Usuarios registrados</h2>
                <p>Lista oficial de funcionarios y administradores habilitados.</p>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="table-admin">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>RUN</th>
                        <th>Usuario</th>
                        <th>Correo</th>
                        <th>Cargo / Unidad</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th style="text-align:center;">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td>#<?= e($u["id"]); ?></td>
                            <td><strong><?= e($u["nombre"]); ?></strong></td>
                            <td><span class="rut-badge"><?= e($u["rut"] ?? "Sin RUN"); ?></span></td>
                            <td><?= e($u["usuario"]); ?></td>
                            <td><?= e($u["correo"] ?? "---"); ?></td>

                            <td>
                                <strong><?= e($u["cargo"] ?? "---"); ?></strong><br>
                                <small><?= e($u["unidad"] ?? "---"); ?></small>
                            </td>

                            <td><?= e($u["rol"]); ?></td>

                            <td>
                                <?php if (intval($u["activo"]) === 1): ?>
                                    <span class="badge badge-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactivo</span>
                                <?php endif; ?>
                            </td>

                            <td style="text-align:center;">
                                <div style="display:flex; gap:8px; justify-content:center;">
                                    <a href="<?= BASE_URL ?>/admin/index_adm.php?editar=<?= (int)$u["id"]; ?>#formulario-bloque"
                                       class="btn-primary"
                                       style="padding:8px 12px; text-decoration:none;">
                                        Editar
                                    </a>

                                    <a href="<?= BASE_URL ?>/admin/index_adm.php?eliminar=<?= (int)$u["id"]; ?>"
                                       class="btn-primary"
                                       style="padding:8px 12px; background:#DC3545; text-decoration:none;"
                                       onclick="return confirm('¿Eliminar este usuario?');">
                                        Eliminar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>
    </section>

</main>

</body>
</html>