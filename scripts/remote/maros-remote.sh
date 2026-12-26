# Se ejecuta EN EL SERVIDOR de IONOS a través de .github/workflows/maros-staging.yml (no a mano).
# Argumentos: WP_PATH acción (status|sync|seo|zonas|opiniones|entradas|entradas-nuevas|portadas|servicios|slugs|idiomas|publicar) [id de marOS] [MIS_PATH]. Antes, el workflow antepone MIS_PHP y php-bin.sh.
set -euo pipefail
WP="$HOME/$1"; ACCION="$2"; ID="${3:-}"; MIS="$HOME/${4:-}"
wp() { "$PHPBIN" "$WPCLI" --path="$WP" "$@"; }

wp maros status || [[ "$ACCION" == "seo" || "$ACCION" == "zonas" || "$ACCION" == "opiniones" || "$ACCION" == "entradas" || "$ACCION" == "entradas-nuevas" || "$ACCION" == "portadas" || "$ACCION" == "servicios" || "$ACCION" == "slugs" || "$ACCION" == "legales" ]]  # estas acciones no necesitan marOS

if [[ "$ACCION" == "legales" ]]; then
	# Textos legales de la web actual (spec 002 FR-008). Con id «forzar» pisa lo editado a mano.
	f="$MIS/current/scripts/setup/legales-web-actual.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	echo "→ Textos legales de la web actual"
	if [[ "$ID" == "forzar" ]]; then wp eval-file "$f" forzar; else wp eval-file "$f"; fi
fi

if [[ "$ACCION" == "zonas" ]]; then
	# Reescribe las 13 guías con el texto del código desplegado: pisa lo editado a mano en WordPress.
	f="$MIS/current/scripts/setup/zonas.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	echo "→ Guías de zona (zonas.php forzar)"
	wp eval-file "$f" forzar
fi

if [[ "$ACCION" == "opiniones" ]]; then
	# Opiniones de las fichas de la web actual. Idempotente: no duplica las que ya estén.
	f="$MIS/current/scripts/setup/opiniones-web-actual.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	echo "→ Opiniones de la web actual"
	wp eval-file "$f"
fi

if [[ "$ACCION" == "entradas" ]]; then
	# Entradas del Journal que se conservan de la web actual. Idempotente: no toca las que ya estén.
	f="$MIS/current/scripts/setup/entradas-web-actual.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	# Con id «forzar» reescribe las 21 (pisa lo editado a mano en WordPress).
	[[ "$ID" == "forzar" ]] && echo "→ Entradas del Journal de la web actual (forzar: reescribe las importadas)" || echo "→ Entradas del Journal de la web actual"
	if [[ "$ID" == "forzar" ]]; then wp eval-file "$f" forzar; else wp eval-file "$f"; fi
	# Plan de redirecciones (Julio, 30-11-2026): /journal/<slug>/ y /es/blog/<slug>/ (mis-contenido/includes/journal.php).
	wp rewrite structure '/journal/%postname%/'
	wp rewrite flush  # el .htaccess lo escribe deploy.sh
fi

if [[ "$ACCION" == "entradas-nuevas" ]]; then
	# Entradas nuevas de marOS.content, como borrador. No toca las que ya estén ni publica nada.
	f="$MIS/current/scripts/setup/entradas-nuevas.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	echo "→ Entradas nuevas del Journal, en borrador (entradas-nuevas.php)"
	wp eval-file "$f"
fi

if [[ "$ACCION" == "portadas" ]]; then
	# Postales de las entradas de la web actual. Solo cambia las portadas importadas; con id «simular» no cambia nada.
	f="$MIS/current/scripts/setup/portadas-postal.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	echo "→ Portadas postal del Journal (portadas-postal.php)"
	if [[ "$ID" == "simular" ]]; then wp eval-file "$f" simular; else wp eval-file "$f"; fi
fi

if [[ "$ACCION" == "servicios" ]]; then
	# Servicios y experiencias con los textos de marOS.content. No pisa lo editado en WordPress.
	f="$MIS/current/scripts/setup/servicios.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	echo "→ Servicios y experiencias (servicios.php)"
	wp eval-file "$f"
	wp rewrite flush  # el .htaccess lo escribe deploy.sh
fi

if [[ "$ACCION" == "slugs" ]]; then
	# Traducciones con «-2» en el slug pasan a «-es» (las URLs viejas redirigen con 301).
	f="$MIS/current/scripts/setup/slugs-idioma.php"
	[[ -n "${4:-}" && -f "$f" ]] || { echo "✗ No encuentro $f (¿MIS_PATH?)"; exit 1; }
	echo "→ Slugs por idioma (slugs-idioma.php)"
	wp eval-file "$f"
fi

if [[ "$ACCION" == "idiomas" ]]; then
	# Cada propiedad en inglés y español, vinculadas en Polylang; repara (vincula o crea) las que no.
	echo "→ Propiedades en todos los idiomas (wp maros idiomas --fix)"
	wp maros idiomas --fix
fi

if [[ "$ACCION" == "publicar" ]]; then
	# Solo pruebas: publica en en y es las propiedades publicables en marOS (las demás siguen en borrador).
	echo "→ Publicar las propiedades publicables (wp maros publicar)"
	wp maros publicar
fi

if [[ "$ACCION" == "seo" ]]; then
	echo "→ Yoast SEO en todas las fichas (respeta lo editado a mano)"
	wp maros seo
fi

if [[ "$ACCION" == "sync" ]]; then
	[[ "$ID" =~ ^[a-z0-9-]{1,80}$ ]] || { echo "✗ Id no válido"; exit 1; }
	echo "→ JSON que devuelve marOS: ficha (las fotos se resumen en su número)"
	MAROS_ID="$ID" wp eval '$d = Maros_Client::get_property( getenv( "MAROS_ID" ) ); if ( is_wp_error( $d ) ) { echo "✗ ", $d->get_error_message(), "\n"; return; } if ( isset( $d["photos"] ) && is_array( $d["photos"] ) ) { $d["photos"] = count( $d["photos"] ) . " fotos" . ( $d["photos"] ? ", la primera: " . ( $d["photos"][0]["url"] ?? "" ) : "" ); } echo wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), "\n";' || true
	echo
	echo "→ JSON que devuelve marOS: calendario (resumen y los dos primeros días)"
	MAROS_ID="$ID" wp eval '$c = Maros_Client::get_calendar( getenv( "MAROS_ID" ) ); if ( is_wp_error( $c ) ) { echo "✗ ", $c->get_error_message(), "\n"; return; } $days = is_array( $c["days"] ?? null ) ? $c["days"] : array(); $c["days"] = array_slice( $days, 0, 2 ); $c["_dias"] = count( $days ); $c["_libres"] = count( array_filter( $days, static fn( $x ) => ! empty( $x["available"] ) ) ); echo wp_json_encode( $c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), "\n";' || true
	echo
	echo "→ Importación"
	wp maros sync --id="$ID" --force
	echo
	echo "→ Propiedades con maros_id=$ID"
	wp post list --post_type=mis_property --post_status=any --lang= --meta_key=maros_id --meta_value="$ID" \
		--fields=ID,post_title,post_status,post_name --format=table
	POST="$(wp post list --post_type=mis_property --post_status=any --lang= --meta_key=maros_id --meta_value="$ID" --field=ID | head -n1)"
	if [[ -n "$POST" ]]; then
		echo
		echo "→ Datos de marOS guardados (post $POST)"
		# Solo campos operativos: nada de huéspedes ni de dirección llega a WordPress (principio X de marOS).
		# Sin terminal, WP-CLI separa las columnas con tabuladores.
		wp post meta list "$POST" --format=table --fields=meta_key,meta_value \
			| grep -E '^maros_' | grep -vE '^maros_(gallery|room_types|fees|pools)\s' | sort || true
		echo
		echo "→ Piscinas (maros_pools) y tasas (maros_fees)"
		wp post meta get "$POST" maros_pools || true
		wp post meta get "$POST" maros_fees || true
		echo
		echo "→ Fotos en la galería: $(wp post meta get "$POST" maros_gallery | tr ',' '\n' | grep -c . || true)"
		echo
		echo "→ Últimos 15 avisos del plugin (el más reciente primero)"
		wp option get maros_log --format=json 2>/dev/null | "$PHPBIN" -r '$l=json_decode(stream_get_contents(STDIN),true)?:[];foreach(array_slice($l,0,15) as $e){echo "  ",gmdate("Y-m-d H:i",(int)($e["time"]??0))," [",$e["level"]??"","] ",$e["message"]??"","\n";}' || true
	fi
fi
