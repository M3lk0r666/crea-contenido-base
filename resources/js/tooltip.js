/*
 * Tooltip de Editorial Sand (fase 6.6.8.1).
 *
 * Reemplaza el tooltip nativo (atributo title) en el shell y el editor.
 * Cualquier elemento con data-tip="Texto" lo usa; no hace falta Alpine ni
 * registrar nada, porque los eventos se escuchan una sola vez en el
 * documento (sirve también para lo que Livewire vuelve a pintar).
 *
 *   data-tip="Texto"          el texto (se puede enlazar: x-bind:data-tip)
 *   data-tip-lado="right"     top (por omisión), bottom, right o left
 *   data-tip-plegado          solo con el menú lateral plegado en escritorio
 *   data-tip-siempre          también con aria-expanded="true" (conmutadores
 *                             que no abren un menú, como plegar el lateral)
 *
 * Reglas (DESIGN_SYSTEM §8.10):
 * - Aparece con el ratón tras una breve espera y con el foco del teclado
 *   (no con el foco que deja un clic). Se va al salir, al perder el foco, al
 *   hacer clic o pulsar Enter o Espacio, al desplazar la página y con Esc.
 *   Si lo abrió el teclado, ese Esc no cierra nada más; si lo abrió el ratón,
 *   Esc cierra también el modal o el cajón, como siempre. Tras un clic, el
 *   elemento no vuelve a sacarlo hasta que el puntero sale. No aparece en un
 *   botón cuyo menú o panel está abierto (aria-expanded="true").
 * - En pantallas táctiles no aparece: no queda ningún tooltip colgado.
 * - Nunca hay dos: si el elemento conserva un title, se retira al pasar.
 * - El nombre accesible no depende del tooltip: el elemento conserva su
 *   aria-label o su texto oculto; mientras se ve, el tooltip se enlaza con
 *   aria-describedby solo si dice algo distinto del nombre.
 */

const ESPERA_RATON = 400;
const ESPERA_FOCO = 150;
const MARGEN = 8;
const SEPARACION = 6;

let globo = null;
let actual = null;
let espera = null;
let salida = null;
let origen = null;      // 'raton' o 'teclado': quién lo pidió
let pulsado = null;     // elemento recién pulsado: no vuelve a mostrar tooltip
let silencioHasta = 0;  // por si Livewire lo repinta bajo el puntero
let puntoPulsado = null;

function crearGlobo() {
    if (globo) return globo;
    globo = document.createElement('div');
    globo.id = 'ui-tip';
    globo.className = 'ui-tip';
    globo.setAttribute('role', 'tooltip');
    globo.hidden = true;
    // Pasar del elemento al tooltip no lo cierra (WCAG 1.4.13).
    globo.addEventListener('pointerenter', () => clearTimeout(salida));
    globo.addEventListener('pointerleave', () => ocultar());
    document.body.appendChild(globo);
    return globo;
}

function objetivoDe(nodo) {
    return nodo instanceof Element ? nodo.closest('[data-tip]') : null;
}

function permitido(el) {
    const texto = (el.dataset.tip || '').trim();
    if (!texto) return false;
    // Con su menú o panel abierto, el botón ya no necesita tooltip (y Esc es del panel).
    // data-tip-siempre: para conmutadores cuyo aria-expanded no abre un menú (plegar el lateral).
    if (el.getAttribute('aria-expanded') === 'true' && !('tipSiempre' in el.dataset)) return false;
    if ('tipPlegado' in el.dataset) {
        return document.documentElement.classList.contains('menu-plegado')
            && window.matchMedia('(min-width: 1024px)').matches;
    }
    return true;
}

function nombreAccesible(el) {
    return (el.getAttribute('aria-label') || el.textContent || '').replace(/\s+/g, ' ').trim();
}

function colocar(el) {
    const caja = el.getBoundingClientRect();
    const ancho = globo.offsetWidth;
    const alto = globo.offsetHeight;
    const vw = document.documentElement.clientWidth;
    const vh = document.documentElement.clientHeight;
    let lado = el.dataset.tipLado || 'top';

    // Si no cabe del lado pedido, se usa el contrario.
    if (lado === 'top' && caja.top - alto - SEPARACION < MARGEN) lado = 'bottom';
    else if (lado === 'bottom' && caja.bottom + alto + SEPARACION > vh - MARGEN) lado = 'top';
    else if (lado === 'right' && caja.right + ancho + SEPARACION > vw - MARGEN) lado = 'left';
    else if (lado === 'left' && caja.left - ancho - SEPARACION < MARGEN) lado = 'right';

    let x;
    let y;
    if (lado === 'top' || lado === 'bottom') {
        x = caja.left + caja.width / 2 - ancho / 2;
        y = lado === 'top' ? caja.top - alto - SEPARACION : caja.bottom + SEPARACION;
    } else {
        x = lado === 'right' ? caja.right + SEPARACION : caja.left - ancho - SEPARACION;
        y = caja.top + caja.height / 2 - alto / 2;
    }

    // Siempre dentro de la ventana.
    x = Math.min(Math.max(x, MARGEN), vw - ancho - MARGEN);
    y = Math.min(Math.max(y, MARGEN), vh - alto - MARGEN);

    globo.style.left = `${Math.round(x)}px`;
    globo.style.top = `${Math.round(y)}px`;
    globo.dataset.lado = lado;
}

function mostrar(el) {
    if (!el.isConnected || !permitido(el)) return;
    crearGlobo();
    // El tooltip nativo nunca convive con este.
    if (el.hasAttribute('title')) el.removeAttribute('title');

    const texto = el.dataset.tip.trim();
    globo.textContent = texto;
    globo.hidden = false;
    colocar(el);
    globo.dataset.visible = '';
    actual = el;

    if (texto !== nombreAccesible(el)) {
        const previo = el.getAttribute('aria-describedby');
        el.dataset.tipDescribedby = previo ?? '';
        el.setAttribute('aria-describedby', previo ? `${previo} ui-tip` : 'ui-tip');
    }
}

function ocultar() {
    clearTimeout(espera);
    clearTimeout(salida);
    if (actual && 'tipDescribedby' in actual.dataset) {
        const previo = actual.dataset.tipDescribedby;
        if (previo) actual.setAttribute('aria-describedby', previo);
        else actual.removeAttribute('aria-describedby');
        delete actual.dataset.tipDescribedby;
    }
    actual = null;
    origen = null;
    if (globo) {
        delete globo.dataset.visible;
        globo.hidden = true;
    }
}

function programar(el, ms, quien) {
    clearTimeout(espera);
    clearTimeout(salida);
    if (actual === el) return;
    if (actual) ocultar();
    espera = setTimeout(() => { origen = quien; mostrar(el); }, ms);
}

// Ratón (no táctil ni lápiz): pointerover burbujea, pointerenter no.
document.addEventListener('pointerover', (e) => {
    if (e.pointerType !== 'mouse') return;
    const el = objetivoDe(e.target);
    if (!el) return;
    if (el.hasAttribute('title')) el.removeAttribute('title');
    // Tras un clic, el botón no vuelve a sacar tooltip aunque Livewire lo repinte
    // bajo el puntero; hace falta salir de él (o que pase un momento).
    if (el === pulsado) return;
    if (Date.now() < silencioHasta && puntoPulsado) {
        const c = el.getBoundingClientRect();
        if (puntoPulsado.x >= c.left && puntoPulsado.x <= c.right && puntoPulsado.y >= c.top && puntoPulsado.y <= c.bottom) return;
    }
    programar(el, ESPERA_RATON, 'raton');
});

document.addEventListener('pointerout', (e) => {
    if (e.pointerType !== 'mouse') return;
    const el = objetivoDe(e.target);
    if (!el || el.contains(e.relatedTarget)) return;
    if (globo && globo.contains(e.relatedTarget)) return;
    if (el === pulsado) pulsado = null;
    clearTimeout(espera);
    if (actual === el) {
        clearTimeout(salida);
        salida = setTimeout(ocultar, 100);
    }
});

// Un clic o un toque nunca dejan tooltip a la vista.
document.addEventListener('pointerdown', (e) => {
    ocultar();
    pulsado = objetivoDe(e.target);
    puntoPulsado = { x: e.clientX, y: e.clientY };
    silencioHasta = Date.now() + 800;
}, true);

// Foco del teclado (el que deja un clic no cuenta: :focus-visible).
document.addEventListener('focusin', (e) => {
    const el = objetivoDe(e.target);
    if (!el || el !== e.target) return;
    let visible = true;
    try { visible = el.matches(':focus-visible'); } catch (_) { /* navegador antiguo */ }
    if (visible) programar(el, ESPERA_FOCO, 'teclado');
});

document.addEventListener('focusout', (e) => {
    const el = objetivoDe(e.target);
    if (el && (el === actual || espera)) ocultar();
});

// Activar con el teclado (Enter o Espacio) lo oculta, igual que un clic.
// Esc siempre lo cierra. Si lo pidió el foco del teclado, ese Esc no hace nada
// más (el modal o el cajón se cierran con el siguiente); si lo pidió el ratón,
// Esc sigue su camino y cierra también lo que corresponda.
window.addEventListener('keydown', (e) => {
    if ((e.key === 'Enter' || e.key === ' ') && (actual || espera)) { ocultar(); return; }
    if (e.key !== 'Escape' || (!actual && !espera)) return;
    const delTeclado = actual && origen === 'teclado';
    ocultar();
    if (delTeclado) {
        e.stopImmediatePropagation();
        e.preventDefault();
    }
}, true);

window.addEventListener('scroll', () => { if (actual || espera) ocultar(); }, true);
window.addEventListener('resize', () => ocultar());
document.addEventListener('livewire:navigated', () => ocultar());

// Si Livewire quita el elemento mientras se ve, el tooltip se va con él.
setInterval(() => { if (actual && !actual.isConnected) ocultar(); }, 500);
