<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/security.php';

requireIntranet();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Documento de curso no encontrado.');
}

$pdo = db();
$stmt = $pdo->prepare('SELECT archivo, nombre_original FROM campus_curso_documentos WHERE id = ? AND activo = 1 LIMIT 1');
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc || empty($doc['archivo'])) {
    http_response_code(404);
    exit('Documento no disponible.');
}

serveProtectedDocument((string)$doc['archivo'], (string)($doc['nombre_original'] ?: basename((string)$doc['archivo'])));
