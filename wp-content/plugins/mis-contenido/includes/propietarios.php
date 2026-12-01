<?php
/**
 * Página de propietarios (/owners/ · /es/propietarios/), PC-01 de marOS.content.
 *
 * La página usa page-listado.html (portada con foto y franja de la persona, aquí Julio): ver
 * mis_listado_paginas() en listados.php. Los textos están en el contenido de la página, en
 * bloques que el equipo edita en WordPress; los escribe scripts/setup/propietarios.php.
 *
 * [mis_estimador] Hueco de la calculadora de ingresos (spec 070 de mins29601/marOS). Contrato
 * acordado con su hilo el 1-12-2026:
 *  - La página pone el título de la sección (ancla #estimator / #estimador) y la nota de que es una
 *    estimación con datos de mercado, no una promesa.
 *  - El componente pinta el resto: selectores, resultados, fecha de los datos, «Powered by
 *    PriceLabs» y el formulario de la proyección detallada. Clases mis-est-, idioma con
 *    pll_current_language(), ancho fluido dentro de .mis-zsect__in.
 *  - Su código registra [mis_estimador] en includes/estimador.php con la prioridad por defecto.
 *    El de aquí es solo un relleno: se registra en init con prioridad 99 y solo si no existe.
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		if ( shortcode_exists( 'mis_estimador' ) ) {
			return;
		}
		add_shortcode( 'mis_estimador', 'mis_estimador_relleno' );
	},
	99
);

/** Caja de «Próximamente» mientras no exista la calculadora. Lleva a la consulta de la página. */
function mis_estimador_relleno(): string {
	$es = function_exists( 'pll_current_language' ) && 'es' === pll_current_language();
	return sprintf(
		'<div class="mis-est mis-est--relleno"><p class="mis-eyebrow">%s</p><p class="mis-est__msg">%s</p><a class="wp-element-button" href="#%s">%s</a></div>',
		esc_html( $es ? 'Próximamente' : 'Coming soon' ),
		esc_html(
			$es
				? 'Muy pronto podrás elegir aquí el tipo de casa, los dormitorios y la zona para ver una estimación. Mientras tanto, cuéntanos cómo es tu casa y te preparamos una proyección.'
				: 'Soon you will be able to choose the type of home, the bedrooms and the area here to see an estimate. In the meantime, tell us about your home and we will prepare a projection for it.'
		),
		esc_attr( $es ? 'consulta' : 'enquiry' ),
		esc_html( $es ? 'Cuéntanos sobre tu casa' : 'Tell us about your home' )
	);
}
