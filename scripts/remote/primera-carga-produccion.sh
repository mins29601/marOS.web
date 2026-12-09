# Se ejecuta EN EL SERVIDOR de IONOS a través de .github/workflows/primera-carga-produccion.yml.
# Primera carga de PRODUCCIÓN a partir de PRUEBAS, en el mismo webspace: núcleo y plugins de
# WordPress, base de datos y fotos. Después cambia las URLs al dominio de producción.
# Argumentos: STAGING_WP PROD_WP STAGING_URL PROD_URL FORZAR(0|1)
# No toca pruebas (solo lee). Sin FORZAR=1 se niega si producción ya tiene WordPress instalado,
# para no pisar nunca una producción con contenido propio (plan de la spec 001: «nunca se copia
# la base de pruebas sobre producción»). Antes, el workflow antepone MIS_PHP y php-bin.sh.
set -euo pipefail
STG="$HOME/$1"; PRD="$HOME/$2"; STG_URL="$3"; PRD_URL="$4"; FORZAR="$5"
wps() { "$PHPBIN" "$WPCLI" --path="$STG" "$@"; }
wpp() { "$PHPBIN" "$WPCLI" --path="$PRD" "$@"; }

test -f "$STG/wp-config.php" || { echo "✗ No hay pruebas en $STG"; exit 1; }
test -f "$PRD/wp-config.php" || { echo "✗ Falta $PRD/wp-config.php (runbook produccion-ionos, paso 3)"; exit 1; }
[[ "$(realpath "$STG")" != "$(realpath "$PRD")" ]] || { echo "✗ Pruebas y producción son la misma carpeta"; exit 1; }
grep -q "'WP_ENVIRONMENT_TYPE', 'production'" "$PRD/wp-config.php" \
	|| { echo "✗ El wp-config.php de producción debe definir WP_ENVIRONMENT_TYPE 'production'"; exit 1; }

# Las dos bases deben ser distintas (si no, la importación borraría pruebas).
dbname() { grep -E "define\(\s*'DB_NAME'" "$1/wp-config.php" | sed -E "s/.*'DB_NAME'\s*,\s*'([^']*)'.*/\1/"; }
dbhost() { grep -E "define\(\s*'DB_HOST'" "$1/wp-config.php" | sed -E "s/.*'DB_HOST'\s*,\s*'([^']*)'.*/\1/"; }
if [[ "$(dbname "$STG")@$(dbhost "$STG")" == "$(dbname "$PRD")@$(dbhost "$PRD")" ]]; then
	echo "✗ Producción usa la misma base de datos que pruebas: crea una nueva en IONOS"; exit 1
fi

if [[ -f "$PRD/wp-includes/version.php" ]] && wpp core is-installed 2>/dev/null; then
	if [[ "$FORZAR" != "1" ]]; then
		echo "✗ Producción ya tiene WordPress instalado. Para sustituirlo por pruebas, relanza con «forzar»."
		exit 1
	fi
	mkdir -p "$HOME/mis/production/backups"
	f="$HOME/mis/production/backups/antes-de-primera-carga-$(date +%Y%m%d-%H%M%S).sql.gz"
	wpp db export - --single-transaction --quiet | gzip -6 > "$f"
	echo "→ Copia de la base de producción anterior en ${f#$HOME/}"
fi

echo "→ Ficheros de WordPress (sin wp-config.php ni .htaccess)"
mkdir -p "$PRD"
rsync -a --delete \
	--exclude=/wp-config.php --exclude=/.htaccess --exclude=/.user.ini \
	--exclude=/wp-content/cache/ --exclude=/wp-content/upgrade/ \
	"$STG/" "$PRD/"

echo "→ Base de datos"
pfx_s="$(wps db prefix)"; pfx_p="$(wpp db prefix)"
[[ "$pfx_s" == "$pfx_p" ]] || { echo "✗ Prefijos distintos (pruebas $pfx_s, producción $pfx_p): usa \$table_prefix = '$pfx_s'"; exit 1; }
tmp="$(mktemp)"; trap 'rm -f "$tmp"' EXIT
wps db export "$tmp" --single-transaction --quiet
wpp db reset --yes --quiet
wpp db import "$tmp" --quiet

echo "→ URLs: $STG_URL → $PRD_URL"
wpp search-replace "$STG_URL" "$PRD_URL" --all-tables-with-prefix --skip-columns=guid --precise --quiet
stg_host="${STG_URL#https://}"; prd_host="${PRD_URL#https://}"
wpp search-replace "//$stg_host" "//$prd_host" --all-tables-with-prefix --skip-columns=guid --precise --quiet
wpp option update home "$PRD_URL" --quiet
wpp option update siteurl "$PRD_URL" --quiet
t="$(wpp option get blogname)"; [[ "$t" == *" (pruebas)" ]] && wpp option update blogname "${t% (pruebas)}" --quiet

# Lo que es solo de pruebas no pasa a producción.
wpp transient delete --all --quiet || true
wpp cache flush --quiet || true
wpp rewrite flush --quiet || true
echo "✓ Producción cargada desde pruebas en $PRD_URL"
