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
| **Fase en curso** | Corrección de T-16 (6.5.4.9) y 6.5.5 (Construcciones) terminadas el 01/12/2026. **Esperando la validación de Alberto.** La 6.5.6 (Cómo escribir) no está autorizada |
| **Rama** | `crea-contenido` |
| **Último commit** | `ac04841` «nuevo diseño etapas 6.5.2 y 6.5.3 ok» (hecho por Alberto). Los cambios de la 6.5.4 (aprobada), de la 6.5.4.9 y de la 6.5.5 están **sin commit** |
| **Pruebas** | Antes y después de la 6.5.5: **453 pasan, 10 se omiten (1 361 aserciones)**. No se añadió prueba automática de T-16 (ver la sesión) |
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

### 29/11/2026: fase 6.4, shell y navegación

**Decisiones de Alberto sobre la 6.3 (29/11):** aprobados la ampliación de `x-button`, el CSS acotado a `.ui-tabla` y los indicadores de carga. Los demás componentes de Jetstream pasan a la 6.7; los modales de WireUI, a sus módulos. T-11 se resuelve en la 6.4 y la 6.5; T-12 queda documentado; T-13 será una corrección de accesibilidad aparte (no se tocó el foco de los modales). Las clases obsoletas se borran en la limpieza final. El puente se mantiene.

**Antes de empezar (verificado):**

- Rama `crea-contenido`, último commit `314d621`, árbol limpio (0 cambios) y sin `.lock`.
- La copia aislada coincide con el repositorio en todos los archivos que toca la fase.
- Pruebas aisladas (SQLite propio; no se usó la base operativa): 453 pasan, 10 se omiten, 1 361 aserciones.
- **Origen del aumento respecto de la 6.2 (407 → 453, +46 pruebas; 1 226 → 1 361, +135 aserciones):** las 46 pruebas son de 4 archivos nuevos que agregó Alberto entre la 6.2 y la 6.3: `AutorDelProyectoTest` (7 pruebas, 17 aserciones), `DisenoDelCorreoTest` (16, 34), `EmisoresTest` (12, 38) y `PlantillaDeProyectoTest` (11, 45). Suman 134 aserciones; la que falta para llegar a 135 está en las pruebas existentes que él modificó (`BienvenidaTest`, `CorreoTest`, `IdentidadTest`), que conservan el mismo número de pruebas. Ninguna viene del rediseño.
- Tokens y componentes de la 6.2 y la 6.3 presentes (`ui-*`, `ui-btn*`, `ui-control*`, `ui-menu*`).
- 108 capturas «antes» del shell (`_capturas/6.4-antes`) con sus medidas (`medidas.json`).

**Dependencias de los 64 px (revisadas una por una antes de cambiar):** `main` del layout, barra superior, marca del menú lateral, editor (`calc(100vh-4rem)`), dos elementos pegajosos de «Cómo escribir» y su umbral de 170 px, campo y resultados del buscador en celular y escritorio, panel de notificaciones en celular y el índice pegajoso de Configuración. Los menús de la estructura (`top-full`) y los modales no dependen de la barra. La tabla con el antes y el ahora está en `PLAN_IMPLEMENTACION.md`, fase 6.4.

#### 6.4.1 Fundamentos

- Medidas en `tailwind.config.js` (`spacing`): `ui-sidebar` 260, `ui-sidebar-plegado` 68, `ui-topbar` 52. Se quitaron de `width`, donde estaban duplicadas en la 6.2: ahora sirven para `w-`, `pl-`, `left-`, `h-`, `pt-` y `top-`. Los controles siguen en `h-ui-control` (36). Regla nueva R-34.
- Área de trabajo fluida: **sin** tope de 1440 px. Verificado sin desbordes horizontales en 1366, 1920, 2560, 3840 y 390 px, en claro y oscuro, con el menú abierto y plegado.

#### 6.4.2 Fondos y superficies

- `body` en `bg-ui-background` y `text-ui-on-background`. Menú lateral, barra superior y menús en `surface` con filete `border`.
- Ninguna regla global sobre las tarjetas de los módulos: siguen como estaban (T-11, parte de módulos, para la 6.5).
- Sin interferencias con el puente: el shell no usa ninguna clase que el puente traduzca.

#### 6.4.3 Menú lateral

- Misma estructura, rutas, condiciones y eventos: Panel; CONTENIDO (Clientes, Proyectos); ENTREGA (Construcciones); AYUDA (Cómo escribir, que sigue abriendo el panel lateral); ADMINISTRACIÓN (Usuarios, Roles y permisos, Configuración), solo para administradores.
- Se conservan el logo de la empresa (o el cuadro de marca), el nombre del portal, la tarjeta del usuario con su rol, «Cerrar sesión», el activo con `aria-current`, el plegado guardado en `localStorage` (`portal-menu`) y el script que lo aplica antes de pintar.
- Icono de plegar: `ri-sidebar-fold-line` / `ri-sidebar-unfold-line` (verificados en Remix 4.6.0), con `aria-expanded`.
- Plegado: los nombres pasan a `sr-only` (antes `hidden`), así que siguen siendo el nombre accesible; el `title` existente es la ayuda visual. No se agregó un tooltip propio: sería un comportamiento nuevo.
- **Arreglo menor:** el rótulo ADMINISTRACIÓN aparecía vacío para el rol creador. Ahora sigue la misma regla que sus opciones (`solo_admin`). No cambia ningún permiso.
- **No se agregaron** «Nuevo proyecto», «Biblioteca de temas» ni el subtítulo «Content Studio» de la referencia.

#### 6.4.4 Barra superior

- 52 px. Se conservan los mismos controles: menú en celular, migas, buscador, campana, tema y cuenta. Botones de icono con `ui-btn ui-btn-terciario ui-btn-icono` (36 px).
- Se agregaron `aria-expanded` y `aria-controls` al botón del cajón y `aria-expanded`/`aria-haspopup` al de la cuenta (accesibilidad, sin cambiar el comportamiento).
- El selector de tema sigue siendo un botón: no se cambió al control de dos botones de la referencia (sería otro control).

#### 6.4.5 Buscador

- Campo `ui-control ui-control-buscador ui-control-con-icono ui-control-con-atajo` (clases nuevas `ui-control-buscador` general y `ui-control-con-atajo`). Atajo en `font-ui-mono`. Resultados con `ui-menu` y `ui-menu-item`; el estado de carga lleva el spinner de §9.
- **Arreglo de compatibilidad:** en celular el campo no se abría sobre la barra, porque `relative` le ganaba a `fixed` (ya pasaba antes; ver la captura `estado-buscador-*-390` de «antes»). Ahora `relative` solo aplica desde `md`, y `md:inset-auto` evita el desplazamiento en escritorio. Regla nueva R-35.
- No cambió `App\Livewire\Buscador` ni lo que se busca.

#### 6.4.6 Notificaciones y menú del usuario

- Campana: contador en `primary` y panel `ui-menu` con no leídas en `primary-soft/50` y punto `primary`; «Marcar todas como leídas» en `primary-text`.
- Menú del usuario: `ui-menu`, nombre y correo, separadores, «Perfil», «API Tokens» (si la API está activa, como antes) y «Finalizar sesión» como opción de peligro.
- Mismos textos, contadores, acciones y sondeo cada 60 s.

#### 6.4.7 Modo claro, oscuro y adaptación

- Mismo mecanismo de tema (`portal-tema` y la clase `dark`); sin sistemas paralelos.
- Velo del cajón móvil sin desenfoque.

**Archivos cambiados en la 6.4:**

- `tailwind.config.js`, `resources/css/app.css`
- `resources/views/layouts/admin.blade.php` y `layouts/includes/admin/{sidebar,navigation,breadcrumbs}.blade.php`
- `resources/views/livewire/buscador.blade.php`, `livewire/notificaciones.blade.php`
- Solo por compatibilidad con la nueva altura: `livewire/content/page-editor.blade.php` (1 clase), `admin/ayuda/escribir.blade.php` (2 clases) y `livewire/settings/form.blade.php` (1 clase)
- En `app.css`, el selector de la paginación de `.ui-tabla` cambió `span.relative.items-center` por `span[class~="relative"][class~="items-center"]`, que equivale. Con clases, Tailwind generaba copias de la regla para `md:relative` en cuanto esa clase apareció en el buscador.
- Los 5 documentos de esta carpeta, `_capturas/6.4-antes` y `_capturas/6.4-despues` (con la subcarpeta `paginas`)

**No modificados (comprobado):** `oscuro-puente.css`, `resources/deliverable/**`, los 7 estilos, rutas, permisos, consultas, base de datos, `package.json`, `App\Livewire\Buscador`, `App\Livewire\Notificaciones`, bienvenida, acceso y la vista del perfil.

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` | ✔ |
| Pruebas | ✔ 453 pasan, 10 se omiten (1 361), igual que antes |
| Errores de JavaScript | 0 en todas las corridas |
| Medidas | Barra de 52 px, menú de 260 / 68 px, `main` con 52 px arriba y 260 / 68 a la izquierda; en celular, menú fuera de pantalla y `main` sin margen |
| Desbordes horizontales | Ninguno en 7 pantallas × 5 resoluciones × 2 temas, ni plegado |
| Editor | Ocupa justo el alto disponible (716 de 768, 1 028 de 1 080, 2 108 de 2 160) sin desplazar la página; con y sin vista previa |
| Cómo escribir | Índice lateral pegado a 84 px; selector del índice en celular a 52 px; el apartado actual se marca bien (títulos a 112 y 144 px, umbral de 170) |
| Panel «Cómo escribir», estructura, modales, selector de estilo, construcciones y vista previa | Sin regresiones (capturas comparadas). La vista previa del documento sigue igual al píxel |
| Navegación por rol | Administrador: los 4 grupos. Creador: sin ADMINISTRACIÓN, y `/admin/usuarios`, `/admin/roles` y `/admin/configuracion` siguen dando 403 |
| Buscador | `Ctrl K` enfoca; sin resultados («Nada coincide con…»); con resultados; flechas mueven el foco; Enter navega; Esc cierra. En celular se abre sobre la barra |
| Notificaciones | Contador «2 sin leer»; abrir un aviso lo marca leído y navega; «Marcar todas» deja el contador en cero; Esc cierra |
| Menú del usuario | Abre con teclado; Esc cierra; «Perfil» navega; «Finalizar sesión» y «Cerrar sesión» cierran la sesión |
| Menú lateral | Plegar y desplegar persisten al recargar; en celular, el cajón abre con teclado y se cierra con Esc, con clic en el velo y al navegar |
| Tema | Oscuro y claro persisten al recargar |
| Foco | Anillo `primary` visible en el menú lateral, la barra, los menús y el buscador |
| Contraste (WCAG 2.1) | Activo 7.68 (claro) y 9.44 (oscuro); inactivo 6.47 y 7.24; «Cerrar sesión» 6.41 y 6.88; marcador del buscador 5.74 y 7.96; contador 4.65 y 8.96 |
| Entregable | HTML idéntico (sin fechas) y PDF idéntico página por página (8 de 8) |
| CSS compilado | Ninguna regla nueva ni cambiada alcanza a `.documento`. 0 reglas cambiadas |
| Pantallas fuera del shell | Bienvenida, login, recuperación, restablecer y vista previa: idénticas al píxel |

**Riesgos y pendientes:**

- **T-11:** queda la parte de los módulos. En oscuro, sus tarjetas azul marino del puente se notan más sobre el fondo cálido del shell. Se resuelve en la 6.5.
- En el plegado, la ayuda visual es el `title` del navegador, no el tooltip invertido de §8.10.
- El velo del panel «Cómo escribir» conserva un desenfoque de 1 px: es del módulo.
- El perfil se ve dentro del shell nuevo, pero su contenido no cambió (fase 6.7).

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

**Recomendaciones para la 6.5:**

1. Empezar por las tarjetas de métricas y los contenedores de Panel, Clientes, Proyectos y Construcciones: son las superficies azul marino más visibles (T-11).
2. Pasar los encabezados de página a `display-lg` y las insignias de estado a `*-soft`.
3. Migrar los controles que cada módulo pone en `x-studio.campo` (slot) a `ui-control`.
4. Pasar los 4 modales de `x-wire-modal-card` a `x-studio.modal` en su módulo (T-04).
5. Usar `ui-menu` en los menús de la estructura (`$menuCaja`) cuando toque ese módulo.

### 29/11/2026: fase 6.5.1, Panel

**Decisiones de Alberto sobre la 6.4 (29/11):** aprobadas las medidas centralizadas, las reglas R-34 y R-35, el arreglo del buscador en celular y ocultar ADMINISTRACIÓN sin opciones. T-11 se resuelve módulo por módulo; los tooltips del menú plegado se revisan en la validación final; el desenfoque del panel «Cómo escribir» se quita en la 6.5.6; el puente se mantiene. La 6.5 se divide en seis entregas (ver el plan).

**Antes de empezar (verificado):** rama `crea-contenido`, último commit `b489e21`, árbol limpio, sin `.lock`; la copia aislada coincide con el repositorio. Pruebas aisladas: 453 / 10 / 1 361, sin cambios desde la 6.4. Componentes de la 6.3 y la 6.4 disponibles. 20 capturas «antes» del Panel (`_capturas/6.5.1-antes`) con el texto de cada una (`datos.json`).

**Qué cambió (`admin/dashboard.blade.php` y `app.css`):**

- **Encabezado:** saludo en `font-ui-display` `display-lg` (`display-lg-mobile` en celular), descripción `body-md`, y «Nuevo cliente» / «Nuevo proyecto» con `x-button` (secundario y primario), con los mismos permisos y eventos.
- **Métricas:** las 4 de siempre (Clientes, Proyectos, Contenido, Construcciones) en `ui-tarjeta`, con `ui-icono-caja`, rótulo `label-sm`, cifra `headline-lg` tabular, unidad y pie `body-sm`, e insignia del color de la referencia (nuevos este mes: marca; en edición: aviso; en borrador: neutra; en disco: info). Toda la tarjeta sigue siendo el enlace. Si el rótulo y la insignia no caben juntos, la insignia baja de renglón.
- **Avance del contenido:** las 4 cifras, porcentajes y barras de siempre, agrupadas como en Stitch en «Páginas» y «Proyectos», cada grupo con su total. Barras `ui-progreso` con `role="progressbar"`; el estado también se lee en el texto y en el porcentaje, no solo en el color.
- **Proyectos recientes:** mismas pestañas por estado (ahora `ui-segmentado`, con `aria-pressed`), mismo filtro por texto (`ui-control`), mismas columnas, enlaces, acciones (`ui-accion`) y permisos. Encabezados en mayúsculas de oración. Estado con `ui-insignia` y punto; tipo con `ui-etiqueta`; versión y fecha en `font-ui-mono`. Se ajustaron anchos y rellenos para que la tabla quepa sin desplazamiento desde 1366 px con el menú abierto (antes se desplazaba dentro de la tarjeta).
- **Acciones rápidas:** las 4 mismas (con sus variantes según permisos y si hay algo que continuar), como tarjetas de acción `ui-tarjeta-interior` con filete `primary` al pasar el cursor.
- **Actividad reciente:** mismos registros, enlaces y descargas; lista separada por filetes como en Stitch, con el punto de color por tipo (el título ya dice qué pasó). Resumen «Construcciones guardadas» al pie.
- **Estados vacíos** (`ui-vacio`): sin proyectos (con «Crear el primero» si hay permiso) y sin actividad.
- **Patrones nuevos en `app.css`:** `ui-tarjeta`, `ui-tarjeta-interior`, `ui-icono-caja(-md)`, `ui-insignia(-*)` con `ui-insignia-punto`, `ui-etiqueta`, `ui-progreso`, `ui-segmentado`, `ui-enlace` y `ui-vacio`. Reglas nuevas R-36 y R-37.

**Diferencias justificadas respecto a Stitch:**

- Se conservan los textos e iconos del aplicativo («organizaciones», `ri-building-2-line`…) donde Stitch usaba otros equivalentes.
- El total de cada grupo dice «n páginas en total» / «n proyectos en total». Stitch decía «proyectos activos», que no es lo que cuenta el dato.
- El buscador del bloque mide 36 px (control estándar, D-07); Stitch dibujaba 32.
- Las acciones de fila miden 32 px (`ui-accion`, igual que en las tablas de la 6.3); Stitch dibujaba 28.
- Los encabezados de tabla van en mayúsculas de oración (D-06). Stitch los traía en versalitas.
- La filigrana del icono gigante de cada métrica (decorativa) se quitó: Stitch no la tiene y no aportaba información.
- Sin tope de 1 600 px (`max-w` de Stitch): área de trabajo fluida (D-09).

**T-11 en el Panel:** resuelto. El Panel ya no tiene ninguna clase `slate`, `indigo`, `amber`, `green`, `blue` ni pares `dark:`, y no depende del puente.

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` | ✔ |
| Pruebas | ✔ 453 pasan, 10 se omiten (1 361), igual que antes |
| Datos | ✔ Los números de las 20 capturas (todas las cifras, porcentajes, conteos de pestañas, fechas y tamaños) coinciden antes y después en las 20 combinaciones (admin y creador, claro y oscuro, 6 anchos y plegado). Solo se agregaron los totales de grupo, que repiten un dato que ya estaba |
| Pestañas | ✔ Todos / En edición / Listo para entregar / Entregado muestran tantas filas como dice su contador; `aria-pressed` correcto. Con datos temporales se vieron las tres insignias de estado |
| Filtro de texto | ✔ Con coincidencia (1 fila) y sin coincidencias (0) |
| Enlaces | ✔ Los 25 enlaces del Panel responden 200 (admin y creador); la descarga de la actividad entrega el archivo |
| Acciones rápidas | ✔ «Nuevo cliente» y «Crear proyecto» abren su modal; «Continuar edición» lleva al contenido del proyecto; la tarjeta de Clientes navega |
| Estados vacíos | ✔ Revisados con datos vacíos en claro y oscuro (incluye «Todo el contenido publicado») |
| Permisos | ✔ Admin y creador ven lo mismo que antes (el creador puede crear clientes y proyectos según sus políticas, igual que antes); no cambió ninguna regla |
| Resoluciones | ✔ 1366, 1440, 1920, 2560, 3840 y 390 px, claro y oscuro, menú abierto y plegado: sin desbordes horizontales |
| Contraste (WCAG 2.1) | Porcentajes de color: 5.37 a 6.64 (claro) y 7.22 a 8.15 (oscuro). Insignias: 7.52 a 9.14 (claro) y 8.28 a 9.44 (oscuro). Control segmentado inactivo: 5.24 y 6.46 |
| Errores de JavaScript | 0 |
| Otros módulos | ✔ Sin cambios de diseño (84 capturas comparadas con la 6.4; las diferencias son de datos: tiempos relativos, orden por fecha y construcciones nuevas) |
| CSS compilado | 0 reglas cambiadas; las nuevas son las clases `ui-*` y utilidades del Panel. Ninguna alcanza a `.documento` |
| Entregable | HTML idéntico (sin fechas) y PDF idéntico página por página (8 de 8) |
| Comparación con Stitch y el PNG | `_capturas/6.5.1-despues/comparativa-panel-*.png`: PNG anterior, HTML de Stitch y resultado, lado a lado. El HTML de Stitch se dibujó compilando su configuración de Tailwind con el Tailwind local (sin CDN), sin modificar el archivo original |

**Riesgos y pendientes:**

- En 3840 px las tarjetas se estiran mucho (área fluida por D-09). Si se quiere, en la validación final puede ponerse un tope de lectura solo al Panel.
- Por debajo de 1366 px (o con 1280 y el menú abierto) la tabla de recientes vuelve a desplazarse dentro de su tarjeta, como antes.
- `ui-tarjeta` y compañía todavía no las usa ningún otro módulo: las heredarán en la 6.5.2 en adelante.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

**Recomendaciones para la 6.5.2 (Clientes):**

1. Título en `headline-lg` y acciones con `x-button`.
2. Las 4 métricas de `livewire/clients/resumen` con el mismo patrón de tarjeta de métrica del Panel.
3. Las celdas de la tabla (`partials/nombre`, `contacto`, `proyectos`, `estado`) con `ui-insignia`, `ui-etiqueta` e `ui-icono-caja`.
4. `admin/clients/show` y el formulario del cliente (controles del slot a `ui-control`).
5. Pasar `livewire/paquete/constructor` de `x-wire-modal-card` a `x-studio.modal` (T-04).

### 30/11/2026: fase 6.5.2, Clientes

**Decisiones de Alberto sobre la 6.5.1 (30/11):** aprobados los patrones de módulo y las reglas R-36 y R-37. `display-lg` solo en el saludo del Panel; `headline-lg` en los demás títulos. El área de trabajo sigue fluida; la distribución del Panel en 4K se revisa en la fase 7.0 (primero una distribución adaptativa, después topes). Sin cambios al Panel en esta fase.

**Antes de empezar (verificado):** rama `crea-contenido`, último commit `9770350`, árbol limpio y sin `.lock`; la copia aislada coincide con el repositorio en todos los archivos del módulo. Pruebas: 453 / 10 / 1 361. 60 capturas «antes» del módulo (`_capturas/6.5.2-antes`) con el texto de cada pantalla (`datos.json`). Los 7 HTML de `04-clientes` se dibujaron con el Tailwind local, sin modificarlos.

**Inventario de `paquete/constructor` antes de migrarlo:** lo usa **solo** `admin/clients/show` (`<livewire:paquete.constructor>` y el evento `paquete-abrir`). Su clase (`App\Livewire\Paquete\Constructor`), el job y el servicio no se tocaron. Sus pruebas (`PaqueteDelClienteTest`) pasan.

#### 6.5.2.1 Listado

- Título `headline-lg`, descripción `body-md`; «Exportar» (`x-button` secundario, enlace) y «Nuevo cliente» (primario, con el mismo permiso y evento).
- Las 4 cifras de `clients/resumen` (Clientes, Activos con su porcentaje, Proyectos, En edición) con la tarjeta de métrica del Panel. En celular van en dos columnas para no ocupar cuatro pantallas de alto.
- Tabla dentro de `ui-tarjeta`.

#### 6.5.2.2 Tabla

- Celdas: identidad con `ui-identidad` (logo sin filtros o iniciales), nombre `title-sm` con enlace al expediente, identificador en `font-ui-mono`; contacto `body-sm` con su correo; proyectos en `ui-etiqueta`; estado con `ui-insignia` y texto («Activo» / «Inactivo»).
- Rappasoft, `EstiloDeTabla`, consultas, filtros, orden, paginación y exportación sin cambios. **No se publicó ninguna vista.**
- **Arreglo compartido de `.ui-tabla`:** en celular, la columna del botón para desplegar la fila tenía un fondo gris oscuro fijo del paquete y los iconos en verde y amarillo. Ahora usa los tokens. Afecta a las 4 tablas (Proyectos y Usuarios se ven distintas en celular por eso, a propósito).

#### 6.5.2.3 Formulario

- Pestañas con el patrón nuevo `ui-pestanas` (`aria-selected`) y el punto de error en `bg-ui-error`, con texto para el lector de pantalla.
- Datos del cliente: los mismos 7 campos. Estado con `ui-segmentado` como grupo de radios (`aria-checked`). Notas en `ui-control` (con `aria-invalid` si hay error).
- Identidad de sus documentos: el logo ocupa ahora todo el ancho (como Stitch); «Elegir / Cambiar imagen» con `ui-btn` secundario compacto; formatos y tamaño iguales; «Subiendo…» con spinner; «Quitar logo» en `error`. El aviso del estilo pasó a `ui-aviso-info`. **No se agregaron temas por cliente.**
- Pie: «Cancelar» (secundario) y «Guardar» (primario con `cargando="guardar"` y los mismos `wire:loading`).

#### 6.5.2.4 Expediente

- Encabezado: nombre `headline-lg`, insignia «Cliente activo» / «Inactivo», identificador en `ui-etiqueta` mono, «Editar cliente» y «Nuevo proyecto» con `x-button`.
- Expediente en una `ui-tarjeta` de tres columnas (identidad, contacto, notas y cifras), como Stitch. Mismos datos y cálculos.
- «Proyectos de este cliente»: `ui-tarjeta` con encabezado, conteo y «Entregar todo en un archivo» (`x-button` secundario). La tabla de proyectos y sus celdas son del módulo Proyectos y **no se tocaron** (6.5.3).

#### 6.5.2.5 Entrega en un archivo

- `paquete/constructor` pasó de `x-wire-modal-card` a `x-studio.modal` (ancho `2xl`). Se conservan apertura y cierre, `wire:model="abierto"`, el sondeo cada 2 s mientras se construye, la selección de documentos (`wire:model.live`), los documentos sin páginas publicadas deshabilitados, el estilo del paquete, «Reducir las capturas grandes» (`x-wire-toggle`, sin cambios), los estados en cola / en marcha / fallida / listo, el aviso de cola detenida, el aviso de archivo pesado y la descarga.
- Documentos como tarjetas seleccionables (`ui-check`, filete `primary` y `primary-soft` al elegirlas); los no incluibles sin opacidad parcial. Estados con `ui-aviso-*`.
- Hubo que pasar `@php(...)` a bloque: con las dos formas en el mismo archivo Blade compila mal (regla nueva R-38).

#### 6.5.2.6 Eliminación

- El diálogo es el de WireUI reestilizado en la 6.3. Los textos de advertencia no cambiaron («Se eliminarán también sus N proyecto(s) y todo su contenido.» / «Esta acción no se puede deshacer.»).
- **Único cambio en PHP:** en `Clients/Table.php`, la confirmación pasó de `'icon' => 'warning'` a `'icon' => 'error'` y el botón aceptar lleva `'color' => 'negative'`, para que la acción destructiva salga en rojo (antes salía en ámbar). Es solo presentación: mismo método, mismos parámetros (regla nueva R-39).

**Patrones nuevos (documentados en `DESIGN_SYSTEM.md` §14.4):** `ui-identidad`, `ui-pestanas` y `ui-aviso`. Cada uno tiene uso real en Clientes y uso previsto en Proyectos y Configuración. `ui-segmentado` ahora acepta `aria-checked`.

**Diferencias justificadas respecto a Stitch:**

- Títulos en `headline-lg` (Inter), no en Playfair, por la decisión de Alberto y la regla R-36.
- Encabezados de tabla en mayúsculas de oración (D-06).
- Los campos usan `ui-control` (fondo `surface`) y el pie del modal es el de `x-studio.modal` (fondo `surface`). Stitch los dibujaba sobre `background`. Se priorizó la consistencia con los componentes aprobados en la 6.3.
- El diálogo de eliminación sale arriba, como todo diálogo de WireUI; Stitch lo centraba. Es el componente aprobado en la 6.3.
- El icono del diálogo es el de WireUI (triángulo) en `error`; Stitch dibujaba un círculo.
- Los selectores de filtro siguen el diseño de la tabla de la 6.3 (en el desplegable del paquete); Stitch añadía un texto «Opciones: Todos · Activos · Inactivos» que no existe en el aplicativo.

**T-11 en Clientes:** resuelto en el listado, la tabla, el formulario, el expediente, el paquete y el diálogo. **Queda** la tabla de proyectos dentro del expediente (pestañas, píldoras de creador y colaboradores todavía con colores del diseño anterior), que se resuelve con la 6.5.3.

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` | ✔ |
| Pruebas | ✔ 453 pasan, 10 se omiten (1 361), igual que antes |
| Cifras | ✔ Los números del listado coinciden antes y después en las 16 combinaciones (anchos, temas, plegado, creador). En el expediente cambia solo la fecha de la última construcción (29 → 30 nov), porque en la prueba se construyó un paquete |
| Búsqueda, filtro, orden, paginación, por página | ✔ «uacm» deja 1 fila; el filtro Inactivos deja 0 con el mensaje de tabla vacía; Todos vuelve a 2; el orden por cliente se invierte; con 13 clientes temporales, la página 2 muestra 3 y marca la página actual; «por página» cambia a 25. Los temporales se borraron |
| Exportación | ✔ 200, `text/csv`, `clientes-2026-11-30.csv` |
| Creación y validación | ✔ Guardar vacío marca el nombre (`aria-invalid` y «El campo nombre es obligatorio.»); «Cliente Prueba Ñandú» sugiere y guarda el identificador `cliente-prueba-nandu`; aparece el toast |
| Edición | ✔ Precarga los datos; estado Inactivo (`aria-checked`) y notas se guardan |
| Logotipo | ✔ Vista previa antes de guardar; se guarda; se ve en la tabla y en el expediente; se sustituye por otro (ruta nueva); «Quitar logo» lo deja en `null` |
| Eliminación | ✔ El diálogo muestra el texto exacto; «Sí, eliminar» en rojo (`rgb(186 26 26)`); cancelar no borra; confirmar borra (solo con el cliente desechable) |
| Expediente | ✔ `mailto`, «Editar cliente» abre con los datos, «Nuevo proyecto» abre su modal, la pestaña «Listo para entregar» de la tabla filtra (3 → 0) |
| Entrega en un archivo | ✔ Abre, muestra 3 documentos (el que no tiene páginas publicadas, deshabilitado), desmarca y marca, construye, ofrece «Descargar» (200) y cierra |
| Permisos | ✔ Admin y creador ven las mismas acciones que antes (el creador tiene los permisos de clientes por su rol; no cambió ninguna regla) |
| Teclado y foco | ✔ Foco visible en la barra de herramientas, encabezados, enlaces y acciones de fila; las pestañas se activan con Enter y muestran anillo. Al abrir un modal el foco no entra solo (T-13, anterior) |
| Contraste | Pestaña activa 6.4 (claro) y 8.15 (oscuro); inactiva 6.47 y 7.24; avisos e insignias 7.5 a 9.4 (claro) y 8.3 a 9.4 (oscuro) |
| Resoluciones | ✔ 1366, 1440, 1920, 2560, 3840 y 390 px, claro y oscuro, menú abierto y plegado: sin desbordes de página. En celular la tabla pliega columnas como antes |
| Errores de JavaScript | 0 |
| Otros módulos | ✔ Sin cambios de diseño, salvo el botón de desplegar fila de las tablas en celular (arreglo compartido). Las demás diferencias son de datos (fechas, construcciones nuevas, sesiones) |
| CSS compilado | 0 reglas cambiadas; las nuevas son clases `ui-*` y tres utilidades. Ninguna alcanza a `.documento` |
| Entregable | HTML idéntico (sin fechas). PDF igual página por página salvo la fecha de construcción del pie (un recuadro de 10 × 7 px por página: 29 → 30 nov) |
| Comparación | `_capturas/6.5.2-despues/comparativa-*.png`: PNG anterior, HTML de Stitch y resultado, para el listado (claro y oscuro), el expediente, el formulario (datos en claro y oscuro, identidad) y la confirmación |

**Riesgos y decisiones pendientes:**

- **Logos en oscuro:** el cuadro del logo usa `surface`, igual que antes (el puente lo oscurecía). Un logo oscuro con fondo transparente puede perder contraste en modo oscuro. Si se quiere un fondo blanco fijo detrás de los logos, hace falta decidir un token (hoy no hay ninguno blanco fijo y la regla prohíbe colores sueltos).
- La tabla de proyectos del expediente conserva colores anteriores hasta la 6.5.3.
- El foco no entra solo a los modales (T-13).

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

**Recomendaciones para la 6.5.3 (Proyectos):**

1. Título `headline-lg` y acciones con `x-button`; las cifras de `projects/resumen` con la tarjeta de métrica.
2. Celdas de la tabla: cliente con `ui-identidad`, estado con `ui-insignia` (En edición → aviso, Listo → info, Entregado → éxito), tipo con `ui-etiqueta`, versión mono, creador y colaboradores con `ui-insignia` neutra o de marca.
3. Pestañas por estado de la tabla (área configurable de rappasoft) con `ui-segmentado` o `ui-pestanas`, según el HTML de Stitch.
4. Formulario de proyecto con `ui-pestanas` y controles `ui-control`.
5. `projects/duplicar` y `import/desde-word` a `x-studio.modal` (T-04).

### 30/11/2026: fase 6.5.3, Proyectos

**Decisiones de Alberto sobre la 6.5.2 (30/11):** aprobados Clientes, `ui-identidad`, `ui-pestanas`, `ui-aviso`, R-38, R-39 y el arreglo del botón de desplegar fila en celular. Los diálogos destructivos siguen en rojo. Rappasoft sigue sin vistas publicadas. La tabla de proyectos del expediente del cliente se resuelve en esta fase. El token `logo-surface` queda registrado para la 7.0 sin implementarse (T-14). T-13 sigue pendiente y `oscuro-puente.css` se conserva. **Primero se completan todas las migraciones y después los ajustes visuales particulares:** las diferencias en módulos aún no migrados son esperadas.

**Antes de empezar (verificado):** rama `crea-contenido`, último commit `9770350`, sin `.lock`, con los 18 cambios sin commit de la 6.5.2 (se conservaron). La copia aislada coincide con el repositorio. Pruebas: 453 / 10 / 1 361. 114 capturas «antes» (`_capturas/6.5.3-antes`, con `datos.json`): listado, expediente del proyecto 1 y expediente del cliente en 6 anchos, claro y oscuro, menú plegado y creador; los 5 pasos del formulario nuevo, edición (Documento y Variables), duplicar, importar, confirmación de borrado y filtros a 1366, 1440 y 390. Los 8 HTML de `05-proyectos` se dibujaron con el Tailwind local, sin modificarlos.

**Inventario del módulo:**

| Vista | Componente | Dónde se usa |
|---|---|---|
| `admin/projects/index` | — | Ruta `admin.projects.index` |
| `admin/projects/partials/{nombre,cliente,autor,colaboradores,estado,acciones,pestanas}` | `Projects\Table` (celdas y área `before-toolbar`) | Listado y expediente del cliente |
| `livewire/projects/resumen` | `Projects\Resumen` | Listado |
| `livewire/projects/form` | `Projects\Form` (eventos `proyecto-crear` / `proyecto-editar`) | Listado, expediente del proyecto, expediente del cliente (`cliente-fijo`) y Panel |
| `admin/projects/show` | — (integra `Builds\Launcher`) | Ruta `admin.projects.show` |
| `livewire/projects/duplicar` | `Projects\Duplicar` (`proyecto-duplicar`) | Listado, expediente del proyecto y del cliente |
| `livewire/import/desde-word` | `Import\DesdeWord` (`importar-word`) | Solo el listado |

Funciones posteriores a Stitch: autor («Creador», `created_by`) y colaboradores en la tabla; pestaña **Equipo** (creadores asignados) en el formulario; **plantilla de proyecto** («Empezar con contenido de ejemplo», solo en el alta); aviso «sin creadores» para administradores. **Emisores:** no son un dato del proyecto (se eligen en Configuración), así que el módulo no los muestra; no se agregaron.

#### 6.5.3.1 Listado

- Título `headline-lg` con el conteo en `ui-insignia`; «Importar de Word» (secundario) y «Nuevo proyecto» (primario) con `x-button`, mismo permiso y mismos eventos.
- Las 3 cifras de `projects/resumen` con la tarjeta de métrica del Panel y su nota («1 construidos este mes», «Ninguno listo para entregar», «0% del total»). Pasaron **encima** de la tabla, como en Clientes. En celular se apilan.
- Tabla dentro de `ui-tarjeta`. Pestañas por estado, búsqueda, filtros, orden, paginación, acciones y permisos sin cambios. No hay exportación en este módulo.

#### 6.5.3.2 Tabla

- Celdas: proyecto (`ui-icono-caja-md`, nombre `title-sm` con enlace, versión en `ui-etiqueta` mono, «sin creadores» en `ui-insignia-aviso`, subtítulo `body-sm`); cliente con `ui-identidad-sm` (logo o iniciales); autor en `ui-insignia-marca` y «Sin registrar» neutra; colaboradores y «+N» en `ui-insignia` neutra; tipo en `ui-etiqueta`; estado con `ui-insignia` y punto (En edición → aviso, Listo → info, Entregado → éxito); modificado en `body-sm` atenuado.
- Pestañas por estado con `ui-pestanas` y su conteo en `ui-insignia` (la activa en `ui-insignia-marca`).
- **Cambios en `Projects/Table.php` (solo presentación):** las clases HTML de las celdas «Tipo» y «Modificado» y la confirmación de borrado (`'icon' => 'error'`, `'color' => 'negative'`, R-39). Consultas, `setAdditionalSelects`, columnas, filtros, orden, permisos y métodos, iguales. **No se publicó ninguna vista.**
- La misma tabla dentro del expediente del cliente quedó migrada (sin columna «Cliente», como antes). El expediente del cliente no se tocó.

#### 6.5.3.3 Expediente del proyecto

- Cabecera como Stitch: nombre `headline-lg` (no `display-lg`, R-36), estado, subtítulo, «Editar datos» y «Duplicar» con `x-button`; datos en chips (cliente con enlace, tipo, versión, archivo, creadores con iniciales) y descripción interna.
- Contenido, Vista previa y Entregar al cliente: `ui-tarjeta` con su dato y su botón (mismos permisos y rutas; «Construir documento» sigue abriendo el lanzador con el mismo evento y `?construir=1` sigue funcionando).
- Estado del contenido: la misma barra de dos tramos (publicadas `success`, borrador `warning`) con `ui-progreso`, las 6 cifras en `ui-tarjeta-interior` y los porcentajes en `ui-insignia`. Notas sin resolver en `ui-aviso-info`; cada diagnóstico en un `<details>` con `ui-aviso-aviso` (el primero abierto, se abre y cierra igual) y sus filas con «Editar página»; «todo completo» en `ui-aviso-exito`.
- Construcción y entrega, imágenes y actividad: mismos datos y cálculos con tokens. El lanzador **no se migró** (6.5.5).

#### 6.5.3.4 Formulario

- `ui-pestanas` (fija al borde superior del cuerpo, como antes) con el punto de error y el conteo de variables en `ui-insignia`.
- **Documento:** cliente (`ui-control`, deshabilitado con cliente fijo), versión, nombre, subtítulo, tipo (tarjetas con `ui-check`), estado (`ui-segmentado` de 3 radios) y descripción. Mismos `wire:model`, valores iniciales y validaciones; el slug se sigue generando al guardar.
- **Equipo:** creadores con `ui-check` y, solo en el alta, «Empezar con contenido de ejemplo».
- **Apariencia:** `x-selector-estilo` sin tocar (los 7 estilos, sus miniaturas y colores); tipografía en `ui-control`; el aviso de la tipografía incrustada en `ui-aviso`.
- **Variables:** «Detectar en el contenido» (terciario, con spinner) y «Agregar» (secundario); campos `ui-control` con `aria-invalid` y `ui-error`; «Quitar» con `ui-accion-peligro`; vacío con `ui-vacio`.
- **Entrega:** formato en tarjetas con `ui-check`; nombre de archivo e identificador sin cambios.
- Pie: aviso de errores en `ui-error`, «Cancelar» y «Guardar» con `x-button`.

#### 6.5.3.5 Duplicar

- `x-wire-modal-card` → `x-studio.modal` (ancho `2xl`). Mismos campos (nombre con `x-studio.campo`, cliente, valores de las variables cuando el contenido las usa), mismo método, carga y navegación a la copia.

#### 6.5.3.6 Importar desde Word

- Ya usaba `x-studio.modal`; solo cambió el aspecto: `ui-control`, `ui-check`, selector de archivo con tokens, árbol en `ui-tarjeta-interior`, hallazgos en `ui-aviso` según nivel, resultado en `ui-aviso-exito`, botones `x-button` (el de importar sigue deshabilitado hasta que la revisión sirve). El importador no se tocó.

#### 6.5.3.7 Acciones secundarias

- Acciones de fila: ya eran `ui-accion` (6.3). Borrado en rojo (R-39); el texto de advertencia no cambió; cancelar no modifica nada.

**Patrón nuevo:** solo `ui-identidad-sm` (variante de 28 px de `ui-identidad`, para la columna secundaria «Cliente»). Lo demás reutiliza los patrones aprobados. Reglas nuevas R-40 y R-41.

**Diferencias justificadas respecto a Stitch:**

- Títulos en `headline-lg` (R-36); Stitch usa Playfair en el expediente.
- «Construir documento» en `x-button` primario, no verde: no existe variante de éxito y crearla sería una pieza nueva para un solo botón.
- Iconos de actividad neutros (`ui-icono-caja`); antes cada tipo tenía un color. La forma del icono distingue el tipo.
- Campos sobre `surface` y pie del modal en `surface` (componentes de la 6.3), como en Clientes.
- La pestaña **Equipo** no existe en Stitch (es posterior); se dibujó con los mismos patrones.
- Las cifras del listado van encima de la tabla (como Clientes y el Panel); el PNG anterior las tenía debajo.

**T-11 en Proyectos:** resuelto en listado, tabla (también en el expediente del cliente), expediente, formulario, duplicar e importar: 0 clases de color sueltas en esas vistas.

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` | ✔ |
| Pruebas | ✔ 453 pasan, 10 se omiten (1 361), igual que antes |
| Cifras | ✔ Los números de las 48 pantallas capturadas coinciden antes y después. Solo cambian los tiempos relativos de la actividad («hace 29 min» → «hace 50 min») |
| Búsqueda, pestañas, filtros, orden, por página | ✔ «PBX» → 1; búsqueda por cliente «Demo S.A» → 1; pestaña Entregado → 0 con tabla vacía y `aria-selected`; En edición → 4; tipo Manual → 2; cliente Demo → 1; el orden por proyecto cambia; «por página» 25; 16 acciones de fila |
| Alta y validación | ✔ Guardar vacío marca cliente y nombre y pone el punto en la pestaña. Alta con todos los campos: tipo, estado (segmentado), versión, subtítulo, descripción, creador, estilo (Blueprint), variable, formato y nombre de archivo se guardan; slug automático; autor = quien lo crea; sin plantilla si se desmarca |
| Edición | ✔ Precarga, sin «Cómo empezar», guarda |
| Expediente | ✔ Insignia del estado; Contenido y Vista previa responden 200; abre el lanzador; Construcciones enlazado |
| Duplicar | ✔ Nombre «(copia)», cambio de cliente, copia creada y abierta, original intacto (cliente y variables). Con contenido que usa variables aparece el bloque (proyecto 1, en las capturas) |
| Importar desde Word | ✔ Con un `.docx` de prueba armado como en las pruebas: revisión con el árbol, pide cliente, importa (2 páginas, creador asignado) y ofrece «Abrir el proyecto» |
| Eliminación | ✔ Botón en rojo (`negative`); cancelar no borra; confirmar borra (solo los desechables) |
| Permisos | ✔ Sin cambios de reglas. El creador ve todos los proyectos (`veTodoElContenido()` devuelve `true` hoy, anterior) y las mismas acciones que antes |
| Teclado y contraste | ✔ Pestañas del formulario y de la tabla con teclado y anillo visible; Escape cierra; los diagnósticos se abren y cierran con Enter. Contrastes 5.2 a 9.4 (claro y oscuro) |
| Resoluciones | ✔ 1366, 1440, 1920, 2560, 3840 y 390, claro y oscuro, plegado y creador: sin desbordes de página; la tabla se desplaza dentro de su contenedor; los modales desplazan su cuerpo con pestañas y pie a la vista. 4K, fluido (T-15) |
| Errores de JavaScript | 0 |
| Otros módulos | ✔ Pruebas funcionales del Panel y de Clientes sin fallos. El modal de proyecto del Panel ya se ve migrado |
| CSS compilado | 0 reglas cambiadas; nuevas: `ui-identidad-sm` y utilidades con tokens; quitadas: solo utilidades de color que ya nadie usa. Ninguna alcanza a `.documento` |
| Entregable | HTML idéntico byte a byte y PDF igual página por página, construidos con y sin los cambios de esta fase |
| Comparación | `_capturas/6.5.3-despues/comparativa-*.webp`: PNG anterior, Stitch, antes y después |

**Base de datos:** la copia aislada se restauró al terminar; se borraron las construcciones y carpetas de importación de prueba.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

**Recomendaciones para la 6.5.4 (Estructura documental):** reutilizar `ui-pestanas`, `ui-aviso`, `ui-tarjeta-interior` y la tarjeta de opción; `traer-paginas` a `x-studio.modal` (T-04); cuidar SortableJS (R-22) y la barra de ayuda fija (T-05).

### 01/12/2026: fase 6.5.4, Estructura documental

**Decisiones de Alberto sobre la 6.5.3 (01/12):** aprobados Proyectos, `ui-identidad-sm`, R-40 y R-41. Se mantienen la pestaña Equipo y las funciones posteriores a Stitch, y rappasoft sin vistas publicadas. T-11 queda resuelto en Proyectos y en la tabla del expediente de Clientes. T-13, T-14 y T-15 siguen para la revisión final. **Registrado como comportamiento anterior:** al duplicar, las variables solo se copian cuando el contenido las usa. **Registrado para revisión funcional posterior, sin tocar permisos:** `veTodoElContenido()` devuelve `true` también para el creador.

**Antes de empezar (verificado):** rama `crea-contenido`, último commit `ac04841`, árbol limpio y sin `.lock`; la copia aislada coincide con el repositorio (426 archivos de `app`, `resources`, `routes`, `config`, migraciones y pruebas). Pruebas: 453 / 10 / 1 361. Se creó en la base aislada un proyecto desechable (5, «Desechable 654») con 3 secciones (una en preparación, una con nombre muy largo, una vacía), 4 categorías (una sin páginas), páginas publicadas y en borrador, con y sin capturas, y dos sin categoría. 138 capturas «antes» (`_capturas/6.5.4-antes`, con `datos.json`): estructura del desechable y del proyecto 1, documento vacío, filtros, menú, los 8 modales, los 3 diálogos y el editor, en 6 anchos, claro y oscuro, plegado y creador. Los 7 HTML de `06-estructura-documental` se dibujaron con el Tailwind local.

**Inventario:**

| Vista | Componente | Dónde se usa |
|---|---|---|
| `admin/content/index` | — | Ruta `admin.projects.content` |
| `livewire/content/structure` | `Content\Structure` (`reordenar`, duplicar, confirmar y eliminar) | Solo la estructura |
| `admin/content/partials/pagina` | (incluida en `structure`) | Solo la estructura |
| `livewire/content/section-form` | `Content\SectionForm` (`seccion-crear` / `seccion-editar`) | Solo la estructura |
| `livewire/content/category-form` | `Content\CategoryForm` (`categoria-crear` / `categoria-editar`) | Solo la estructura |
| `livewire/content/page-form` | `Content\PageForm` (`pagina-crear` / `pagina-editar`) | Estructura **y editor** («Datos de la página») |
| `livewire/content/traer-paginas` | `Content\TraerPaginas` (`paginas-traer`) | Solo la estructura |
| `livewire/content/etiquetas` | `Content\Etiquetas` (`etiquetas-abrir`) | Solo la estructura |

**Contrato de SortableJS (R-22), sin cambios:** `resources/js/app.js` crea un Sortable por cada `[data-ordenable]` (`seccion`, `categoria`, `pagina`) con `handle: '[data-asa]'`, `animation: 150`, `ghostClass: 'arrastrando'`, sin `group` (no se puede pasar un elemento de una lista a otra) y `onEnd` que envía `reordenar` con `tipo`, `padre` (`data-padre`) e `ids`. Se reinicia en `morphed` (script de la vista), `livewire:navigated` y `DOMContentLoaded`. El servidor (`Structure::reordenar` → `TieneOrden::reordenarHermanos`) solo actualiza los hermanos del grupo. Se conservaron todos los `data-id`, `data-ordenable`, `data-padre`, `data-asa`, `data-plegable`, `data-buscar`, `data-estado`, `data-capturas`, los `wire:key` y el orden de los nodos (verificado comparando la lista de atributos antes y después).

#### 6.5.4.1 Pantalla principal

- Título `headline-lg` con la versión en `ui-etiqueta` mono; descripción `body-md`; conteo (secciones, páginas, en borrador) en una caja con filete; «Ver el documento», «Etiquetas» y «Nueva sección» con `x-button` (mismos permisos y eventos).
- Documento vacío: tarjeta con filete discontinuo, `ui-icono-caja-md` y «Crear la primera sección».
- Barra de filtros en `ui-tarjeta`: buscador `ui-control-buscador`, estados en `ui-segmentado` (radios con `aria-checked` de Alpine), «Sin capturas» (`aria-pressed`), Expandir y Colapsar. Sin coincidencias: tarjeta discontinua con `ui-enlace` «Quitar filtros».

#### 6.5.4.2 Secciones y jerarquía

- Sección en `ui-tarjeta` con cabecera en `background`, asa, plegar, `ui-icono-caja-md`, número, nombre `title-md`, estado en `ui-insignia` con punto, datos (páginas, borradores, identificador mono, última actualización) y descripción. «Categoría» y «Página» en `x-button` secundario compacto; menú «⋮».
- Categorías como filas separadas por filete, con su número y conteo; páginas sangradas debajo. Sin categoría en una caja discontinua. «Sin páginas todavía» y «Sección vacía» se conservan.

#### 6.5.4.3 Páginas, categorías y etiquetas

- Fila de página: asa, icono (artículo o borrador), número mono, título (enlace al editor si tiene permiso), resumen, estado, capturas y acciones (Escribir, Datos, duplicar, eliminar). Mismos `data-*` para el buscador y los filtros.

#### 6.5.4.4 Arrastre y reordenamiento

- JavaScript y métodos de persistencia **sin tocar**. Solo se pintó el hueco de arrastre (`.arrastrando`, fuera de `@layer`, regla R-42). La ayuda fija tiene el contenedor con `pointer-events: none`: no intercepta el puntero.

#### 6.5.4.5 Formularios y modales

- Sección, categoría y página: `ui-segmentado` para el estado, `ui-control` / `ui-control-con-icono`, `ui-ayuda`, sugerencias de etiquetas como píldoras, plantillas como tarjetas de opción con `ui-check`, pie con `x-button` y aviso de errores en `ui-error`. Mismos campos y validaciones.
- Etiquetas: `ui-aviso-info`, lista con filetes, etiqueta en `ui-insignia-marca`, conteo en `ui-insignia`, renombrar y quitar con `ui-accion`. «Quitar» sigue sin confirmación, como antes.
- Eliminación: `Structure.php` cambió solo la presentación de los 3 diálogos (`'icon' => 'error'`, `'color' => 'negative'`, R-39). Textos y consecuencias iguales.

#### 6.5.4.6 Traer páginas

- Lo usa solo la estructura (evento `paginas-traer` desde el menú de la sección). Pasó de `x-wire-modal-card` a `x-studio.modal`: origen con `x-studio.campo` + `ui-control`, buscador, lista con `ui-check`, vacío con `ui-vacio`, contador, botones con `x-button`. La copia sigue siendo del `Duplicador`.

#### 6.5.4.7 Menús

- Menú de la sección con `ui-menu`, `ui-menu-item`, `ui-menu-separador` y `ui-menu-item-peligro` (primer uso en un módulo). Mismas opciones, posición (abajo a la derecha), apertura con clic o Enter y cierre con clic fuera o Escape.

#### 6.5.4.8 Barra de ayuda e integración

- Ahora usa `lg:left-ui-sidebar` y `lg:[.menu-plegado_&]:left-ui-sidebar-plegado` (antes `lg:left-60` / `left-16`, de antes del shell). Aspecto: píldora en `surface` con filete y sombra.

**Patrones nuevos:** ninguno. Reglas nuevas R-42 y R-43.

**Diferencias justificadas respecto a Stitch:**

- Título `headline-lg` (R-36); Stitch usa Playfair.
- Ayuda fija clara en modo claro (Stitch la dibuja oscura): no hay token de superficie invertida (D-02).
- El hueco de arrastre es el de SortableJS (contorno discontinuo sobre `primary-soft`). Stitch dibuja además una línea de inserción y el rótulo «Posición original», que no existen en el aplicativo.
- Se conserva el campo «Ejemplo del buscador» del modal de sección, que Stitch no dibuja.

**Comportamientos anteriores encontrados (sin corregir, ver T-16 y T-17):**

- **T-16:** el orden de secciones puede guardarse mal cuando una categoría o página tiene el mismo número que una sección, porque el JavaScript envía también los `data-id` anidados. Reproducido en la base aislada.
- **T-17:** el orden de las páginas «Sin categoría» no se guarda; la lista vuelve a su orden al soltar. Mismo resultado con el código anterior.

**T-11 en Estructura documental:** resuelto en la pantalla, la barra, las filas, el menú, los 5 modales y la ayuda fija: 0 clases de color sueltas.

**T-05:** la ayuda fija ya usa las medidas del shell; no tapa la barra superior (queda a 16 px del borde inferior), queda centrada en el área de trabajo con el menú abierto y plegado, y no tapa la última sección al final del desplazamiento (el `pb-16` de la lista se conserva). En celular sigue oculta, como antes.

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` | ✔ |
| Pruebas | ✔ 453 / 10 / 1 361, igual que antes |
| Estructura y datos | ✔ En las 38 pantallas capturadas, mismo texto numérico (sin los tiempos relativos) y el mismo orden de `data-id` antes y después |
| Secciones | ✔ Valida el nombre; crea con descripción, estado «En preparación», ejemplo del buscador e identificador automático; edita; duplica desde el menú |
| Categorías | ✔ Crea, edita (identificador automático) |
| Páginas | ✔ Valida el título; categoría preseleccionada; crea con estado, etiquetas (escritas y sugeridas), plantilla y ruta; «Datos» precarga y pasa a «Sin categoría»; duplica; «Escribir» abre el editor (200) |
| Etiquetas | ✔ Renombra en todas las páginas y quita |
| Arrastre | ✔ Página dentro de su categoría (11,12,13 → 12,13,11), categoría dentro de su sección (7,8,9 → 9,7,8) y sección (5,6,7 → 5,7,6): cambia el orden visual, aparece «Orden actualizado», persiste al recargar, sin duplicados ni pérdidas. No se puede pasar una página a otra categoría (la base no cambia). Páginas sin categoría: ver T-17 |
| Filtros | ✔ Buscar, sin coincidencias + «Quitar filtros», Borradores, Sin capturas, Colapsar y Expandir |
| Menú | ✔ Abre con Enter, 4 opciones, dentro de la ventana, Escape lo cierra; no queda recortado |
| Eliminación | ✔ Página, categoría y sección: botón rojo, textos iguales, cancelar no borra, confirmar borra (solo desechables) |
| Traer páginas | ✔ Sin elegir avisa «Nada que traer»; lista las 5 páginas del proyecto 1; el buscador filtra; trae 2 al final de la sección, sin categoría, con el aviso «2 páginas traídas»; las páginas de origen quedan idénticas (id, título, sección, categoría, posición, contenido y fecha). El contador de elegidas aparece hasta la siguiente petición (`wire:model` diferido, anterior) |
| Accesos | ✔ Editor (Escribir, 200), Vista previa (200), Cómo escribir por el menú lateral (200) |
| Permisos | ✔ Admin y creador asignado ven asas, «Nueva sección» y menú; sin cambios de reglas |
| Teclado y contraste | ✔ Menú, segmentado, plegar, filtros y modales con teclado; foco visible. Contrastes 5.4 a 12.6 en claro y oscuro. Las asas no se enfocan con teclado (anterior: no hay reordenamiento por teclado) |
| Resoluciones | ✔ 1366, 1440, 1920, 2560, 3840 y 390, claro y oscuro, plegado y creador: sin desbordes; nombres largos recortados con «…»; modales con desplazamiento interno y pie a la vista. 4K, fluido (T-15) |
| Errores de JavaScript | 0 |
| Otros módulos | ✔ Pruebas funcionales del Panel y de Proyectos sin fallos. El modal «Datos de la página» del editor se ve migrado (es el mismo componente) |
| CSS compilado | 0 reglas cambiadas; 14 nuevas (tokens y `.arrastrando`), 30 utilidades viejas quitadas. Ninguna alcanza a `.documento` |
| Entregable | Con los datos y el orden originales (base restaurada): HTML idéntico byte a byte y PDF igual página por página, con y sin los cambios |
| Comparación | `_capturas/6.5.4-despues/comparativa-*.webp`: PNG anterior, Stitch, antes y después |

**Base de datos:** la copia aislada se restauró al terminar; se borraron los archivos de medios, construcciones e importaciones de prueba.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

**Recomendaciones para la 6.5.5 (Construcciones):** lanzador a `x-studio.modal` (último `x-wire-modal-card`, T-04); tabla con `EstiloDeTabla` y los patrones de Proyectos; decidir antes T-16 (una línea de JS) si se autoriza.

### 01/12/2026: corrección de T-16 (6.5.4.9) y fase 6.5.5, Construcciones

**Decisiones de Alberto sobre la 6.5.4 (01/12):** aprobada la migración de Estructura documental, R-42 y R-43; T-05 y T-11 resueltos en Estructura; aprobado el efecto sobre «Datos de la página» del editor. Autorizada **solo** la corrección de T-16. T-17: investigar sin corregir. Registrar el contador de «Traer páginas» (T-22) y la falta de reordenamiento con teclado (T-23). T-13, T-14 y T-15 siguen pendientes; `oscuro-puente.css` se conserva.

**Antes de empezar (verificado):** rama `crea-contenido`, último commit `ac04841`, con los 16 cambios de la 6.5.4 sin commit (se conservaron); la copia aislada coincide con el repositorio. Pruebas: 453 / 10 / 1 361.

#### 6.5.4.9 Corrección de T-16 (excepción funcional autorizada)

**Comprobaciones previas:**

1. Las secciones son hijos directos de `<ol data-ordenable="seccion">` (cada `<li data-id>`).
2. El selector está en un solo sitio: el `onEnd` compartido de `window.iniciarOrdenables` en `resources/js/app.js`, que usan las tres listas (secciones, categorías y páginas). No hay otros usos.
3. Para no tocar categorías ni páginas, la corrección se condiciona a `lista.dataset.ordenable === 'seccion'`.
4. Datos de prueba en la base aislada: un proyecto desechable con secciones 5 a 8, categorías 7, 8, 9, 11 y 12 (las 7 y 8 coinciden con secciones; las 11 y 12 con páginas) y páginas 11 a 20.

**Cambio (una condición en `resources/js/app.js`):**

```js
const filas = lista.dataset.ordenable === 'seccion'
    ? lista.querySelectorAll(':scope > [data-id]')
    : lista.querySelectorAll('[data-id]');
const ids = [...filas].map((fila) => fila.dataset.id);
```

**Reproducción antes y después** (el DOM se reordena como lo deja SortableJS y se ejecuta el `onEnd` real de la instancia; se capturan los ids que recibe Livewire y el orden guardado tras recargar; más un arrastre real con el ratón):

| Caso | Esperado | Antes: guardado | Después: enviado = guardado |
|---|---|---|---|
| Última sección al principio | 8,5,6,7 | ✘ 5,8,6,7 | ✔ 8,5,6,7 |
| Primera sección al final | 6,7,8,5 | ✘ 6,5,7,8 | ✔ 6,7,8,5 |
| Intermedias (B ↔ C) | 6,8,7,5 | ✘ 6,5,7,8 | ✔ 6,8,7,5 |
| Sección 7 (= categoría 7) al principio | 7,5,6,8 | ✘ 5,7,6,8 | ✔ 7,5,6,8 |
| Arrastre real: C sobre B | 5,7,6,8 | ✔ (por casualidad) | ✔ |
| Categorías de A: A5 (12 = página 12) al principio | 12,7,8,9,11 | ✘ 7,12,8,9,11 | ✘ igual: **T-18**, fuera del alcance autorizado |
| Páginas de A1: invertir | 13,12,11 | ✔ | ✔ |
| Páginas sin categoría | 17,16 | ✘ 16,17 | ✘ igual: **T-17** |

Antes se enviaban 20 ids para 4 secciones; ahora solo los 4 de las secciones. En todos los reordenamientos de secciones, cada sección conserva sus categorías y páginas (comparado en la base). Sin duplicados ni pérdidas; no se puede pasar un elemento de una lista a otra. 0 errores de JavaScript. Resultados en `_capturas/6.5.5-antes/t16-reproduccion.json` y `_capturas/6.5.5-despues/t16-*.json`.

**Prueba de regresión:** la infraestructura de pruebas es solo PHP (PHPUnit); no hay ejecutor de JavaScript ni navegador en las pruebas, y añadirlos sería una dependencia nueva. **Procedimiento reproducible en navegador:** con un proyecto que tenga una categoría con el mismo número que una sección, arrastrar la última sección al principio y recargar: el orden debe mantenerse. El script usado está descrito arriba (DOM + `onEnd` real + recarga).

**T-17 (investigado, sin corregir):** causa, archivos y riesgos en `PLAN_IMPLEMENTACION.md`, riesgo T-17. La corrección de T-16 no lo resuelve.

Suite completa después de la corrección: 453 / 10 / 1 361. Pruebas funcionales de la estructura (6.5.4) sin fallos. Una de sus comprobaciones se ajustó: «no se puede pasar una página a otra categoría» ahora compara a qué categoría pertenece cada página; antes comparaba también el orden, y SortableJS deja la página al final de su propia lista cuando se suelta fuera.

#### 6.5.5 Construcciones

**Inventario:** `admin/builds/index` (cabecera, selector «Nueva construcción», orden aviso → cifras → tabla); `livewire/builds/aviso-de-la-cola` (`AvisoDeLaCola`, rescata al montarse); `livewire/builds/resumen`; `Builds\Table` con `admin/builds/partials/{archivo,proyecto,cuando,diagnostico,acciones,pestanas}`; `livewire/builds/launcher` (`Builds\Launcher`, evento `construccion-abrir`), que solo se monta en el expediente del proyecto (botón «Construir documento» y `?construir=1`).

**Estados reales:** `BuildStatus` = `en_cola`, `construyendo`, `lista`, `fallida`; más los avisos de cada construcción y si el archivo existe o se depuró.

**Datos de prueba (base aislada):** con el motor real se construyeron en un proyecto desechable los 4 formatos, una construcción a la que se borró el archivo y otra depurada (`depurar()`); con la cola en `database` se encolaron dos, una con `created_at` envejecido 15 minutos y los trabajos con `available_at` envejecido 5 minutos (para reproducir el rescate y la cola detenida sin esperar). 70 capturas «antes» con la cola síncrona y 6 con la cola en `database` (`_capturas/6.5.5-antes`).

##### 6.5.5.1 a 6.5.5.3 Listado, tabla y selector

- Título `headline-lg` con el conteo en `ui-insignia`; descripción; «Nueva construcción» con `x-button` y el desplegable en `ui-menu` (mismo filtro a partir de 7 proyectos, mismo enlace `?construir=1`). En celular el desplegable se salía por la izquierda (anterior): ahora se abre hacia la derecha.
- Cifras encima de la tabla con la tarjeta de métrica (mismos datos y notas), montadas **después** del aviso de la cola, que sigue antes de la tabla.
- Celdas y estados según la tabla de `DESIGN_SYSTEM.md` (Construcciones). Acciones de fila sin cambios (ya eran `ui-accion`). Consultas, filtros, orden, paginación, columnas y permisos, iguales. `Builds/Table.php`: solo la confirmación en rojo (R-39). Sin vistas de rappasoft publicadas.

##### 6.5.5.4 a 6.5.5.8 Lanzador, formatos, avisos, recientes y acciones

- Lanzador en `x-studio.modal` (2xl): Escape, clic en el velo, cerrar, mismo sondeo cada 2 s mientras hay una construcción en proceso, mismos enlaces (`modo`, `comprimirImagenes`, `construir`, `refrescar`) y el botón deshabilitado si no se puede construir o hay una en marcha. «Ver todas las construcciones» a la izquierda del pie.
- Formatos con sus nombres y descripciones reales, como tarjetas de opción; formato inicial el del proyecto; «Reducir las capturas grandes» solo en los formatos para el cliente que no son PDF; en PDF, el texto «se reducen siempre»; en Markdown, el aviso de que lleva borradores.
- Avisos con `ui-aviso` (textos y condiciones iguales). Construcciones recientes como lista con «Descargar».

**Ya no queda ningún `x-wire-modal-card`** en las vistas (solo se menciona en comentarios).

**Diferencias justificadas respecto a Stitch:**

- Título `headline-lg` (R-36).
- Sin las etiquetas «HTML / ZIP / PDF / MD» de las tarjetas de formato del lanzador: no existen en el aplicativo.
- Pestañas por formato con iconos en lugar de puntos de color.
- El icono del lanzador junto al título y el interruptor reestilizado no se añadieron (el modal compartido no lleva icono; el interruptor es el de WireUI).

**T-11 en Construcciones:** resuelto (0 clases de color sueltas en sus vistas).

**Verificaciones:**

| Comprobación | Resultado |
|---|---|
| `npm run build` y pruebas | ✔ / ✔ 453 / 10 / 1 361 |
| T-16 de nuevo al final | ✔ Mismos resultados que después de la corrección |
| Listado | ✔ Aviso de rescate y la construcción rescatada en «Falló»; 10 filas; búsqueda; las 5 pestañas con su conteo; filtro por cliente; orden por fecha; página 2; 25 por página |
| Filas sin archivo | ✔ Sin descargar ni copiar enlace, con eliminar; descargarlas responde 404 (como antes) |
| Selector de proyecto | ✔ 5 proyectos construibles, Escape lo cierra, el enlace abre el expediente con el lanzador abierto; con teclado (Tab + Enter) |
| Accesos al lanzador | ✔ `?construir=1` y el botón del expediente; Escape y velo lo cierran |
| Formatos y opciones | ✔ Se construyó con el lanzador en los 4 formatos: HTML (abre, sin las páginas en borrador), ZIP con imágenes (`index.html`), PDF (`%PDF`), Markdown en ZIP (con borradores); «Reducir» se guarda; formato inicial correcto; flechas del teclado cambian el formato |
| Solo lo publicado | ✔ El resumen cuenta 7 de 10 páginas; el HTML no lleva la página en borrador |
| Avisos | ✔ Advertencias (9 puntos), impedimentos con el botón deshabilitado (proyecto sin publicar), «Sin pendientes», en cola, aviso de `queue:work` a los 25 s, cola detenida, construcción dada por perdida. **«Construyendo» solo se revisó en el código y en la insignia:** el worker terminó antes de poder verlo |
| Recientes y expediente | ✔ Recientes con «Descargar»; el bloque «Construcción y entrega» muestra la última y «Descargar la última» |
| Eliminación | ✔ Botón rojo, mismo texto; cancelar no toca registro ni archivo; confirmar borra registro y archivo (desechables) |
| Permisos | ✔ Sin cambios: el creador ve el listado, «Nueva construcción», descargar y eliminar, como antes |
| Teclado, contraste | ✔ Foco visible en el desplegable, en las tarjetas de formato y en los modales. Contrastes 5.9 a 14.6 |
| Resoluciones | ✔ 6 anchos, claro y oscuro, plegado y creador: sin desbordes; nombres de archivo recortados con «…» y tabla con desplazamiento propio en celular |
| Errores de JavaScript | 0 |
| Otros módulos | ✔ Pruebas funcionales del Panel, Clientes, Proyectos y Estructura sin fallos |
| CSS compilado | 0 reglas cambiadas; 2 nuevas (`ui-insignia-error`, `border-ui-warning/25`), 23 utilidades viejas quitadas |

**Entregables, con los mismos datos y opciones, antes y después:**

| Archivo | Resultado |
|---|---|
| HTML autocontenido (normal y con capturas reducidas) | Idéntico byte a byte |
| HTML + imágenes (ZIP) | Mismos archivos y mismo contenido; el ZIP en bruto difiere solo por la fecha de cada entrada (2 s de diferencia) |
| Markdown (ZIP) | Ídem: 9 archivos (11 con imágenes) con el mismo contenido; difieren solo las fechas internas |
| PDF | Mismas páginas, sin diferencias al compararlas como imagen |
| Imágenes | Con dos imágenes de prueba (2400 y 800 px): incrustadas en el HTML, copiadas al ZIP y en el PDF, iguales antes y después; con «Reducir», la de 2400 px pasa a 1600 px en ambos casos |
| 7 estilos | Netjer corporativo, Blueprint, Handbook, Knowledge Studio, Neo-brutalism, OpenDocs y Rexten corporativo: HTML idéntico byte a byte y PDF igual página por página en los 7. No se comprobaron ZIP ni Markdown por estilo (no dependen del estilo) |

**Base de datos y archivos:** la copia aislada se restauró y se borraron las construcciones, imágenes e importaciones de prueba. El podado del motor (3 por formato) borró durante las pruebas los archivos antiguos del proyecto 1 **en la copia aislada**; no afecta al repositorio ni a la base operativa.

**Pasos que tiene que dar Alberto:** `npm run build` (incluye el cambio de `app.js`) y `php artisan view:clear`.

**Recomendaciones para la 6.5.6 (Cómo escribir):** quitar el desenfoque del panel lateral (decisión ya tomada); usar `ui-tarjeta`, `ui-aviso` y `ui-enlace`; vigilar el índice pegajoso y su umbral de 170 px (T-05) y no tocar el editor.

### 01/12/2026: corrección de T-18 (6.5.5.9) y fase 6.5.6, Cómo escribir

**Decisiones de Alberto sobre la 6.5.5 (01/12/2026):** aprueba Construcciones; T-16 resuelto; T-11 resuelto en Construcciones; aprueba la migración del lanzador a `x-studio.modal` (**`x-wire-modal-card` ya no tiene ningún uso en las vistas**); autoriza únicamente la corrección funcional de T-18; T-17 sigue documentado sin corregir; T-19 a T-23 pendientes; T-24 para la 7.0; T-21 pasa a **riesgo de prioridad alta**; se registra como propuesta la **fase 8.0 «estabilidad y correcciones funcionales»**, después de la validación integral, sin iniciarla.

#### 6.5.5.9: corrección de T-18 (excepción funcional autorizada, regla R-44)

**Comprobaciones previas:** reproducido con el proyecto desechable 5 (categorías 7, 8, 9, 11 y 12 en la sección A; páginas 11 a 20, de modo que hay categorías y páginas con el mismo número). Las categorías son hijas directas de `<ol data-ordenable="categoria" data-padre="{sección}">`. La condición de T-16 admite añadir `categoria` sin tocar otra cosa.

**Corrección:** `resources/js/app.js`, en el `onEnd`: `['seccion', 'categoria'].includes(lista.dataset.ordenable)` usa `:scope > [data-id]`; la lista de páginas sigue con el selector de siempre. Comentario con la fecha de autorización. Sin cambios en el servidor, la base de datos ni el contrato del evento `reordenar`.

| Caso | Esperado | Enviado antes | Guardado antes | Enviado después | Guardado después |
|---|---|---|---|---|---|
| A5 (id 12 = página 12) al principio | 12,7,8,9,11 | 12,7,11,12,13,8,14,15,9,11 | 7,12,8,9,11 ✘ | 12,7,8,9,11 | 12,7,8,9,11 ✔ |
| A1 (con páginas 11-13) al final | 8,9,11,12,7 | 8,14,15,9,11,12,7,11,12,13 | 8,9,7,11,12 ✘ | 8,9,11,12,7 | 8,9,11,12,7 ✔ |
| A4 (id 11) entre A1 y A2 | 7,11,8,9,12 | (con páginas) | ✔ por casualidad | 7,11,8,9,12 | ✔ |
| Orden inicial | 7,8,9,11,12 | (con páginas) | ✔ | 7,8,9,11,12 | ✔ |
| Sección B (una sola categoría) | 10 | 10,18,19 | ✔ | 10 | ✔ |
| Secciones (T-16): primera al final, intermedia, id 7 al principio | — | — | ✔ | — | ✔ |
| Páginas de A1: invertir | 13,12,11 | — | ✔ | 13,12,11 | ✔ |
| Páginas sin categoría (T-17, no autorizado) | 17,16 | 17,16 | 16,17 ✘ | 17,16 | 16,17 ✘ (sin cambios, esperado) |
| Arrastre real con el ratón | 5,7,6,8 | — | ✔ | — | ✔ |

El orden se comprobó **después de recargar**. Tras la prueba, las 10 páginas siguen en su categoría y sección, las 6 categorías en su sección, sin duplicados ni pérdidas. `func654` (arrastres, restricciones entre categorías, traer páginas, etiquetas, permisos) sin fallos. 0 errores JS. Se repitió al final de la 6.5.6 con el mismo resultado.

**Prueba automática:** el proyecto no tiene infraestructura de pruebas de JavaScript (ni Dusk ni Jest) y no se añadieron dependencias. **Procedimiento en el navegador** (repetible): restaurar la base con el proyecto desechable, abrir su estructura, mover una categoría con el asa al principio y otra al final, recargar y comprobar el orden. En la copia de trabajo se automatizó con Playwright (`t18.py`): reordena el DOM, llama al `onEnd` real de SortableJS, captura el evento `reordenar` y compara tras recargar.

#### 6.5.6.1: inventario

| Pieza | Archivo | Notas |
|---|---|---|
| Página completa | `admin/ayuda/escribir.blade.php` | Ruta `admin.ayuda.escribir` (`routes/admin.php`, `GuiaDeEscritura::contenido()`). Índice fijo (`sticky`, 84 px), apartado activo por desplazamiento (umbral **170 px**), selector en el celular, copiar enlace, abrir como panel, volver arriba |
| Panel lateral | `livewire/ayuda/panel.blade.php` + `App\Livewire\Ayuda\Panel` | Vive en el layout (`<livewire:ayuda.panel />`). Se carga la primera vez que se abre. Apartados como pestañas, «Sintaxis rápida» (clic para copiar), búsqueda en el navegador, anterior y siguiente |
| Contenido | `resources/ayuda/escribir-contenido.md` → `MarkdownRenderer` | Igual en las dos vistas, dentro de `.documento` con la hoja del entregable base. No se tocó |
| Notas | `TiposDeNota` | El panel arma la sintaxis de las 8 notas desde ahí; solo su color es del portal |

- **Compartido:** el HTML de la guía, los iconos (`GuiaDeEscritura::ICONOS`) y el evento `ayuda-abrir`. **Exclusivo de la página:** índice fijo, umbral, selector, copiar enlace. **Exclusivo del panel:** pestañas, sintaxis rápida, búsqueda, velo.
- **Accesos:** menú lateral (escritorio y celular; botón con evento, no enlace), tarjeta del Panel (solo si no hay página para continuar), botón «Abrir como panel» de la página completa, botón «?» de la barra del editor y **Alt + H** desde cualquier pantalla. El parámetro `ancla` de `abrir()` no lo usa ningún acceso hoy.
- **Teclado:** Alt + H abre; Esc cierra primero el menú de apartados y luego el panel; al abrir, el foco va al buscador.
- **Dependencias del puente:** en oscuro, `.documento` conserva el papel blanco por `oscuro-puente.css` (deliberado, no se tocó). Las vistas no usaban otras reglas del puente.
- **Contratos registrados antes de modificar:** ids de los `h2`, `href="#id"` del índice, `x-ref` (`documento`, `cuerpo`, `buscador`), `#guia-apartado`, `aria-current`, `aria-labelledby="guia-titulo"`, títulos de los botones, eventos y atajos.

#### 6.5.6.2 a 6.5.6.7: migración

**Página completa:** índice y tip en `ui-tarjeta`; apartado activo en `primary-soft` con la barra en `primary`; artículo en `ui-tarjeta`; etiqueta «Guía para quien redacta» en `ui-etiqueta`; título `headline-lg` (R-36); botones `ui-btn` (Copiar enlace secundario, Abrir como panel primario, como en Stitch); selector del celular con `ui-control` sobre `surface`, **sin transparencia ni desenfoque**; pie en `surface-secondary` con `kbd` del patrón del buscador. Se conservan el orden, el layout fluido, el ancho de lectura `max-w-3xl` y todas las clases que llevaba `.documento`.

**Panel:** superficie `surface`, filete `border`, sombra `shadow-ui-overlay`; cabecera con `ui-icono-caja-md` y título `headline-md`; botones `ui-btn-terciario ui-btn-icono`; buscador `ui-control-buscador`; selector de apartados en `surface-secondary`; anterior y siguiente `ui-btn-secundario ui-btn-icono`; menú de apartados con `ui-menu` y `ui-menu-item`; «Regla de oro» con `ui-aviso-info`; estado vacío con `ui-vacio`; enlaces con `ui-enlace`; barras de desplazamiento `.barra-discreta`. **Velo:** `bg-ui-overlay/20`, **sin desenfoque** (antes `bg-slate-900/20 backdrop-blur-[1px]`); se dejó a la mitad del velo de los modales para no tapar lo que se escribe, como pedía su comentario. Posición (izquierda), ancho (`max-w-[520px]`), desplazamiento interno, eventos y atajos sin cambios.

**Contenido y ejemplos (sintaxis rápida):** cada tarjeta separa **qué es y para qué** (arriba: nombre o insignia y explicación) de **lo que se escribe** (debajo: caja en `font-ui-mono`). Se conservaron los botones de copiar existentes; no se añadió ninguno. Las insignias de las notas pasan a las rampas del sistema, como en Stitch: consejo y comprobación `exito`, recuerda `info`, advertencia y pendiente `aviso`, detalle técnico neutra, para profundizar `marca`, paso importante `error`. El resultado visual de la guía (`.documento`) no cambió.

**Patrón compartido ampliado:** `ui-control-con-icono` acepta también `select` (`:is(input, select).ui-control.ui-control-con-icono`), para el selector del celular. Todos sus usos actuales son `input`; no cambian. No hay patrones nuevos.

**T-11:** página y panel sin azul marino ni índigo (0 colores sueltos en las dos vistas). El editor, que abre el panel, conserva su diseño anterior hasta la 6.6.

#### 6.5.6.8: validación

**Archivos modificados (4):** `resources/js/app.js` (T-18), `resources/css/app.css` (selector de `ui-control-con-icono`), `resources/views/admin/ayuda/escribir.blade.php`, `resources/views/livewire/ayuda/panel.blade.php`. Ninguno creado. Sin cambios en rutas, permisos, consultas, base de datos, `oscuro-puente.css`, estilos documentales, `MarkdownRenderer`, motor, jobs ni contenido de la guía.

| Comprobación | Resultado |
|---|---|
| Build | ✔ |
| Suite | ✔ 453 pasan, 10 omitidas, 1361 aserciones |
| T-16 y T-18 al final | ✔ (tabla de arriba) |
| Contenido de la guía antes y después | ✔ Idéntico: HTML de `.documento` en la página (16 068 caracteres) y en el panel (17 908), texto visible de la página y textos de las 14 tarjetas de sintaxis rápida (cambió su orden visual, no su texto) |
| Índice | ✔ 10 enlaces = 10 apartados, con el menú abierto y plegado |
| Anclas | ✔ El título queda bajo la barra superior (~112 px) en 9 de 10. El último: ver T-25 (anterior al rediseño, igual antes y después) |
| Apartado activo al desplazar | ✔ Coincide con el último título que pasa el umbral, en todo el recorrido, abierto y plegado |
| Umbral de 170 px | Revisado y **sin cambios**: con la barra de 52 px y `scroll-mt-28` (112 px) el título queda por encima del umbral al saltar. Solo falla en el último apartado (T-25); cambiarlo es de comportamiento y necesita autorización |
| Índice fijo | ✔ A 84 px (barra + 2rem), no lo tapa la barra; el final de la guía se alcanza |
| Celular | ✔ Selector con los 10 apartados; al elegir uno, el título queda bajo el selector fijo (144 px contra 104 px) |
| Copiar enlace y Volver arriba | ✔ |
| Accesos al panel | ✔ Menú lateral (escritorio y celular), botón de la página completa, Alt + H, barra del editor; tarjeta del Panel con el creador. Para admin la tarjeta no aparece porque hay una página para continuar (comportamiento de siempre) |
| Teclado | ✔ Alt + H abre (también con el cursor en el editor, sin escribir una «h»); Esc cierra el menú y luego el panel; foco al buscador. Ver T-26 (sin trampa de foco, anterior) |
| Velo y cerrar | ✔ Clic fuera y botón X cierran |
| Desplazamiento interno | ✔ Sin desborde de la página, a 390, 1366, 1440, 1920, 2560 y 3840 px; el botón cerrar siempre visible |
| Editor | ✔ El texto del editor no cambia al abrir y cerrar el panel (botón, Alt + H, velo), en claro y oscuro |
| Contraste | ✔ Mínimo 4,65:1 en claro (botones primarios) y 6,46:1 en oscuro, fuera de `.documento` |
| Foco visible | ✔ En todos los controles del panel |
| Resoluciones | 1366×768, 1440, 1920×1080, 2560×1440, 3840×2160 y 390; claro y oscuro; menú abierto y plegado (1366). Sin desborde horizontal |
| Errores JS | 0 |
| Módulos anteriores | ✔ `func651`, `func652`, `func653`, `func654` sin fallos. `func655` (sobre la base de estados): un solo fallo, «construcciones recientes con Descargar» en el proyecto 1, porque los archivos de sus construcciones 11 y 12 ya no existen en el disco de la copia aislada (los podó el motor durante las pruebas de la 6.5.5). No tiene relación con esta fase |
| Entregables | ✔ HTML autocontenido idéntico al de la 6.5.5 (normalizando fechas) y PDF con el mismo texto y las mismas 8 páginas |

**Diferencias con Stitch:** el panel sigue a la **izquierda** (Stitch lo pone a la derecha; se pidió conservar la posición); el título de la página va en `headline-lg` Inter (R-36), no en Playfair; la guía conserva el aspecto del entregable (títulos con filete azul, notas de colores) porque `.documento` no se toca; la página mantiene su distribución (índice + artículo en tarjeta) en lugar de cabecera suelta sobre el fondo; no se añadieron funciones de Stitch («Copiado al portapapeles» como insignia, «Temas y bibliotecas»).

**Capturas:** `_capturas/6.5.6-antes`, `6.5.6-despues` (75 capturas cada una, con sus datos en JSON) y `6.5.6-comparativas` (antes / Stitch / después: página en claro y oscuro, panel en claro y oscuro, índice desplegado y panel desde el editor).

**Base de datos y archivos:** restaurada la copia aislada; borradas las construcciones, imágenes e importaciones de prueba.

**Pasos que tiene que dar Alberto:** `npm run build` (incluye `app.js` y `app.css`) y `php artisan view:clear`.

#### Cierre de la fase 6.5

| Módulo | Estado | Pendientes que quedan |
|---|---|---|
| Panel (6.5.1) | Migrado, validado (`9770350`) | T-15 (4K) |
| Clientes (6.5.2) | Migrado, validado (`ac04841`) | T-14, T-15 |
| Proyectos (6.5.3) | Migrado, validado (`ac04841`) | T-14, T-15, `veTodoElContenido()` para revisión |
| Estructura documental (6.5.4) | Migrado, aprobado (commit pendiente) | T-17, T-22, T-23 |
| Construcciones (6.5.5) | Migrado, aprobado (commit pendiente) | T-19, T-20, T-21 (alta), T-24 |
| Cómo escribir (6.5.6) | Migrado, pendiente de validación | T-25, T-26, T-27 |

- **Componentes compartidos que usan los seis:** `x-button` / `ui-btn`, `ui-tarjeta`, `ui-tarjeta-interior`, `ui-insignia`, `ui-etiqueta`, `ui-enlace`, `ui-aviso`, `ui-control`, `ui-menu`, `ui-vacio`, `ui-icono-caja`, `x-studio.modal` / `seccion` / `campo`, `.ui-tabla`. `x-wire-modal-card` ya no se usa en ninguna vista.
- **Correcciones funcionales hechas como excepción:** T-16 y T-18 (solo `app.js`).
- **Regresiones:** ninguna detectada en las pruebas de cada módulo repetidas al cierre.
- **Colores sueltos:** quedan en el editor (6.6) y en administración, autenticación y perfil (6.7).
- **Recomendación para la 6.6 (editor):** dividirla en ocho entregas (ver `PLAN_IMPLEMENTACION.md`, fase 6.6). Riesgos: la vista previa (R-08, T-06), el contenido Markdown y la inserción en el cursor, las capturas, el historial (restaurar sobrescribe), los estados de guardado y el aviso de salida, y la distribución del área de trabajo (dividido y cajón con desenfoque propio).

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
| Paginación | `specific/tailwind/pagination` | `nav[aria-label="Pagination Navigation"]`, `aria-current`, `aria-disabled` y las clases `relative` e `items-center` (como atributo `class~=` desde la 6.4) |
| Tabla vacía | `components/table/empty` | `wire:key^="empty-message-"` |

## Excepciones deliberadas a «sin colores sueltos»

- Miniaturas del selector de estilo y vistas previas del documento: conservan los colores de cada estilo (regla R-08).
