/*
 * Copiar texto al portapapeles (fase 6.6.8.3).
 *
 * window.copiarTexto(texto) devuelve una promesa que se resuelve en true solo
 * si el texto llegó de verdad al portapapeles, y en false si no se pudo. Así
 * la pantalla confirma «Copiado» únicamente cuando funcionó.
 *
 * 1. API moderna (navigator.clipboard.writeText). El navegador solo la ofrece
 *    en un contexto seguro: HTTPS, o http://localhost / 127.0.0.1. Es la que
 *    se usa en producción.
 * 2. Si no existe (HTTP con otro nombre, p. ej. un dominio local de XAMPP o la
 *    IP de la red) o el navegador la rechaza, se copia como lo hace Ctrl+C:
 *    un área de texto temporal, fuera de la vista, seleccionada y copiada con
 *    document.execCommand('copy') dentro del mismo clic. No pide permisos
 *    nuevos ni desactiva ninguna protección del navegador; funciona porque la
 *    persona hizo clic.
 *
 * No toca el editor: el área temporal cuelga de <body>, no lanza eventos de
 * escritura y se borra al terminar; el foco y la selección vuelven a donde
 * estaban. El mismo código sirve en desarrollo (HTTP) y en producción (HTTPS).
 */
function copiarConSeleccion(texto) {
    const activo = document.activeElement;
    const seleccion = document.getSelection();
    const rangos = [];
    for (let i = 0; seleccion && i < seleccion.rangeCount; i++) rangos.push(seleccion.getRangeAt(i));

    const area = document.createElement('textarea');
    area.value = texto;
    area.setAttribute('readonly', '');
    area.setAttribute('aria-hidden', 'true');
    area.tabIndex = -1;
    area.style.cssText = 'position:fixed;top:0;left:-9999px;width:1px;height:1px;opacity:0;pointer-events:none;';
    document.body.appendChild(area);

    let copiado = false;
    try {
        area.select();
        area.setSelectionRange(0, texto.length);
        copiado = document.execCommand('copy');
    } catch (e) {
        copiado = false;
    }
    area.remove();

    if (activo && typeof activo.focus === 'function') activo.focus({ preventScroll: true });
    if (seleccion) {
        seleccion.removeAllRanges();
        rangos.forEach((r) => seleccion.addRange(r));
    }
    return copiado;
}

window.copiarTexto = async (texto) => {
    if (window.isSecureContext && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
            await navigator.clipboard.writeText(texto);
            return true;
        } catch (e) {
            // Rechazada (permiso, documento sin foco…): se intenta como Ctrl+C.
        }
    }
    return copiarConSeleccion(texto);
};
