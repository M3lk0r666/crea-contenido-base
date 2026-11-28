{{--
    Marco de todas las pantallas de acceso (login, recuperar contraseña,
    código de dos pasos…). Diseño «Creador Studio»: panel de marca a la
    izquierda en escritorio y el formulario a la derecha.

    El slot «logo» que pasan las vistas de Jetstream se ignora: la marca sale
    de los ajustes del sistema, igual que en la bienvenida.
--}}
@inject('ajustesSistema', 'App\Services\Ajustes\AjustesDelSistema')
@inject('almacenLogos', 'App\Services\Media\AlmacenDeLogos')
@php
    $empresa = $ajustesSistema->obtener('empresa_nombre') ?: config('app.name');
    $logoEmpresa = $almacenLogos->url($ajustesSistema->obtener('empresa_logo'));
@endphp

<div class="grid min-h-screen grid-cols-1 bg-white lg:grid-cols-12">

    {{-- Panel de marca (solo escritorio) --}}
    <div class="relative hidden flex-col justify-between overflow-hidden border-r border-indigo-100 bg-indigo-50 p-12 lg:col-span-5 lg:flex xl:col-span-6">
        <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-indigo-200/40 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-24 h-96 w-96 rounded-full bg-indigo-300/30 blur-3xl"></div>

        <a href="{{ route('bienvenida') }}" class="relative z-10 flex items-center gap-3">
            @if ($logoEmpresa)
                <img src="{{ $logoEmpresa }}" alt="" class="h-10 w-auto rounded-xl">
            @else
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                    <i class="ri-book-2-line text-xl"></i>
                </span>
            @endif
            <span>
                <span class="block text-lg font-bold tracking-tight text-slate-900">{{ config('app.name') }}</span>
                <span class="block text-xs font-semibold uppercase tracking-wider text-indigo-500">Documentación técnica</span>
            </span>
        </a>

        <div class="relative z-10 my-auto max-w-lg pt-8">
            <h2 class="text-3xl font-bold leading-tight tracking-tight text-slate-900">
                Tu espacio de trabajo para crear documentación profesional.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-slate-600">
                Organiza los proyectos de cada cliente, edita el contenido con vista previa y
                construye el documento que se entrega, desde un solo lugar.
            </p>

            {{-- Ilustración: no son datos reales del sistema --}}
            <div class="mt-8 space-y-3 rounded-xl border border-indigo-100 bg-white/90 p-5 shadow-lg backdrop-blur" aria-hidden="true">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <span class="flex items-center gap-2 text-xs font-semibold text-slate-800">
                        <span class="h-2.5 w-2.5 rounded-full bg-indigo-600"></span>
                        Proyectos recientes
                    </span>
                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-600">En línea</span>
                </div>
                <div class="space-y-2">
                    @foreach ([
                        ['Manual de la PBX Grandstream', 'UACM · Versión 2.1', 'Publicado', 'bg-green-50 text-green-600', 'bg-green-600'],
                        ['Guía de Administración de Telefonía', 'UACM · Versión 1.2', 'Borrador', 'bg-amber-50 text-amber-600', 'bg-amber-500'],
                    ] as [$titulo, $meta, $estado, $color, $punto])
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50 p-2.5 text-xs">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-800">{{ $titulo }}</p>
                                <p class="text-[11px] text-slate-500">{{ $meta }}</p>
                            </div>
                            <span class="inline-flex h-6 flex-none items-center gap-1.5 rounded-full px-2 text-[11px] font-semibold {{ $color }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $punto }}"></span>
                                {{ $estado }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="relative z-10 flex items-center justify-between text-xs text-slate-500">
            <span>&copy; {{ now()->year }} {{ $empresa }}</span>
            <span>Sistema interno</span>
        </div>
    </div>

    {{-- Formulario --}}
    <div class="mx-auto flex w-full max-w-xl flex-col justify-between p-8 sm:p-12 lg:col-span-7 lg:p-16 xl:col-span-6">
        <div class="mb-8 flex items-center justify-between lg:hidden">
            <a href="{{ route('bienvenida') }}" class="flex items-center gap-2.5">
                @if ($logoEmpresa)
                    <img src="{{ $logoEmpresa }}" alt="" class="h-8 w-auto rounded-lg">
                @else
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <i class="ri-book-2-line"></i>
                    </span>
                @endif
                <span class="text-base font-bold text-slate-900">{{ config('app.name') }}</span>
            </a>
        </div>

        <div class="my-auto w-full">
            {{ $slot }}
        </div>

        <div class="pt-6 text-center text-xs text-slate-400">
            <a href="{{ route('bienvenida') }}" class="inline-flex items-center gap-1 transition-colors hover:text-indigo-600">
                <i class="ri-arrow-left-line"></i> Volver al inicio
            </a>
        </div>
    </div>
</div>
