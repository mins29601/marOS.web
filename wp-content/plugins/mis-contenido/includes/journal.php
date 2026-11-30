<?php
/**
 * URLs del Journal según el plan de redirecciones (spec 005, mapa del sitio; Julio, 30-11-2026):
 * entradas en /journal/<slug>/ en inglés y /es/blog/<slug>/ en español.
 *
 * - /journal/ lo pone la estructura de enlaces permanentes «/journal/%postname%/» (bootstrap y
 *   acción «entradas» de «marOS en pruebas»). Los tipos propios y las taxonomías no la heredan
 *   (todos con with_front false); categorías y etiquetas sí: /journal/category/<slug>/.
 * - En español, Polylang (gratuito) no traduce esa base y daría /es/journal/<slug>/: aquí se
 *   cambia a /es/blog/<slug>/ y se añade la regla que la resuelve. La URL /es/journal/<slug>/
 *   sigue resolviendo y WordPress la redirige con 301 a la buena (redirect_canonical).
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

const MIS_JOURNAL_BASE_ES = 'blog';

/** Base de las entradas sacada de la estructura de enlaces («journal»), o '' si no hay. */
function mis_journal_base(): string {
	$estructura = (string) get_option( 'permalink_structure' );
	return preg_match( '#^/([a-z0-9-]+)/%postname%/?$#', $estructura, $m ) ? $m[1] : '';
}

add_filter(
	'post_link',
	static function ( string $url, WP_Post $post ): string {
		$base = mis_journal_base();
		if ( '' === $base || ! function_exists( 'pll_get_post_language' ) || 'es' !== pll_get_post_language( $post->ID ) ) {
			return $url;
		}
		return (string) preg_replace( '#/es/' . preg_quote( $base, '#' ) . '/#', '/es/' . MIS_JOURNAL_BASE_ES . '/', $url, 1 );
	},
	20,
	2
);

add_action(
	'init',
	static function (): void {
		if ( '' === mis_journal_base() ) {
			return;
		}
		$es = '^es/' . MIS_JOURNAL_BASE_ES . '/([^/]+)/';
		add_rewrite_rule( $es . '?$', 'index.php?name=$matches[1]&lang=es', 'top' );
		add_rewrite_rule( $es . 'page/?([0-9]{1,})/?$', 'index.php?name=$matches[1]&page=$matches[2]&lang=es', 'top' );
	}
);

/** URL de la portada del Journal en el idioma actual (/journal/ o /es/blog/). */
function mis_journal_url(): string {
	$page = (int) get_option( 'page_for_posts' );
	if ( $page && function_exists( 'pll_get_post' ) ) {
		$page = (int) ( pll_get_post( $page ) ?: $page );
	}
	return $page ? (string) get_permalink( $page ) : home_url( '/' );
}

function mis_journal_es(): bool {
	return function_exists( 'pll_current_language' ) && 'es' === pll_current_language();
}

/** [mis_journal_migas] Enlace de vuelta al Journal encima del título de la entrada. */
add_shortcode(
	'mis_journal_migas',
	static function (): string {
		return sprintf(
			'<p class="mis-eyebrow mis-entrada__migas"><a href="%s">%s</a></p>',
			esc_url( mis_journal_url() ),
			esc_html( mis_journal_es() ? 'Blog' : 'Journal' )
		);
	}
);

/** [mis_journal_mas] Las tres entradas más recientes del mismo idioma, sin la actual. */
add_shortcode(
	'mis_journal_mas',
	static function (): string {
		$actual = get_the_ID();
		$es     = mis_journal_es();
		$args   = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'numberposts'         => 3,
			'post__not_in'        => $actual ? array( $actual ) : array(),
			'ignore_sticky_posts' => true,
		);
		if ( function_exists( 'pll_get_post_language' ) && $actual ) {
			$args['lang'] = (string) pll_get_post_language( $actual );
		}
		$posts = get_posts( $args );
		if ( ! $posts ) {
			return '';
		}
		$cards = '';
		foreach ( $posts as $p ) {
			$url    = get_permalink( $p );
			$cards .= sprintf(
				'<article class="mis-card mis-card--entrada"><a class="mis-card__foto" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a><div class="mis-card__body"><p class="mis-eyebrow">%3$s</p><h3 class="wp-block-post-title"><a href="%1$s">%4$s</a></h3></div></article>',
				esc_url( $url ),
				get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) ),
				esc_html( get_the_date( '', $p ) ),
				esc_html( get_the_title( $p ) )
			);
		}
		return sprintf(
			'<section class="mis-journal-mas"><div class="mis-journal-mas__head"><h2 class="wp-block-heading has-large-font-size">%s</h2><a class="mis-link-action" href="%s">%s</a></div><div class="mis-journal-mas__grid">%s</div></section>',
			esc_html( $es ? 'Más del blog' : 'More from the Journal' ),
			esc_url( mis_journal_url() ),
			esc_html( $es ? 'Ver todas las entradas' : 'See all articles' ),
			$cards
		);
	}
);

/*
 * Entradas destacadas (casilla «Destacada» / «Fijar en lo alto del blog»): en la portada del
 * Journal ocupan dos columnas de la rejilla (Julio, 30-11-2026). No suben arriba: la portada
 * sigue en orden de fecha, y la clase mis-destacada se pone en todas las páginas.
 */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ): void {
		if ( ! is_admin() && $q->is_main_query() && $q->is_home() ) {
			$q->set( 'ignore_sticky_posts', true );
		}
	}
);

add_filter(
	'post_class',
	static function ( array $classes, array $extra, int $post_id ): array {
		if ( 'post' === get_post_type( $post_id ) && is_sticky( $post_id ) ) {
			$classes[] = 'mis-destacada';
		}
		return $classes;
	},
	10,
	3
);

/**
 * [mis_journal_cta] Llamada a la acción al final de la entrada (Julio, 30-11-2026: «con algo más
 * de diseño»). Sustituye a la que llevaban escrita a mano las entradas de la web actual, que
 * entradas-web-actual.py quita del texto. Dos versiones según el público de la entrada
 * (meta mis_publico, de su categoría antigua): huéspedes → villas; propietarios → gestión.
 * Si hay persona de contacto (Ajustes → Contacto), sale su foto y su nombre.
 */
add_shortcode(
	'mis_journal_cta',
	static function (): string {
		$es     = mis_journal_es();
		$owners = 'owners' === get_post_meta( (int) get_the_ID(), 'mis_publico', true );
		$url    = static fn( string $slug, string $es_path, string $en_path ): string => function_exists( 'mis_page_url' ) && get_page_by_path( $slug ) ? mis_page_url( $slug ) : home_url( $es ? $es_path : $en_path );

		if ( $owners ) {
			$t = $es
				? array( 'Propietarios', 'Cuidamos tu casa como si fuera nuestra', 'Gestión de alquiler vacacional y de propiedades en Marbella, con un equipo local que conoce cada casa.', 'Ver la gestión', $url( 'owners', '/es/propietarios/', '/owners/' ) )
				: array( 'Owners', 'We look after your home as if it were ours', 'Holiday rental management and property management in Marbella, by a local team that knows every home.', 'How we manage homes', $url( 'owners', '/es/propietarios/', '/owners/' ) );
		} else {
			$t = $es
				? array( 'Tu estancia', 'Organiza tu estancia en Marbella', 'Cuéntanos tus fechas y quién viaja, y te proponemos la villa que mejor te encaja.', 'Ver las villas', $url( 'stay', '/es/alojamiento/', '/stay/' ) )
				: array( 'Your stay', 'Plan your stay in Marbella', 'Tell us your dates and who is travelling, and we will suggest the villa that suits you.', 'View the villas', $url( 'stay', '/es/alojamiento/', '/stay/' ) );
		}
		$contacto = $url( 'contact', '/es/contacto/', '/contact/' );
		$botones  = sprintf( '<a class="wp-element-button" href="%s">%s</a>', esc_url( $t[4] ), esc_html( $t[3] ) );
		$botones .= sprintf( '<a class="wp-element-button mis-cta__sec" href="%s">%s</a>', esc_url( $contacto ), esc_html( $es ? 'Habla con nosotros' : 'Talk to us' ) );
		$wa = function_exists( 'mis_contact' ) ? mis_contact( 'whatsapp' ) : '';
		if ( '' !== $wa ) {
			$botones .= sprintf( '<a class="mis-cta__wa" href="https://wa.me/%s" rel="noopener" target="_blank">WhatsApp · %s</a>', esc_attr( ltrim( mis_contact_digits( $wa ), '+' ) ), esc_html( $wa ) );
		}

		// Persona de contacto (huéspedes o propietarios), si está configurada.
		$quien = '';
		if ( function_exists( 'mis_person' ) ) {
			$para   = $owners ? 'owners' : 'guests';
			$nombre = (string) mis_person( $para, 'name' );
			$foto   = (int) mis_person( $para, 'photo' );
			if ( '' !== $nombre ) {
				$rol   = (string) mis_person( $para, $es ? 'role_es' : 'role_en' );
				$quien = sprintf(
					'<div class="mis-cta__quien">%s<p><strong>%s</strong>%s</p></div>',
					$foto ? wp_get_attachment_image( $foto, 'medium', false, array( 'class' => 'mis-cta__foto', 'alt' => $nombre, 'loading' => 'lazy' ) ) : '',
					esc_html( $nombre ),
					'' !== $rol ? '<br>' . esc_html( $rol ) : ''
				);
			}
		}

		return sprintf(
			'<aside class="mis-cta%s"><div class="mis-cta__in"><div class="mis-cta__texto"><p class="mis-eyebrow">%s</p><h2 class="mis-cta__titulo">%s</h2><p class="mis-cta__lead">%s</p><div class="mis-cta__botones">%s</div></div>%s</div></aside>',
			'' !== $quien ? ' mis-cta--persona' : '',
			esc_html( $t[0] ),
			esc_html( $t[1] ),
			esc_html( $t[2] ),
			$botones,
			$quien
		);
	}
);
