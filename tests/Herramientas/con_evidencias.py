#!/usr/bin/env python3
"""Fase 8.0.3 (H-8.0.3-01) · Ejecuta una prueba y conserva sus evidencias.

Uso (Linux o Windows, desde la carpeta del proyecto):
    python tests/Herramientas/con_evidencias.py <nombre> [--] <comando y argumentos>
Ejemplo:
    python tests/Herramientas/con_evidencias.py sqlite -- php vendor/bin/phpunit -c phpunit.xml

Deja en storage/framework/testing/evidencias/<AAAAMMDD-HHMMSS>-<nombre>/ (ignorada por Git):
  salida.txt    salida completa (stdout y stderr, en orden)
  codigo.txt    código de salida
  junit.xml     reporte JUnit (si el comando es PHPUnit, se agrega --log-junit)
  fallas.txt    pruebas fallidas o con error, con su traza (leídas del JUnit)
  entorno.json  fecha y hora, sistema, PHP, commit, comando y NOMBRES de las variables DB_/MAIL_/SMTP_
No guarda valores de variables de entorno. Cualquier valor de DB_PASSWORD, MAIL_PASSWORD o
SMTP_*CLAVE* presente en el entorno se reemplaza por «(oculto)» en la salida y en el JUnit.
No cambia el resultado: sale con el mismo código que el comando.
"""
import datetime
import json
import os
import platform
import re
import subprocess
import sys
import xml.etree.ElementTree as ET

# El «--» es opcional: PowerShell 5.1 lo quita al llamar a un programa externo.
argumentos = sys.argv[1:]
if len(argumentos) >= 2 and argumentos[1] == '--':
    del argumentos[1]
if len(argumentos) < 2:
    sys.exit(__doc__)
nombre = re.sub(r'[^a-zA-Z0-9_.-]', '-', argumentos[0])
comando = argumentos[1:]
ahora = datetime.datetime.now().astimezone()
carpeta = os.path.join('storage', 'framework', 'testing', 'evidencias', ahora.strftime('%Y%m%d-%H%M%S') + '-' + nombre)
os.makedirs(carpeta, exist_ok=True)
junit = os.path.join(carpeta, 'junit.xml')
if any('phpunit' in c for c in comando) and not any(c.startswith('--log-junit') for c in comando):
    comando = comando + ['--log-junit', junit]

secretos = [v for k, v in os.environ.items() if v and len(v) >= 3 and (k in ('DB_PASSWORD', 'MAIL_PASSWORD') or (k.startswith('SMTP_') and 'CLAVE' in k))]


def sanear(texto: str) -> str:
    for s in secretos:
        texto = texto.replace(s, '(oculto)')
    return texto


def salida_de(args):
    try:
        return subprocess.run(args, capture_output=True, text=True, timeout=30).stdout.strip()
    except Exception as e:  # noqa: BLE001 - solo informativo
        return f'(no disponible: {type(e).__name__})'


entorno = {
    'nombre': nombre,
    'inicio': ahora.isoformat(timespec='seconds'),
    'sistema': f'{platform.system()} {platform.release()} ({platform.machine()})',
    'python': platform.python_version(),
    'php': salida_de(['php', '-r', 'echo PHP_VERSION;']),
    'commit': salida_de(['git', '--no-optional-locks', 'rev-parse', '--short', 'HEAD']),
    'cambios_sin_commit': len(salida_de(['git', '--no-optional-locks', 'status', '--porcelain']).splitlines()),
    'comando': [sanear(c) for c in comando],
    'variables_presentes': sorted(k for k in os.environ if k.startswith(('DB_', 'MAIL_', 'SMTP_', 'CACHE_', 'APP_ENV'))),
}

with open(os.path.join(carpeta, 'salida.txt'), 'w', encoding='utf-8', newline='\n') as f:
    proceso = subprocess.Popen(comando, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True, encoding='utf-8', errors='replace')
    for linea in proceso.stdout:
        linea = sanear(linea)
        sys.stdout.write(linea)
        f.write(linea)
    codigo = proceso.wait()

entorno['fin'] = datetime.datetime.now().astimezone().isoformat(timespec='seconds')
entorno['codigo'] = codigo
open(os.path.join(carpeta, 'codigo.txt'), 'w').write(f'{codigo}\n')

fallas = []
if os.path.exists(junit):
    texto = sanear(open(junit, encoding='utf-8', errors='replace').read())
    open(junit, 'w', encoding='utf-8').write(texto)
    for caso in ET.fromstring(texto).iter('testcase'):
        for tipo in ('failure', 'error'):
            for nodo in caso.findall(tipo):
                fallas.append(f"[{tipo}] {caso.get('class') or caso.get('classname')}::{caso.get('name')}\n{(nodo.text or '').strip()}\n")
    raiz = ET.fromstring(texto)
    suite = raiz if raiz.tag == 'testsuite' else raiz.find('testsuite')
    if suite is not None:
        entorno['junit'] = {k: suite.get(k) for k in ('tests', 'assertions', 'failures', 'errors', 'skipped', 'time')}
open(os.path.join(carpeta, 'fallas.txt'), 'w', encoding='utf-8').write('\n'.join(fallas) if fallas else 'Sin fallas ni errores en el JUnit.\n')
json.dump(entorno, open(os.path.join(carpeta, 'entorno.json'), 'w', encoding='utf-8'), indent=2, ensure_ascii=False)

print(f'\nEvidencias: {carpeta} (código {codigo}, {len(fallas)} falla(s) en el JUnit)')
sys.exit(codigo)
