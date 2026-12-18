{{--
    Perfil · Información personal (fase 6.7.6, Editorial Sand).
    Mismo componente de Jetstream (UpdateProfileInformationForm): mismos
    campos (state.name, state.email, photo), mismas acciones
    (updateProfileInformation, deleteProfilePhoto) y mismas validaciones
    (UpdateUserProfileInformation). Solo cambia la presentación.
--}}
<form wire:submit="updateProfileInformation">
    <x-perfil.tarjeta titulo="Información personal" icono="ri-user-3-line"
        descripcion="Tu nombre, tu correo electrónico y tu foto. El correo es con el que entras al portal.">

        {{-- Foto --}}
        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
            <div x-data="{ photoName: null, photoPreview: null }" class="space-y-3" data-perfil="foto">
                <input type="file" id="photo" class="sr-only" tabindex="-1" accept="image/png,image/jpeg" aria-label="Foto de perfil (archivo)"
                    wire:model.live="photo"
                    x-ref="photo"
                    aria-describedby="photo-ayuda"
                    @error('photo') aria-invalid="true" @enderror
                    x-on:change="
                        photoName = $refs.photo.files[0].name;
                        const reader = new FileReader();
                        reader.onload = (e) => { photoPreview = e.target.result; };
                        reader.readAsDataURL($refs.photo.files[0]);
                    " />

                <span class="ui-label">Foto</span>

                <div class="flex flex-wrap items-center gap-4">
                    <div class="relative flex-none">
                        {{-- Foto actual o avatar local --}}
                        <span x-show="! photoPreview">
                            <x-avatar :usuario="$this->user" tamano="lg" />
                        </span>
                        {{-- Vista previa de la foto elegida (aún sin guardar) --}}
                        <span x-show="photoPreview" style="display: none;" class="ui-avatar ui-avatar-lg" aria-hidden="true">
                            <img x-bind:src="photoPreview" alt="">
                        </span>
                        <span wire:loading.flex wire:target="photo"
                            class="absolute inset-0 items-center justify-center rounded-full bg-ui-surface/80 text-ui-on-surface">
                            <i class="ri-loader-4-line animate-spin text-lg" aria-hidden="true"></i>
                            <span class="sr-only">Subiendo…</span>
                        </span>
                    </div>

                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-button type="button" variante="secundario" icono="ri-upload-2-line"
                                x-on:click.prevent="$refs.photo.click()">
                                <span x-text="photoPreview ? 'Elegir otra fotografía' : 'Seleccionar nueva fotografía'">Seleccionar nueva fotografía</span>
                            </x-button>

                            @if ($this->user->profile_photo_path)
                                {{-- T-64 (7.0): antes de quitarla se confirma con el mismo diálogo que
                                     «Quitar logotipo» en Configuración (R-39). La acción sigue siendo
                                     deleteProfilePhoto de Jetstream: solo cambia cuándo se llama. --}}
                                <button type="button" data-quitar-foto
                                    x-on:click="$wireui.confirmDialog({
                                        title: '¿Quitar la foto de perfil?',
                                        description: 'Se quitará ahora mismo y en su lugar se mostrarán tus iniciales. Podrás subir otra cuando quieras.',
                                        icon: 'error',
                                        accept: { label: 'Sí, quitar', method: 'deleteProfilePhoto', color: 'negative' },
                                        reject: { label: 'Cancelar' },
                                    }, $wire.$id)"
                                    wire:loading.attr="disabled" wire:target="deleteProfilePhoto"
                                    x-show="! photoPreview"
                                    class="ui-btn ui-btn-terciario text-ui-error hover:bg-ui-error-soft hover:text-ui-error">
                                    <i class="ri-delete-bin-line" aria-hidden="true" wire:loading.remove wire:target="deleteProfilePhoto"></i>
                                    <i class="ri-loader-4-line animate-spin" aria-hidden="true" wire:loading wire:target="deleteProfilePhoto"></i>
                                    Quitar foto
                                </button>
                            @endif
                        </div>

                        <div x-show="photoName" style="display: none;" class="flex min-w-0 flex-wrap items-center gap-2">
                            <span class="ui-insignia ui-insignia-aviso"><i class="ri-time-line" aria-hidden="true"></i> Sin guardar</span>
                            <span class="min-w-0 truncate text-ui-body-sm text-ui-on-surface-muted" x-text="photoName"></span>
                        </div>

                        @error('photo')
                            <p class="ui-error flex items-start gap-1" role="alert"><i class="ri-error-warning-line mt-px" aria-hidden="true"></i><span>{{ $message }}</span></p>
                        @enderror
                        <p id="photo-ayuda" class="ui-ayuda">
                            JPG o PNG de hasta 1 MB. La foto nueva se aplica al pulsar «Guardar cambios»; sin foto se muestran tus iniciales.
                        </p>
                    </div>
                </div>
            </div>

            <div class="h-px bg-ui-border" aria-hidden="true"></div>
        @endif

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            {{-- Nombre --}}
            <div>
                <label for="name" class="ui-label mb-1.5">Nombre <span class="ui-label-requerido" aria-hidden="true">*</span></label>
                <input id="name" type="text" class="ui-control" wire:model="state.name" required autocomplete="name"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror />
                @error('name')
                    <p id="name-error" class="ui-error mt-1.5 flex items-start gap-1"><i class="ri-error-warning-line mt-px" aria-hidden="true"></i><span>{{ $message }}</span></p>
                @enderror
            </div>

            {{-- Correo --}}
            <div>
                <label for="email" class="ui-label mb-1.5">Correo electrónico <span class="ui-label-requerido" aria-hidden="true">*</span></label>
                <input id="email" type="email" class="ui-control" wire:model="state.email" required autocomplete="username"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror />
                @error('email')
                    <p id="email-error" class="ui-error mt-1.5 flex items-start gap-1"><i class="ri-error-warning-line mt-px" aria-hidden="true"></i><span>{{ $message }}</span></p>
                @enderror

                @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::emailVerification()) && ! $this->user->hasVerifiedEmail())
                    <p class="ui-ayuda mt-1.5">
                        {{ __('Your email address is unverified.') }}
                        <button type="button" class="ui-enlace" wire:click.prevent="sendEmailVerification">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if ($this->verificationLinkSent)
                        <p class="ui-ayuda mt-1.5 text-ui-success">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                @endif
            </div>
        </div>

        <x-slot name="pie">
            <div class="flex min-h-6 items-center gap-2" aria-live="polite">
                <span wire:dirty wire:target="state" class="ui-insignia ui-insignia-aviso"><i class="ri-time-line" aria-hidden="true"></i> Cambios sin guardar</span>
                <x-action-message on="saved" class="ui-insignia ui-insignia-exito">
                    <i class="ri-check-line" aria-hidden="true"></i> Guardado
                </x-action-message>
            </div>

            <x-button variante="primario" icono="ri-check-line" cargando="updateProfileInformation"
                wire:loading.attr="disabled" wire:target="photo,updateProfileInformation">
                Guardar cambios
            </x-button>
        </x-slot>
    </x-perfil.tarjeta>
</form>
