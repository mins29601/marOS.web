<?php
/**
 * Informe privado de ingresos para propietarios (spec 070 de marOS, «Informe con acceso por
 * email»): /owners/report/<token> y /es/propietarios/informe/<token>.
 *
 * El enlace llega por email desde marOS. La página es la de propietarios (page-listado.html, con su
 * portada) con el contenido cambiado por el informe que WordPress pide a marOS con el token
 * (GET /v1/owner-estimates/report/{token}): ingresos al año y tarifa media en los percentiles 25, 50,
 * 75 y 90 de PriceLabs, ingresos y ocupación mes a mes (Julio, 7-12-2026: «tiene que mostrar revenue y
 * también ocupación»), ocupación media, mejor mes, anuncios comparables, fecha de los datos y «Powered by PriceLabs», con la nota de estimación.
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
		$fecha        = is_array( $inf ) ? mis_est_fecha( (string) ( $inf['created_at'] ?? '' ), $es ) : '';
		$t['lead']    = '' !== $fecha ? sprintf( mis_est_textos_informe( $es )['hecho'], $fecha ) : '';
		return $t;
	},
	10,
	2
);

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
		'lead'      => 'Ingresos brutos por alquiler al año, tarifa media por noche y ocupación de alquileres vacacionales comparables cerca de tu casa.',
		'p25'       => 'Bajo',
		'p50'       => 'En la media',
		'p75'       => 'Alto',
		'p90'       => 'Entre las mejores',
		'd25'       => 'El 25 % de las casas comparables gana esto o menos',
		'd50'       => 'La mitad de las casas comparables gana más y la otra mitad, menos',
		'd75'       => 'Solo el 25 % de las casas comparables gana más',
		'd90'       => 'Solo el 10 % de las casas comparables gana más',
		'e25'       => 'Es la referencia prudente: tres de cada cuatro casas parecidas a la tuya en la zona ganan más que esta cifra.',
		'e50'       => 'Es la cifra central del mercado para una casa con las características de la tuya en la zona.',
		'e75'       => 'Esta cifra supera a tres de cada cuatro casas parecidas a la tuya en la zona.',
		'e90'       => 'Es lo que consiguen las casas que mejor funcionan entre las parecidas a la tuya en la zona: superan a nueve de cada diez.',
		'pos'       => 'Posición en el mercado',
		'pos_bajo'  => '%d %% gana menos',
		'pos_alto'  => '%d %% gana más',
		'casa'      => 'Tu casa',
		'c_tipo'    => 'Tipo',
		'c_dorm'    => 'Dormitorios',
		'c_pisc'    => 'Piscina',
		'c_donde'   => 'Ubicación',
		'si'        => 'Sí',
		'no'        => 'No',
		'estudio'   => 'Estudio',
		'hecho'     => 'Informe del %s',
		'occ_s'     => '%s de ocupación',
		'nivel'     => 'Elige un nivel',
		'b_rev'     => 'Ingresos al año',
		'b_adr'     => 'Precio medio por noche',
		'b_occ'     => 'Ocupación',
		'no_occ'    => 'PriceLabs no da la ocupación de este nivel',
		'occ_season' => 'Ocupación mes a mes',
		'occ_avg'   => 'Media',
		'occ_range' => 'De Bajo a Alto',
		'night'     => '%s de media por noche',
		'na'        => 'No disponible en estos datos',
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
		'lead'      => 'Gross rental income per year, average nightly rate and occupancy of comparable holiday rentals near your home.',
		'p25'       => 'Low',
		'p50'       => 'Average',
		'p75'       => 'High',
		'p90'       => 'Among the best',
		'd25'       => '25% of comparable homes earn this or less',
		'd50'       => 'Half of comparable homes earn more and half earn less',
		'd75'       => 'Only 25% of comparable homes earn more',
		'd90'       => 'Only 10% of comparable homes earn more',
		'e25'       => 'This is the cautious benchmark: three in four homes like yours in the area earn more than this figure.',
		'e50'       => 'This is the middle of the market for a home with the features of yours in the area.',
		'e75'       => 'This figure is ahead of three in four homes like yours in the area.',
		'e90'       => 'This is what the best-performing homes like yours in the area achieve: ahead of nine in ten.',
		'pos'       => 'Position in the market',
		'pos_bajo'  => '%d%% earn less',
		'pos_alto'  => '%d%% earn more',
		'casa'      => 'Your home',
		'c_tipo'    => 'Type',
		'c_dorm'    => 'Bedrooms',
		'c_pisc'    => 'Pool',
		'c_donde'   => 'Location',
		'si'        => 'Yes',
		'no'        => 'No',
		'estudio'   => 'Studio',
		'hecho'     => 'Report of %s',
		'occ_s'     => '%s occupancy',
		'nivel'     => 'Choose a level',
		'b_rev'     => 'Annual revenue',
		'b_adr'     => 'Average nightly rate',
		'b_occ'     => 'Occupancy',
		'no_occ'    => 'PriceLabs does not give occupancy at this level',
		'occ_season' => 'Monthly occupancy through the year',
		'occ_avg'   => 'Average',
		'occ_range' => 'Low to high',
		'night'     => '%s average per night',
		'na'        => 'Not in this data',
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

/** Valores de un mes del informe: $m[ $grupo ][ $clave ] como número o null. */
function mis_est_mes( array $m, string $grupo, string $clave ): ?float {
	$v = $m[ $grupo ][ $clave ] ?? null;
	return is_numeric( $v ) ? (float) $v : null;
}

/** Marco común de los gráficos: SVG, rejilla con su eje y leyenda. */
function mis_est_svg_marco( float $top, float $step, callable $fmt, array $leyenda, string $label ): array {
	$g = array( 'w' => 640, 'h' => 230, 'pl' => 46, 'pr' => 4, 'pt' => 32, 'pb' => 24 );
	$g['iw'] = $g['w'] - $g['pl'] - $g['pr'];
	$g['ih'] = $g['h'] - $g['pt'] - $g['pb'];
	$g['bw'] = $g['iw'] / 12;
	$g['y']  = static fn( float $v ): float => $g['pt'] + $g['ih'] - min( $v, $top ) / $top * $g['ih'];
	$s       = sprintf( '<svg viewBox="0 0 %d %d" role="img" aria-label="%s">', $g['w'], $g['h'], esc_attr( $label ) );
	for ( $v = 0; $v <= $top + 0.001; $v += $step ) {
		$y  = $g['y']( $v );
		$s .= sprintf( '<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" stroke="#DDDCDC"/><text x="%d" y="%.1f" text-anchor="end" font-size="11" fill="#6E6E6E">%s</text>', $g['pl'], $g['w'] - $g['pr'], $y, $y, $g['pl'] - 8, $y + 4, esc_html( $fmt( $v ) ) );
	}
	$x = $g['pl'];
	foreach ( $leyenda as $l ) {
		$s .= 'line' === $l[0]
			? sprintf( '<line x1="%1$d" x2="%1$d" y1="5" y2="17" stroke="%2$s" stroke-width="1.5"/><line x1="%3$d" x2="%4$d" y1="5" y2="5" stroke="%2$s" stroke-width="1.5"/><line x1="%3$d" x2="%4$d" y1="17" y2="17" stroke="%2$s" stroke-width="1.5"/>', $x + 5, $l[1], $x + 1, $x + 9 )
			: sprintf( '<rect x="%d" y="6" width="10" height="10" fill="%s"/>', $x, $l[1] );
		$s .= sprintf( '<text x="%d" y="15" font-size="11" fill="#252728">%s</text>', $x + 16, esc_html( $l[2] ) );
		$x += 26 + (int) ceil( mb_strlen( $l[2] ) * 6.2 );
	}
	return array( $g, $s );
}

/** Paso «bonito» de la rejilla para unas 4 líneas. */
function mis_est_paso( float $max ): float {
	$p = 10 ** floor( log10( max( 1, $max ) / 4 ) );
	$f = $max / 4 / $p;
	return ( $f <= 1 ? 1 : ( $f <= 2 ? 2 : ( $f <= 5 ? 5 : 10 ) ) ) * $p;
}

/**
 * Ingresos mes a mes: barras superpuestas de los percentiles 90, 75, 50 y 25 (cada una tapa a la
 * mayor), en SVG desde el servidor, sin JavaScript.
 */
function mis_est_grafico( array $monthly, array $t, bool $es ): string {
	$keys = array( 'p90' => '#F3EFE9', 'p75' => '#E5DFD5', 'p50' => '#A67C36', 'p25' => '#6E5225' );
	$max  = 1;
	foreach ( $monthly as $m ) {
		foreach ( array_keys( $keys ) as $k ) {
			$max = max( $max, (float) mis_est_mes( (array) $m, 'revenue', $k ) );
		}
	}
	$step = mis_est_paso( $max );
	$top  = ceil( $max / $step ) * $step;
	$ley  = array();
	foreach ( array( 'p25', 'p50', 'p75', 'p90' ) as $i => $k ) {
		$ley[] = array( 'rect', $keys[ $k ], 'P' . substr( $k, 1 ) );
	}
	list( $g, $s ) = mis_est_svg_marco( $top, $step, static fn( $v ) => $v >= 1000 ? ( $v / 1000 ) . 'k' : (string) (int) $v, $ley, $t['season'] );
	foreach ( array_values( $monthly ) as $i => $m ) {
		$m   = (array) $m;
		$x   = $g['pl'] + $i * $g['bw'] + $g['bw'] * .18;
		$bww = $g['bw'] * .64;
		$tip = array();
		foreach ( $keys as $k => $color ) {
			$v = mis_est_mes( $m, 'revenue', $k );
			if ( null === $v ) {
				continue;
			}
			$y     = $g['y']( $v );
			$s    .= sprintf( '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="%s"%s/>', $x, $y, $bww, $g['pt'] + $g['ih'] - $y, $color, 'p90' === $k ? ' stroke="#DDDCDC"' : '' );
			$tip[] = 'P' . substr( $k, 1 ) . ' ' . mis_est_eur( $v, $es );
		}
		$s .= sprintf( '<rect x="%.1f" y="%d" width="%.1f" height="%d" fill="transparent"><title>%s</title></rect>', $x, $g['pt'], $bww, $g['ih'], esc_html( ucfirst( $t['monthsL'][ $i ] ) . ': ' . implode( ' · ', array_reverse( $tip ) ) ) );
		$s .= sprintf( '<text x="%.1f" y="%d" text-anchor="middle" font-size="11" fill="#6E6E6E">%s</text>', $x + $bww / 2, $g['h'] - 6, esc_html( $t['months'][ $i ] ) );
	}
	return $s . '</svg>';
}

/** Ocupación mes a mes: barra de la media y raya de los percentiles 25 a 75. */
function mis_est_grafico_ocupacion( array $monthly, array $t ): string {
	list( $g, $s ) = mis_est_svg_marco(
		100,
		25,
		static fn( $v ) => (int) $v . ' %',
		array( array( 'rect', '#A67C36', $t['occ_avg'] ), array( 'line', '#252728', $t['occ_range'] ) ),
		$t['occ_season']
	);
	foreach ( array_values( $monthly ) as $i => $m ) {
		$m   = (array) $m;
		$x   = $g['pl'] + $i * $g['bw'] + $g['bw'] * .18;
		$bww = $g['bw'] * .64;
		$cx  = $x + $bww / 2;
		$avg = mis_est_mes( $m, 'occupancy', 'avg' );
		$p25 = mis_est_mes( $m, 'occupancy', 'p25' );
		$p75 = mis_est_mes( $m, 'occupancy', 'p75' );
		if ( null !== $avg ) {
			$y  = $g['y']( $avg );
			$s .= sprintf( '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="#A67C36"/>', $x, $y, $bww, $g['pt'] + $g['ih'] - $y );
		}
		if ( null !== $p25 && null !== $p75 ) {
			$y1 = $g['y']( $p75 );
			$y2 = $g['y']( $p25 );
			$s .= sprintf( '<line x1="%1$.1f" x2="%1$.1f" y1="%2$.1f" y2="%3$.1f" stroke="#252728" stroke-width="1.5"/><line x1="%4$.1f" x2="%5$.1f" y1="%2$.1f" y2="%2$.1f" stroke="#252728" stroke-width="1.5"/><line x1="%4$.1f" x2="%5$.1f" y1="%3$.1f" y2="%3$.1f" stroke="#252728" stroke-width="1.5"/>', $cx, $y1, $y2, $cx - 5, $cx + 5 );
		}
		$tip = array();
		if ( null !== $avg ) {
			$tip[] = $t['occ_avg'] . ' ' . (int) $avg . ' %';
		}
		if ( null !== $p25 && null !== $p75 ) {
			$tip[] = 'P25–P75 ' . (int) $p25 . '–' . (int) $p75 . ' %';
		}
		$s .= sprintf( '<rect x="%.1f" y="%d" width="%.1f" height="%d" fill="transparent"><title>%s</title></rect>', $x, $g['pt'], $bww, $g['ih'], esc_html( ucfirst( $t['monthsL'][ $i ] ) . ': ' . implode( ' · ', $tip ) ) );
		$s .= sprintf( '<text x="%.1f" y="%d" text-anchor="middle" font-size="11" fill="#6E6E6E">%s</text>', $cx, $g['h'] - 6, esc_html( $t['months'][ $i ] ) );
	}
	return $s . '</svg>';
}

/**
 * Datos de los gráficos interactivos (assets/informe-graficos.js, con Chart.js): los mismos 12 meses
 * que los SVG, que se quedan como respaldo sin JavaScript.
 */
function mis_est_datos_graficos( array $monthly, array $t, bool $es ): array {
	$col = static function ( string $grupo, string $clave ) use ( $monthly ): array {
		return array_map( static fn( $m ) => mis_est_mes( (array) $m, $grupo, $clave ), $monthly );
	};
	$pct = array();
	foreach ( array( 'p25', 'p50', 'p75', 'p90' ) as $k ) {
		$pct[ $k ] = $t[ $k ];
	}
	return array(
		'locale'    => $es ? 'es-ES' : 'en-GB',
		'months'    => $t['months'],
		'monthsL'   => array_map( 'ucfirst', $t['monthsL'] ),
		'revenue'   => array(
			'p25' => $col( 'revenue', 'p25' ),
			'p50' => $col( 'revenue', 'p50' ),
			'p75' => $col( 'revenue', 'p75' ),
			'p90' => $col( 'revenue', 'p90' ),
		),
		'occupancy' => array(
			'avg' => $col( 'occupancy', 'avg' ),
			'p25' => $col( 'occupancy', 'p25' ),
			'p75' => $col( 'occupancy', 'p75' ),
		),
		'labels'    => $pct + array(
			'avg'   => $t['occ_avg'],
			'range' => $t['occ_range'],
			'season' => $t['season'],
		),
	);
}

/** Chart.js (copia local, MIT) y los gráficos interactivos, solo en un informe con cifras. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( '' === mis_est_token() ) {
			return;
		}
		$inf = mis_est_informe();
		if ( is_wp_error( $inf ) || 'ok' !== ( $inf['status'] ?? '' ) ) {
			return;
		}
		$base = plugins_url( 'assets/', dirname( __DIR__ ) . '/mis-contenido.php' );
		$dir  = dirname( __DIR__ ) . '/assets/';
		wp_enqueue_script( 'chartjs', $base . 'chartjs/chart.umd.js', array(), '4.4.7', array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_enqueue_script( 'mis-informe-graficos', $base . 'informe-graficos.js', array( 'chartjs' ), (string) filemtime( $dir . 'informe-graficos.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

/** «Tu casa»: tipo, dormitorios, piscina y ubicación, bien visibles encima de las cifras. */
function mis_est_casa_html( array $inf, array $t, bool $es ): string {
	$r     = (array) ( $inf['request'] ?? array() );
	$tipo  = mis_est_tipos()[ $r['property_type'] ?? '' ] ?? null;
	$beds  = isset( $r['bedrooms'] ) ? (int) $r['bedrooms'] : null;
	$donde = trim( (string) ( $r['address'] ?? '' ) );
	$area  = trim( (string) ( $r['area_label'] ?? '' ) );
	$items = array();
	if ( $tipo ) {
		$items[] = array( $t['c_tipo'], $es ? $tipo[1] : $tipo[0] );
	}
	if ( null !== $beds ) {
		$items[] = array( $t['c_dorm'], 0 === $beds ? $t['estudio'] : (string) $beds );
	}
	if ( isset( $r['pool'] ) && null !== $r['pool'] ) {
		$items[] = array( $t['c_pisc'], $r['pool'] ? $t['si'] : $t['no'] );
	}
	if ( '' !== $donde || '' !== $area ) {
		$items[] = array( $t['c_donde'], $donde ? $donde . ( $area ? ', ' . $area : '' ) : $area, true );
	}
	$h = '';
	foreach ( $items as $i ) {
		$h .= sprintf( '<div%s><dt>%s</dt><dd>%s</dd></div>', empty( $i[2] ) ? '' : ' class="mis-est__casa-donde"', esc_html( $i[0] ), esc_html( $i[1] ) );
	}
	return '' === $h ? '' : '<div class="mis-est__casa"><p class="mis-est__lbl">' . esc_html( $t['casa'] ) . '</p><dl>' . $h . '</dl></div>';
}

/** Explicación del nivel elegido y su posición en el mercado (barra de 0 a 100). */
function mis_est_posicion_html( int $p, array $t ): string {
	return sprintf(
		'<div class="mis-est__pos"><p class="mis-est__pos-h">%1$s</p><p class="mis-est__pos-p">%2$s</p><div class="mis-est__pos-bar" role="img" aria-label="%3$s"><span class="mis-est__pos-fill" style="width:%4$d%%"></span><span class="mis-est__pos-mark" style="left:%4$d%%"></span></div><div class="mis-est__pos-leg"><span>%5$s</span><span>%6$s</span></div></div>',
		esc_html( $t[ 'd' . $p ] ),
		esc_html( $t[ 'e' . $p ] ),
		esc_attr( $t['pos'] . ': ' . sprintf( $t['pos_bajo'], $p ) . ', ' . sprintf( $t['pos_alto'], 100 - $p ) ),
		$p,
		esc_html( sprintf( $t['pos_bajo'], $p ) ),
		esc_html( sprintf( $t['pos_alto'], 100 - $p ) )
	);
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
	$ok      = 'ok' === ( $inf['status'] ?? '' ) && ! empty( $inf['scenarios']['p50'] );

	if ( $ok ) {
		$sc   = (array) $inf['scenarios'];
		$occ  = static fn( $v ): string => is_numeric( $v ) ? (int) $v . ' %' : '—';
		$niveles = array_values( array_filter( array( 'p25', 'p50', 'p75', 'p90' ), static fn( $k ) => isset( $sc[ $k ] ) && is_array( $sc[ $k ] ) ) );
		$activo  = in_array( 'p50', $niveles, true ) ? 'p50' : $niveles[0];
		$caja    = static fn( string $k, string $v, string $nota = '' ) => '<div class="mis-est__box"><span class="mis-est__bk">' . esc_html( $k ) . '</span><span class="mis-est__bv">' . esc_html( $v ) . '</span>' . ( '' !== $nota ? '<span class="mis-est__bn">' . esc_html( $nota ) . '</span>' : '' ) . '</div>';
		$radios  = '';
		$tabs    = '';
		$panels  = '';
		foreach ( $niveles as $k ) {
			$d       = $sc[ $k ];
			$id      = 'mis-nivel-' . $k;
			$radios .= sprintf( '<input class="mis-est__radio" type="radio" name="mis-nivel" id="%1$s" value="%2$s"%3$s>', $id, $k, $k === $activo ? ' checked' : '' );
			$tabs   .= sprintf( '<label for="%s" class="mis-est__tab mis-est__tab--%s">%s</label>', $id, $k, esc_html( $t[ $k ] ) );
			$panels .= sprintf(
				'<div class="mis-est__panel mis-est__panel--%s">%s<div class="mis-est__boxes">%s%s%s</div></div>',
				$k,
				mis_est_posicion_html( (int) substr( $k, 1 ), $t ),
				$caja( $t['b_rev'], mis_est_eur( $d['annual'] ?? 0, $es ) ),
				$caja( $t['b_adr'], ! empty( $d['adr'] ) ? mis_est_eur( $d['adr'], $es ) : '—', empty( $d['adr'] ) ? $t['na'] : '' ),
				$caja( $t['b_occ'], $occ( $d['occupancy'] ?? null ), is_numeric( $d['occupancy'] ?? null ) ? '' : ( 'p90' === $k ? $t['no_occ'] : $t['na'] ) )
			);
		}
		$mes  = (int) ( $inf['best_month'] ?? 0 );
		$kpi  = static fn( string $v, string $k ) => '<div><span class="mis-est__v">' . esc_html( $v ) . '</span><span class="mis-est__k">' . esc_html( $k ) . '</span></div>';
		$body = '<div class="mis-est mis-est--informe"><div class="mis-est__out">'
			. mis_est_casa_html( $inf, $t, $es )
			. '<div class="mis-est__modo">' . $radios
			. '<p class="mis-est__lbl" id="mis-nivel-lbl">' . esc_html( $t['nivel'] ) . '</p>'
			. '<div class="mis-est__tabs" role="radiogroup" aria-labelledby="mis-nivel-lbl">' . $tabs . '</div>'
			. '<div class="mis-est__panels">' . $panels . '</div></div>'
			. '<div class="mis-est__kpis mis-est__kpis--2">'
			. $kpi( $mes >= 1 && $mes <= 12 ? ucfirst( $t['monthsL'][ $mes - 1 ] ) : '—', $t['best'] )
			. $kpi( (string) (int) ( $inf['listings'] ?? 0 ), $t['list'] )
			. '</div>';
		$monthly = array_values( array_filter( (array) ( $inf['monthly'] ?? array() ), 'is_array' ) );
		if ( 12 === count( $monthly ) ) {
			$body .= '<div class="mis-est__charts"><div><p class="mis-est__lbl">' . esc_html( $t['season'] ) . '</p><div class="mis-est__chart" data-mis-chart="revenue">' . mis_est_grafico( $monthly, $t, $es ) . '</div></div>'
				. '<div><p class="mis-est__lbl">' . esc_html( $t['occ_season'] ) . '</p><div class="mis-est__chart" data-mis-chart="occupancy">' . mis_est_grafico_ocupacion( $monthly, $t ) . '</div></div></div>'
				. '<script type="application/json" id="mis-est-datos">' . str_replace( '</', '<\\/', (string) wp_json_encode( mis_est_datos_graficos( $monthly, $t, $es ), JSON_UNESCAPED_UNICODE ) ) . '</script>';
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
