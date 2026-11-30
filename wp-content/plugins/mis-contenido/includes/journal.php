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
