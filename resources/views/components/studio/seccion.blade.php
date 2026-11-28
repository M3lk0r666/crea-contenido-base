{{-- Bloque de un formulario: letra, título y sus campos --}}
@props(['letra', 'titulo', 'descripcion' => null])

<section {{ $attributes->merge(['class' => 'space-y-5']) }}>
    <div class="flex items-start gap-3">
        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-md bg-indigo-600 text-xs font-semibold text-white">{{ $letra }}</span>
        <div>
            <h3 class="text-base font-semibold leading-6 tracking-tight text-slate-900 dark:text-slate-100">{{ $titulo }}</h3>
            @if ($descripcion)
                <p class="text-[13px] text-slate-500 dark:text-slate-400">{{ $descripcion }}</p>
            @endif
        </div>
    </div>
    {{ $slot }}
</section>
