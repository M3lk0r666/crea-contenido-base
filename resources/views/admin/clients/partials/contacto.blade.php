{{-- Celda «Contacto»: persona o área y su correo --}}
@if ($cliente->contact_name || $cliente->contact_email)
    <div class="min-w-0">
        @if ($cliente->contact_name)
            <span class="block truncate text-ui-body-sm text-ui-on-surface">{{ $cliente->contact_name }}</span>
        @endif
        @if ($cliente->contact_email)
            <a href="mailto:{{ $cliente->contact_email }}" class="flex items-center gap-1 truncate rounded-ui-xs text-ui-body-sm text-ui-on-surface-muted hover:text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                <i class="ri-mail-line" aria-hidden="true"></i> {{ $cliente->contact_email }}
            </a>
        @endif
    </div>
@else
    <span class="text-ui-body-sm text-ui-on-surface-muted">—</span>
@endif
