<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Escapa texto para salida segura en HTML y atributos.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Escapa texto y convierte saltos de línea a <br>.
 */
function nl2brSafe(mixed $value): string
{
    return nl2br(e($value));
}

/**
 * Construye una URL relativa a BASE_URL.
 */
function urlLocal(string $path): string
{
    $clean = '/' . ltrim($path, '/');
    return (BASE_URL !== '' ? BASE_URL : '') . $clean;
}

/**
 * Valida si una URL es HTTP o HTTPS válida.
 */
function isSafeHttpUrl(?string $url): bool
{
    $trimmed = trim((string)($url ?? ''));
    if ($trimmed === '') {
        return false;
    }
    $parts = parse_url($trimmed);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    $scheme = strtolower((string)$parts['scheme']);
    return $scheme === 'http' || $scheme === 'https';
}

/**
 * Normaliza rutas de imágenes locales o remotas bloqueando esquemas inseguros.
 */
function imagenUrl(?string $ruta, string $fallbackSubdir = ''): string
{
    $valor = trim((string)($ruta ?? ''));
    if ($valor === '') {
        return '';
    }

    if (preg_match('/^(javascript|data|vbscript):/i', $valor)) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $valor)) {
        return isSafeHttpUrl($valor) ? $valor : '';
    }

    if (str_starts_with($valor, '//')) {
        return '';
    }

    $valor = str_replace('\\', '/', $valor);
    $valor = (string)preg_replace('/^(?:\.\/|\.\.\/)+/', '', $valor);
    $valor = ltrim($valor, '/');
    if ($valor === '' || str_contains($valor, '..')) {
        return '';
    }

    if (str_starts_with($valor, 'src/img/')) {
        return urlLocal($valor);
    }

    if (str_starts_with($valor, 'img/')) {
        return urlLocal('src/' . $valor);
    }

    $idx = strpos($valor, 'img/');
    if ($idx !== false) {
        return urlLocal('src/' . substr($valor, $idx));
    }

    if (str_starts_with($valor, 'src/')) {
        return urlLocal($valor);
    }

    $sub = trim($fallbackSubdir, '/');
    if ($sub !== '') {
        return urlLocal('src/img/' . $sub . '/' . basename($valor));
    }

    return urlLocal('src/img/' . $valor);
}

/**
 * Valida y normaliza enlaces públicos o locales.
 */
function enlaceUrl(?string $ruta): string
{
    $valor = trim((string)($ruta ?? ''));
    if ($valor === '' || $valor === '#') {
        return '#';
    }

    if (preg_match('/^(javascript|data|vbscript):/i', $valor)) {
        return '#';
    }

    if (str_starts_with($valor, '#')) {
        return $valor;
    }

    if (preg_match('/^(mailto:|tel:)/i', $valor)) {
        return $valor;
    }

    if (preg_match('/^https?:\/\//i', $valor)) {
        return isSafeHttpUrl($valor) ? $valor : '#';
    }

    if (str_starts_with($valor, '//')) {
        return '#';
    }

    return urlLocal($valor);
}

/**
 * Formatea fechas YYYY-MM-DD a formato legible en español (ej: 15 abr 2026).
 */
function formatFecha(?string $fecha): string
{
    $valor = trim((string)($fecha ?? ''));
    if ($valor === '') {
        return '';
    }

    $ts = strtotime($valor);
    if ($ts === false) {
        return $valor;
    }

    $meses = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
        5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
    ];
    $dia = date('d', $ts);
    $mes = $meses[(int)date('n', $ts)] ?? date('m', $ts);
    $anio = date('Y', $ts);

    return sprintf('%s %s %s', $dia, $mes, $anio);
}

/**
 * Formatea fecha larga para certificados (ej: 15 de abril de 2026).
 */
function formatFechaLarga(?string $fecha): string
{
    $valor = trim((string)($fecha ?? ''));
    $ts = $valor !== '' ? strtotime($valor) : time();
    if ($ts === false) {
        $ts = time();
    }

    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];
    return sprintf('%d de %s de %s', (int)date('j', $ts), $meses[(int)date('n', $ts)] ?? '', date('Y', $ts));
}

/**
 * Normaliza un RUN chileno removiendo puntos y espacios (ej: 12345678-K).
 */
function normalizarRun(string $run): string
{
    $limpio = strtoupper(trim($run));
    $limpio = str_replace(['.', ' '], '', $limpio);
    if ($limpio === '') {
        return '';
    }
    if (!str_contains($limpio, '-') && strlen($limpio) >= 2) {
        $limpio = substr($limpio, 0, -1) . '-' . substr($limpio, -1);
    }
    return $limpio;
}

/**
 * Extrae el ID de 11 caracteres de una URL de YouTube.
 */
function extraerYoutubeId(?string $url): string
{
    $valor = trim((string)($url ?? ''));
    if ($valor === '') {
        return '';
    }

    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $valor)) {
        return $valor;
    }

    $patrones = [
        '/youtube\.com\/watch\?.*v=([a-zA-Z0-9_-]{11})/',
        '/youtu\.be\/([a-zA-Z0-9_-]{11})/',
        '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
        '/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/',
    ];

    foreach ($patrones as $patron) {
        if (preg_match($patron, $valor, $m)) {
            return $m[1];
        }
    }

    return '';
}

/**
 * Convierte una URL de YouTube a formato embed seguro.
 */
function convertirYoutubeEmbed(?string $url): string
{
    $id = extraerYoutubeId($url);
    if ($id !== '') {
        return 'https://www.youtube.com/embed/' . rawurlencode($id);
    }
    return isSafeHttpUrl($url) ? trim((string)$url) : '';
}

/**
 * Formatea bytes a unidades legibles (KB / MB).
 */
function formatBytes(int $bytes): string
{
    if ($bytes <= 0) {
        return '0 KB';
    }
    if ($bytes < 1024 * 1024) {
        return max(1, (int)round($bytes / 1024)) . ' KB';
    }
    return number_format($bytes / (1024 * 1024), 1, ',', '.') . ' MB';
}

/**
 * Estima minutos de lectura de un artículo.
 */
function calcularTiempoLectura(string $texto): int
{
    $palabras = str_word_count(strip_tags($texto));
    return max(1, (int)ceil($palabras / 200));
}

/**
 * Verifica si una tabla posee una columna específica (útil para compatibilidad al migrar).
 */
function tablaTieneColumna(PDO $pdo, string $tabla, string $columna): bool
{
    static $cache = [];
    $key = $tabla . '.' . $columna;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$tabla, $columna]);
        $cache[$key] = ((int)$stmt->fetchColumn()) > 0;
    } catch (Throwable) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

/**
 * Realiza una petición GET JSON sencilla (con cURL o fallback file_get_contents) y timeout acotado.
 */
function httpGetJson(string $url, array $headers = [], int $timeoutSeconds = 6): ?array
{
    if (!isSafeHttpUrl($url)) {
        return null;
    }

    $body = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $httpCode < 200 || $httpCode >= 300) {
            return null;
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeoutSeconds,
                'header' => implode("\r\n", $headers),
                'ignore_errors' => false,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            return null;
        }
    }

    $decoded = json_decode((string)$body, true);
    return is_array($decoded) ? $decoded : null;
}
