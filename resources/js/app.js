import './bootstrap';
import Sortable from 'sortablejs';
import './tooltip';
import './portapapeles';
import './capas';
import './logos';

// Listas reordenables de la pantalla de estructura.
// Cada lista declara su grupo con data-ordenable="seccion|categoria|pagina".
window.iniciarOrdenables = (raiz = document) => {
    raiz.querySelectorAll('[data-ordenable]').forEach((lista) => {
        if (lista.dataset.ordenableListo) return;
        lista.dataset.ordenableListo = '1';

        Sortable.create(lista, {
            handle: '[data-asa]',
            animation: 150,
            ghostClass: 'arrastrando',
            onEnd: () => {
                // T-16 y T-18 (correcciones autorizadas por Alberto, 01/12/2026): en
                // las listas de secciones y de categorías solo cuentan sus hijos
                // directos. Con el selector de siempre se enviaban también los
                // data-id anidados (categorías y páginas), y un número repetido
                // desordenaba la lista. Las listas de páginas siguen igual.
                const filas = ['seccion', 'categoria'].includes(lista.dataset.ordenable)
                    ? lista.querySelectorAll(':scope > [data-id]')
                    : lista.querySelectorAll('[data-id]');
                const ids = [...filas].map((fila) => fila.dataset.id);
                window.Livewire.dispatch('reordenar', {
                    tipo: lista.dataset.ordenable,
                    padre: lista.dataset.padre ?? null,
                    ids,
                });
            },
        });
    });
};

document.addEventListener('livewire:navigated', () => window.iniciarOrdenables());
document.addEventListener('DOMContentLoaded', () => window.iniciarOrdenables());
