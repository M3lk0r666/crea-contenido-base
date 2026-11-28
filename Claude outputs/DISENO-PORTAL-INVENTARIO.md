# Diseño del portal de administración: qué hay y qué se puede cambiar

*Revisión del 27/11/2026, hecha sobre el código actual del proyecto «Creador de Contenidos».*

Casi todo el diseño del portal se puede cambiar, tablas incluidas. Lo que hoy cuesta cambiar no se
debe a Tailwind ni a ningún componente: los colores están escritos directamente en cada vista y no
hay un diseño central.

## Por qué algunas cosas «no se dejan cambiar»

El portal no tiene un lugar donde se defina «el color de la marca» o «el color de las tarjetas».
Cada vista trae sus colores escritos con clases de Tailwind. Conteo en las 117 vistas Blade:

| Qué | Veces que aparece |
|---|---|
| `slate-…` (grises: fondos, bordes, textos) | 2,139 |
| `indigo-…` (el color de marca actual) | 757 |
| `dark:…` (cada ajuste del modo oscuro, escrito aparte) | 1,446 |
| `gray-…` (vistas de antes del rediseño) | 173 |
| Colores hex (`#…`) sueltos | 59 |

Cambiar el índigo por otro color supone tocar unas 750 clases repartidas en decenas de archivos, y
cada una tiene además su versión `dark:`. Por eso un cambio global se siente imposible: no hay una
sola perilla que mover.

## Qué hay, capa por capa

| Capa | Qué abarca | ¿Se puede cambiar? |
|---|---|---|
| **Configuración de Tailwind** (`tailwind.config.js`) | Solo la fuente (Inter) y los colores de WireUI, que vienen de su preset: `primary` = índigo, `secondary` = slate, `positive` = esmeralda, `negative` = rojo | **Fácil.** Desde ahí cambian de golpe los botones, las notificaciones, los diálogos y los interruptores de WireUI. |
| **Componentes propios** (`x-studio.modal`, `x-studio.seccion`, `x-studio.campo`) | Todos los modales y formularios rediseñados | **Fácil.** Está en un solo lugar y el cambio alcanza a todas las pantallas. |
| **Vistas rediseñadas** (panel, estructura, editor, construcciones, temas, roles, configuración…) | Encabezados, tarjetas, menús, píldoras | **Laborioso.** Los colores van escritos en cada vista. |
| **Tablas** (rappasoft), lo centralizado | Encabezado, filas, buscador, «por página» y píldoras: salen del trait `App\Livewire\Concerns\EstiloDeTabla` | **Fácil**, porque está en un solo lugar. |
| **Tablas** (rappasoft), lo interno del paquete | Menú de filtros, selector de columnas, paginación, acciones masivas | **Parcial.** Traen sus propias clases dentro del paquete. Para cambiarlas hay que copiar sus vistas al proyecto, y esas copias pueden desfasarse al actualizar el paquete. |
| **WireUI por dentro** | Cómo se arma por dentro un select, un selector de fecha o un modal-card | **No conviene.** Se cambian sus colores, no su estructura. |
| **Pantallas de Jetstream** (login, registro, recuperar contraseña, perfil, 2FA, tokens) | Siguen con el diseño viejo en gris y los componentes de Jetstream | **Sí, totalmente.** Ya están copiadas en `resources/views`, solo no se han rediseñado. |
| **`resources/css/oscuro-puente.css`** | Parche que traduce a oscuro las vistas que no se han rediseñado | Es temporal. Desaparece cuando todo use un diseño central. |
| **Íconos y fuente** | Remix Icon (local, `public/assets`) e Inter (local, `@fontsource`) | **Sí.** Se puede cambiar a otro juego de íconos o a otra fuente, siempre que sea local (nada por CDN). |
| **Documento entregado** | Sus 7 estilos (`resources/deliverable/estilos/`) | Va aparte y no le afecta nada de esto. |

## Qué es viable en una apariencia nueva

- **Sí:** colores, tipografía, esquinas, sombras, densidad (espacios y alturas), el diseño del menú
  lateral y del encabezado, las tarjetas, los botones, los formularios, los modales, el aspecto de
  las tablas, la pantalla de login con la marca, y el modo claro y oscuro.
- **Con costo:** la estructura interna de los controles de WireUI y las partes internas del paquete
  de tablas.
- **No se toca:** el comportamiento (Livewire, los filtros, el ordenar y arrastrar), solo su
  apariencia.

## Recomendación antes de diseñar

Primero hacer una fase que no cambia nada visible: **crear un diseño central** con nombres de
función en vez de colores fijos.

1. **Definir la paleta una sola vez** como variables CSS, con nombres de función: `marca`,
   `superficie`, `tinta`, `borde`, `exito`, `aviso`, `peligro`, y sus tonos suaves.
2. **Exponerla en `tailwind.config.js`** (por ejemplo `bg-superficie`, `text-tinta`,
   `border-borde`, `bg-marca`), y apuntar ahí también los colores del preset de WireUI.
3. **Reemplazar en las vistas** las `indigo-…`, `slate-…` y `gray-…` por esos nombres.
4. **Llevar al trait `EstiloDeTabla`** y a los componentes `x-studio` los mismos nombres.
5. **Hacer que el modo oscuro solo redefina las variables**, sin clases `dark:` en cada elemento.

**Qué se gana:**

- Cambiar la apariencia se vuelve editar un solo archivo.
- El modo oscuro sale de las mismas variables: sobran la mayoría de las 1,446 clases `dark:` y
  `oscuro-puente.css`.
- Se pueden tener varias apariencias del portal para elegir.

**Riesgo:** bajo. Es un reemplazo mecánico, revisado con las pruebas y con capturas antes y
después de cada pantalla.

**Sin esta fase:** cada apariencia nueva obliga a rediseñar vista por vista otra vez.

## Siguiente paso propuesto

1. Fase del diseño central, sin cambios visibles.
2. Recibir el diseño nuevo (Stitch o similar) y aplicarlo casi todo desde ese único lugar.
3. Rediseñar después las pantallas de Jetstream (login, perfil) y, si hace falta, las partes
   internas de las tablas.
