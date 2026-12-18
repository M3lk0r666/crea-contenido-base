{{--
    Perfil (fase 6.7.6, Editorial Sand; referencia Stitch 13-perfil).

    Encabezado de módulo, navegación interna a la izquierda (resumen de la
    cuenta y una entrada por sección) y, a la derecha, una sola sección a la
    vez en una columna de 820 px como máximo. Solo hay secciones para lo que
    Jetstream y Fortify tienen activo (las mismas condiciones de siempre):
    no aparecen tokens de API ni eliminar la cuenta, que están apagados.

    La sección visible vive en Alpine y en el ancla de la dirección
    (#informacion, #contrasena, #dos-pasos, #sesiones), para poder volver a
    ella o compartirla. Los componentes de Livewire de Jetstream son los
    mismos: aquí solo cambia dónde se muestran.
--}}
@php
    $usuario = Auth::user();
    $secciones = collect([
        Laravel\Fortify\Features::canUpdateProfileInformation()
            ? ['id' => 'informacion', 'nombre' => 'Información personal', 'icono' => 'ri-user-3-line', 'componente' => 'profile.update-profile-information-form'] : null,
        Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords())
            ? ['id' => 'contrasena', 'nombre' => 'Contraseña', 'icono' => 'ri-lock-password-line', 'componente' => 'profile.update-password-form'] : null,
        Laravel\Fortify\Features::canManageTwoFactorAuthentication()
            ? ['id' => 'dos-pasos', 'nombre' => 'Verificación en dos pasos', 'icono' => 'ri-shield-keyhole-line', 'componente' => 'profile.two-factor-authentication-form'] : null,
        ['id' => 'sesiones', 'nombre' => 'Sesiones del navegador', 'icono' => 'ri-macbook-line', 'componente' => 'profile.logout-other-browser-sessions-form'],
        Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures()
            ? ['id' => 'eliminar', 'nombre' => 'Eliminar cuenta', 'icono' => 'ri-delete-bin-line', 'componente' => 'profile.delete-user-form'] : null,
    ])->filter()->values();
    $rol = $usuario->getRoleNames()->first();
@endphp

<x-admin-layout title="Perfil" :breadcrumbs="[['name' => __('Profile')]]">
    <div class="min-w-0 space-y-6"
        x-data="{
            seccion: @js($secciones->first()['id']),
            ids: @js($secciones->pluck('id')),
            init() {
                this.desdeAncla();
                this.$nextTick(() => this.mostrarEnlace());
                window.addEventListener('hashchange', () => this.desdeAncla());
            },
            desdeAncla() {
                const ancla = window.location.hash.slice(1);
                if (this.ids.includes(ancla)) this.seccion = ancla;
            },
            mostrarEnlace() {
                // En celular la navegación es una fila que se desliza: la sección activa queda a la vista
                this.$root.querySelector('[data-enlace-perfil=' + this.seccion + ']')?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            },
            ir(id) {
                this.seccion = id;
                history.replaceState(null, '', '#' + id);
                this.mostrarEnlace();
                this.$nextTick(() => document.getElementById('seccion-' + id)?.focus({ preventScroll: true }));
            },
        }">
        {{-- Encabezado de módulo: headline-lg (R-36) --}}
        <header class="space-y-1">
            <h1 class="text-ui-headline-lg text-ui-on-background">Perfil</h1>
            <p class="text-ui-body-md text-ui-on-surface-muted">
                Administra tu información personal, tu contraseña y la seguridad de tu cuenta.
            </p>
        </header>

        <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
            {{-- Navegación interna --}}
            <aside class="ui-tarjeta w-full flex-none space-y-3 p-2 lg:sticky lg:top-4 lg:w-[280px]" aria-label="Secciones de perfil">
                <livewire:identidad-de-cuenta lugar="perfil" />

                <nav class="sin-barra flex gap-1 overflow-x-auto lg:flex-col" aria-label="Secciones">
                    @foreach ($secciones as $s)
                        <a href="#{{ $s['id'] }}" x-on:click.prevent="ir('{{ $s['id'] }}')" data-enlace-perfil="{{ $s['id'] }}"
                            x-bind:aria-current="seccion === '{{ $s['id'] }}' ? 'true' : null"
                            x-bind:class="seccion === '{{ $s['id'] }}'
                                ? 'bg-ui-primary-soft text-ui-on-primary-soft'
                                : 'text-ui-on-surface-muted hover:bg-ui-surface-secondary hover:text-ui-on-surface'"
                            class="flex flex-none items-center gap-3 whitespace-nowrap rounded-ui-sm px-3 py-2 text-ui-label-lg transition-colors duration-ui-state focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary">
                            <i class="{{ $s['icono'] }} text-base" aria-hidden="true"></i>
                            {{ $s['nombre'] }}
                        </a>
                    @endforeach
                </nav>
            </aside>

            {{-- Una sección a la vez --}}
            <div class="w-full min-w-0 max-w-[820px]">
                @foreach ($secciones as $s)
                    <div id="seccion-{{ $s['id'] }}" tabindex="-1" class="focus:outline-none"
                        x-show="seccion === '{{ $s['id'] }}'" x-cloak data-seccion-perfil="{{ $s['id'] }}">
                        @livewire($s['componente'])
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-admin-layout>
