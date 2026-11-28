import './bootstrap';
import Sortable from 'sortablejs';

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
                const ids = [...lista.querySelectorAll('[data-id]')].map((fila) => fila.dataset.id);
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
