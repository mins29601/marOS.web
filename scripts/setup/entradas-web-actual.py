#!/usr/bin/env python3
"""
Baja de la web actual (marbellainstyle.com) las entradas del blog que se importan tal cual y las
deja limpias en entradas-web-actual.json, que luego carga entradas-web-actual.php en WordPress.

Qué entradas: las de marOS.content/contenidos/revision-posts.csv con acción «Importar tal cual» o
«Importar tal cual (reescrito en 2025-26)» (spec 004 de marOS.content, Julio 14 y 16-11-2026).
Las demás (zonas, fusiones, redirecciones y reescrituras) llegan por su propio camino.

Limpieza: la API REST devuelve el texto con los shortcodes del maquetador (WPBakery / Uncode)
sin procesar. Aquí se pasan a HTML normal:
- pregunta de acordeón y título de icono → <h3>; título del acordeón → <h2>;
- encabezado personalizado → <h2>/<h3> según su nivel;
- botón → enlace en su propio párrafo;
- rejillas de «Services» antiguos (uncode_index) y bloques globales (uncode_block) se quitan y se
  anotan en «quitado», para que nada se pierda en silencio (spec 002, M3.2);
- el resto de shortcodes de maquetación (filas, columnas, espacios) se quitan y cierran párrafo;
- un título que se queda sin nada debajo (encima de una rejilla quitada) también se quita.

Enlaces internos: /?p=ID se resuelve en la web actual; los que van a otra entrada importada pasan a
/journal/<slug>/ o /es/blog/<slug>/; los demás toman el destino de redirects/redirects.csv. Los que no tienen destino
se dejan con su ruta (redirigirán en el lanzamiento) y se anotan en «enlaces_sin_destino».

Uso (necesita beautifulsoup4 y lxml):
    python3 scripts/setup/entradas-web-actual.py ../marOS.content/contenidos/revision-posts.csv
"""

import csv
import html
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

from bs4 import BeautifulSoup, NavigableString

API = "https://www.marbellainstyle.com/wp-json/wp/v2/posts"
SALIDA = Path(__file__).with_name("entradas-web-actual.json")
ACCIONES = ("Importar tal cual", "Importar tal cual (reescrito en 2025-26)")

# Traducciones (hreflang de cada entrada en español en la web actual, leído el 30-11-2026).
TRADUCCIONES = {
    "iva-del-10-en-el-alquiler-vacacional-lo-que-cambia-y-lo-que-aun-no-esta-decidido-para-tu-villa-en-marbella": "new-10-vat-on-short-holiday-rentals-in-spain-what-marbella-villa-owners-should-know",
    "navidad-en-marbella-2026-que-hacer-en-marbella-estas-fiestas": "marbella-christmas-guide-what-to-do-in-marbella-for-christmas",
    "villa-o-hotel-marbella": "villa-vs-hotel-marbella",
    "eclipse-solar-total-de-2027-en-marbella-vivelo-desde-la-terraza-de-tu-villa": "total-solar-eclipse-2027-in-marbella-your-front-row-seat-to-the-event-of-the-decade",
    "que-ponerse-barbacoa-marbella-looks-verano": "top-5-outfits-your-bbq-party-marbella",
}

SHORTCODE = re.compile(r"\[(/?)([a-z_]+)([^\[\]]*)\]")
COMILLAS = str.maketrans({"”": '"', "“": '"', "″": '"', "′": "'", "’": "'"})
BLOQUES = {"p", "h1", "h2", "h3", "h4", "h5", "h6", "ul", "ol", "table", "blockquote", "figure", "div", "img", "hr", "iframe"}


def get_json(url: str):
    req = urllib.request.Request(url, headers={"User-Agent": "marOS.web migracion"})
    with urllib.request.urlopen(req, timeout=60) as r:
        return json.load(r)


def attrs(texto: str) -> dict:
    texto = html.unescape(texto).translate(COMILLAS)
    return dict(re.findall(r'([a-z_]+)="([^"]*)"', texto))


def shortcodes_a_html(h: str, quitado: list) -> str:
    pila_heading = []

    def cambiar(m: re.Match) -> str:
        cierre, nombre, resto = m.group(1) == "/", m.group(2), m.group(3)
        a = {} if cierre else attrs(resto)
        if nombre == "vc_accordion" and not cierre and a.get("title"):
            return f"<h2>{html.escape(a['title'])}</h2>"
        if nombre in ("vc_accordion_tab", "vc_icon") and not cierre:
            return f"<h3>{html.escape(a['title'])}</h3>" if a.get("title") else ""
        if nombre == "vc_custom_heading":
            if cierre:
                return f"</{pila_heading.pop()}>" if pila_heading else ""
            nivel = a.get("heading_semantic", "h2")
            nivel = nivel if re.fullmatch(r"h[2-4]", nivel) else "h2"
            pila_heading.append(nivel)
            return f"<{nivel}>"
        if nombre == "vc_button":
            if cierre:
                return "</a></p>"
            enlace = re.search(r"url:([^|]+)", a.get("link", ""))
            url = urllib.parse.unquote(enlace.group(1)) if enlace else "#"
            return f'<p><a href="{html.escape(url)}">'
        if nombre in ("uncode_index", "uncode_block") and not cierre:
            quitado.append(f"{nombre}: {html.unescape(resto).translate(COMILLAS).strip()[:160]}")
            return "<hr data-quitado>"  # marca para quitar el título que se queda sin contenido
        # Filas, columnas y textos: cada uno cierra párrafo (antes se pegaban dos frases).
        return "</p><p>"

    return SHORTCODE.sub(cambiar, h)


def ordenar(h: str) -> str:
    """Rehace párrafos tras quitar los shortcodes: el texto suelto entre bloques va a un <p>."""
    sopa = BeautifulSoup(f"<div id='raiz'>{h}</div>", "lxml")
    raiz = sopa.find(id="raiz")
    for envoltorio in raiz.find_all("div", class_="wpb-content-wrapper"):
        envoltorio.unwrap()
    for span in raiz.find_all("span", class_=re.compile(r"^font-")):
        span.unwrap()
    # Un título seguido de otro de su nivel (o mayor) o del final se ha quedado sin contenido
    # (p. ej. «Things to do in Autumn» encima de una rejilla quitada).
    for marca in raiz.find_all("hr", attrs={"data-quitado": True}):
        marca.decompose()
    for vacio in raiz.find_all("p"):
        if not vacio.get_text(strip=True).replace("\xa0", "") and not vacio.find(["img", "iframe"]):
            vacio.decompose()
    for t in reversed(raiz.find_all(re.compile(r"^h[2-6]$"))):
        sig = t.find_next_sibling()
        if sig is None or (re.fullmatch(r"h[2-6]", sig.name) and int(sig.name[1]) <= int(t.name[1])):
            t.decompose()
    for img in raiz.find_all("img"):  # las variantes de tamaño apuntan a la web actual
        for k in ("srcset", "sizes", "class", "decoding", "loading"):
            del img[k]

    salida, suelto = [], []

    def vaciar():
        texto = "".join(str(x) for x in suelto).strip()
        texto = re.sub(r"^(<br\s*/?>\s*)+|(\s*<br\s*/?>)+$", "", texto).strip()
        if texto:
            salida.append(f"<p>{texto}</p>")
        suelto.clear()

    for nodo in list(raiz.children):
        if isinstance(nodo, NavigableString) or nodo.name not in BLOQUES:
            suelto.append(nodo)
            continue
        vaciar()
        if nodo.name == "p":
            dentro = nodo.decode_contents().strip()
            dentro = re.sub(r"^(<br\s*/?>\s*)+|(\s*<br\s*/?>)+$", "", dentro).strip()
            if dentro and dentro != "&nbsp;":
                salida.append(f"<p>{dentro}</p>")
        else:
            salida.append(str(nodo))
    vaciar()
    return "\n\n".join(salida)


def cargar_redirecciones() -> dict:
    """Mapa de la web actual a la nueva acordado en redirects/redirects.csv (spec 002)."""
    mapa = {}
    for f in csv.DictReader(open(Path(__file__).parents[2] / "redirects" / "redirects.csv", encoding="utf-8")):
        mapa["/" + f["source_url"].split("/", 1)[1]] = urllib.parse.urlsplit(f["target_url"]).path
    return mapa


def destino_de_id(pid: str) -> str:
    """/?p=ID de la web actual → su URL (lo que contesta la propia web)."""
    req = urllib.request.Request(f"https://www.marbellainstyle.com/?p={pid}", method="HEAD", headers={"User-Agent": "marOS.web migracion"})

    class SinSeguir(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a, **k):
            return None

    try:
        urllib.request.build_opener(SinSeguir).open(req, timeout=30)
    except urllib.error.HTTPError as e:
        return e.headers.get("Location", "")
    return ""


TELEFONO = re.compile(r"951\s?983\s?679|calendly\.com")
INVITACION = re.compile(r"^(Browse|Descubre|Explora|Ready to plan|¿Empezamos)", re.I)


def quitar_cta(h: str, quitado: list) -> str:
    """Quita la llamada a la acción escrita a mano en el texto (teléfono, «Browse our villa
    collection or contact our team…», «Contact our team to:» con su lista, Calendly): la pone
    la plantilla al final de la entrada, con diseño y los datos de contacto de la web."""
    sopa = BeautifulSoup(f"<div id='raiz'>{h}</div>", "lxml")
    raiz = sopa.find(id="raiz")
    fuera = []
    for p in raiz.find_all("p", recursive=False):
        texto = p.get_text(" ", strip=True)
        enlaces = " ".join(a.get("href", "") for a in p.find_all("a"))
        if TELEFONO.search(texto) or TELEFONO.search(enlaces):
            fuera.append(p)
            ant = p.find_previous_sibling()
            if ant is not None and ant.name == "p" and (INVITACION.search(ant.get_text(strip=True)) or re.search(r"/(stay|contact)/", " ".join(a.get("href", "") for a in ant.find_all("a")))):
                fuera.append(ant)
        elif re.match(r"^Contact our (Marbella-based )?team to:?$", texto, re.I):
            fuera.append(p)
            sig = p.find_next_sibling()
            if sig is not None and sig.name in ("ul", "ol"):
                fuera.append(sig)
        elif INVITACION.search(texto) and re.search(r"/(stay|contact)/", enlaces):
            fuera.append(p)
    for nodo in fuera:
        if nodo.parent is not None:
            quitado.append("llamada a la acción: " + nodo.get_text(" ", strip=True)[:120])
            nodo.decompose()
    return "\n".join(str(x) for x in raiz.contents if str(x).strip())


def url_journal(ruta: str) -> str:
    """URL nueva de una entrada: /journal/<slug>/ o /es/blog/<slug>/ (plan de redirecciones)."""
    slug = ruta.rstrip("/").split("/")[-1]
    return f"/es/blog/{slug}/" if ruta.startswith("/es/") else f"/journal/{slug}/"


def cambiar_enlaces(h: str, propias: set, redirecciones: dict, sin_destino: list) -> str:
    sopa = BeautifulSoup(f"<div id='raiz'>{h}</div>", "lxml")
    for a in sopa.find_all("a", href=True):
        url = urllib.parse.urlsplit(a["href"])
        if url.netloc and not re.fullmatch(r"(www\.)?marbellainstyle\.com", url.netloc):
            continue  # enlace externo
        if url.path in ("", "/") and re.fullmatch(r"p=\d+", url.query or ""):
            url = urllib.parse.urlsplit(destino_de_id(url.query[2:]))
        ruta = url.path if url.path.endswith("/") else url.path + "/"
        if ruta in propias:  # otra entrada importada: su URL en el Journal
            a["href"] = url_journal(ruta)
        elif ruta in redirecciones:
            a["href"] = redirecciones[ruta]
        else:
            a["href"] = ruta
            if ruta != "/":
                sin_destino.append(ruta)
    return sopa.find(id="raiz").decode_contents()


def main() -> None:
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    filas = [f for f in csv.DictReader(open(sys.argv[1], encoding="utf-8")) if f["Acción"] in ACCIONES]
    entradas = []
    redirecciones = cargar_redirecciones()
    propias = {urllib.parse.urlsplit(f["URL actual"]).path for f in filas}
    for f in filas:
        lang, slug = f["Idioma"], f["URL actual"].rstrip("/").split("/")[-1]
        q = urllib.parse.urlencode({"slug": slug, "lang": lang, "_embed": "wp:featuredmedia,wp:term"})
        datos = get_json(f"{API}?{q}")
        if not datos:
            sys.exit(f"✗ No encuentro {lang} /{slug}/ en la web actual")
        p = datos[0]
        quitado: list = []
        contenido = ordenar(shortcodes_a_html(p["content"]["rendered"], quitado))
        sin_destino: list = []
        contenido = cambiar_enlaces(contenido, propias, redirecciones, sin_destino)
        contenido = quitar_cta(contenido, quitado)
        restos = SHORTCODE.findall(contenido)
        if restos:
            sys.exit(f"✗ Quedan shortcodes en {slug}: {restos[:3]}")
        foto = (p.get("_embedded", {}).get("wp:featuredmedia") or [{}])[0]
        entradas.append(
            {
                "id_antiguo": p["id"],
                "lang": lang,
                "slug": slug,
                "fecha": p["date"],
                "titulo": html.unescape(p["title"]["rendered"]),
                "contenido": contenido,
                "foto": foto.get("source_url", ""),
                "foto_alt": foto.get("alt_text", ""),
                "categorias": [
                    html.unescape(t["name"])
                    for grupo in p.get("_embedded", {}).get("wp:term", [])
                    for t in grupo
                    if t.get("taxonomy") == "category"
                ],
                "traduccion_de": TRADUCCIONES.get(slug, "") if lang == "es" else "",
                "accion": f["Acción"],
                "quitado": quitado,
                "enlaces_sin_destino": sorted(set(sin_destino)),
            }
        )
        print(f"  {lang} /{slug}/ · {len(contenido)} car. · quitado {len(quitado)}")
    SALIDA.write_text(json.dumps(entradas, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    print(f"✓ {len(entradas)} entradas en {SALIDA.name}")


if __name__ == "__main__":
    main()
