{{--
    Frase del panel editorial (fase 6.7.5). Recibe la entrada ya elegida por
    App\Support\FrasesEditoriales (una por página dibujada). Es una cita:
    <figure> con <blockquote> y <figcaption>; no es un aviso, así que no
    lleva role="alert" ni aria-live. Todo el texto se escapa.

        compacta: versión para celular, debajo del formulario.
--}}
@props(['frase' => null, 'compacta' => false])

@if ($frase)
    <figure {{ $attributes->merge(['class' => 'min-w-0']) }} data-frase="{{ $frase['id'] }}">
        <blockquote>
            <p @class([
                'font-ui-display font-medium text-ui-on-surface',
                'text-[22px] leading-[32px] tracking-[-0.2px] xl:text-[26px] xl:leading-[36px]' => ! $compacta,
                'text-[17px] leading-[26px]' => $compacta,
            ])><span class="text-ui-primary" aria-hidden="true">“</span>{{ $frase['texto'] }}<span class="text-ui-primary" aria-hidden="true">”</span></p>
        </blockquote>
        <figcaption @class(['text-ui-on-surface-muted', 'mt-4 text-ui-body-sm' => ! $compacta, 'mt-2 text-ui-label-md' => $compacta])>
            @if ($frase['tipo'] === 'historica')
                <span class="font-medium text-ui-on-surface">{{ $frase['autor'] }}</span>
                <span aria-hidden="true">·</span>
                <cite class="not-italic">{{ $frase['obra'] }}</cite>
            @else
                {{ $frase['firma'] ?? 'Reflexiones de Doc’s Studio' }}
            @endif
        </figcaption>
    </figure>
@endif
