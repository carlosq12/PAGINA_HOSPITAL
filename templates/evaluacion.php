<?php
session_start();

error_reporting(E_ALL);
ini_set("display_errors", "1");
ini_set("display_startup_errors", "1");

require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/db.php";
/*
|--------------------------------------------------------------------------
| FUNCIONES
|--------------------------------------------------------------------------
*/

function e($valor)
{
    return htmlspecialchars(
        (string)($valor ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function url_local($ruta)
{
    $ruta = trim((string)$ruta);

    if ($ruta === "") {
        return rtrim(BASE_URL, "/") . "/";
    }

    if (
        strpos($ruta, "http://") === 0 ||
        strpos($ruta, "https://") === 0 ||
        strpos($ruta, "#") === 0
    ) {
        return $ruta;
    }

    return rtrim(BASE_URL, "/") . "/" . ltrim($ruta, "/");
}

function redireccionar($ruta)
{
    header("Location: " . url_local($ruta));
    exit;
}

/*
|--------------------------------------------------------------------------
| VALIDAR SESIÓN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION["usuario_nombre"])) {
    redireccionar("login.php");
}

$nombreUsuario = trim((string)$_SESSION["usuario_nombre"]);
$runUsuario = trim((string)($_SESSION["usuario_run"] ?? ""));

if ($runUsuario === "") {
    $runUsuario = "No disponible";
}

/*
|--------------------------------------------------------------------------
| TOKEN CSRF
|--------------------------------------------------------------------------
*/

if (empty($_SESSION["csrf_evaluacion"])) {
    $_SESSION["csrf_evaluacion"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_evaluacion"];

/*
|--------------------------------------------------------------------------
| OBTENER CURSO
|--------------------------------------------------------------------------
*/

$idCurso = filter_input(
    INPUT_GET,
    "curso",
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1
        ]
    ]
);

if (!$idCurso) {
    redireccionar("campus.php");
}

$errorSistema = "";
$curso = null;
$preguntas = [];
$respuestasPorPregunta = [];
$intentosUsados = 0;
$intentosMaximos = 3;
$bloqueado = false;
$yaAprobado = false;
$resultado = null;

try {
    $stmt = $pdo->prepare("
        SELECT
            c.*,
            cat.nombre AS categoria_nombre,
            cat.icono AS categoria_icono
        FROM campus_cursos c
        LEFT JOIN campus_categorias cat
            ON cat.id = c.categoria_id
        WHERE c.id = :id
          AND c.activo = 1
        LIMIT 1
    ");

    $stmt->execute([
        ":id" => $idCurso
    ]);

    $curso = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$curso) {
        redireccionar("campus.php");
    }

    /*
    |--------------------------------------------------------------------------
    | INTENTOS REALIZADOS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM campus_resultados
        WHERE curso_id = :curso_id
          AND usuario_run = :usuario_run
    ");

    $stmt->execute([
        ":curso_id" => $idCurso,
        ":usuario_run" => $runUsuario
    ]);

    $intentosUsados = (int)$stmt->fetchColumn();

    $intentosMaximos = isset($curso["intentos_maximos"])
        ? max(1, (int)$curso["intentos_maximos"])
        : 3;

    /*
    |--------------------------------------------------------------------------
    | VERIFICAR SI YA APROBÓ
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM campus_resultados
        WHERE curso_id = :curso_id
          AND usuario_run = :usuario_run
          AND aprobado = 1
    ");

    $stmt->execute([
        ":curso_id" => $idCurso,
        ":usuario_run" => $runUsuario
    ]);

    $yaAprobado = (int)$stmt->fetchColumn() > 0;

    $bloqueado = $intentosUsados >= $intentosMaximos;

    /*
    |--------------------------------------------------------------------------
    | OBTENER PREGUNTAS
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            id,
            curso_id,
            pregunta,
            tipo,
            orden,
            activo
        FROM campus_preguntas
        WHERE curso_id = :curso_id
          AND activo = 1
        ORDER BY orden ASC, id ASC
    ");

    $stmt->execute([
        ":curso_id" => $idCurso
    ]);

    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | OBTENER TODAS LAS RESPUESTAS
    |--------------------------------------------------------------------------
    */

    if (!empty($preguntas)) {
        $idsPreguntas = array_column($preguntas, "id");
        $marcadores = implode(
            ",",
            array_fill(0, count($idsPreguntas), "?")
        );

        $stmt = $pdo->prepare("
            SELECT
                id,
                pregunta_id,
                respuesta,
                correcta,
                orden
            FROM campus_respuestas
            WHERE pregunta_id IN ($marcadores)
            ORDER BY pregunta_id ASC, orden ASC, id ASC
        ");

        $stmt->execute($idsPreguntas);

        $todasLasRespuestas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($preguntas as $pregunta) {
            $respuestasPorPregunta[(int)$pregunta["id"]] = [];
        }

        foreach ($todasLasRespuestas as $respuesta) {
            $preguntaId = (int)$respuesta["pregunta_id"];

            $respuestasPorPregunta[$preguntaId][] = $respuesta;
        }
    }
} catch (Throwable $e) {
    error_log(
        "Error al cargar evaluacion.php: " .
        $e->getMessage()
    );

    $errorSistema = "No fue posible cargar la evaluación. Revisa que las tablas del Campus Virtual estén creadas correctamente.";
}

/*
|--------------------------------------------------------------------------
| PROCESAR EVALUACIÓN
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $errorSistema === "" &&
    $curso
) {
    $tokenRecibido = (string)($_POST["csrf_token"] ?? "");

    if (
        $tokenRecibido === "" ||
        !hash_equals($csrfToken, $tokenRecibido)
    ) {
        $errorSistema = "La sesión del formulario expiró. Vuelve a cargar la evaluación.";
    } elseif ($bloqueado) {
        $errorSistema = "Ya utilizaste todos los intentos disponibles.";
    } elseif ($yaAprobado) {
        $errorSistema = "Este curso ya fue aprobado.";
    } elseif (empty($preguntas)) {
        $errorSistema = "Este curso todavía no tiene preguntas disponibles.";
    } else {
        $totalPreguntas = count($preguntas);
        $correctas = 0;
        $detalleRespuestas = [];

        foreach ($preguntas as $pregunta) {
            $preguntaId = (int)$pregunta["id"];

            $respuestaUsuarioId = filter_input(
                INPUT_POST,
                "pregunta_" . $preguntaId,
                FILTER_VALIDATE_INT
            );

            if (!$respuestaUsuarioId) {
                $respuestaUsuarioId = 0;
            }

            $respuestaCorrectaTexto = "";
            $respuestaUsuarioTexto = "Sin respuesta";
            $esCorrecta = false;

            $respuestasPregunta =
                $respuestasPorPregunta[$preguntaId] ?? [];

            foreach ($respuestasPregunta as $respuesta) {
                $respuestaId = (int)$respuesta["id"];
                $respuestaEsCorrecta =
                    (int)$respuesta["correcta"] === 1;

                if ($respuestaEsCorrecta) {
                    $respuestaCorrectaTexto =
                        (string)$respuesta["respuesta"];
                }

                if ($respuestaId === $respuestaUsuarioId) {
                    $respuestaUsuarioTexto =
                        (string)$respuesta["respuesta"];

                    $esCorrecta = $respuestaEsCorrecta;
                }
            }

            if ($esCorrecta) {
                $correctas++;
            }

            $detalleRespuestas[] = [
                "pregunta" => $pregunta["pregunta"],
                "respuesta_usuario" => $respuestaUsuarioTexto,
                "respuesta_correcta" => $respuestaCorrectaTexto,
                "correcta" => $esCorrecta
            ];
        }

        $puntaje = $totalPreguntas > 0
            ? (int)round(($correctas / $totalPreguntas) * 100)
            : 0;

        $puntajeMinimo = isset($curso["puntaje_aprobacion"])
            ? (int)$curso["puntaje_aprobacion"]
            : 70;

        $aprobado = $puntaje >= $puntajeMinimo ? 1 : 0;

        try {
            $pdo->beginTransaction();

            /*
            |--------------------------------------------------------------------------
            | REGISTRAR RESULTADO
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                INSERT INTO campus_resultados
                (
                    curso_id,
                    usuario_run,
                    usuario_nombre,
                    puntaje,
                    aprobado
                )
                VALUES
                (
                    :curso_id,
                    :usuario_run,
                    :usuario_nombre,
                    :puntaje,
                    :aprobado
                )
            ");

            $stmt->execute([
                ":curso_id" => $idCurso,
                ":usuario_run" => $runUsuario,
                ":usuario_nombre" => $nombreUsuario,
                ":puntaje" => $puntaje,
                ":aprobado" => $aprobado
            ]);

            /*
            |--------------------------------------------------------------------------
            | CREAR CERTIFICADO AL APROBAR
            |--------------------------------------------------------------------------
            */

            if ($aprobado === 1) {
                $stmt = $pdo->prepare("
                    SELECT id
                    FROM campus_certificados
                    WHERE curso_id = :curso_id
                      AND usuario_run = :usuario_run
                    LIMIT 1
                ");

                $stmt->execute([
                    ":curso_id" => $idCurso,
                    ":usuario_run" => $runUsuario
                ]);

                $certificadoExistente =
                    $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$certificadoExistente) {
                    $runCodigo = preg_replace(
                        "/[^0-9Kk]/",
                        "",
                        $runUsuario
                    );

                    $codigoCertificado =
                        "CERT-" .
                        $idCurso .
                        "-" .
                        strtoupper($runCodigo) .
                        "-" .
                        date("YmdHis");

                    $stmt = $pdo->prepare("
                        INSERT INTO campus_certificados
                        (
                            curso_id,
                            usuario_run,
                            usuario_nombre,
                            codigo_certificado
                        )
                        VALUES
                        (
                            :curso_id,
                            :usuario_run,
                            :usuario_nombre,
                            :codigo_certificado
                        )
                    ");

                    $stmt->execute([
                        ":curso_id" => $idCurso,
                        ":usuario_run" => $runUsuario,
                        ":usuario_nombre" => $nombreUsuario,
                        ":codigo_certificado" =>
                            $codigoCertificado
                    ]);
                }
            }

            $pdo->commit();

            $intentosUsados++;
            $yaAprobado = $aprobado === 1;
            $bloqueado =
                $intentosUsados >= $intentosMaximos;

            $resultado = [
                "total" => $totalPreguntas,
                "correctas" => $correctas,
                "puntaje" => $puntaje,
                "aprobado" => $aprobado,
                "detalle" => $detalleRespuestas
            ];

            /*
            |--------------------------------------------------------------------------
            | RENOVAR TOKEN
            |--------------------------------------------------------------------------
            */

            $_SESSION["csrf_evaluacion"] =
                bin2hex(random_bytes(32));

            $csrfToken = $_SESSION["csrf_evaluacion"];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Error al guardar evaluación: " .
                $e->getMessage()
            );

            $errorSistema = "No fue posible guardar el resultado de la evaluación. Revisa las tablas campus_resultados y campus_certificados.";
        }
    }
}

$puntajeAprobacion = isset($curso["puntaje_aprobacion"])
    ? (int)$curso["puntaje_aprobacion"]
    : 70;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Evaluación - <?= e($curso["titulo"] ?? "Campus Virtual"); ?>
    </title>

    <link
        rel="stylesheet"
        href="<?= e(url_local("src/css/hospital.css")); ?>"
    >

    <link
        rel="stylesheet"
        href="<?= e(url_local("src/css/intranet.css")); ?>"
    >

    <link
        rel="stylesheet"
        href="<?= e(url_local("src/css/campus.css")); ?>"
    >

    <link
        rel="stylesheet"
        href="<?= e(url_local("src/css/evaluacion.css")); ?>"
    >
</head>

<body>

<header class="topbar intranet-topbar">
    <div class="container intranet-nav">

        <a
            href="<?= e(url_local(
                "curso.php?id=" . (int)$idCurso
            )); ?>"
            class="brand intranet-brand"
        >
            <img
                class="brand-img"
                src="<?= e(url_local(
                    "src/img/logo_hospital.png"
                )); ?>"
                alt="Hospital de Curepto"
            >
        </a>

        <h2 class="intranet-title">
            EVALUACIÓN
        </h2>

        <a
            href="<?= e(url_local(
                "curso.php?id=" . (int)$idCurso
            )); ?>"
            class="intranet-logout"
        >
            ← Volver al curso
        </a>

    </div>
</header>

<main class="evaluacion-main">

    <?php if ($errorSistema !== ""): ?>

        <section class="container evaluacion-layout">
            <div class="evaluacion-card">

                <h2>No fue posible abrir la evaluación</h2>

                <p>
                    <?= e($errorSistema); ?>
                </p>

                <a
                    href="<?= e(url_local(
                        "curso.php?id=" . (int)$idCurso
                    )); ?>"
                    class="eval-btn-primary"
                >
                    Volver al curso
                </a>

            </div>
        </section>

    <?php else: ?>

        <section class="container evaluacion-hero">

            <div>
                <span class="evaluacion-tag">
                    <?= e(
                        !empty($curso["categoria_icono"])
                            ? $curso["categoria_icono"]
                            : "📚"
                    ); ?>

                    <?= e(
                        !empty($curso["categoria_nombre"])
                            ? $curso["categoria_nombre"]
                            : "Campus Virtual"
                    ); ?>
                </span>

                <h1>
                    <?= e($curso["titulo"]); ?>
                </h1>

                <p>
                    Responde la evaluación para completar el curso.

                    Puntaje mínimo de aprobación:

                    <strong>
                        <?= $puntajeAprobacion; ?>%
                    </strong>

                    <br>

                    Intentos usados:

                    <strong>
                        <?= $intentosUsados; ?>
                        de
                        <?= $intentosMaximos; ?>
                    </strong>
                </p>
            </div>

            <div class="evaluacion-user-card">
                <span>Funcionario/a</span>

                <strong>
                    <?= e(ucwords($nombreUsuario)); ?>
                </strong>

                <small>
                    RUN: <?= e($runUsuario); ?>
                </small>
            </div>

        </section>

        <section class="container evaluacion-layout">

            <?php if ($resultado): ?>

                <div
                    class="resultado-card <?= $resultado["aprobado"]
                        ? "aprobado"
                        : "reprobado"; ?>"
                >

                    <span class="resultado-icon">
                        <?= $resultado["aprobado"]
                            ? "🏆"
                            : "📌"; ?>
                    </span>

                    <h2>
                        <?= $resultado["aprobado"]
                            ? "Evaluación aprobada"
                            : "Evaluación no aprobada"; ?>
                    </h2>

                    <p>
                        Respuestas correctas:

                        <strong>
                            <?= (int)$resultado["correctas"]; ?>
                            de
                            <?= (int)$resultado["total"]; ?>
                        </strong>
                    </p>

                    <p>
                        Intentos usados:

                        <strong>
                            <?= $intentosUsados; ?>
                            de
                            <?= $intentosMaximos; ?>
                        </strong>
                    </p>

                    <div class="resultado-puntaje">
                        <?= (int)$resultado["puntaje"]; ?>%
                    </div>

                    <div class="detalle-evaluacion">

                        <h3>Revisión de respuestas</h3>

                        <?php foreach (
                            $resultado["detalle"] as $indice => $item
                        ): ?>

                            <div
                                class="detalle-pregunta <?= $item["correcta"]
                                    ? "ok"
                                    : "error"; ?>"
                            >
                                <strong>
                                    Pregunta <?= $indice + 1; ?>:
                                </strong>

                                <p>
                                    <?= e($item["pregunta"]); ?>
                                </p>

                                <small>Tu respuesta:</small>

                                <p>
                                    <?= e(
                                        $item["respuesta_usuario"]
                                    ); ?>
                                </p>

                                <small>
                                    Respuesta correcta:
                                </small>

                                <p>
                                    <?= e(
                                        $item["respuesta_correcta"]
                                    ); ?>
                                </p>
                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="resultado-actions">

                        <a
                            href="<?= e(url_local("campus.php")); ?>"
                            class="eval-btn-primary"
                        >
                            Volver al Campus
                        </a>

                        <?php if (
                            !$resultado["aprobado"] &&
                            $intentosUsados < $intentosMaximos
                        ): ?>

                            <a
                                href="<?= e(url_local(
                                    "evaluacion.php?curso=" .
                                    (int)$idCurso
                                )); ?>"
                                class="eval-btn-secondary"
                            >
                                Reintentar
                            </a>

                        <?php endif; ?>

                        <?php if ($resultado["aprobado"]): ?>

                            <a
                                href="<?= e(url_local(
                                    "certificado.php?curso=" .
                                    (int)$idCurso
                                )); ?>"
                                class="eval-btn-secondary"
                            >
                                Ver certificado
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            <?php elseif ($yaAprobado): ?>

                <div class="evaluacion-card">

                    <h2>Curso aprobado</h2>

                    <p>
                        Ya aprobaste esta evaluación y no necesitas
                        realizarla nuevamente.
                    </p>

                    <a
                        href="<?= e(url_local(
                            "certificado.php?curso=" .
                            (int)$idCurso
                        )); ?>"
                        class="eval-btn-primary"
                    >
                        Ver certificado
                    </a>

                    <a
                        href="<?= e(url_local("campus.php")); ?>"
                        class="eval-btn-secondary"
                    >
                        Volver al Campus
                    </a>

                </div>

            <?php elseif ($bloqueado): ?>

                <div class="evaluacion-card">

                    <h2>Intentos agotados</h2>

                    <p>
                        Ya utilizaste todos los intentos disponibles
                        para esta evaluación.
                    </p>

                    <p>
                        Intentos usados:

                        <strong>
                            <?= $intentosUsados; ?>
                            de
                            <?= $intentosMaximos; ?>
                        </strong>
                    </p>

                    <a
                        href="<?= e(url_local(
                            "curso.php?id=" .
                            (int)$idCurso
                        )); ?>"
                        class="eval-btn-primary"
                    >
                        Volver al curso
                    </a>

                </div>

            <?php elseif (count($preguntas) === 0): ?>

                <div class="evaluacion-card">

                    <h2>Evaluación no disponible</h2>

                    <p>
                        Este curso aún no tiene preguntas registradas.
                    </p>

                    <a
                        href="<?= e(url_local(
                            "curso.php?id=" .
                            (int)$idCurso
                        )); ?>"
                        class="eval-btn-primary"
                    >
                        Volver al curso
                    </a>

                </div>

            <?php else: ?>

                <form
                    method="POST"
                    action="<?= e(url_local(
                        "evaluacion.php?curso=" .
                        (int)$idCurso
                    )); ?>"
                    class="evaluacion-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken); ?>"
                    >

                    <?php foreach (
                        $preguntas as $indice => $pregunta
                    ): ?>

                        <?php
                        $preguntaId =
                            (int)$pregunta["id"];

                        $opciones =
                            $respuestasPorPregunta[$preguntaId]
                            ?? [];
                        ?>

                        <div class="pregunta-card">

                            <span class="pregunta-numero">
                                Pregunta <?= $indice + 1; ?>
                            </span>

                            <h2>
                                <?= e($pregunta["pregunta"]); ?>
                            </h2>

                            <?php if (empty($opciones)): ?>

                                <p>
                                    Esta pregunta no tiene alternativas
                                    registradas.
                                </p>

                            <?php else: ?>

                                <div class="respuestas-lista">

                                    <?php foreach (
                                        $opciones as $respuesta
                                    ): ?>

                                        <label class="respuesta-opcion">

                                            <input
                                                type="radio"
                                                name="pregunta_<?= $preguntaId; ?>"
                                                value="<?= (int)$respuesta["id"]; ?>"
                                                required
                                            >

                                            <span>
                                                <?= e(
                                                    $respuesta["respuesta"]
                                                ); ?>
                                            </span>

                                        </label>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                    <div class="evaluacion-submit">

                        <button
                            type="submit"
                            class="eval-btn-primary"
                        >
                            Enviar evaluación
                        </button>

                        <a
                            href="<?= e(url_local(
                                "curso.php?id=" .
                                (int)$idCurso
                            )); ?>"
                            class="eval-btn-secondary"
                        >
                            Cancelar
                        </a>

                    </div>

                </form>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

</body>
</html>