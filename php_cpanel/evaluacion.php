<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

$user = requireIntranet();
$pdo = db();

$idCurso = (int)($_GET['curso'] ?? $_GET['id'] ?? 0);
$nombreUsuario = mb_convert_case((string)($user['nombre'] ?: $user['usuario'] ?: 'Funcionario'), MB_CASE_TITLE, 'UTF-8');
$runUsuario = (string)($user['rut'] ?: $user['usuario'] ?: 'Sin RUN');

$errorSistema = '';
$curso = null;
$preguntas = [];
$respuestasPorPregunta = [];
$puntajeAprobacion = 70;
$intentosMaximos = 3;
$intentosUsados = 0;
$yaAprobado = false;
$bloqueado = false;
$resultado = null;

if ($idCurso <= 0) {
    $errorSistema = 'No se especificó un curso válido.';
} else {
    $stmtCurso = $pdo->prepare(
        'SELECT c.*, cat.nombre AS categoria_nombre
         FROM campus_cursos c
         LEFT JOIN campus_categorias cat ON cat.id = c.categoria_id
         WHERE c.id = ? AND c.activo = 1
         LIMIT 1'
    );
    $stmtCurso->execute([$idCurso]);
    $curso = $stmtCurso->fetch();

    if (!$curso) {
        $errorSistema = 'El curso solicitado no existe o no está activo.';
    } else {
        $puntajeAprobacion = max(1, min(100, (int)($curso['puntaje_aprobacion'] ?: 70)));
        $intentosMaximos = max(1, (int)($curso['intentos_maximos'] ?: 3));

        $stmtIntentos = $pdo->prepare('SELECT puntaje, aprobado FROM campus_resultados WHERE curso_id = ? AND usuario_run = ?');
        $stmtIntentos->execute([$idCurso, $runUsuario]);
        $prevResultados = $stmtIntentos->fetchAll();

        $intentosUsados = count($prevResultados);
        foreach ($prevResultados as $pr) {
            if ((int)($pr['aprobado'] ?? 0) === 1) {
                $yaAprobado = true;
                break;
            }
        }
        $bloqueado = !$yaAprobado && $intentosUsados >= $intentosMaximos;

        $stmtPreg = $pdo->prepare('SELECT id, pregunta, tipo, orden FROM campus_preguntas WHERE curso_id = ? AND activo = 1 ORDER BY orden ASC, id ASC');
        $stmtPreg->execute([$idCurso]);
        $preguntas = $stmtPreg->fetchAll();

        if (!empty($preguntas)) {
            $pregIds = array_map(static fn(array $p): int => (int)$p['id'], $preguntas);
            $placeholders = implode(',', array_fill(0, count($pregIds), '?'));
            $stmtResp = $pdo->prepare("SELECT id, pregunta_id, respuesta, correcta, orden FROM campus_respuestas WHERE pregunta_id IN ($placeholders) ORDER BY orden ASC, id ASC");
            $stmtResp->execute($pregIds);
            foreach ($stmtResp->fetchAll() as $resp) {
                $respuestasPorPregunta[(int)$resp['pregunta_id']][] = $resp;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$yaAprobado && !$bloqueado && !empty($preguntas)) {
            requireCsrfPost();

            $correctas = 0;
            $total = count($preguntas);
            $detalle = [];

            foreach ($preguntas as $p) {
                $pid = (int)$p['id'];
                $opciones = $respuestasPorPregunta[$pid] ?? [];
                $selectedId = (int)($_POST['pregunta_' . $pid] ?? 0);

                $respUsuarioTxt = 'Sin respuesta';
                $respCorrectaTxt = 'No definida';
                $esCorrecta = false;

                foreach ($opciones as $op) {
                    if ((int)$op['correcta'] === 1) {
                        $respCorrectaTxt = (string)$op['respuesta'];
                    }
                    if ((int)$op['id'] === $selectedId) {
                        $respUsuarioTxt = (string)$op['respuesta'];
                        if ((int)$op['correcta'] === 1) {
                            $esCorrecta = true;
                        }
                    }
                }

                if ($esCorrecta) {
                    $correctas++;
                }

                $detalle[] = [
                    'pregunta' => (string)$p['pregunta'],
                    'respuesta_usuario' => $respUsuarioTxt,
                    'respuesta_correcta' => $respCorrectaTxt,
                    'correcta' => $esCorrecta,
                ];
            }

            $puntaje = $total > 0 ? (int)round(($correctas / $total) * 100) : 0;
            $aprobado = $puntaje >= $puntajeAprobacion;

            $insRes = $pdo->prepare(
                'INSERT INTO campus_resultados (curso_id, usuario_run, usuario_nombre, puntaje, aprobado, fecha_realizacion) VALUES (?, ?, ?, ?, ?, NOW())'
            );
            $insRes->execute([$idCurso, $runUsuario, $nombreUsuario, $puntaje, $aprobado ? 1 : 0]);
            $intentosUsados++;

            if ($aprobado) {
                $chkCert = $pdo->prepare('SELECT id FROM campus_certificados WHERE curso_id = ? AND usuario_run = ? LIMIT 1');
                $chkCert->execute([$idCurso, $runUsuario]);
                if (!$chkCert->fetch()) {
                    $codigo = sprintf('HC-%d-%s-%s', $idCurso, date('Y'), strtoupper(bin2hex(random_bytes(3))));
                    $insCert = $pdo->prepare(
                        'INSERT INTO campus_certificados (curso_id, usuario_run, usuario_nombre, codigo_certificado, fecha_emision) VALUES (?, ?, ?, ?, NOW())'
                    );
                    $insCert->execute([$idCurso, $runUsuario, $nombreUsuario, $codigo]);
                }
            }

            $resultado = [
                'correctas' => $correctas,
                'total' => $total,
                'puntaje' => $puntaje,
                'aprobado' => $aprobado,
                'detalle' => $detalle,
            ];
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
    <title>Evaluación - <?= e($curso ? $curso['titulo'] : 'Campus Virtual') ?></title>

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/hospital.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/intranet.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/campus.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/evaluacion.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/intranet_modern.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/campus_modern.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
</head>

<body>

<header class="topbar intranet-topbar">
    <div class="container intranet-nav">

        <a href="<?= e(urlLocal('curso.php?id=' . $idCurso)) ?>" class="brand intranet-brand">
            <img class="brand-img" src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="Hospital de Curepto">
            <h2 class="intranet-title">Evaluación</h2>
        </a>

        <nav class="intranet-desktop-links" aria-label="Navegación de evaluación">
            <a href="<?= e(urlLocal('campus.php')) ?>">Campus Virtual</a>
            <a href="<?= e(urlLocal('intranet.php')) ?>">Intranet</a>
        </nav>

        <a href="<?= e(urlLocal('curso.php?id=' . $idCurso)) ?>" class="intranet-logout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Volver al curso</span>
        </a>

        <button type="button"
                class="intranet-menu-toggle"
                id="intranetMenuToggle"
                aria-label="Abrir menú"
                aria-expanded="false">
            ☰
        </button>

        <nav class="intranet-mobile-drawer" id="intranetMobileDrawer">
            <a href="<?= e(urlLocal('curso.php?id=' . $idCurso)) ?>">Volver al curso</a>
            <a href="<?= e(urlLocal('campus.php')) ?>">Campus Virtual</a>
            <a href="<?= e(urlLocal('intranet.php')) ?>">Intranet</a>
        </nav>

    </div>
</header>

<main class="evaluacion-main">

    <?php if ($errorSistema !== ''): ?>

        <section class="container evaluacion-layout">
            <div class="evaluacion-card">
                <h2>No fue posible abrir la evaluación</h2>
                <p><?= e($errorSistema) ?></p>
                <a href="<?= e(urlLocal('campus.php')) ?>" class="eval-btn-primary">Volver al Campus</a>
            </div>
        </section>

    <?php else: ?>

        <section class="container evaluacion-hero">

            <div>
                <span class="evaluacion-tag">
                    Evaluación · <?= e($curso['categoria_nombre'] ?: 'Campus Virtual') ?>
                </span>

                <h1><?= e($curso['titulo']) ?></h1>

                <p>
                    Responde la evaluación para completar el curso.
                    Puntaje mínimo de aprobación:
                    <strong><?= $puntajeAprobacion ?>%</strong>
                    <br>
                    Intentos usados:
                    <strong><?= $intentosUsados ?> de <?= $intentosMaximos ?></strong>
                </p>
            </div>

            <div class="evaluacion-user-card">
                <span>Funcionario/a</span>
                <strong><?= e($nombreUsuario) ?></strong>
                <small>RUN: <?= e($runUsuario) ?></small>
            </div>

        </section>

        <section class="container evaluacion-layout">

            <?php if ($resultado !== null): ?>

                <div class="resultado-card <?= $resultado['aprobado'] ? 'aprobado' : 'reprobado' ?>">

                    <span class="resultado-icon"><?= $resultado['aprobado'] ? '🏆' : '📌' ?></span>

                    <h2><?= $resultado['aprobado'] ? 'Evaluación aprobada' : 'Evaluación no aprobada' ?></h2>

                    <p>
                        Respuestas correctas:
                        <strong><?= (int)$resultado['correctas'] ?> de <?= (int)$resultado['total'] ?></strong>
                    </p>

                    <p>
                        Intentos usados:
                        <strong><?= $intentosUsados ?> de <?= $intentosMaximos ?></strong>
                    </p>

                    <div class="resultado-puntaje"><?= (int)$resultado['puntaje'] ?>%</div>

                    <div class="detalle-evaluacion">

                        <h3>Revisión de respuestas</h3>

                        <?php foreach ($resultado['detalle'] as $indice => $item): ?>
                            <div class="detalle-pregunta <?= $item['correcta'] ? 'ok' : 'error' ?>">
                                <strong>Pregunta <?= (int)($indice + 1) ?>:</strong>
                                <p><?= e($item['pregunta']) ?></p>

                                <small>Tu respuesta:</small>
                                <p><?= e($item['respuesta_usuario']) ?></p>

                                <small>Respuesta correcta:</small>
                                <p><?= e($item['respuesta_correcta']) ?></p>
                            </div>
                        <?php endforeach; ?>

                    </div>

                    <div class="resultado-actions">

                        <a href="<?= e(urlLocal('campus.php')) ?>" class="eval-btn-primary">Volver al Campus</a>

                        <?php if (!$resultado['aprobado'] && $intentosUsados < $intentosMaximos): ?>
                            <a href="<?= e(urlLocal('evaluacion.php?curso=' . $idCurso)) ?>" class="eval-btn-secondary">Reintentar</a>
                        <?php endif; ?>

                        <?php if ($resultado['aprobado']): ?>
                            <a href="<?= e(urlLocal('certificado.php?curso=' . $idCurso)) ?>" class="eval-btn-secondary">Ver certificado</a>
                        <?php endif; ?>

                    </div>

                </div>

            <?php elseif ($yaAprobado): ?>

                <div class="evaluacion-card">
                    <h2>Curso aprobado</h2>
                    <p>Ya aprobaste esta evaluación y no necesitas realizarla nuevamente.</p>

                    <a href="<?= e(urlLocal('certificado.php?curso=' . $idCurso)) ?>" class="eval-btn-primary">Ver certificado</a>
                    <a href="<?= e(urlLocal('campus.php')) ?>" class="eval-btn-secondary">Volver al Campus</a>
                </div>

            <?php elseif ($bloqueado): ?>

                <div class="evaluacion-card">
                    <h2>Intentos agotados</h2>
                    <p>Ya utilizaste todos los intentos disponibles para esta evaluación.</p>
                    <p>
                        Intentos usados:
                        <strong><?= $intentosUsados ?> de <?= $intentosMaximos ?></strong>
                    </p>

                    <a href="<?= e(urlLocal('curso.php?id=' . $idCurso)) ?>" class="eval-btn-primary">Volver al curso</a>
                </div>

            <?php elseif (empty($preguntas)): ?>

                <div class="evaluacion-card">
                    <h2>Evaluación no disponible</h2>
                    <p>Este curso aún no tiene preguntas registradas.</p>

                    <a href="<?= e(urlLocal('curso.php?id=' . $idCurso)) ?>" class="eval-btn-primary">Volver al curso</a>
                </div>

            <?php else: ?>

                <form method="POST" action="<?= e(urlLocal('evaluacion.php?curso=' . $idCurso)) ?>" class="evaluacion-form">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <?php foreach ($preguntas as $indice => $pregunta):
                        $opciones = $respuestasPorPregunta[(int)$pregunta['id']] ?? [];
                    ?>
                        <div class="pregunta-card">

                            <span class="pregunta-numero">Pregunta <?= (int)($indice + 1) ?></span>

                            <h2><?= e($pregunta['pregunta']) ?></h2>

                            <?php if (empty($opciones)): ?>
                                <p>Esta pregunta no tiene alternativas registradas.</p>
                            <?php else: ?>
                                <div class="respuestas-lista">
                                    <?php foreach ($opciones as $respuesta): ?>
                                        <label class="respuesta-opcion">
                                            <input
                                                type="radio"
                                                name="pregunta_<?= (int)$pregunta['id'] ?>"
                                                value="<?= (int)$respuesta['id'] ?>"
                                                required
                                            >
                                            <span><?= e($respuesta['respuesta']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                        </div>
                    <?php endforeach; ?>

                    <div class="evaluacion-submit">
                        <button type="submit" class="eval-btn-primary">Enviar evaluación</button>
                        <a href="<?= e(urlLocal('curso.php?id=' . $idCurso)) ?>" class="eval-btn-secondary">Cancelar</a>
                    </div>

                </form>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.getElementById("intranetMenuToggle");
    const drawer = document.getElementById("intranetMobileDrawer");
    if (!toggle || !drawer) return;

    function cerrar() {
        drawer.classList.remove("menu-open");
        toggle.textContent = "☰";
        toggle.setAttribute("aria-label", "Abrir menú");
        toggle.setAttribute("aria-expanded", "false");
    }

    toggle.addEventListener("click", function (e) {
        e.stopPropagation();
        const abierto = drawer.classList.toggle("menu-open");
        toggle.textContent = abierto ? "✕" : "☰";
        toggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú");
        toggle.setAttribute("aria-expanded", abierto ? "true" : "false");
    });

    drawer.querySelectorAll("a").forEach(function (a) { a.addEventListener("click", cerrar); });
    drawer.addEventListener("click", function (e) { e.stopPropagation(); });
    document.addEventListener("click", cerrar);
    window.addEventListener("resize", function () {
        if (window.innerWidth > 1024) cerrar();
    });
});
</script>
</body>
</html>
