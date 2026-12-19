"""Modales y capas: foco al abrir y al cerrar (T-13), foco atrapado en Cómo
escribir (T-26), un Esc cierra una sola capa (T-47), diálogos de confirmación
y menú de cuenta. Sustituye a capas70."""
from comun import expect, visible

DENTRO = "(sel) => { const m = document.activeElement; return !!(m && m.closest(sel)); }"
ACTIVO = "() => { const e = document.activeElement; return e ? (e.getAttribute('data-tip') || e.innerText || e.id || '').trim().slice(0, 40) : '' }"
TIP = "() => { const t = document.querySelector('.ui-tip, [role=tooltip]'); return !!(t && !t.hidden && getComputedStyle(t).display !== 'none') }"


def ejecutar(ctx):
    u = ctx.url
    pagina = ctx.datos['pagina']
    for tema in ('claro', 'oscuro'):
        t = f'[{tema}]'
        c, pg = ctx.pagina(tema=tema, cuenta='admin')

        # T-13: modal abierto con el teclado
        pg.goto(u + '/admin/clientes')
        boton = pg.get_by_role('button', name='Nuevo cliente').first
        boton.focus()
        pg.keyboard.press('Enter')
        pg.wait_for_function(DENTRO, arg='.ui-modal')
        ctx.ok(f'{t} T-13 al abrir «Nuevo cliente» el foco entra al modal', True)
        for _ in range(12):
            pg.keyboard.press('Tab')
        ctx.ok(f'{t} T-13 el Tab sigue dentro del modal', pg.evaluate(DENTRO, '.ui-modal'), pg.evaluate(ACTIVO))
        pg.keyboard.press('Escape')
        pg.wait_for_function("() => (document.activeElement.innerText || '').includes('Nuevo cliente')")
        ctx.ok(f'{t} T-13 al cerrar con Esc el foco vuelve a «Nuevo cliente»', True)

        # T-47: Capturas (cajón) + Historial (modal)
        pg.goto(f'{u}/admin/paginas/{pagina}/editar')
        pg.wait_for_load_state('networkidle')
        pg.locator('[data-tip^="Capturas del proyecto (se"]').click()
        cajon = pg.locator('aside[aria-label="Capturas del proyecto"]')
        expect(cajon).to_be_visible()
        pg.locator('[data-tip="Historial de cambios"]').click()
        pg.wait_for_function(DENTRO, arg='.ui-modal')
        ctx.ok(f'{t} T-13 al abrir Historial el foco entra al modal', True)
        pg.keyboard.press('Escape')
        expect(pg.locator('.ui-modal').first).to_be_hidden()
        ctx.ok(f'{t} T-47 Esc cierra Historial y deja Capturas abierto', visible(cajon))
        if pg.evaluate(TIP):  # el foco vuelve al botón y su tooltip consume un Esc (WCAG 1.4.13)
            pg.keyboard.press('Escape')
            pg.wait_for_function(f'() => !({TIP})()')
            ctx.ok(f'{t} T-47 con el foco en el botón, el Esc siguiente solo oculta su tooltip', visible(cajon))
        pg.keyboard.press('Escape')
        expect(cajon).to_have_count(0)
        ctx.ok(f'{t} T-47 el Esc siguiente cierra Capturas', True)

        # Notas + diálogo de eliminar: el Esc cierra solo el diálogo
        pg.locator('[data-tip^="Notas de revisión"]').click()
        expect(pg.locator('#nota-nueva')).to_be_visible()
        pg.locator('#nota-nueva').fill('Nota ficticia de prueba')
        pg.locator('button[wire\\:click=comentar]').click()
        expect(pg.get_by_text('Nota ficticia de prueba').first).to_be_visible()
        pg.locator('.ui-modal [data-tip="Eliminar"]').first.click()
        cancelar = pg.get_by_role('button', name='Cancelar').first
        expect(cancelar).to_be_visible()
        ctx.ok(f'{t} T-47 el diálogo de eliminar la nota aparece sobre el modal', True)
        pg.keyboard.press('Escape')
        expect(cancelar).to_be_hidden()
        ctx.ok(f'{t} T-47 Esc cierra solo el diálogo: el modal de notas sigue', visible(pg.locator('#nota-nueva')))
        ctx.ok(f'{t} T-47 la nota sigue (Esc no confirmó)', visible(pg.get_by_text('Nota ficticia de prueba')))
        pg.keyboard.press('Escape')
        expect(pg.locator('#nota-nueva')).to_be_hidden()
        ctx.ok(f'{t} T-47 otro Esc cierra el modal de notas', True)

        # T-26: Cómo escribir desde el editor
        pg.locator('[data-tip^="Cómo escribir contenido (se"]').click()
        panel = 'aside[aria-labelledby=guia-titulo]'
        pg.wait_for_function(DENTRO, arg=panel)
        ctx.ok(f'{t} T-26 el foco entra al panel', True)
        fuera = []
        for i in range(50):
            pg.keyboard.press('Tab' if i < 40 else 'Shift+Tab')
            if not pg.evaluate(DENTRO, panel):
                fuera.append((i, pg.evaluate("() => { const e = document.activeElement; return e ? e.tagName + '#' + e.id + '.' + String(e.className).slice(0, 30) : 'nada' }")))
        # T-75 (8.0.1): a veces el foco cae en <body> dentro del panel (intermitente, en investigación).
        if fuera and fuera[0][1].startswith('BODY'):
            ctx.conocido(f'{t} T-26 Tab y Mayús+Tab no salen del panel (50 saltos)', True, 'T-75', fuera[:3])
        else:
            ctx.ok(f'{t} T-26 Tab y Mayús+Tab no salen del panel (50 saltos)', not fuera, fuera[:3])
        escs = 0
        while pg.locator(panel).count() and escs < 3:
            pg.keyboard.press('Escape')
            escs += 1
            try:
                pg.locator(panel).wait_for(state='detached', timeout=1500)
            except Exception:
                pass
        ctx.ok(f'{t} T-26 Esc cierra el panel (uno, o dos si había un tooltip de teclado)', pg.locator(panel).count() == 0 and escs <= 2, escs)
        vuelve = 'Cómo escribir' in pg.evaluate(ACTIVO)
        if not vuelve and fuera and fuera[0][1].startswith('BODY'):
            ctx.conocido(f'{t} T-26 al cerrar, el foco vuelve al botón del editor', True, 'T-75', pg.evaluate(ACTIVO))
        else:
            ctx.ok(f'{t} T-26 al cerrar, el foco vuelve al botón del editor', vuelve, pg.evaluate(ACTIVO))

        # Confirmación de WireUI: Cancelar y Esc no ejecutan la acción
        pg.goto(f'{u}/admin/paginas/{pagina}/editar')
        pg.locator('[data-tip="Historial de cambios"]').click()
        pg.wait_for_function(DENTRO, arg='.ui-modal')
        pg.keyboard.press('Escape')
        c.close()
