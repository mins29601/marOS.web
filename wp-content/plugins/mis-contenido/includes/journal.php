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
