@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'h-11 rounded-lg border-slate-200 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 disabled:bg-slate-50 disabled:text-slate-400']) !!}>
