{{--
    Avatar de una persona (fase 6.7.6, T-52). Un solo componente para Perfil,
    menú lateral, barra superior y Usuarios.

    Con foto subida (y el archivo presente en el disco de Jetstream) pinta la
    foto tal cual, sin filtros. Sin foto, o si el archivo ya no existe, pinta
    las iniciales con HTML y CSS (App\Support\Iniciales): sin servicios
    externos, sin pedir nada a nadie y sin mostrar el correo. Con el nombre
    vacío, un icono de persona. Colores: tokens primary-soft / on-primary-soft,
    los mismos en claro y oscuro que las referencias de Stitch.

        <x-avatar :usuario="$usuario" tamano="md" />

    tamano: xs (28 px) | sm (32) | md (40) | lg (64)
    Es decorativo (aria-hidden) porque el nombre siempre va al lado; si no,
    pasa «etiqueta» con el texto para lectores de pantalla.
--}}
@props([
    'usuario',
    'tamano' => 'sm',
    'etiqueta' => null,
])

@php
    $ruta = $usuario?->profile_photo_path;
    $conFoto = filled($ruta)
        && \Illuminate\Support\Facades\Storage::disk(config('jetstream.profile_photo_disk', 'public'))->exists($ruta);
    $iniciales = \App\Support\Iniciales::de($usuario?->name);
    $claseTamano = match ($tamano) {
        'xs' => 'ui-avatar-xs',
        'md' => 'ui-avatar-md',
        'lg' => 'ui-avatar-lg',
        default => 'ui-avatar-sm',
    };
@endphp

<span {{ $attributes->merge(['class' => 'ui-avatar '.$claseTamano]) }}
    @if ($etiqueta) role="img" aria-label="{{ $etiqueta }}" @else aria-hidden="true" @endif
    data-avatar="{{ $conFoto ? 'foto' : ($iniciales !== '' ? 'iniciales' : 'icono') }}">
    @if ($conFoto)
        <img src="{{ $usuario->profile_photo_url }}" alt="">
    @elseif ($iniciales !== '')
        {{ $iniciales }}
    @else
        <i class="ri-user-3-line" aria-hidden="true"></i>
    @endif
</span>
