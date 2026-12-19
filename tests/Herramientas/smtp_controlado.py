#!/usr/bin/env python3
"""Fase 8.0.3 · Servidor SMTP controlado de pruebas (permanente).

Reconstruye los servidores de la 6.7.3.1 (127.0.0.1:2601-2614, matriz de
seguridad del transporte, SeguridadSmtpLocalTest) y de la 6.7.5.1
(127.0.0.1:2701-2711, escenarios de recuperación de contraseña) en un solo
programa. Solo usa la biblioteca estándar de Python y el ejecutable openssl
(en Windows sirve el de XAMPP: C:\\xampp\\apache\\bin\\openssl.exe).

Garantías:
  - escucha SOLO en 127.0.0.1; nunca reenvía ni entrega correo;
  - certificados y claves se generan al iniciar en una carpeta temporal de
    pruebas y se borran al detener; ninguna clave privada se versiona;
  - no toca el almacén de certificados del sistema ni ningún php.ini: el PHP
    de las pruebas confía en la CA de pruebas con «php -d openssl.cafile=…»;
  - el registro (transcript JSONL) guarda el puerto, si iba cifrado, la
    dirección y el comando; AUTH, usuario y contraseña quedan enmascarados
    («<usuario oculto>», «<clave oculta>») y del mensaje solo el tamaño.

Uso (desde la carpeta del proyecto):
  python tests/Herramientas/smtp_controlado.py iniciar [--carpeta DIR] [--openssl RUTA] [--latencia-ms N]
  python tests/Herramientas/smtp_controlado.py diagnostico [--carpeta DIR]
  python tests/Herramientas/smtp_controlado.py escenarios

«iniciar» queda en primer plano hasta Ctrl+C (o hasta que exista DIR/detener) e
imprime la ruta de la CA y del transcript. Carpeta por omisión:
storage/framework/testing/smtp-controlado (ignorada por Git).
"""
import argparse
import asyncio
import json
import os
import shutil
import ssl
import subprocess
import sys
import tempfile
import time

HOST = '127.0.0.1'

# puerto: (modo, certificado, descripción). certificado None = sin TLS.
ESCENARIOS = {
    # 6.7.3.1: seguridad del transporte (SeguridadSmtpLocalTest)
    2601: ('sin-starttls', None, 'No ofrece STARTTLS; acepta AUTH y correo en claro (solo con permiso explícito del portal)'),
    2602: ('acepta', 'valido', 'STARTTLS con certificado válido; acepta AUTH y correo'),
    2603: ('starttls-falla', None, 'Anuncia STARTTLS, responde 220 y no negocia TLS'),
    2604: ('acepta', 'no-confiable', 'STARTTLS con certificado autofirmado (no confiable)'),
    2605: ('acepta', 'caducado', 'STARTTLS con certificado caducado'),
    2606: ('acepta', 'otro-nombre', 'STARTTLS con certificado de otro nombre (otro.prueba.test)'),
    2607: ('implicito', 'valido', 'TLS implícito con certificado válido'),
    2608: ('implicito', 'no-confiable', 'TLS implícito con certificado no confiable'),
    2609: ('auth-535', 'valido', 'STARTTLS válido; rechaza la autenticación (535)'),
    2610: ('auth-repite', 'valido', 'STARTTLS válido; rechaza la autenticación repitiendo el usuario en la respuesta'),
    2611: ('ehlo-rechazado', None, 'Rechaza EHLO y acepta HELO (sin extensiones: no hay STARTTLS)'),
    2612: ('rele', None, 'Relé sin cifrar y sin AUTH; acepta correo'),
    2613: ('saludo-rechazado', None, 'Rechaza EHLO y HELO'),
    2614: ('alterna', 'valido', 'Conexiones impares: STARTTLS válido; pares: rechaza EHLO'),
    # 6.7.5.1: recuperación de contraseña (fallos de entrega)
    2701: ('acepta', 'valido', 'Envío aceptado'),
    2702: ('rcpt-501', 'valido', 'RCPT 501 5.1.4 (dirección reservada)'),
    2703: ('rcpt-550', 'valido', 'RCPT 550 5.1.1 (buzón inexistente)'),
    2704: ('rcpt-450', 'valido', 'RCPT 450 4.2.0 (rechazo temporal)'),
    2705: ('auth-535', 'valido', 'Autenticación rechazada'),
    2706: ('mudo', None, 'Acepta la conexión y no responde (tiempo agotado)'),
    2707: ('corta-en-data', 'valido', 'Corta la conexión durante DATA (resultado incierto)'),
    2708: ('acepta', 'no-confiable', 'Certificado no confiable'),
    2709: ('sin-starttls', None, 'No ofrece STARTTLS'),
    2710: ('data-554', 'valido', 'Rechaza el mensaje al final de DATA (554)'),
    2711: ('corta-tras-punto', 'valido', 'Recibe el mensaje completo y corta sin responder (resultado incierto)'),
}
SIN_SERVIDOR = {2699: 'Nadie escucha (servidor inaccesible)'}

CONFIG_OPENSSL = """[req]
distinguished_name = dn
prompt = no
[dn]
CN = smtp.prueba.test
[ext_ca]
basicConstraints = critical,CA:true
keyUsage = critical,keyCertSign,cRLSign
[ext_valido]
basicConstraints = CA:false
subjectAltName = IP:127.0.0.1,DNS:localhost
"""


def carpeta_por_omision():
    raiz = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
    return os.path.join(raiz, 'storage', 'framework', 'testing', 'smtp-controlado')


def buscar_openssl(indicado):
    for c in [indicado, shutil.which('openssl'), r'C:\xampp\apache\bin\openssl.exe']:
        if c and (os.path.isfile(c) or shutil.which(c)):
            return c
    sys.exit('No se encontró openssl. Indica la ruta con --openssl (en XAMPP: C:\\xampp\\apache\\bin\\openssl.exe).')


# --- Certificados sin «openssl ca» ------------------------------------------------
# El «openssl ca» de XAMPP termina con 0xC0000409 en Windows. Los certificados del
# servidor se arman aquí en DER (biblioteca estándar) y solo la FIRMA la hace
# openssl («dgst -sign»), lo que funciona con cualquier compilación. Así también se
# puede dar a un certificado fechas pasadas (el caducado) sin «openssl ca».

def _largo(n):
    if n < 0x80:
        return bytes([n])
    b = n.to_bytes((n.bit_length() + 7) // 8, 'big')
    return bytes([0x80 | len(b)]) + b


def _tlv(etiqueta, contenido):
    return bytes([etiqueta]) + _largo(len(contenido)) + contenido


def _seq(*partes):
    return _tlv(0x30, b''.join(partes))


def _entero(n):
    b = n.to_bytes((n.bit_length() + 8) // 8 or 1, 'big')
    return _tlv(0x02, b)


def _oid(texto):
    n = [int(x) for x in texto.split('.')]
    cuerpo = bytes([40 * n[0] + n[1]])
    for v in n[2:]:
        trozo = [v & 0x7F]
        v >>= 7
        while v:
            trozo.insert(0, 0x80 | (v & 0x7F))
            v >>= 7
        cuerpo += bytes(trozo)
    return _tlv(0x06, cuerpo)


def _nombre(cn):
    return _seq(_tlv(0x31, _seq(_oid('2.5.4.3'), _tlv(0x0C, cn.encode()))))


def _hora(t):
    return _tlv(0x17, time.strftime('%y%m%d%H%M%SZ', time.gmtime(t)).encode())


def _elementos(der):
    """Elementos (bytes completos) de un SEQUENCE DER."""
    i = 1
    n = der[i]
    i += 1
    if n & 0x80:
        k = n & 0x7F
        i += k
    fin = len(der)
    out = []
    while i < fin:
        inicio = i
        i += 1
        n = der[i]
        i += 1
        if n & 0x80:
            k = n & 0x7F
            n = int.from_bytes(der[i:i + k], 'big')
            i += k
        i += n
        out.append(der[inicio:i])
    return out


def _certificado(d, openssl, env, nombre, cn, sans, desde, hasta, serie):
    """Clave nueva + certificado firmado por la CA de pruebas (ca.key / ca.pem)."""
    def run(*args, entrada=None):
        r = subprocess.run([openssl, *args], cwd=d, env=env, capture_output=True, input=entrada)
        if r.returncode:
            shutil.rmtree(d, ignore_errors=True)
            sys.exit(f'openssl {" ".join(args[:2])} falló (código {r.returncode}); certificados borrados.\n'
                     f'{(r.stderr or r.stdout).decode(errors="replace").strip()[-1200:]}')
        return r.stdout

    run('genrsa', '-out', f'{nombre}.key', '2048')
    clave_publica = run('pkey', '-in', f'{nombre}.key', '-pubout', '-outform', 'DER')
    ca_der = run('x509', '-in', 'ca.pem', '-outform', 'DER')
    tbs_ca = _elementos(_elementos(ca_der)[0])
    sujeto_ca = tbs_ca[5] if tbs_ca[0][0] == 0xA0 else tbs_ca[4]

    alg = _seq(_oid('1.2.840.113549.1.1.11'), b'\x05\x00')
    nombres = b''.join(_tlv(0x87, bytes(int(x) for x in v.split('.'))) if t == 'IP' else _tlv(0x82, v.encode()) for t, v in sans)
    extensiones = _tlv(0xA3, _seq(
        _seq(_oid('2.5.29.19'), _tlv(0x01, b'\xff'), _tlv(0x04, _seq())),           # basicConstraints CA:false (crítica)
        _seq(_oid('2.5.29.17'), _tlv(0x04, _tlv(0x30, nombres))),                                 # subjectAltName
    ))
    tbs = _seq(_tlv(0xA0, _entero(2)), _entero(serie), alg, sujeto_ca, _seq(_hora(desde), _hora(hasta)),
               _nombre(cn), clave_publica, extensiones)
    firma = run('dgst', '-sha256', '-sign', 'ca.key', entrada=tbs)
    cert = _seq(tbs, alg, _tlv(0x03, b'\x00' + firma))
    import base64
    pem = '-----BEGIN CERTIFICATE-----\n' + '\n'.join(
        base64.b64encode(cert).decode()[i:i + 64] for i in range(0, len(base64.b64encode(cert)), 64)) + '\n-----END CERTIFICATE-----\n'
    open(os.path.join(d, f'{nombre}.crt'), 'wb').write(pem.encode('ascii'))


def generar_certificados(carpeta, openssl):
    """CA de pruebas y certificados de servidor. Todo en carpeta/certs; nada fuera."""
    d = os.path.join(carpeta, 'certs')
    shutil.rmtree(d, ignore_errors=True)
    os.makedirs(d)
    cnf = os.path.join(d, 'openssl.cnf')
    # En binario y con «\n» (en Windows el modo texto escribiría «\r\n»).
    open(cnf, 'wb').write(CONFIG_OPENSSL.encode('ascii'))
    env = dict(os.environ, OPENSSL_CONF=cnf)

    def run(*args):
        r = subprocess.run([openssl, *args], cwd=d, env=env, capture_output=True, text=True, errors='replace')
        if r.returncode:
            # Sin servidor no sirven: nada de claves sueltas en la carpeta.
            shutil.rmtree(d, ignore_errors=True)
            sys.exit(f'openssl {" ".join(args[:2])} falló (código {r.returncode}); certificados borrados.\n'
                     f'{(r.stderr or r.stdout).strip()[-1200:]}')

    run('req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-keyout', 'ca.key', '-out', 'ca.pem', '-days', '2',
        '-subj', '/CN=CA de pruebas Doc-s Studio (no confiable fuera de las pruebas)', '-config', cnf, '-extensions', 'ext_ca')
    ahora = int(time.time())
    local = [('IP', '127.0.0.1'), ('DNS', 'localhost')]
    _certificado(d, openssl, env, 'valido', '127.0.0.1', local, ahora - 3600, ahora + 2 * 86400, 0x1001)
    _certificado(d, openssl, env, 'otro-nombre', 'otro.prueba.test', [('DNS', 'otro.prueba.test')], ahora - 3600, ahora + 2 * 86400, 0x1002)
    _certificado(d, openssl, env, 'caducado', '127.0.0.1', local, 1577836800, 1577923200, 0x1003)  # 01/01/2020 a 02/01/2020
    run('req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-keyout', 'no-confiable.key', '-out', 'no-confiable.crt', '-days', '2',
        '-subj', '/CN=127.0.0.1', '-config', cnf, '-extensions', 'ext_valido')
    return d


class Servidor:
    def __init__(self, carpeta, certs, latencia, transcript=None):
        self.transcript = os.path.abspath(transcript or os.path.join(carpeta, 'transcript.jsonl'))
        self.certs = certs
        self.latencia = latencia / 1000
        self.conexiones = {}
        open(self.transcript, 'a').close()

    def ctx(self, nombre):
        c = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
        c.load_cert_chain(os.path.join(self.certs, f'{nombre}.crt'), os.path.join(self.certs, f'{nombre}.key'))
        return c

    def registrar(self, puerto, tls, direccion, linea):
        # El archivo puede vaciarse desde la prueba (file_put_contents): se abre en cada línea.
        with open(self.transcript, 'a', encoding='utf-8') as f:
            f.write(json.dumps({'t': round(time.time(), 3), 'puerto': puerto, 'tls': tls, 'dir': direccion, 'linea': linea},
                               ensure_ascii=False) + '\n')

    async def atender(self, reader, writer, puerto):
        modo, cert, _ = ESCENARIOS[puerto]
        n = self.conexiones[puerto] = self.conexiones.get(puerto, 0) + 1
        tls = modo == 'implicito'
        if modo == 'alterna':
            modo = 'acepta' if n % 2 == 1 else 'ehlo-rechazado'
        pendiente = None  # 'usuario', 'clave'

        async def enviar(txt):
            if self.latencia:
                await asyncio.sleep(self.latencia)
            # Si una respuesta repite el usuario (2610), el registro no lo guarda.
            self.registrar(puerto, tls, 'S', txt.replace('usuario-ficticio-6731@prueba.test', '<usuario oculto>'))
            writer.write((txt + '\r\n').encode())
            await writer.drain()

        try:
            if modo == 'mudo':
                await asyncio.sleep(120)
                return
            await enviar('220 smtp.prueba.test ESMTP controlado 8.0.3')
            while True:
                raw = await asyncio.wait_for(reader.readline(), 60)
                if not raw:
                    break
                linea = raw.decode(errors='replace').rstrip('\r\n')
                if pendiente:
                    self.registrar(puerto, tls, 'C', f'<{pendiente} {"oculto" if pendiente == "usuario" else "oculta"}>')
                    if pendiente == 'usuario':
                        pendiente = 'clave'
                        await enviar('334 UGFzc3dvcmQ6')
                    else:
                        pendiente = None
                        await self.resultado_auth(enviar, modo)
                    continue
                cmd = linea.split(' ')[0].upper()
                if cmd == 'AUTH':
                    self.registrar(puerto, tls, 'C', 'AUTH ' + (linea.split(' ')[1].upper() if ' ' in linea else '') + ' <credencial oculta>')
                elif cmd in ('MAIL', 'RCPT'):
                    self.registrar(puerto, tls, 'C', f'{cmd} <dirección oculta>')
                else:
                    self.registrar(puerto, tls, 'C', linea[:60])

                if cmd == 'EHLO':
                    if modo in ('ehlo-rechazado', 'saludo-rechazado'):
                        await enviar('502 5.5.2 EHLO no disponible')
                        continue
                    lineas = ['250-smtp.prueba.test']
                    if not tls and modo not in ('sin-starttls', 'rele'):
                        lineas.append('250-STARTTLS')
                    if modo != 'rele':
                        lineas.append('250-AUTH PLAIN LOGIN')
                    lineas.append('250 8BITMIME')
                    for l in lineas:
                        await enviar(l)
                elif cmd == 'HELO':
                    await enviar('502 5.5.2 HELO no disponible' if modo == 'saludo-rechazado' else '250 smtp.prueba.test')
                elif cmd == 'STARTTLS':
                    if tls or modo in ('sin-starttls', 'rele', 'ehlo-rechazado', 'saludo-rechazado'):
                        await enviar('502 5.5.1 STARTTLS no disponible')
                        continue
                    await enviar('220 2.0.0 Listo para TLS')
                    if modo == 'starttls-falla':
                        writer.write(b'esto no es TLS\r\n')
                        await writer.drain()
                        self.registrar(puerto, tls, 'X', 'STARTTLS sin negociación (a propósito)')
                        writer.transport.abort()
                        return
                    await writer.start_tls(self.ctx(cert))
                    tls = True
                elif cmd == 'AUTH':
                    partes = linea.split(' ')
                    if len(partes) >= 3:  # AUTH PLAIN <credencial>
                        await self.resultado_auth(enviar, modo)
                    elif len(partes) == 2 and partes[1].upper() == 'PLAIN':
                        pendiente = 'clave'
                        await enviar('334 ')
                    else:  # AUTH LOGIN
                        pendiente = 'usuario'
                        await enviar('334 VXNlcm5hbWU6')
                elif cmd == 'RCPT':
                    await enviar({'rcpt-501': '501 5.1.4 Recipient address reserved by RFC 2606',
                                  'rcpt-550': '550 5.1.1 Mailbox does not exist',
                                  'rcpt-450': '450 4.2.0 Mailbox temporarily unavailable'}.get(modo, '250 2.1.5 OK'))
                elif cmd in ('MAIL', 'RSET', 'NOOP'):
                    await enviar('250 2.0.0 OK')
                elif cmd == 'DATA':
                    await enviar('354 Fin con <CRLF>.<CRLF>')
                    tamano = 0
                    while True:
                        l = await reader.readline()
                        if not l or l in (b'.\r\n', b'.\n'):
                            break
                        tamano += len(l)
                        if modo == 'corta-en-data' and tamano > 200:
                            self.registrar(puerto, tls, 'X', 'corte durante DATA')
                            writer.transport.abort()
                            return
                    self.registrar(puerto, tls, 'C', f'<contenido {tamano} bytes>')
                    if modo == 'corta-tras-punto':
                        self.registrar(puerto, tls, 'X', 'corte tras el punto final')
                        writer.transport.abort()
                        return
                    await enviar('554 5.7.1 Message rejected' if modo == 'data-554' else '250 2.0.0 Aceptado')
                elif cmd == 'QUIT':
                    await enviar('221 2.0.0 Adios')
                    break
                else:
                    await enviar('502 5.5.2 No implementado')
        except Exception as e:
            self.registrar(puerto, tls, 'X', type(e).__name__)
        finally:
            try:
                writer.close()
            except Exception:
                pass

    @staticmethod
    async def resultado_auth(enviar, modo):
        if modo in ('auth-535',):
            await enviar('535 5.7.8 Authentication credentials invalid')
        elif modo == 'auth-repite':
            await enviar('535 5.7.8 Authentication failed for usuario-ficticio-6731@prueba.test')
        else:
            await enviar('235 2.7.0 Autenticado')

    async def principal(self, carpeta):
        servidores = []
        for puerto, (modo, cert, _) in ESCENARIOS.items():
            ctx = self.ctx(cert) if modo == 'implicito' else None
            servidores.append(await asyncio.start_server(lambda r, w, p=puerto: self.atender(r, w, p), HOST, puerto, ssl=ctx))
        print(f'listo: {len(servidores)} puertos en {HOST} ({min(ESCENARIOS)}-{max(ESCENARIOS)}); 2699 sin servidor', flush=True)
        print(f'CA de pruebas : {os.path.join(self.certs, "ca.pem")}', flush=True)
        print(f'Transcript    : {self.transcript}', flush=True)
        print('Detener: Ctrl+C, o crear el archivo «detener» en la carpeta.', flush=True)
        detener = os.path.join(carpeta, 'detener')
        while not os.path.exists(detener):
            await asyncio.sleep(0.5)
        for s in servidores:
            s.close()


def iniciar(args):
    carpeta = os.path.abspath(args.carpeta)
    os.makedirs(carpeta, exist_ok=True)
    for f in ('detener',):
        if os.path.exists(os.path.join(carpeta, f)):
            os.remove(os.path.join(carpeta, f))
    certs = generar_certificados(carpeta, buscar_openssl(args.openssl))
    try:
        asyncio.run(Servidor(carpeta, certs, args.latencia_ms, args.transcript).principal(carpeta))
    except KeyboardInterrupt:
        pass
    finally:
        shutil.rmtree(certs, ignore_errors=True)  # claves y certificados no sobreviven al servidor
        print('detenido; certificados y claves borrados', flush=True)


def diagnostico(args):
    """Comprueba cada puerto: saludo y, si corresponde, STARTTLS con la CA de pruebas."""
    ca = os.path.join(os.path.abspath(args.carpeta), 'certs', 'ca.pem')
    import socket
    fallos = 0
    for puerto, (modo, cert, desc) in ESCENARIOS.items():
        if modo == 'mudo':
            print(f'  {puerto} mudo: no se sondea (no responde a propósito)')
            continue
        try:
            s = socket.create_connection((HOST, puerto), timeout=3)
            if modo == 'implicito':
                c = ssl.create_default_context(cafile=ca if os.path.exists(ca) else None)
                try:
                    s = c.wrap_socket(s, server_hostname=HOST)
                    estado = 'TLS válido'
                except ssl.SSLError as e:
                    estado = f'TLS rechazado por el cliente ({e.reason})'
                    s.close()
                    print(f'  {puerto} {modo}: {estado}')
                    continue
            saludo = s.recv(200).decode(errors='replace').strip()
            s.sendall(b'QUIT\r\n')
            s.close()
            print(f'  {puerto} {modo}: {saludo[:40]}')
        except OSError as e:
            fallos += 1
            print(f'  {puerto} {modo}: SIN RESPUESTA ({e})')
    try:
        socket.create_connection((HOST, 2699), timeout=1).close()
        print('  2699: ALGUIEN ESCUCHA (debería estar libre)')
        fallos += 1
    except OSError:
        print('  2699: libre, como se espera')
    print('diagnóstico: ' + ('bien' if not fallos else f'{fallos} problemas'))
    return 1 if fallos else 0


def main():
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = p.add_subparsers(dest='orden', required=True)
    i = sub.add_parser('iniciar')
    i.add_argument('--carpeta', default=carpeta_por_omision())
    i.add_argument('--openssl')
    i.add_argument('--latencia-ms', type=int, default=int(os.environ.get('LATENCIA_MS', '0')))
    i.add_argument('--transcript', default=os.environ.get('SMTP_TRANSCRIPT'),
                   help='archivo JSONL del registro (el mismo que SMTP_TRANSCRIPT de las pruebas); por omisión, CARPETA/transcript.jsonl')
    d = sub.add_parser('diagnostico')
    d.add_argument('--carpeta', default=carpeta_por_omision())
    sub.add_parser('escenarios')
    a = p.parse_args()
    if a.orden == 'iniciar':
        return iniciar(a)
    if a.orden == 'diagnostico':
        return diagnostico(a)
    for puerto, (modo, cert, desc) in {**ESCENARIOS}.items():
        print(f'{puerto}  {modo:18} {cert or "sin TLS":13} {desc}')
    for puerto, desc in SIN_SERVIDOR.items():
        print(f'{puerto}  {"":18} {"":13} {desc}')
    return 0


if __name__ == '__main__':
    sys.exit(main() or 0)
