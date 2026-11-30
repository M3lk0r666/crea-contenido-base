# Progreso del rediseño Editorial Sand

> Registro persistente para retomar el trabajo en cualquier sesión. **Se actualiza al cierre de cada sesión** (regla R-31).
>
> Al empezar una sesión nueva:
>
> 1. Leer este archivo.
> 2. Leer `REGLAS_IMPLEMENTACION.md`.
> 3. Leer la fase en curso en `PLAN_IMPLEMENTACION.md`.
> 4. Verificar la rama y el estado del repositorio.

## Estado actual

| | |
|---|---|
| **Fase en curso** | 6.3 terminada el 29/11/2026. **Esperando la validación de Alberto.** La 6.4 no está autorizada |
| **Rama** | `crea-contenido` |
| **Último commit** | `1d9a880` «nuevo diseño etapa 6.1 y 6.2 ok» (hecho por Alberto). Los cambios de la 6.3 están **sin commit**, junto con trabajo propio de Alberto que también está sin commit y se conservó |
| **Pruebas** | Antes de la 6.3: 453 pasan, 10 se omiten (1 361 aserciones) · Después: **453 pasan, 10 se omiten (1 361)** |
| **Compilación** | `npm run build` ✔ (en la copia aislada) |

## Decisiones

Autorizadas por Alberto el 27/11/2026.

| # | Decisión | Resuelta | Dónde quedó |
|---|---|---|---|
| D-01 | Playfair Display y JetBrains Mono locales con `@fontsource`; Inter sigue como principal | ✔ | `package.json`, `app.css` (solo `latin-500`), `font-ui-display`, `font-ui-mono` |
| D-02 | Variables CSS semánticas, sin duplicar clases para claro y oscuro | ✔ | `app.css` (`:root` / `.dark`) |
| D-03 | Prefijo `ui-` | ✔ | `tailwind.config.js` |
| D-04 | Menú lateral de 260 / 68 px | ✔ como token | `w-ui-sidebar`, `w-ui-sidebar-plegado`. Se aplica en la 6.4 |
| D-05 | Un nivel de sombra para superpuestos | ✔ como token | `shadow-ui-overlay`, `shadow-ui-card` |
| D-06 | Encabezados de tabla en mayúsculas de oración | ✔ aplicado | `EstiloDeTabla` (6.3.4) |
| D-07 | Botones y campos de 36 px, con variantes compactas | ✔ como token | `h-ui-control` |
| D-08 | `border-strong` | ✔ | `ui-border-strong` (claro `#8F8778`, oscuro `#736B5E`) |
| D-09 | Área de trabajo fluida; topes de lectura solo donde tengan sentido | ✔ | Se aplica en la 6.4 |
| D-10 | Retirar Line Awesome si no tiene dependencias | ✔ retirado | `layouts/admin.blade.php` |
| D-11 | Publicar solo las vistas indispensables de rappasoft | ✔ aplicado | No hizo falta publicar ninguna (6.3.4, riesgo T-12) |
| D-12 | Posponer toda funcionalidad nueva | ✔ | — |

**Aclaraciones de alcance de Alberto (27/11/2026):**

- Los HTML de Stitch son referencia visual.
- Los PNG son las funciones que hay que conservar.
- `00-identidad-visual` es exploratoria.
- Las pantallas sin referencia se resuelven con los patrones compartidos.
- Se conservan las tipografías de documento que ya existen en el código.
- No hay registro público.
- No se tocan el motor de construcción ni los 7 estilos.
- No hay más dependencias que las dos fuentes.

## Bitácora

### 27/11/2026: fases 6.1 y 6.2

#### Fase 6.1: validación previa

1. **Rama:** `crea-contenido` ✔.
2. **Estado:** solo `docs/redesign-editorial-sand/` sin seguimiento. Ningún archivo con seguimiento modificado y ningún `.lock` en `.git`. Git se consultó solo en lectura con `--no-optional-locks`.
3. **Decisiones:** registradas arriba.
4. **Aislamiento del entorno de pruebas:**
   - Las pruebas y las capturas se hicieron en una **copia aislada** del código, en el entorno de Claude:
     - instalada con `composer install` (el `composer.lock` no cambió) y `npm ci`;
     - base de datos **SQLite** propia, sembrada con los *seeders* del proyecto y 5 páginas de demostración;
     - colas en `sync`.
   - No tuvo ningún contacto con la base **MySQL `crea_contenido`** ni con el XAMPP de Alberto.
   - **En la máquina de Alberto:** `phpunit.xml` fuerza `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`, y no hay caché de configuración (`bootstrap/cache/` solo tiene `packages.php` y `services.php`). Así que `php artisan test` tampoco toca su MySQL. Ver la regla R-28.
   - *Nota:* para que `composer install` corriera en la copia hubo que omitir `ext-bcmath`, que el entorno de Claude no tiene. No afecta a las pruebas.
5. **Pruebas, línea base:** **407 pasan, 10 se omiten** (1 226 aserciones, ~15 s).
   - Las 10 omitidas prueban funciones de Jetstream desactivadas: API (3), registro (2), verificación de correo (3) y eliminación de cuenta (2).
   - El conteo de 409 que dio la fase 6.0 era aproximado; el real es 417.
6. **Capturas «antes»:** 84 en `docs/redesign-editorial-sand/_capturas/6.1-antes/`.
   - **Pantallas (19):** welcome, login, recuperar, restablecer, panel, clientes, expediente del cliente, proyectos, expediente del proyecto, contenido, editor, construcciones, cómo escribir, usuarios, roles, configuración (empresa y correo), perfil y vista previa del entregable.
   - **Variantes:** cada una en claro y oscuro, a 1440 y a 390 px.
   - **WireUI:** el modal del lanzador, el botón, el toast y el diálogo, en claro y oscuro a 1440 px.
   - Página de página completa, formato WebP. Sin errores de JavaScript.
7. **Cambios inesperados:** ninguno.

**Correcciones al inventario que salieron de ejecutar el aplicativo:**

- El login **ya tiene** «Volver al inicio» y el aviso de que las cuentas las crea el administrador.
- «Eliminar cuenta» está **desactivada** en Jetstream, así que sale del inventario.

#### Fase 6.2: tokens y fundamentos

**Archivos del aplicativo modificados** (5, todos los cambios de esta fase):

| Archivo | Cambio |
|---|---|
| `resources/css/app.css` | Importa Playfair Display 500 y JetBrains Mono 500 (subconjunto latino). Bloque `@layer base` con `:root` y `.dark`: los 58 valores de Stitch (29 tokens por modo) como tríos RGB `--ui-*`, más 2 tokens de accesibilidad (`border-strong`, `primary-text`), 2 sombras y el velo |
| `tailwind.config.js` | Colores `ui-*` sobre las variables, con soporte de opacidad. `font-ui-display`/`font-ui-mono`. 12 tamaños `text-ui-*`. Radios `rounded-ui-*`. `shadow-ui-*`. Medidas (`h-ui-control`, `w-ui-sidebar`, `*-ui-topbar`) y duraciones. Rampas de 11 tonos para `primary`, `secondary`, `positive`, `negative`, `warning` e `info` (WireUI) y su color `background` del anillo de foco. **No se reescribió ningún nombre por omisión de Tailwind** |
| `package.json` | `@fontsource/playfair-display` y `@fontsource/jetbrains-mono` (^5.3.0) |
| `package-lock.json` | Las dos entradas nuevas. Comprobado con `npm ci` |
| `resources/views/layouts/admin.blade.php` | Deja de cargar `line-awesome.min.css`, con un comentario Blade que explica por qué. Los archivos siguen en `public/assets/lineawesome/` |

**No modificados (comprobado):** las vistas (sin reemplazos masivos de clases), `oscuro-puente.css`, `resources/deliverable/**`, `resources/views/deliverable/**`, rutas, base de datos, configuración y PHP.

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` | ✔ Sin errores. Las fuentes salen en `public/build/assets` (`woff2` de 22–23 KB cada una) |
| Pruebas después | ✔ **407 pasan, 10 se omiten**, idéntico a la línea base |
| Fuentes locales | ✔ El navegador carga Inter 400–700, Playfair Display 500, JetBrains Mono 500 y Remix sin **ninguna** petición externa |
| Opacidad | ✔ `bg-ui-primary/60` da `rgba(199,181,138,0.6)` en oscuro (= `#C7B58A` al 60 %). Página de prueba temporal, que ya se borró |
| Diferencia del CSS compilado (antes y después, regla por regla) | 0 reglas quitadas. Las nuevas son solo las 2 `@font-face` y `:root`; las otras 5 vienen de vistas compiladas del entorno de captura, no de este cambio. De las **1 339 reglas cambiadas**, todas son utilidades de las rampas de WireUI (más su `soft-scrollbar`) o las variables de `.dark`. **Ninguna** toca `.documento`. Ninguna vista propia usa esas rampas |
| Capturas después frente a antes | 86 en `_capturas/6.2-despues/` (las 84 + 2 de la página de tokens) |
| ↳ Diferencias de WireUI (esperadas) | Botón «Nuevo usuario», toast, diálogo de confirmación, «Roles y permisos» (botón `flat`) |
| ↳ Diferencias de datos, no de diseño | Tiempos relativos del panel, contenido, proyectos y proyecto («hace 48 segundos» frente a «hace 6 minutos») y la lista de sesiones del perfil, que crece con cada corrida de capturas |
| ↳ Sin ningún cambio | Todo lo demás: el editor con su vista previa y la vista previa del entregable, por ejemplo |
| Documento entregable | ✔ HTML construido antes y después **idéntico** (sin contar las fechas) y PDF **idéntico página por página** (8 de 8, comparadas como imagen) |
| Contraste | Medido con WCAG 2.1. Paleta y rampas en `DESIGN_SYSTEM.md` §12 y §14 |

**Decisiones técnicas tomadas en esta fase:**

- **Tríos RGB en las variables**, para que Tailwind 3.4 admita opacidad con `<alpha-value>`.
- **Rampas de WireUI fijas** (no cambian con `.dark`): WireUI ya elige otro tono en oscuro con sus propias clases `dark:`. En `secondary`, los tonos 100–300 y 700–950 son exactamente las superficies y filetes de Stitch de cada modo, y el 500 de cada familia es su color base.
- **`primary-text`, un token agregado.** `primary` como texto no alcanza AA sobre `background` (4.09), `surface-secondary` (3.74) ni `primary-soft` (3.80). Desde ahora: `primary` para rellenos y `primary-text` para texto de marca.
- **Solo el subconjunto latino de las fuentes nuevas** (500): cubre el español y evita cargar cirílico, griego y vietnamita.

**Hallazgos para la 6.3:**

- **T-09.** `oscuro-puente.css` repinta en oscuro todo `input`/`select`/`textarea` sin `bg-transparent`, y le gana a `bg-ui-surface`. Se resuelve sin tocar el puente (ver la regla R-27). *Corrección de la 6.3: su regla pesa (0,2,1), no (0,1,1).*
- **T-10.** Los botones `flat` de WireUI quedan con poco contraste en oscuro. Es anterior a este cambio: 3.2 → 3.1:1.

**Estado de git en la máquina de Alberto al cerrar:** se ve en el reporte de entrega. Lo esperado:

- 5 archivos modificados: `package.json`, `package-lock.json`, `resources/css/app.css`, `resources/views/layouts/admin.blade.php` y `tailwind.config.js`;
- `docs/redesign-editorial-sand/` sin seguimiento.

**Pasos que tiene que dar Alberto:** `npm install` (baja las dos fuentes), `npm run build` y `php artisan view:clear`.

**Recomendaciones para la 6.3:**

1. **Empezar por la base de los formularios.** Crear la clase `ui-control` en `@layer components` con el selector de T-09 y probarla en oscuro antes que nada: de ella dependen `x-studio.campo` y los `x-input` de Jetstream.
2. **Luego `x-studio.modal`/`seccion`/`campo`.** Son 11 vistas con unos 75 usos y validan juntos el modal, los campos y los botones.
3. **Un botón propio** (`x-ui.boton` o clases `ui-btn-*`) con las variantes de §8.1. Así se reemplazan los 12 `x-wire-button` (5 `flat` y 7 `primary`) y se cierra T-10. Requiere confirmar si se crea un componente nuevo (regla R-15: hay casos en más de dos vistas).
4. **`EstiloDeTabla`** con D-06. Revisar qué piezas de rappasoft siguen en índigo y gris; publicar solo esas (D-11) y anotarlas en la sección siguiente.
5. **Los componentes de Jetstream:** 20 archivos chicos.
6. **Capturas de cada modal y tabla** en claro y oscuro, comparadas contra `6.2-despues`.

### 29/11/2026: fase 6.3, componentes compartidos

**Antes de empezar (verificado):**

- Rama `crea-contenido`, último commit `1d9a880`. Sin `.lock` de git y sin caché de configuración.
- Había trabajo de Alberto **sin commit** (33 entradas: emisores, autor del proyecto, plantillas, correo, pruebas nuevas, «Claude outputs»…), incluido un cambio en `components/studio/modal.blade.php` (el `py-6` pasó a un div interior). **Se conservó todo**: ningún archivo suyo se tocó, salvo ese modal, donde su cambio sigue igual.
- Pruebas en una copia aislada con SQLite propio (`migrate:fresh --seed` + contenido de demostración). **No se usó la base operativa.** Línea base: 453 pasan, 10 se omiten, 1 361 aserciones.
- 152 capturas «antes» (19 páginas y 17 modales/avisos, en claro y oscuro, 1440 y 390 px) y el entregable HTML y PDF de antes.
- **Corrección de la 6.1/6.2:** las capturas `cliente-*` de `_capturas/6.1-antes` y `6.2-despues` eran páginas 404: la ruta usa el identificador (`/admin/clientes/uacm`), no el número. En la 6.3 ya se capturó bien.
- **Corrección de T-09:** la regla de campos del puente pesa (0,2,1), no (0,1,1) como se anotó en la 6.2. Corregido en el plan y en R-27.

#### 6.3.1 Campos (T-09)

- Clases nuevas en `app.css`: `ui-control` (+ `ui-control-con-icono`, `ui-control-con-prefijo`, `ui-control-error`), `ui-check`, `ui-label`, `ui-label-requerido`, `ui-ayuda`, `ui-error`.
- Selector `:is(:root, .dark) :is(input, select, textarea).ui-control` (0,2,1): gana al puente y a `@tailwindcss/forms` sin tocar ninguno. Es opcional por clase: un campo sin la clase no cambia (verificado en la página de prueba: el campo «viejo» sigue con el fondo del puente en oscuro).
- Estados verificados en claro y oscuro: normal, hover, foco, error, deshabilitado y solo lectura, en texto, contraseña, número, correo, área de texto y selector; casilla y radio con marcada, deshabilitada y deshabilitada marcada.
- En oscuro `primary` es claro, así que la palomita y el punto del radio van en `on-primary` (SVG propio).
- `x-studio.campo` usa las clases en su input predeterminado, su etiqueta, ayuda y error. Los controles que cada vista pone en el slot **no se migraron** (sería migrar los módulos): siguen con sus clases.

#### 6.3.2 Modal, apartado y campo

- `x-studio.modal`: panel `surface` con filete, `rounded-ui-lg`, `shadow-ui-overlay`, `max-h-[90vh]`; título `headline-md`, subtítulo `body-sm`; cerrar como `x-button` terciario de solo icono; pie con filete superior.
- Velo: `blurless` y `overlay` al 40 %, con una regla acotada a los modales que contienen `.ui-modal` (`[wireui-modal]:has(> div > .ui-modal)`). Los modales de WireUI que no son `x-studio.modal` no cambian.
- `x-studio.seccion`: letra en 28 × 28 `primary`, título `title-md`, descripción `body-sm`.
- Se conservan abrir, cerrar (X, Esc, clic en el velo), eventos, `wire:model`, foco y teleport: es el mismo `x-wire-modal` por debajo. Probado con el modal de usuario.
- **Modales que siguen en `x-wire-modal-card`** (no heredan; riesgo T-04, para su módulo): `livewire/builds/launcher`, `livewire/projects/duplicar`, `livewire/content/traer-paginas`, `livewire/paquete/constructor`. Sus botones sí se migraron (6.3.3).

#### 6.3.3 Botones (T-10)

- **Se amplió el `x-button` de Jetstream** en lugar de crear uno nuevo (era el único botón propio, y ya lo usan autenticación y perfil).
  - Sin `variante` es idéntico al de antes: mismo marcado, clases y `type="submit"`. Por eso login, recuperación, perfil y confirmación de contraseña no cambian (capturas idénticas al píxel).
  - Con `variante` (`primario`, `secundario`, `terciario`, `destructivo`) más `compacto`, `icono`, `etiqueta`, `cargando` y `href` es el botón de Editorial Sand. Detalle en `DESIGN_SYSTEM.md` §14.4.
- Los **12 `x-wire-button`** se cambiaron uno por uno (5 `flat` → terciario, 7 `primary` → primario), con iconos de Remix equivalentes:

| Vista | Botón | Icono | Comportamiento conservado |
|---|---|---|---|
| `admin/users/index` | Roles y permisos | `ri-shield-check-line` | enlace a `admin.roles.index` |
| `admin/users/index` | Nuevo usuario | `ri-add-line` | `$dispatch('usuario-crear')` |
| `livewire/builds/launcher` | Descargar | `ri-download-2-line` | enlace de descarga |
| `livewire/builds/launcher` | Cerrar | — | `close`, deshabilitado mientras corre `construir` |
| `livewire/builds/launcher` | Construir ahora | `ri-box-3-line` | `wire:click="construir"`, spinner, `:disabled`, textos de carga |
| `livewire/content/traer-paginas` | Cancelar / Traer a esta sección | — / `ri-file-copy-line` | `close` / `wire:click="traer"` + carga |
| `livewire/paquete/constructor` | Descargar / Cerrar / Construir el paquete | `ri-download-2-line` / — / `ri-archive-line` | enlace / `close` / `construir`, etiqueta según `$enMarcha`, `:disabled` |
| `livewire/projects/duplicar` | Cancelar / Duplicar | — / `ri-file-copy-line` | `close` / `wire:click="duplicar"` + carga |

- Ya no queda ningún `x-wire-button` en las vistas.
- Probado en el navegador: el enlace de roles, abrir y cerrar el modal de usuario, cancelar y duplicar un proyecto (creó la copia y llevó a su ficha), y construir el documento desde el lanzador (aparece «Descargar»).
- **Cambio menor, sin función nueva:** traer páginas, construir el paquete y duplicar ahora muestran el spinner mientras corre su método (antes solo se deshabilitaban). Es el estado de carga de §9.
- `x-secondary-button` y `x-danger-button` **no se tocaron**: solo los usan perfil y la API (desactivada).

#### 6.3.4 Tablas

- `EstiloDeTabla` pasado a tokens: contenedor, encabezados en mayúsculas de oración (D-06) con `label-md`, filas, celdas, buscador (`ui-control ui-control-buscador`), «por página» y píldoras de orden y filtro en `primary-soft`.
- El trait agrega la clase `ui-tabla` al contenedor del componente (con el mismo `id` que el paquete pone por omisión).
- **La tabla de usuarios no usaba el trait**: se le agregó (`use EstiloDeTabla` y la llamada en `configure()`), para que las 4 tablas se vean igual. Solo clases.
- Lo que el paquete deja fijo se pinta con CSS acotado a `.ui-tabla` (botón «Filtros» y su contador, la «x» del buscador, etiquetas y selectores de filtros, «Mostrando n resultados», paginación y tabla vacía). **No se publicó ninguna vista** (D-11; ver la sección «Vistas de rappasoft publicadas»).
- Rayado de filas (`tr.rappasoft-striped-row`) en tokens.
- **No se tocaron** consultas, columnas, `setAdditionalSelects`, filtros, orden ni exportación.
- Probado: orden, búsqueda con y sin resultados, filtro por cliente, paginación (página 2 de 15 usuarios temporales, que se borraron después) y foco del teclado.
- Los usuarios tenían «Acciones» alineado a la izquierda: se agregó `justify-end` en su parcial, como en las otras tres.
- **No se activó** el marcador de carga del paquete: sería una función nueva.

#### 6.3.5 Jetstream

- **Decisión:** solo se amplió `x-button` (6.3.3), sin cambiar su aspecto por omisión. Los demás componentes de Jetstream (`input`, `label`, `checkbox`, `form-section`, `dialog-modal`…) **se dejaron igual**: hoy solo los usan autenticación y perfil, y su diseño no se cambia en esta fase. Reestilizarlos ahora mezclaría piezas de arena con la tarjeta índigo del login.
- Contratos verificados: `x-button` sigue con `type="submit"` por omisión y pasa todos los atributos (`wire:click`, `wire:loading.attr`, `class`…). Registro público y borrado de cuenta siguen desactivados.
- Para la 6.7: un `x-input` ya acepta `class="ui-control"` (le gana a sus clases). `x-label` y `x-input-error` necesitarán su propio cambio, porque una utilidad de color le gana a `.ui-label`.

#### 6.3.6 Avisos, diálogos, menús, acciones de fila, barras y selector de estilo

- **Toasts** (`x-wire-notifications`, sin reemplazarlo): tarjeta `surface` con filete, radio de 8 px y `shadow-ui-overlay`; título `title-sm`, texto `body-sm`; barra de tiempo y cerrar en tokens. Los iconos de éxito, error, aviso e información ya venían de las rampas de la 6.2.
- **Diálogo de confirmación** (`x-wire-dialog`): velo al 40 % sin desenfoque, panel como los modales, pie con filete, «Cancelar» como secundario y la acción con el color que pide cada confirmación (rojo para eliminar). Probado: cancelar no borra y aceptar borra y muestra el toast.
- **Acciones de fila:** clase nueva `ui-accion` (+ `ui-accion-peligro`), aplicada en los 4 parciales `admin/*/partials/acciones`. Al de usuarios se le agregó texto `sr-only`, como ya tenían los otros. `.accion-fila*` quedó sin uso (se puede borrar en una limpieza).
- **Menú desplegable:** clases `ui-menu`, `ui-menu-item`, `ui-menu-item-peligro` y `ui-menu-separador`. No hay un menú compartido fuera del shell (6.4) y de los módulos, así que todavía no las usa ninguna vista.
- **Barras de desplazamiento** (`.barra-discreta`) en tokens.
- **Selector de estilo:** marco, textos, radios y palomita en tokens. **Las miniaturas no se tocaron.**

**Archivos cambiados en la 6.3:**

- `resources/css/app.css`
- `app/Livewire/Concerns/EstiloDeTabla.php`, `app/Livewire/Users/Table.php`
- `resources/views/components/button.blade.php`, `selector-estilo.blade.php`, `studio/modal.blade.php`, `studio/seccion.blade.php`, `studio/campo.blade.php`
- `resources/views/admin/users/index.blade.php`, `admin/{clients,projects,builds,users}/partials/acciones.blade.php`
- `resources/views/livewire/builds/launcher.blade.php`, `content/traer-paginas.blade.php`, `paquete/constructor.blade.php`, `projects/duplicar.blade.php`
- Los 5 documentos de esta carpeta y `_capturas/6.3-antes`, `_capturas/6.3-despues`

**No modificados (comprobado):** `oscuro-puente.css`, `resources/deliverable/**`, los 7 estilos, rutas, permisos, migraciones, configuración, `tailwind.config.js`, `package.json`, las vistas de autenticación y perfil, y las referencias de Stitch.

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` | ✔ |
| Pruebas | ✔ 453 pasan, 10 se omiten (1 361), igual que antes |
| CSS compilado, regla por regla | Ninguna regla nueva alcanza a `.documento`. Todas las nuevas llevan una clase `ui-*` o van acotadas a `.ui-tabla` / `wireui_*`. Las quitadas son utilidades que dejaron de usarse (`.accion-fila*`, `sm:w-80`…) |
| Entregable | HTML idéntico (sin contar fechas) y PDF idéntico página por página (8 de 8) |
| Capturas (152 contra 152) | Sin ningún cambio: bienvenida, login, recuperación, restablecer, editor, vista previa, cómo escribir y roles. Perfil igual salvo la lista de sesiones. Cambian, como se esperaba: los modales, las tablas, la configuración, el diálogo y los toasts |
| Contraste (WCAG 2.1) | Terciario 6.47:1 (claro) y 7.24:1 (oscuro); primario 4.65 y 8.96; destructivo 6.46 y 7.21; error como texto 6.41 y 6.88; filete de campos 3.53 y 3.13; foco 4.62 y 8.15 |
| Teclado | Foco visible en botones, campos, paginación, filtros y acciones de fila; el modal atrapa el foco y Esc lo cierra |
| Errores de JavaScript | 0 en todas las corridas |

**Hallazgos:** T-11 (superficies cálidas sobre las vistas azul marino en oscuro, transitorio), T-12 (CSS acotado al marcado de rappasoft 3.7.3) y T-13 (el modal no mueve el foco al abrirse; anterior al rediseño). Detalle en `PLAN_IMPLEMENTACION.md`.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`. No hay dependencias nuevas.

**Recomendaciones para la 6.4:**

1. Empezar por el fondo de página y las tarjetas del shell: cierra la mayor parte de T-11.
2. Usar `ui-menu` en el menú de perfil y en las notificaciones.
3. Quitar el `backdrop-blur-sm` del velo del menú móvil (anotado en §6).
4. Revisar la búsqueda global con `ui-control-buscador`.
5. Pasar los 4 modales de `x-wire-modal-card` a `x-studio.modal` cuando se migre su módulo (T-04).

## Vistas de rappasoft publicadas

**Ninguna** (regla R-20). Paquete: `rappasoft/laravel-livewire-tables` **3.7.3**.

En su lugar, `resources/css/app.css` pinta con reglas acotadas a `.ui-tabla` las piezas que el paquete deja fijas. Al actualizar el paquete, revisar que sigan existiendo estos atributos de su marcado:

| Pieza | Vista del paquete | Atributo en que se apoya la regla |
|---|---|---|
| Botón «Filtros» y su contador | `components/tools/toolbar/items/filter-button` | `x-on:click="filtersOpen = !filtersOpen"` (o `filterPopoverOpen`) |
| «x» del buscador | `components/tools/toolbar/items/search/remove` | `wire:click="clearSearch"` |
| Etiquetas de filtros | `components/tools/filter-label` | `label[for*="-filter-"]` |
| Selectores de filtros y «por página» | `components/tools/filters/select`, `toolbar/items/pagination-dropdown` | `.ui-tabla select`, `id$="-perPage"` |
| «Mostrando n resultados» | `components/pagination` | `.paged-pagination-results`, `.total-pagination-results` |
| Paginación | `specific/tailwind/pagination` | `nav[aria-label="Pagination Navigation"]`, `aria-current`, `aria-disabled` |
| Tabla vacía | `components/table/empty` | `wire:key^="empty-message-"` |

## Excepciones deliberadas a «sin colores sueltos»

- Miniaturas del selector de estilo y vistas previas del documento: conservan los colores de cada estilo (regla R-08).
