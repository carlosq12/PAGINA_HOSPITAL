<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

$user = requireIntranet();
$pdo = db();

$runUsuario = (string)($user['rut'] ?: $user['usuario'] ?: '');
$idCert = (int)($_GET['id'] ?? 0);
$idCurso = (int)($_GET['curso'] ?? 0);

$certificado = null;

if ($idCert > 0) {
    $stmt = $pdo->prepare(
        "SELECT cert.*, DATE_FORMAT(cert.fecha_emision, '%Y-%m-%d') AS fecha_emision_iso, c.titulo
         FROM campus_certificados cert
         INNER JOIN campus_cursos c ON c.id = cert.curso_id
         WHERE cert.id = ? AND (cert.usuario_run = ? OR ? = 'admin')
         LIMIT 1"
    );
    $stmt->execute([$idCert, $runUsuario, (string)$user['rol']]);
    $certificado = $stmt->fetch();
} elseif ($idCurso > 0) {
    $stmt = $pdo->prepare(
        "SELECT cert.*, DATE_FORMAT(cert.fecha_emision, '%Y-%m-%d') AS fecha_emision_iso, c.titulo
         FROM campus_certificados cert
         INNER JOIN campus_cursos c ON c.id = cert.curso_id
         WHERE cert.curso_id = ? AND cert.usuario_run = ?
         ORDER BY cert.id DESC
         LIMIT 1"
    );
    $stmt->execute([$idCurso, $runUsuario]);
    $certificado = $stmt->fetch();
}

if (!$certificado) {
    header('Location: ' . urlLocal('campus.php'));
    exit;
}

$nombreCert = mb_convert_case((string)($certificado['usuario_nombre'] ?: $user['nombre']), MB_CASE_TITLE, 'UTF-8');
$fechaEmision = formatFechaLarga($certificado['fecha_emision_iso'] ?? $certificado['fecha_emision'] ?? '');
$codigo = (string)($certificado['codigo_certificado'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado - <?= e($certificado['titulo']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="<?= e(urlLocal('src/css/certificado.css')) ?>">
    <link rel="stylesheet" href="<?= e(urlLocal('src/css/responsive.css')) ?>">
</head>

<body>

<div class="cert-page">

    <div class="certificado">

        <div class="cert-header">
            <img src="<?= e(urlLocal('src/img/logo_hospital.png')) ?>" alt="Hospital de Curepto">
            <h1>Certificado de Aprobación</h1>
            <p>Campus Virtual - Hospital de Curepto</p>
        </div>

        <div class="cert-body">
            <p class="intro">Se certifica que:</p>

            <h2><?= e($nombreCert) ?></h2>

            <p class="run">RUN: <?= e($certificado['usuario_run']) ?></p>

            <p class="texto">Ha aprobado satisfactoriamente el curso:</p>

            <h3><?= e($certificado['titulo']) ?></h3>

            <p class="fecha">Emitido con fecha <?= e($fechaEmision) ?></p>
        </div>

        <div class="cert-footer">
            <div>
                <strong>Código de certificado</strong>
                <span><?= e($codigo) ?></span>
            </div>

            <div class="firma">
                <span></span>
                <strong>Hospital de Curepto</strong>
                <small>Campus Virtual Institucional</small>
            </div>
        </div>

    </div>

    <div class="cert-actions">
        <a href="<?= e(urlLocal('campus.php')) ?>">← Volver al Campus</a>
        <button onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

</div>

</body>
</html>
