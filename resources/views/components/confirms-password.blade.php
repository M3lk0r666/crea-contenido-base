@props(['title' => 'Confirmar contraseña', 'content' => 'Por tu seguridad, escribe tu contraseña para continuar.', 'button' => 'Confirmar'])

@php
    $confirmableId = md5($attributes->wire('then'));
@endphp

<span
    {{ $attributes->wire('then') }}
    x-data
    x-ref="span"
    x-on:click="$wire.startConfirmingPassword('{{ $confirmableId }}')"
    x-on:password-confirmed.window="setTimeout(() => $event.detail.id === '{{ $confirmableId }}' && $refs.span.dispatchEvent(new CustomEvent('then', { bubbles: false })), 250);"
>
    {{ $slot }}
</span>

@once
{{-- Fase 6.7.6: mismo modal y mismos eventos de Jetstream, con los campos y botones de Editorial Sand --}}
<x-dialog-modal wire:model.live="confirmingPassword" maxWidth="md">
    <x-slot name="title">
        {{ $title }}
    </x-slot>

    <x-slot name="content">
        <p>{{ $content }}</p>

        <div class="mt-4" x-data="{}" x-on:confirming-password.window="setTimeout(() => $refs.confirmable_password.focus(), 250)">
            <x-acceso.campo nombre="confirmable_password" id="confirmable_password" etiqueta="{{ __('Password') }}" contrasena :requerido="false"
                icono="ri-lock-line" autocomplete="current-password"
                x-ref="confirmable_password"
                wire:model="confirmablePassword"
                wire:keydown.enter="confirmPassword" />
        </div>
    </x-slot>

    <x-slot name="footer">
        <x-button type="button" variante="secundario" wire:click="stopConfirmingPassword" wire:loading.attr="disabled">
            {{ __('Cancel') }}
        </x-button>

        <x-button type="button" variante="primario" icono="ri-check-line" dusk="confirm-password-button" cargando="confirmPassword"
            wire:click="confirmPassword" wire:loading.attr="disabled">
            {{ $button }}
        </x-button>
    </x-slot>
</x-dialog-modal>
@endonce
