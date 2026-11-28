{{--
    Pestañas por formato (y «Con avisos») encima de la barra de construcciones.
    Mueven los filtros «Formato» y «Avisos» de rappasoft.
--}}
@php
    $conteo = $this->conteoPorPestana();
    $formato = (string) ($this->getAppliedFilterWithValue('formato') ?? '');
    $avisos = (string) ($this->getAppliedFilterWithValue('avisos') ?? '');
    $actual = $avisos === 'con' ? 'avisos' : ($avisos === '' ? $formato : null);
    $pestanas = [
        '' => ['Todas', null],
        'pdf' => ['PDF', 'bg-red-500'],
        'zip' => ['ZIP', 'bg-indigo-500'],
        'html' => ['HTML autocontenido', 'bg-sky-500'],
        'avisos' => ['Con avisos', 'ri-alert-line text-amber-500'],
    ];
@endphp
<div class="-mx-1 mb-4 flex items-center gap-1 overflow-x-auto border-b border-slate-200 px-1 dark:border-slate-800" role="tablist" aria-label="Construcciones por formato">
    @foreach ($pestanas as $valor => [$etiqueta, $marca])
        @php $activa = $actual === (string) $valor; @endphp
        <button type="button" role="tab" aria-selected="{{ $activa ? 'true' : 'false' }}"
            wire:click="verPestana('{{ $valor }}')"
            @class([
                '-mb-px flex flex-none items-center gap-2 whitespace-nowrap border-b-2 px-3 py-2.5 text-[13px] font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                'border-indigo-600 text-indigo-700 dark:border-indigo-400 dark:text-indigo-300' => $activa,
                'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' => ! $activa,
            ])>
            @if ($marca && str_starts_with($marca, 'ri-'))
                <i class="{{ $marca }} text-sm"></i>
            @elseif ($marca)
                <span class="h-2 w-2 rounded-full {{ $marca }}"></span>
            @endif
            {{ $etiqueta }}
            <span @class([
                'flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-xs font-medium',
                'bg-indigo-600 text-white' => $activa,
                'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' => ! $activa,
            ])>{{ $conteo[$valor] ?? 0 }}</span>
        </button>
    @endforeach
</div>
