<?php
/**
 * Informe privado de ingresos para propietarios (spec 070 de marOS, «Informe con acceso por
 * email»): /owners/report/<token> y /es/propietarios/informe/<token>.
 *
 * El enlace llega por email desde marOS. La página es la de propietarios (page-listado.html, con su
 * portada) con el contenido cambiado por el informe que WordPress pide a marOS con el token
 * (GET /v1/owner-estimates/report/{token}): tres escenarios, ingresos mes a mes, ocupación, mejor
 * mes, anuncios comparables, fecha de los datos y «Powered by PriceLabs», con la nota de estimación.
 * Dos acciones: dar de alta la propiedad (POST …/register) y reservar una cita online (booking_url de
 * marOS; mientras no haya herramienta de citas, la consulta de la página).
 *
 * - noindex, sin caché (también en Cloudflare) y Referrer-Policy: no-referrer, porque el token va en
 *   la URL.
 * - Abrir el enlace no cuenta como apertura: los antivirus del correo lo abren antes. La cuenta la
 *   hace la propia página después de cargar (POST …/opened a través de WordPress).
 * - Sin datos suficientes (status «insufficient»), el informe lo dice y propone la cita.
 * - Caducado o desconocido: aviso y botón para pedir otro.
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

/** URL del informe en un idioma. */
function mis_est_report_url( string $token, bool $es ): string {
	return home_url( ( $es ? '/es/propietarios/informe/' : '/owners/report/' ) . rawurlencode( $token ) . '/' );
}

add_action(
	'init',
	static function () {
		add_rewrite_tag( '%mis_informe%', '([A-Za-z0-9_-]{4,128})' );
		add_rewrite_rule( '^owners/report/([A-Za-z0-9_-]{4,128})/?$', 'index.php?mis_informe=$matches[1]&mis_informe_lang=en', 'top' );
		add_rewrite_rule( '^es/propietarios/informe/([A-Za-z0-9_-]{4,128})/?$', 'index.php?mis_informe=$matches[1]&mis_informe_lang=es', 'top' );
		// Reglas nuevas: se regeneran una vez.
		if ( get_option( 'mis_informe_rewrite' ) !== '1' ) {
			flush_rewrite_rules( false );
			update_option( 'mis_informe_rewrite', '1' );
		}
	}
);

add_filter(
	'query_vars',
	static function ( array $vars ): array {
		$vars[] = 'mis_informe';
		$vars[] = 'mis_informe_lang';
		return $vars;
	}
);

/** El informe se pinta sobre la página de propietarios del idioma del enlace. */
add_filter(
	'request',
	static function ( array $q ): array {
		if ( empty( $q['mis_informe'] ) ) {
			return $q;
		}
		$page = get_page_by_path( 'owners' );
		if ( $page ) {
			$es           = 'es' === ( $q['mis_informe_lang'] ?? '' );
			$q['page_id'] = function_exists( 'pll_get_post' ) ? ( pll_get_post( $page->ID, $es ? 'es' : 'en' ) ?: $page->ID ) : $page->ID;
		}
		return $q;
	}
);

/** Token del informe que se está viendo, o ''. */
function mis_est_token(): string {
	$t = (string) get_query_var( 'mis_informe' );
	return class_exists( 'Maros_Client' ) ? Maros_Client::safe_token( $t ) : '';
}

/** Informe de marOS (una sola llamada por carga). array, o WP_Error con status 404/410/… */
function mis_est_informe() {
	static $cache = array();
	$token = mis_est_token();
	if ( '' === $token ) {
		return new WP_Error( 'mis_informe', 'Sin token', array( 'status' => 404 ) );
	}
	if ( ! array_key_exists( $token, $cache ) ) {
		$cache[ $token ] = Maros_Client::get( '/owner-estimates/report/' . $token );
	}
	return $cache[ $token ];
}

// Privado: sin indexar, sin caché y sin mandar la URL con el token a otros sitios.
add_filter(
	'wp_robots',
	static function ( array $r ): array {
		return '' !== mis_est_token() ? array( 'noindex' => true, 'nofollow' => true, 'noarchive' => true ) : $r;
	},
	99
);
add_action(
	'template_redirect',
	static function () {
		if ( '' === (string) get_query_var( 'mis_informe' ) ) {
			return;
		}
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		$inf = mis_est_informe();
		if ( is_wp_error( $inf ) ) {
			status_header( 410 === (int) ( $inf->get_error_data()['status'] ?? 0 ) ? 410 : 404 );
		}
	}
);
// Yoast: ni canónica ni datos sociales de la página de propietarios en el informe.
add_filter( 'wpseo_canonical', static fn( $c ) => '' !== mis_est_token() ? false : $c );
add_filter( 'wpseo_opengraph_url', static fn( $c ) => '' !== mis_est_token() ? false : $c );
add_filter( 'wpseo_title', static fn( $t ) => '' !== mis_est_token() ? ( mis_est_es() ? 'Tu estimación de ingresos | Marbella in Style' : 'Your income estimate | Marbella in Style' ) : $t );

/** Portada del informe: el título dice qué casa es. */
add_filter(
	'mis_portada_textos',
	static function ( array $t, string $clave ): array {
		if ( 'owners' !== $clave || '' === mis_est_token() ) {
			return $t;
		}
		$es  = mis_est_es();
		$inf = mis_est_informe();
		$t['eyebrow'] = $es ? 'Propietarios · Estimación de ingresos' : 'Owners · Income estimate';
		$t['title']   = $es ? 'Tu estimación de ingresos' : 'Your income estimate';
		$t['lead']    = is_array( $inf ) ? mis_est_resumen( $inf, $es ) : '';
		return $t;
	},
	10,
	2
);

/** «Villa, 4 dormitorios, con piscina · New Golden Mile y Estepona». */
function mis_est_resumen( array $inf, bool $es ): string {
	$r     = (array) ( $inf['request'] ?? array() );
	$tipo  = mis_est_tipos()[ $r['property_type'] ?? '' ] ?? null;
	$beds  = (int) ( $r['bedrooms'] ?? 0 );
	$parts = array();
	if ( $tipo ) {
		$parts[] = $es ? $tipo[1] : $tipo[0];
	}
	$parts[] = 0 === $beds ? ( $es ? 'estudio' : 'studio' ) : sprintf( $es ? '%d dormitorios' : '%d bedrooms', $beds );
	if ( isset( $r['pool'] ) && null !== $r['pool'] ) {
		$parts[] = $r['pool'] ? ( $es ? 'con piscina' : 'with a pool' ) : ( $es ? 'sin piscina' : 'without a pool' );
	}
	$donde = trim( (string) ( $r['address'] ?? '' ) );
	$area  = trim( (string) ( $r['area_label'] ?? '' ) );
	return implode( ', ', $parts ) . ( $donde || $area ? ' · ' . ( $donde ? $donde . ( $area ? ', ' . $area : '' ) : $area ) : '' );
}

/** El contenido de la página se cambia por el informe. */
add_filter(
	'render_block_core/post-content',
	static function ( string $html ): string {
		return '' !== mis_est_token() ? mis_est_informe_html() : $html;
	}
);

/** Textos del informe. */
function mis_est_textos_informe( bool $es ): array {
	return $es ? array(
		'eb'        => 'Estimación de mercado',
		'h2'        => 'Lo que generan casas como la tuya',
		'lead'      => 'Ingresos brutos por alquiler al año de alquileres vacacionales comparables cerca de tu casa, de rendimiento bajo a alto.',
		'low'       => 'Rendimiento bajo',
		'mid'       => 'Medio',
		'high'      => 'Rendimiento alto',
		'night'     => '%s de media por noche',
		'na'        => 'No disponible en estos datos',
		'occ'       => 'Ocupación media',
		'best'      => 'Mejor mes',
		'list'      => 'Anuncios comparables',
		'season'    => 'Ingresos mes a mes',
		'gross'     => 'Antes de la comisión de gestión, la limpieza, los impuestos y las fechas que uses tú la casa.',
		'note'      => 'Es una estimación con datos de mercado de alquileres vacacionales comparables, no una previsión ni una promesa de ingresos. Lo que genera una casa depende de su estado, su ubicación, la temporada y las fechas que reserves para ti.',
		'powered'   => 'Datos de mercado del %s · Powered by PriceLabs',
		'next_eb'   => 'Siguiente paso',
		'next_h'    => '¿Qué quieres hacer ahora?',
		'reg_h'     => 'Dar de alta mi propiedad',
		'reg_p'     => 'Confirmas tus datos y empezamos: te llamamos para visitar la casa y preparar la gestión.',
		'reg_b'     => 'Dar de alta mi propiedad',
		'reg_done'  => 'Hecho: hemos recibido el alta de tu propiedad y te llamaremos muy pronto.',
		'reg_err'   => 'No hemos podido registrar el alta. Inténtalo de nuevo o escríbenos.',
		'call_h'    => 'Reservar una cita online',
		'call_p'    => 'Repasamos contigo la estimación y qué haría falta para alquilar tu casa con nosotros.',
		'call_b'    => 'Reservar una cita',
		'call_b2'   => 'Pedir una cita',
		'expires'   => 'Este enlace es privado y caduca el %s.',
		'ins_h'     => 'Aún no hay datos suficientes para tu casa',
		'ins_p'     => 'Cerca de tu casa hay pocos alquileres vacacionales comparables y una cifra no sería fiable. Reserva una cita y te contamos qué podemos esperar.',
		'gone_h'    => 'Este enlace ha caducado o no es válido',
		'gone_p'    => 'Los enlaces a la estimación caducan a los 30 días. Pide otro con el mismo email y te lo enviamos.',
		'gone_b'    => 'Pedir otra estimación',
		'err_h'     => 'No podemos mostrar tu estimación ahora mismo',
		'err_p'     => 'Inténtalo de nuevo en unos minutos. Si sigue sin funcionar, escríbenos.',
		'months'    => array( 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic' ),
		'monthsL'   => array( 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre' ),
	) : array(
		'eb'        => 'Market estimate',
		'h2'        => 'What homes like yours earn',
		'lead'      => 'Gross rental income per year from comparable holiday rentals near your home, from low to high performance.',
		'low'       => 'Low performance',
		'mid'       => 'Average',
		'high'      => 'High performance',
		'night'     => '%s average per night',
		'na'        => 'Not in this data',
		'occ'       => 'Average occupancy',
		'best'      => 'Best month',
		'list'      => 'Comparable listings',
		'season'    => 'Monthly income through the year',
		'gross'     => 'Before management fees, cleaning, taxes and the dates you use the home yourself.',
		'note'      => 'This is an estimate based on market data for comparable holiday rentals, not a forecast or a promise of income. What a home earns depends on its condition, its location, the season and the dates you keep for yourself.',
		'powered'   => 'Market data as of %s · Powered by PriceLabs',
		'next_eb'   => 'Next step',
		'next_h'    => 'What would you like to do now?',
		'reg_h'     => 'Register my property',
		'reg_p'     => 'Confirm your details and we get started: we will call you to visit the home and prepare the management.',
		'reg_b'     => 'Register my property',
		'reg_done'  => 'Done: we have received your property and will call you very soon.',
		'reg_err'   => 'We could not register your property. Please try again or write to us.',
		'call_h'    => 'Book an online call',
		'call_p'    => 'We go through the estimate with you and what it would take to let your home with us.',
		'call_b'    => 'Book a call',
		'call_b2'   => 'Ask for a call',
		'expires'   => 'This link is private and expires on %s.',
		'ins_h'     => 'There is not enough data for your home yet',
		'ins_p'     => 'There are few comparable holiday rentals near your home, so a figure would not be reliable. Book a call and we will talk you through what to expect.',
		'gone_h'    => 'This link has expired or is not valid',
		'gone_p'    => 'Estimate links expire after 30 days. Ask for another one with the same email and we will send it to you.',
		'gone_b'    => 'Ask for another estimate',
		'err_h'     => 'We cannot show your estimate right now',
		'err_p'     => 'Please try again in a few minutes. If it still does not work, write to us.',
		'months'    => array( 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ),
		'monthsL'   => array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ),
	);
}

function mis_est_eur( $v, bool $es ): string {
	$n = number_format( (float) $v, 0, $es ? ',' : '.', $es ? '.' : ',' );
	return $es ? $n . ' €' : '€' . $n;
}

function mis_est_fecha( string $iso, bool $es ): string {
	$ts = strtotime( $iso );
	if ( ! $ts ) {
		return '';
	}
	$m = mis_est_textos_informe( $es )['monthsL'][ (int) gmdate( 'n', $ts ) - 1 ];
	return $es ? gmdate( 'j', $ts ) . ' de ' . $m . ' de ' . gmdate( 'Y', $ts ) : gmdate( 'j', $ts ) . ' ' . $m . ' ' . gmdate( 'Y', $ts );
}

/** Gráfico de barras mes a mes (medio y alto), en SVG desde el servidor: sin JavaScript. */
function mis_est_grafico( array $mid, array $high, array $t, bool $es ): string {
	$w    = 640;
	$h    = 220;
	$pl   = 46;
	$pr   = 4;
	$pt   = 26;
	$pb   = 24;
	$iw   = $w - $pl - $pr;
	$ih   = $h - $pt - $pb;
	$max  = max( 1, max( array_map( 'floatval', $high ?: $mid ) ), max( array_map( 'floatval', $mid ) ) );
	$p    = 10 ** floor( log10( $max / 4 ) );
	$f    = $max / 4 / $p;
	$step = ( $f <= 1 ? 1 : ( $f <= 2 ? 2 : ( $f <= 5 ? 5 : 10 ) ) ) * $p;
	$top  = ceil( $max / $step ) * $step;
	$bw   = $iw / 12;
	$s    = sprintf( '<svg viewBox="0 0 %d %d" role="img" aria-label="%s">', $w, $h, esc_attr( $t['season'] ) );
	for ( $v = 0; $v <= $top; $v += $step ) {
		$y  = $pt + $ih - $v / $top * $ih;
		$s .= sprintf( '<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" stroke="#DDDCDC"/><text x="%d" y="%.1f" text-anchor="end" font-size="11" fill="#6E6E6E">%s</text>', $pl, $w - $pr, $y, $y, $pl - 8, $y + 4, $v >= 1000 ? ( $v / 1000 ) . 'k' : (int) $v );
	}
	foreach ( $mid as $i => $v ) {
		$x   = $pl + $i * $bw + $bw * .18;
		$bww = $bw * .64;
		$hi  = (float) ( $high[ $i ] ?? $v );
		$y75 = $pt + $ih - $hi / $top * $ih;
		$y50 = $pt + $ih - (float) $v / $top * $ih;
		$s  .= sprintf(
			'<rect x="%1$.1f" y="%2$.1f" width="%3$.1f" height="%4$.1f" fill="#E5DFD5"/><rect x="%1$.1f" y="%5$.1f" width="%3$.1f" height="%6$.1f" fill="#A67C36"><title>%7$s</title></rect><text x="%8$.1f" y="%9$d" text-anchor="middle" font-size="11" fill="#6E6E6E">%10$s</text>',
			$x,
			$y75,
			$bww,
			$pt + $ih - $y75,
			$y50,
			$pt + $ih - $y50,
			esc_html( ucfirst( $t['monthsL'][ $i ] ) . ': ' . mis_est_eur( $v, $es ) . ' – ' . mis_est_eur( $hi, $es ) ),
			$x + $bww / 2,
			$h - 6,
			esc_html( $t['months'][ $i ] )
		);
	}
	$s .= sprintf( '<rect x="%1$d" y="5" width="10" height="10" fill="#A67C36"/><text x="%2$d" y="14" font-size="11" fill="#252728">%3$s</text><rect x="%4$d" y="5" width="10" height="10" fill="#E5DFD5"/><text x="%5$d" y="14" font-size="11" fill="#252728">%6$s</text>', $pl, $pl + 16, esc_html( $t['mid'] ), $pl + 96, $pl + 112, esc_html( $t['high'] ) );
	return $s . '</svg>';
}

/** Tarjeta de la portada: cabecera + cuerpo, como la del formulario. */
function mis_est_tarjeta( string $eb, string $h2, string $lead, string $body, string $id = '' ): string {
	return sprintf(
		'<section class="mis-zsect mis-own-sect mis-own-sect--hero"%s><div class="mis-zsect__in"><div class="mis-own-hero-card"><div class="mis-own-head"><p class="mis-eyebrow">%s</p><h2 class="wp-block-heading">%s</h2>%s</div>%s</div></div></section>',
		$id ? ' id="' . esc_attr( $id ) . '"' : '',
		esc_html( $eb ),
		esc_html( $h2 ),
		'' !== $lead ? '<p class="mis-own-lead">' . esc_html( $lead ) . '</p>' : '',
		$body
	);
}

function mis_est_informe_html(): string {
	$es     = mis_est_es();
	$t      = mis_est_textos_informe( $es );
	$inf    = mis_est_informe();
	$owners = mis_est_owners_url( $es );
	$form   = $owners . '#' . ( $es ? 'estimador' : 'estimator' );
	$talk   = $owners . '#' . ( $es ? 'consulta' : 'enquiry' );

	if ( is_wp_error( $inf ) ) {
		$gone = in_array( (int) ( $inf->get_error_data()['status'] ?? 0 ), array( 404, 410 ), true );
		$body = '<div class="mis-est mis-est--aviso"><p>' . esc_html( $gone ? $t['gone_p'] : $t['err_p'] ) . '</p><a class="wp-element-button" href="' . esc_url( $gone ? $form : $talk ) . '">' . esc_html( $gone ? $t['gone_b'] : $t['call_b2'] ) . '</a></div>';
		return mis_est_tarjeta( $t['eb'], $gone ? $t['gone_h'] : $t['err_h'], '', $body );
	}

	$token   = mis_est_token();
	$booking = (string) ( $inf['actions']['booking_url'] ?? '' );
	$call    = '' !== $booking ? $booking : $talk;
	$expira  = mis_est_fecha( (string) ( $inf['expires_at'] ?? '' ), $es );
	$fecha   = mis_est_fecha( (string) ( $inf['data_date'] ?? '' ), $es );
	$ok      = 'ok' === ( $inf['status'] ?? '' ) && ! empty( $inf['scenarios']['mid'] );

	if ( $ok ) {
		$sc   = (array) $inf['scenarios'];
		$esc  = static function ( string $k, string $cls = '' ) use ( $sc, $t, $es ): string {
			$d = $sc[ $k ] ?? null;
			return sprintf(
				'<div class="mis-est__sc%s"><span class="mis-est__sk">%s</span><span class="mis-est__sv">%s</span><span class="mis-est__sa">%s</span></div>',
				$cls,
				esc_html( $t[ $k ] ),
				esc_html( $d ? mis_est_eur( $d['annual'], $es ) : '—' ),
				esc_html( $d && ! empty( $d['adr'] ) ? sprintf( $t['night'], mis_est_eur( $d['adr'], $es ) ) : $t['na'] )
			);
		};
		$mes  = (int) ( $inf['best_month'] ?? 0 );
		$kpi  = static fn( string $v, string $k ) => '<div><span class="mis-est__v">' . esc_html( $v ) . '</span><span class="mis-est__k">' . esc_html( $k ) . '</span></div>';
		$body = '<div class="mis-est mis-est--informe"><div class="mis-est__out">'
			. '<div class="mis-est__scen">' . $esc( 'low' ) . $esc( 'mid', ' mis-est__sc--mid' ) . $esc( 'high' ) . '</div>'
			. '<div class="mis-est__kpis">'
			. $kpi( null !== ( $inf['occupancy'] ?? null ) ? (int) $inf['occupancy'] . ' %' : '—', $t['occ'] )
			. $kpi( $mes >= 1 && $mes <= 12 ? ucfirst( $t['monthsL'][ $mes - 1 ] ) : '—', $t['best'] )
			. $kpi( (string) (int) ( $inf['listings'] ?? 0 ), $t['list'] )
			. '</div>';
		if ( ! empty( $inf['monthly']['mid'] ) && 12 === count( (array) $inf['monthly']['mid'] ) ) {
			$body .= '<p class="mis-est__lbl">' . esc_html( $t['season'] ) . '</p><div class="mis-est__chart">' . mis_est_grafico( (array) $inf['monthly']['mid'], (array) ( $inf['monthly']['high'] ?? array() ), $t, $es ) . '</div>';
		}
		$body .= '<p class="mis-est__fine">' . esc_html( $t['gross'] ) . '</p>'
			. '<p class="mis-est__powered">' . esc_html( sprintf( $t['powered'], $fecha ) ) . '</p>'
			. '</div></div>';
		$out = mis_est_tarjeta( $t['eb'], $t['h2'], $t['lead'], $body );
		$out .= '<section class="mis-zsect mis-own-sect mis-own-sect--note"><div class="mis-zsect__in"><p class="mis-own-note">' . esc_html( $t['note'] ) . '</p></div></section>';
	} else {
		$body = '<div class="mis-est mis-est--aviso"><p>' . esc_html( $t['ins_p'] ) . '</p><a class="wp-element-button" href="' . esc_url( $call ) . '">' . esc_html( '' !== $booking ? $t['call_b'] : $t['call_b2'] ) . '</a></div>';
		$out  = mis_est_tarjeta( $t['eb'], $t['ins_h'], '', $body );
	}

	// Siguiente paso: alta o cita.
	$registrado = ! empty( $inf['actions']['registered'] );
	$alta       = $registrado
		? '<p class="mis-est__done">' . esc_html( $t['reg_done'] ) . '</p>'
		: '<button type="button" class="wp-element-button" data-registrar>' . esc_html( $t['reg_b'] ) . '</button><p class="mis-est__done" hidden>' . esc_html( $t['reg_done'] ) . '</p><p class="mis-est__err" role="alert" hidden>' . esc_html( $t['reg_err'] ) . '</p>';
	$out .= '<section class="mis-zsect mis-own-sect mis-zsect--tint mis-own-sect--next"><div class="mis-zsect__in">'
		. '<div class="mis-own-head"><p class="mis-eyebrow">' . esc_html( $t['next_eb'] ) . '</p><h2 class="wp-block-heading">' . esc_html( $t['next_h'] ) . '</h2></div>'
		. '<div class="mis-own-two">'
		. '<div class="mis-own-panel mis-est__accion"><h3 class="wp-block-heading has-large-font-size">' . esc_html( $t['reg_h'] ) . '</h3><p>' . esc_html( $t['reg_p'] ) . '</p>' . $alta . '</div>'
		. '<div class="mis-own-panel mis-est__accion"><h3 class="wp-block-heading has-large-font-size">' . esc_html( $t['call_h'] ) . '</h3><p>' . esc_html( $t['call_p'] ) . '</p><a class="wp-element-button mis-est__btn-alt" href="' . esc_url( $call ) . '"' . ( '' !== $booking ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( '' !== $booking ? $t['call_b'] : $t['call_b2'] ) . '</a></div>'
		. '</div>'
		. ( '' !== $expira ? '<p class="mis-own-note">' . esc_html( sprintf( $t['expires'], $expira ) ) . '</p>' : '' )
		. '</div></section>';

	// Apertura y alta, desde el navegador (los antivirus del correo no ejecutan JavaScript).
	$api  = rest_url( 'mis/v1/owner-estimates/report/' . rawurlencode( $token ) );
	$out .= '<script>(function(){var u=' . wp_json_encode( $api ) . ';if(!window.fetch)return;'
		. 'setTimeout(function(){fetch(u+"/opened",{method:"POST",keepalive:true});},1500);'
		. 'var b=document.querySelector("[data-registrar]");if(!b)return;b.addEventListener("click",function(){b.disabled=true;'
		. 'fetch(u+"/register",{method:"POST",headers:{"Accept":"application/json"}}).then(function(r){var p=b.parentNode;if(r.ok||r.status===409){b.hidden=true;p.querySelector(".mis-est__done").hidden=false;p.querySelector(".mis-est__err").hidden=true;}else{b.disabled=false;p.querySelector(".mis-est__err").hidden=false;}})'
		. '.catch(function(){b.disabled=false;b.parentNode.querySelector(".mis-est__err").hidden=false;});});})();</script>';
	return $out;
}

// ------------------------------------------------------------------ apertura y alta (a marOS)

add_action(
	'rest_api_init',
	static function () {
		$args = array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
		);
		register_rest_route(
			'mis/v1',
			'/owner-estimates/report/(?P<token>[A-Za-z0-9_-]{4,128})/(?P<accion>opened|register)',
			$args + array(
				'callback' => static function ( WP_REST_Request $req ) {
					$token = class_exists( 'Maros_Client' ) ? Maros_Client::safe_token( (string) $req['token'] ) : '';
					if ( '' === $token ) {
						return new WP_REST_Response( array( 'code' => 'invalid' ), 404 );
					}
					$accion = (string) $req['accion'];
					$res    = Maros_Client::post_json( '/owner-estimates/report/' . $token . '/' . $accion, array(), 'register' === $accion ? 'register-' . substr( hash( 'sha256', $token ), 0, 32 ) : '' );
					if ( is_wp_error( $res ) ) {
						return new WP_REST_Response( array( 'code' => 'maros_unavailable' ), 502 );
					}
					$status = (int) $res['status'];
					return new WP_REST_Response( array( 'status' => $res['body']['status'] ?? '' ), $status >= 200 && $status < 600 ? $status : 502 );
				},
			)
		);
	}
);
