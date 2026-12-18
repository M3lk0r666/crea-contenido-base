{{--
    Perfil · Contraseña (fase 6.7.6, Editorial Sand).
    Mismo componente de Jetstream (UpdatePasswordForm) y misma acción
    (UpdateUserPassword): contraseña actual, nueva y confirmación, con las
    mismas reglas. Los campos usan el de las pantallas de acceso (6.7.5) con
    el botón de mostrar u ocultar, que solo cambia el type en el navegador.
--}}
<form wire:submit="updatePassword">
    <x-perfil.tarjeta titulo="Contraseña" icono="ri-lock-password-line"
        descripcion="Usa una contraseña larga y que no uses en otros sitios.">

        <div class="max-w-md space-y-5">
            <x-acceso.campo nombre="current_password" id="current_password" etiqueta="Contraseña actual" contrasena
                :requerido="false" icono="ri-lock-line" autocomplete="current-password" wire:model="state.current_password" />

            <x-acceso.campo nombre="password" id="password" etiqueta="Nueva contraseña" contrasena
                :requerido="false" icono="ri-lock-password-line" autocomplete="new-password" ayuda="Mínimo 8 caracteres."
                wire:model="state.password" />

            <x-acceso.campo nombre="password_confirmation" id="password_confirmation" etiqueta="Confirmar contraseña" contrasena
                :requerido="false" icono="ri-lock-password-line" autocomplete="new-password" wire:model="state.password_confirmation" />
        </div>

        <x-slot name="pie">
            <div class="flex min-h-6 items-center gap-2" aria-live="polite">
                <x-action-message on="saved" class="ui-insignia ui-insignia-exito">
                    <i class="ri-check-line" aria-hidden="true"></i> Contraseña actualizada
                </x-action-message>
            </div>

            <x-button variante="primario" icono="ri-check-line" cargando="updatePassword" wire:loading.attr="disabled" wire:target="updatePassword">
                Guardar contraseña
            </x-button>
        </x-slot>
    </x-perfil.tarjeta>
</form>
