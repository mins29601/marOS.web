<?php
/**
 * [mis_estimador] Estimación de ingresos para propietarios con acceso por email (spec 070 de
 * mins29601/marOS, «Informe con acceso por email», Julio 7-12-2026; contrato en «Contrato con la
 * web» del PR #239 de marOS).
 *
 * La web ya no enseña cifras: el propietario deja zona o dirección, tipo, dormitorios, piscina, uso
 * propio y sus datos; WordPress lo manda a marOS (POST /v1/owner-estimates) y marOS le envía por
 * email un enlace a su informe privado (/owners/report/<token>, includes/estimador-informe.php).
 * Ninguna cifra llega al navegador antes de ese enlace.
 *
 * La página pone el título de la sección (#estimator / #estimador) y la nota de estimación
 * (scripts/setup/propietarios.php); aquí, el formulario y su envío.
 *
 * Contra el abuso: campo trampa, Turnstile si están MIS_TURNSTILE_SITEKEY y MIS_TURNSTILE_SECRET en
 * wp-config.php, 5 solicitudes por IP y hora y 3 por email y día (además del límite de marOS).
 * WordPress no guarda la solicitud (D4): solo la reenvía.
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

/** Versión del texto de consentimiento que marOS guarda con la solicitud. */
const MIS_EST_CONSENT_VERSION = 'owners-estimate-2026-12';

/** Zonas (propuesta del hilo de la calculadora, pendiente de que Julio la confirme). */
function mis_est_zonas(): array {
	return array(
		'golden-mile'   => array( 'Golden Mile', 'Milla de Oro' ),
		'marbella-east' => array( 'Marbella East (Río Real, El Rosario)', 'Marbella Este (Río Real, El Rosario)' ),
		'guadalmina'    => array( 'Guadalmina and San Pedro', 'Guadalmina y San Pedro' ),
		'estepona'      => array( 'New Golden Mile and Estepona', 'New Golden Mile y Estepona' ),
		'mijas'         => array( 'Mijas and La Cala', 'Mijas y La Cala' ),
		'other'         => array( 'Somewhere else', 'Otra zona' ),
	);
}

/** Tipos de vivienda: clave => [inglés, español]. */
function mis_est_tipos(): array {
	return array(
		'villa'     => array( 'Villa', 'Villa' ),
		'apartment' => array( 'Apartment or penthouse', 'Apartamento o ático' ),
		'townhouse' => array( 'Townhouse', 'Adosado' ),
	);
}

/** Uso propio previsto: clave => [inglés, español]. */
function mis_est_usos(): array {
	return array(
		'none'      => array( 'I don’t use it', 'No la uso' ),
		'few_weeks' => array( 'A few weeks a year', 'Algunas semanas al año' ),
		'summer'    => array( 'The summer months', 'Los meses de verano' ),
		'unsure'    => array( 'Not sure yet', 'Aún no lo sé' ),
	);
}

/** URL de la página de propietarios en el idioma pedido (también desde la API, sin idioma actual). */
function mis_est_owners_url( bool $es ): string {
	$page = get_page_by_path( 'owners' );
	if ( ! $page ) {
		return home_url( $es ? '/es/propietarios/' : '/owners/' );
	}
	$id = function_exists( 'pll_get_post' ) ? ( pll_get_post( $page->ID, $es ? 'es' : 'en' ) ?: $page->ID ) : $page->ID;
	return (string) get_permalink( $id );
}

function mis_est_es(): bool {
	return function_exists( 'pll_current_language' ) && 'es' === pll_current_language();
}

/** Textos del formulario en inglés británico y en español con tuteo. */
function mis_est_textos( bool $es ): array {
	return $es ? array(
		'zone'     => 'Zona',
		'address'  => 'Dirección o urbanización',
		'opt'      => 'opcional',
		'type'     => 'Tipo de vivienda',
		'beds'     => 'Dormitorios',
		'studio'   => 'Estudio',
		'pool'     => 'Piscina',
		'yes'      => 'Sí',
		'no'       => 'No',
		'use'      => '¿Cómo usas la casa?',
		'name'     => 'Nombre',
		'email'    => 'Email',
		'phone'    => 'Teléfono',
		'consent'  => 'Acepto que Marbella in Style use estos datos para preparar mi estimación y contactarme sobre ella, según la %s.',
		'privacy'  => 'política de privacidad',
		'send'     => 'Enviarme la estimación',
		'sending'  => 'Enviando…',
		'how'      => 'Te enviamos por email un enlace privado a tu estimación. Caduca a los 30 días.',
		'ok_h'     => 'Revisa tu email',
		'ok_p'     => 'Te hemos enviado un enlace privado a tu estimación. Si no lo ves en unos minutos, mira en la carpeta de spam.',
		'local'    => 'Local: abrir el informe de ejemplo',
		'err'      => 'No hemos podido enviar la solicitud. Inténtalo de nuevo en unos minutos o escríbenos.',
		'err_rate' => 'Has pedido varias estimaciones seguidas. Inténtalo de nuevo más tarde o escríbenos.',
		'err_form' => 'Revisa los campos marcados.',
	) : array(
		'zone'     => 'Area',
		'address'  => 'Address or development',
		'opt'      => 'optional',
		'type'     => 'Type of home',
		'beds'     => 'Bedrooms',
		'studio'   => 'Studio',
		'pool'     => 'Pool',
		'yes'      => 'Yes',
		'no'       => 'No',
		'use'      => 'How do you use the home?',
		'name'     => 'Name',
		'email'    => 'Email',
		'phone'    => 'Phone',
		'consent'  => 'I agree that Marbella in Style may use these details to prepare my estimate and contact me about it, as set out in the %s.',
		'privacy'  => 'privacy policy',
		'send'     => 'Email me the estimate',
		'sending'  => 'Sending…',
		'how'      => 'We email you a private link to your estimate. It expires after 30 days.',
		'ok_h'     => 'Check your inbox',
		'ok_p'     => 'We have sent you a private link to your estimate. If you cannot see it in a few minutes, check your spam folder.',
		'local'    => 'Local: open the sample report',
		'err'      => 'We could not send your request. Please try again in a few minutes or write to us.',
		'err_rate' => 'You have asked for several estimates in a row. Please try again later or write to us.',
		'err_form' => 'Please check the highlighted fields.',
	);
}

// ------------------------------------------------------------------ formulario

add_shortcode(
	'mis_estimador',
	static function (): string {
		$es  = mis_est_es();
		$t   = mis_est_textos( $es );
		$opt = static function ( array $list, string $sel = '' ) use ( $es ): string {
			$out = '';
			foreach ( $list as $id => $n ) {
				$out .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( (string) $id ), (string) $id === $sel ? ' selected' : '', esc_html( is_array( $n ) ? ( $es ? $n[1] : $n[0] ) : $n ) );
			}
			return $out;
		};
		$camas = array( '0' => $t['studio'] );
		for ( $i = 1; $i <= 9; $i++ ) {
			$camas[ (string) $i ] = (string) $i;
		}
		$camas['10'] = '10+';
		$privacy     = (string) get_privacy_policy_url();
		$privacy     = '' !== $privacy ? '<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">' . esc_html( $t['privacy'] ) . '</a>' : esc_html( $t['privacy'] );
		$site        = defined( 'MIS_TURNSTILE_SITEKEY' ) ? (string) MIS_TURNSTILE_SITEKEY : '';
		$req         = ' <span class="mis-est__opt">(' . esc_html( $t['opt'] ) . ')</span>';
		$vuelta      = sanitize_key( wp_unslash( $_GET['estimacion'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$js          = array(
			'url'     => rest_url( 'mis/v1/owner-estimates' ),
			'sending' => $t['sending'],
			'err'     => $t['err'],
			'rate'    => $t['err_rate'],
			'form'    => $t['err_form'],
			'local'   => $t['local'],
			'report'  => mis_est_report_url( 'demo', $es ),
		);
		ob_start();
		?>
<div class="mis-est mis-est--form" data-est="<?php echo esc_attr( wp_json_encode( $js ) ); ?>">
	<form class="mis-est__f" method="post"<?php echo 'enviada' === $vuelta ? ' hidden' : ''; ?> action="<?php echo esc_url( rest_url( 'mis/v1/owner-estimates' ) ); ?>" novalidate>
		<fieldset class="mis-est__home">
			<label><?php echo esc_html( $t['zone'] ); ?><select name="area_key" required><?php echo $opt( mis_est_zonas(), 'estepona' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></select></label>
			<label class="mis-est__wide"><?php echo esc_html( $t['address'] ) . $req; // phpcs:ignore WordPress.Security.EscapeOutput ?><input type="text" name="address" maxlength="200" autocomplete="street-address"></label>
			<label><?php echo esc_html( $t['type'] ); ?><select name="property_type" required><?php echo $opt( mis_est_tipos() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></select></label>
			<label><?php echo esc_html( $t['beds'] ); ?><select name="bedrooms" required><?php echo $opt( $camas, '4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></select></label>
			<div class="mis-est__pool" role="radiogroup" aria-label="<?php echo esc_attr( $t['pool'] ); ?>"><span class="mis-est__lbl"><?php echo esc_html( $t['pool'] ); ?></span><span class="mis-est__seg"><label><input type="radio" name="pool" value="1" checked><span><?php echo esc_html( $t['yes'] ); ?></span></label><label><input type="radio" name="pool" value="0"><span><?php echo esc_html( $t['no'] ); ?></span></label></span></div>
			<label><?php echo esc_html( $t['use'] ); ?><select name="own_use" required><?php echo $opt( mis_est_usos(), 'none' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></select></label>
		</fieldset>
		<fieldset class="mis-est__you">
			<label><?php echo esc_html( $t['name'] ); ?><input type="text" name="name" required maxlength="120" autocomplete="name"></label>
			<label><?php echo esc_html( $t['email'] ); ?><input type="email" name="email" required maxlength="160" autocomplete="email"></label>
			<label><?php echo esc_html( $t['phone'] ) . $req; // phpcs:ignore WordPress.Security.EscapeOutput ?><input type="tel" name="phone" maxlength="40" autocomplete="tel"></label>
			<label class="mis-est__hp" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
			<input type="hidden" name="lang" value="<?php echo $es ? 'es' : 'en'; ?>">
			<label class="mis-est__consent"><input type="checkbox" name="consent" value="1" required><span><?php echo sprintf( esc_html( $t['consent'] ), $privacy ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></label>
			<?php if ( '' !== $site ) : ?>
			<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $site ); ?>" data-language="<?php echo $es ? 'es' : 'en'; ?>"></div>
			<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
			<?php endif; ?>
			<button type="submit" class="wp-element-button"><?php echo esc_html( $t['send'] ); ?></button>
			<p class="mis-est__how"><?php echo esc_html( $t['how'] ); ?></p>
			<p class="mis-est__err" role="alert"<?php echo 'error' === $vuelta ? '' : ' hidden'; ?>><?php echo 'error' === $vuelta ? esc_html( $t['err'] ) : ''; ?></p>
		</fieldset>
	</form>
	<div class="mis-est__ok" role="status"<?php echo 'enviada' === $vuelta ? '' : ' hidden'; ?>><p class="mis-eyebrow"><?php echo esc_html( $t['ok_h'] ); ?></p><p class="mis-est__ok-p"><?php echo esc_html( $t['ok_p'] ); ?></p></div>
</div>
<script>
(function(root){
	if(!root||!window.fetch)return;
	var C=JSON.parse(root.dataset.est),f=root.querySelector('form'),b=f.querySelector('button[type=submit]'),err=f.querySelector('.mis-est__err'),label=b.textContent;
	f.addEventListener('submit',function(e){
		e.preventDefault();err.hidden=true;
		f.querySelectorAll('[aria-invalid]').forEach(function(x){x.removeAttribute('aria-invalid');});
		var bad=[].filter.call(f.querySelectorAll('[required]'),function(x){return !x.checkValidity();});
		if(bad.length){bad.forEach(function(x){x.setAttribute('aria-invalid','true');});bad[0].focus();err.textContent=C.form;err.hidden=false;return;}
		b.disabled=true;b.textContent=C.sending;
		fetch(C.url,{method:'POST',headers:{'Accept':'application/json'},body:new FormData(f)}).then(function(r){return r.json().then(function(j){return {ok:r.ok,status:r.status,j:j};});}).then(function(r){
			if(r.ok){f.hidden=true;var ok=root.querySelector('.mis-est__ok');ok.hidden=false;
				if(r.j.mock_token){var a=document.createElement('a');a.href=C.report;a.className='mis-link-action';a.textContent=C.local;ok.appendChild(a);}
				ok.scrollIntoView({block:'center',behavior:'smooth'});return;}
			(r.j.fields||[]).forEach(function(n){var x=f.elements[n];if(x&&x.setAttribute)x.setAttribute('aria-invalid','true');});
			err.textContent=r.status===429?C.rate:(r.status===422?C.form:C.err);err.hidden=false;b.disabled=false;b.textContent=label;
		}).catch(function(){err.textContent=C.err;err.hidden=false;b.disabled=false;b.textContent=label;});
	});
})(document.currentScript.previousElementSibling);
</script>
		<?php
		return (string) ob_get_clean();
	}
);

// ------------------------------------------------------------------ envío a marOS

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'mis/v1',
			'/owner-estimates',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'mis_est_enviar',
			)
		);
	}
);

/** Sal de los hashes de IP y email para los límites: la de WordPress, nunca la IP en claro. */
function mis_est_hash( string $v ): string {
	return hash_hmac( 'sha256', strtolower( trim( $v ) ), wp_salt( 'nonce' ) );
}

/** Suma uno al contador y dice si se pasó del límite. */
function mis_est_limite( string $key, int $max, int $ttl ): bool {
	$n = (int) get_transient( $key );
	if ( $n >= $max ) {
		return true;
	}
	set_transient( $key, $n + 1, $ttl );
	return false;
}

function mis_est_respuesta( WP_REST_Request $req, int $status, array $data ) {
	// Sin JavaScript el formulario se envía normal: se vuelve a la página con el resultado.
	if ( false === strpos( (string) $req->get_header( 'accept' ), 'application/json' ) ) {
		$es   = 'es' === $req->get_param( 'lang' );
		$back = add_query_arg( 'estimacion', $status < 300 ? 'enviada' : 'error', mis_est_owners_url( $es ) ) . '#' . ( $es ? 'estimador' : 'estimator' );
		return new WP_REST_Response( null, 303, array( 'Location' => $back ) );
	}
	return new WP_REST_Response( $data, $status );
}

function mis_est_enviar( WP_REST_Request $req ) {
	$p = $req->get_params();
	if ( '' !== trim( (string) ( $p['website'] ?? '' ) ) ) {
		return mis_est_respuesta( $req, 202, array( 'status' => 'received' ) ); // Bot: como si nada.
	}
	$ip = (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( mis_est_limite( 'mis_est_ip_' . substr( mis_est_hash( $ip ), 0, 32 ), 5, HOUR_IN_SECONDS ) ) {
		return mis_est_respuesta( $req, 429, array( 'code' => 'rate_limited' ) );
	}

	$s      = static fn( string $k, int $max = 200 ): string => mb_substr( sanitize_text_field( (string) ( $p[ $k ] ?? '' ) ), 0, $max );
	$fields = array();
	$area   = $s( 'area_key', 40 );
	$type   = $s( 'property_type', 20 );
	$use    = $s( 'own_use', 20 );
	$email  = sanitize_email( (string) ( $p['email'] ?? '' ) );
	$beds   = (int) ( $p['bedrooms'] ?? -1 );
	if ( ! isset( mis_est_zonas()[ $area ] ) ) {
		$fields[] = 'area_key';
	}
	if ( ! isset( mis_est_tipos()[ $type ] ) ) {
		$fields[] = 'property_type';
	}
	if ( $beds < 0 || $beds > 10 ) {
		$fields[] = 'bedrooms';
	}
	if ( ! isset( mis_est_usos()[ $use ] ) ) {
		$fields[] = 'own_use';
	}
	if ( '' === $s( 'name', 120 ) ) {
		$fields[] = 'name';
	}
	if ( ! is_email( $email ) ) {
		$fields[] = 'email';
	}
	if ( empty( $p['consent'] ) ) {
		$fields[] = 'consent';
	}
	if ( 'other' === $area && '' === $s( 'address' ) ) {
		$fields[] = 'address';
	}
	if ( $fields ) {
		return mis_est_respuesta( $req, 422, array( 'code' => 'invalid', 'fields' => $fields ) );
	}

	if ( defined( 'MIS_TURNSTILE_SECRET' ) && '' !== (string) MIS_TURNSTILE_SECRET ) {
		$check = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array( 'timeout' => 10, 'body' => array( 'secret' => MIS_TURNSTILE_SECRET, 'response' => (string) ( $p['cf-turnstile-response'] ?? '' ), 'remoteip' => $ip ) )
		);
		$ok = ! is_wp_error( $check ) && ! empty( json_decode( wp_remote_retrieve_body( $check ), true )['success'] );
		if ( ! $ok ) {
			return mis_est_respuesta( $req, 422, array( 'code' => 'turnstile', 'fields' => array() ) );
		}
	}
	if ( mis_est_limite( 'mis_est_em_' . substr( mis_est_hash( $email ), 0, 32 ), 3, DAY_IN_SECONDS ) ) {
		return mis_est_respuesta( $req, 429, array( 'code' => 'rate_limited' ) );
	}
	if ( ! class_exists( 'Maros_Client' ) ) {
		return mis_est_respuesta( $req, 503, array( 'code' => 'unavailable' ) );
	}

	$request_id = wp_generate_uuid4();
	$body       = array(
		'request_id'     => $request_id,
		'lang'           => 'es' === ( $p['lang'] ?? '' ) ? 'es' : 'en',
		'area_key'       => $area,
		'address'        => $s( 'address' ),
		'property_type'  => $type,
		'bedrooms'       => $beds,
		'pool'           => isset( $p['pool'] ) ? '1' === (string) $p['pool'] : null,
		'own_use'        => $use,
		'name'           => $s( 'name', 120 ),
		'email'          => $email,
		'phone'          => $s( 'phone', 40 ),
		'consent'        => array( 'accepted_at' => gmdate( 'c' ), 'text_version' => MIS_EST_CONSENT_VERSION ),
		'source'         => 'web',
		'client_ip_hash' => mis_est_hash( $ip ),
	);
	$res = Maros_Client::post_json( '/owner-estimates', $body, $request_id );
	if ( is_wp_error( $res ) ) {
		if ( class_exists( 'Maros_Log' ) ) {
			Maros_Log::error( 'Estimación de propietario: ' . $res->get_error_message() );
		}
		return mis_est_respuesta( $req, 502, array( 'code' => 'maros_unavailable' ) );
	}
	if ( in_array( $res['status'], array( 200, 201, 202 ), true ) ) {
		$out = array( 'status' => 'received' );
		// Solo en local (mock): el enlace del «email» para poder ver el informe de ejemplo.
		if ( 'mock' === Maros_Client::env() && ! empty( $res['body']['mock_token'] ) ) {
			$out['mock_token'] = (string) $res['body']['mock_token'];
		}
		return mis_est_respuesta( $req, 202, $out );
	}
	if ( 429 === $res['status'] ) {
		return mis_est_respuesta( $req, 429, array( 'code' => 'rate_limited' ) );
	}
	if ( 422 === $res['status'] ) {
		return mis_est_respuesta( $req, 422, array( 'code' => 'invalid', 'fields' => (array) ( $res['body']['error']['fields'] ?? array() ) ) );
	}
	return mis_est_respuesta( $req, 502, array( 'code' => 'maros_error' ) );
}
