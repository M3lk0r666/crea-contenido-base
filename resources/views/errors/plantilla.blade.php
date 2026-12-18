{{--
    Páginas de error de Doc’s Studio (fase 6.7.7). Sencillas y autosuficientes:
    no consultan la base de datos, la sesión, la configuración institucional,
    Livewire ni el correo, así un fallo del sistema no provoca otro al pintar
    el error. Los estilos de Vite se cargan solo si el manifiesto existe y sin
    que un problema con él rompa la página; si faltan, un estilo mínimo en
    línea (con los tokens de Editorial Sand como respaldo) la deja legible.
    No muestran el mensaje de la excepción, trazas ni datos internos. Con
    APP_DEBUG=true Laravel sigue mostrando su página de depuración, y las
    peticiones que piden JSON siguen recibiendo JSON.

    Variables: $codigo, $titulo (pestaña y encabezado), $mensaje.
--}}
@php
    $estilos = '';
    try {
        if (is_file(public_path('build/manifest.json'))) {
            $estilos = (string) \Illuminate\Support\Facades\Vite::__invoke(['resources/css/app.css'])->toHtml();
        }
    } catch (\Throwable $e) {
        $estilos = '';
    }
    $inicio = url('/');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ \App\Support\Identidad::titulo($titulo) }}</title>
    @include('partials.favicon')
    @include('partials.tema-inicial')
    {!! $estilos !!}
    <link rel="stylesheet" href="{{ asset('assets/remix-icon/remixicon.css') }}">
    <style>
        /* Respaldo mínimo por si no hay estilos compilados */
        html { color-scheme: light; }
        html.dark { color-scheme: dark; }
        body { margin: 0; font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            background: rgb(var(--ui-background, 244 241 235)); color: rgb(var(--ui-on-background, 41 40 36)); }
        html.dark body { background: rgb(var(--ui-background, 23 22 20)); color: rgb(var(--ui-on-background, 236 232 223)); }
        .error-caja { max-width: 32rem; margin: 0 auto; padding: 4rem 1.5rem; }
        .error-codigo { font-family: "JetBrains Mono", ui-monospace, monospace; letter-spacing: .08em; }
        .error-acciones a, .error-acciones button { font: inherit; }
    </style>
</head>
<body class="min-h-screen bg-ui-background font-sans text-ui-body-md text-ui-on-background antialiased">
    <main class="error-caja flex min-h-screen flex-col justify-center" data-error="{{ $codigo }}">
        <x-marca variante="completa" :href="$inicio" class="self-start" />

        <section class="mt-10 rounded-ui-md border border-ui-border bg-ui-surface p-6 sm:p-8">
            <p class="error-codigo text-ui-mono-sm font-ui-mono uppercase text-ui-on-surface-muted">Error {{ $codigo }}</p>
            <h1 class="mt-2 text-ui-headline-lg text-ui-on-surface">{{ $titulo }}</h1>
            <p class="mt-3 text-ui-body-md text-ui-on-surface-muted">{{ $mensaje }}</p>

            <div class="error-acciones mt-6 flex flex-wrap items-center gap-2">
                <a href="{{ $inicio }}" class="ui-btn ui-btn-primario"><i class="ri-home-4-line" aria-hidden="true"></i> Ir al inicio</a>
                <button type="button" onclick="history.length > 1 ? history.back() : (location.href = '{{ $inicio }}')" class="ui-btn ui-btn-secundario">
                    <i class="ri-arrow-left-line" aria-hidden="true"></i> Volver
                </button>
            </div>
        </section>
    </main>
</body>
</html>
