"""Perfil: secciones, información personal, foto e iniciales (T-63, T-64),
contraseña, dos pasos y sesiones. Sustituye a perfil676 (funcional, avatares,
matriz) y a perfil70."""
import os

from comun import CLAVE, CUENTAS, expect, visible

CORREO = CUENTAS['perfil']


def nombres_del_marco(pg):
    return pg.evaluate("() => [...document.querySelectorAll('[data-identidad-cuenta] [data-cuenta-nombre]')].map(e => e.textContent.trim())")


def avatares_del_marco(pg):
    return pg.evaluate("() => [...document.querySelectorAll('[data-identidad-cuenta] .ui-avatar')].map(e => e.dataset.avatar + ':' + e.textContent.trim())")


def rotas(pg):
    return pg.evaluate("() => [...document.images].filter(i => i.complete && i.getAttribute('src') && i.naturalWidth === 0).length")


def secciones_visibles(pg):
    return pg.evaluate("[...document.querySelectorAll('[data-seccion-perfil]')].filter(e => e.offsetParent !== null).map(e => e.dataset.seccionPerfil)")


def ir(pg, seccion):
    pg.locator(f'nav[aria-label=Secciones] a[href="#{seccion}"]').click()
    expect(pg.locator(f'[data-seccion-perfil="{seccion}"]')).to_be_visible()


def modal_de_contrasena(pg):
    return pg.locator('.jetstream-modal').filter(has=pg.locator('#confirmable_password'))


def confirmar_clave(pg, clave=CLAVE):
    m = modal_de_contrasena(pg)
    expect(m.locator('#confirmable_password')).to_be_visible()
    m.locator('#confirmable_password').fill(clave)
    m.get_by_role('button', name='Confirmar').click()
    pg.wait_for_load_state('networkidle')


def ejecutar(ctx):
    u = ctx.url
    db = lambda campo: ctx.consulta(f'select {campo} from users where email = ?', CORREO)[0][0]  # noqa: E731
    imagenes = os.path.join(ctx.carpeta, 'imagenes')

    for tema, menu in (('claro', 'abierto'), ('oscuro', 'plegado')):
        ctx.reponer_base()
        c, pg = ctx.pagina(tema=tema, menu=menu)
        t = f'[{tema}/{menu}]'
        ctx.entrar(pg, CORREO)
        pg.goto(u + '/user/profile')
        pg.wait_for_load_state('networkidle')

        if tema == 'claro':
            ctx.ok('Abre en «Información personal»', secciones_visibles(pg) == ['informacion'], secciones_visibles(pg))
            enlaces = pg.locator('nav[aria-label=Secciones] a')
            ctx.ok('Cuatro secciones, sin API ni eliminar cuenta', enlaces.count() == 4, enlaces.all_inner_texts())
            for s in ('contrasena', 'dos-pasos', 'sesiones', 'informacion'):
                ir(pg, s)
                ctx.ok(f'Sección «{s}»: sola, con ancla y aria-current',
                       secciones_visibles(pg) == [s] and pg.url.endswith('#' + s)
                       and pg.locator(f'nav[aria-label=Secciones] a[href="#{s}"]').get_attribute('aria-current') == 'true')
            pg.goto(u + '/user/profile#sesiones')
            expect(pg.locator('[data-seccion-perfil="sesiones"]')).to_be_visible()
            ctx.ok('Entrar con #sesiones abre esa sección', secciones_visibles(pg) == ['sesiones'])
            pg.goto(u + '/user/profile')
            pg.wait_for_load_state('networkidle')

            # Validaciones de la información personal
            nombre0 = db('name')
            pg.locator('#name').fill('')
            pg.get_by_role('button', name='Guardar cambios').click()
            ctx.ok('Nombre vacío: validación nativa (required), sin enviar',
                   not pg.evaluate("document.querySelector('#name').checkValidity()") and db('name') == nombre0)
            # Si la validación del navegador se salta, el servidor también rechaza.
            pg.evaluate("document.querySelector('#name').removeAttribute('required')")
            pg.get_by_role('button', name='Guardar cambios').click()
            expect(pg.locator('#name-error')).to_be_visible()
            ctx.ok('Nombre vacío sin la validación del navegador: error del servidor y nada guardado', db('name') == nombre0)
            ctx.ok('Nombre vacío: campo con aria-invalid y aria-describedby',
                   pg.locator('#name').get_attribute('aria-invalid') == 'true' and pg.locator('#name').get_attribute('aria-describedby') == 'name-error')
            pg.locator('#name').fill(nombre0)
            pg.locator('#email').fill(CUENTAS['admin'])
            pg.get_by_role('button', name='Guardar cambios').click()
            expect(pg.locator('#email-error')).to_be_visible()
            ctx.ok('Correo de otra cuenta: error de unicidad y nada guardado', db('email') == CORREO)
            pg.locator('#email').fill(CORREO)

        # T-63: el nombre nuevo llega al marco sin recargar
        pg.evaluate('window.__sinRecarga = 1')
        pg.locator('#name').fill('Mariana Ficticia Ortega')
        ctx.ok(f'{t} cambios sin guardar: aviso visible', visible(pg.get_by_text('Cambios sin guardar')))
        pg.get_by_role('button', name='Guardar cambios').click()
        expect(pg.locator('[data-identidad-cuenta] [data-cuenta-nombre]').first).to_have_text('Mariana Ficticia Ortega')
        ctx.ok(f'{t} nombre guardado en la base', db('name') == 'Mariana Ficticia Ortega')
        ctx.ok(f'{t} T-63 nombre nuevo en todos los lugares del marco, sin recargar',
               set(nombres_del_marco(pg)) == {'Mariana Ficticia Ortega'} and pg.evaluate('window.__sinRecarga') == 1, nombres_del_marco(pg))
        ctx.ok(f'{t} T-63 iniciales nuevas en los avatares del marco',
               set(avatares_del_marco(pg)) == {'iniciales:MF'}, avatares_del_marco(pg))

        # Foto: vista previa, guardar, quitar con confirmación (T-64)
        foto_png = os.path.join(imagenes, 'logo-cuadrado.png')
        pg.locator('#photo').set_input_files(foto_png)
        bloque = pg.locator('[data-perfil=foto]')
        expect(bloque.get_by_text('Sin guardar')).to_be_visible()
        ctx.ok(f'{t} foto elegida: vista previa dentro de su bloque', bloque.locator('img').count() >= 1)
        with pg.expect_navigation():
            pg.get_by_role('button', name='Guardar cambios').click()
        pg.wait_for_load_state('networkidle')
        ruta = db('profile_photo_path')
        ctx.ok(f'{t} foto guardada en el storage de pruebas',
               bool(ruta) and os.path.exists(os.path.join(ctx.carpeta, 'almacen', 'app', 'public', ruta)), ruta)
        ctx.ok(f'{t} foto en los avatares del marco', all(a.startswith('foto') for a in avatares_del_marco(pg)), avatares_del_marco(pg))
        ctx.ok(f'{t} sin imágenes rotas', rotas(pg) == 0, rotas(pg))

        quitar = pg.locator('[data-quitar-foto]')
        quitar.click()
        dialogo = pg.get_by_text('¿Quitar la foto de perfil?')
        expect(dialogo).to_be_visible()
        ctx.ok(f'{t} T-64 «Quitar foto» pide confirmación', True)
        pg.get_by_role('button', name='Cancelar').click()
        expect(dialogo).to_be_hidden()
        ctx.ok(f'{t} T-64 Cancelar conserva la foto', db('profile_photo_path') == ruta and visible(quitar))
        quitar.click()
        expect(dialogo).to_be_visible()
        pg.keyboard.press('Escape')
        expect(dialogo).to_be_hidden()
        ctx.ok(f'{t} T-64 Esc cierra sin quitar', db('profile_photo_path') == ruta)
        quitar.click()
        pg.get_by_role('button', name='Sí, quitar').click()
        expect(quitar).to_have_count(0)
        # El marco se actualiza por evento después de la respuesta: se espera ese estado, no un tiempo fijo.
        try:
            pg.wait_for_function("() => [...document.querySelectorAll('[data-identidad-cuenta] .ui-avatar')].every(e => e.dataset.avatar === 'iniciales')")
        except Exception:
            pass
        ctx.ok(f'{t} T-64 confirmar quita la foto y vuelven las iniciales',
               db('profile_photo_path') is None and set(avatares_del_marco(pg)) == {'iniciales:MF'}, avatares_del_marco(pg))
        ctx.ok(f'{t} sin imágenes rotas tras quitar', rotas(pg) == 0)
        c.close()

    # Archivo que no es imagen, foto perdida, contraseña, dos pasos y sesiones
    ctx.reponer_base()
    c, pg = ctx.pagina()
    ctx.entrar(pg, CORREO)
    pg.goto(u + '/user/profile')
    falso = os.path.join(ctx.carpeta, 'no-es-imagen.png')
    open(falso, 'w').write('esto no es una imagen')
    pg.locator('#photo').set_input_files(falso)
    pg.get_by_role('button', name='Guardar cambios').click()
    expect(pg.locator('[data-perfil=foto] .ui-error')).to_be_visible()
    ctx.ok('Archivo que no es imagen: error y nada guardado', db('profile_photo_path') is None)

    ir(pg, 'contrasena')
    hash0 = db('password')
    pg.locator('#current_password').fill('equivocada')
    pg.locator('#password').fill('NuevaClave-801')
    pg.locator('#password_confirmation').fill('NuevaClave-801')
    pg.get_by_role('button', name='Guardar contraseña').click()
    expect(pg.locator('#current_password-error')).to_be_visible()
    ctx.ok('Contraseña actual incorrecta: error y sin cambios', db('password') == hash0)
    pg.locator('#current_password').fill(CLAVE)
    pg.locator('#password_confirmation').fill('OtraClave-801')
    pg.get_by_role('button', name='Guardar contraseña').click()
    expect(pg.locator('#password-error')).to_be_visible()
    ctx.ok('Confirmación distinta: error y sin cambios', db('password') == hash0)
    ver = pg.locator('[data-ver-contrasena=password]')
    ver.click()
    ctx.ok('Mostrar contraseña: tipo texto y aria-pressed', pg.get_attribute('#password', 'type') == 'text' and ver.get_attribute('aria-pressed') == 'true')
    ver.click()
    pg.locator('#current_password').fill(CLAVE)
    pg.locator('#password').fill('NuevaClave-801')
    pg.locator('#password_confirmation').fill('NuevaClave-801')
    pg.get_by_role('button', name='Guardar contraseña').click()
    expect(pg.get_by_text('Contraseña actualizada')).to_be_visible()
    ctx.ok('Cambio correcto: hash nuevo y campos vacíos', db('password') != hash0 and pg.input_value('#current_password') == '')
    clave = 'NuevaClave-801'

    ir(pg, 'dos-pasos')
    ctx.ok('Dos pasos desactivado al inicio', pg.locator('[data-dos-pasos]').get_attribute('data-dos-pasos') == 'desactivada',
           pg.locator('[data-dos-pasos]').get_attribute('data-dos-pasos'))
    pg.get_by_role('button', name='Activar', exact=True).click()
    m = modal_de_contrasena(pg)
    expect(m.locator('#confirmable_password')).to_be_focused()
    ctx.ok('Activar pide la contraseña con el foco en el campo', True)
    m.locator('#confirmable_password').fill('equivocada')
    m.get_by_role('button', name='Confirmar').click()
    expect(m.locator('.ui-error')).to_be_visible()
    ctx.ok('Contraseña incorrecta en el modal: error y sigue abierto', visible(m))
    m.get_by_role('button', name='Cancelar').click()
    expect(m).to_be_hidden()
    ctx.ok('Cancelar: dos pasos sigue desactivado', db('two_factor_secret') is None)
    pg.get_by_role('button', name='Activar', exact=True).click()
    confirmar_clave(pg, clave)
    expect(pg.locator('[data-qr-dos-pasos] svg')).to_be_visible()
    ctx.ok('Configuración: QR y clave a la vista, pendiente de confirmar',
           visible(pg.locator('[data-clave-dos-pasos]')) and db('two_factor_confirmed_at') is None)
    secreto = pg.locator('[data-clave-dos-pasos]').inner_text().replace(' ', '').strip()
    pg.locator('#code').fill('000000')
    pg.get_by_role('button', name='Confirmar').first.click()
    expect(pg.locator('#code-error')).to_be_visible()
    ctx.ok('Código incorrecto al confirmar: error', db('two_factor_confirmed_at') is None)
    ctx.esperar_totp_estable()
    pg.locator('#code').fill(ctx.totp(secreto))
    pg.get_by_role('button', name='Confirmar').first.click()
    expect(pg.locator('[data-codigos-recuperacion]')).to_be_visible()
    ctx.ok('Código correcto: activado y códigos de recuperación a la vista',
           db('two_factor_confirmed_at') is not None and pg.locator('[data-codigos-recuperacion] li').count() >= 8)
    antes = pg.locator('[data-codigos-recuperacion] li').all_inner_texts()
    pg.get_by_role('button', name='Regenerar códigos de recuperación').click()
    pg.wait_for_load_state('networkidle')
    expect(pg.locator('[data-codigos-recuperacion] li').first).not_to_have_text(antes[0])
    ctx.ok('Regenerar: códigos nuevos', pg.locator('[data-codigos-recuperacion] li').all_inner_texts() != antes)
    pg.get_by_role('button', name='Desactivar', exact=True).click()
    pg.wait_for_load_state('networkidle')
    if visible(modal_de_contrasena(pg)):
        confirmar_clave(pg, clave)
    expect(pg.locator('[data-dos-pasos]')).to_have_attribute('data-dos-pasos', 'desactivada')
    ctx.ok('Desactivar: vuelve al estado inicial', db('two_factor_secret') is None and db('two_factor_confirmed_at') is None,
           (pg.locator('[data-dos-pasos]').get_attribute('data-dos-pasos'), db('two_factor_secret') is None, db('two_factor_confirmed_at')))

    ir(pg, 'sesiones')
    ctx.ok('Sesiones: la actual aparece marcada', pg.locator('[data-sesion-actual]').count() == 1)
    ctx.ok('Sesiones: botón «Cerrar las demás sesiones»', visible(pg.get_by_role('button', name='Cerrar las demás sesiones')))
    c.close()

    # Avatares en Usuarios: siempre locales, iniciales correctas (también con ñ, diéresis y una sola palabra)
    c, pg = ctx.pagina(cuenta='admin')
    pg.goto(u + '/admin/usuarios')
    pg.wait_for_load_state('networkidle')
    pg.get_by_label('Filas por página').select_option('25')   # todas las cuentas de pruebas en una página
    pg.wait_for_function("() => [...document.querySelectorAll('table tbody tr')].filter(tr => tr.offsetParent !== null).length > 10")
    avatares = pg.evaluate("""() => Object.fromEntries([...document.querySelectorAll('table tbody tr')].filter(tr => tr.offsetParent !== null)
        .map(tr => [tr.querySelector('.ui-avatar')?.closest('td')?.innerText.split('\\n').find(t => t.trim().length > 2)?.trim(),
                    (tr.querySelector('.ui-avatar')?.dataset.avatar || '') + ':' + (tr.querySelector('.ui-avatar')?.textContent.trim() || '')]))""")
    ctx.ok('Usuarios: «Ana» → «A»', any(k and 'Ana' == k.strip() and v == 'iniciales:A' for k, v in avatares.items()), avatares)
    ctx.ok('Usuarios: «Ñandú Öster» → «ÑÖ»', any(k and 'Ñandú' in k and v == 'iniciales:ÑÖ' for k, v in avatares.items()), avatares)
    ctx.ok('Usuarios: foto perdida → iniciales «FP»', any(k and 'Foto Perdida' in k and v == 'iniciales:FP' for k, v in avatares.items()), avatares)
    ctx.ok('Usuarios: ningún avatar vacío ni imagen rota', all(v.split(':')[1] or v.startswith('foto') for v in avatares.values()) and rotas(pg) == 0, avatares)
    c.close()

    # Matriz de Perfil: anchos, temas y secciones; tarjeta de 820 px como máximo
    for tema in ('claro', 'oscuro'):
        c, pg = ctx.pagina(tema=tema, cuenta='admin')
        for ancho in (320, 390, 768, 1024, 1440, 2560, 3840):
            pg.set_viewport_size({'width': ancho, 'height': 900})
            for s in ('informacion', 'contrasena', 'dos-pasos', 'sesiones'):
                pg.goto(f'{u}/user/profile#{s}')
                pg.locator(f'[data-seccion-perfil="{s}"]').wait_for(state='visible')
                try:
                    pg.wait_for_function('document.documentElement.scrollWidth <= document.documentElement.clientWidth', timeout=3000)
                except Exception:
                    pass
                m = pg.evaluate(f"""() => ({{desborde: document.documentElement.scrollWidth - document.documentElement.clientWidth,
                    tarjeta: Math.round(document.querySelector('[data-seccion-perfil="{s}"]').getBoundingClientRect().width)}})""")
                ctx.ok(f'{tema} {ancho} px «{s}»: sin desborde y tarjeta ≤ 820 px', m['desborde'] <= 0 and m['tarjeta'] <= 820, m)
        c.close()

    # Cuenta con foto perdida (archivo borrado): iniciales, nunca imagen rota
    c, pg = ctx.pagina()
    ctx.entrar(pg, 'foto_perdida')
    pg.goto(u + '/user/profile')
    pg.wait_for_load_state('networkidle')
    ctx.ok('Foto perdida: iniciales en el marco y en Perfil, sin imágenes rotas',
           rotas(pg) == 0 and set(avatares_del_marco(pg)) == {'iniciales:FP'}, avatares_del_marco(pg))
    for ancho in (320, 390, 1024, 3840):
        pg.set_viewport_size({'width': ancho, 'height': 900})
        pg.wait_for_load_state('networkidle')
        # El menú lateral se pliega con una transición: se espera a que termine (máx. 15 s), no un tiempo fijo.
        try:
            pg.wait_for_function('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
        except Exception:
            pass
        medida = pg.evaluate('''() => { const d = document.documentElement; const anchos = [...document.querySelectorAll('body *')]
            .filter(e => e.getBoundingClientRect().right > d.clientWidth + 1 && e.offsetParent !== null)
            .map(e => (e.id || e.className || e.tagName).toString().slice(0, 50) + ' ' + Math.round(e.getBoundingClientRect().right));
            return {sw: d.scrollWidth, cw: d.clientWidth, fuera: anchos.slice(-4)} }''')
        ctx.ok(f'Perfil a {ancho} px: sin desplazamiento horizontal', medida['sw'] <= medida['cw'], medida)
    c.close()
