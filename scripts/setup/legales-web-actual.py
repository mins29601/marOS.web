#!/usr/bin/env python3
"""
Baja de la web actual los textos legales (aviso legal, privacidad y términos, en inglés y español) y
los deja limpios en legales-web-actual.json, que carga legales-web-actual.php en WordPress.

Julio, 15 y 18-12-2026: «con los que tenemos ahora es suficiente», «copia los textos legales»
(spec 002 FR-008, decisión T57). La web actual no tiene página de cookies: la genera Complianz.

Limpieza: la misma que entradas-web-actual.py (shortcodes del maquetador a HTML normal). Los enlaces a
stay.marbellainstyle.com se quitan (T56) y se anotan en «avisos».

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


def limpiar(h: str, avisos: list) -> str:
    quitado: list = []
    h = entradas.ordenar(entradas.shortcodes_a_html(h, quitado))
    avisos.extend(quitado)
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
            salida[clave][lang] = {
                "origen": f"https://marbellainstyle.com/?page_id={pid}",
                "modificada": d["modified"],
                "titulo": entradas.html.unescape(d["title"]["rendered"]),
                "html": limpiar(d["content"]["rendered"], avisos),
                "avisos": avisos,
            }
    SALIDA.write_text(json.dumps(salida, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    for clave, v in salida.items():
        for lang, p in v.items():
            print(f"{clave}/{lang}: {p['titulo']} · {len(p['html'])} caracteres · avisos: {p['avisos']}")


if __name__ == "__main__":
    main()
