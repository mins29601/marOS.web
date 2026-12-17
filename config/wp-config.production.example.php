<?php
/**
 * Plantilla de wp-config.php para PRODUCCIÓN en IONOS. Sin secretos.
 *
 * Se copia una sola vez al servidor como ~/marbellainstyle/production/wp-config.php (fuera de la carpeta
 * pública si IONOS lo permite) y se rellenan los valores entre <>. Nunca se sube al repo
 * con valores reales. Spec 001, plan («Cómo se gestionan producción y pruebas»).
 *
 * @package MarbellaInStyle
 */

// ── Base de datos (panel de IONOS → Bases de datos → la de producción) ─────────────────────
define( 'DB_NAME', 'MIS-Production' );
define( 'DB_USER', 'dbu563185' );
define( 'DB_PASSWORD', '#jyJJQcNN!2*WZp_FSDFS$RDFSDFsfdgasdfg43r4r' );
define( 'DB_HOST', 'db5022149770.hosting-data.io' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
$table_prefix = 'mis_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride

// ── Claves: generar en https://api.wordpress.org/secret-key/1.1/salt/ ───────────────────
// (pegar aquí las 8 líneas AUTH_KEY … NONCE_SALT)

// ── Entorno ─────────────────────────────────────────────────────────────────────────────
define( 'WP_ENVIRONMENT_TYPE', 'production' );
// Hasta el lanzamiento: web.marbellainstyle.com, cerrada con Cloudflare Access (spec 001, T55 y T58).
// El día del lanzamiento estas dos líneas pasan a https://www.marbellainstyle.com y
// MIS_PRELANZAMIENTO a false (runbook produccion-ionos, «Lanzamiento»).
define( 'WP_HOME', 'https://web.marbellainstyle.com' );
define( 'WP_SITEURL', 'https://web.marbellainstyle.com' );
define( 'MIS_PRELANZAMIENTO', true );       // noindex y robots.txt cerrado hasta el lanzamiento (mu-plugin mis-entorno)
define( 'FORCE_SSL_ADMIN', true );
define( 'DISABLE_WP_CRON', true );          // cron real de IONOS cada 5 minutos
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', '/kunden/homepages/29/d668976456/htdocs/mis/logs/debug-production.log' ); // ~/mis no se sirve por web
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISALLOW_FILE_EDIT', true );       // el código solo llega por GitHub
define( 'WP_AUTO_UPDATE_CORE', 'minor' );

// Cloudflare delante: la IP real del visitante y HTTPS.
if ( isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
	$_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_CF_CONNECTING_IP']; // phpcs:ignore
}
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
	$_SERVER['HTTPS'] = 'on';
}

// ── marOS PRODUCCIÓN ────────────────────────────────────────────────────────────────────
//   MAROS_API_BASE marOS producción con /api (sin /v1; el plugin lo añade). Hoy en workers.dev; si
//                  marOS pasa a maros.marbellainstyle.com (spec 054 de marOS), se cambia aquí.
//   MAROS_API_KEY  clave del agente «Web producción» de marOS producción (Agentes → alcances
//                  «Leer el catálogo publicable (web)» y «Enviar solicitudes de reserva (web)»).
//                  Solo vive aquí, nunca en el repo ni en el chat.
// Nunca el mock: mis-maros-mock no se activa en producción.
define( 'MAROS_ENV', 'production' );
define( 'MAROS_API_BASE', 'https://maros-production.mis-maros-mins29601.workers.dev/api' );
define( 'MAROS_API_KEY', '<clave de marOS producción>' );
define( 'MAROS_WEBHOOK_SECRET', '<secreto de los avisos de marOS producción, cuando existan>' );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
