<x-admin-layout title="Usuarios | {{ config('app.name') }}" :breadcrumbs="[['name' => 'Usuarios']]">
    <div class="bg-white border border-gray-200 rounded-lg">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-b border-gray-200">
            <div>
                <h1 class="text-lg font-semibold text-gray-900">Usuarios</h1>
                <p class="text-sm text-gray-500">
                    El registro público está desactivado: las cuentas se crean aquí.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <x-button variante="terciario" icono="ri-shield-check-line" etiqueta="Roles y permisos"
                    href="{{ route('admin.roles.index') }}" />

                @can('create', App\Models\User::class)
                    <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Nuevo usuario"
                        x-on:click="$dispatch('usuario-crear')" />
                @endcan
            </div>
        </div>

        <div class="p-4">
            <livewire:users.table />
        </div>
    </div>

    @can('create', App\Models\User::class)
        <livewire:users.form />
    @endcan
</x-admin-layout>
