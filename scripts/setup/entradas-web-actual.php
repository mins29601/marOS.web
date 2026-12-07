<?php
/**
 * Importa al Journal las entradas de la web actual que se conservan tal cual (Julio, 30-11-2026).
 *
 * Cuáles: las de marOS.content/contenidos/revision-posts.csv con acción «Importar tal cual» o
 * «Importar tal cual (reescrito en 2025-26)» (spec 004 de marOS.content). Las bajó y limpió
 * entradas-web-actual.py; aquí solo se cargan desde entradas-web-actual.json:
 * - mismo slug, misma fecha e idioma (Polylang), con las traducciones en/es enlazadas;
 * - la foto destacada y las fotos del texto se copian a la Biblioteca de medios (ya no dependen
 *   de la web actual); si una falla, se avisa y la entrada se crea igual;
 * - idempotente: una entrada que ya existe (mismo slug e idioma) no se toca, salvo con «forzar»,
 *   que reescribe título, texto y fecha (pisa lo editado a mano en WordPress);
 * - la entrada de ejemplo de contenido-inicial.php («Your first day in Marbella») va a la papelera.
 *
 * Uso: wp eval-file scripts/setup/entradas-web-actual.php [simular] [forzar]
 * En pruebas: workflow «marOS en pruebas», acción «entradas».
 *
 * @package MarbellaInStyle
 */

if ( ! function_exists( 'pll_set_post_language' ) ) {
	WP_CLI::error( 'Falta Polylang.' );
}
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$mis_simular = in_array( 'simular', $args ?? array(), true );
$mis_forzar  = in_array( 'forzar', $args ?? array(), true );
$mis_datos   = json_decode( (string) file_get_contents( __DIR__ . '/entradas-web-actual.json' ), true );
if ( ! is_array( $mis_datos ) ) {
	WP_CLI::error( 'No puedo leer entradas-web-actual.json.' );
}

$mis_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
$mis_autor  = $mis_admins ? (int) $mis_admins[0] : 1;
wp_set_current_user( $mis_autor );

/** Copia una foto de la web actual a la Biblioteca (una sola vez por URL). Devuelve el id o 0. */
function mis_entrada_foto( string $url, int $post_id, string $alt = '' ): int {
	if ( '' === $url ) {
		return 0;
	}
	$ya = get_posts(
		array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'mis_origen', 'meta_value' => $url, 'lang' => '' )
	);
	if ( $ya ) {
		return (int) $ya[0];
	}
	$id = media_sideload_image( $url, $post_id, $alt, 'id' );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "    foto sin copiar ($url): " . $id->get_error_message() );
		return 0;
	}
	update_post_meta( (int) $id, 'mis_origen', $url );
	if ( '' !== $alt ) {
		update_post_meta( (int) $id, '_wp_attachment_image_alt', $alt );
	}
	return (int) $id;
}

/** Cambia las <img> que apuntan a la web actual por la copia en la Biblioteca. */
function mis_entrada_fotos_texto( string $html, int $post_id ): string {
	return (string) preg_replace_callback(
		'#<img\b[^>]*>#i',
		static function ( array $m ) use ( $post_id ): string {
			$tag = $m[0];
			if ( ! preg_match( '#\bsrc="(https?://(?:www\.)?marbellainstyle\.com/[^"]+)"#i', $tag, $src ) ) {
				return $tag;
			}
			$alt = preg_match( '#\balt="([^"]*)"#i', $tag, $a ) ? html_entity_decode( $a[1] ) : '';
			// La original, sin el sufijo de tamaño (-1024x683).
			$orig = (string) preg_replace( '#-\d+x\d+(\.[a-z0-9]+)$#i', '$1', $src[1] );
			$id   = mis_entrada_foto( $orig, $post_id, $alt );
			if ( ! $id ) {
				$id = mis_entrada_foto( $src[1], $post_id, $alt );
			}
			$nueva = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
			return $nueva ? str_replace( $src[1], $nueva, $tag ) : $tag;
		},
		$html
	);
}

$mis_ids    = array(); // "lang:slug" => id
$mis_cuenta = array( 'nuevas' => 0, 'actualizadas' => 0, 'ya_estaban' => 0 );

foreach ( $mis_datos as $e ) {
	$clave = $e['lang'] . ':' . $e['slug'];
	$found = get_posts(
		array( 'post_type' => 'post', 'name' => $e['slug'], 'post_status' => 'any', 'numberposts' => 1, 'lang' => $e['lang'], 'fields' => 'ids' )
	);
	if ( $found && ! $mis_forzar ) {
		$mis_ids[ $clave ] = (int) $found[0];
		++$mis_cuenta['ya_estaban'];
		WP_CLI::log( "  = {$e['lang']} /{$e['slug']}/ ya estaba" );
		continue;
	}
	if ( $mis_simular ) {
		WP_CLI::log( '  ' . ( $found ? '~' : '+' ) . " {$e['lang']} /{$e['slug']}/ (simulado)" );
		continue;
	}

	$post = array(
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'post_name'     => $e['slug'],
		'post_title'    => $e['titulo'],
		'post_content'  => '',
		'post_date'     => str_replace( 'T', ' ', $e['fecha'] ),
		'post_author'   => $mis_autor,
		'post_category' => array(),
	);
	if ( $found ) {
		$post['ID'] = (int) $found[0];
	}
	$id = $found ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "  ✗ {$e['lang']} /{$e['slug']}/: " . $id->get_error_message() );
		continue;
	}
	pll_set_post_language( $id, $e['lang'] );
	update_post_meta( $id, 'mis_id_antiguo', (int) $e['id_antiguo'] );
	// Público de la entrada: decide la llamada a la acción del final (huéspedes o propietarios).
	$propietarios = (bool) preg_grep( '/rental management|alquiler vacacional/i', (array) ( $e['categorias'] ?? array() ) );
	update_post_meta( $id, 'mis_publico', $propietarios ? 'owners' : 'guests' );

	// Las fotos, con el id ya creado para que queden adjuntas a la entrada.
	wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( mis_entrada_fotos_texto( $e['contenido'], $id ) ) ) );
	$foto = mis_entrada_foto( (string) $e['foto'], $id, (string) $e['foto_alt'] );
	if ( $foto ) {
		set_post_thumbnail( $id, $foto );
	}

	$mis_ids[ $clave ] = (int) $id;
	++$mis_cuenta[ $found ? 'actualizadas' : 'nuevas' ];
	WP_CLI::log( '  ' . ( $found ? '~' : '+' ) . " {$e['lang']} /{$e['slug']}/" . ( $e['quitado'] ? ' · quitado del maquetador: ' . count( $e['quitado'] ) : '' ) );
}

if ( ! $mis_simular ) {
	foreach ( $mis_datos as $e ) {
		if ( 'es' !== $e['lang'] || '' === $e['traduccion_de'] ) {
			continue;
		}
		$es = $mis_ids[ 'es:' . $e['slug'] ] ?? 0;
		$en = $mis_ids[ 'en:' . $e['traduccion_de'] ] ?? 0;
		if ( $es && $en ) {
			pll_save_post_translations( array( 'en' => $en, 'es' => $es ) );
		}
	}

	// Ya hay entradas de verdad: la de ejemplo sobra (a la papelera, se puede recuperar).
	foreach ( array( 'en' => 'marbella-guide-first-day', 'es' => 'guia-marbella-primer-dia' ) as $lang => $slug ) {
		foreach ( get_posts( array( 'post_type' => 'post', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'lang' => $lang, 'fields' => 'ids' ) ) as $pid ) {
			wp_trash_post( (int) $pid );
			WP_CLI::log( "  - $lang /$slug/ (ejemplo) a la papelera" );
		}
	}
}

WP_CLI::success( sprintf( 'Entradas: %d nuevas, %d actualizadas, %d ya estaban.', $mis_cuenta['nuevas'], $mis_cuenta['actualizadas'], $mis_cuenta['ya_estaban'] ) );
