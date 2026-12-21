/* Mapa de la zona aproximada de la casa (ficha, «Close to the Villa»). La casa es solo un círculo,
   nunca la dirección: sus coordenadas ya llegan redondeadas de marOS. Los sitios de la lista que
   traen coordenadas (data-lat/data-lng en cada <li>, sitios públicos de OpenStreetMap) se marcan con
   su icono; pasar el ratón o tocar uno en la lista lo resalta en el mapa, y al revés. El encuadre
   recoge la casa y los sitios cercanos; los lejanos (el aeropuerto) quedan fuera hasta alejar el
   mapa, para que la zona de la casa no se vea diminuta. Los chips de tipo filtran lista y mapa.
   Se carga al acercarse a la vista.

   Estilos (data-estilo, constante MIS_MAPA_ESTILO; para comparar en pruebas, ?mapa=<estilo>):
   - sobrio: OpenStreetMap con los colores apagados (CSS, .mis-cerca-mapa--sobrio), acorde a la
     marca. Mismo proveedor de siempre, sin alta ni clave.
   - positron / voyager: mapas base de CARTO (claro y gris / suave en color). Revisar sus
     condiciones de uso comercial antes de dejarlos en producción.
   - osm: OpenStreetMap tal cual. */
(function () {
	var OSM = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
	var CARTO = OSM + ' &copy; <a href="https://carto.com/attributions" target="_blank" rel="noopener">CARTO</a>';
	var STYLES = {
		osm: { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', attribution: OSM },
		sobrio: { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', attribution: OSM },
		positron: { url: 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', attribution: CARTO, subdomains: 'abcd' },
		voyager: { url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', attribution: CARTO, subdomains: 'abcd' }
	};
	var RADIUS = 900; // metros del círculo de la casa
	var NEAR_KM = 15; // sitios que entran en el encuadre inicial
	function styleOf(el) {
		var asked = (location.search.match(/[?&]mapa=([a-z]+)/) || [])[1];
		return STYLES[asked] ? asked : (STYLES[el.dataset.estilo] ? el.dataset.estilo : 'sobrio');
	}
	function points(el) {
		var box = el.closest('.mis-cerca');
		if (!box) return [];
		return [].slice.call(box.querySelectorAll('.mis-zona-cerca__item[data-lat][data-lng]')).map(function (li) {
			var icon = li.querySelector('.mis-zona-cerca__icon svg');
			return {
				li: li,
				lat: parseFloat(li.dataset.lat),
				lng: parseFloat(li.dataset.lng),
				name: (li.querySelector('.mis-zona-cerca__name') || li).textContent.trim(),
				val: (li.querySelector('.mis-zona-cerca__val strong') || {}).textContent || '',
				icon: icon ? icon.outerHTML : '',
				tipo: li.dataset.tipo || ''
			};
		}).filter(function (p) { return isFinite(p.lat) && isFinite(p.lng); });
	}
	function init(el) {
		var lat = parseFloat(el.dataset.lat), lng = parseFloat(el.dataset.lng);
		if (!window.L || !isFinite(lat) || !isFinite(lng)) return;
		var name = styleOf(el), style = STYLES[name];
		el.classList.add('mis-cerca-mapa--' + name);
		// En el móvil el mapa no se arrastra con un dedo: así no atrapa el desplazamiento de la página.
		var map = L.map(el, { scrollWheelZoom: false, dragging: !L.Browser.mobile, tap: false, zoomControl: true, attributionControl: true }).setView([lat, lng], 13);
		map.attributionControl.setPrefix('<a href="https://leafletjs.com" target="_blank" rel="noopener">Leaflet</a>');
		L.tileLayer(style.url, {
			maxZoom: 16,
			minZoom: 8,
			subdomains: style.subdomains || 'abc',
			attribution: style.attribution
		}).addTo(map);
		var css = getComputedStyle(el), color = css.getPropertyValue('--mis-mapa-color').trim() || '#A67C36';
		var house = L.latLng(lat, lng);
		var circle = L.circle(house, { radius: RADIUS, color: color, weight: 1.5, fillColor: color, fillOpacity: 0.22, interactive: false }).addTo(map);
		var bounds = L.latLngBounds([house]);
		bounds.extend(circle.getBounds());
		var all = points(el);
		all.forEach(function (p) {
			var marker = L.marker([p.lat, p.lng], {
				icon: L.divIcon({ className: 'mis-cerca-pin', html: '<span class="mis-cerca-pin__dot">' + p.icon + '</span>', iconSize: [30, 30], iconAnchor: [15, 15] }),
				title: p.name,
				alt: p.name,
				keyboard: false
			}).addTo(map);
			p.marker = marker;
			marker.bindTooltip('<strong>' + p.name.replace(/</g, '&lt;') + '</strong>' + (p.val ? ' · ' + p.val.replace(/</g, '&lt;') : ''), { direction: 'top', offset: [0, -16], className: 'mis-cerca-tip' });
			function on() { p.li.classList.add('is-active'); var n = marker.getElement(); if (n) n.classList.add('is-active'); marker.setZIndexOffset(1000); marker.openTooltip(); }
			function off() { p.li.classList.remove('is-active'); var n = marker.getElement(); if (n) n.classList.remove('is-active'); marker.setZIndexOffset(0); marker.closeTooltip(); }
			marker.on('mouseover', on).on('mouseout', off);
			p.li.addEventListener('mouseenter', on);
			p.li.addEventListener('mouseleave', off);
			// Tocar en el móvil: resalta el sitio y lo trae a la vista si estaba fuera.
			p.li.addEventListener('click', function () {
				if (!map.getBounds().contains(marker.getLatLng())) map.fitBounds(L.latLngBounds([house, marker.getLatLng()]).extend(circle.getBounds()), { padding: [40, 40] });
				on();
			});
			if (house.distanceTo([p.lat, p.lng]) <= NEAR_KM * 1000) bounds.extend([p.lat, p.lng]);
		});
		var home = bounds;
		map.fitBounds(home, { padding: [40, 40], maxZoom: 14 });
		// Chips de tipo (encima de la lista y el mapa): filtran los dos y encuadran lo que queda.
		var section = el.closest('.mis-ficha-seccion'), chips = section ? [].slice.call(section.querySelectorAll('.mis-cerca-chip')) : [];
		chips.forEach(function (chip) {
			chip.addEventListener('click', function () {
				var tipo = chip.dataset.tipo || '';
				chips.forEach(function (c) { c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
				[].slice.call(section.querySelectorAll('.mis-zona-cerca__item')).forEach(function (li) { li.hidden = !!tipo && li.dataset.tipo !== tipo; });
				map.invalidateSize(); // en escritorio el mapa mide lo que la lista: cambia al filtrar.
				if (!tipo) { all.forEach(function (p) { p.marker.addTo(map); }); bounds = home; map.fitBounds(home, { padding: [40, 40], maxZoom: 14 }); return; }
				var b = L.latLngBounds([house]);
				b.extend(circle.getBounds());
				all.forEach(function (p) { if (p.tipo === tipo) { p.marker.addTo(map); b.extend(p.marker.getLatLng()); } else p.marker.remove(); });
				bounds = b;
				map.fitBounds(b, { padding: [40, 40], maxZoom: 14 });
			});
		});
		el.classList.add('is-ready');
	}
	function start() {
		var maps = [].slice.call(document.querySelectorAll('.mis-cerca-mapa[data-lat]'));
		if (!maps.length) return;
		if (!('IntersectionObserver' in window)) { maps.forEach(init); return; }
		var o = new IntersectionObserver(function (es) {
			es.forEach(function (e) { if (e.isIntersecting) { o.unobserve(e.target); init(e.target); } });
		}, { rootMargin: '300px 0px' });
		maps.forEach(function (m) { o.observe(m); });
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
