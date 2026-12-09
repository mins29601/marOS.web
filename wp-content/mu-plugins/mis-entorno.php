<?php
/**
 * Plugin Name: MIS Entorno
 * Description: Ajustes por entorno. Fuera de producción: noindex, correo saliente bloqueado
 *              y comprobación de que no se apunta a marOS producción. En producción, noindex
 *              solo si wp-config define MIS_NOINDEX (dominio temporal).
 * Version:     0.1.0
 *
 * Spec 001 (plan, estructura del repo) y constitución, principio IV «Entornos separados».
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

$mis_env = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';

/**
 * Las tres capas de noindex: meta robots, cabecera HTTP y robots.txt cerrado (spec 001, US3).
 */
function mis_entorno_noindex(): void {
	add_filter(
		'wp_robots',
		static function ( array $robots ): array {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			return $robots;
		}
	);
	add_filter( 'pre_option_blog_public', '__return_zero' );
	add_action(
		'send_headers',
		static function () {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	);
	add_filter(
		'robots_txt',
		static function (): string {
			return "User-agent: *\nDisallow: /\n";
		},
		PHP_INT_MAX
	);
}

// 1. Ningún buscador indexa local ni pruebas. Producción con el dominio temporal
//    (privatevillacollection.com, Julio 08-12-2026) se ve, envía correo y habla con marOS
//    producción, y puede pedir noindex hasta el lanzamiento en marbellainstyle.com con
//    define( 'MIS_NOINDEX', true ) en su wp-config.php.
if ( 'production' !== $mis_env || ( defined( 'MIS_NOINDEX' ) && MIS_NOINDEX ) ) {
	mis_entorno_noindex();
}

if ( 'production' === $mis_env ) {
	return;
}

// 2. Correo saliente bloqueado: se anota en el log en vez de enviarse.
add_filter(
	'pre_wp_mail',
	static function ( $return, array $atts ) {
		$to = is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : (string) $atts['to'];
		error_log( sprintf( '[mis-entorno] Correo bloqueado → %s | %s', $to, $atts['subject'] ?? '' ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return true;
	},
	10,
	2
);

// 3. Fuera de producción nunca se habla con marOS producción.
add_action(
	'admin_notices',
	static function () {
		$env  = defined( 'MAROS_ENV' ) ? MAROS_ENV : '(sin definir)';
		$base = defined( 'MAROS_API_BASE' ) ? MAROS_API_BASE : '';
		if ( 'production' === $env ) {
			echo '<div class="notice notice-error"><p><strong>Peligro:</strong> este entorno no es producción pero MAROS_ENV=production. Cámbialo en wp-config.php.</p></div>';
			return;
		}
		printf(
			'<div class="notice notice-info"><p>Entorno <strong>%s</strong> · marOS: <strong>%s</strong> %s · correo bloqueado · noindex</p></div>',
			esc_html( wp_get_environment_type() ),
			esc_html( $env ),
			$base ? '(' . esc_html( $base ) . ')' : ''
		);
	}
);
