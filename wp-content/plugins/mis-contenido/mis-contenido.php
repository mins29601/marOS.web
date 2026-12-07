<?php
/**
 * Plugin Name:       MIS Contenido
 * Description:       Tipos de contenido de Marbella in Style que se editan en WordPress: tours, servicios, zonas y lugares recomendados (spec 004).
 * Version:           0.2.0
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Text Domain:       mis-contenido
 * License:           GPL-2.0-or-later
 *
 * Los tipos viven en un plugin (no en el tema) para sobrevivir a un cambio de diseño (D17).
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

const MIS_CONTENIDO_VERSION = '0.2.0';

/**
 * Campos de los tours (spec 004, data-model). Se registran como metadatos con esquema para que
 * los usen la REST, las Abilities del MCP y las vinculaciones de bloques.
 */
function mis_tour_fields(): array {
	return array(
		'tour_duration'       => array( 'type' => 'string', 'label' => 'Duración' ),
		'tour_start_time'     => array( 'type' => 'string', 'label' => 'Hora de inicio' ),
		'tour_private'        => array( 'type' => 'boolean', 'label' => 'Privado' ),
		'tour_guide'          => array( 'type' => 'string', 'label' => 'Guía' ),
		'tour_languages'      => array( 'type' => 'string', 'label' => 'Idiomas' ),
		'tour_pickup'         => array( 'type' => 'string', 'label' => 'Recogida' ),
		'tour_price_from'     => array( 'type' => 'number', 'label' => 'Precio desde (€)' ),
		'tour_group_size'     => array( 'type' => 'string', 'label' => 'Tamaño de grupo' ),
		'tour_fareharbor_item'=> array( 'type' => 'string', 'label' => 'Id de artículo en FareHarbor' ),
		'tour_booking_mode'   => array( 'type' => 'string', 'label' => 'Reserva: fareharbor | formulario' ),
	);
}

function mis_service_fields(): array {
	return array(
		'service_summary'    => array( 'type' => 'string', 'label' => 'Resumen corto' ),
		'service_price_from' => array( 'type' => 'string', 'label' => 'Precio orientativo' ),
		'service_note'       => array( 'type' => 'string', 'label' => 'Nota bajo el botón (p. ej. «También si no te alojas con nosotros»)' ),
		'service_gallery'    => array( 'type' => 'string', 'label' => 'Fotos (ids de Medios separados por comas)' ),
	);
}

add_action( 'init', 'mis_contenido_register', 5 );

function mis_contenido_register(): void {
	// Tours en /experiences/<slug>/ (T41, mapa del sitio de la spec 005).
	register_post_type(
		'mis_tour',
		array(
			'labels'       => array(
				'name'          => __( 'Experiences', 'mis-contenido' ),
				'singular_name' => __( 'Experience', 'mis-contenido' ),
				'add_new_item'  => __( 'Add experience', 'mis-contenido' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-palmtree',
			'menu_position'=> 21,
			'has_archive'  => false,
			'rewrite'      => array( 'slug' => 'experiences', 'with_front' => false ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
			'taxonomies'   => array( 'zona', 'tipo-tour' ),
		)
	);

	register_post_type(
		'mis_service',
		array(
			'labels'       => array(
				'name'          => __( 'Services', 'mis-contenido' ),
				'singular_name' => __( 'Service', 'mis-contenido' ),
				'add_new_item'  => __( 'Add service', 'mis-contenido' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-star-filled',
			'menu_position'=> 22,
			'has_archive'  => false,
			// /services/<tipo>/<slug>/ (spec 005): %tipo-servicio% lo rellena mis_service_link().
			'rewrite'      => array( 'slug' => 'services/%tipo-servicio%', 'with_front' => false ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
			'taxonomies'   => array( 'zona', 'tipo-servicio', 'categoria-servicio' ),
		)
	);

	register_taxonomy(
		'zona',
		array( 'mis_property', 'mis_tour', 'mis_service', 'post' ),
		array(
			'labels'            => array(
				'name'          => __( 'Areas', 'mis-contenido' ),
				'singular_name' => __( 'Area', 'mis-contenido' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'areas', 'with_front' => false ),
		)
	);

	register_taxonomy(
		'tipo-servicio',
		array( 'mis_service' ),
		array(
			'labels'            => array(
				'name'          => __( 'Service types', 'mis-contenido' ),
				'singular_name' => __( 'Service type', 'mis-contenido' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'services', 'with_front' => false ),
		)
	);

	register_taxonomy(
		'tipo-tour',
		array( 'mis_tour' ),
		array(
			'labels'            => array(
				'name'          => __( 'Experience types', 'mis-contenido' ),
				'singular_name' => __( 'Experience type', 'mis-contenido' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'experiences/type', 'with_front' => false ),
		)
	);

	// Categorías de los filtros de la página Concierge (Julio, 24-11-2026). Un servicio puede tener
	// varias; no cambian la URL (eso lo hace el tipo de servicio).
	register_taxonomy(
		'categoria-servicio',
		array( 'mis_service' ),
		array(
			'labels'            => array(
				'name'          => __( 'Service categories', 'mis-contenido' ),
				'singular_name' => __( 'Service category', 'mis-contenido' ),
			),
			'public'            => false,
			'show_ui'           => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => false,
		)
	);

	foreach ( array( 'mis_tour' => mis_tour_fields() + mis_tour_ficha_fields(), 'mis_service' => mis_service_fields() ) as $post_type => $fields ) {
		foreach ( $fields as $key => $field ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'          => $field['type'],
					'label'         => $field['label'],
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
}

/**
 * Enlace de un servicio: /services/<tipo>/<slug>/ con el tipo de su idioma (p. ej.
 * /es/services/catering-es/chef-privado-en-marbella/). Sin tipo, «other».
 */
function mis_service_link( string $link, WP_Post $post ): string {
	if ( 'mis_service' !== $post->post_type || ! str_contains( $link, '%tipo-servicio%' ) ) {
		return $link;
	}
	$terms = get_the_terms( $post, 'tipo-servicio' );
	$slug  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : 'other';
	return str_replace( '%tipo-servicio%', $slug, $link );
}
add_filter( 'post_type_link', 'mis_service_link', 10, 2 );

// Polylang: tipos y taxonomías traducibles (FR-002).
add_filter(
	'pll_get_post_types',
	static function ( array $types ): array {
		return $types + array( 'mis_tour' => 'mis_tour', 'mis_service' => 'mis_service' );
	}
);
add_filter(
	'pll_get_taxonomies',
	static function ( array $taxonomies ): array {
		return $taxonomies + array( 'zona' => 'zona', 'tipo-servicio' => 'tipo-servicio', 'tipo-tour' => 'tipo-tour', 'categoria-servicio' => 'categoria-servicio' );
	}
);
// Solo los datos que no dependen del idioma se copian a la traducción (los textos, no).
add_filter(
	'pll_copy_post_metas',
	static function ( array $metas ): array {
		return array_merge( $metas, array( 'tour_private', 'tour_price_from', 'tour_fareharbor_item', 'tour_booking_mode', 'tour_kind', 'tour_gallery' ) );
	}
);

// Vinculación de bloques: «mis/tour» devuelve un dato del tour ya formateado.
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'mis/tour',
			array(
				'label'              => __( 'Experience data', 'mis-contenido' ),
				'get_value_callback' => 'mis_tour_binding_value',
				'uses_context'       => array( 'postId', 'postType' ),
			)
		);
	}
);

function mis_tour_binding_value( array $args, $block_instance ) {
	$post_id = $block_instance->context['postId'] ?? get_the_ID();
	$key     = $args['key'] ?? '';
	$es      = function_exists( 'pll_get_post_language' ) && 'es' === pll_get_post_language( $post_id );

	switch ( $key ) {
		case 'facts':
			$parts = array_filter(
				array(
					get_post_meta( $post_id, 'tour_duration', true ),
					get_post_meta( $post_id, 'tour_private', true ) ? ( $es ? 'Privado' : 'Private' ) : '',
					get_post_meta( $post_id, 'tour_languages', true ),
				)
			);
			return esc_html( implode( ' · ', $parts ) );
		case 'price':
			$price = (float) get_post_meta( $post_id, 'tour_price_from', true );
			if ( ! $price ) {
				// Con FareHarbor el precio se ve al reservar; sin él, se pide.
				return mis_tour_fareharbor( (int) $post_id ) ? '' : ( $es ? 'Precio a consultar' : 'Price on request' );
			}
			return esc_html( sprintf( $es ? 'Desde %s €' : 'From €%s', number_format_i18n( $price ) ) );
		case 'booking_url':
			return esc_url( mis_tour_book_url( (int) $post_id ) );
		default:
			$value = get_post_meta( $post_id, $key, true );
			return is_scalar( $value ) ? esc_html( (string) $value ) : '';
	}
}

// FareHarbor Lightframe: solo se carga en las fichas de tour (spec 004, US2).
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_singular( 'mis_tour' ) ) {
			wp_enqueue_script( 'fareharbor-lightframe', 'https://fareharbor.com/embeds/api/v1/?autolightframe=yes', array(), null, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		mis_contenido_register();
		flush_rewrite_rules();
	}
);

// Ficha de experiencia: secciones, caja de reserva, barra del móvil y relacionadas.
require_once __DIR__ . '/includes/tours.php';

// Datos de contacto (teléfono, email, redes) para el pie y la capa «Menú».
require_once __DIR__ . '/includes/contacto.php';

// Campos de las zonas (foto, frase corta, perfiles y «De un vistazo»).
require_once __DIR__ . '/includes/zonas.php';
require_once __DIR__ . '/includes/listados.php';
require_once __DIR__ . '/includes/estimador.php';
require_once __DIR__ . '/includes/estimador-informe.php';
require_once __DIR__ . '/includes/propietarios-agentes.php';
require_once __DIR__ . '/includes/zonas-vista.php';
// Slugs de las traducciones con «-es» y no «-2».
require_once __DIR__ . '/includes/slugs.php';
// Entradas en /journal/<slug>/ y /es/blog/<slug>/.
require_once __DIR__ . '/includes/journal.php';
// Portadas de los tipos de servicio (/services/<tipo>/) y sus tarjetas.
require_once __DIR__ . '/includes/servicios.php';
// Lugares recomendados por zona y sus herramientas MCP (Rebecca, desde ChatGPT).
require_once __DIR__ . '/includes/lugares.php';
require_once __DIR__ . '/includes/lugares-mcp.php';
// Fotos de Inicio en el móvil (carrusel y fotos a todo lo ancho).
require_once __DIR__ . '/includes/inicio.php';
