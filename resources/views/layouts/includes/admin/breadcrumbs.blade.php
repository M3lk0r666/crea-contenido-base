{{-- Ruta de navegación, en la barra superior --}}
@if (count($breadcrumbs))
    <nav class="min-w-0" aria-label="Ruta de navegación">
        <ol class="flex min-w-0 items-center gap-1.5 text-sm font-medium">
            <li class="hidden flex-none items-center gap-1.5 text-slate-500 sm:flex dark:text-slate-400">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ config('app.name') }}</a>
                <i class="ri-arrow-right-s-line text-slate-300 dark:text-slate-600" aria-hidden="true"></i>
            </li>
            @foreach ($breadcrumbs as $item)
                <li class="flex min-w-0 items-center gap-1.5 {{ $loop->last ? '' : 'hidden md:flex' }}">
                    @isset($item['href'])
                        <a href="{{ $item['href'] }}" class="truncate text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400">
                            {{ $item['name'] }}
                        </a>
                    @else
                        <span class="truncate text-slate-900 dark:text-slate-100" aria-current="page">{{ $item['name'] }}</span>
                    @endisset

                    @unless ($loop->last)
                        <i class="ri-arrow-right-s-line flex-none text-slate-300 dark:text-slate-600" aria-hidden="true"></i>
                    @endunless
                </li>
            @endforeach
        </ol>
    </nav>
@endif
