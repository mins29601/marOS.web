#!/usr/bin/env bash
# Despliega el código propio (tema hijo, plugins propios, mu-plugins, mock y scripts) en un
# entorno de IONOS por SSH. Lo ejecuta GitHub Actions; también sirve a mano.
# Spec 001, US5 y plan («Despliegue atómico»).
#
# Variables (GitHub Environment del entorno):
#   SSH_HOST, SSH_USER          acceso SSH de IONOS (clave en ~/.ssh, la pone el workflow)
#   SSH_PORT                    opcional, 22 por defecto
#   WP_PATH                     carpeta de WordPress relativa al home, p. ej. «staging»
#   MIS_PATH                    carpeta de versiones relativa al home, p. ej. «mis/staging»
#   DEPLOY_MODE                 «symlink» (por defecto) o «copy» si IONOS no admite enlaces
#   ORIGIN_SECRET               secreto que Cloudflare añade como cabecera X-MIS-Origin; sin él
#                               el .htaccess no comprueba el origen (IONOS tiene proxy: no sirven IPs)
#   HTACCESS                    plantilla, p. ej. config/htaccess/staging.htaccess
#   GITHUB_SHA                  commit que se despliega
#   MIS_PHP                     opcional: binario de PHP 8 en el servidor (si no, se busca)
#   BACKUP_DB                   «1» = copia de la base antes de activar (producción); se guardan
#                               las 10 últimas en ~/<MIS_PATH>/backups, fuera de la web
set -euo pipefail

: "${SSH_HOST:?}" "${SSH_USER:?}" "${WP_PATH:?}" "${MIS_PATH:?}" "${HTACCESS:?}"
SSH_PORT="${SSH_PORT:-22}"
DEPLOY_MODE="${DEPLOY_MODE:-symlink}"
SHA="${GITHUB_SHA:-$(git rev-parse HEAD)}"
SHORT="${SHA:0:12}"
REMOTE="${SSH_USER}@${SSH_HOST}"
SSH=(ssh -p "$SSH_PORT" -o BatchMode=yes "$REMOTE")

BUILD="$(mktemp -d)"
trap 'rm -rf "$BUILD"' EXIT

echo "→ Preparando la versión $SHORT"
mkdir -p "$BUILD/wp-content/themes" "$BUILD/wp-content/plugins"
cp -R wp-content/themes/marbellainstyle "$BUILD/wp-content/themes/"
for p in wp-content/plugins/*/; do cp -R "$p" "$BUILD/wp-content/plugins/"; done
cp -R wp-content/mu-plugins "$BUILD/wp-content/"
cp -R mock scripts "$BUILD/"
echo "$SHA" > "$BUILD/REVISION"

# Bloque de .htaccess con las IPs de Cloudflare del momento.
{
	echo "# BEGIN MIS"
	while IFS= read -r line; do
		if [[ "$line" == "#MIS_CLOUDFLARE_ONLY" ]]; then
			if [[ -n "${ORIGIN_SECRET:-}" ]]; then
				echo "<IfModule mod_rewrite.c>"
				echo "	RewriteEngine On"
				echo "	RewriteCond %{HTTP:X-MIS-Origin} !^${ORIGIN_SECRET}\$"
				echo "	RewriteRule ^ - [F,L]"
				echo "</IfModule>"
			fi
		else
			echo "$line"
		fi
	done < "$HTACCESS"
	echo "# END MIS"
} > "$BUILD/htaccess-mis"
if [[ -n "${ORIGIN_SECRET:-}" && ! "$ORIGIN_SECRET" =~ ^[A-Za-z0-9]{24,}$ ]]; then
	echo "✗ ORIGIN_SECRET debe tener solo letras y números (24 o más)." >&2
	exit 1
fi
[[ -n "${ORIGIN_SECRET:-}" ]] || echo "⚠ Sin ORIGIN_SECRET: el servidor no comprueba que la petición venga de Cloudflare."

echo "→ Subiendo a ~/$MIS_PATH/releases/$SHORT"
# tar por SSH: no depende de que el servidor tenga rsync.
tar -C "$BUILD" -czf - . | "${SSH[@]}" \
	"rm -rf ~/$MIS_PATH/releases/$SHORT && mkdir -p ~/$MIS_PATH/releases/$SHORT && tar -xzf - -C ~/$MIS_PATH/releases/$SHORT"

echo "→ Activando ($DEPLOY_MODE)"
{
	printf 'MIS_PHP=%q\n' "${MIS_PHP:-}"
	printf 'BACKUP_DB=%q\n' "${BACKUP_DB:-0}"
	cat "$(dirname "$0")/remote/php-bin.sh"
	cat <<'REMOTE_SCRIPT'
set -euo pipefail
WP="$HOME/$1"; MIS="$HOME/$2"; SHORT="$3"; MODE="$4"
REL="$MIS/releases/$SHORT"
test -f "$WP/wp-config.php" || { echo "✗ No hay WordPress en $WP (falta el arranque)"; exit 1; }

# Copia de la base antes de cambiar nada (producción; spec 001, plan «Bases de datos»).
if [[ "$BACKUP_DB" == "1" ]] && "$PHPBIN" "$WPCLI" --path="$WP" core is-installed 2>/dev/null; then
	mkdir -p "$MIS/backups"; chmod 700 "$MIS/backups"
	DUMP="$MIS/backups/$(date -u +%Y%m%d-%H%M%S)-antes-de-$SHORT.sql.gz"
	"$PHPBIN" "$WPCLI" --path="$WP" db export - | gzip > "$DUMP"
	[[ -s "$DUMP" ]] || { echo "✗ La copia de la base salió vacía; no se despliega"; exit 1; }
	echo "✓ Copia de la base: $DUMP"
	ls -1t "$MIS"/backups/*.sql.gz | tail -n +11 | xargs -r rm -f
fi

if [[ "$MODE" != "copy" ]]; then
	ln -sfn "$REL" "$MIS/current.new" && mv -Tf "$MIS/current.new" "$MIS/current"
	CUR="$MIS/current"
	link() { # sustituye una carpeta real (p. ej. de un despliegue en modo copia) por el enlace
		if [[ -e "$2" && ! -L "$2" ]]; then rm -rf "$2"; fi
		ln -sfn "$1" "$2"
	}
	link "$CUR/wp-content/themes/marbellainstyle" "$WP/wp-content/themes/marbellainstyle"
	for p in "$REL"/wp-content/plugins/*/; do
		n="$(basename "$p")"; link "$CUR/wp-content/plugins/$n" "$WP/wp-content/plugins/$n"
	done
	mkdir -p "$WP/wp-content/mu-plugins"
	for f in "$REL"/wp-content/mu-plugins/*.php; do
		n="$(basename "$f")"; link "$CUR/wp-content/mu-plugins/$n" "$WP/wp-content/mu-plugins/$n"
	done
else
	swap() { # copia al lado y cambia de nombre: el hueco es de milisegundos
		rm -rf "$2.new" "$2.old"; cp -a "$1" "$2.new"
		[[ -e "$2" ]] && mv "$2" "$2.old"; mv "$2.new" "$2"; rm -rf "$2.old"
	}
	swap "$REL/wp-content/themes/marbellainstyle" "$WP/wp-content/themes/marbellainstyle"
	for p in "$REL"/wp-content/plugins/*/; do
		n="$(basename "$p")"; swap "${p%/}" "$WP/wp-content/plugins/$n"
	done
	mkdir -p "$WP/wp-content/mu-plugins"
	for f in "$REL"/wp-content/mu-plugins/*.php; do
		n="$(basename "$f")"; rm -f "$WP/wp-content/mu-plugins/$n"; cp "$f" "$WP/wp-content/mu-plugins/$n"
	done
	ln -sfn "$REL" "$MIS/current" 2>/dev/null || true
fi

# .htaccess: sustituye solo el bloque MIS y deja el de WordPress intacto.
touch "$WP/.htaccess"
awk '/^# BEGIN MIS$/{skip=1} !skip{print} /^# END MIS$/{skip=0}' "$WP/.htaccess" > "$WP/.htaccess.rest"
cat "$REL/htaccess-mis" "$WP/.htaccess.rest" > "$WP/.htaccess.new"
mv -f "$WP/.htaccess.new" "$WP/.htaccess"; rm -f "$WP/.htaccess.rest"
# WP-CLI no puede escribir las reglas de WordPress en IONOS («requires special configuration»):
# si faltan, se añaden las estándar para que funcionen los enlaces permanentes.
if ! grep -q "^# BEGIN WordPress" "$WP/.htaccess"; then
	cat >> "$WP/.htaccess" <<'WPRULES'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
WPRULES
fi

# La carpeta de versiones nunca se sirve por web (en IONOS el home es la raíz del webspace).
printf 'Require all denied\n' > "$(dirname "$MIS")/.htaccess"
mkdir -p "$(dirname "$MIS")/logs"   # WP_DEBUG_LOG de wp-config

# Tareas tras desplegar.
if "$PHPBIN" "$WPCLI" --path="$WP" core is-installed 2>/dev/null; then
	"$PHPBIN" "$WPCLI" --path="$WP" cache flush || true
	"$PHPBIN" "$WPCLI" --path="$WP" rewrite flush || true
fi

# Se guardan las 5 últimas versiones.
ls -1dt "$MIS"/releases/*/ | tail -n +6 | xargs -r rm -rf
echo "✓ Versión $SHORT activa en $WP"
REMOTE_SCRIPT
} | "${SSH[@]}" "bash -s -- $(printf '%q ' "$WP_PATH" "$MIS_PATH" "$SHORT" "$DEPLOY_MODE")"
