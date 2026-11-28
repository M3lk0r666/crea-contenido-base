@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-semibold text-slate-900']) }}>
    {{ $value ?? $slot }}
</label>
