# Producción en IONOS: www.privatevillacollection.com

La web nueva, abierta en el dominio temporal mientras marbellainstyle.com sigue con la web
actual (Julio, 08-12-2026: «que sea accesible ahora en privatevillacollection.com»). Se monta
igual que [pruebas](pruebas-ionos.md), en el mismo contrato de IONOS, con su propia carpeta y su
propia base de datos. La primera vez se **copia pruebas** (todo el contenido que ya está
preparado allí); después, cada despliegue a producción es a mano y con tu aprobación.

Leyenda: **[Tú]** lo haces en un panel · **[Claude]** ya está en el repo o lo hago yo.

## Cómo queda

| | Pruebas | Producción |
|---|---|---|
| URL | `staging.privatevillacollection.com` | `www.privatevillacollection.com` (el dominio sin `www` redirige) |
| Quién entra | equipo (Access) | equipo (Access) hasta el lanzamiento (Julio, 09-12-2026, T54) |
| Buscadores | noindex | noindex mientras el dominio sea temporal (`MIS_NOINDEX` en `wp-config.php`) |
| Correo de WordPress | bloqueado | **sale de verdad** (huéspedes, propietarios) |
| marOS | pruebas | **producción** |
| «Reservar» | solicitud de reserva | Lodgify hasta poner `MAROS_BOOKING_REQUESTS` en `true` |
| Carpeta IONOS | `~/marbellainstyle/staging` | `~/marbellainstyle/production` |
| Versiones | `~/mis/staging/releases` | `~/mis/production/releases` y copias de la base en `~/mis/production/backups` |
| Despliegue | solo, al fusionar en `main` | a mano: Actions → **Deploy producción** (con tu aprobación) |

## 0. Antes de nada: qué hay ahora en privatevillacollection.com · [Tú] o [Claude con tu Mac]

Abre `https://privatevillacollection.com` y `https://www.privatevillacollection.com`. Si sale
algo que quieras conservar (una página de IONOS, una web de pruebas antigua), dímelo antes del
paso 2: el paso 2 hace que esos dos nombres apunten a la web nueva. Si solo sale un error o una
página de aparcamiento de IONOS, no se pierde nada.

## 1. Hosting en IONOS · [Tú], 15 min

1. Hosting → **Webspace** → crear la carpeta `marbellainstyle/production`.
2. Dominios → `privatevillacollection.com` → asignar **`www`** y el dominio sin `www` a la
   carpeta `marbellainstyle/production` («Usar con hosting»). `staging` no se toca.
3. **PHP 8.4** para esa carpeta, como pruebas.
4. Bases de datos → crear una **nueva** MySQL 8 «MIS producción» (no la de pruebas). Apunta host,
   nombre, usuario y contraseña solo en tu gestor de contraseñas.
5. Dominios y SSL → certificado de IONOS para `www.privatevillacollection.com` y
   `privatevillacollection.com` (o el comodín, si ya lo tienes para `staging`).

## 2. Cloudflare · [Tú], 10 min

1. **DNS**: registros `A` para `@` y para `www` → `217.160.0.178` (la IP de IONOS de pruebas),
   **Proxied** (nube naranja). Si ya hay registros `A`/`CNAME` para `@` o `www`, se sustituyen
   (es lo que se revisa en el paso 0).
2. **Rules → Redirect Rules** → «Sin www»: si *Hostname* es `privatevillacollection.com` →
   redirección 301 a `https://www.privatevillacollection.com${http.request.uri.path}` conservando
   la query.
3. **Rules → Transform Rules → Modify Request Header** → editar la regla «MIS origen»: que se
   aplique también cuando *Hostname* es `www.privatevillacollection.com` (mismo secreto
   `X-MIS-Origin`). Sin esto, producción da 403.
4. **Access** (solo el equipo hasta el lanzamiento, T54): Zero Trust → Access → Applications →
   añadir `www.privatevillacollection.com` y `privatevillacollection.com` a la aplicación «MIS
   pruebas» (o una nueva «MIS producción» con las mismas dos políticas: Equipo y GitHub).
5. La segunda capa de noindex de Cloudflare (paso 5.6 de pruebas) **no** se pone en producción:
   el noindex de producción lo controla `MIS_NOINDEX` y se quita en el lanzamiento.

## 3. `wp-config.php` de producción · [Tú], 10 min

1. Copia [`config/wp-config.production.example.php`](../../config/wp-config.production.example.php).
2. Rellena la base del paso 1.4, unas **claves nuevas** (no las de pruebas), y marOS producción.
   Deja `$table_prefix = 'mis_'`: la primera carga copia la base de pruebas.
3. Súbelo como `marbellainstyle/production/wp-config.php` (Webspace Explorer o SFTP).

## 4. marOS producción · [Tú], 5 min

En marOS producción: Configuración → **Agentes** → «Web producción», alcance **«Leer el catálogo
publicable»** (y el de solicitudes de reserva cuando se activen), todas las propiedades. La
clave va solo al `wp-config.php` del paso 3. Marca **«Publicable en la web»** en cada casa que
deba verse.

## 5. Environment «production» en GitHub · [Tú], 10 min

GitHub → `mins29601/marOS.web` → Settings → Environments → **New environment** → `production`
→ **Required reviewers**: tú (así nada llega a producción sin tu clic).

**Variables**: las mismas que `staging` salvo estas:

| Nombre | Valor |
|---|---|
| `WP_PATH` | `marbellainstyle/production` |
| `MIS_PATH` | `mis/production` |
| `SITE_URL` | `https://www.privatevillacollection.com` |
| `ACCESS` | `1` (solo el equipo; `0` el día que se abra al público) |
| `EXPECT_NOINDEX` | `1` mientras el dominio sea temporal |

`SSH_HOST`, `SSH_USER`, `SSH_PORT`, `MIS_PHP` y `DEPLOY_MODE`: iguales que en `staging`.

**Secretos**: `SSH_PRIVATE_KEY`, `SSH_KNOWN_HOSTS` y `ORIGIN_SECRET` iguales que en `staging`
(es el mismo servidor y la misma regla de Cloudflare). `CF_ACCESS_CLIENT_ID` y
`CF_ACCESS_CLIENT_SECRET` también iguales (el token «github-smoke», si va en la misma aplicación
de Access o en su política GitHub).

## 6. Primera carga · [Claude] (o tú: un botón), 10 min

GitHub → Actions → **Primera carga de producción** → Run workflow (sin «forzar»). Copia
WordPress, plugins, base y fotos de pruebas a producción, cambia `staging.` por `www.` en la
base, despliega el código de `main` y comprueba la web. Pruebas no se toca. Si producción ya
tuviera WordPress, se para; con «forzar» lo sustituye guardando antes una copia de su base.

Después, por SSH o con el workflow de marOS: `wp maros status` en producción para comprobar que
lee marOS producción.

## 7. Cron · [Claude], 2 min

`crontab -e` en IONOS, cada 5 minutos, igual que pruebas pero con la carpeta de producción:
`/usr/bin/php8.4-cli /kunden/homepages/29/d668976456/htdocs/bin/wp-cli.phar --path=/kunden/homepages/29/d668976456/htdocs/marbellainstyle/production cron event run --due-now --quiet`

## Desde aquí

- Cambios: PR → fusionar en `main` → se ve en pruebas → Actions → **Deploy producción** → tu
  aprobación. Se guarda una copia de la base antes de cada despliegue.
- Volver atrás: Deploy producción con `ref` = el commit anterior; la base, desde
  `~/mis/production/backups`.
- El contenido se edita **en producción** a partir de ahora. La base de pruebas no vuelve a
  copiarse sobre producción.
- Lanzamiento en marbellainstyle.com (spec 002, M7): `wp search-replace` del dominio, quitar
  `MIS_NOINDEX`, redirecciones 301 desde privatevillacollection.com.
