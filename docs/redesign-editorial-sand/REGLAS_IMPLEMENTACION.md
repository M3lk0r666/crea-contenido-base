# Reglas de implementación del rediseño Editorial Sand

> Restricciones técnicas y funcionales que valen **durante todo** el rediseño, en cualquier sesión.
>
> **Desde el cierre del rediseño (17/12/2026) son reglas permanentes:** siguen vigentes en las fases funcionales
> posteriores (8.0 y siguientes). La R-81 protege el diseño aprobado.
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
- **R-36. `display-lg` solo donde lo pide la referencia** (decisión de Alberto, 6.5.1). Hoy: el saludo del Panel. **Excepción documentada:** el H1 de Welcome (R-75, 6.7.4). Las pantallas de acceso **no** son excepción: su H1 va en Inter; solo la marca y la frase usan Playfair (R-76, 6.7.5). Los títulos de módulo usan `headline-lg`.
- **R-37. Patrones de módulo antes que clases sueltas** (6.5.1). Tarjetas, insignias de estado, etiquetas, barras de progreso, control segmentado, enlaces de marca y estados vacíos usan las clases `ui-tarjeta`, `ui-insignia-*`, `ui-etiqueta`, `ui-progreso`, `ui-segmentado`, `ui-enlace` y `ui-vacio` (`DESIGN_SYSTEM.md` §14.4), no combinaciones de utilidades que repitan lo mismo.
- **R-38. En un mismo archivo Blade, `@php` siempre como bloque** (6.5.2). Si un archivo tiene `@php(...)` en línea y también un bloque `@php … @endphp`, Blade compila mal y la vista da error 500. Pasó en `paquete/constructor`.
- **R-39. Diálogos destructivos en rojo** (6.5.2). Las confirmaciones de borrado de WireUI llevan `'icon' => 'error'` y `'color' => 'negative'` en `accept`: es solo presentación y no cambia el método que se ejecuta.
- **R-40. Las reglas de un patrón sobre sus hijos ganan a las utilidades** (6.5.3). `.ui-progreso > span` pesa (0,1,1) y una utilidad como `rounded-none` en el hijo (0,1,0) no la vence aunque salga después. Para ajustar a los hijos se usa la variante arbitraria en el contenedor (`[&>span]:rounded-none`), que pesa lo mismo y sale después.
- **R-42. Clases que pone el JavaScript, fuera de `@layer`** (6.5.4). Tailwind purga las clases de `@layer components` que no aparecen escritas en las vistas. La clase `arrastrando` la añade SortableJS al arrastrar, así que su regla va fuera de las capas (al final de `app.css`).
- **R-44. Una corrección funcional dentro del rediseño solo con autorización expresa** (6.5.4.9). Se aplica la corrección mínima en el contexto autorizado, se reproduce el fallo antes y después con datos de prueba, se deja el comentario en el código con la fecha de la autorización y se registra como excepción en `PROGRESO.md` y en el riesgo correspondiente. Lo que aparezca de más (T-18) se documenta y se pide aparte. Aplicada tres veces: T-16 (6.5.4.9), T-18 (6.5.5.9) y T-28 (6.6.3).
- **R-45. La guía de Cómo escribir no se reestiliza desde el portal** (6.5.6). En la página completa y en el panel, solo el marco usa tokens; el contenido sale del motor dentro de `.documento` con la hoja del entregable y se ve como quedará. Las clases que ya llevaba el contenedor (`scroll-mt`, `[&_pre]:whitespace-pre-wrap`) se conservan; no se añaden más (T-27).
- **R-46. El editor se migra por zonas** (6.6.1). Cada entrega de la 6.6 toca solo su zona de `page-editor.blade.php`; las demás conservan sus clases aunque convivan con tokens nuevos (T-11 parcial, anotado en cada entrega). Los contratos del inventario (`x-ref="texto"`, `wire:model.live.debounce.400ms`, eventos, `salir()`, funciones de inserción) no cambian.
- **R-47. Los scripts de validación se ajustan sin bajar la exigencia** (6.6.2). Si una comprobación falla por los datos de prueba y no por el aplicativo, se cambia el script por otro equivalente o más estricto (valores esperados calculados desde la base, identificadores únicos en vez de textos repetidos) y se anota la diferencia en `PROGRESO.md`. Nunca se borra una comprobación para que pase.
- **R-48. El marco de la vista previa es del portal; la hoja, del documento** (6.6.4). Borde, radio exterior, sombra y ancho de presentación (computadora o celular) van en un contenedor del Editor; `article.documento` conserva solo lo que compone el documento: los colores del estilo (`style`), el papel (`bg-white`), el relleno (`!p-6` / `sm:!p-8`, que además deja inactiva la regla de relleno de `oscuro-puente.css`) y un radio interior de 11 px para no asomar por las esquinas. El marco no lleva `overflow-hidden` (lo que se sale de la hoja se sigue viendo) y su contenedor desplazable no lleva `.barra-discreta` (cambiaría el ancho de la hoja en Windows).
- **R-49. La vista previa del editor es del contenido, no del estilo** (6.6.4.1, decisión de Alberto). Comprueba la maquetación mientras se escribe con la hoja base y los colores del estilo; no se le cargan las hojas completas de los estilos ni se mete en un `iframe` sin una nueva autorización. La apariencia real se revisa con «Ver documento». Su título es «Vista previa del contenido»: no prometer que «así lo verá el cliente». Aprobada el 03/12/2026: se comprueba en cada entrega del editor (6.6.6 en adelante) que la vista previa siga con la arquitectura de la 6.6.4.
- **R-50. Las acciones de una tarjeta se ven sin pasar el ratón** (6.6.5, autorizado por Alberto). En listas de tarjetas (capturas y las que vengan), las acciones son visibles siempre, discretas, alcanzables con Tab, con foco visible y con un nombre accesible que diga sobre qué actúan («Eliminar nombre.png»); van fuera de la miniatura para no tapar su contenido y funcionan con un toque en pantallas táctiles. No se usan `opacity-0` + `group-hover` para esconderlas.
- **R-51. La barra de la vista previa informa, no promete ni configura** (6.6.6, autorizado por Alberto). Muestra «Maquetación orientativa», el nombre legible del estilo del proyecto (o del predeterminado, desde `CatalogoDeEstilos`, nunca escrito a mano) y un botón de información que abre la explicación con clic, teclado o toque. El estilo no es un selector. Lo que se ve depende del ancho de la **barra** (container queries: estilo desde 660 px, «Maquetación orientativa» desde 830, «Con variables aplicadas» desde 990; por debajo de 470 «Capturas» queda solo con su icono), nunca crea una segunda fila, no cambia el alto (51 px) ni el área de escritura. Se comprueba junto con R-48 y R-49 en cada entrega del editor.
- **R-52. Borrar una nota de revisión pide confirmación** (6.6.6, excepción funcional autorizada). `confirmarEliminar()` abre el diálogo de WireUI (R-39) y la confirmación llama al mismo `eliminar()`, que sigue comprobando el permiso en el servidor (autor o administrador). La confirmación también se niega en el servidor a quien no puede borrar.
- **R-53. Ningún archivo subido llega a una carpeta pública sin validar su contenido** (6.6.6.1, T-34). El temporal de Livewire va al disco privado (`config/livewire.php`); cada componente que recibe archivos aplica `App\Rules\ContenidoReal` además de sus reglas de extensión y tamaño (no basta la extensión ni el MIME que manda el navegador); los nombres en disco los pone la aplicación (UUID o aleatorio), nunca el usuario; `storage/app/public/.htaccess` (lista de permitidos, `SetHandler none`, `nosniff`) se conserva y se versiona (`!.htaccess` en su `.gitignore`). Un componente nuevo con subidas se agrega a la unión de extensiones del filtro temporal y a `SeguridadDeSubidasTest`.
- **R-54. El nombre de un temporal nunca es un dato del documento** (6.6.6.1, T-41). Cuando un proceso necesita el nombre del archivo subido (por ejemplo, como título de respaldo al importar desde Word), usa `getClientOriginalName()` sin extensión, normalizado (sin caracteres de control ni separadores de ruta, espacios simples, 120 caracteres como máximo) y solo como texto; los identificadores se derivan con los mecanismos existentes (`Str::slug`, `Project::slugUnico`, `Section::slugUnico`) y la ruta física la decide la aplicación. Importar desde el portal crea siempre un proyecto nuevo.
- **R-55. La navegación del portal se define una sola vez** (6.6.7). `layouts/includes/admin/sidebar.blade.php` tiene un único arreglo `$grupos` (Panel como acceso directo y las categorías con sus opciones); el permiso de cada opción se decide una vez y una categoría sin opciones visibles no se dibuja. De ahí salen la forma abierta (260 px, también la del celular) y la plegada (68 px). Una opción nueva se agrega solo ahí, con su ruta activa (incluidas las vistas secundarias, p. ej. `admin.pages.*` marca Proyectos). La opción activa lleva `aria-current="page"`, fondo `primary-soft`, peso 600 y una línea de 3 px en `primary` a la izquierda: el estado nunca depende solo del color (R-30). En la forma plegada, la categoría que contiene la activa lleva el mismo tratamiento y lo dice en su nombre accesible («… (contiene la página actual)»). Sin `title` nativos en el menú: plegado, las categorías abren su menú flotante y las acciones directas (Panel, perfil, cerrar sesión) muestran una etiqueta propia.
- **R-56. Reemplazar contenido pide confirmación y dice qué se pierde** (6.6.7, T-37, excepción funcional autorizada). Restaurar una versión abre el diálogo de WireUI antes de llamar al mecanismo de siempre: explica que el contenido actual se reemplaza y qué pasa con él (lo guardado queda en el historial como una versión más, dentro del máximo de 30). Si el editor tiene cambios sin guardar, se advierte explícitamente que se perderán y el botón es destructivo (R-39). No se afirma que algo es reversible si el mecanismo no lo garantiza. Cancelar no toca el editor. Esto no es protección global de la navegación (T-29 sigue pendiente para la 6.6.8).
- **R-57. Las confirmaciones de navegación interna son propias; las del navegador, nativas** (6.6.8.1). Cuando el portal controla la salida (un enlace o un botón del aplicativo), la pregunta es el diálogo de WireUI con el estilo de Editorial Sand, abierto desde el navegador con `window.$wireui.confirmDialog`: icono de aviso, título «Cambios sin guardar», «Seguir editando» y la acción destructiva en rojo (R-39). Nunca `window.confirm()` (solo queda como respaldo si WireUI no cargara). Cancelar, Esc o la X no tocan el editor (texto, cambios, cursor, selección, desplazamiento ni vista previa) y el foco vuelve a donde estaba; mientras el diálogo está abierto, Esc solo lo cierra a él. Confirmar navega una sola vez al destino pedido. Abrir en otra pestaña no pregunta. Las salidas propias del navegador (Atrás, Adelante, recarga, cierre, otra dirección) solo pueden avisar con `beforeunload` y su advertencia **nativa**: no se intenta reemplazarla con un modal. Desde la 6.6.8.2 la protección cubre todas las salidas del editor (T-29, R-59).
- **R-58. Tooltip de Editorial Sand con `data-tip`, nunca `title`** (6.6.8.1). En las vistas migradas, la ayuda al pasar el ratón es `data-tip="Texto"` (con `x-bind:data-tip` si cambia, `data-tip-lado` para el lado, `data-tip-plegado` para lo que solo se ve con el menú plegado y `data-tip-siempre` para conmutadores con `aria-expanded` que no abren un menú); `resources/js/tooltip.js` la dibuja (DESIGN_SYSTEM §8.10). El tooltip no lleva información imprescindible: el nombre accesible sigue en el texto visible, el `sr-only` o el `aria-label`. No se pone tooltip a lo que ya se lee entero ni a las categorías del menú plegado (tienen su menú flotante). Los `title` se migran revisando su propósito, nunca en bloque (T-45). El contenido documental generado (`.documento`, entregables) no se toca.
- **R-59. Un solo guardián de salida por pantalla con trabajo sin guardar** (6.6.8.2, T-29). En el editor, `editorMarkdown` registra **una** escucha de clics y **una** de envíos en fase de captura para todo el documento; ningún enlace, menú o botón lleva su propio aviso (se retiró `salir()`). La fuente de verdad es el mismo estado que pinta «Guardado» / «Sin guardar», con detección **inmediata**: el valor local del textarea cuenta antes de que Livewire termine su espera de 400 ms. Cuenta como salida: un clic izquierdo sin modificadores en un enlace `http(s)` del mismo `target` (que no sea `download` ni un ancla de la misma página), un elemento marcado con `data-salida` (acciones de Livewire que redirigen, como las notificaciones) y un formulario nativo con `action` que no sea de Livewire (cerrar sesión). Todo lo demás (tema, plegar el menú, cajones, modales, ancho de la vista previa, otra pestaña) no pregunta. Confirmar repite la acción original una vez; `beforeunload` se registra solo mientras hay cambios, con la advertencia nativa, se retira al guardar y no vuelve a preguntar tras confirmar el diálogo propio (se rearma si la salida no ocurre). Sin manipular el historial del navegador. Un botón nuevo que redirija desde Livewire lleva `data-salida`; una pantalla nueva con trabajo sin guardar reutiliza este patrón, no lo duplica.
- **R-60. Cómo escribir usa Editorial Sand con un ámbito propio** (6.6.8.3, excepción específica para esa herramienta interna, autorizada por Alberto). La guía se sigue dibujando con el motor del documento (MarkdownRenderer, `.documento`), pero su contenedor lleva además `.guia-escritura`, y solo esa clase recibe los tokens del portal: da valor a las variables del tema que `.documento` ya lee (`--primario`, `--linea`, `--papel`…) y ajusta código, tablas, notas y el fondo en oscuro (`app.css`, fuera de `@layer`). No se toca `.documento` en general, los siete estilos, los entregables, MarkdownRenderer ni `oscuro-puente.css`. Las notas conservan su significado con las rampas de estado (las mismas insignias del cajón). La vista previa del editor y los entregables siguen con el estilo del proyecto (R-08). Si otra herramienta interna necesita lo mismo, se le da su propia clase de ámbito.
- **R-61. Guardar guarda lo que hay en el área en ese momento** (6.6.8.3, T-46). El botón Guardar y Ctrl / Cmd + S llaman a `guardar()` del navegador, que toma el valor del textarea y lo envía como `body_md` en la misma petición que la llamada al servidor. Nunca `wire:click="guardar"` ni `$wire.guardar()` directos en el editor. «Guardado» sale solo de lo que el servidor confirmó (`$wire.guardado`); lo tecleado después queda «Sin guardar». No hay guardado automático y la espera de 400 ms de la vista previa no cambia.
- **R-62. Copiar confirma solo lo que de verdad se copió** (6.6.8.3). En las vistas migradas se copia con `window.copiarTexto(texto)` (`resources/js/portapapeles.js`): primero `navigator.clipboard.writeText()` (HTTPS, `localhost`), y si no existe o el navegador la rechaza, la copia con selección que hace Ctrl + C, dentro del mismo clic. Devuelve si funcionó: «Copiado» (texto, icono y aviso para lectores de pantalla) solo con `true`; con `false`, un mensaje para copiarlo a mano. No se piden permisos ni se desactivan protecciones del navegador, y el mismo código sirve en HTTP de desarrollo y en HTTPS de producción. Copiar nunca escribe en el editor.
- **R-63. Las personas se identifican con su foto o sus iniciales, sin servicios externos** (6.7.1, R-02). `ui-identidad ui-identidad-persona` (círculo, para no confundirse con el logotipo de un cliente): la foto se pinta **solo si existe** `profile_photo_path`, tal cual (sin filtros ni relleno, `object-fit: cover`); si no, las iniciales con los tokens. No se usa `profile_photo_url` sin foto, porque Jetstream la manda a `ui-avatars.com` (T-52). El círculo es decorativo (`aria-hidden`): el nombre va en texto al lado.
- **R-64. Los roles se muestran con su nombre y sin colores de estado** (6.7.1, T-50). Administrador con `ui-insignia-marca`; Creador y los roles personalizados con `ui-insignia` neutra y su icono; «Sin rol» con borde discontinuo y texto. Nunca `ui-insignia-exito`, `-aviso`, `-error` ni `-info` para un rol: un rol no es un estado. Un rol creado en Roles y permisos sale con su nombre (`revisor-de-contenido` → «Revisor de contenido»), nunca como otro rol conocido. Solo cambia el texto mostrado; el valor guardado es el nombre del rol.
- **R-65. Super Admin: una sola cuenta protegida, creada solo desde consola** (6.7.1.1). Es la cuenta con los roles `admin` y `super-admin`; la columna `users.cuenta_protegida` (única, verdadero o nulo) impide dos en la base. Hereda todo lo de administrador por los caminos de siempre; no se añade otra vía de autorización. **En el servidor:** `Gate::before` no da paso libre al editar o eliminar una cuenta protegida y decide `UserPolicy` (eliminar: nadie; editar: solo ella misma, y desde Usuarios solo nombre y correo); el rol `super-admin` no se asigna desde el formulario (`Rule::notIn`), no se crea ni se muestra en Roles y permisos (`ROLES_SEMBRADOS`, `ROLES_OCULTOS`). Nunca se protege por correo, nombre o id fijos, y nunca solo ocultando botones.
- **R-66. Nadie deja el sistema sin administradores** (6.7.1.1, T-51). Toda operación que quite el rol `admin` o elimine una cuenta administradora va en una transacción que llama primero a `CuentaProtegida::serializar()` (escribe la fila del rol admin: bloqueo de fila en MySQL, de escritura en SQLite) y después a `quedariaSinAdministradores()`. Una operación nueva que cambie quién administra sigue el mismo patrón.
- **R-67. Contraseña provisional: se cambia antes de hacer cualquier otra cosa** (6.7.1.1). Son provisionales las generadas por consola (vencen a las 72 h) y las que un administrador teclea para otra persona (alta sin invitación o cambio desde Usuarios; sin vencimiento). La invitación por correo, la recuperación por correo y el cambio desde Perfil retiran el indicador; ninguna cuenta existente se marca sola. `CambioDeContrasenaObligatorio` (grupo `web`) solo deja «Establece tu contraseña» y cerrar sesión: las páginas redirigen y Livewire, formularios y JSON reciben 403. El cambio pide la actual, aplica `PasswordValidationRules`, rechaza repetir la provisional, cierra sesiones, «recordarme» y enlaces pendientes, y pide entrar de nuevo.
- **R-68. Los seeders no crean cuentas en producción y no pisan lo existente** (6.7.1.1). `DatabaseSeeder` siembra roles, ajustes y plantillas siempre; usuarios, clientes y proyectos de prueba solo con `APP_ENV` local o testing. `UsersSeeder` no cambia contraseña ni rol de una cuenta que ya existe. `RolesSeeder` solo agrega lo que falta y respeta permisos y roles personalizados.
- **R-69. Comandos de acceso: solo en consola, interactivos y sin dejar rastro de contraseñas** (6.7.1.1). `user:super-admin` y `user:password` no tienen ruta web, rechazan `--no-interaction`, nunca reciben una contraseña como argumento, la escrita se pide oculta dos veces, la generada se muestra una sola vez, y en la base solo queda el hash (cast `hashed`). No se registran en logs ni se escriben en archivos.
- **R-71. En Roles y permisos, la cuenta Super Admin es una tarjeta informativa, nunca un rol** (6.7.2). Se muestra aparte de las tarjetas de rol, en `surface-secondary` y sin estados de hover ni selección, con `ri-shield-star-line`, la insignia de marca «Cuenta protegida del sistema», un icono enfocable con `data-tip` y el nombre y correo de la cuenta (o «Todavía no hay una cuenta Super Admin»). Sin radio, sin casillas, sin botones y fuera de la matriz; su existencia se pasa desde `render()` solo para mostrarla. Las tarjetas de rol dicen «Del sistema» o «Personalizado» con `ui-etiqueta`; los contadores de la matriz llevan icono y texto («n de 4»), nunca solo color (R-30).
- **R-72. Configuración: los logotipos y el correo dicen lo que de verdad pasa** (6.7.3). Quitar un logotipo guardado pide confirmación con R-39 (`confirmarQuitarLogo` → `quitarLogo`) y avisa que actúa en el momento, sin esperar a «Guardar cambios»; descartar una imagen recién elegida (`$set('logoN', null)`) no pide confirmación. La vista previa del logotipo se puede ver sobre fondo claro u oscuro (fijos de la paleta) y nunca recorta, filtra ni recolorea la imagen (`object-contain`). Los formatos y límites que se muestran son los de `AlmacenDeLogos` (PNG, JPG, WebP, 2 MB, sin SVG). La contraseña SMTP nunca vuelve a la pantalla: se muestra «Contraseña configurada» y el botón de mostrar solo revela lo que se acaba de escribir. El estado del correo es el de lo **guardado** («Guardado: encendido», «encendido, incompleto», «apagado»), nunca «conectado»; la prueba de envío dice que usa lo guardado y su resultado se muestra en la pantalla («aceptó el mensaje», nunca «recibido»).
- **R-73. El correo saliente siempre va cifrado y verificado, y sus errores se dicen sin credenciales** (6.7.3.1). Todo mailer con transporte `smtp` pasa por `App\Services\Correo\SeguridadDelTransporte` (enganche de `mail.manager` y `ConfiguradorDeCorreo::aplicar()`): `require_tls` en el portal y con usuario, `MAIL_URL` resuelta y anulada, `verify_peer` nunca en `false`. No se ofrece sin cifrado en el portal; con usuario solo fuera de producción y con `MAIL_SMTP_PERMITIR_SIN_CIFRADO`. Ningún mensaje de excepción de transporte llega a la pantalla, al estado de Livewire, a un aviso ni al registro: se usa `DiagnosticoDeCorreo` (lista cerrada y código SMTP), nunca `report($error)` ni `getMessage()` con errores de correo. «Aceptado» nunca es «recibido». No se usa `verify_peer=false`, no se aceptan autofirmados ni se baja el nivel de OpenSSL; una CA privada se agrega al almacén de confianza.
- **R-74. Todo transporte SMTP se crea con `FabricaDeTransporteSmtp` y el candado de `TransporteSmtpCifrado`** (6.7.3.1a). No se crea `EsmtpTransport` ni se registra otro creador `smtp` en otro sitio, y no se retira `Mail::extend('smtp')` de `AppServiceProvider`. Con cifrado obligatorio no sale ningún comando con datos sin TLS real (`stream_get_meta_data()['crypto']`, nunca `isTLS()`). En failover/roundrobin, si un SMTP exige TLS, lo exigen todos. Después de actualizar Laravel o Symfony Mailer se repite la matriz SMTP local (`SeguridadSmtpLocalTest`) antes de desplegar.
- **R-75. Welcome: marca Doc’s Studio, H1 editorial y tema compartido** (6.7.4, autorizado por Alberto). **Excepción a R-36 solo en `bienvenida.blade.php`:** el H1 (uno solo) va en `font-ui-display` 500 por encima de `display-lg`: 34/40 px en celular, 44/50 desde `md`, 52/58 desde `lg` y 60/66 desde `xl`, con tope en 60 px también en 4K; el resto del texto, Inter con la escala `ui-*`. Ninguna otra pantalla puede citar esta excepción. La marca es «Doc’s Studio» con el apóstrofo en `text-ui-primary`, como en el menú lateral; la empresa emisora va debajo, nunca en lugar de la marca, y `APP_NAME` no se usa en Welcome. El tema se lee y se escribe con `localStorage` `portal-tema` (`claro` / `oscuro`) y un script en el `<head>` antes de `@vite`; sin preferencia, claro; no se crea otra clave. El logotipo del emisor va sobre una lámina fija `bg-secondary-50 border-secondary-200`, con `object-contain`, `w-auto`, altura y ancho máximos, **sin** `rounded`, `invert`, filtros ni recortes. La ruta `/` solo entrega `empresa` y `logo`, y un archivo de logotipo inexistente cuenta como «sin logotipo». Solo funciones que existen; nada de datos de clientes, ni registro, ni recursos externos; la ilustración es HTML/CSS con `aria-hidden` y sin elementos enfocables.
- **R-76. Pantallas de acceso: identidad Doc’s Studio, panel editorial y tema compartido** (6.7.5, autorizado por Alberto). Todas las pantallas de acceso (`login`, `forgot-password`, `reset-password`, `two-factor-challenge`, `confirm-password`, `establecer-contrasena`) usan `layouts/guest` y `components/authentication-card`; no se crea otra composición. La marca es «Doc’s Studio» en Playfair con el apóstrofo en `text-ui-primary`, en el panel, en la cabecera de celular, en el pie y en el `<title>` («Operación · Doc’s Studio»; desde la 6.7.7, «Operación | Doc’s Studio», R-79); `APP_NAME` no se usa en esas pantallas y no se cambia. La empresa emisora va en segundo plano, debajo («Portal de documentación de …»), con el mismo tratamiento de logotipo que Welcome (R-75). **Extensión de R-75 (Playfair 500) solo para la marca y la frase editorial de estas pantallas** (frase de 20–28 px; 17 px en la versión compacta de celular); los títulos de operación (H1), etiquetas, campos, botones, avisos y la firma o el autor de la frase van en Inter con la escala `ui-*`. Ninguna otra pantalla puede citar esta extensión. La frase sale **solo** de `resources/data/frases-autenticacion.json` mediante `App\Support\FrasesEditoriales`: se escapa siempre, se marca con `figure`/`blockquote`/`figcaption` (sin `role="alert"` ni `aria-live`), cambia solo cuando se dibuja la página (sin temporizadores, carrusel ni botón) y un catálogo vacío o dañado nunca impide el acceso. Las citas históricas llevan autor, obra, texto original, traducción y fuente; no se atribuyen frases sin fuente verificable. El tema se lee y se escribe con `portal-tema` mediante `partials/tema-inicial` (antes de `@vite`) y `components/selector-tema`; no se crea otra clave ni un tercer modo. Los campos usan `components/acceso/campo` (botón de mostrar contraseña con `type="button"`, `aria-pressed`, `aria-controls`); los nombres de campo y las rutas de Fortify no cambian (T-08). La pantalla de contraseña provisional no ofrece salidas (sin «Volver al inicio» ni enlaces al portal) ni carga Livewire. Ningún recurso externo.
- **R-43. Nada nuevo en la estructura lleva `data-id`, `data-ordenable`, `data-padre` ni `data-asa`** (6.5.4). El `onEnd` de SortableJS recoge **todos** los `data-id` que hay dentro de la lista (T-16). Un `data-id` de más cambia lo que se envía al servidor.
- **R-41. Un `<details>` con `.ui-aviso` lleva `block`** (6.5.3). `.ui-aviso` es `display:flex` (icono + texto); en un desplegable, el `summary` y la lista van uno debajo del otro, así que se añade `block`, que sí gana porque es la misma propiedad en una utilidad posterior de igual peso.
- **R-25. El script del layout** que aplica `dark` y `menu-plegado` antes de pintar se conserva tal cual, con sus claves de `localStorage` (`portal-tema`, `portal-menu`).

## E. Modo oscuro

- **R-26.** Toda pieza migrada se verifica en claro **y** en oscuro, aunque Stitch solo traiga el claro.
- **R-27.** `oscuro-puente.css` **no se edita** durante la migración: cubre las vistas que faltan. Se retira en la fase 7, cuando ninguna vista dependa de él. Una vista migrada no debe necesitarlo. **Cumplida en la 7.0 (16/12/2026):** retirado tras una sonda en 46 estados del portal en oscuro; sus tres reglas vigentes (`color-scheme` y el papel de `.documento`) viven en `app.css`. Ninguna vista nueva vuelve a traducir colores fijos: usa tokens `ui-*` (R-80).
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
- **R-31b. Documentación técnica al cerrar la fase (R-70).** Ninguna fase se da por terminada sin la revisión de R-70 y, si aplica, la actualización de `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md`. El informe final dice qué se revisó y qué cambió.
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

## H. Documentación técnica permanente

- **R-70. `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md` es un documento vivo y se revisa al cerrar cada fase** (instrucción permanente de Alberto, 07/12/2026). No pertenece a ninguna fase. Al terminar cada una se revisa si los cambios afectan a: instalación inicial; requisitos del servidor; dependencias y extensiones; variables de entorno; migraciones y seeders; comandos Artisan; Super Admin; recuperación de acceso y contraseñas; autenticación y seguridad; permisos de archivos; almacenamiento público y privado; Apache y HTTPS; workers, colas y tareas programadas; respaldos y restauración; actualizaciones; despliegue en producción; diagnóstico.
  - Si alguno cambia, el documento se actualiza **antes** de cerrar la fase y se anota en su historial.
  - Cada procedimiento lleva un estado: «Implementado y verificado», «Implementado, pendiente de verificar en producción», «Propuesto, pendiente de implementación» u «Obsoleto o sustituido».
  - Se mantiene la sección «Preparación para el despliegue en producción».
  - Sin contraseñas reales, secretos, tokens ni valores del `.env`.
  - **Al llegar el despliegue definitivo:** (1) leer íntegramente el documento; (2) revisarlo contra el código y la configuración; (3) identificar pendientes; (4) verificar el entorno; (5) preparar la instalación inicial; (6) preparar la actualización; (7) diseñar `deploy.sh`; (8) preparar las comprobaciones posteriores; (9) preparar mantenimiento y recuperación; (10) solicitar autorización antes de ejecutar.
  - `deploy.sh` se construirá a partir de este documento; mientras tanto solo se crea, consolida y mantiene el documento. Los comandos administrativos interactivos quedan fuera del despliegue desatendido.
  - Forma parte de los criterios de cierre de todas las fases posteriores (R-31b).
- **R-77. Validación multientorno, compatibilidad de motores y aislamiento de pruebas** (6.7.5.1, autorizada por Alberto). Toda área que toque base de datos, autenticación, caché, sesiones o colas se valida en la matriz de cuatro entornos: (1) SQLite 3.45.1 con PHP 8.3.6 y (2) MariaDB 10.11.14 con PHP 8.3.6 en el entorno aislado; (3) SQLite (versión a confirmar) y (4) MariaDB 10.4.32 con PHP 8.5.12 en el XAMPP de Alberto. Se informa por motor; un resultado del XAMPP solo se da por obtenido cuando Alberto lo entrega.
  - **Entorno aislado:** solo bases desechables `c3_*` o SQLite temporal, datos ficticios, sin correo real.
  - **Desarrollo (XAMPP):** flexible y experimental (Alberto puede restaurarlo), pero las pruebas automáticas usan la base independiente `crea_contenido_pruebas` con un usuario limitado; **nunca** `crea_contenido`. Claude no ejecuta comandos ni Artisan en su equipo, no modifica su `.env` ni crea o borra bases allí: entrega procedimientos (`pruebas-locales/`) y espera los resultados.
  - **Producción:** estricta; sin pruebas automáticas ni dependencias de desarrollo; sus requisitos no se rebajan por la excepción temporal de MariaDB 10.4.32 en desarrollo.
  - **Aislamiento:** `Tests\TestCase` pasa por `VerificadorDeAislamiento` antes de cualquier rasgo que toque la base; los destinos autorizados (SQLite `:memory:` o en carpeta temporal/`storage/framework/testing`, MariaDB local `c3_*` o `crea_contenido_pruebas`) no se amplían por variables de entorno. Detiene la ejecución si hay configuración cacheada, `APP_ENV` distinto de `testing`, `DB_URL`, host o base no autorizados; nunca muestra secretos. Toda configuración de pruebas con datos locales queda fuera de Git (`phpunit.mariadb.xml`, `.env.testing`); `phpunit.xml` no se sobrescribe.
  - Las diferencias de motor encontradas (intercalación, zona horaria, bloqueos de SQLite, pruebas de Jetstream) se documentan en INSTALACION 5.16 y se aplican a las áreas futuras.
- **R-78. Un solo avatar de persona, siempre local** (6.7.6, T-52). Toda foto o iniciales de una persona se pinta con `<x-avatar>` (`.ui-avatar`); no se usa `profile_photo_url` directamente en las vistas ni ningún servicio externo de avatares, y no se muestra el correo como avatar. Sin foto (o con el archivo inexistente), iniciales de `App\Support\Iniciales`; con el nombre vacío, un icono. Los logotipos de clientes y empresas siguen con `ui-identidad`.
- **R-79. Capas de identidad separadas: producto, empresa, portal, documento y cliente** (6.7.7). (1) **Producto:** la marca pública es «Doc’s Studio» (símbolo y nombre de `<x-marca>`, favicon, títulos «Sección | Doc’s Studio» de `App\Support\Identidad`); no sale de `APP_NAME`, que sigue siendo un dato técnico (correos, configuración) y no se cambia por razones de marca, como tampoco rutas, clases, carpetas, base de datos ni cookies. (2) **Empresa emisora:** su nombre y logotipo acompañan a la marca (debajo, en Welcome y acceso), nunca la sustituyen ni se usan como favicon. (3) **Portal:** Editorial Sand y `portal-tema` deciden la apariencia de la interfaz y no alcanzan a `.documento` ni a los entregables. (4) **Documento:** el estilo documental, sus logotipos, portadas y títulos son independientes del portal; la marca Doc’s Studio no se introduce en documentos que no la llevan. (5) **Cliente:** sus datos y recursos solo aparecen donde ya aparecían. Cambiar una capa no cambia las otras.
- **R-80. Cierre visual: tokens, capas, foco y logotipos** (7.0, autorizada por Alberto). (1) **Colores:** solo tokens `ui-*`; prohibidos en vistas activas los colores de la paleta de Tailwind, blanco/negro fijos y hexadecimales, salvo las excepciones de DESIGN_SYSTEM §15.13 (se comprueba con `sueltos.sh`). (2) **Capas:** un Esc cierra una sola capa (`resources/js/capas.js`); un modal nuevo usa `<x-studio.modal>` (foco dentro al abrir y de vuelta al cerrar) y un panel con velo y `aria-modal` atrapa el foco (`x-trap`) y lo devuelve. No se cambia el `z-index` de las capas existentes. (3) **Tooltips:** R-58 en todas las vistas activas (`CierreVisualTest` falla si vuelve un `title` como ayuda); un botón de solo icono lleva texto oculto o `aria-label`. (4) **Logotipos:** todo logotipo institucional o de cliente en el portal va en `.ui-identidad` o `.ui-lamina-logo` con `data-lamina-logo` y su `<img data-logo>`; nunca filtros, inversión, recortes ni cambios del archivo; la URL con `AlmacenDeLogos::urlSiExiste` (sin archivo, iniciales). (5) **Pantallas anchas:** punto `3xl` (2200 px) pantalla por pantalla, nunca un ancho máximo global (DESIGN_SYSTEM §15.11). (6) **Identidad de la cuenta en el marco:** solo con `<livewire:identidad-de-cuenta>`, que escucha `refresh-navigation-menu`.
- **R-81. Protección del diseño aprobado** (17/12/2026, decisión de Alberto al cerrar el rediseño).
  - (1) **Referencia:** Editorial Sand — Professional Content Studio (DESIGN_SYSTEM §15 y §16) es la referencia visual
    definitiva. Doc’s Studio es la identidad oficial.
  - (2) **Funciones nuevas:** usan los tokens existentes, reutilizan los componentes aprobados, respetan la identidad
    y sus capas (R-79), funcionan en claro y en oscuro, conservan el comportamiento responsivo, cumplen las reglas
    permanentes y no tocan la independencia de los documentos generados (R-08).
  - (3) **Sin rediseños generales.** Un cambio sustancial de la identidad o del Design System necesita la autorización
    expresa de Alberto, se pide antes de hacerlo y se documenta en DESIGN_SYSTEM.
  - (4) **Cierre visual ≠ validación funcional:** aprobar el aspecto no da por validada ninguna función. Los pendientes
    funcionales siguen su propio inventario (PLAN).
- **R-82. Pruebas y referencias reproducibles** (8.0.1, 17/12/2026, decisión de Alberto; aprobada por Alberto el
  18/12/2026). Complementa R-77 (entornos y
  aislamiento) y R-44 (correcciones con autorización).
  - (1) **Datos:** las pruebas usan datos ficticios que se crean desde el código (factories, sembradores, `DatosDeReferencia`,
    `tests/Navegador/preparar.php`). No dependen de bases antiguas, contenedores temporales, cuentas personales ni
    estados dejados por otra prueba.
  - (2) **Referencias versionadas:** toda referencia de comparación (como `referencia-documental-v1`) vive en el
    repositorio con su manifiesto y su identificador de versión.
  - (3) **Nunca se sobrescriben solas:** una prueba puede escribir una candidata en otro archivo; reemplazar la referencia
    esperada exige justificación, autorización de Alberto, una versión nueva y su registro en PROGRESO.
  - (4) **Fallos visibles:** cada fallo se registra y se clasifica (expectativa, selector, datos, arnés, cambio legítimo,
    defecto real, sin determinar o intermitente). Un hallazgo conocido se informa como «conocido» con su identificador.
  - (5) **Sin reducir cobertura** para obtener un resultado favorable: no se borran pruebas, no se convierten en omitidas
    y no se cambian expectativas para que coincidan con el comportamiento; lo que se deja de cubrir se documenta.
  - (6) **Entornos distinguidos:** cada resultado dice dónde se obtuvo (entorno aislado, XAMPP, producción) y con qué
    motor y caché; lo validado en uno no se da por validado en otro.
  - (7) **Aplicación en la 8.0.2:** las diferencias de la referencia en Windows (T-78) se clasificaron como de entorno y
    la referencia esperada no se regeneró; los resultados de XAMPP se registran aparte de los del entorno aislado.
  - (8) **Comparación multientorno (8.0.3, T-78):** fuera del entorno de referencia solo se tolera lo que el complemento
    versionado nombra (imágenes remuestreadas, con su límite y su región); el resto se compara exacto. Los complementos
    salen solo del entorno de referencia con un manifiesto idéntico al esperado y nunca de resultados candidatos.
  - Guía: `docs/pruebas/GUIA_DE_PRUEBAS.md`.

- **R-83 · Política de inicio de sesión (8.0.3, T-69/T-70).** Dos limitadores independientes que no se mezclan:
  (1) solicitudes: 5 por minuto por correo+IP en la ruta (`throttle:login`), cuentan también los accesos correctos y
  nunca se reinician al entrar; (2) fallos de autenticación (`ContadorDeFallosDeInicio`): 5 permitidos, el 6.º
  bloqueado, ventana de 60 s, y se reinicia **solo** al completar la autenticación (sin 2FA, al establecer la sesión;
  con 2FA, tras un código o un código de recuperación válidos; nunca con la contraseña sola, con 2FA pendiente, con un
  código erróneo ni al abandonar). El bloqueo responde 429 con `Retry-After` y la misma pantalla con y sin cuenta.
  Restablecer con un enlace que no sirve (cuenta inexistente, token inventado, caducado, usado o de otra cuenta)
  responde siempre `RestablecimientoFallido::MENSAJE` (H-8.0.3-03); solo el restablecimiento correcto se distingue.
  El correo se normaliza en servidor antes de buscar la cuenta (`RestablecerContrasena`, H-8.0.3-06).
  Toda clave de limitador se deriva con `ClavesDeLimitador` (HMAC-SHA256, un secreto por propósito derivado de
  `APP_KEY`); nunca correo ni IP en claro, ni secretos o claves derivadas en el registro. Un propósito nuevo se agrega a
  `ClavesDeLimitador::PROPOSITOS`; cambiar la normalización o la versión cambia todas las claves. T-70 protege los
  limitadores activos de ese catálogo; `two-factor` usa el id interno del desafío y `passkeys` está desactivado
  (H-8.0.3-02). **Atomicidad (H-8.0.3-05):** toda lectura-decisión-escritura de
  `login-solicitudes` y `login-fallos` pasa por `BloqueoDeLimitador` (bloqueo de caché de esa clave HMAC, sin bloqueo
  global, espera máxima 5 s, vida 15 s, liberado siempre); sin bloqueo no se continúa: 429 con `Retry-After: 1` y
  «Limitador ocupado…» en el registro (solo el propósito). Los demás limitadores con nombre no son atómicos
  (H-8.0.3-07, pospuesto a la 8.1) y no se presentan como exactos bajo concurrencia.
- **R-84 · Correo de usuario (8.0.3, T-62).** El correo de una **cuenta** se guarda con `CorreoDeUsuario::normalizar`
  (recorte y minúsculas; sin quitar puntos ni etiquetas `+`, sin transliterar) en el modelo y antes de validar en
  formularios, acciones y comandos. Los correos de contacto (clientes, remitentes) no se normalizan. Migrar datos de
  correos exige detectar conflictos antes de cambiar nada, no fusionar ni borrar cuentas y una reversión verificable;
  un `down()` vacío no se presenta como reversión. **Reversión de T-62 (decisión del 19/12/2026):** el único mecanismo
  es el respaldo completo previo, verificado antes de actualizar y restaurado en una ventana de mantenimiento; no se
  guardan correos originales en otro lugar. Una migración de datos irreversible lanza una excepción en `down()`
  (nunca un `down()` vacío): así Laravel no la da por revertida.
- **R-85 · Envíos de correo (8.0.3, P-04).** Todo envío captura solo los fallos del transporte
  (`DiagnosticoDeCorreo::esDeCorreo`); cualquier otra excepción sigue su curso (se informa o se relanza). Nunca se
  informa éxito si el envío falló, la operación de datos se resuelve igual (la cuenta queda creada; la recuperación
  responde neutro) y el registro lleva el diagnóstico saneado, sin usuario, contraseña ni base64 de ellos. El SMTP del
  portal tiene tiempo de espera propio (`ConfiguradorDeCorreo::TIEMPO_DE_ESPERA`, 10 s).
- **R-86 · Evidencias de cada ejecución (8.0.3, H-8.0.3-01).** Las suites y herramientas de validación se ejecutan con
  `tests/Herramientas/con_evidencias.py`, que guarda salida completa, código de salida, JUnit, pruebas fallidas con
  traza, entorno, fecha y hora en `storage/framework/testing/evidencias/` (ignorada por Git), sin valores de variables
  ni contraseñas. Una falla no capturada se informa como tal y por motor, sin suponer un origen común.
- **R-87 · Reloj controlado en las pruebas (8.0.3, cierre).** Toda prueba que verifique una ventana temporal, una
  expiración o un `Retry-After` fija el reloj (`travelTo` en `setUp` y `travelBack` en `tearDown`) y avanza con
  `travel()`, en lugar de depender del tiempo real que tarden las solicitudes. Así el resultado no cambia con la
  velocidad del equipo, la base o los bloqueos. Fijar el reloj nunca sirve para relajar una aserción.
