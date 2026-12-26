<?php
/**
 * Carga en el Journal las entradas nuevas escritas en marOS.content, como BORRADOR.
 *
 * Una entrada por archivo entradas-nuevas/<clave>.json, con su versión en inglés y en español
 * (título, slug, SEO de Yoast, texto y portada, en la misma carpeta). Nunca publica: quien
 * publica es Julio, desde WordPress (spec 002 de marOS.content, FR-003).
 * - Idempotente: una entrada que ya se cargó (meta mis_entrada_nueva) o cuyo slug ya existe no se
 *   toca, aunque esté editada, publicada o en la papelera.
 * - Única excepción, la portada: si la entrada la cargó este script, está en borrador o publicada y
 *   su portada es una de «fotos_retiradas» (sha1 del archivo), se cambia por la actual. Una portada
 *   puesta a mano en WordPress no se toca.
 * - En el texto, href="zona:<slug>" pasa a la URL de la guía de esa zona en el idioma de la
 *   entrada; si la zona no existe, queda el texto sin enlace y se avisa.
 *
 * Uso: wp eval-file scripts/setup/entradas-nuevas.php [simular]
 * En pruebas o producción: workflow «marOS en la web», acción «entradas-nuevas».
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
$mis_admins  = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
$mis_autor   = $mis_admins ? (int) $mis_admins[0] : 1;
wp_set_current_user( $mis_autor );

/** Id de la entrada ya cargada (por su clave) o de otra con el mismo slug e idioma; 0 si no hay. */
function mis_entrada_nueva_id( string $clave, string $lang, string $slug ): int {
	$base  = array( 'post_type' => 'post', 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ), 'numberposts' => 1, 'lang' => $lang, 'fields' => 'ids' );
	$found = get_posts( $base + array( 'meta_key' => 'mis_entrada_nueva', 'meta_value' => $clave ) );
	if ( ! $found ) {
		$found = get_posts( $base + array( 'name' => $slug ) );
	}
	return $found ? (int) $found[0] : 0;
}

/** Cambia href="zona:<slug>" por la URL de la guía en ese idioma, o quita el enlace si no existe. */
function mis_entrada_nueva_zonas( string $html, string $lang ): string {
	return (string) preg_replace_callback(
		'#<a href="zona:([a-z0-9-]+)">(.*?)</a>#s',
		static function ( array $m ) use ( $lang ): string {
			$ids = get_terms( array( 'taxonomy' => 'zona', 'slug' => $m[1], 'hide_empty' => false, 'fields' => 'ids', 'lang' => '' ) );
			$id  = is_array( $ids ) && $ids ? (int) pll_get_term( (int) $ids[0], $lang ) : 0;
			$url = $id ? get_term_link( $id, 'zona' ) : '';
			if ( ! is_string( $url ) || '' === $url ) {
				WP_CLI::warning( "    zona «{$m[1]}» sin guía en $lang: queda sin enlace" );
				return $m[2];
			}
			return '<a href="' . esc_url( wp_make_link_relative( $url ) ) . '">' . $m[2] . '</a>';
		},
		$html
	);
}

/** Copia la portada a la Biblioteca (una vez por entrada e idioma, para que cada una tenga su alt). */
function mis_entrada_nueva_foto( string $archivo, int $post_id, string $alt ): bool {
	$tmp = is_file( $archivo ) ? wp_tempnam( basename( $archivo ) ) : '';
	if ( '' === $tmp || ! copy( $archivo, $tmp ) ) {
		WP_CLI::warning( '    sin portada: ' . basename( $archivo ) );
		return false;
	}
	$att = media_handle_sideload( array( 'name' => basename( $archivo ), 'tmp_name' => $tmp ), $post_id, $alt );
	if ( is_wp_error( $att ) ) {
		wp_delete_file( $tmp );
		WP_CLI::warning( '    portada sin copiar: ' . $att->get_error_message() );
		return false;
	}
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	return (bool) set_post_thumbnail( $post_id, $att );
}

/** ¿La portada de esta entrada es una de las que ya se han retirado en el JSON? */
function mis_entrada_nueva_foto_retirada( int $post_id, string $clave, array $retiradas ): bool {
	if ( ! in_array( get_post_status( $post_id ), array( 'draft', 'publish' ), true ) || get_post_meta( $post_id, 'mis_entrada_nueva', true ) !== $clave ) {
		return false;
	}
	$archivo = (string) get_attached_file( (int) get_post_thumbnail_id( $post_id ) );
	return is_file( $archivo ) && in_array( sha1_file( $archivo ), $retiradas, true );
}

$mis_cuenta = array( 'nuevas' => 0, 'ya_estaban' => 0, 'portadas' => 0 );
$mis_fallos = 0;

foreach ( (array) glob( __DIR__ . '/entradas-nuevas/*.json' ) as $mis_archivo ) {
	$e = json_decode( (string) file_get_contents( $mis_archivo ), true );
	if ( ! is_array( $e ) || empty( $e['clave'] ) || empty( $e['en']['slug'] ) || empty( $e['es']['slug'] ) ) {
		WP_CLI::warning( 'No puedo leer ' . basename( $mis_archivo ) );
		++$mis_fallos;
		continue;
	}
	$ids       = array();
	$hay_nueva = false;
	foreach ( array( 'en', 'es' ) as $lang ) {
		$v    = $e[ $lang ];
		$id   = mis_entrada_nueva_id( $e['clave'], $lang, $v['slug'] );
		$foto = __DIR__ . '/entradas-nuevas/' . basename( (string) ( $v['foto'] ?? '' ) );
		if ( $id ) {
			$ids[ $lang ] = $id;
			++$mis_cuenta['ya_estaban'];
			WP_CLI::log( "  = $lang {$v['slug']} ya estaba (id $id, " . get_post_status( $id ) . ')' );
			if ( mis_entrada_nueva_foto_retirada( $id, $e['clave'], (array) ( $e['fotos_retiradas'] ?? array() ) ) ) {
				if ( $mis_simular ) {
					WP_CLI::log( '    portada: se cambiaría por ' . basename( $foto ) . ' (simulado)' );
				} elseif ( mis_entrada_nueva_foto( $foto, $id, $v['foto_alt'] ) ) {
					++$mis_cuenta['portadas'];
					WP_CLI::log( '    portada cambiada por ' . basename( $foto ) );
				} else {
					++$mis_fallos;
				}
			}
			continue;
		}
		if ( $mis_simular ) {
			WP_CLI::log( "  + $lang {$v['slug']} (simulado)" );
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'post',
					'post_status'  => 'draft',
					'post_name'    => $v['slug'],
					'post_title'   => $v['titulo'],
					'post_content' => mis_entrada_nueva_zonas( $v['contenido'], $lang ),
					'post_author'  => $mis_autor,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( "  ✗ $lang {$v['slug']}: " . $id->get_error_message() );
			++$mis_fallos;
			continue;
		}
		pll_set_post_language( $id, $lang );
		update_post_meta( $id, 'mis_entrada_nueva', $e['clave'] );
		update_post_meta( $id, 'mis_publico', 'owners' === ( $e['publico'] ?? '' ) ? 'owners' : 'guests' );
		update_post_meta( $id, '_yoast_wpseo_title', $v['seo_title'] );
		update_post_meta( $id, '_yoast_wpseo_metadesc', $v['metadesc'] );
		mis_entrada_nueva_foto( $foto, $id, $v['foto_alt'] );
		$ids[ $lang ] = $id;
		$hay_nueva    = true;
		++$mis_cuenta['nuevas'];
		WP_CLI::log( "  + $lang {$v['slug']} en borrador (id $id): " . admin_url( "post.php?post=$id&action=edit" ) );
	}
	if ( $hay_nueva && isset( $ids['en'], $ids['es'] ) ) {
		pll_save_post_translations( $ids );
	}
}

if ( $mis_fallos ) {
	WP_CLI::error( "$mis_fallos sin cargar." );
}
WP_CLI::success( sprintf( 'Entradas nuevas: %d en borrador, %d ya estaban, %d portadas cambiadas.', $mis_cuenta['nuevas'], $mis_cuenta['ya_estaban'], $mis_cuenta['portadas'] ) );
