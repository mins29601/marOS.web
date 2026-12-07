<?php
/**
 * Piezas comunes de las páginas índice: Zonas, Experiencias y Concierge llevan el mismo diseño
 * (Julio, 30-11-2026: «las páginas de experiences/ y concierge/ deberían tener un layout como en
 * areas/»). Portada con foto y el título encima, filtros en pastillas, tarjetas verticales con el
 * nombre sobre la foto y, al final, la franja de la persona de contacto.
 *
 *  mis_portada_html()   Portada (la usan [mis_zona_portada] y [mis_portada]).
 *  mis_tarjeta()        Tarjeta vertical (zonas, experiencias, servicios).
 *  mis_listado()        Filtros + rejilla de tarjetas, con el script que filtra y guarda #<filtro>.
 *
 *  [mis_portada]        Portada de Experiencias y Concierge: los textos son los del bloque de título
 *                       de la página (antetítulo, H1 y entradilla), que deja de pintarse abajo.
 *  [mis_listado_hablar] Franja final con la persona de contacto, con la pregunta de cada página.
 *
 * Las páginas usan la plantilla page-listado.html del tema (functions.php, page_template_hierarchy).
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

/** Portada a todo lo ancho: foto (o fondo liso), antetítulo, H1 y entradilla. */
function mis_portada_html( string $img, string $eyebrow, string $title, string $lead = '', string $mod = '' ): string {
	return sprintf(
		'<div class="mis-zona-cover%s%s">%s<div class="mis-zona-cover__in">%s<h1 class="mis-zona-cover__title">%s</h1>%s</div></div>',
		$img ? '' : ' mis-zona-cover--sin-foto',
		$mod ? ' mis-zona-cover--' . sanitize_html_class( $mod ) : '',
		$img,
		'' !== $eyebrow ? '<p class="mis-eyebrow">' . esc_html( $eyebrow ) . '</p>' : '',
		esc_html( $title ),
		'' !== $lead ? '<p class="mis-zona-cover__lead">' . esc_html( $lead ) . '</p>' : ''
	);
}

/**
 * Tarjeta vertical: foto 4:5 con el nombre encima, una etiqueta arriba a la izquierda y, debajo,
 * una línea en versalitas, el texto y una línea final (p. ej. el precio).
 *
 * @param array $a url, img (HTML del <img>), name, badge, tags, text, foot, filters (claves para
 *                 los filtros), heading (h2/h3).
 */
function mis_tarjeta( array $a ): string {
	$a = $a + array( 'url' => '', 'img' => '', 'name' => '', 'badge' => '', 'tags' => '', 'text' => '', 'foot' => '', 'filters' => array(), 'heading' => 'h3' );
	// Sin foto: la ilustración de las zonas, para que no quede un hueco beige entre fotos.
	if ( '' === $a['img'] && function_exists( 'mis_zona_sintetica' ) ) {
		$a['img'] = mis_zona_sintetica( (string) $a['url'], array(), 'mis-zcard__img' );
	}
	return sprintf(
		'<a class="mis-zcard" href="%1$s" data-f="%2$s"><span class="mis-zcard__ph">%3$s%4$s<%5$s class="mis-zcard__name">%6$s</%5$s></span>%7$s%8$s%9$s</a>',
		esc_url( $a['url'] ),
		esc_attr( implode( ' ', (array) $a['filters'] ) ),
		$a['img'],
		'' !== $a['badge'] ? '<span class="mis-zcard__count">' . esc_html( $a['badge'] ) . '</span>' : '',
		tag_escape( $a['heading'] ),
		esc_html( $a['name'] ),
		'' !== $a['tags'] ? '<span class="mis-zcard__tags">' . esc_html( $a['tags'] ) . '</span>' : '',
		'' !== $a['text'] ? '<span class="mis-zcard__text">' . esc_html( $a['text'] ) . '</span>' : '',
		'' !== $a['foot'] ? '<span class="mis-zcard__foot">' . esc_html( $a['foot'] ) . '</span>' : ''
	);
}

/**
 * Filtros en pastillas y rejilla de tarjetas. Un filtro muestra las tarjetas que llevan su clave en
 * data-f; el elegido se guarda en #<clave> para poder enlazarlo (como hacían Experiencias y Concierge).
 *
 * @param string[] $cards   Tarjetas (mis_tarjeta).
 * @param array    $filtros clave => nombre, en su orden. Vacío: sin filtros.
 */
function mis_listado( array $cards, array $filtros = array(), string $todos = '', string $aria = '' ): string {
	if ( ! $cards ) {
		return '';
	}
	$chips = '';
	if ( $filtros ) {
		$buttons = '<button type="button" data-f="" aria-pressed="true">' . esc_html( $todos ) . '</button>';
		foreach ( $filtros as $key => $name ) {
			$buttons .= '<button type="button" data-f="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
		}
		$chips = '<div class="mis-zfilters" role="group" aria-label="' . esc_attr( $aria ) . '">' . $buttons . '</div>';
	}
	$grid = '<div class="mis-zgrid">' . implode( '', $cards ) . '</div>';
	// Sin «&&»: wptexturize lo estropea si el shortcode va en un bloque Shortcode.
	$js = $chips ? "<script>(function(s){var w=s.parentElement,f=w.querySelector('.mis-zfilters'),g=w.querySelector('.mis-zgrid');if(!f||!g)return;function sel(p){f.querySelectorAll('button').forEach(function(x){x.setAttribute('aria-pressed',String(x.dataset.f===p));});g.querySelectorAll('.mis-zcard').forEach(function(c){c.hidden=p?(' '+c.dataset.f+' ').indexOf(' '+p+' ')<0:false;});}f.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;sel(b.dataset.f);history.replaceState(null,'',b.dataset.f?'#'+b.dataset.f:location.pathname+location.search);});var h=location.hash.slice(1);if(h)if(f.querySelector('[data-f=\"'+CSS.escape(h)+'\"]'))sel(h);})(document.currentScript);</script>" : '';
	return '<div class="mis-zonas">' . $chips . $grid . $js . '</div>';
}

// ------------------------------------------------------------------ páginas índice

/** Slugs de las páginas que usan page-listado.html, con su clave (experiences|concierge|owners). */
function mis_listado_paginas(): array {
	return array(
		'experiences' => 'experiences',
		'experiencias' => 'experiences',
		'services'    => 'concierge',
		'servicios'   => 'concierge',
		'concierge'   => 'concierge',
		'conserjeria' => 'concierge',
		// Propietarios (PC-01 de marOS.content): misma portada y franja de la persona (Julio).
		'owners'       => 'owners',
		'propietarios' => 'owners',
	);
}

/** experiences | concierge si la página actual es una página índice; si no, ''. */
function mis_listado_actual(): string {
	if ( ! is_page() ) {
		return '';
	}
	$page = get_queried_object();
	if ( ! $page instanceof WP_Post ) {
		return '';
	}
	$slug = (string) preg_replace( '/-(es|en)$/', '', $page->post_name );
	return mis_listado_paginas()[ $slug ] ?? '';
}

/**
 * Textos del bloque de título que la página lleva al principio (antetítulo, H1 y entradilla). Son
 * los que edita el equipo en WordPress; la portada los pinta encima de la foto.
 */
function mis_listado_titulo( int $page_id ): array {
	$out = array( 'eyebrow' => '', 'title' => '', 'lead' => '' );
	foreach ( parse_blocks( (string) get_post_field( 'post_content', $page_id, 'raw' ) ) as $block ) {
		$src = serialize_block( $block );
		if ( 'core/group' !== $block['blockName'] || ! preg_match( '#<h1[^>]*>(.*?)</h1>#s', $src, $h ) ) {
			continue;
		}
		$out['title'] = trim( wp_strip_all_tags( $h[1] ) );
		if ( preg_match( '#<p class="[^"]*mis-eyebrow[^"]*"[^>]*>(.*?)</p>#s', $src, $m ) ) {
			$out['eyebrow'] = trim( wp_strip_all_tags( $m[1] ) );
		}
		if ( preg_match( '#<p class="[^"]*mis-muted[^"]*"[^>]*>(.*?)</p>#s', $src, $m ) ) {
			$out['lead'] = trim( wp_strip_all_tags( $m[1] ) );
		}
		break;
	}
	return array_map( 'html_entity_decode', $out );
}

add_shortcode(
	'mis_portada',
	static function () {
		$clave = mis_listado_actual();
		$page  = get_queried_object_id();
		if ( ! $clave || ! $page ) {
			return '';
		}
		$t = mis_listado_titulo( $page );
		if ( '' === $t['title'] ) {
			$t['title'] = get_the_title( $page );
		}
		// Otra página puede cambiar los textos (el informe de propietarios, estimador-informe.php).
		$t = (array) apply_filters( 'mis_portada_textos', $t, $clave );
		$attr = array( 'class' => 'mis-zona-cover__img', 'fetchpriority' => 'high', 'sizes' => '100vw', 'alt' => '' );
		$img  = '';
		if ( has_post_thumbnail( $page ) ) {
			$img = get_the_post_thumbnail( $page, 'full', $attr );
		} else {
			// Sin foto propia: la de la tarjeta de Inicio (Ajustes → Inicio), y si no, la ilustración.
			$foto = function_exists( 'mis_inicio_foto' ) ? (int) mis_inicio_foto( $clave ) : 0;
			$img  = $foto ? wp_get_attachment_image( $foto, 'full', false, $attr ) : mis_zona_sintetica( $clave, array( 'beach' ), 'mis-zona-cover__img' );
		}
		// Propietarios: la calculadora sube a la portada y se monta sobre la foto (Julio, 1-12-2026).
		return mis_portada_html( $img, $t['eyebrow'], $t['title'], $t['lead'], 'owners' === $clave ? 'own' : '' );
	}
);

/*
 * En las páginas índice, el bloque de título ya está en la portada: no se repite debajo. Y la rejilla
 * de experiencias o el listado de servicios pasan a las tarjetas de Zonas (sin el grupo que los
 * envolvía, que les daba otros márgenes).
 */
add_filter(
	'render_block_core/group',
	static function ( string $html, array $block ): string {
		if ( ! mis_listado_actual() || 'main' === ( $block['attrs']['tagName'] ?? '' ) ) {
			return $html;
		}
		if ( str_contains( $html, '<h1' ) && ! str_contains( $html, 'mis-zona-cover' ) ) {
			return '';
		}
		// Sirve con el patrón sin desplegar, desplegado en el editor o con el shortcode suelto.
		$src = serialize_block( $block );
		if ( str_contains( $src, 'marbellainstyle/tour-grid' ) || str_contains( $src, 'mis-tour-grid' ) ) {
			return mis_experiencias_listado();
		}
		if ( preg_match( '#marbellainstyle/service-(list|grid)|mis_servicios_(listado|tipos)#', $src ) ) {
			return do_shortcode( '[mis_servicios_listado]' );
		}
		return $html;
	},
	10,
	2
);

/** Experiencias del idioma actual en tarjetas de Zonas, con los filtros por tipo. */
function mis_experiencias_listado(): string {
	$es  = function_exists( 'pll_current_language' ) && 'es' === pll_current_language();
	$ids = get_posts(
		array(
			'post_type'        => 'mis_tour',
			'post_status'      => 'publish',
			'numberposts'      => -1,
			'fields'           => 'ids',
			'orderby'          => 'title',
			'order'            => 'ASC',
			'lang'             => $es ? 'es' : 'en',
			'suppress_filters' => false,
		)
	);
	$cards  = array();
	$usados = array();
	foreach ( $ids as $id ) {
		$terms = get_the_terms( $id, 'tipo-tour' );
		$terms = $terms && ! is_wp_error( $terms ) ? $terms : array();
		$keys  = array_map( static fn( $t ) => $t->slug, $terms );
		foreach ( $terms as $t ) {
			$usados[ $t->slug ] = $t;
		}
		$facts = array_filter(
			array(
				(string) get_post_meta( $id, 'tour_duration', true ),
				get_post_meta( $id, 'tour_private', true ) ? ( $es ? 'Privado' : 'Private' ) : '',
			)
		);
		$price = function_exists( 'mis_tour_binding_value' ) ? html_entity_decode( wp_strip_all_tags( (string) mis_tour_binding_value( array( 'key' => 'price' ), (object) array( 'context' => array( 'postId' => $id ) ) ) ) ) : '';
		$thumb = (int) get_post_thumbnail_id( $id );
		$text  = (string) get_post_field( 'post_excerpt', $id, 'raw' );
		$cards[] = mis_tarjeta(
			array(
				'url'     => (string) get_permalink( $id ),
				'img'     => $thumb ? wp_get_attachment_image( $thumb, 'large', false, array( 'class' => 'mis-zcard__img', 'loading' => 'lazy', 'alt' => '', 'sizes' => '(min-width: 1024px) 33vw, (min-width: 600px) 50vw, 100vw' ) ) : '',
				'name'    => get_the_title( $id ),
				'badge'   => $terms ? wp_specialchars_decode( $terms[0]->name ) : ( function_exists( 'mis_tour_kind_label' ) ? mis_tour_kind_label( mis_tour_kind( $id ), $es ) : '' ),
				'tags'    => implode( ' · ', $facts ),
				'text'    => '' !== $text ? wp_trim_words( wp_strip_all_tags( $text ), 22 ) : '',
				'foot'    => $price,
				'filters' => $keys,
			)
		);
	}
	// Filtros en el orden de mis_tour_tipos(); los tipos que no estén ahí, al final.
	$orden = function_exists( 'mis_tour_tipos' ) ? array_keys( mis_tour_tipos() ) : array();
	uksort(
		$usados,
		static function ( $a, $b ) use ( $orden ) {
			$pa = array_search( preg_replace( '/-es$/', '', $a ), $orden, true );
			$pb = array_search( preg_replace( '/-es$/', '', $b ), $orden, true );
			return ( false === $pa ? 99 : $pa ) <=> ( false === $pb ? 99 : $pb );
		}
	);
	$filtros = array_map( static fn( $t ) => wp_specialchars_decode( $t->name ), $usados );
	$out     = mis_listado( $cards, count( $filtros ) > 1 ? $filtros : array(), $es ? 'Todas' : 'All', $es ? 'Filtrar experiencias' : 'Filter experiences' );
	return '' !== $out ? $out : '<div class="mis-zonas"><p>' . esc_html( $es ? 'Próximamente.' : 'Coming soon.' ) . '</p></div>';
}

add_shortcode(
	'mis_listado_hablar',
	static function () {
		$preguntas = array(
			'experiences' => array( 'Not sure which experience to choose?', '¿No sabes qué experiencia elegir?' ),
			'concierge'   => array( 'Looking for something that is not here?', '¿Buscas algo que no está aquí?' ),
			'owners'      => array( 'Would you rather talk it through?', '¿Prefieres hablarlo?', 'owners', 'and the team will tell you what we can do for your home.', 'y el equipo te cuentan qué podemos hacer por tu casa.' ),
		);
		$p = $preguntas[ mis_listado_actual() ] ?? null;
		if ( ! $p ) {
			return '';
		}
		$extra   = isset( $p[3] ) ? ' texto_en="' . esc_attr( $p[3] ) . '" texto_es="' . esc_attr( $p[4] ) . '"' : '';
		$persona = do_shortcode( '[mis_persona para="' . ( $p[2] ?? 'guests' ) . '" en="' . esc_attr( $p[0] ) . '" es="' . esc_attr( $p[1] ) . '"' . $extra . ']' );
		return '' !== $persona ? mis_zona_seccion( $persona, '', true ) : '';
	}
);
