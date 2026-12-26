<?php
/**
 * Pone la portada postal (ilustración) en las entradas del Journal traídas de la web actual.
 *
 * Los datos están en portadas-postal.json y las imágenes en portadas-postal/. No toca los textos.
 * - Solo cambia la portada si sigue siendo la foto importada (meta mis_origen del adjunto) o una
 *   versión anterior de la postal. Una portada puesta a mano en WordPress no se toca.
 * - Idempotente: la postal lleva su sha1 en la meta mis_portada_postal.
 * - No borra nada: las fotos anteriores quedan en la Biblioteca.
 * - Al final avisa de las entradas publicadas sin portada postal.
 *
 * Uso: wp eval-file scripts/setup/portadas-postal.php [simular]
 * En pruebas o producción: workflow «marOS en la web», acción «portadas».
 *
 * @package MarbellaInStyle
 */

if ( ! function_exists( 'pll_get_post_language' ) ) {
	WP_CLI::error( 'Falta Polylang.' );
}
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$mis_simular = in_array( 'simular', $args ?? array(), true );
$mis_datos   = json_decode( (string) file_get_contents( __DIR__ . '/portadas-postal.json' ), true );
if ( ! is_array( $mis_datos ) ) {
	WP_CLI::error( 'No puedo leer portadas-postal.json.' );
}
$mis_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( $mis_admins ? (int) $mis_admins[0] : 1 );

/** Id de la entrada importada (por su id en la web actual o, si no, por slug e idioma); 0 si no hay. */
function mis_postal_entrada( array $p ): int {
	$base  = array( 'post_type' => 'post', 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ), 'numberposts' => 1, 'lang' => $p['lang'], 'fields' => 'ids' );
	$found = get_posts( $base + array( 'meta_key' => 'mis_id_antiguo', 'meta_value' => (string) $p['id_antiguo'] ) );
	if ( ! $found ) {
		$found = get_posts( $base + array( 'name' => $p['slug'] ) );
	}
	return $found ? (int) $found[0] : 0;
}

/** Copia la postal a la Biblioteca y la pone de portada. */
function mis_postal_poner( string $archivo, string $sha1, int $post_id, string $alt ): bool {
	$tmp = wp_tempnam( basename( $archivo ) );
	if ( '' === $tmp || ! copy( $archivo, $tmp ) ) {
		WP_CLI::warning( '    no puedo copiar ' . basename( $archivo ) );
		return false;
	}
	$att = media_handle_sideload( array( 'name' => basename( $archivo ), 'tmp_name' => $tmp ), $post_id, $alt );
	if ( is_wp_error( $att ) ) {
		wp_delete_file( $tmp );
		WP_CLI::warning( '    postal sin copiar: ' . $att->get_error_message() );
		return false;
	}
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	update_post_meta( $att, 'mis_portada_postal', $sha1 );
	return (bool) set_post_thumbnail( $post_id, $att );
}

$mis_cuenta = array( 'cambiadas' => 0, 'ya_estaban' => 0, 'a_mano' => 0 );
$mis_fallos = 0;

foreach ( $mis_datos as $p ) {
	$nombre  = "{$p['lang']} /{$p['slug']}/";
	$archivo = __DIR__ . '/portadas-postal/' . basename( (string) $p['foto'] );
	$id      = mis_postal_entrada( $p );
	if ( ! $id || ! is_file( $archivo ) ) {
		WP_CLI::warning( "  ✗ $nombre: " . ( $id ? 'falta ' . basename( $archivo ) : 'no encuentro la entrada' ) );
		++$mis_fallos;
		continue;
	}
	$sha1   = (string) sha1_file( $archivo );
	$actual = (int) get_post_thumbnail_id( $id );
	$postal = $actual ? (string) get_post_meta( $actual, 'mis_portada_postal', true ) : '';
	if ( $postal === $sha1 ) {
		++$mis_cuenta['ya_estaban'];
		WP_CLI::log( "  = $nombre ya tiene su postal" );
		continue;
	}
	if ( $actual && '' === $postal && get_post_meta( $actual, 'mis_origen', true ) !== $p['foto_anterior'] ) {
		++$mis_cuenta['a_mano'];
		WP_CLI::log( "  · $nombre (id $id) tiene otra portada, no se toca: " . basename( (string) get_attached_file( $actual ) ) );
		continue;
	}
	if ( $mis_simular ) {
		WP_CLI::log( "  ~ $nombre (id $id, " . get_post_status( $id ) . ') se cambiaría por ' . basename( $archivo ) . ' (simulado)' );
		continue;
	}
	if ( ! mis_postal_poner( $archivo, $sha1, $id, (string) $p['foto_alt'] ) ) {
		++$mis_fallos;
		continue;
	}
	++$mis_cuenta['cambiadas'];
	WP_CLI::log( "  ~ $nombre (id $id): " . basename( $archivo ) . " (antes, adjunto $actual)" );
}

// Publicadas sin postal: las de entradas-nuevas.php llevan la suya y no se cuentan.
foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'lang' => '' ) ) as $mis_p ) {
	if ( '' === (string) get_post_meta( $mis_p->ID, 'mis_entrada_nueva', true ) && '' === (string) get_post_meta( (int) get_post_thumbnail_id( $mis_p->ID ), 'mis_portada_postal', true ) ) {
		WP_CLI::log( '  ? sin postal: ' . pll_get_post_language( $mis_p->ID ) . " /{$mis_p->post_name}/ (id {$mis_p->ID})" );
	}
}

if ( $mis_fallos ) {
	WP_CLI::error( "$mis_fallos sin cambiar." );
}
WP_CLI::success( sprintf( 'Portadas postal: %d cambiadas, %d ya estaban, %d con otra portada.', $mis_cuenta['cambiadas'], $mis_cuenta['ya_estaban'], $mis_cuenta['a_mano'] ) );
