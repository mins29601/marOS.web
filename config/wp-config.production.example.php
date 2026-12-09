<?php
/**
 * Plantilla de wp-config.php para PRODUCCIÓN en IONOS. Sin secretos.
 *
 * Se copia una sola vez al servidor como ~/marbellainstyle/production/wp-config.php y se rellenan
 * los valores entre <>. Nunca se sube al repo con valores reales. Runbook produccion-ionos.
 *
 * @package MarbellaInStyle
 */

// ── Base de datos (panel de IONOS → Bases de datos → la de producción, NO la de pruebas) ─
define( 'DB_NAME', '<dbs…>' );
define( 'DB_USER', '<dbu…>' );
define( 'DB_PASSWORD', '<contraseña de la base de producción>' );
define( 'DB_HOST', '<db…hosting-data.io>' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
$table_prefix = 'mis_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- el mismo que pruebas: la primera carga copia su base

// ── Claves: generar unas NUEVAS en https://api.wordpress.org/secret-key/1.1/salt/ ───────
// (pegar aquí las 8 líneas AUTH_KEY … NONCE_SALT; no las de pruebas)

// ── Entorno ─────────────────────────────────────────────────────────────────────────────
define( 'WP_ENVIRONMENT_TYPE', 'production' );  // correo real y sin aviso de pruebas
define( 'WP_HOME', 'https://www.privatevillacollection.com' );
define( 'WP_SITEURL', 'https://www.privatevillacollection.com' );
define( 'MIS_NOINDEX', true );                  // dominio temporal: que Google no lo indexe hasta el lanzamiento
define( 'FORCE_SSL_ADMIN', true );
define( 'DISABLE_WP_CRON', true );              // cron real de IONOS cada 5 minutos
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', '/kunden/homepages/29/d668976456/htdocs/mis/logs/production.log' );
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISALLOW_FILE_EDIT', true );           // el código solo llega por GitHub
define( 'WP_AUTO_UPDATE_CORE', 'minor' );

// Cloudflare delante: la IP real del visitante y HTTPS.
if ( isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
	$_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_CF_CONNECTING_IP']; // phpcs:ignore
}
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
	$_SERVER['HTTPS'] = 'on';
}

// ── marOS producción ────────────────────────────────────────────────────────────────────
//   MAROS_API_BASE 'https://<worker de marOS producción>/api'   (sin /v1; el plugin lo añade)
//   MAROS_API_KEY  clave del agente «Web producción» de marOS (Agentes → alcance «Leer el
//                  catálogo publicable» y el de solicitudes de reserva). Solo vive aquí.
define( 'MAROS_ENV', 'production' );
define( 'MAROS_API_BASE', '<https://…/api>' );
define( 'MAROS_API_KEY', '<clave de marOS producción>' );
define( 'MAROS_WEBHOOK_SECRET', '<secreto de los avisos de marOS producción, cuando existan>' );
// «Reservar» abre la solicitud de reserva con confirmación por email (spec 074 de marOS, T52) en
// vez de llevar a Lodgify. Pasar a true cuando marOS producción tenga la spec 074 desplegada.
define( 'MAROS_BOOKING_REQUESTS', false );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
