{{--
    Pestañas por estado, encima de la barra de la tabla de proyectos.
    Mueven el mismo filtro «Estado» de rappasoft, así que se ven también como
    etiqueta de filtro y se limpian igual.
--}}
@php
    $conteo = $this->conteoPorEstado();
    $actual = (string) ($this->getAppliedFilterWithValue('estado') ?? '');
    $pestanas = ['' => 'Todos'] + collect(App\Enums\ProjectStatus::cases())->mapWithKeys(fn ($e) => [$e->value => $e->label()])->all();
@endphp
<div class="-mx-1 mb-4 flex items-center gap-1 overflow-x-auto border-b border-slate-200 px-1 dark:border-slate-800" role="tablist" aria-label="Proyectos por estado">
    @foreach ($pestanas as $valor => $etiqueta)
        @php $activa = $actual === (string) $valor; @endphp
        <button type="button" role="tab" aria-selected="{{ $activa ? 'true' : 'false' }}"
            wire:click="verEstado('{{ $valor }}')"
            @class([
                '-mb-px flex flex-none items-center gap-2 whitespace-nowrap border-b-2 px-3 py-2.5 text-[13px] font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                'border-indigo-600 text-indigo-700 dark:border-indigo-400 dark:text-indigo-300' => $activa,
                'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' => ! $activa,
            ])>
            {{ $etiqueta }}
            <span @class([
                'flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-xs font-medium',
                'bg-indigo-600 text-white' => $activa,
                'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' => ! $activa,
            ])>{{ $conteo[$valor] ?? 0 }}</span>
        </button>
    @endforeach
</div>
