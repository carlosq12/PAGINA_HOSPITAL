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

function imagen_url($ruta) {
    $ruta = trim((string)($ruta ?? ""));

    if ($ruta === "") {
        return "";
    }

    if (
        str_starts_with($ruta, "http://") ||
        str_starts_with($ruta, "https://") ||
        str_starts_with($ruta, "data:")
    ) {
        return $ruta;
    }

    $ruta = str_replace("\\", "/", $ruta);
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);
    $ruta = ltrim($ruta, "/");

    $base = rtrim((string) BASE_URL, "/");

    if (str_starts_with($ruta, "src/img/")) {
        return $base . "/" . $ruta;
    }

    if (str_starts_with($ruta, "img/")) {
        return $base . "/src/" . $ruta;
    }

    $posicion = strpos($ruta, "img/");

    if ($posicion !== false) {
        $ruta = substr($ruta, $posicion);
        return $base . "/src/" . $ruta;
    }

    return $base . "/src/img/" . basename($ruta);
}

function subirImagen($campo, $carpetaDestino, $rutaBDBase) {
    if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] !== 0) {
        return null;
    }

    if (!is_dir($carpetaDestino)) {
        mkdir($carpetaDestino, 0777, true);
    }

    $nombreOriginal = $_FILES[$campo]["name"];
    $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
    $permitidas = ["jpg", "jpeg", "png", "webp"];

    if (!in_array($extension, $permitidas)) {
        return null;
    }

    $nuevoNombre = uniqid("intranet_") . "." . $extension;
    $rutaDestino = rtrim($carpetaDestino, "/") . "/" . $nuevoNombre;

    if (move_uploaded_file($_FILES[$campo]["tmp_name"], $rutaDestino)) {
        return rtrim($rutaBDBase, "/") . "/" . $nuevoNombre;
    }

    return null;
}

$mensaje = "";

if (isset($_SESSION["mensaje_intranet"])) {
    $mensaje = $_SESSION["mensaje_intranet"];
    unset($_SESSION["mensaje_intranet"]);
}

if (isset($_POST["cerrar_sesion"])) {
    session_destroy();
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$tablasPermitidas = [
    "rapido" => "intranet_accesos_rapidos",
    "modulo" => "intranet_modulos"
];

/* GUARDAR ACCESO RÁPIDO */
if (isset($_POST["guardar_acceso_rapido"])) {
    $imagen = subirImagen("imagen", __DIR__ . "/../../img/intranet/", "img/intranet/") ?? "";

    $stmt = $pdo->prepare("
        INSERT INTO intranet_accesos_rapidos
        (titulo, descripcion, icono, imagen, enlace, orden, activo)
        VALUES (:titulo, :descripcion, :icono, :imagen, :enlace, :orden, :activo)
    ");

    $stmt->execute([
        ":titulo" => $_POST["titulo"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":icono" => $_POST["icono"] ?? "",
        ":imagen" => $imagen,
        ":enlace" => $_POST["enlace"] ?? "#",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_intranet"] = "Acceso rápido agregado correctamente.";
    header("Location: " . BASE_URL . "/admin/intranet_adm.php");
    exit;
}

/* GUARDAR MÓDULO */
if (isset($_POST["guardar_modulo"])) {
    $imagen = subirImagen("imagen", __DIR__ . "/../../img/intranet/", "img/intranet/") ?? "";

    $stmt = $pdo->prepare("
        INSERT INTO intranet_modulos
        (titulo, descripcion, icono, imagen, enlace, orden, activo)
        VALUES (:titulo, :descripcion, :icono, :imagen, :enlace, :orden, :activo)
    ");

    $stmt->execute([
        ":titulo" => $_POST["titulo"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":icono" => $_POST["icono"] ?? "",
        ":imagen" => $imagen,
        ":enlace" => $_POST["enlace"] ?? "#",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_intranet"] = "Módulo de intranet agregado correctamente.";
    header("Location: " . BASE_URL . "/admin/intranet_adm.php");
    exit;
}

/* ACTUALIZAR */
if (isset($_POST["actualizar_item"])) {
    $tipo = $_POST["tipo"] ?? "";
    $id = intval($_POST["id"] ?? 0);

    if (isset($tablasPermitidas[$tipo]) && $id > 0) {
        $tabla = $tablasPermitidas[$tipo];

        $imagen = $_POST["imagen_actual"] ?? "";
        $nuevaImagen = subirImagen("imagen", __DIR__ . "/../../img/intranet/", "img/intranet/");

        if ($nuevaImagen) {
            $imagen = $nuevaImagen;
        }

        if (isset($_POST["eliminar_imagen"])) {
            $imagen = "";
        }

        $stmt = $pdo->prepare("
            UPDATE $tabla SET
                titulo = :titulo,
                descripcion = :descripcion,
                icono = :icono,
                imagen = :imagen,
                enlace = :enlace,
                orden = :orden,
                activo = :activo
            WHERE id = :id
        ");

        $stmt->execute([
            ":titulo" => $_POST["titulo"] ?? "",
            ":descripcion" => $_POST["descripcion"] ?? "",
            ":icono" => $_POST["icono"] ?? "",
            ":imagen" => $imagen,
            ":enlace" => $_POST["enlace"] ?? "#",
            ":orden" => $_POST["orden"] ?? 0,
            ":activo" => isset($_POST["activo"]) ? 1 : 0,
            ":id" => $id
        ]);

        $_SESSION["mensaje_intranet"] = "Registro actualizado correctamente.";
        header("Location: " . BASE_URL . "/admin/intranet_adm.php");
        exit;
    }
}

/* ELIMINAR */
if (isset($_GET["eliminar"]) && isset($_GET["tipo"])) {
    $tipo = $_GET["tipo"];
    $id = intval($_GET["eliminar"]);

    if (isset($tablasPermitidas[$tipo])) {
        $stmt = $pdo->prepare("DELETE FROM {$tablasPermitidas[$tipo]} WHERE id = :id");
        $stmt->execute([":id" => $id]);

        $_SESSION["mensaje_intranet"] = "Registro eliminado correctamente.";
        header("Location: " . BASE_URL . "/admin/intranet_adm.php");
        exit;
    }
}

/* CARGAR ITEM PARA EDITAR */
$itemEditar = null;
$tipoEditar = "";

if (isset($_GET["editar"]) && isset($_GET["tipo"])) {
    $tipoEditar = $_GET["tipo"];
    $idEditar = intval($_GET["editar"]);

    if (isset($tablasPermitidas[$tipoEditar])) {
        $tabla = $tablasPermitidas[$tipoEditar];

        $stmt = $pdo->prepare("SELECT * FROM $tabla WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $idEditar]);
        $itemEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

/* CONSULTAS */
$accesos = $pdo->query("
    SELECT *
    FROM intranet_accesos_rapidos
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$modulos = $pdo->query("
    SELECT *
    FROM intranet_modulos
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intranet - Panel Administrador</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/inicio_adm.css">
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
        <a href="<?= BASE_URL ?>/admin/index_adm.php">Usuarios</a>
        <a href="<?= BASE_URL ?>/admin/galeria_adm.php">Galería</a>
        <a href="<?= BASE_URL ?>/admin/inicio_adm.php">Inicio</a>
        <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php">Quiénes somos</a>
        <a href="<?= BASE_URL ?>/admin/intranet_adm.php" class="active">Administrar Intranet</a>
        <a href="<?= BASE_URL ?>/admin/campus_adm.php">Campus Virtual</a>
    </nav>

    <form method="POST">
        <button type="submit" name="cerrar_sesion" class="logout-btn">Cerrar sesión</button>
    </form>
</header>

<main class="admin-container">

<?php if ($mensaje): ?>
    <div class="mensaje-admin">✨ <?= e($mensaje); ?></div>
<?php endif; ?>

<section class="dashboard-cards">
    <div class="dashboard-card">
        <h3>Accesos rápidos</h3>
        <span><?= count($accesos); ?></span>
    </div>

    <div class="dashboard-card">
        <h3>Módulos intranet</h3>
        <span><?= count($modulos); ?></span>
    </div>
</section>

<?php if ($itemEditar): ?>
<section class="admin-card">
    <div class="section-title-container">
        <h2>Editar <?= $tipoEditar === "rapido" ? "acceso rápido" : "módulo de intranet"; ?></h2>
        <p class="section-subtitle">Actualiza la información del registro seleccionado.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <input type="hidden" name="id" value="<?= e($itemEditar["id"]); ?>">
        <input type="hidden" name="tipo" value="<?= e($tipoEditar); ?>">
        <input type="hidden" name="imagen_actual" value="<?= e($itemEditar["imagen"] ?? ""); ?>">

        <div class="form-grid">
            <div class="form-group">
                <label>Título</label>
                <input type="text" name="titulo" value="<?= e($itemEditar["titulo"] ?? ""); ?>">
            </div>

            <div class="form-group">
                <label>Icono representativo</label>
                <input type="text" name="icono" value="<?= e($itemEditar["icono"] ?? ""); ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Descripción corta</label>
            <textarea name="descripcion" rows="2"><?= e($itemEditar["descripcion"] ?? ""); ?></textarea>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Imagen actual</label>

                <?php if (!empty($itemEditar["imagen"])): ?>
                    <div class="img-container-compact" style="margin-bottom:10px;">
                        <img src="<?= e(imagen_url($itemEditar["imagen"])); ?>">
                    </div>

                    <label class="check-label">
                        <input type="checkbox" name="eliminar_imagen">
                        <span>Eliminar imagen actual</span>
                    </label>
                <?php else: ?>
                    <p class="section-subtitle">Sin imagen cargada.</p>
                <?php endif; ?>

                <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="form-group">
                <label>Enlace destino</label>
                <input type="text" name="enlace" value="<?= e($itemEditar["enlace"] ?? "#"); ?>">
            </div>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="<?= e($itemEditar["orden"] ?? 0); ?>">
            </div>

            <label class="check-label">
                <input type="checkbox" name="activo" <?= !empty($itemEditar["activo"]) ? "checked" : ""; ?>>
                <span>Activo</span>
            </label>

            <button type="submit" name="actualizar_item" class="btn-primary">
                Guardar cambios
            </button>

            <a href="<?= BASE_URL ?>/admin/intranet_adm.php" class="btn-danger-outline">Cancelar</a>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="admin-card">
    <div class="section-title-container">
        <h2>Accesos rápidos de Intranet</h2>
        <p class="section-subtitle">Administra los accesos principales visibles bajo el saludo del funcionario.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Título del acceso</label>
                <input type="text" name="titulo" placeholder="Ej: Autoconsulta">
            </div>

            <div class="form-group">
                <label>Icono representativo</label>
                <input type="text" name="icono" placeholder="Ej: 📄">
            </div>
        </div>

        <div class="form-group">
            <label>Descripción corta</label>
            <textarea name="descripcion" rows="2" placeholder="Ej: Liquidaciones y certificados"></textarea>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Imagen opcional</label>
                <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="form-group">
                <label>Enlace destino</label>
                <input type="text" name="enlace" placeholder="Ej: https://..." value="#">
            </div>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="0">
            </div>

            <label class="check-label">
                <input type="checkbox" name="activo" checked>
                <span>Acceso activo</span>
            </label>

            <button type="submit" name="guardar_acceso_rapido" class="btn-primary">
                Guardar acceso rápido
            </button>
        </div>
    </form>

    <h3 class="subsection-title">Elementos subidos</h3>

    <div class="admin-grid grid-compact">
        <?php foreach ($accesos as $a): ?>
            <div class="admin-item">
                <?php if (!empty($a["imagen"])): ?>
                    <div class="img-container-compact">
                        <img src="<?= e(imagen_url($a["imagen"])); ?>">
                    </div>
                <?php else: ?>
                    <div class="icon-preview">
                        <?= e($a["icono"] ?? "🔗"); ?>
                    </div>
                <?php endif; ?>

                <div class="item-content">
                    <h3><?= e($a["titulo"] ?? "Sin título"); ?></h3>
                    <p><?= e($a["descripcion"] ?? ""); ?></p>

                    <span class="meta-tag">Orden: <?= e($a["orden"]); ?></span>
                    <span class="meta-date">Activo: <?= $a["activo"] ? "Sí" : "No"; ?></span>

                    <div class="item-actions" style="gap:8px;">
                        <a class="btn-primary"
                           href="<?= BASE_URL ?>/admin/intranet_adm.php?tipo=rapido&editar=<?= (int)$a["id"]; ?>">
                            Editar
                        </a>

                        <a class="btn-danger-outline"
                           href="<?= BASE_URL ?>/admin/intranet_adm.php?tipo=rapido&eliminar=<?= (int)$a["id"]; ?>"
                           onclick="return confirm('¿Eliminar acceso rápido?')">
                            Eliminar
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card">
    <div class="section-title-container">
        <h2>Módulos de Intranet</h2>
        <p class="section-subtitle">Administra las tarjetas principales como Personal, Calidad, TIC, Campus Virtual, etc.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Título del módulo</label>
                <input type="text" name="titulo" placeholder="Ej: Campus Virtual">
            </div>

            <div class="form-group">
                <label>Icono representativo</label>
                <input type="text" name="icono" placeholder="Ej: 🎓">
            </div>
        </div>

        <div class="form-group">
            <label>Descripción corta</label>
            <textarea name="descripcion" rows="2" placeholder="Ej: Cursos, evaluaciones y material de aprendizaje"></textarea>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Imagen opcional</label>
                <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="form-group">
                <label>Enlace destino</label>
                <input type="text" name="enlace" placeholder="Ej: campus.php" value="#">
            </div>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="0">
            </div>

            <label class="check-label">
                <input type="checkbox" name="activo" checked>
                <span>Módulo activo</span>
            </label>

            <button type="submit" name="guardar_modulo" class="btn-primary">
                Guardar módulo
            </button>
        </div>
    </form>

    <h3 class="subsection-title">Módulos registrados</h3>

    <div class="admin-grid grid-compact">
        <?php foreach ($modulos as $m): ?>
            <div class="admin-item">
                <?php if (!empty($m["imagen"])): ?>
                    <div class="img-container-compact">
                        <img src="<?= e(imagen_url($m["imagen"])); ?>">
                    </div>
                <?php else: ?>
                    <div class="icon-preview">
                        <?= e($m["icono"] ?? "🔗"); ?>
                    </div>
                <?php endif; ?>

                <div class="item-content">
                    <h3><?= e($m["titulo"] ?? "Sin título"); ?></h3>
                    <p><?= e($m["descripcion"] ?? ""); ?></p>

                    <span class="meta-tag">Orden: <?= e($m["orden"]); ?></span>
                    <span class="meta-date">Activo: <?= $m["activo"] ? "Sí" : "No"; ?></span>

                    <div class="item-actions" style="gap:8px;">
                        <a class="btn-primary"
                           href="<?= BASE_URL ?>/admin/intranet_adm.php?tipo=modulo&editar=<?= (int)$m["id"]; ?>">
                            Editar
                        </a>

                        <a class="btn-danger-outline"
                           href="<?= BASE_URL ?>/admin/intranet_adm.php?tipo=modulo&eliminar=<?= (int)$m["id"]; ?>"
                           onclick="return confirm('¿Eliminar módulo?')">
                            Eliminar
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

</main>

</body>
</html>