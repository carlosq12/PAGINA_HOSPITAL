<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__, 2));
}

$localConfigFile = __DIR__ . '/config.local.php';
$localConfig = [];

$privateDbFile = dirname(APP_ROOT) . '/private/db_secrets.php';
if (is_file($privateDbFile)) {
    $loadedPrivateDb = require $privateDbFile;
    if (is_array($loadedPrivateDb)) {
        $localConfig = array_merge($localConfig, $loadedPrivateDb);
    }
}

if (is_file($localConfigFile)) {
    $loaded = require $localConfigFile;
    if (is_array($loaded)) {
        $localConfig = array_merge($localConfig, $loaded);
    }
}

/**
 * Obtiene un parámetro de configuración desde config.local.php o variables de entorno.
 */
function app_env(string $key, string $default = ''): string
{
    global $localConfig;

    if (array_key_exists($key, $localConfig) && $localConfig[$key] !== null && $localConfig[$key] !== '') {
        return trim((string)$localConfig[$key]);
    }

    $envVal = getenv($key);
    if ($envVal !== false && trim($envVal) !== '') {
        return trim($envVal);
    }

    if (defined($key)) {
        return trim((string)constant($key));
    }

    return $default;
}

if (!defined('BASE_URL')) {
    $configuredBase = rtrim(app_env('BASE_URL', ''), '/');
    if ($configuredBase === '') {
        // Detección automática relativa cuando corre en raíz o subdirectorio
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
        $appRootReal = realpath(APP_ROOT);
        if ($docRoot !== false && $appRootReal !== false && str_starts_with($appRootReal, $docRoot)) {
            $rel = str_replace('\\', '/', substr($appRootReal, strlen($docRoot)));
            $configuredBase = rtrim($rel, '/');
        }
    }
    define('BASE_URL', $configuredBase);
}

if (!defined('DB_HOST')) {
    define('DB_HOST', app_env('DB_HOST', 'localhost'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', app_env('DB_PORT', '3306'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', app_env('DB_NAME', ''));
}
if (!defined('DB_USER')) {
    define('DB_USER', app_env('DB_USER', ''));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', app_env('DB_PASS', ''));
}

$cuSecrets = [];
$cuSecretsPath = app_env('CLAVEUNICA_SECRETS_FILE', '');
if ($cuSecretsPath === '') {
    $candidate = dirname(APP_ROOT) . '/private/claveunica_secrets.php';
    if (is_file($candidate)) {
        $cuSecretsPath = $candidate;
    }
}
if ($cuSecretsPath !== '' && is_file($cuSecretsPath)) {
    $loadedSecrets = require $cuSecretsPath;
    if (is_array($loadedSecrets)) {
        $cuSecrets = $loadedSecrets;
    }
}

if (!defined('CLAVEUNICA_CLIENT_ID')) {
    define('CLAVEUNICA_CLIENT_ID', app_env('CLAVEUNICA_CLIENT_ID', trim((string)($cuSecrets['client_id'] ?? ''))));
}
if (!defined('CLAVEUNICA_CLIENT_SECRET')) {
    define('CLAVEUNICA_CLIENT_SECRET', app_env('CLAVEUNICA_CLIENT_SECRET', trim((string)($cuSecrets['client_secret'] ?? ''))));
}
if (!defined('CLAVEUNICA_REDIRECT_URI')) {
    $redirectUri = app_env('CLAVEUNICA_REDIRECT_URI', '');
    if ($redirectUri === '' && !empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $redirectUri = $scheme . '://' . (string)$_SERVER['HTTP_HOST'] . BASE_URL . '/claveunica_callback.php';
    }
    define('CLAVEUNICA_REDIRECT_URI', $redirectUri);
}

date_default_timezone_set('America/Santiago');
