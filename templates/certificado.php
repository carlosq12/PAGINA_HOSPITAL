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

$runUsuario = $_SESSION["usuario_run"] ?? "No disponible";
$idCertificado = intval($_GET["id"] ?? 0);

if ($idCertificado <= 0) {
    header("Location: " . BASE_URL . "/campus.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT cert.*, c.titulo, c.descripcion
    FROM campus_certificados cert
    INNER JOIN campus_cursos c ON cert.curso_id = c.id
    WHERE cert.id = :id
    AND cert.usuario_run = :usuario_run
    LIMIT 1
");

$stmt->execute([
    ":id" => $idCertificado,
    ":usuario_run" => $runUsuario
]);

$certificado = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$certificado) {
    header("Location: " . BASE_URL . "/campus.php");
    exit;
}

$fechaEmision = date("d/m/Y", strtotime($certificado["fecha_emision"]));
$codigo = $certificado["codigo_certificado"] ?? "SIN-CODIGO";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado - <?= e($certificado["titulo"]); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="<?= BASE_URL ?>/src/css/certificado.css">
</head>

<body>

<div class="cert-page">

    <div class="certificado">

        <div class="cert-header">
            <img src="<?= BASE_URL ?>/src/img/logo_hospital.png" alt="Hospital de Curepto">
            <h1>Certificado de Aprobación</h1>
            <p>Campus Virtual - Hospital de Curepto</p>
        </div>

        <div class="cert-body">
            <p class="intro">Se certifica que:</p>

            <h2><?= e(ucwords($certificado["usuario_nombre"])); ?></h2>

            <p class="run">RUN: <?= e($certificado["usuario_run"]); ?></p>

            <p class="texto">
                Ha aprobado satisfactoriamente el curso:
            </p>

            <h3><?= e($certificado["titulo"]); ?></h3>

            <p class="fecha">
                Emitido con fecha <?= e($fechaEmision); ?>
            </p>
        </div>

        <div class="cert-footer">
            <div>
                <strong>Código de certificado</strong>
                <span><?= e($codigo); ?></span>
            </div>

            <div class="firma">
                <span></span>
                <strong>Hospital de Curepto</strong>
                <small>Campus Virtual Institucional</small>
            </div>
        </div>

    </div>

    <div class="cert-actions">
        <a href="<?= BASE_URL ?>/campus.php">← Volver al Campus</a>
        <button onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

</div>

</body>
</html>