{{--
    Celda «Usuario»: foto o iniciales (<x-avatar>, desde la 6.7.6), nombre
    y, si es la propia cuenta, «Eres tú». Editorial Sand (fase 6.7.1).

    La foto solo se pinta si la persona subió una (profile_photo_path): sin
    ella, Jetstream devolvería la de un servicio externo, y el portal no carga
    recursos de fuera (R-02). La foto va tal cual, sin filtros ni tintes.
--}}
<div class="flex min-w-[12rem] max-w-[22rem] items-center gap-3">
    {{-- Fase 6.7.6 (T-52): el mismo avatar local del resto del portal --}}
    <x-avatar :usuario="$usuario" tamano="md" />
    <div class="min-w-0">
        <span class="block text-ui-title-sm text-ui-on-surface [overflow-wrap:anywhere]">{{ $usuario->name }}</span>
        @if ($usuario->is(auth()->user()))
            <span class="ui-insignia ui-insignia-marca mt-0.5">Eres tú</span>
        @endif
    </div>
</div>
