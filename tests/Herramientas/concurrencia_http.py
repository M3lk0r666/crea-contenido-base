#!/usr/bin/env python3
"""Fase 8.0.3 (T-69, H-8.0.3-05) · Solicitudes HTTP concurrentes reales contra POST /login.

`concurrencia_limitador.php` comprueba los INCREMENTOS concurrentes del contador. Esta
herramienta comprueba la ADMISIÓN: cuántas solicitudes simultáneas se procesan antes de que
los límites respondan 429, y que las que no pudieron tomar un bloqueo («ocupado», registrado
en el log como «Limitador ocupado…») se distinguen de las rechazadas por límite.

Solo Linux (el servidor de PHP necesita PHP_CLI_SERVER_WORKERS, que Windows no admite) y solo
contra la base de pruebas: se niega si DB_CONNECTION no es mysql o DB_DATABASE no es
«crea_contenido_pruebas». Rehace esa base con migrate:fresh (como hace PHPUnit), crea cuentas
ficticias, sirve el portal en 127.0.0.1 con caché y sesiones en la base, y al terminar deja el
esquema sin datos. No lee el .env habitual: APP_KEY y el resto se pasan por el entorno.

Escenarios (cada ronda, con contadores vacíos salvo lo que se indique):
  A  20 fallos simultáneos, misma cuenta e IP ............... procesadas ≤ 5
  B  4 fallos previos y 20 accesos correctos simultáneos .... entradas ≤ 1
  C  4 fallos previos de OTRA ventana de solicitudes
     (solo el contador de fallos en 4) y 20 fallos ........... contraseñas validadas ≤ 1
  D  20 cuentas distintas, una solicitud cada una ............ 20 procesadas, 0 ocupadas
  E  misma cuenta desde 20 IP distintas (127.0.0.x) ......... 20 procesadas, 0 ocupadas
  F  20 accesos correctos simultáneos ....................... entradas 1..5 (no se rechaza todo)
  G  2FA: 3 fallos y 20 contraseñas correctas simultáneas ... ≤ 2 desafíos; fallos sigue en 3;
     el segundo paso completado lo deja en 0 y no toca las solicitudes
Informativos (auditoría H-8.0.3-07, sin criterio; no están en la lista por omisión):
  Q  20 solicitudes de recuperación simultáneas del mismo correo (límite 3 cada 15 min por correo)
  R  20 restablecimientos simultáneos desde la misma IP (límite 10 por minuto)

Uso: DB_CONNECTION=mysql DB_DATABASE=crea_contenido_pruebas DB_USERNAME=… DB_PASSWORD=… \\
     python3 tests/Herramientas/concurrencia_http.py [rondas=5] [clientes=20] [escenarios=ABCDEFG]
Salida: 0 todo dentro de los límites · 1 algún escenario fuera · 2 entorno no permitido.
"""
import base64
import hashlib
import hmac
import http.client
import json
import os
import platform
import re
import socket
import struct
import subprocess
import sys
import threading
import time
import urllib.parse

RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
PUERTO = 8131
CORREO = 'concurrencia.http@ejemplo.test'
CORREO_2FA = 'concurrencia.2fa@ejemplo.test'
CLAVE = 'Clave-Ficticia-Concurrencia-1'
REGISTRO = os.path.join(RAIZ, 'storage', 'logs', 'laravel.log')
rondas = int(sys.argv[1]) if len(sys.argv) > 1 else 5
clientes = int(sys.argv[2]) if len(sys.argv) > 2 else 20
escenarios = sys.argv[3] if len(sys.argv) > 3 else 'ABCDEFG'

if platform.system() == 'Windows':
    print('Solo Linux: en Windows el servidor de PHP atiende de a una solicitud (GUIA §18).', file=sys.stderr)
    sys.exit(2)
if os.environ.get('DB_CONNECTION') != 'mysql' or os.environ.get('DB_DATABASE') != 'crea_contenido_pruebas':
    print('Solo con DB_CONNECTION=mysql y DB_DATABASE=crea_contenido_pruebas.', file=sys.stderr)
    sys.exit(2)

ENTORNO = dict(os.environ, APP_ENV='local', APP_DEBUG='false', APP_URL=f'http://127.0.0.1:{PUERTO}',
               APP_KEY='base64:Q29uY3VycmVuY2lhLWh0dHAtY2xhdmUtZmljdGljaWE=',
               CACHE_STORE='database', SESSION_DRIVER='database', QUEUE_CONNECTION='sync', MAIL_MAILER='array',
               LOG_CHANNEL='single', LOG_LEVEL='warning', PHP_CLI_SERVER_WORKERS=str(max(8, clientes)))


def artisan(*args):
    r = subprocess.run(['php', 'artisan', *args, '--no-ansi'], cwd=RAIZ, env=ENTORNO, capture_output=True, text=True, timeout=600)
    if r.returncode != 0:
        print(r.stdout + r.stderr, file=sys.stderr)
        sys.exit(2)
    return r.stdout


def tinker(php):
    return artisan('tinker', '--execute', php).strip().splitlines()[-1] if php else ''


def peticion(metodo, ruta, cuerpo=None, cookies='', ip='127.0.0.1'):
    c = http.client.HTTPConnection('127.0.0.1', PUERTO, timeout=60, source_address=(ip, 0))
    cab = {'Cookie': cookies, 'Accept': 'text/html'}
    if cuerpo is not None:
        cab['Content-Type'] = 'application/x-www-form-urlencoded'
    c.request(metodo, ruta, urllib.parse.urlencode(cuerpo) if cuerpo else None, cab)
    r = c.getresponse()
    datos = r.read().decode(errors='replace')
    galletas = '; '.join(v.split(';', 1)[0] for k, v in r.getheaders() if k.lower() == 'set-cookie')
    c.close()
    return r.status, datos, galletas, dict((k.lower(), v) for k, v in r.getheaders())


def unir(anteriores, nuevas):
    d = dict(p.split('=', 1) for p in anteriores.split('; ') if '=' in p)
    d.update(dict(p.split('=', 1) for p in nuevas.split('; ') if '=' in p))
    return '; '.join(f'{k}={v}' for k, v in d.items())


def cliente_preparado(ip='127.0.0.1'):
    _, html, galletas, _ = peticion('GET', '/login', ip=ip)
    return re.search(r'name="_token" value="([^"]+)"', html).group(1), galletas


def rafaga(envios):
    """envios: lista de (correo, clave, ip). Todos los clientes preparan su sesión y envían a la vez."""
    preparados = [cliente_preparado(ip) for _, _, ip in envios]
    barrera = threading.Barrier(len(envios))
    salidas = [None] * len(envios)

    def lanzar(i):
        correo, clave, ip = envios[i]
        token, galletas = preparados[i]
        barrera.wait()
        estado, _, nuevas, cab = peticion('POST', '/login', {'_token': token, 'email': correo, 'password': clave}, galletas, ip)
        salidas[i] = (estado, cab.get('location', ''), unir(galletas, nuevas))

    hilos = [threading.Thread(target=lanzar, args=(i,)) for i in range(len(envios))]
    for h in hilos:
        h.start()
    for h in hilos:
        h.join()
    return salidas


def fallar_en_serie(correo, n):
    for _ in range(n):
        t, g = cliente_preparado()
        peticion('POST', '/login', {'_token': t, 'email': correo, 'password': 'equivocada'}, g)


def limpiar():
    tinker("DB::table('cache')->delete(); DB::table('cache_locks')->delete(); DB::table('sessions')->delete(); echo 'ok';")


def contadores(correo):
    php = ("$c = App\\Support\\ClavesDeLimitador::class; $r = app(Illuminate\\Cache\\RateLimiter::class);"
           f"echo json_encode(['fallos' => $r->attempts($c::correoEIp('login-fallos', '{correo}', '127.0.0.1')),"
           f"'solicitudes' => $r->attempts(md5('login'.$c::correoEIp('login-solicitudes', '{correo}', '127.0.0.1'))),"
           "'bloqueos_vivos' => DB::table('cache_locks')->count()]);")
    return json.loads(tinker(php))


def ocupadas_desde(posicion):
    if not os.path.exists(REGISTRO):
        return 0
    with open(REGISTRO, encoding='utf-8', errors='replace') as f:
        f.seek(posicion)
        return f.read().count('Limitador ocupado')


def posicion_registro():
    return os.path.getsize(REGISTRO) if os.path.exists(REGISTRO) else 0


def totp(secreto_b32, t=None):
    clave = base64.b32decode(secreto_b32 + '=' * (-len(secreto_b32) % 8))
    contador = int((t or time.time()) // 30)
    h = hmac.new(clave, struct.pack('>Q', contador), hashlib.sha1).digest()
    o = h[-1] & 0x0F
    return f'{(struct.unpack(">I", h[o:o + 4])[0] & 0x7FFFFFFF) % 1000000:06d}'


def rafaga_formulario(ruta_get, ruta_post, campos, n):
    preparados = []
    for _ in range(n):
        _, html, galletas, _ = peticion('GET', ruta_get)
        preparados.append((re.search(r'name="_token" value="([^"]+)"', html).group(1), galletas))
    barrera = threading.Barrier(n)
    salidas = [None] * n

    def lanzar(i):
        token, galletas = preparados[i]
        barrera.wait()
        estado, _, _, cab = peticion('POST', ruta_post, dict(campos, _token=token), galletas)
        salidas[i] = (estado, cab.get('location', ''), '')

    hilos = [threading.Thread(target=lanzar, args=(i,)) for i in range(n)]
    for h in hilos:
        h.start()
    for h in hilos:
        h.join()
    return salidas


def clasificar(salidas):
    return {
        'procesadas': sum(1 for s in salidas if s[0] == 302),
        'entradas': sum(1 for s in salidas if s[0] == 302 and s[1].endswith('/admin')),
        'desafios': sum(1 for s in salidas if s[0] == 302 and s[1].endswith('/two-factor-challenge')),
        'rechazos_429': sum(1 for s in salidas if s[0] == 429),
        'otros': sum(1 for s in salidas if s[0] not in (302, 429)),
        'codigos_otros': sorted(s[0] for s in salidas if s[0] not in (302, 429)),
    }


artisan('migrate:fresh', '--force')
secreto_2fa = tinker(
    "$g = new PragmaRX\\Google2FA\\Google2FA; $s = $g->generateSecretKey();"
    f"App\\Models\\User::factory()->create(['email' => '{CORREO}', 'password' => Hash::make('{CLAVE}')]);"
    f"App\\Models\\User::factory()->create(['email' => '{CORREO_2FA}', 'password' => Hash::make('{CLAVE}'), 'two_factor_secret' => encrypt($s), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()]);"
    f"foreach (range(1, {clientes}) as $i) {{ App\\Models\\User::factory()->create(['email' => \"cuenta{{$i}}.concurrencia@ejemplo.test\", 'password' => Hash::make('{CLAVE}')]); }}"
    "echo $s;")
os.makedirs(os.path.dirname(REGISTRO), exist_ok=True)
servidor = subprocess.Popen(['php', '-S', f'127.0.0.1:{PUERTO}', os.path.join(RAIZ, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
                            cwd=os.path.join(RAIZ, 'public'), env=ENTORNO, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
resultados, mal = [], 0
try:
    for _ in range(100):
        try:
            socket.create_connection(('127.0.0.1', PUERTO), 1).close()
            break
        except OSError:
            time.sleep(0.1)
    for ronda in range(1, rondas + 1):
        for e in escenarios:
            limpiar()
            pos = posicion_registro()
            fila = {'ronda': ronda, 'escenario': e, 'clientes': clientes}
            if e == 'A':
                c = clasificar(rafaga([(CORREO, 'equivocada', '127.0.0.1')] * clientes))
                k = contadores(CORREO)
                ok = c['procesadas'] <= 5 and c['entradas'] == 0 and c['otros'] == 0 and k['fallos'] == c['procesadas'] and k['solicitudes'] == c['procesadas']
            elif e == 'B':
                fallar_en_serie(CORREO, 4)
                c = clasificar(rafaga([(CORREO, CLAVE, '127.0.0.1')] * clientes))
                k = contadores(CORREO)
                ok = c['entradas'] <= 1 and c['procesadas'] <= 1 and c['otros'] == 0 and k['solicitudes'] == 4 + c['procesadas']
            elif e == 'C':
                tinker("$r = app(Illuminate\\Cache\\RateLimiter::class);"
                       f"foreach (range(1, 4) as $i) {{ $r->hit(App\\Support\\ClavesDeLimitador::correoEIp('login-fallos', '{CORREO}', '127.0.0.1'), 60); }} echo 'ok';")
                c = clasificar(rafaga([(CORREO, 'equivocada', '127.0.0.1')] * clientes))
                k = contadores(CORREO)
                # Solo 1 contraseña más debe validarse (queda 1 fallo permitido); las demás admitidas se bloquean por fallos.
                ok = c['procesadas'] <= 1 and k['fallos'] == 4 + c['procesadas'] and c['otros'] == 0
            elif e == 'D':
                c = clasificar(rafaga([(f'cuenta{i}.concurrencia@ejemplo.test', 'equivocada', '127.0.0.1') for i in range(1, clientes + 1)]))
                ok = c['procesadas'] == clientes and c['otros'] == 0
            elif e == 'E':
                c = clasificar(rafaga([(CORREO, 'equivocada', f'127.0.0.{10 + i}') for i in range(clientes)]))
                ok = c['procesadas'] == clientes and c['otros'] == 0
            elif e == 'F':
                c = clasificar(rafaga([(CORREO, CLAVE, '127.0.0.1')] * clientes))
                k = contadores(CORREO)
                ok = 1 <= c['entradas'] <= 5 and c['entradas'] == c['procesadas'] and k['fallos'] == 0 and c['otros'] == 0
            elif e == 'G':
                fallar_en_serie(CORREO_2FA, 3)
                salidas = rafaga([(CORREO_2FA, CLAVE, '127.0.0.1')] * clientes)
                c = clasificar(salidas)
                k1 = contadores(CORREO_2FA)
                ok = c['desafios'] <= 2 and c['entradas'] == 0 and k1['fallos'] == 3 and c['otros'] == 0
                # Completar el segundo paso con una de las sesiones desafiadas.
                desafiada = next((s for s in salidas if s[1].endswith('/two-factor-challenge')), None)
                if desafiada:
                    _, html, nuevas, _ = peticion('GET', '/two-factor-challenge', cookies=desafiada[2])
                    galletas = unir(desafiada[2], nuevas)
                    token = re.search(r'name="_token" value="([^"]+)"', html).group(1)
                    estado, _, _, cab = peticion('POST', '/two-factor-challenge', {'_token': token, 'code': totp(secreto_2fa)}, galletas)
                    k2 = contadores(CORREO_2FA)
                    fila['segundo_paso'] = {'estado': estado, 'destino': cab.get('location', '')[-6:], 'fallos_despues': k2['fallos'], 'solicitudes_despues': k2['solicitudes']}
                    ok = ok and estado == 302 and cab.get('location', '').endswith('/admin') and k2['fallos'] == 0 and k2['solicitudes'] == k1['solicitudes']
                else:
                    ok = False
                fila['fallos_tras_rafaga'] = k1['fallos']
            elif e == 'Q':
                c = clasificar(rafaga_formulario('/forgot-password', '/forgot-password', {'email': CORREO}, clientes))
                fila['informativo'] = 'límite 3 por correo cada 15 min'
                ok = True
            elif e == 'R':
                c = clasificar(rafaga_formulario('/reset-password/token-ficticio', '/reset-password',
                                                 {'token': 'token-ficticio', 'email': CORREO, 'password': 'Nueva-Clave-Ficticia-9', 'password_confirmation': 'Nueva-Clave-Ficticia-9'}, clientes))
                fila['informativo'] = 'límite 10 por minuto por IP'
                ok = True
            fila.update(c)
            fila['ocupadas_en_registro'] = ocupadas_desde(pos)
            fila['bloqueos_vivos'] = contadores(CORREO)['bloqueos_vivos']
            ok = ok and fila['bloqueos_vivos'] == 0 and (e not in 'DE' or fila['ocupadas_en_registro'] == 0)
            fila['ok'] = ok
            mal += not ok
            resultados.append(fila)
            print(json.dumps(fila, ensure_ascii=False), flush=True)
finally:
    servidor.terminate()
    servidor.wait(10)
    artisan('migrate:fresh', '--force')  # deja el esquema sin datos, como lo deja PHPUnit

resumen = {}
for r in resultados:
    s = resumen.setdefault(r['escenario'], {'corridas': 0, 'ok': 0, 'max_procesadas': 0, 'max_entradas': 0, 'ocupadas': 0})
    s['corridas'] += 1
    s['ok'] += r['ok']
    s['max_procesadas'] = max(s['max_procesadas'], r['procesadas'])
    s['max_entradas'] = max(s['max_entradas'], r['entradas'])
    s['ocupadas'] += r['ocupadas_en_registro']
print('RESUMEN ' + json.dumps(resumen, ensure_ascii=False))
print(f'{len(resultados) - mal}/{len(resultados)} escenarios dentro de los límites')
sys.exit(1 if mal else 0)
