<?php
/**
 * Plugin Name:       marOS Connector
 * Description:       Propiedades (villas, apartamentos…) cargadas desde la API de marOS (spec 003): ficha, fotos, calendario y tarifas, con cron, cola, avisos firmados y pantalla de estado.
 * Version:           0.3.0
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Text Domain:       maros-connector
 * License:           GPL-2.0-or-later
 *
 * Pendiente (spec 003): proxy de presupuesto y reserva, solicitudes Open, bloque de
 * calendario, el resto de Abilities del MCP, purga de APO. Ya hay: maros/list-properties y
 * maros/publish-review (opiniones de Airbnb que envía un agente) y la búsqueda en Alojamiento
 * (includes/search.php).
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

const MAROS_CONNECTOR_VERSION = '0.3.0';

require_once __DIR__ . '/includes/class-maros-client.php';
require_once __DIR__ . '/includes/class-maros-log.php';
require_once __DIR__ . '/includes/class-maros-calendar.php';
require_once __DIR__ . '/includes/class-maros-sync.php';
require_once __DIR__ . '/includes/class-maros-scheduler.php';
require_once __DIR__ . '/includes/class-maros-webhook.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/bindings.php';
require_once __DIR__ . '/includes/search.php';
require_once __DIR__ . '/includes/gallery.php';
require_once __DIR__ . '/includes/videos.php';
require_once __DIR__ . '/includes/ficha.php';
require_once __DIR__ . '/includes/brochure.php';
require_once __DIR__ . '/includes/booking.php';
require_once __DIR__ . '/includes/confirm.php';
require_once __DIR__ . '/includes/prices.php';
require_once __DIR__ . '/includes/excerpt.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/class-maros-reviews.php';

Maros_Scheduler::init();
Maros_Webhook::init();
Maros_Reviews::init();
add_action( 'plugins_loaded', array( 'Maros_Calendar', 'maybe_install' ) );
// Una propiedad está en el mismo estado en todos los idiomas: publicar o despublicar una traducción arrastra a las demás (T49).
add_action( 'transition_post_status', array( 'Maros_Sync', 'align_status' ), 20, 3 );

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-maros-admin.php';
	Maros_Admin::init();
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/includes/class-maros-cli.php';
	WP_CLI::add_command( 'maros', 'Maros_CLI' );
}

/**
 * Campos operativos: vienen de marOS, se ven en el editor pero no se editan (US1, escenario 5).
 * Sin guion bajo para que los usen la REST y las vinculaciones de bloques.
 */
function maros_property_fields(): array {
	return array(
		'maros_id'         => 'string',
		'maros_lodgify_id' => 'integer',
		'maros_etag'       => 'string',
		'maros_updated_at' => 'string',
		'maros_name'       => 'string',
		'maros_max_guests' => 'integer',
		'maros_bedrooms'   => 'integer',
		'maros_bathrooms'  => 'integer',
		'maros_beds'       => 'integer',
		'maros_area'       => 'string',
		'maros_municipality' => 'string', // Municipio (marOS location.municipality), para las migas de pan.
		'maros_lat'        => 'number',
		'maros_lng'        => 'number',
		'maros_check_in'   => 'string',
		'maros_check_out'  => 'string',
		'maros_deposit'    => 'number',
		'maros_cleaning'   => 'number',
		'maros_gallery'    => 'string', // Ids de adjuntos separados por comas.
		'maros_currency'   => 'string',
		'maros_price_from' => 'number', // Precio «desde» por noche que da marOS; nunca se calcula aquí.
		'maros_room_types' => 'string', // JSON: [{id, name, max_guests, units}].
		'maros_synced_at'  => 'string',
		'maros_calendar_etag'      => 'string',
		'maros_calendar_synced_at' => 'string',
		'maros_withdrawn'  => 'integer', // 1 si ya no es publicable en marOS.
		'maros_fees'       => 'string', // JSON: todas las tasas de Lodgify tal como las da marOS.
		'maros_nearby'     => 'string', // JSON: distancias en coche medidas con OpenStreetMap (marOS «nearby»).
		// Datos que piden los textos de las fichas (PC-15 §5, Julio 14/11). Vacío = marOS aún no lo da.
		'maros_pool'                => 'string', // none | private | communal | both (expediente, features.pool).
		'maros_pool_heating'        => 'string', // yes | no | ''.
		'maros_pool_heating_amount' => 'number', // Precio de calefacción de la piscina.
		'maros_pool_heating_freq'   => 'string', // PerStay | PerWeek (marOS spec 032); PerDay si viene de una tasa de Lodgify.
		'maros_pool_heating_included'   => 'string', // yes (incluida en el precio) | no | ''.
		'maros_pool_heating_mandatory'  => 'string', // yes (se suma siempre) | no (la pide el huésped) | ''.
		'maros_pool_heating_min_nights' => 'integer', // 7 con PerWeek.
		'maros_pools'               => 'string', // JSON: [{access, covered, heated, heating}] tal como lo da marOS.
		'maros_extra_cleaning'       => 'number', // Limpieza adicional durante la estancia.
		'maros_extra_cleaning_linen' => 'number', // Limpieza adicional con cambio de sábanas y toallas.
		'maros_self_check_in'       => 'string', // yes (ofrece llegada autónoma, como opción) | no | ''.
		'maros_faqs'                => 'string', // JSON: [{id, scope, question{en,es}, answer{en,es}}] de marOS (spec 091; wifi, spec 101 C).
		'maros_wifi_down'           => 'integer', // Bajada del wifi en Mbps (marOS spec 101 C); 0 si no hay o tiene más de 12 meses.
		'maros_wifi_up'             => 'integer', // Subida del wifi en Mbps.
		'maros_wifi_measured_on'    => 'string', // AAAA-MM-DD de la medida.
		'maros_wifi_source'         => 'string', // measured (medida en la casa) | manual (escrita en marOS) | ''.
		'maros_pets'                => 'string', // yes | no | '' (Lodgify, pets_allowed).
		'maros_pets_fee'            => 'number', // Suplemento por mascota.
		'maros_pets_fee_freq'       => 'string', // PerStay | PerDay.
		'maros_events'              => 'string', // yes | no | '' (se admiten eventos).
		'maros_license'             => 'string', // Número de registro turístico (VFT/…).
		'maros_cancellation'        => 'string', // JSON {en, es}: texto de la política de cancelación (marOS spec 075).
	);
}

/**
 * Campos que se editan en WordPress (no vienen de marOS). Los puede cambiar quien edita la propiedad.
 */
function maros_property_editorial_fields(): array {
	return array(
		// JSON: [{url, platform: instagram|youtube|tiktok, cover: id de adjunto}]. Cómo se muestran: D18.
		'mis_videos' => 'string',
	);
}

add_action( 'init', 'maros_register_types', 5 );

function maros_register_types(): void {
	register_post_type(
		'mis_property',
		array(
			'labels'       => array(
				'name'          => __( 'Properties', 'maros-connector' ),
				'singular_name' => __( 'Property', 'maros-connector' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-admin-home',
			'menu_position'=> 20,
			'has_archive'  => false,
			// /stay/<slug>/ (Julio, 13/11): base genérica sin tipología, igual que la página Alojamiento.
			'rewrite'      => array( 'slug' => 'stay', 'with_front' => false ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
			'taxonomies'   => array( 'zona', 'tipo-propiedad', 'equipamiento', 'coleccion' ),
		)
	);

	$taxonomies = array(
		'tipo-propiedad' => array( __( 'Property types', 'maros-connector' ), __( 'Property type', 'maros-connector' ), 'stay/type' ),
		'equipamiento'   => array( __( 'Amenities', 'maros-connector' ), __( 'Amenity', 'maros-connector' ), 'stay/amenity' ),
		'coleccion'      => array( __( 'Collections', 'maros-connector' ), __( 'Collection', 'maros-connector' ), 'stay/collection' ),
	);
	foreach ( $taxonomies as $tax => $labels ) {
		register_taxonomy(
			$tax,
			array( 'mis_property' ),
			array(
				'labels'            => array( 'name' => $labels[0], 'singular_name' => $labels[1] ),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => 'equipamiento' !== $tax,
				'rewrite'           => array( 'slug' => $labels[2], 'with_front' => false ),
			)
		);
	}

	foreach ( maros_property_fields() as $key => $type ) {
		register_post_meta(
			'mis_property',
			$key,
			array(
				'type'          => $type,
				'single'        => true,
				'show_in_rest'  => true,
				// Solo la sincronización escribe estos campos.
				'auth_callback' => '__return_false',
			)
		);
	}
}

add_action(
	'init',
	static function () {
		foreach ( maros_property_editorial_fields() as $key => $type ) {
			register_post_meta(
				'mis_property',
				$key,
				array(
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'maros_sanitize_videos',
					'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	},
	6
);

/**
 * Deja solo vídeos con URL https de plataformas conocidas.
 */
function maros_sanitize_videos( $value ): string {
	$list = is_string( $value ) ? json_decode( $value, true ) : $value;
	$out  = array();
	foreach ( is_array( $list ) ? $list : array() as $video ) {
		$url  = esc_url_raw( (string) ( $video['url'] ?? '' ), array( 'https' ) );
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		$platform = match ( true ) {
			(bool) preg_match( '/(^|\.)instagram\.com$/', $host ) => 'instagram',
			(bool) preg_match( '/(^|\.)(youtube\.com|youtu\.be)$/', $host ) => 'youtube',
			(bool) preg_match( '/(^|\.)tiktok\.com$/', $host ) => 'tiktok',
			default => '',
		};
		if ( $url && $platform ) {
			$out[] = array( 'url' => $url, 'platform' => $platform, 'cover' => (int) ( $video['cover'] ?? 0 ) );
		}
	}
	return (string) wp_json_encode( $out );
}

add_filter(
	'pll_get_post_types',
	static fn( array $types ): array => $types + array( 'mis_property' => 'mis_property' )
);
add_filter(
	'pll_get_taxonomies',
	static fn( array $tax ): array => $tax + array( 'tipo-propiedad' => 'tipo-propiedad', 'equipamiento' => 'equipamiento', 'coleccion' => 'coleccion' )
);
// Los campos operativos y los vídeos son iguales en todos los idiomas (spec 003).
add_filter(
	'pll_copy_post_metas',
	static fn( array $metas ): array => array_merge( $metas, array_keys( maros_property_fields() ), array_keys( maros_property_editorial_fields() ) )
);

register_activation_hook(
	__FILE__,
	static function () {
		maros_register_types();
		Maros_Calendar::install();
		Maros_Scheduler::ensure_scheduled();
		// Las reglas se regeneran en la siguiente carga, cuando Polylang ya ha añadido las de idioma
		// (al activar desde WP-CLI, un flush aquí dejaba /es/stay/… en 404).
		update_option( 'maros_flush_rewrite', 1, false );
	}
);

add_action(
	'init',
	static function () {
		if ( get_option( 'maros_flush_rewrite' ) ) {
			delete_option( 'maros_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	},
	999
);

register_deactivation_hook( __FILE__, array( 'Maros_Scheduler', 'unschedule' ) );
