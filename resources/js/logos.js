/*
 * Lámina de los logotipos (fase 7.0, T-14).
 *
 * Los logotipos de clientes y de la empresa emisora se muestran sobre una
 * lámina clara fija (la misma en claro y en oscuro, como en Welcome y en el
 * acceso). Un logotipo claro con transparencia (blanco, por ejemplo) no se
 * vería sobre ella: para esos, y solo para esos, la lámina pasa a oscura.
 *
 * Se decide mirando la imagen en el navegador, ya cargada: luminancia media de
 * los píxeles visibles (alfa > 40). No se toca el archivo, no se aplican
 * filtros, no se recorta y no se guarda nada (sin campos nuevos en la base).
 * Un logotipo con fondo propio (sin transparencia) se queda en la lámina clara.
 *
 * Marcado: <img data-logo> dentro de un contenedor con [data-lamina-logo];
 * el resultado va en data-fondo-logo="oscuro" del contenedor.
 */
const cache = new Map();

function analizar(img) {
    if (cache.has(img.currentSrc)) return cache.get(img.currentSrc);
    let resultado = 'claro';
    try {
        const lado = 48;
        const lienzo = document.createElement('canvas');
        lienzo.width = lado; lienzo.height = lado;
        const ctx = lienzo.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(img, 0, 0, lado, lado);
        const px = ctx.getImageData(0, 0, lado, lado).data;
        let suma = 0, visibles = 0, transparentes = 0;
        for (let i = 0; i < px.length; i += 4) {
            if (px[i + 3] > 40) {
                suma += (0.2126 * px[i] + 0.7152 * px[i + 1] + 0.0722 * px[i + 2]) / 255;
                visibles++;
            } else {
                transparentes++;
            }
        }
        // Claro (luminancia media ≥ 0,8) y con transparencia: sobre la lámina clara se perdería.
        if (visibles && transparentes > px.length / 4 * 0.05 && suma / visibles >= 0.8) resultado = 'oscuro';
    } catch (e) {
        // Imagen de otro origen o sin decodificar: se queda en la lámina clara.
    }
    cache.set(img.currentSrc, resultado);
    return resultado;
}

// Configuración la usa para empezar su vista previa en la lámina que usará el portal.
window.fondoDeLogo = (img) => (img.complete && img.naturalWidth ? analizar(img) : 'claro');

function aplicar(raiz = document) {
    raiz.querySelectorAll('[data-lamina-logo] img[data-logo]').forEach((img) => {
        if (! img.complete || ! img.naturalWidth) return;
        const lamina = img.closest('[data-lamina-logo]');
        const fondo = analizar(img);
        if (fondo === 'oscuro') lamina.setAttribute('data-fondo-logo', 'oscuro');
        else lamina.removeAttribute('data-fondo-logo');
    });
}

// Las imágenes que terminan de cargar (incluidas las que llegan con Livewire).
document.addEventListener('load', (e) => {
    if (e.target instanceof HTMLImageElement && e.target.matches('[data-lamina-logo] img[data-logo]')) aplicar(e.target.parentElement);
}, true);
document.addEventListener('DOMContentLoaded', () => aplicar());
document.addEventListener('livewire:navigated', () => aplicar());
// Livewire vuelve a dibujar tablas y fichas: el atributo puesto aquí se pierde y se repone.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => succeed(() => requestAnimationFrame(() => aplicar())));
});
