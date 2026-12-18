{{--
    Perfil · Sesiones del navegador (fase 6.7.6, Editorial Sand).
    Mismo componente de Jetstream (LogoutOtherBrowserSessionsForm): la lista
    sale de la tabla de sesiones (solo con SESSION_DRIVER=database), con el
    sistema, el navegador, la IP y la última actividad que Jetstream ya
    calcula; nada se consulta fuera. Cerrar las demás sesiones sigue pidiendo
    la contraseña en el modal (confirmLogout → logoutOtherBrowserSessions).
--}}
<x-perfil.tarjeta titulo="Sesiones del navegador" icono="ri-macbook-line"
    descripcion="Dónde tienes la sesión abierta. Si no reconoces alguna, ciérralas y cambia tu contraseña.">

    <p class="max-w-prose text-ui-body-sm text-ui-on-surface-muted">
        Puedes cerrar la sesión en todos tus otros navegadores y dispositivos. La lista muestra tus sesiones recientes y puede no ser completa.
    </p>

    @if (count($this->sessions) > 0)
        <ul class="ui-tarjeta-interior divide-y divide-ui-border" aria-label="Sesiones abiertas" data-sesiones="{{ count($this->sessions) }}">
            @foreach ($this->sessions as $session)
                @php
                    $sistema = $session->agent->platform() ?: __('Unknown');
                    $navegador = $session->agent->browser() ?: __('Unknown');
                @endphp
                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 p-3 sm:p-4" @if ($session->is_current_device) data-sesion-actual @endif>
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-ui-sm border border-ui-border bg-ui-surface {{ $session->is_current_device ? 'text-ui-on-surface' : 'text-ui-on-surface-muted' }}" aria-hidden="true">
                            <i class="{{ $session->agent->isDesktop() ? 'ri-computer-line' : 'ri-smartphone-line' }} text-xl"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-ui-title-sm text-ui-on-surface [overflow-wrap:anywhere]">
                                {{ $sistema }} · {{ $navegador }}
                                <span class="sr-only">({{ $session->agent->isDesktop() ? 'computadora' : 'teléfono o tableta' }})</span>
                            </p>
                            <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                <span class="font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface-muted">{{ $session->ip_address }}</span>
                                @if ($session->is_current_device)
                                    <span class="ui-insignia ui-insignia-exito"><i class="ri-checkbox-circle-line" aria-hidden="true"></i> Este dispositivo</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <span class="text-ui-body-sm text-ui-on-surface-muted">
                        @if ($session->is_current_device)
                            Activa ahora
                        @else
                            Última actividad: {{ $session->last_active }}
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    @else
        <p class="ui-tarjeta-interior ui-vacio" data-sesiones="0">
            No hay sesiones registradas para mostrar.
        </p>
    @endif

    <x-slot name="pie">
        <div class="flex min-h-6 flex-wrap items-center gap-2">
            <p class="flex items-center gap-1.5 text-ui-body-sm text-ui-on-surface-muted">
                <i class="ri-lock-line" aria-hidden="true"></i> Se pedirá tu contraseña para confirmar.
            </p>
            <x-action-message on="loggedOut" class="ui-insignia ui-insignia-exito" role="status">
                <i class="ri-check-line" aria-hidden="true"></i> Se cerraron las demás sesiones
            </x-action-message>
        </div>

        <x-button type="button" variante="primario" icono="ri-logout-circle-r-line" wire:click="confirmLogout" wire:loading.attr="disabled">
            Cerrar las demás sesiones
        </x-button>
    </x-slot>

    {{-- Confirmación con contraseña --}}
    <x-dialog-modal wire:model.live="confirmingLogout" maxWidth="md">
        <x-slot name="title">Cerrar las demás sesiones</x-slot>

        <x-slot name="content">
            <p>Escribe tu contraseña para cerrar la sesión en todos tus otros navegadores y dispositivos. Esta sesión sigue abierta.</p>

            <div class="mt-4" x-data="{}" x-on:confirming-logout-other-browser-sessions.window="setTimeout(() => $refs.password.focus(), 250)">
                <x-acceso.campo nombre="password" id="contrasena-cerrar-sesiones" etiqueta="Contraseña" contrasena :requerido="false"
                    icono="ri-lock-line" autocomplete="current-password"
                    x-ref="password"
                    wire:model="password"
                    wire:keydown.enter="logoutOtherBrowserSessions" />
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-button type="button" variante="secundario" wire:click="$toggle('confirmingLogout')" wire:loading.attr="disabled">
                Cancelar
            </x-button>

            <x-button type="button" variante="primario" icono="ri-logout-circle-r-line" cargando="logoutOtherBrowserSessions"
                wire:click="logoutOtherBrowserSessions" wire:loading.attr="disabled">
                Cerrar las demás sesiones
            </x-button>
        </x-slot>
    </x-dialog-modal>
</x-perfil.tarjeta>
