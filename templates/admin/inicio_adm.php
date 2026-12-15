<?php
session_start();

require_once __DIR__ . "/../../config/app.php";

if (!isset($_SESSION["admin"])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

require_once __DIR__ . "/../../config/db.php";

$mensaje = "";

if (isset($_SESSION["mensaje_inicio"])) {
    $mensaje = $_SESSION["mensaje_inicio"];
    unset($_SESSION["mensaje_inicio"]);
}

if (isset($_POST["cerrar_sesion"])) {
    session_destroy();
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

function e($valor) {
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}

function imagen_url($ruta) {
    $ruta = trim((string)($ruta ?? ""));

    if ($ruta === "") {
        return "";
    }

    // URLs externas o imágenes codificadas
    if (
        str_starts_with($ruta, "http://") ||
        str_starts_with($ruta, "https://") ||
        str_starts_with($ruta, "data:")
    ) {
        return $ruta;
    }

    // Normalizar barras
    $ruta = str_replace("\\", "/", $ruta);

    // Eliminar rutas relativas antiguas
    $ruta = preg_replace('#^(\./|\.\./)+#', '', $ruta);

    // Eliminar slash inicial
    $ruta = ltrim($ruta, "/");

    // BASE_URL puede estar vacío en producción
    $base = rtrim((string) BASE_URL, "/");

    /*
     * Si la ruta ya contiene src/img/
     * Ejemplo: src/img/inicio/foto.jpg
     */
    if (str_starts_with($ruta, "src/img/")) {
        return $base . "/" . $ruta;
    }

    /*
     * Ruta almacenada normalmente en la BD
     * Ejemplo: img/inicio/foto.jpg
     */
    if (str_starts_with($ruta, "img/")) {
        return $base . "/src/" . $ruta;
    }

    /*
     * Recuperar rutas antiguas que contienen img/
     * Ejemplo: alguna/carpeta/img/inicio/foto.jpg
     */
    $posicionImg = strpos($ruta, "img/");

    if ($posicionImg !== false) {
        $ruta = substr($ruta, $posicionImg);

        return $base . "/src/" . $ruta;
    }

    /*
     * Cuando en la BD solamente está guardado
     * el nombre del archivo
     */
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

    $nuevoNombre = uniqid("inicio_") . "." . $extension;
    $rutaDestino = rtrim($carpetaDestino, "/") . "/" . $nuevoNombre;

    if (move_uploaded_file($_FILES[$campo]["tmp_name"], $rutaDestino)) {
        return rtrim($rutaBDBase, "/") . "/" . $nuevoNombre;
    }

    return null;
}

/* GUARDAR CARRUSEL */
if (isset($_POST["guardar_hero"])) {
    $imagen = $_POST["imagen_actual"] ?? "";

    $nuevaImagen = subirImagen("imagen", __DIR__ . "/../../img/inicio/", "img/inicio/");
    if ($nuevaImagen) {
        $imagen = $nuevaImagen;
    }

    $stmt = $pdo->prepare("
        INSERT INTO inicio_hero (titulo, subtitulo, texto_boton, enlace_boton, imagen, orden, activo)
        VALUES (:titulo, :subtitulo, :texto_boton, :enlace_boton, :imagen, :orden, :activo)
    ");

    $stmt->execute([
        ":titulo" => $_POST["titulo"] ?? "",
        ":subtitulo" => $_POST["subtitulo"] ?? "",
        ":texto_boton" => $_POST["texto_boton"] ?? "",
        ":enlace_boton" => $_POST["enlace_boton"] ?? "",
        ":imagen" => $imagen,
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_inicio"] = "Slide agregado correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php");
    exit;
}

/* GUARDAR ACCESO */
if (isset($_POST["guardar_acceso"])) {
    $imagen = "";

    $nuevaImagen = subirImagen("imagen", __DIR__ . "/../../img/inicio/", "img/inicio/");
    if ($nuevaImagen) {
        $imagen = $nuevaImagen;
    }

    $stmt = $pdo->prepare("
        INSERT INTO inicio_accesos (titulo, descripcion, icono, imagen, enlace, orden, activo)
        VALUES (:titulo, :descripcion, :icono, :imagen, :enlace, :orden, :activo)
    ");

    $stmt->execute([
        ":titulo" => $_POST["titulo"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":icono" => $_POST["icono"] ?? "",
        ":imagen" => $imagen,
        ":enlace" => $_POST["enlace"] ?? "",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_inicio"] = "Acceso rápido agregado correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php");
    exit;
}

/* GUARDAR DESTACADO */
if (isset($_POST["guardar_destacado"])) {
    $imagen = "";

    $nuevaImagen = subirImagen("imagen", __DIR__ . "/../../img/inicio/", "img/inicio/");
    if ($nuevaImagen) {
        $imagen = $nuevaImagen;
    }

    $stmt = $pdo->prepare("
        INSERT INTO accesos_destacados (titulo, subtitulo, imagen, enlace, orden, activo)
        VALUES (:titulo, :subtitulo, :imagen, :enlace, :orden, :activo)
    ");

    $stmt->execute([
        ":titulo" => $_POST["titulo"] ?? "",
        ":subtitulo" => $_POST["subtitulo"] ?? "",
        ":imagen" => $imagen,
        ":enlace" => $_POST["enlace"] ?? "",
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_inicio"] = "Acceso destacado agregado correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php");
    exit;
}

/* GUARDAR NOTICIA */
if (isset($_POST["guardar_noticia"])) {
    $imagen = "";

    $nuevaImagen = subirImagen("imagen", __DIR__ . "/../../img/noticias/", "img/noticias/");
    if ($nuevaImagen) {
        $imagen = $nuevaImagen;
    }

    $stmt = $pdo->prepare("
        INSERT INTO noticias (titulo, resumen, contenido, imagen, categoria, color_tag, fecha, activo)
        VALUES (:titulo, :resumen, :contenido, :imagen, :categoria, :color_tag, :fecha, :activo)
    ");

    $stmt->execute([
        ":titulo" => $_POST["titulo"] ?? "",
        ":resumen" => $_POST["resumen"] ?? "",
        ":contenido" => $_POST["contenido"] ?? "",
        ":imagen" => $imagen,
        ":categoria" => $_POST["categoria"] ?? "",
        ":color_tag" => $_POST["color_tag"] ?? "primary",
        ":fecha" => $_POST["fecha"] ?? date("Y-m-d"),
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_inicio"] = "Noticia agregada correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php");
    exit;
}

/* GUARDAR SERVICIO */
if (isset($_POST["guardar_servicio"])) {
    $imagen = "";

    $nuevaImagen = subirImagen("imagen", __DIR__ . "/../../img/servicios/", "img/servicios/");
    if ($nuevaImagen) {
        $imagen = $nuevaImagen;
    }

    $stmt = $pdo->prepare("
        INSERT INTO servicios (titulo, descripcion, imagen, orden, activo)
        VALUES (:titulo, :descripcion, :imagen, :orden, :activo)
    ");

    $stmt->execute([
        ":titulo" => $_POST["titulo"] ?? "",
        ":descripcion" => $_POST["descripcion"] ?? "",
        ":imagen" => $imagen,
        ":orden" => $_POST["orden"] ?? 0,
        ":activo" => isset($_POST["activo"]) ? 1 : 0
    ]);

    $_SESSION["mensaje_inicio"] = "Servicio agregado correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php#servicios");
    exit;
}

/* GUARDAR CONTACTO */
if (isset($_POST["guardar_contacto"])) {
    $stmt = $pdo->prepare("
        UPDATE contacto SET
            nombre = :nombre,
            direccion = :direccion,
            telefono = :telefono,
            correo = :correo,
            mapa = :mapa
        WHERE id = 1
    ");

    $stmt->execute([
        ":nombre" => $_POST["nombre"] ?? "",
        ":direccion" => $_POST["direccion"] ?? "",
        ":telefono" => $_POST["telefono"] ?? "",
        ":correo" => $_POST["correo"] ?? "",
        ":mapa" => $_POST["mapa"] ?? ""
    ]);

    $_SESSION["mensaje_inicio"] = "Contacto actualizado correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php");
    exit;
}

/* GUARDAR REDES */
if (isset($_POST["guardar_redes"])) {
    foreach ($_POST["redes"] as $id => $datos) {
        $stmt = $pdo->prepare("
            UPDATE redes_sociales
            SET enlace = :enlace,
                activo = :activo
            WHERE id = :id
        ");

        $stmt->execute([
            ":enlace" => trim($datos["enlace"] ?? ""),
            ":activo" => isset($datos["activo"]) ? 1 : 0,
            ":id" => intval($id)
        ]);
    }

    $_SESSION["mensaje_inicio"] = "Redes sociales actualizadas correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php");
    exit;
}

/* GUARDAR INSTAGRAM */
if (isset($_POST["guardar_instagram"])) {
    $instagram_id = trim($_POST["instagram_id"] ?? "");
    $access_token = trim($_POST["access_token"] ?? "");
    $fecha_token = trim($_POST["fecha_token"] ?? date("Y-m-d"));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    $existe = $pdo->query("SELECT id FROM instagram_config WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    if ($existe) {
        $stmt = $pdo->prepare("
            UPDATE instagram_config SET
                instagram_id = :instagram_id,
                access_token = :access_token,
                fecha_token = :fecha_token,
                activo = :activo
            WHERE id = 1
        ");
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO instagram_config
            (id, instagram_id, access_token, fecha_token, activo)
            VALUES
            (1, :instagram_id, :access_token, :fecha_token, :activo)
        ");
    }

    $stmt->execute([
        ":instagram_id" => $instagram_id,
        ":access_token" => $access_token,
        ":fecha_token" => $fecha_token,
        ":activo" => $activo
    ]);

    $_SESSION["mensaje_inicio"] = "Configuración de Instagram actualizada correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php#instagram");
    exit;
}

/* GUARDAR FACEBOOK */
if (isset($_POST["guardar_facebook"])) {
    $page_id = trim($_POST["page_id"] ?? "");
    $access_token = trim($_POST["access_token"] ?? "");
    $fecha_token = trim($_POST["fecha_token"] ?? date("Y-m-d"));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    $existe = $pdo->query("SELECT id FROM facebook_config WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    if ($existe) {
        $stmt = $pdo->prepare("
            UPDATE facebook_config SET
                page_id = :page_id,
                access_token = :access_token,
                fecha_token = :fecha_token,
                activo = :activo
            WHERE id = 1
        ");
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO facebook_config
            (id, page_id, access_token, fecha_token, activo)
            VALUES
            (1, :page_id, :access_token, :fecha_token, :activo)
        ");
    }

    $stmt->execute([
        ":page_id" => $page_id,
        ":access_token" => $access_token,
        ":fecha_token" => $fecha_token,
        ":activo" => $activo
    ]);

    $_SESSION["mensaje_inicio"] = "Configuración de Facebook actualizada correctamente.";
    header("Location: " . BASE_URL . "/admin/inicio_adm.php#facebook");
    exit;
}

/* ELIMINAR */
$tablasPermitidas = [
    "hero" => "inicio_hero",
    "acceso" => "inicio_accesos",
    "destacado" => "accesos_destacados",
    "noticia" => "noticias",
    "servicio" => "servicios"
];

if (isset($_GET["eliminar"]) && isset($_GET["tipo"])) {
    $tipo = $_GET["tipo"];
    $id = intval($_GET["eliminar"]);

    if (isset($tablasPermitidas[$tipo])) {
        $stmt = $pdo->prepare("DELETE FROM {$tablasPermitidas[$tipo]} WHERE id = :id");
        $stmt->execute([":id" => $id]);

        $_SESSION["mensaje_inicio"] = "Registro eliminado correctamente.";
        header("Location: " . BASE_URL . "/admin/inicio_adm.php");
        exit;
    }
}

/* CONSULTAS */
$heroes = $pdo->query("SELECT * FROM inicio_hero ORDER BY orden ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$accesos = $pdo->query("SELECT * FROM inicio_accesos ORDER BY orden ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$destacados = $pdo->query("SELECT * FROM accesos_destacados ORDER BY orden ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$noticias = $pdo->query("SELECT * FROM noticias ORDER BY fecha DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$contacto = $pdo->query("SELECT * FROM contacto WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$servicios = $pdo->query("SELECT * FROM servicios ORDER BY orden ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$redes = $pdo->query("SELECT * FROM redes_sociales ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

$instagramConfig = $pdo->query("SELECT * FROM instagram_config WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);

if (!$instagramConfig) {
    $instagramConfig = [
        "instagram_id" => "17841444825972434",
        "access_token" => "",
        "fecha_token" => date("Y-m-d"),
        "activo" => 1
    ];
}

$facebookConfig = $pdo->query("SELECT * FROM facebook_config WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);

if (!$facebookConfig) {
    $facebookConfig = [
        "page_id" => "159239901174764",
        "access_token" => "",
        "fecha_token" => date("Y-m-d"),
        "activo" => 1
    ];
}

if (!$contacto) {
    $pdo->query("INSERT INTO contacto (id, nombre, direccion, telefono, correo, mapa) VALUES (1, 'Hospital de Curepto', '', '', '', '')");
    $contacto = $pdo->query("SELECT * FROM contacto WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Panel Administrador</title>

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
        <a href="<?= BASE_URL ?>/admin/inicio_adm.php" class="active">Inicio</a>
        <a href="<?= BASE_URL ?>/admin/quienessomos_adm.php">Quiénes somos</a>
        <a href="<?= BASE_URL ?>/admin/intranet_adm.php">Administrar Intranet</a>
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
    <div class="dashboard-card"><h3>Slides</h3><span><?= count($heroes); ?></span></div>
    <div class="dashboard-card"><h3>Accesos rápidos</h3><span><?= count($accesos); ?></span></div>
    <div class="dashboard-card"><h3>Destacados</h3><span><?= count($destacados); ?></span></div>
    <div class="dashboard-card"><h3>Noticias</h3><span><?= count($noticias); ?></span></div>
</section>

<section class="admin-card">
    <div class="section-title-container">
        <h2>Carrusel principal</h2>
        <p class="section-subtitle">Gestione las imágenes deslizantes que se muestran en la cabecera del portal público.</p>
    </div>
    
    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Título del Slide</label>
                <input type="text" name="titulo" placeholder="Ej: Ingrese su solicitud OIRS" required>
            </div>
            <div class="form-group">
                <label>Imagen del Banner</label>
                <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" required>
            </div>
        </div>

        <div class="form-group">
            <label>Subtítulo / Descripción corta</label>
            <textarea name="subtitulo" rows="2" placeholder="Escriba aquí la descripción complementaria..."></textarea>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Texto del botón</label>
                <input type="text" name="texto_boton" placeholder="Ej: Solicitar Aquí">
            </div>
            <div class="form-group">
                <label>Enlace de redirección</label>
                <input type="text" name="enlace_boton" placeholder="Ej: /oirs.php o https://...">
            </div>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="0">
            </div>
            <label class="check-label">
                <input type="checkbox" name="activo" checked> <span>Slide activo y visible</span>
            </label>
            <button type="submit" name="guardar_hero" class="btn-primary">Guardar Slide</button>
        </div>
    </form>

    <h3 class="subsection-title">Elementos subidos (Carrusel)</h3>
    <div class="admin-grid grid-hero">
        <?php foreach ($heroes as $h): ?>
            <div class="admin-item item-hero">
                <div class="img-container-hero">
                    <img src="<?= e(imagen_url($h["imagen"])); ?>">
                </div>
                <div class="item-content">
                    <h3><?= e($h["titulo"]); ?></h3>
                    <p><?= e($h["subtitulo"]); ?></p>
                    <div class="item-actions">
                        <a class="btn-danger-outline"
                           href="<?= BASE_URL ?>/admin/inicio_adm.php?tipo=hero&eliminar=<?= (int)$h["id"]; ?>"
                           onclick="return confirm('¿Eliminar slide?')">Eliminar</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card">
    <div class="section-title-container">
        <h2>Accesos rápidos</h2>
        <p class="section-subtitle">Accesos principales con iconos claros situados en el home central.</p>
    </div>
    
    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Título del Acceso</label>
                <input type="text" name="titulo" placeholder="Ej: Reserva de Horas">
            </div>
            <div class="form-group">
                <label>Icono Representativo</label>
                <input type="text" name="icono" placeholder="Ej: 📅">
            </div>
        </div>

        <div class="form-group">
            <label>Descripción corta del servicio</label>
            <textarea name="descripcion" rows="2" placeholder="Breve texto descriptivo..."></textarea>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Imagen opcional</label>
                <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="form-group">
                <label>Enlace destino</label>
                <input type="text" name="enlace" placeholder="Ej: /reserva.php">
            </div>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="0">
            </div>
            <label class="check-label">
                <input type="checkbox" name="activo" checked> <span>Acceso activo</span>
            </label>
            <button type="submit" name="guardar_acceso" class="btn-primary">Guardar Acceso</button>
        </div>
    </form>

    <h3 class="subsection-title">Elementos subidos (Accesos)</h3>
    <div class="admin-grid grid-compact">
        <?php foreach ($accesos as $a): ?>
            <div class="admin-item">
                <?php if (!empty($a["imagen"])): ?>
                    <div class="img-container-compact">
                        <img src="<?= e(imagen_url($a["imagen"])); ?>">
                    </div>
                <?php else: ?>
                    <div class="icon-preview"><?= e($a["icono"]); ?></div>
                <?php endif; ?>

                <div class="item-content">
                    <h3><?= e($a["titulo"]); ?></h3>
                    <p><?= e($a["descripcion"]); ?></p>
                    <div class="item-actions">
                        <a class="btn-danger-outline"
                           href="<?= BASE_URL ?>/admin/inicio_adm.php?tipo=acceso&eliminar=<?= (int)$a["id"]; ?>"
                           onclick="return confirm('¿Eliminar acceso?')">Eliminar</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card">
    <div class="section-title-container">
        <h2>Accesos destacados laterales</h2>
        <p class="section-subtitle">Banners secundarios para llamar la atención sobre servicios clave.</p>
    </div>
    
    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Subtítulo</label>
                <input type="text" name="subtitulo" placeholder="Ej: ACCEDE A TU">
            </div>
            <div class="form-group">
                <label>Título destacado</label>
                <input type="text" name="titulo" placeholder="Ej: PORTAL PACIENTE">
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Imagen del Banner</label>
                <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="form-group">
                <label>Enlace de Redirección</label>
                <input type="text" name="enlace" placeholder="Ej: /portal.php">
            </div>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="0">
            </div>
            <label class="check-label">
                <input type="checkbox" name="activo" checked> <span>Destacado activo</span>
            </label>
            <button type="submit" name="guardar_destacado" class="btn-primary">Guardar Destacado</button>
        </div>
    </form>

    <h3 class="subsection-title">Elementos subidos (Destacados)</h3>
    <div class="admin-grid grid-hero">
        <?php foreach ($destacados as $d): ?>
            <div class="admin-item destacado-preview-card">
                <?php if (!empty($d["imagen"])): ?>
                    <div class="img-container-hero">
                        <img src="<?= e(imagen_url($d["imagen"])); ?>">
                    </div>
                <?php endif; ?>

                <div class="item-content">
                    <span class="meta-tag"><?= e($d["subtitulo"]); ?></span>
                    <h3><?= e($d["titulo"]); ?></h3>
                    <div class="item-actions">
                        <a class="btn-danger-outline"
                           href="<?= BASE_URL ?>/admin/inicio_adm.php?tipo=destacado&eliminar=<?= (int)$d["id"]; ?>"
                           onclick="return confirm('¿Eliminar destacado?')">Eliminar</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card">
    <div class="section-title-container">
        <h2>Noticias y Novedades</h2>
        <p class="section-subtitle">Gestión del blog institucional y avisos de interés comunal.</p>
    </div>
    
    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Título de la noticia</label>
                <input type="text" name="titulo" required>
            </div>
            <div class="form-group">
                <label>Fecha de publicación</label>
                <input type="date" name="fecha" required>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Categoría</label>
                <input type="text" name="categoria" required>
            </div>
            <div class="form-group">
                <label>Color de etiqueta</label>
                <select name="color_tag">
                    <option value="primary">Magenta Institucional</option>
                    <option value="secondary">Rosado Secundario</option>
                    <option value="tertiary">Azul Marino Profundo</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Resumen</label>
            <textarea name="resumen" rows="2" required></textarea>
        </div>

        <div class="form-group">
            <label>Contenido completo</label>
            <textarea name="contenido" rows="5"></textarea>
        </div>

        <div class="form-group">
            <label>Fotografía de la noticia</label>
            <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" required>
        </div>

        <div class="form-footer-flex">
            <label class="check-label">
                <input type="checkbox" name="activo" checked> <span>Publicar inmediatamente</span>
            </label>
            <button type="submit" name="guardar_noticia" class="btn-primary">Publicar Noticia</button>
        </div>
    </form>

    <h3 class="subsection-title">Elementos subidos (Noticias)</h3>
    <div class="admin-grid grid-compact">
        <?php foreach ($noticias as $n): ?>
            <div class="admin-item">
                <div class="img-container-compact">
                    <img src="<?= e(imagen_url($n["imagen"])); ?>">
                </div>
                <div class="item-content">
                    <span class="meta-date"><?= e($n["fecha"]); ?></span>
                    <h3><?= e($n["titulo"]); ?></h3>
                    <p><?= e($n["resumen"]); ?></p>
                    <div class="item-actions">
                        <a class="btn-danger-outline"
                           href="<?= BASE_URL ?>/admin/inicio_adm.php?tipo=noticia&eliminar=<?= (int)$n["id"]; ?>"
                           onclick="return confirm('¿Eliminar noticia?')">Eliminar</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card" id="contacto">
    <div class="section-title-container">
        <h2>Información de Contacto y Pie de Página</h2>
        <p class="section-subtitle">Actualice los datos institucionales fijos que figuran al final de la web.</p>
    </div>
    
    <form method="POST" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Nombre de la institución</label>
                <input type="text" name="nombre" value="<?= e($contacto["nombre"]); ?>">
            </div>

            <div class="form-group">
                <label>Teléfono</label>
                <input type="text" name="telefono" value="<?= e($contacto["telefono"]); ?>">
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Correo electrónico</label>
                <input type="email" name="correo" value="<?= e($contacto["correo"]); ?>">
            </div>

            <div class="form-group">
                <label>Dirección</label>
                <input type="text" name="direccion" value="<?= e($contacto["direccion"]); ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Coordenadas del mapa</label>
            <textarea name="mapa" rows="2"><?= e($contacto["mapa"]); ?></textarea>
        </div>

        <div class="form-footer-flex" style="justify-content: flex-end;">
            <button type="submit" name="guardar_contacto" class="btn-primary">
                Actualizar Datos de Contacto
            </button>
        </div>
    </form>

    <hr style="margin:25px 0;">

    <h3>Redes Sociales</h3>

    <form method="POST" class="admin-form">
        <?php foreach ($redes as $red): ?>
            <div class="form-grid">
                <div class="form-group">
                    <label><?= e($red["nombre"]); ?></label>
                    <input type="text"
                           name="redes[<?= (int)$red["id"]; ?>][enlace]"
                           value="<?= e($red["enlace"]); ?>">
                </div>

                <div class="form-group" style="display:flex;align-items:end;">
                    <label class="check-label">
                        <input type="checkbox"
                               name="redes[<?= (int)$red["id"]; ?>][activo]"
                               <?= $red["activo"] ? "checked" : ""; ?>>
                        <span>Activo</span>
                    </label>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="form-footer-flex" style="justify-content: flex-end;">
            <button type="submit" name="guardar_redes" class="btn-primary">
                Guardar Redes Sociales
            </button>
        </div>
    </form>
</section>

<section class="admin-card" id="servicios">
    <div class="section-title-container">
        <h2>Servicios Destacados</h2>
        <p class="section-subtitle">Servicios visibles en la página principal.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Título del servicio</label>
                <input type="text" name="titulo" required>
            </div>

            <div class="form-group">
                <label>Imagen opcional</label>
                <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
            </div>
        </div>

        <div class="form-group">
            <label>Descripción</label>
            <textarea name="descripcion" rows="2" required></textarea>
        </div>

        <div class="form-footer-flex">
            <div class="form-group-small-input">
                <label>Orden</label>
                <input type="number" name="orden" value="0">
            </div>

            <label class="check-label">
                <input type="checkbox" name="activo" checked>
                <span>Servicio Activo</span>
            </label>

            <button type="submit" name="guardar_servicio" class="btn-primary">
                Guardar Servicio
            </button>
        </div>
    </form>

    <h3 class="subsection-title">Servicios registrados</h3>

    <div class="admin-grid grid-compact">
        <?php foreach ($servicios as $s): ?>
            <div class="admin-item">
                <?php if (!empty($s["imagen"])): ?>
                    <div class="img-container-compact">
                        <img src="<?= e(imagen_url($s["imagen"])); ?>">
                    </div>
                <?php endif; ?>

                <div class="item-content">
                    <h3><?= e($s["titulo"]); ?></h3>
                    <p><?= e($s["descripcion"]); ?></p>

                    <div class="item-actions">
                        <a class="btn-danger-outline"
                           href="<?= BASE_URL ?>/admin/inicio_adm.php?tipo=servicio&eliminar=<?= (int)$s["id"]; ?>"
                           onclick="return confirm('¿Eliminar servicio?')">
                            Eliminar
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-card" id="instagram">
    <div class="section-title-container">
        <h2>Configuración Instagram</h2>
        <p class="section-subtitle">
            Actualiza el Instagram ID y el token de acceso de Meta Graph API.
        </p>
    </div>

    <form method="POST" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Instagram ID</label>
                <input type="text"
                       name="instagram_id"
                       value="<?= e($instagramConfig["instagram_id"]); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Fecha de generación del token</label>
                <input type="date"
                       name="fecha_token"
                       value="<?= e($instagramConfig["fecha_token"]); ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Access Token</label>
            <textarea name="access_token" rows="4" required><?= e($instagramConfig["access_token"]); ?></textarea>
        </div>

        <label class="check-label">
            <input type="checkbox"
                   name="activo"
                   <?= $instagramConfig["activo"] == 1 ? "checked" : ""; ?>>
            <span>Integración activa</span>
        </label>

        <div class="form-footer-flex" style="justify-content: flex-end;">
            <button type="submit" name="guardar_instagram" class="btn-primary">
                Guardar configuración Instagram
            </button>
        </div>
    </form>
</section>

<section class="admin-card" id="facebook">
    <div class="section-title-container">
        <h2>Configuración Facebook</h2>
        <p class="section-subtitle">
            Actualiza el Page ID y el token de acceso de Facebook Graph API.
        </p>
    </div>

    <form method="POST" class="admin-form">
        <div class="form-grid">
            <div class="form-group">
                <label>Page ID</label>
                <input type="text"
                       name="page_id"
                       value="<?= e($facebookConfig["page_id"]); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Fecha de generación del token</label>
                <input type="date"
                       name="fecha_token"
                       value="<?= e($facebookConfig["fecha_token"]); ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Page Access Token</label>
            <textarea name="access_token" rows="4" required><?= e($facebookConfig["access_token"]); ?></textarea>
        </div>

        <label class="check-label">
            <input type="checkbox"
                   name="activo"
                   <?= $facebookConfig["activo"] == 1 ? "checked" : ""; ?>>
            <span>Integración activa</span>
        </label>

        <div class="form-footer-flex" style="justify-content: flex-end;">
            <button type="submit" name="guardar_facebook" class="btn-primary">
                Guardar configuración Facebook
            </button>
        </div>
    </form>
</section>

</main>
</body>
</html>