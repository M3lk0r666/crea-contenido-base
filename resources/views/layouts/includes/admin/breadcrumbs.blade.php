{{-- Ruta de navegación, en la barra superior (Editorial Sand, DESIGN_SYSTEM §8.8) --}}
@if (count($breadcrumbs))
    <nav class="min-w-0" aria-label="Ruta de navegación">
        <ol class="flex min-w-0 items-center gap-1.5 text-ui-label-lg">
            <li class="hidden flex-none items-center gap-1.5 text-ui-on-surface-muted sm:flex">
                <a href="{{ route('admin.dashboard') }}" class="rounded-ui-xs hover:text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">{{ config('app.name') }}</a>
                <i class="ri-arrow-right-s-line text-ui-on-surface-muted" aria-hidden="true"></i>
            </li>
            @foreach ($breadcrumbs as $item)
                <li class="flex min-w-0 items-center gap-1.5 {{ $loop->last ? '' : 'hidden md:flex' }}">
                    @isset($item['href'])
                        <a href="{{ $item['href'] }}" class="truncate rounded-ui-xs text-ui-on-surface-muted hover:text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                            {{ $item['name'] }}
                        </a>
                    @else
                        <span class="truncate text-ui-on-surface" aria-current="page">{{ $item['name'] }}</span>
                    @endisset

                    @unless ($loop->last)
                        <i class="ri-arrow-right-s-line flex-none text-ui-on-surface-muted" aria-hidden="true"></i>
                    @endunless
                </li>
            @endforeach
        </ol>
    </nav>
@endif
