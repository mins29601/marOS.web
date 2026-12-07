/**
 * Gráficos interactivos del informe de propietarios (includes/estimador-informe.php).
 *
 * Lee los 12 meses de #mis-est-datos y cambia cada SVG del servidor por un gráfico de Chart.js:
 * cifra exacta al pasar el ratón o tocar un mes, y el gráfico de ingresos sigue al nivel elegido en el
 * selector del informe. Sin JavaScript o sin Chart.js se quedan los SVG.
 */
( function () {
	'use strict';

	var nodo = document.getElementById( 'mis-est-datos' );
	if ( ! nodo || ! window.Chart ) {
		return;
	}
	var d;
	try {
		d = JSON.parse( nodo.textContent );
	} catch ( e ) {
		return;
	}

	var C = window.Chart;
	var eur = new Intl.NumberFormat( d.locale, { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 } );
	var num = new Intl.NumberFormat( d.locale, { maximumFractionDigits: 0 } );
	var pct = function ( v ) {
		return num.format( v ) + ' %';
	};
	var corto = function ( v ) {
		return v >= 1000 ? num.format( v / 1000 ) + 'k' : num.format( v );
	};

	C.defaults.font.family = 'Poppins, Arial, sans-serif';
	C.defaults.font.size = 12;
	C.defaults.color = '#6E6E6E';

	var base = {
		responsive: true,
		maintainAspectRatio: false,
		animation: { duration: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 0 : 400 },
		interaction: { mode: 'index', intersect: false },
		plugins: {
			legend: {
				position: 'top',
				align: 'start',
				labels: { boxWidth: 12, boxHeight: 12, color: '#252728', padding: 14 }
			},
			tooltip: {
				backgroundColor: '#252728',
				titleColor: '#fff',
				bodyColor: '#fff',
				padding: 10,
				cornerRadius: 0,
				boxPadding: 4,
				callbacks: {
					title: function ( items ) {
						return d.monthsL[ items[ 0 ].dataIndex ];
					}
				}
			}
		},
		scales: {
			x: { grid: { display: false }, border: { color: '#DDDCDC' }, ticks: { autoSkip: true, maxRotation: 0 } },
			y: { beginAtZero: true, grid: { color: '#DDDCDC' }, border: { display: false } }
		}
	};

	var copia = function ( o ) {
		return JSON.parse( JSON.stringify( o ) );
	};

	// Nivel elegido en el selector del informe (Conservador, Habitual…): el gráfico de ingresos
	// enseña solo ese nivel y cambia con él.
	var radio = document.querySelector( 'input[name="mis-nivel"]:checked' );
	var nivel = radio ? radio.value : 'p50';

	function ingresos() {
		var o = copia( base );
		o.plugins.legend.display = false;
		o.plugins.tooltip.callbacks = {
			title: base.plugins.tooltip.callbacks.title,
			label: function ( c ) {
				return ' ' + c.dataset.label + ': ' + ( null === c.raw ? '—' : eur.format( c.raw ) );
			}
		};
		o.scales.y.ticks = { callback: corto };
		return {
			type: 'bar',
			data: {
				labels: d.months,
				datasets: [ {
					label: d.labels[ nivel ],
					data: d.revenue[ nivel ],
					backgroundColor: '#A67C36',
					hoverBackgroundColor: '#8A6529',
					barPercentage: 0.7,
					categoryPercentage: 0.9
				} ]
			},
			options: o
		};
	}

	function ocupacion() {
		var rango = d.occupancy.p25.map( function ( v, i ) {
			var w = d.occupancy.p75[ i ];
			return null === v || null === w ? null : [ v, w ];
		} );
		var o = copia( base );
		o.plugins.legend.labels.sort = function ( a, b ) {
			return a.datasetIndex - b.datasetIndex;
		};
		o.plugins.tooltip.callbacks = {
			title: base.plugins.tooltip.callbacks.title,
			label: function ( c ) {
				if ( Array.isArray( c.raw ) ) {
					return ' ' + c.dataset.label + ': ' + num.format( c.raw[ 0 ] ) + '–' + pct( c.raw[ 1 ] );
				}
				return ' ' + c.dataset.label + ': ' + ( null === c.raw ? '—' : pct( c.raw ) );
			}
		};
		o.plugins.tooltip.itemSort = function ( a, b ) {
			return a.datasetIndex - b.datasetIndex;
		};
		o.scales.y.max = 100;
		o.scales.y.ticks = { stepSize: 25, callback: pct };
		return {
			type: 'bar',
			data: {
				labels: d.months,
				datasets: [
					{
						label: d.labels.avg,
						data: d.occupancy.avg,
						backgroundColor: '#A67C36',
						grouped: false,
						order: 1,
						barPercentage: 0.7,
						categoryPercentage: 0.9
					},
					{
						label: d.labels.range,
						data: rango,
						backgroundColor: 'rgba(37, 39, 40, 0.85)',
						grouped: false,
						order: 0,
						barPercentage: 0.12,
						categoryPercentage: 0.9
					}
				]
			},
			options: o
		};
	}

	var fabricas = { revenue: ingresos, occupancy: ocupacion };

	document.querySelectorAll( '[data-mis-chart]' ).forEach( function ( caja ) {
		var crear = fabricas[ caja.getAttribute( 'data-mis-chart' ) ];
		if ( ! crear ) {
			return;
		}
		var svg = caja.querySelector( 'svg' );
		var titulo = 'revenue' === caja.getAttribute( 'data-mis-chart' ) && caja.previousElementSibling && caja.previousElementSibling.classList.contains( 'mis-est__lbl' ) ? caja.previousElementSibling : null;
		if ( titulo ) {
			titulo.textContent = d.labels.season + ' · ' + d.labels[ nivel ];
		}
		var lienzo = document.createElement( 'div' );
		lienzo.className = 'mis-est__canvas';
		var c = document.createElement( 'canvas' );
		c.setAttribute( 'role', 'img' );
		c.setAttribute( 'aria-label', svg ? svg.getAttribute( 'aria-label' ) || '' : '' );
		lienzo.appendChild( c );
		var grafico;
		try {
			grafico = new C( c, crear() );
		} catch ( e ) {
			return;
		}
		if ( 'revenue' === caja.getAttribute( 'data-mis-chart' ) ) {
			document.querySelectorAll( 'input[name="mis-nivel"]' ).forEach( function ( r ) {
				r.addEventListener( 'change', function () {
					if ( ! r.checked || ! d.revenue[ r.value ] ) {
						return;
					}
					nivel = r.value;
					grafico.data.datasets[ 0 ].label = d.labels[ nivel ];
					grafico.data.datasets[ 0 ].data = d.revenue[ nivel ];
					grafico.update();
					if ( titulo ) {
						titulo.textContent = d.labels.season + ' · ' + d.labels[ nivel ];
					}
				} );
			} );
		}
		caja.classList.add( 'mis-est__chart--js' );
		caja.appendChild( lienzo );
	} );
}() );
