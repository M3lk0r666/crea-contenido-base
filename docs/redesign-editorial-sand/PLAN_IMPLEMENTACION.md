# Plan de implementación del rediseño Editorial Sand

> Fases, dependencias y puntos de validación. Se apoya en `DESIGN_SYSTEM.md` (qué se ve), `INVENTARIO_VISTAS.md` (dónde va) y `REGLAS_IMPLEMENTACION.md` (qué no se toca).
>
> **Ninguna fase empieza sin la autorización de Alberto**, y cada una termina con una validación suya.

## Estado de las fases

| Fase | Estado |
|---|---|
| 6.0 Auditoría | ✔ Terminada |
| 6.1 Validación | ✔ Terminada el 27/11/2026 |
| 6.2 Tokens | ✔ Terminada el 27/11/2026. Validada por Alberto (commit `1d9a880`) |
| 6.3 Componentes compartidos | ✔ Terminada el 29/11/2026. Validada por Alberto (commit `314d621`) |
| 6.4 Shell y navegación | ✔ Terminada el 29/11/2026. Validada por Alberto (commit `b489e21`) |
| 6.5.1 Panel | ✔ Terminada el 29/11/2026. Validada por Alberto (commit `9770350`) |
| 6.5.2 Clientes | ✔ Terminada el 30/11/2026. Aprobada por Alberto el 30/11/2026 (commit pendiente) |
| 6.5.3 Proyectos | ✔ Terminada el 30/11/2026. **Pendiente de la validación de Alberto** |
| 6.5.4 a 6.5.6 y siguientes | Sin autorización todavía |

El detalle está en `PROGRESO.md`.

## Principio

Primero lo que cambia todo de una vez y no se ve; después, vista por vista:

1. **Tokens** (6.2): la paleta, la tipografía y los radios se definen en un solo lugar. **Sin cambios visibles todavía.**
2. **Componentes compartidos** (6.3): una vez reestilizados, alcanzan a decenas de pantallas.
3. **Vistas** (6.4–6.7): cada una se migra quitando sus colores escritos a mano.

Este orden convierte un trabajo de 3 763 clases de color sueltas en uno donde la mayor parte del aspecto sale de unos 10 archivos centrales.

## Ajustes al orden propuesto

El orden original se respeta, con tres ajustes justificados por dependencias técnicas:

1. **La 6.2 incluye el preset de WireUI.** Los toasts, diálogos, botones e interruptores de WireUI aparecen en casi todas las pantallas. Si se dejan para después, cada vista migrada convive con piezas índigo.
2. **La 6.3 incluye los componentes de Jetstream** (`x-button`, `x-input`, `x-form-section`…), aunque solo los usen autenticación y perfil. Son 20 archivos chicos que se resuelven junto con `x-studio`, y así la 6.7 queda casi solo en maquetación.
3. **Cómo escribir pasa a la 6.5** y no a la 6.6. Su panel se monta en el **layout**, así que aparece en todas las pantallas desde la 6.4. Migrarlo junto con los módulos evita que sea la única pieza vieja durante la 6.5.

## Fases

### Fase 6.1: auditoría y validación de correspondencias

**Objetivo:** que Alberto confirme este inventario y tome las decisiones pendientes antes de tocar código.

- Revisar `INVENTARIO_VISTAS.md` y, para cada pantalla, confirmar que su HTML es la versión buena.
- Resolver las decisiones de la tabla siguiente.
- Tomar las **capturas de referencia «antes»** de todas las pantallas, en claro y oscuro y a 1440 y 390 px. Son la base de comparación de la fase 7.

**Decisiones:** todas autorizadas por Alberto el 27/11/2026, tal como se recomendaron. El registro está en `PROGRESO.md`.

| # | Decisión | Opciones | Recomendación |
|---|---|---|---|
| D-01 | Tipografías Playfair Display y JetBrains Mono | A: locales con `@fontsource` · B: las del sistema · C: solo la mono local | A |
| D-02 | Forma de los tokens | Variables CSS con una sola clase semántica · pares `light-*`/`dark-*` como en Stitch | Variables CSS |
| D-03 | Espacio de nombres de los tokens | `ui-` · otro | `ui-` |
| D-04 | Ancho del menú lateral | 260 px (HTML) · 248 px (documento de diseño) | 260 px |
| D-05 | Sombra de superpuestos | Un solo nivel (`DESIGN_SYSTEM.md` §6) · como venga en cada HTML | Un nivel |
| D-06 | Encabezados de tabla | Mayúsculas de oración · VERSALITAS | Oración |
| D-07 | Altura de botones y campos | 36 px · 34 px (HTML) · 40 px (actual) | 36 px |
| D-08 | Contorno de campos más visible (`border-strong`) | Sí · no | Sí |
| D-09 | Ancho del área de trabajo | Fluido · tope de 1440 px | Fluido |
| D-10 | Dejar de cargar Line Awesome (sin uso) | Sí · no | Sí |
| D-11 | Vistas de rappasoft | Publicar solo las necesarias · anular con CSS | Publicar solo las necesarias |
| D-12 | Funcionalidad nueva (N): pestañas de Configuración, «Markdown válido», escala de la vista previa, páginas de error | Cada una por separado | Dejarlas fuera del rediseño y evaluarlas después |

**Cómo quedaron:** D-01 A · D-02 variables CSS · D-03 `ui-` · D-04 260/68 px · D-05 un nivel · D-06 oración · D-07 36 px, con variantes compactas · D-08 sí · D-09 fluido · D-10 sí, tras verificar · D-11 solo las indispensables · D-12 pospuestas.

- **Validación:** las decisiones quedan escritas en `PROGRESO.md`.
- **Riesgo:** ninguno, porque no se toca código.

### Fase 6.2: tokens y fundamentos

**Objetivo:** que exista el vocabulario de Editorial Sand sin que cambie nada visible.

**Archivos:**

- `resources/css/app.css`: variables `:root` y `.dark` con los 29 + 29 tokens (más `border-strong` si se aprueba la D-08), en canales RGB.
- `tailwind.config.js`: `colors` semánticos sobre las variables, más `fontFamily` (`display`, `mono`) y `fontSize` con los 12 tokens de texto. Radios con nombre propio (regla R-12).
- `tailwind.config.js` + `config/wireui.php`:
  - el preset de WireUI pasa a `primary` = rampa de arena calculada a partir de `#82734F`/`#C7B58A` y `secondary` = rampa de neutros cálidos;
  - si la D-02 se aprueba, la rampa también va sobre variables para que cambie en oscuro;
  - `positive`, `negative`, `warning` e `info` pasan a los estados.
- `package.json`: las fuentes, solo si se aprueba la D-01.
- `layouts/admin.blade.php`: carga de las fuentes y, si se aprueba la D-10, deja de cargar Line Awesome.

**Validación:**

- 409 pruebas en verde.
- `npm run build` sin errores.
- Capturas idénticas a las de la 6.1, **excepto** WireUI (toasts, diálogos y botones), que ya sale en arena.
- Una página de prueba temporal (no se versiona) muestra todos los tokens en claro y oscuro.

**Riesgos:**

| # | Riesgo | Cómo se controla |
|---|---|---|
| T-01 | La rampa de WireUI: el preset espera tonos 50–950 | Generar la rampa y revisar cada componente de WireUI en uso: notificaciones, diálogo, botón, interruptor, campo y modal |
| T-02 | Que un nombre nuevo choque con uno existente | Regla R-12 y revisión de `npm run build` |

**Resultado (27/11/2026):** hecha. Las 1 339 reglas de CSS que cambiaron pertenecen todas a las rampas de WireUI (o a su barra de desplazamiento) o a las variables de `.dark`, y ninguna alcanza a `.documento`. El detalle está en `PROGRESO.md`.

### Fase 6.3: componentes compartidos

**Objetivo:** que las piezas que se repiten ya salgan en Editorial Sand.

**Archivos:**

- `components/studio/modal.blade.php`, `seccion.blade.php`, `campo.blade.php`: encabezado, apartados con letra, campos, pie y velo sin blur.
- `app/Livewire/Concerns/EstiloDeTabla.php`: encabezado, filas, buscador, «por página» y píldoras.
- Vistas de rappasoft publicadas (D-11): el menú de filtros, el selector de columnas, la paginación y la barra de herramientas. **Resultado de la 6.3:** no hizo falta publicar ninguna (ver T-12).
- Componentes de Jetstream: `button`, `secondary-button`, `danger-button`, `input`, `label`, `checkbox`, `input-error`, `validation-errors`, `form-section`, `action-section`, `section-title`, `section-border`, `dialog-modal`, `confirmation-modal`, `modal`, `dropdown`, `dropdown-link`, `action-message`, `banner`, `authentication-card`.
- `resources/css/app.css`: `.accion-fila*`, rayado de rappasoft, `.barra-discreta`.
- Toasts y diálogo de WireUI: lo que no alcance el preset, con CSS acotado.
- `components/selector-estilo.blade.php`: solo el marco, **no** las miniaturas.

**Validación:**

- Pruebas en verde.
- Capturas de **cada modal** (cliente, proyecto, sección, página, usuario, categoría, etiquetas, historial, notas, construir, duplicar, traer páginas, paquete, importar) y de **cada tabla** (clientes, proyectos, construcciones, usuarios), en claro y oscuro.

**Riesgos:**

| # | Riesgo |
|---|---|
| T-03 | Las vistas publicadas de rappasoft dejan de recibir arreglos del paquete. Se registra cuáles se publicaron |
| T-04 | **Paquete resuelto en la 6.5.2** (solo lo usa el expediente del cliente). **Duplicar resuelto en la 6.5.3** (`livewire/projects/duplicar` usa `x-studio.modal`; la importación desde Word ya lo usaba). Quedan lanzador (6.5.5) y traer páginas (6.5.4). Los modales que todavía usan `x-wire-modal-card` **no** heredan `x-studio.modal`. Pasarlos a `x-studio.modal` es V, pero toca su marcado: se hace en la vista de su módulo, respetando la regla R-16 |
| T-09 | ✔ **Resuelto en la 6.3.1.** En oscuro, `oscuro-puente.css` pinta de slate **todo** `input`, `select` y `textarea` sin `bg-transparent`. **Corrección:** en la 6.2 se anotó que su regla pesa (0,1,1); en realidad pesa **(0,2,1)** (`.dark :is(input…)` más el `:where`, que no suma). La regla de casillas también pesa (0,2,1). **Solución, sin tocar el puente (regla R-27):** los controles migrados usan `:is(:root, .dark) :is(input, select, textarea).ui-control`, que pesa (0,2,1) y sale después en la hoja, así que gana en los dos modos. Verificado con capturas en claro y oscuro |
| T-10 | ✔ **Resuelto en la 6.3.3.** Los 12 `x-wire-button` se cambiaron por `<x-button variante="…">`. El terciario usa `on-surface-muted`: 6.47:1 en claro y 7.24:1 en oscuro (antes 3.1:1) |
| T-11 | **Panel (6.5.1), Clientes (6.5.2) y Proyectos (6.5.3) resueltos**: listado, tabla (también la del expediente del cliente), expediente, formulario, duplicar e importar quedan sin azul marino ni índigo (0 colores sueltos en sus vistas). Quedan Estructura, Construcciones, Cómo escribir, editor y administración. **Parte del shell resuelta en la 6.4.** El fondo, el menú lateral, la barra superior y sus menús ya son cálidos. Queda la parte de los módulos (6.5): sus tarjetas azul marino del puente se notan sobre el fondo cálido en oscuro. **Origen:** hasta que se migren el shell (6.4) y los módulos, en oscuro las piezas migradas (campos, modales, tablas) muestran superficies cálidas (`#211F1C`) sobre las tarjetas azul marino del puente. En claro la diferencia casi no se nota. Es transitorio |
| T-12 | **Encontrado en la 6.3.** Para no publicar vistas de rappasoft, lo que el paquete deja fijo (botón «Filtros», paginación, la «x» del buscador, tabla vacía, etiquetas y selectores de filtros) se pinta con CSS acotado a `.ui-tabla`, apoyado en atributos de su marcado de la **3.7.3**. Al actualizar el paquete hay que revisar esas capturas |
| T-14 | **Registrado en la 6.5.3 para la fase 7.0, sin implementar (decisión de Alberto).** Posible token `logo-surface` (blanco fijo en los dos modos) para el fondo de los logotipos de cliente en `.ui-identidad`: hoy usan `surface`, que en oscuro es oscuro y algunos logos con transparencia pierden contraste |
| T-15 | **Fase 7.0.** Ajustes de 4K (3840 px): los módulos migrados son fluidos y a 4K las tarjetas y tablas se estiran a todo lo ancho. No se tocó en la 6.5.3 por decisión de Alberto |
| T-13 | **Anterior al rediseño.** Al abrir un modal de WireUI por evento, el foco se queda en la página; la trampa de foco empieza cuando el foco ya está dentro. No se cambió (sería una función nueva) |

### Fase 6.4: shell y navegación

**Archivos:** `layouts/admin.blade.php`, `layouts/includes/admin/sidebar.blade.php`, `navigation.blade.php`, `breadcrumbs.blade.php`, `livewire/buscador.blade.php`, `livewire/notificaciones.blade.php`.

**Qué cambia:**

- Menú lateral de 260/68 px con grupos en versalitas, activo en `primary-soft` y tarjeta de usuario.
- Barra superior de 52 px con migas, buscador `Ctrl K`, campana, tema y avatar con menú.
- Velo sin blur.
- Paneles de resultados del buscador y de la campana con el patrón de menú desplegable.

**Validación:**

- Plegar y desplegar, cambiar de tema y recargar (no debe parpadear).
- Menú en cajón a menos de 1024 px.
- Escape cierra.
- `Ctrl K`.
- Notificaciones leídas y no leídas.
- Capturas del panel con menú expandido, plegado y menú de perfil frente a los 6 HTML de `03-dashboard`.

**Riesgo:** T-05. El cambio de 64 a 52 px de la barra mueve los elementos fijos y pegajosos de varias vistas: la barra de ayuda de estructura, la barra de estado del editor y el índice de «Cómo escribir», cuyo seguimiento del scroll usa un umbral de 170 px. Hay que revisarlos uno por uno.

**Resultado de la 6.4 (T-05 resuelto):** se revisaron todos los elementos que dependían de los 64 px y se ajustaron con los tokens (detalle en `PROGRESO.md`, sesión 6.4):

| Elemento | Antes | Ahora |
|---|---|---|
| `main` (layout) | `pt-16`, `lg:pl-60`, plegado `pl-16` | `pt-ui-topbar`, `lg:pl-ui-sidebar`, plegado `pl-ui-sidebar-plegado` |
| Barra superior | `h-16`, `lg:left-60`, plegado `left-16` | `h-ui-topbar`, `lg:left-ui-sidebar`, plegado `left-ui-sidebar-plegado` |
| Menú lateral | `w-60` / `w-16`, marca `h-16` | `w-ui-sidebar` / `w-ui-sidebar-plegado`, marca `h-ui-topbar` |
| Editor (`page-editor`) | `lg:h-[calc(100vh-4rem)]` | `lg:h-[calc(100vh-theme(spacing.ui-topbar))]`: ocupa justo el alto disponible en las 4 resoluciones |
| «Cómo escribir», índice lateral | `sticky top-24` (64 + 32) | `top-[calc(theme(spacing.ui-topbar)+2rem)]`: conserva los 32 px de aire |
| «Cómo escribir», selector del índice en celular | `sticky top-16` | `sticky top-ui-topbar` |
| «Cómo escribir», umbral de 170 px | — | Sin cambio: los títulos quedan a 112 px (escritorio) y 144 px (celular), dentro del umbral. Verificado |
| Buscador en celular | campo `top-3`, resultados `top-16` | campo `top-2` (centrado en 52), resultados `top-ui-topbar` |
| Buscador en escritorio | resultados `md:top-12` | `md:top-11` (campo de 36 px) |
| Panel de notificaciones en celular | `top-16` | `top-ui-topbar` |
| Configuración, índice pegajoso | `lg:top-6`: quedaba **debajo** de la barra (anterior al rediseño) | `lg:top-[calc(theme(spacing.ui-topbar)+1.5rem)]` |
| Barra de ayuda de la estructura | fija abajo | Sin cambio: no depende de la barra superior |

### Fase 6.5: panel y módulos operativos

**Entregas (decisión de Alberto, 29/11/2026):** la fase se divide en entregas independientes, cada una con su propia autorización: 6.5.1 Panel ✔, 6.5.2 Clientes ✔, 6.5.3 Proyectos ✔, 6.5.4 Estructura documental, 6.5.5 Construcciones y 6.5.6 Cómo escribir (que incluye quitar el desenfoque de su panel lateral).

**Tipografía de los títulos (decisión de Alberto):** `display-lg` (Playfair) **solo** en el saludo del Panel. Los títulos de Clientes, Proyectos, Construcciones y demás van en `headline-lg` (Inter), salvo que una referencia definitiva justifique otra cosa (regla R-36).

**Orden y alcance:**

| Paso | Módulo | Archivos |
|---|---|---|
| 1 | Panel | `admin/dashboard.blade.php` |
| 2 | Clientes | `admin/clients/index` + `partials/*`, `livewire/clients/resumen`, `livewire/clients/form`, `admin/clients/show`, `livewire/paquete/constructor` |
| 3 | Proyectos | `admin/projects/index` + `partials/*` (sin HTML: patrón del listado de clientes), `livewire/projects/resumen`, `livewire/projects/form` (pestaña «Documento» sin HTML), `admin/projects/show`, `livewire/projects/duplicar`, `livewire/import/desde-word` |
| 4 | Estructura | `livewire/content/structure`, `admin/content/partials/pagina`, `section-form`, `category-form`, `page-form`, `etiquetas`, `traer-paginas` |
| 5 | Construcciones | `admin/builds/index` + `partials/*`, `livewire/builds/resumen`, `launcher`, `aviso-de-la-cola` |
| 6 | Cómo escribir | `admin/ayuda/escribir`, `livewire/ayuda/panel` |

**Validación por módulo:**

- Pruebas del módulo y luego la suite completa.
- Capturas frente al HTML y al PNG.
- Recorrido funcional: crear, editar, filtrar, ordenar, eliminar con confirmación, exportar, arrastrar para reordenar y construir.

**Riesgos:**

- Las tres vistas más cargadas (`dashboard` con 262 colores, `projects/show` con 286 y `structure` con 194) se reescriben de punta a punta. Conviene hacerlas en una sesión cada una.
- SortableJS (regla R-22).

### Fase 6.6: editor de contenido

**Archivos:** `livewire/content/page-editor`, `capturas`, `historial-pagina`, `comentarios-pagina`, `admin/content/editor`.

**Qué cambia:**

- Tres paneles: índice de 232–250 px, editor y vista previa.
- Barra de herramientas.
- Control segmentado Edición / Dividido / Vista previa.
- Barra de estado.
- Cajón de capturas; historial y notas como modales.

**Validación:**

- Escribir y guardar con Ctrl+S.
- El aviso de cambios sin guardar al salir.
- Insertar una captura.
- Restaurar una versión.
- Notas pendientes y resueltas.
- La vista previa conserva el **estilo del proyecto** en claro y en oscuro (regla R-08).
- Ancho escritorio y móvil.
- Popover de variables.

**Riesgos:**

| # | Riesgo |
|---|---|
| T-06 | Que una regla nueva del portal alcance a `.documento` y recoloree la vista previa |
| T-07 | El estado de Alpine `editorMarkdown` |

«Markdown válido» y la escala de la vista previa **solo con autorización** (D-12).

### Fase 6.7: administración, configuración, autenticación y perfil

| Paso | Qué | Archivos |
|---|---|---|
| 1 | Usuarios | `admin/users/index` + `partials/*` (sin HTML), `livewire/users/form` |
| 2 | Roles y permisos | `livewire/roles/permissions` |
| 3 | Configuración | `livewire/settings/form` (empresa y SMTP; la vista previa del pie es una maqueta estática). Las 3 pestañas conceptuales, **solo con autorización** |
| 4 | Welcome | `bienvenida.blade.php` |
| 5 | Autenticación | `layouts/guest`, `auth/login`, `forgot-password`, `reset-password`, `two-factor-challenge`, `confirm-password`, `verify-email` (sin HTML: tarjeta del login) |
| 6 | Perfil | `profile/show` y sus 4 formularios activos. «Eliminar cuenta» está desactivada en Jetstream y no se toca |

**Validación:**

- Iniciar y cerrar sesión.
- Recuperar la contraseña: correo y restablecer.
- 2FA: habilitar, confirmar, códigos y desafío al entrar.
- Cambiar la contraseña.
- Cerrar las demás sesiones.
- Foto de perfil.
- Usuario con invitación.
- Crear y eliminar un rol.
- Probar el SMTP.
- **El registro sigue sin existir.**

**Riesgo:** T-08. Las vistas de Fortify y Jetstream dependen de sus nombres de campo y de sus rutas: se respetan tal cual.

### Fase 7: pruebas, ajustes y validación final

- Suite completa de pruebas.
- Capturas «después» de todas las pantallas frente a las «antes» de la 6.1 y frente a los HTML, en claro y oscuro y a 1440, 1920 y 390 px.
- **Barrido de colores sueltos:** búsqueda de `slate-`, `gray-`, `indigo-`, `blue-` y `dark:bg-` en `resources/views` (sin contar `deliverable/`).
  - La meta es cero en las vistas migradas.
  - Las excepciones deliberadas, como las miniaturas de estilo, quedan anotadas en `PROGRESO.md`.
- Retirar `oscuro-puente.css`, si ya nada depende de él.
- Revisión de accesibilidad: foco, contraste y navegación con teclado.
- **Prueba de humo del entregable:** construir un documento en cada uno de los 7 estilos y comparar con una construcción anterior. Debe ser idéntico (regla R-08).
- Alberto valida y decide la integración con `main` (merge o Pull Request). **No es parte de este plan sin su autorización.**

## Estimación

En sesiones de trabajo. Es orientativa.

| Fase | Sesiones |
|---|---|
| 6.1 | 1 (con Alberto) |
| 6.2 | 1 |
| 6.3 | 2 |
| 6.4 | 1 |
| 6.5 | 4–5 |
| 6.6 | 2 |
| 6.7 | 2–3 |
| 7 | 1–2 |

## Punto de partida recomendado

**Siguiente:** la fase 6.5, cuando Alberto valide la 6.4. Las recomendaciones para empezarla están en `PROGRESO.md`, en la sesión 6.4 del 29/11.
