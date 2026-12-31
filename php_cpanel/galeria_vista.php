<?php
declare(strict_types=1);

require_once __DIR__ . '/src/config/conexion.php';
require_once __DIR__ . '/src/config/helpers.php';
require_once __DIR__ . '/src/config/security.php';

sendSecurityHeaders();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

if (!verifySameOrigin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Origen no permitido']);
    exit;
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

$pdo = db();

if (!tablaTieneColumna($pdo, 'galeria', 'vistas')) {
    echo json_encode(['id' => $id, 'vistas' => 0]);
    exit;
}

$upd = $pdo->prepare('UPDATE galeria SET vistas = COALESCE(vistas, 0) + 1 WHERE id = ? AND activo = 1');
$upd->execute([$id]);

$sel = $pdo->prepare('SELECT COALESCE(vistas, 0) AS vistas FROM galeria WHERE id = ? AND activo = 1 LIMIT 1');
$sel->execute([$id]);
$row = $sel->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'Fotografía no encontrada']);
    exit;
}

echo json_encode([
    'id' => $id,
    'vistas' => (int)$row['vistas'],
]);
