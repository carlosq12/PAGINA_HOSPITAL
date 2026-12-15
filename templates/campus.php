<?php
session_start();

require_once __DIR__ . "/../config/app.php";

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["usuario_nombre"])) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

function e($valor) {
    return htmlspecialchars($valor ?? "", ENT_QUOTES, "UTF-8");
}

$nombreUsuario = $_SESSION["usuario_nombre"];
$runUsuario = $_SESSION["usuario_run"] ?? "No disponible";

date_default_timezone_set("America/Santiago");
$fechaActual = date("d/m/Y");

$categorias = $pdo->query("
    SELECT *
    FROM campus_categorias
    WHERE activo = 1
    ORDER BY orden ASC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$cursos = $pdo->query("
    SELECT c.*, cat.nombre AS categoria_nombre, cat.icono AS categoria_icono
    FROM campus_cursos c
    LEFT JOIN campus_categorias cat ON c.categoria_id = cat.id
    WHERE c.activo = 1
    ORDER BY c.orden ASC, c.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT r.*, c.titulo
    FROM campus_resultados r
    INNER JOIN campus_cursos c ON r.curso_id = c.id
    WHERE r.usuario_run = :run
    ORDER BY r.fecha_realizacion DESC
");
$stmt->execute([":run" => $runUsuario]);
$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmtCert = $pdo->prepare("
    SELECT cert.*, c.titulo
    FROM campus_certificados cert
    INNER JOIN campus_cursos c ON cert.curso_id = c.id
    WHERE cert.usuario_run = :run
    ORDER BY cert.fecha_emision DESC
");
$stmtCert->execute([":run" => $runUsuario]);
$certificados = $stmtCert->fetchAll(PDO::FETCH_ASSOC);

$cursosAprobadosIds = [];

foreach ($resultados as $r) {
    if (!empty($r["aprobado"])) {
        $cursosAprobadosIds[] = $r["curso_id"];
    }
}

$cursosAprobadosIds = array_unique($cursosAprobadosIds);

$cursosActivos = [];

foreach ($cursos as $curso) {
    if (!in_array($curso["id"], $cursosAprobadosIds)) {
        $cursosActivos[] = $curso;
    }
}

$totalCursos = count($cursos);
$totalActivos = count($cursosActivos);
$totalAprobados = count($cursosAprobadosIds);
$totalCertificados = count($certificados);
$avanceGeneral = $totalCursos > 0 ? round(($totalAprobados / $totalCursos) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Virtual - Hospital de Curepto</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/hospital.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/intranet.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/campus.css">
</head>

<body>

<header class="topbar intranet-topbar">
    <div class="container intranet-nav">
        <a href="<?= BASE_URL ?>/intranet.php" class="brand intranet-brand">
            <img class="brand-img" src="<?= BASE_URL ?>/src/img/logo_hospital.png" alt="Hospital de Curepto">
        </a>

        <h2 class="intranet-title">CAMPUS VIRTUAL</h2>

        <a href="<?= BASE_URL ?>/intranet.php" class="intranet-logout">← Volver a Intranet</a>
    </div>
</header>

<main class="campus-main">

    <section class="container campus-hero-modern">
        <div>
            <span class="campus-pill">Capacitación funcionaria</span>

            <h1>
                Bienvenido/a, <?= e(ucwords($nombreUsuario)); ?> 👋
            </h1>

            <div class="campus-hero-actions">
                <a href="#aprendizaje" class="campus-btn-primary">Continuar aprendizaje</a>
                <a href="#catalogo" class="campus-btn-secondary">Ver catálogo</a>
            </div>
        </div>

        <div class="campus-profile-card">
            <span>Funcionario/a</span>
            <strong><?= e(ucwords($nombreUsuario)); ?></strong>
            <small>RUN: <?= e($runUsuario); ?></small>
            <small>Fecha: <?= e($fechaActual); ?></small>
        </div>
    </section>

    <section class="container campus-kpis">
        <div class="campus-kpi">
            <span>📚 Cursos activos</span>
            <strong><?= $totalActivos; ?></strong>
        </div>

        <div class="campus-kpi">
            <span>🏆 Cursos aprobados</span>
            <strong><?= $totalAprobados; ?></strong>
        </div>

        <div class="campus-kpi">
            <span>📜 Certificados</span>
            <strong><?= $totalCertificados; ?></strong>
        </div>

        <div class="campus-kpi">
            <span>⭐ Avance general</span>
            <strong><?= $avanceGeneral; ?>%</strong>
        </div>
    </section>

    <section class="container campus-layout" id="aprendizaje">

        <div class="campus-learning">
            <div class="campus-section-title">
                <h2>Mi aprendizaje</h2>
                <p>Continúa tus cursos activos y revisa tu avance.</p>
            </div>

            <?php if (count($cursosActivos) > 0): ?>

                <?php foreach ($cursosActivos as $curso): ?>
                    <div class="learning-card">
                        <div class="learning-icon">
                            <?= e($curso["categoria_icono"] ?? "📚"); ?>
                        </div>

                        <div class="learning-content">
                            <span class="learning-tag">
                                <?= e($curso["categoria_nombre"] ?? "Disponible"); ?>
                            </span>

                            <h3><?= e($curso["titulo"]); ?></h3>

                            <p>
                                <?= e($curso["descripcion"] ?? "Curso disponible para realizar."); ?>
                            </p>

                            <div class="campus-progress">
                                <div class="campus-progress-info">
                                    <span>Avance</span>
                                    <strong>0%</strong>
                                </div>

                                <div class="campus-progress-bar">
                                    <div style="width:0%;"></div>
                                </div>
                            </div>
                        </div>

                        <a href="<?= BASE_URL ?>/curso.php?id=<?= (int)$curso["id"]; ?>" class="campus-btn-secondary small">
                            Comenzar
                        </a>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="learning-card">
                    <div class="learning-icon">✅</div>

                    <div class="learning-content">
                        <span class="learning-tag">Sin pendientes</span>
                        <h3>No tienes cursos pendientes</h3>
                        <p>Actualmente no hay cursos disponibles para realizar.</p>
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <aside class="campus-achievements">
            <div class="campus-section-title">
                <h2>Mis logros</h2>
                <p>Resumen de avance funcionario.</p>
            </div>

            <div class="achievement-card">
                <span>🏆</span>
                <div>
                    <strong><?= $totalAprobados; ?> cursos aprobados</strong>
                    <small>Avance institucional registrado</small>
                </div>
            </div>

            <div class="achievement-card">
                <span>📜</span>
                <div>
                    <strong><?= $totalCertificados; ?> certificados</strong>
                    <small>Disponibles luego de aprobar cursos</small>
                </div>
            </div>

            <div class="achievement-card">
                <span>⭐</span>
                <div>
                    <strong><?= $avanceGeneral; ?>% avance general</strong>
                    <small>Continúa para completar tu ruta</small>
                </div>
            </div>
        </aside>

    </section>

    <section class="container campus-catalog" id="catalogo">
        <div class="campus-section-title">
            <h2>Catálogo de capacitación</h2>
            <p>Explora las áreas de aprendizaje disponibles.</p>
        </div>

        <div class="catalog-grid">
            <?php if (count($categorias) > 0): ?>

                <?php foreach ($categorias as $cat): ?>
                    <a href="#aprendizaje" class="catalog-card">
                        <span><?= e($cat["icono"] ?? "📚"); ?></span>
                        <h3><?= e($cat["nombre"]); ?></h3>
                        <p><?= e($cat["descripcion"] ?? ""); ?></p>
                    </a>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="catalog-card">
                    <span>📚</span>
                    <h3>Sin categorías</h3>
                    <p>Aún no existen categorías activas en el campus.</p>
                </div>

            <?php endif; ?>
        </div>
    </section>

    <section class="container campus-certificates">
        <div class="campus-section-title">
            <h2>Mis certificados</h2>
            <p>Certificados disponibles luego de aprobar capacitaciones.</p>
        </div>

        <div class="certificate-list">

            <?php if (count($certificados) > 0): ?>

                <?php foreach ($certificados as $cert): ?>
                    <div class="certificate-item">
                        <span>📄</span>

                        <div>
                            <strong><?= e($cert["titulo"]); ?></strong>
                            <small>
                                Emitido: <?= date("d/m/Y", strtotime($cert["fecha_emision"])); ?>
                            </small>
                        </div>

                        <div class="certificate-actions">
                            <a href="<?= BASE_URL ?>/certificado.php?id=<?= (int)$cert["id"]; ?>" target="_blank">Ver</a>
                            <a href="<?= BASE_URL ?>/certificado.php?id=<?= (int)$cert["id"]; ?>" target="_blank">Descargar</a>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>

                <div class="certificate-item">
                    <span>📄</span>

                    <div>
                        <strong>Sin certificados disponibles</strong>
                        <small>Cuando apruebes cursos, aparecerán aquí.</small>
                    </div>

                    <a href="#aprendizaje">Ver cursos</a>
                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

</body>
</html>