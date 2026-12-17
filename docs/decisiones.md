# Registro de decisiones

Cada decisión lleva fecha, quién la tomó y dónde se aplica. Las pendientes llevan la
recomendación de Claude; Julio decide.

## Decisiones tomadas

| # | Fecha | Decisión | Quién | Fuente |
|---|---|---|---|---|
| T1 | 2026-11-11 | WordPress estándar, admite cualquier tema y plugin | Julio | arquitectura §1 |
| T2 | 2026-11-11 | IONOS Unlimited Plus con SSH; Cloudflare delante (DNS, APO, WAF, Access) | Julio | arquitectura §1 |
| T3 | 2026-11-11 | Producción (`www.`) y pruebas (`staging.`) separadas | Julio | arquitectura §1 |
| T4 | 2026-11-11 | Lodgify es la fuente de verdad; la web solo usa la API de marOS | Julio | arquitectura §1 |
| T5 | 2026-11-11 | MCP Adapter + Enable Abilities for MCP, primero en pruebas | Julio | arquitectura §1 |
| T6 | 2026-11-11 | Pagos fase 1: enlace de pago de Lodgify | Julio | arquitectura §1 |
| T7 | 2026-11-11 | Las decisiones se documentan con spec-kit en GitHub (`mins29601/marOS.web`) | Julio | mensaje del hilo |
| T8 | 2026-11-11 | Las cuestiones de la API se plantean como issues en `mins29601/marOS` | Julio | mensaje del hilo |
| T9 | 2026-11-11 | La web actual está en IONOS; el correo, en Google Workspace | Julio | mensaje del hilo |
| T10 | 2026-11-11 | Idiomas: inglés y español (antes D7) | Julio | mensaje del hilo |
| T11 | 2026-11-11 | Diseño nuevo con tema nuevo (antes D14) | Julio | mensaje del hilo |
| T12 | 2026-11-11 | No hay un tipo «Villa»: el tipo es Propiedad (villas, apartamentos…); habrá otros tipos como tours | Julio | specs 003 y 004 |
| T13 | 2026-11-11 | La migración de contenido tiene su propio plan | Julio | spec 002, plan.md |
| T14 | 2026-11-11 | La API de marOS carga propiedades (y su calendario) en WordPress; no se llama en cada búsqueda | Julio | spec 003 |
| T15 | 2026-11-11 | Dominio y DNS en IONOS | Julio | spec 001 |
| T16 | 2026-11-11 | Tours en WordPress; se reservan en FareHarbor | Julio | spec 004 |
| T17 | 2026-11-11 | De momento no hay más tipos de contenido | Julio | spec 004 |
| T18 | 2026-11-11 | Antes de reservar se confirma en tiempo real con la API (presupuesto y reserva) | Julio | spec 003 |
| T19 | 2026-11-11 | Una base de datos por entorno; Git solo despliega código | Julio | spec 001, plan |
| T20 | 2026-11-11 | Plugin MCP desde el principio, en producción y pruebas (cambia T5) | Julio | spec 001 |
| T21 | 2026-11-11 | El nombre corto de FareHarbor no hace falta por ahora | Julio | spec 004 |
| T22 | 2026-11-11 | Constitución 1.0.0 aprobada | Julio | constitución |
| T23 | 2026-11-11 | La fase 1 usa un dominio temporal; marbellainstyle.com se cambia en el lanzamiento | Julio | spec 001 |
| T24 | 2026-11-11 | Qué contenido se migra se decide página a página en la migración (plan M1) | Julio | spec 002 |
| T25 | 2026-11-12 | Antes del código: mockups, mapa del sitio, menús y navegación | Julio | spec 005 |
| T26 | 2026-11-12 | Diseño sin Figma: wireframes → Atomic Design → theme.json y patrones en pruebas; referencia Le Collectionist | Julio | spec 005 |
| T27 | 2026-11-12 | Diseño mobile first; referencias: Le Collectionist, Vacation Marbella, My Private Villas y el minimalismo de Aman | Julio | spec 005, research |
| T28 | 2026-11-13 | Reserva en móvil: flujo C (una sola pantalla: cabecera de la casa, fechas y huéspedes, desglose, «Incluido», «¿Prefieres hablarlo?»; sin servicios extra) | Julio | spec 005 |
| T29 | 2026-11-13 | Propietarios va en el menú desplegable (capa «Menú») y en el pie, no en la cabecera | Julio | spec 005 |
| T30 | 2026-11-13 | Eventos y bodas, dentro de Servicios | Julio | spec 005 |
| T31 | 2026-11-13 | Las notas de Airbnb, Booking y Vrbo las actualiza un agente a través del MCP | Julio | spec 003 |
| T32 | 2026-11-13 | Tema base: **Ollie** (antes D1) | Julio | docs/decisiones.md |
| T33 | 2026-11-13 | Se mantiene el logo; colores y tipografías parten de la guía de marca (abierto a ajustes de tipografía) | Julio | spec 006 |
| T34 | 2026-11-13 | Blog: «Journal» en inglés (`/journal/`) y «Blog» en español (`/es/blog/`) | Julio | spec 005 |
| T35 | 2026-11-13 | Iconos: Phosphor Light como base + extensión propia para los que falten | Julio | spec 006, iconos.md |
| T36 | 2026-11-13 | Tipografía Josefin Sans + Poppins con el ajuste propuesto; colores de la guía con `gold-text` y `muted` a prueba | Julio | spec 006 |
| T37 | 2026-11-13 | Dominio temporal de la fase 1: **`privatevillacollection.com`** (pruebas en `staging.`, producción en `www.` hasta el lanzamiento), en IONOS y dado de alta en Cloudflare. Access de pruebas: **todos los emails `@marbellainstyle.com`** | Julio | spec 001, runbook pruebas-ionos |
| T38 | 2026-11-16 | Las opiniones de Airbnb las saca un agente y las publica en la web a través del MCP (`maros/publish-review`), en Site Reviews y asignadas a la propiedad; sin duplicados. Estado al llegar (publicada o pendiente): constante `MIS_REVIEWS_STATUS`, por defecto publicada | Julio | spec 003 FR-006b |
| T39 | 2026-11-12 | URLs: el inglés va sin prefijo de idioma; el español en `/es/` (parte de D6) | Julio | spec 005, mapa-del-sitio.md |
| T40 | 2026-11-13 | Alquileres en inglés bajo `/stay/` (en lugar de `/str/`); en español, provisional `/es/vft/` (parte de D6) | Julio | spec 005, mapa-del-sitio.md |
| T41 | 2026-11-13 | Blog con base propia (`/journal/`, no en la raíz) y tours en `/experiences/` (no en `/services/tours/`) | Julio | spec 005, mapa-del-sitio.md |
| T42 | 2026-11-18 | SEO de las fichas: frase clave «tipo de N dormitorios en zona, Marbella» (con «Nombre + zona» si otra ficha más antigua ya la usa); título SEO, meta descripción y alt de la foto principal salen solos de marOS mientras nadie los edite en Yoast; Yoast analiza la página completa; schema VacationRental; noindex en comodidades y colecciones. El slug no cambia | Julio («la a está bien, pero habría que añadir Marbella») | `maros-connector/includes/seo.php` |
| T43 | 2026-11-18 | Se crean las zonas que faltan de las 13 (New Golden Mile con su guía; Los Flamingos, La Alquería, Guadalmina, Río Real, Estepona, Benahavís pueblo, San Pedro y Marbella centro con texto provisional). Los textos definitivos salen de PC-17 en marOS.content, que se revisa siempre antes de subir contenidos | Julio | spec 005 · scripts/setup/zonas.php · CLAUDE.md |
| T44 | 2026-11-18 | Las guías de zona de la web nueva parten del texto de las guías de marbellainstyle.com (descargado el 18-11-2026 y guardado sin corregir en marOS.content, `contenidos/ideas/zonas-web-actual/`), adaptado a PC-17: sin distancias sin medir, teléfonos, superlativos ni datos con fecha. Los locales que citaban se mantienen pendientes de comprobar | Julio | scripts/setup/zonas.php · PC-17 |
| T45 | 2026-11-18 | Cuando no hay restaurantes recomendados por Marbella in Style en una zona, la guía cita los primeros mejor valorados en Tripadvisor, con la fecha de consulta (primer caso: Benahavís pueblo) | Julio | scripts/setup/zonas.php · guía editorial de marOS.content, 4 |
| T46 | 2026-11-18 | Nuevo diseño de Zonas: índice con portada, filtros por perfil y tarjetas con foto y «N properties» (villas o apartamentos); ficha de zona con portada, anclas, guía con «De un vistazo», vídeos de Instagram (la misma caja y visor que las fichas, D18), casas, experiencias y otras zonas. La persona de contacto (foto, nombre y cargo, en Ajustes → Datos de contacto) sale en un banner: Rebecca para huéspedes, Julio para propietarios | Julio | maqueta «Zonas de Marbella in Style» · mis-contenido/includes/zonas*.php · taxonomy-zona.html |
| T47 | 2026-11-18 | Tipo de datos **Lugar** (restaurantes, beach clubs, golf, servicios…) asignado a zonas, con fuente obligatoria (guía interna, post de @marbellainstyle o Tripadvisor con fecha). La guía de zona los muestra bajo «Comer y salir», «Golf y deporte» o «Servicios». Rebecca los gestiona desde su asistente por el MCP, con un usuario «Gestor de lugares» que solo puede tocar lugares; lo nuevo entra como borrador | Julio | mis-contenido/includes/lugares*.php · docs/runbooks/lugares-mcp.md |
| T48 | 2026-11-19 | Cuando Polylang no deja repetir el slug en otro idioma, la traducción lleva el código del idioma (`villa-concha-es`), no «-2». Lo ya creado se corrige con 301 desde la URL vieja | Julio | mis-contenido/includes/slugs.php · scripts/setup/slugs-idioma.php |
| T49 | 2026-11-19 | Toda propiedad existe siempre en todos los idiomas (en y es), vinculadas en Polylang. La sincronización con marOS busca la propiedad en cualquier idioma, vincula la traducción suelta si existe y crea la que falte con el mismo estado; si falta alguna, no se salta aunque marOS no haya cambiado. Además, todas las traducciones tienen el mismo estado: publicar o pasar a borrador una en el editor hace lo mismo con las demás, y la sincronización publica la que falte si otra está publicada. `wp maros idiomas [--fix]` (acción «idiomas» del workflow de pruebas) lo comprueba y repara | Julio («una propiedad tendría que estar siempre en todos los idiomas») | maros-connector/includes/class-maros-sync.php · class-maros-cli.php |
| T50 | 2026-11-25 | Inicio en el móvil (maqueta «home en móvil»): título más corto y, sobre la foto, una barra de búsqueda (fechas, huéspedes y lupa) que abre el buscador en un panel desde abajo con el calendario (opción 5); Stay / Concierge / Experiences en carrusel con foto y puntos; foto a todo lo ancho encima de casas y experiencias; cuatro casas, servicios y experiencias a dos columnas con «See all» (las experiencias mantienen sus etiquetas); cuatro zonas en carrusel. El escritorio no cambia | Julio («nos quedamos con la opción 5», «carrusel para zonas») | tema: functions.php, assets/js/inicio.js, mis.css · mis-contenido/includes/inicio.php |
| T51 | 2026-12-07 | Ficha: tabla «Precio por semana» con una fila por mes y el rango del total de 7 noches (alquiler, limpieza, gastos e IVA; sin fianza) para la capacidad máxima, calculada por marOS (spec 073) con las reglas del presupuesto; también como ofertas en el schema (D1) | Julio («un precio que incluya tarifa de limpieza y otros cargos», «por la capacidad máxima») | maros-connector/includes/prices.php · seo.php · Informe «Ficha de propiedad: buscadores, agentes IA y reserva por agente» (7-12-2026) |
| T52 | 2026-12-07 | Schema sin coordenadas ni calle (D2); se dejan entrar todos los bots de buscadores y de IA, también los de entrenamiento (D3); la solicitud de reserva se activa en producción cuando el huésped la confirme por email (spec 074 de marOS); ni la solicitud ni su confirmación bloquean fechas, solo el pago o la confirmación a mano en marOS, y no caduca (D4, D5; Julio: «sólo bloqueamos cuando la reserva sea confirmada mediante pago o manualmente se cambie en marOS»); el MCP público de reservas, tras el lanzamiento (D6) | Julio («me parecen bien tus recomendaciones») | maros-connector/includes/seo.php · Informe «Ficha de propiedad: buscadores, agentes IA y reserva por agente» (7-12-2026) |
| T53 | 2026-12-07 | El número de registro y la política de cancelación salen de marOS (Datos generales, lista común de políticas; spec 075), ya no de Lodgify. La ficha los muestra en «Condiciones»; si falta alguno, no sale nada | Julio («Lo que tenemos que hacer es incluir condiciones y registro en marOS»; eligió «Lista común de políticas») | maros-connector/includes/class-maros-sync.php · bindings.php · single-mis_property.html |
| T54 | 2026-12-08 | Primero se termina la web y se lanza en `www.`; el DNS de marbellainstyle.com pasa a Cloudflare en el lanzamiento, no antes, y los subdominios (p. ej. `maros.`) van después | Julio (eligió «Esperar a terminar la web») | spec 001, sesión 2026-12-08 |
| T55 | 2026-12-15 | Dominio principal `www.marbellainstyle.com` (el dominio sin www redirige). Producción se monta antes en `www.privatevillacollection.com` con Access. URLs en español como están construidas: `/es/stay/<slug>-es/`, sin traducir las bases (cierra la parte de D6 sobre `/es/vft/`) | Julio («ok», «ok») | specs 001 y 002, sesión 2026-12-15 · mapa-del-sitio.md |
| T56 | 2026-12-15 | `stay.marbellainstyle.com` sigue vivo, pero la web no enlaza allí; reservar es la solicitud de reserva de la web (cambia D15) | Julio («quedará vivo, pero la web no enlaza allí») | spec 002 FR-007, plan M4.5 |
| T57 | 2026-12-15 | Textos legales: los de la web actual, con los datos de la empresa al día y la política de cancelación de marOS; sin revisión de abogado | Julio («con los que tenemos ahora es suficiente») | spec 002 FR-008, plan M4.4 |
| T58 | 2026-12-17 | Producción de la web en **`web.marbellainstyle.com`** hasta el lanzamiento (cambia la parte de T55 sobre `www.privatevillacollection.com`), con Access y sin indexar; ese día `www.` pasa a la misma carpeta y `web.` redirige a `www.`. El DNS de marbellainstyle.com ya está en Cloudflare | Julio («también podríamos poner la web de producción en el dominio web.marbellainstyle.com») | spec 001, sesión 2026-12-17 · runbook produccion-ionos |
| D2 | 2026-11-12 | Plugin de idiomas: **Polylang** (gratis). Cambia la decisión del 11/11 (WPML): la suscripción de WPML ha caducado y para en + es basta Polylang; Polylang Pro si hiciera falta | Julio («polylang está bien») | docs/decisiones.md |
| D3 | 2026-11-11 | Plugin SEO: **Yoast SEO** (compatible con Polylang) | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D4 | 2026-11-12 | Formularios: **Contact Form 7** por el momento (cambia Gravity Forms). Las solicitudes **no se guardan en WordPress** (sin Flamingo): contacto, tours a medida, servicios y propietarios se envían por email (FluentSMTP, Turnstile); las solicitudes de reserva de propiedad van a marOS como reserva **Open** desde marOS Connector | Julio («usemos por el momento contact form 7»; «no quiero que las solicitudes se guarden en el WordPress») | docs/decisiones.md |
| D5 | 2026-11-11 | Caché: **APO solo**, sin WP Rocket | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D8 | 2026-11-11 | Cookies / consentimiento: **Complianz** | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D9 | 2026-11-11 | Copia producción → pruebas: **Script WP-CLI** en GitHub Actions; WPvivid Pro como respaldo y para copias de seguridad | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D10 | 2026-11-11 | MCP de pruebas detrás de Access: **Excepción de ruta** solo en pruebas, protegida por contraseña de aplicación y límite de peticiones | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D11 | 2026-11-11 | Opiniones: **Site Reviews** al lanzar | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D12 | 2026-11-11 | Copias de seguridad: **WPvivid o UpdraftPlus a Google Drive**, diaria BD y semanal archivos | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D13 | 2026-11-11 | Correo saliente de WordPress: **SMTP transaccional** con plugin (WP Mail SMTP o FluentSMTP) | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D15 | 2026-11-11 | Antes de la fase 3, botón Reservar: **Enlace a `stay.`** (sustituida por T56: la web ya no enlaza a `stay.`) | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D16 | 2026-11-11 | Campos editables de tours y servicios: **Secure Custom Fields** sobre metadatos registrados | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |
| D17 | 2026-11-11 | Dónde se registran tours y servicios: **Plugin `mis-contenido`** | Julio («todo ok», a propuesta de Claude) | docs/decisiones.md |

## Decisiones pendientes

| # | Decisión | Opciones | Recomendación | Por qué |
|---|---|---|---|---|
| D18 | Vídeos de propiedades (hoy en Instagram y TikTok). **Fase 1 decidida (Julio, 18/11): la carátula abre el vídeo en Instagram**; Stream queda para después | Carátula en la web que abre el vídeo en Instagram/TikTok (propuesta de Julio) · Insertar los posts de Instagram/TikTok · Subir además el archivo original a un servicio de vídeo (Cloudflare Stream, Vimeo o YouTube oculto) · Alojarlos en IONOS | **Ficha: archivo original en Cloudflare Stream** (o Vimeo), campo «vídeos» de la propiedad en WordPress. **Portada y zonas: franja de Instagram/TikTok** que enlaza a las cuentas | Los posts insertados cargan scripts y cookies de Meta/TikTok (Complianz los bloquea hasta aceptar, así que muchos no los verían), son lentos en móvil, enseñan la interfaz de la red social y desaparecen si se borra el post. Stream ya va con Cloudflare, reproduce limpio y rápido y no pone cookies. IONOS compartido no sirve vídeo bien. **La carátula es buena opción para empezar** (sin coste, sin cookies, rápida), con el inconveniente de que en el móvil saca al cliente a la app justo cuando decide; la carátula se guarda como imagen en WordPress (las de Instagram caducan). Campos: URL del vídeo, plataforma y carátula, de modo que pasar luego a Stream solo añade un campo |
| D6 | URLs | Ver «Estudio de URLs» en la spec 002 | **En estudio.** Inglés sin prefijo (T39). Alquileres en `/stay/<slug>/` (T40) y `/es/stay/<slug>-es/` (T55), sin tipología. Blog en `/journal/` y tours en `/experiences/` (T41). **Solo queda** qué URLs antiguas se conservan | Decidir con datos de tráfico (exportaciones de Search Console y GA4, plan M0.2): cuántas URLs cambian y cuánto tráfico tienen |

Las filas D… de «Decisiones tomadas» conservan su número original; su justificación está en el historial de este archivo.
