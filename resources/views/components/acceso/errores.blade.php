{{--
    Resumen de errores de las pantallas de acceso (fase 6.7.5). Cada error
    también aparece junto a su campo (x-acceso.campo). Los mensajes son los
    de Fortify y de la aplicación, sin cambios.
--}}
@if ($errors->any())
    <x-acceso.aviso tipo="error" {{ $attributes }}>
        @if ($errors->count() === 1)
            <p>{{ $errors->first() }}</p>
        @else
            <p class="font-medium">Revisa lo siguiente:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </x-acceso.aviso>
@endif
