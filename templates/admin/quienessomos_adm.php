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

$mensaje = "";

if (isset($_SESSION["mensaje_qs"])) {
    $mensaje = $_SESSION["mensaje_qs"];
    unset($_SESSION["mensaje_qs"]);
}

if (isset($_POST["cerrar_sesion"])) {
    session_destroy();
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

if (isset($_POST["guardar_qs"])) {
    $titulo_hero = trim($_POST["titulo_hero"] ?? "");
    $texto_hero = trim($_POST["texto_hero"] ?? "");
    $historia = trim($_POST["historia"] ?? "");
    $mision = trim($_POST["mision"] ?? "");
    $vision = trim($_POST["vision"] ?? "");
    $compromiso = trim($_POST["compromiso"] ?? "");
    $imagen_actual = trim($_POST["imagen_actual"] ?? "");

    $imagen_principal = $imagen_actual;

    if (isset($_FILES["imagen_principal"]) && $_FILES["imagen_principal"]["error"] === 0) {
        $carpeta = __DIR__ . "/../../img/";

        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0777, true);
        }

        $nombreOriginal = $_FILES["imagen_principal"]["name"];
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        $permitidas = ["jpg", "jpeg", "png", "webp"];

        if (in_array($extension, $permitidas)) {
            $nuevoNombre = uniqid("qs_") . "." . $extension;
            $rutaDestino = $carpeta . $nuevoNombre;

            if (move_uploaded_file($_FILES["imagen_principal"]["tmp_name"], $rutaDestino)) {
                $imagen_principal = "img/" . $nuevoNombre;
            }
        }
    }

    $stmt = $pdo->prepare("
        UPDATE quienes_somos SET
            titulo_hero = :titulo_hero,
            texto_hero = :texto_hero,
            historia = :historia,
            mision = :mision,
            vision = :vision,
            compromiso = :compromiso,
            imagen_principal = :imagen_principal
        WHERE id = 1
    ");

    $stmt->execute([
        ":titulo_hero" => $titulo_hero,
        ":texto_hero" => $texto_hero,
        ":historia" => $historia,
        ":mision" => $mision,
        ":vision" => $vision,
        ":compromiso" => $compromiso,
        ":imagen_principal" => $imagen_principal
    ]);

    $_SESSION["mensaje_qs"] = "Información actualizada correctamente.";
    header("Location: " . BASE_URL . "/admin/quienessomos_adm.php");
    exit;
}

if (isset($_POST["guardar_directivo"])) {
    $id = intval($_POST["directivo_id"]);
    $nombre = trim($_POST["nombre"] ?? "");
    $cargo = trim($_POST["cargo"] ?? "");
    $orden = intval($_POST["orden"] ?? 0);
    $activo = isset($_POST["activo"]) ? 1 : 0;
    $imagen_actual = trim($_POST["imagen_actual_directivo"] ?? "");

    $imagen = $imagen_actual;

    if (isset($_FILES["imagen_directivo"]) && $_FILES["imagen_directivo"]["error"] === 0) {
        $carpeta = __DIR__ . "/../../img/directivos/";

        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0777, true);
        }

        $nombreOriginal = $_FILES["imagen_directivo"]["name"];
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        $permitidas = ["jpg", "jpeg", "png", "webp"];

        if (in_array($extension, $permitidas)) {
            $nuevoNombre = uniqid("directivo_") . "." . $extension;
            $rutaDestino = $carpeta . $nuevoNombre;

            if (move_uploaded_file($_FILES["imagen_directivo"]["tmp_name"], $rutaDestino)) {
                $imagen = "img/directivos/" . $nuevoNombre;
            }
        }
    }

    $stmt = $pdo->prepare("
        UPDATE directivos SET
            nombre = :nombre,
            cargo = :cargo,
            imagen = :imagen,
            orden = :orden,
            activo = :activo
        WHERE id = :id
    ");

    $stmt->execute([
        ":nombre" => $nombre,
        ":cargo" => $cargo,
        ":imagen" => $imagen,
        ":orden" => $orden,
        ":activo" => $activo,
        ":id" => $id
    ]);

    $_SESSION["mensaje_qs"] = "Directivo actualizado correctamente.";
    header("Location: " . BASE_URL . "/admin/quienessomos_adm.php");
    exit;
}

if (isset($_GET["eliminar_directivo"])) {
    $id = intval($_GET["eliminar_directivo"]);

    $stmt = $pdo->prepare("DELETE FROM directivos WHERE id = :id");
    $stmt->execute([":id" => $id]);

    $_SESSION["mensaje_qs"] = "Directivo eliminado correctamente.";
    header("Location: " . BASE_URL . "/admin/quienessomos_adm.php");
    exit;
}

$directivoEditar = null;

if (isset($_GET["editar_directivo"])) {
    $idEditar = intval($_GET["editar_directivo"]);

    $stmt = $pdo->prepare("SELECT * FROM directivos WHERE id = :id LIMIT 1");
    $stmt->execute([":id" => $idEditar]);
    $directivoEditar = $stmt->fetch(PDO::FETCH_ASSOC);
}

$qs = $pdo->query("
    SELECT *
    FROM quienes_somos
    WHERE id = 1
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$directivos = $pdo->query("
    SELECT *
    FROM directivos
    ORDER BY orden ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiénes Somos - Administrador</title>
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
        <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php" class="active">Quiénes Somos</a>
        <a href="<?= BASE_URL ?>/admin/intranet_adm.php">Administrar Intranet</a>
        <a href="<?= BASE_URL ?>/admin/campus_adm.php">Campus Virtual</a>
    </nav>

    <form method="POST">
        <button type="submit" name="cerrar_sesion" class="logout-btn">
            Cerrar sesión
        </button>
    </form>
</header>

<main class="admin-container">

    <?php if ($mensaje): ?>
        <div class="mensaje-admin">
            <p>✨ <?= e($mensaje); ?></p>
        </div>
    <?php endif; ?>

    <section class="admin-card">
        <div class="section-title-container">
            <h2>Gestor ¿Quiénes somos?</h2>
            <p class="section-subtitle">Edita la información principal, hitos y pilares estratégicos de la página institucional.</p>
        </div>

        <form method="POST" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="imagen_actual" value="<?= e($qs["imagen_principal"]); ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label>Título principal</label>
                    <input type="text" name="titulo_hero" value="<?= e($qs["titulo_hero"]); ?>" required>
                </div>

                <div class="form-group">
                    <label>Actualizar Imagen Principal</label>
                    <input type="file" name="imagen_principal" accept=".jpg,.jpeg,.png,.webp">
                </div>
            </div>

            <div class="form-group">
                <label>Texto de introducción corporativa</label>
                <textarea name="texto_hero" rows="3" required><?= e($qs["texto_hero"]); ?></textarea>
            </div>

            <div class="form-group">
                <label>Nuestra Historia</label>
                <textarea name="historia" rows="6" required><?= e($qs["historia"]); ?></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Misión Institucional</label>
                    <textarea name="mision" rows="5" required><?= e($qs["mision"]); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Visión Institucional</label>
                    <textarea name="vision" rows="5" required><?= e($qs["vision"]); ?></textarea>
                </div>
            </div>

            <div class="form-group">
                <label>Nuestro Compromiso / Valores Institucionales</label>
                <textarea name="compromiso" rows="4" required><?= e($qs["compromiso"]); ?></textarea>
            </div>

            <div class="form-footer-flex" style="justify-content: flex-end;">
                <button type="submit" name="guardar_qs" class="btn-primary">Guardar cambios corporativos</button>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <h3 class="subsection-title">Imagen corporativa actual</h3>
        <p class="section-subtitle" style="margin-bottom: 15px;">Esta es la fotografía actual que se muestra en la página institucional.</p>
        
        <div class="img-container" style="max-height: 350px; border-radius: var(--radius-md); overflow: hidden;">
            <img src="<?= e(imagen_url($qs["imagen_principal"])); ?>" alt="Imagen principal" style="width:100%; height:100%; object-fit: cover;">
        </div>
    </section>

    <?php if ($directivoEditar): ?>
        <section class="admin-card" id="editar-directivo" style="border-left: 4px solid var(--gob-accent);">
            <div class="section-title-container" style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h2>✏️ Editar Miembro Directivo</h2>
                    <p class="section-subtitle">Modificando el perfil de: <strong><?= e($directivoEditar["nombre"]); ?></strong></p>
                </div>
                <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php" class="btn-danger-outline" style="padding: 6px 12px; font-size: 12px;">Cancelar Edición</a>
            </div>

            <form method="POST" enctype="multipart/form-data" class="admin-form">
                <input type="hidden" name="directivo_id" value="<?= e($directivoEditar["id"]); ?>">
                <input type="hidden" name="imagen_actual_directivo" value="<?= e($directivoEditar["imagen"]); ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombre Completo</label>
                        <input type="text" name="nombre" value="<?= e($directivoEditar["nombre"]); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Cargo / Jefatura</label>
                        <input type="text" name="cargo" value="<?= e($directivoEditar["cargo"]); ?>" required>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Fotografía de Perfil</label>
                        <input type="file" name="imagen_directivo" accept=".jpg,.jpeg,.png,.webp">
                    </div>

                    <div class="form-group">
                        <label>Prioridad / Orden de aparición</label>
                        <input type="number" name="orden" value="<?= e($directivoEditar["orden"]); ?>">
                    </div>
                </div>

                <div style="margin: 15px 0;">
                    <label class="check-label" style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 14px;">
                        <input type="checkbox" name="activo" <?= $directivoEditar["activo"] == 1 ? "checked" : ""; ?> style="width: 16px; height: 16px;">
                        Visibilidad del directivo en el sitio público
                    </label>
                </div>

                <div class="form-footer-flex" style="justify-content: flex-end;">
                    <button type="submit" name="guardar_directivo" class="btn-primary">Actualizar Directivo</button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="admin-card">
        <div class="section-title-container" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2>Equipo Directivo Actual</h2>
                <p class="section-subtitle">Administre los miembros del consejo técnico, jefaturas y autoridades visibles.</p>
            </div>
        </div>

        <div class="admin-grid" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 24px; margin-top: 20px;">
            <?php foreach ($directivos as $d): ?>
                <div class="admin-item" style="display: flex; flex-direction: column; background: #F8FAFC; border: 1px solid var(--gob-border); border-radius: var(--radius-md); overflow: hidden; box-shadow: none;">
                    
                    <div class="img-container" style="height: 240px; background: #E2E8F0;">
                        <img src="<?= e(imagen_url($d["imagen"])); ?>" 
                             alt="<?= e($d["cargo"]); ?>"
                             style="width: 100%; height: 100%; object-fit: cover;">
                    </div>

                    <div class="item-content" style="padding: 16px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; gap: 10px;">
                        <div>
                            <h3 style="font-size: 16px; font-weight: 700; color: var(--gob-tertiary); margin: 0 0 4px 0;">
                                <?= e($d["nombre"]); ?>
                            </h3>
                            <p style="font-size: 13px; color: #64748B; margin: 0 0 10px 0; font-weight: 500;">
                                <?= e($d["cargo"]); ?>
                            </p>

                            <?php if ($d["activo"] == 1): ?>
                                <span class="meta-tag" style="background: #E6F4EA; color: #137333; font-size: 11px; padding: 2px 8px; border-radius: 4px; display: inline-block;">Activo en Web</span>
                            <?php else: ?>
                                <span class="meta-tag" style="background: #FCE8E6; color: #C5221F; font-size: 11px; padding: 2px 8px; border-radius: 4px; display: inline-block;">Oculto</span>
                            <?php endif; ?>
                        </div>

                        <div class="item-actions" style="display: flex; gap: 8px; border-top: 1px solid var(--gob-border); padding-top: 12px; margin-top: 8px;">
                            <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php?editar_directivo=<?= (int)$d["id"]; ?>#editar-directivo" 
                               class="btn-primary" 
                               style="flex: 1; text-align: center; text-decoration: none; padding: 6px; font-size: 12px; background-color: var(--gob-secondary);">
                               ✏️ Editar
                            </a>

                            <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php?eliminar_directivo=<?= (int)$d["id"]; ?>"
                               class="btn-danger-outline"
                               style="flex: 1; text-align: center; text-decoration: none; padding: 6px; font-size: 12px;"
                               onclick="return confirm('¿Está seguro de eliminar a este directivo del sistema?');">
                               🗑️ Eliminar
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