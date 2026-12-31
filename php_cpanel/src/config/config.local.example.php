<?php
declare(strict_types=1);

/**
 * Plantilla de configuración para cPanel — Hospital de Curepto.
 *
 * INSTRUCCIONES:
 * 1. Copia o renombra este archivo a: src/config/config.local.php
 * 2. Completa los datos de tu base de datos MySQL en cPanel y tus credenciales de ClaveÚnica.
 * 3. NUNCA subas config.local.php a repositorios públicos.
 */

return [
    // URL base sin barra final.
    // Déjalo vacío '' para detección automática (recomendado en raíz del dominio o subdominio).
    // Ejemplo en subcarpeta: '/portal'
    'BASE_URL' => '',

    // Base de datos MySQL de cPanel
    'DB_HOST' => 'localhost',
    'DB_PORT' => '3306',
    'DB_NAME' => '',
    'DB_USER' => '',
    'DB_PASS' => '',

    // Credenciales OAuth 2.0 / OpenID Connect de ClaveÚnica.
    // Si ya tienes el archivo ../private/claveunica_secrets.php en cPanel, se lee automáticamente
    // y puedes dejar CLAVEUNICA_CLIENT_ID y CLAVEUNICA_CLIENT_SECRET vacíos aquí.
    'CLAVEUNICA_SECRETS_FILE' => '',
    'CLAVEUNICA_CLIENT_ID' => '',
    'CLAVEUNICA_CLIENT_SECRET' => '',
    // Debe coincidir exactamente con la URI registrada en ClaveÚnica:
    'CLAVEUNICA_REDIRECT_URI' => 'https://hospitaldecurepto.gob.cl/claveunica_callback.php',
];
