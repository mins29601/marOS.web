<?php
/**
 * Plugin Name: MIS Cabeceras de seguridad
 * Description: Cabeceras HTTP de seguridad en todas las páginas públicas (HSTS, nosniff, marcos, referer
 *              y permisos del navegador). Hallazgo H8 del escaneo semanal (docs/seguridad.md de marOS).
 * Version:     0.1.0
 *
 * Constitución XIV de marOS («Seguridad por defecto»), 7-12-2026. Sin CSP de momento: WordPress, Complianz
 * y los bloques usan scripts en línea; se añadirá en modo informe cuando se revisen.
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'send_headers',
	static function () {
		if ( headers_sent() ) {
			return;
		}
		if ( is_ssl() ) {
			// Un año, sin includeSubDomains ni preload: no compromete a otros subdominios del dominio.
			header( 'Strict-Transport-Security: max-age=31536000' );
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		// La web no usa cámara, micrófono ni pagos del navegador; la ubicación tampoco.
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
	}
);
