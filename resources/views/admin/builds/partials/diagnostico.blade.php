{{-- Cómo salió la construcción (DESIGN.md §4) --}}
@php $avisos = count($build->avisos()); @endphp
@if ($build->status?->enProceso())
    <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-blue-50 px-2.5 text-xs font-semibold text-blue-600 dark:bg-blue-500/10 dark:text-blue-300">
        <i class="ri-loader-4-line animate-spin text-sm"></i> {{ $build->status->label() }}
    </span>
@elseif ($build->status === App\Enums\BuildStatus::Fallida)
    <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-red-50 px-2.5 text-xs font-semibold text-red-600 dark:bg-red-500/10 dark:text-red-300"
        title="{{ $build->error }}">
        <i class="ri-close-circle-line text-sm"></i> Falló
    </span>
@elseif ($avisos)
    <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-amber-50 px-2.5 text-xs font-semibold text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
        title="{{ Str::limit(implode(' · ', $build->avisos()), 400) }}">
        <i class="ri-alert-line text-sm"></i> {{ $avisos }} {{ $avisos === 1 ? 'aviso' : 'avisos' }}
    </span>
@else
    <span class="inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-full bg-green-50 px-2.5 text-xs font-semibold text-green-600 dark:bg-green-500/10 dark:text-green-300">
        <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span> Sin avisos
    </span>
@endif
