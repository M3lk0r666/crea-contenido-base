{{--
    Composición de las pantallas de acceso (fase 6.7.5, Editorial Sand).

    Escritorio (lg+): a la izquierda el área editorial (45 %, surface-
    secondary): la marca Doc’s Studio, una ilustración de hojas hecha con
    CSS, la frase editorial y, abajo, la empresa emisora. A la derecha el área
    funcional (55 %): selector de tema, título de la operación (Inter, H1),
    descripción, formulario de hasta 420 px y acciones.

    Celular y tableta: solo el área funcional, con la marca arriba; la frase
    pasa, compacta, debajo del formulario. Nunca hay que atravesar la
    decoración para llegar al formulario.

    Atributos:
        titulo        título de la operación (único H1 de la página)
        descripcion   una o dos frases bajo el título
        icono         clase de Remix Icon del cuadro junto al título (opcional)
        volver        false para no ofrecer «Volver al inicio» (contraseña
                      provisional: no hay salida que evite el cambio)

    El slot «logo» que pasan las vistas de Jetstream se ignora: la identidad
    es Doc’s Studio (R-76). La frase la elige App\Support\FrasesEditoriales
    una vez por página; la misma se muestra en el panel y en el celular.
--}}
@props(['titulo' => null, 'descripcion' => null, 'icono' => null, 'volver' => true])

@inject('ajustesSistema', 'App\Services\Ajustes\AjustesDelSistema')
@inject('almacenLogos', 'App\Services\Media\AlmacenDeLogos')
@inject('frasesEditoriales', 'App\Support\FrasesEditoriales')
@php
    $empresa = trim($ajustesSistema->obtener('empresa_nombre'));
    $rutaLogo = $ajustesSistema->obtener('empresa_logo');
    $logoEmpresa = filled($rutaLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($rutaLogo)
        ? $almacenLogos->url($rutaLogo)
        : null;
    $frase = $frasesEditoriales->elegir(session()->driver());
@endphp

<div class="grid min-h-screen grid-cols-1 lg:grid-cols-[minmax(0,45fr)_minmax(0,55fr)]">

    {{-- Área editorial (solo escritorio) --}}
    <aside class="relative hidden flex-col justify-between gap-10 border-r border-ui-border bg-ui-surface-secondary px-10 py-10 lg:flex xl:px-14 xl:py-12"
        aria-label="Doc’s Studio">
        <x-marca variante="palabra" :href="route('bienvenida')"
            class="self-start rounded-ui-xs font-ui-display text-[22px] font-medium leading-7 tracking-[-0.2px] text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary focus-visible:ring-offset-2 focus-visible:ring-offset-ui-surface-secondary" />

        <div class="mx-auto flex w-full max-w-[30rem] flex-col gap-10">
            {{-- Hojas superpuestas: decoración, sin datos --}}
            <div class="relative h-44 xl:h-52" aria-hidden="true">
                <div class="absolute left-10 top-3 h-full w-[62%] rotate-[-4deg] rounded-ui-md border border-ui-border bg-ui-background"></div>
                <div class="absolute left-4 top-0 flex h-full w-[66%] flex-col gap-2.5 rounded-ui-md border border-ui-border bg-ui-surface p-5 shadow-ui-card">
                    <span class="h-0.5 w-8 rounded-full bg-ui-primary"></span>
                    <span class="h-2.5 w-3/5 rounded-full bg-ui-border"></span>
                    <span class="mt-1 h-1.5 w-full rounded-full bg-ui-surface-secondary"></span>
                    <span class="h-1.5 w-11/12 rounded-full bg-ui-surface-secondary"></span>
                    <span class="h-1.5 w-4/5 rounded-full bg-ui-surface-secondary"></span>
                    <span class="mt-auto flex items-center gap-1.5">
                        <span class="h-1.5 w-1.5 rounded-full bg-ui-primary"></span>
                        <span class="h-1.5 w-1/3 rounded-full bg-ui-primary/30"></span>
                    </span>
                </div>
                <div class="absolute right-0 top-8 flex w-[36%] flex-col gap-2 rounded-ui-md border border-ui-border bg-ui-surface p-4 shadow-ui-card">
                    <i class="ri-quill-pen-line text-[18px] text-ui-primary"></i>
                    <span class="h-1.5 w-full rounded-full bg-ui-surface-secondary"></span>
                    <span class="h-1.5 w-2/3 rounded-full bg-ui-surface-secondary"></span>
                </div>
            </div>

            <x-acceso.frase :frase="$frase" />
        </div>

        <div class="flex flex-col gap-4">
            @if ($empresa !== '' || $logoEmpresa)
                <div class="flex min-w-0 items-center gap-3" data-emisor>
                    @if ($logoEmpresa)
                        <span class="flex h-12 flex-none items-center justify-center rounded-ui-md ui-lamina-logo px-3" data-lamina-logo>
                            <img src="{{ $logoEmpresa }}" alt="{{ $empresa !== '' ? 'Logotipo de '.$empresa : 'Logotipo de la empresa' }}"
                                class="h-8 w-auto max-w-[8rem] object-contain" data-logo-emisor data-logo>
                        </span>
                    @endif
                    @if ($empresa !== '')
                        <p class="min-w-0 [overflow-wrap:anywhere]">
                            <span class="block text-ui-label-md text-ui-on-surface-muted">Portal de documentación de</span>
                            <span class="block text-ui-title-sm text-ui-on-surface">{{ $empresa }}</span>
                        </p>
                    @endif
                </div>
            @endif
            <p class="text-ui-label-md text-ui-on-surface-muted">Uso interno · Las cuentas las crea quien administra el portal.</p>
        </div>
    </aside>

    {{-- Área funcional --}}
    <main class="flex min-w-0 flex-col bg-ui-surface px-5 py-5 sm:px-8 lg:px-12 lg:py-8 xl:px-16">
        <div class="flex items-center justify-between gap-3">
            <x-marca variante="palabra" :href="route('bienvenida')"
                class="rounded-ui-xs font-ui-display text-[20px] font-medium leading-7 tracking-[-0.2px] text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary focus-visible:ring-offset-2 focus-visible:ring-offset-ui-surface lg:invisible"
                data-marca-movil />
            <x-selector-tema />
        </div>

        <div class="mx-auto my-auto w-full max-w-[420px] py-8 lg:py-12">
            <div class="mb-6 flex items-start gap-3">
                @if ($icono)
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-ui bg-ui-primary-soft text-ui-on-primary-soft" aria-hidden="true">
                        <i class="{{ $icono }} text-xl"></i>
                    </span>
                @endif
                <div class="min-w-0">
                    <h1 class="text-ui-headline-lg text-ui-on-surface">{{ $titulo }}</h1>
                    @if ($descripcion)
                        <p class="mt-1.5 text-ui-body-md text-ui-on-surface-muted">{{ $descripcion }}</p>
                    @endif
                </div>
            </div>

            {{ $slot }}

            <x-acceso.frase :frase="$frase" compacta class="mt-10 border-t border-ui-border pt-6 lg:hidden" />
        </div>

        <div class="flex flex-col-reverse items-center justify-between gap-3 text-ui-label-md text-ui-on-surface-muted sm:flex-row">
            <p class="text-center sm:text-left">© {{ now()->year }}{{ $empresa !== '' ? ' '.$empresa : '' }} · Doc’s Studio</p>
            @if ($volver)
                <a href="{{ route('bienvenida') }}" class="ui-enlace inline-flex items-center gap-1 text-ui-label-md">
                    <i class="ri-arrow-left-line" aria-hidden="true"></i> Volver al inicio
                </a>
            @endif
        </div>
    </main>
</div>
