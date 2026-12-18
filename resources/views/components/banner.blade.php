{{--
    Aviso de Jetstream en la parte de arriba (session('flash.banner') o el evento
    «banner-message»). Hoy nada del portal lo dispara (solo funciones de Jetstream
    que están apagadas), pero vive en el App Shell, así que lleva Editorial Sand
    (fase 7.0): colores semánticos de los tokens, icono de Remix y texto, no solo
    color. Mismos datos y mismo comportamiento que el componente original; va al
    principio del contenido (antes quedaba debajo de la barra superior fija).
--}}
@props(['style' => session('flash.bannerStyle', 'success'), 'message' => session('flash.banner')])

<div x-data="{{ json_encode(['show' => true, 'style' => $style, 'message' => $message]) }}"
    :class="{
        'border-ui-success/30 bg-ui-success-soft text-ui-on-success-soft': style == 'success',
        'border-ui-error/30 bg-ui-error-soft text-ui-on-error-soft': style == 'danger',
        'border-ui-warning/30 bg-ui-warning-soft text-ui-on-warning-soft': style == 'warning',
        'border-ui-border bg-ui-info-soft text-ui-on-info-soft': style != 'success' && style != 'danger' && style != 'warning',
    }"
    class="mb-6 rounded-ui-md border"
    style="display: none;"
    x-show="show && message"
    x-on:banner-message.window="
        style = event.detail.style;
        message = event.detail.message;
        show = true;
    "
    role="status" data-banner>
    <div class="flex items-center justify-between gap-3 px-4 py-2">
        <p class="flex min-w-0 items-center gap-2 text-ui-label-lg">
            <i class="flex-none text-lg" aria-hidden="true"
                :class="{
                    'ri-checkbox-circle-line': style == 'success',
                    'ri-error-warning-line': style == 'danger',
                    'ri-alert-line': style == 'warning',
                    'ri-information-line': style != 'success' && style != 'danger' && style != 'warning',
                }"></i>
            <span class="truncate" x-text="message"></span>
        </p>
        <button type="button" class="ui-btn ui-btn-terciario ui-btn-icono -my-1 flex-none text-current" aria-label="Cerrar aviso"
            x-on:click="show = false">
            <i class="ri-close-line" aria-hidden="true"></i>
        </button>
    </div>
</div>
