# Reglas de implementación del rediseño Editorial Sand

> Restricciones técnicas y funcionales que valen **durante todo** el rediseño, en cualquier sesión.
>
> **Si una tarea choca con una regla, se detiene y se pregunta. No se resuelve en silencio.**

## A. Control de versiones

- **R-01. Rama.** Se trabaja **solo** en `crea-contenido`.
  - Antes de cualquier actividad: `git branch --show-current` y `git status`.
  - Si la rama no es `crea-contenido`, se detiene el trabajo y se avisa.
- **R-02. Operaciones prohibidas sin autorización:** commit, merge, rebase, reset, push, stash, checkout de otra rama y despliegue. No se descartan cambios existentes.
- **R-03. Git en la máquina de Alberto.** Desde el entorno de Claude se usa git **solo en lectura** y con `--no-optional-locks`.
  - El entorno no puede borrar archivos en la carpeta del proyecto, así que cualquier comando de git que escriba deja archivos `.lock` huérfanos que bloquean los siguientes.
  - Los commits los hace Alberto.
- **R-04. Referencias intocables.** Los archivos de referencia de `docs/redesign-editorial-sand/` (las carpetas `00-…` a `13-…`) no se renombran, mueven, editan ni borran. Solo se agregan:
  - los documentos maestros y sus actualizaciones;
  - las capturas de validación, en `docs/redesign-editorial-sand/_capturas/<fase>/`.

## B. Alcance funcional

- **R-05. El aplicativo no se reemplaza por los HTML de Stitch.** Son referencia visual. Se reestilizan las vistas Blade existentes conservando:
  - sus `wire:model`, `wire:click` y `wire:target`;
  - sus eventos;
  - su estado de Alpine;
  - sus atributos `data-*`.
- **R-06. Prohibido tocar:**
  - la base de datos y las migraciones;
  - rutas, políticas, permisos y middleware;
  - Fortify y Jetstream (sus *features*);
  - las reglas de negocio de los componentes Livewire;
  - los correos.
  - **El registro público sigue deshabilitado.**
- **R-07. Funcionalidad nueva.** Todo lo marcado **N** en `INVENTARIO_VISTAS.md` se implementa solo con autorización explícita y por separado de los cambios visuales. Incluye:
  - las 3 pestañas conceptuales de Configuración;
  - el indicador «Markdown válido»;
  - la escala de la vista previa;
  - las páginas de error.
- **R-08. El entregable queda fuera.** No se modifica nada de esto:
  - `resources/deliverable/**`, incluidos `contenido.css` y los 7 estilos;
  - `resources/views/deliverable/**` (la plantilla y el PDF);
  - `CatalogoDeEstilos`, `VariablesDelEstilo`, `MarkdownRenderer` y los armadores y constructores.
  - Las vistas previas (el editor, la vista previa del proyecto y las miniaturas de estilo) conservan los colores de cada estilo.
  - `contenido.css` se importa en `app.css` para la vista previa del editor: **ninguna regla nueva del portal puede alcanzar `.documento`**.
- **R-09. No se elimina ninguna función** aunque el HTML de Stitch no la muestre. Si el diseño no la trae, se adapta con los componentes compartidos. Ejemplos: «Exportar», «Traer páginas», «Etiquetas», «Entregar todo en un archivo», «Eliminar cuenta».
- **R-10. Pilares técnicos fijos:**
  - Laravel 12;
  - Blade;
  - Livewire 3 + Alpine;
  - Tailwind **3.4** (no 4);
  - WireUI **2.6** con prefijo `wire-`;
  - rappasoft/laravel-livewire-tables **3.7**;
  - Jetstream;
  - Vite.
  - No se agregan dependencias (npm ni composer) sin autorización. Eso incluye las fuentes de §3 de `DESIGN_SYSTEM.md`.

## C. Cómo se escribe el diseño

- **R-11. Tokens, no colores sueltos.** Toda vista migrada usa **solo** colores semánticos.
  - Se definen como variables CSS en `resources/css/app.css` (`:root` y `.dark`).
  - Se exponen en `tailwind.config.js` con el formato `rgb(var(--…) / <alpha-value>)`, para que funcionen los modificadores de opacidad.
  - En una vista migrada no quedan `slate-`, `gray-`, `indigo-`, `blue-`, hex sueltos ni pares `dark:` de color.
  - ⚠ El espacio de nombres (`ui-` u otro) y el abandono del par `light-*`/`dark-*` de Stitch se confirman al inicio de la fase 6.2.
- **R-12. No se reescriben los nombres por omisión de Tailwind.**
  - Ni `rounded-sm/md/lg`, ni `spacing`, ni los colores `primary`/`secondary` que usa el preset de WireUI.
  - Lo nuevo entra con nombres propios o con valores equivalentes.
  - Así las vistas sin migrar no cambian de golpe.
- **R-13. Nada por CDN.**
  - Tipografías e iconos locales: `@fontsource`, `public/assets`.
  - Nada de `cdn.tailwindcss.com`, Google Fonts ni jsdelivr.
  - Los iconos son de **Remix 4.6.0**, la versión instalada. Cada `ri-*` se comprueba en `public/assets/remix-icon/remixicon.css` antes de usarlo.
- **R-14. Prohibido por el diseño:**
  - `backdrop-blur`;
  - sombras pesadas;
  - degradados decorativos;
  - emojis como iconos;
  - serifas en tablas, formularios y controles.
- **R-15. Componentes antes que vistas.**
  - Si una pieza se repite en dos o más vistas, se resuelve en `x-studio.*`, en un componente de Jetstream, en `EstiloDeTabla` o en una clase de `@layer components`. No se copia.
  - **No se crean componentes nuevos sin un caso real en al menos dos vistas.**

## D. Trampas conocidas del stack

Ya costaron tiempo; no hay que redescubrirlas.

- **R-16. El modal de WireUI se teletransporta fuera de su componente.** El botón que lo abre va en la vista padre y despacha un evento; si no, el `wire:model` queda huérfano.
- **R-17. Nada de `x-wire-select` dentro de un modal.** Se usan tarjetas con radios o un `<select>` nativo.
- **R-18. Los iconos de WireUI son Heroicons v2**, no Remix. Un nombre inexistente tira un error 500.
- **R-19. rappasoft necesita `setAdditionalSelects()`** para cualquier campo que use una vista de celda. Las píldoras se desactivan con `setFilterPillsDisabled`/`setSortingPillsDisabled` donde ya estaban así.
- **R-20. Las vistas del paquete rappasoft** se publican **solo** las necesarias, y queda anotado cuáles en `PROGRESO.md`: se desfasan al actualizar el paquete.
- **R-21. Blade y Tailwind:**
  - Tailwind no ve las clases armadas por partes (`bg-ui-{{ $x }}`): toda clase se escribe completa en el código, o no se compila;
  - un `@php(...)` en línea antes de un `@php` de bloque rompe la compilación;
  - `@elseisset` no existe;
  - Alpine no admite `const` dentro de `x-init`: se usa un método.
- **R-22. SortableJS** depende de `data-ordenable`, `data-padre`, `data-id` y `data-asa` en la estructura documental. No se tocan.
- **R-23. `[hidden]` y `x-cloak`.** Cualquier `display` propio pisa el atributo `hidden`: hay que conservar `[x-cloak]{display:none !important}` y revisar los filtros que ocultan con `hidden`.
- **R-24. Clases nuevas de Tailwind** exigen `npm run build`. Si una clase «no hace nada», lo primero es recompilar.
- **R-34. Medidas del shell en un solo lugar** (fase 6.4). El ancho del menú lateral, el del plegado y el alto de la barra superior salen **solo** de `tailwind.config.js` (`spacing.ui-sidebar`, `ui-sidebar-plegado`, `ui-topbar`). Todo lo que dependa de ellos usa esos tokens (`pt-ui-topbar`, `lg:left-ui-sidebar`, `top-ui-topbar`) o `theme(spacing.ui-topbar)` dentro de un `calc()`. Nunca 52, 260 o 68 escritos a mano.
- **R-35. Con clases de posición, cuidado con el orden de Tailwind.** `relative` sale después de `fixed` y le gana aunque la otra se agregue con Alpine. Si un elemento cambia de posición según el estado, la clase fija no puede ser `relative` (caso del buscador en celular, 6.4).
- **R-36. `display-lg` solo donde lo pide la referencia** (decisión de Alberto, 6.5.1). Hoy: el saludo del Panel. Los títulos de módulo usan `headline-lg`.
- **R-37. Patrones de módulo antes que clases sueltas** (6.5.1). Tarjetas, insignias de estado, etiquetas, barras de progreso, control segmentado, enlaces de marca y estados vacíos usan las clases `ui-tarjeta`, `ui-insignia-*`, `ui-etiqueta`, `ui-progreso`, `ui-segmentado`, `ui-enlace` y `ui-vacio` (`DESIGN_SYSTEM.md` §14.4), no combinaciones de utilidades que repitan lo mismo.
- **R-38. En un mismo archivo Blade, `@php` siempre como bloque** (6.5.2). Si un archivo tiene `@php(...)` en línea y también un bloque `@php … @endphp`, Blade compila mal y la vista da error 500. Pasó en `paquete/constructor`.
- **R-39. Diálogos destructivos en rojo** (6.5.2). Las confirmaciones de borrado de WireUI llevan `'icon' => 'error'` y `'color' => 'negative'` en `accept`: es solo presentación y no cambia el método que se ejecuta.
- **R-40. Las reglas de un patrón sobre sus hijos ganan a las utilidades** (6.5.3). `.ui-progreso > span` pesa (0,1,1) y una utilidad como `rounded-none` en el hijo (0,1,0) no la vence aunque salga después. Para ajustar a los hijos se usa la variante arbitraria en el contenedor (`[&>span]:rounded-none`), que pesa lo mismo y sale después.
- **R-42. Clases que pone el JavaScript, fuera de `@layer`** (6.5.4). Tailwind purga las clases de `@layer components` que no aparecen escritas en las vistas. La clase `arrastrando` la añade SortableJS al arrastrar, así que su regla va fuera de las capas (al final de `app.css`).
- **R-44. Una corrección funcional dentro del rediseño solo con autorización expresa** (6.5.4.9). Se aplica la corrección mínima en el contexto autorizado, se reproduce el fallo antes y después con datos de prueba, se deja el comentario en el código con la fecha de la autorización y se registra como excepción en `PROGRESO.md` y en el riesgo correspondiente. Lo que aparezca de más (T-18) se documenta y se pide aparte. Aplicada dos veces: T-16 (6.5.4.9) y T-18 (6.5.5.9).
- **R-45. La guía de Cómo escribir no se reestiliza desde el portal** (6.5.6). En la página completa y en el panel, solo el marco usa tokens; el contenido sale del motor dentro de `.documento` con la hoja del entregable y se ve como quedará. Las clases que ya llevaba el contenedor (`scroll-mt`, `[&_pre]:whitespace-pre-wrap`) se conservan; no se añaden más (T-27).
- **R-43. Nada nuevo en la estructura lleva `data-id`, `data-ordenable`, `data-padre` ni `data-asa`** (6.5.4). El `onEnd` de SortableJS recoge **todos** los `data-id` que hay dentro de la lista (T-16). Un `data-id` de más cambia lo que se envía al servidor.
- **R-41. Un `<details>` con `.ui-aviso` lleva `block`** (6.5.3). `.ui-aviso` es `display:flex` (icono + texto); en un desplegable, el `summary` y la lista van uno debajo del otro, así que se añade `block`, que sí gana porque es la misma propiedad en una utilidad posterior de igual peso.
- **R-25. El script del layout** que aplica `dark` y `menu-plegado` antes de pintar se conserva tal cual, con sus claves de `localStorage` (`portal-tema`, `portal-menu`).

## E. Modo oscuro

- **R-26.** Toda pieza migrada se verifica en claro **y** en oscuro, aunque Stitch solo traiga el claro.
- **R-27.** `oscuro-puente.css` **no se edita** durante la migración: cubre las vistas que faltan. Se retira en la fase 7, cuando ninguna vista dependa de él. Una vista migrada no debe necesitarlo.
  - Ojo con su regla de campos: pinta todo `input`/`select`/`textarea` en oscuro y pesa **(0,2,1)**. Los controles migrados la ganan con `:is(:root, .dark) :is(input, select, textarea).ui-control`, que pesa lo mismo y sale después (riesgo T-09, resuelto en la 6.3). Cualquier regla nueva que tenga que ganarle al puente usa el mismo prefijo `:is(:root, .dark)`.

## F. Verificación

Es obligatoria en cada entrega.

- **R-28. Pruebas.** `php artisan test` en verde antes y después de cada cambio. La línea base de la 6.1 es **407 pasan y 10 se omiten**; las omitidas prueban funciones de Jetstream desactivadas.
  - Se ejecutan en una copia aislada con SQLite.
  - En la máquina de Alberto, `phpunit.xml` fuerza `sqlite :memory:`, así que tampoco tocan la base MySQL `crea_contenido` mientras no exista una caché de configuración (`bootstrap/cache/config.php`). Si alguna vez se corre `php artisan config:cache`, hay que limpiarla antes de probar.
  - Si una prueba falla por un texto o una clase que cambió, **primero se entiende qué la esperaba**; no se ajusta a ciegas.
- **R-29. Capturas** de cada pantalla migrada:
  - en claro y en oscuro;
  - a 1440 px y a 390 px;
  - más los estados relevantes: modal abierto, filtros, vacío, error.
  - Se comparan contra el HTML de Stitch y contra el PNG del estado actual. **El PNG es la lista de funciones que no deben perderse.**
- **R-30. Accesibilidad mínima:**
  - foco visible;
  - contraste AA en el texto;
  - el estado nunca se comunica solo con color.
- **R-31. Registro.** Cada sesión termina actualizando `PROGRESO.md`: qué se hizo, qué archivos cambiaron, qué pruebas se corrieron y qué queda pendiente.

## G. Entrega de archivos a la máquina de Alberto

- **R-32.** Antes de sobrescribir un archivo del proyecto, se compara su fecha de modificación con la última entrega, para no pisar cambios de Alberto.
  - La copia se hace con `cat` sobre el archivo, porque el entorno no puede borrar ni renombrar.
  - Después se verifica el md5.
  - El `.tgz` temporal de `storage/framework/testing/` se vacía al terminar.
- **R-33.** Al cerrar cada fase, Alberto recibe:
  - los comandos de prueba;
  - los pasos para revisarla en el navegador;
  - la confirmación de que `git status` solo muestra los archivos esperados.
