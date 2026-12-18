#!/usr/bin/env python3
"""
Baja de la web actual los textos legales (aviso legal, privacidad y términos, en inglés y español) y
los deja limpios en legales-web-actual.json, que carga legales-web-actual.php en WordPress.

Julio, 15 y 18-12-2026: «con los que tenemos ahora es suficiente», «copia los textos legales»
(spec 002 FR-008, decisión T57). La web actual no tiene página de cookies: la genera Complianz.

Limpieza: la misma que entradas-web-actual.py (shortcodes del maquetador a HTML normal), sin estilos en
línea. Los enlaces a stay.marbellainstyle.com se quitan (T56) y se anotan en «avisos».

Idiomas (Julio, 18-12-2026: «ponlos cada uno en su sitio»): en la web actual el aviso legal inglés está en
español, y la privacidad y los términos españoles están en inglés (y los términos, incompletos). Las
traducciones de legales/<clave>-<idioma>.html sustituyen a esos textos; las demás se bajan tal cual.
La política de privacidad es nueva en los dos idiomas (Julio, 18-12-2026: «actualiza la política de
privacidad con la nueva ley»): la de la web actual citaba la LOPD de 1999.

Uso (necesita beautifulsoup4 y lxml): python3 scripts/setup/legales-web-actual.py
"""

import json
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))
import importlib.util

spec = importlib.util.spec_from_file_location("entradas", Path(__file__).with_name("entradas-web-actual.py"))
entradas = importlib.util.module_from_spec(spec)
spec.loader.exec_module(entradas)

API = "https://www.marbellainstyle.com/wp-json/wp/v2/pages/{}?_fields=id,slug,title,content,modified"
SALIDA = Path(__file__).with_name("legales-web-actual.json")

# clave de contenido-inicial.php → (id inglés, id español) en la web actual (leídos el 18-12-2026).
PAGINAS = {
    "legal": (55300, 56712),
    "privacy": (24363, 56728),
    "terms": (55285, 56744),
}


TRADUCCIONES = Path(__file__).with_name("legales")
# Enlaces internos de la web actual dentro de los textos.
ENLACES = {"/?page_id=24363": {"en": "/privacy-policy/", "es": "/es/politica-de-privacidad/"}}


def limpiar(h: str, avisos: list, lang: str = "en") -> str:
    quitado: list = []
    h = entradas.ordenar(entradas.shortcodes_a_html(h, quitado))
    avisos.extend(quitado)
    for viejo, nuevo in ENLACES.items():
        h = h.replace(f'href="{viejo}"', f'href="{nuevo[lang]}"')
    h = re.sub(r'<span style="font-weight: 400;">(.*?)</span>', r"\1", h, flags=re.S)
    h = re.sub(r' (style|aria-level|class)="[^"]*"', "", h)
    h = re.sub(r' (rel|target)="[^"]*"', "", h)
    if "stay.marbellainstyle" in h:
        avisos.append("enlace a stay.marbellainstyle.com quitado")
        h = re.sub(r'<a [^>]*href="https?://stay\.marbellainstyle\.com[^"]*"[^>]*>(.*?)</a>', r"\1", h)
    return h


def main() -> None:
    salida = {}
    for clave, ids in PAGINAS.items():
        salida[clave] = {}
        for lang, pid in zip(("en", "es"), ids):
            d = entradas.get_json(API.format(pid))
            avisos: list = []
            traduccion = TRADUCCIONES / f"{clave}-{lang}.html"
            if traduccion.exists():
                html_final = traduccion.read_text(encoding="utf-8").strip()
                avisos.append(f"texto de legales/{traduccion.name}" + (" (nuevo, RGPD y LOPDGDD)" if clave == "privacy" else " (traducción: la web actual lo tiene en el otro idioma)"))
            else:
                html_final = limpiar(d["content"]["rendered"], avisos, lang)
            salida[clave][lang] = {
                "origen": f"https://marbellainstyle.com/?page_id={pid}",
                "modificada": d["modified"],
                "titulo": entradas.html.unescape(d["title"]["rendered"]),
                "html": html_final,
                "avisos": avisos,
            }
    SALIDA.write_text(json.dumps(salida, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    for clave, v in salida.items():
        for lang, p in v.items():
            print(f"{clave}/{lang}: {p['titulo']} · {len(p['html'])} caracteres · avisos: {p['avisos']}")


if __name__ == "__main__":
    main()
