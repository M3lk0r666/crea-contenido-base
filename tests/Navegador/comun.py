"""Fase 8.0.1 (T-68) · Utilidades comunes de las pruebas de navegador.

Cada conjunto (autenticacion.py, perfil.py, …) recibe un Contexto y devuelve
resultados. Estados posibles de cada comprobación:
  aprobado  · cumple lo aprobado
  fallido   · no cumple: defecto del portal o de la prueba, se investiga
  conocido  · reproduce un hallazgo ya registrado (se cita su identificador);
              no se oculta ni se da por bueno
  omitido   · no se pudo comprobar en este entorno (se dice por qué)
"""
import base64
import hashlib
import hmac
import os
import shutil
import sqlite3
import struct
import subprocess
import time
from dataclasses import dataclass, field

from playwright.sync_api import expect

CLAVE = 'Clave-De-Prueba-2026'          # solo existe en la base de pruebas
SECRETO_2FA = 'JBSWY3DPEHPK3PXP'         # ficticio, de la base de pruebas
CUENTAS = {
    'admin': 'admin.navegador@ejemplo.test',
    'creador': 'creador.navegador@ejemplo.test',
    'perfil': 'perfil.navegador@ejemplo.test',
    'limite': 'limite.navegador@ejemplo.test',
    'dospasos': 'dospasos.navegador@ejemplo.test',
    'provisional': 'provisional.navegador@ejemplo.test',
    'vencida': 'vencida.navegador@ejemplo.test',
    'foto_perdida': 'foto.perdida@ejemplo.test',
}
ESPERA = 15000  # ms: tope de cada espera de estado, no una pausa


@dataclass
class Resultado:
    conjunto: str
    nombre: str
    estado: str
    detalle: str = ''
    hallazgo: str = ''


@dataclass
class Contexto:
    url: str
    carpeta: str          # carpeta de pruebas (base.sqlite, actual.sqlite, almacen/)
    raiz: str             # raíz del proyecto
    navegador: object
    conjunto: str = ''
    resultados: list = field(default_factory=list)
    errores_js: list = field(default_factory=list)
    externas: list = field(default_factory=list)

    # ---------- registro ----------
    def ok(self, nombre, condicion, detalle=''):
        self.resultados.append(Resultado(self.conjunto, nombre, 'aprobado' if condicion else 'fallido',
                                         '' if condicion else str(detalle)[:300]))
        return bool(condicion)

    def conocido(self, nombre, reproducido, hallazgo, detalle=''):
        """Un hallazgo registrado: si se reproduce, queda como «conocido»; si no, se aprueba."""
        self.resultados.append(Resultado(self.conjunto, nombre, 'conocido' if reproducido else 'aprobado',
                                         str(detalle)[:300], hallazgo if reproducido else ''))

    def omitir(self, nombre, motivo):
        self.resultados.append(Resultado(self.conjunto, nombre, 'omitido', motivo))

    # ---------- datos ----------
    def reponer_base(self):
        """Cada grupo empieza con la base recién preparada: no depende del orden."""
        self._sesiones = {}
        shutil.copyfile(os.path.join(self.carpeta, 'base.sqlite'), os.path.join(self.carpeta, 'actual.sqlite'))
        fotos = os.path.join(self.carpeta, 'almacen', 'app', 'public', 'profile-photos')
        shutil.rmtree(fotos, ignore_errors=True)

    def consulta(self, sql, *args):
        con = sqlite3.connect(os.path.join(self.carpeta, 'actual.sqlite'))
        try:
            return con.execute(sql, args).fetchall()
        finally:
            con.close()

    def token_de_recuperacion(self, correo):
        r = subprocess.run(['php', 'tests/Navegador/preparar.php', 'token', self.carpeta, correo],
                           cwd=self.raiz, capture_output=True, text=True)
        if r.returncode != 0:
            raise RuntimeError(r.stderr[-400:])
        return r.stdout.strip().splitlines()[-1]

    # ---------- navegador ----------
    def sesion(self, cuenta):
        """Inicia sesión una vez y reutiliza las cookies. El límite de inicio de sesión
        cuenta también los accesos correctos (T-69): cinco por minuto por cuenta e IP."""
        if cuenta not in self._sesiones:
            c, pg = self.pagina()
            self.entrar(pg, cuenta)
            self._sesiones[cuenta] = c.storage_state()
            c.close()
        return self._sesiones[cuenta]

    def pagina(self, ancho=1440, alto=900, tema='claro', menu=None, cuenta=None, **opciones):
        if cuenta:
            opciones['storage_state'] = self.sesion(cuenta)
        c = self.navegador.new_context(viewport={'width': ancho, 'height': alto}, **opciones)
        guion = f"try{{if(!sessionStorage.getItem('__tema')){{localStorage.setItem('portal-tema','{tema}');sessionStorage.setItem('__tema','1')}}"
        if menu:
            guion += f"localStorage.setItem('portal-menu','{menu}');"
        c.add_init_script(guion + "}catch(e){}")
        pg = c.new_page()
        pg.set_default_timeout(ESPERA)
        pg.on('pageerror', lambda e: self.errores_js.append(f'{self.conjunto}: {e}'))
        pg.on('request', lambda r: self.externas.append(r.url)
              if not r.url.startswith((self.url, 'data:', 'blob:', 'about:')) else None)
        return c, pg

    def entrar(self, pg, cuenta='admin', clave=CLAVE, esperar_portal=True):
        pg.goto(self.url + '/login')
        pg.get_by_label('Correo electrónico').fill(CUENTAS.get(cuenta, cuenta))
        pg.locator('#campo-password').fill(clave)
        with pg.expect_navigation():
            pg.get_by_role('button', name='Iniciar sesión').click()
        if esperar_portal:
            pg.wait_for_url('**/admin**')
        pg.wait_for_load_state('networkidle')

    def salir(self, pg):
        with pg.expect_navigation():
            pg.evaluate("document.querySelector('form[action$=\"/logout\"]').submit()")
        pg.wait_for_load_state('networkidle')

    @staticmethod
    def totp(secreto=SECRETO_2FA):
        k = base64.b32decode(secreto)
        h = hmac.new(k, struct.pack('>Q', int(time.time() // 30)), hashlib.sha1).digest()
        o = h[-1] & 15
        return '%06d' % ((struct.unpack('>I', h[o:o + 4])[0] & 0x7fffffff) % 1000000)

    @staticmethod
    def esperar_totp_estable():
        """Evita escribir un código a punto de caducar (quedan < 5 s de su ventana)."""
        if 30 - time.time() % 30 < 5:
            time.sleep(30 - time.time() % 30 + 0.5)


def visible(locator):
    try:
        return locator.first.is_visible()
    except Exception:
        return False


__all__ = ['Contexto', 'Resultado', 'CUENTAS', 'CLAVE', 'expect', 'visible']
