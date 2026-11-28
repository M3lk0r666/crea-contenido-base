{{-- Lista de clientes. Diseño «Creador Studio», con sus propias clases dark: --}}
<x-admin-layout title="Clientes | {{ config('app.name') }}" :breadcrumbs="[['name' => 'Clientes']]">
    <div class="space-y-6">
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="space-y-1">
                <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">Clientes</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">Cada cliente agrupa sus manuales, guías y tutoriales.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.clients.export') }}"
                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950">
                    <i class="ri-download-2-line text-slate-500 dark:text-slate-400"></i>
                    Exportar
                </a>

                @can('create', App\Models\Client::class)
                    <button type="button" x-on:click="$dispatch('cliente-crear')"
                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                        <i class="ri-add-line text-base"></i>
                        Nuevo cliente
                    </button>
                @endcan
            </div>
        </header>

        <livewire:clients.resumen />

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] sm:p-6 dark:border-slate-800 dark:bg-slate-900">
            <livewire:clients.table />
        </section>
    </div>

    @can('create', App\Models\Client::class)
        <livewire:clients.form />
    @endcan
</x-admin-layout>
