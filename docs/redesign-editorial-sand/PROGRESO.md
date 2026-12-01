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
| **Fase en curso** | 6.5.3 (Proyectos) terminada el 30/11/2026. **Esperando la validación de Alberto.** La 6.5.4 (Estructura documental) no está autorizada |
| **Rama** | `crea-contenido` |
| **Último commit** | `9770350` «nuevo diseño etapa 6.5.1 ok» (hecho por Alberto). Los cambios de la 6.5.2 (aprobada) y de la 6.5.3 están **sin commit** |
| **Pruebas** | Antes y después de la 6.5.3: **453 pasan, 10 se omiten (1 361 aserciones)** |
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
