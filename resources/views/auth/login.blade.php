<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <div class="mb-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Bienvenido de nuevo</h1>
            <p class="mt-2 text-sm text-slate-500">Inicia sesión para continuar con tus proyectos de documentación.</p>
        </div>

        <x-validation-errors class="mb-5" />

        @session('status')
            <div class="mb-5 flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm font-medium text-green-700">
                <i class="ri-checkbox-circle-line mt-0.5"></i>
                <span>{{ $value }}</span>
            </div>
        @endsession

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <div>
                <x-label for="email" value="{{ __('Email') }}" />
                <div class="relative mt-1.5">
                    <x-input id="email" class="block w-full pr-10" type="email" name="email" :value="old('email')"
                        placeholder="nombre@empresa.com" required autofocus autocomplete="username" />
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400">
                        <i class="ri-at-line"></i>
                    </span>
                </div>
            </div>

            <div x-data="{ ver: false }">
                <div class="flex items-center justify-between">
                    <x-label for="password" value="{{ __('Password') }}" />
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}"
                            class="rounded text-xs font-medium text-indigo-600 transition-colors hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            ¿Olvidaste tu contraseña?
                        </a>
                    @endif
                </div>
                <div class="relative mt-1.5">
                    <x-input id="password" class="block w-full pr-10" type="password" x-bind:type="ver ? 'text' : 'password'"
                        name="password" placeholder="Ingresa tu contraseña" required autocomplete="current-password" />
                    <button type="button" x-on:click="ver = !ver"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 focus:outline-none focus-visible:text-indigo-600"
                        x-bind:aria-label="ver ? 'Ocultar contraseña' : 'Mostrar contraseña'" aria-label="Mostrar contraseña">
                        <i class="ri-eye-line" x-show="!ver"></i>
                        <i class="ri-eye-off-line" x-show="ver" x-cloak></i>
                    </button>
                </div>
            </div>

            <label for="remember_me" class="flex cursor-pointer items-center gap-2.5">
                <x-checkbox id="remember_me" name="remember" />
                <span class="text-[13px] font-medium text-slate-500">Mantener la sesión iniciada</span>
            </label>

            <x-button class="w-full justify-center">
                {{ __('Log in') }}
                <i class="ri-arrow-right-line"></i>
            </x-button>
        </form>

        <p class="mt-8 border-t border-slate-100 pt-6 text-center text-xs text-slate-500">
            ¿No tienes cuenta? Las da de alta el administrador del sistema.
        </p>
    </x-authentication-card>
</x-guest-layout>
