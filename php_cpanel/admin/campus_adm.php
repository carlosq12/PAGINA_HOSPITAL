<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config/conexion.php';
require_once __DIR__ . '/../src/config/helpers.php';
require_once __DIR__ . '/../src/config/security.php';

requireAdmin();
$pdo = db();

try {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS campus_curso_documentos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            curso_id INT UNSIGNED NOT NULL,
            titulo VARCHAR(200) NOT NULL,
            descripcion TEXT,
            archivo VARCHAR(255) NOT NULL,
            nombre_original VARCHAR(255) NOT NULL,
            formato VARCHAR(20) DEFAULT \'PDF\',
            tamano INT UNSIGNED NOT NULL DEFAULT 0,
            fecha_actualizacion DATE NOT NULL,
            orden INT NOT NULL DEFAULT 1,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            KEY idx_curso_docs_curso (curso_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
} catch (Throwable $e) {
    // Continuar si el usuario MySQL no tiene permiso CREATE
}

$mensaje = '';
$tipoMensaje = 'ok';
if (!empty($_SESSION['adm_flash_msg'])) {
    $mensaje = (string)$_SESSION['adm_flash_msg'];
    $tipoMensaje = (string)($_SESSION['adm_flash_type'] ?? 'ok');
    unset($_SESSION['adm_flash_msg'], $_SESSION['adm_flash_type']);
}

function redirectCampusAdm(string $msg, string $paso = 'cursos', int $cursoId = 0, string $type = 'ok', string $hash = ''): void
{
    $_SESSION['adm_flash_msg'] = $msg;
    $_SESSION['adm_flash_type'] = $type;
    $query = ['paso' => $paso];
    if ($cursoId > 0) {
        $query['curso_id'] = (string)$cursoId;
    }
    $dest = urlLocal('admin/campus_adm.php?' . http_build_query($query)) . ($hash !== '' ? '#' . ltrim($hash, '#') : '');
    header('Location: ' . $dest);
    exit;
}

function docFmtClass(string $fmt): string
{
    $f = strtoupper(trim($fmt));
    if ($f === 'PDF') {
        return 'fmt-pdf';
    }
    if (in_array($f, ['DOC', 'DOCX', 'ODT', 'RTF'], true)) {
        return 'fmt-word';
    }
    if (in_array($f, ['XLS', 'XLSX', 'ODS', 'CSV'], true)) {
        return 'fmt-sheet';
    }
    if (in_array($f, ['PPT', 'PPTX'], true)) {
        return 'fmt-slide';
    }
    return '';
}

function sanitizeCampusUrl(string $raw): string
{
    $val = trim($raw);
    if ($val === '') {
        return '';
    }
    if (preg_match('/^\s*(javascript|data|vbscript):/i', $val)) {
        return '';
    }
    return $val;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();

    if (isset($_POST['cerrar_sesion'])) {
        header('Location: ' . urlLocal('logout.php'));
        exit;
    }

    $accion = trim((string)($_POST['accion'] ?? ''));

    // =========================================================================
    // 1. CURSOS (Crear / Actualizar)
    // =========================================================================
    if ($accion === 'guardar_curso' || $accion === 'actualizar_curso' || isset($_POST['guardar_curso']) || isset($_POST['actualizar_curso'])) {
        $esActualizacion = ($accion === 'actualizar_curso' || isset($_POST['actualizar_curso'])) && (int)($_POST['id'] ?? 0) > 0;
        $cursoId = (int)($_POST['id'] ?? 0);
        $categoriaId = max(0, (int)($_POST['categoria_id'] ?? 0));
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $tipoContenido = trim((string)($_POST['tipo_contenido'] ?? 'video'));
        if (!in_array($tipoContenido, ['video', 'documento', 'texto'], true)) {
            $tipoContenido = 'texto';
        }
        $videoUrl = sanitizeCampusUrl((string)($_POST['video_url'] ?? ''));
        $documentoUrl = sanitizeCampusUrl((string)($_POST['documento_url'] ?? ''));
        $contenido = trim((string)($_POST['contenido'] ?? ''));
        $duracion = trim((string)($_POST['duracion'] ?? ''));
        $puntajeAprobacion = max(0, min(100, (int)($_POST['puntaje_aprobacion'] ?? 70)));
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;
        $irAMateriales = isset($_POST['ir_a_materiales']);

        if ($titulo === '') {
            redirectCampusAdm('El título del curso es obligatorio.', 'cursos', 0, 'error', 'form-curso');
        }

        $uploadErr = null;
        $nuevaImagen = isset($_FILES['imagen']) ? uploadImage($_FILES['imagen'], 'campus', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectCampusAdm($uploadErr, 'cursos', 0, 'error', 'form-curso');
        }

        if ($esActualizacion) {
            $curStmt = $pdo->prepare('SELECT imagen FROM campus_cursos WHERE id = ? LIMIT 1');
            $curStmt->execute([$cursoId]);
            $cursoActual = $curStmt->fetch();
            if (!$cursoActual) {
                redirectCampusAdm('El curso que intentas editar no existe.', 'cursos', 0, 'error');
            }

            $imagenFinal = (string)($cursoActual['imagen'] ?? '');
            $eliminarImg = isset($_POST['eliminar_imagen']);

            if ($nuevaImagen !== null) {
                if ($imagenFinal !== '') {
                    safeDeleteLocalFile($imagenFinal, ['src/img']);
                }
                $imagenFinal = $nuevaImagen;
            } elseif ($eliminarImg) {
                if ($imagenFinal !== '') {
                    safeDeleteLocalFile($imagenFinal, ['src/img']);
                }
                $imagenFinal = '';
            }

            $upd = $pdo->prepare(
                'UPDATE campus_cursos
                 SET categoria_id = ?, titulo = ?, descripcion = ?, imagen = ?, tipo_contenido = ?, video_url = ?, documento_url = ?, contenido = ?, duracion = ?, puntaje_aprobacion = ?, orden = ?, activo = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $categoriaId,
                $titulo,
                $descripcion,
                $imagenFinal,
                $tipoContenido,
                $videoUrl,
                $documentoUrl,
                $contenido,
                $duracion,
                $puntajeAprobacion,
                $orden,
                $activo,
                $cursoId,
            ]);

            if ($irAMateriales) {
                redirectCampusAdm('Curso actualizado. Ahora puedes administrar sus documentos y materiales.', 'documentos', $cursoId);
            }
            redirectCampusAdm('Curso actualizado correctamente.', 'cursos');
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO campus_cursos (categoria_id, titulo, descripcion, imagen, tipo_contenido, video_url, documento_url, contenido, duracion, puntaje_aprobacion, orden, activo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $categoriaId,
                $titulo,
                $descripcion,
                $nuevaImagen ?? '',
                $tipoContenido,
                $videoUrl,
                $documentoUrl,
                $contenido,
                $duracion,
                $puntajeAprobacion,
                $orden,
                $activo,
            ]);
            $nuevoId = (int)$pdo->lastInsertId();

            if ($irAMateriales) {
                redirectCampusAdm('Curso creado correctamente. Agrega ahora sus documentos y materiales de apoyo.', 'documentos', $nuevoId);
            }
            redirectCampusAdm('Curso creado correctamente.', 'cursos');
        }
    }

    // =========================================================================
    // 2. DOCUMENTOS Y MATERIALES DE CURSO
    // =========================================================================
    if ($accion === 'guardar_documento_curso' || isset($_POST['guardar_documento_curso'])) {
        $cursoId = (int)($_POST['curso_id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($cursoId <= 0 || $titulo === '') {
            redirectCampusAdm('Selecciona un curso e ingresa el título del documento.', 'documentos', $cursoId, 'error', 'documentos-curso');
        }

        $uploadErr = null;
        $docSubido = isset($_FILES['archivo']) ? uploadDocument($_FILES['archivo'], 'campus', $uploadErr) : null;
        if ($uploadErr !== null || $docSubido === null) {
            redirectCampusAdm($uploadErr ?: 'Debes adjuntar un archivo válido.', 'documentos', $cursoId, 'error', 'documentos-curso');
        }

        $ins = $pdo->prepare(
            'INSERT INTO campus_curso_documentos (curso_id, titulo, descripcion, archivo, nombre_original, formato, tamano, fecha_actualizacion, orden, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?)'
        );
        $ins->execute([
            $cursoId,
            $titulo,
            $descripcion,
            $docSubido['archivo'],
            $docSubido['nombre_original'],
            $docSubido['formato'],
            $docSubido['tamano'],
            $orden,
            $activo,
        ]);

        redirectCampusAdm('Material subido correctamente al curso.', 'documentos', $cursoId);
    }

    if ($accion === 'actualizar_documento_curso' || isset($_POST['actualizar_documento_curso'])) {
        $docId = (int)($_POST['id'] ?? 0);
        $cursoId = (int)($_POST['curso_id'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($docId <= 0 || $cursoId <= 0 || $titulo === '') {
            redirectCampusAdm('Datos inválidos para actualizar el material.', 'documentos', $cursoId, 'error', 'documentos-curso');
        }

        $sel = $pdo->prepare('SELECT * FROM campus_curso_documentos WHERE id = ? LIMIT 1');
        $sel->execute([$docId]);
        $actual = $sel->fetch();
        if (!$actual) {
            redirectCampusAdm('El documento seleccionado no existe.', 'documentos', $cursoId, 'error');
        }

        $uploadErr = null;
        $docNuevo = isset($_FILES['archivo']) ? uploadDocument($_FILES['archivo'], 'campus', $uploadErr) : null;
        if ($uploadErr !== null) {
            redirectCampusAdm($uploadErr, 'documentos', $cursoId, 'error', 'documentos-curso');
        }

        if ($docNuevo !== null) {
            $upd = $pdo->prepare(
                'UPDATE campus_curso_documentos
                 SET curso_id = ?, titulo = ?, descripcion = ?, archivo = ?, nombre_original = ?, formato = ?, tamano = ?, fecha_actualizacion = CURDATE(), orden = ?, activo = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $cursoId,
                $titulo,
                $descripcion,
                $docNuevo['archivo'],
                $docNuevo['nombre_original'],
                $docNuevo['formato'],
                $docNuevo['tamano'],
                $orden,
                $activo,
                $docId,
            ]);
            if (!empty($actual['archivo'])) {
                safeDeleteLocalFile((string)$actual['archivo'], ['documentos']);
            }
        } else {
            $upd = $pdo->prepare(
                'UPDATE campus_curso_documentos
                 SET curso_id = ?, titulo = ?, descripcion = ?, orden = ?, activo = ?
                 WHERE id = ?'
            );
            $upd->execute([$cursoId, $titulo, $descripcion, $orden, $activo, $docId]);
        }

        redirectCampusAdm('Documento del curso actualizado correctamente.', 'documentos', $cursoId);
    }

    // =========================================================================
    // 3. PREGUNTAS DE EVALUACIÓN
    // =========================================================================
    if ($accion === 'guardar_pregunta' || $accion === 'actualizar_pregunta' || isset($_POST['guardar_pregunta']) || isset($_POST['actualizar_pregunta'])) {
        $esAct = ($accion === 'actualizar_pregunta' || isset($_POST['actualizar_pregunta'])) && (int)($_POST['id'] ?? 0) > 0;
        $preguntaId = (int)($_POST['id'] ?? 0);
        $cursoId = (int)($_POST['curso_id'] ?? 0);
        $preguntaTxt = trim((string)($_POST['pregunta'] ?? ''));
        $tipo = trim((string)($_POST['tipo'] ?? 'alternativa'));
        if (!in_array($tipo, ['alternativa', 'verdadero_falso'], true)) {
            $tipo = 'alternativa';
        }
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;
        $correctaIndice = (int)($_POST['correcta_indice'] ?? 0);
        $respuestasRaw = $_POST['respuestas'] ?? [];

        if ($cursoId <= 0 || $preguntaTxt === '') {
            redirectCampusAdm('Selecciona un curso y escribe el enunciado de la pregunta.', 'preguntas', $cursoId, 'error', 'preguntas');
        }

        $respuestasLimpias = [];
        if (is_array($respuestasRaw)) {
            foreach ($respuestasRaw as $idx => $txt) {
                $t = trim((string)$txt);
                if ($t !== '') {
                    $respuestasLimpias[] = [
                        'texto' => $t,
                        'correcta' => ((int)$idx === $correctaIndice) ? 1 : 0,
                    ];
                }
            }
        }

        if (count($respuestasLimpias) < 2) {
            redirectCampusAdm('Debes ingresar al menos 2 alternativas para la pregunta.', 'preguntas', $cursoId, 'error', 'preguntas');
        }

        // Garantiza al menos una respuesta correcta
        $tieneCorrecta = false;
        foreach ($respuestasLimpias as $r) {
            if ($r['correcta'] === 1) {
                $tieneCorrecta = true;
                break;
            }
        }
        if (!$tieneCorrecta) {
            $respuestasLimpias[0]['correcta'] = 1;
        }

        $pdo->beginTransaction();
        try {
            if ($esAct) {
                $upd = $pdo->prepare('UPDATE campus_preguntas SET curso_id = ?, pregunta = ?, tipo = ?, orden = ?, activo = ? WHERE id = ?');
                $upd->execute([$cursoId, $preguntaTxt, $tipo, $orden, $activo, $preguntaId]);
                $delR = $pdo->prepare('DELETE FROM campus_respuestas WHERE pregunta_id = ?');
                $delR->execute([$preguntaId]);
                $targetPregId = $preguntaId;
            } else {
                $ins = $pdo->prepare('INSERT INTO campus_preguntas (curso_id, pregunta, tipo, orden, activo) VALUES (?, ?, ?, ?, ?)');
                $ins->execute([$cursoId, $preguntaTxt, $tipo, $orden, $activo]);
                $targetPregId = (int)$pdo->lastInsertId();
            }

            $insR = $pdo->prepare('INSERT INTO campus_respuestas (pregunta_id, respuesta, correcta, orden) VALUES (?, ?, ?, ?)');
            foreach ($respuestasLimpias as $i => $resp) {
                $insR->execute([$targetPregId, $resp['texto'], $resp['correcta'], $i + 1]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            redirectCampusAdm('No fue posible guardar la pregunta. Intenta nuevamente.', 'preguntas', $cursoId, 'error', 'preguntas');
        }

        redirectCampusAdm($esAct ? 'Pregunta actualizada correctamente.' : 'Pregunta registrada correctamente.', 'preguntas', $cursoId);
    }

    // =========================================================================
    // 4. CATEGORÍAS
    // =========================================================================
    if ($accion === 'guardar_categoria' || $accion === 'actualizar_categoria' || isset($_POST['guardar_categoria']) || isset($_POST['actualizar_categoria'])) {
        $esAct = ($accion === 'actualizar_categoria' || isset($_POST['actualizar_categoria'])) && (int)($_POST['id'] ?? 0) > 0;
        $catId = (int)($_POST['id'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $icono = trim((string)($_POST['icono'] ?? '📚')) ?: '📚';
        $orden = (int)($_POST['orden'] ?? 0);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '') {
            redirectCampusAdm('El nombre de la categoría es obligatorio.', 'categorias', 0, 'error', 'categorias');
        }

        if ($esAct) {
            $upd = $pdo->prepare('UPDATE campus_categorias SET nombre = ?, descripcion = ?, icono = ?, orden = ?, activo = ? WHERE id = ?');
            $upd->execute([$nombre, $descripcion, $icono, $orden, $activo, $catId]);
            redirectCampusAdm('Categoría actualizada correctamente.', 'categorias');
        } else {
            $ins = $pdo->prepare('INSERT INTO campus_categorias (nombre, descripcion, icono, orden, activo) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$nombre, $descripcion, $icono, $orden, $activo]);
            redirectCampusAdm('Categoría creada correctamente.', 'categorias');
        }
    }
}

// =========================================================================
// ELIMINACIONES POR GET CON CSRF
// =========================================================================
if (isset($_GET['eliminar'], $_GET['tipo'])) {
    requireCsrfQuery();
    $tipo = trim((string)$_GET['tipo']);
    $id = (int)$_GET['eliminar'];
    $cursoParam = (int)($_GET['curso_id'] ?? 0);

    if ($id > 0) {
        if ($tipo === 'curso') {
            $cur = $pdo->prepare('SELECT imagen FROM campus_cursos WHERE id = ? LIMIT 1');
            $cur->execute([$id]);
            $row = $cur->fetch();
            if ($row) {
                // Limpia documentos físicos asociados al curso
                $docsStmt = $pdo->prepare('SELECT archivo FROM campus_curso_documentos WHERE curso_id = ?');
                $docsStmt->execute([$id]);
                foreach ($docsStmt->fetchAll() as $docRow) {
                    if (!empty($docRow['archivo'])) {
                        safeDeleteLocalFile((string)$docRow['archivo'], ['documentos']);
                    }
                }
                $pdo->prepare('DELETE FROM campus_curso_documentos WHERE curso_id = ?')->execute([$id]);

                // Limpia respuestas y preguntas
                $pregIds = $pdo->prepare('SELECT id FROM campus_preguntas WHERE curso_id = ?');
                $pregIds->execute([$id]);
                $delResp = $pdo->prepare('DELETE FROM campus_respuestas WHERE pregunta_id = ?');
                foreach ($pregIds->fetchAll(PDO::FETCH_COLUMN) as $pid) {
                    $delResp->execute([(int)$pid]);
                }
                $pdo->prepare('DELETE FROM campus_preguntas WHERE curso_id = ?')->execute([$id]);

                // Elimina curso e imagen de portada
                $pdo->prepare('DELETE FROM campus_cursos WHERE id = ?')->execute([$id]);
                if (!empty($row['imagen'])) {
                    safeDeleteLocalFile((string)$row['imagen'], ['src/img']);
                }
                redirectCampusAdm('Curso y sus recursos asociados eliminados correctamente.', 'cursos');
            }
        } elseif ($tipo === 'documento_curso') {
            $sel = $pdo->prepare('SELECT archivo, curso_id FROM campus_curso_documentos WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $docRow = $sel->fetch();
            if ($docRow) {
                $pdo->prepare('DELETE FROM campus_curso_documentos WHERE id = ?')->execute([$id]);
                if (!empty($docRow['archivo'])) {
                    safeDeleteLocalFile((string)$docRow['archivo'], ['documentos']);
                }
                $targetCurso = $cursoParam > 0 ? $cursoParam : (int)$docRow['curso_id'];
                redirectCampusAdm('Documento eliminado correctamente.', 'documentos', $targetCurso);
            }
        } elseif ($tipo === 'pregunta') {
            $sel = $pdo->prepare('SELECT curso_id FROM campus_preguntas WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $pRow = $sel->fetch();
            if ($pRow) {
                $pdo->prepare('DELETE FROM campus_respuestas WHERE pregunta_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM campus_preguntas WHERE id = ?')->execute([$id]);
                $targetCurso = $cursoParam > 0 ? $cursoParam : (int)$pRow['curso_id'];
                redirectCampusAdm('Pregunta eliminada correctamente.', 'preguntas', $targetCurso);
            }
        } elseif ($tipo === 'categoria') {
            $pdo->prepare('UPDATE campus_cursos SET categoria_id = 0 WHERE categoria_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM campus_categorias WHERE id = ?')->execute([$id]);
            redirectCampusAdm('Categoría eliminada correctamente.', 'categorias');
        }
    }
}

// =========================================================================
// PREPARACIÓN DE ESTADO Y CONSULTAS PARA LA VISTA
// =========================================================================
$paso = trim((string)($_GET['paso'] ?? 'cursos'));
if (!in_array($paso, ['cursos', 'documentos', 'preguntas', 'categorias'], true)) {
    $paso = 'cursos';
}

$cursoSeleccionadoId = max(0, (int)($_GET['curso_id'] ?? 0));

// Datos base
$categorias = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM campus_cursos cur WHERE cur.categoria_id = c.id) AS total_cursos
     FROM campus_categorias c
     ORDER BY c.orden ASC, c.id DESC'
)->fetchAll();

$cursos = $pdo->query(
    'SELECT cur.*,
            cat.nombre AS categoria_nombre,
            (SELECT COUNT(*) FROM campus_curso_documentos d WHERE d.curso_id = cur.id) AS total_documentos,
            (SELECT COUNT(*) FROM campus_preguntas p WHERE p.curso_id = cur.id) AS total_preguntas
     FROM campus_cursos cur
     LEFT JOIN campus_categorias cat ON cat.id = cur.categoria_id
     ORDER BY cur.orden ASC, cur.id DESC'
)->fetchAll();

$documentosCurso = $pdo->query(
    'SELECT d.*, cur.titulo AS curso_titulo
     FROM campus_curso_documentos d
     INNER JOIN campus_cursos cur ON cur.id = d.curso_id
     ORDER BY d.orden ASC, d.id DESC'
)->fetchAll();

$preguntas = $pdo->query(
    'SELECT p.*, cur.titulo AS curso_titulo
     FROM campus_preguntas p
     INNER JOIN campus_cursos cur ON cur.id = p.curso_id
     ORDER BY p.orden ASC, p.id DESC'
)->fetchAll();

$respuestasPorPregunta = [];
$respAll = $pdo->query('SELECT * FROM campus_respuestas ORDER BY orden ASC, id ASC')->fetchAll();
foreach ($respAll as $r) {
    $pid = (int)$r['pregunta_id'];
    $respuestasPorPregunta[$pid][] = $r;
}

// Edición de Curso
$tituloModuloCurso = 'Crear Nuevo Curso';
$formCursoAction = 'guardar_curso';
$cursoIdVal = '';
$catIdVal = '';
$tituloVal = '';
$descVal = '';
$imgVal = '';
$tipoContVal = 'video';
$vUrlVal = '';
$dUrlVal = '';
$contVal = '';
$durVal = '';
$puntVal = '70';
$ordenCursoVal = '0';
$activoCursoVal = 'checked';

// Edición de Documento de Curso
$docCursoEditar = null;

// Edición de Pregunta
$tituloFormulario = 'Agregar Pregunta de Evaluación';
$formAction = 'guardar_pregunta';
$textoBoton = 'Guardar pregunta';
$preguntaIdVal = '';
$cursoIdSelectVal = '';
$preguntaTxtVal = '';
$tipoVal = 'alternativa';
$ordenVal = '0';
$activoVal = 'checked';
$respuestasVal = ['', '', '', '', ''];
$correctaIndiceVal = 0;

// Edición de Categoría
$tituloModuloCat = 'Nueva Categoría de Capacitación';
$formCatAction = 'guardar_categoria';
$catIdEditar = '';
$nombreCatVal = '';
$descCatVal = '';
$iconoCatVal = '📚';
$ordenCatVal = '0';
$activoCatVal = 'checked';

$editTipo = trim((string)($_GET['tipo'] ?? ''));
$editId = (int)($_GET['editar'] ?? 0);

if ($editId > 0) {
    if ($editTipo === 'curso') {
        $st = $pdo->prepare('SELECT * FROM campus_cursos WHERE id = ? LIMIT 1');
        $st->execute([$editId]);
        $cEdit = $st->fetch();
        if ($cEdit) {
            $paso = 'cursos';
            $tituloModuloCurso = 'Editar Curso';
            $formCursoAction = 'actualizar_curso';
            $cursoIdVal = (string)$cEdit['id'];
            $catIdVal = ((int)$cEdit['categoria_id'] > 0) ? (string)$cEdit['categoria_id'] : '';
            $tituloVal = (string)($cEdit['titulo'] ?? '');
            $descVal = (string)($cEdit['descripcion'] ?? '');
            $imgVal = (string)($cEdit['imagen'] ?? '');
            $tipoContVal = (string)($cEdit['tipo_contenido'] ?? 'video');
            $vUrlVal = (string)($cEdit['video_url'] ?? '');
            $dUrlVal = (string)($cEdit['documento_url'] ?? '');
            $contVal = (string)($cEdit['contenido'] ?? '');
            $durVal = (string)($cEdit['duracion'] ?? '');
            $puntVal = (string)($cEdit['puntaje_aprobacion'] ?? 70);
            $ordenCursoVal = (string)($cEdit['orden'] ?? 0);
            $activoCursoVal = ((int)($cEdit['activo'] ?? 0) === 1) ? 'checked' : '';
        }
    } elseif ($editTipo === 'documento_curso') {
        $st = $pdo->prepare('SELECT * FROM campus_curso_documentos WHERE id = ? LIMIT 1');
        $st->execute([$editId]);
        $dEdit = $st->fetch();
        if ($dEdit) {
            $paso = 'documentos';
            $docCursoEditar = $dEdit;
        }
    } elseif ($editTipo === 'pregunta') {
        $st = $pdo->prepare('SELECT * FROM campus_preguntas WHERE id = ? LIMIT 1');
        $st->execute([$editId]);
        $pEdit = $st->fetch();
        if ($pEdit) {
            $paso = 'preguntas';
            $tituloFormulario = 'Editar Pregunta de Evaluación';
            $formAction = 'actualizar_pregunta';
            $textoBoton = 'Guardar cambios';
            $preguntaIdVal = (string)$pEdit['id'];
            $cursoIdSelectVal = (string)$pEdit['curso_id'];
            $preguntaTxtVal = (string)($pEdit['pregunta'] ?? '');
            $tipoVal = (string)($pEdit['tipo'] ?? 'alternativa');
            $ordenVal = (string)($pEdit['orden'] ?? 0);
            $activoVal = ((int)($pEdit['activo'] ?? 0) === 1) ? 'checked' : '';
            $respList = $respuestasPorPregunta[(int)$pEdit['id']] ?? [];
            $respuestasVal = ['', '', '', '', ''];
            $correctaIndiceVal = 0;
            foreach ($respList as $idx => $rItem) {
                if ($idx < 5) {
                    $respuestasVal[$idx] = (string)($rItem['respuesta'] ?? '');
                    if ((int)($rItem['correcta'] ?? 0) === 1) {
                        $correctaIndiceVal = $idx;
                    }
                }
            }
        }
    } elseif ($editTipo === 'categoria') {
        $st = $pdo->prepare('SELECT * FROM campus_categorias WHERE id = ? LIMIT 1');
        $st->execute([$editId]);
        $catEdit = $st->fetch();
        if ($catEdit) {
            $paso = 'categorias';
            $tituloModuloCat = 'Editar Categoría';
            $formCatAction = 'actualizar_categoria';
            $catIdEditar = (string)$catEdit['id'];
            $nombreCatVal = (string)($catEdit['nombre'] ?? '');
            $descCatVal = (string)($catEdit['descripcion'] ?? '');
            $iconoCatVal = (string)($catEdit['icono'] ?? '📚');
            $ordenCatVal = (string)($catEdit['orden'] ?? 0);
            $activoCatVal = ((int)($catEdit['activo'] ?? 0) === 1) ? 'checked' : '';
        }
    }
}

$cursoActivoId = $cursoSeleccionadoId > 0
    ? (string)$cursoSeleccionadoId
    : ($docCursoEditar ? (string)$docCursoEditar['curso_id'] : $cursoIdSelectVal);

$qsCurso = $cursoActivoId !== '' ? '&curso_id=' . urlencode($cursoActivoId) : '';
$cursoActivoObj = null;
foreach ($cursos as $cItem) {
    if ((string)$cItem['id'] === $cursoActivoId) {
        $cursoActivoObj = $cItem;
        break;
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Campus Virtual - Panel Administrador | Hospital de Curepto</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/inicio_adm.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/campus_adm.css')) ?>">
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
            <a href="<?= e(urlLocal('admin/inicio_adm.php')) ?>">Inicio</a>
            <a href="<?= e(urlLocal('admin/quienessomos_adm.php')) ?>">Quiénes somos</a>
            <a href="<?= e(urlLocal('admin/intranet_adm.php')) ?>">Administrar Intranet</a>
            <a href="<?= e(urlLocal('admin/campus_adm.php')) ?>" class="active">Campus Virtual</a>
            <form method="POST" action="<?= e(urlLocal('admin/campus_adm.php')) ?>" class="admin-mobile-logout">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" name="cerrar_sesion" value="1" class="logout-btn">Cerrar sesión</button>
            </form>
        </nav>

        <form method="POST" action="<?= e(urlLocal('admin/campus_adm.php')) ?>" class="admin-logout-form">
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

    <section class="admin-hero" aria-label="Encabezado de administración del Campus Virtual">
        <div>
            <span class="admin-hero-kicker">Panel Administrativo · Flujo de Capacitación</span>
            <h1>Gestión del Campus Virtual</h1>
            <p>Organiza cada capacitación paso a paso: primero crea el curso, luego adjunta sus documentos y materiales, y finaliza con las preguntas de evaluación.</p>
        </div>

        <div class="admin-hero-actions">
            <?php if ($paso === 'cursos'): ?>
                <a href="#form-curso" class="hero-action-primary">
                    <span>Nuevo curso</span>
                </a>
                <a href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>" class="hero-action-secondary">
                    <span>Ir a Documentación</span>
                </a>
            <?php elseif ($paso === 'documentos'): ?>
                <a href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas' . $qsCurso)) ?>" class="hero-action-primary">
                    <span>Ir a Evaluación</span>
                </a>
                <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="hero-action-secondary">
                    <span>Volver a Cursos</span>
                </a>
            <?php elseif ($paso === 'preguntas'): ?>
                <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="hero-action-primary">
                    <span>Ver todos los cursos</span>
                </a>
                <a href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>" class="hero-action-secondary">
                    <span>Volver a Documentación</span>
                </a>
            <?php else: ?>
                <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="hero-action-primary">
                    <span>Volver a Cursos</span>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <section class="admin-kpis" aria-label="Resumen del Campus Virtual">
        <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="admin-kpi-card <?= $paso === 'cursos' ? 'is-current' : '' ?>">
            <span class="admin-kpi-icon blue" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Cursos registrados</span>
                <strong><?= count($cursos) ?></strong>
            </div>
        </a>

        <a href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>" class="admin-kpi-card <?= $paso === 'documentos' ? 'is-current' : '' ?>">
            <span class="admin-kpi-icon teal" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Documentos y materiales</span>
                <strong><?= count($documentosCurso) ?></strong>
            </div>
        </a>

        <a href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas' . $qsCurso)) ?>" class="admin-kpi-card <?= $paso === 'preguntas' ? 'is-current' : '' ?>">
            <span class="admin-kpi-icon navy" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Preguntas de evaluación</span>
                <strong><?= count($preguntas) ?></strong>
            </div>
        </a>

        <a href="<?= e(urlLocal('admin/campus_adm.php?paso=categorias')) ?>" class="admin-kpi-card <?= $paso === 'categorias' ? 'is-current' : '' ?>">
            <span class="admin-kpi-icon pink" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                </svg>
            </span>
            <div class="admin-kpi-body">
                <span>Categorías</span>
                <strong><?= count($categorias) ?></strong>
            </div>
        </a>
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

    <nav class="campus-stepper" aria-label="Flujo de creación del Campus Virtual">
        <div class="campus-stepper-steps">
            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>"
               class="campus-step-link <?= $paso === 'cursos' ? 'is-active' : '' ?>"
               <?= $paso === 'cursos' ? 'aria-current="step"' : '' ?>>
                <span class="campus-step-num">1</span>
                <span class="campus-step-meta">
                    <span class="campus-step-kicker">Paso 1</span>
                    <span class="campus-step-title">Creación de Cursos</span>
                </span>
                <span class="campus-step-count"><?= count($cursos) ?></span>
            </a>

            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>"
               class="campus-step-link <?= $paso === 'documentos' ? 'is-active' : '' ?>"
               <?= $paso === 'documentos' ? 'aria-current="step"' : '' ?>>
                <span class="campus-step-num">2</span>
                <span class="campus-step-meta">
                    <span class="campus-step-kicker">Paso 2</span>
                    <span class="campus-step-title">Documentación y Materiales</span>
                </span>
                <span class="campus-step-count"><?= count($documentosCurso) ?></span>
            </a>

            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas' . $qsCurso)) ?>"
               class="campus-step-link <?= $paso === 'preguntas' ? 'is-active' : '' ?>"
               <?= $paso === 'preguntas' ? 'aria-current="step"' : '' ?>>
                <span class="campus-step-num">3</span>
                <span class="campus-step-meta">
                    <span class="campus-step-kicker">Paso 3</span>
                    <span class="campus-step-title">Preguntas de Evaluación</span>
                </span>
                <span class="campus-step-count"><?= count($preguntas) ?></span>
            </a>
        </div>

        <span class="campus-stepper-sep" aria-hidden="true"></span>

        <a href="<?= e(urlLocal('admin/campus_adm.php?paso=categorias')) ?>"
           class="campus-step-secondary <?= $paso === 'categorias' ? 'is-active' : '' ?>"
           <?= $paso === 'categorias' ? 'aria-current="page"' : '' ?>>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
            </svg>
            <span>Categorías</span>
            <span class="campus-step-count"><?= count($categorias) ?></span>
        </a>
    </nav>

    <?php if ($paso === 'cursos'): ?>
        <!-- =========================================================
             PASO 1: CREACIÓN Y GESTIÓN DE CURSOS
        ========================================================= -->
        <section class="admin-panel-card" id="form-curso">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon navy" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                        </svg>
                    </span>
                    <div>
                        <h2><?= e($tituloModuloCurso) ?></h2>
                        <p>Define los datos básicos, portada y contenido principal del curso. Al guardar puedes pasar directo a subir su documentación.</p>
                    </div>
                </div>

                <?php if ($formCursoAction === 'actualizar_curso'): ?>
                    <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="adm-btn-secondary">Cancelar edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/campus_adm.php')) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="accion" value="<?= e($formCursoAction) ?>">
                <input type="hidden" name="id" value="<?= e($cursoIdVal) ?>">
                <input type="hidden" name="imagen_actual" value="<?= e($imgVal) ?>">

                <div class="user-form-grid">
                    <div class="campus-form-divider">
                        <h3>Datos principales del curso</h3>
                        <span>Información visible en el catálogo del Campus Virtual</span>
                    </div>

                    <div class="user-field">
                        <div class="field-label-row">
                            <label for="cur-cat">Categoría asociada</label>
                            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=categorias')) ?>" class="field-inline-link">Gestionar categorías →</a>
                        </div>
                        <select id="cur-cat" name="categoria_id">
                            <option value="">Sin categoría</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= $catIdVal === (string)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e((string)$cat['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="user-field">
                        <label for="cur-titulo">Título del curso</label>
                        <input id="cur-titulo" type="text" name="titulo" value="<?= e($tituloVal) ?>" placeholder="Ej: Prevención de Infecciones Asociadas a la Atención en Salud" required>
                    </div>

                    <div class="user-field span-2">
                        <label for="cur-desc">Descripción general</label>
                        <textarea id="cur-desc" name="descripcion" rows="2" placeholder="Resume los objetivos y a quién está dirigido este curso..."><?= e($descVal) ?></textarea>
                    </div>

                    <div class="campus-form-divider">
                        <h3>Portada y contenido principal</h3>
                        <span>Video, documento externo o texto introductorio</span>
                    </div>

                    <div class="user-field">
                        <label for="cur-img">Imagen de portada</label>
                        <?php if ($imgVal !== ''): ?>
                            <div class="current-thumb-box">
                                <img src="<?= e(imagenUrl($imgVal)) ?>" alt="Portada actual del curso">
                                <label class="user-check-toggle">
                                    <input type="checkbox" name="eliminar_imagen">
                                    <span>Eliminar imagen actual</span>
                                </label>
                            </div>
                        <?php endif; ?>
                        <input id="cur-img" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                    </div>

                    <div class="user-field">
                        <label for="cur-tipo">Tipo de contenido principal</label>
                        <select id="cur-tipo" name="tipo_contenido">
                            <option value="video" <?= $tipoContVal === 'video' ? 'selected' : '' ?>>Video</option>
                            <option value="documento" <?= $tipoContVal === 'documento' ? 'selected' : '' ?>>Documento / PDF</option>
                            <option value="texto" <?= $tipoContVal === 'texto' ? 'selected' : '' ?>>Texto libre</option>
                        </select>
                    </div>

                    <div class="user-field">
                        <label for="cur-video">URL del video <span class="field-hint">(opcional)</span></label>
                        <input id="cur-video" type="url" name="video_url" value="<?= e($vUrlVal) ?>" placeholder="https://www.youtube.com/watch?v=...">
                    </div>

                    <div class="user-field">
                        <label for="cur-doc-url">URL de documento externo <span class="field-hint">(opcional)</span></label>
                        <input id="cur-doc-url" type="text" name="documento_url" value="<?= e($dUrlVal) ?>" placeholder="Enlace directo a PDF o guía en línea">
                    </div>

                    <div class="user-field span-2">
                        <label for="cur-contenido">Contenido escrito del curso</label>
                        <textarea id="cur-contenido" name="contenido" rows="3" placeholder="Desarrollo escrito, instrucciones o temario del curso..."><?= e($contVal) ?></textarea>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <div class="form-actions-left">
                        <div class="inline-field-group">
                            <label for="cur-duracion">Duración</label>
                            <input id="cur-duracion" type="text" class="short-text" name="duracion" value="<?= e($durVal) ?>" placeholder="Ej: 4 horas">
                        </div>

                        <div class="inline-field-group">
                            <label for="cur-puntaje">Puntaje mín. (%)</label>
                            <input id="cur-puntaje" type="number" name="puntaje_aprobacion" value="<?= e($puntVal) ?>" min="0" max="100">
                        </div>

                        <div class="inline-field-group">
                            <label for="cur-orden">Orden</label>
                            <input id="cur-orden" type="number" name="orden" value="<?= e($ordenCursoVal) ?>">
                        </div>

                        <label class="user-check-toggle" for="cur-activo">
                            <input id="cur-activo" type="checkbox" name="activo" <?= $activoCursoVal ?>>
                            <span>Curso activo</span>
                        </label>
                    </div>

                    <div class="form-actions-buttons">
                        <?php if ($formCursoAction === 'actualizar_curso'): ?>
                            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <?php endif; ?>
                        <button type="submit" name="<?= e($formCursoAction) ?>" value="1" class="adm-btn-navy">
                            <?= $formCursoAction === 'actualizar_curso' ? 'Guardar cambios' : 'Guardar curso' ?>
                        </button>
                        <button type="submit" name="ir_a_materiales" value="1" class="adm-btn-primary">
                            <span>Guardar y continuar a materiales</span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <section class="admin-panel-card" id="lista-cursos">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </span>
                    <div>
                        <h2>Cursos creados</h2>
                        <p>Selecciona un curso para administrar su documentación o sus preguntas de evaluación.</p>
                    </div>
                </div>

                <span class="users-count-meta" id="cursosCountMeta"><?= count($cursos) ?> cursos</span>
            </div>

            <?php if (empty($cursos)): ?>
                <div class="users-empty-state">Aún no hay cursos creados. Completa el formulario superior para registrar el primero.</div>
            <?php else: ?>
                <div class="users-toolbar">
                    <div class="users-search-wrap">
                        <span class="users-search-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </span>
                        <input type="search" id="buscar-curso-input" class="users-search-input" placeholder="Buscar curso por título o categoría...">
                    </div>
                </div>

                <div class="campus-course-list" id="campusCourseList">
                    <?php foreach ($cursos as $cur): ?>
                        <?php
                        $cursoActivo = (int)($cur['activo'] ?? 0) === 1;
                        $totDocs = (int)($cur['total_documentos'] ?? 0);
                        $totPregs = (int)($cur['total_preguntas'] ?? 0);
                        $searchText = mb_strtolower((string)($cur['titulo'] ?? '') . ' ' . (string)($cur['categoria_nombre'] ?? ''));
                        ?>
                        <article class="campus-course-row <?= $cursoIdVal === (string)$cur['id'] ? 'is-editing' : '' ?>"
                                 data-search="<?= e($searchText) ?>">
                            <div class="campus-course-lead">
                                <div class="campus-course-thumb">
                                    <?php if (!empty($cur['imagen'])): ?>
                                        <img src="<?= e(imagenUrl((string)$cur['imagen'])) ?>" alt="<?= e((string)($cur['titulo'] ?? '')) ?>">
                                    <?php else: ?>
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                                        </svg>
                                    <?php endif; ?>
                                </div>

                                <div class="campus-course-info">
                                    <h3><?= e((string)($cur['titulo'] ?? '')) ?></h3>
                                    <div class="adm-item-meta">
                                        <span class="adm-meta-accent"><?= e((string)($cur['categoria_nombre'] ?: 'Sin categoría')) ?></span>
                                        <?php if (!empty($cur['duracion'])): ?>
                                            <span class="adm-meta-sep" aria-hidden="true">·</span>
                                            <span><?= e((string)$cur['duracion']) ?></span>
                                        <?php endif; ?>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span>Aprobación <?= (int)($cur['puntaje_aprobacion'] ?: 70) ?>%</span>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span><?= $totDocs ?> <?= $totDocs === 1 ? 'material' : 'materiales' ?></span>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span><?= $totPregs ?> <?= $totPregs === 1 ? 'pregunta' : 'preguntas' ?></span>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span class="<?= $cursoActivo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $cursoActivo ? 'Activo' : 'Oculto' ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="campus-course-actions">
                                <a class="tbl-btn-flow" href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos&curso_id=' . (int)$cur['id'])) ?>">
                                    Materiales (<?= $totDocs ?>)
                                </a>
                                <a class="tbl-btn-flow" href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas&curso_id=' . (int)$cur['id'])) ?>">
                                    Evaluación (<?= $totPregs ?>)
                                </a>
                                <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos&tipo=curso&editar=' . (int)$cur['id'] . '#form-curso')) ?>">Editar</a>
                                <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/campus_adm.php?tipo=curso&eliminar=' . (int)$cur['id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar este curso junto a sus materiales y preguntas?');">Eliminar</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="users-empty-state is-hidden" id="cursosEmptySearch">No se encontraron cursos que coincidan con tu búsqueda.</div>
            <?php endif; ?>
        </section>

        <div class="campus-step-footer">
            <span class="campus-step-footer-hint">Paso 1 de 3 · Crea o elige un curso para avanzar con sus documentos de apoyo.</span>
            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>" class="adm-btn-primary">
                <span>Siguiente: Documentación y Materiales</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>

    <?php elseif ($paso === 'documentos'): ?>
        <!-- =========================================================
             PASO 2: DOCUMENTACIÓN Y MATERIALES POR CURSO
        ========================================================= -->
        <section class="campus-context-bar" aria-label="Curso activo para documentación">
            <div class="campus-context-main">
                <label for="context-curso-doc" class="campus-context-label">Trabajando en el curso:</label>
                <select id="context-curso-doc" class="campus-context-select">
                    <option value="">Todos los cursos (<?= count($documentosCurso) ?> materiales)</option>
                    <?php foreach ($cursos as $cur): ?>
                        <option value="<?= (int)$cur['id'] ?>"
                                data-docs="<?= (int)$cur['total_documentos'] ?>"
                                data-pregs="<?= (int)$cur['total_preguntas'] ?>"
                                <?= $cursoActivoId === (string)$cur['id'] ? 'selected' : '' ?>>
                            <?= e((string)$cur['titulo']) ?> (<?= (int)$cur['total_documentos'] ?> mat. · <?= (int)$cur['total_preguntas'] ?> preg.)
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="campus-context-summary" id="docContextSummary">
                    <?php if ($cursoActivoObj): ?>
                        <?= (int)$cursoActivoObj['total_documentos'] ?> materiales · <?= (int)$cursoActivoObj['total_preguntas'] ?> preguntas
                    <?php else: ?>
                        <?= count($documentosCurso) ?> materiales totales
                    <?php endif; ?>
                </span>
            </div>

            <div class="campus-context-actions">
                <a id="link-ir-preguntas-top"
                   href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas' . $qsCurso)) ?>"
                   class="adm-btn-secondary">
                    <span>Ir a Evaluación →</span>
                </a>
            </div>
        </section>

        <section class="admin-panel-card" id="documentos-curso">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                    </span>
                    <div>
                        <h2><?= $docCursoEditar ? 'Editar Documento del Curso' : 'Agregar Documentación o Material' ?></h2>
                        <p>Adjunta guías clínicas, manuales o presentaciones en PDF, Word, Excel, PowerPoint, CSV o TXT para el curso seleccionado.</p>
                    </div>
                </div>

                <?php if ($docCursoEditar): ?>
                    <a href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>" class="adm-btn-secondary">Cancelar edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/campus_adm.php')) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="accion" value="<?= $docCursoEditar ? 'actualizar_documento_curso' : 'guardar_documento_curso' ?>">
                <?php if ($docCursoEditar): ?>
                    <input type="hidden" name="id" value="<?= (int)$docCursoEditar['id'] ?>">
                <?php endif; ?>

                <div class="user-form-grid">
                    <div class="user-field">
                        <label for="select-curso-doc">Curso correspondiente</label>
                        <select name="curso_id" id="select-curso-doc" required>
                            <option value="">Seleccione un curso...</option>
                            <?php foreach ($cursos as $cur): ?>
                                <option value="<?= (int)$cur['id'] ?>" <?= $cursoActivoId === (string)$cur['id'] ? 'selected' : '' ?>>
                                    <?= e((string)$cur['titulo']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="user-field">
                        <label for="doc-cur-titulo">Título del documento</label>
                        <input id="doc-cur-titulo"
                               type="text"
                               name="titulo"
                               value="<?= e($docCursoEditar ? (string)$docCursoEditar['titulo'] : '') ?>"
                               placeholder="Ej: Guía Clínica Higiene de Manos"
                               required>
                    </div>

                    <div class="user-field span-2">
                        <label for="doc-cur-desc">Descripción breve</label>
                        <textarea id="doc-cur-desc" name="descripcion" rows="2" placeholder="Ej: Material de lectura previa para la evaluación del curso."><?= e($docCursoEditar ? (string)$docCursoEditar['descripcion'] : '') ?></textarea>
                    </div>

                    <div class="user-field span-2">
                        <?php if ($docCursoEditar): ?>
                            <div class="current-asset-bar">
                                <span>Archivo actual: <strong><?= e((string)$docCursoEditar['nombre_original']) ?></strong> · <?= e((string)$docCursoEditar['formato']) ?> · <?= e(formatBytes((int)$docCursoEditar['tamano'])) ?></span>
                                <a class="tbl-btn-download" href="<?= e(urlLocal('curso_documento.php?id=' . (int)$docCursoEditar['id'])) ?>">Descargar archivo actual</a>
                            </div>
                            <label for="doc-cur-archivo">Reemplazar archivo <span class="field-hint">(opcional)</span></label>
                            <input id="doc-cur-archivo" type="file" name="archivo" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip">
                        <?php else: ?>
                            <label for="doc-cur-archivo">Archivo del material</label>
                            <input id="doc-cur-archivo" type="file" name="archivo" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip" required>
                        <?php endif; ?>
                        <p class="field-help-text">Formatos permitidos: PDF, Word (.doc/.docx), Excel (.xls/.xlsx), PowerPoint, CSV, TXT o ZIP (máx. 25 MB).</p>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <div class="form-actions-left">
                        <div class="inline-field-group">
                            <label for="doc-cur-orden">Orden</label>
                            <input id="doc-cur-orden" type="number" name="orden" value="<?= $docCursoEditar ? (int)$docCursoEditar['orden'] : 0 ?>">
                        </div>

                        <label class="user-check-toggle" for="doc-cur-activo">
                            <input id="doc-cur-activo" type="checkbox" name="activo" <?= (!$docCursoEditar || (int)$docCursoEditar['activo'] === 1) ? 'checked' : '' ?>>
                            <span>Visible en el curso</span>
                        </label>
                    </div>

                    <div class="form-actions-buttons">
                        <?php if ($docCursoEditar): ?>
                            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>" class="adm-btn-secondary">Cancelar</a>
                        <?php endif; ?>
                        <button type="submit"
                                name="<?= $docCursoEditar ? 'actualizar_documento_curso' : 'guardar_documento_curso' ?>"
                                value="1"
                                class="adm-btn-primary">
                            <?= $docCursoEditar ? 'Guardar cambios' : 'Subir material al curso' ?>
                        </button>
                    </div>
                </div>
            </form>

            <div class="panel-subhead">
                <h3>Catálogo de materiales cargados</h3>
                <span id="docsCountLabel"><?= count($documentosCurso) ?> archivos</span>
            </div>

            <?php if (empty($documentosCurso)): ?>
                <div class="users-empty-state">Aún no hay documentos adjuntos en los cursos.</div>
            <?php else: ?>
                <div class="campus-doc-admin-list" id="docsAdminList">
                    <?php foreach ($documentosCurso as $doc): ?>
                        <?php
                        $fmtCls = docFmtClass((string)($doc['formato'] ?? ''));
                        $activo = (int)($doc['activo'] ?? 0) === 1;
                        $isEditDoc = $docCursoEditar && (int)$docCursoEditar['id'] === (int)$doc['id'];
                        ?>
                        <article class="campus-doc-admin-row doc-curso-item <?= $isEditDoc ? 'is-editing' : '' ?>"
                                 data-curso="<?= (int)$doc['curso_id'] ?>">
                            <div class="campus-doc-admin-lead">
                                <span class="adm-doc-emblem <?= e($fmtCls) ?>" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                    </svg>
                                </span>

                                <div class="campus-doc-admin-info">
                                    <h3><?= e((string)($doc['titulo'] ?? '')) ?></h3>
                                    <div class="adm-item-meta">
                                        <span class="adm-meta-accent"><?= e((string)($doc['curso_titulo'] ?? '')) ?></span>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span><?= e((string)($doc['formato'] ?: 'DOC')) ?></span>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span><?= e(formatBytes((int)($doc['tamano'] ?? 0))) ?></span>
                                        <span class="adm-meta-sep" aria-hidden="true">·</span>
                                        <span class="<?= $activo ? 'adm-meta-active' : 'adm-meta-inactive' ?>"><?= $activo ? 'Visible' : 'Oculto' ?></span>
                                    </div>
                                    <?php if (!empty($doc['descripcion'])): ?>
                                        <p><?= e((string)$doc['descripcion']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="campus-doc-admin-actions">
                                <a class="tbl-btn-download" href="<?= e(urlLocal('curso_documento.php?id=' . (int)$doc['id'])) ?>">Descargar</a>
                                <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos&tipo=documento_curso&editar=' . (int)$doc['id'] . '#documentos-curso')) ?>">Editar</a>
                                <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/campus_adm.php?tipo=documento_curso&eliminar=' . (int)$doc['id'] . '&curso_id=' . (int)$doc['curso_id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar este documento del curso?');">Eliminar</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="users-empty-state is-hidden" id="docsFilteredEmpty">Este curso aún no tiene documentos cargados. Sube el primero usando el formulario superior.</div>
            <?php endif; ?>
        </section>

        <div class="campus-step-footer">
            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="adm-btn-secondary">
                <span>← Volver a Paso 1: Cursos</span>
            </a>
            <a id="link-ir-preguntas-footer" href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas' . $qsCurso)) ?>" class="adm-btn-primary">
                <span>Continuar a Paso 3: Preguntas de Evaluación</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>

    <?php elseif ($paso === 'preguntas'): ?>
        <!-- =========================================================
             PASO 3: PREGUNTAS DE EVALUACIÓN POR CURSO
        ========================================================= -->
        <section class="campus-context-bar" aria-label="Curso activo para evaluación">
            <div class="campus-context-main">
                <label for="context-curso-preg" class="campus-context-label">Evaluación del curso:</label>
                <select id="context-curso-preg" class="campus-context-select">
                    <option value="">Todos los cursos (<?= count($preguntas) ?> preguntas)</option>
                    <?php foreach ($cursos as $cur): ?>
                        <option value="<?= (int)$cur['id'] ?>"
                                data-docs="<?= (int)$cur['total_documentos'] ?>"
                                data-pregs="<?= (int)$cur['total_preguntas'] ?>"
                                data-puntaje="<?= (int)($cur['puntaje_aprobacion'] ?: 70) ?>"
                                <?= $cursoActivoId === (string)$cur['id'] ? 'selected' : '' ?>>
                            <?= e((string)$cur['titulo']) ?> (<?= (int)$cur['total_preguntas'] ?> preg. · mín. <?= (int)($cur['puntaje_aprobacion'] ?: 70) ?>%)
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="campus-context-summary" id="pregContextSummary">
                    <?php if ($cursoActivoObj): ?>
                        <?= (int)$cursoActivoObj['total_preguntas'] ?> preguntas · aprobación <?= (int)($cursoActivoObj['puntaje_aprobacion'] ?: 70) ?>%
                    <?php else: ?>
                        <?= count($preguntas) ?> preguntas totales
                    <?php endif; ?>
                </span>
            </div>

            <div class="campus-context-actions">
                <a id="link-ir-documentos-top"
                   href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>"
                   class="adm-btn-secondary">
                    <span>← Ver materiales</span>
                </a>
            </div>
        </section>

        <section class="admin-panel-card" id="preguntas">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon navy" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </span>
                    <div>
                        <h2><?= e($tituloFormulario) ?></h2>
                        <p>Crea el enunciado, define las alternativas y marca cuál es la respuesta correcta del curso seleccionado.</p>
                    </div>
                </div>

                <?php if ($preguntaIdVal !== ''): ?>
                    <a href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas' . $qsCurso)) ?>" class="adm-btn-secondary">Cancelar edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/campus_adm.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="accion" value="<?= e($formAction) ?>">
                <input type="hidden" name="id" value="<?= e($preguntaIdVal) ?>">

                <div class="user-form-grid cols-1">
                    <div class="user-field">
                        <label for="select-curso">Curso correspondiente</label>
                        <select name="curso_id" id="select-curso" required>
                            <option value="">Seleccione un curso...</option>
                            <?php foreach ($cursos as $curso): ?>
                                <option value="<?= (int)$curso['id'] ?>" <?= $cursoActivoId === (string)$curso['id'] ? 'selected' : '' ?>>
                                    <?= e((string)$curso['titulo']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="user-field">
                        <label for="preg-enunciado">Enunciado de la pregunta</label>
                        <textarea id="preg-enunciado" name="pregunta" rows="3" placeholder="Escribe la pregunta que responderá el funcionario..." required><?= e($preguntaTxtVal) ?></textarea>
                    </div>

                    <div class="user-field">
                        <label>Opciones / Alternativas <span class="field-hint">(marca el círculo de la respuesta correcta)</span></label>

                        <div class="adm-alternativas-list">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <?php $letra = chr(65 + $i); ?>
                                <div class="adm-alternativa-row">
                                    <input type="radio"
                                           name="correcta_indice"
                                           value="<?= $i ?>"
                                           aria-label="Marcar opción <?= $letra ?> como correcta"
                                           <?= $correctaIndiceVal === $i ? 'checked' : '' ?>>
                                    <input type="text"
                                           name="respuestas[]"
                                           value="<?= e($respuestasVal[$i] ?? '') ?>"
                                           placeholder="Opción <?= $letra ?><?= $i >= 2 ? ' (Opcional)' : '' ?>"
                                           <?= $i < 2 ? 'required' : '' ?>>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <div class="form-actions-left">
                        <div class="inline-field-group">
                            <label for="preg-tipo">Tipo</label>
                            <select id="preg-tipo" name="tipo">
                                <option value="alternativa" <?= $tipoVal === 'alternativa' ? 'selected' : '' ?>>Alternativa</option>
                                <option value="verdadero_falso" <?= $tipoVal === 'verdadero_falso' ? 'selected' : '' ?>>Verdadero / Falso</option>
                            </select>
                        </div>

                        <div class="inline-field-group">
                            <label for="preg-orden">Orden</label>
                            <input id="preg-orden" type="number" name="orden" value="<?= e($ordenVal) ?>">
                        </div>

                        <label class="user-check-toggle" for="preg-activo">
                            <input id="preg-activo" type="checkbox" name="activo" <?= $activoVal ?>>
                            <span>Pregunta activa</span>
                        </label>
                    </div>

                    <div class="form-actions-buttons">
                        <?php if ($preguntaIdVal !== ''): ?>
                            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas' . $qsCurso)) ?>" class="adm-btn-secondary">Cancelar</a>
                        <?php endif; ?>
                        <button type="submit" name="<?= e($formAction) ?>" value="1" class="adm-btn-primary"><?= e($textoBoton) ?></button>
                    </div>
                </div>
            </form>

            <div class="panel-subhead">
                <h3>Banco de preguntas registradas</h3>
                <span id="pregsCountLabel"><?= count($preguntas) ?> preguntas</span>
            </div>

            <?php if (empty($preguntas)): ?>
                <div class="users-empty-state">Aún no hay preguntas de evaluación registradas.</div>
            <?php else: ?>
                <div class="adm-items-grid cols-2" id="preguntasGrid">
                    <?php foreach ($preguntas as $p): ?>
                        <article class="adm-item-card pregunta-item <?= $preguntaIdVal === (string)$p['id'] ? 'is-editing' : '' ?>" data-curso="<?= (int)$p['curso_id'] ?>">
                            <div class="adm-item-body">
                                <div class="adm-item-meta">
                                    <span class="adm-meta-accent"><?= e((string)($p['curso_titulo'] ?? '')) ?></span>
                                    <span class="adm-meta-sep" aria-hidden="true">·</span>
                                    <span>Orden <?= (int)($p['orden'] ?? 0) ?></span>
                                </div>

                                <h3><?= e((string)($p['pregunta'] ?? '')) ?></h3>

                                <ul class="adm-respuestas-preview">
                                    <?php foreach ($respuestasPorPregunta[(int)$p['id']] ?? [] as $r): ?>
                                        <li>
                                            <?= e((string)($r['respuesta'] ?? '')) ?>
                                            <?php if ((int)($r['correcta'] ?? 0) === 1): ?>
                                                <span class="adm-respuesta-ok">· Correcta</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="adm-item-actions">
                                    <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/campus_adm.php?paso=preguntas&tipo=pregunta&editar=' . (int)$p['id'] . '#preguntas')) ?>">Editar</a>
                                    <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/campus_adm.php?tipo=pregunta&eliminar=' . (int)$p['id'] . '&curso_id=' . (int)$p['curso_id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar esta pregunta?');">Eliminar</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="users-empty-state is-hidden" id="pregsFilteredEmpty">Este curso aún no tiene preguntas de evaluación. Crea la primera en el formulario superior.</div>
            <?php endif; ?>
        </section>

        <div class="campus-step-footer">
            <a id="link-ir-documentos-footer" href="<?= e(urlLocal('admin/campus_adm.php?paso=documentos' . $qsCurso)) ?>" class="adm-btn-secondary">
                <span>← Volver a Paso 2: Documentación</span>
            </a>
            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="adm-btn-navy">
                <span>Finalizar y ver Cursos</span>
            </a>
        </div>

    <?php else: ?>
        <!-- =========================================================
             GESTIÓN DE CATEGORÍAS / ÁREAS DE CAPACITACIÓN
        ========================================================= -->
        <section class="admin-panel-card" id="categorias">
            <div class="panel-card-head">
                <div class="panel-card-title-group">
                    <span class="panel-card-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </span>
                    <div>
                        <h2><?= e($tituloModuloCat) ?></h2>
                        <p>Agrupa los cursos del Campus Virtual en áreas temáticas de capacitación.</p>
                    </div>
                </div>

                <?php if ($formCatAction === 'actualizar_categoria'): ?>
                    <a href="<?= e(urlLocal('admin/campus_adm.php?paso=categorias')) ?>" class="adm-btn-secondary">Cancelar edición</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(urlLocal('admin/campus_adm.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="accion" value="<?= e($formCatAction) ?>">
                <input type="hidden" name="id" value="<?= e($catIdEditar) ?>">

                <div class="user-form-grid cols-1">
                    <div class="user-field">
                        <label for="cat-nombre">Nombre de la categoría</label>
                        <input id="cat-nombre" type="text" name="nombre" value="<?= e($nombreCatVal) ?>" placeholder="Ej: Protocolos IAAS" required>
                    </div>

                    <div class="user-field">
                        <label for="cat-desc">Descripción</label>
                        <textarea id="cat-desc" name="descripcion" rows="2" placeholder="Breve resumen de lo que aborda..."><?= e($descCatVal) ?></textarea>
                    </div>
                </div>

                <div class="form-actions-bar">
                    <div class="form-actions-left">
                        <div class="inline-field-group">
                            <label for="cat-icono">Ícono</label>
                            <input id="cat-icono" type="text" class="short-text" name="icono" value="<?= e($iconoCatVal) ?>">
                        </div>

                        <div class="inline-field-group">
                            <label for="cat-orden">Orden</label>
                            <input id="cat-orden" type="number" name="orden" value="<?= e($ordenCatVal) ?>">
                        </div>

                        <label class="user-check-toggle" for="cat-activo">
                            <input id="cat-activo" type="checkbox" name="activo" <?= $activoCatVal ?>>
                            <span>Activa</span>
                        </label>
                    </div>

                    <div class="form-actions-buttons">
                        <?php if ($formCatAction === 'actualizar_categoria'): ?>
                            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=categorias')) ?>" class="adm-btn-secondary">Cancelar</a>
                        <?php endif; ?>
                        <button type="submit" name="<?= e($formCatAction) ?>" value="1" class="adm-btn-primary">Guardar categoría</button>
                    </div>
                </div>
            </form>

            <div class="panel-subhead">
                <h3>Categorías existentes</h3>
                <span><?= count($categorias) ?> áreas</span>
            </div>

            <div class="adm-items-grid">
                <?php foreach ($categorias as $cat): ?>
                    <?php $totCur = (int)($cat['total_cursos'] ?? 0); ?>
                    <article class="adm-item-card <?= $catIdEditar === (string)$cat['id'] ? 'is-editing' : '' ?>">
                        <div class="adm-item-icon-band">
                            <span class="adm-doc-emblem"><?= e((string)($cat['icono'] ?: '•')) ?></span>
                            <span class="adm-doc-fmt-label"><?= $totCur ?> <?= $totCur === 1 ? 'curso' : 'cursos' ?> · Orden <?= (int)($cat['orden'] ?? 0) ?></span>
                        </div>

                        <div class="adm-item-body">
                            <h3><?= e((string)($cat['nombre'] ?? '')) ?></h3>
                            <?php if (!empty($cat['descripcion'])): ?>
                                <p><?= e((string)$cat['descripcion']) ?></p>
                            <?php endif; ?>

                            <div class="adm-item-actions">
                                <a class="tbl-btn-edit" href="<?= e(urlLocal('admin/campus_adm.php?paso=categorias&tipo=categoria&editar=' . (int)$cat['id'] . '#categorias')) ?>">Editar</a>
                                <a class="tbl-btn-delete" href="<?= e(urlLocal('admin/campus_adm.php?tipo=categoria&eliminar=' . (int)$cat['id'] . '&csrf=' . urlencode($csrfToken))) ?>" onclick="return confirm('¿Eliminar esta categoría? Los cursos asociados pasarán a Sin categoría.');">Eliminar</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="campus-step-footer">
            <a href="<?= e(urlLocal('admin/campus_adm.php?paso=cursos')) ?>" class="adm-btn-secondary">
                <span>← Volver a Paso 1: Creación de Cursos</span>
            </a>
        </div>
    <?php endif; ?>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const baseAdminUrl = <?= json_encode(urlLocal('admin/campus_adm.php'), JSON_UNESCAPED_SLASHES) ?>;

    /* --- Paso 1: Buscador en vivo de cursos --- */
    const buscarCursoInput = document.getElementById("buscar-curso-input");
    const courseRows = document.querySelectorAll("#campusCourseList .campus-course-row");
    const cursosCountMeta = document.getElementById("cursosCountMeta");
    const cursosEmptySearch = document.getElementById("cursosEmptySearch");

    if (buscarCursoInput && courseRows.length) {
        buscarCursoInput.addEventListener("input", function () {
            const q = buscarCursoInput.value.trim().toLowerCase();
            let visibles = 0;

            courseRows.forEach(function (row) {
                const hay = (row.getAttribute("data-search") || "").includes(q);
                row.style.display = hay ? "flex" : "none";
                if (hay) visibles += 1;
            });

            if (cursosCountMeta) {
                cursosCountMeta.textContent = visibles + (visibles === 1 ? " curso" : " cursos");
            }
            if (cursosEmptySearch) {
                cursosEmptySearch.classList.toggle("is-hidden", visibles > 0);
            }
        });
    }

    /* --- Paso 2: Curso activo sincronizado para Documentación --- */
    const contextCursoDoc = document.getElementById("context-curso-doc");
    const selectCursoDoc = document.getElementById("select-curso-doc");
    const docsItems = document.querySelectorAll(".doc-curso-item");
    const docsCountLabel = document.getElementById("docsCountLabel");
    const docsFilteredEmpty = document.getElementById("docsFilteredEmpty");
    const docContextSummary = document.getElementById("docContextSummary");
    const linkPregTop = document.getElementById("link-ir-preguntas-top");
    const linkPregFooter = document.getElementById("link-ir-preguntas-footer");

    function aplicarFiltroDocs(cursoId) {
        let visibles = 0;
        docsItems.forEach(function (item) {
            const show = !cursoId || item.getAttribute("data-curso") === cursoId;
            item.classList.toggle("is-hidden", !show);
            if (show) visibles += 1;
        });

        if (docsCountLabel) {
            docsCountLabel.textContent = visibles + (visibles === 1 ? " archivo" : " archivos");
        }
        if (docsFilteredEmpty) {
            docsFilteredEmpty.classList.toggle("is-hidden", visibles > 0);
        }

        const qs = cursoId ? "&curso_id=" + encodeURIComponent(cursoId) : "";
        if (linkPregTop) linkPregTop.href = baseAdminUrl + "?paso=preguntas" + qs;
        if (linkPregFooter) linkPregFooter.href = baseAdminUrl + "?paso=preguntas" + qs;

        if (docContextSummary && contextCursoDoc) {
            const opt = contextCursoDoc.options[contextCursoDoc.selectedIndex];
            if (opt && opt.value) {
                const d = opt.getAttribute("data-docs") || "0";
                const p = opt.getAttribute("data-pregs") || "0";
                docContextSummary.textContent = d + " materiales · " + p + " preguntas";
            } else {
                docContextSummary.textContent = docsItems.length + " materiales totales";
            }
        }
    }

    if (contextCursoDoc || selectCursoDoc) {
        const initialDocCurso = (contextCursoDoc && contextCursoDoc.value) || (selectCursoDoc && selectCursoDoc.value) || "";
        aplicarFiltroDocs(initialDocCurso);

        if (contextCursoDoc) {
            contextCursoDoc.addEventListener("change", function () {
                const val = contextCursoDoc.value;
                if (selectCursoDoc) selectCursoDoc.value = val;
                aplicarFiltroDocs(val);
            });
        }
        if (selectCursoDoc) {
            selectCursoDoc.addEventListener("change", function () {
                const val = selectCursoDoc.value;
                if (contextCursoDoc) contextCursoDoc.value = val;
                aplicarFiltroDocs(val);
            });
        }
    }

    /* --- Paso 3: Curso activo sincronizado para Preguntas --- */
    const contextCursoPreg = document.getElementById("context-curso-preg");
    const selectCurso = document.getElementById("select-curso");
    const preguntas = document.querySelectorAll(".pregunta-item");
    const pregsCountLabel = document.getElementById("pregsCountLabel");
    const pregsFilteredEmpty = document.getElementById("pregsFilteredEmpty");
    const pregContextSummary = document.getElementById("pregContextSummary");
    const linkDocsTop = document.getElementById("link-ir-documentos-top");
    const linkDocsFooter = document.getElementById("link-ir-documentos-footer");

    function aplicarFiltroPreguntas(cursoId) {
        let visibles = 0;
        preguntas.forEach(function (pregunta) {
            const show = !cursoId || pregunta.getAttribute("data-curso") === cursoId;
            pregunta.style.display = show ? "flex" : "none";
            if (show) visibles += 1;
        });

        if (pregsCountLabel) {
            pregsCountLabel.textContent = visibles + (visibles === 1 ? " pregunta" : " preguntas");
        }
        if (pregsFilteredEmpty) {
            pregsFilteredEmpty.classList.toggle("is-hidden", visibles > 0);
        }

        const qs = cursoId ? "&curso_id=" + encodeURIComponent(cursoId) : "";
        if (linkDocsTop) linkDocsTop.href = baseAdminUrl + "?paso=documentos" + qs;
        if (linkDocsFooter) linkDocsFooter.href = baseAdminUrl + "?paso=documentos" + qs;

        if (pregContextSummary && contextCursoPreg) {
            const opt = contextCursoPreg.options[contextCursoPreg.selectedIndex];
            if (opt && opt.value) {
                const p = opt.getAttribute("data-pregs") || "0";
                const pt = opt.getAttribute("data-puntaje") || "70";
                pregContextSummary.textContent = p + " preguntas · aprobación " + pt + "%";
            } else {
                pregContextSummary.textContent = preguntas.length + " preguntas totales";
            }
        }
    }

    if (contextCursoPreg || selectCurso) {
        const initialPregCurso = (contextCursoPreg && contextCursoPreg.value) || (selectCurso && selectCurso.value) || "";
        aplicarFiltroPreguntas(initialPregCurso);

        if (contextCursoPreg) {
            contextCursoPreg.addEventListener("change", function () {
                const val = contextCursoPreg.value;
                if (selectCurso) selectCurso.value = val;
                aplicarFiltroPreguntas(val);
            });
        }
        if (selectCurso) {
            selectCurso.addEventListener("change", function () {
                const val = selectCurso.value;
                if (contextCursoPreg) contextCursoPreg.value = val;
                aplicarFiltroPreguntas(val);
            });
        }
    }

    /* --- Menú móvil --- */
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
