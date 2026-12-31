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

function redirectInicioAdm(string $msg, string $type = 'ok', string $hash = ''): void
{
    $_SESSION['adm_flash_msg'] = $msg;
    $_SESSION['adm_flash_type'] = $type;
    $dest = urlLocal('admin/inicio_adm.php') . ($hash !== '' ? '#' . ltrim($hash, '#') : '');
    header('Location: ' . $dest);
    exit;
}

function sanitizeSafeLink(string $raw): string
{
    $url = trim($raw);
    if ($url === '' || $url === '#') {
        return $url;
    }
    if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
        return '#';
    }
    return $url;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();

    if (isset($_POST['cerrar_sesion'])) {
        header('Location: ' . urlLocal('logout.php'));
        exit;
    }

    $accion = trim((string)($_POST['accion'] ?? ''));

    // 1) Carrusel principal (Hero) — Crear / Editar
    if ($accion === 'guardar_hero' || $accion === 'actualizar_hero' || isset($_POST['guardar_hero']) || isset($_POST['actualizar_hero'])) {
        $esAct = ($accion === 'actualizar_hero' || isset($_POST['actualizar_hero'])) && (int)($_POST['id'] ?? 0) > 0;
        $id = (int)($_POST['id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $subtitulo = trim((string)($_POST['subtitulo'] ?? ''));
        $textoBoton = trim((string)($_POST['texto_boton'] ?? ''));
        $enlaceBoton = sanitizeSafeLink((string)($_POST['enlace_boton'] ?? ''));
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($titulo === '') {
            redirectInicioAdm('El título del slide es obligatorio.', 'error', 'carrusel');
        }

        $uploadErr = null;
        $imagenNueva = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'hero', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectInicioAdm($uploadErr, 'error', 'carrusel');
        }

        if ($esAct) {
            $sel = $pdo->prepare('SELECT imagen FROM inicio_hero WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $actual = $sel->fetch();
            if (!$actual) {
                redirectInicioAdm('El slide seleccionado no existe.', 'error', 'carrusel');
            }
            $imagenFinal = (string)($actual['imagen'] ?? '');
            if ($imagenNueva !== null) {
                if ($imagenFinal !== '') {
                    safeDeleteLocalFile($imagenFinal, ['src/img']);
                }
                $imagenFinal = $imagenNueva;
            }
            $upd = $pdo->prepare('UPDATE inicio_hero SET titulo = ?, subtitulo = ?, texto_boton = ?, enlace_boton = ?, imagen = ?, orden = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $subtitulo, $textoBoton, $enlaceBoton, $imagenFinal, $orden, $activo, $id]);
            redirectInicioAdm('Slide actualizado correctamente.', 'ok', 'carrusel');
        } else {
            if ($imagenNueva === null) {
                redirectInicioAdm('Debes subir una imagen válida para el carrusel.', 'error', 'carrusel');
            }
            $ins = $pdo->prepare('INSERT INTO inicio_hero (titulo, subtitulo, texto_boton, enlace_boton, imagen, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$titulo, $subtitulo, $textoBoton, $enlaceBoton, $imagenNueva, $orden, $activo]);
            redirectInicioAdm('Slide guardado correctamente en el carrusel principal.', 'ok', 'carrusel');
        }
    }

    // 2) Accesos rápidos — Crear / Editar
    if ($accion === 'guardar_acceso' || $accion === 'actualizar_acceso' || isset($_POST['guardar_acceso']) || isset($_POST['actualizar_acceso'])) {
        $esAct = ($accion === 'actualizar_acceso' || isset($_POST['actualizar_acceso'])) && (int)($_POST['id'] ?? 0) > 0;
        $id = (int)($_POST['id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $icono = trim((string)($_POST['icono'] ?? ''));
        $enlace = sanitizeSafeLink((string)($_POST['enlace'] ?? '#')) ?: '#';
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($titulo === '') {
            redirectInicioAdm('El título del acceso rápido es obligatorio.', 'error', 'accesos');
        }

        $uploadErr = null;
        $imagenNueva = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'acceso', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectInicioAdm($uploadErr, 'error', 'accesos');
        }

        if ($esAct) {
            $sel = $pdo->prepare('SELECT imagen FROM inicio_accesos WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $actual = $sel->fetch();
            if (!$actual) {
                redirectInicioAdm('El acceso rápido seleccionado no existe.', 'error', 'accesos');
            }
            $imagenFinal = (string)($actual['imagen'] ?? '');
            if (isset($_POST['eliminar_imagen']) && $imagenFinal !== '') {
                safeDeleteLocalFile($imagenFinal, ['src/img']);
                $imagenFinal = '';
            }
            if ($imagenNueva !== null) {
                if ($imagenFinal !== '') {
                    safeDeleteLocalFile($imagenFinal, ['src/img']);
                }
                $imagenFinal = $imagenNueva;
            }
            $upd = $pdo->prepare('UPDATE inicio_accesos SET titulo = ?, descripcion = ?, icono = ?, imagen = ?, enlace = ?, orden = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $descripcion, $icono, $imagenFinal, $enlace, $orden, $activo, $id]);
            redirectInicioAdm('Acceso rápido actualizado correctamente.', 'ok', 'accesos');
        } else {
            $ins = $pdo->prepare('INSERT INTO inicio_accesos (titulo, descripcion, icono, imagen, enlace, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$titulo, $descripcion, $icono, $imagenNueva ?? '', $enlace, $orden, $activo]);
            redirectInicioAdm('Acceso rápido guardado correctamente.', 'ok', 'accesos');
        }
    }

    // 3) Accesos destacados laterales — Crear / Editar
    if ($accion === 'guardar_destacado' || $accion === 'actualizar_destacado' || isset($_POST['guardar_destacado']) || isset($_POST['actualizar_destacado'])) {
        $esAct = ($accion === 'actualizar_destacado' || isset($_POST['actualizar_destacado'])) && (int)($_POST['id'] ?? 0) > 0;
        $id = (int)($_POST['id'] ?? 0);
        $subtitulo = trim((string)($_POST['subtitulo'] ?? ''));
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $enlace = sanitizeSafeLink((string)($_POST['enlace'] ?? '#')) ?: '#';
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($titulo === '' && $subtitulo === '') {
            redirectInicioAdm('Ingresa al menos un título o subtítulo para el destacado.', 'error', 'destacados');
        }

        $uploadErr = null;
        $imagenNueva = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'destacado', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectInicioAdm($uploadErr, 'error', 'destacados');
        }

        if ($esAct) {
            $sel = $pdo->prepare('SELECT imagen FROM accesos_destacados WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $actual = $sel->fetch();
            if (!$actual) {
                redirectInicioAdm('El banner destacado seleccionado no existe.', 'error', 'destacados');
            }
            $imagenFinal = (string)($actual['imagen'] ?? '');
            if (isset($_POST['eliminar_imagen']) && $imagenFinal !== '') {
                safeDeleteLocalFile($imagenFinal, ['src/img']);
                $imagenFinal = '';
            }
            if ($imagenNueva !== null) {
                if ($imagenFinal !== '') {
                    safeDeleteLocalFile($imagenFinal, ['src/img']);
                }
                $imagenFinal = $imagenNueva;
            }
            $upd = $pdo->prepare('UPDATE accesos_destacados SET titulo = ?, subtitulo = ?, imagen = ?, enlace = ?, orden = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $subtitulo, $imagenFinal, $enlace, $orden, $activo, $id]);
            redirectInicioAdm('Banner destacado actualizado correctamente.', 'ok', 'destacados');
        } else {
            $ins = $pdo->prepare('INSERT INTO accesos_destacados (titulo, subtitulo, imagen, enlace, orden, activo) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$titulo, $subtitulo, $imagenNueva ?? '', $enlace, $orden, $activo]);
            redirectInicioAdm('Banner destacado guardado correctamente.', 'ok', 'destacados');
        }
    }

    // 4) Noticias y Novedades — Crear / Editar
    if ($accion === 'guardar_noticia' || $accion === 'actualizar_noticia' || isset($_POST['guardar_noticia']) || isset($_POST['actualizar_noticia'])) {
        $esAct = ($accion === 'actualizar_noticia' || isset($_POST['actualizar_noticia'])) && (int)($_POST['id'] ?? 0) > 0;
        $id = (int)($_POST['id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $fecha = trim((string)($_POST['fecha'] ?? ''));
        $categoria = trim((string)($_POST['categoria'] ?? 'Institucional')) ?: 'Institucional';
        $colorTag = trim((string)($_POST['color_tag'] ?? 'primary'));
        if (!in_array($colorTag, ['primary', 'secondary', 'tertiary', 'default'], true)) {
            $colorTag = 'primary';
        }
        $resumen = trim((string)($_POST['resumen'] ?? ''));
        $contenido = trim((string)($_POST['contenido'] ?? ''));
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($titulo === '' || $resumen === '') {
            redirectInicioAdm('El título y resumen de la noticia son obligatorios.', 'error', 'noticias');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = date('Y-m-d');
        }

        $uploadErr = null;
        $imagenNueva = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'noticia', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectInicioAdm($uploadErr, 'error', 'noticias');
        }

        if ($esAct) {
            $sel = $pdo->prepare('SELECT imagen FROM noticias WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $actual = $sel->fetch();
            if (!$actual) {
                redirectInicioAdm('La noticia seleccionada no existe.', 'error', 'noticias');
            }
            $imagenFinal = (string)($actual['imagen'] ?? '');
            if ($imagenNueva !== null) {
                if ($imagenFinal !== '') {
                    safeDeleteLocalFile($imagenFinal, ['src/img']);
                }
                $imagenFinal = $imagenNueva;
            }
            $upd = $pdo->prepare('UPDATE noticias SET titulo = ?, resumen = ?, contenido = ?, imagen = ?, categoria = ?, color_tag = ?, fecha = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $resumen, $contenido, $imagenFinal, $categoria, $colorTag, $fecha, $activo, $id]);
            redirectInicioAdm('Noticia actualizada correctamente.', 'ok', 'noticias');
        } else {
            if ($imagenNueva === null) {
                redirectInicioAdm('Debes adjuntar una fotografía válida para la noticia.', 'error', 'noticias');
            }
            $ins = $pdo->prepare('INSERT INTO noticias (titulo, resumen, contenido, imagen, categoria, color_tag, fecha, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$titulo, $resumen, $contenido, $imagenNueva, $categoria, $colorTag, $fecha, $activo]);
            redirectInicioAdm('Noticia publicada correctamente.', 'ok', 'noticias');
        }
    }

    // 5) Información de Contacto
    if ($accion === 'guardar_contacto' || isset($_POST['guardar_contacto'])) {
        $nombre = trim((string)($_POST['nombre'] ?? 'Hospital de Curepto')) ?: 'Hospital de Curepto';
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $correo = trim((string)($_POST['correo'] ?? ''));
        $direccion = trim((string)($_POST['direccion'] ?? ''));
        $mapa = trim((string)($_POST['mapa'] ?? ''));

        $existingId = $pdo->query('SELECT id FROM contacto ORDER BY id ASC LIMIT 1')->fetchColumn();
        if ($existingId) {
            $upd = $pdo->prepare('UPDATE contacto SET nombre = ?, direccion = ?, telefono = ?, correo = ?, mapa = ? WHERE id = ?');
            $upd->execute([$nombre, $direccion, $telefono, $correo, $mapa, (int)$existingId]);
        } else {
            $ins = $pdo->prepare('INSERT INTO contacto (nombre, direccion, telefono, correo, mapa) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$nombre, $direccion, $telefono, $correo, $mapa]);
        }
        redirectInicioAdm('Datos de contacto actualizados correctamente.', 'ok', 'contacto');
    }

    // 6) Redes sociales
    if ($accion === 'guardar_redes' || isset($_POST['guardar_redes'])) {
        $redesPost = $_POST['redes'] ?? [];
        if (is_array($redesPost)) {
            $upd = $pdo->prepare('UPDATE redes_sociales SET enlace = ?, activo = ? WHERE id = ?');
            foreach ($redesPost as $redId => $datos) {
                $idInt = (int)$redId;
                if ($idInt <= 0 || !is_array($datos)) {
                    continue;
                }
                $enlace = sanitizeSafeLink((string)($datos['enlace'] ?? ''));
                $activo = isset($datos['activo']) ? 1 : 0;
                $upd->execute([$enlace, $activo, $idInt]);
            }
        }
        redirectInicioAdm('Enlaces de redes sociales actualizados correctamente.', 'ok', 'contacto');
    }

    // 7) Servicios Destacados — Crear / Editar
    if ($accion === 'guardar_servicio' || $accion === 'actualizar_servicio' || isset($_POST['guardar_servicio']) || isset($_POST['actualizar_servicio'])) {
        $esAct = ($accion === 'actualizar_servicio' || isset($_POST['actualizar_servicio'])) && (int)($_POST['id'] ?? 0) > 0;
        $id = (int)($_POST['id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($titulo === '' || $descripcion === '') {
            redirectInicioAdm('El título y descripción del servicio son obligatorios.', 'error', 'servicios');
        }

        $uploadErr = null;
        $imagenNueva = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'servicio', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectInicioAdm($uploadErr, 'error', 'servicios');
        }

        if ($esAct) {
            $sel = $pdo->prepare('SELECT imagen FROM servicios WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $actual = $sel->fetch();
            if (!$actual) {
                redirectInicioAdm('El servicio seleccionado no existe.', 'error', 'servicios');
            }
            $imagenFinal = (string)($actual['imagen'] ?? '');
            if (isset($_POST['eliminar_imagen']) && $imagenFinal !== '') {
                safeDeleteLocalFile($imagenFinal, ['src/img']);
                $imagenFinal = '';
            }
            if ($imagenNueva !== null) {
                if ($imagenFinal !== '') {
                    safeDeleteLocalFile($imagenFinal, ['src/img']);
                }
                $imagenFinal = $imagenNueva;
            }
            $upd = $pdo->prepare('UPDATE servicios SET titulo = ?, descripcion = ?, imagen = ?, orden = ?, activo = ? WHERE id = ?');
            $upd->execute([$titulo, $descripcion, $imagenFinal, $orden, $activo, $id]);
            redirectInicioAdm('Servicio actualizado correctamente.', 'ok', 'servicios');
        } else {
            $ins = $pdo->prepare('INSERT INTO servicios (titulo, descripcion, imagen, orden, activo) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$titulo, $descripcion, $imagenNueva ?? '', $orden, $activo]);
            redirectInicioAdm('Servicio destacado guardado correctamente.', 'ok', 'servicios');
        }
    }

    // 8) Configuración Instagram
    if ($accion === 'guardar_instagram' || isset($_POST['guardar_instagram'])) {
        $instagramId = trim((string)($_POST['instagram_id'] ?? ''));
        $accessToken = trim((string)($_POST['access_token'] ?? ''));
        $fechaToken = trim((string)($_POST['fecha_token'] ?? ''));
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($instagramId === '' || !preg_match('/^\d{5,30}$/', $instagramId)) {
            redirectInicioAdm('El Instagram ID debe contener solo números (5 a 30 dígitos).', 'error', 'instagram');
        }
        if ($fechaToken !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaToken)) {
            $fechaToken = '';
        }

        $existing = $pdo->query('SELECT id, access_token FROM instagram_config ORDER BY id ASC LIMIT 1')->fetch();
        if ($existing) {
            $tokenFinal = $accessToken !== '' ? $accessToken : (string)($existing['access_token'] ?? '');
            if ($tokenFinal === '') {
                redirectInicioAdm('Debes ingresar el Access Token de Instagram.', 'error', 'instagram');
            }
            $upd = $pdo->prepare('UPDATE instagram_config SET instagram_id = ?, access_token = ?, fecha_token = ?, activo = ? WHERE id = ?');
            $upd->execute([$instagramId, $tokenFinal, $fechaToken !== '' ? $fechaToken : null, $activo, (int)$existing['id']]);
        } else {
            if ($accessToken === '') {
                redirectInicioAdm('Debes ingresar el Access Token de Instagram.', 'error', 'instagram');
            }
            $ins = $pdo->prepare('INSERT INTO instagram_config (instagram_id, access_token, fecha_token, activo) VALUES (?, ?, ?, ?)');
            $ins->execute([$instagramId, $accessToken, $fechaToken !== '' ? $fechaToken : null, $activo]);
        }
        redirectInicioAdm('Configuración de Instagram guardada correctamente.', 'ok', 'instagram');
    }

    // 9) Configuración Facebook
    if ($accion === 'guardar_facebook' || isset($_POST['guardar_facebook'])) {
        $pageId = trim((string)($_POST['page_id'] ?? ''));
        $accessToken = trim((string)($_POST['access_token'] ?? ''));
        $fechaToken = trim((string)($_POST['fecha_token'] ?? ''));
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($pageId === '' || !preg_match('/^\d{5,30}$/', $pageId)) {
            redirectInicioAdm('El Page ID de Facebook debe contener solo números (5 a 30 dígitos).', 'error', 'facebook');
        }
        if ($fechaToken !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaToken)) {
            $fechaToken = '';
        }

        $existing = $pdo->query('SELECT id, access_token FROM facebook_config ORDER BY id ASC LIMIT 1')->fetch();
        if ($existing) {
            $tokenFinal = $accessToken !== '' ? $accessToken : (string)($existing['access_token'] ?? '');
            if ($tokenFinal === '') {
                redirectInicioAdm('Debes ingresar el Page Access Token de Facebook.', 'error', 'facebook');
            }
            $upd = $pdo->prepare('UPDATE facebook_config SET page_id = ?, access_token = ?, fecha_token = ?, activo = ? WHERE id = ?');
            $upd->execute([$pageId, $tokenFinal, $fechaToken !== '' ? $fechaToken : null, $activo, (int)$existing['id']]);
        } else {
            if ($accessToken === '') {
                redirectInicioAdm('Debes ingresar el Page Access Token de Facebook.', 'error', 'facebook');
            }
            $ins = $pdo->prepare('INSERT INTO facebook_config (page_id, access_token, fecha_token, activo) VALUES (?, ?, ?, ?)');
            $ins->execute([$pageId, $accessToken, $fechaToken !== '' ? $fechaToken : null, $activo]);
        }
        redirectInicioAdm('Configuración de Facebook guardada correctamente.', 'ok', 'facebook');
    }
}

// Eliminaciones protegidas por CSRF
if (isset($_GET['eliminar'], $_GET['tipo'])) {
    requireCsrfQuery();
    $tipo = trim((string)$_GET['tipo']);
    $id = (int)$_GET['eliminar'];

    $map = [
        'hero'      => ['tabla' => 'inicio_hero',        'msg' => 'Slide eliminado del carrusel.',     'hash' => 'carrusel'],
        'acceso'    => ['tabla' => 'inicio_accesos',     'msg' => 'Acceso rápido eliminado.',          'hash' => 'accesos'],
        'destacado' => ['tabla' => 'accesos_destacados', 'msg' => 'Banner destacado eliminado.',       'hash' => 'destacados'],
        'noticia'   => ['tabla' => 'noticias',           'msg' => 'Noticia eliminada correctamente.',  'hash' => 'noticias'],
        'servicio'  => ['tabla' => 'servicios',          'msg' => 'Servicio eliminado correctamente.', 'hash' => 'servicios'],
    ];

    if ($id > 0 && isset($map[$tipo])) {
        $tabla = $map[$tipo]['tabla'];
        $sel = $pdo->prepare("SELECT imagen FROM {$tabla} WHERE id = ? LIMIT 1");
        $sel->execute([$id]);
        $row = $sel->fetch();
        if ($row) {
            $del = $pdo->prepare("DELETE FROM {$tabla} WHERE id = ?");
            $del->execute([$id]);
            if (!empty($row['imagen'])) {
                safeDeleteLocalFile((string)$row['imagen'], ['src/img']);
            }
            redirectInicioAdm($map[$tipo]['msg'], 'ok', $map[$tipo]['hash']);
        }
    }
}

// Carga de elemento en modo edición
$heroEditar = null;
$accesoEditar = null;
$destacadoEditar = null;
$noticiaEditar = null;
$servicioEditar = null;

if (isset($_GET['editar'], $_GET['tipo'])) {
    $editId = (int)$_GET['editar'];
    $editTipo = trim((string)$_GET['tipo']);
    if ($editId > 0) {
        if ($editTipo === 'hero') {
            $st = $pdo->prepare('SELECT * FROM inicio_hero WHERE id = ? LIMIT 1');
            $st->execute([$editId]);
            $heroEditar = $st->fetch() ?: null;
        } elseif ($editTipo === 'acceso') {
            $st = $pdo->prepare('SELECT * FROM inicio_accesos WHERE id = ? LIMIT 1');
            $st->execute([$editId]);
            $accesoEditar = $st->fetch() ?: null;
        } elseif ($editTipo === 'destacado') {
            $st = $pdo->prepare('SELECT * FROM accesos_destacados WHERE id = ? LIMIT 1');
            $st->execute([$editId]);
            $destacadoEditar = $st->fetch() ?: null;
        } elseif ($editTipo === 'noticia') {
            $st = $pdo->prepare("SELECT id, titulo, resumen, contenido, imagen, categoria, color_tag, DATE_FORMAT(fecha, '%Y-%m-%d') AS fecha, activo FROM noticias WHERE id = ? LIMIT 1");
            $st->execute([$editId]);
            $noticiaEditar = $st->fetch() ?: null;
        } elseif ($editTipo === 'servicio') {
            $st = $pdo->prepare('SELECT * FROM servicios WHERE id = ? LIMIT 1');
            $st->execute([$editId]);
            $servicioEditar = $st->fetch() ?: null;
        }
    }
}

// Carga de datos para la vista
$heroes = $pdo->query('SELECT * FROM inicio_hero ORDER BY orden ASC, id DESC')->fetchAll();
$accesos = $pdo->query('SELECT * FROM inicio_accesos ORDER BY orden ASC, id DESC')->fetchAll();
$destacados = $pdo->query('SELECT * FROM accesos_destacados ORDER BY orden ASC, id DESC')->fetchAll();
$noticias = $pdo->query("SELECT id, titulo, resumen, contenido, imagen, categoria, color_tag, DATE_FORMAT(fecha, '%Y-%m-%d') AS fecha, activo FROM noticias ORDER BY fecha DESC, id DESC")->fetchAll();
$servicios = $pdo->query('SELECT * FROM servicios ORDER BY orden ASC, id DESC')->fetchAll();
$redes = $pdo->query('SELECT * FROM redes_sociales ORDER BY id ASC')->fetchAll();

$contacto = $pdo->query('SELECT * FROM contacto ORDER BY id ASC LIMIT 1')->fetch() ?: [
    'nombre' => 'Hospital de Curepto',
    'telefono' => '',
    'correo' => '',
    'direccion' => '',
    'mapa' => '',
];

$instagramConfig = $pdo->query('SELECT * FROM instagram_config ORDER BY id ASC LIMIT 1')->fetch() ?: [
    'instagram_id' => '',
    'access_token' => '',
    'fecha_token' => '',
    'activo' => 0,
];

$facebookConfig = $pdo->query('SELECT * FROM facebook_config ORDER BY id ASC LIMIT 1')->fetch() ?: [
    'page_id' => '',
    'access_token' => '',
    'fecha_token' => '',
    'activo' => 0,
];

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Panel Administrador | Hospital de Curepto</title>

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
            <a href="<?= e(urlLocal('admin/index_adm.php')) ?>">Usuarios</a>
            <a href="<?= e(urlLocal('admin/galeria_adm.php')) ?>">Galería</a>
            <a href="<?= e(urlLocal('admin/inicio_adm.php')) ?>" class="active">Inicio</a>
            <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>">Quiénes somos</a>
            <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>">Administrar Intranet</a>
            <a href="<?= e(urlLocal('admin/campus_adm.php')) ?>">Campus Virtual</a>
            <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>" class="admin-mobile-logout">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" name="cerrar_sesion" value="1" class="logout-btn">Cerrar sesión</button>
            </form>
        </nav>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>" class="admin-logout-form">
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

    <section class="admin-hero" aria-label="Encabezado de gestión del portal público">
        <div>
            <span class="admin-hero-kicker">Panel Administrativo · Hospital de Curepto</span>
            <h1>Portada y Contenidos de Inicio</h1>
            <p>Gestiona el carrusel principal, accesos ciudadanos, noticias, servicios destacados, datos de contacto y redes sociales.</p>
        </div>

        <div class="admin-hero-actions">
            <a href="#noticias" class="hero-action-primary">
                <span>Publicar noticia</span>
            </a>
            <a href="#contacto" class="hero-action-secondary">
                <span>Datos de contacto</span>
            </a>
        </div>
    </section>

    <section class="admin-kpis" aria-label="Resumen de bloques de inicio">
        <div class="admin-kpi-card">
            <span class="admin-kpi-icon pink" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="14" rx="2"></rect>
                    <line x1="8" y1="21" x2="16" y2="21"></line>
                    <line x1="12" y1="18" x2="12" y2="21"></line>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Slides en carrusel</span>
                <strong><?= count($heroes) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon teal" aria-hidden="true">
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
            <span class="admin-kpi-icon navy" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Destacados laterales</span>
                <strong><?= count($destacados) ?></strong>
            </div>
        </div>

        <div class="admin-kpi-card">
            <span class="admin-kpi-icon blue" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                    <path d="M18 14h-8"></path>
                    <path d="M15 18h-5"></path>
                    <path d="M10 6h8v4h-8V6Z"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Noticias publicadas</span>
                <strong><?= count($noticias) ?></strong>
            </div>
        </div>
    </section>

    <?php if ($mensaje !== ''): ?>
        <div class="admin-alert<?= $tipoMensaje === 'error' ? ' is-error' : '' ?>" role="status" aria-live="polite">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span><?= e($mensaje) ?></span>
        </div>
    <?php endif; ?>

    <nav class="admin-jump-bar" aria-label="Accesos a secciones de inicio">
        <span class="admin-jump-label">Secciones:</span>
        <a href="#carrusel" class="admin-jump-link">Carrusel</a>
        <a href="#accesos" class="admin-jump-link">Accesos rápidos</a>
        <a href="#destacados" class="admin-jump-link">Destacados</a>
        <a href="#noticias" class="admin-jump-link">Noticias</a>
        <a href="#contacto" class="admin-jump-link">Contacto y redes</a>
        <a href="#servicios" class="admin-jump-link">Servicios</a>
        <a href="#instagram" class="admin-jump-link">Instagram</a>
        <a href="#facebook" class="admin-jump-link">Facebook</a>
    </nav>

    <!-- =========================================================
         1. CARRUSEL PRINCIPAL (SLIDES)
    ========================================================= -->
    <section class="admin-panel-card" id="carrusel">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="4" width="20" height="14" rx="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="18" x2="12" y2="21"></line>
                    </svg>
                </span>
                <div>
                    <h2><?= $heroEditar ? 'Editar slide del carrusel' : 'Carrusel principal' ?></h2>
                    <p><?= $heroEditar ? 'Modifica el título, botón, enlace o reemplaza la imagen del slide seleccionado.' : 'Gestione las imágenes deslizantes que se muestran en la cabecera del portal público.' ?></p>
                </div>
            </div>
            <?php if ($heroEditar): ?>
                <a href="<?= e(urlLocal('admin/inicio_adm.php#carrusel')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="<?= $heroEditar ? 'actualizar_hero' : 'guardar_hero' ?>">
            <?php if ($heroEditar): ?>
                <input type="hidden" name="id" value="<?= (int)$heroEditar['id'] ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="hero-titulo">Título del slide</label>
                    <input id="hero-titulo" type="text" name="titulo" value="<?= e($heroEditar ? (string)($heroEditar['titulo'] ?? '') : '') ?>" placeholder="Ej: Ingrese su solicitud OIRS" required>
                </div>

                <div class="user-field">
                    <label for="hero-imagen"><?= $heroEditar ? 'Reemplazar imagen del banner (opcional)' : 'Imagen del banner' ?></label>
                    <?php if ($heroEditar && !empty($heroEditar['imagen'])): ?>
                        <div class="current-thumb-box">
                            <img src="<?= e(imagenUrl((string)$heroEditar['imagen'])) ?>" alt="Banner actual">
                            <span class="field-hint">Dejar vacío para mantener la imagen actual</span>
                        </div>
                    <?php endif; ?>
                    <input id="hero-imagen" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" <?= $heroEditar ? '' : 'required' ?>>
                </div>

                <div class="user-field span-2">
                    <label for="hero-subtitulo">Subtítulo / Descripción corta</label>
                    <textarea id="hero-subtitulo" name="subtitulo" rows="2" placeholder="Escriba aquí la descripción complementaria..."><?= e($heroEditar ? (string)($heroEditar['subtitulo'] ?? '') : '') ?></textarea>
                </div>

                <div class="user-field">
                    <label for="hero-texto-boton">Texto del botón</label>
                    <input id="hero-texto-boton" type="text" name="texto_boton" value="<?= e($heroEditar ? (string)($heroEditar['texto_boton'] ?? '') : '') ?>" placeholder="Ej: Solicitar Aquí">
                </div>

                <div class="user-field">
                    <label for="hero-enlace-boton">Enlace de redirección</label>
                    <input id="hero-enlace-boton" type="text" name="enlace_boton" value="<?= e($heroEditar ? (string)($heroEditar['enlace_boton'] ?? '') : '') ?>" placeholder="Ej: /oirs.php o https://...">
                </div>
            </div>

            <div class="form-actions-bar">
                <div class="form-actions-left">
                    <div class="inline-field-group">
                        <label for="hero-orden">Orden</label>
                        <input id="hero-orden" type="number" name="orden" value="<?= $heroEditar ? (int)($heroEditar['orden'] ?? 0) : 0 ?>">
                    </div>
                    <label class="user-check-toggle" for="hero-activo">
                        <input id="hero-activo" type="checkbox" name="activo" <?= (!$heroEditar || (int)($heroEditar['activo'] ?? 0) === 1) ? 'checked' : '' ?>>
                        <span>Slide activo y visible</span>
                    </label>
                </div>

                <div class="form-actions-buttons">
                    <?php if ($heroEditar): ?>
                        <a href="<?= e(urlLocal('admin/inicio_adm.php#carrusel')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" name="actualizar_hero" value="1" class="adm-btn-primary">Guardar cambios</button>
                    <?php else: ?>
                        <button type="submit" name="guardar_hero" value="1" class="adm-btn-primary">Guardar slide</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Slides publicados</h3>
            <span><?= count($heroes) ?> elementos</span>
        </div>

        <div class="adm-items-grid cols-2">
            <?php foreach ($heroes as $h):
                $heroActivo = (int)($h['activo'] ?? 0) === 1;
            ?>
                <article class="adm-item-card <?= ($heroEditar && (int)$heroEditar['id'] === (int)$h['id']) ? 'is-editing' : '' ?>">
                    <div class="adm-item-media is-hero">
                        <img src="<?= e(imagenUrl((string)($h['imagen'] ?? ''))) ?>" alt="<?= e((string)($h['titulo'] ?? '')) ?>">
                    </div>
                    <div class="adm-item-body">
                        <div class="adm-item-meta">
                            <span class="<?= $heroActivo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $heroActivo ? 'Activo' : 'Oculto' ?></span>
                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <span>Orden <?= (int)($h['orden'] ?? 0) ?></span>
                        </div>
                        <h3><?= e((string)($h['titulo'] ?? '')) ?></h3>
                        <?php if (!empty($h['subtitulo'])): ?>
                            <p><?= e((string)$h['subtitulo']) ?></p>
                        <?php endif; ?>
                        <div class="adm-item-actions">
                            <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=hero&editar=' . (int)$h['id'] . '#carrusel')) ?>">Editar</a>
                            <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=hero&eliminar=' . (int)$h['id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar este slide del carrusel?');">Eliminar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =========================================================
         2. ACCESOS RÁPIDOS
    ========================================================= -->
    <section class="admin-panel-card" id="accesos">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon navy" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                </span>
                <div>
                    <h2><?= $accesoEditar ? 'Editar acceso rápido' : 'Accesos rápidos' ?></h2>
                    <p><?= $accesoEditar ? 'Actualiza el título, ícono, enlace o imagen del acceso seleccionado.' : 'Accesos principales situados en la portada central del sitio público.' ?></p>
                </div>
            </div>
            <?php if ($accesoEditar): ?>
                <a href="<?= e(urlLocal('admin/inicio_adm.php#accesos')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="<?= $accesoEditar ? 'actualizar_acceso' : 'guardar_acceso' ?>">
            <?php if ($accesoEditar): ?>
                <input type="hidden" name="id" value="<?= (int)$accesoEditar['id'] ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="acc-titulo">Título del acceso</label>
                    <input id="acc-titulo" type="text" name="titulo" value="<?= e($accesoEditar ? (string)($accesoEditar['titulo'] ?? '') : '') ?>" placeholder="Ej: Reserva de Horas" required>
                </div>

                <div class="user-field">
                    <label for="acc-icono">Ícono representativo</label>
                    <input id="acc-icono" type="text" name="icono" value="<?= e($accesoEditar ? (string)($accesoEditar['icono'] ?? '') : '') ?>" placeholder="Ej: 📅">
                </div>

                <div class="user-field span-2">
                    <label for="acc-desc">Descripción corta del servicio</label>
                    <textarea id="acc-desc" name="descripcion" rows="2" placeholder="Breve texto descriptivo..."><?= e($accesoEditar ? (string)($accesoEditar['descripcion'] ?? '') : '') ?></textarea>
                </div>

                <div class="user-field">
                    <label for="acc-img">Imagen opcional</label>
                    <?php if ($accesoEditar && !empty($accesoEditar['imagen'])): ?>
                        <div class="current-thumb-box">
                            <img src="<?= e(imagenUrl((string)$accesoEditar['imagen'])) ?>" alt="Imagen actual">
                            <label class="user-check-toggle">
                                <input type="checkbox" name="eliminar_imagen">
                                <span>Eliminar imagen actual</span>
                            </label>
                        </div>
                    <?php endif; ?>
                    <input id="acc-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="user-field">
                    <label for="acc-enlace">Enlace destino</label>
                    <input id="acc-enlace" type="text" name="enlace" value="<?= e($accesoEditar ? (string)($accesoEditar['enlace'] ?? '') : '') ?>" placeholder="Ej: /reserva.php">
                </div>
            </div>

            <div class="form-actions-bar">
                <div class="form-actions-left">
                    <div class="inline-field-group">
                        <label for="acc-orden">Orden</label>
                        <input id="acc-orden" type="number" name="orden" value="<?= $accesoEditar ? (int)($accesoEditar['orden'] ?? 0) : 0 ?>">
                    </div>
                    <label class="user-check-toggle" for="acc-activo">
                        <input id="acc-activo" type="checkbox" name="activo" <?= (!$accesoEditar || (int)($accesoEditar['activo'] ?? 0) === 1) ? 'checked' : '' ?>>
                        <span>Acceso activo</span>
                    </label>
                </div>

                <div class="form-actions-buttons">
                    <?php if ($accesoEditar): ?>
                        <a href="<?= e(urlLocal('admin/inicio_adm.php#accesos')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" name="actualizar_acceso" value="1" class="adm-btn-primary">Guardar cambios</button>
                    <?php else: ?>
                        <button type="submit" name="guardar_acceso" value="1" class="adm-btn-primary">Guardar acceso</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Accesos publicados</h3>
            <span><?= count($accesos) ?> elementos</span>
        </div>

        <div class="adm-items-grid">
            <?php foreach ($accesos as $a):
                $accActivo = (int)($a['activo'] ?? 0) === 1;
            ?>
                <article class="adm-item-card <?= ($accesoEditar && (int)$accesoEditar['id'] === (int)$a['id']) ? 'is-editing' : '' ?>">
                    <?php if (!empty($a['imagen'])): ?>
                        <div class="adm-item-media">
                            <img src="<?= e(imagenUrl((string)$a['imagen'])) ?>" alt="<?= e((string)($a['titulo'] ?? '')) ?>">
                        </div>
                    <?php else: ?>
                        <div class="adm-item-icon-band">
                            <span class="adm-doc-emblem"><?= e((string)($a['icono'] ?: '•')) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="adm-item-body">
                        <div class="adm-item-meta">
                            <span class="<?= $accActivo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $accActivo ? 'Activo' : 'Oculto' ?></span>
                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <span>Orden <?= (int)($a['orden'] ?? 0) ?></span>
                        </div>
                        <h3><?= e((string)($a['titulo'] ?? '')) ?></h3>
                        <?php if (!empty($a['descripcion'])): ?>
                            <p><?= e((string)$a['descripcion']) ?></p>
                        <?php endif; ?>
                        <div class="adm-item-actions">
                            <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=acceso&editar=' . (int)$a['id'] . '#accesos')) ?>">Editar</a>
                            <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=acceso&eliminar=' . (int)$a['id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar este acceso rápido?');">Eliminar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =========================================================
         3. ACCESOS DESTACADOS LATERALES
    ========================================================= -->
    <section class="admin-panel-card" id="destacados">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                </span>
                <div>
                    <h2><?= $destacadoEditar ? 'Editar acceso destacado lateral' : 'Accesos destacados laterales' ?></h2>
                    <p><?= $destacadoEditar ? 'Edita el texto, enlace, orden o banner del acceso lateral seleccionado.' : 'Banners secundarios para resaltar servicios clave en la columna lateral del inicio.' ?></p>
                </div>
            </div>
            <?php if ($destacadoEditar): ?>
                <a href="<?= e(urlLocal('admin/inicio_adm.php#destacados')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="<?= $destacadoEditar ? 'actualizar_destacado' : 'guardar_destacado' ?>">
            <?php if ($destacadoEditar): ?>
                <input type="hidden" name="id" value="<?= (int)$destacadoEditar['id'] ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="dest-sub">Subtítulo</label>
                    <input id="dest-sub" type="text" name="subtitulo" value="<?= e($destacadoEditar ? (string)($destacadoEditar['subtitulo'] ?? '') : '') ?>" placeholder="Ej: Accede a tu">
                </div>

                <div class="user-field">
                    <label for="dest-tit">Título destacado</label>
                    <input id="dest-tit" type="text" name="titulo" value="<?= e($destacadoEditar ? (string)($destacadoEditar['titulo'] ?? '') : '') ?>" placeholder="Ej: Portal Paciente">
                </div>

                <div class="user-field">
                    <label for="dest-img"><?= $destacadoEditar ? 'Reemplazar imagen del banner (opcional)' : 'Imagen del banner' ?></label>
                    <?php if ($destacadoEditar && !empty($destacadoEditar['imagen'])): ?>
                        <div class="current-thumb-box">
                            <img src="<?= e(imagenUrl((string)$destacadoEditar['imagen'])) ?>" alt="Banner destacado actual">
                            <label class="user-check-toggle">
                                <input type="checkbox" name="eliminar_imagen">
                                <span>Eliminar imagen actual</span>
                            </label>
                        </div>
                    <?php endif; ?>
                    <input id="dest-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="user-field">
                    <label for="dest-enlace">Enlace de redirección</label>
                    <input id="dest-enlace" type="text" name="enlace" value="<?= e($destacadoEditar ? (string)($destacadoEditar['enlace'] ?? '') : '') ?>" placeholder="Ej: /portal.php">
                </div>
            </div>

            <div class="form-actions-bar">
                <div class="form-actions-left">
                    <div class="inline-field-group">
                        <label for="dest-orden">Orden</label>
                        <input id="dest-orden" type="number" name="orden" value="<?= $destacadoEditar ? (int)($destacadoEditar['orden'] ?? 0) : 0 ?>">
                    </div>
                    <label class="user-check-toggle" for="dest-activo">
                        <input id="dest-activo" type="checkbox" name="activo" <?= (!$destacadoEditar || (int)($destacadoEditar['activo'] ?? 0) === 1) ? 'checked' : '' ?>>
                        <span>Destacado activo</span>
                    </label>
                </div>

                <div class="form-actions-buttons">
                    <?php if ($destacadoEditar): ?>
                        <a href="<?= e(urlLocal('admin/inicio_adm.php#destacados')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" name="actualizar_destacado" value="1" class="adm-btn-primary">Guardar cambios</button>
                    <?php else: ?>
                        <button type="submit" name="guardar_destacado" value="1" class="adm-btn-primary">Guardar destacado</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Destacados publicados</h3>
            <span><?= count($destacados) ?> elementos</span>
        </div>

        <div class="adm-items-grid cols-2">
            <?php foreach ($destacados as $d):
                $destActivo = (int)($d['activo'] ?? 0) === 1;
            ?>
                <article class="adm-item-card <?= ($destacadoEditar && (int)$destacadoEditar['id'] === (int)$d['id']) ? 'is-editing' : '' ?>">
                    <?php if (!empty($d['imagen'])): ?>
                        <div class="adm-item-media is-hero">
                            <img src="<?= e(imagenUrl((string)$d['imagen'])) ?>" alt="<?= e((string)($d['titulo'] ?? '')) ?>">
                        </div>
                    <?php endif; ?>

                    <div class="adm-item-body">
                        <div class="adm-item-meta">
                            <?php if (!empty($d['subtitulo'])): ?>
                                <span class="adm-meta-accent"><?= e((string)$d['subtitulo']) ?></span>
                                <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <?php endif; ?>
                            <span class="<?= $destActivo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $destActivo ? 'Activo' : 'Oculto' ?></span>
                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <span>Orden <?= (int)($d['orden'] ?? 0) ?></span>
                        </div>
                        <h3><?= e((string)($d['titulo'] ?? '')) ?></h3>
                        <div class="adm-item-actions">
                            <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=destacado&editar=' . (int)$d['id'] . '#destacados')) ?>">Editar</a>
                            <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=destacado&eliminar=' . (int)$d['id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar este destacado?');">Eliminar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =========================================================
         4. NOTICIAS Y NOVEDADES
    ========================================================= -->
    <section class="admin-panel-card" id="noticias">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon navy" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                        <path d="M18 14h-8"></path>
                        <path d="M15 18h-5"></path>
                        <path d="M10 6h8v4h-8V6Z"></path>
                    </svg>
                </span>
                <div>
                    <h2><?= $noticiaEditar ? 'Editar noticia' : 'Noticias y Novedades' ?></h2>
                    <p><?= $noticiaEditar ? 'Actualiza el titular, fecha, categoría, contenido o fotografía de la noticia seleccionada.' : 'Publicación de comunicados institucionales y avisos de interés comunal.' ?></p>
                </div>
            </div>
            <?php if ($noticiaEditar): ?>
                <a href="<?= e(urlLocal('admin/inicio_adm.php#noticias')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="<?= $noticiaEditar ? 'actualizar_noticia' : 'guardar_noticia' ?>">
            <?php if ($noticiaEditar): ?>
                <input type="hidden" name="id" value="<?= (int)$noticiaEditar['id'] ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="not-titulo">Título de la noticia</label>
                    <input id="not-titulo" type="text" name="titulo" value="<?= e($noticiaEditar ? (string)($noticiaEditar['titulo'] ?? '') : '') ?>" required>
                </div>

                <div class="user-field">
                    <label for="not-fecha">Fecha de publicación</label>
                    <input id="not-fecha" type="date" name="fecha" value="<?= e($noticiaEditar && !empty($noticiaEditar['fecha']) ? (string)$noticiaEditar['fecha'] : date('Y-m-d')) ?>" required>
                </div>

                <div class="user-field">
                    <label for="not-categoria">Categoría</label>
                    <input id="not-categoria" type="text" name="categoria" value="<?= e($noticiaEditar ? (string)($noticiaEditar['categoria'] ?? '') : '') ?>" required>
                </div>

                <div class="user-field">
                    <label for="not-color">Color de etiqueta</label>
                    <?php $notColor = $noticiaEditar ? (string)($noticiaEditar['color_tag'] ?? 'primary') : 'primary'; ?>
                    <select id="not-color" name="color_tag">
                        <option value="primary" <?= $notColor === 'primary' ? 'selected' : '' ?>>Magenta Institucional</option>
                        <option value="secondary" <?= $notColor === 'secondary' ? 'selected' : '' ?>>Rosado Secundario</option>
                        <option value="tertiary" <?= $notColor === 'tertiary' ? 'selected' : '' ?>>Azul Marino Profundo</option>
                    </select>
                </div>

                <div class="user-field span-2">
                    <label for="not-resumen">Resumen</label>
                    <textarea id="not-resumen" name="resumen" rows="2" required><?= e($noticiaEditar ? (string)($noticiaEditar['resumen'] ?? '') : '') ?></textarea>
                </div>

                <div class="user-field span-2">
                    <label for="not-contenido">Contenido completo</label>
                    <textarea id="not-contenido" name="contenido" rows="5"><?= e($noticiaEditar ? (string)($noticiaEditar['contenido'] ?? '') : '') ?></textarea>
                </div>

                <div class="user-field span-2">
                    <label for="not-img"><?= $noticiaEditar ? 'Reemplazar fotografía de la noticia (opcional)' : 'Fotografía de la noticia' ?></label>
                    <?php if ($noticiaEditar && !empty($noticiaEditar['imagen'])): ?>
                        <div class="current-thumb-box">
                            <img src="<?= e(imagenUrl((string)$noticiaEditar['imagen'])) ?>" alt="Fotografía actual de la noticia">
                            <span class="field-hint">Dejar vacío para mantener la fotografía actual</span>
                        </div>
                    <?php endif; ?>
                    <input id="not-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" <?= $noticiaEditar ? '' : 'required' ?>>
                </div>
            </div>

            <div class="form-actions-bar">
                <label class="user-check-toggle" for="not-activo">
                    <input id="not-activo" type="checkbox" name="activo" <?= (!$noticiaEditar || (int)($noticiaEditar['activo'] ?? 0) === 1) ? 'checked' : '' ?>>
                    <span><?= $noticiaEditar ? 'Noticia visible y publicada' : 'Publicar inmediatamente' ?></span>
                </label>

                <div class="form-actions-buttons">
                    <?php if ($noticiaEditar): ?>
                        <a href="<?= e(urlLocal('admin/inicio_adm.php#noticias')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" name="actualizar_noticia" value="1" class="adm-btn-primary">Guardar cambios</button>
                    <?php else: ?>
                        <button type="submit" name="guardar_noticia" value="1" class="adm-btn-primary">Publicar noticia</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Noticias publicadas</h3>
            <span><?= count($noticias) ?> artículos</span>
        </div>

        <div class="adm-items-grid">
            <?php foreach ($noticias as $n):
                $notActivo = (int)($n['activo'] ?? 0) === 1;
            ?>
                <article class="adm-item-card <?= ($noticiaEditar && (int)$noticiaEditar['id'] === (int)$n['id']) ? 'is-editing' : '' ?>">
                    <div class="adm-item-media">
                        <img src="<?= e(imagenUrl((string)($n['imagen'] ?? ''))) ?>" alt="<?= e((string)($n['titulo'] ?? '')) ?>">
                    </div>
                    <div class="adm-item-body">
                        <div class="adm-item-meta">
                            <span><?= e((string)($n['fecha'] ?? '')) ?></span>
                            <?php if (!empty($n['categoria'])): ?>
                                <span class="adm-meta-sep" aria-hidden="true">·</span>
                                <span class="adm-meta-accent"><?= e((string)$n['categoria']) ?></span>
                            <?php endif; ?>
                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <span class="<?= $notActivo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $notActivo ? 'Visible' : 'Oculta' ?></span>
                        </div>
                        <h3><?= e((string)($n['titulo'] ?? '')) ?></h3>
                        <p><?= e((string)($n['resumen'] ?? '')) ?></p>
                        <div class="adm-item-actions">
                            <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=noticia&editar=' . (int)$n['id'] . '#noticias')) ?>">Editar</a>
                            <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=noticia&eliminar=' . (int)$n['id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar esta noticia?');">Eliminar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =========================================================
         5. INFORMACIÓN DE CONTACTO Y REDES
    ========================================================= -->
    <section class="admin-panel-card" id="contacto">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                </span>
                <div>
                    <h2>Información de Contacto y Pie de Página</h2>
                    <p>Actualice los datos institucionales fijos y los enlaces a redes sociales del sitio.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_contacto">

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="cnt-nombre">Nombre de la institución</label>
                    <input id="cnt-nombre" type="text" name="nombre" value="<?= e((string)($contacto['nombre'] ?? '')) ?>">
                </div>

                <div class="user-field">
                    <label for="cnt-telefono">Teléfono</label>
                    <input id="cnt-telefono" type="text" name="telefono" value="<?= e((string)($contacto['telefono'] ?? '')) ?>">
                </div>

                <div class="user-field">
                    <label for="cnt-correo">Correo electrónico</label>
                    <input id="cnt-correo" type="email" name="correo" value="<?= e((string)($contacto['correo'] ?? '')) ?>">
                </div>

                <div class="user-field">
                    <label for="cnt-direccion">Dirección</label>
                    <input id="cnt-direccion" type="text" name="direccion" value="<?= e((string)($contacto['direccion'] ?? '')) ?>">
                </div>

                <div class="user-field span-2">
                    <label for="cnt-mapa">Coordenadas del mapa</label>
                    <textarea id="cnt-mapa" name="mapa" rows="2"><?= e((string)($contacto['mapa'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="form-actions-bar align-end">
                <button type="submit" name="guardar_contacto" value="1" class="adm-btn-primary">Actualizar datos de contacto</button>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Redes sociales</h3>
            <span><?= count($redes) ?> canales</span>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_redes">

            <div class="adm-social-list">
                <?php foreach ($redes as $red): ?>
                    <div class="adm-social-row">
                        <div class="user-field">
                            <label for="red-<?= (int)$red['id'] ?>"><?= e((string)($red['nombre'] ?? '')) ?></label>
                            <input id="red-<?= (int)$red['id'] ?>" type="text" name="redes[<?= (int)$red['id'] ?>][enlace]" value="<?= e((string)($red['enlace'] ?? '')) ?>">
                        </div>

                        <label class="user-check-toggle" for="red-act-<?= (int)$red['id'] ?>">
                            <input id="red-act-<?= (int)$red['id'] ?>" type="checkbox" name="redes[<?= (int)$red['id'] ?>][activo]" <?= !empty($red['activo']) ? 'checked' : '' ?>>
                            <span>Activo</span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-actions-bar align-end">
                <button type="submit" name="guardar_redes" value="1" class="adm-btn-primary">Guardar redes sociales</button>
            </div>
        </form>
    </section>

    <!-- =========================================================
         6. SERVICIOS DESTACADOS
    ========================================================= -->
    <section class="admin-panel-card" id="servicios">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon navy" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                    </svg>
                </span>
                <div>
                    <h2><?= $servicioEditar ? 'Editar servicio destacado' : 'Servicios Destacados' ?></h2>
                    <p><?= $servicioEditar ? 'Modifica el título, descripción, orden o fotografía del servicio seleccionado.' : 'Servicios asistenciales visibles en la página principal.' ?></p>
                </div>
            </div>
            <?php if ($servicioEditar): ?>
                <a href="<?= e(urlLocal('admin/inicio_adm.php#servicios')) ?>" class="adm-btn-secondary">Cancelar edición</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="<?= $servicioEditar ? 'actualizar_servicio' : 'guardar_servicio' ?>">
            <?php if ($servicioEditar): ?>
                <input type="hidden" name="id" value="<?= (int)$servicioEditar['id'] ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="srv-titulo">Título del servicio</label>
                    <input id="srv-titulo" type="text" name="titulo" value="<?= e($servicioEditar ? (string)($servicioEditar['titulo'] ?? '') : '') ?>" required>
                </div>

                <div class="user-field">
                    <label for="srv-img">Imagen opcional</label>
                    <?php if ($servicioEditar && !empty($servicioEditar['imagen'])): ?>
                        <div class="current-thumb-box">
                            <img src="<?= e(imagenUrl((string)$servicioEditar['imagen'])) ?>" alt="Imagen actual del servicio">
                            <label class="user-check-toggle">
                                <input type="checkbox" name="eliminar_imagen">
                                <span>Eliminar imagen actual</span>
                            </label>
                        </div>
                    <?php endif; ?>
                    <input id="srv-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="user-field span-2">
                    <label for="srv-desc">Descripción</label>
                    <textarea id="srv-desc" name="descripcion" rows="2" required><?= e($servicioEditar ? (string)($servicioEditar['descripcion'] ?? '') : '') ?></textarea>
                </div>
            </div>

            <div class="form-actions-bar">
                <div class="form-actions-left">
                    <div class="inline-field-group">
                        <label for="srv-orden">Orden</label>
                        <input id="srv-orden" type="number" name="orden" value="<?= $servicioEditar ? (int)($servicioEditar['orden'] ?? 0) : 0 ?>">
                    </div>

                    <label class="user-check-toggle" for="srv-activo">
                        <input id="srv-activo" type="checkbox" name="activo" <?= (!$servicioEditar || (int)($servicioEditar['activo'] ?? 0) === 1) ? 'checked' : '' ?>>
                        <span>Servicio activo</span>
                    </label>
                </div>

                <div class="form-actions-buttons">
                    <?php if ($servicioEditar): ?>
                        <a href="<?= e(urlLocal('admin/inicio_adm.php#servicios')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <button type="submit" name="actualizar_servicio" value="1" class="adm-btn-primary">Guardar cambios</button>
                    <?php else: ?>
                        <button type="submit" name="guardar_servicio" value="1" class="adm-btn-primary">Guardar servicio</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <div class="panel-subhead">
            <h3>Servicios registrados</h3>
            <span><?= count($servicios) ?> servicios</span>
        </div>

        <div class="adm-items-grid">
            <?php foreach ($servicios as $s):
                $srvActivo = (int)($s['activo'] ?? 0) === 1;
            ?>
                <article class="adm-item-card <?= ($servicioEditar && (int)$servicioEditar['id'] === (int)$s['id']) ? 'is-editing' : '' ?>">
                    <?php if (!empty($s['imagen'])): ?>
                        <div class="adm-item-media">
                            <img src="<?= e(imagenUrl((string)$s['imagen'])) ?>" alt="<?= e((string)($s['titulo'] ?? '')) ?>">
                        </div>
                    <?php endif; ?>

                    <div class="adm-item-body">
                        <div class="adm-item-meta">
                            <span class="<?= $srvActivo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $srvActivo ? 'Activo' : 'Oculto' ?></span>
                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                            <span>Orden <?= (int)($s['orden'] ?? 0) ?></span>
                        </div>
                        <h3><?= e((string)($s['titulo'] ?? '')) ?></h3>
                        <p><?= e((string)($s['descripcion'] ?? '')) ?></p>
                        <div class="adm-item-actions">
                            <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=servicio&editar=' . (int)$s['id'] . '#servicios')) ?>">Editar</a>
                            <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/inicio_adm.php?tipo=servicio&eliminar=' . (int)$s['id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar este servicio?');">Eliminar</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =========================================================
         7. CONFIGURACIÓN INSTAGRAM & FACEBOOK
    ========================================================= -->
    <section class="admin-panel-card" id="instagram">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                    </svg>
                </span>
                <div>
                    <h2>Configuración Instagram</h2>
                    <p>Actualiza el Instagram ID y el token de acceso de Meta Graph API.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_instagram">

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="ig-id">Instagram ID</label>
                    <input id="ig-id" type="text" class="mono-input" name="instagram_id" value="<?= e((string)($instagramConfig['instagram_id'] ?? '')) ?>" required>
                </div>

                <div class="user-field">
                    <label for="ig-fecha">Fecha de generación del token</label>
                    <input id="ig-fecha" type="date" name="fecha_token" value="<?= e((string)($instagramConfig['fecha_token'] ?? '')) ?>">
                </div>

                <div class="user-field span-2">
                    <label for="ig-token">Access Token</label>
                    <?php $hasIgToken = !empty($instagramConfig['access_token']); ?>
                    <textarea id="ig-token" name="access_token" rows="3" placeholder="<?= e($hasIgToken ? 'Token guardado de forma segura (dejar vacío para mantener el actual)' : 'Pega aquí tu Access Token de Meta Graph API') ?>" <?= $hasIgToken ? '' : 'required' ?>></textarea>
                </div>
            </div>

            <div class="form-actions-bar">
                <label class="user-check-toggle" for="ig-activo">
                    <input id="ig-activo" type="checkbox" name="activo" <?= (int)($instagramConfig['activo'] ?? 0) === 1 ? 'checked' : '' ?>>
                    <span>Integración activa</span>
                </label>

                <div class="form-actions-buttons">
                    <button type="submit" name="guardar_instagram" value="1" class="adm-btn-primary">Guardar configuración Instagram</button>
                </div>
            </div>
        </form>
    </section>

    <section class="admin-panel-card" id="facebook">
        <div class="panel-card-head">
            <div class="panel-card-title-group">
                <span class="panel-card-icon navy" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>
                    </svg>
                </span>
                <div>
                    <h2>Configuración Facebook</h2>
                    <p>Actualiza el Page ID y el token de acceso de Facebook Graph API.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= e(urlLocal('admin/inicio_adm.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion" value="guardar_facebook">

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="fb-id">Page ID</label>
                    <input id="fb-id" type="text" class="mono-input" name="page_id" value="<?= e((string)($facebookConfig['page_id'] ?? '')) ?>" required>
                </div>

                <div class="user-field">
                    <label for="fb-fecha">Fecha de generación del token</label>
                    <input id="fb-fecha" type="date" name="fecha_token" value="<?= e((string)($facebookConfig['fecha_token'] ?? '')) ?>">
                </div>

                <div class="user-field span-2">
                    <label for="fb-token">Page Access Token</label>
                    <?php $hasFbToken = !empty($facebookConfig['access_token']); ?>
                    <textarea id="fb-token" name="access_token" rows="3" placeholder="<?= e($hasFbToken ? 'Token guardado de forma segura (dejar vacío para mantener el actual)' : 'Pega aquí tu Page Access Token de Facebook') ?>" <?= $hasFbToken ? '' : 'required' ?>></textarea>
                </div>
            </div>

            <div class="form-actions-bar">
                <label class="user-check-toggle" for="fb-activo">
                    <input id="fb-activo" type="checkbox" name="activo" <?= (int)($facebookConfig['activo'] ?? 0) === 1 ? 'checked' : '' ?>>
                    <span>Integración activa</span>
                </label>

                <div class="form-actions-buttons">
                    <button type="submit" name="guardar_facebook" value="1" class="adm-btn-primary">Guardar configuración Facebook</button>
                </div>
            </div>
        </form>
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
