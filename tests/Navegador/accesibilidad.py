"""Accesibilidad automática con axe-core (reglas WCAG 2.0, 2.1 y 2.2 A y AA),
claro y oscuro. Es una comprobación PARCIAL: axe no evalúa todo WCAG.

axe-core no es dependencia del portal y no está en el repositorio. Si la
variable NAVEGADOR_AXE apunta a un axe.min.js local, se ejecuta; si no, el
conjunto queda «omitido» con el motivo (no cuenta como aprobado)."""
import os

ESTADOS = [
    ('Panel', '/admin', None), ('Clientes', '/admin/clientes', None), ('Nuevo cliente', '/admin/clientes', 'Nuevo cliente'),
    ('Proyectos', '/admin/proyectos', None), ('Proyecto', '/admin/proyectos/{p}', None),
    ('Estructura', '/admin/proyectos/{p}/contenido', None), ('Editor', '/admin/paginas/{g}/editar', None),
    ('Construcciones', '/admin/construcciones', None), ('Usuarios', '/admin/usuarios', None), ('Roles', '/admin/roles', None),
    ('Configuración', '/admin/configuracion', None), ('Perfil', '/user/profile', None), ('Cómo escribir', '/admin/como-escribir', None),
]
PUBLICAS = [('Welcome', '/'), ('Login', '/login'), ('Recuperar', '/forgot-password')]
# (regla, parte del selector) de hallazgos ya registrados:
#  T-72 · contraste del código en línea en la vista previa (estilo del documento, fuera del portal)
#  T-73 · la zona desplazable de la vista previa del editor no es enfocable si la página no tiene enlaces
#  T-74 · la paginación de rappasoft pone aria-label en un <span> («« Anterior» deshabilitado)
CONOCIDOS = [('color-contrast:serious:code', ''), ('scrollable-region-focusable:serious:.min-h-', ''),
             ('aria-prohibited-attr:serious:span[aria-label="&laquo; Anterior"]', '')]


def ejecutar(ctx):
    ruta = os.environ.get('NAVEGADOR_AXE')
    if not ruta or not os.path.isfile(ruta):
        ctx.omitir('axe-core en pantallas y estados principales',
                   'NAVEGADOR_AXE no apunta a un axe.min.js local (axe-core no es dependencia del portal)')
        return
    axe = open(ruta, encoding='utf-8').read()
    reglas = "{runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']}}"
    u = ctx.url
    for tema in ('claro', 'oscuro'):
        for sesion, lista in ((True, ESTADOS), (False, [(n, r, None) for n, r in PUBLICAS])):
            for nombre, destino, boton in lista:
                c, pg = ctx.pagina(tema=tema, reduced_motion='reduce', **({'cuenta': 'admin'} if sesion else {}))
                pg.goto(u + destino.format(p=ctx.datos['proyecto'], g=ctx.datos['pagina']))
                pg.wait_for_load_state('networkidle')
                if boton:
                    pg.get_by_role('button', name=boton).first.click()
                    pg.locator('.ui-modal').first.wait_for(state='visible')
                pg.add_script_tag(content=axe)
                r = pg.evaluate(f'''async () => (await axe.run(document, {reglas})).violations
                    .flatMap(v => v.nodes.map(n => v.id + ":" + v.impact + ":" + n.target.join(" ")))''')
                # Hallazgos registrados en la 8.0.1 (sin corregir): se informan como «conocido».
                conocidos = [x for x in r if any(x.startswith(k) and s_ in x for k, s_ in CONOCIDOS)]
                otros = [x for x in r if x not in conocidos]
                ctx.ok(f'[{tema}] {nombre}: sin infracciones de axe fuera de las registradas', not otros, otros)
                for x in conocidos:
                    ctx.conocido(f'[{tema}] {nombre}: {x}', True, 'T-73' if 'scrollable' in x else 'T-74' if 'aria-prohibited' in x else 'T-72')
                c.close()
