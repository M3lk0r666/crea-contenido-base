<x-admin-layout :title="__('API Tokens').' | '.config('app.name')" :breadcrumbs="[['name' => __('API Tokens')]]">
    {{-- Mismo marco que el resto del portal (antes usaba el de Jetstream) --}}
    <h1 class="text-[22px] font-semibold tracking-tight text-slate-900 sm:text-[26px] dark:text-slate-50">{{ __('API Tokens') }}</h1>

    <div>
        <div class="max-w-7xl py-8">
            @livewire('api.api-token-manager')
        </div>
    </div>
</x-admin-layout>
