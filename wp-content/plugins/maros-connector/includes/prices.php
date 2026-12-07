<?php
/**
 * Precio por semana en cada mes (decisión D1 de Julio, 7-12-2026: «una tabla con precios por una
 * estancia de una semana en los distintos meses del año»; «un precio que incluya tarifa de limpieza
 * y otros cargos»; «por la capacidad máxima»).
 *
 * marOS lo calcula con las reglas del presupuesto (spec 073) y lo manda con el calendario; aquí se
 * guarda en cada traducción (maros_weekly_prices) y se enseña en la ficha y en el schema.
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

/** Meses que enseña la ficha, desde el mes en curso. */
const MAROS_WEEKLY_MONTHS = 12;

/**
 * Filas válidas de weekly_prices del calendario de marOS.
 *
 * @return array<int, array{month:string, nights:int, guests:int, min:float, max:float, currency:string, exact:bool}>
 */
function maros_weekly_prices_clean( $rows ): array {
	$out = array();
	foreach ( is_array( $rows ) ? $rows : array() as $r ) {
		if ( ! is_array( $r ) || ! preg_match( '/^\d{4}-\d{2}$/', (string) ( $r['month'] ?? '' ) ) || ! is_numeric( $r['min'] ?? null ) || ! is_numeric( $r['max'] ?? null ) ) {
			continue;
		}
		$out[] = array(
			'month'    => (string) $r['month'],
			'nights'   => max( 1, (int) ( $r['nights'] ?? 7 ) ),
			'guests'   => max( 0, (int) ( $r['guests'] ?? 0 ) ),
			'min'      => round( (float) $r['min'], 2 ),
			'max'      => round( (float) $r['max'], 2 ),
			'currency' => strtoupper( substr( (string) ( $r['currency'] ?? 'EUR' ), 0, 3 ) ),
			'exact'    => ! empty( $r['exact'] ),
		);
	}
	return $out;
}

/** Filas de la casa desde el mes en curso, como mucho MAROS_WEEKLY_MONTHS. */
function maros_weekly_prices( int $post_id ): array {
	$rows  = maros_weekly_prices_clean( json_decode( (string) get_post_meta( $post_id, 'maros_weekly_prices', true ), true ) );
	$month = wp_date( 'Y-m' );
	$rows  = array_values( array_filter( $rows, static fn( $r ) => $r['month'] >= $month ) );
	return array_slice( $rows, 0, MAROS_WEEKLY_MONTHS );
}

/** «August 2027» / «agosto de 2027». */
function maros_month_name( string $month, bool $es ): string {
	$en_names = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
	$es_names = array( 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre' );
	$i        = (int) substr( $month, 5, 2 ) - 1;
	$year     = substr( $month, 0, 4 );
	return $es ? ( $es_names[ $i ] ?? $month ) . ' de ' . $year : ( $en_names[ $i ] ?? $month ) . ' ' . $year;
}

/**
 * [maros_weekly_prices] Tabla «Price for a week» con una fila por mes y la nota de qué incluye.
 * Sin filas no pinta nada.
 */
add_shortcode(
	'maros_weekly_prices',
	static function () {
		$post_id = (int) get_the_ID();
		$rows    = maros_weekly_prices( $post_id );
		if ( ! $rows ) {
			return '';
		}
		$es     = maros_is_es( $post_id );
		$money  = static fn( float $n, string $c ) => class_exists( 'Maros_Booking' ) ? Maros_Booking::money( round( $n ), $c, $es ) : number_format( $n ) . ' ' . $c;
		$guests = max( array_map( static fn( $r ) => $r['guests'], $rows ) );
		$exact  = ! in_array( false, array_map( static fn( $r ) => $r['exact'], $rows ), true );
		$synced = (string) get_post_meta( $post_id, 'maros_calendar_synced_at', true );
		// «7 December 2026» / «7 de diciembre de 2026», sin depender del idioma de WordPress.
		$date   = $synced ? wp_date( 'j', strtotime( $synced ) ) . ( $es ? ' de ' : ' ' ) . maros_month_name( wp_date( 'Y-m', strtotime( $synced ) ), $es ) : '';

		$body = '';
		foreach ( $rows as $r ) {
			$price = round( $r['min'] ) === round( $r['max'] ) ? $money( $r['min'], $r['currency'] ) : $money( $r['min'], $r['currency'] ) . ' – ' . $money( $r['max'], $r['currency'] );
			$body .= '<tr><th scope="row">' . esc_html( maros_seo_ucfirst( maros_month_name( $r['month'], $es ) ) ) . '</th><td>' . esc_html( $price ) . '</td></tr>';
		}
		$head = $es ? array( 'Llegada en', 'Total de 7 noches' ) : array( 'Arriving in', 'Total for 7 nights' );
		$note = $es
			? sprintf( 'Precio total para %d huéspedes, con limpieza, gastos e IVA. No incluye la fianza, que se devuelve.', $guests )
			: sprintf( 'Total price for %d guests, including cleaning, fees and VAT. The refundable security deposit is not included.', $guests );
		$note .= ' ' . ( $es ? 'Es orientativo' : 'Prices are a guide' ) . ( '' !== $date ? ( $es ? ' (consultado el ' . $date . ')' : ' (checked on ' . $date . ')' ) : '' ) . ( $es ? ': elige fechas para ver el precio exacto.' : ': choose your dates to see the exact price.' );
		if ( ! $exact ) {
			$note .= ' ' . ( $es ? 'Algún gasto puede variar según la reserva.' : 'Some charges may vary with the booking.' );
		}
		return '<section id="prices" class="mis-week-prices"><h2 class="wp-block-heading has-large-font-size">' . esc_html( $es ? 'Precio por semana' : 'Price for a week' ) . '</h2>'
			. '<table class="mis-week-prices__table"><thead><tr><th scope="col">' . esc_html( $head[0] ) . '</th><th scope="col">' . esc_html( $head[1] ) . '</th></tr></thead><tbody>' . $body . '</tbody></table>'
			. '<p class="mis-week-prices__note">' . esc_html( $note ) . ' <a href="#book" data-book-open>' . esc_html( $es ? 'Ver disponibilidad' : 'Check availability' ) . '</a></p></section>';
	}
);
