<?php
/**
 * Textos legales de la web actual (Julio, 18-12-2026: «copia los textos legales»; spec 002 FR-008, T57).
 *
 * Carga en las páginas de contenido-inicial.php (aviso legal, privacidad y términos, en inglés y español)
 * el texto que bajó legales-web-actual.py a legales-web-actual.json. La página de cookies pasa a ser el
 * documento de Complianz. Idempotente: solo sustituye el texto provisional («Legal text pending»,
 * «Texto legal pendiente», «Managed with Complianz»), salvo con «forzar», que pisa lo editado a mano.
 *
 * Uso: wp eval-file scripts/setup/legales-web-actual.php [forzar]
 * En pruebas y producción: workflow «marOS en la web», acción «legales».
 *
 * @package MarbellaInStyle
 */

$mis_forzar = in_array( 'forzar', $args ?? array(), true );
$mis_datos  = json_decode( (string) file_get_contents( __DIR__ . '/legales-web-actual.json' ), true );
if ( ! is_array( $mis_datos ) ) {
	WP_CLI::error( 'No puedo leer legales-web-actual.json.' );
}

// clave => slug en, slug es (los de contenido-inicial.php).
$mis_slugs = array(
	'legal'   => array( 'legal-notice', 'aviso-legal' ),
	'privacy' => array( 'privacy-policy', 'politica-de-privacidad' ),
	'terms'   => array( 'terms-and-conditions', 'terminos-y-condiciones' ),
	'cookies' => array( 'cookie-policy', 'politica-de-cookies' ),
);
$mis_provisional = '/Legal text pending|Texto legal pendiente|Managed with Complianz|Se gestiona con Complianz/';

/** La página de ese slug e idioma (Polylang), o 0. */
function mis_legal_page( string $slug, string $lang ): int {
	$ids = get_posts(
		array(
			'post_type'   => 'page',
			'name'        => $slug,
			'lang'        => $lang,
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

$mis_hechas = 0;
foreach ( $mis_slugs as $clave => $slugs ) {
	foreach ( array( 'en', 'es' ) as $i => $lang ) {
		$id = mis_legal_page( $slugs[ $i ], $lang );
		if ( ! $id ) {
			WP_CLI::warning( "No encuentro la página {$slugs[$i]} ($lang); ¿falta contenido-inicial.php?" );
			continue;
		}
		$actual = (string) get_post_field( 'post_content', $id );
		if ( ! $mis_forzar && ! preg_match( $mis_provisional, $actual ) ) {
			WP_CLI::log( "  = {$slugs[$i]} ($lang) ya tiene su texto; no se toca" );
			continue;
		}
		if ( 'cookies' === $clave ) {
			// Complianz genera y mantiene la política de cookies (D8).
			$html = '<!-- wp:shortcode -->[cmplz-document type="cookie-statement" region="eu"]<!-- /wp:shortcode -->';
		} else {
			$p    = $mis_datos[ $clave ][ $lang ] ?? null;
			$html = is_array( $p ) ? "<!-- wp:html -->\n" . $p['html'] . "\n<!-- /wp:html -->" : '';
		}
		if ( '' === $html ) {
			WP_CLI::warning( "Sin texto para $clave ($lang)." );
			continue;
		}
		// La misma sección a lo ancho que las demás páginas, con el texto a 760 px para que se lea bien.
		$html = '<!-- wp:group {"align":"full","layout":{"type":"constrained","contentSize":"760px"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|x-large","left":"var:preset|spacing|medium","right":"var:preset|spacing|medium"}}},"className":"mis-legal"} -->'
			. '<div class="wp-block-group alignfull mis-legal" style="padding-top:var(--wp--preset--spacing--x-large);padding-right:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--x-large);padding-left:var(--wp--preset--spacing--medium)">' . "\n"
			. $html . "\n</div><!-- /wp:group -->\n";
		$ok = wp_update_post( array( 'ID' => $id, 'post_content' => $html ), true );
		if ( is_wp_error( $ok ) ) {
			WP_CLI::warning( "{$slugs[$i]} ($lang): " . $ok->get_error_message() );
			continue;
		}
		++$mis_hechas;
		WP_CLI::log( "  ~ {$slugs[$i]} ($lang) con el texto de la web actual" );
	}
}
WP_CLI::success( "Textos legales: $mis_hechas páginas actualizadas." );
