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

function ruta_fisica_img($ruta) {
    $ruta = trim($ruta ?? "");
    $ruta = str_replace("\\", "/", $ruta);
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);

    if (str_starts_with($ruta, "src/img/")) {
        $ruta = substr($ruta, strlen("src/"));
    }

    if (str_starts_with($ruta, "img/")) {
        return __DIR__ . "/../../" . $ruta;
    }

    return __DIR__ . "/../../img/" . basename($ruta);
}

function obtenerYoutubeId($url) {
    if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $url, $match)) return $match[1];
    if (preg_match('/v=([a-zA-Z0-9_-]+)/', $url, $match)) return $match[1];
    if (preg_match('/embed\/([a-zA-Z0-9_-]+)/', $url, $match)) return $match[1];
    return "";
}

$mensaje = "";
$tipo_mensaje = "success";

if (isset($_SESSION["mensaje_galeria"])) {
    $mensaje = $_SESSION["mensaje_galeria"];
    unset($_SESSION["mensaje_galeria"]);
}

if (isset($_POST["cerrar_sesion"])) {
    session_destroy();
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$tab_activa = $_GET["tab"] ?? "fotos";
if (!in_array($tab_activa, ["fotos", "videos"])) {
    $tab_activa = "fotos";
}

/* ELIMINAR IMAGEN */
if (isset($_GET["eliminar_img"])) {
    $id_eliminar = intval($_GET["eliminar_img"]);

    $stmt = $pdo->prepare("SELECT imagen FROM galeria WHERE id = :id");
    $stmt->execute([":id" => $id_eliminar]);
    $img_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($img_data) {
        $ruta_real = ruta_fisica_img($img_data["imagen"]);
        if (file_exists($ruta_real)) {
            unlink($ruta_real);
        }
    }

    $stmt = $pdo->prepare("DELETE FROM galeria WHERE id = :id");
    $stmt->execute([":id" => $id_eliminar]);

    $_SESSION["mensaje_galeria"] = "Imagen eliminada correctamente.";
    header("Location: " . BASE_URL . "/admin/galeria_adm.php?tab=fotos");
    exit;
}

/* ELIMINAR VIDEO */
if (isset($_GET["eliminar_video"])) {
    $id_eliminar = intval($_GET["eliminar_video"]);

    $stmt = $pdo->prepare("DELETE FROM videos_galeria WHERE id = :id");
    $stmt->execute([":id" => $id_eliminar]);

    $_SESSION["mensaje_galeria"] = "Video eliminado correctamente.";
    header("Location: " . BASE_URL . "/admin/galeria_adm.php?tab=videos");
    exit;
}

/* SUBIR / EDITAR IMAGEN */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["subir_imagen"])) {
    $titulo = trim($_POST["titulo"] ?? "");
    $categoria = trim($_POST["categoria"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $activo = isset($_POST["activo"]) ? 1 : 0;
    $id_editar = isset($_POST["imagen_id"]) ? intval($_POST["imagen_id"]) : 0;

    if ($titulo !== "") {
        if ($id_editar > 0) {
            if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] === 0) {
                $carpeta = __DIR__ . "/../../img/galeria/";

                if (!is_dir($carpeta)) {
                    mkdir($carpeta, 0777, true);
                }

                $extension = strtolower(pathinfo($_FILES["imagen"]["name"], PATHINFO_EXTENSION));
                $permitidas = ["jpg", "jpeg", "png", "webp"];

                if (in_array($extension, $permitidas)) {
                    $nuevoNombre = uniqid("galeria_") . "." . $extension;

                    if (move_uploaded_file($_FILES["imagen"]["tmp_name"], $carpeta . $nuevoNombre)) {
                        $rutaBD = "img/galeria/" . $nuevoNombre;

                        $stmt_old = $pdo->prepare("SELECT imagen FROM galeria WHERE id = :id");
                        $stmt_old->execute([":id" => $id_editar]);
                        $old_img = $stmt_old->fetchColumn();

                        if ($old_img) {
                            $old_real = ruta_fisica_img($old_img);
                            if (file_exists($old_real)) {
                                unlink($old_real);
                            }
                        }

                        $sql = "UPDATE galeria 
                                SET titulo = :titulo, categoria = :categoria, descripcion = :descripcion, imagen = :imagen, activo = :activo 
                                WHERE id = :id";

                        $params = [
                            ":titulo" => $titulo,
                            ":categoria" => $categoria,
                            ":descripcion" => $descripcion,
                            ":imagen" => $rutaBD,
                            ":activo" => $activo,
                            ":id" => $id_editar
                        ];
                    } else {
                        $_SESSION["mensaje_galeria"] = "No se pudo subir la imagen.";
                        header("Location: " . BASE_URL . "/admin/galeria_adm.php?tab=fotos");
                        exit;
                    }
                } else {
                    $_SESSION["mensaje_galeria"] = "Formato no permitido.";
                    header("Location: " . BASE_URL . "/admin/galeria_adm.php?tab=fotos");
                    exit;
                }
            } else {
                $sql = "UPDATE galeria 
                        SET titulo = :titulo, categoria = :categoria, descripcion = :descripcion, activo = :activo 
                        WHERE id = :id";

                $params = [
                    ":titulo" => $titulo,
                    ":categoria" => $categoria,
                    ":descripcion" => $descripcion,
                    ":activo" => $activo,
                    ":id" => $id_editar
                ];
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $_SESSION["mensaje_galeria"] = "Imagen actualizada correctamente.";
            header("Location: " . BASE_URL . "/admin/galeria_adm.php?tab=fotos");
            exit;
        } else {
            if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] === 0) {
                $carpeta = __DIR__ . "/../../img/galeria/";

                if (!is_dir($carpeta)) {
                    mkdir($carpeta, 0777, true);
                }

                $extension = strtolower(pathinfo($_FILES["imagen"]["name"], PATHINFO_EXTENSION));
                $permitidas = ["jpg", "jpeg", "png", "webp"];

                if (in_array($extension, $permitidas)) {
                    $nuevoNombre = uniqid("galeria_") . "." . $extension;

                    if (move_uploaded_file($_FILES["imagen"]["tmp_name"], $carpeta . $nuevoNombre)) {
                        $rutaBD = "img/galeria/" . $nuevoNombre;

                        $stmt = $pdo->prepare("
                            INSERT INTO galeria 
                            (titulo, categoria, descripcion, imagen, activo) 
                            VALUES 
                            (:titulo, :categoria, :descripcion, :imagen, :activo)
                        ");

                        $stmt->execute([
                            ":titulo" => $titulo,
                            ":categoria" => $categoria,
                            ":descripcion" => $descripcion,
                            ":imagen" => $rutaBD,
                            ":activo" => $activo
                        ]);

                        $_SESSION["mensaje_galeria"] = "Imagen subida correctamente.";
                        header("Location: " . BASE_URL . "/admin/galeria_adm.php?tab=fotos");
                        exit;
                    }
                } else {
                    $mensaje = "Formato no permitido.";
                    $tipo_mensaje = "error";
                }
            } else {
                $mensaje = "Debes seleccionar una imagen.";
                $tipo_mensaje = "error";
            }
        }
    }
}

/* SUBIR / EDITAR VIDEO */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["subir_video"])) {
    $titulo = trim($_POST["video_titulo"] ?? "");
    $categoria = trim($_POST["video_categoria"] ?? "");
    $descripcion = trim($_POST["video_descripcion"] ?? "");
    $youtubeUrl = trim($_POST["youtube_url"] ?? "");
    $activo = isset($_POST["video_activo"]) ? 1 : 0;
    $id_editar = isset($_POST["video_id"]) ? intval($_POST["video_id"]) : 0;
    $youtubeId = obtenerYoutubeId($youtubeUrl);

    if ($titulo !== "" && $youtubeUrl !== "" && $youtubeId !== "") {
        if ($id_editar > 0) {
            $sql = "UPDATE videos_galeria 
                    SET titulo = :titulo, categoria = :categoria, descripcion = :descripcion, youtube_url = :url, youtube_id = :yid, activo = :activo 
                    WHERE id = :id";

            $params = [
                ":titulo" => $titulo,
                ":categoria" => $categoria,
                ":descripcion" => $descripcion,
                ":url" => $youtubeUrl,
                ":yid" => $youtubeId,
                ":activo" => $activo,
                ":id" => $id_editar
            ];
        } else {
            $sql = "INSERT INTO videos_galeria 
                    (titulo, categoria, descripcion, youtube_url, youtube_id, activo) 
                    VALUES 
                    (:titulo, :categoria, :descripcion, :url, :yid, :activo)";

            $params = [
                ":titulo" => $titulo,
                ":categoria" => $categoria,
                ":descripcion" => $descripcion,
                ":url" => $youtubeUrl,
                ":yid" => $youtubeId,
                ":activo" => $activo
            ];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $_SESSION["mensaje_galeria"] = "Video procesado correctamente.";
        header("Location: " . BASE_URL . "/admin/galeria_adm.php?tab=videos");
        exit;
    } else {
        $mensaje = "Debes ingresar un título y un link válido de YouTube.";
        $tipo_mensaje = "error";
    }
}

/* EDITAR IMAGEN */
$img_edicion = null;

if (isset($_GET["editar_img"])) {
    $tab_activa = "fotos";

    $stmt = $pdo->prepare("SELECT * FROM galeria WHERE id = :id LIMIT 1");
    $stmt->execute([":id" => intval($_GET["editar_img"])]);
    $img_edicion = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* EDITAR VIDEO */
$video_edicion = null;

if (isset($_GET["editar_video"])) {
    $tab_activa = "videos";

    $stmt = $pdo->prepare("SELECT * FROM videos_galeria WHERE id = :id LIMIT 1");
    $stmt->execute([":id" => intval($_GET["editar_video"])]);
    $video_edicion = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* DATOS */
$imagenes = $pdo->query("SELECT * FROM galeria ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$videos = $pdo->query("SELECT * FROM videos_galeria ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

$categoriasFotos = $pdo->query("
    SELECT DISTINCT categoria 
    FROM galeria 
    WHERE categoria IS NOT NULL AND categoria <> ''
    ORDER BY categoria ASC
")->fetchAll(PDO::FETCH_COLUMN);

$categoriasVideos = $pdo->query("
    SELECT DISTINCT categoria 
    FROM videos_galeria 
    WHERE categoria IS NOT NULL AND categoria <> ''
    ORDER BY categoria ASC
")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Galería - Panel Administrador</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/galeria_adm.css">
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
        <a href="<?= BASE_URL ?>/admin/galeria_adm.php" class="active">Galería</a>
        <a href="<?= BASE_URL ?>/admin/inicio_adm.php">Inicio</a>
        <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php">Quienes Somos</a>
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
            <h3>Imágenes en Galería</h3>
            <span><?= count($imagenes); ?></span>
        </div>

        <div class="dashboard-card">
            <h3>Videos Disponibles</h3>
            <span><?= count($videos); ?></span>
        </div>

        <div class="dashboard-card">
            <h3>Categorías Fotos</h3>
            <span><?= count($categoriasFotos); ?></span>
        </div>

        <div class="dashboard-card">
            <h3>Categorías Videos</h3>
            <span><?= count($categoriasVideos); ?></span>
        </div>
    </section>

    <?php if ($mensaje): ?>
        <div class="mensaje-admin" style="<?= $tipo_mensaje === 'error' ? 'background: #FCE8E6; border-left-color: #DC3545; color: #721c24;' : ''; ?>">
            <?= e($mensaje); ?>
        </div>
    <?php endif; ?>

    <div class="tab-container">
        <a href="<?= BASE_URL ?>/admin/galeria_adm.php?tab=fotos" class="tab-button <?= $tab_activa === 'fotos' ? 'active' : ''; ?>">
            🖼️ Gestión de Fotos
        </a>

        <a href="<?= BASE_URL ?>/admin/galeria_adm.php?tab=videos" class="tab-button <?= $tab_activa === 'videos' ? 'active' : ''; ?>">
            🎥 Gestión de Videos
        </a>
    </div>

    <?php if ($tab_activa === "fotos"): ?>
        <section class="admin-card">
            <div class="section-title-container" style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h2><?= $img_edicion ? "Editar Imagen Seleccionada" : "Gestor de Galería"; ?></h2>
                    <p class="section-subtitle">Sube imágenes y clasifícalas por categoría o evento.</p>
                </div>

                <?php if ($img_edicion): ?>
                    <a href="<?= BASE_URL ?>/admin/galeria_adm.php?tab=fotos" class="btn-danger-outline" style="border-color:#64748B; color:#64748B;">Cancelar Edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" enctype="multipart/form-data" class="admin-form">
                <?php if ($img_edicion): ?>
                    <input type="hidden" name="imagen_id" value="<?= e($img_edicion["id"]); ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Título de la imagen</label>
                        <input type="text" name="titulo" value="<?= $img_edicion ? e($img_edicion["titulo"]) : ""; ?>" placeholder="Ej: Corrida familiar 2026" required>
                    </div>

                    <div class="form-group">
                        <label>Categoría / Evento</label>
                        <input list="categorias_fotos" type="text" name="categoria" value="<?= $img_edicion ? e($img_edicion["categoria"] ?? "") : ""; ?>" placeholder="Ej: Corrida familiar">
                        <datalist id="categorias_fotos">
                            <?php foreach ($categoriasFotos as $cat): ?>
                                <option value="<?= e($cat); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Archivo fotográfico <?= $img_edicion ? "(dejar vacío para conservar actual)" : ""; ?></label>
                        <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" <?= $img_edicion ? "" : "required"; ?> style="background:transparent; border:none; padding:5px 0;">
                    </div>

                    <div class="form-group">
                        <label>Estado</label>
                        <label class="check-label">
                            <input type="checkbox" name="activo" value="1" <?= (!$img_edicion || $img_edicion["activo"] == 1) ? "checked" : ""; ?>>
                            Visible en el portal
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="descripcion" rows="3" placeholder="Escriba detalles informativos breves..."><?= $img_edicion ? e($img_edicion["descripcion"]) : ""; ?></textarea>
                </div>

                <div class="form-footer-flex">
                    <button type="submit" name="subir_imagen" class="btn-primary">
                        <?= $img_edicion ? "Actualizar Imagen" : "Subir Imagen"; ?>
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-card">
            <div class="section-title-container">
                <h2>Imágenes habilitadas</h2>
                <p class="section-subtitle">Lista oficial de fotografías guardadas.</p>
            </div>

            <div class="admin-grid grid-compact">
                <?php foreach ($imagenes as $img): ?>
                    <div class="admin-item" style="<?= ($img_edicion && $img_edicion["id"] == $img["id"]) ? "border: 2px solid var(--gob-primary);" : ""; ?>">
                        <div class="img-container-compact">
                            <img src="<?= e(imagen_url($img["imagen"])); ?>" alt="Preview">
                        </div>

                        <div class="item-content">
                            <span class="meta-tag"><?= $img["activo"] == 1 ? "🟢 Activo" : "🔴 Inactivo"; ?></span>

                            <?php if (!empty($img["categoria"])): ?>
                                <span class="meta-tag">📁 <?= e($img["categoria"]); ?></span>
                            <?php endif; ?>

                            <h3><?= e($img["titulo"]); ?></h3>
                            <p><?= e($img["descripcion"]); ?></p>

                            <div class="item-actions" style="gap: 8px;">
                                <a href="<?= BASE_URL ?>/admin/galeria_adm.php?editar_img=<?= (int)$img["id"]; ?>" class="btn-primary" style="padding: 5px 12px; font-size:11px; background:#006CB7;">✏️ Editar</a>

                                <a href="<?= BASE_URL ?>/admin/galeria_adm.php?eliminar_img=<?= (int)$img["id"]; ?>" class="btn-danger-outline" style="padding: 5px 12px; font-size:11px;" onclick="return confirm('¿Seguro que deseas eliminar esta imagen?');">🗑️ Eliminar</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($tab_activa === "videos"): ?>
        <section class="admin-card">
            <div class="section-title-container" style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h2><?= $video_edicion ? "Editar Video Seleccionado" : "Gestor de Videos"; ?></h2>
                    <p class="section-subtitle">Agrega enlaces de YouTube y clasifícalos por categoría o evento.</p>
                </div>

                <?php if ($video_edicion): ?>
                    <a href="<?= BASE_URL ?>/admin/galeria_adm.php?tab=videos" class="btn-danger-outline" style="border-color:#64748B; color:#64748B;">Cancelar Edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" class="admin-form">
                <?php if ($video_edicion): ?>
                    <input type="hidden" name="video_id" value="<?= e($video_edicion["id"]); ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Título del video</label>
                        <input type="text" name="video_titulo" value="<?= $video_edicion ? e($video_edicion["titulo"]) : ""; ?>" placeholder="Ej: Corrida familiar 2026" required>
                    </div>

                    <div class="form-group">
                        <label>Categoría / Evento</label>
                        <input list="categorias_videos" type="text" name="video_categoria" value="<?= $video_edicion ? e($video_edicion["categoria"] ?? "") : ""; ?>" placeholder="Ej: Corrida familiar">
                        <datalist id="categorias_videos">
                            <?php foreach ($categoriasVideos as $cat): ?>
                                <option value="<?= e($cat); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Link de YouTube</label>
                        <input type="url" name="youtube_url" value="<?= $video_edicion ? e($video_edicion["youtube_url"]) : ""; ?>" placeholder="https://www.youtube.com/watch?v=..." required>
                    </div>

                    <div class="form-group">
                        <label>Estado</label>
                        <label class="check-label">
                            <input type="checkbox" name="video_activo" value="1" <?= (!$video_edicion || $video_edicion["activo"] == 1) ? "checked" : ""; ?>>
                            Visible en el portal
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="video_descripcion" rows="3" placeholder="Escriba el contexto o resumen de la reproducción..."><?= $video_edicion ? e($video_edicion["descripcion"]) : ""; ?></textarea>
                </div>

                <div class="form-footer-flex">
                    <button type="submit" name="subir_video" class="btn-primary">
                        <?= $video_edicion ? "Actualizar Video" : "Guardar Video"; ?>
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-card">
            <div class="section-title-container">
                <h2>Videos habilitados</h2>
                <p class="section-subtitle">Lista oficial de enlaces indexados.</p>
            </div>

            <div class="admin-grid grid-compact">
                <?php foreach ($videos as $video): ?>
                    <div class="admin-item" style="<?= ($video_edicion && $video_edicion["id"] == $video["id"]) ? "border: 2px solid var(--gob-primary);" : ""; ?>">
                        <div class="img-container-compact">
                            <img src="https://img.youtube.com/vi/<?= e($video["youtube_id"]); ?>/hqdefault.jpg" alt="Preview Video">
                        </div>

                        <div class="item-content">
                            <span class="meta-tag"><?= $video["activo"] == 1 ? "🟢 Activo" : "🔴 Inactivo"; ?></span>

                            <?php if (!empty($video["categoria"])): ?>
                                <span class="meta-tag">📁 <?= e($video["categoria"]); ?></span>
                            <?php endif; ?>

                            <h3><?= e($video["titulo"]); ?></h3>
                            <p><?= e($video["descripcion"]); ?></p>

                            <div class="item-actions" style="gap: 8px;">
                                <a href="<?= BASE_URL ?>/admin/galeria_adm.php?editar_video=<?= (int)$video["id"]; ?>" class="btn-primary" style="padding: 5px 12px; font-size:11px; background:#006CB7;">✏️ Editar</a>

                                <a href="<?= BASE_URL ?>/admin/galeria_adm.php?eliminar_video=<?= (int)$video["id"]; ?>" class="btn-danger-outline" style="padding: 5px 12px; font-size:11px;" onclick="return confirm('¿Seguro que deseas eliminar este video?');">🗑️ Eliminar</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

</main>

</body>
</html>