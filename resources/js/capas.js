/*
 * Un Esc cierra solo la capa de arriba (fase 7.0, T-47).
 *
 * Los diálogos y modales de WireUI, los cajones del editor (Capturas, Cómo
 * escribir) y el modal de notas escuchan Esc en window. Antes, un Esc con el
 * historial abierto encima de Capturas cerraba los dos, y el diálogo de borrar
 * una nota cerraba también el modal de notas.
 *
 * Este oyente se registra antes que los de Alpine (este archivo carga antes de
 * que Livewire arranque Alpine) y decide quién recibe el Esc:
 *   1. un diálogo de confirmación de WireUI abierto: solo él;
 *   2. si no, el modal de WireUI abierto de más arriba: solo él (si es «persistent», nadie);
 *   3. si no hay ninguno, el Esc sigue su camino de siempre.
 * Los Esc que ya atendió algo más cercano (un menú dentro del modal que hace
 * stopPropagation) no llegan aquí. No cambia ningún z-index ni ningún modal.
 */
const datos = (el) => (window.Alpine ? window.Alpine.$data(el) : null);

window.addEventListener('keydown', (evento) => {
    if (evento.key !== 'Escape' || evento.defaultPrevented || ! window.Alpine) return;

    const dialogo = [...document.querySelectorAll('[x-data^="wireui_dialog"]')].find((el) => datos(el)?.show);
    if (dialogo) {
        evento.stopImmediatePropagation();
        datos(dialogo).handleEscape();
        return;
    }

    // El de arriba entre los modales de WireUI que están abiertos de verdad (el
    // registro de WireUI puede conservar uno ya cerrado si Livewire lo redibujó).
    const abiertos = [...document.querySelectorAll('[x-data^="wireui_modal"]')].filter((el) => datos(el)?.show);
    if (! abiertos.length) return;
    const orden = window.Alpine.store('wireui:modal')?.actives ?? [];
    const modal = abiertos.sort((a, b) => orden.lastIndexOf(datos(a).id) - orden.lastIndexOf(datos(b).id)).pop();

    evento.stopImmediatePropagation();
    // Un modal «persistent» de WireUI no se cierra con Esc: se respeta.
    if (modal.hasAttribute('x-on:keydown.escape.window')) datos(modal).close();
});
