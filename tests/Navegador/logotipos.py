"""Logotipos (T-14): lámina fija en claro y oscuro, logotipo claro con
transparencia en lámina oscura, sin logotipo o archivo perdido → iniciales,
nunca una imagen rota. Clientes, ficha, Proyectos, Welcome, acceso y
Configuración. Sustituye a logos70."""
import shutil
import sqlite3
import os

from comun import expect

ESPERADO = {
    'Cooperativa Ficticia del Valle': 'claro',      # cuadrado opaco
    'Logotipo Claro Ficticio': 'oscuro',            # blanco con transparencia
    'Logotipo Horizontal Ficticio': 'claro',
    'Logotipo Vertical Ficticio': 'claro',
    'Sin Logotipo Ficticio': 'iniciales',
    'Archivo Perdido Ficticio': 'iniciales',
}
ESTADO = """() => Object.fromEntries([...document.querySelectorAll('table tbody tr')].map(tr => {
    const nombre = tr.querySelector('a.block, span.block')?.textContent.trim(); const caja = tr.querySelector('.ui-identidad');
    const img = caja?.querySelector('img'); return [nombre, img ? (caja.getAttribute('data-fondo-logo') || 'claro') : 'iniciales'];
}))"""
ROTAS = "() => [...document.images].filter(i => i.complete && i.getAttribute('src') && i.naturalWidth === 0).map(i => i.getAttribute('src'))"


def ejecutar(ctx):
    u = ctx.url
    for tema in ('claro', 'oscuro'):
        t = f'[{tema}]'
        c, pg = ctx.pagina(tema=tema, cuenta='admin')
        pg.goto(u + '/admin/clientes')
        pg.wait_for_load_state('networkidle')
        pg.wait_for_function("() => [...document.querySelectorAll('.ui-identidad img')].every(i => i.complete)")
        estado = pg.evaluate(ESTADO)
        for nombre, esperado in ESPERADO.items():
            ctx.ok(f'{t} Clientes · {nombre}: {esperado}', estado.get(nombre) == esperado, estado.get(nombre))
        ctx.ok(f'{t} Clientes sin imágenes rotas (archivo perdido → iniciales)', not pg.evaluate(ROTAS), pg.evaluate(ROTAS))
        pg.get_by_placeholder('Buscar por cliente, contacto o correo…').fill('Claro')
        pg.wait_for_function("() => [...document.querySelectorAll('table tbody tr')].filter(tr => tr.offsetParent !== null).every(tr => tr.textContent.includes('Logotipo Claro'))")
        ctx.ok(f'{t} tras buscar (Livewire redibuja) el logotipo claro sigue en lámina oscura',
               pg.evaluate(ESTADO).get('Logotipo Claro Ficticio') == 'oscuro', pg.evaluate(ESTADO))
        pg.goto(u + '/admin/clientes/logotipo-claro-ficticio')
        expect(pg.locator('.ui-identidad-lg[data-fondo-logo=oscuro] img')).to_have_count(1)
        ctx.ok(f'{t} ficha: logotipo claro en lámina oscura', True)
        pg.goto(u + '/admin/clientes/logotipo-vertical-ficticio')
        expect(pg.locator('.ui-identidad-lg:not([data-fondo-logo]) img')).to_have_count(1)
        ctx.ok(f'{t} ficha: logotipo vertical en lámina clara', True)
        pg.goto(u + '/admin/proyectos')
        pg.wait_for_load_state('networkidle')
        ctx.ok(f'{t} Proyectos: columna Cliente con lámina', pg.locator('table .ui-identidad').count() >= 1)
        c.close()

    # Empresa emisora con el logotipo claro: Welcome, acceso y Configuración.
    base = os.path.join(ctx.carpeta, 'actual.sqlite')
    con = sqlite3.connect(base)
    claro = con.execute("select logo_path from clients where slug = 'logotipo-claro-ficticio'").fetchone()[0]
    con.execute("update settings set value = ? where key = 'emisor1_logo'", (claro,))
    con.execute("delete from cache")
    con.commit()
    con.close()
    for tema in ('claro', 'oscuro'):
        c, pg = ctx.pagina(tema=tema)
        for ruta, nombre in (('/', 'Welcome'), ('/login', 'acceso')):
            pg.goto(u + ruta)
            expect(pg.locator('.ui-lamina-logo[data-fondo-logo=oscuro] img')).to_have_count(1)
            ctx.ok(f'[{tema}] {nombre}: emisora con logotipo claro sobre lámina oscura', True)
        c.close()
    c, pg = ctx.pagina(cuenta='admin')
    pg.goto(u + '/admin/configuracion')
    pg.wait_for_load_state('networkidle')
    pulsado = pg.locator('[role=group] button[aria-pressed=true]').first
    expect(pulsado).to_have_text('Fondo oscuro')
    ctx.ok('Configuración: la vista previa del logotipo claro empieza en «Fondo oscuro»', True)
    c.close()
    shutil  # noqa: B018
