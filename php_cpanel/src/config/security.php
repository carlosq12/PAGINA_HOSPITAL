<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

/**
 * Envía cabeceras HTTP de seguridad estándar.
 */
function sendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/**
 * Inicia sesión PHP con cookies seguras.
 */
function startSecureSession(): void
{
    sendSecurityHeaders();

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('HCSESSID');
    session_start();
}

/**
 * Retorna el usuario actual en sesión (admin o funcionario).
 */
function currentUser(): ?array
{
    startSecureSession();
    if (!empty($_SESSION['usuario_id']) && !empty($_SESSION['rol'])) {
        return [
            'id' => (int)$_SESSION['usuario_id'],
            'nombre' => (string)($_SESSION['nombre'] ?? ''),
            'usuario' => (string)($_SESSION['usuario'] ?? ''),
            'rut' => (string)($_SESSION['rut'] ?? ''),
            'rol' => (string)($_SESSION['rol'] ?? ''),
            'correo' => (string)($_SESSION['correo'] ?? ''),
            'cargo' => (string)($_SESSION['cargo'] ?? ''),
            'unidad' => (string)($_SESSION['unidad'] ?? ''),
        ];
    }
    return null;
}

/**
 * Exige sesión de administrador activa.
 */
function requireAdmin(): array
{
    $user = currentUser();
    if ($user === null || $user['rol'] !== 'admin') {
        header('Location: ' . urlLocal('login.php'));
        exit;
    }
    return $user;
}

/**
 * Exige sesión válida de funcionario o administrador para Intranet/Campus.
 */
function requireIntranet(): array
{
    $user = currentUser();
    if ($user === null) {
        header('Location: ' . urlLocal('login.php'));
        exit;
    }
    return $user;
}

/**
 * Genera o devuelve el token CSRF de la sesión actual.
 */
function getCsrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica el token CSRF usando comparación en tiempo constante.
 */
function verifyCsrfToken(?string $token): bool
{
    startSecureSession();
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '' || $token === null || $token === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

/**
 * Verifica que las solicitudes de escritura provengan del mismo origen.
 */
function verifySameOrigin(): bool
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return true;
    }

    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
        $originPort = parse_url($origin, PHP_URL_PORT);
        $originFull = $originPort ? ($originHost . ':' . $originPort) : $originHost;
        return $originFull === $host || $originHost === explode(':', $host)[0];
    }

    $referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
    if ($referer !== '') {
        $refHost = strtolower((string)(parse_url($referer, PHP_URL_HOST) ?? ''));
        return $refHost === explode(':', $host)[0];
    }

    return true;
}

/**
 * Exige origen válido + token CSRF en peticiones POST administrativas/privadas.
 */
function requireCsrfPost(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!verifySameOrigin() || !verifyCsrfToken(is_string($token) ? $token : null)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Solicitud no autorizada</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:48px auto;padding:24px;">'
            . '<h1>Token de seguridad inválido o expirado</h1>'
            . '<p>Recarga la página e intenta enviar el formulario nuevamente.</p>'
            . '<p><a href="javascript:history.back()">← Volver</a></p></body></html>';
        exit;
    }
}

/**
 * Exige token CSRF en enlaces GET de eliminación.
 */
function requireCsrfQuery(): void
{
    $token = $_GET['csrf'] ?? null;
    if (!verifyCsrfToken(is_string($token) ? $token : null)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acción bloqueada</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:48px auto;padding:24px;">'
            . '<h1>Enlace de seguridad inválido o expirado</h1>'
            . '<p>Vuelve al panel administrativo, recarga la página e intenta nuevamente.</p></body></html>';
        exit;
    }
}

/**
 * Control de intentos fallidos de inicio de sesión (máx. 8 intentos cada 15 min).
 */
function rateLimitFilePath(string $key): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . '/hc_rl_' . hash('sha256', $key) . '.json';
}

function getClientIp(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function checkLoginRateLimit(string $usuario): bool
{
    $file = rateLimitFilePath(getClientIp() . '|' . strtolower(trim($usuario)));
    if (!is_file($file)) {
        return true;
    }
    $data = json_decode((string)@file_get_contents($file), true);
    if (!is_array($data)) {
        return true;
    }
    $windowStart = time() - 900;
    $attempts = array_values(array_filter(
        (array)($data['attempts'] ?? []),
        static fn($ts): bool => is_int($ts) && $ts >= $windowStart
    ));
    return count($attempts) < 8;
}

function recordLoginFailure(string $usuario): void
{
    $file = rateLimitFilePath(getClientIp() . '|' . strtolower(trim($usuario)));
    $windowStart = time() - 900;
    $attempts = [];
    if (is_file($file)) {
        $data = json_decode((string)@file_get_contents($file), true);
        if (is_array($data)) {
            $attempts = array_values(array_filter(
                (array)($data['attempts'] ?? []),
                static fn($ts): bool => is_int($ts) && $ts >= $windowStart
            ));
        }
    }
    $attempts[] = time();
    @file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
}

function clearLoginFailures(string $usuario): void
{
    $file = rateLimitFilePath(getClientIp() . '|' . strtolower(trim($usuario)));
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Sanitiza rutas locales de imagen evitando directory traversal.
 */
function sanitizeLocalImagePath(?string $ruta): string
{
    $valor = trim((string)($ruta ?? ''));
    if ($valor === '') {
        return '';
    }
    if (str_contains($valor, '..') || str_contains($valor, "\0")) {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $valor)) {
        return isSafeHttpUrl($valor) ? $valor : '';
    }
    $valor = ltrim(str_replace('\\', '/', $valor), '/');
    if (str_starts_with($valor, 'img/')) {
        $valor = 'src/' . $valor;
    }
    if (!str_starts_with($valor, 'src/img/')) {
        $valor = 'src/img/' . basename($valor);
    }
    return $valor;
}

/**
 * Sube una imagen validando extensión, tamaño (máx 8 MB) y MIME real (finfo).
 * Retorna la ruta relativa 'src/img/archivo.ext' o null si no se subió archivo.
 */
function uploadImage(array $file, string $prefix, ?string &$error = null): ?string
{
    $error = null;

    if (!isset($file['error']) || (int)$file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        $error = 'No se pudo subir la imagen seleccionada.';
        return null;
    }

    if (empty($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name'])) {
        $error = 'Archivo de carga inválido.';
        return null;
    }

    $maxBytes = 8 * 1024 * 1024;
    if ((int)($file['size'] ?? 0) > $maxBytes) {
        $error = 'La imagen supera el tamaño máximo permitido (8 MB).';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file((string)$file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Formato de imagen no permitido. Usa JPG, PNG, WEBP o GIF.';
        return null;
    }

    $destDir = APP_ROOT . '/src/img';
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'img';
    $filename = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $destDir . '/' . $filename;

    if (!move_uploaded_file((string)$file['tmp_name'], $destPath)) {
        $error = 'No fue posible guardar la imagen en el servidor. Revisa permisos de src/img.';
        return null;
    }

    @chmod($destPath, 0644);
    return 'src/img/' . $filename;
}

/**
 * Sube un documento institucional/académico (máx 25 MB) con lista blanca de extensiones y MIME.
 */
function uploadDocument(array $file, string $subDir, ?string &$error = null): ?array
{
    $error = null;

    if (!isset($file['error']) || (int)$file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error al subir el archivo adjunto.';
        return null;
    }

    if (empty($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name'])) {
        $error = 'Archivo de carga inválido.';
        return null;
    }

    $size = (int)($file['size'] ?? 0);
    $maxBytes = 25 * 1024 * 1024;
    if ($size <= 0 || $size > $maxBytes) {
        $error = 'El documento debe pesar menos de 25 MB.';
        return null;
    }

    $originalName = basename((string)($file['name'] ?? 'documento'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowedExts = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'txt' => ['text/plain'],
        'csv' => ['text/csv', 'text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
    ];

    if (!isset($allowedExts[$ext])) {
        $error = 'Tipo de documento no permitido. Usa PDF, Word, Excel, PowerPoint, TXT, CSV o ZIP.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file((string)$file['tmp_name']);
    if (!in_array($mime, $allowedExts[$ext], true)) {
        $error = 'El contenido del archivo no corresponde a su extensión (' . strtoupper($ext) . ').';
        return null;
    }

    $safeSub = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'general';
    $destDir = APP_ROOT . '/documentos/' . $safeSub;
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    $filename = $safeSub . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $destPath = $destDir . '/' . $filename;

    if (!move_uploaded_file((string)$file['tmp_name'], $destPath)) {
        $error = 'No fue posible guardar el documento en el servidor. Revisa permisos de documentos/.';
        return null;
    }

    @chmod($destPath, 0644);
    return [
        'archivo' => 'documentos/' . $safeSub . '/' . $filename,
        'nombre_original' => $originalName,
        'formato' => strtoupper($ext),
        'tamano' => $size,
    ];
}

/**
 * Elimina un archivo local de forma segura verificando confinamiento con realpath().
 */
function safeDeleteLocalFile(?string $relativePath, array $allowedSubDirs = ['src/img', 'documentos']): void
{
    $rel = ltrim(str_replace('\\', '/', trim((string)($relativePath ?? ''))), '/');
    if ($rel === '' || str_contains($rel, '..') || preg_match('/^https?:\/\//i', $rel)) {
        return;
    }

    $candidate = APP_ROOT . '/' . $rel;
    $realCandidate = realpath($candidate);
    if ($realCandidate === false || !is_file($realCandidate)) {
        return;
    }

    foreach ($allowedSubDirs as $dir) {
        $allowedRoot = realpath(APP_ROOT . '/' . trim($dir, '/'));
        if ($allowedRoot !== false && str_starts_with($realCandidate, $allowedRoot . DIRECTORY_SEPARATOR)) {
            @unlink($realCandidate);
            return;
        }
    }
}

/**
 * Entrega un documento protegido únicamente desde la carpeta documentos/ con cabeceras seguras.
 */
function serveProtectedDocument(string $relativePath, string $downloadName, bool $inline = false): void
{
    $rel = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
    if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0")) {
        http_response_code(404);
        exit('Documento no encontrado.');
    }

    $docsRoot = realpath(APP_ROOT . '/documentos');
    $fullPath = realpath(APP_ROOT . '/' . $rel);

    if (
        $docsRoot === false
        || $fullPath === false
        || !is_file($fullPath)
        || !str_starts_with($fullPath, $docsRoot . DIRECTORY_SEPARATOR)
    ) {
        http_response_code(404);
        exit('Documento no disponible.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)($finfo->file($fullPath) ?: 'application/octet-stream');
    $safeName = preg_replace('/[^a-zA-Z0-9._ -]/', '_', basename($downloadName)) ?: basename($fullPath);
    $disposition = ($inline && $mime === 'application/pdf') ? 'inline' : 'attachment';

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($fullPath));
    header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
    header('Cache-Control: private, no-store, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');

    readfile($fullPath);
    exit;
}
