# Editorial Sand: sistema de diseño del portal

> **Para qué sirve este documento:** es la fuente única de referencia visual del rediseño del portal de administración de Creador-Contenido. Todo cambio posterior se mide contra lo que dice aquí.
>
> **Alcance:** el portal de administración: shell, módulos, autenticación y perfil. **No** abarca el documento que se entrega al cliente: sus 7 estilos, `contenido.css`, la plantilla del PDF y el motor de construcción quedan fuera.
>
> **De dónde sale:** de `01-design-system/editorial_sand_design_system.md` y de los 87 HTML de Stitch de esta carpeta, contrastados entre sí y con el código actual. Fase 6.0, 27/11/2026.

**Estado (17/12/2026): definitivo.** El rediseño visual está concluido y aprobado por Alberto. **Editorial Sand — Professional Content Studio** es el Design System definitivo del portal y **Doc’s Studio** su identidad oficial. La referencia operativa es la sección 15 y las reglas de protección, la sección 16.

**Estado original:** las decisiones D-01 a D-12 están autorizadas (27/11/2026) y los fundamentos de la fase 6.2 ya existen en el código. La sección 14 dice cómo se escribe cada token en una vista.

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
- **De rol** (6.7.1, R-64): Administrador `ui-insignia-marca` con `ri-shield-user-line`; Creador (`ri-quill-pen-line`) y los roles personalizados (`ri-user-settings-line`) con `ui-insignia` neutra; «Sin rol» con borde discontinuo `border-ui-border-strong`, fondo transparente y `ri-forbid-line`. Nunca con los colores de estado. La cantidad de proyectos de un usuario es una insignia numérica neutra con «proyectos» en `sr-only`; para el administrador, el texto «Todos».
- **Cuenta protegida** (6.7.1.1, R-65): Super Admin con `ui-insignia-marca` y `ri-shield-star-line`, seguida de un candado `ri-lock-line` en `text-ui-primary` (caja de 24 px, `tabindex=0`, `role=img`, `aria-label` y `data-tip` «Cuenta protegida del sistema»). Nunca colores de error o aviso: protegida no es un problema. En el formulario, la sección B se reemplaza por `ui-aviso-info` con el escudo: «Cuenta protegida del sistema. El rol Super Admin no puede modificarse ni eliminarse desde el portal…».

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

### 8.5.1 Pantalla de autenticación de un solo paso (6.7.1.1)

«Establece tu contraseña» (`auth/establecer-contrasena`), primera pantalla de autenticación con Editorial Sand. **Desde la 6.7.5 usa la composición común de acceso (8.5.5)**; se conservan los textos, el aviso de vencimiento, el mostrar u ocultar y la falta de Livewire. Descripción original (6.7.1.1):

- Fondo `bg-ui-background`, contenido centrado de 28 rem como máximo (columna de lectura, no tope global), «Doc’s Studio» en `font-ui-display` sin logotipo.
- `ui-tarjeta` con icono de seguridad (`ri-shield-keyhole-line` sobre `primary-soft`), título `headline-md` y explicación `body-md` muted.
- Vencimiento con `ui-aviso-info`; errores con `ui-aviso-error` enfocable (`role=alert`) y, en cada campo, `ui-error` enlazado por `aria-describedby` y `aria-invalid`.
- Campos de contraseña `ui-control ui-control-con-icono` con botón `ui-accion` «Mostrar / Ocultar contraseña» (`aria-pressed`, `aria-controls`, `data-tip` y texto `sr-only` que cambian).
- Acción principal `ui-btn ui-btn-primario` a todo el ancho; «Cerrar sesión» como enlace de texto `text-ui-primary` bajo un separador.
- Sin Livewire ni Alpine (la página funciona con la restricción de R-67): el mostrar u ocultar es JavaScript propio de la página.

### 8.6 Modales

- **Velo:** ver la sección 6. **Panel:** fondo `surface`, filete `border`, `rounded-lg` (12 px), `max-height` de 90 vh con cuerpo desplazable.
- **Encabezado:** título en `headline-md` y subtítulo en `body-sm` en `on-surface-muted`. Botón de cerrar de solo icono, arriba a la derecha. Filete inferior.
- **Cuerpo:** apartados con letra (A, B, C…). Es el mismo patrón de `x-studio.seccion` que ya existe, así que **se conserva**.
  - Rótulo de letra: cuadro de 28 × 28 en `primary`, `rounded-sm`.
- **Pie:** filete superior. «Cancelar» (secundario) y la acción (primaria) a la derecha. A la izquierda puede ir una nota informativa.
- **Pestañas dentro del modal** (nuevo cliente, nuevo proyecto): fila de pestañas bajo el encabezado, igual que en las tablas.
- **Confirmación destructiva:** modal chico con icono en `error-soft`, título en forma de pregunta («¿Eliminar a …?»), consecuencia en `body-sm`, y los botones «Cancelar» y «Sí, eliminar» (destructivo).
- **Aviso de salida con cambios sin guardar** (6.6.8.1, ampliado en la 6.6.8.2, R-57 y R-59): el mismo diálogo de WireUI con icono de aviso, «Cambios sin guardar», «Si sales de esta página, perderás los cambios que todavía no has guardado.», «Seguir editando» (secundario, recibe el foco al abrir) y «Descartar y salir» (destructivo). Esc solo cierra el diálogo; al cerrarse, el foco vuelve a lo que se pulsó (en cerrar sesión, al botón del formulario). Las salidas del navegador usan la advertencia nativa, sin estilo propio.
- **Capas (verificado en la 6.6.8.2):** los modales bloquean el desplazamiento del cuerpo; el diálogo de salida queda encima de cajones y modales; el cajón de Capturas no es modal (sin velo, el editor sigue usable). Pendientes anteriores al rediseño: T-13 (foco al abrir por evento), T-26 (foco del panel de Cómo escribir) y T-47 (un Esc que cierra dos capas).

### 8.7 Paneles laterales

- **Derecho** (cómo escribir, capturas del proyecto): 420–460 px de ancho, a toda la altura, fondo `surface`, filete izquierdo. Encabezado fijo con título y cerrar; cuerpo desplazable.
- **Izquierdo en el editor** (índice del documento): 232–250 px de ancho, a toda la altura, fondo `surface`.
- **Menú de perfil:** menú desplegable bajo el avatar de la barra superior, con nombre, correo, «Perfil» y «Finalizar sesión».

- **Contenido de Cómo escribir** (6.6.8.3, R-60): el cuerpo de la guía, en el cajón y en la página completa, usa los tokens del portal aunque se dibuje con el motor del documento: barrita de los títulos y círculos de los pasos en `primary` (número en `on-primary`), viñetas en `primary`, enlaces en `primary-text`, código en línea y en bloque sobre `surface-secondary` con filete `border` y fuente mono, cabeceras de tabla en `surface-secondary` con texto `on-surface-muted`, filas alternas en `background`, notas con su rampa de estado (consejo y comprobación `success`, recuerda `info`, advertencia y pendiente `warning`, detalle técnico neutro, para profundizar `primary`, paso importante `error`). En oscuro el cuerpo no es papel blanco. Contraste verificado: texto ≥ 4,5:1 e iconos ≥ 3:1 en los dos modos.

### 8.8 Navegación

- **Menú lateral** (260 px): arriba, la marca del producto con `<x-marca variante="completa">` (6.7.7, §8.11): símbolo de 28 px y «Doc’s Studio» en `font-ui-display` (Playfair Display) 20 px, peso 500, con el apóstrofo tipográfico en `primary` (antes, en la 6.6.7, solo el nombre). Grupos con rótulo `label-sm` en versalitas y `on-surface-muted`: CONTENIDO, ENTREGA, AYUDA y ADMINISTRACIÓN.
  - **Elemento:** `label-lg`, `px-12 py-8`, `rounded-sm`, icono de 18 px.
  - **Elemento activo (6.6.7):** fondo `primary-soft`, texto `on-primary-soft`, peso 600 y línea vertical de 3 px en `primary` pegada a la izquierda (`::before`, con 6 px de aire arriba y abajo); `aria-current="page"`. Hover: `surface-secondary`.
  - **Pie:** tarjeta de usuario (avatar, nombre, insignia de rol y correo) y «Cerrar sesión» en `error`.
  - **Plegado** (68 px, 6.6.7; cabecera en la 6.7.7): arriba solo el **símbolo** de 32 px, centrado, enlace al Panel con nombre accesible «Doc’s Studio · Panel» y tooltip; el botón para desplegar pasa a la barra superior (Stitch `02-app-shell`, contraído). Un icono de 40 × 40 por categoría (Remix Icon local): Panel `ri-dashboard-line` (acceso directo), Contenido `ri-stack-line` (capas), Entrega `ri-box-3-line` (paquete), Ayuda `ri-book-read-line` (libro) y Administración `ri-shield-user-line` (administración y seguridad). La categoría con la página actual va en `primary-soft` con la línea de 3 px en el borde del menú.
  - **Menú flotante** (plegado): `ui-menu` de 240 px con posición fija, 10 px a la derecha del icono y alineado con su borde superior; si no cabe abajo, sube hasta dejar 8 px. Título de la categoría en `label-sm` versalitas y las opciones con icono y nombre completo, con el mismo tratamiento de activa que el menú abierto. Se abre al pasar el ratón (y sigue abierto al pasar del icono al menú), con clic (queda fijo) y con el teclado (Enter, Espacio, flecha abajo o derecha; flechas para recorrer, Esc o flecha izquierda para volver al icono). Se cierra al elegir, con Esc, al salir con el ratón, al llevar el foco a otro lado o con clic fuera. Uno a la vez. Se superpone al área de trabajo sin moverla. Las acciones directas muestran una etiqueta con su nombre al pasar el ratón o con el foco; no hay `title` nativos.
- **Barra superior** (52 px): con el menú plegado, el botón «Desplegar menú» (`ri-sidebar-unfold-line`, 6.7.7) y las migas de pan a la izquierda; la primera miga es «Doc’s Studio» (antes `APP_NAME`); a la derecha, buscador global (`Ctrl K`), campana, cambio de tema y avatar con menú.
- **Migas de pan:** `body-sm`. El último elemento en `on-surface` y los anteriores en `on-surface-muted`, separados por `ri-arrow-right-s-line`.
- **Pestañas:** subrayado de 2 px en `primary` en la activa; las demás en `on-surface-muted`.
- **Control segmentado** (Edición / Dividido / Vista previa): contenedor en `surface-secondary` con filete; la opción activa en `surface`, con filete y `rounded-xs`.

### 8.9 Avisos y notificaciones

- **Alerta en línea:** `p-12 rounded-sm`, fondo `*-soft`, texto `on-*-soft`, icono a la izquierda y acción opcional («Resolver») a la derecha.
- **Toast** (archivo 06 «biblioteca de notificaciones toast»): tarjeta en `surface` con filete, icono del estado en su color, título `title-sm`, texto `body-sm` y cerrar. Esquina inferior derecha. Se implementa **reestilizando `x-wire-notifications`, sin reemplazarlo**.
- **Progreso:** barra de 6 px en `surface-secondary` con el relleno en `primary`, y el porcentaje en `mono-sm`.
- **Estado vacío:** ver la tarjeta vacía en 8.4.
- **Esqueleto de carga:** barras `rounded-xs` en `surface-secondary`.
- **Notificaciones de construcciones (concepto aprobado por Alberto el 05/12/2026, T-48, se implementa en la fase 8.2):** la campana tendrá dos grupos.
  - **Procesos activos:** en cola, construyendo, espera prolongada, ejecución prolongada y posiblemente interrumpido. Se ven mientras no lleguen a un estado final.
  - **Actividad reciente:** lista, lista con avisos y fallida.
  - Cada elemento: icono, estado con texto, proyecto, formato, tiempo transcurrido, una descripción breve y acceso al detalle si hay permiso. Sin porcentajes de progreso.
  - Color por significado, con las rampas de estado y sus pares `*-soft` / `on-*-soft`, en claro y oscuro: `info` para lo normal (en cola, construyendo), `warning` para las demoras y lo posiblemente interrumpido, `success` para lo listo (lista con avisos: `success` con una insignia `warning` de avisos), `error` para lo fallido. El estado nunca depende solo del color (R-30).
- **Copiar al portapapeles** (6.6.8.3, R-62): el icono `ri-file-copy-line` pasa a `ri-check-line` en `success` con el texto «Copiado» durante 1,5 s; si falla, `ri-error-warning-line` en `error` y una línea «No se pudo copiar…» bajo el elemento. Tooltip «Copiar al portapapeles».

### 8.10 Tooltip

Fondo invertido (`surface` del modo contrario), `label-md`, `px-12 py-4`, `rounded-xs`.

**Implementación (fase 6.6.8.1).** Ni Alpine ni WireUI traen un tooltip, así que es propio y sin dependencias: `resources/js/tooltip.js` (importado en `app.js`) y la clase `.ui-tip` de `app.css`, fuera de `@layer` porque la pone el JavaScript (R-42).

| Aspecto | Regla |
|---|---|
| Uso | `data-tip="Texto"` en el elemento; `x-bind:data-tip` si el texto cambia (tema, plegar, vista previa). `data-tip-lado="top"` (por omisión), `bottom`, `right` o `left`. `data-tip-plegado`: solo con el menú lateral plegado en escritorio. `data-tip-siempre`: también con `aria-expanded="true"` (conmutadores que no abren un menú, como plegar el lateral) |
| Aspecto | Fondo `on-surface` y texto `surface` (invertido en los dos temas, solo tokens); Inter `label-md` (12 / 16, 500); `4px 8px`; radio de 6 px (decisión de Alberto, frente al `rounded-xs` de Stitch); sombra `--ui-shadow-overlay`; ancho máximo 18 rem. Contraste ≈ 14:1 en claro y en oscuro |
| Posición | Un solo elemento `role="tooltip"` colgado de `<body>` con posición fija y `z-index: 100`: ningún `overflow` lo recorta y queda encima de modales y cajones. A 6 px del elemento; si no cabe del lado pedido, usa el contrario, y nunca se acerca a menos de 8 px del borde de la ventana. No mueve el contenido |
| Aparición | Ratón: tras 400 ms. Foco del teclado (`:focus-visible`): tras 150 ms. El foco que deja un clic no lo muestra. Entrada de 120 ms en opacidad (sin animación con `prefers-reduced-motion`) |
| Desaparición | Al salir el puntero (con 100 ms de gracia para pasar al tooltip), al perder el foco, al hacer clic o pulsar Enter o Espacio, al desplazar, al cambiar el tamaño de la ventana y con Esc. Si lo abrió el foco del teclado, ese Esc solo lo cierra a él (el modal o el cajón se cierran con el siguiente); si lo abrió el ratón, Esc también cierra el modal o el cajón, como siempre. Tras un clic, el elemento no vuelve a sacarlo hasta que el puntero sale (aunque Livewire lo repinte debajo) |
| Táctil | Solo responde a `pointerType: mouse`: un toque nunca deja un tooltip colgado |
| Duplicados | Si el elemento conserva un `title`, se retira al pasar por encima. No hay tooltip en un botón con su menú o panel abierto (`aria-expanded="true"`, salvo `data-tip-siempre`) |
| Accesibilidad | El nombre accesible es el de siempre (texto, `sr-only` o `aria-label`). Mientras se ve, el elemento queda con `aria-describedby="ui-tip"` solo si el tooltip dice algo distinto del nombre |

**Dónde está (6.6.8.1):** shell (plegar y desplegar, notificaciones, tema, «Tu cuenta», y con el menú plegado: Panel, perfil y cerrar sesión), barra del editor y herramientas Markdown, índice, vista previa, variables, plantillas, Capturas, notas de revisión, el modal compartido (Cerrar) y el panel de Cómo escribir. Las categorías del menú plegado conservan su menú flotante (6.6.7) y no llevan tooltip. Pendientes: T-45.

---

### 8.5.2 Roles y permisos (6.7.2)

- **Tarjetas de rol:** el patrón de tarjeta de opción del formulario de Usuarios (radio `sr-only`, cuadro de icono de 36 px, `primary-soft` con filete `primary` y `ri-checkbox-circle-fill` al elegirla), con `ui-etiqueta` «Del sistema» o «Personalizado», una línea de qué significa el rol y el número de personas con icono. «Nuevo rol» es la misma tarjeta con filete discontinuo `border-strong`.
- **Cuenta Super Admin:** tarjeta informativa en `surface-secondary`, sin hover ni selección; `ui-icono-caja-md` con `ri-shield-star-line`, nombre en `font-ui-display`, insignia de marca «Cuenta protegida del sistema» con candado, icono enfocable con `data-tip` y la cuenta (nombre · correo) o «Todavía no hay una cuenta Super Admin». Sin colores de éxito, aviso ni error (R-71).
- **Matriz:** `ui-tarjeta` con encabezado `headline-md`, contador `ui-insignia` en `font-ui-mono` («n de 16 permisos»), cabecera de tabla en `surface-secondary` con `label-sm` en mayúsculas y casillas `ui-check`. Cada módulo es un botón con `data-tip` «Marcar o desmarcar toda la fila» (solo si es editable) y un contador por fila con icono y texto: completo `ui-insignia-marca` + `ri-checkbox-circle-line`, parcial `ri-indeterminate-circle-line`, vacío `ri-checkbox-blank-circle-line`.
- **Celular (< 640 px):** sin desplazamiento horizontal: cada fila muestra el módulo arriba y debajo sus 4 casillas en rejilla, cada una con su acción rotulada.
- **Solo lectura (Administrador):** `ui-aviso ui-aviso-info` con candado, casillas deshabilitadas y marcadas, filas deshabilitadas sin tooltip, sin «Valores sugeridos» ni «Eliminar rol».
- **Acciones:** «Valores sugeridos» terciario, «Eliminar rol» secundario (la confirmación lleva el peso destructivo, R-39) y «Guardar permisos» primario con `cargando`. «Cambios sin guardar» es `ui-insignia-aviso` con icono y texto.

### 8.5.4 Welcome (6.7.4)

- **Excepción tipográfica (R-75):** único H1 en Playfair Display 500, 34/40 → 44/50 (`md`) → 52/58 (`lg`) → 60/66 px (`xl`), tope 60 px; interletrado −0.5 a −1 px. Exclusiva de Welcome; en el resto rige R-36.
- **Encabezado:** 64 px, `border-ui-border`, contenedor `max-w-6xl` (1152 px). A la izquierda la marca «Doc’s Studio» como en el menú lateral (20/28, apóstrofo `text-ui-primary`); a la derecha el selector de tema (`ui-btn ui-btn-terciario ui-btn-icono`, `aria-pressed`, `data-tip`, luna / sol) y la acción de acceso (`ui-btn-primario`: «Iniciar sesión» o «Ir al panel»). Sin menú lateral, buscador ni campana.
- **Presentación:** insignia de marca «Espacio de trabajo interno», H1, párrafo en `on-surface-muted` (16/26 → 17/28), dos botones de 40 px (primario y secundario «Qué incluye»), nota de acceso en `body-sm`, y bajo un filete el bloque del emisor. A la derecha (debajo en celular), la ilustración: una `ui-tarjeta` con `shadow-ui-overlay`, barra de estructura, página con barras y una captura geométrica, y la fila «Se entrega como» con `ui-etiqueta`. Todo con tokens; decorativa (`aria-hidden`).
- **Emisor:** lámina `h-14 rounded-ui-md border-secondary-200 bg-secondary-50 px-3` (rampa fija de WireUI, igual en los dos temas, como la vista previa de Configuración) con el logotipo `h-10 w-auto max-w-[9rem] object-contain`; al lado, «Portal de documentación de» (`label-md`, muted) y el nombre (`title-md`, `[overflow-wrap:anywhere]`). Sin nombre ni logotipo, el bloque no aparece. Un logotipo con elementos blancos se pierde sobre la lámina: limitación de T-14 (7.0).
- **Secciones:** alternan `background` y `surface` con filete `border-ui-border`; antetítulo `label-md` en mayúsculas `text-ui-primary-text`, H2 `headline-lg`. Funciones en `ui-tarjeta` con `ui-icono-caja-md` (3 columnas en `lg`, 2 en `md`); pasos con filete superior de 2 px `border-ui-primary` y número en Playfair 22 px `primary-text`; formatos en `ui-tarjeta-interior` con `ui-icono-caja`; capas de apariencia en una `dl` de 4 columnas.
- **Pie:** `surface`, marca en Playfair 15 px, «Uso interno» y «© año empresa».
- **Movimiento:** solo `motion-safe:scroll-smooth`; sin animaciones de entrada, parallax ni desenfoques.

### 8.5.3 Configuración (6.7.3)

- **Pestañas:** `ui-pestanas` debajo del encabezado (Empresa, Correo SMTP), con icono, `aria-selected`, flechas, Inicio y Fin, y tabindex itinerante; un punto `bg-ui-error` con texto `sr-only` marca la pestaña con errores. `#correo` en la dirección abre la segunda.
- **Empresa:** una `ui-tarjeta` con secciones `x-studio.seccion` (A «Quién emite» con tarjetas de opción; B y C, una por empresa) separadas por un filete `border-ui-border`, y un pie con la nota y «Guardar cambios». La muestra del color capturado lleva el valor hexadecimal en texto (el color nunca va solo).
- **Logotipo:** vista previa de 112 px de alto (`object-contain`) sobre `secondary-50` o `secondary-900` según el control `ui-segmentado` «Fondo claro / Fondo oscuro»; insignia «Sin guardar» (`ui-insignia-aviso`) o «Guardado»; capa «Subiendo…» mientras sube; botones «Seleccionar / Cambiar imagen» (secundario), «Descartar selección» (terciario) y «Quitar logotipo» (terciario con texto de error); la ayuda dice los límites reales.
- **Correo:** una `ui-tarjeta` con el estado guardado en insignia (éxito, aviso o neutra), la casilla «Usar este correo» y tres secciones (Servidor y conexión, Autenticación, Remitente); la contraseña con «Contraseña configurada» (`ui-insignia` con candado) y el botón de mostrar como `ui-accion` con `data-tip` y `aria-pressed`. Debajo, otra tarjeta «Prueba de envío» con el resultado en un `ui-aviso` de estado (éxito, aviso o error) y el detalle técnico plegado, y el aviso informativo «Destinatarios de alertas».
- **Modos de cifrado (6.7.3.1):** el select dice «STARTTLS obligatorio» y «TLS implícito» (sin puerto en la etiqueta, para que quepa en la columna estrecha) con la ayuda corta «Siempre cifrado y con el certificado verificado.»; debajo de la sección A, una nota a todo el ancho con `ri-shield-check-line` explica los dos modos (con el puerto habitual como referencia) y que sin cifrado no se elige en el portal. STARTTLS nunca se presenta como opcional.
- **Resultado de la prueba (6.7.3.1):** estados aceptado (con «Conexión: <modalidad>, certificado verificado»), sin configurar, **«Envío cancelado por seguridad»** (`ui-aviso-error` con `ri-shield-cross-line`: sin STARTTLS, TLS fallido o certificado), autenticación, conexión y error. El «Detalle técnico» es un `<details>` con una lista `dl` de pares en `flex flex-wrap gap-x-2` (Categoría, Código SMTP, Etapa, Seguridad y, si no está ya arriba, Qué hacer); nunca el mensaje del transporte. Contraste del detalle medido: 8,7:1 en claro y 8,8:1 en oscuro. En la 6.7.3.1a, «Envío cancelado por seguridad» también cubre «El servidor SMTP no permite establecer la conexión cifrada requerida» (EHLO rechazado sin TLS), con el mismo `ui-aviso-error`; sin cambios visuales.
- **Celular:** las secciones pasan a una columna; los botones de guardar ocupan el ancho.

### 8.5.5 Pantallas de acceso (6.7.5)

Login, recuperar, restablecer, dos pasos, confirmar contraseña y contraseña provisional comparten `layouts/guest` y `components/authentication-card` (R-76). Referencia: Stitch `12-welcome-y-autenticacion/` (inicio de sesión claro y oscuro, solicitar restablecimiento, establecer nueva contraseña).

- **Composición (≥ 1024 px):** rejilla `45fr / 55fr`. Izquierda, `aside` en `surface-secondary` con `border-r border-ui-border`: marca arriba, ilustración de hojas y frase al centro (máx. 30 rem), emisor y nota «Uso interno» abajo. Derecha, `main` en `surface`: marca (invisible en escritorio, ocupa su lugar) y selector de tema arriba; bloque del formulario `max-w-[420px]` centrado en vertical con `my-auto`; pie con «© año empresa · Doc’s Studio» y «Volver al inicio». Sin alturas fijas ni `overflow-hidden`: con poco alto la página se desplaza.
- **Celular y tableta (< 1024 px):** solo `main`. Marca y selector arriba, el formulario primero; la frase compacta va **debajo** del formulario, tras un filete. Decisión: el formulario tiene prioridad (en 390 × 844 el campo de correo queda en la primera pantalla y con el teclado virtual el campo enfocado se puede ver).
- **Marca:** «Doc’s Studio» en `font-ui-display` 500, 22/28 en el panel y 20/28 en celular, apóstrofo `text-ui-primary`, enlace a `/`.
- **Frase (`components/acceso/frase`):** `figure > blockquote > p` en Playfair 500, 22/32 (26/36 desde `xl`), 17/26 compacta; comillas decorativas `text-ui-primary` con `aria-hidden`; `figcaption` en Inter `label-md` muted con el autor y la obra en `<cite>`, o la firma «Reflexiones de Doc’s Studio». Sin `role` ni `aria-live`.
- **Ilustración:** hojas superpuestas con `ui-surface`, `ui-background`, `ui-border`, `shadow-ui-card` y el icono `ri-quill-pen-line`; decorativa (`aria-hidden`), sin datos ni elementos enfocables.
- **Emisor:** lámina `h-12 rounded-ui-md border-secondary-200 bg-secondary-50 px-3` (fija en los dos temas, como Welcome) con el logotipo `h-8 w-auto max-w-[8rem] object-contain`; al lado «Portal de documentación de» (`label-md` muted) y el nombre (`title-sm`, `[overflow-wrap:anywhere]`). Sin nombre ni logotipo no aparece; un archivo inexistente cuenta como «sin logotipo».
- **Título:** H1 único en Inter `headline-lg`, descripción `body-md` muted; icono opcional en un cuadro de 40 px `rounded-ui bg-ui-primary-soft text-ui-on-primary-soft` (dos pasos, confirmar, provisional).
- **Campos (`components/acceso/campo`):** `ui-label` (+ `ui-label-requerido`), `ui-control h-11` con icono a la izquierda; contraseña con botón `ui-accion` a la derecha (`type="button"`, `aria-pressed`, `aria-controls`, `data-tip` y texto `sr-only` «Mostrar / Ocultar contraseña», `ri-eye-line` / `ri-eye-off-line`); error `ui-error` con `aria-invalid` y `aria-describedby`; ayuda `ui-ayuda`. Botón principal `ui-btn ui-btn-primario` a todo el ancho, 44 px.
- **Avisos (`components/acceso/aviso`, `acceso/errores`):** `ui-aviso-exito` / `-info` con `role="status"`; `ui-aviso-error` con `role="alert"`, `tabindex="-1"` y foco al cargar. El resumen de errores lista los mensajes de Fortify tal cual.
- **Estados de la recuperación (6.7.5.1).** Sin componentes nuevos ni colores nuevos: (1) **respuesta neutra**, `x-acceso.aviso tipo="info"` con `data-respuesta-neutra`, el texto «Si existe una cuenta asociada a este correo, recibirás un enlace…» y la línea «Revisa también tu carpeta de correo no deseado. El enlace caduca y solo sirve una vez.» (informativo, nunca «éxito»: no promete un envío); (2) **validación** del correo, el resumen de errores y el error del campo de siempre; (3) **límite**, `x-acceso.aviso tipo="error" icono="ri-time-line"` con `data-limite` y «Has realizado demasiadas solicitudes. Espera un momento antes de intentarlo nuevamente.» (respuesta 429); con el límite visible no se muestra el aviso neutro ni se enfoca el campo. Restablecer usa el mismo aviso de límite. Verificado en claro, oscuro y 390 px.
- **Tema:** `partials/tema-inicial` en el `<head>` antes de `@vite` (sin destello) y `components/selector-tema` (`ui-btn-terciario ui-btn-icono`, luna / sol, `aria-pressed`), los mismos que Welcome.
- **Movimiento:** sin animaciones propias; con «reducir movimiento» no queda ninguna animación activa (comprobado en el navegador).

### 8.5.6 Perfil y avatares (6.7.6)

Referencia: Stitch `13-perfil` (información personal, sesiones) y `12-…/actualizar_contrase_a`, `autenticaci_n_de_dos_factores`.

- **Composición:** encabezado de módulo (H1 `headline-lg` «Perfil», R-36, y una línea `body-md` muted). Debajo, en `lg` y más, dos columnas: navegación interna `ui-tarjeta` de 280 px, fija al desplazarse (`sticky`), y una columna de contenido de **820 px como máximo**, alineada a la izquierda (en 4K no se estira). En celular y tableta, la navegación va arriba y sus enlaces forman una fila que se desliza (sin barra, la sección activa se desplaza a la vista).
- **Navegación interna:** resumen de la cuenta en `ui-tarjeta-interior` (avatar `md`, nombre `title-sm` truncado, rol en la insignia de marca del menú lateral, correo `body-sm` muted) y un enlace por sección con icono Remix: `ri-user-3-line` Información personal, `ri-lock-password-line` Contraseña, `ri-shield-keyhole-line` Verificación en dos pasos, `ri-macbook-line` Sesiones del navegador. Activo: `primary-soft` / `on-primary-soft` y `aria-current="true"`. Una sección a la vez (Alpine), con ancla en la dirección (`#informacion`, `#contrasena`, `#dos-pasos`, `#sesiones`); al cambiar, el foco pasa a la sección. Solo hay entradas para funciones activas (sin «Eliminar cuenta» ni API).
- **Tarjeta de sección (`x-perfil.tarjeta`):** `ui-tarjeta` con cabecera (icono en `ui-icono-caja-md`, título `title-md`, descripción `body-sm` muted, borde inferior), cuerpo con 24 px entre bloques y pie opcional en `ui-background` con borde superior: estado a la izquierda (insignias), acciones a la derecha.
- **Información personal:** foto en avatar `lg` (64 px) con «Seleccionar nueva fotografía» (`ui-btn-secundario`, `ri-upload-2-line`) y «Quitar foto» (terciario en color de error, como «Quitar logotipo»); mientras sube, un spinner sobre el círculo; foto elegida: vista previa en el mismo círculo, insignia «Sin guardar» y el nombre del archivo; ayuda con formatos y tamaño. Nombre y correo en dos columnas desde `md` (`ui-label` con asterisco, `ui-control`, `ui-error` con icono y `aria-invalid`). Pie: «Cambios sin guardar» (insignia de aviso, `wire:dirty`) o «Guardado» (insignia de éxito, al guardar) y «Guardar cambios» (primario, `ri-check-line`, spinner mientras guarda).
- **Contraseña:** tres `x-acceso.campo` con botón de mostrar u ocultar (6.7.5), columna de 448 px como máximo; ayuda «Mínimo 8 caracteres.» (la regla existente). Pie: «Contraseña actualizada» y «Guardar contraseña».
- **Verificación en dos pasos:** frase de estado `title-sm` y una insignia con texto e icono (no solo color): «Desactivada» neutra (`ri-shield-line`), «Pendiente de confirmar» de aviso (`ri-time-line`), «Activada» de éxito (`ri-shield-check-line`). Configuración: aviso informativo, **QR sobre lámina clara fija** (`bg-secondary-50`, `border-secondary-200`, 184 px, sin filtros ni inversión, también en oscuro), clave de configuración en `font-ui-mono` dentro de `ui-tarjeta-interior` y campo del código en monoespaciada. Códigos de recuperación: aviso de aviso (`ri-key-2-line`) y lista en dos columnas en `font-ui-mono`. Pie: «Cada acción pide tu contraseña.» y las acciones (Activar primario; Cancelar secundario y Confirmar primario; Mostrar o Regenerar códigos secundario; Desactivar destructivo).
- **Sesiones:** lista en `ui-tarjeta-interior` con separadores; por sesión, caja de icono de 40 px (`ri-computer-line` o `ri-smartphone-line`), «Sistema · Navegador» `title-sm`, IP en `font-ui-mono text-ui-mono-sm` y, en la actual, insignia de éxito «Este dispositivo» y «Activa ahora»; en las demás, «Última actividad: …». Sin sesiones: `ui-vacio`. Pie: aviso de que se pedirá la contraseña y «Cerrar las demás sesiones» (primario).
- **Modales de Jetstream (`modal`, `dialog-modal`, `confirms-password`):** el aspecto de `x-studio.modal`: velo `ui-overlay` al 40 %, caja `ui-surface` con borde, radio `lg` y sombra de capa, centrada; cabecera `headline-md` con borde, cuerpo `body-md` muted, pie con los botones a la derecha (secundario y primario). Campo de contraseña con mostrar u ocultar; Escape y el velo cierran; el foco queda dentro (`x-trap`). Solo los usa Perfil (y las pantallas apagadas de API y de eliminar la cuenta).

#### Avatar (`<x-avatar>`, `.ui-avatar`) — T-52

Círculo con borde `ui-border`; con foto, la foto tal cual (`object-fit: cover`, sin filtros); sin foto, hasta dos iniciales (`App\Support\Iniciales`: dos primeras palabras sin partículas cortas en minúscula, acentos admitidos) en `primary-soft` / `on-primary-soft` con peso 600; con el nombre vacío, `ri-user-3-line`. Nunca el correo. Tamaños: `xs` 28 px (barra superior), `sm` 32 px (menú lateral), `md` 40 px (resumen de Perfil, Usuarios), `lg` 64 px (foto de Perfil). Decorativo (`aria-hidden`) porque el nombre va al lado; el botón de cuenta lleva `aria-label`. Un archivo de foto inexistente cuenta como «sin foto». Es el único avatar de persona del portal: los logotipos de clientes siguen con `ui-identidad`.

### 8.11 Marca del producto, favicon, títulos y páginas de error (6.7.7)

Referencias: Stitch `00-identidad-visual` (marca en la cabecera del menú), `02-app-shell` (expandido y «marca compacta» contraída) y la marca aprobada de Welcome (R-75) y acceso (R-76).

- **Marca oficial:** «Doc’s Studio», con apóstrofo tipográfico (’), en `font-ui-display` (Playfair Display) 500 y el apóstrofo en `primary`. No se usan variantes («Docs Studio», «DOCS STUDIO», «Creador-Contenido»…). Es la marca del producto: no es `APP_NAME`, ni la empresa emisora, ni la identidad de un documento (R-79).
- **Símbolo:** cuadro de esquinas `rounded-sm` (6 px) en `primary` con el libro abierto de Remix Icon (`ri-book-open-line`, dibujo local en SVG) en `on-primary`. Es el de Stitch; no hay otro. Contraste del dibujo: blanco sobre `#82734F` (claro) y `#171614` sobre `#C7B58A` (oscuro), ≥ 4,5 : 1.
- **Componente `<x-marca>`:** `palabra` (solo el nombre; las clases de tamaño las pone quien lo usa, para conservar Welcome y acceso tal como se aprobaron), `completa` (símbolo de 28 px + nombre 20 px, `gap` 10 px: menú lateral abierto y menú del celular, páginas de error) y `simbolo` (32 px, nombre accesible obligatorio: menú plegado). Con `href` es un enlace con foco visible (`box-shadow` en `primary`). Clases `.ui-marca`, `.ui-marca-simbolo(-md)`, `.ui-marca-nombre`.
- **Dónde va cada variante:** menú abierto y celular, `completa`; menú plegado, `simbolo`; Welcome y acceso, `palabra` (sin cambios visuales); barra superior: no repite la marca, solo la primera miga en texto. La empresa emisora sigue debajo de la marca en Welcome y acceso, nunca en su lugar.
- **Favicon:** el símbolo como icono (`public/favicon.svg` con versión para barras oscuras, `favicon.ico` de 16/32/48 px y `apple-touch-icon.png` de 180 px), declarado una sola vez por `partials/favicon` en App Shell, acceso, Welcome y errores. Nunca el logotipo de la empresa.
- **Títulos del navegador:** «Sección | Doc’s Studio» (`App\Support\Identidad::titulo`): «Panel», «Clientes», «Proyectos», «Construcciones», «Usuarios», «Roles y permisos», «Configuración», «Cómo escribir contenido», «Perfil», «Iniciar sesión», «Recuperar contraseña»…; con contexto: «Nombre del proyecto», «Contenido · Proyecto», «Editar · Página» (la parte variable se recorta a 60 caracteres). Welcome conserva «Doc’s Studio · Documentación con propósito». La vista previa del documento lleva el título del documento (identidad documental).
- **Páginas de error** (`resources/views/errors`): 403, 404, 419, 429, 500, 503 y genéricas 4xx/5xx. Fondo `background`; marca `completa` enlazada al inicio; tarjeta `surface` con borde y radio `md`: «Error N» en `ui-mono-sm` versalitas muted, título `headline-lg`, mensaje `body-md` muted y acciones «Ir al inicio» (primario) y «Volver» (secundario). Tema con `portal-tema`. Sin base de datos, sesión, Livewire ni configuración institucional; si los estilos compilados faltan, un estilo mínimo en línea con los tokens como respaldo.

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
  - Con variables, la mayoría desaparece y `oscuro-puente.css` se puede retirar al final. **Retirado en la 7.0** (§15.6): de él solo siguen tres reglas, ahora en `app.css`.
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

**7.0 (T-15):** punto de corte `3xl` = 2200 px (4K a 100 % y 2560 a 150 %). Se aplica pantalla por pantalla, nunca como ancho máximo global; ver §15.11.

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
| Menú lateral | `layouts/includes/admin/sidebar.blade.php` | 260 / 68 px, `surface` con filete. **Desde la 6.6.7:** identidad «Doc’s Studio» en Playfair Display (sin logotipo) y una sola definición de navegación (`$grupos`, R-55) para la forma abierta y la plegada. Rótulos `label-sm` en versalitas. Elemento de 36 px (40 × 40 plegado), `label-lg`, icono de 18 px. Activo en `primary-soft`, peso 600 y línea de 3 px en `primary`; hover en `surface-secondary`. Plegado: un icono por categoría con menú flotante (§8.8); los nombres quedan `sr-only`. Pie con avatar, nombre, rol en `primary-soft` y «Cerrar sesión» en `error` |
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
| `ui-identidad-persona` (6.7.1) | Modificador de `ui-identidad`: círculo; la foto llena el círculo tal cual (`object-fit: cover`, sin relleno ni fondo ni filtros); sin foto, las iniciales con los tokens de siempre | Usuarios (columna «Usuario»). Una persona no es un cliente: el círculo evita confundir una foto con un logotipo. La foto solo se pinta si existe (R-63) |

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

**Editor (fase 6.6.1: barra de trabajo y superficies)**

Sin patrones nuevos.

| Pieza | Patrón |
|---|---|
| Barra de trabajo | `surface`, filete `border`; título `headline-md`, número en `font-ui-mono` atenuado; sección · categoría en `ui-etiqueta`; referencia en `font-ui-mono` `mono-sm` |
| Estado del guardado | «Guardado»: `ui-insignia` neutra con `ri-checkbox-circle-line` en `success`. «Sin guardar»: `ui-insignia-aviso` con punto |
| Estado de publicación | «Publicada»: `ui-insignia-exito` con punto. «Borrador»: `ui-insignia-aviso` con punto (como en la estructura) |
| Acciones | `x-button` secundario (Ver en el documento, Datos de la página) y primario con `cargando="guardar"` (Guardar) |
| Paneles | Índice y escritura en `surface`; columna de la vista previa en `surface-secondary`; filetes `border` |
| Cajón del índice (< 1280 px) | `shadow-ui-overlay`; velo `bg-ui-overlay/40` sin desenfoque |

**Editor (fase 6.6.2: árbol de navegación)**

Sin patrones nuevos. Navegación compacta: sin tarjetas ni bordes por fila; la jerarquía sale de la sangría, la guía vertical y la tipografía.

| Nivel | Fila | Texto y señales |
|---|---|---|
| Encabezado | — | «Estructura» `label-sm` mayúsculas atenuado; versión `ui-etiqueta` mono; buscador `ui-control-buscador` con icono |
| Sección | `rounded-ui-sm`, hover `surface-secondary` | `title-sm`: la actual en `on-surface`, las demás `on-surface-secondary` medio; chevron y conteo mono atenuados |
| Categoría / «Sin categoría» | Sangría con guía `border-ui-border` | `label-lg` `on-surface-secondary`; carpeta abierta o cerrada; «N pág» `label-md` atenuado |
| Página | `rounded-ui-sm`, hover `surface-secondary` | `body-sm`; número mono atenuado |
| Página activa | `primary-soft` + barra `primary` a la izquierda | `on-primary-soft` medio, lápiz; `aria-current="page"` |
| Borrador | — | Punto `warning` con `title` y texto «Borrador» para lectores de pantalla |
| Foco | Anillo `primary` interior (no se sale de la columna) | — |
| Pie | Variables sobre `surface-secondary` (popover `ui-menu`); «Ir a la estructura completa» atenuado | — |

**Editor (fase 6.6.3: área de escritura)**

Sin patrones nuevos.

| Pieza | Patrón |
|---|---|
| Barra de herramientas | `surface` con filete inferior; botones `ui-btn-terciario ui-btn-compacto` con las medidas de siempre (32 px de alto, 28 px de ancho mínimo, icono 16 px con `[&>i]:text-base`, R-40); separadores `bg-ui-border` de 20 px; nombre accesible en `sr-only` y `title` |
| «Insertar una nota» | Un botón en la barra, después de «Enlace a otra página»; menú `ui-menu` de 288 px con cabecera `label-sm` y `ui-menu-item` de dos líneas (icono, tipo, ayuda). En celular el menú se alinea con la barra (`sm:relative`) para no salirse |
| Contador de notas de revisión | `ui-insignia-aviso` compacta dentro del botón |
| Vista previa (mostrar/ocultar) | Mismo botón, con `aria-pressed` |
| Plantillas (página vacía) | Franja `surface-secondary`; texto `label-md`; botones `ui-btn-secundario ui-btn-compacto` con su descripción en `title` |
| Textarea | `bg-transparent` (toma la superficie de la sección y queda fuera de la regla de campos del puente), `font-ui-mono` 13 px / 22 px, texto `on-surface`, placeholder `on-surface-muted`, selección `primary-soft`, sin anillo de foco (es el panel entero), `.barra-discreta` |
| «Hay que revisar» | `ui-aviso ui-aviso-aviso` como franja del panel (`block`, sin esquinas ni bordes laterales, R-41), icono `warning`, máx. 160 px con desplazamiento |
| Barra de estado | `surface-secondary` con filete superior; `label-md` normal atenuado (la mono de Stitch es más ancha y partía la barra); «N por revisar» en `on-warning-soft` con punto `warning`, «Sin avisos» con punto `success` |

**Editor (fase 6.6.4: vista previa)**

Sin patrones nuevos. Estructura (R-48):

```
section[aria-label="Vista previa"]  (surface-secondary, x-show="conVista")
├─ cabecera                          (surface, filete inferior)
└─ contenedor desplazable            (overflow-y-auto, p-4 / sm:p-6; sin cambios)
   └─ marco del portal               (max-w-3xl | max-w-[390px], mx-auto, rounded-ui-lg,
      │                               border-ui-border, shadow-ui-card, transición del ancho)
      └─ article.documento           (style del estilo, bg-white, !p-6 / sm:!p-8, rounded-[11px])
```

| Pieza | Patrón |
|---|---|
| Título | Ojo en `primary-text`, «Vista previa del contenido» en `title-sm` (6.6.4.1; antes «Así lo verá el cliente»). La vista previa comprueba la maquetación del contenido, no la apariencia del estilo: para eso está «Ver documento» |
| «Con variables aplicadas» | `ui-insignia-marca` (≥ 1536 px, solo con variables) |
| Capturas | `ui-btn-terciario ui-btn-compacto` de 32 px con icono y texto |
| Ancho de la vista previa | `ui-segmentado` con `p-0.5` (34 px, el alto de siempre), botones `role="radio"` de 28 px con `aria-checked`; la opción elegida va en `surface` con sombra (no solo color) |
| Abrir en otra pestaña | Botón de herramienta de la barra de escritura |
| Mensaje de página vacía | Sobre el papel: `var(--doc-tenue)`, el color tenue del propio documento |

#### Editor · cajón de Capturas (6.6.5)

Gaveta fija a la derecha (`max-w-md`, 448 px; ancho completo en celular), z-50, **sin velo ni desenfoque** y sin atrapar el foco: el texto sigue a la mano.

| Pieza | Patrón |
|---|---|
| Cajón | `bg-ui-surface`, `border-l border-ui-border`, `shadow-ui-overlay` (la misma del panel de Cómo escribir) |
| Encabezado | Título `headline-md` (18 px), ayuda `body-sm` en `on-surface-muted`; cerrar con `ui-btn ui-btn-terciario ui-btn-icono` (36 px) |
| Búsqueda y Subir | `ui-control ui-control-buscador ui-control-con-icono` (36 px) y `ui-btn ui-btn-primario` sobre la `label` del `input type=file` (foco con `has-[:focus-visible]:ring-*`); «Subiendo…» con el giro de siempre, sin porcentajes |
| Zona de la rejilla | Superficie del cajón, `p-4`, `.barra-discreta`; dos columnas con `gap-3` como antes |
| Tarjeta | `rounded-ui-lg border border-ui-border bg-ui-background`; al pasar el ratón o con el foco dentro, borde `ui-primary` (sin sombra) |
| Miniatura | `h-28 object-cover` como antes (sin recortes nuevos ni filtros), fondo `surface-secondary` mientras carga, filete inferior. PDF: icono en un recuadro `surface` de 40 px |
| Nombre y datos | Nombre en `font-ui-mono mono-sm` con `truncate`; peso y ancho en `body-sm` muted, `tabular-nums` |
| Insertar | Toda la tarjeta es el botón (`aria-label="Insertar nombre en el texto"`); su pie muestra siempre «+ Insertar» (28 px, borde `ui-border`, `label-md`) |
| Eliminar | `ui-accion ui-accion-peligro` de 28 px en la esquina inferior derecha, fuera de la miniatura, siempre visible, `aria-label="Eliminar nombre"` (R-50) |
| Confirmación | Diálogo de WireUI con `icon: error` y aceptar `negative` (R-39) |
| Vacío | Recuadro discontinuo `border-ui-border-strong` sobre `bg-ui-background`, icono en `surface-secondary`, texto `body-sm` muted |
| Pie | `bg-ui-background`, filete superior, `body-sm` muted, `tabular-nums` |

#### Editor · barra de la vista previa (6.6.6)

`[container-type:inline-size]` en la barra; las piezas aparecen con variantes `[@container(min-width:…)]`, según el ancho de la barra y no el de la ventana.

| Pieza | Patrón | Desde |
|---|---|---|
| Ojo | `primary-text` | 520 px |
| «Maquetación orientativa» | `body-sm` muted con filete vertical `ui-border` delante | 830 px |
| Estilo | `ui-insignia` neutra con `ri-palette-line`: «Estilo: Nombre» (`data-estilo`) | 660 px |
| Información | `ui-accion` de 28 px con `aria-expanded` y `aria-controls`; el panel es `.ui-menu` (`p-3`, `body-sm`, ancho 320 px, dentro de la barra), se cierra con clic fuera o Esc (devuelve el foco) | siempre |
| «Con variables aplicadas» | `ui-insignia-marca` | 990 px |
| «Capturas» | Texto visible solo desde 470 px; debajo, solo el icono (nombre en `sr-only` y `title`) | — |

#### Editor · notas de revisión (6.6.6)

| Pieza | Patrón |
|---|---|
| Modal | `x-studio.modal` compartido, sin cambios (2xl) |
| Nueva nota | `ui-tarjeta-interior p-4`: `textarea.ui-control` (con `aria-invalid` y `ui-error` enlazado), `ui-check` «Ver también las resueltas», `ui-btn-primario` «Agregar nota» |
| Encabezado de la lista | `label-md` («Pendientes» / «Todas las notas») y `ui-insignia-aviso` con punto y el número |
| Nota | `<article class="ui-tarjeta p-3">` (resuelta: fondo `background`): `ui-identidad-sm` con la inicial, autor `label-md`, fecha `<time>` `body-sm` muted, estado con texto (`ui-insignia-aviso` «Pendiente» o `ui-insignia-exito` «Resuelta por …»), texto `body-md` con `whitespace-pre-line break-words` (resuelta: muted y tachado) |
| Acciones | `ui-accion` (resolver / volver a abrir) y `ui-accion ui-accion-peligro` (eliminar), siempre visibles, con `aria-label` que nombra la nota («Eliminar la nota de …») |
| Confirmación | Diálogo de WireUI `icon: error`, aceptar `negative` (R-39, R-52) |
| Vacío | Recuadro discontinuo `border-ui-border-strong` sobre `background`, icono en `surface-secondary`, texto `body-md` |
| Pie | `ui-btn ui-btn-secundario` «Cerrar» |

#### Editor · variables del proyecto (6.6.6)

En el menú, nombre y valor llevan `min-w-0 truncate` y el botón un `title` con el nombre completo: un nombre largo ya no desborda el menú.

#### Editor · historial de la página (6.6.7)

| Pieza | Patrón |
|---|---|
| Modal | `x-studio.modal` compartido, sin cambios (5xl) |
| Lista de versiones | `nav` «Versiones anteriores» sobre `background/40` con filete; cada versión es un botón `rounded-ui-sm` con fecha en `font-mono mono-sm` y autor `body-sm` muted. Elegida: `primary-soft`, filete `primary/30`, fecha en `on-primary-soft` 600 y `aria-current`. Restauración: icono `ri-arrow-go-back-line` en `warning` y el texto «· restauración» |
| Resumen | `ui-insignia-exito` «+N» y `ui-insignia-error` «−N» en `font-mono`, con «agregadas» / «quitadas» en `sr-only` |
| Diferencias | Bloque `font-mono mono-sm` sobre `background` con filete. Agregada: `success-soft` / `on-success-soft` y signo +. Quitada: `error-soft` / `on-error-soft`, signo − y tachado (`decoration-ui-error/60`). Omitidas: `surface-secondary`. Cada línea lleva «Agregada:», «Quitada:» u «Omitidas:» en `sr-only`. Contraste: 8,33 / 8,69 en claro y 8,28 / 8,76 en oscuro |
| Leyenda | «Con + y en verde lo que se agregó después; con −, tachado y en rojo lo que se quitó.» (el signo va en `success` / `error`) |
| Restaurar | `x-button` secundario con icono y carga; abre la confirmación (R-56): sin cambios pendientes, `icon: warning` y «Sí, restaurar»; con cambios sin guardar, `icon: error`, aceptar `negative` «Descartar cambios y restaurar» |
| Vacío e idéntico | `ui-vacio` con recuadro discontinuo `border-ui-border-strong` |
| Pie | `x-button` secundario «Cerrar» |

#### Editor · aviso de salida con cambios sin guardar (6.6.8.1)

| Pieza | Patrón |
|---|---|
| Diálogo | El de WireUI ya reestilizado (`x-wire-dialog`), abierto desde el navegador con `window.$wireui.confirmDialog` |
| Contenido | Icono de aviso (`warning`), título «Cambios sin guardar», texto «Si sales de esta página, perderás los cambios que todavía no has guardado.» |
| Acciones | «Seguir editando» (secundaria) y «Descartar y salir» (`negative`, en `error`, R-39) |
| Teclado | Esc o la X equivalen a «Seguir editando»; mientras está abierto, Esc no llega a los cajones ni al índice. El foco vuelve al enlace |

#### Mensajes de validación de archivos (6.6.6.1)

Sin patrones nuevos: los motivos de `ContenidoReal` («El archivo no es una imagen PNG, JPG, GIF o WebP válida.», «La imagen está dañada o incompleta.», «El archivo no es un PDF válido.», «El documento de Word es demasiado grande al descomprimirlo.»…) salen por el canal que ya usaba cada pantalla: `ui-error` bajo el campo (logos, foto de perfil), `ui-aviso-error` (Importar desde Word) o la notificación «No se pudo subir» (Capturas).

### 14.5 Lo que **no** se toca

- Los nombres por omisión de Tailwind: `rounded-*`, el espaciado, `font-mono` y la paleta `slate`/`indigo`.
- `oscuro-puente.css`.
- Todo lo que alcanza a `.documento`. Ver la regla R-08 en `REGLAS_IMPLEMENTACION.md`.

---

## 15. Referencia definitiva tras el cierre visual (fase 7.0)

**Aprobada por Alberto el 17/12/2026**, con la validación visual de la 7.0 y el cierre del rediseño.

> Resumen operativo para desarrollos futuros. Los valores viven en `resources/css/app.css` y `tailwind.config.js`; las secciones 1–14 explican de dónde salen. Si algo de aquí contradice un informe histórico, manda esta sección.

### 15.1 Identidad

- Producto: **Doc’s Studio** (apóstrofo tipográfico), `<x-marca>` en sus variantes `completa`, `simbolo` y `palabra`; símbolo de Stitch (cuadro `primary`, libro abierto en `on-primary`). Ver §8.11 y R-79.
- La marca no sale de `APP_NAME`, de la empresa emisora ni de los documentos. Títulos «Sección | Doc’s Studio» (`App\Support\Identidad`).
- Favicon local (SVG con versión oscura, ICO, apple-touch-icon). Sin manifiesto de aplicación.

### 15.2 Paleta y tokens

- Paleta Editorial Sand de §2 sin cambios: tokens `--ui-*` (tríos RGB) en `:root` y redefinidos en `.dark`. En Tailwind, colores `ui-*` (`bg-ui-surface`, `text-ui-on-surface-muted`…); rampas `primary`, `secondary`, `positive`, `negative`, `warning`, `info` solo para WireUI y para superficies fijas.
- Tokens de accesibilidad (§12): `border-strong` y `primary-text`.
- **Nuevos en la 7.0, fijos en los dos temas** (no se redefinen en `.dark`): `--ui-logo-lamina` (#FAF8F4), `--ui-logo-lamina-borde` (#EAE6DE), `--ui-logo-lamina-oscura` (#211F1C) y `--ui-logo-lamina-borde-oscura` (#3B3730). Son tonos de la rampa `secondary` que ya usaban Welcome, el acceso y Configuración; no son una paleta nueva.
- **Colores sueltos permitidos** (inventario de la 7.0, `herr/sueltos.sh`): el papel blanco de la vista previa del editor (`bg-white` en `.documento`), los valores de color de marca que captura Configuración y las vistas de funciones de Jetstream apagadas (§15.13). Ninguna otra vista activa usa colores de la paleta de Tailwind, blanco/negro fijos ni hexadecimales.

### 15.3 Tipografía, iconografía, espaciado y radios

- Inter (interfaz), Playfair Display 500 (titulares editoriales y marca) y JetBrains Mono 500 (datos), locales con `@fontsource`. Escala `ui-*` de §3; R-36, R-75 y R-76.
- Remix Icon local (`public/assets/remix-icon`). Ningún otro juego de iconos. Iconos decorativos con `aria-hidden`; botones de solo icono con texto oculto o `aria-label`.
- Espaciado y radios de §4 y §5 (`rounded-ui-*`). Sombras solo en capas flotantes (§6).

### 15.4 Superficies y jerarquía

`background` (fondo del portal) → `surface` (tarjetas, tablas, modales, menús) → `surface-secondary` (paneles interiores, filas activas) → `primary-soft` (seleccionado). Se separan con filete `border`, no con sombras. Igual en oscuro.

### 15.5 Componentes definitivos

| Necesidad | Componente / clase | Notas |
|---|---|---|
| Botón | `<x-button variante="primario\|secundario\|terciario\|destructivo">` | Sin `variante` = primario (7.0; antes índigo de Jetstream). `compacto`, `icono`, `cargando`, `href` |
| Acción de fila | `.ui-accion`, `.ui-accion-peligro` | Siempre visibles (7.0: sin atenuar al 60 %, por contraste) |
| Campo | `<x-studio.campo>`, `.ui-control`, `.ui-label`, `.ui-check`, `.ui-ayuda`, `.ui-error` | El `id` del campo y del control coinciden (etiqueta asociada) |
| Tabla | rappasoft con `EstiloDeTabla` (`.ui-tabla`) | Selector de filas con nombre accesible («Filas por página», 7.0). T-12 sigue: CSS acotado a `.ui-tabla` |
| Modal | `<x-studio.modal>` sobre `x-wire-modal` | 7.0 (T-13): foco al primer control al abrir, vuelve al que lo abrió al cerrar |
| Confirmación | `$this->dialog()->confirm()` (servidor) o `$wireui.confirmDialog()` (Alpine, cuando la acción es de Jetstream) | Destructivas: `color: 'negative'`, «Cancelar» |
| Menú | `.ui-menu`, `.ui-menu-item`, `.ui-menu-separador` | Esc lo cierra; foco visible |
| Tooltip | `data-tip` (y `data-tip-lado`, `-plegado`, `-siempre`) | 7.0 (T-45): ya ninguna vista activa usa `title` como ayuda |
| Aviso en línea | `.ui-aviso` + `-info`, `-exito`, `-aviso`, `-error` | Icono y texto, nunca solo color |
| Aviso de Jetstream | `<x-banner>` | 7.0: tokens semánticos, icono, «Cerrar aviso»; va al principio del contenido |
| Avatar | `<x-avatar>` (R-78) | Foto o iniciales locales |
| Identidad de la cuenta | `<livewire:identidad-de-cuenta lugar="lateral\|boton\|menu\|perfil">` | 7.0 (T-63): se redibuja con `refresh-navigation-menu` |
| Logotipos | `.ui-identidad` + `data-lamina-logo` + `img[data-logo]`; `.ui-lamina-logo` | 7.0 (T-14), §15.8 |
| Marca | `<x-marca>` | §8.11 |

### 15.6 Temas

- Una sola preferencia: `localStorage('portal-tema')` = `claro` | `oscuro`, aplicada antes de pintar (sin parpadeo). Sin preferencia: claro.
- `oscuro-puente.css` **retirado en la 7.0**. Una sonda (`herr/sonda70.py`) quitó sus 214 reglas del CSSOM en 46 estados del portal en modo oscuro (pantallas, modales, cajones, menús y pestañas): solo cambiaban `input.sr-only` invisibles. Siguen, en `app.css` y en el mismo lugar de la cascada: `.dark { color-scheme: dark }`, `.dark .documento` (papel blanco) y su relleno.

### 15.7 Capas, foco y Esc

- Un Esc cierra **una** capa (T-47, `resources/js/capas.js`): primero el diálogo de WireUI, luego el modal de WireUI de arriba (los `persistent` no se cierran), luego cajones y menús. Si un tooltip se abrió con el teclado, el primer Esc solo lo oculta (§8.10).
- Modales: foco dentro al abrir y de vuelta al cerrar (T-13). Cómo escribir (velo y `aria-modal`): foco atrapado con `x-trap` y de vuelta al cerrar (T-26).
- Lanzador de construcción: el resultado se desplaza a la vista al aparecer (T-24; sin animación con `prefers-reduced-motion`).

### 15.8 Logotipos institucionales y de clientes (T-14)

- Van sobre una **lámina de logotipo** fija (clara en los dos temas). Si el logotipo es claro y tiene transparencia (luminancia media ≥ 0,8 de los píxeles visibles), la lámina pasa a oscura. Lo decide `resources/js/logos.js` en el navegador, sin tocar el archivo, sin filtros ni inversión ni recorte, y sin campos nuevos en la base.
- Dónde: Clientes (lista y ficha), Proyectos (columna Cliente), Welcome y acceso (empresa emisora). Configuración conserva su selector «Fondo claro / Fondo oscuro» y empieza en la lámina que usará el portal.
- Logotipo con fondo propio: lámina clara. Sin logotipo o con el archivo perdido: iniciales (`AlmacenDeLogos::urlSiExiste`).
- **Límite conocido:** un logotipo claro **sin** transparencia (fondo blanco pintado) se queda en la lámina clara: es correcto, ya trae su fondo. Un logotipo de tonos medios con transparencia se ve en la clara.
- Documentos: sin cambios (T-58 sigue fuera).

### 15.9 Avisos y estados

Semánticos `success`, `warning`, `error`, `info` con su `*-soft` (§2.3). Carga: icono `ri-loader-4-line animate-spin` y texto. Deshabilitado: `disabled` y opacidad del componente. Vacío: icono en caja, título y una línea. El color nunca va solo.

### 15.10 Avatares y cuenta

`<x-avatar>` para todos (R-78). En el marco, el nombre, la foto o las iniciales se actualizan al guardar Perfil sin recargar (T-63). «Quitar foto» pide confirmación (T-64).

### 15.11 Distribuciones responsivas y 4K (T-15)

| Ancho | Regla |
|---|---|
| < 1024 | Menú en cajón; una columna |
| 1024–2199 | Lo de §11 |
| ≥ 2200 (`3xl`) | **Panel:** Avance y Proyectos recientes lado a lado (5/12 y 7/12). **Configuración:** datos de la empresa en 4 columnas. **Listados:** a todo lo ancho (las tablas aprovechan el espacio). **Perfil:** navegación 280 px + contenido hasta 820 px (aprobado en la 6.7.6). **Welcome y acceso:** composición aprobada, sin estirar. **Editor:** a todo lo ancho, como estaba |

Sin ancho máximo global. Revisado a 320, 375, 390, 768, 1024, 1280, 1440, 1920, 2560 y 3840 px, en claro y oscuro.

### 15.12 Accesibilidad

- Referencia WCAG 2.2 AA. **Comprobación parcial, no una declaración de conformidad:** axe-core 4.14 (reglas A y AA de 2.0, 2.1 y 2.2) en 29 pantallas y estados × 2 temas, sin infracciones; más las pruebas de teclado y foco de la 7.0 (Tab, Mayús+Tab, Esc, foco atrapado y devuelto) y los contrastes de §12.
- Lo que axe no evalúa (orden de lectura con lector de pantalla real, sentido de los textos, zoom del sistema al 400 %) no se probó.

### 15.13 Excepciones justificadas

| Qué | Por qué se queda |
|---|---|
| `bg-white` del papel en la vista previa del editor | Es el papel del documento (6.6.4) |
| Valores de color en Configuración | Son datos de marca que captura la persona |
| Vistas de funciones de Jetstream apagadas (`auth/register`, `auth/verify-email`, `terms`, `policy`, `api/*`, `profile/delete-user-form`) y sus componentes (`input`, `label`, `checkbox`, `input-error`, `secondary-button`, `danger-button`, `validation-errors`, `confirmation-modal`, `form-section`, `action-section`, `section-title`, `section-border`, `authentication-card-logo`) | No se muestran (funciones apagadas: registro, verificación, términos, API, eliminar cuenta). Se conservan porque Jetstream las usaría si una función se activara; activarla requiere rediseñarlas antes (T-59) |
| Miniaturas JPG en Capturas (T-35) | Se guardan como JPG por espacio; cambiarlo toca el almacenamiento (fuera de lo visual). **Decisión de Alberto (17/12/2026): pasa a la 8.0 como mejora de baja prioridad** |
| Barra de desplazamiento discreta (T-31) | 8 px en el índice y el textarea del editor, aprobada en la 6.6.2/6.6.3; en Windows deja unos 9 px más de ancho útil, sin pérdida medida. **Decisión visual aprobada (Alberto, 17/12/2026)** |
| CSS de rappasoft acotado a `.ui-tabla` (T-12) | Evita publicar sus vistas; revisar al actualizar el paquete. **Solución técnica justificada (Alberto, 17/12/2026)** |
| Sin zoom propio en la vista previa (T-32) | El zoom del navegador y la vista computadora/celular bastan. **Mejora opcional futura, no defecto (Alberto, 17/12/2026)** |
| Metadatos C2PA en `public/favicon.svg` del equipo | Procedencia agregada por la copia; el dibujo es el mismo. **Se conservan (Alberto, 17/12/2026)**; la prueba de identidad se adaptará en la 8.0 (PLAN) |

## 16. Estado definitivo y protección del diseño (17/12/2026)

**Cierre.** Alberto validó visualmente la 7.0 en su equipo y dio por concluida y aprobada la etapa completa de rediseño
visual (fases 6.0 a 7.0). Desde ese momento, este documento es la **referencia visual definitiva** para las fases
siguientes.

**Se conservan como definitivos:**
- la identidad visual y la marca Doc’s Studio (§8.11, §15.1, R-79);
- la paleta Editorial Sand y sus tokens `ui-*` (§2, §15.2);
- los temas claro y oscuro (§10, §15.6);
- la tipografía y la iconografía Remix local (§3, §7, §15.3);
- el App Shell (§8, §15.5);
- los componentes reutilizables (§15.5);
- las distribuciones responsivas, de 320 a 3840 px (§11, §15.11);
- la independencia del motor documental: los estilos de los entregables no forman parte de este sistema;
- las reglas permanentes de REGLAS_IMPLEMENTACION.

**Excepciones aceptadas:** las de §15.13.
- T-12: solución técnica aceptada.
- T-31: decisión visual aceptada.
- Los metadatos C2PA del favicon se conservan.
- T-32 es una mejora opcional futura, no un defecto.
- T-35 es una mejora de baja prioridad para la 8.0.

**Toda funcionalidad nueva** (R-81):
1. usa los tokens existentes, sin colores ni medidas sueltas;
2. reutiliza los componentes aprobados antes de crear uno;
3. respeta la identidad Doc’s Studio y sus capas (R-79);
4. funciona en claro y en oscuro;
5. conserva el comportamiento responsivo de 320 a 3840 px;
6. respeta las reglas permanentes;
7. mantiene la independencia de los documentos generados.

**No se inician rediseños generales.** Un cambio sustancial de la identidad o del Design System (paleta, tipografía,
marca, App Shell, componentes base o tokens) necesita la autorización expresa de Alberto. Un token o componente nuevo
que las funciones futuras necesiten de verdad se propone, se justifica y se documenta aquí antes de usarlo.

**Qué no cubre el cierre:** la validación funcional (inventario consolidado de pendientes en PLAN, 17/12/2026) y la
preparación para producción (INSTALACION §7).

**Mecanismos de regresión (8.0.1).** Sin cambiar el diseño, las pruebas vigilan lo aprobado: `tests/Navegador/`
(identidad y marca abierta y plegada, títulos, favicon, temas sin destello, matrices de anchos de 320 a 3840 px sin
desborde en acceso, Perfil y el marco, capas y foco, lámina de logotipos, axe-core opcional) y, en PHPUnit, la identidad
del favicon contra el símbolo aprobado (`FaviconSeguroTest`). No hay comparación de capturas píxel a píxel del portal:
`galeria70` quedó archivada como herramienta de evidencias. Guía: `docs/pruebas/GUIA_DE_PRUEBAS.md`.

