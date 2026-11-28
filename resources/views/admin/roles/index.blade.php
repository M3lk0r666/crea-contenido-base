<x-admin-layout title="Roles y permisos | {{ config('app.name') }}" :breadcrumbs="[
    ['name' => 'Usuarios', 'href' => route('admin.users.index')],
    ['name' => 'Roles y permisos'],
]">
    {{-- El encabezado vive en el componente: ahí están el aviso de cambios y los botones --}}
    <livewire:roles.permissions />
</x-admin-layout>
