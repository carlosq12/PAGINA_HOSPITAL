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

    // Mantener URLs externas
    if (
        str_starts_with($ruta, "http://") ||
        str_starts_with($ruta, "https://") ||
        str_starts_with($ruta, "data:")
    ) {
        return $ruta;
    }

    // Normalizar separadores
    $ruta = str_replace("\\", "/", $ruta);

    // Eliminar rutas relativas antiguas
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);

    // Evitar slash duplicado
    $ruta = ltrim($ruta, "/");

    // Ya está guardada correctamente
    if (str_starts_with($ruta, "src/img/")) {
        return rtrim(BASE_URL, "/") . "/" . $ruta;
    }

    // Formato antiguo: img/campus/archivo.png
    if (str_starts_with($ruta, "img/")) {
        return rtrim(BASE_URL, "/") . "/src/" . $ruta;
    }

    // Recuperar cualquier ruta que contenga img/
    $posicion = strpos($ruta, "img/");

    if ($posicion !== false) {
        $ruta = substr($ruta, $posicion);

        return rtrim(BASE_URL, "/") . "/src/" . $ruta;
    }

    // Solo contiene el nombre del archivo
    return rtrim(BASE_URL, "/") . "/src/img/campus/" . basename($ruta);
}

function subirImagen($campo, $carpetaDestino, $rutaBDBase) {
    if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] !== 0) {
        return null;
    }

    if (!is_dir($carpetaDestino)) {
        mkdir($carpetaDestino, 0777, true);
    }

    $extension = strtolower(pathinfo($_FILES[$campo]["name"], PATHINFO_EXTENSION));
    $permitidas = ["jpg", "jpeg", "png", "webp"];

    if (!in_array($extension, $permitidas)) {
        return null;
    }

    $nuevoNombre = uniqid("campus_") . "." . $extension;
    $rutaDestino = rtrim($carpetaDestino, "/") . "/" . $nuevoNombre;

    if (move_uploaded_file($_FILES[$campo]["tmp_name"], $rutaDestino)) {
        return rtrim($rutaBDBase, "/") . "/" . $nuevoNombre;
    }

    return null;
}

$mensaje = "";

if (isset($_SESSION["mensaje_campus"])) {
    $mensaje = $_SESSION["mensaje_campus"];
    unset($_SESSION["mensaje_campus"]);
}

if (isset($_POST["cerrar_sesion"])) {
    session_destroy();
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

/* 1. GUARDAR CATEGORÍA */
if (isset($_POST["guardar_categoria"])) {
    $stmt = $pdo->prepare("
        INSERT INTO campus_categorias 
        (nombre, descripcion, icono, orden, activo) 
        VALUES (:nombre, :descripcion, :icono, :orden, :activo)
    ");

    $stmt->execute([
        ":nombre" => $_POST["nombre"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":icono" => $_POST["icono"] ?? "",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_campus"] = "Categoría agregada correctamente.";
    header("Location: " . BASE_URL . "/admin/campus_adm.php#categorias");
    exit;
}

/* 2. GUARDAR CURSO */
if (isset($_POST["guardar_curso"])) {
    $imagen = subirImagen("imagen", __DIR__ . "/../../img/campus/", "img/campus/") ?? "";

    $stmt = $pdo->prepare("
        INSERT INTO campus_cursos 
        (categoria_id, titulo, descripcion, imagen, tipo_contenido, video_url, documento_url, contenido, duracion, puntaje_aprobacion, orden, activo) 
        VALUES (:categoria_id, :titulo, :descripcion, :imagen, :tipo_contenido, :video_url, :documento_url, :contenido, :duracion, :puntaje_aprobacion, :orden, :activo)
    ");

    $stmt->execute([
        ":categoria_id" => !empty($_POST["categoria_id"]) ? $_POST["categoria_id"] : null,
        ":titulo" => $_POST["titulo"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":imagen" => $imagen,
        ":tipo_contenido" => $_POST["tipo_contenido"] ?? "video",
        ":video_url" => $_POST["video_url"] ?? "",
        ":documento_url" => $_POST["documento_url"] ?? "",
        ":contenido" => $_POST["contenido"] ?? "",
        ":duracion" => $_POST["duracion"] ?? "",
        ":puntaje_aprobacion" => $_POST["puntaje_aprobacion"] ?? 70,
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_campus"] = "Curso agregado correctamente.";
    header("Location: " . BASE_URL . "/admin/campus_adm.php#cursos");
    exit;
}

/* 3. GUARDAR PREGUNTA */
if (isset($_POST["guardar_pregunta"])) {
    $stmt = $pdo->prepare("
        INSERT INTO campus_preguntas 
        (curso_id, pregunta, tipo, orden, activo) 
        VALUES (:curso_id, :pregunta, :tipo, :orden, :activo)
    ");

    $stmt->execute([
        ":curso_id" => $_POST["curso_id"] ?? 0,
        ":pregunta" => $_POST["pregunta"] ?? "",
        ":tipo" => $_POST["tipo"] ?? "alternativa",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);
    
    $pregunta_id = $pdo->lastInsertId();

    if (!empty($_POST["respuestas"])) {
        $stmtResp = $pdo->prepare("
            INSERT INTO campus_respuestas (pregunta_id, respuesta, correcta, orden) 
            VALUES (:pregunta_id, :respuesta, :correcta, :orden)
        ");
        
        foreach ($_POST["respuestas"] as $index => $textoRespuesta) {
            if (trim($textoRespuesta) === "") continue; 
            
            $correcta = (isset($_POST["correcta_indice"]) && $_POST["correcta_indice"] == $index) ? 1 : 0;
            
            $stmtResp->execute([
                ":pregunta_id" => $pregunta_id,
                ":respuesta" => $textoRespuesta,
                ":correcta" => $correcta,
                ":orden" => $index + 1
            ]);
        }
    }

    $_SESSION["mensaje_campus"] = "Pregunta guardada correctamente.";
    header("Location: " . BASE_URL . "/admin/campus_adm.php?filtro_curso=" . intval($_POST["curso_id"]) . "#preguntas");
    exit;
}

/* 4. ACTUALIZAR CATEGORÍA */
if (isset($_POST["actualizar_categoria"])) {
    $stmt = $pdo->prepare("
        UPDATE campus_categorias SET 
            nombre = :nombre, 
            descripcion = :descripcion, 
            icono = :icono, 
            orden = :orden, 
            activo = :activo 
        WHERE id = :id
    ");

    $stmt->execute([
        ":nombre" => $_POST["nombre"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":icono" => $_POST["icono"] ?? "",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0,
        ":id" => $_POST["id"]
    ]);

    $_SESSION["mensaje_campus"] = "Categoría actualizada correctamente.";
    header("Location: " . BASE_URL . "/admin/campus_adm.php#categorias");
    exit;
}

/* 5. ACTUALIZAR CURSO */
if (isset($_POST["actualizar_curso"])) {
    $imagen = $_POST["imagen_actual"] ?? "";

    $nuevaImagen = subirImagen("imagen", __DIR__ . "/../../img/campus/", "img/campus/");

    if ($nuevaImagen) {
        $imagen = $nuevaImagen;
    }

    if (isset($_POST["eliminar_imagen"])) {
        $imagen = "";
    }

    $stmt = $pdo->prepare("
        UPDATE campus_cursos SET 
            categoria_id = :categoria_id, 
            titulo = :titulo, 
            descripcion = :descripcion, 
            imagen = :imagen, 
            tipo_contenido = :tipo_contenido, 
            video_url = :video_url, 
            documento_url = :documento_url, 
            contenido = :contenido, 
            duracion = :duracion, 
            puntaje_aprobacion = :puntaje_aprobacion, 
            orden = :orden, 
            activo = :activo 
        WHERE id = :id
    ");

    $stmt->execute([
        ":categoria_id" => !empty($_POST["categoria_id"]) ? $_POST["categoria_id"] : null,
        ":titulo" => $_POST["titulo"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":imagen" => $imagen,
        ":tipo_contenido" => $_POST["tipo_contenido"] ?? "video",
        ":video_url" => $_POST["video_url"] ?? "",
        ":documento_url" => $_POST["documento_url"] ?? "",
        ":contenido" => $_POST["contenido"] ?? "",
        ":duracion" => $_POST["duracion"] ?? "",
        ":puntaje_aprobacion" => $_POST["puntaje_aprobacion"] ?? 70,
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0,
        ":id" => $_POST["id"]
    ]);

    $_SESSION["mensaje_campus"] = "Curso actualizado correctamente.";
    header("Location: " . BASE_URL . "/admin/campus_adm.php#cursos");
    exit;
}

/* 6. ACTUALIZAR PREGUNTA */
if (isset($_POST["actualizar_pregunta"])) {
    $pregunta_id = $_POST["id"];
    
    $stmt = $pdo->prepare("
        UPDATE campus_preguntas SET 
            curso_id = :curso_id, 
            pregunta = :pregunta, 
            tipo = :tipo, 
            orden = :orden, 
            activo = :activo 
        WHERE id = :id
    ");

    $stmt->execute([
        ":curso_id" => $_POST["curso_id"] ?? 0,
        ":pregunta" => $_POST["pregunta"] ?? "",
        ":tipo" => $_POST["tipo"] ?? "alternativa",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0,
        ":id" => $pregunta_id
    ]);

    $stmtDel = $pdo->prepare("DELETE FROM campus_respuestas WHERE pregunta_id = :pregunta_id");
    $stmtDel->execute([":pregunta_id" => $pregunta_id]);

    if (!empty($_POST["respuestas"])) {
        $stmtResp = $pdo->prepare("
            INSERT INTO campus_respuestas (pregunta_id, respuesta, correcta, orden) 
            VALUES (:pregunta_id, :respuesta, :correcta, :orden)
        ");

        foreach ($_POST["respuestas"] as $index => $textoRespuesta) {
            if (trim($textoRespuesta) === "") continue;

            $correcta = (isset($_POST["correcta_indice"]) && $_POST["correcta_indice"] == $index) ? 1 : 0;

            $stmtResp->execute([
                ":pregunta_id" => $pregunta_id,
                ":respuesta" => $textoRespuesta,
                ":correcta" => $correcta,
                ":orden" => $index + 1
            ]);
        }
    }

    $_SESSION["mensaje_campus"] = "Pregunta actualizada correctamente.";
    header("Location: " . BASE_URL . "/admin/campus_adm.php?filtro_curso=" . intval($_POST["curso_id"]) . "#preguntas");
    exit;
}

/* ELIMINACIONES */
if (isset($_GET["eliminar"]) && isset($_GET["tipo"])) {
    $id = intval($_GET["eliminar"]);

    if ($_GET["tipo"] === "categoria") {
        $pdo->prepare("DELETE FROM campus_categorias WHERE id = :id")->execute([":id" => $id]);
        $_SESSION["mensaje_campus"] = "Categoría eliminada correctamente.";
    }

    if ($_GET["tipo"] === "curso") {
        $pdo->prepare("DELETE FROM campus_cursos WHERE id = :id")->execute([":id" => $id]);
        $_SESSION["mensaje_campus"] = "Curso eliminado correctamente.";
    }

    if ($_GET["tipo"] === "pregunta") {
        $pdo->prepare("DELETE FROM campus_respuestas WHERE pregunta_id = :id")->execute([":id" => $id]);
        $pdo->prepare("DELETE FROM campus_preguntas WHERE id = :id")->execute([":id" => $id]);
        $_SESSION["mensaje_campus"] = "Pregunta eliminada correctamente.";
    }

    header("Location: " . BASE_URL . "/admin/campus_adm.php#preguntas");
    exit;
}

/* VARIABLES */
$form_curso_action = "guardar_curso";
$curso_id_val = "";
$cat_id_val = "";
$titulo_val = "";
$desc_val = "";
$img_val = "";
$tipo_cont_val = "video";
$v_url_val = "";
$d_url_val = "";
$cont_val = "";
$dur_val = "";
$punt_val = "70";
$orden_curso_val = "0";
$activo_curso_val = "checked";
$titulo_modulo_curso = "Crear Nuevo Curso";

$form_cat_action = "guardar_categoria";
$cat_id_editar = "";
$nombre_cat_val = "";
$desc_cat_val = "";
$icono_cat_val = "📁";
$orden_cat_val = "0";
$activo_cat_val = "checked";
$titulo_modulo_cat = "Crear Categoría del Campus";

$form_action = "guardar_pregunta";
$pregunta_id_val = "";
$curso_id_select_val = isset($_GET["filtro_curso"]) ? intval($_GET["filtro_curso"]) : "";
$pregunta_txt_val = "";
$tipo_val = "alternativa";
$orden_val = "0";
$activo_val = "checked";
$respuestas_val = ["", "", "", "", ""];
$correcta_indice_val = 0;
$titulo_formulario = "Crear Pregunta de Evaluación";
$texto_boton = "Guardar pregunta completa";
/* CAPTURA EDICIONES DESDE LA URL */
if (isset($_GET["editar"]) && isset($_GET["tipo"])) {
    $idEditar = intval($_GET["editar"]);

    if ($_GET["tipo"] === "categoria") {
        $stmt = $pdo->prepare("SELECT * FROM campus_categorias WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $idEditar]);
        $catEdit = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($catEdit) {
            $form_cat_action = "actualizar_categoria";
            $cat_id_editar = $catEdit["id"];
            $nombre_cat_val = $catEdit["nombre"];
            $desc_cat_val = $catEdit["descripcion"];
            $icono_cat_val = $catEdit["icono"];
            $orden_cat_val = $catEdit["orden"];
            $activo_cat_val = $catEdit["activo"] ? "checked" : "";
            $titulo_modulo_cat = "Editar Categoría Existente";
        }
    }

    if ($_GET["tipo"] === "curso") {
        $stmt = $pdo->prepare("SELECT * FROM campus_cursos WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $idEditar]);
        $curEdit = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($curEdit) {
            $form_curso_action = "actualizar_curso";
            $curso_id_val = $curEdit["id"];
            $cat_id_val = $curEdit["categoria_id"];
            $titulo_val = $curEdit["titulo"];
            $desc_val = $curEdit["descripcion"];
            $img_val = $curEdit["imagen"];
            $tipo_cont_val = $curEdit["tipo_contenido"];
            $v_url_val = $curEdit["video_url"];
            $d_url_val = $curEdit["documento_url"];
            $cont_val = $curEdit["contenido"];
            $dur_val = $curEdit["duracion"];
            $punt_val = $curEdit["puntaje_aprobacion"];
            $orden_curso_val = $curEdit["orden"];
            $activo_curso_val = $curEdit["activo"] ? "checked" : "";
            $titulo_modulo_curso = "Editar Curso Existente";
        }
    }

    if ($_GET["tipo"] === "pregunta") {
        $stmt = $pdo->prepare("SELECT * FROM campus_preguntas WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $idEditar]);
        $preguntaEditar = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($preguntaEditar) {
            $form_action = "actualizar_pregunta";
            $pregunta_id_val = $preguntaEditar["id"];
            $curso_id_select_val = $preguntaEditar["curso_id"];
            $pregunta_txt_val = $preguntaEditar["pregunta"];
            $tipo_val = $preguntaEditar["tipo"];
            $orden_val = $preguntaEditar["orden"];
            $activo_val = $preguntaEditar["activo"] ? "checked" : "";
            $titulo_formulario = "Editar Pregunta y Alternativas";
            $texto_boton = "Actualizar Pregunta";

            $stmtR = $pdo->prepare("
                SELECT *
                FROM campus_respuestas
                WHERE pregunta_id = :id
                ORDER BY orden ASC
            ");
            $stmtR->execute([":id" => $idEditar]);
            $respsExistentes = $stmtR->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($respsExistentes as $i => $r) {
                if ($i < 5) {
                    $respuestas_val[$i] = $r["respuesta"];
                    if ($r["correcta"] == 1) {
                        $correcta_indice_val = $i;
                    }
                }
            }
        }
    }
}

/* CONSULTAS GENERALES */
$categorias = $pdo->query("
    SELECT *
    FROM campus_categorias
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$cursos = $pdo->query("
    SELECT
        c.*,
        cat.nombre AS categoria_nombre,
        cat.icono AS categoria_icono
    FROM campus_cursos c
    LEFT JOIN campus_categorias cat ON c.categoria_id = cat.id
    ORDER BY c.orden ASC, c.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$preguntas = $pdo->query("
    SELECT p.*, c.titulo AS curso_titulo
    FROM campus_preguntas p
    INNER JOIN campus_cursos c ON p.curso_id = c.id
    ORDER BY c.titulo ASC, p.orden ASC, p.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Campus Virtual - Panel Administrador</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/inicio_adm.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/campus_adm.css">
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
        <a href="<?= BASE_URL ?>/admin/intranet_adm.php">Administrar Intranet</a>
        <a href="<?= BASE_URL ?>/admin/campus_adm.php" class="active">Campus Virtual</a>
    </nav>

    <form method="POST">
        <button type="submit" name="cerrar_sesion" class="logout-btn">Cerrar sesión</button>
    </form>
</header>

<main class="admin-container">

<?php if ($mensaje): ?>
    <div class="mensaje-admin">✨ <?= e($mensaje); ?></div>
<?php endif; ?>

<section class="dashboard-cards campus-dashboard-admin">
    <div class="dashboard-card"><h3>Categorías</h3><span><?= count($categorias); ?></span></div>
    <div class="dashboard-card"><h3>Cursos</h3><span><?= count($cursos); ?></span></div>
    <div class="dashboard-card"><h3>Preguntas de Eval.</h3><span><?= count($preguntas); ?></span></div>
</section>

<div class="nav-sections">
    <strong>Saltar a:</strong>
    <a href="#categorias">📁 Categorías</a>
    <a href="#cursos">📚 Cursos</a>
    <a href="#preguntas">❓ Preguntas de Evaluación</a>
</div>

<section class="admin-card" id="categorias">
    <div class="section-title-container">
        <h2><?= e($titulo_modulo_cat); ?></h2>
        <p class="section-subtitle">Agrupa los cursos en áreas específicas de aprendizaje.</p>
    </div>

    <form method="POST" class="admin-form">
        <input type="hidden" name="id" value="<?= e($cat_id_editar); ?>">

        <div class="form-group">
            <label>Nombre de la Categoría</label>
            <input type="text" name="nombre" value="<?= e($nombre_cat_val); ?>" placeholder="Ej: Protocolos IAAS" required>
        </div>

        <div class="form-group">
            <label>Descripción</label>
            <textarea name="descripcion" rows="2" placeholder="Breve resumen de lo que aborda..."><?= e($desc_cat_val); ?></textarea>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Ícono</label>
                <input type="text" name="icono" value="<?= e($icono_cat_val); ?>">
            </div>

            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="<?= e($orden_cat_val); ?>">
            </div>

            <label class="check-label">
                <input type="checkbox" name="activo" <?= $activo_cat_val; ?>>
                <span>Activa</span>
            </label>
            
            <button type="submit" name="<?= e($form_cat_action); ?>" class="btn-primary">Guardar Categoría</button>

            <?php if ($form_cat_action === "actualizar_categoria"): ?>
                <a href="<?= BASE_URL ?>/admin/campus_adm.php#categorias" class="btn-danger-outline">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>

    <h3 class="subsection-title">Categorías Existentes</h3>

    <div class="admin-grid">
        <?php foreach ($categorias as $cat): ?>
            <div class="admin-item">
                <div class="icon-preview"><?= e($cat["icono"] ?: "📁"); ?></div>

                <div class="item-content">
                    <h3><?= e($cat["nombre"]); ?></h3>
                    <p><?= e($cat["descripcion"]); ?></p>

                    <div class="item-actions">
                        <a class="btn-primary" href="<?= BASE_URL ?>/admin/campus_adm.php?tipo=categoria&editar=<?= (int)$cat["id"]; ?>#categorias">Editar</a>
                        <a class="btn-danger-outline" href="<?= BASE_URL ?>/admin/campus_adm.php?tipo=categoria&eliminar=<?= (int)$cat["id"]; ?>" onclick="return confirm('¿Eliminar categoría?')">Eliminar</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card" id="cursos">
    <div class="section-title-container">
        <h2><?= e($titulo_modulo_curso); ?></h2>
    </div>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <input type="hidden" name="id" value="<?= e($curso_id_val); ?>">
        <input type="hidden" name="imagen_actual" value="<?= e($img_val); ?>">
        
        <div class="form-group">
            <label>Categoría Asociada</label>
            <select name="categoria_id">
                <option value="">Sin Categoría</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat["id"]; ?>" <?= ($cat_id_val == $cat["id"]) ? "selected" : ""; ?>>
                        <?= e($cat["nombre"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Título del Curso</label>
            <input type="text" name="titulo" value="<?= e($titulo_val); ?>" required>
        </div>

        <div class="form-group">
            <label>Descripción General</label>
            <textarea name="descripcion" rows="2"><?= e($desc_val); ?></textarea>
        </div>

        <div class="form-group">
            <label>Imagen de portada</label>
            <input type="file" name="imagen">

            <?php if (!empty($img_val)): ?>
                <div style="margin-top:8px;">
                    <img src="<?= e(imagen_url($img_val)); ?>" style="max-width:180px;border-radius:10px;">
                </div>
                <label class="check-label" style="margin-top:8px;">
                    <input type="checkbox" name="eliminar_imagen">
                    <span>Eliminar imagen actual</span>
                </label>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>Tipo de Contenido</label>
            <select name="tipo_contenido">
                <option value="video" <?= ($tipo_cont_val === "video") ? "selected" : ""; ?>>Video</option>
                <option value="documento" <?= ($tipo_cont_val === "documento") ? "selected" : ""; ?>>Documento/PDF</option>
                <option value="texto" <?= ($tipo_cont_val === "texto") ? "selected" : ""; ?>>Texto Libre</option>
            </select>
        </div>

        <div class="form-group">
            <label>URL del Video</label>
            <input type="url" name="video_url" value="<?= e($v_url_val); ?>">
        </div>

        <div class="form-group">
            <label>URL del Documento</label>
            <input type="text" name="documento_url" value="<?= e($d_url_val); ?>">
        </div>

        <div class="form-group">
            <label>Contenido Escrito</label>
            <textarea name="contenido" rows="4"><?= e($cont_val); ?></textarea>
        </div>
        
        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Duración</label>
                <input type="text" name="duracion" value="<?= e($dur_val); ?>" placeholder="Ej: 5 horas">
            </div>

            <div class="form-group-small-input">
                <label>Puntaje Mín.</label>
                <input type="number" name="puntaje_aprobacion" value="<?= e($punt_val); ?>">
            </div>

            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="<?= e($orden_curso_val); ?>">
            </div>

            <label class="check-label">
                <input type="checkbox" name="activo" <?= $activo_curso_val; ?>>
                <span>Activo</span>
            </label>
            
            <button type="submit" name="<?= e($form_curso_action); ?>" class="btn-primary">Guardar Curso</button>

            <?php if ($form_curso_action === "actualizar_curso"): ?>
                <a href="<?= BASE_URL ?>/admin/campus_adm.php#cursos" class="btn-danger-outline">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>

    <h3 class="subsection-title">Cursos Registrados</h3>

    <div class="admin-grid">
        <?php foreach ($cursos as $cur): ?>
            <div class="admin-item">
                <?php if (!empty($cur["imagen"])): ?>
                    <div class="img-container-compact">
                        <img src="<?= e(imagen_url($cur["imagen"])); ?>">
                    </div>
                <?php else: ?>
                    <div class="icon-preview">📖</div>
                <?php endif; ?>

                <div class="item-content">
                    <span class="meta-tag"><?= e($cur["categoria_nombre"] ?: "Sin categoría"); ?></span>
                    <h3><?= e($cur["titulo"]); ?></h3>

                    <div class="item-actions">
                        <a class="btn-primary" href="<?= BASE_URL ?>/admin/campus_adm.php?tipo=curso&editar=<?= (int)$cur["id"]; ?>#cursos">Editar</a>
                        <a class="btn-danger-outline" href="<?= BASE_URL ?>/admin/campus_adm.php?tipo=curso&eliminar=<?= (int)$cur["id"]; ?>" onclick="return confirm('¿Eliminar curso?')">Eliminar</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card" id="preguntas">
    <div class="section-title-container">
        <h2><?= e($titulo_formulario); ?></h2>
        <p class="section-subtitle">Gestiona las preguntas y define sus respuestas en un solo paso.</p>
    </div>

    <form method="POST" class="admin-form">
        <input type="hidden" name="id" value="<?= e($pregunta_id_val); ?>">

        <div class="form-group">
            <label>Curso correspondiente</label>
            <select name="curso_id" id="select-curso" required>
                <option value="">Seleccione un curso...</option>

                <?php foreach ($cursos as $curso): ?>
                    <option value="<?= (int)$curso["id"]; ?>" <?= ($curso_id_select_val == $curso["id"]) ? "selected" : ""; ?>>
                        <?= e($curso["titulo"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Enunciado de la Pregunta</label>
            <textarea name="pregunta" rows="3" required><?= e($pregunta_txt_val); ?></textarea>
        </div>

        <div class="form-group">
            <label>Opciones / Alternativas</label>

            <div class="alternativas-box">
                <?php for ($i = 0; $i < 5; $i++): ?>
                    <div class="alternativa-item">
                        <input type="radio" name="correcta_indice" value="<?= $i; ?>" <?= ($correcta_indice_val == $i) ? "checked" : ""; ?>>
                        <input type="text"
                               name="respuestas[]"
                               value="<?= e($respuestas_val[$i]); ?>"
                               placeholder="Opción <?= chr(65 + $i); ?><?= $i >= 2 ? ' (Opcional)' : ''; ?>"
                               <?= $i < 2 ? "required" : ""; ?>>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Tipo</label>
                <select name="tipo">
                    <option value="alternativa" <?= ($tipo_val === "alternativa") ? "selected" : ""; ?>>Alternativa</option>
                    <option value="verdadero_falso" <?= ($tipo_val === "verdadero_falso") ? "selected" : ""; ?>>Verdadero/Falso</option>
                </select>
            </div>

            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="<?= e($orden_val); ?>">
            </div>

            <label class="check-label">
                <input type="checkbox" name="activo" <?= $activo_val; ?>>
                <span>Pregunta activa</span>
            </label>
            
            <button type="submit" name="<?= e($form_action); ?>" class="btn-primary"><?= e($texto_boton); ?></button>
            
            <?php if (!empty($pregunta_id_val)): ?>
                <a href="<?= BASE_URL ?>/admin/campus_adm.php#preguntas" class="btn-danger-outline">Cancelar Edición</a>
            <?php endif; ?>
        </div>
    </form>

    <h3 class="subsection-title">Preguntas y Respuestas registradas</h3>

    <div class="admin-grid">
        <?php foreach ($preguntas as $p): ?>
            <div class="admin-item pregunta-item" data-curso="<?= (int)$p["curso_id"]; ?>">
                <div class="icon-preview">❓</div>

                <div class="item-content">
                    <span class="meta-tag"><?= e($p["curso_titulo"]); ?></span>
                    <h3><?= e($p["pregunta"]); ?></h3>

                    <p style="margin: 0 0 5px 0; font-size:13px; color:#0a132d;">
                        <strong>Alternativas:</strong>
                    </p>
                    
                    <ul class="respuesta-lista-preview">
                        <?php 
                        $stmtR = $pdo->prepare("
                            SELECT *
                            FROM campus_respuestas
                            WHERE pregunta_id = :pid
                            ORDER BY orden ASC
                        ");
                        $stmtR->execute([":pid" => $p["id"]]);
                        $resps = $stmtR->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($resps as $r):
                        ?>
                            <li>
                                <?= e($r["respuesta"]); ?> 
                                <?php if ($r["correcta"]): ?>
                                    <span class="correcto-text">(✓ Correcta)</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="item-actions" style="margin-top:15px;">
                        <a class="btn-primary" href="<?= BASE_URL ?>/admin/campus_adm.php?tipo=pregunta&editar=<?= (int)$p["id"]; ?>#preguntas">Editar Todo</a>
                        <a class="btn-danger-outline" href="<?= BASE_URL ?>/admin/campus_adm.php?tipo=pregunta&eliminar=<?= (int)$p["id"]; ?>" onclick="return confirm('¿Eliminar pregunta?')">Eliminar</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const selectCurso = document.getElementById("select-curso");
    const preguntas = document.querySelectorAll(".pregunta-item");

    function filtrarPreguntas() {
        if (!selectCurso) return;

        const cursoSeleccionado = selectCurso.value;

        preguntas.forEach(pregunta => {
            if (cursoSeleccionado === "" || pregunta.getAttribute("data-curso") === cursoSeleccionado) {
                pregunta.style.display = "flex"; 
            } else {
                pregunta.style.display = "none";
            }
        });
    }

    if (selectCurso) {
        filtrarPreguntas();
        selectCurso.addEventListener("change", filtrarPreguntas);
    }
});
</script>

</body>
</html>