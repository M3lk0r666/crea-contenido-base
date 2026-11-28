/*
 * Comportamiento del documento entregado.
 * Funciona abriendo el archivo con doble clic (file://): no pide red ni servidor.
 * El HTML de cada página ya viene armado desde el sistema; aquí solo se navega,
 * se busca y se ajusta el tamaño.
 */
(function () {
    'use strict';

    var D = JSON.parse(document.getElementById('datos-documento').textContent);
    var $ = function (s) { return document.querySelector(s); };

    var esc = function (s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };

    // Comparar sin acentos ni mayúsculas: "extensión" encuentra "extension".
    var norm = function (s) {
        return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    };

    /*
     * El archivo puede traer un documento o varios (un paquete por cliente).
     * Para no tener dos caminos, un documento suelto se trata como un paquete
     * de uno; «varios» solo cambia si se muestra el selector y la portada.
     */
    var documentos = D.documentos || [{ id: '', nombre: D.titulo, descripcion: D.subtitulo, secciones: D.secciones }];
    var varios = !!D.documentos && documentos.length > 1;

    var porId = {};
    var todasLasPaginas = [];

    documentos.forEach(function (doc) {
        doc.secciones.forEach(function (sec) {
            sec.documento = doc.id;

            sec.paginas.forEach(function (p) {
                p.documento = doc.id;
                p.documentoNombre = doc.nombre;
                p.seccion = sec.id;
                p.seccionNombre = sec.nombre;
                p._titulo = norm(p.titulo);
                p._etiquetas = norm(p.etiquetas);
                p._resumen = norm((p.resumen || '') + ' ' + p.categoria + ' ' + (p.ruta || ''));
                p._texto = norm(p.texto);
                porId[doc.id + '|' + sec.id + '/' + p.id] = p;
                todasLasPaginas.push(p);
            });
        });
    });

    var docActual = documentos.length ? documentos[0].id : null;
    var seccionActual = null;
    var enPortada = false;

    function documentoDe(id) {
        for (var i = 0; i < documentos.length; i++) {
            if (documentos[i].id === id) return documentos[i];
        }

        return null;
    }

    function seccionesDelActual() {
        var doc = documentoDe(docActual);

        return doc ? doc.secciones : [];
    }

    function seccionDe(id) {
        var lista = seccionesDelActual();

        for (var i = 0; i < lista.length; i++) {
            if (lista[i].id === id) return lista[i];
        }

        return null;
    }

    /** La dirección de una sección o de una página, con o sin documento delante. */
    function enlace(docId, secId, pagId) {
        var partes = [];

        if (varios) partes.push(docId);
        if (secId) partes.push(secId);
        if (pagId) partes.push(pagId);

        return '#/' + partes.join('/');
    }

    seccionActual = seccionesDelActual().length ? seccionesDelActual()[0].id : null;

    /* ------------------------- Búsqueda ------------------------- */
    /**
     * Siempre se busca en todo lo que trae el archivo: no saber dónde está
     * algo es justo el motivo por el que alguien usa un buscador. Cada
     * resultado dice de qué documento y sección viene.
     */
    function buscar(consulta) {
        var palabras = norm(consulta).split(/\s+/).filter(function (t) { return t.length > 1; });

        if (!palabras.length) return [];

        return todasLasPaginas
            .map(function (p) {
                var puntos = 0;

                for (var i = 0; i < palabras.length; i++) {
                    var t = palabras[i];
                    var parcial = 0;

                    if (p._titulo.indexOf(t) >= 0) parcial += 10;
                    if (p._etiquetas.indexOf(t) >= 0) parcial += 6;
                    if (p._resumen.indexOf(t) >= 0) parcial += 3;
                    if (p._texto.indexOf(t) >= 0) parcial += 1;

                    // Todas las palabras deben aparecer en algún lado.
                    if (!parcial) return null;

                    puntos += parcial;
                }

                return { pagina: p, puntos: puntos };
            })
            .filter(Boolean)
            .sort(function (a, b) { return b.puntos - a.puntos; })
            .map(function (r) { return r.pagina; });
    }

    function pintarResultado(p) {
        var donde = varios && p.documento !== docActual
            ? p.documentoNombre + ' › ' + p.categoria
            : (p.seccion !== seccionActual ? p.seccionNombre + ' › ' + p.categoria : p.categoria);

        return '<a class="resultado" href="' + enlace(p.documento, p.seccion, p.id) + '">' +
            '<span class="donde">' + esc(donde) + '</span>' +
            '<b>' + esc(p.titulo) + '</b>' +
            (p.resumen ? '<small>' + esc(p.resumen) + '</small>' : '') +
            '</a>';
    }

    function conectarBuscador(campo, caja, alPintar) {
        var marcado = -1;

        function pintar() {
            var valor = campo.value.trim();
            marcado = -1;

            if (!valor) {
                caja.innerHTML = '';
                if (alPintar) alPintar(false);

                return;
            }

            var encontrados = buscar(valor);

            caja.innerHTML = encontrados.length
                ? encontrados.slice(0, 8).map(pintarResultado).join('')
                : '<div class="sin-resultados">No se encontró nada para “' + esc(valor) +
                  '”. Prueba con otras palabras.</div>';

            if (alPintar) alPintar(true);
        }

        campo.addEventListener('input', pintar);

        campo.addEventListener('keydown', function (e) {
            var items = Array.prototype.slice.call(caja.querySelectorAll('.resultado'));

            if (e.key === 'Escape') {
                campo.value = '';
                pintar();
                campo.blur();

                return;
            }

            if (!items.length) return;

            if (e.key === 'ArrowDown') { marcado = Math.min(marcado + 1, items.length - 1); e.preventDefault(); }
            else if (e.key === 'ArrowUp') { marcado = Math.max(marcado - 1, 0); e.preventDefault(); }
            else if (e.key === 'Enter') { (items[marcado] || items[0]).click(); return; }
            else return;

            items.forEach(function (it, i) { it.classList.toggle('marcado', i === marcado); });
            items[marcado].scrollIntoView({ block: 'nearest' });
        });

        return pintar;
    }

    /* ------------------------- Iconos ------------------------- */
    // Trazos sencillos en SVG: el archivo no puede cargar fuentes de iconos.
    var TRAZOS = {
        lupa: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        casa: '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        mayor: '<path d="m9 6 6 6-6 6"/>',
        izquierda: '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
        derecha: '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        imprimir: '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        rayo: '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        reloj: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        libro: '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/><path d="M8 7h7"/>',
        hoja: '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
        capas: '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        arriba: '<path d="M12 19V5"/><path d="m6 11 6-6 6 6"/>'
    };

    function icono(nombre, clase) {
        return '<svg class="' + (clase || 'ico') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
            'stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + TRAZOS[nombre] + '</svg>';
    }

    var lupa = icono('lupa');

    function plural(n, uno, varios) {
        return n + ' ' + (n === 1 ? uno : varios);
    }

    /* ------------------------- Menú ------------------------- */
    function pintarDocumentos() {
        var caja = $('#documentos');

        if (!caja) return;

        if (!varios) { caja.style.display = 'none'; return; }

        caja.innerHTML = '<p class="secciones-titulo">Documentos</p>' +
            '<div class="docs">' + documentos.map(function (d) {
                return '<button data-doc="' + esc(d.id) + '" class="' + (!enPortada && d.id === docActual ? 'activa' : '') + '">' +
                    esc(d.nombre) + '<small>' + d.paginas + '</small></button>';
            }).join('') + '</div>';
    }

    function pintarSecciones() {
        $('#secciones').innerHTML = seccionesDelActual().map(function (s) {
            return '<button data-seccion="' + esc(s.id) + '" class="' + (s.id === seccionActual ? 'activa' : '') + '">' +
                esc(s.nombre) + (s.activa ? '' : '<small>' + esc(s.estado || 'en preparación') + '</small>') + '</button>';
        }).join('');
    }

    function pintarMenu(paginaActual) {
        var seccion = seccionDe(seccionActual);

        if (!seccion) { $('#menu').innerHTML = ''; return; }

        var html = '';

        if (varios) {
            html += '<a href="#/" class="inicio">' + icono('izquierda', 'ico-sm') + 'Todos los documentos</a>';
        }

        html += '<a href="' + enlace(docActual, seccion.id) + '" class="inicio ' + (!paginaActual ? 'activo' : '') + '">' +
            icono('casa', 'ico-sm') + 'Inicio · ' + esc(seccion.nombre) + '</a>';

        seccion.categorias.forEach(function (categoria) {
            var paginas = seccion.paginas.filter(function (p) { return p.categoria === categoria; });

            if (!paginas.length) return;

            html += '<div class="menu-categoria">' + esc(categoria) + '</div>';
            html += paginas.map(function (p) {
                return '<a href="' + enlace(docActual, seccion.id, p.id) + '" class="' + (paginaActual === p.id ? 'activo' : '') + '">' +
                    '<span class="punto"></span><span>' + esc(p.titulo_menu) +
                    (p.borrador ? ' <span class="etiqueta-borrador">borrador</span>' : '') + '</span></a>';
            }).join('');
        });

        $('#menu').innerHTML = html;
    }

    /* ------------------------- Vistas ------------------------- */
    function pie() {
        var doc = documentoDe(docActual);
        var version = (varios && doc && !enPortada) ? doc.version : D.version;

        return '<footer class="pie-documento"><div class="columnas">' +
            '<div><b>' + esc(D.titulo) + '</b><p>' +
            (version ? 'Versión ' + esc(version) + ' · ' : '') + 'Generada el ' + esc(D.generado) + '</p></div>' +
            '<div>' + (D.pie ? '<b>' + esc(D.pie) + '</b>' : '') +
            (D.subtitulo ? '<p>' + esc(D.subtitulo) + '</p>' : '') + '</div>' +
            '<div class="der"><b>Acceso rápido</b><div class="enlaces">' +
            '<button type="button" data-ir="inicio">Volver al inicio</button><span>·</span>' +
            '<button type="button" data-ir="arriba">Ir arriba</button></div></div>' +
            '</div><div class="cinta">' + esc(D.titulo) + (D.pie ? ' · ' + esc(D.pie) : '') + '</div></footer>';
    }

    /** Una tarjeta de procedimiento, con su categoría arriba. */
    function tarjeta(p, tono) {
        return '<a class="tarjeta" data-categoria="' + esc(p.categoria) + '" href="' + enlace(p.documento, p.seccion, p.id) + '">' +
            '<div class="texto"><div class="arriba"><span class="etiqueta tono-' + tono + '">' + esc(p.categoria) + '</span>' +
            (p.borrador ? '<span class="etiqueta-borrador">borrador</span>' : '') + '</div>' +
            '<b>' + esc(p.titulo_menu) + '</b>' +
            (p.resumen ? '<small>' + esc(p.resumen) + '</small>' : '') + '</div>' +
            '<div class="abajo"><span>' + (p.actualizado ? icono('reloj', 'ico-sm') + esc(p.actualizado) : icono('hoja', 'ico-sm') + 'Procedimiento') +
            '</span><span class="flecha">' + icono('derecha') + '</span></div></a>';
    }

    /** El color de cada categoría: se reparten los tres del tema, en orden. */
    function tonoDe(seccion, categoria) {
        return (seccion.categorias.indexOf(categoria) % 3) + 1;
    }

    /** La primera pantalla de un paquete: qué documentos trae. */
    function vistaPaquete() {
        $('#menu').innerHTML = '';

        var html = '<section class="portada">' +
            '<span class="pildora"><span class="punto"></span>' + esc(plural(documentos.length, 'documento', 'documentos')) +
            ' · ' + esc(plural(todasLasPaginas.length, 'página', 'páginas')) + '</span>' +
            '<h1>' + esc(D.titulo) + '</h1>' +
            '<p>Elige el documento que necesitas consultar, o busca directamente aquí abajo.</p>' +
            '<div class="buscar">' + lupa +
            '<input id="q" type="search" autocomplete="off" placeholder="Busca en todos los documentos…"><kbd>/</kbd></div>' +
            '<div class="resultados" id="resultados"></div></section>' +
            '<section class="bloque"><div class="bloque-titulo"><div>' + icono('capas') + '<h2>Documentos</h2></div>' +
            '<span>Lo que contiene este archivo</span></div>' +
            '<div class="colecciones">' + documentos.map(function (d, i) {
                var temas = d.secciones.map(function (s) { return s.nombre; }).slice(0, 3);

                return '<a class="coleccion tono-' + ((i % 3) + 1) + '" href="' + enlace(d.id) + '">' +
                    '<div><div class="arriba"><span class="icono">' + icono('libro') + '</span>' +
                    '<div class="datos">' + (d.version ? '<span class="pildora">v' + esc(d.version) + '</span>' : '') +
                    '<div>' + esc(plural(d.paginas, 'página', 'páginas')) + '</div></div></div>' +
                    '<h3>' + esc(d.nombre) + '</h3>' +
                    (d.descripcion ? '<p>' + esc(d.descripcion) + '</p>' : '') +
                    (temas.length ? '<div class="contenido-principal"><b>Contenido principal</b><ul>' +
                        temas.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('') + '</ul></div>' : '') +
                    '</div><span class="boton">Abrir documento ' + icono('derecha', 'ico-sm') + '</span></a>';
            }).join('') + '</div></section>';

        $('#principal').innerHTML = html + pie();

        var campo = $('#q');

        conectarBuscador(campo, $('#resultados'));

        if (window.innerWidth > 900) campo.focus();
    }

    function vistaInicio() {
        var seccion = seccionDe(seccionActual);

        pintarMenu(null);

        if (!seccion) {
            $('#principal').innerHTML = '<div class="preparacion"><h2>Sin contenido</h2>' +
                '<p>Este documento todavía no tiene páginas publicadas.</p></div>';

            return;
        }

        var frecuentes = (seccion.frecuentes || [])
            .map(function (id) { return porId[docActual + '|' + seccion.id + '/' + id]; })
            .filter(Boolean);

        var conPaginas = seccion.categorias.filter(function (c) {
            return seccion.paginas.some(function (p) { return p.categoria === c; });
        });

        var doc = documentoDe(docActual);

        var html = '<section class="portada">' +
            '<span class="pildora"><span class="punto"></span>' +
            esc((varios && doc ? doc.nombre + ' · ' : '') + seccion.nombre) + '</span>' +
            '<h1>¿Qué necesitas hacer?</h1>' +
            (seccion.descripcion ? '<p>' + esc(seccion.descripcion) + '</p>' : '') +
            '<div class="buscar">' + lupa +
            '<input id="q" type="search" autocomplete="off" placeholder="' +
            esc(varios ? 'Busca en todos los documentos…' : (seccion.ejemplo || 'Escribe lo que necesitas hacer…')) +
            '"><kbd>/</kbd></div>' +
            '<div class="resultados" id="resultados"></div>' +
            (conPaginas.length > 1
                ? '<div class="filtros" id="filtros"><span>Filtro rápido:</span>' +
                  '<button type="button" class="chip activo" data-filtro="">Todos (' + seccion.paginas.length + ')</button>' +
                  conPaginas.map(function (c) {
                      var cuantas = seccion.paginas.filter(function (p) { return p.categoria === c; }).length;

                      return '<button type="button" class="chip" data-filtro="' + esc(c) + '">' + esc(c) + ' (' + cuantas + ')</button>';
                  }).join('') + '</div>'
                : '') +
            '</section>';

        if (!seccion.activa) {
            html += '<div class="preparacion"><h2>' + esc(seccion.nombre) + ' · ' + esc(seccion.estado || 'en preparación') + '</h2>' +
                '<p>Esta sección se completará más adelante.</p></div>';
        }

        if (frecuentes.length) {
            html += '<section class="bloque" data-bloque="frecuentes"><div class="bloque-titulo"><div>' + icono('rayo') +
                '<h2>Frecuentes</h2></div><span>Los procedimientos más consultados</span></div><div class="tarjetas">' +
                frecuentes.map(function (p) { return tarjeta(p, tonoDe(seccion, p.categoria)); }).join('') + '</div></section>';
        }

        conPaginas.forEach(function (categoria) {
            var paginas = seccion.paginas.filter(function (p) { return p.categoria === categoria; });

            html += '<section class="bloque grupo" data-categoria="' + esc(categoria) + '"><div class="bloque-titulo"><div><h2>' +
                esc(categoria) + '</h2></div><span>' + plural(paginas.length, 'procedimiento', 'procedimientos') +
                '</span></div><div class="tarjetas">' +
                paginas.map(function (p) { return tarjeta(p, tonoDe(seccion, categoria)); }).join('') + '</div></section>';
        });

        $('#principal').innerHTML = html + pie();

        var campo = $('#q');

        conectarBuscador(campo, $('#resultados'));

        var filtros = $('#filtros');

        if (filtros) {
            filtros.addEventListener('click', function (e) {
                var chip = e.target.closest('[data-filtro]');

                if (!chip) return;

                var elegido = chip.getAttribute('data-filtro');

                Array.prototype.forEach.call(filtros.querySelectorAll('.chip'), function (c) {
                    c.classList.toggle('activo', c === chip);
                });

                Array.prototype.forEach.call(document.querySelectorAll('#principal .grupo'), function (g) {
                    g.hidden = !!elegido && g.getAttribute('data-categoria') !== elegido;
                });

                Array.prototype.forEach.call(document.querySelectorAll('[data-bloque="frecuentes"] .tarjeta'), function (t) {
                    t.hidden = !!elegido && t.getAttribute('data-categoria') !== elegido;
                });

                var bloque = document.querySelector('[data-bloque="frecuentes"]');

                if (bloque) bloque.hidden = !bloque.querySelector('.tarjeta:not([hidden])');
            });
        }

        if (window.innerWidth > 900) campo.focus();
    }

    /** «En esta página»: los apartados (##) de la página, si hay más de uno. */
    function indiceDe(articulo) {
        var titulos = Array.prototype.slice.call(articulo.querySelectorAll('h2'));

        if (titulos.length < 2) return null;

        titulos.forEach(function (h, i) { h.setAttribute('data-apartado', i); });

        return titulos;
    }

    var espia = null;

    function vigilarIndice(titulos) {
        if (espia) window.removeEventListener('scroll', espia);

        espia = null;

        if (!titulos) return;

        var botones = document.querySelectorAll('#indice-pagina button');
        var pendiente = false;

        espia = function () {
            if (pendiente) return;

            pendiente = true;

            window.requestAnimationFrame(function () {
                pendiente = false;

                var actual = 0;

                titulos.forEach(function (h, i) {
                    if (h.getBoundingClientRect().top <= 140) actual = i;
                });

                Array.prototype.forEach.call(botones, function (b, i) { b.classList.toggle('activo', i === actual); });
            });
        };

        window.addEventListener('scroll', espia, { passive: true });
        espia();
    }

    function vistaPagina(pagina) {
        var seccion = seccionDe(pagina.seccion);
        var hermanas = seccion.paginas;
        var i = hermanas.indexOf(pagina);
        var anterior = hermanas[i - 1];
        var siguiente = hermanas[i + 1];
        var sep = icono('mayor', 'sep');

        var ruta = pagina.ruta
            ? '<div class="ruta"><span class="lbl">Ruta en el portal</span>' +
              pagina.ruta.split(/›|>/).map(function (p) {
                  return '<span class="paso">' + esc(p.trim()) + '</span>';
              }).join('<span class="sep">›</span>') + '</div>'
            : '';

        $('#principal').innerHTML =
            '<div class="migas-barra"><nav class="migas" aria-label="Ruta de navegación">' +
            (varios ? '<a href="#/">' + icono('casa', 'ico-sm') + esc(D.titulo) + '</a>' + sep : '') +
            '<a href="' + enlace(docActual, seccion.id) + '">' + (varios ? '' : icono('casa', 'ico-sm')) + esc(seccion.nombre) + '</a>' + sep +
            '<span>' + esc(pagina.categoria) + '</span>' + sep +
            '<span class="actual">' + esc(pagina.titulo_menu) + '</span></nav>' +
            '<div class="migas-acciones">' +
            (pagina.actualizado ? '<span class="pildora pildora-neutra">' + icono('reloj', 'ico-sm') + 'Actualizado: ' + esc(pagina.actualizado) + '</span>' : '') +
            '<button class="boton-suave" id="imprimir" type="button">' + icono('imprimir') + 'Imprimir</button></div></div>' +
            '<header class="pagina-cabecera"><div class="insignias">' +
            '<span class="pildora">' + esc(seccion.nombre) + ' · ' + esc(pagina.categoria) + '</span>' +
            (pagina.borrador ? '<span class="etiqueta-borrador">borrador</span>' : '') + '</div>' +
            '<h1>' + esc(pagina.titulo) + '</h1>' +
            (pagina.resumen ? '<p class="resumen">' + esc(pagina.resumen) + '</p>' : '') +
            ruta + '</header>' +
            '<div class="pagina-cuerpo" id="pagina-cuerpo"><article class="documento cuerpo">' + pagina.html + '</article></div>' +
            '<nav class="pie-pagina" aria-label="Página anterior y siguiente">' +
            (anterior
                ? '<a href="' + enlace(docActual, seccion.id, anterior.id) + '"><span class="icono">' + icono('izquierda') + '</span>' +
                  '<span class="texto"><small>Anterior</small><b>' + esc(anterior.titulo_menu) + '</b></span></a>'
                : '') +
            (siguiente
                ? '<a class="siguiente" href="' + enlace(docActual, seccion.id, siguiente.id) + '">' +
                  '<span class="texto"><small>Siguiente</small><b>' + esc(siguiente.titulo_menu) + '</b></span>' +
                  '<span class="icono">' + icono('derecha') + '</span></a>'
                : '') +
            '</nav>' + pie();

        $('#imprimir').addEventListener('click', function () { window.print(); });

        var cuerpo = $('#pagina-cuerpo');
        var titulos = indiceDe(cuerpo.querySelector('article'));

        if (titulos) {
            cuerpo.classList.add('con-indice');
            cuerpo.insertAdjacentHTML('beforeend', '<div class="indice-pagina" id="indice-pagina"><p>En esta página</p>' +
                titulos.map(function (h, n) {
                    return '<button type="button" data-apartado="' + n + '">' + esc(h.textContent.trim()) + '</button>';
                }).join('') + '</div>');

            $('#indice-pagina').addEventListener('click', function (e) {
                var boton = e.target.closest('button');

                if (boton) titulos[+boton.getAttribute('data-apartado')].scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }

        // Fotos verticales (de teléfono) al lado de los pasos
        Array.prototype.forEach.call(document.querySelectorAll('.pantalla .pantalla-imagen img'), function (img) {
            function acomodar() {
                var pantalla = img.closest('.pantalla');
                var pasos = pantalla.querySelector('.pantalla-pasos');

                if (img.naturalHeight > img.naturalWidth * 0.8 && pasos && pasos.textContent.trim()) {
                    pantalla.classList.add('vertical');
                }
            }

            img.complete ? acomodar() : img.addEventListener('load', acomodar);
        });

        Array.prototype.forEach.call(document.querySelectorAll('.pantalla-imagen'), function (marco) {
            marco.addEventListener('click', function () {
                var img = marco.querySelector('img');

                if (!img) return;

                $('#visor-imagen').src = img.src;
                $('#visor').classList.add('abierto');
            });
        });

        pintarMenu(pagina.id);
        window.scrollTo(0, 0);
        vigilarIndice(titulos);
    }

    /* ------------------------- Tamaño del texto ------------------------- */
    var PASOS = [0.9, 1, 1.1, 1.2, 1.3, 1.4, 1.5];
    var manual = null;

    try {
        var guardado = parseFloat(localStorage.getItem('documento-tam'));

        if (guardado) manual = guardado;
    } catch (e) { /* sin almacenamiento: se usa el automático */ }

    function tamAutomatico() {
        var ancho = window.screen.width;

        return ancho >= 3000 ? 1.4 : ancho >= 2400 ? 1.25 : ancho >= 1900 ? 1.1 : 1;
    }

    function aplicarTam() {
        var factor = window.innerWidth <= 900 ? 1 : (manual || tamAutomatico());

        document.documentElement.style.zoom = factor;
        document.documentElement.style.setProperty('--z', factor);
        $('#tam-valor').textContent = Math.round(factor * 100) + '%';
        $('#tam-valor').title = manual ? 'Volver al tamaño automático' : 'Tamaño automático según la pantalla';
        $('#tam-valor').classList.toggle('manual', !!manual);
        $('#tam-auto').classList.toggle('activo', !manual);
    }

    function cambiarTam(direccion) {
        var actual = manual || tamAutomatico();
        var i = PASOS.findIndex(function (p) { return p >= actual - 0.001; });

        if (i < 0) i = PASOS.length - 1;
        if (direccion > 0 && PASOS[i] > actual + 0.001) i--;

        manual = PASOS[Math.max(0, Math.min(PASOS.length - 1, i + direccion))];

        try { localStorage.setItem('documento-tam', manual); } catch (e) { /* no pasa nada */ }

        aplicarTam();
    }

    /* ------------------------- Navegación ------------------------- */
    function ruta() {
        document.body.classList.remove('menu-abierto');

        var partes = decodeURIComponent(location.hash.replace(/^#\/?/, ''))
            .split('/')
            .filter(function (p) { return p !== ''; });

        var idDocumento = varios ? partes.shift() : docActual;
        var idSeccion = partes[0];
        var idPagina = partes[1];

        $('#hq').value = '';
        $('#hresultados').innerHTML = '';
        $('#hbuscar').classList.remove('abierto');

        // Sin documento en la dirección: la portada del paquete.
        if (varios && !idDocumento) {
            enPortada = true;
            docActual = documentos[0].id;
            seccionActual = seccionesDelActual().length ? seccionesDelActual()[0].id : null;

            document.body.classList.add('en-inicio');
            document.body.classList.add('en-paquete');
            pintarDocumentos();
            $('#secciones').innerHTML = '';
            vistaPaquete();
            document.title = D.titulo;

            return;
        }

        enPortada = false;
        document.body.classList.remove('en-paquete');

        if (idDocumento && documentoDe(idDocumento)) {
            if (idDocumento !== docActual) {
                docActual = idDocumento;
                seccionActual = seccionesDelActual().length ? seccionesDelActual()[0].id : null;
            }
        }

        if (idSeccion && seccionDe(idSeccion)) {
            seccionActual = idSeccion;
        }

        pintarDocumentos();
        pintarSecciones();

        var pagina = idPagina ? porId[docActual + '|' + seccionActual + '/' + idPagina] : null;

        document.body.classList.toggle('en-inicio', !pagina);

        if (pagina) {
            vistaPagina(pagina);
            document.title = pagina.titulo + ' · ' + D.titulo;
        } else {
            vistaInicio();
            document.title = (documentoDe(docActual) ? documentoDe(docActual).nombre + ' · ' : '') + D.titulo;
        }
    }

    window.addEventListener('hashchange', ruta);

    $('#secciones').addEventListener('click', function (e) {
        var boton = e.target.closest('button');

        if (boton) location.hash = enlace(docActual, boton.dataset.seccion);
    });

    if ($('#documentos')) {
        $('#documentos').addEventListener('click', function (e) {
            var boton = e.target.closest('button');

            if (boton) location.hash = enlace(boton.dataset.doc);
        });
    }

    $('#btn-menu').addEventListener('click', function () {
        document.body.classList.toggle('menu-abierto');
    });

    $('#principal').addEventListener('click', function (e) {
        document.body.classList.remove('menu-abierto');

        var ir = e.target.closest('[data-ir]');

        if (!ir) return;

        if (ir.getAttribute('data-ir') === 'arriba') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            location.hash = enPortada || !seccionActual ? '#/' : enlace(docActual, seccionActual);
            window.scrollTo(0, 0);
        }
    });

    $('#visor').addEventListener('click', function () {
        $('#visor').classList.remove('abierto');
    });

    var hbuscar = $('#hbuscar');

    conectarBuscador($('#hq'), $('#hresultados'), function (hay) {
        hbuscar.classList.toggle('abierto', hay);
    });

    $('#hq').addEventListener('focus', function () {
        if ($('#hresultados').innerHTML) hbuscar.classList.add('abierto');
    });

    document.addEventListener('click', function (e) {
        if (!hbuscar.contains(e.target)) hbuscar.classList.remove('abierto');
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') $('#visor').classList.remove('abierto');

        var atajo = (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k';

        if (atajo || (e.key === '/' && document.activeElement.tagName !== 'INPUT')) {
            e.preventDefault();
            ($('#q') || $('#hq')).focus();
        }
    });

    $('#tam-mas').addEventListener('click', function () { cambiarTam(1); });
    $('#tam-menos').addEventListener('click', function () { cambiarTam(-1); });
    function tamAuto() {
        manual = null;

        try { localStorage.removeItem('documento-tam'); } catch (e) { /* no pasa nada */ }

        aplicarTam();
    }

    $('#tam-valor').addEventListener('click', tamAuto);
    $('#tam-auto').addEventListener('click', tamAuto);

    window.addEventListener('resize', aplicarTam);

    // «24 páginas» junto al título. En un paquete el subtítulo ya lo dice.
    if ($('#barra-cuenta') && !varios) {
        $('#barra-cuenta').innerHTML = icono('hoja', 'ico-sm') + esc(plural(todasLasPaginas.length, 'página', 'páginas'));
    }

    aplicarTam();
    ruta();
})();
