<?php
/**
 * Que los asistentes (ChatGPT, Claude…) sepan que ofrecemos la estimación de ingresos a propietarios
 * (Julio, 7-12-2026; spec 070 de marOS, «Acceso por agente»).
 *
 * - /llms.txt: texto plano con el servicio a propietarios, las zonas, cómo llega el informe (por email
 *   tras rellenar el formulario) y la página de propietarios en inglés y español.
 * - Marcado schema.org `Service` (JSON-LD) en la página de propietarios, no en los informes privados.
 * - El MCP público lo sirve marOS. Su dirección sale en los dos solo cuando exista la constante
 *   MIS_OWNERS_MCP_URL (p. ej. 'https://marbellainstyle.com/mcp/owners'), para no anunciar un servidor
 *   que todavía no responde.
 *
 * Los textos salen del borrador PC-01 de marOS.content (zonas, desde 2008) y de la spec 070. Sin cifras.
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

/** Dirección del MCP público de propietarios, o '' si aún no está en marcha. */
function mis_owners_mcp_url(): string {
	if ( ! defined( 'MIS_OWNERS_MCP_URL' ) ) {
		return '';
	}
	$url = esc_url_raw( (string) MIS_OWNERS_MCP_URL );
	return 0 === strpos( $url, 'https://' ) ? $url : '';
}

/** Zonas que cubrimos (PC-01). */
function mis_owners_zonas(): array {
	return array( 'Marbella', 'Benahavís', 'Estepona', 'La Cala de Mijas' );
}

// ------------------------------------------------------------------ /llms.txt

function mis_llms_txt(): string {
	$en  = mis_est_owners_url( false );
	$es  = mis_est_owners_url( true );
	$mcp = mis_owners_mcp_url();

	$l   = array();
	$l[] = '# Marbella in Style';
	$l[] = '';
	$l[] = '> Holiday rentals, concierge services and holiday rental management on the Costa del Sol, Spain. Since 2008 we have looked after homes and their guests in Marbella, Benahavís and Estepona, and high-end homes as far as La Cala de Mijas.';
	$l[] = '';
	$l[] = '## For homeowners';
	$l[] = '';
	$l[] = 'We manage holiday homes from start to finish: marketing and listing on our website and the main channels, bookings and guest care, cleaning and linen, maintenance, inspections when the home is empty, and a monthly statement. We also look after homes that are not let.';
	$l[] = '';
	$l[] = 'Rental income estimate: the owner fills in a short form on the owners page (area or address, type of home, bedrooms, pool, own use, name and email). We then email a private link to a report with a low, mid and high scenario, month-by-month seasonality and the number of comparable listings, based on market data from comparable holiday rentals. It is an estimate, not a forecast or a promise of income. Figures are only sent by email, never shown on the page.';
	$l[] = '';
	$l[] = 'From the report the owner can register the property or book an online call with the team.';
	$l[] = '';
	$l[] = '- [Owners page and estimate form (English)](' . $en . ')';
	$l[] = '- [Página de propietarios y formulario (español)](' . $es . ')';
	if ( '' !== $mcp ) {
		$l[] = '- MCP server for owners (no figures; sends the report link by email with the owner\'s consent): ' . $mcp;
	}
	$l[] = '';
	$l[] = '## Areas covered';
	$l[] = '';
	foreach ( mis_owners_zonas() as $z ) {
		$l[] = '- ' . $z;
	}
	$l[] = '';
	$l[] = '## Site';
	$l[] = '';
	$l[] = '- [Home](' . home_url( '/' ) . ')';
	$l[] = '- [Inicio en español](' . home_url( '/es/' ) . ')';

	return implode( "\n", $l ) . "\n";
}

add_action(
	'init',
	static function () {
		$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
		$want = (string) wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH );
		if ( $path !== $want ) {
			return;
		}
		if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
			status_header( 405 );
			exit;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'X-Robots-Tag: noindex' );
		if ( 'HEAD' !== $_SERVER['REQUEST_METHOD'] ) {
			echo mis_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texto plano.
		}
		exit;
	},
	0
);

// --------------------------------------------------- schema.org Service (JSON-LD)

function mis_owners_schema( bool $es ): array {
	$url    = mis_est_owners_url( $es );
	$schema = array(
		'@context'          => 'https://schema.org',
		'@type'             => 'Service',
		'@id'               => $url . '#service',
		'name'              => $es ? 'Gestión de alquiler vacacional en Marbella' : 'Holiday rental management in Marbella',
		'serviceType'       => $es ? 'Gestión de alquiler vacacional' : 'Holiday rental management',
		'description'       => $es
			? 'Gestionamos tu casa de vacaciones de principio a fin: publicación, reservas, atención al huésped, limpieza, mantenimiento y liquidación mensual. Estimación de ingresos: rellena el formulario y te enviamos por email un enlace privado al informe.'
			: 'We manage your holiday home from start to finish: marketing, bookings, guest care, cleaning, maintenance and a monthly statement. Rental income estimate: fill in the form and we email you a private link to the report.',
		'url'               => $url,
		'inLanguage'        => $es ? 'es' : 'en',
		'provider'          => array(
			'@type' => 'Organization',
			'name'  => 'Marbella in Style',
			'url'   => home_url( '/' ),
		),
		'areaServed'        => array_map(
			static fn( $z ) => array( '@type' => 'Place', 'name' => $z . ', Málaga, Spain' ),
			mis_owners_zonas()
		),
		'audience'          => array(
			'@type'        => 'Audience',
			'audienceType' => $es ? 'Propietarios de casas de vacaciones' : 'Holiday home owners',
		),
		'availableChannel'  => array(
			'@type'      => 'ServiceChannel',
			'serviceUrl' => $url . ( $es ? '#estimador' : '#estimator' ),
			'name'       => $es ? 'Formulario de estimación de ingresos' : 'Rental income estimate form',
		),
	);
	$mcp = mis_owners_mcp_url();
	if ( '' !== $mcp ) {
		$schema['availableChannel'] = array(
			$schema['availableChannel'],
			array(
				'@type'      => 'ServiceChannel',
				'serviceUrl' => $mcp,
				'name'       => 'MCP server for owners',
			),
		);
	}
	return $schema;
}

add_action(
	'wp_head',
	static function () {
		if ( ! is_page() || '' !== (string) get_query_var( 'mis_informe' ) ) {
			return;
		}
		$id = (int) get_queried_object_id();
		$en = get_page_by_path( 'owners' );
		if ( ! $en ) {
			return;
		}
		$es_id = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $en->ID, 'es' ) : 0;
		if ( $id !== (int) $en->ID && ( ! $es_id || $id !== $es_id ) ) {
			return;
		}
		$json = wp_json_encode( mis_owners_schema( $es_id && $id === $es_id ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		echo '<script type="application/ld+json">' . str_replace( '</', '<\/', (string) $json ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	20
);
