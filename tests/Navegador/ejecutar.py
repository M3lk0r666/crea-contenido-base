#!/usr/bin/env python3
"""Fase 8.0.1 (T-68) · Pruebas de navegador de Doc’s Studio (colección permanente).

Prepara sus propios datos (preparar.php), arranca un servidor de pruebas con una
base SQLite y un storage propios (nunca los del portal), ejecuta los conjuntos y
escribe un informe JSON. Necesita Python 3.10+ con Playwright y su Chromium
(no son dependencias del portal; ver docs/pruebas/GUIA_DE_PRUEBAS.md).

Uso, desde la raíz del proyecto:
  python3 tests/Navegador/ejecutar.py                          # todos los conjuntos
  python3 tests/Navegador/ejecutar.py --conjuntos perfil,capas # algunos
  python3 tests/Navegador/ejecutar.py --repeticiones 2         # repetibilidad
  python3 tests/Navegador/ejecutar.py --orden inverso          # independencia del orden

Código de salida: 0 sin fallos · 1 con fallos · 2 error de preparación.
"""
import argparse
import importlib
import json
import os
import subprocess
import sys
import time
import traceback
import urllib.request
from collections import Counter
from datetime import datetime

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from comun import Contexto, Resultado  # noqa: E402

CONJUNTOS = ['autenticacion', 'perfil', 'identidad', 'capas', 'logotipos', 'construcciones', 'accesibilidad']
RAIZ = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))


def preparar(carpeta):
    r = subprocess.run(['php', 'tests/Navegador/preparar.php', 'base', carpeta], cwd=RAIZ, capture_output=True, text=True)
    if r.returncode != 0:
        sys.exit(f'No se prepararon los datos ({r.returncode}):\n{r.stderr[-1500:]}')
    return json.loads(r.stdout.strip().splitlines()[-1])


def servidor(carpeta, puerto):
    entorno = dict(os.environ)
    entorno.update({
        'APP_ENV': 'local', 'APP_URL': f'http://127.0.0.1:{puerto}', 'DB_CONNECTION': 'sqlite', 'DB_URL': '',
        'DB_DATABASE': os.path.join(carpeta, 'actual.sqlite'), 'CACHE_STORE': 'database', 'SESSION_DRIVER': 'database',
        'QUEUE_CONNECTION': 'sync', 'MAIL_MAILER': 'array', 'LARAVEL_STORAGE_PATH': os.path.join(carpeta, 'almacen'),
    })
    registro = open(os.path.join(carpeta, 'servidor.log'), 'w')
    proc = subprocess.Popen(['php', '-S', f'127.0.0.1:{puerto}', '-t', 'public', 'tests/Navegador/router.php'],
                            cwd=RAIZ, env=entorno, stdout=registro, stderr=subprocess.STDOUT)
    for _ in range(60):
        try:
            if urllib.request.urlopen(f'http://127.0.0.1:{puerto}/login', timeout=2).status == 200:
                return proc
        except Exception:
            time.sleep(0.5)
    proc.terminate()
    sys.exit('El servidor de pruebas no respondió en /login (ver servidor.log).')


def main():
    a = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    a.add_argument('--conjuntos', default=','.join(CONJUNTOS))
    a.add_argument('--repeticiones', type=int, default=1)
    a.add_argument('--orden', choices=['normal', 'inverso'], default='normal')
    a.add_argument('--puerto', type=int, default=8124)
    a.add_argument('--carpeta', default=os.path.join(RAIZ, 'storage', 'framework', 'testing', 'navegador'))
    a.add_argument('--informe', default=None, help='archivo JSON del informe (por omisión, en la carpeta de pruebas)')
    a.add_argument('--chrome', default=os.environ.get('NAVEGADOR_CHROME'), help='ruta de Chrome/Chromium (opcional)')
    args = a.parse_args()

    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        sys.exit('Falta Playwright para Python (pip install playwright && playwright install chromium). No se instala solo.')

    conjuntos = [c for c in args.conjuntos.split(',') if c]
    for c in conjuntos:
        if c not in CONJUNTOS:
            sys.exit(f'Conjunto desconocido: {c}. Disponibles: {", ".join(CONJUNTOS)}')
    if args.orden == 'inverso':
        conjuntos.reverse()

    os.makedirs(args.carpeta, exist_ok=True)
    datos = preparar(args.carpeta)
    proc = None
    todas = []
    try:
        with sync_playwright() as p:
            navegador = p.chromium.launch(**({'executable_path': args.chrome} if args.chrome else {}))
            for rep in range(1, args.repeticiones + 1):
                ctx = Contexto(url=f'http://127.0.0.1:{args.puerto}', carpeta=args.carpeta, raiz=RAIZ, navegador=navegador)
                ctx.datos = datos
                ctx.reponer_base()
                proc = proc or servidor(args.carpeta, args.puerto)
                for nombre in conjuntos:
                    ctx.conjunto = nombre
                    ctx.reponer_base()
                    inicio = time.time()
                    try:
                        importlib.import_module(nombre).ejecutar(ctx)
                    except Exception as e:  # una excepción deja el conjunto incompleto: se registra, no se esconde
                        ctx.resultados.append(Resultado(nombre, 'conjunto incompleto (excepción)', 'fallido',
                                                        f'{type(e).__name__}: {str(e)[:300]} @ {traceback.format_exc(limit=2)[-300:]}'))
                    print(f'[{rep}] {nombre}: {Counter(r.estado for r in ctx.resultados if r.conjunto == nombre)} '
                          f'({time.time() - inicio:.0f} s)', flush=True)
                ctx.conjunto = 'global'
                ctx.ok('sin errores de JavaScript en ningún conjunto', not ctx.errores_js, ctx.errores_js[:3])
                ctx.ok('sin solicitudes a otros dominios', not ctx.externas, sorted(set(ctx.externas))[:5])
                for r in ctx.resultados:
                    todas.append({'repeticion': rep, **r.__dict__})
            navegador.close()
    finally:
        if proc:
            proc.terminate()

    resumen = Counter(r['estado'] for r in todas)
    informe = {
        'fecha': datetime.now().isoformat(timespec='seconds'), 'conjuntos': conjuntos, 'orden': args.orden,
        'repeticiones': args.repeticiones, 'resumen': dict(resumen), 'resultados': todas,
    }
    destino = args.informe or os.path.join(args.carpeta, 'informe-navegador.json')
    json.dump(informe, open(destino, 'w'), ensure_ascii=False, indent=1)

    for r in todas:
        if r['estado'] in ('fallido', 'conocido', 'omitido'):
            extra = f" [{r['hallazgo']}]" if r['hallazgo'] else ''
            print(f"  {r['estado'].upper():9} [{r['repeticion']}] {r['conjunto']} · {r['nombre']}{extra} {r['detalle']}")
    print(f'== {dict(resumen)} · informe: {destino}')
    return 1 if resumen.get('fallido') else 0


if __name__ == '__main__':
    sys.exit(main())
