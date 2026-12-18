{{--
    Welcome · identidad editorial de Doc's Studio (fase 6.7.4).

    Página pública. Recibe solo $empresa (nombre del emisor activo, puede venir
    vacío) y $logo (URL del logotipo, o null si no hay o si el archivo ya no
    existe). Ver routes/web.php.

    · Marca: «Doc’s Studio» en Playfair Display, igual que en el menú lateral
      (6.6.7). La empresa emisora va debajo, como quien opera el portal.
    · Tema: el mismo «portal-tema» del App Shell. Sin preferencia guardada se
      ve en claro, como el resto del portal. El script del <head> pone .dark
      antes de pintar, para que no destelle.
    · Excepción a R-36, solo aquí: el H1 va en Playfair 500 por encima de
      display-lg (34 → 44 → 52 → 60 px, con tope en 60 px también en 4K).
    · Sin recursos externos: CSS y JS de Vite, Remix Icon local, la ilustración
      es HTML y CSS con tokens.
--}}
@php
    $autenticado = auth()->check();
    $destino = $autenticado ? route('admin.dashboard') : route('login');
    $accion = $autenticado ? 'Ir al panel' : 'Iniciar sesión';
    $iconoAccion = $autenticado ? 'ri-arrow-right-line' : 'ri-login-box-line';
    $empresa = $empresa ?? '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="motion-safe:scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Doc’s Studio · Documentación con propósito</title>
    <meta name="description" content="Espacio de trabajo interno para crear, organizar y entregar documentación profesional.">
    <meta name="robots" content="noindex">
    @include('partials.favicon')

    {{-- Antes de pintar: la misma preferencia que el portal (App Shell). --}}
    @include('partials.tema-inicial')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('assets/remix-icon/remixicon.css') }}">
</head>

<body class="min-h-screen bg-ui-background font-sans text-ui-body-md text-ui-on-background antialiased">

    <a href="#contenido"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-ui-sm focus:bg-ui-surface focus:px-4 focus:py-2 focus:text-ui-label-lg focus:text-ui-on-surface focus:shadow-ui-overlay focus:outline-none focus:ring-2 focus:ring-ui-primary">
        Saltar al contenido
    </a>

    {{-- Encabezado ligero: marca, tema y acceso. Sin menú lateral, buscador ni avisos. --}}
    <header class="border-b border-ui-border bg-ui-background">
        <div class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            <x-marca variante="palabra" :href="route('bienvenida')" data-marca
                class="rounded-ui-xs font-ui-display text-[20px] font-medium leading-7 tracking-[-0.2px] text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary focus-visible:ring-offset-2 focus-visible:ring-offset-ui-background" />

            <div class="flex items-center gap-1 sm:gap-2">
                <x-selector-tema />

                <a href="{{ $destino }}" data-accion-acceso class="ui-btn ui-btn-primario">
                    <i class="{{ $iconoAccion }}" aria-hidden="true"></i>
                    <span>{{ $accion }}</span>
                </a>
            </div>
        </div>
    </header>

    <main id="contenido">

        {{-- Presentación --}}
        <section aria-labelledby="titulo-principal">
            <div class="mx-auto grid w-full max-w-6xl items-center gap-12 px-4 pb-16 pt-12 sm:px-6 md:pt-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-16 lg:px-8 lg:pb-24 lg:pt-20">
                <div class="min-w-0">
                    <p class="ui-insignia ui-insignia-marca">
                        <span class="ui-insignia-punto" aria-hidden="true"></span>
                        Espacio de trabajo interno
                    </p>

                    <h1 id="titulo-principal"
                        class="mt-5 font-ui-display text-[34px] font-medium leading-[40px] tracking-[-0.5px] text-ui-on-surface md:text-[44px] md:leading-[50px] lg:text-[52px] lg:leading-[58px] lg:tracking-[-0.8px] xl:text-[60px] xl:leading-[66px] xl:tracking-[-1px]">
                        Documentación con propósito.
                    </h1>

                    <p class="mt-5 max-w-[34rem] text-[16px] leading-[26px] text-ui-on-surface-muted md:text-[17px] md:leading-[28px]">
                        Un espacio de trabajo para crear, organizar y entregar documentación profesional,
                        desde la primera página hasta el documento final.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="{{ $destino }}" class="ui-btn ui-btn-primario h-10 px-5">
                            <span>{{ $accion }}</span>
                            <i class="ri-arrow-right-line" aria-hidden="true"></i>
                        </a>
                        <a href="#funciones" class="ui-btn ui-btn-secundario h-10 px-5">Qué incluye</a>
                    </div>

                    <p class="mt-5 max-w-[34rem] text-ui-body-sm text-ui-on-surface-muted">
                        El acceso es para el equipo interno, con la cuenta que asigna el administrador.
                        Los clientes no entran al portal: reciben el documento terminado.
                    </p>

                    @if ($empresa !== '' || $logo)
                        {{-- Quién opera el portal. El logotipo va sobre una lámina clara fija en los
                             dos temas: no se recorta, no se invierte ni se recolorea. --}}
                        <div class="mt-10 flex min-w-0 items-center gap-4 border-t border-ui-border pt-6" data-emisor>
                            @if ($logo)
                                <span class="flex h-14 flex-none items-center justify-center rounded-ui-md ui-lamina-logo px-3" data-lamina-logo>
                                    <img src="{{ $logo }}" alt="{{ $empresa !== '' ? 'Logotipo de '.$empresa : 'Logotipo de la empresa' }}"
                                        class="h-10 w-auto max-w-[9rem] object-contain" data-logo-emisor data-logo>
                                </span>
                            @endif
                            @if ($empresa !== '')
                                <p class="min-w-0 [overflow-wrap:anywhere]">
                                    <span class="block text-ui-label-md text-ui-on-surface-muted">Portal de documentación de</span>
                                    <span class="block text-ui-title-md text-ui-on-surface">{{ $empresa }}</span>
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Ilustración conceptual del flujo de trabajo. Decorativa: sin datos reales. --}}
                <div class="min-w-0" aria-hidden="true">
                    <div class="ui-tarjeta overflow-hidden shadow-ui-overlay">
                        <div class="flex items-center justify-between gap-3 border-b border-ui-border bg-ui-surface-secondary px-4 py-2.5">
                            <span class="flex items-center gap-2 text-ui-label-md text-ui-on-surface-muted">
                                <i class="ri-file-text-line text-ui-primary"></i> Documento de ejemplo
                            </span>
                            <span class="hidden items-center gap-1 rounded-ui-sm border border-ui-border bg-ui-background p-[3px] text-ui-label-md sm:inline-flex">
                                <span class="rounded-ui-xs bg-ui-surface px-2 py-0.5 text-ui-on-surface shadow-ui-card">Editor</span>
                                <span class="px-2 py-0.5 text-ui-on-surface-muted">Vista previa</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-[88px_minmax(0,1fr)] sm:grid-cols-[128px_minmax(0,1fr)]">
                            {{-- Estructura --}}
                            <div class="flex flex-col gap-2 border-r border-ui-border bg-ui-background p-3">
                                <span class="truncate text-ui-label-sm uppercase text-ui-on-surface-muted">Estructura</span>
                                <span class="h-2 w-4/5 rounded-full bg-ui-border"></span>
                                <span class="flex items-center gap-1.5 rounded-ui-xs bg-ui-primary-soft px-1.5 py-1">
                                    <span class="h-1.5 w-1.5 flex-none rounded-full bg-ui-primary"></span>
                                    <span class="h-2 w-full rounded-full bg-ui-primary/40"></span>
                                </span>
                                <span class="ms-3 h-2 w-3/5 rounded-full bg-ui-border"></span>
                                <span class="ms-3 h-2 w-2/3 rounded-full bg-ui-border"></span>
                                <span class="h-2 w-3/4 rounded-full bg-ui-border"></span>
                                <span class="ms-3 h-2 w-1/2 rounded-full bg-ui-border"></span>
                            </div>

                            {{-- Página --}}
                            <div class="bg-ui-surface p-4 sm:p-6">
                                <span class="block font-ui-display text-[18px] leading-6 text-ui-on-surface sm:text-[22px] sm:leading-7">Capítulo 1</span>
                                <span class="mt-1 block h-0.5 w-10 rounded-full bg-ui-primary"></span>
                                <div class="mt-4 flex flex-col gap-2">
                                    <span class="h-2 w-full rounded-full bg-ui-surface-secondary"></span>
                                    <span class="h-2 w-11/12 rounded-full bg-ui-surface-secondary"></span>
                                    <span class="h-2 w-4/5 rounded-full bg-ui-surface-secondary"></span>
                                </div>
                                {{-- Captura: un marco con una forma geométrica, no una imagen --}}
                                <div class="mt-4 flex h-20 items-end gap-1.5 rounded-ui-sm border border-ui-border bg-ui-background p-3 sm:h-24">
                                    <span class="h-1/3 w-3 rounded-sm bg-ui-primary/30"></span>
                                    <span class="h-2/3 w-3 rounded-sm bg-ui-primary/50"></span>
                                    <span class="h-1/2 w-3 rounded-sm bg-ui-primary/40"></span>
                                    <span class="h-full w-3 rounded-sm bg-ui-primary"></span>
                                    <span class="ms-auto h-2 w-1/3 self-start rounded-full bg-ui-border"></span>
                                </div>
                                <div class="mt-4 flex gap-2 rounded-ui-sm border-l-2 border-ui-primary bg-ui-primary-soft px-3 py-2">
                                    <i class="ri-information-line text-ui-primary-text"></i>
                                    <span class="mt-1.5 h-2 w-3/4 rounded-full bg-ui-primary/30"></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 border-t border-ui-border bg-ui-surface px-4 py-3">
                            <span class="text-ui-label-md text-ui-on-surface-muted">Se entrega como</span>
                            <span class="ui-etiqueta">HTML</span>
                            <span class="ui-etiqueta">Carpeta</span>
                            <span class="ui-etiqueta">PDF</span>
                            <span class="ui-etiqueta">Markdown</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Qué incluye: solo funciones que existen hoy en el portal --}}
        <section id="funciones" aria-labelledby="titulo-funciones" class="scroll-mt-6 border-t border-ui-border bg-ui-surface">
            <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
                <div class="max-w-2xl">
                    <p class="text-ui-label-md uppercase tracking-[0.6px] text-ui-primary-text">Qué incluye</p>
                    <h2 id="titulo-funciones" class="mt-2 text-ui-headline-lg text-ui-on-surface">Todo el ciclo del documento, en un solo lugar</h2>
                    <p class="mt-3 text-[15px] leading-6 text-ui-on-surface-muted">
                        Desde la estructura hasta el archivo que recibe el cliente, con el mismo orden para cualquier documento.
                    </p>
                </div>

                <ul class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['ri-building-2-line', 'Clientes y proyectos', 'Cada documento vive en un proyecto y cada proyecto en su cliente, con su versión y el nombre del archivo que se entrega.'],
                        ['ri-edit-2-line', 'Editor con vista previa', 'Secciones, categorías y páginas en Markdown. La barra de herramientas inserta capturas, pasos, notas y tablas, y la vista previa muestra el resultado.'],
                        ['ri-file-word-2-line', 'Importación de documentos', 'Un documento de Word o una carpeta con el contenido se convierten en páginas listas para revisar.'],
                        ['ri-history-line', 'Versiones y revisión', 'Cada página guarda sus versiones con las diferencias, admite comentarios de revisión y distingue borrador de publicada.'],
                        ['ri-layout-4-line', 'Estilos documentales', 'Siete estilos para el documento entregado. Cambiar de estilo no toca el contenido.'],
                        ['ri-hammer-line', 'Construcción y entrega', 'Antes de construir se revisa lo que falta. Cada construcción queda en el historial con su formato, su autor y su fecha.'],
                    ] as [$icono, $titulo, $texto])
                        <li class="ui-tarjeta flex flex-col gap-3 p-5 sm:p-6">
                            <span class="ui-icono-caja ui-icono-caja-md" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                            <h3 class="text-ui-title-md text-ui-on-surface">{{ $titulo }}</h3>
                            <p class="text-ui-body-md text-ui-on-surface-muted">{{ $texto }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Cómo funciona --}}
        <section aria-labelledby="titulo-pasos" class="border-t border-ui-border">
            <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
                <div class="max-w-2xl">
                    <p class="text-ui-label-md uppercase tracking-[0.6px] text-ui-primary-text">Cómo funciona</p>
                    <h2 id="titulo-pasos" class="mt-2 text-ui-headline-lg text-ui-on-surface">Cuatro pasos, siempre en el mismo orden</h2>
                </div>

                <ol class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Dar de alta el cliente', 'Sus datos y su logotipo: la identidad que verá en lo que reciba.'],
                        ['Crear el proyecto', 'Título, versión, estilo documental y nombre del archivo que se entrega.'],
                        ['Escribir el contenido', 'Secciones y páginas con capturas y pasos, y la vista previa al lado.'],
                        ['Construir y entregar', 'Se elige el formato, se construye y se descarga el archivo.'],
                    ] as $i => [$titulo, $texto])
                        <li class="flex flex-col gap-2 border-t-2 border-ui-primary pt-4">
                            <span class="font-ui-display text-[22px] leading-7 text-ui-primary-text" aria-hidden="true">{{ $i + 1 }}</span>
                            <h3 class="text-ui-title-md text-ui-on-surface"><span class="sr-only">Paso {{ $i + 1 }}: </span>{{ $titulo }}</h3>
                            <p class="text-ui-body-md text-ui-on-surface-muted">{{ $texto }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- El entregable --}}
        <section aria-labelledby="titulo-entregable" class="border-t border-ui-border bg-ui-surface">
            <div class="mx-auto grid w-full max-w-6xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16 lg:px-8 lg:py-20">
                <div class="max-w-xl">
                    <p class="text-ui-label-md uppercase tracking-[0.6px] text-ui-primary-text">El entregable</p>
                    <h2 id="titulo-entregable" class="mt-2 text-ui-headline-lg text-ui-on-surface">Lo que recibe el cliente</h2>
                    <p class="mt-3 text-[15px] leading-6 text-ui-on-surface-muted">
                        La misma construcción sale en el formato que se necesite. El cliente solo abre el archivo:
                        no necesita cuenta ni instalar nada.
                    </p>
                </div>

                <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['ri-file-code-line', 'Archivo único', 'Un .html con menú, buscador y capturas incluidas. Se abre en el navegador.'],
                        ['ri-folder-zip-line', 'HTML y carpeta de imágenes', 'Un ZIP con el índice y sus carpetas. Mejor para documentos grandes.'],
                        ['ri-file-pdf-2-line', 'PDF para imprimir', 'Una versión lineal, para papel o expediente.'],
                        ['ri-markdown-line', 'Contenido en Markdown', 'El texto y las imágenes en archivos sueltos, para quien lo mantenga.'],
                    ] as [$icono, $titulo, $texto])
                        <li class="ui-tarjeta-interior flex gap-3 p-4">
                            <span class="ui-icono-caja" aria-hidden="true"><i class="{{ $icono }}"></i></span>
                            <span class="min-w-0">
                                <span class="block text-ui-title-sm text-ui-on-surface">{{ $titulo }}</span>
                                <span class="mt-1 block text-ui-body-sm text-ui-on-surface-muted">{{ $texto }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Apariencia: cuatro capas que no se mezclan --}}
        <section aria-labelledby="titulo-capas" class="border-t border-ui-border">
            <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
                <div class="max-w-2xl">
                    <p class="text-ui-label-md uppercase tracking-[0.6px] text-ui-primary-text">Apariencia</p>
                    <h2 id="titulo-capas" class="mt-2 text-ui-headline-lg text-ui-on-surface">Cada identidad en su lugar</h2>
                    <p class="mt-3 text-[15px] leading-6 text-ui-on-surface-muted">
                        El aspecto del portal y el del documento entregado se deciden por separado.
                    </p>
                </div>

                <dl class="mt-10 grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['ri-contrast-2-line', 'Tema del portal', 'Claro u oscuro. Lo elige cada persona para trabajar y no viaja en el documento.'],
                        ['ri-layout-4-line', 'Estilo documental', 'El diseño del documento entregado. Se elige en cada proyecto.'],
                        ['ri-building-line', 'Identidad del emisor', 'Nombre y logotipo de la empresa que firma el documento.'],
                        ['ri-user-star-line', 'Identidad del cliente', 'El logotipo del cliente, que acompaña a sus documentos.'],
                    ] as [$icono, $titulo, $texto])
                        <div class="flex flex-col gap-2">
                            <dt class="flex items-center gap-2 text-ui-title-sm text-ui-on-surface">
                                <i class="{{ $icono }} text-[16px] text-ui-primary" aria-hidden="true"></i>{{ $titulo }}
                            </dt>
                            <dd class="text-ui-body-md text-ui-on-surface-muted">{{ $texto }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    </main>

    <footer class="border-t border-ui-border bg-ui-surface">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-4 py-6 text-ui-body-sm text-ui-on-surface-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p><x-marca variante="palabra" class="font-ui-display text-[15px] text-ui-on-surface" /> · Uso interno</p>
            <p class="min-w-0 [overflow-wrap:anywhere]">© {{ now()->year }}{{ $empresa !== '' ? ' '.$empresa : '' }}</p>
        </div>
    </footer>

</body>

</html>
