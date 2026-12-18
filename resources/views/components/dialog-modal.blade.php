{{--
    Modal de diálogo de Jetstream con el aspecto de x-studio.modal (fase 6.7.6):
    cabecera con título, cuerpo y pie con los botones a la derecha. Lo usan
    Perfil (confirmar contraseña, cerrar las demás sesiones) y las pantallas
    apagadas de API y de eliminar la cuenta. Mismos slots: title, content, footer.
--}}
@props(['id' => null, 'maxWidth' => null])

<x-modal :id="$id" :maxWidth="$maxWidth" {{ $attributes }}>
    <header class="border-b border-ui-border px-6 py-4">
        <h2 class="text-ui-headline-md text-ui-on-surface">{{ $title }}</h2>
    </header>

    <div class="px-6 py-5 text-ui-body-md text-ui-on-surface-muted">
        {{ $content }}
    </div>

    <footer class="flex flex-wrap items-center justify-end gap-3 border-t border-ui-border bg-ui-surface px-6 py-4">
        {{ $footer }}
    </footer>
</x-modal>
