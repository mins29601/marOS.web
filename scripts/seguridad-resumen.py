#!/usr/bin/env python3
"""Resumen del escaneo semanal de seguridad (.github/workflows/seguridad.yml).

Lee los informes de ZAP, Nuclei y WPScan de la carpeta dada, escribe un resumen en Markdown por la
salida estándar y termina con código 1 si hay algo de riesgo alto o crítico.
"""
import glob
import json
import os
import sys

carpeta = sys.argv[1] if len(sys.argv) > 1 else 'informes'
graves = []
lineas = ['## Escaneo de seguridad de pruebas', '']


def leer(ruta):
    try:
        with open(ruta, encoding='utf-8') as f:
            return json.load(f)
    except (OSError, ValueError):
        return None


# ZAP: riskcode 3 alto, 2 medio, 1 bajo, 0 informativo.
for ruta in sorted(glob.glob(os.path.join(carpeta, 'zap-*.json'))):
    datos = leer(ruta)
    nombre = os.path.basename(ruta)[4:-5]
    if not datos:
        lineas.append(f'- ZAP {nombre}: sin informe (¿no se pudo entrar?).')
        graves.append(f'ZAP {nombre} sin informe')
        continue
    alertas = [a for s in datos.get('site', []) for a in s.get('alerts', [])]
    cuenta = {n: sum(1 for a in alertas if str(a.get('riskcode')) == n) for n in '3210'}
    lineas.append(f'- ZAP {nombre}: {cuenta["3"]} altas, {cuenta["2"]} medias, {cuenta["1"]} bajas, {cuenta["0"]} informativas.')
    for a in alertas:
        if str(a.get('riskcode')) in ('3', '2'):
            lineas.append(f'  - {"Alta" if str(a.get("riskcode")) == "3" else "Media"}: {a.get("name")} ({a.get("count", "?")} URL)')
        if str(a.get('riskcode')) == '3':
            graves.append(f'ZAP {nombre}: {a.get("name")}')

# Nuclei: una línea JSON por hallazgo.
for ruta in sorted(glob.glob(os.path.join(carpeta, 'nuclei-*.jsonl'))):
    nombre = os.path.basename(ruta)[7:-6]
    hallazgos = []
    with open(ruta, encoding='utf-8') as f:
        for linea in f:
            try:
                hallazgos.append(json.loads(linea))
            except ValueError:
                pass
    lineas.append(f'- Nuclei {nombre}: {len(hallazgos)} hallazgos de riesgo medio o mayor.')
    for h in hallazgos:
        info = h.get('info', {})
        nivel = info.get('severity', '?')
        lineas.append(f'  - {nivel}: {info.get("name", h.get("template-id"))} en {h.get("matched-at", "")}')
        if nivel in ('high', 'critical'):
            graves.append(f'Nuclei {nombre}: {info.get("name")}')

# WPScan: vulnerabilidades por plugin y tema.
datos = leer(os.path.join(carpeta, 'wpscan.json'))
if datos is None:
    lineas.append('- WPScan: no se ha ejecutado (falta el secreto WPSCAN_API_TOKEN) o no dio informe.')
else:
    fallos = []
    for grupo in ('plugins', 'themes'):
        for nombre, item in (datos.get(grupo) or {}).items():
            for v in item.get('vulnerabilities', []):
                fallos.append(f'{nombre}: {v.get("title")}')
    for v in (datos.get('version') or {}).get('vulnerabilities', []):
        fallos.append(f'WordPress: {v.get("title")}')
    lineas.append(f'- WPScan: {len(fallos)} fallos conocidos en WordPress, plugins y temas.')
    lineas.extend(f'  - {f}' for f in fallos)
    graves.extend(f'WPScan {f}' for f in fallos)

lineas.append('')
lineas.append('**Resultado:** ' + ('hay que revisar: ' + '; '.join(graves) if graves else 'nada de riesgo alto o crítico.'))
print('\n'.join(lineas))
sys.exit(1 if graves else 0)
