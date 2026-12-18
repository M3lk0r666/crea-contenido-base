{{-- Lista de usuarios. Editorial Sand (fase 6.7.1): encabezado de módulo y tarjeta con la tabla, como Clientes y Proyectos. --}}
<x-admin-layout title="Usuarios" :breadcrumbs="[['name' => 'Usuarios']]">
    <div class="min-w-0 space-y-6">
        {{-- Encabezado de módulo: título headline-lg (R-36) y acciones --}}
        <header class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="space-y-1">
                <h1 class="text-ui-headline-lg text-ui-on-background">Usuarios</h1>
                <p class="text-ui-body-md text-ui-on-surface-muted">
                    El registro público está desactivado: las cuentas se crean aquí.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-button variante="secundario" icono="ri-shield-check-line" etiqueta="Roles y permisos"
                    href="{{ route('admin.roles.index') }}" />

                @can('create', App\Models\User::class)
                    <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Nuevo usuario"
                        x-on:click="$dispatch('usuario-crear')" />
                @endcan
            </div>
        </header>

        <section class="ui-tarjeta p-4 sm:p-5" aria-label="Lista de usuarios">
            <livewire:users.table />
        </section>
    </div>

    @can('create', App\Models\User::class)
        <livewire:users.form />
    @endcan
</x-admin-layout>
