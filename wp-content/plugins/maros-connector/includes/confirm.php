<?php
/**
 * Página del enlace del email de confirmación (marOS spec 074).
 *
 * El email lleva `/?mis_confirm=<token>` (o `/es/?mis_confirm=…`). La página enseña el resumen de la
 * solicitud y un botón: nunca confirma al abrirla, porque los antivirus del correo abren los enlaces
 * solos. El token solo viaja a marOS por la ruta REST `maros/v1/booking-request/confirm`; no se
 * guarda ni se escribe en el registro, la página no se cachea y no manda el referer.
 *
 * @package MarosConnector
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'template_redirect',
	static function () {
		if ( ! isset( $_GET['mis_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$raw   = (string) wp_unslash( $_GET['mis_confirm'] ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$token = preg_match( '/^[A-Za-z0-9_-]{43}$/', $raw ) ? $raw : '';
		$es    = function_exists( 'pll_current_language' ) ? 'es' === pll_current_language() : str_starts_with( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/es/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$t     = static fn( string $en, string $es_text ) => $es ? $es_text : $en;

		nocache_headers();
		header( 'Cache-Control: no-store, private' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		status_header( 200 );

		$config = array(
			'url'   => esc_url_raw( rest_url( 'maros/v1/booking-request/confirm' ) ),
			'token' => $token,
			'lang'  => $es ? 'es' : 'en',
			'text'  => array(
				'invalid'   => $t( 'This link is not valid or has already been used. If you have any questions, write to us.', 'El enlace no es válido o ya se ha usado. Si tienes dudas, escríbenos.' ),
				'error'     => $t( 'We couldn’t check your link right now. Try again in a moment.', 'Ahora no hemos podido comprobar tu enlace. Vuelve a intentarlo en un momento.' ),
				'confirmed' => $t( 'Request confirmed. Our team will reply within 24 hours with the next steps.', 'Solicitud confirmada. El equipo te responderá en 24 horas con los siguientes pasos.' ),
			),
		);
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
		<?php wp_head(); ?>
</head>
<body <?php body_class( 'mis-confirm-page' ); ?>>
		<?php wp_body_open(); ?>
<div class="wp-site-blocks">
		<?php
		if ( function_exists( 'block_template_part' ) ) {
			// Las partes del tema llevan shortcodes ([mis_logo], [mis_menu]…): fuera de la plantilla de
			// bloques nadie los procesa, así que se procesan aquí.
			ob_start();
			block_template_part( 'header' );
			echo do_shortcode( (string) ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
<main id="main" class="mis-confirm" style="max-width:40rem;margin:0 auto;padding:var(--wp--preset--spacing--x-large,4rem) var(--wp--preset--spacing--medium,1.5rem)">
	<h1 class="wp-block-heading" tabindex="-1" data-confirm-title><?php echo esc_html( $t( 'Confirm your booking request', 'Confirma tu solicitud de reserva' ) ); ?></h1>
	<p data-confirm-status role="status"><?php echo esc_html( $t( 'Checking your link…', 'Comprobando tu enlace…' ) ); ?></p>
	<div data-confirm-summary hidden>
		<dl class="mis-confirm__summary">
			<dt><?php echo esc_html( $t( 'Home', 'Casa' ) ); ?></dt><dd data-confirm-field="property"></dd>
			<dt><?php echo esc_html( $t( 'Dates', 'Fechas' ) ); ?></dt><dd data-confirm-field="dates"></dd>
			<dt><?php echo esc_html( $t( 'Guests', 'Huéspedes' ) ); ?></dt><dd data-confirm-field="guests"></dd>
			<dt><?php echo esc_html( $t( 'Total', 'Total' ) ); ?></dt><dd data-confirm-field="total"></dd>
			<dt><?php echo esc_html( $t( 'Reference', 'Referencia' ) ); ?></dt><dd data-confirm-field="reference"></dd>
		</dl>
		<p><?php echo esc_html( $t( 'By confirming, our team reviews your request. Nothing is charged now: if we accept it, we send you a secure link to pay, and the dates are yours once you pay.', 'Al confirmar, el equipo revisa tu solicitud. No se cobra nada ahora: si la aceptamos, te enviamos un enlace seguro para pagar, y las fechas son tuyas al pagar.' ) ); ?></p>
		<button type="button" class="wp-element-button" data-confirm-button><?php echo esc_html( $t( 'Confirm my request', 'Confirmar mi solicitud' ) ); ?></button>
	</div>
	<p><a href="<?php echo esc_url( home_url( $es ? '/es/' : '/' ) ); ?>"><?php echo esc_html( $t( 'Back to home', 'Volver al inicio' ) ); ?></a></p>
</main>
		<?php
		if ( function_exists( 'block_template_part' ) ) {
			// Las partes del tema llevan shortcodes ([mis_logo], [mis_menu]…): fuera de la plantilla de
			// bloques nadie los procesa, así que se procesan aquí.
			ob_start();
			block_template_part( 'footer' );
			echo do_shortcode( (string) ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
</div>
<script>
( function ( c ) {
	var status = document.querySelector( '[data-confirm-status]' ), box = document.querySelector( '[data-confirm-summary]' ), button = document.querySelector( '[data-confirm-button]' );
	function say( text ) { status.textContent = text; }
	function send( preview ) {
		return fetch( c.url, { method: 'POST', credentials: 'same-origin', referrerPolicy: 'no-referrer', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { token: c.token, preview: preview, lang: c.lang } ) } )
			.then( function ( r ) { return r.json().then( function ( b ) { return { status: r.status, body: b }; } ); } );
	}
	function fail( r ) { say( r && r.body && r.body.message ? r.body.message : c.text.error ); box.hidden = true; }
	if ( ! c.token ) { say( c.text.invalid ); return; }
	send( true ).then( function ( r ) {
		if ( r.status !== 200 ) { return fail( r ); }
		Object.keys( r.body ).forEach( function ( k ) { var el = document.querySelector( '[data-confirm-field="' + k + '"]' ); if ( el ) { el.textContent = r.body[ k ]; } } );
		say( '' ); box.hidden = false;
	} ).catch( function () { fail(); } );
	button.addEventListener( 'click', function () {
		button.disabled = true;
		send( false ).then( function ( r ) {
			if ( r.status !== 200 || ! r.body.confirmed ) { button.disabled = false; return fail( r ); }
			button.hidden = true; say( c.text.confirmed );
			document.querySelector( '[data-confirm-title]' ).focus();
		} ).catch( function () { button.disabled = false; fail(); } );
	} );
}( <?php echo wp_json_encode( $config ); ?> ) );
</script>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
		exit;
	}
);
