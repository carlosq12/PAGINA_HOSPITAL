====================================================================
HOSPITAL DE CUREPTO — GUÍA DE SUBIDA A CPANEL (SOLO PHP 8.x + MySQL)
====================================================================

Todo el sitio listo para cPanel se encuentra dentro de esta carpeta:
  php_cpanel/

PASO 1 · RESPALDA ANTES DE REEMPLAZAR
- En cPanel -> Administrador de archivos, comprime tu carpeta public_html
  actual en un .zip y descárgalo como respaldo.
- También respalda tu base de datos en phpMyAdmin -> Exportar.
- Recomendación: prueba primero subiendo todo a tu subdominio de pruebas
  (ej. nuevo.hospitaldecurepto.cl) antes de reemplazar public_html.

PASO 2 · SUBE LOS ARCHIVOS (SIN BORRAR CARPETAS DEL SERVIDOR)
- Sube el contenido de php_cpanel/ a nuevo.hospitaldecurepto.cl (o public_html).
- NO elimines carpetas del sistema como: .well-known, cgi-bin ni subdominios.
- Mantén tus imágenes antiguas en src/img/ si ya tienes fotos subidas en
  producción (copia solo las imágenes nuevas que falten sin borrar las viejas).

PASO 3 · CONFIGURA TU CONEXIÓN MYSQL Y CLAVEÚNICA
- Entra a: src/config/
- Copia el archivo config.local.example.php y renómbralo a:
    config.local.php
- Edita config.local.php y completa:
    DB_HOST, DB_NAME, DB_USER, DB_PASS
    CLAVEUNICA_CLIENT_ID, CLAVEUNICA_CLIENT_SECRET, CLAVEUNICA_REDIRECT_URI

PASO 4 · ACTUALIZA LA BASE DE DATOS EN PHPMYADMIN
- Abre phpMyAdmin, selecciona tu base de datos y ve a "Importar".
- Importa el archivo: sql/actualizacion_cpanel.sql
- Este script es seguro: crea solo las tablas nuevas que falten y agrega
  la columna "vistas" en la tabla galeria sin borrar tus datos actuales.

PASO 5 · PERMISOS SEGUROS EN CPANEL (MUY IMPORTANTE)
- En cPanel evita dejar carpetas en 0777.
- Cambia permisos de todas las carpetas (config, css, img, admin, documentos) a: 0755
- Cambia permisos de los archivos PHP/CSS/HTML a: 0644

PASO 6 · PRIMER INGRESO AL PANEL ADMINISTRATIVO
- Abre: https://tu-dominio/login.php
- Si aún no existe un administrador con clave segura configurada en la base
  de datos, aparecerá el formulario "Configuración inicial" para crear tu
  contraseña de administrador de forma segura.
====================================================================
