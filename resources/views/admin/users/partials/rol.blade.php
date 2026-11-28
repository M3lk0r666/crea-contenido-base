@php $rol = $usuario->getRoleNames()->first(); @endphp
@if ($rol === 'admin')
    <span class="inline-flex px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 text-xs font-medium">
        Administrador
    </span>
@elseif ($rol)
    <span class="inline-flex px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-xs font-medium">
        Creador
    </span>
@else
    <span class="inline-flex px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-medium">
        Sin rol
    </span>
@endif
