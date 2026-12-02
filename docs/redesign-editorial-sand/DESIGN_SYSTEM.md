# Editorial Sand: sistema de diseño del portal

> **Para qué sirve este documento:** es la fuente única de referencia visual del rediseño del portal de administración de Creador-Contenido. Todo cambio posterior se mide contra lo que dice aquí.
>
> **Alcance:** el portal de administración: shell, módulos, autenticación y perfil. **No** abarca el documento que se entrega al cliente: sus 7 estilos, `contenido.css`, la plantilla del PDF y el motor de construcción quedan fuera.
>
> **De dónde sale:** de `01-design-system/editorial_sand_design_system.md` y de los 87 HTML de Stitch de esta carpeta, contrastados entre sí y con el código actual. Fase 6.0, 27/11/2026.

**Estado:** las decisiones D-01 a D-12 están autorizadas (27/11/2026) y los fundamentos de la fase 6.2 ya existen en el código. La sección 14 dice cómo se escribe cada token en una vista.

Cada sección distingue tres tipos de contenido:

- **Valores del diseño aprobado:** se usan tal cual.
- **Observaciones:** lo que se midió en los HTML.
- **Propuestas:** marcadas con ⚠, requerían autorización. Las que quedaron resueltas llevan ✔ y el número de decisión.

---

## 1. Identidad

- **Carácter:** minimalismo editorial cálido. Superficies arena en el modo claro y carbón cálido en el oscuro, tipografía Inter nítida e iconos lineales Remix.
- **Profundidad:** la jerarquía se marca con escalones tonales y filetes de 1 px, no con sombras.
- **Prohibido:**
  - glassmorphism y `backdrop-blur`;
  - sombras pesadas y degradados decorativos;
  - emojis como iconos;
  - serifas en tablas, formularios o controles.
- **Tono del texto:** español profesional y conciso, con acciones que empiezan con verbo («Nuevo proyecto», «Guardar cambios»).
  - Mayúsculas de oración en títulos, botones y encabezados de tabla.
  - Versalitas solo en los rótulos de grupo del menú lateral (11 px).
- **Números:** cifras tabulares (`tabular-nums`) en métricas, conteos y fechas.

---

## 2. Paleta

**Observación:** los 87 HTML traen **exactamente los mismos 58 tokens** (29 por modo) y coinciden uno a uno con el documento del sistema de diseño. No hay discrepancias de color entre archivos.

### 2.1 Modo claro

| Token | Valor | Uso |
|---|---|---|
| `background` | `#F3F0EA` | Fondo de la aplicación |
| `on-background` | `#292824` | Texto sobre el fondo |
| `surface` | `#FFFEFC` | Tarjetas, menú lateral, barra superior, modales, tablas |
| `on-surface` | `#292824` | Texto principal |
| `on-surface-muted` | `#635D52` | Texto secundario, metadatos, encabezados de tabla |
| `surface-secondary` | `#EAE6DE` | Superficies hundidas, hover, controles segmentados, deshabilitado |
| `on-surface-secondary` | `#292824` | Texto sobre `surface-secondary` |
| `border` | `#DCD6CC` | Filetes de 1 px |
| `primary` | `#82734F` | Acción primaria, navegación activa, foco |
| `on-primary` | `#FFFFFF` | Texto sobre `primary` |
| `primary-hover` | `#6B5D3B` | Hover de la acción primaria |
| `primary-soft` | `#EDE8DC` | Fondo del elemento activo, insignias de marca |
| `on-primary-soft` | `#524525` | Texto sobre `primary-soft` |

### 2.2 Modo oscuro

| Token | Valor |
|---|---|
| `background` | `#171614` |
| `on-background` | `#F0EDE6` |
| `surface` | `#211F1C` |
| `on-surface` | `#F0EDE6` |
| `on-surface-muted` | `#B4AB9C` |
| `surface-secondary` | `#2B2823` |
| `on-surface-secondary` | `#F0EDE6` |
| `border` | `#3B3730` |
| `primary` | `#C7B58A` |
| `on-primary` | `#171614` |
| `primary-hover` | `#D7C59B` |
| `primary-soft` | `#332E24` |
| `on-primary-soft` | `#E5D7B3` |

### 2.3 Estados

Son independientes del color de marca.

| Estado | Claro: base / on / soft / on-soft | Oscuro: base / on / soft / on-soft | Uso |
|---|---|---|---|
| `success` | `#2E6F4E` / `#FFFFFF` / `#E4F1EA` / `#1E4D35` | `#6FC297` / `#10281B` / `#1D3327` / `#95D9B5` | Publicado, activo, entregado, sin pendientes |
| `warning` | `#9A5B13` / `#FFFFFF` / `#F7EBDD` / `#6E3F0B` | `#E0A458` / `#2B1904` / `#36291A` / `#ECC082` | En edición, en revisión, con avisos, en cola |
| `error` | `#BA1A1A` / `#FFFFFF` / `#F9E3E2` / `#7E1010` | `#F28B82` / `#3B0707` / `#3A1E1E` / `#F8B4AE` | Error, eliminar, archivo borrado |
| `info` | `#3A5F82` / `#FFFFFF` / `#E6EEF5` / `#264059` | `#86B0D9` / `#102130` / `#1E2B38` / `#ACCBE8` | Borrador, informativo, ayuda |

### 2.4 Correspondencia con los estados que ya existen

| Estado en el código | Token |
|---|---|
| Proyecto «En edición» | `warning-soft` |
| Proyecto «Listo para entregar» | `info-soft` |
| Proyecto «Entregado» | `success-soft` |
| Página «Publicada» | `success-soft` |
| Página «Borrador» | `info-soft` (en el editor, la píldora de borrador usa `warning`) |
| Sección «En preparación» | `warning-soft` |
| Cliente activo / inactivo | `success-soft` / `surface-secondary` |
| Construcción con avisos | `warning-soft` |
| Construcción fallida o archivo borrado | `error-soft` |
| Rol admin / creador | `primary-soft` / `surface-secondary` |

### 2.5 Colores que el portal no recolorea

Los colores propios de cada **estilo de documento** se muestran tal cual dentro de las miniaturas del selector de estilo, de la vista previa del editor y de la vista previa del documento. Editorial Sand **nunca** tiñe un documento entregable. El sistema de diseño lo exige y además lo protege la regla R-08 de `REGLAS_IMPLEMENTACION.md`.

**Observación:** los HTML 05-proyectos «Apariencia» y «Expediente» usan colores estándar de Tailwind (`slate`, `sky`, `amber`, `stone`, `neutral`, `cyan`…), 97 y 26 veces cada uno. Esos colores corresponden a esas miniaturas. Es correcto y no es una inconsistencia.

---

## 3. Tipografía

| Token | Familia | Tamaño / interlínea | Peso | Espaciado | Uso |
|---|---|---|---|---|---|
| `display-lg` | Playfair Display | 32 / 38 | 500 | −0.5 px | Saludo del panel, momentos de marca (welcome, login) |
| `display-lg-mobile` | Playfair Display | 26 / 32 | 500 | −0.25 px | Lo mismo en pantallas chicas |
| `headline-lg` | Inter | 24 / 30 | 600 | −0.3 px | Título de página (h1 de cada módulo) |
| `headline-md` | Inter | 18 / 24 | 600 | −0.2 px | Título de tarjeta grande, de modal y de sección |
| `title-md` | Inter | 15 / 20 | 600 | −0.1 px | Subtítulos, nombre del elemento en un expediente |
| `title-sm` | Inter | 14 / 20 | 600 | 0 | Nombre en filas de tabla, títulos de tarjeta |
| `body-md` | Inter | 14 / 21 | 400 | 0 | Texto corrido |
| `body-sm` | Inter | 13 / 18 | 400 | 0 | Texto denso, campos de formulario, descripciones |
| `label-lg` | Inter | 13 / 18 | 500 | 0 | Botones, pestañas, etiquetas de campo |
| `label-md` | Inter | 12 / 16 | 500 | 0.1 px | Insignias, encabezados de tabla, botones chicos |
| `label-sm` | Inter | 11 / 14 | 600 | 0.4 px | Rótulos en versalitas del menú lateral |
| `mono-sm` | JetBrains Mono | 12 / 16 | 500 | 0 | Versiones, identificadores, slugs, cifras de tabla |

**Pesos que realmente se necesitan:**

- Inter: 400, 500 y 600, que ya están instalados localmente (`@fontsource/inter`, que además trae el 700).
- Playfair Display: 500.
- JetBrains Mono: 500.

✔ **D-01, opción A (aplicada en la 6.2):** Playfair Display y JetBrains Mono se sirven localmente con `@fontsource/playfair-display` y `@fontsource/jetbrains-mono`.

- Solo se importa el subconjunto latino del peso 500 (`latin-500.css`), que cubre el español: 22–23 KB en `woff2` cada una.
- Inter sigue siendo la tipografía principal, sin cambios.
- **En código:** `font-ui-display` (Playfair, con Georgia de respaldo) y `font-ui-mono` (JetBrains Mono, con la pila monoespaciada de Tailwind de respaldo). `font-mono` y `font-sans` **no** se redefinen (regla R-12).
- **Tamaños:** `text-ui-display-lg`, `text-ui-headline-md`, `text-ui-body-sm`, `text-ui-label-sm`, `text-ui-mono-sm`… Son los 12 de la tabla con el prefijo `ui-`, y cada uno trae su interlínea, su espaciado y su peso.

---

## 4. Espaciado

Ritmo estricto de 4 / 8 px.

| Token | px | Equivalente Tailwind actual |
|---|---|---|
| `xs` | 4 | `1` |
| `sm` | 8 | `2` |
| `md` | 12 | `3` |
| `lg` | 16 | `4` |
| `xl` | 24 | `6` |
| `2xl` | 32 | `8` |
| `3xl` | 48 | `12` |

⚠ **Propuesta:** no agregar las claves con nombre (`p-lg`, `gap-xl`…) al `tailwind.config.js` y seguir usando la escala numérica, que ya es la del código. El resultado visual es idéntico y se evitan dos nombres para lo mismo.

**Medidas del shell observadas en los HTML:**

| Pieza | Medida | Archivos |
|---|---|---|
| Menú lateral expandido | **260 px** | 58 archivos |
| Menú lateral plegado | **68 px** | 14 archivos |
| Barra superior | **52 px** | 137 usos |
| Área de trabajo | fluida, con márgenes de 24–32 px | — |
| Paneles laterales derechos (cómo escribir, capturas) | 420–460 px | — |
| Formularios en modal | anchos de 680–880 px | — |

**El documento de diseño dice 248 px para el menú lateral, pero los HTML usan 260 px en todos los casos.** ✔ D-04: se usan 260 px (`w-ui-sidebar`) y 68 px plegado (`w-ui-sidebar-plegado`). La barra superior mide 52 px (`h-ui-topbar`/`pt-ui-topbar`).

**El área de trabajo:** el HTML del shell anota «max 1440 px», pero varias pantallas usan `max-w-[1600px]`. ✔ **D-09:** fluida, sin tope global. Los topes de lectura se aplican solo en formularios y texto corrido, donde tienen sentido.

---

## 5. Bordes y radios

| Token | Valor | Uso observado |
|---|---|---|
| `rounded-xs` | 4 px | Insignias, chips, botones de paginación, control segmentado |
| `rounded-sm` | 6 px | Botones, campos, alertas (es el más usado: 2 016 usos) |
| `rounded` (DEFAULT) | 8 px | Tarjetas, contenedores de tabla |
| `rounded-md` | 10 px | Tarjetas grandes |
| `rounded-lg` | 12 px | Modales, paneles |
| `rounded-full` | 9999 px | Avatares, interruptores, puntos de estado |

**Filetes:** siempre de 1 px en `border`. Las únicas excepciones son la pestaña activa (`border-b-2` en `primary`) y el campo con foco (`border-2` en `primary`).

**Riesgo resuelto:** los nombres de Stitch **reescriben** los de Tailwind (`rounded-sm` pasa de 2 a 6 px, `rounded-md` de 6 a 10 px, `rounded-lg` de 8 a 12 px). Usarlos tal cual habría cambiado de golpe todas las vistas sin migrar y WireUI.

✔ **Aplicado en la 6.2** con nombres propios:

| Clase | Valor |
|---|---|
| `rounded-ui-xs` | 4 px |
| `rounded-ui-sm` | 6 px |
| `rounded-ui` | 8 px |
| `rounded-ui-md` | 10 px |
| `rounded-ui-lg` | 12 px |

`rounded-full` es el de Tailwind. Los nombres por omisión no se tocaron (regla R-12).

---

## 6. Sombras y profundidad

| Nivel | Valor | Uso |
|---|---|---|
| 0 | ninguna | Casi todo: la jerarquía la dan el tono de fondo y el filete |
| Tarjeta | `0 1px 2px rgba(41,40,36,.04)` | Tarjetas, opcional |
| Superpuesto | ⚠ por definir | Menús desplegables, modales, toasts |

**Observación:** los HTML usan `shadow-lg`, `shadow-xl` y `shadow-2xl` de forma dispareja en los modales, sin un patrón claro. 33 pantallas con superpuestos se reparten así:

- `lg`: 16 pantallas;
- `xl`: 13 pantallas;
- `2xl`: 5 pantallas.

✔ **D-05 (aplicada como token en la 6.2):** un solo nivel para todo lo que flota.

| Uso | Clase | Valor |
|---|---|---|
| Superpuestos | `shadow-ui-overlay` | `0 8px 24px rgba(41,40,36,.12)` en claro y `0 8px 24px rgba(0,0,0,.4)` en oscuro |
| Tarjetas | `shadow-ui-card` | el nivel de tarjeta de la tabla |
| Velo del modal | `bg-ui-overlay/40` | **sin** `backdrop-blur` |

El velo del menú móvil ya no usa `backdrop-blur-sm` (fase 6.4): es `bg-ui-overlay/40`. Queda un desenfoque de 1 px en el velo del panel «Cómo escribir», que es del módulo (fase 6.5/6.6).

---

## 7. Iconografía

- **Juego:** Remix Icon lineal (`ri-*-line`). La variante `-fill` solo se usa para indicar el estado activo, si acaso.
- **Fuente:** `public/assets/remix-icon/remixicon.css`, que es local y está en la **versión 4.6.0**. Los HTML piden la 4.5.0 por CDN, pero son compatibles.
- **Uso en los diseños:** 150 iconos distintos. **148 existen** en la versión instalada y **faltan 2**:

  | Falta | Sustituto propuesto |
  |---|---|
  | `ri-folder-copy-line` | `ri-file-copy-line` |
  | `ri-sliders-horizontal-line` | `ri-equalizer-line` |

- **Tamaños:** 16 px dentro de botones, 18 px en el menú y 20 px en las acciones de la barra superior.
- **Line Awesome:** ✔ D-10. Se dejó de cargar en la 6.2, después de comprobar que no tenía dependencias:
  - ninguna clase `la`/`las`/`lab`/`lar`/`la-*` en vistas, PHP, JS, CSS ni en el entregable (la única coincidencia, `aviso-de-la-cola`, es un nombre de componente);
  - ninguna otra referencia a la hoja;
  - ninguna diferencia en las 84 capturas.
  - Los archivos siguen en `public/assets/lineawesome/`, porque no se borró nada.
- **WireUI** dibuja sus propios iconos con Heroicons v2. No se mezclan con Remix en una misma pieza; donde se pueda, se reemplaza el botón de WireUI por uno propio.

---

## 8. Componentes

Medidas tomadas de `02-app-shell/fase_2_biblioteca_de_componentes_globales_*.html`.

### 8.1 Botones

Base común: `font label-lg`, `rounded-sm` (6 px), `px-16 py-8`.

| Variante | Reposo | Hover | Foco | Deshabilitado |
|---|---|---|---|---|
| Primario | fondo `primary`, texto `on-primary` | `primary-hover` | anillo de 2 px en `primary`, desplazado 2 px sobre `surface` | fondo `surface-secondary`, texto `on-surface-muted`, filete `border`, cursor no permitido |
| Secundario | fondo `surface`, filete `border`, texto `on-surface` | fondo `surface-secondary` | igual | igual |
| Terciario | sin fondo, texto `on-surface-muted`, `px-12` | fondo `surface-secondary` | igual | igual |
| Destructivo | fondo `error`, texto `on-error` | `error` oscurecido 8 % ⚠ | anillo en `error` | igual |

- **Con icono:** `inline-flex gap-4`, con el icono de 16 px.
- **Solo icono:** 36 × 36, `rounded-sm`. Si va con filete es secundario; si no, es terciario.
- **Chico** (en modales y paginación): `label-md`, `px-12 py-4`.

**Altura de los botones:**

- Las clases de los HTML (`py-8` + 18 px de interlínea) dan **34 px**. El portal actual usa 40 px (`h-10`).
- ✔ **D-07:** 36 px (`h-ui-control`), alineado con el botón de solo icono. Las variantes compactas (paginación, acciones de fila y botones de modal chico) conservan su altura menor.

### 8.2 Campos de formulario

| Estado | Filete | Fondo | Texto |
|---|---|---|---|
| Normal | 1 px `border-strong` (✔ D-08) | `surface` | `on-surface`, `body-sm` |
| Foco | 2 px `primary` | `surface` | `on-surface` |
| Error | 1 px `error` + mensaje en `error`, `label-md` | `surface` | `on-surface` |
| Deshabilitado | 1 px `border` | `surface-secondary` | `on-surface-muted` |
| Buscador | 1 px `border` + lupa a la izquierda + `Ctrl K` a la derecha | `background` | `on-surface` |

- **Forma:** `rounded-sm`, `px-12 py-8`, alrededor de 36 px de alto.
- **Selector:** igual que el campo, con la flecha nativa.
- **Casillas y radios:** `rounded-xs`, en color `primary`.
- **Interruptor:** 40 × 24, `rounded-full`. Encendido: `primary` con la perilla a la derecha. Apagado: `surface-secondary` con filete.
- **Etiqueta:** `label-lg` en `on-surface`. Requerido: un asterisco en `error`.
- **Ayuda:** `body-sm` en `on-surface-muted`.

**Accesibilidad:** el filete `border` mide 1.43:1 contra `surface` en claro y 1.39:1 en oscuro, y WCAG 1.4.11 pide 3:1 para los controles. Por eso el contorno de campos, casillas, radios e interruptores apagados usa `border-strong` (§12).

### 8.3 Insignias y píldoras

- **Base:** `inline-flex gap-4 px-8 py-4 rounded-xs label-md`. Fondo `*-soft` y texto `on-*-soft`.
- ✔ **Aplicado en la 6.5.1:** los HTML definitivos de `03-dashboard` dibujan las insignias de **estado** como píldora (`rounded-full`) y las **etiquetas** (tipo de documento) con `rounded-xs`. Se siguió esa referencia: `ui-insignia` es píldora y `ui-etiqueta` es rectangular (§14.4).
- **Con punto:** un punto de 6 px en el color base antes del texto, para los estados en curso.
- **Numérica:** `mono-sm` + `tabular-nums` sobre `surface-secondary`.
- **De marca** (filtros activos, «Hoy: …»): `primary-soft` / `on-primary-soft`.

### 8.4 Tarjetas

| Tipo | Forma |
|---|---|
| Elevada | fondo `surface`, filete `border`, `rounded` (8 px), `p-24` |
| De acción (acciones rápidas) | fondo `surface`, filete `border`, `rounded`, `p-16`. Icono de 32 × 32 en `primary-soft`, título `title-sm`, descripción `body-sm` en `on-surface-muted`, flecha a la derecha. Hover: filete `primary` |
| Métrica (panel, resúmenes) | rótulo `label-sm` en versalitas, cifra en `headline-lg` con `tabular-nums`, unidad en `body-sm` en `on-surface-muted` e insignia opcional arriba a la derecha |
| Vacía | filete punteado `border`, contenido centrado, icono, mensaje y acción |

### 8.5 Tablas

- **Contenedor:** fondo `surface`, filete `border`, `rounded`, `overflow-hidden`.
- **Encabezado:** `px-12 py-8`, `label-md` en `on-surface-muted`, en mayúsculas de oración (✔ D-06).
  - **Observación:** las tablas de los HTML 03, 04 y 08 usan VERSALITAS («PROYECTO», «CLIENTE»…), lo que contradice la regla de mayúsculas de oración del propio documento de diseño.
  - ✔ D-06: se sigue el documento, con mayúsculas de oración.
- **Celdas:** `px-12 py-8` y `body-sm`. El nombre principal va en `title-sm`; las cifras, versiones e identificadores en `mono-sm` con `tabular-nums`.
- **Filas:** separadas por un filete de 1 px, **sin rayado alterno**, con hover en `surface-secondary`.
- **Acciones de fila:** botones de solo icono, terciarios, alineados a la derecha.
- **Pie:** «Mostrando n resultados» en `body-sm` y paginación con botones `rounded-xs`; la página actual en `primary`.
- **Barra de herramientas:** buscador a la izquierda; a la derecha, el botón «Filtros» y el selector «por página». Los filtros abiertos aparecen en una franja debajo de la barra.
- **Pestañas sobre la tabla** («Todos 7 · En edición 7…»): pestaña activa con `border-b-2` en `primary` y contador como insignia numérica.

### 8.6 Modales

- **Velo:** ver la sección 6. **Panel:** fondo `surface`, filete `border`, `rounded-lg` (12 px), `max-height` de 90 vh con cuerpo desplazable.
- **Encabezado:** título en `headline-md` y subtítulo en `body-sm` en `on-surface-muted`. Botón de cerrar de solo icono, arriba a la derecha. Filete inferior.
- **Cuerpo:** apartados con letra (A, B, C…). Es el mismo patrón de `x-studio.seccion` que ya existe, así que **se conserva**.
  - Rótulo de letra: cuadro de 28 × 28 en `primary`, `rounded-sm`.
- **Pie:** filete superior. «Cancelar» (secundario) y la acción (primaria) a la derecha. A la izquierda puede ir una nota informativa.
- **Pestañas dentro del modal** (nuevo cliente, nuevo proyecto): fila de pestañas bajo el encabezado, igual que en las tablas.
- **Confirmación destructiva:** modal chico con icono en `error-soft`, título en forma de pregunta («¿Eliminar a …?»), consecuencia en `body-sm`, y los botones «Cancelar» y «Sí, eliminar» (destructivo).

### 8.7 Paneles laterales

- **Derecho** (cómo escribir, capturas del proyecto): 420–460 px de ancho, a toda la altura, fondo `surface`, filete izquierdo. Encabezado fijo con título y cerrar; cuerpo desplazable.
- **Izquierdo en el editor** (índice del documento): 232–250 px de ancho, a toda la altura, fondo `surface`.
- **Menú de perfil:** menú desplegable bajo el avatar de la barra superior, con nombre, correo, «Perfil» y «Finalizar sesión».

### 8.8 Navegación

- **Menú lateral** (260 px): logotipo y nombre de la aplicación arriba. Grupos con rótulo `label-sm` en versalitas y `on-surface-muted`: CONTENIDO, ENTREGA, AYUDA y ADMINISTRACIÓN.
  - **Elemento:** `label-lg`, `px-12 py-8`, `rounded-sm`, icono de 18 px.
  - **Elemento activo:** fondo `primary-soft`, texto `on-primary-soft`. Hover: `surface-secondary`.
  - **Pie:** tarjeta de usuario (avatar, nombre, insignia de rol y correo) y «Cerrar sesión» en `error`.
  - **Plegado** (68 px): solo iconos, con tooltip al pasar el cursor.
- **Barra superior** (52 px): botón para plegar el menú y migas de pan a la izquierda; a la derecha, buscador global (`Ctrl K`), campana, cambio de tema y avatar con menú.
- **Migas de pan:** `body-sm`. El último elemento en `on-surface` y los anteriores en `on-surface-muted`, separados por `ri-arrow-right-s-line`.
- **Pestañas:** subrayado de 2 px en `primary` en la activa; las demás en `on-surface-muted`.
- **Control segmentado** (Edición / Dividido / Vista previa): contenedor en `surface-secondary` con filete; la opción activa en `surface`, con filete y `rounded-xs`.

### 8.9 Avisos y notificaciones

- **Alerta en línea:** `p-12 rounded-sm`, fondo `*-soft`, texto `on-*-soft`, icono a la izquierda y acción opcional («Resolver») a la derecha.
- **Toast** (archivo 06 «biblioteca de notificaciones toast»): tarjeta en `surface` con filete, icono del estado en su color, título `title-sm`, texto `body-sm` y cerrar. Esquina inferior derecha. Se implementa **reestilizando `x-wire-notifications`, sin reemplazarlo**.
- **Progreso:** barra de 6 px en `surface-secondary` con el relleno en `primary`, y el porcentaje en `mono-sm`.
- **Estado vacío:** ver la tarjeta vacía en 8.4.
- **Esqueleto de carga:** barras `rounded-xs` en `surface-secondary`.

### 8.10 Tooltip

Fondo invertido (`surface` del modo contrario), `label-md`, `px-12 py-4`, `rounded-xs`.

---

## 9. Estados de interacción

| Estado | Regla |
|---|---|
| Hover | Cambia solo el color, en 120 ms con `ease-out` |
| Foco | Anillo de 2 px en `primary`, desplazado 2 px sobre la superficie de abajo. Siempre visible con teclado (`focus-visible`) |
| Activo / seleccionado | `primary-soft` + `on-primary-soft` en navegación; `primary` lleno en controles de selección |
| Deshabilitado | `surface-secondary` + `on-surface-muted` + `cursor-not-allowed`. Sin opacidad parcial |
| Cargando | El botón conserva su ancho y cambia el icono por `ri-loader-4-line` girando |
| Arrastrando (estructura) | El elemento en tránsito con filete `primary` y la «posición original» punteada (archivo 06, reordenamiento) |
| Entrada de superficies (modal, panel) | 180 ms con `cubic-bezier(0.2,0,0,1)`. Solo opacidad y transformación |

---

## 10. Modo oscuro

- **Mecanismo:** el que ya existe, sin cambios. Es la clase `dark` en `<html>`, guardada en `localStorage('portal-tema')` y aplicada antes de pintar. Los HTML usan `darkMode: 'class'`, que es compatible.
- **Paleta:** la de la sección 2.2. Nada de negro puro ni de grises azulados.
- **Cobertura:** de las 61 pantallas, 28 tienen variante oscura en los HTML (26 en par con la clara y 2 solo en oscuro). Las 33 que solo existen en claro se derivan automáticamente de los tokens.
- ✔ **D-02 (aplicada en la 6.2):** los tokens son **variables CSS** que la clase `.dark` redefine (`resources/css/app.css`). Cada elemento usa **una** clase semántica (`bg-ui-surface`) en lugar del par `bg-light-surface dark:bg-dark-surface` que usan los HTML.
  - Hoy el portal tiene 1 471 clases `dark:` repartidas en las vistas.
  - Con variables, la mayoría desaparece y `oscuro-puente.css` se puede retirar al final.
  - **Esto contradice la recomendación literal del documento de diseño** («pair every light-* with dark-*»). El resultado visual es idéntico; lo que cambia es cómo se escribe.

---

## 11. Adaptación a resoluciones

Los HTML son mesas de trabajo fijas de escritorio (`h-[1024px]`) y casi no traen variantes móviles; la única es `display-lg-mobile`. Este es el comportamiento propuesto, que conserva el que ya tiene el portal:

| Ancho | Shell |
|---|---|
| ≥ 1280 px (`xl`) | Menú lateral expandido o plegado, a elección (se recuerda en `localStorage('portal-menu')`) |
| 1024–1279 px (`lg`) | Igual, con márgenes de 24 px |
| < 1024 px | El menú lateral pasa a cajón con velo. La barra superior conserva el buscador como icono |
| < 640 px (`sm`) | Una columna. Las tablas pliegan columnas (rappasoft ya lo hace). `display-lg` pasa a `display-lg-mobile` |

**Editor:** sus 3 paneles se reducen a uno con pestañas por debajo de `xl`. Es lo que ya hace hoy.

**Pantallas de referencia de Alberto:** 1080p, 1440p y 4K a 27". En 4K el área de trabajo no debe quedar como una franja angosta.

---

## 12. Accesibilidad

Contraste medido con la fórmula WCAG 2.1:

| Combinación | Claro | Oscuro | Resultado |
|---|---|---|---|
| `on-primary` sobre `primary` (botón) | 4.65 | 8.96 | AA ✔ |
| `primary` como texto sobre `surface` | 4.62 | 8.15 | AA ✔ |
| `primary` como texto sobre `background` | **4.09** | — | ✘ para texto chico: no usar enlaces en `primary` directamente sobre `background` |
| `on-surface-muted` sobre `surface` / `background` / `surface-secondary` | 6.47 / 5.74 / 5.24 | 7.24 / — / 6.46 | AA ✔ |
| Estados (`success`, `warning`, `error`, `info`) como texto sobre `surface` | 5.37–6.64 | 6.88–7.70 | AA ✔ |
| `on-*-soft` sobre `*-soft` | 7.5+ | 9.4+ | AAA ✔ |
| `border` contra `surface` (contorno de controles) | **1.43** | **1.39** | ✘ WCAG 1.4.11 pide 3:1 |

✔ **Tokens agregados por accesibilidad** (D-08 y la indicación de la 6.2). La paleta de Stitch se conserva intacta; estos dos se **suman** a ella:

| Token | Claro | Oscuro | Para qué |
|---|---|---|---|
| `border-strong` | `#8F8778`: 3.53:1 sobre `surface` y 3.13:1 sobre `background` | `#736B5E`: 3.13:1 sobre `surface` y 3.44:1 sobre `background` | Contorno de campos, casillas, radios e interruptores apagados. Los filetes de tarjetas y tablas siguen en `border` |
| `primary-text` | `#6B5D3B`: 5.67:1 sobre `background`, 5.18:1 sobre `surface-secondary` y 6.40:1 sobre `surface` | `#C7B58A`: 8.96:1 sobre `background` y 7.27:1 sobre `surface-secondary` | **Texto** en color de marca (enlaces, cifras destacadas) cuando va sobre `background`, `surface-secondary` o `primary-soft`. Ahí el `primary` no alcanza AA: 4.09, 3.74 y 3.80:1 |

Las dos reglas que se desprenden:

- `primary` se usa para **rellenos**: botones, activos e interruptores.
- `primary-text`, para **texto** de marca. Sobre `surface`, los dos cumplen.

**Otras reglas:**

- Foco visible en todo lo que se puede usar con teclado.
- Áreas de clic de al menos 32 × 32.
- El estado nunca se comunica solo con color: la insignia lleva texto y el punto lleva etiqueta.
- `prefers-reduced-motion` anula las transiciones de entrada.

---

## 13. Inconsistencias detectadas entre los HTML

| # | Qué | Dónde | Solución propuesta | Requiere autorización |
|---|---|---|---|---|
| I-01 | Menú lateral de 248 px en el documento de diseño y de 260 px en todos los HTML | DS vs. 58 HTML | 260 px, la medida de los HTML | Sí (corrige el documento) |
| I-02 | Barra superior de 52 px en el diseño y de 64 px en el portal | Shell | 52 px | No (es el diseño aprobado) |
| I-03 | Sombras de superpuestos dispares (`lg` / `xl` / `2xl`) | 33 pantallas | Un solo nivel (sección 6) | Sí |
| I-04 | El documento de diseño cita `components/badge.html`, `button.html`, `card.html`, `input-field.html` y `table.html`, que **no existen** | 01-design-system | Usar `02-app-shell/…biblioteca_de_componentes_globales` como sustituto | No |
| I-05 | La carpeta `00-identidad-visual` es exploratoria. Trae datos y funciones que no existen o se retiraron: temas por cliente, catálogo con estilos inexistentes («Operational Classic», «GitManual»), editor por bloques, códigos `DOC-104` | 8 HTML | Tomarla solo como referencia de tono. Las de las fases 3.x sustituyen sus pantallas | No |
| I-06 | Encabezados de tabla en VERSALITAS contra la regla de mayúsculas de oración | 03, 04, 08 | Mayúsculas de oración | Sí |
| I-07 | Opciones de tipografía del proyecto: el diseño ofrece «Heredar la del cliente / Inter / IBM Plex Sans / Source Sans 3»; el código, «Del sistema / Con serifa / Estrecha». La herencia del cliente se retiró el 26/11 | 05 Apariencia | Conservar las opciones del código: dependen de los estilos del entregable, que no se tocan | No |
| I-08 | «Acceso total: clientes, proyectos, **temas** y usuarios»: los temas ya no existen | 10 Nuevo usuario | Conservar el texto actual del código | No |
| I-09 | El archivo de toasts junta claro y oscuro en uno («…claro_y_oscuro»); el panel «Cómo funciona» solo existe en oscuro | 06, 07 | Ninguna: se deriva por tokens | No |
| I-10 | «Actualizar contraseña» y «Dos factores» están en `12-welcome-y-autenticacion` pero son pantallas de perfil | 12 | Registrarlas en el inventario como perfil. No se mueven archivos | No |
| I-11 | Faltan 2 iconos en Remix 4.6 | Varias | Sustitutos de la sección 7 | No |
| I-12 | Ancho máximo del área de trabajo: «max 1440» en el shell y 1600 en otras pantallas | 02 vs. 03–08 | Fluido (sección 4) | Sí |
| I-13 | Altura de botón: 34 px en los HTML y 40 px en el portal | Componentes | 36 px | Sí |
| I-14 | «Laravel 11 · PHP 8.3.12» en Estado del sistema; el proyecto es Laravel 12 | 11 | Solo es contenido de ejemplo | No |

---

## 14. Cómo se escribe en código

Lo instalado en la fase 6.2. La fuente es `resources/css/app.css` y `tailwind.config.js`.

### 14.1 Colores

Todos llevan el prefijo `ui-` y sirven con cualquier utilidad de color de Tailwind (`bg-`, `text-`, `border-`, `ring-`, `divide-`, `placeholder-`, `ring-offset-`…). Admiten opacidad: `bg-ui-primary/40`, `border-ui-border/60`.

| Grupo | Clases |
|---|---|
| Superficies | `ui-background`, `ui-surface`, `ui-surface-secondary`, `ui-overlay` (velo, siempre con opacidad) |
| Texto | `ui-on-background`, `ui-on-surface`, `ui-on-surface-muted`, `ui-on-surface-secondary`, `ui-primary-text` |
| Filetes | `ui-border`, `ui-border-strong` |
| Marca | `ui-primary`, `ui-on-primary`, `ui-primary-hover`, `ui-primary-soft`, `ui-on-primary-soft` |
| Estados | `ui-success` · `ui-warning` · `ui-error` · `ui-info`, cada uno con `-soft`, `on-` y `on-…-soft` |

**Cómo funcionan:**

- Cada token es una variable `--ui-*` con un trío RGB («130 115 79»). Tailwind lo envuelve como `rgb(var(--ui-…) / <alpha-value>)`.
- El modo oscuro **no** necesita `dark:`: la clase `.dark` redefine las variables.

### 14.2 Tipografía, radios, sombras y medidas

| Qué | Clases |
|---|---|
| Familias | `font-sans` (Inter, la de siempre), `font-ui-display`, `font-ui-mono` |
| Tamaños | `text-ui-display-lg`, `text-ui-display-lg-mobile`, `text-ui-headline-lg`, `text-ui-headline-md`, `text-ui-title-md`, `text-ui-title-sm`, `text-ui-body-md`, `text-ui-body-sm`, `text-ui-label-lg`, `text-ui-label-md`, `text-ui-label-sm`, `text-ui-mono-sm` |
| Radios | `rounded-ui-xs` (4), `rounded-ui-sm` (6), `rounded-ui` (8), `rounded-ui-md` (10), `rounded-ui-lg` (12) |
| Sombras | `shadow-ui-card`, `shadow-ui-overlay` (cambian solas en oscuro) |
| Medidas | `h-ui-control` / `min-h-ui-control` (36 px). En el espaciado, para usarse con `w-`, `pl-`, `left-`, `h-`, `pt-`, `top-`…: `ui-sidebar` (260), `ui-sidebar-plegado` (68) y `ui-topbar` (52). Dentro de un `calc()`: `theme(spacing.ui-topbar)` (regla R-34) |
| Movimiento | `duration-ui-state` (120 ms), `duration-ui-enter` (180 ms), `ease-ui-enter` |

### 14.3 Rampas de WireUI

WireUI 2.6 pinta con `primary-500`, `secondary-200`, `negative-600`… En `tailwind.config.js` esas seis familias ahora son rampas de Editorial Sand. Son **fijas**: no cambian con `.dark`, porque WireUI ya elige otro tono en oscuro con sus propias clases.

| Familia | 50 | 100 | 200 | 300 | 400 | **500** | 600 | 700 | 800 | 900 | 950 |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `primary` | F8F5EE | **EDE8DC** soft | E5D7B3 | D7C59B | C7B58A | **82734F** | 6B5D3B | 5E5130 | 524525 | 3D3420 | 332E24 |
| `secondary` | FAF8F4 | **F3F0EA** bg | **EAE6DE** | **DCD6CC** | B4AB9C | 8F8778 | 635D52 | **3B3730** | **2B2823** | **211F1C** | **171614** |
| `positive` | F1F8F4 | **E4F1EA** | C2E6D2 | 95D9B5 | 6FC297 | **2E6F4E** | 245C40 | 1E4D35 | 1D3327 | 10281B | 0A1A11 |
| `negative` | FCF2F1 | **F9E3E2** | F8B4AE | F28B82 | E05A50 | **BA1A1A** | 9C1515 | 7E1010 | 5A1414 | 3A1E1E | 3B0707 |
| `warning` | FCF6EF | **F7EBDD** | ECC082 | E0A458 | C98530 | **9A5B13** | 834D10 | 6E3F0B | 4E3216 | 36291A | 2B1904 |
| `info` | F3F7FB | **E6EEF5** | ACCBE8 | 86B0D9 | 6390BD | **3A5F82** | 30506E | 264059 | 1F3245 | 1E2B38 | 102130 |

- En negrita, los valores que salen tal cual de la paleta.
- 500 es el color base, con contraste AA para texto blanco: entre 4.65 y 6.69:1.
- Las rampas son monótonas en luminancia.
- `background.white`/`background.dark` (el color que separa el anillo de foco de WireUI) pasa a `#FFFEFC`/`#211F1C`.

**Limitación de la 6.2, resuelta en la 6.3 (T-10):** los botones `flat` de WireUI pintaban el texto en `primary-600` también en oscuro (3.1:1). Los 12 `x-wire-button` del portal se cambiaron por `<x-button variante="…">` (§14.4).

### 14.4 Componentes compartidos (fase 6.3)

Todo está en `resources/css/app.css` (`@layer components`) y en los componentes Blade indicados. Es **opcional por clase**: lo que no lleva la clase sigue como estaba.

**Campos** (§8.2)

| Clase | Para qué |
|---|---|
| `ui-control` | `input`, `select` y `textarea`. 36 px, filete `border-strong`, foco de 2 px en `primary`, error con `aria-invalid="true"` o `ui-control-error`, deshabilitado y solo lectura en `surface-secondary` |
| `ui-control-con-icono` · `ui-control-con-prefijo` | Variantes de forma: las utilidades de Tailwind no le ganan a `ui-control` |
| `ui-check` | Casillas y radios: 16 px, `rounded-xs` o redondo, relleno `primary` (en oscuro la palomita va en `on-primary`) |
| `ui-label` · `ui-label-requerido` · `ui-ayuda` · `ui-error` | Etiqueta, asterisco, ayuda y mensaje de error |

- El selector es `:is(:root, .dark) :is(input, select, textarea).ui-control`, de especificidad (0,2,1): le gana al puente (T-09) y a `@tailwindcss/forms`.
- `x-studio.campo` ya los usa en su input predeterminado. Si el control va en el slot, ponle `class="ui-control"` (o `ui-check`).

**Botones** (§8.1): `<x-button variante="…">`

| Atributo | Valores |
|---|---|
| `variante` | `primario`, `secundario`, `terciario`, `destructivo` |
| `compacto` | 28 px de alto, `label-md` |
| `icono` | Clase de Remix (`ri-add-line`). Sin texto queda cuadrado (36 o 28 px): pásale `aria-label` |
| `etiqueta` | El texto, si no se usa el slot |
| `cargando` | Método de Livewire: mientras corre, el icono cambia por `ri-loader-4-line` girando |
| `href` | Dibuja un `<a>` con el mismo aspecto |

- **Sin `variante`, `x-button` es el botón de Jetstream de siempre** (mismo aspecto, `type="submit"`): así no cambian autenticación ni perfil.
- El `type` sigue siendo `submit` por omisión; fuera de un formulario se pasa `type="button"`.
- Por debajo son las clases `ui-btn`, `ui-btn-primario|secundario|terciario|destructivo`, `ui-btn-compacto` y `ui-btn-icono`.
- Deshabilitado: `surface-secondary` + `on-surface-muted`, sin opacidad. Mientras carga (`data-loading` de Livewire) conserva su color.

**Modal:** `x-studio.modal` (panel `surface`, `rounded-ui-lg`, `shadow-ui-overlay`, título `headline-md`, cerrar terciario, velo `overlay` al 40 % sin desenfoque) y `x-studio.seccion` (letra en 28 × 28 `primary`).

**Tablas:** el trait `EstiloDeTabla` pone `.ui-tabla` en el contenedor de rappasoft. Lo que el paquete no deja configurar se pinta con CSS acotado a esa clase (T-12).

**Acciones de fila:** `ui-accion` (32 × 32, terciario) y `ui-accion-peligro`.

**Menú desplegable:** `ui-menu`, `ui-menu-item`, `ui-menu-item-peligro`, `ui-menu-separador`. Listo para los menús que se migren; hoy no lo usa ninguna vista.

**WireUI:** toasts (`x-wire-notifications`) y diálogo de confirmación (`x-wire-dialog`) se reestilizan con CSS acotado a su `x-data`, sin reemplazarlos.

**Shell (fase 6.4)** (§8.8)

| Pieza | Archivo | Cómo quedó |
|---|---|---|
| Fondo del portal | `layouts/admin.blade.php` | `bg-ui-background`, texto `on-background`. Velo del cajón móvil `bg-ui-overlay/40`, sin desenfoque |
| Menú lateral | `layouts/includes/admin/sidebar.blade.php` | 260 / 68 px, `surface` con filete. Marca de 28 px (logo de la empresa o cuadro `primary`) y nombre en `font-ui-display title-md`. Rótulos `label-sm` en versalitas. Elemento de 36 px (40 × 40 plegado), `label-lg`, icono de 18 px. Activo en `primary-soft`; hover en `surface-secondary`. Plegado: el nombre queda `sr-only` y el `title` hace de ayuda. Pie con avatar, nombre, rol en `primary-soft` y «Cerrar sesión» en `error` |
| Barra superior | `navigation.blade.php`, `breadcrumbs.blade.php` | 52 px, `surface` con filete. Botones de icono con `ui-btn ui-btn-terciario ui-btn-icono`. Migas en `label-lg`: la página actual en `on-surface` y las anteriores en `on-surface-muted` |
| Buscador | `livewire/buscador.blade.php` | `ui-control ui-control-buscador ui-control-con-icono ui-control-con-atajo`; atajo en `font-ui-mono`. Resultados en `ui-menu` con `ui-menu-item` |
| Campana | `livewire/notificaciones.blade.php` | Botón de icono; contador en `primary`. Panel `ui-menu` sin relleno; no leídas sobre `primary-soft/50` con punto `primary` |
| Menú de usuario | `navigation.blade.php` | `ui-menu`, separadores `ui-menu-separador`, «Finalizar sesión» con `ui-menu-item-peligro` |

**Patrones de módulo (fase 6.5.1)**

Nacen en el Panel y son los que heredan Clientes, Proyectos y Construcciones (regla R-37). Están en `resources/css/app.css`.

| Clase | Qué es | Cómo se usa |
|---|---|---|
| `ui-tarjeta` | Contenedor de sección o de métrica: `surface`, filete `border`, radio de 8 px | El relleno va con utilidades (`p-4 sm:p-5`) |
| `ui-tarjeta-interior` | Bloque dentro de una tarjeta: `background`, filete, radio de 10 px | Grupos de métricas, tarjetas de acción, resúmenes al pie |
| `ui-icono-caja` / `ui-icono-caja-md` | Cuadro de icono de 28 / 32 px en `surface-secondary` con icono `primary` | Métricas, encabezados de sección, filas de tabla |
| `ui-insignia` + `ui-insignia-marca`, `-exito`, `-aviso`, `-error`, `-info` | Píldora de estado (`*-soft` / `on-*-soft`); sin variante es neutra | Con `<span class="ui-insignia-punto">` para el punto de color. El texto siempre dice el estado |
| `ui-etiqueta` | Rótulo neutro rectangular | Tipo de documento, categorías |
| `ui-progreso` | Riel de 6 px; el relleno es un `<span>` con `bg-ui-*` y `width` | Lleva `role="progressbar"` y `aria-valuenow` |
| `ui-segmentado` | Control segmentado; la opción activa se marca con `aria-pressed="true"` | Pestañas por estado que filtran en el navegador |
| `ui-enlace` | Enlace de texto de marca en `primary-text` | «Ver todos», «Todos los proyectos» |
| `ui-vacio` | Estado vacío centrado en `on-surface-muted` | Tablas y listas sin registros |

Correspondencia de estados del proyecto: **En edición** → `ui-insignia-aviso`, **Listo para entregar** → `ui-insignia-info`, **Entregado** → `ui-insignia-exito`. Barras: publicadas `success`, borradores `warning`, listos `info`, entregados `primary`.

Encabezado de módulo: título `headline-lg` (el Panel usa `display-lg`, regla R-36), descripción `body-md` en `on-surface-muted` y acciones a la derecha con `x-button` (secundario + primario).

**Patrones de gestión (fase 6.5.2)**

Nacen en Clientes y los heredan Proyectos, Construcciones y Usuarios. También están en `resources/css/app.css`.

| Clase | Qué es | Dónde se usa hoy |
|---|---|---|
| `ui-identidad` / `ui-identidad-lg` | Cuadro de 40 / 56 px con el logotipo (`<img>` adentro, sin filtros) o las iniciales | Tabla y expediente de clientes. Para Proyectos (cliente de cada proyecto) |
| `ui-pestanas` | Pestañas de formulario con subrayado `primary`; la activa se marca con `aria-selected="true"` en cada `[role=tab]` | Formulario de cliente. Para el de proyecto y Configuración |
| `ui-aviso` + `ui-aviso-info`, `-exito`, `-aviso`, `-error` | Aviso dentro de un formulario o modal: fondo `*-soft`, texto `on-*-soft`, filete del color base al 25 % | Identidad del cliente (info) y estados del paquete (en marcha, cola detenida, fallida, listo) |

Además, `ui-segmentado` ahora marca también `aria-checked="true"`, para usarlo como grupo de radios (estado Activo / Inactivo del cliente).

Encabezado de gestión: título `headline-lg`, insignia de estado y etiqueta del identificador en `font-ui-mono` en la misma línea; descripción `body-md`; acciones con `x-button` (secundario + primario).

Expediente: una sola `ui-tarjeta` en tres columnas separadas por filetes (`divide-ui-border`), cada una con un rótulo `label-sm` en versalitas: identidad, contacto, notas y cifras. En celular las columnas se apilan con filete horizontal.

Formulario con pestañas: `x-studio.modal` + `ui-pestanas` + `x-studio.seccion` + `x-studio.campo`, con los controles del slot en `ui-control` / `ui-check`. El punto de error de cada pestaña es `bg-ui-error` y lleva texto para el lector de pantalla.

Tabla de registros asociados (dentro de un expediente): `ui-tarjeta overflow-hidden` con un encabezado (`title-md` + conteo en `ui-insignia` + acción secundaria) separado por filete, y la tabla de rappasoft dentro.

Tabla simple (no rappasoft): encabezado en `bg-ui-background` con `label-md` en mayúsculas de oración, celdas `px-2.5 py-2.5`, filas separadas por `divide-ui-border` y hover en `surface-secondary`, acciones con `ui-accion`, cifras y fechas en `font-ui-mono` con `tabular-nums`.

**Proyectos (fase 6.5.3)**

Proyectos reutiliza los patrones del Panel y de Clientes. Solo se añadió una variante:

| Clase | Qué es | Por qué |
|---|---|---|
| `ui-identidad-sm` | `ui-identidad` de 28 px (radio 6, iniciales a 11 px) | La columna «Cliente» de la tabla de proyectos es secundaria: el cuadro de 40 px competía con el icono del proyecto en la misma fila. Mismo patrón, menor tamaño; no es una pieza nueva |

Cómo quedó cada pieza (para Construcciones y Estructura):

- **Pestañas por estado de una tabla de rappasoft:** `ui-pestanas` con el conteo en `ui-insignia` (la activa en `ui-insignia-marca`). Es el mismo patrón de las pestañas de formulario; se descartó `ui-segmentado` porque la referencia dibuja subrayado.
- **Celdas de personas:** el autor en `ui-insignia-marca`; colaboradores, «+N» y «Sin registrar» en `ui-insignia` neutra. «Sin colaboradores» es texto `on-surface-muted`. El aviso «sin creadores» es `ui-insignia-aviso`.
- **Versión:** `ui-etiqueta` en `font-ui-mono`.
- **Métricas del listado:** la tarjeta de métrica del Panel (`ui-tarjeta` + `ui-icono-caja` + rótulo `label-sm`) con su nota en `body-sm` `on-surface-muted`. Van **encima** de la tabla, como en Clientes.
- **Expediente de un registro:** cabecera sin tarjeta (título `headline-lg`, insignia de estado, subtítulo `body-md`, acciones secundarias); datos en «chips» con filete `border` sobre `surface` (etiqueta atenuada + valor en `on-surface`); tres tarjetas de acción (`ui-icono-caja-md`, `title-md`, dato en `primary-soft` / `background` con filete / `success-soft`, botón a todo lo ancho); bloque de indicadores con `ui-tarjeta-interior` y cifras en `headline-md`; diagnósticos como `<details class="ui-aviso ui-aviso-aviso block">` con filas en `surface` y enlace `ui-enlace` (regla R-41).
- **Barra de dos tramos:** `ui-progreso flex [&>span]:rounded-none` con un `<span>` por tramo (regla R-40) y `role="img"` con el resumen en `aria-label`.
- **Tarjetas de opción en formularios** (tipo de documento, formato de entrega): `rounded-ui border` con radio `ui-check`; la elegida en `border-ui-primary bg-ui-primary-soft`, la libre en `border-ui-border bg-ui-surface`.
- **Hallazgos de una revisión** (importar Word): `ui-aviso` según el nivel (error, aviso, neutro para «mejora») con la etiqueta del nivel en `label-sm` versalitas: el texto dice el nivel, el color lo refuerza.
- **Selector de archivo:** `ui-control` con el botón en `file:bg-ui-primary-soft file:text-ui-on-primary-soft`.
- **«Construir documento»:** la referencia lo dibuja en verde lleno. Se dejó `x-button` primario: no hay variante de éxito y crear una sería una pieza nueva para un solo botón.

**Estructura documental (fase 6.5.4)**

Sin patrones nuevos. La jerarquía se arma con los existentes:

| Nivel | Contenedor | Tipografía e icono | Superficie |
|---|---|---|---|
| Sección | `ui-tarjeta` (sin `overflow-hidden`, para no recortar el menú) | `title-md`, número atenuado, `ui-icono-caja-md`, estado en `ui-insignia-exito` / `-aviso` | Cabecera en `background` con filete inferior |
| Categoría | Fila dentro de la tarjeta, separada por `divide-ui-border` | `title-sm`, número atenuado, icono `ri-folder-open-line` atenuado | `surface` |
| Página | Fila con filete y `rounded-ui`, sangrada bajo su categoría | `label-lg`, número en `font-ui-mono`, icono `ri-article-line` (publicada) o `ri-draft-line` (borrador) | `background` |
| Sin categoría | Caja con filete discontinuo `border-ui-border-strong` | Rótulo `label-md` | — |

- **Estados de página:** `ui-insignia-exito` «Publicada» y `ui-insignia-aviso` «Borrador»; capturas en `ui-etiqueta` y «Sin captura» en `ui-insignia-aviso` (como el diagnóstico del expediente del proyecto). El icono también cambia entre publicada y borrador, para no depender del color.
- **Acciones de fila:** «Escribir» es un `ui-btn ui-btn-compacto` en `primary-soft` (acceso principal al editor); «Datos» terciario compacto; duplicar y eliminar con `ui-accion` / `ui-accion-peligro`.
- **Asa de arrastre:** icono `ri-draggable` en `on-surface-muted`, `cursor-grab`. El hueco donde caerá el elemento (clase `arrastrando` de SortableJS) se pinta con contorno discontinuo `primary` sobre `primary-soft` (regla R-42).
- **Menú contextual:** `ui-menu` con `ui-menu-item`, `ui-menu-separador` y `ui-menu-item-peligro`. Es su primer uso en un módulo.
- **Barra de filtros:** buscador `ui-control-buscador`, estados con `ui-segmentado` (radios), «Sin capturas» como botón secundario compacto que pasa a `warning-soft` cuando está activo (`aria-pressed`).
- **Ayuda fija:** píldora en `surface` con filete y `shadow-ui-overlay`, centrada en el área de trabajo con las medidas del shell. Stitch la dibuja oscura en modo claro: no hay un token de superficie invertida y dos clases por modo irían contra D-02.

**Construcciones (fase 6.5.5)**

Sin patrones nuevos. Primer uso de `ui-insignia-error` (antes purgada por no usarse).

| Estado real (`BuildStatus` + avisos) | Insignia | Texto |
|---|---|---|
| `en_cola`, `construyendo` | `ui-insignia-info` con spinner | «En cola» / «Construyendo» |
| `fallida` | `ui-insignia-error` con icono | «Falló» (el motivo, en el título) |
| `lista` con avisos | `ui-insignia-aviso` con icono | «N avisos» |
| `lista` sin avisos | `ui-insignia-exito` con punto | «Sin avisos» |
| Archivo que ya no está | `ui-insignia` neutra | «Archivo borrado» / «Archivo depurado» (el nombre, tachado y atenuado) |

- **Celda de archivo:** `ui-icono-caja-md` con el icono del formato (PDF, ZIP, HTML), nombre en `font-ui-mono`, datos en `body-sm`; «Imágenes reducidas» en `primary-text`.
- **Proyecto y cliente:** nombre como enlace en `primary-text`; cliente con sus iniciales en mono, como Stitch.
- **Pestañas por formato:** `ui-pestanas` con icono por formato (sin puntos de color: el formato no es un estado) y «Con avisos» con icono en `warning`.
- **Selector de proyecto:** `ui-menu` con `ui-menu-item` de dos líneas; en celular se abre hacia la derecha para no salirse de la pantalla.
- **Lanzador:** resumen en `ui-tarjeta-interior`; impedimentos en `ui-aviso-error`, advertencias en `ui-aviso-aviso` con su lista desplazable, «Sin pendientes» en `ui-aviso-exito`, construyendo / en cola en `ui-aviso-info`, el aviso de `queue:work` como `ui-aviso-aviso` anidado, resultado en `ui-aviso-exito` con «Descargar»; formatos como tarjetas de opción; «Construcciones recientes» como lista con filetes y `ui-enlace`. El interruptor «Reducir las capturas grandes» sigue siendo `x-wire-toggle`, como en el paquete del cliente.
- **Aviso de la cola:** `ui-aviso-aviso` con `php artisan queue:work` en un `code` sobre `surface`.

**Cómo escribir (fase 6.5.6)**

Sin patrones nuevos. `ui-control-con-icono` acepta también `select`.

| Pieza | Página completa | Panel lateral |
|---|---|---|
| Contenedor | Índice, tip y artículo en `ui-tarjeta` | `surface`, filete `border`, `shadow-ui-overlay`, ancho máx. 520 px, a la izquierda |
| Título | `headline-lg` (R-36) con `ui-etiqueta` encima | `headline-md` con `ui-icono-caja-md` |
| Índice | Activo en `primary-soft` / `on-primary-soft` con barra `primary`; inactivo `on-surface-muted` | Selector en `surface-secondary`; lista en `ui-menu` / `ui-menu-item`, activo en `primary-soft`; números en mono |
| Celular | Selector `ui-control ui-control-con-icono` fijo bajo la barra, sobre `surface`, sin desenfoque | Ocupa todo el ancho |
| Acciones | Copiar enlace `ui-btn-secundario`, Abrir como panel y «Entendido» `ui-btn-primario` | Abrir en pestaña y cerrar `ui-btn-terciario ui-btn-icono`; anterior y siguiente `ui-btn-secundario ui-btn-icono` |
| Atajo | `kbd` del buscador (filete, `font-ui-mono`, `mono-sm`) | Igual |
| Velo | — | `bg-ui-overlay/20`, sin desenfoque (la mitad del velo de los modales) |

- **Sintaxis rápida:** tarjeta con nombre (o insignia) y explicación arriba, y lo que se escribe debajo en una caja `font-ui-mono` sobre `background`; icono de copiar a la derecha (`success` al copiar). Insignias de las notas con las rampas del sistema: consejo y comprobación `exito`, recuerda `info`, advertencia y pendiente `aviso`, detalle técnico neutra, para profundizar `marca`, paso importante `error`.
- **La guía** (`.documento`) conserva el aspecto del entregable en las dos vistas (R-45). En oscuro se ve sobre papel blanco por el puente, como antes.
- **Barras de desplazamiento** del cuerpo y del menú: `.barra-discreta`.

### 14.5 Lo que **no** se toca

- Los nombres por omisión de Tailwind: `rounded-*`, el espaciado, `font-mono` y la paleta `slate`/`indigo`.
- `oscuro-puente.css`.
- Todo lo que alcanza a `.documento`. Ver la regla R-08 en `REGLAS_IMPLEMENTACION.md`.

