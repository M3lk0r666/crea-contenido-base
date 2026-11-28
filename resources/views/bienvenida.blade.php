{{--
    La puerta de entrada.

    No es una página de venta: el sistema es interno y no hay registro. Sirve
    para que quien llegue sepa qué es esto, cómo se usa y por dónde se entra,
    en lugar de caer de golpe en un formulario de contraseña.

    Diseño: «Creador Studio» (DESIGN.md). Lienzo slate-50, superficies blancas
    con borde slate-200 de 1px, acento indigo-600 y tipografía Inter. Los
    colores del sistema coinciden con la paleta de Tailwind, por eso aquí no
    hay hex escritos a mano.
--}}
@php
    $empresa = $ajustes['empresa_nombre'] ?: config('app.name');
    $destino = auth()->check() ? route('admin.dashboard') : route('login');
    $entrar = auth()->check() ? 'Ir al panel' : 'Entrar al portal';

    // Botones del sistema de diseño: 8px de radio y anillo de foco con separación.
    $btnPrimario = 'inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2';
    $btnSecundario = 'inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white font-medium text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2';
@endphp
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }} · Documentación técnica por cliente</title>
    <meta name="description"
        content="Sistema para diseñar manuales, guías y tutoriales por cliente y entregarlos como un archivo que abre con doble clic.">

    <link rel="icon" href="{{ asset('favicon.ico') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('assets/remix-icon/remixicon.css') }}">
</head>

<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">

    {{-- Lo último que se construyó en el sistema, no un anuncio inventado --}}
    <div class="border-b border-indigo-100 bg-indigo-50 px-4 py-2 text-xs font-medium text-indigo-700">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-2 text-center">
            <span class="inline-flex items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-semibold uppercase text-white">
                Nuevo
            </span>
            <span>Entrega en PDF y exportación del contenido en Markdown, desde el mismo botón de Construir.</span>
            <a href="#entregable" class="ml-1 font-semibold underline hover:text-indigo-900">Conocer más &rarr;</a>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6">
            <a href="#" class="flex items-center gap-3">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="h-9 w-auto rounded-lg">
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-sm">
                        <i class="ri-book-2-line text-lg"></i>
                    </span>
                @endif
                <span class="flex flex-col">
                    <span class="text-base font-bold leading-tight tracking-tight text-slate-900">{{ config('app.name') }}</span>
                    <span class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Documentación técnica</span>
                </span>
            </a>

            <nav class="hidden items-center gap-8 text-sm font-medium text-slate-500 md:flex">
                <a href="#que-hace" class="transition-colors hover:text-indigo-600">Qué hace</a>
                <a href="#como-funciona" class="transition-colors hover:text-indigo-600">Cómo funciona</a>
                <a href="#entregable" class="transition-colors hover:text-indigo-600">Lo que recibe el cliente</a>
            </nav>

            <a href="{{ $destino }}" class="{{ $btnPrimario }} h-10 flex-none px-4 text-sm">
                {{ $entrar }}
                <i class="ri-arrow-right-line"></i>
            </a>
        </div>
    </header>

    <main class="flex-grow">

        {{-- Portada --}}
        <section class="mx-auto max-w-7xl px-4 pb-20 pt-16 text-center sm:px-6">
            <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-medium text-slate-500 shadow-sm">
                <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span>
                Sistema interno de {{ $empresa }}
            </span>

            <h1 class="mx-auto max-w-4xl text-balance text-4xl font-bold leading-[1.15] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                Crea documentación profesional,
                <span class="text-indigo-600">de principio a fin.</span>
            </h1>

            <p class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-slate-500 sm:text-xl">
                Una plataforma para diseñar, organizar y publicar manuales, guías y tutoriales.
                Cada cambio se ve al momento, y lo que se entrega es un archivo que el cliente
                abre con doble clic, sin instalar nada.
            </p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                <a href="{{ $destino }}" class="{{ $btnPrimario }} h-11 px-6 text-sm shadow-md shadow-indigo-100">
                    {{ $entrar }}
                    <i class="ri-arrow-right-line"></i>
                </a>
                <a href="#como-funciona" class="{{ $btnSecundario }} h-11 px-6 text-sm">
                    Ver cómo funciona
                    <i class="ri-arrow-down-s-line text-slate-500"></i>
                </a>
            </div>

            <p class="mt-5 text-[13px] text-slate-500">
                El acceso es para el equipo. Los clientes no entran al sistema: reciben el documento terminado.
            </p>

            {{-- El portal, en pequeño. Mismas secciones que el menú real. --}}
            <div class="mx-auto mt-14 max-w-6xl overflow-hidden rounded-xl border border-slate-200 bg-white text-left shadow-2xl ring-1 ring-slate-900/5">
                <div class="flex h-10 items-center justify-between gap-3 border-b border-slate-200 bg-slate-100 px-4">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="flex flex-none gap-2" aria-hidden="true">
                            <span class="h-3 w-3 rounded-full bg-rose-400"></span>
                            <span class="h-3 w-3 rounded-full bg-amber-400"></span>
                            <span class="h-3 w-3 rounded-full bg-emerald-400"></span>
                        </span>
                        <span class="ml-3 truncate font-mono text-xs text-slate-500">/admin/proyectos/guia-de-telefonia</span>
                    </div>
                    <span class="inline-flex flex-none items-center rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700">
                        En línea
                    </span>
                </div>

                <div class="flex min-h-[460px] bg-slate-50">
                    <aside class="hidden w-56 flex-none flex-col justify-between border-r border-slate-200 bg-white p-4 sm:flex">
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-indigo-600 text-white">
                                    <i class="ri-book-2-line text-xs"></i>
                                </span>
                                <span class="truncate text-xs font-bold text-slate-800">{{ config('app.name') }}</span>
                            </div>
                            <div class="space-y-1 text-xs">
                                <p class="px-2 py-1 text-[10px] font-bold uppercase text-slate-400">Principal</p>
                                <p class="flex items-center gap-2 rounded-md bg-indigo-50 px-2 py-1.5 font-semibold text-indigo-700">
                                    <i class="ri-dashboard-line text-sm"></i> Panel
                                </p>
                                <p class="px-2 pb-1 pt-2 text-[10px] font-bold uppercase text-slate-400">Contenido</p>
                                <p class="flex items-center gap-2 rounded-md px-2 py-1.5 text-slate-600">
                                    <i class="ri-building-2-line text-sm"></i> Clientes
                                </p>
                                <p class="flex items-center gap-2 rounded-md px-2 py-1.5 text-slate-600">
                                    <i class="ri-book-2-line text-sm"></i> Proyectos
                                </p>
                                <p class="px-2 pb-1 pt-2 text-[10px] font-bold uppercase text-slate-400">Entrega</p>
                                <p class="flex items-center gap-2 rounded-md px-2 py-1.5 text-slate-600">
                                    <i class="ri-archive-2-line text-sm"></i> Construcciones
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 border-t border-slate-100 pt-3">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-[10px] font-semibold text-slate-600">AD</span>
                            <span class="leading-none">
                                <span class="block text-xs font-semibold text-slate-800">Administrador</span>
                                <span class="block text-[10px] text-slate-400">admin</span>
                            </span>
                        </div>
                    </aside>

                    <div class="min-w-0 flex-1 space-y-4 p-4 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3">
                            <p class="flex min-w-0 items-center gap-2 truncate text-xs">
                                <span class="font-medium text-slate-500">Proyectos / UACM /</span>
                                <span class="truncate font-semibold text-slate-900">Guía de Administración de Telefonía</span>
                                <span class="rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">v1.2</span>
                            </p>
                            <span class="flex flex-none gap-2">
                                <span class="rounded border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">Vista previa</span>
                                <span class="rounded bg-indigo-600 px-2.5 py-1 text-xs font-medium text-white">Construir</span>
                            </span>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="space-y-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs font-semibold text-slate-700">
                                    Dar de alta un usuario
                                    <span class="font-normal text-emerald-600">Guardado</span>
                                </p>
                                <p class="text-xs font-medium text-slate-800">Pasos:</p>
                                <ol class="space-y-1 rounded border border-slate-100 bg-slate-50 p-2 text-[11px] leading-relaxed text-slate-600">
                                    <li>1. Abrir <b>Usuarios y salas</b> en el portal.</li>
                                    <li>2. Dar clic en <b>Agregar</b> y capturar el correo.</li>
                                    <li>3. Asignar la extensión que corresponda a la sede.</li>
                                </ol>
                                <p class="flex h-16 items-center justify-center gap-2 rounded border border-dashed border-indigo-200 bg-indigo-50/50 text-[11px] text-indigo-500">
                                    <i class="ri-image-line text-sm"></i> alta-usuario.png
                                </p>
                            </div>

                            <div class="space-y-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs font-semibold">
                                    <span class="flex items-center gap-1.5 text-indigo-600">
                                        <span class="h-2 w-2 rounded-full bg-indigo-600"></span>
                                        Vista previa del cliente
                                    </span>
                                    <span class="text-[10px] font-normal text-slate-400">Tema del cliente</span>
                                </p>
                                <div class="flex items-center justify-between rounded bg-slate-900 p-2.5 text-[11px] font-medium text-white">
                                    <span>Telefonía Zoom</span>
                                    <span class="text-[10px] text-slate-400">UACM</span>
                                </div>
                                <div class="space-y-1.5 rounded border border-slate-100 bg-slate-50 p-2.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Zoom Phone</span>
                                    <p class="text-xs font-semibold text-slate-800">Dar de alta un usuario</p>
                                    <p class="text-[11px] text-slate-500">
                                        Así se ve lo que recibe el cliente: un solo archivo, con menú,
                                        buscador y las capturas adentro.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Qué hace --}}
        <section id="que-hace" class="scroll-mt-16 border-y border-slate-200 bg-white py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="mx-auto mb-16 max-w-3xl text-center">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-indigo-600">Qué hace</p>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                        Todo lo que hace falta para documentar y entregar
                    </h2>
                    <p class="mt-3 text-base text-slate-500">
                        Pensado para quien escribe manuales de verdad: procedimientos con capturas, varios
                        clientes a la vez y una entrega que no dependa de soporte.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['ri-building-2-line', 'Clientes y proyectos', 'Cada cliente con sus documentos, su marca y las personas que pueden trabajarlos.'],
                        ['ri-edit-2-line', 'Editor con vista previa', 'Se escribe en Markdown con barra de herramientas: capturas, pasos, notas y tablas, y al lado se ve cómo va quedando.'],
                        ['ri-palette-line', 'Temas por cliente', 'Colores, logotipos, tipografía y pie de página. Se cambia el tema y cambian todos sus documentos, sin tocar el contenido.'],
                        ['ri-archive-2-line', 'Construir y entregar', 'Un botón revisa el documento, avisa de lo que falta y genera el archivo. Queda el historial de cada construcción, con quién y cuándo.'],
                        ['ri-stack-line', 'Un archivo para todo el cliente', 'Todos los documentos de un cliente en un mismo archivo, con un buscador que los cruza.'],
                        ['ri-history-line', 'Historial y revisión', 'Versiones de cada página con sus diferencias, comentarios de revisión y el estado de borrador o publicado.'],
                    ] as [$icono, $titulo, $texto])
                        <div class="group rounded-xl border border-slate-200 bg-white p-6 transition-all hover:border-indigo-200 hover:shadow-md">
                            <span class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 transition-transform group-hover:scale-105">
                                <i class="{{ $icono }} text-xl"></i>
                            </span>
                            <h3 class="mb-2 text-base font-semibold text-slate-900">{{ $titulo }}</h3>
                            <p class="text-sm leading-relaxed text-slate-500">{{ $texto }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Cómo funciona --}}
        <section id="como-funciona" class="scroll-mt-16 bg-slate-50 py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="mx-auto mb-16 max-w-2xl text-center">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-indigo-600">Cómo funciona</p>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">Del contenido a la entrega, en cuatro pasos</h2>
                    <p class="mt-3 text-base text-slate-500">El orden siempre es el mismo, para cualquier cliente y cualquier documento.</p>
                </div>

                <ol class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Dar de alta el cliente', 'Sus datos, su logotipo y su tema. Es lo que le da identidad a todo lo que reciba.'],
                        ['Crear el proyecto', 'El documento en sí: título, versión, nombre del archivo que se entrega y quién puede trabajarlo.'],
                        ['Escribir el contenido', 'Secciones, categorías y páginas, con capturas y pasos. La vista previa al lado muestra el resultado.'],
                        ['Construir y entregar', 'Se revisa, se construye y se descarga. El cliente lo abre con doble clic.'],
                    ] as $i => [$titulo, $texto])
                        <li class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                            <span class="mb-3 block text-2xl font-bold text-indigo-600">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="mb-1.5 text-base font-semibold text-slate-900">{{ $titulo }}</h3>
                            <p class="text-[13px] leading-relaxed text-slate-500">{{ $texto }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- El entregable --}}
        <section id="entregable" class="scroll-mt-16 border-y border-slate-200 bg-white py-20">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:items-center">
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-indigo-600">El entregable</p>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">Lo que recibe el cliente</h2>
                    <p class="mt-5 leading-relaxed text-slate-500">
                        Un archivo que funciona sin internet, sin servidor y sin instalar nada. Abre en
                        cualquier navegador y en el celular, con menú, buscador y las capturas adentro.
                    </p>
                    <p class="mt-4 leading-relaxed text-slate-500">
                        Si hace falta en otro formato —carpeta con las imágenes aparte, PDF para imprimir,
                        o el contenido en Markdown— es la misma construcción y otra opción.
                    </p>
                </div>

                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['ri-wifi-off-line', 'Sin internet'],
                        ['ri-download-2-line', 'Sin instalar nada'],
                        ['ri-search-line', 'Con buscador'],
                        ['ri-smartphone-line', 'También en celular'],
                        ['ri-image-2-line', 'Capturas incluidas'],
                        ['ri-file-pdf-2-line', 'PDF si lo piden'],
                    ] as [$icono, $texto])
                        <li class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                            <span class="flex h-8 w-8 flex-none items-center justify-center rounded-md bg-indigo-50 text-indigo-600">
                                <i class="{{ $icono }} text-base"></i>
                            </span>
                            <span class="text-sm font-medium text-slate-700">{{ $texto }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Llamado final --}}
        <section class="bg-slate-50 py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="flex flex-col items-center justify-between gap-6 rounded-2xl border border-indigo-100 bg-white p-8 shadow-lg sm:p-12 md:flex-row">
                    <div class="max-w-xl text-center md:text-left">
                        <h2 class="text-2xl font-bold text-slate-900">Los manuales de cada cliente, en un solo lugar</h2>
                        <p class="mt-2 text-sm text-slate-500">
                            Entra con la cuenta que te dio el administrador y continúa donde te quedaste.
                        </p>
                    </div>
                    <a href="{{ $destino }}" class="{{ $btnPrimario }} h-11 flex-none px-6 text-sm">
                        {{ $entrar }}
                        <i class="ri-arrow-right-line"></i>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white px-4 py-12 sm:px-6">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 sm:flex-row">
            <div class="flex items-center gap-3">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="h-8 w-auto rounded-lg">
                @else
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <i class="ri-book-2-line"></i>
                    </span>
                @endif
                <div>
                    <span class="text-sm font-bold text-slate-900">{{ config('app.name') }}</span>
                    <p class="text-xs text-slate-500">Sistema interno de {{ $empresa }}</p>
                </div>
            </div>
            <div class="flex items-center gap-6 text-xs text-slate-500">
                <a href="{{ $destino }}" class="font-medium text-indigo-600 transition-colors hover:text-indigo-700">{{ $entrar }}</a>
                <span>&copy; {{ now()->year }} {{ $empresa }}</span>
            </div>
        </div>
    </footer>

</body>

</html>
