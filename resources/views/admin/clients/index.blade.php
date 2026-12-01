{{-- Lista de clientes. Editorial Sand (fase 6.5.2): tokens ui-* y patrones de módulo. --}}
<x-admin-layout title="Clientes | {{ config('app.name') }}" :breadcrumbs="[['name' => 'Clientes']]">
    <div class="min-w-0 space-y-6">
        {{-- Encabezado de módulo: título headline-lg (R-36) y acciones --}}
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="space-y-1">
                <h1 class="text-ui-headline-lg text-ui-on-background">Clientes</h1>
                <p class="text-ui-body-md text-ui-on-surface-muted">Cada cliente agrupa sus manuales, guías y tutoriales.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-button variante="secundario" icono="ri-download-2-line" etiqueta="Exportar"
                    href="{{ route('admin.clients.export') }}" />

                @can('create', App\Models\Client::class)
                    <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Nuevo cliente"
                        x-on:click="$dispatch('cliente-crear')" />
                @endcan
            </div>
        </header>

        <livewire:clients.resumen />

        <section class="ui-tarjeta p-4 sm:p-5" aria-label="Lista de clientes">
            <livewire:clients.table />
        </section>
    </div>

    @can('create', App\Models\Client::class)
        <livewire:clients.form />
    @endcan
</x-admin-layout>
