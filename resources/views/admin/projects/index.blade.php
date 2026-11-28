{{-- Lista de proyectos. Diseño «Creador Studio», con sus propias clases dark: --}}
@php
    $usuario = auth()->user();
    $total = App\Models\Project::query()->unless(
        $usuario->veTodoElContenido(),
        fn ($q) => $q->whereHas('creators', fn ($c) => $c->whereKey($usuario->getKey()))
    )->count();
@endphp
<x-admin-layout title="Proyectos | {{ config('app.name') }}" :breadcrumbs="[['name' => 'Proyectos']]">
    <div class="min-w-0 space-y-6">
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">Proyectos</h1>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $total }} {{ $total === 1 ? 'proyecto' : 'proyectos' }}</span>
                </div>
                <p class="max-w-2xl text-sm text-slate-500 dark:text-slate-400">Cada proyecto es un documento que se construye y se entrega.</p>
            </div>

            @can('create', App\Models\Project::class)
                <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
                    {{-- Traer una guía que ya existe en Word, sin volver a escribirla --}}
                    <button type="button" x-on:click="$dispatch('importar-word')"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                        <i class="ri-file-word-2-line text-base"></i> Importar de Word
                    </button>

                    <button type="button" x-on:click="$dispatch('proyecto-crear')"
                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                        <i class="ri-add-line text-base"></i> Nuevo proyecto
                    </button>
                </div>
            @endcan
        </header>

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] sm:p-6 dark:border-slate-800 dark:bg-slate-900">
            <livewire:projects.table />
        </section>

        <livewire:projects.resumen />
    </div>

    @can('create', App\Models\Project::class)
        <livewire:projects.form />
        <livewire:projects.duplicar />
        <livewire:import.desde-word />
    @endcan
</x-admin-layout>
