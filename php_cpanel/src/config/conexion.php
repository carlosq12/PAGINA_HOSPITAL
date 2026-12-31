<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Retorna la conexión PDO singleton configurada para MySQL UTF-8mb4.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (DB_NAME === '' || DB_USER === '') {
        $legacyDb = __DIR__ . '/db.php';
        if (is_file($legacyDb)) {
            $pdoLegacy = null;
            (static function (string $file) use (&$pdoLegacy): void {
                require $file;
                if (isset($pdo) && $pdo instanceof PDO) {
                    $pdoLegacy = $pdo;
                }
            })($legacyDb);

            if ($pdoLegacy instanceof PDO) {
                $pdoLegacy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdoLegacy->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $pdoLegacy->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
                $pdo = $pdoLegacy;
                return $pdo;
            }
        }

        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Configuración pendiente - Hospital de Curepto</title></head>'
            . '<body style="font-family:system-ui,-apple-system,sans-serif;max-width:640px;margin:48px auto;padding:24px;color:#0f172a;">'
            . '<h1 style="margin:0 0 12px;">Configuración de base de datos pendiente</h1>'
            . '<p style="line-height:1.6;">Crea el archivo <code>src/config/config.local.php</code> a partir de '
            . '<code>src/config/config.local.example.php</code> e ingresa los datos de conexión MySQL de cPanel.</p>'
            . '</body></html>';
        exit;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $ex) {
        error_log('[HospitalCurepto DB] Error de conexión: ' . $ex->getMessage());
        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Servicio temporalmente no disponible</title></head>'
            . '<body style="font-family:system-ui,-apple-system,sans-serif;max-width:640px;margin:48px auto;padding:24px;color:#0f172a;">'
            . '<h1 style="margin:0 0 12px;">No fue posible conectar con la base de datos</h1>'
            . '<p style="line-height:1.6;">Por favor verifica las credenciales configuradas en <code>src/config/config.local.php</code> o intenta nuevamente en unos minutos.</p>'
            . '</body></html>';
        exit;
    }

    return $pdo;
}
