"""Autenticación: inicio y cierre de sesión, errores, límite, recuperación,
restablecimiento, confirmación, dos pasos, contraseña provisional, temas,
teclado y celular. Sustituye a acceso675 (recorridos y matriz)."""
from comun import CLAVE, CUENTAS, expect, visible

PRIMER = ("window.__primer=null;new MutationObserver(function(m,o){if(document.body&&window.__primer===null){"
          "window.__primer=document.documentElement.classList.contains('dark');o.disconnect();}})"
          ".observe(document,{childList:true,subtree:true});")
MEDIR = """() => { const f = document.querySelector('main form'); const fr = [...document.querySelectorAll('[data-frase]')].filter(e => e.offsetParent !== null);
  const panel = document.querySelector('aside'); return {h1: document.querySelectorAll('h1').length,
  desborde: document.documentElement.scrollWidth - document.documentElement.clientWidth, oscuro: document.documentElement.classList.contains('dark'),
  form: f ? f.getBoundingClientRect().top + scrollY : null, frase: fr.length ? fr[0].getBoundingClientRect().top + scrollY : null,
  panel: !!panel && getComputedStyle(panel).display !== 'none'} }"""
ORDEN = """() => [...document.querySelectorAll('a[href],button,input:not([type=hidden]),select,textarea,[tabindex]')]
  .filter(e => e.offsetParent !== null && e.tabIndex >= 0)
  .map(e => e.id || (e.hasAttribute('data-ver-contrasena') ? 'ver' : e.textContent.trim().replace(/\\s+/g, ' ')))"""


def enviar(pg):
    with pg.expect_navigation():
        pg.locator('main form button[type=submit]').first.click()
    pg.wait_for_load_state('networkidle')


def ejecutar(ctx):
    u = ctx.url

    # --- Inicio de sesión correcto, incorrecto y validación
    c, pg = ctx.pagina()
    pg.goto(u + '/login')
    ctx.ok('Login: título y marca', pg.title() == 'Iniciar sesión | Doc’s Studio', pg.title())
    pg.locator('main form button[type=submit]').click()
    ctx.ok('Campos vacíos: validación nativa, sin enviar', '/login' in pg.url and pg.evaluate(
        "!document.querySelector('#campo-email').checkValidity()"))
    pg.locator('#campo-email').fill('no-es-correo')
    pg.locator('#campo-password').fill('x')
    pg.locator('main form button[type=submit]').click()
    ctx.ok('Correo con formato inválido: validación nativa', pg.evaluate("!document.querySelector('#campo-email').checkValidity()"))
    pg.locator('#campo-email').fill(CUENTAS['creador'])
    pg.locator('#campo-password').fill('equivocada')
    enviar(pg)
    texto = pg.inner_text('main')
    ctx.ok('Credenciales incorrectas: mensaje genérico', 'no coinciden' in texto, texto[:120])
    ctx.ok('Credenciales incorrectas: foco en el resumen del error', pg.evaluate("document.activeElement.hasAttribute('data-aviso-error')"))
    ctx.ok('Credenciales incorrectas: contraseña vacía y correo conservado',
           pg.input_value('#campo-password') == '' and pg.input_value('#campo-email') == CUENTAS['creador'])
    ctx.ok('Error asociado al campo (aria-invalid, aria-describedby)',
           pg.get_attribute('#campo-email', 'aria-invalid') == 'true'
           and pg.get_attribute('#campo-email', 'aria-describedby') == 'campo-email-error')
    pg.locator('#campo-email').fill('nadie@ejemplo.test')
    pg.locator('#campo-password').fill('equivocada')
    enviar(pg)
    ctx.ok('Cuenta inexistente: el mismo mensaje', 'no coinciden' in pg.inner_text('main'))

    # Mostrar contraseña con ratón y teclado
    pg.goto(u + '/login')
    pg.locator('#campo-password').fill('Clave-escrita')
    ver = pg.locator('[data-ver-contrasena="campo-password"]')
    ctx.ok('Contraseña oculta al inicio', pg.get_attribute('#campo-password', 'type') == 'password')
    ver.click()
    ctx.ok('Mostrar contraseña: tipo texto, mismo valor, aria-pressed',
           pg.get_attribute('#campo-password', 'type') == 'text' and pg.input_value('#campo-password') == 'Clave-escrita'
           and ver.get_attribute('aria-pressed') == 'true')
    ver.focus()
    pg.keyboard.press('Enter')
    ctx.ok('Teclado: Enter en el botón alterna sin enviar', pg.get_attribute('#campo-password', 'type') == 'password' and '/login' in pg.url)
    pg.keyboard.press('Space')
    ctx.ok('Teclado: Espacio alterna', pg.get_attribute('#campo-password', 'type') == 'text')

    # Selector de tema y frase editorial (6.7.5)
    pg.goto(u + '/login')
    frase0 = pg.get_attribute('main [data-frase]', 'data-frase')
    pg.locator('#campo-email').fill(CUENTAS['creador'])
    pg.locator('#campo-password').fill('Clave-escrita')
    pg.locator('#cambiar-tema').click()
    ctx.ok('Selector de tema: no envía ni borra los campos', '/login' in pg.url and pg.input_value('#campo-email') == CUENTAS['creador']
           and pg.input_value('#campo-password') == 'Clave-escrita')
    ctx.ok('Selector de tema: la frase no cambia', pg.get_attribute('main [data-frase]', 'data-frase') == frase0)
    ctx.ok('Selector de tema: aria-pressed y tooltip', pg.get_attribute('#cambiar-tema', 'aria-pressed') == 'true'
           and pg.get_attribute('#cambiar-tema', 'data-tip') == 'Cambiar a modo claro')
    ctx.ok('La contraseña escrita no se guarda en el navegador', not any(
        'Clave-escrita' in (pg.evaluate(f"localStorage.getItem({k!r})") or '') for k in pg.evaluate('Object.keys(localStorage)'))
        and 'Clave-escrita' not in pg.evaluate('JSON.stringify(sessionStorage)'))
    pg.locator('#cambiar-tema').click()
    frases = []
    for ruta in ('/login', '/forgot-password', '/login', '/forgot-password', '/login'):
        pg.goto(u + ruta)
        frases.append(pg.get_attribute('main [data-frase]', 'data-frase'))
    ctx.ok('La frase cambia al navegar y nunca repite la inmediata anterior',
           all(frases[i] != frases[i + 1] for i in range(len(frases) - 1)) and len(set(frases)) >= 3, frases)

    # Correcto y cierre de sesión
    ctx.entrar(pg, 'creador')
    ctx.ok('Inicio de sesión correcto lleva al portal', '/admin' in pg.url, pg.url)
    ctx.salir(pg)
    ctx.ok('Cerrar sesión: el portal vuelve a pedir acceso', pg.goto(u + '/admin') and '/login' in pg.url, pg.url)
    c.close()

    # --- Orden de tabulación (comportamiento aprobado en la 6.7.5 y la 6.7.7, en orden del documento)
    for tema in ('claro', 'oscuro'):
        c, pg = ctx.pagina(tema=tema)
        pg.goto(u + '/login')
        orden = pg.evaluate(ORDEN)
        aprobado = ['cambiar-tema', 'campo-email', 'campo-password', 'ver', 'remember_me', '¿Olvidaste tu contraseña?', 'Iniciar sesión']
        sub = [o for o in orden if o in aprobado]
        marcas = [i for i, o in enumerate(orden) if o == 'Doc’s Studio']
        ctx.ok(f'{tema}: orden aprobado del formulario', sub == aprobado, orden)
        ctx.ok(f'{tema}: la marca antes del selector de tema y «Volver al inicio» al final',
               bool(marcas) and max(marcas) < orden.index('cambiar-tema') and orden[-1] == 'Volver al inicio', orden)
        # El orden del documento es el del teclado: Tab desde cada control lleva al siguiente.
        pg.locator('#cambiar-tema').focus()
        recorrido = ['cambiar-tema']
        for _ in range(6):
            pg.keyboard.press('Tab')
            recorrido.append(pg.evaluate("document.activeElement.id || (document.activeElement.hasAttribute('data-ver-contrasena') ? 'ver' : document.activeElement.textContent.trim())"))
        ctx.ok(f'{tema}: Tab recorre el formulario en ese orden', recorrido == aprobado, recorrido)
        pg.locator('#campo-email').focus()
        ctx.ok(f'{tema}: foco visible en el campo', pg.evaluate(
            "(() => { const s = getComputedStyle(document.activeElement); return s.boxShadow !== 'none' || s.outlineStyle !== 'none' })()"))
        c.close()

    # --- Límite de intentos (T-65; 8.0.3, T-69): 5 fallos permitidos, el 6.º bloqueado con el aviso en Login
    c, pg = ctx.pagina()
    pg.goto(u + '/login')
    rechazos = 0
    for _ in range(5):
        pg.locator('#campo-email').fill(CUENTAS['limite'])
        pg.locator('#campo-password').fill('equivocada')
        enviar(pg)
        rechazos += 'no coinciden' in pg.inner_text('main')
    ctx.ok('Límite: los 5 primeros intentos son rechazos normales', rechazos == 5, rechazos)
    mensaje = 'Demasiados intentos de inicio de sesión. Espera unos instantes antes de volver a intentarlo.'
    for tema in ('claro', 'oscuro'):
        # El 6.º intento (claro) y el 7.º (oscuro) siguen bloqueados aunque la clave sea correcta.
        pg.evaluate(f"localStorage.setItem('portal-tema','{tema}')")
        pg.locator('#campo-email').fill(CUENTAS['limite'])
        pg.locator('#campo-password').fill(CLAVE)
        with pg.expect_response(lambda r: r.url.endswith('/login') and r.request.method == 'POST') as resp:
            pg.locator('main form button[type=submit]').click()
        pg.wait_for_load_state('networkidle')
        aviso = pg.locator('[data-bloqueo]')
        ctx.ok(f'Límite ({tema}): responde 429 con Retry-After, sin entrar',
               resp.value.status == 429 and resp.value.header_value('retry-after') is not None and '/admin' not in pg.url,
               resp.value.status)
        ctx.ok(f'Límite ({tema}): el aviso de Login dice el mensaje aprobado (T-69)',
               aviso.count() == 1 and aviso.is_visible() and aviso.inner_text().strip() == mensaje, aviso.inner_text() if aviso.count() else '')
        ctx.ok(f'Límite ({tema}): sin «no coinciden» y con el formulario disponible',
               'no coinciden' not in pg.inner_text('main') and pg.locator('#campo-email').is_visible())
        ctx.ok(f'Límite ({tema}): tema aplicado', pg.evaluate("document.documentElement.classList.contains('dark')") == (tema == 'oscuro'))
        ctx.ok(f'Límite ({tema}): el aviso usa los tokens de error (fondo y texto distintos)', pg.evaluate(
            "(() => { const s = getComputedStyle(document.querySelector('[data-bloqueo]')); return s.backgroundColor !== s.color && s.backgroundColor !== 'rgba(0, 0, 0, 0)' })()"))
    c.close()

    # --- Recuperación y restablecimiento (correo en «array»: no sale nada)
    c, pg = ctx.pagina()
    pg.goto(u + '/forgot-password')
    ctx.ok('Recuperar: título', pg.title() == 'Recuperar contraseña | Doc’s Studio', pg.title())
    pg.locator('#campo-email').fill(CUENTAS['creador'])
    enviar(pg)
    con_cuenta = pg.inner_text('main')
    pg.goto(u + '/forgot-password')
    pg.locator('#campo-email').fill('nadie@ejemplo.test')
    enviar(pg)
    sin_cuenta = pg.inner_text('main')
    ctx.ok('Recuperar: el mismo mensaje con y sin cuenta (T-60a)',
           'Si existe una cuenta asociada' in con_cuenta and con_cuenta == sin_cuenta)
    with pg.expect_navigation():
        pg.locator('main a[href$="/login"]').first.click()
    ctx.ok('Recuperar → regreso a Login', '/login' in pg.url)

    token = ctx.token_de_recuperacion(CUENTAS['creador'])
    restablecer = f'{u}/reset-password/{token}?email={CUENTAS["creador"]}'
    pg.goto(restablecer)
    ctx.ok('Restablecer: el token solo está en el campo oculto', pg.content().count(token) == 1)
    pg.locator('#campo-password').fill('Nueva-Clave-2026')
    pg.locator('#campo-password-confirmation').fill('Distinta-2026')
    enviar(pg)
    ctx.ok('Restablecer: confirmación distinta', 'no coincide' in pg.inner_text('main') or 'confirmación' in pg.inner_text('main').lower())
    pg.locator('#campo-password').fill('corta')
    pg.locator('#campo-password-confirmation').fill('corta')
    enviar(pg)
    ctx.ok('Restablecer: mínimo de 8 caracteres', '8' in pg.inner_text('main'))
    pg.goto(f'{u}/reset-password/token-inventado?email={CUENTAS["creador"]}')
    pg.locator('#campo-password').fill('Nueva-Clave-2026')
    pg.locator('#campo-password-confirmation').fill('Nueva-Clave-2026')
    enviar(pg)
    neutro = 'El enlace de restablecimiento no es válido o ha expirado. Solicita uno nuevo para continuar.'
    con_cuenta = pg.inner_text('main')
    ctx.ok('Restablecer: token inválido → mensaje neutro (H-8.0.3-03)', neutro in con_cuenta and 'inválido.' not in con_cuenta)
    pg.goto(f'{u}/reset-password/token-inventado?email=nadie@ejemplo.test')
    pg.locator('#campo-password').fill('Nueva-Clave-2026')
    pg.locator('#campo-password-confirmation').fill('Nueva-Clave-2026')
    enviar(pg)
    ctx.ok('Restablecer: sin cuenta, el mismo texto que con cuenta (H-8.0.3-03)', pg.inner_text('main') == con_cuenta)
    pg.goto(restablecer)
    # H-8.0.3-06: el correo escrito con mayúsculas y espacios también encuentra la cuenta (base SQLite del arnés).
    pg.locator('#campo-email').fill('  ' + CUENTAS['creador'].upper() + ' ')
    pg.locator('#campo-password').fill('Nueva-Clave-2026')
    pg.locator('#campo-password-confirmation').fill('Nueva-Clave-2026')
    enviar(pg)
    ctx.ok('Restablecer correcto (correo en mayúsculas, H-8.0.3-06) → Login con aviso', '/login' in pg.url and 'restablecida' in pg.inner_text('main'))
    pg.goto(restablecer)
    pg.locator('#campo-password').fill('Otra-Clave-2026')
    pg.locator('#campo-password-confirmation').fill('Otra-Clave-2026')
    enviar(pg)
    ctx.ok('Restablecer: un token usado no sirve otra vez (mensaje neutro)', neutro in pg.inner_text('main'))
    ctx.entrar(pg, 'creador', 'Nueva-Clave-2026')
    ctx.ok('Entrar con la contraseña restablecida', '/admin' in pg.url)

    for tema, ancho in (('oscuro', 1440), ('claro', 390), ('oscuro', 390)):
        c2, p2 = ctx.pagina(ancho=ancho, alto=844 if ancho < 600 else 900, tema=tema)
        p2.goto(f'{u}/reset-password/token-inventado?email=nadie@ejemplo.test')
        p2.locator('#campo-password').fill('Nueva-Clave-2026')
        p2.locator('#campo-password-confirmation').fill('Nueva-Clave-2026')
        enviar(p2)
        aviso = p2.locator('[data-aviso-error]')
        ctx.ok(f'Restablecer ({tema}, {ancho} px): aviso neutro con el componente de error',
               aviso.count() == 1 and neutro in aviso.inner_text()
               and p2.evaluate("document.documentElement.classList.contains('dark')") == (tema == 'oscuro'))
        ctx.ok(f'Restablecer ({tema}, {ancho} px): sin desbordamiento horizontal',
               p2.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'))
        c2.close()

    # Confirmación de contraseña
    pg.goto(u + '/user/confirm-password')
    pg.locator('#campo-password').fill('equivocada')
    enviar(pg)
    ctx.ok('Confirmar: contraseña incorrecta', 'no es correcta' in pg.inner_text('main'))
    pg.locator('#campo-password').fill('Nueva-Clave-2026')
    enviar(pg)
    ctx.ok('Confirmar: correcta → continúa', '/user/confirm-password' not in pg.url, pg.url)
    c.close()

    # --- Dos pasos: código, recuperación, reutilización
    c, pg = ctx.pagina()
    ctx.entrar(pg, 'dospasos', esperar_portal=False)
    ctx.ok('Dos pasos: después de la contraseña pide el código', '/two-factor-challenge' in pg.url, pg.url)
    pg.locator('#campo-code').fill('000000')
    enviar(pg)
    ctx.ok('Dos pasos: código incorrecto con mensaje', 'no es válido' in pg.inner_text('main') and '/two-factor-challenge' in pg.url)
    pg.locator('[data-cambiar-modo="recuperacion"]').click()
    ctx.ok('Dos pasos: cambio a código de recuperación sin recargar y con foco',
           visible(pg.locator('#campo-recovery-code')) and pg.evaluate('document.activeElement.id') == 'campo-recovery-code')
    pg.locator('#campo-recovery-code').fill('ficticio-0001-aaaa')
    enviar(pg)
    ctx.ok('Dos pasos: un código de recuperación válido entra', '/admin' in pg.url, pg.url)
    ctx.salir(pg)
    ctx.entrar(pg, 'dospasos', esperar_portal=False)
    pg.locator('[data-cambiar-modo="recuperacion"]').click()
    pg.locator('#campo-recovery-code').fill('ficticio-0001-aaaa')
    enviar(pg)
    ctx.ok('Dos pasos: un código de recuperación usado no sirve otra vez',
           '/two-factor-challenge' in pg.url and 'no es válido' in pg.inner_text('main'))
    pg.locator('[data-cambiar-modo="codigo"]').click()
    ctx.esperar_totp_estable()
    pg.locator('#campo-code').fill(ctx.totp())
    enviar(pg)
    ctx.ok('Dos pasos: el código de la aplicación entra', '/admin' in pg.url, pg.url)
    c.close()
    c, pg = ctx.pagina()
    pg.goto(u + '/two-factor-challenge')
    ctx.ok('Dos pasos sin sesión temporal → Login', '/login' in pg.url)
    c.close()

    # --- Contraseña provisional
    c, pg = ctx.pagina(tema='oscuro')
    c.add_init_script(PRIMER)
    ctx.entrar(pg, 'provisional', esperar_portal=False)
    ctx.ok('Provisional: pide establecer la contraseña', '/establecer-contrasena' in pg.url, pg.url)
    pg.goto(u + '/admin')
    ctx.ok('Provisional: el portal redirige a establecer', '/establecer-contrasena' in pg.url)
    pg.locator('#campo-current-password').fill(CLAVE)
    pg.locator('#campo-password').fill('Definitiva-2026-x')
    pg.locator('#campo-password-confirmation').fill('Definitiva-2026-x')
    enviar(pg)
    ctx.ok('Provisional: tras el cambio, Login con aviso y tema oscuro conservado',
           '/login' in pg.url and 'quedó actualizada' in pg.inner_text('main') and pg.evaluate('window.__primer') is True)
    ctx.entrar(pg, 'provisional', 'Definitiva-2026-x')
    ctx.ok('Provisional: entra con la contraseña nueva', '/admin' in pg.url)
    c.close()
    c, pg = ctx.pagina()
    ctx.entrar(pg, 'vencida', esperar_portal=False)
    ctx.ok('Provisional vencida: vuelve a Login con el aviso', '/login' in pg.url and 'venció' in pg.inner_text('main'))
    c.close()

    # --- Tema: Welcome oscuro → Login oscuro sin destello; se conserva al salir
    c, pg = ctx.pagina()
    c.add_init_script(PRIMER)
    pg.goto(u + '/')
    ctx.ok('Primera visita a Welcome en claro', not pg.evaluate("document.documentElement.classList.contains('dark')"))
    pg.locator('#cambiar-tema').click()
    with pg.expect_navigation():
        pg.locator('[data-accion-acceso]').click()
    ctx.ok('Welcome oscuro → Login oscuro desde el primer pintado', pg.evaluate('window.__primer') is True)
    ctx.entrar(pg, 'admin')   # la clave del creador cambió en el restablecimiento de arriba
    ctx.ok('Portal en oscuro', pg.evaluate("document.documentElement.classList.contains('dark')"))
    ctx.salir(pg)
    ctx.ok('Cierre de sesión conserva el oscuro', pg.evaluate("document.documentElement.classList.contains('dark')"))
    c.close()

    # --- Movimiento reducido y decoración
    c, pg = ctx.pagina(reduced_motion='reduce')
    pg.goto(u + '/login')
    ctx.ok('Decoración aria-hidden sin elementos enfocables', pg.evaluate(
        "[...document.querySelectorAll('[aria-hidden=true]')].every(e => !e.querySelector('a,button,input,[tabindex]'))"))
    ctx.ok('La frase no es alerta ni región viva', pg.evaluate(
        "[...document.querySelectorAll('[data-frase]')].every(f => !f.closest('[role=alert],[aria-live]'))"))
    animaciones = pg.evaluate("document.getAnimations().map(a => a.constructor.name + ' ' + (a.effect && a.effect.target ? (a.effect.target.id || a.effect.target.tagName) : ''))")
    ctx.conocido('Movimiento reducido: sin animaciones ni transiciones al cargar', bool(animaciones), 'T-66', animaciones[:3])
    c.close()

    # --- Matriz de pantallas de acceso: anchos y temas (sustituye a la matriz de acceso675)
    token = ctx.token_de_recuperacion(CUENTAS['admin'])
    pantallas = [('login', '/login', None), ('recuperar', '/forgot-password', None),
                 ('restablecer', f'/reset-password/{token}?email={CUENTAS["admin"]}', None),
                 ('dos pasos', None, 'dospasos'), ('confirmar', '/user/confirm-password', 'admin')]
    for tema in ('claro', 'oscuro'):
        for nombre, ruta, cuenta in pantallas:
            c, pg = ctx.pagina(tema=tema, **({'cuenta': cuenta} if cuenta == 'admin' else {}))
            if cuenta == 'dospasos':
                ctx.entrar(pg, 'dospasos', esperar_portal=False)
            else:
                pg.goto(u + ruta)
            for ancho, alto in ((320, 640), (390, 844), (768, 1024), (1024, 768), (1440, 900), (3840, 2160)):
                pg.set_viewport_size({'width': ancho, 'height': alto})
                try:  # espera de estado tras cambiar el ancho (transiciones del diseño); si no se cumple, la comprobación falla
                    pg.wait_for_function('document.documentElement.scrollWidth <= document.documentElement.clientWidth', timeout=3000)
                except Exception:
                    pass
                m = pg.evaluate(MEDIR)
                bien = (m['h1'] == 1 and m['desborde'] <= 0 and m['oscuro'] == (tema == 'oscuro')
                        and (ancho >= 1024 or not m['panel']) and (m['frase'] is None or ancho >= 1024 or m['frase'] > m['form']))
                ctx.ok(f'{tema} {nombre} {ancho} px: un h1, sin desborde, tema, panel y frase en su lugar', bien, m)
            c.close()

    # --- Celular
    c, pg = ctx.pagina(390, 844, has_touch=True, is_mobile=True)
    pg.goto(u + '/login')
    ctx.ok('Celular: selector de tema visible', visible(pg.locator('#cambiar-tema')))
    ctx.ok('Celular: el formulario está en la primera pantalla', pg.evaluate("document.querySelector('#campo-email').getBoundingClientRect().bottom < innerHeight"))
    ctx.ok('Celular: campos y botón de al menos 44 px', pg.evaluate(
        "[...document.querySelectorAll('main form .ui-control, main form button[type=submit]')].every(e => e.getBoundingClientRect().height >= 44)"))
    ctx.ok('Celular: sin desplazamiento horizontal', pg.evaluate("document.documentElement.scrollWidth <= document.documentElement.clientWidth"))
    c.close()
    expect  # noqa: B018 (disponible para los conjuntos)
