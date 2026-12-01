<?php
/**
 * [mis_estimador] Calculadora de ingresos de la página de propietarios (spec 070 de
 * mins29601/marOS). Versión web del prototipo del hilo de la calculadora (artifact
 * «Owner Revenue Estimator» v2, 1-12-2026), con el contrato acordado ese día:
 *
 *  - La página pone el título de la sección (#estimator / #estimador) y la nota de que es una
 *    estimación de mercado, no una promesa (scripts/setup/propietarios.php).
 *  - Aquí: zona, tipo y dormitorios (el tipo cambia la estimación, prototipo v4); tres escenarios (bajo, medio, alto, sin nombrar percentiles),
 *    tarifa media por noche, ocupación, mejor mes, anuncios comparables, ingresos mes a mes,
 *    «Powered by PriceLabs» y el formulario de la proyección detallada (Contact Form 7,
 *    «proyeccion-en/es», con lo elegido en campos ocultos).
 *
 * Los estudios de PriceLabs se quedan en el servidor (estimador-datos.php); al navegador solo
 * llegan los agregados por zona, tipo y tramo de dormitorios, ya redondeados: ingresos a 5.000 €,
 * tarifa a 25 €, ocupación a 5 puntos y meses a 100 €. Si no hay estudios de la zona y el tipo, se
 * busca el tipo en toda la costa, luego la zona con todos los tipos y por último toda la costa, con
 * su aviso; menos de 10 anuncios comparables, «muestra pequeña».
 *
 * Solo para pruebas hasta que PriceLabs confirme que permite mostrar sus datos en una web pública.
 *
 * @package MarbellaInStyle
 */

defined( 'ABSPATH' ) || exit;

/** Zonas (propuesta del prototipo, pendiente de que Julio la confirme). */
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

/** Tramos de dormitorios: clave => [mín, máx]. */
function mis_est_tramos(): array {
	return array(
		'1-2' => array( 1, 2 ),
		'3-4' => array( 3, 4 ),
		'5+'  => array( 5, 99 ),
	);
}

/** Agregados por zona y tramo, listos para el navegador. Se cachean un día. */
function mis_est_agregados(): array {
	$cache = get_transient( 'mis_est_agregados_v3' );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$datos    = require __DIR__ . '/estimador-datos.php';
	$estudios = array();
	foreach ( $datos['estudios'] as $e ) {
		if ( 'EXCL' === $e[2] ) {
			continue;
		}
		$estudios[] = array(
			'type'  => $datos['tipos'][ $e[0] ] ?? '',
			'beds'  => (int) $e[1],
			'zone'  => $e[2],
			'rev50' => $e[3],
			'rev75' => $e[4],
			'adr50' => $e[5],
			'adr75' => $e[6],
			'occ'   => $e[7],
			'list'  => (int) $e[8],
			'rev25' => $e[9] ?? null,
			'adr25' => $e[10] ?? null,
		);
	}
	$avg = static fn( array $a ): float => $a ? array_sum( $a ) / count( $a ) : 0.0;
	$r   = static fn( float $v, int $paso ): int => (int) ( round( $v / $paso ) * $paso );
	$out = array();
	foreach ( array_keys( mis_est_zonas() ) as $zona ) {
		foreach ( array_keys( mis_est_tipos() ) as $tipo ) {
		foreach ( mis_est_tramos() as $tramo => $lim ) {
			// Orden de búsqueda (prototipo v4): zona + tipo; el tipo en toda la costa; la zona con
			// todos los tipos; toda la costa. Cada salto lleva su aviso.
			$en_tramo = array_values( array_filter( $estudios, static fn( $e ) => $e['beds'] >= $lim[0] && $e['beds'] <= $lim[1] ) );
			$de_tipo  = array_values( array_filter( $en_tramo, static fn( $e ) => $e['type'] === $tipo ) );
			$de_zona  = array_values( array_filter( $en_tramo, static fn( $e ) => $e['zone'] === $zona ) );
			$set      = array_values( array_filter( $de_tipo, static fn( $e ) => $e['zone'] === $zona ) );
			$aviso    = '';
			if ( ! $set && $de_tipo ) {
				$set   = $de_tipo;
				$aviso = 'coastType';
			} elseif ( ! $set && $de_zona ) {
				$set   = $de_zona;
				$aviso = 'zoneAll';
			} elseif ( ! $set ) {
				$set   = $en_tramo;
				$aviso = 'coastAll';
			}
			if ( ! $set ) {
				continue;
			}
			$anual = static fn( string $k, array $s ) => $avg( array_map( static fn( $e ) => array_sum( $e[ $k ] ), $s ) );
			$adr   = static function ( string $k, array $s ) use ( $avg ) {
				// Un estudio con la tarifa entera a 0 no la trae (Acqua Gardens, percentil 75).
				$s = array_filter( $s, static fn( $e ) => array_sum( $e[ $k ] ) > 0 );
				return $avg( array_map( static fn( $e ) => $avg( $e[ $k ] ), $s ) );
			};
			$bajos = array_values( array_filter( $set, static fn( $e ) => is_array( $e['rev25'] ) ) );
			$m50   = array();
			$m75   = array();
			for ( $i = 0; $i < 12; $i++ ) {
				$m50[] = $avg( array_map( static fn( $e ) => $e['rev50'][ $i ], $set ) );
				$m75[] = $avg( array_map( static fn( $e ) => $e['rev75'][ $i ], $set ) );
			}
			// El escenario bajo sale de los pocos estudios que lo traen: si no queda por debajo del medio
			// (otro grupo de anuncios), no se enseña.
			$bajo = $bajos ? $r( $anual( 'rev25', $bajos ), 5000 ) : null;
			$mid  = $r( $anual( 'rev50', $set ), 5000 );
			if ( null !== $bajo && $bajo >= $mid ) {
				$bajos = array();
				$bajo  = null;
			}
			$out[ $zona ][ $tipo ][ $tramo ] = array(
				'low'     => $bajo,
				'lowAdr'  => $bajos ? $r( $adr( 'adr25', $bajos ), 25 ) : null,
				'mid'     => $mid,
				'midAdr'  => $r( $adr( 'adr50', $set ), 25 ),
				'high'    => $r( $anual( 'rev75', $set ), 5000 ),
				'highAdr' => $r( $adr( 'adr75', $set ), 25 ),
				'occ'     => $r( $avg( array_map( static fn( $e ) => $avg( $e['occ'] ), $set ) ), 5 ),
				'best'    => (int) array_search( max( $m50 ), $m50, true ),
				'list'    => (int) round( $avg( array_map( static fn( $e ) => $e['list'], $set ) ) ),
				'warn'    => $aviso,
				'm50'     => array_map( static fn( $v ) => $r( $v, 100 ), $m50 ),
				'm75'     => array_map( static fn( $v ) => $r( $v, 100 ), $m75 ),
			);
		}
		}
	}
	set_transient( 'mis_est_agregados_v3', $out, DAY_IN_SECONDS );
	return $out;
}

/** Textos de la calculadora en inglés británico y en español con tuteo. */
function mis_est_textos( bool $es ): array {
	return $es ? array(
		'zone'    => 'Zona',
		'type'    => 'Tipo de vivienda',
		'hint'    => 'La estimación compara tu casa con otras del mismo tipo.',
		'beds'    => 'Dormitorios',
		'annual'  => 'Ingresos brutos estimados por alquiler al año',
		'low'     => 'Rendimiento bajo',
		'mid'     => 'Medio',
		'high'    => 'Rendimiento alto',
		'night'   => '%s de media por noche',
		'na'      => 'No disponible en estos estudios',
		'occ'     => 'Ocupación media',
		'best'    => 'Mejor mes',
		'list'    => 'Anuncios comparables (aprox.)',
		'season'  => 'Ingresos mes a mes',
		'small'   => 'Muestra pequeña: tómalo con cautela',
		'coastType' => 'Aún no hay estudios de este tipo en esta zona: mostramos este tipo en toda la costa',
		'zoneAll' => 'Aún no hay estudios de este tipo de propiedad: mostramos todos los tipos de la zona',
		'coastAll' => 'Aún no hay estudios parecidos: mostramos toda la costa',
		'gross'   => 'Antes de la comisión de gestión, la limpieza, los impuestos y las fechas que uses tú la casa.',
		'powered' => 'Datos de mercado de alquileres vacacionales comparables · Powered by PriceLabs',
		'lead_eb' => 'Tu proyección personal',
		'lead_h'  => 'Pide la proyección de tu casa',
		'lead_p'  => 'Preparamos una proyección mes a mes para tu dirección exacta, ya descontada la gestión, y la repasamos contigo.',
		'months'  => array( 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic' ),
		'monthsL' => array( 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre' ),
		'locale'  => 'es-ES',
	) : array(
		'zone'    => 'Area',
		'type'    => 'Type of home',
		'hint'    => 'The estimate compares your home with others of the same type.',
		'beds'    => 'Bedrooms',
		'annual'  => 'Estimated gross rental income per year',
		'low'     => 'Low performance',
		'mid'     => 'Average',
		'high'    => 'High performance',
		'night'   => '%s average per night',
		'na'      => 'Not in these studies',
		'occ'     => 'Average occupancy',
		'best'    => 'Best month',
		'list'    => 'Comparable listings (approx.)',
		'season'  => 'Monthly income through the year',
		'small'   => 'Small sample: use with care',
		'coastType' => 'No studies of this type in this area yet: showing this type along the whole coast',
		'zoneAll' => 'No studies of this property type yet: showing all types in this area',
		'coastAll' => 'No close match yet: showing the whole coast',
		'gross'   => 'Before management fees, cleaning, taxes and the dates you use the home yourself.',
		'powered' => 'Market data for comparable holiday rentals · Powered by PriceLabs',
		'lead_eb' => 'Your personal projection',
		'lead_h'  => 'Get a projection for your home',
		'lead_p'  => 'We prepare a month-by-month projection for your exact address, after management fees, and talk it through with you.',
		'months'  => array( 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ),
		'monthsL' => array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ),
		'locale'  => 'en-GB',
	);
}

add_shortcode(
	'mis_estimador',
	static function (): string {
		$es    = function_exists( 'pll_current_language' ) && 'es' === pll_current_language();
		$t     = mis_est_textos( $es );
		$data  = mis_est_agregados();
		$zonas = '';
		foreach ( mis_est_zonas() as $id => $n ) {
			$zonas .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $id ), selected( $id, 'estepona', false ), esc_html( $es ? $n[1] : $n[0] ) );
		}
		$tipos = '';
		foreach ( mis_est_tipos() as $id => $n ) {
			$tipos .= sprintf( '<option value="%s">%s</option>', esc_attr( $id ), esc_html( $es ? $n[1] : $n[0] ) );
		}
		$tramos = '';
		foreach ( array_keys( mis_est_tramos() ) as $tramo ) {
			$tramos .= sprintf( '<button type="button" data-b="%1$s" aria-pressed="%2$s">%1$s</button>', esc_attr( $tramo ), '3-4' === $tramo ? 'true' : 'false' );
		}
		$escenario = static fn( string $k, string $cls = '' ) => sprintf(
			'<div class="mis-est__sc%s"><span class="mis-est__sk">%s</span><span class="mis-est__sv" data-r="%s"></span><span class="mis-est__sa" data-r="%sAdr"></span></div>',
			$cls,
			esc_html( $t[ $k ] ),
			$k,
			$k
		);
		$form = function_exists( 'shortcode_exists' ) && shortcode_exists( 'mis_form' ) ? do_shortcode( '[mis_form name="proyeccion"]' ) : '';
		$js   = array(
			'data'    => $data,
			'months'  => $t['months'],
			'monthsL' => $t['monthsL'],
			'locale'  => $t['locale'],
			'night'   => $t['night'],
			'na'      => $t['na'],
			'small'   => $t['small'],
			'warn'    => array( 'coastType' => $t['coastType'], 'zoneAll' => $t['zoneAll'], 'coastAll' => $t['coastAll'] ),
			'mid'     => $t['mid'],
			'high'    => $t['high'],
			'season'  => $t['season'],
		);
		ob_start();
		?>
<div class="mis-est" data-est="<?php echo esc_attr( wp_json_encode( $js ) ); ?>">
	<div class="mis-est__grid">
		<form class="mis-est__in" onsubmit="return false">
			<label><?php echo esc_html( $t['zone'] ); ?><select name="zone"><?php echo $zonas; // phpcs:ignore WordPress.Security.EscapeOutput ?></select></label>
			<div><span class="mis-est__lbl" id="mis-est-beds"><?php echo esc_html( $t['beds'] ); ?></span><div class="mis-est__seg" role="group" aria-labelledby="mis-est-beds"><?php echo $tramos; // phpcs:ignore WordPress.Security.EscapeOutput ?></div></div>
			<label><?php echo esc_html( $t['type'] ); ?><select name="type"><?php echo $tipos; // phpcs:ignore WordPress.Security.EscapeOutput ?></select><span class="mis-est__hint"><?php echo esc_html( $t['hint'] ); ?></span></label>
		</form>
		<div class="mis-est__out" aria-live="polite">
			<p class="mis-est__lbl"><?php echo esc_html( $t['annual'] ); ?></p>
			<div class="mis-est__scen"><?php echo $escenario( 'low' ) . $escenario( 'mid', ' mis-est__sc--mid' ) . $escenario( 'high' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="mis-est__kpis">
				<div><span class="mis-est__v" data-r="occ"></span><span class="mis-est__k"><?php echo esc_html( $t['occ'] ); ?></span></div>
				<div><span class="mis-est__v" data-r="best"></span><span class="mis-est__k"><?php echo esc_html( $t['best'] ); ?></span></div>
				<div><span class="mis-est__v" data-r="list"></span><span class="mis-est__k"><?php echo esc_html( $t['list'] ); ?></span></div>
			</div>
			<p class="mis-est__chips" data-r="chips" hidden></p>
			<p class="mis-est__lbl"><?php echo esc_html( $t['season'] ); ?></p>
			<div class="mis-est__chart" data-r="chart"></div>
			<p class="mis-est__fine"><?php echo esc_html( $t['gross'] ); ?></p>
			<p class="mis-est__powered"><?php echo esc_html( $t['powered'] ); ?></p>
		</div>
	</div>
	<?php if ( '' !== $form ) : ?>
	<div class="mis-est__lead">
		<div><p class="mis-eyebrow"><?php echo esc_html( $t['lead_eb'] ); ?></p><h3 class="mis-est__lead-h"><?php echo esc_html( $t['lead_h'] ); ?></h3><p class="mis-est__lead-p"><?php echo esc_html( $t['lead_p'] ); ?></p></div>
		<div class="mis-est__form mis-own-form"><?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	</div>
	<?php endif; ?>
</div>
<script>
(function(root){
	if(!root)return;
	var C=JSON.parse(root.dataset.est),f=root.querySelector('.mis-est__in'),band='3-4';
	var q=function(k){return root.querySelector('[data-r="'+k+'"]');};
	var eur=function(v){return new Intl.NumberFormat(C.locale,{style:'currency',currency:'EUR',maximumFractionDigits:0}).format(v);};
	function chart(m50,m75){
		var n=q('chart').clientWidth<520,W=n?360:640,H=n?210:220,fs=n?10:11,pl=n?34:46,pr=4,pt=26,pb=24,iw=W-pl-pr,ih=H-pt-pb,max=Math.max.apply(null,m75.concat([1]));
		var p=Math.pow(10,Math.floor(Math.log10(max/4))),fx=max/4/p,step=(fx<=1?1:fx<=2?2:fx<=5?5:10)*p,top=Math.ceil(max/step)*step,bw=iw/12;
		var s='<svg viewBox="0 0 '+W+' '+H+'" role="img" aria-label="'+C.season+'">';
		for(var v=0;v<=top;v+=step){var y=pt+ih-v/top*ih;s+='<line x1="'+pl+'" x2="'+(W-pr)+'" y1="'+y+'" y2="'+y+'" stroke="#DDDCDC"/><text x="'+(pl-8)+'" y="'+(y+4)+'" text-anchor="end" font-size="'+fs+'" fill="#6E6E6E">'+(v>=1000?v/1000+'k':v)+'</text>';}
		m50.forEach(function(v,i){var x=pl+i*bw+bw*.18,w=bw*.64,y75=pt+ih-m75[i]/top*ih,y50=pt+ih-v/top*ih;
			s+='<rect x="'+x+'" y="'+y75+'" width="'+w+'" height="'+(pt+ih-y75)+'" fill="#E5DFD5"/><rect x="'+x+'" y="'+y50+'" width="'+w+'" height="'+(pt+ih-y50)+'" fill="#A67C36"><title>'+C.monthsL[i]+': '+eur(v)+' – '+eur(m75[i])+'</title></rect><text x="'+(x+w/2)+'" y="'+(H-6)+'" text-anchor="middle" font-size="'+fs+'" fill="#6E6E6E">'+C.months[i]+'</text>';});
		s+='<rect x="'+pl+'" y="5" width="10" height="10" fill="#A67C36"/><text x="'+(pl+16)+'" y="14" font-size="'+fs+'" fill="#252728">'+C.mid+'</text><rect x="'+(pl+96)+'" y="5" width="10" height="10" fill="#E5DFD5"/><text x="'+(pl+112)+'" y="14" font-size="'+fs+'" fill="#252728">'+C.high+'</text>';
		return s+'</svg>';
	}
	function render(){
		var zone=f.elements.zone.value,type=f.elements.type.value,d=((C.data[zone]||{})[type]||{})[band];if(!d)return;
		['low','mid','high'].forEach(function(k){q(k).textContent=d[k]===null?'—':eur(d[k]);q(k+'Adr').textContent=d[k+'Adr']===null?C.na:C.night.replace('%s',eur(d[k+'Adr']));});
		q('occ').textContent=d.occ+' %';q('best').textContent=C.monthsL[d.best];q('list').textContent=d.list;
		var chips=(d.warn?'<span class="mis-est__chip">'+C.warn[d.warn]+'</span>':'')+(d.list<10?'<span class="mis-est__chip">'+C.small+'</span>':'');
		q('chips').innerHTML=chips;q('chips').hidden=!chips;
		q('chart').innerHTML=chart(d.m50,d.m75);
		// Lo elegido viaja con la solicitud de proyección (campos ocultos del formulario).
		var set=function(n,v){var i=root.querySelector('.mis-est__form [name="'+n+'"]');if(i)i.value=v;};
		set('est-zone',f.elements.zone.options[f.elements.zone.selectedIndex].text);set('est-type',f.elements.type.options[f.elements.type.selectedIndex].text);set('est-beds',band);
		set('est-result',(d.low===null?'':eur(d.low)+' / ')+eur(d.mid)+' / '+eur(d.high));
	}
	root.querySelector('.mis-est__seg').addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;band=b.dataset.b;b.parentNode.querySelectorAll('button').forEach(function(x){x.setAttribute('aria-pressed',String(x===b));});render();});
	f.addEventListener('change',render);
	var rw=0;addEventListener('resize',function(){clearTimeout(rw);rw=setTimeout(render,150);});
	render();
})(document.currentScript.previousElementSibling);
</script>
		<?php
		return (string) ob_get_clean();
	}
);
