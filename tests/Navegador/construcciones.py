"""Construcciones, dentro de la cobertura existente: el lanzador construye
con la cola síncrona de pruebas, el resultado queda a la vista (T-24) y la
construcción aparece en el historial. No cubre T-19, T-20 ni T-21 (fase 8.1).
Sustituye a lanzador70."""
from comun import expect


def ejecutar(ctx):
    u = ctx.url
    proyecto = ctx.datos['proyecto']
    for tema in ('claro', 'oscuro'):
        ctx.reponer_base()
        c, pg = ctx.pagina(tema=tema, cuenta='admin')
        pg.goto(f'{u}/admin/proyectos/{proyecto}')
        pg.get_by_role('button', name='Construir documento').first.click()
        modal = pg.locator('.ui-modal').filter(has_text='Construir el documento').first
        expect(modal).to_be_visible()
        modal.locator('button[wire\\:click=construir]').click()
        resultado = modal.locator('[wire\\:key^="resultado-"]').first
        resultado.wait_for(state='visible', timeout=60000)
        cuerpo = modal.locator('[x-ref=cuerpo]')
        # El desplazamiento es suave salvo con movimiento reducido: se espera a que el resultado quede dentro.
        try:
            pg.wait_for_function("""([r, c]) => { const a = r.getBoundingClientRect(), b = c.getBoundingClientRect();
                return a.top >= b.top - 1 && a.bottom <= b.bottom + 1 }""", arg=[resultado.element_handle(), cuerpo.element_handle()], timeout=5000)
        except Exception:
            pass
        caja_r, caja_c = resultado.bounding_box(), cuerpo.bounding_box()
        dentro = caja_r['y'] >= caja_c['y'] - 1 and caja_r['y'] + caja_r['height'] <= caja_c['y'] + caja_c['height'] + 1
        clave = resultado.get_attribute('wire:key')
        ctx.ok(f'[{tema}] T-24 el resultado ({clave}) queda a la vista dentro del modal', dentro, (caja_r, caja_c))
        ctx.ok(f'[{tema}] la construcción termina lista con la cola síncrona', clave == 'resultado-lista', clave)
        pg.goto(u + '/admin/construcciones')
        pg.wait_for_load_state('networkidle')
        filas = pg.locator('table tbody tr:visible')   # sin las filas de detalle plegadas
        ctx.ok(f'[{tema}] la construcción aparece en el historial', filas.count() == 1
               and 'Guia-de-Referencia.html' in filas.first.inner_text() and 'Falló' not in filas.first.inner_text(),
               filas.first.inner_text()[:120] if filas.count() else '')
        c.close()
