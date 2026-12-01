<?php
/**
 * Página de propietarios en inglés y español (/owners/ · /es/propietarios/) con los textos del
 * borrador PC-01 de marOS.content (contenidos/borradores/PC-01-propietarios.md, que incluye PC-07),
 * el hueco de la calculadora de ingresos ([mis_estimador], spec 070 de marOS) y el formulario de
 * propietarios de Contact Form 7 (D4).
 *
 * Uso: wp eval-file scripts/setup/propietarios.php
 * (en local: npm run wp -- eval-file wp-content/mis-scripts/setup/propietarios.php)
 *
 * Idempotente: crea los formularios que falten y escribe la página solo si aún tiene el texto de
 * ejemplo de contenido-inicial.php. Para reescribirla: `… propietarios.php forzar`.
 *
 * Criterios (docs/guia-editorial.md de marOS.content): sin cifras de ingresos, ocupación ni
 * rentabilidad en el texto; las de la calculadora son una estimación de mercado y la página lo
 * dice. El porcentaje de gestión no se publica (P2). La pregunta del preaviso queda fuera hasta
 * que Julio confirme que se publica.
 *
 * @package MarbellaInStyle
 */

if ( ! function_exists( 'pll_get_post_translations' ) || ! class_exists( 'WPCF7_ContactForm' ) ) {
	WP_CLI::error( 'Faltan Polylang o Contact Form 7.' );
}

// WP-CLI corre sin usuario: sin esto, kses quita los <svg> de los iconos.
kses_remove_filters();

$mis_forzar = in_array( 'forzar', $args ?? array(), true );

// ---------------------------------------------------------------- formulario de propietarios

$mis_own_forms = array(
	'owners-en' => array(
		'Owners (EN)',
		"<div class=\"mis-form-2\"><label>Name [text* your-name autocomplete:name]</label>\n<label>Email [email* your-email autocomplete:email]</label></div>\n"
		. "<div class=\"mis-form-2\"><label>Phone [tel your-phone autocomplete:tel]</label>\n<label>Where is your home? [text* your-location placeholder \"Area or development\"]</label></div>\n"
		. "<div class=\"mis-form-2\"><label>Type of home [select* your-type include_blank \"Villa\" \"Apartment or penthouse\" \"Townhouse\" \"Other\"]</label>\n<label>Bedrooms [select your-bedrooms include_blank \"1\" \"2\" \"3\" \"4\" \"5\" \"6 or more\"]</label></div>\n"
		. "<label>What do you need? [select* your-need include_blank \"Holiday rental management\" \"Looking after my home (not let)\" \"Not sure yet\"]</label>\n"
		. "<label>Anything else we should know? [textarea your-message x4]</label>\n"
		. "[acceptance privacy] I accept the privacy policy [/acceptance]\n[submit \"Send\"]",
		'Owner enquiry: [your-type] in [your-location]',
	),
	'owners-es' => array(
		'Propietarios (ES)',
		"<div class=\"mis-form-2\"><label>Nombre [text* your-name autocomplete:name]</label>\n<label>Email [email* your-email autocomplete:email]</label></div>\n"
		. "<div class=\"mis-form-2\"><label>Teléfono [tel your-phone autocomplete:tel]</label>\n<label>¿Dónde está tu casa? [text* your-location placeholder \"Zona o urbanización\"]</label></div>\n"
		. "<div class=\"mis-form-2\"><label>Tipo de vivienda [select* your-type include_blank \"Villa\" \"Apartamento o ático\" \"Adosado\" \"Otra\"]</label>\n<label>Dormitorios [select your-bedrooms include_blank \"1\" \"2\" \"3\" \"4\" \"5\" \"6 o más\"]</label></div>\n"
		. "<label>¿Qué necesitas? [select* your-need include_blank \"Gestión de alquiler vacacional\" \"Cuidado de mi casa (sin alquilar)\" \"Aún no lo sé\"]</label>\n"
		. "<label>¿Algo más que debamos saber? [textarea your-message x4]</label>\n"
		. "[acceptance privacy] Acepto la política de privacidad [/acceptance]\n[submit \"Enviar\"]",
		'Propietario: [your-type] en [your-location]',
	),
	// Proyección detallada de la calculadora: sustituye a la primera llamada (spec 070). Los campos
	// ocultos los rellena la calculadora con lo elegido.
	'proyeccion-en' => array(
		'Income projection (EN)',
		"<label>Address or development [text* your-location autocomplete:street-address]</label>\n"
		. "<div class=\"mis-form-2\"><label>Name [text* your-name autocomplete:name]</label>\n<label>Phone [tel* your-phone autocomplete:tel]</label></div>\n"
		. "<label>Email [email* your-email autocomplete:email]</label>\n"
		. "<label>How do you use the home? [select your-use include_blank \"I don't use it\" \"A few weeks a year\" \"The summer months\" \"Not sure yet\"]</label>\n"
		. "[hidden est-zone][hidden est-type][hidden est-beds][hidden est-result]\n"
		. "[acceptance privacy] I accept the privacy policy [/acceptance]\n[submit \"Request my projection\"]",
		'Income projection: [est-type], [est-beds] bedrooms, [est-zone]',
	),
	'proyeccion-es' => array(
		'Proyección de ingresos (ES)',
		"<label>Dirección o urbanización [text* your-location autocomplete:street-address]</label>\n"
		. "<div class=\"mis-form-2\"><label>Nombre [text* your-name autocomplete:name]</label>\n<label>Teléfono [tel* your-phone autocomplete:tel]</label></div>\n"
		. "<label>Email [email* your-email autocomplete:email]</label>\n"
		. "<label>¿Cómo usas la casa? [select your-use include_blank \"No la uso\" \"Algunas semanas al año\" \"Los meses de verano\" \"Aún no lo sé\"]</label>\n"
		. "[hidden est-zone][hidden est-type][hidden est-beds][hidden est-result]\n"
		. "[acceptance privacy] Acepto la política de privacidad [/acceptance]\n[submit \"Pedir mi proyección\"]",
		'Proyección de ingresos: [est-type], [est-beds] dormitorios, [est-zone]',
	),
);
foreach ( $mis_own_forms as $mis_slug => $mis_f ) {
	if ( get_posts( array( 'post_type' => 'wpcf7_contact_form', 'name' => $mis_slug, 'numberposts' => 1, 'lang' => '' ) ) ) {
		continue;
	}
	$mis_form = WPCF7_ContactForm::get_template( array( 'title' => $mis_f[0] ) );
	$mis_form->set_properties(
		array(
			'form' => $mis_f[1],
			'mail' => array_merge(
				$mis_form->prop( 'mail' ),
				array(
					'subject' => $mis_f[2],
					'body'    => str_starts_with( $mis_slug, 'proyeccion' )
						? "[your-name] <[your-email]> [your-phone]\n\n[your-location]\n[your-use]\n\nCalculadora: [est-zone] · [est-type] · [est-beds]\nBajo / medio / alto: [est-result]\n\n[_url]"
						: "[your-name] <[your-email]> [your-phone]\n\n[your-location] · [your-type] · [your-bedrooms]\n[your-need]\n\n[your-message]\n\n[_url]",
				)
			),
		)
	);
	$mis_id = $mis_form->save();
	wp_update_post( array( 'ID' => $mis_id, 'post_name' => $mis_slug ) );
	WP_CLI::log( "  + formulario $mis_slug" );
}

// ---------------------------------------------------------------- piezas de bloques

/** Sección a lo ancho con el ancho de la web (.mis-zsect), opcionalmente tintada y con ancla. */
function mis_own_sect( string $inner, string $class = '', string $anchor = '' ): string {
	$cls   = trim( 'mis-zsect mis-own-sect ' . $class );
	$attrs = array( 'tagName' => 'section', 'className' => $cls, 'layout' => array( 'type' => 'default' ) );
	if ( $anchor ) {
		$attrs['anchor'] = $anchor;
	}
	return '<!-- wp:group ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE ) . ' -->'
		. '<section' . ( $anchor ? ' id="' . $anchor . '"' : '' ) . ' class="wp-block-group ' . $cls . '">'
		. '<!-- wp:group {"className":"mis-zsect__in","layout":{"type":"default"}} --><div class="wp-block-group mis-zsect__in">' . "\n"
		. $inner
		. "</div><!-- /wp:group --></section><!-- /wp:group -->\n";
}

function mis_own_group( string $inner, string $class ): string {
	return '<!-- wp:group {"className":"' . $class . '","layout":{"type":"default"}} --><div class="wp-block-group ' . $class . '">' . "\n" . $inner . "</div><!-- /wp:group -->\n";
}

function mis_own_p( string $text, string $class = '' ): string {
	$attr = $class ? sprintf( ' {"className":"%s"}', $class ) : '';
	$cls  = $class ? sprintf( ' class="%s"', $class ) : '';
	return "<!-- wp:paragraph$attr --><p$cls>$text</p><!-- /wp:paragraph -->\n";
}

function mis_own_h( string $text, int $level = 2, string $size = 'large' ): string {
	return sprintf( '<!-- wp:heading {"level":%1$d,"fontSize":"%3$s"} --><h%1$d class="wp-block-heading has-%3$s-font-size">%2$s</h%1$d><!-- /wp:heading -->' . "\n", $level, $text, $size );
}

/** Cabecera de sección: antetítulo, H2 y entradilla opcional. */
function mis_own_head( string $eyebrow, string $title, string $lead = '' ): string {
	return mis_own_group( mis_own_p( $eyebrow, 'mis-eyebrow' ) . mis_own_h( $title ) . ( $lead ? mis_own_p( $lead, 'mis-own-lead' ) : '' ), 'mis-own-head' );
}

function mis_own_buttons( array $buttons ): string {
	$inner = '';
	foreach ( $buttons as $i => $b ) {
		$outline = $i > 0;
		$inner  .= '<!-- wp:button' . ( $outline ? ' {"className":"is-style-outline"}' : '' ) . ' --><div class="wp-block-button' . ( $outline ? ' is-style-outline' : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_attr( $b[1] ) . '">' . $b[0] . '</a></div><!-- /wp:button -->';
	}
	return '<!-- wp:buttons {"className":"mis-own-buttons"} --><div class="wp-block-buttons mis-own-buttons">' . $inner . "</div><!-- /wp:buttons -->\n";
}

function mis_own_list( array $items, string $class, bool $ordered = false ): string {
	$tag   = $ordered ? 'ol' : 'ul';
	$inner = '';
	foreach ( $items as $item ) {
		$inner .= '<!-- wp:list-item --><li>' . $item . '</li><!-- /wp:list-item -->';
	}
	$attrs = $ordered ? '{"ordered":true,"className":"' . $class . '"}' : '{"className":"' . $class . '"}';
	return "<!-- wp:list $attrs --><$tag class=\"wp-block-list $class\">$inner</$tag><!-- /wp:list -->\n";
}

function mis_own_faq( string $q, string $a ): string {
	return '<!-- wp:details --><details class="wp-block-details"><summary>' . $q . '</summary><!-- wp:paragraph --><p>' . $a . "</p><!-- /wp:paragraph --></details><!-- /wp:details -->\n";
}

/** Iconos de línea, 28 px, del color del texto (mis.css los pone en dorado). */
function mis_own_icon( string $key ): string {
	$paths = array(
		'listing'  => '<rect x="3" y="5" width="18" height="14" rx="1"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>',
		'guests'   => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M15 8l2 2"/>',
		'linen'    => '<path d="M4 7h16v10H4z"/><path d="M4 11h16M8 7V5h8v2"/>',
		'tools'    => '<path d="M14.5 6.5a4 4 0 0 0-5 5L4 17l3 3 5.5-5.5a4 4 0 0 0 5-5l-2.5 2.5-2.5-.5-.5-2.5z"/>',
		'home'     => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-5h4v5"/>',
		'report'   => '<path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4M9 12h7M9 16h7M9 8h3"/>',
	);
	return '<!-- wp:html --><span class="mis-own-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $key ] . "</svg></span><!-- /wp:html -->\n";
}

function mis_own_card( string $icon, string $title, string $text ): string {
	return mis_own_group( mis_own_icon( $icon ) . mis_own_h( $title, 3, 'medium' ) . mis_own_p( $text ), 'mis-own-card' );
}

// ---------------------------------------------------------------- textos (PC-01)

$mis_own = array(
	'en' => array(
		'seo_title' => 'Holiday Rental Management in Marbella, Benahavís and Estepona | Marbella in Style',
		'seo_desc'  => 'We manage your holiday home from start to finish: marketing, bookings, guest care, cleaning, maintenance and a monthly statement. We also look after homes that are not let.',
		'eyebrow'   => 'Owners',
		'h1'        => 'Holiday rental management in Marbella',
		'lead'      => 'Since 2008 we have looked after homes and their guests in Marbella, Benahavís and Estepona.',
		'intro'     => 'Owning a home on the Costa del Sol and letting it to discerning guests means being close by, every day. We take care of it from start to finish, so you can enjoy your property without the work.',
		'facts'     => array(
			array( 'Marbella', 'Benahavís and Estepona, and high-end homes as far as La Cala de Mijas' ),
			array( 'Every channel', 'Our website, Airbnb, Vrbo, Booking.com and the agencies we work with' ),
			array( '10th', 'Your monthly statement, with a report on the previous month' ),
			array( 'Monthly', 'At least one inspection when the home is empty' ),
		),
		'btn_talk'  => 'Tell us about your home',
		'est_eb'    => 'Income estimate',
		'est_h2'    => 'What could your home earn?',
		'est_lead'  => 'Choose the type of home, the bedrooms and the area to see a range based on market data for comparable holiday rentals.',
		'est_note'  => 'This is an estimate based on market data for comparable holiday rentals, not a forecast or a promise of income. What a home earns depends on its condition, its location, the season and the dates you keep for yourself.',
		'what_eb'   => 'Holiday rental management',
		'what_h2'   => 'What we do for your home',
		'cards'     => array(
			array( 'listing', 'Marketing and listings', 'We prepare the photography and descriptions and list your home on our website, on Airbnb, Vrbo and Booking.com, and through the international and local agencies we work with.' ),
			array( 'guests', 'Bookings and guests', 'We handle enquiries and talk to guests on every channel until they arrive. Our team welcomes them, looks after them during their stay and takes care of their departure.' ),
			array( 'linen', 'Cleaning and linen', 'We take care of the departure cleaning and the linen at every changeover.' ),
			array( 'tools', 'Maintenance', 'Our small maintenance team handles minor repairs, and we coordinate any outside specialists you need, such as air-conditioning technicians. Repairs are charged to the owner.' ),
			array( 'home', 'When the home is empty', 'We inspect your home at least once a month, on top of the checks we make at every arrival and departure. For villas, we also check after storms or heavy rain, and whenever the home has something that needs attention.' ),
			array( 'report', 'Monthly statement', 'On the 10th of each month you receive your statement with a report on the previous month’s bookings.' ),
		),
		'use_h3'    => 'Your home, for you too',
		'use_p'     => 'The owner portal shows your bookings and calendar. When you want to use your home, email us your dates and we will block them.',
		'care_h3'   => 'Not letting your home?',
		'care_p'    => 'We also look after homes that are not let: regular inspections, maintenance and coordination of suppliers, so your second home is always ready.',
		'care_a'    => 'Tell us what you need',
		'terms_eb'  => 'Terms',
		'charge_h2' => 'How we charge',
		'charge_p'  => 'We charge a percentage of the rental income, plus VAT. Guests pay the departure cleaning, and repairs and maintenance are charged to the owner. We will explain the terms for your home in detail when you contact us.',
		'homes_eb'  => 'Requirements',
		'homes_h2'  => 'The homes we manage',
		'homes'     => array(
			'<strong>Licence.</strong> The property must hold a valid holiday rental licence.',
			'<strong>Area.</strong> We specialise in Marbella, Benahavís and Estepona, and also manage high-end homes as far as La Cala de Mijas.',
			'<strong>Standard.</strong> We prefer luxury homes, although it is not essential, as long as they meet our standard. If your home needs preparing, our staging service can help with décor, furniture and whatever else it needs.',
		),
		'steps_eb'  => 'Getting started',
		'steps_h2'  => 'How we start',
		'steps'     => array(
			'<strong>Tell us about your home.</strong> Where it is, what it is like and how you use it.',
			'<strong>We visit it.</strong> We explain what we can do and on what terms.',
			'<strong>We get it ready.</strong> We sign the management agreement and prepare the photography, descriptions and listings.',
		),
		'faq_eb'    => 'Questions',
		'faq_h2'    => 'Frequently asked questions',
		'faq'       => array(
			array( 'Can I still use my home?', 'Yes. Email us your dates and we will block them in the calendar.' ),
			array( 'How long is the agreement?', 'One year, renewed annually.' ),
			array( 'Can I also let it through other agencies?', 'Bookings can come from other channels and from agencies we work with, but we manage the calendar: every booking, including your own, goes through our team. That way there are no double bookings.' ),
			array( 'How often do you check my home when it is empty?', 'At least once a month, and for villas also after storms.' ),
			array( 'When do I receive my income?', 'On the 10th of each month, with your statement and a report on the previous month’s bookings.' ),
		),
		'form_eb'   => 'Owner enquiry',
		'form_h2'   => 'Tell us about your home',
		'form_p'    => 'We will reply with what we can do for it.',
		'anchor_e'  => 'estimator',
		'anchor_f'  => 'enquiry',
	),
	'es' => array(
		'seo_title' => 'Gestión de alquiler vacacional en Marbella, Benahavís y Estepona | Marbella in Style',
		'seo_desc'  => 'Gestionamos tu casa de vacaciones de principio a fin: publicación, reservas, atención al huésped, limpieza, mantenimiento y liquidación mensual. También cuidamos casas que no se alquilan.',
		'eyebrow'   => 'Propietarios',
		'h1'        => 'Gestión de alquiler vacacional en Marbella',
		'lead'      => 'Desde 2008 cuidamos casas y a sus huéspedes en Marbella, Benahavís y Estepona.',
		'intro'     => 'Tener una casa en la Costa del Sol y alquilarla a huéspedes exigentes requiere estar cerca, cada día. Nos ocupamos de todo, de principio a fin, para que tú disfrutes de tu propiedad sin ocuparte de nada.',
		'facts'     => array(
			array( 'Marbella', 'Benahavís y Estepona, y casas de alto nivel hasta La Cala de Mijas' ),
			array( 'Todos los canales', 'Nuestra web, Airbnb, Vrbo, Booking.com y las agencias con las que colaboramos' ),
			array( 'Día 10', 'Tu liquidación mensual, con el informe del mes anterior' ),
			array( 'Cada mes', 'Al menos una revisión cuando la casa está vacía' ),
		),
		'btn_talk'  => 'Cuéntanos sobre tu casa',
		'est_eb'    => 'Estimación de ingresos',
		'est_h2'    => '¿Cuánto podría generar tu casa?',
		'est_lead'  => 'Elige el tipo de casa, los dormitorios y la zona para ver un rango basado en datos de mercado de alquileres vacacionales comparables.',
		'est_note'  => 'Es una estimación con datos de mercado de alquileres vacacionales comparables, no una previsión ni una promesa de ingresos. Lo que genera una casa depende de su estado, su ubicación, la temporada y las fechas que reserves para ti.',
		'what_eb'   => 'Gestión de alquiler vacacional',
		'what_h2'   => 'Qué hacemos por tu casa',
		'cards'     => array(
			array( 'listing', 'Marketing y publicación', 'Preparamos las fotos y las descripciones y publicamos tu casa en nuestra web, en Airbnb, Vrbo y Booking.com, y a través de agencias internacionales y locales con las que colaboramos.' ),
			array( 'guests', 'Reservas y huéspedes', 'Respondemos a las solicitudes y hablamos con los huéspedes por todos los canales hasta su llegada. Nuestro equipo les recibe, les atiende durante la estancia y se ocupa de su salida.' ),
			array( 'linen', 'Limpieza y lencería', 'Nos encargamos de la limpieza final y de la lencería en cada cambio de huésped.' ),
			array( 'tools', 'Mantenimiento', 'Tenemos un pequeño equipo de mantenimiento que resuelve reparaciones menores, y coordinamos a los proveedores externos que haga falta, como los técnicos de aire acondicionado. Las reparaciones se facturan al propietario.' ),
			array( 'home', 'Cuando la casa está vacía', 'Revisamos tu casa al menos una vez al mes, además de las inspecciones que hacemos a cada llegada y salida. En las villas también la revisamos después de temporales o lluvias fuertes, y siempre que la casa tenga algo que lo requiera.' ),
			array( 'report', 'Liquidación e informe', 'Cada mes, el día 10, recibes la liquidación junto con un informe de los alquileres del mes anterior.' ),
		),
		'use_h3'    => 'Tu casa, también para ti',
		'use_p'     => 'Desde el portal del propietario ves las reservas y el calendario. Si quieres usar tu casa, envíanos un email con las fechas y te las bloqueamos.',
		'care_h3'   => '¿Y si no quieres alquilarla?',
		'care_p'    => 'También cuidamos casas que no se alquilan: revisiones periódicas, mantenimiento y coordinación de proveedores para que tu segunda residencia esté siempre lista.',
		'care_a'    => 'Cuéntanos qué necesitas',
		'terms_eb'  => 'Condiciones',
		'charge_h2' => 'Cómo cobramos',
		'charge_p'  => 'Cobramos un porcentaje sobre los alquileres, con el IVA aparte. La limpieza final la paga el huésped, y las reparaciones y el mantenimiento se facturan al propietario. Te explicamos las condiciones de tu casa en detalle cuando nos contactes.',
		'homes_eb'  => 'Requisitos',
		'homes_h2'  => 'Qué casas gestionamos',
		'homes'     => array(
			'<strong>Licencia.</strong> La vivienda tiene que tener una licencia de alquiler vacacional válida.',
			'<strong>Zona.</strong> Estamos especializados en Marbella, Benahavís y Estepona, y gestionamos también casas de alto nivel hasta La Cala de Mijas.',
			'<strong>Estándar.</strong> Buscamos preferiblemente casas de lujo, aunque no es imprescindible, siempre que cumplan nuestro estándar. Si tu casa necesita ponerse a punto, te ofrecemos un servicio de staging: decoración, mobiliario y lo que haga falta para prepararla.',
		),
		'steps_eb'  => 'Primeros pasos',
		'steps_h2'  => 'Cómo empezamos',
		'steps'     => array(
			'<strong>Nos cuentas cómo es tu casa.</strong> Dónde está, cómo es y cómo la usas.',
			'<strong>La visitamos.</strong> Te explicamos qué podemos hacer y en qué condiciones.',
			'<strong>La preparamos.</strong> Firmamos el contrato de gestión y preparamos fotos, descripciones y publicación.',
		),
		'faq_eb'    => 'Preguntas',
		'faq_h2'    => 'Preguntas frecuentes',
		'faq'       => array(
			array( '¿Puedo seguir usando mi casa?', 'Sí. Envíanos un email con las fechas y las bloqueamos en el calendario.' ),
			array( '¿Cuánto dura el contrato?', 'Un año, y se renueva cada año.' ),
			array( '¿Puedo alquilarla también con otras agencias?', 'Puede haber reservas de otros canales y de agencias con las que colaboramos, pero el calendario lo gestionamos nosotros: todas las reservas, también las tuyas, pasan por nuestro equipo. Así evitamos solapamientos.' ),
			array( '¿Cada cuánto revisáis mi casa si está vacía?', 'Al menos una vez al mes, y además después de temporales en el caso de las villas.' ),
			array( '¿Cuándo recibo los ingresos?', 'Cada mes, el día 10, con la liquidación y el informe de los alquileres del mes anterior.' ),
		),
		'form_eb'   => 'Consulta de propietarios',
		'form_h2'   => 'Cuéntanos sobre tu casa',
		'form_p'    => 'Te respondemos con lo que podemos hacer por ella.',
		'anchor_e'  => 'estimador',
		'anchor_f'  => 'consulta',
	),
);

function mis_own_contenido( array $t ): string {
	// Título: la plantilla lo pinta en la portada (listados.php) y no lo repite.
	$out = mis_own_group( mis_own_p( $t['eyebrow'], 'mis-eyebrow' ) . '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . $t['h1'] . "</h1><!-- /wp:heading -->\n" . mis_own_p( $t['lead'], 'mis-muted' ), 'mis-own-title' );

	// Calculadora (spec 070, includes/estimador.php) en la portada: tarjeta que se monta sobre la foto
	// (Julio, 1-12-2026: «yo pondría la calculadora en el bloque hero»). La página pone el título y la
	// nota; el componente, el resto.
	$out .= mis_own_sect(
		mis_own_group(
			mis_own_head( $t['est_eb'], $t['est_h2'], $t['est_lead'] )
			. "<!-- wp:shortcode -->[mis_estimador]<!-- /wp:shortcode -->\n",
			'mis-own-hero-card'
		)
		. mis_own_p( $t['est_note'], 'mis-own-note' ),
		'mis-own-sect--est mis-own-sect--hero',
		$t['anchor_e']
	);

	// Entrada: texto, cifras y los dos caminos (estimar o contarnos).
	$facts = '';
	foreach ( $t['facts'] as $f ) {
		$facts .= '<!-- wp:list-item --><li><strong>' . $f[0] . '</strong> ' . $f[1] . '</li><!-- /wp:list-item -->';
	}
	$out .= mis_own_sect(
		mis_own_group(
			mis_own_group( mis_own_p( $t['intro'], 'mis-own-intro__text' ) . mis_own_buttons( array( array( $t['btn_talk'], '#' . $t['anchor_f'] ) ) ), 'mis-own-intro__main' )
			. '<!-- wp:list {"className":"mis-own-facts"} --><ul class="wp-block-list mis-own-facts">' . $facts . "</ul><!-- /wp:list -->\n",
			'mis-own-intro'
		),
		'mis-own-sect--intro'
	);

	// Qué hacemos.
	$cards = '';
	foreach ( $t['cards'] as $c ) {
		$cards .= mis_own_card( $c[0], $c[1], $c[2] );
	}
	$out .= mis_own_sect( mis_own_head( $t['what_eb'], $t['what_h2'] ) . mis_own_group( $cards, 'mis-own-grid' ) );

	// Uso propio y casas que no se alquilan.
	$out .= mis_own_sect(
		mis_own_group(
			mis_own_group( mis_own_h( $t['use_h3'], 3, 'large' ) . mis_own_p( $t['use_p'] ), 'mis-own-panel' )
			. mis_own_group( mis_own_h( $t['care_h3'], 3, 'large' ) . mis_own_p( $t['care_p'] ) . mis_own_p( '<a class="mis-link-action" href="#' . $t['anchor_f'] . '">' . $t['care_a'] . '</a>' ), 'mis-own-panel' ),
			'mis-own-two'
		),
		'mis-zsect--tint'
	);

	// Condiciones: cómo cobramos y qué casas gestionamos.
	$out .= mis_own_sect(
		mis_own_group(
			mis_own_group( mis_own_p( $t['terms_eb'], 'mis-eyebrow' ) . mis_own_h( $t['charge_h2'] ) . mis_own_p( $t['charge_p'] ), 'mis-own-col' )
			. mis_own_group( mis_own_p( $t['homes_eb'], 'mis-eyebrow' ) . mis_own_h( $t['homes_h2'] ) . mis_own_list( $t['homes'], 'mis-own-checks' ), 'mis-own-col mis-own-col--homes' ),
			'mis-own-two'
		)
	);

	// Cómo empezamos.
	$out .= mis_own_sect( mis_own_head( $t['steps_eb'], $t['steps_h2'] ) . mis_own_list( $t['steps'], 'mis-own-steps', true ), 'mis-zsect--tint' );

	// Preguntas frecuentes (PC-07 incluido).
	$faq = '';
	foreach ( $t['faq'] as $q ) {
		$faq .= mis_own_faq( $q[0], $q[1] );
	}
	$out .= mis_own_sect( mis_own_group( mis_own_head( $t['faq_eb'], $t['faq_h2'] ) . mis_own_group( $faq, 'mis-own-faq' ), 'mis-own-split' ) );

	// Consulta (Contact Form 7, D4). La franja de Julio la pone la plantilla al final.
	$out .= mis_own_sect(
		mis_own_group(
			mis_own_head( $t['form_eb'], $t['form_h2'], $t['form_p'] )
			. mis_own_group( '<!-- wp:shortcode -->[mis_form name="owners"]<!-- /wp:shortcode -->' . "\n", 'mis-own-form' ),
			'mis-own-split'
		),
		'mis-own-sect--form',
		$t['anchor_f']
	);
	return $out;
}

// ---------------------------------------------------------------- página

$mis_pages = get_posts( array( 'post_type' => 'page', 'name' => 'owners', 'post_status' => 'any', 'numberposts' => 1, 'lang' => 'en', 'fields' => 'ids' ) );
if ( ! $mis_pages ) {
	WP_CLI::error( 'No existe la página /owners/: ejecuta antes contenido-inicial.php.' );
}
$mis_tr = pll_get_post_translations( (int) $mis_pages[0] );
foreach ( array( 'en', 'es' ) as $mis_lang ) {
	$mis_pid = (int) ( $mis_tr[ $mis_lang ] ?? 0 );
	if ( ! $mis_pid ) {
		WP_CLI::warning( "Falta la página de propietarios en $mis_lang." );
		continue;
	}
	$mis_actual  = (string) get_post_field( 'post_content', $mis_pid, 'raw' );
	$mis_ejemplo = str_contains( $mis_actual, 'as if it were ours' ) || str_contains( $mis_actual, 'como si fuera nuestra' ) || '' === trim( $mis_actual );
	if ( ! $mis_ejemplo && ! $mis_forzar ) {
		WP_CLI::log( "  = página $mis_lang ya escrita (usa «forzar» para reescribirla)" );
		continue;
	}
	$mis_t = $mis_own[ $mis_lang ];
	wp_update_post(
		array(
			'ID'           => $mis_pid,
			'post_title'   => 'en' === $mis_lang ? 'Owners' : 'Propietarios',
			'post_content' => mis_own_contenido( $mis_t ),
			'post_excerpt' => $mis_t['seo_desc'],
		)
	);
	update_post_meta( $mis_pid, '_yoast_wpseo_title', $mis_t['seo_title'] );
	update_post_meta( $mis_pid, '_yoast_wpseo_metadesc', $mis_t['seo_desc'] );
	WP_CLI::log( "  ~ página de propietarios ($mis_lang) escrita" );
}
WP_CLI::success( 'Propietarios listo.' );
