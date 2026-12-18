{{--
    Perfil · Verificación en dos pasos (fase 6.7.6, Editorial Sand).
    Mismo componente de Jetstream (TwoFactorAuthenticationForm) con Fortify:
    mismas acciones (enableTwoFactorAuthentication, confirmTwoFactorAuthentication,
    showRecoveryCodes, regenerateRecoveryCodes, disableTwoFactorAuthentication),
    cada una detrás de la confirmación de contraseña (<x-confirms-password>)
    como antes. El QR y la clave salen del servidor igual que siempre (sin
    servicios externos); el QR va sobre una lámina clara fija, sin filtros,
    para que se pueda escanear también en modo oscuro.

    Estados: desactivada · pendiente de confirmar (QR, clave y código) ·
    activada (con o sin los códigos de recuperación a la vista).
--}}
@php
    $estado = ! $this->enabled ? 'desactivada' : ($showingConfirmation ? 'pendiente' : 'activada');
@endphp
<x-perfil.tarjeta titulo="Verificación en dos pasos" icono="ri-shield-keyhole-line"
    descripcion="Además de tu contraseña, al entrar se te pedirá un código de tu aplicación de autenticación.">

    <div class="flex flex-wrap items-start justify-between gap-3" data-dos-pasos="{{ $estado }}">
        <div class="min-w-0 space-y-1">
            <h3 class="text-ui-title-sm text-ui-on-surface">
                @if ($estado === 'desactivada')
                    La verificación en dos pasos está desactivada.
                @elseif ($estado === 'pendiente')
                    Termina de activar la verificación en dos pasos.
                @else
                    La verificación en dos pasos está activada.
                @endif
            </h3>
            <p class="max-w-prose text-ui-body-sm text-ui-on-surface-muted">
                Con la verificación activada, cada vez que entres se te pedirá un código temporal que genera una aplicación
                de autenticación en tu teléfono (por ejemplo, Google Authenticator o Microsoft Authenticator).
            </p>
        </div>

        @if ($estado === 'desactivada')
            <span class="ui-insignia"><i class="ri-shield-line" aria-hidden="true"></i> Desactivada</span>
        @elseif ($estado === 'pendiente')
            <span class="ui-insignia ui-insignia-aviso"><i class="ri-time-line" aria-hidden="true"></i> Pendiente de confirmar</span>
        @else
            <span class="ui-insignia ui-insignia-exito"><i class="ri-shield-check-line" aria-hidden="true"></i> Activada</span>
        @endif
    </div>

    @if ($this->enabled)
        @if ($showingQrCode)
            <div class="space-y-4" data-dos-pasos-configuracion>
                <p class="ui-aviso ui-aviso-info">
                    <i class="ri-information-line" aria-hidden="true"></i>
                    <span>
                        @if ($showingConfirmation)
                            Escanea el código QR con tu aplicación de autenticación o escribe la clave de configuración. Después escribe el código de 6 dígitos que te muestre para terminar.
                        @else
                            La verificación en dos pasos ya está activada. Escanea el código QR con tu aplicación de autenticación o escribe la clave de configuración.
                        @endif
                    </span>
                </p>

                <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                    {{-- Lámina clara fija: el QR necesita fondo claro para leerse --}}
                    <div class="flex-none self-start rounded-ui-md border border-secondary-200 bg-secondary-50 p-3" data-qr-dos-pasos>
                        <div class="[&>svg]:block [&>svg]:h-[184px] [&>svg]:w-[184px]">
                            {!! $this->user->twoFactorQrCodeSvg() !!}
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 space-y-4">
                        <div>
                            <span class="ui-label mb-1.5">{{ __('Setup Key') }}</span>
                            <code class="ui-tarjeta-interior block select-all break-all px-3 py-2 font-ui-mono text-ui-body-sm text-ui-on-surface" data-clave-dos-pasos>{{ decrypt($this->user->two_factor_secret) }}</code>
                            <p class="ui-ayuda mt-1.5">Por si tu aplicación no puede leer el QR.</p>
                        </div>

                        @if ($showingConfirmation)
                            <div>
                                <label for="code" class="ui-label mb-1.5">Código de la aplicación</label>
                                <input id="code" type="text" name="code" class="ui-control max-w-[12rem] font-ui-mono tracking-[0.2em]"
                                    inputmode="numeric" autofocus autocomplete="one-time-code"
                                    wire:model="code"
                                    wire:keydown.enter="confirmTwoFactorAuthentication"
                                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror />
                                @error('code')
                                    <p id="code-error" class="ui-error mt-1.5 flex items-start gap-1"><i class="ri-error-warning-line mt-px" aria-hidden="true"></i><span>{{ $message }}</span></p>
                                @enderror
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($showingRecoveryCodes)
            <div class="space-y-3" data-codigos-recuperacion>
                <p class="ui-aviso ui-aviso-aviso">
                    <i class="ri-key-2-line" aria-hidden="true"></i>
                    <span>Guarda estos códigos de recuperación en un gestor de contraseñas. Si pierdes el teléfono, cada uno sirve una sola vez para entrar.</span>
                </p>
                <ul class="ui-tarjeta-interior grid grid-cols-1 gap-x-6 gap-y-1.5 p-4 font-ui-mono text-ui-body-sm text-ui-on-surface sm:grid-cols-2" aria-label="Códigos de recuperación">
                    @foreach (json_decode(decrypt($this->user->two_factor_recovery_codes), true) as $code)
                        <li class="select-all tabular-nums">{{ $code }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    <x-slot name="pie">
        <p class="flex items-center gap-1.5 text-ui-body-sm text-ui-on-surface-muted">
            <i class="ri-lock-line" aria-hidden="true"></i> Cada acción pide tu contraseña.
        </p>

        <div class="flex flex-wrap items-center justify-end gap-2">
            @if (! $this->enabled)
                <x-confirms-password wire:then="enableTwoFactorAuthentication">
                    <x-button type="button" variante="primario" icono="ri-shield-check-line" wire:loading.attr="disabled">
                        Activar
                    </x-button>
                </x-confirms-password>
            @else
                @if ($showingConfirmation)
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <x-button type="button" variante="secundario" wire:loading.attr="disabled">
                            Cancelar
                        </x-button>
                    </x-confirms-password>
                    <x-confirms-password wire:then="confirmTwoFactorAuthentication">
                        <x-button type="button" variante="primario" icono="ri-check-line" wire:loading.attr="disabled">
                            Confirmar
                        </x-button>
                    </x-confirms-password>
                @else
                    @if ($showingRecoveryCodes)
                        <x-confirms-password wire:then="regenerateRecoveryCodes">
                            <x-button type="button" variante="secundario" icono="ri-refresh-line">
                                Regenerar códigos de recuperación
                            </x-button>
                        </x-confirms-password>
                    @else
                        <x-confirms-password wire:then="showRecoveryCodes">
                            <x-button type="button" variante="secundario" icono="ri-key-2-line">
                                Mostrar códigos de recuperación
                            </x-button>
                        </x-confirms-password>
                    @endif
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <x-button type="button" variante="destructivo" icono="ri-shield-cross-line" wire:loading.attr="disabled">
                            Desactivar
                        </x-button>
                    </x-confirms-password>
                @endif
            @endif
        </div>
    </x-slot>
</x-perfil.tarjeta>
