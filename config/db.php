<?php
$serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$esLocal = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
    || str_starts_with($httpHost, 'localhost')
    || str_starts_with($httpHost, '127.0.0.1');

$host = "localhost";
if ($esLocal) {
    $dbname = "hospital_curepto_1";
    $user = "root";
    $pass = "";
} else {
    $dbname = "hospita2_hospital_curepto_1";
    $user = "hospita2_admin";
    $pass = "Hospital2026";
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>