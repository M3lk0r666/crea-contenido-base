"""Identidad y navegación: marca Doc’s Studio, favicon, títulos, menú lateral
abierto y plegado, celular, barra superior, migas, temas, páginas de error y
anchos de 320 a 3840 px (el zoom del navegador equivale a un ancho menor).
Sustituye a identidad677 (comprobar y matriz)."""
from comun import expect, visible

MARCA = 'Doc’s Studio'
PAGINAS = [('/admin', 'Panel'), ('/admin/clientes', 'Clientes'), ('/admin/proyectos', 'Proyectos'),
           ('/admin/construcciones', 'Construcciones'), ('/admin/usuarios', 'Usuarios'), ('/admin/roles', 'Roles y permisos'),
           ('/admin/configuracion', 'Configuración'), ('/admin/como-escribir', 'Cómo escribir contenido'), ('/user/profile', 'Perfil')]
ICONOS = "[...document.querySelectorAll('link[rel~=icon],link[rel=apple-touch-icon]')].map(l => l.getAttribute('rel') + ' ' + l.getAttribute('href'))"
MARCA_VISIBLE = """(() => { const v = [...document.querySelectorAll('[data-identidad],[data-identidad-plegada]')].filter(e => e.offsetParent !== null && e.getBoundingClientRect().width > 0);
  const e = v[0]; if (!e) return {n: 0}; const s = (e.querySelector('.ui-marca-simbolo') || e).getBoundingClientRect();
  return {n: v.length, simbolo: Math.round(s.width), desborde: document.documentElement.scrollWidth - innerWidth} })()"""


def ejecutar(ctx):
    u = ctx.url
    fallidas = []

    c, pg = ctx.pagina()
    pg.on('response', lambda r: fallidas.append((r.status, r.url)) if r.url.startswith(u) and r.status >= 400
          and r.request.resource_type in ('stylesheet', 'image', 'font', 'script') else None)
    ctx.entrar(pg, 'admin')
    for ruta, nombre in PAGINAS:
        pg.goto(u + ruta)
        ctx.ok(f'Título de {ruta}: «{nombre} | {MARCA}»', pg.title() == f'{nombre} | {MARCA}', pg.title())
    pg.goto(u + '/admin/proyectos/1')
    ctx.ok('Título de un proyecto termina en «| Doc’s Studio» y no pasa de 75 caracteres',
           pg.title().endswith(' | ' + MARCA) and len(pg.title()) <= 75, pg.title())
    pg.goto(u + '/admin/proyectos/1/contenido')
    ctx.ok('Título de la estructura: «Contenido · … | Doc’s Studio»', pg.title().startswith('Contenido · ') and pg.title().endswith(' | ' + MARCA), pg.title())
    iconos = pg.evaluate(ICONOS)
    ctx.ok('Portal: favicon SVG, ICO y apple-touch-icon declarados una vez', len(iconos) == 3 and len(set(iconos)) == 3, iconos)

    pg.goto(u + '/admin')
    m = pg.locator('aside#top-bar-sidebar [data-identidad]')
    ctx.ok('Menú abierto: símbolo y nombre, enlace al Panel',
           m.count() == 1 and m.locator('.ui-marca-simbolo').count() == 1 and m.inner_text().strip() == MARCA
           and m.get_attribute('href').endswith('/admin'), m.inner_text() if m.count() else '')
    ctx.ok('Nombre de la marca en Playfair Display',
           'Playfair' in pg.evaluate("getComputedStyle(document.querySelector('[data-identidad] .ui-marca-nombre')).fontFamily"))
    miga = pg.locator('nav[aria-label="Ruta de navegación"] li').first.inner_text().strip()
    ctx.ok('Primera miga: Doc’s Studio', miga == MARCA, miga)
    ctx.ok('Barra superior: botón de la cuenta con nombre accesible',
           visible(pg.locator('header button[aria-haspopup=menu]')) and 'Administración Ficticia' in pg.locator('header button[aria-haspopup=menu]').inner_text())
    cuenta = pg.locator('header button[aria-haspopup=menu]')
    cuenta.click()
    expect(cuenta).to_have_attribute('aria-expanded', 'true')
    menu = pg.locator('header .ui-menu').filter(has=pg.locator('a[href$="/user/profile"]'))
    expect(menu).to_be_visible()
    pg.keyboard.press('Escape')
    expect(cuenta).to_have_attribute('aria-expanded', 'false')
    expect(menu).to_be_hidden()
    ctx.ok('Menú de cuenta: abre y Esc lo cierra', True)
    c.close()

    # Menú plegado, desplegar y plegar
    c, pg = ctx.pagina(menu='plegado')
    ctx.entrar(pg, 'admin')
    simbolo = pg.locator('aside#top-bar-sidebar [data-identidad-plegada]')
    caja, aside = simbolo.bounding_box(), pg.locator('aside#top-bar-sidebar').bounding_box()
    ctx.ok('Menú plegado: solo el símbolo, centrado y con nombre accesible',
           visible(simbolo) and bool(simbolo.get_attribute('aria-label'))
           and abs((caja['x'] + caja['width'] / 2) - (aside['x'] + aside['width'] / 2)) <= 1.5
           and not visible(pg.locator('[data-identidad]')))
    boton = pg.locator('header [data-desplegar-menu]')
    ctx.ok('Menú plegado: «Desplegar menú» en la barra superior', visible(boton))
    boton.click()
    pg.wait_for_function("!document.documentElement.classList.contains('menu-plegado')")
    ctx.ok('Desplegar: el menú se abre y se recuerda', pg.evaluate("localStorage.getItem('portal-menu')") == 'abierto' and not visible(boton))
    pg.locator('aside#top-bar-sidebar button[aria-controls=top-bar-sidebar]').click()
    pg.wait_for_function("document.documentElement.classList.contains('menu-plegado')")
    ctx.ok('Plegar: vuelven el símbolo y el botón de la barra', visible(simbolo) and visible(boton))
    # Con el teclado (:focus-visible), no con focus() del guion.
    pg.evaluate('document.activeElement && document.activeElement.blur()')
    for _ in range(12):
        pg.keyboard.press('Tab')
        if pg.evaluate("document.activeElement.hasAttribute('data-identidad-plegada') || !!document.activeElement.closest('[data-identidad-plegada]')"):
            break
    ctx.ok('Símbolo con foco visible', pg.evaluate("getComputedStyle(document.activeElement).boxShadow") not in ('', 'none'))
    c.close()

    # Celular
    c, pg = ctx.pagina(390, 844)
    ctx.entrar(pg, 'admin')
    pg.locator('header button[aria-controls=top-bar-sidebar]').first.click()
    expect(pg.locator('[data-identidad]')).to_be_visible()
    ctx.ok('Celular: el menú se abre con la marca completa y sin desborde', pg.evaluate("document.documentElement.scrollWidth <= innerWidth"))
    pg.keyboard.press('Escape')
    pg.wait_for_function("document.querySelector('aside#top-bar-sidebar').getBoundingClientRect().right <= 0")
    ctx.ok('Celular: Escape cierra el menú', True)
    c.close()

    # Públicas: Welcome, acceso, favicon y recursos
    c, pg = ctx.pagina()
    pg.goto(u + '/')
    ctx.ok('Welcome: título', pg.title() == 'Doc’s Studio · Documentación con propósito', pg.title())
    for ruta in ('/', '/login'):
        pg.goto(u + ruta)
        iconos = pg.evaluate(ICONOS)
        ctx.ok(f'{ruta}: favicon declarado (3 recursos, sin duplicados)', len(iconos) == 3 and len(set(iconos)) == 3, iconos)
    for recurso in ('/favicon.svg', '/favicon.ico', '/apple-touch-icon.png'):
        r = pg.request.get(u + recurso)
        ctx.ok(f'{recurso} se sirve y no está vacío', r.status == 200 and len(r.body()) > 100, (r.status, len(r.body())))
    c.close()

    # Páginas de error
    for tema in ('claro', 'oscuro'):
        c, pg = ctx.pagina(tema=tema)
        r = pg.goto(u + '/esta-pagina-no-existe-801')
        ctx.ok(f'404 ({tema}): marca, mensaje, «Ir al inicio» y tema',
               r.status == 404 and pg.locator('[data-error="404"]').count() == 1 and MARCA in pg.inner_text('body')
               and visible(pg.get_by_role('link', name='Ir al inicio'))
               and pg.evaluate("document.documentElement.classList.contains('dark')") == (tema == 'oscuro'), (r.status, pg.title()))
        c.close()
    c, pg = ctx.pagina()
    r = pg.request.get(u + '/esta-pagina-no-existe-801', headers={'Accept': 'application/json'})
    ctx.ok('404 con Accept JSON: responde JSON', r.status == 404 and r.headers.get('content-type', '').startswith('application/json'))
    ctx.entrar(pg, 'admin')
    r = pg.goto(u + '/admin/proyectos/999999')
    ctx.ok('Proyecto inexistente con sesión: 404 de Doc’s Studio', r.status == 404 and pg.locator('[data-error="404"]').count() == 1)
    c.close()

    # Matriz de anchos, temas y menú
    for tema in ('claro', 'oscuro'):
        for ancho in (320, 390, 768, 1024, 1440, 1920, 2560, 3840):
            alto = {3840: 2160, 2560: 1440, 1920: 1080}.get(ancho, 900 if ancho >= 1024 else 844)
            for menu in (('abierto', 'plegado') if ancho >= 1024 else ('abierto',)):
                c, pg = ctx.pagina(ancho, alto, tema, menu, cuenta='admin')
                pg.goto(u + '/admin')
                if ancho < 1024:
                    pg.locator('header button[aria-controls=top-bar-sidebar]').first.click()
                    pg.locator('[data-identidad]').wait_for(state='visible')
                d = pg.evaluate(MARCA_VISIBLE)
                ctx.ok(f'{tema} {ancho} px menú {menu}: una marca, símbolo de 28 o 32 px, sin desborde',
                       d.get('n') == 1 and d.get('simbolo') in (28, 32) and d.get('desborde', 1) <= 0, d)
                c.close()

    ctx.ok('Sin recursos locales con error (404/500)', not [f for f in fallidas if 'no-existe' not in f[1] and '999999' not in f[1]], fallidas[:5])
