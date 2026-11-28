@if ($cliente->contact_name || $cliente->contact_email)
    <div class="min-w-0">
        @if ($cliente->contact_name)
            <span class="block truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $cliente->contact_name }}</span>
        @endif
        @if ($cliente->contact_email)
            <a href="mailto:{{ $cliente->contact_email }}" class="flex items-center gap-1 truncate text-xs text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400">
                <i class="ri-mail-line"></i> {{ $cliente->contact_email }}
            </a>
        @endif
    </div>
@else
    <span class="text-sm text-slate-400">—</span>
@endif
