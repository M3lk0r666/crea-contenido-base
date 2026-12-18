{{--
    Celda «Rol». Un rol es una autorización, no un estado: insignias de marca
    (administrador) o neutras, con icono y texto; nunca éxito, aviso ni error.
    Editorial Sand (fase 6.7.1). Los roles personalizados de Roles y permisos
    salen con su nombre (antes se llamaban todos «Creador», T-50).
    Super Admin (6.7.1.1): insignia de marca con escudo y un candado con el
    tooltip «Cuenta protegida del sistema» (enfocable, con nombre accesible).
--}}
@php
    // La cuenta Super Admin tiene los roles admin y super-admin: se muestra como Super Admin (fase 6.7.1.1).
    $esSuperAdmin = $usuario->getRoleNames()->contains(App\Support\CuentaProtegida::ROL);
    $rol = $usuario->getRoleNames()->first();
    $nombres = ['admin' => 'Administrador', 'creador' => 'Creador'];
    $iconos = ['admin' => 'ri-shield-user-line', 'creador' => 'ri-quill-pen-line'];
@endphp
@if ($esSuperAdmin)
    <span class="inline-flex items-center gap-1.5">
        <span class="ui-insignia ui-insignia-marca">
            <i class="ri-shield-star-line" aria-hidden="true"></i>
            <span>{{ App\Support\CuentaProtegida::NOMBRE }}</span>
        </span>
        <span tabindex="0" role="img" aria-label="Cuenta protegida del sistema" data-tip="Cuenta protegida del sistema"
            class="inline-flex h-6 w-6 items-center justify-center rounded-ui-sm text-ui-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
            <i class="ri-lock-line text-sm" aria-hidden="true"></i>
        </span>
    </span>
@elseif ($rol)
    <span @class(['ui-insignia max-w-[12rem]', 'ui-insignia-marca' => $rol === 'admin'])>
        <i class="{{ $iconos[$rol] ?? 'ri-user-settings-line' }}" aria-hidden="true"></i>
        <span class="truncate">{{ $nombres[$rol] ?? Str::ucfirst(str_replace('-', ' ', $rol)) }}</span>
    </span>
@else
    <span class="ui-insignia border border-dashed border-ui-border-strong bg-transparent text-ui-on-surface-muted">
        <i class="ri-forbid-line" aria-hidden="true"></i>
        Sin rol
    </span>
@endif
