#!/usr/bin/env python3
"""Fase 8.0.1 (P-06) · Comparación visual de los PDF de la referencia documental.

Complemento opcional de ReferenciaDocumentalTest (que compara el contenido del
PDF sin herramientas externas). Rasteriza cada página con pdftoppm (Poppler) y
guarda la huella de sus píxeles (PPM sin compresión, en escala de grises no:
color completo). Solo usa la biblioteca estándar de Python y el ejecutable
pdftoppm; no instala nada.

Las huellas solo son comparables con la MISMA versión de Poppler y la misma
resolución. Con otra versión, el script lo dice y sale con código 3: no amplía
tolerancias ni da por buena una comparación que no es exacta (P-06, D.10).

Uso:
  python3 tests/Herramientas/referencia_raster.py generar  <carpeta-con-pdf> <salida.json>
  python3 tests/Herramientas/referencia_raster.py comparar <carpeta-A> <carpeta-B>
  python3 tests/Herramientas/referencia_raster.py verificar <carpeta-con-pdf> <raster-esperado.json>
  python3 tests/Herramientas/referencia_raster.py generar-regiones <carpeta-de-referencia> <raster-esperado.json> <remuestreo.json> <salida.json>
  python3 tests/Herramientas/referencia_raster.py verificar-multientorno <carpeta-con-pdf> <raster-esperado.json> <regiones.json>
  python3 tests/Herramientas/referencia_raster.py autoprueba

Fase 8.0.3 (T-78) · «verificar-multientorno» compara PDF generados con OTRA
compilación de GD. Cada página debe ser idéntica, salvo dentro de las regiones
donde la página dibuja una imagen REMUESTREADA (logotipos reducidos por el
portal; lista y cajas en referencia-documental-v1.remuestreo.json). Dentro de
cada región: como máximo 1 nivel por canal y el 5 % de sus píxeles. Fuera de
las regiones, la página con las regiones tapadas debe tener la misma huella
que en la referencia. Nunca se tolera una página completa. Las regiones y sus
píxeles de referencia («generar-regiones») salen SOLO de PDF del entorno de
referencia cuyas páginas coinciden con el raster esperado; nunca de candidatos.

Códigos de salida: 0 iguales · 1 diferencias · 2 error de uso o de herramienta · 3 no comparable.
"""
import base64
import glob
import hashlib
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import zlib

PPP = 60
NIVEL_MAXIMO = 1
PROPORCION_MAXIMA = 0.05
MARGEN = 1  # píxel de margen alrededor de cada caja (suavizado de los bordes)


def version_poppler():
    if shutil.which('pdftoppm') is None:
        sys.exit('pdftoppm no está instalado (Poppler). Esta comprobación es opcional.')
    salida = subprocess.run(['pdftoppm', '-v'], capture_output=True, text=True)
    m = re.search(r'version\s+([\d.]+)', salida.stderr + salida.stdout)
    return m.group(1) if m else 'desconocida'


def ppms(pdf):
    """Bytes PPM de cada página (en memoria)."""
    with tempfile.TemporaryDirectory() as d:
        subprocess.run(['pdftoppm', '-q', '-r', str(PPP), pdf, os.path.join(d, 'p')], check=True)
        archivos = sorted(glob.glob(os.path.join(d, 'p-*.ppm')), key=lambda f: int(re.search(r'-(\d+)\.ppm$', f).group(1)))
        return [open(f, 'rb').read() for f in archivos]


def paginas(pdf):
    return [hashlib.sha256(b).hexdigest() for b in ppms(pdf)]


def leer_ppm(b):
    """(ancho, alto, cabecera, píxeles RGB) de un PPM binario P6 de 8 bits."""
    m = re.match(rb'P6\s+(\d+)\s+(\d+)\s+(\d+)\s', b)
    if not m or m.group(3) != b'255':
        raise ValueError('PPM no admitido')
    return int(m.group(1)), int(m.group(2)), b[:m.end()], b[m.end():]


def a_pixeles(caja_pt, alto_px):
    """Caja en puntos (origen abajo) → región en píxeles (origen arriba), con margen."""
    f = PPP / 72
    x0, y0, x1, y1 = caja_pt
    alto_pt = alto_px / f
    return [max(0, int(x0 * f) - MARGEN), max(0, int((alto_pt - y1) * f) - MARGEN),
            int(-(-x1 * f // 1)) + MARGEN, int(-(-(alto_pt - y0) * f // 1)) + MARGEN]


def recorte(rgb, ancho, r):
    x0, y0, x1, y1 = r
    return b''.join(rgb[(y * ancho + x0) * 3:(y * ancho + x1) * 3] for y in range(y0, y1))


def tapar(rgb, ancho, regiones):
    b = bytearray(rgb)
    for x0, y0, x1, y1 in regiones:
        for y in range(y0, y1):
            b[(y * ancho + x0) * 3:(y * ancho + x1) * 3] = bytes((x1 - x0) * 3)
    return bytes(b)


def medir(a, b):
    """(píxeles distintos, nivel máximo) entre dos bloques RGB del mismo tamaño."""
    if len(a) != len(b):
        return None
    distintos = maximo = 0
    for i in range(0, len(a), 3):
        d = max(abs(a[i] - b[i]), abs(a[i + 1] - b[i + 1]), abs(a[i + 2] - b[i + 2]))
        if d:
            distintos += 1
            maximo = max(maximo, d)
    return distintos, maximo


def dentro(medida, pixeles):
    return medida is not None and medida[1] <= NIVEL_MAXIMO and medida[0] <= int(PROPORCION_MAXIMA * pixeles)


def evaluar_pagina(ppm, ref_hash, ref):
    """None si coincide; ('aceptada', detalle) o ('diferencia', detalle)."""
    if hashlib.sha256(ppm).hexdigest() == ref_hash:
        return None
    if not ref:
        return ('diferencia', 'página distinta y sin regiones autorizadas')
    ancho, alto, cab, rgb = leer_ppm(ppm)
    if [ancho, alto] != ref['tamano_px']:
        return ('diferencia', f'tamaño {ancho}×{alto} distinto de {ref["tamano_px"][0]}×{ref["tamano_px"][1]}')
    regiones = [r['px'] for r in ref['regiones']]
    if hashlib.sha256(cab + tapar(rgb, ancho, regiones)).hexdigest() != ref['sha256_fuera_de_regiones']:
        return ('diferencia', 'cambios fuera de las regiones de las imágenes remuestreadas')
    detalle = []
    for r in ref['regiones']:
        x0, y0, x1, y1 = r['px']
        actual = recorte(rgb, ancho, r['px'])
        esperado = zlib.decompress(base64.b64decode(r['rgb']))
        m = medir(esperado, actual)
        if not dentro(m, (x1 - x0) * (y1 - y0)):
            return ('diferencia', f'región de {r["imagen"]} fuera de la tolerancia ({m[0] if m else "?"} píxeles, nivel {m[1] if m else "?"})')
        if m[0]:
            detalle.append(f'{r["imagen"]}: {m[0]} píxeles a {m[1]} nivel como máximo')
    return ('aceptada', '; '.join(detalle))


def huellas(carpeta):
    return {f: paginas(os.path.join(carpeta, f)) for f in sorted(os.listdir(carpeta)) if f.endswith('.pdf')}


def comparar(a, b):
    difs = []
    for nombre in sorted(set(a) | set(b)):
        x, y = a.get(nombre), b.get(nombre)
        if x is None or y is None:
            difs.append(f'{nombre}: solo está en uno de los dos juegos')
        elif len(x) != len(y):
            difs.append(f'{nombre}: {len(x)} páginas frente a {len(y)}')
        else:
            distintas = [str(i + 1) for i, (p, q) in enumerate(zip(x, y)) if p != q]
            if distintas:
                difs.append(f'{nombre}: páginas distintas {", ".join(distintas)}')
    return difs


def informe(difs, total_pdf, total_paginas):
    print(f'PDF {total_pdf} · páginas {total_paginas} · diferencias: {len(difs)}')
    for d in difs:
        print('  ' + d)
    return 1 if difs else 0


def generar_regiones(carpeta, raster, remuestreo, salida, poppler):
    esperado = json.load(open(raster, encoding='utf-8'))
    complemento = json.load(open(remuestreo, encoding='utf-8'))
    if esperado.get('poppler') != poppler or esperado.get('ppp') != PPP:
        print('No comparable: las regiones se generan con la misma versión de Poppler y la misma resolución del raster esperado.')
        return 3
    resultado = {}
    for nombre, info in sorted(complemento['pdf'].items()):
        hojas = ppms(os.path.join(carpeta, nombre))
        if [hashlib.sha256(b).hexdigest() for b in hojas] != esperado['pdf'][nombre]:
            print(f'{nombre}: no coincide con el raster esperado; las regiones solo se generan desde la referencia.')
            return 1
        resultado[nombre] = {}
        for pagina, usos in info['regiones'].items():
            ancho, alto, cab, rgb = leer_ppm(hojas[int(pagina) - 1])
            regiones = []
            for u in usos:
                px = a_pixeles(u['caja_pt'], alto)
                px = [px[0], px[1], min(ancho, px[2]), min(alto, px[3])]
                regiones.append({'imagen': u['imagen'], 'objeto': u['objeto'], 'caja_pt': u['caja_pt'], 'px': px,
                                 'rgb': base64.b64encode(zlib.compress(recorte(rgb, ancho, px), 9)).decode()})
            resultado[nombre][pagina] = {
                'tamano_px': [ancho, alto],
                'sha256_fuera_de_regiones': hashlib.sha256(cab + tapar(rgb, ancho, [r['px'] for r in regiones])).hexdigest(),
                'regiones': regiones,
            }
    json.dump({'identificador': 'referencia-documental-v1', 'complemento': 'raster-regiones', 'version': 1,
               'poppler': poppler, 'ppp': PPP, 'margen_px': MARGEN,
               'politica': {'nivel_maximo_por_canal': NIVEL_MAXIMO, 'proporcion_maxima_por_region': PROPORCION_MAXIMA,
                            'fuera_de_las_regiones': 'idéntico'},
               'procedencia': {'carpeta': 'PDF del entorno de referencia, páginas idénticas a ' + os.path.basename(raster),
                               'sha256_raster_esperado': hashlib.sha256(open(raster, 'rb').read()).hexdigest(),
                               'sha256_complemento_remuestreo': hashlib.sha256(open(remuestreo, 'rb').read()).hexdigest()},
               'formato': 'px = [x0, y0, x1, y1) en píxeles con origen arriba a la izquierda; rgb = píxeles de la región, zlib y base64',
               'pdf': resultado}, open(salida, 'w', encoding='utf-8'), indent=1, ensure_ascii=False)
    print(f'{len(resultado)} PDF, {sum(len(p) for p in resultado.values())} páginas con regiones → {salida}')
    return 0


def verificar_multientorno(carpeta, raster, regiones, poppler):
    esperado = json.load(open(raster, encoding='utf-8'))
    reg = json.load(open(regiones, encoding='utf-8'))
    if esperado.get('poppler') != poppler or esperado.get('ppp') != PPP or reg.get('poppler') != poppler:
        print(f'No comparable: la referencia se rasterizó con Poppler {esperado.get("poppler")} a {esperado.get("ppp")} ppp '
              f'y aquí hay Poppler {poppler}. No se amplían tolerancias.')
        return 3
    difs, avisos, total = [], [], 0
    nombres = sorted(f for f in os.listdir(carpeta) if f.endswith('.pdf'))
    for nombre in sorted(set(esperado['pdf']) - set(nombres)):
        difs.append(f'{nombre}: falta')
    for nombre in nombres:
        if nombre not in esperado['pdf']:
            difs.append(f'{nombre}: PDF inesperado')
            continue
        hojas = ppms(os.path.join(carpeta, nombre))
        total += len(hojas)
        if len(hojas) != len(esperado['pdf'][nombre]):
            difs.append(f'{nombre}: {len(esperado["pdf"][nombre])} páginas esperadas, {len(hojas)} obtenidas')
            continue
        for i, (ppm, h) in enumerate(zip(hojas, esperado['pdf'][nombre])):
            r = evaluar_pagina(ppm, h, reg['pdf'].get(nombre, {}).get(str(i + 1)))
            if r and r[0] == 'diferencia':
                difs.append(f'{nombre}: página {i + 1}: {r[1]}')
            elif r:
                avisos.append(f'{nombre}: página {i + 1} aceptada con tolerancia ({r[1]})')
    for a in avisos:
        print('  aviso: ' + a)
    return informe(difs, len(nombres), total)


def autoprueba():
    """Pruebas negativas y positivas de la regla, con una página sintética."""
    ancho, alto = 40, 30
    cab = f'P6\n{ancho} {alto}\n255\n'.encode()
    base = bytearray(b'\x80' * (ancho * alto * 3))
    region = [10, 10, 20, 20]  # 100 píxeles: hasta 5 pueden cambiar
    ref = {'tamano_px': [ancho, alto], 'sha256_fuera_de_regiones': hashlib.sha256(cab + tapar(bytes(base), ancho, [region])).hexdigest(),
           'regiones': [{'imagen': 'prueba', 'px': region, 'rgb': base64.b64encode(zlib.compress(recorte(bytes(base), ancho, region))).decode()}]}
    h = hashlib.sha256(cab + bytes(base)).hexdigest()

    def con(cambios):
        b = bytearray(base)
        for x, y, n in cambios:
            b[(y * ancho + x) * 3] += n
        return cab + bytes(b)

    casos = [
        ('idéntica', con([]), None),
        ('1 nivel en 5 píxeles de la región', con([(10 + i, 10, 1) for i in range(5)]), 'aceptada'),
        ('1 nivel en 6 píxeles de la región (más del 5 %)', con([(10 + i, 10, 1) for i in range(6)]), 'diferencia'),
        ('2 niveles en 1 píxel de la región', con([(12, 12, 2)]), 'diferencia'),
        ('1 nivel fuera de la región', con([(0, 0, 1)]), 'diferencia'),
        ('1 nivel justo fuera del borde de la región', con([(20, 15, 1)]), 'diferencia'),
        ('página de otro tamaño', f'P6\n{ancho} {alto + 1}\n255\n'.encode() + bytes(base) + b'\x80' * ancho * 3, 'diferencia'),
    ]
    errores = 0
    for nombre, ppm, esperado in casos:
        r = evaluar_pagina(ppm, h, ref)
        obtenido = r[0] if r else None
        estado = 'bien' if obtenido == esperado else 'MAL'
        errores += estado == 'MAL'
        print(f'  {estado}: {nombre} → {obtenido}')
    r = evaluar_pagina(con([(0, 0, 1)]), h, None)
    errores += not (r and r[0] == 'diferencia')
    print(f'  {"bien" if r and r[0] == "diferencia" else "MAL"}: página sin regiones autorizadas con 1 nivel → {r[0] if r else None}')
    print(f'autoprueba: {len(casos) + 1 - errores}/{len(casos) + 1}')
    return 1 if errores else 0


def main():
    if len(sys.argv) == 2 and sys.argv[1] == 'autoprueba':
        return autoprueba()
    if len(sys.argv) == 6 and sys.argv[1] == 'generar-regiones':
        return generar_regiones(*sys.argv[2:], version_poppler())
    if len(sys.argv) == 5 and sys.argv[1] == 'verificar-multientorno':
        return verificar_multientorno(*sys.argv[2:], version_poppler())
    if len(sys.argv) != 4 or sys.argv[1] not in ('generar', 'comparar', 'verificar'):
        print(__doc__)
        return 2
    modo, x, y = sys.argv[1:]
    poppler = version_poppler()

    if modo == 'generar':
        h = huellas(x)
        json.dump({'identificador': 'referencia-documental-v1', 'herramienta': f'pdftoppm (Poppler) {poppler}',
                   'poppler': poppler, 'ppp': PPP, 'formato': 'PPM RGB, sha256 de los bytes', 'pdf': h},
                  open(y, 'w'), indent=1, ensure_ascii=False)
        print(f'{len(h)} PDF, {sum(map(len, h.values()))} páginas → {y}')
        return 0

    if modo == 'comparar':
        a, b = huellas(x), huellas(y)
        return informe(comparar(a, b), len(a), sum(map(len, a.values())))

    esperado = json.load(open(y))
    if esperado.get('poppler') != poppler or esperado.get('ppp') != PPP:
        print(f'No comparable: la referencia se rasterizó con Poppler {esperado.get("poppler")} a {esperado.get("ppp")} ppp '
              f'y aquí hay Poppler {poppler} a {PPP} ppp. No se aplican tolerancias: compara el contenido con '
              'ReferenciaDocumentalTest o genera las huellas de este entorno con autorización.')
        return 3
    a = huellas(x)
    return informe(comparar(esperado['pdf'], a), len(a), sum(map(len, a.values())))


if __name__ == '__main__':
    sys.exit(main())
