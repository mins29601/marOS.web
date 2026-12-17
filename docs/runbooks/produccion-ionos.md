# Producción en IONOS, paso a paso

Cómo se monta **producción** de la web nueva antes del lanzamiento: la misma receta que
[pruebas](pruebas-ionos.md), en `web.marbellainstyle.com`, cerrada con Cloudflare Access y sin indexar hasta el día en
que pase a `www.marbellainstyle.com` (spec 001, US2, y decisiones T55 y T58).

Leyenda: **[Tú]** lo haces en un panel · **[Claude]** ya está en el repo o lo hago yo ·
**[Juntos]** lo hacemos con tu Mac conectado.

## Cómo queda

| | Pruebas | Producción (antes del lanzamiento) |
|---|---|---|
| URL | `staging.privatevillacollection.com` | `web.marbellainstyle.com` |
| Quién entra | emails `@marbellainstyle.com` (Access) | igual (Access) |
| Buscadores | `noindex` (siempre) | `noindex` hasta el lanzamiento (`MIS_PRELANZAMIENTO` en `wp-config.php`) |
| Correo de WordPress | bloqueado | **sale** (formularios al equipo, confirmaciones) |
| marOS | marOS pruebas | **marOS producción**, con su propia clave |
| Despliegue | solo, al fusionar en `main` | a mano («Deploy producción»), **con tu aprobación**, solo de commits que ya pasaron por pruebas, y con copia de la base antes |
| Base de datos | propia | propia; nunca se copia pruebas sobre producción |

## 1. Hosting en IONOS · [Tú], 20 min

1. **Carpeta**: Hosting → Webspace → crear `marbellainstyle/production`.
2. **Subdominio**: `marbellainstyle.com` → Subdominios → `web` → «Usar con hosting» → carpeta
   `marbellainstyle/production`. IONOS puede ofrecer crear el registro DNS: no hace falta, los DNS ya
   están en Cloudflare (paso 2).
3. **PHP**: para `production`, la **8.4** (la misma que pruebas).
4. **Base de datos**: Bases de datos → crear MySQL 8 «MIS producción». Host, nombre, usuario y
   contraseña solo en tu gestor de contraseñas.
5. **Certificado**: Dominios & SSL → SSL → certificado para `web.marbellainstyle.com`. Si pide un registro de validación,
   se añade en Cloudflare con la nube gris.

## 2. DNS en Cloudflare · [Tú], 5 min

`marbellainstyle.com` → DNS → registro `A` `web` → `217.160.0.178` (la IP de IONOS de pruebas) →
**Proxied** (nube naranja). No toques los demás registros: la web actual y el correo siguen en «solo DNS».
No cambies tampoco el modo SSL de la zona por esta web: si no está en **Full (strict)**, avísame y lo
ponemos solo para `web.` con una regla de configuración, para no afectar a la web actual.

## 3. Clave SSH para el despliegue · [Juntos], 10 min

Una clave propia de producción, distinta de la de pruebas:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/mis_deploy_production -N "" -C "github-deploy-production"
ssh-copy-id -i ~/.ssh/mis_deploy_production.pub u88262191@home668976456.1and1-data.host
ssh-keyscan home668976456.1and1-data.host > ~/.ssh/mis_production_known_hosts
```

## 4. Cloudflare Access y cabecera secreta · [Tú], 10 min

1. Zero Trust → Access → Applications → **Add → Self-hosted** «MIS producción», dominio
   `web.marbellainstyle.com`, sesión de 7 días, con
   las mismas políticas que pruebas: **Equipo** (emails que acaban en `@marbellainstyle.com`, Google o
   código) y **GitHub** (el token de servicio «github-smoke», que sirve para los dos).
2. Genera un secreto **nuevo** de 32 letras y números
   (`LC_ALL=C tr -dc A-Za-z0-9 </dev/urandom | head -c 32 | pbcopy`). En la zona **marbellainstyle.com**
   → Rules → Transform Rules → Modify Request Header → regla «MIS origen producción»: si *Hostname* es
   `web.marbellainstyle.com` → **Set static** `X-MIS-Origin` = ese secreto. El día del lanzamiento se añade `www` a la regla. El mismo secreto va en GitHub (paso 6, `ORIGIN_SECRET`).
3. Más adelante, al conectar el MCP de producción y los avisos de marOS: política **Bypass** solo para
   `/wp-json/mcp/*` y `/wp-json/maros/v1/webhook` (D10).

## 5. marOS producción y `wp-config.php` · [Tú], 15 min

1. En **marOS producción**: Configuración → Agentes → nuevo agente «Web producción», responsable tú,
   alcances **«Leer el catálogo publicable (web)»** y **«Enviar solicitudes de reserva (web)»**. Copia la
   clave: solo se ve una vez y no se pega en el chat ni en GitHub.
2. Comprueba en marOS producción que las casas que quieres en la web tienen **«Publicable en la web»**.
3. Copia [`config/wp-config.production.example.php`](../../config/wp-config.production.example.php),
   rellena lo que va entre `<>` (base del paso 1.4, las 8 claves de
   https://api.wordpress.org/secret-key/1.1/salt/ y la clave de marOS) y súbelo como
   `marbellainstyle/production/wp-config.php` con el Webspace Explorer o por SFTP.

## 6. Entorno «production» en GitHub · [Tú], 10 min

GitHub → `mins29601/marOS.web` → Settings → Environments → **New environment** → `production`.

- **Required reviewers**: tú. Así nada llega a producción sin que lo apruebes.
- **Deployment branches and tags**: «Selected branches» → `main`.

**Variables**: las mismas que `staging` con estos cambios:

| Nombre | Valor |
|---|---|
| `WP_PATH` | `marbellainstyle/production` |
| `MIS_PATH` | `mis/production` |
| `SITE_URL` | `https://web.marbellainstyle.com` |
| `PRELANZAMIENTO` | `1` (el día del lanzamiento, `0`) |
| `SSH_HOST`, `SSH_USER`, `SSH_PORT`, `MIS_PHP`, `DEPLOY_MODE`, `WP_ADMIN_USER`, `WP_ADMIN_EMAIL` | como en `staging` |

**Secretos**: `SSH_PRIVATE_KEY` (`~/.ssh/mis_deploy_production`), `SSH_KNOWN_HOSTS`
(`~/.ssh/mis_production_known_hosts`), `WP_ADMIN_PASSWORD` (una contraseña nueva, no la de pruebas),
`CF_ACCESS_CLIENT_ID` / `CF_ACCESS_CLIENT_SECRET` (el token «github-smoke») y `ORIGIN_SECRET` (el del
paso 4.2).

## 7. Arrancar · [Claude] con tu aprobación, 15 min

1. Actions → **Arrancar producción** → Run workflow (contenido marcado) → apruebas en GitHub. Instala
   WordPress, Ollie y los plugins, despliega el código, configura Polylang y carga páginas, menús, zonas,
   el Journal de la web actual, servicios y experiencias, y las propiedades publicables de marOS
   producción.
2. Actions → **marOS en la web** → entorno `production`: `opiniones` (las de la web actual), `seo` e
   `idiomas`. Cuidado: `zonas` y `entradas` con «forzar» reescriben lo editado a mano.
3. **Cron real** de producción, cada 5 minutos (IONOS → Cron jobs o `crontab -e`):
   `/usr/bin/php8.4-cli /kunden/homepages/29/d668976456/htdocs/bin/wp-cli.phar --path=/kunden/homepages/29/d668976456/htdocs/marbellainstyle/production cron event run --due-now --quiet`
4. Abre `https://web.marbellainstyle.com`: Access te pide entrar y en el escritorio de WordPress
   sale el aviso amarillo «Producción antes del lanzamiento».

## Lo que no pasa de pruebas a producción

Git solo lleva código y los scripts de `scripts/setup/`. Lo que se hizo **a mano** en pruebas no llega
solo y hay que repetirlo o migrarlo en producción:

- **Lugares** que Rebecca cargó por el MCP y lo editado en Yoast, en el editor o en Ajustes (datos de
  contacto, persona de contacto, Complianz, FluentSMTP, Turnstile, Site Reviews).
- **Fotos** subidas a mano a la biblioteca de medios.
- Los formularios de Contact Form 7 los crea `contenido-inicial.php`, pero su destinatario y el SMTP se
  revisan en producción.

Antes del lanzamiento se hace una lista con lo que haya de esto (plan de la spec 002, M5).

## Desplegar y volver atrás

- **Desplegar**: Actions → **Deploy producción** → `ref` = `main` (o un commit) → apruebas. Comprueba
  antes que ese commit se desplegó bien en pruebas; si no, se para. Hace una copia de la base en
  `~/mis/production/backups/` (se guardan las 10 últimas) y al final la comprobación (smoke).
- **Volver atrás**: el mismo workflow con `ref` = el commit anterior. Si hiciera falta la base,
  `wp db import` de la copia, por SSH y juntos.

## Siguiente: APO, WAF y MCP (spec 001, pasos 5 y 7)

Con producción en marcha: APO (5 USD/mes) y el plugin de Cloudflare, reglas de caché y WAF, y el MCP
Adapter con su usuario `claude-mcp` en producción. Se preparan en otro PR.

## Lanzamiento (spec 001, pasos 0 y 1; spec 002, M7)

El DNS ya está en Cloudflare. El día del lanzamiento: `www.` se asigna a la carpeta
`marbellainstyle/production` y pasa a la nube naranja, `web.marbellainstyle.com` redirige a `www.` con la misma ruta, `WP_HOME` y `WP_SITEURL` pasan a
`https://www.marbellainstyle.com`, `MIS_PRELANZAMIENTO` a `false` y la variable `PRELANZAMIENTO` a
`0`, se cambian las URLs de la base (`wp search-replace`), en marOS producción `WEB_URL` pasa a `https://www.marbellainstyle.com` (enlaces de confirmación de las solicitudes de reserva; hasta entonces vacío, porque `web.` está cerrada con Access), se quita Access y se activan las
redirecciones. Tendrá su propia guía.
