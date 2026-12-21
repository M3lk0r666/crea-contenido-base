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
| **Fase en curso** | **8.0.3 aprobada técnicamente** (20/12/2026), pendiente solo el commit de Alberto (ACTA_CIERRE_8.0.3). Siguiente: 8.0.4 (T-17, T-23, T-22), **sin iniciar**: necesita autorización |
| **Rama** | `crea-contenido` |
| **Último commit** | `6497acd` «test: consolidar infraestructura de validacion multientorno (8.0.1-8.0.3)» (Alberto, 19/12/2026; 45 archivos): punto de recuperación previo a los cambios funcionales de la 8.0.3. Los bloques D a I están sin commit; Alberto hace los commits |
| **Migración pendiente en el equipo** | `2026_12_06_120000_cuenta_protegida_y_contrasena_provisional` (3 columnas en `users`). Registrada como no ejecutada en la 6.7.5; confirmar su estado al empezar la 8.0 (no se consultó la base) |
| **Pruebas** | **Windows (Alberto, 20/12/2026, XAMPP: PHP 8.5.12, MariaDB 10.4.32):** SQLite 910 / 0 (4 940); MariaDB Críticas 406 / 0 (3 081) en la 2.ª corrida (la 1.ª: 1 falla de reloj en `LimiteDeInicioDeSesionTest`, corregida con reloj fijo); incrementos 50/50 con 40/40; SMTP 21/21 y 42/42; referencia multientorno 6/6; raster Poppler 24.02 21 PDF, 294 páginas, 0 diferencias; navegador 420 = 411 + 9 conocidas. **Estabilización de la 8.0.3 (Linux, 19/12/2026):** SQLite 910 / 837 / 73 omitidas / 0 incompletas / 0 fallas (4 941); MariaDB Críticas 406 / 0 (3 081); incrementos concurrentes 50/50 exactos; HTTP A+B 100/100, C–G 50/50; SMTP 21 + 42; referencia exacta 6/6 y raster 0 diferencias; P-03 51/51, 51/51 y 39/39. **Cierre de la 8.0.3 (Linux, 19/12/2026):** SQLite 873 / 800 / 73 omitidas / 0 incompletas / 0 fallas (4 708 aserciones); MariaDB Críticas 369 / 0 (2 849); SMTP 63/63; referencia exacta 6/6, 42 + 2, 294 páginas, raster 0 diferencias (Poppler 24.02); P-03 43/43, 43/43 y 39/39. **8.0.3, bloques D–I (Linux, 19/12/2026):** SQLite 864 / 790 / 73 omitidas / 1 incompleta (H-8.0.3-03) / 0 fallas (4 619 aserciones); MariaDB 10.11.14 Críticas 360 / 359 / 1 incompleta / 0 (2 760); SMTP controlado 63/63 (21 + 42); P-03 34/34, 34/34 y 37/37. **Punto de control de la 8.0.3 (18/12/2026):** Linux SQLite 758 / 727 / 31 omitidas / 0 fallas, MariaDB 10.11.14 Críticas 296 / 0; Windows referencia 6/6, raster 0 diferencias (Poppler 24.02), Críticas 296 / 295 (T-80), navegador 396 + 10 conocidas, SMTP 21/21. **En el XAMPP de Alberto (8.0.2, 18/12/2026):** SQLite 754 / 721 aprobadas / 31 omitidas / 2 fallas (T-77, T-78); MariaDB 10.4.32 `Criticas` 295 / 294 / 1 falla (T-77). Al cierre de la 8.0.1 (entorno aislado): SQLite **754 pruebas, 723 aprobadas, 31 omitidas, 0 fallos (3 632 aserciones)**; MariaDB `Criticas` 295 / 1 918; referencia documental 42 entregables y 294 páginas PDF sin diferencias; navegador 406 comprobaciones por ejecución (398 aprobadas, 8 «conocido»), repetidas y en orden inverso |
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

### 02/12/2026: fase 6.6.1, Editor (inventario, distribución general y barra superior)

**Decisiones de Alberto sobre la 6.5.6 (02/12/2026):** aprueba Cómo escribir; T-16 y T-18 resueltos; T-11 resuelto en los seis módulos operativos; **fase 6.5 terminada**; aprueba R-45; T-25 a la fase 8.0; T-26 con T-13 para la accesibilidad de la 7.0; T-27 decidido (se conserva el ajuste de línea, no se toca `.documento`); T-17 y los demás pendientes se mantienen; la 8.0 sigue como propuesta; sin correcciones funcionales nuevas. Autoriza la 6.6 con la división en ocho entregas y **solo** el inventario y la 6.6.1.

#### Verificación inicial

Rama `crea-contenido`, último commit `a2c5d1a` («nuevo diseño etapas 6.4 y 6.5 con T-18 ok»), árbol limpio, sin locks. La copia de trabajo coincide con la de Alberto (430 archivos de código, misma suma) y las 143 referencias de Stitch están intactas. Build ✔; suite ✔ 453 / 10 / 1361.

**`func655` con construcciones nuevas:** sobre una copia de la base de estados se construyeron dos entregables nuevos del proyecto 1 (HTML y PDF, con archivo en disco). El caso que fallaba («construcciones recientes con Descargar» en el proyecto 1) **pasa**: el fallo anterior se debía solo a la falta de archivos. Aparecen dos fallos que provoca la propia preparación y no el aplicativo: «por página 25 → 20 filas» (la prueba espera 20 filas fijas y ahora hay 22) y «orden por fecha cambia» (la prueba compara la columna del proyecto; con las dos construcciones nuevas del proyecto 1 arriba, la primera fila es del mismo proyecto antes y después de ordenar, aunque sea otra construcción). No bloquean la 6.6.1. Se repitió al final con el mismo resultado (45 correctas).

#### Inventario del Editor

**Piezas:**

| Pieza | Archivo | Qué hace |
|---|---|---|
| Pantalla | `admin/content/editor.blade.php` | Layout del portal con migas (cliente › proyecto › Contenido › página) y monta los cinco componentes |
| Editor | `livewire/content/page-editor.blade.php` + `App\Livewire\Content\PageEditor` | Barra de trabajo, índice, escritura, vista previa. Alpine `editorMarkdown()` en `@script` |
| Datos de la página | `livewire/content/page-form` + `PageForm` | Modal (`x-studio.modal`, migrado en la 6.5.4). Evento `pagina-editar` |
| Historial | `livewire/content/historial-pagina` + `HistorialPagina` | Modal `x-studio.modal` 5xl. Evento `historial-abrir`; al restaurar emite `pagina-restaurada` |
| Notas de revisión | `livewire/content/comentarios-pagina` + `ComentariosPagina` | Modal `x-studio.modal` 2xl. Evento `comentarios-abrir`; emite `comentarios-cambiaron` |
| Capturas | `livewire/content/capturas` + `Capturas` | Cajón fijo a la derecha, **sin velo a propósito** (z-50, Esc cierra). Evento `capturas-abrir`; al insertar emite `insertar-en-editor` |
| Cómo escribir | `livewire/ayuda/panel` (layout) | Migrado en la 6.5.6. Evento `ayuda-abrir` y Alt + H |

**Relación entre componentes (eventos):** `page-editor` → `pagina-editar` → `PageForm` → `contenido-actualizado` → `PageEditor::refrescarDatos`. `page-editor` → `historial-abrir` → `HistorialPagina` → `pagina-restaurada` → `PageEditor::recargar` (repone `body_md` y `guardado`). `page-editor` → `comentarios-abrir` → `ComentariosPagina` → `comentarios-cambiaron` → `PageEditor::contarNotas` (contador). `page-editor` → `capturas-abrir` → `Capturas` → `insertar-en-editor` (ventana) → `editorMarkdown.insertar()`. Variables del proyecto → `insertar-en-editor`. `ayuda-abrir` → panel del layout.

**Estado de Alpine (`editorMarkdown`, solo en el navegador, no se conserva al recargar):** `indice` (cajón del índice abierto), `conVista` (vista previa visible, empieza en `true`), `ancho` (`escritorio` / `movil`). Funciones: `lineas`, `palabras`, `caracteres`, `hayCambios` (`$wire.body_md !== $wire.guardado`), `salir(evento)`, `area()`, `insertar`, `envolver`, `envolverLinea`, `listaNumerada`. Las únicas preferencias que se conservan al recargar son las del shell (`portal-tema`, `portal-menu`).

**Atajos:** Ctrl + S y Cmd + S guardan (`x-on:keydown.ctrl.s.prevent.window="$wire.guardar()"`); Alt + H abre Cómo escribir; Esc cierra el cajón del índice, el de capturas, los modales y la ayuda.

**Guardado:** solo manual (botón o Ctrl + S); **no hay autoguardado**. `guardar()` renderiza, archiva la versión anterior en el historial, actualiza `body_md`, `body_html` y `updated_by`, y pone `guardado = body_md`; avisa con una notificación de WireUI. Estados reales: **Guardado** / **Sin guardar** (calculado en el navegador), **Guardando** (spinner en el botón, `wire:loading` con `wire:target="guardar"` y el botón deshabilitado), sin estado de error propio (un error de servidor lo muestra Livewire). Publicación: **Publicada** / **Borrador**, desde `Page::esBorrador()`; se cambia en «Datos de la página», no en el editor.

**Aviso de salida:** `salir()` con `confirm()` en los enlaces del índice y en «Ir a la estructura completa». No hay `beforeunload` (T-29).

**Contratos que se conservan:** `x-data="editorMarkdown()"` y sus escuchas en la raíz; `x-ref="texto"`; `wire:model.live.debounce.400ms="body_md"`; `wire:click="guardar"`, `wire:loading.attr="disabled"`, `wire:target="guardar"`; `wire:click="usarPlantilla(id)"`; los `$dispatch` de los seis eventos; `aria-label` de las tres zonas («Índice del documento», «Texto de la página», «Vista previa»); `aria-current="page"`; `wire:key="arbol-s-{id}"`; títulos de los botones; `x-on:click="salir($event)"` en los enlaces; la posición del cursor y la selección (`setRangeText` y `focus` en las funciones de inserción). No hay `data-*` propios ni JavaScript fuera de la vista.

**Dependencias:** `MarkdownRenderer` (vista previa y guardado), `BibliotecaDeMedios` (URLs de capturas), `VariablesDelProyecto`, `VariablesDelEstilo` + `CatalogoDeEstilos` (colores del estilo en el `style` de la hoja), `TiposDeNota`, `PageTemplate`, `HistorialDePaginas`. La hoja de la vista previa lleva `.documento` y la hoja del entregable (R-45, T-06).

#### Distribución actual

- **Raíz:** `-m-4 sm:-m-6 xl:-m-8` (anula el relleno del `main` del shell) y, desde `lg`, `h-[calc(100vh-theme(spacing.ui-topbar))]`: el editor ocupa exactamente el alto bajo la barra del shell (R-34). La página no se desplaza en escritorio; cada panel controla su desplazamiento.
- **Barra de trabajo** (fija arriba del editor, no pegajosa): título con número, sección · categoría (≥ 1280 px), referencia, estados, Ver en el documento, Datos, Guardar. Con el menú abierto a 1366 y 1440 px se parte en dos filas (95 px); con el menú plegado o desde 1920, una fila (67 px). Así estaba antes y así queda.
- **Índice:** columna fija de 256 px (288 px desde 1536); por debajo de 1280 px es un cajón (`fixed`, z-50, 320 px) con velo (z-40). Desplaza su lista por dentro.
- **Escritura:** `flex-[1.2]`; barra de herramientas, plantillas, textarea (desplaza por dentro), aviso «Hay que revisar» (máx. 160 px) y barra de estado.
- **Vista previa:** `flex-1`, se oculta con el botón de la barra de herramientas (modo «sin vista previa»); desplaza por dentro. **Son los dos únicos modos que existen.**
- **Celular (< 1024 px):** todo apilado y la página se desplaza; el textarea tiene `min-h-[28rem]` y la vista previa `min-h-[24rem]`.
- **Superposiciones:** velo del cajón del índice (`bg-slate-900/40 backdrop-blur-[2px]`, z-40, solo < 1280 px, se abre con el botón «Índice del documento», cierra con clic o Esc); cajón de capturas (z-50, sin velo); modales; panel de ayuda.
- **Valores fijos:** 256/288/320 px del índice, `min-h` del celular, `max-h-40` del aviso, `max-w-3xl` / `max-w-[390px]` de la hoja. Lo demás depende del shell.

**Dimensiones útiles (después; idénticas a las de antes, salvo Guardar, 2 px más ancho):**

| Ancho | Barra (alto) | Índice | Textarea | Vista previa |
|---|---|---|---|---|
| 1366 | 95 | 256×621 | 463×454 | 386×621 |
| 1366, menú plegado | 67 | 256×649 | 568×502 | 473×649 |
| 1440 | 95 | 256×753 | 503×586 | 420×753 |
| 1440, menú plegado | 67 | 256×781 | 608×634 | 507×781 |
| 1440, sin vista previa | 95 | 256×753 | 923×606 | — |
| 1920 | 67 | 288×961 | 748×814 | 623×961 |
| 2560 | 67 | 288×1321 | 1097×1174 | 914×1321 |
| 3840 | 67 | 288×2041 | 1795×1894 | 1496×2041 |
| 3840, menú plegado | 67 | 288×2041 | 1900×1894 | 1583×2041 |
| 390 | 159 | cajón | 390×448 | 390×857 (debajo) |

#### Stitch frente al aplicativo

**Solo en Stitch (no se implementan; necesitarían autorización):** selector Edición / Dividido / Vista previa en la barra del shell; escala de la vista previa («Auto · 100 %»); botón para ocultar imágenes en la vista previa; «Markdown válido» en la barra de estado; botones H2 y H3 separados; «Notas» e «Historial» con texto; botón para plegar el índice; «Insertar» en cada variable; «Ayuda» con texto.

**Solo en el aplicativo (posteriores a Stitch; se conservan):** número de la página (1.1.1) y referencia `#seccion/pagina`; plantillas cuando la página está vacía; aviso «Hay que revisar» con enlaces rotos y variables sin valor; contador de notas pendientes; desplegable de los cinco tipos de nota (hoy dentro del índice, T-28); valores de las variables con «sin valor»; botón «Capturas» también en la cabecera de la vista previa; ancho computadora / celular; «Ver en el documento» que abre en la página; iconos en Ver en el documento y Datos.

#### 6.6.1: qué se cambió

**Archivo modificado (1):** `resources/views/livewire/content/page-editor.blade.php`. Nada más.

- **Barra de trabajo:** superficie `surface` y filete `border`; título `headline-md` con el número en `font-ui-mono` atenuado; sección y categoría en `ui-etiqueta`; referencia en `font-ui-mono` `mono-sm`. Estados: **Guardado** `ui-insignia` neutra con icono de check en `success`; **Sin guardar** `ui-insignia-aviso` con punto; **Publicada** `ui-insignia-exito` y **Borrador** `ui-insignia-aviso` con punto (las mismas de la estructura). Todos con texto. Separador `bg-ui-border`. Botones con `x-button`: Ver en el documento y Datos de la página secundarios (con su icono y su texto oculto bajo 768 px, como antes), Guardar primario con `cargando="guardar"` (el mismo cambio de icono por spinner que tenía) y los mismos `wire:click`, `wire:loading.attr` y `wire:target`. Botón del índice (< 1280 px) `ui-btn-secundario ui-btn-icono`.
- **Superficies:** índice y escritura en `surface` con filete `border`; columna de la vista previa en `surface-secondary`; sombra del cajón `shadow-ui-overlay`.
- **Velo del cajón del índice:** `bg-ui-overlay/40` (el velo del sistema), **sin desenfoque**. Mismas condiciones, eventos, capa (z-40), transición y cierre.
- Se eliminó la variable `$btnSecundario`, que ya no se usaba.
- **No se tocaron:** interior del índice, barra de herramientas, plantillas, textarea, avisos, barra de estado, cabecera y hoja de la vista previa, script de Alpine, componentes PHP, modales, capturas.

**T-11 parcial:** de 237 clases de color sueltas en la vista quedan 181. En oscuro, la barra superior y las superficies son cálidas; el interior del índice, la barra de herramientas, el textarea, la barra de estado y la cabecera de la vista previa siguen en azul marino del puente hasta sus entregas.

**Sin patrones nuevos.** Reutilizados: `x-button` (con `cargando` y `href`), `ui-btn`, `ui-insignia` (+ `-exito`, `-aviso`, `-punto`), `ui-etiqueta`, `bg-ui-overlay`, `shadow-ui-overlay`.

#### Validación

| Comprobación | Resultado |
|---|---|
| Build y suite | ✔ 453 / 10 / 1361 |
| `func655` | ✔ 45; los dos fallos de la preparación explicados arriba |
| `func651` a `func654`, `t18` | ✔ sin fallos (en `t18`, solo T-17, como siempre) |
| Apertura, título, estados | ✔ «Guardado» y «Publicada» al abrir; «Borrador» en la página 2 |
| Escribir → «Sin guardar»; Ctrl + S y botón → «Guardado» | ✔ Con persistencia tras recargar (proyecto desechable 5) |
| Texto sin guardar intacto | ✔ Al cambiar el tema (dos veces), plegar y desplegar el menú, ocultar y mostrar la vista previa, cambiar el ancho de la vista previa, Cómo escribir (botón y Alt + H), Capturas, Notas, Historial, Datos de la página y al cambiar la ventana a 1366, 390, 2560 y 1440 px |
| Selección del texto | ✔ Se conserva tras abrir y cerrar el historial |
| Aviso de salida | ✔ En el índice y en «Ir a la estructura completa»: pregunta y, al cancelar, se queda con el texto |
| Herramientas Markdown | ✔ Negritas envuelve la selección, Título antepone `## `, la vista previa se actualiza |
| Árbol | ✔ Buscar filtra; navegar a otra página |
| Vista previa | ✔ HTML y estilos calculados (`style` con los colores del estilo, fuente, colores de los títulos) idénticos antes y después |
| Celular | ✔ Guardar visible sin desplazar; el cajón del índice abre, el velo y Esc lo cierran |
| Teclado y foco | ✔ El tabulador recorre Ver en el documento, Datos, Guardar, buscador del índice…; foco visible en todos |
| Contraste de la barra | ✔ Mínimo 4,65:1 en claro (Guardar) y 7,24:1 en oscuro |
| Resoluciones | 1366×768, 1440, 1920×1080, 2560×1440, 3840×2160 y 390; claro y oscuro; menú abierto y plegado. Sin desborde horizontal; en escritorio la página no se desplaza |
| Errores JS | 0 |
| Entregables | ✔ HTML idéntico al de la 6.5.6 (normalizando fechas) y PDF con el mismo texto; la única diferencia visual es el dígito de la fecha (01 → 02) |

**Capturas:** `_capturas/6.6.1-antes`, `6.6.1-despues` (33 cada una, con medidas en JSON) y `6.6.1-comparativas` (antes / Stitch / después: dividido claro y oscuro, sin vista previa, menú abierto y cajón en celular).

**Base de datos y archivos:** restaurada la copia aislada; borradas las construcciones de prueba.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

**Recomendaciones para la 6.6.2 (árbol):** migrar el interior del `nav` con los patrones de la estructura (6.5.4): filas con `primary-soft` para la página actual, números en mono, punto de borrador como `ui-insignia-punto` con texto accesible, buscador `ui-control-buscador`, variables con `ui-menu`. Conservar el filtro (normalización de acentos), `aria-current`, `salir($event)` y los `x-data` anidados. Decidir antes qué se hace con T-28 (el desplegable de notas vive dentro del árbol): la opción mínima es dejarlo donde está con el estilo nuevo; llevarlo a la barra de herramientas necesita autorización.

### 02/12/2026: fase 6.6.2, Editor (árbol de navegación documental)

**Decisiones de Alberto sobre la 6.6.1 (02/12/2026):** aprueba la barra superior, las superficies exteriores y el velo del cajón; aprueba R-46; se conservan las dimensiones útiles, los dos modos de trabajo (sin los tres de Stitch), el guardado manual (sin autoguardado) y no se agregan «Markdown válido» ni la escala de la vista previa. **T-28:** traslado aprobado conceptualmente a una sola instancia en la barra de herramientas, **en la 6.6.3**; en la 6.6.2 solo apariencia. **T-29:** prioridad alta; se evalúa en la 6.6.8; sin `beforeunload` todavía. Sin correcciones funcionales nuevas.

#### Verificación inicial

Rama `crea-contenido`, último commit `a2c5d1a`; cambios de la 6.6.1 sin confirmar (se conservan). Copias iguales (misma suma de los 430 archivos de código y de los 5 documentos); 143 referencias de Stitch intactas. Build ✔; suite ✔ 453 / 10 / 1361.

#### `func655` con datos controlados

**Preparación reproducible** (`prepara655.sh`, solo en la copia de trabajo): copia de la base de estados de la 6.5.5 y dos construcciones nuevas del proyecto 1 (HTML y PDF, con archivo en disco). El script informa qué construcciones «listas» no tienen archivo: son las que la prueba usa a propósito para «Archivo borrado».

**Ajustes al script** (`func655b.py`, copia de `func655.py`; el aplicativo no cambió):

| Comprobación | Antes | Ahora (equivalente o más estricta) |
|---|---|---|
| Listado: 10 filas por página | `== 10` | `== min(10, construcciones en la base)` |
| Por página 25 | `== 20` (fijo) | `== min(25, construcciones en la base)` y sin identificadores repetidos |
| Orden por fecha | La primera celda de la columna «Proyecto» cambia | Orden inicial **descendente** por la fecha real de la base (con los `rowpk` de las filas, sin repetidos); tras ordenar, **ascendente** por la fecha real, distinto del inicial y empezando por una de las construcciones más antiguas |

Resultado: **48 correctas, 0 fallos, 0 errores JS** (al inicio y al final de la entrega). Con eso quedan explicados del todo los dos fallos de la 6.6.1: eran del script, no del aplicativo.

#### Inventario del árbol

| Pieza | Qué hace | Contratos |
|---|---|---|
| Contenedor | `nav aria-label="Índice del documento"`, `x-data="{ filtro: '' }"`, columna fija ≥ 1280 px y cajón por debajo | `x-bind:class` con `indice`, `x-on:keydown.escape.window="indice = false"` |
| Encabezado | «Estructura», versión del proyecto, botón cerrar (solo en el cajón) | `x-on:click="indice = false"` |
| Buscador | Filtra páginas por título de menú + número, **sin distinguir acentos** (normaliza el texto en el servidor con `Str::ascii` y la búsqueda en el navegador con `normalize('NFD')`) | `x-model="filtro"`; al haber texto se abren todas las secciones y grupos |
| Secciones | Botón con número, nombre y conteo de páginas; abierta si es la de la página actual | `x-data="{ abierta: … }"`, `aria-expanded`, `wire:key="arbol-s-{id}"` |
| Grupos | Una por categoría (también vacías) más «Sin categoría» si la sección tiene páginas sueltas; abierto si contiene la página actual o es el único | `x-data="{ abierto: … }"`, iconos de carpeta abierta/cerrada |
| Páginas | Enlace a su editor con número (las sueltas no llevan) y título de menú; la actual con barra, fondo y lápiz; borrador con un punto | `x-on:click="salir($event)"`, `x-show` del filtro, `aria-current="page"` |
| Pie | Variables del proyecto (popover que inserta `{{variable}}`) e «Ir a la estructura completa» | `$dispatch('insertar-en-editor')`, `salir($event)` |
| «Insertar una nota» (T-28) | Desplegable con los 8 tipos de `TiposDeNota`, una instancia por grupo | `insertar(@js($tipo['markdown']))` del `editorMarkdown` padre |

- **Estados vacíos:** no hay; una búsqueda sin resultados deja ver las cabeceras de sección y de grupo sin páginas (comportamiento de siempre, no se agregó un mensaje).
- **Desplazamiento:** solo la lista (`overflow-y-auto`); el encabezado y el pie quedan fijos. No hay desplazamiento automático a la página activa; al abrir, la activa queda visible porque solo se despliega su sección y su grupo.
- **Preferencias:** ninguna se conserva al recargar.
- **Nombres largos:** se recortan con puntos suspensivos; el nombre completo está en el texto del enlace (lo leen los lectores de pantalla) y en el título de la página abierta. No hay `title` con el nombre (no se agregó).

#### Qué se cambió (solo el bloque `nav` de `page-editor.blade.php`)

- **Encabezado:** «Estructura» en `label-sm` mayúsculas atenuado; versión en `ui-etiqueta` mono; cerrar del cajón `ui-btn-terciario ui-btn-icono ui-btn-compacto`.
- **Buscador:** `ui-control ui-control-buscador ui-control-con-icono`.
- **Secciones:** `title-sm`; la actual en `on-surface`, las demás en `on-surface-secondary` medio; chevron y conteo (mono) atenuados.
- **Grupos:** `label-lg` en `on-surface-secondary`; carpetas y «N pág» atenuados; guía vertical `border-ui-border`.
- **Páginas:** `body-sm` en `on-surface-secondary`, número en mono atenuado; hover `surface-secondary`. **Activa:** `primary-soft` / `on-primary-soft`, barra `primary` y lápiz (su número también en `on-primary-soft`). **Borrador:** punto `warning` con su `title` y, nuevo, el texto «Borrador» solo para lectores de pantalla (antes el punto no tenía texto accesible). Foco visible con anillo `primary` interior en secciones, grupos, páginas y pie.
- **«Insertar una nota»:** botón `ui-btn-terciario ui-btn-icono ui-btn-compacto` (activo en `surface-secondary`), menú `ui-menu` con `ui-menu-item`. Mismas instancias, opciones, posición e inserción.
- **Pie:** variables sobre `surface-secondary` con icono `primary-text`; su popover en `ui-menu` con `ui-menu-item`, nombre en mono `primary-text` y «sin valor» en `on-warning-soft`; «Ir a la estructura completa» como fila atenuada.
- **Barras de desplazamiento:** `.barra-discreta` en la lista y en el popover.
- **T-11:** de 181 clases de color sueltas en la vista quedan **87** (94 eliminadas en el árbol, 0 restantes en él). Quedan las de la barra de herramientas, plantillas, textarea, avisos, barra de estado y cabecera y hoja de la vista previa.
- **Sin patrones nuevos.**

#### Validación

Datos desechables: copia de la semilla con una quinta sección de nombre largo, tres categorías (una de nombre largo), 24 páginas con títulos largos y en borrador y 3 anexos sin categoría (37 páginas en el proyecto 5).

| Comprobación | Resultado |
|---|---|
| Build y suite | ✔ 453 / 10 / 1361 |
| `func655b` | ✔ 48 / 0 |
| `func651` a `func654`, `t18`, `editor661` | ✔ (en `t18`, solo T-17; `editor661` 35/35, vista previa idéntica) |
| Orden documental | ✔ Las 37 páginas en el orden de la base (secciones, categorías, páginas, sueltas al final) |
| Secciones y conteos | ✔ 5 secciones con número y conteo |
| `aria-current` | ✔ Solo en la página activa |
| Borradores | ✔ Indicador en exactamente las 9 páginas en borrador, ahora con texto accesible |
| Búsqueda | ✔ «configuracion», «Configuración» y «CONFIGURACIÓN» → 3; «anexo» → 3; «sin categoria» → 3; «zzzqqq» → 0; al limpiar vuelve al estado inicial |
| Expandir y colapsar | ✔ Secciones (las no actuales empiezan cerradas) y categorías |
| Navegación con contenido guardado | ✔ Misma categoría, otra categoría, otra sección y página sin categoría, sin aviso |
| Con cambios pendientes | ✔ En los cuatro casos pregunta y, al cancelar, conserva el texto, la página activa, «Sin guardar» y la selección; al confirmar navega y el texto pendiente no se guarda |
| «Ir a la estructura completa» | ✔ Cancelar se queda; confirmar va a la estructura |
| «Insertar una nota» | ✔ 12 instancias, 8 opciones, inserta en el cursor y se cierra |
| Desplazamiento (documento extenso) | ✔ Primer y último elemento alcanzables, activa visible al abrir, sin desborde horizontal |
| Cajón (1279, 1024 y 390 px) | ✔ Abre, velo sin desenfoque (z 40/50, 320 px), desplaza por dentro, Esc, velo y botón cierran, navega. A 1280 px el índice es fijo y no hay botón |
| Teclado y foco | ✔ Foco visible en secciones, grupos y páginas; Enter abre y cierra |
| Contraste del árbol | ✔ Mínimo 5,24:1 en claro y 6,46:1 en oscuro (antes 2,29:1 y 3,45:1: números y conteos en slate-400) |
| Resoluciones | 1366×768, 1440, 1920×1080, 2560×1440, 3840×2160 y 390; claro y oscuro; menú abierto y plegado. Sin desborde horizontal |
| Dimensiones útiles | ✔ Idénticas a las de la 6.6.1 en todas las resoluciones |
| Barra superior y escritura | ✔ Sin cambios (`editor661`) |
| Errores JS | 0 |
| Entregables | ✔ HTML idéntico y PDF con el mismo texto (solo cambia el dígito de la fecha) |

**Capturas:** `_capturas/6.6.2-antes`, `6.6.2-despues` y `6.6.2-comparativas` (árbol en claro y oscuro, árbol del documento extenso, editor completo y cajón a 1024 px).

**Base de datos y archivos:** restaurada la copia aislada; borradas las construcciones de prueba.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

#### Para la 6.6.3: herramientas de escritura y propuesta de T-28

**Inventario de la barra de herramientas** (`section aria-label="Texto de la página"`):

| Botón | Acción | Función |
|---|---|---|
| Título (`ri-heading`) | `envolverLinea('## ')` | Antepone `## ` a cada línea seleccionada |
| Negritas, Cursiva | `envolver('**','**')`, `envolver('*','*')` | Envuelven la selección (o «texto») |
| Pasos numerados | `listaNumerada()` | Numera las líneas seleccionadas |
| Viñetas | `envolverLinea('- ')` | |
| Tabla | `insertar(tabla)` | Plantilla de tabla de 2 columnas |
| Enlace a otra página | `insertar('[texto](#seccion/pagina)')` | |
| Capturas | `$dispatch('capturas-abrir')` | Cajón de capturas |
| Notas de revisión | `$dispatch('comentarios-abrir')` | Con contador de pendientes |
| Historial | `$dispatch('historial-abrir')` | |
| Cómo escribir | `$dispatch('ayuda-abrir')` | |
| Vista previa (≥ 1024 px) | `conVista = ! conVista` | Mostrar u ocultar |

Debajo: plantillas (solo con la página vacía, `wire:click="usarPlantilla(id)"`), textarea (`x-ref="texto"`, `wire:model.live.debounce.400ms="body_md"`), aviso «Hay que revisar» y barra de estado (líneas, palabras, caracteres, avisos, «Ctrl + S para guardar»). Todas las inserciones usan `setRangeText` sobre la selección actual, devuelven el foco y disparan `input` para avisar a Livewire.

**Propuesta técnica para trasladar «Insertar una nota» (sin implementar):**

1. Quitar el bloque `<div class="relative" x-data="{ abierto: false }" …>` del bucle de grupos del índice (hoy una copia por grupo).
2. Ponerlo **una sola vez** en la barra de herramientas, en el grupo de inserción, después de «Enlace a otra página» y antes del espacio flexible, con el mismo `x-data`, `x-on:keydown.escape`, `x-on:click.outside`, `x-transition` y el mismo `@foreach ($tiposDeNota …)` con `x-on:click="insertar(@js($tipo['markdown'])); abierto = false"`.
3. Sigue dentro de la raíz `editorMarkdown`, así que `insertar()` es la misma función: misma posición del cursor, misma sustitución de la selección (el clic en un botón no mueve la selección del textarea) y el mismo evento `input`.
4. El menú (`ui-menu`, 288 px) se abre hacia abajo desde la barra, fuera de cualquier contenedor con desplazamiento: deja de recortarse. La barra no tiene `overflow` y el menú lleva `z-20`, sobre el textarea. Si queda cerca del borde derecho a anchos chicos, alinearlo a la izquierda del botón (`left-0`) basta, porque va antes del espacio flexible.
5. Comprobar: una sola instancia, las 8 opciones en el mismo orden, inserción con y sin selección, cursor al final de lo insertado, foco en el textarea, Esc y clic fuera cierran, «Sin guardar» aparece, la vista previa muestra la nota, en claro y oscuro y a 390 px (la barra se parte en dos filas).

### 02/12/2026: fase 6.6.3, Editor (área de escritura, barra de herramientas y T-28)

**Decisiones de Alberto sobre la 6.6.2 (02/12/2026):** aprueba el árbol y R-47; `func655` resuelto; se conservan los scripts reproducibles y las comprobaciones reforzadas, las dimensiones útiles y T-11 parcial; sin mensaje nuevo para búsquedas sin resultados; T-29 sigue en prioridad alta para la 6.6.8. **Autoriza expresamente corregir T-28** (traslado de «Insertar una nota» a una sola instancia en la barra de herramientas), sin extenderse a otros pendientes.

#### Verificación inicial

Rama `crea-contenido`, último commit `a2c5d1a`; cambios de la 6.6.1 y la 6.6.2 sin confirmar (se conservan). Copias iguales; referencias de Stitch intactas. Build ✔; suite ✔ 453 / 10 / 1361; `func655b` ✔ 48 / 0.

#### Inventario de las herramientas

Datos de prueba reproducibles (`prepara663.php` sobre la semilla): texto base de cuatro líneas con acentos, `**negritas**`, `&`, `<especial>`, comillas y ñ en la página 11; páginas 13, 14 y 15 vacías (una por plantilla); página 16 con una variable sin valor, un enlace roto y una imagen que no existe; una nota de revisión pendiente en la página 11.

| Herramienta | Icono | Acción (Alpine, sin cambios) | Sin selección | Con selección |
|---|---|---|---|---|
| Título | `ri-heading` | `envolverLinea('## ')` | Inserta `## Texto` en la línea | Antepone `## ` a cada línea seleccionada |
| Negritas | `ri-bold` | `envolver('**','**')` | `**texto**` | Envuelve la selección |
| Cursiva | `ri-italic` | `envolver('*','*')` | `*texto*` | Envuelve la selección |
| Pasos numerados | `ri-list-ordered` | `listaNumerada()` | `1. Primer paso` | Numera cada línea seleccionada |
| Viñetas | `ri-list-unordered` | `envolverLinea('- ')` | `- Texto` | Antepone `- ` a cada línea |
| Tabla | `ri-table-line` | `insertar(tabla)` | Tabla de 2 columnas | **Sustituye** la selección |
| Enlace a otra página | `ri-links-line` | `insertar('[texto](#seccion/pagina)')` | Enlace de ejemplo | Sustituye la selección |
| Insertar una nota (8 tipos) | `ri-chat-quote-line` | `insertar(@js($tipo['markdown']))` | `⏎> **Tipo:** ` | Sustituye la selección |
| Capturas | `ri-image-line` | `$dispatch('capturas-abrir')` | — | — |
| Notas de revisión (contador) | `ri-chat-3-line` | `$dispatch('comentarios-abrir')` | — | — |
| Historial | `ri-history-line` | `$dispatch('historial-abrir')` | — | — |
| Cómo escribir | `ri-question-line` | `$dispatch('ayuda-abrir')` | — | — |
| Vista previa (≥ 1024 px) | `ri-layout-right(-2)-line` | `conVista = ! conVista` | — | — |

Todas las inserciones usan `setRangeText(texto, inicio, fin, 'end')`: dejan el cursor al final de lo insertado, devuelven el foco al textarea y disparan `input`, que `wire:model.live.debounce.400ms` lleva a Livewire; «Sin guardar» aparece porque `body_md` deja de coincidir con `guardado`. No hay atajos de herramienta (solo Ctrl + S, Alt + H y Esc). Tab saca el foco del textarea (comportamiento de siempre). El pegado es el del navegador.

**Sintaxis registrada (antes; idéntica después).** Texto insertado o cambiado sobre el texto base, sin selección al principio y con la selección «, pingü»; última columna: posición del cursor al insertar al final:

| Herramienta | Al principio | Con selección | Cursor (final) |
|---|---|---|---|
| Título | `## Texto` | `## ` | 125 |
| Negritas | `**texto**` | `**, pingü**` | 131 |
| Cursiva | `*texto*` | `*, pingü*` | 129 |
| Pasos numerados | `1. Primer paso` | `1. ` | 125 |
| Viñetas | `- Texto` | `- ` | 124 |
| Tabla | `⏎\| Columna \| Columna \|⏎\|---\|---\|⏎\| Dato \| Dato \|⏎` | `⏎\| Columna \| Columna \|⏎\|---\|---\|⏎\| Dato \| Dato \|⏎` | 171 |
| Enlace a otra página | `[texto](#seccion/pagina)` | `[texto](#seccion/pagina)` | 146 |
| Nota: Consejo | `⏎> **Consejo:** ` | `⏎> **Consejo:** ` | 138 |
| Nota: Recuerda | `⏎> **Recuerda:** ` | `⏎> **Recuerda:** ` | 139 |
| Nota: Advertencia | `⏎> **Advertencia:** ` | `⏎> **Advertencia:** ` | 142 |
| Nota: Detalle técnico | `⏎> **Detalle técnico:** ` | `⏎> **Detalle técnico:** ` | 146 |
| Nota: Pendiente | `⏎> **Pendiente:** ` | `⏎> **Pendiente:** ` | 140 |
| Nota: Comprobación | `⏎> **Comprobación:** ` | `⏎> **Comprobación:** ` | 143 |
| Nota: Para profundizar | `⏎> **Para profundizar:** ` | `⏎> **Para profundizar:** ` | 147 |
| Nota: Paso importante | `⏎> **Paso importante:** ` | `⏎> **Paso importante:** ` | 146 |

#### T-28 (excepción funcional autorizada, regla R-44)

**Antes:** el bloque estaba dentro del bucle de grupos del índice: 8 instancias en la página de prueba (12 en el documento extenso de la 6.6.2), ninguna visible con los grupos cerrados ni en el celular (el índice es un cajón), y su menú se recortaba por la lista del índice y por la ventana en las seis resoluciones de escritorio.

**Cambio, en dos pasos:** (1) se añadió el bloque **una vez** en la barra de herramientas, después de «Enlace a otra página», con el mismo `x-data`, `x-on:keydown.escape`, `x-on:click.outside`, `x-transition` y el mismo `@foreach ($tiposDeNota …)` con `insertar(…)`; se comprobó que insertaba en el cursor con las 8 opciones; (2) después se quitaron las instancias del árbol. `insertar()` no se tocó. Comentario corregido: ocho tipos. El botón añade `aria-expanded` y `aria-haspopup`. En celular el menú se coloca respecto a la barra (`sm:relative` en el contenedor, `relative` en la barra) y con un margen de 8 px.

**Después:** 1 instancia (0 en el árbol, 1 en la barra), visible también con todo el árbol colapsado y en el celular; las 8 opciones con los mismos textos; las 40 combinaciones de nota (8 tipos × principio, medio, final, selección y varias líneas) dejan el mismo texto, el mismo cursor, foco en el textarea, Livewire con el mismo texto y «Sin guardar»; guardar con botón y recargar conserva la nota; la vista previa la dibuja igual; Esc y clic fuera cierran; **el menú no se recorta** en ninguna de las seis resoluciones, claro y oscuro (comprobado contra la ventana y todos los contenedores con desbordamiento oculto).

#### Qué se cambió (solo `page-editor.blade.php`)

- **Barra de herramientas:** `surface` con filete; botones `ui-btn-terciario ui-btn-compacto` con las medidas de siempre (32 × 28 px mínimo, relleno 4 px, icono 16 px) para que la barra siga en una fila; separadores `bg-ui-border`; contador de notas de revisión en `ui-insignia-aviso`; botón de vista previa con `aria-pressed`. Mismo orden, salvo «Insertar una nota». Una primera versión con botones de 32 px de ancho partía la barra en dos filas a 1366 px y en el celular; se volvió a las medidas de siempre.
- **Plantillas:** franja `surface-secondary`, botones `ui-btn-secundario ui-btn-compacto` con la descripción en `title`.
- **Textarea:** `bg-transparent` (toma la superficie de la sección; deja fuera la regla de campos de `oscuro-puente.css`, que pintaba de azul marino todo `textarea`), `font-ui-mono` (JetBrains Mono local; antes `font-mono`, la pila del sistema), 13 px / 22 px como antes, texto `on-surface`, placeholder `on-surface-muted`, selección `primary-soft`, `.barra-discreta`. Mismo `x-ref`, `wire:model`, `spellcheck`, `aria-label`, `resize` y alturas mínimas.
- **«Hay que revisar»:** `ui-aviso ui-aviso-aviso` como franja (bloque, sin esquinas ni bordes laterales), mismos textos y condiciones.
- **Barra de estado:** `surface-secondary`, `label-md` atenuado; mismos tres contadores, «N por revisar» / «Sin avisos» y «Ctrl + S para guardar». Una primera versión en mono partía la barra a 608 px de ancho (−20 px de escritura); se dejó la fuente de siempre.
- **T-11:** de 87 clases de color sueltas quedan **31, todas en la vista previa** (56 eliminadas en esta entrega).

**Tipografía y medidas:** la altura útil y las líneas visibles del textarea son **idénticas** en las seis resoluciones (con el menú abierto y plegado); en el celular, 1 px menos de alto de la sección. Con JetBrains Mono caben ~59 caracteres por línea a 1440 px (7,8 px por carácter). En Windows la pila anterior resolvía a Consolas (≈ 7,15 px a 13 px): allí se verán **~8 % menos caracteres por línea** (≈ 59 frente a ≈ 64); el interlineado no cambia.

#### Validación

| Comprobación | Resultado |
|---|---|
| Build y suite | ✔ 453 / 10 / 1361 |
| `func655b` | ✔ 48 / 0 (al inicio y al final) |
| `func651` a `func654`, `t18` | ✔ (en `t18`, solo T-17) |
| `arbol662` (53) | ✔ 53 / 53, con el desplegable buscado fuera del árbol: misma nota insertada que en la 6.6.2 |
| `editor661` (35) | ✔ 35 / 35; vista previa idéntica |
| Herramientas | ✔ 75 casos (7 herramientas + 8 notas × 5 posiciones): mismo texto y mismo cursor antes y después; foco, Livewire y «Sin guardar» en todos |
| Vista previa | ✔ El HTML de la vista previa tras cada una de las 15 inserciones es idéntico antes y después |
| Deshacer y rehacer | Igual antes y después: Ctrl + Z no revierte las inserciones de las herramientas (T-30, anterior) |
| Pegar | ✔ Igual: pega en el cursor y Livewire recibe el texto |
| Guardar | ✔ Botón y Ctrl + S, con persistencia al recargar |
| Plantillas | ✔ Las tres plantillas del tipo «manual» con su nombre y descripción; «Procedimiento (base)» y «Solución de un problema» dejan el mismo Markdown, desaparecen las opciones, «Sin guardar», se guardan y la vista previa es igual; «Página en blanco» deja la página vacía y las opciones siguen (como antes) |
| Avisos y contadores | ✔ Mismo texto de «Hay que revisar» (imagen, enlace y variable) y «3 por revisar»; contador de notas pendientes «1» |
| Barra de estado | ✔ Mismos valores y misma actualización (4 → 5 líneas, 17 → 19 palabras, 122 → 130 caracteres) |
| Contenido sin guardar | ✔ Al abrir y cerrar el menú de notas (Esc y clic fuera), tema, menú lateral, Cómo escribir, vista previa, Capturas, Notas, Historial, cajón del índice, ventana a 390, 2560 y 1440, y al cancelar una navegación del árbol |
| Teclado y foco | ✔ El tabulador recorre las 13 herramientas y el textarea; foco visible en todas, claro y oscuro |
| Contraste | ✔ Mínimo 5,24:1 en claro y 6,46:1 en oscuro (antes 4,55:1 y 6,41:1) |
| Resoluciones | 1366×768, 1440, 1920×1080, 2560×1440, 3840×2160 y 390; claro y oscuro; menú abierto y plegado. Barra en una fila, sin desbordes |
| Errores JS | 0 |
| Entregables | ✔ HTML idéntico y PDF con el mismo texto (solo cambia el dígito de la fecha) |

**Capturas:** `_capturas/6.6.3-antes`, `6.6.3-despues` y `6.6.3-comparativas` (escritura en claro y oscuro, menú de notas, editor completo en claro y oscuro, celular).

**Base de datos y archivos:** restaurada la copia aislada; borradas las construcciones de prueba.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

#### Para la 6.6.4: inventario de la vista previa

| Pieza | Hoy | Contratos |
|---|---|---|
| Sección | `section aria-label="Vista previa"` con `x-show="conVista"`; columna `flex-1` en `surface-secondary` (6.6.1) | `conVista` (Alpine, no se guarda) |
| **Modos reales** | Dos: **con vista previa** (dividido) y **sin vista previa** (solo escritura); se cambia con el botón de la barra de herramientas (≥ 1024 px). Por debajo de 1024 px siempre se ve, debajo del texto | No hay modo «solo vista previa» |
| Cabecera | Icono ojo, «Así lo verá el cliente», insignia «Con variables aplicadas» (≥ 1536 px y solo si hay variables), botón «Capturas» (`capturas-abrir`), grupo «Ancho de la vista previa» y «Abrir en otra pestaña» | `role="radiogroup"`, botones `role="radio"` con `aria-checked`, `ancho` = `escritorio` / `movil` |
| Ancho computadora / celular | Cambia el `max-width` de la hoja: `max-w-3xl` o `max-w-[390px]`, con transición | `x-bind:class` sobre el `article` |
| Hoja | `article.documento` con `style` de los colores del estilo del proyecto y clases del portal en el **mismo elemento** (`rounded-xl border bg-white !p-6 sm:!p-8 shadow`) | `{!! $vistaPrevia !!}`, mensaje «Escribe a la izquierda…» si está vacía |
| Desplazamiento | El contenedor de la hoja (`overflow-y-auto`, `p-4 sm:p-6`) | — |
| Colores sueltos | Los 31 que quedan en la vista: cabecera (blanco, índigo), grupo de ancho, hoja (`border-slate`, `bg-white`, sombra arbitraria) | — |

**Independencia de los estilos administrativos:** el contenido sale de `MarkdownRenderer` y se pinta con la hoja del entregable y las variables del estilo (R-08, R-45, T-06). **Decisión para la 6.6.4:** el marco (borde, radio, sombra, relleno) está puesto en el propio `article.documento`; para migrarlo sin que ninguna regla del portal toque `.documento`, lo prudente es mover ese marco a un contenedor envolvente y dejar en el `article` solo `documento`, el `style` y el ancho (cambio de marcado, sin efecto en el contenido). Cuidado: `oscuro-puente.css` da relleno y radio a todo `.documento` que **no** tenga una clase con `p-` (`.dark :where(.documento):not([class*="p-"])`), así que al quitar `!p-6` del `article` hay que comprobar el relleno en oscuro. Se compararán HTML y estilos calculados antes y después.

### 03/12/2026: fase 6.6.4, Editor (vista previa y modos de trabajo)

**Decisiones de Alberto sobre la 6.6.3 (03/12/2026):** aprueba la barra de herramientas y el área de escritura; T-28 resuelto; se conservan JetBrains Mono 13/22, las medidas de los botones compactos y la tipografía de la barra de estado; densidad y 4K para la 7.0; T-29 en prioridad alta (6.6.8); T-30 con prioridad media-alta para la 8.0, sin tocar la inserción ni deshacer. **Autoriza separar el marco del portal de `article.documento`**, sin tocar el renderizador, los estilos, `.documento` ni el puente.

#### Verificación inicial

Rama `crea-contenido`, último commit `a2c5d1a`; entregas 6.6.1 a 6.6.3 sin confirmar (se conservan). Copias iguales; referencias de Stitch intactas. Build ✔; suite ✔ 453 / 10 / 1361; `func655b` ✔ 48 / 0.

#### Inventario de la vista previa

Datos de prueba reproducibles (`prepara664.php` sobre la base): página 1 del proyecto 1 con variable, encabezados con acentos, negritas, cursiva, código en línea, enlace interno, sublista, pasos, una tabla de seis columnas, una imagen de 2000 × 1100 px (generada para la prueba y borrada al final), un bloque de código de una línea muy larga y las 8 notas; variable `sede = Monterrey`.

| Pieza | Antes | Contratos |
|---|---|---|
| Sección | `x-show="conVista"`, `surface-secondary` (6.6.1) | `conVista` (Alpine, empieza en `true`, no se guarda) |
| Cabecera (51 px) | Ojo, título, insignia de variables (≥ 1536 px), «Capturas», grupo de ancho (`role="radiogroup"`, botones `role="radio"` con `aria-checked`), abrir en otra pestaña | `capturas-abrir`, `ancho` |
| Contenedor desplazable | `overflow-y-auto`, `p-4 sm:p-6`, `min-h-[24rem]` (< 1024 px) | El único que desplaza |
| `article.documento` | `max-w-3xl` / `max-w-[390px]`, `mx-auto`, `rounded-xl`, `border` slate, `bg-white`, `!p-6 sm:!p-8`, sombra arbitraria, transición del ancho, `style` con los colores del estilo | `{!! $vistaPrevia !!}` |

**Reglas que alcanzan a la hoja:** `resources/deliverable/contenido.css` (variables `--doc-*` desde `--primario`…, color, interlineado y todos los elementos del documento; ni relleno ni fondo ni radio en `.documento`); `oscuro-puente.css`: `.dark .documento { color-scheme: light; background-color: #fff }` (papel blanco en oscuro) y `.dark :where(.documento):not([class*="p-"]) { padding: 1.25rem; border-radius: .75rem }` (inactiva mientras la hoja lleve una clase con `p-`); las demás reglas del puente excluyen `.documento` y sus descendientes. Ningún selector depende de que la hoja sea hija directa del contenedor desplazable.

**Los siete estilos en la vista previa:** el editor usa siempre la hoja base `contenido.css`; el estilo del proyecto entra solo como **colores** (`--primario`, `--secundario`, `--acento`, `--fondo`, los colores extra del estilo y, si el estilo la mira, `--tipografia`, que la hoja base no usa). Los siete estilos completos (sus hojas propias) solo se aplican en los entregables. No hay colores personalizados por proyecto: solo la tipografía (`font_stack`), que la vista previa no usa. Comportamiento ligado al tema del portal que se conserva: en oscuro la hoja sigue siendo papel blanco y `color-scheme: light` (puente).

**Modos reales:** con vista previa y sin ella (botón de la barra de escritura, ≥ 1024 px). Por debajo de 1024 px la vista previa se ve siempre, debajo del texto, y el botón no existe. Ocultarla a 1024 px y bajar a 1023 px la deja oculta (`x-show`), igual antes y después. Al recargar vuelve con vista previa y ancho computadora.

#### Separación del marco

| Propiedad | Antes (en `article.documento`) | Después | Por qué |
|---|---|---|---|
| Ancho de presentación (`max-w-3xl` / `max-w-[390px]`), `mx-auto`, transición | `article` | **Marco** | Es presentación del portal; el marco mide lo que medía la hoja |
| Borde | `border-slate-200` / `dark:border-slate-700` | **Marco**, `border-ui-border` | Marco del portal |
| Radio exterior | `rounded-xl` (12 px) | **Marco**, `rounded-ui-lg` (12 px) | Marco |
| Sombra | `shadow-[0_1px_2px…]` | **Marco**, `shadow-ui-card` | Marco |
| Relleno `!p-6 sm:!p-8` | `article` | **Se queda** | Compone el ancho útil del documento y mantiene inactiva la regla de relleno del puente |
| Papel `bg-white` | `article` | **Se queda** | Es el fondo del documento (en oscuro lo fija el puente) |
| Colores del estilo (`style`) | `article` | **Se queda** | Identidad del documento |
| Radio interior | — | `rounded-[11px]` en el `article` | 12 px − 1 px de borde: el papel no asoma por las esquinas del marco |

El marco **no** lleva `overflow-hidden` (lo que hoy sobresale de la hoja, como el bloque de código largo, se sigue viendo igual). El contenedor desplazable **no** lleva `.barra-discreta`: en Windows cambiaría el ancho de la hoja (T-31). El mensaje de página vacía (del portal, sobre el papel) usa `var(--doc-tenue)` en lugar de `text-slate-400`.

**Relleno en oscuro:** la hoja conserva `!p-6 sm:!p-8`, así que la regla del puente sigue inactiva; relleno medido 32 px en claro y en oscuro, antes y después.

**Cabecera:** `surface` con filete; ojo `primary-text`, título `title-sm`; insignia `ui-insignia-marca`; «Capturas» `ui-btn-terciario ui-btn-compacto` de 32 px; selector `ui-segmentado` con `p-0.5` (34 px, el alto de siempre; la cabecera sigue en 51 px), la opción elegida en `surface` con sombra y `aria-checked`; abrir en otra pestaña con el botón de herramienta. Mismos textos, iconos, títulos y eventos.

**T-11:** de 31 clases de color sueltas en `page-editor.blade.php` quedan **0**. `bg-white` del papel es una excepción justificada (fondo del documento, no del portal). En el resto del Editor siguen pendientes: `livewire/content/capturas` (65 clases), `historial-pagina`, `comentarios-pagina` y la revisión de `page-form` en el editor (6.6.5 a 6.6.7). **T-11 no está resuelto en todo el Editor.**

#### Validación

| Comprobación | Resultado |
|---|---|
| Build y suite | ✔ 453 / 10 / 1361 |
| `func655b` | ✔ 48 / 0 |
| `editor661` | ✔ 35 / 35; HTML del renderizador y estilo de la hoja iguales a los de la 6.6.1 |
| `arbol662` | ✔ 53 / 53 |
| `herr663` | ✔ los 75 casos de inserción iguales; las 15 vistas previas iguales (renderizador); las plantillas iguales salvo el mensaje de página vacía de «Página en blanco» (cambio de color propio de esta fase) |
| `func651` a `func654`, `t18` | ✔ (en `t18`, solo T-17) |
| HTML del renderizador | ✔ Idéntico; solo cambian la sangría del Blade y los marcadores `<!--[if BLOCK]-->` de Livewire alrededor |
| Estilos calculados | ✔ Los 71 descendientes de la hoja (19 propiedades cada uno) idénticos en las **28 combinaciones** (7 estilos × claro / oscuro × computadora / celular); `style` de la hoja idéntico |
| Capturas de la hoja (área interior) | ✔ Las 28 iguales píxel a píxel salvo **las cuatro esquinas de 12 px** (antialias del radio: antes el papel tenía 12 px con su borde; ahora 11 px dentro del marco). 3.640 píxeles distintos en total, 0 fuera de las esquinas |
| Dimensiones | ✔ En 34 combinaciones (seis resoluciones, 1023/1024 y 1279/1280, claro y oscuro, menú abierto y plegado): sección, cabecera, contenedor desplazable, ancho útil, imagen, tabla y bloque de código idénticos; el marco ocupa el rectángulo que ocupaba la hoja |
| Anchos | ✔ 768 / 390 px de presentación; ancho útil 702 / 324 px, como antes |
| Selector | ✔ `aria-checked` y ancho al cambiar; al recargar vuelve a computadora |
| Modos | ✔ Ocultar ensancha el textarea; mostrar lo devuelve igual; al recargar vuelve con vista previa; 1023 px debajo y sin botón; 1024 px lado a lado con botón |
| Actualización | ✔ Escribir, variables (valor aplicado), captura (aparece la imagen), guardar y recargar, navegar a otra página |
| Contenido sin guardar | ✔ Texto, «Sin guardar» y selección intactos al ocultar/mostrar, cambiar de ancho, tema, menú, Cómo escribir, Capturas (desde la vista previa), cajón del índice y ventana a 390 y 1440 px; Ctrl + S guarda |
| Desplazamiento | ✔ Inicio y final de la hoja alcanzables; la tabla ancha se desplaza en su contenedor; el bloque de código, como antes |
| Teclado y foco | ✔ Foco visible en Capturas, los dos anchos y abrir en otra pestaña |
| Contraste de la cabecera | ✔ Mínimo 5,24:1 en claro y 6,46:1 en oscuro (antes 2,45:1 y 3,07:1: el botón de celular sin elegir) |
| Errores JS | 0 |
| Entregables (siete estilos) | ✔ HTML **idéntico byte a byte**, texto del PDF idéntico y **las 70 páginas iguales píxel a píxel** (10 por estilo, a 60 ppp). Sin diferencias de fecha (misma fecha) |

**Capturas:** `_capturas/6.6.4-antes`, `6.6.4-despues` (hojas de los siete estilos, vista previa y editor) y `6.6.4-comparativas` (vista previa en claro, oscuro y celular, editor en claro y oscuro, 1023 px y los siete estilos antes / después en claro y oscuro).

**Base de datos y archivos:** restaurada la copia aislada; borradas la imagen de prueba y las construcciones.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

#### Para la 6.6.5: inventario de Capturas e imágenes

| Operación | Cómo funciona hoy |
|---|---|
| Abrir | Evento `capturas-abrir` (barra de escritura y cabecera de la vista previa). Cajón fijo a la derecha (`max-w-md`, z-50) **sin velo**, `role="region"`; cerrado no consulta nada |
| Cerrar | Botón «Cerrar (Esc)», Esc (`x-on:keydown.escape.window`); al cerrar se limpia la búsqueda |
| Buscar | `wire:model.live.debounce.300ms="buscar"` por nombre (`path like`); hasta 120 resultados, más recientes primero |
| Subir | Botón «Subir» con `input type=file multiple` (`image/*`, PDF); validación: imágenes o PDF de hasta 10 MB; `BibliotecaDeMedios::guardar` (carpeta = sección, reducción de imágenes grandes y miniatura `_mini.jpg`); estados «Subiendo…» y notificaciones de WireUI |
| Ver | Rejilla de 2 columnas con miniatura (o icono de PDF), nombre, peso y ancho en px; no hay vista ampliada |
| Insertar | Clic en la tarjeta (`wire:click="insertar(id)"`) → `insertar-en-editor` con `⏎sintaxis⏎`; etiqueta «Insertar» al pasar el ratón |
| Eliminar | Botón en la esquina (aparece al pasar el ratón) → diálogo de confirmación (**icono de advertencia, no el rojo de R-39**) → `BibliotecaDeMedios::eliminar` |
| Estados vacíos | Sin capturas / sin resultados de búsqueda |
| Pie | «N capturas en el proyecto», «N de M» al buscar y aviso si hay más de 120 |
| Colores sueltos | 65 en `capturas.blade.php` |

Riesgos para la 6.6.5: el botón de eliminar y la etiqueta «Insertar» solo aparecen al pasar el ratón (revisar que se vean con el foco del teclado, sin cambiar el comportamiento sin autorización); el diálogo de eliminar no sigue R-39 (cambiarlo es de apariencia en `Capturas.php`); el cajón no tiene velo a propósito.

### 03/12/2026: análisis 6.6.4.1, fidelidad de la vista previa documental (referencia; el `iframe` no se implementa por ahora)

**Pedido de Alberto:** al elegir Handbook en un proyecto, «Así lo verá el cliente» no se parece a Handbook, mientras que «Ver documento» y el entregable sí. Evaluar cómo lograr que la vista previa del editor represente el **contenido** con la identidad del estilo (sin portada, menú, cabecera, pie ni buscador). Solo análisis: **no se modificó el aplicativo**.

#### Diagnóstico

| | Vista previa del editor | «Ver documento» | Entregable HTML | Entregable PDF |
|---|---|---|---|---|
| Dónde se arma | `PageEditor::render()` (Livewire) | Ruta `admin.projects.preview` | `ConstructorDeDocumento` | `GeneradorDePdf` (dompdf) |
| Renderizador del Markdown | `MarkdownRenderer` + `VariablesDelProyecto` + URLs de la biblioteca | `ArmadorDeDocumento` (el mismo renderizador; además adjuntos) | Igual que «Ver documento» | Igual |
| Plantilla | El `article.documento` dentro del editor | `estilos/base/documento.blade.php` (o la del estilo) + `documento.js` | La misma, incrustada | `deliverable/pdf.blade.php` |
| Hojas | `contenido.css` base (en `app.css`) + las variables de la paleta en el `style` del `article` | `contenido.css` base + **las hojas del estilo** (`tipografias.css`, `interfaz.css`, `contenido.css`) + `:root` con la paleta (`PlantillaDelDocumento::estilos()`) | La misma cadena, incrustada | `deliverable/impresion.blade.php` con la paleta (hoja propia de impresión) |
| Envoltura del contenido | `article.documento` | `.pagina-cuerpo > article.documento.cuerpo`, armado por `documento.js` | Igual | Propia |

**Por qué el editor solo aplica los colores:** las hojas del estilo no se pueden cargar en la página del portal. Su `interfaz.css` trae entre 7 y 28 reglas globales (`:root`, `html`, `body`, `a`…) que pisarían Editorial Sand, y el `contenido.css` del estilo depende de ellas: usa entre 14 y 19 variables que define el `:root` de `interfaz.css` (`--tinta`, `--papel`, `--mono`, `--senal`…), hereda la fuente, el tamaño y el color de `body`, y su «hoja» la dibuja la regla `.cuerpo` de `interfaz.css` (fondo, borde, radio, relleno y ancho propios). Además las fuentes vienen incrustadas en `tipografias.css` (92 a 151 KB). Por eso el editor se quedó con la hoja base y la paleta (R-08): fiel en colores, no en identidad. El PDF tampoco reproduce la identidad completa: usa su hoja de impresión con la paleta.

**Lo que sí está a favor:** todos los selectores del `contenido.css` de cada estilo empiezan por `.documento` (ninguno depende de la estructura exterior), las reglas de contenido casi no dependen del ancho (0 o 1 `@media` por estilo) y el HTML de cada página es el mismo para todos los estilos.

#### Matriz de los siete estilos

Mismo contenido de referencia (encabezados, párrafo con negritas, cursiva, código y enlace, listas, pasos, tabla ancha, imagen, bloque de código, las 8 notas, variable). Comparación de 16 propiedades calculadas por tipo de elemento entre la vista previa del editor y «Ver documento». **T** = tipografía distinta (familia, tamaño, peso, interlineado, mayúsculas, espaciado), **C** = color, **F** = forma (fondo, bordes, radio, relleno, sombra), **✔** = igual. «Ver documento» es igual al entregable HTML en los 14 elementos de los 7 estilos.

| Elemento | blueprint | handbook | knowledge-studio | neo-brutalism | netjer-corporativo | opendocs | rexten-corporativo |
|---|---|---|---|---|---|---|---|
| texto (hoja) | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| párrafo | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| encabezado h2 | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| subtítulo h3 | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| lista (viñeta) | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| pasos (ol) | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| tabla (cabecera) | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| tabla (celda) | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| imagen | TCF | TCF | TCF | TCF | T | TCF | TCF |
| código en línea | TCF | TCF | TCF | TF | TF | TCF | TF |
| bloque de código | TCF | TCF | TCF | TCF | TF | TCF | TCF |
| enlace | TCF | TCF | TCF | TCF | TF | TCF | TF |
| nota: Consejo | TCF | TCF | TCF | TCF | T | TCF | TCF |
| negritas | TCF | TCF | TCF | TCF | TF | TCF | TCF |

| Estilo | Fuente y tamaño en el documento | Relleno de la hoja (`.cuerpo`) | Hoja con papel propio | Prototipo `iframe` igual a «Ver documento» |
|---|---|---|---|---|
| blueprint | IBM Plex Sans 16px | 28px 32px | sí | 13 / 14 |
| handbook | Reddit Sans 17px | 0px | no (la dibuja otra capa) | 14 / 14 |
| knowledge-studio | Open Sans 16px | 34px 40px | sí | 13 / 14 |
| neo-brutalism | Inter 17px | 0px | no (la dibuja otra capa) | 14 / 14 |
| netjer-corporativo | ui-sans-serif 15px | 30px 36px | sí | 13 / 14 |
| opendocs | Lato 17px | 0px | no (la dibuja otra capa) | 14 / 14 |
| rexten-corporativo | Inter 16px | 0px | no (la dibuja otra capa) | 14 / 14 |

**Lectura:** hoy la vista previa no reproduce **ningún** elemento de ningún estilo (ni siquiera del predeterminado, Netjer, que difiere en la fuente y en las formas). En Handbook faltan la fuente Reddit Sans 17 px, la cabecera negra de la tabla, las notas con insignia dibujada y filete, el código sobre negro, los pasos en amarillo señal y los títulos sin la barrita de la hoja base.

#### Alternativas técnicas

| | A. Cargar las hojas del estilo en la página | B. Reescribir las hojas con un prefijo (`.vista-estilo …`) | **C. `iframe` aislado con las hojas del entregable** | D. Shadow DOM |
|---|---|---|---|---|
| Fidelidad | Alta, pero rompe el portal | Media-alta: la normalización de Tailwind y el puente siguen alcanzando lo que el estilo no fija | **Total en el contenido**: misma cascada que el entregable (prototipo: 13-14 de 14 elementos iguales; la única diferencia es el relleno de la hoja por el ancho) | Media: hay que reescribir `:root`/`body` y las `@font-face` no funcionan dentro de la sombra |
| Complejidad | Baja | Alta (analizar y reescribir CSS en servidor; el analizador disponible es dependencia indirecta de dompdf) | **Media** | Media-alta |
| Rendimiento | Hojas una vez | Hojas reescritas en caché | **Hojas una vez por carga (39-202 KB); cada actualización ≈ 1 ms** (prototipo) | Parecido a C |
| Livewire / Alpine | Sin cambios | Sin cambios | `wire:ignore` en el `iframe`; Alpine copia el HTML de la vista previa (que sigue llegando igual) al `article` del `iframe` | Igual que C |
| Tiempo real | Sí | Sí | **Sí**, mismas condiciones (debounce de 400 ms, mismas peticiones) | Sí |
| Aislamiento de Editorial Sand | **No** (las reglas globales del estilo invaden el portal) | Parcial | **Total en los dos sentidos** (ni el portal ni el puente entran; el estilo no sale) | Parcial |
| Riesgo para los entregables | Ninguno | Ninguno, pero las hojas «del editor» se desvían de las del entregable | **Ninguno**: lee `PlantillaDelDocumento::estilos()` sin cambiarlo | Ninguno |
| Duplicación | No | Copia transformada | **No: una sola fuente de estilos** | Copia transformada |
| Mantenimiento | — | Cada estilo nuevo puede romper la reescritura | **Un estilo nuevo funciona solo** | Igual que B |
| Viable | **No** | Posible, no recomendada | **Recomendada** | No recomendada |

Descartadas también: un `iframe` con «Ver documento» completo (trae portada, menú, cabecera y pie, y solo muestra lo guardado, no lo que se escribe) y mantener copias de los siete estilos para el editor (prohibido por el pedido).

#### Recomendación: C, `iframe` aislado alimentado por la misma fuente

1. **Hojas, una vez por carga:** `admin/content/editor.blade.php` (la página, fuera de Livewire, así no viajan en cada actualización) incrusta en un `<template>` el resultado de `PlantillaDelDocumento::estilos()` para el estilo y la tipografía del proyecto. Para no armar el documento entero basta un `DocumentoArmado` sin secciones con `estilo` y `tipografia` (constructor público; no se modifica ningún servicio).
2. **El `iframe`:** dentro del marco del portal (R-48), un `iframe` con `wire:ignore`, `title="Vista previa del documento"` y un documento mínimo: las hojas + `<div class="pagina-cuerpo"><article class="documento cuerpo">…</article></div>`, la misma envoltura que arma `documento.js`.
3. **Actualización:** el HTML que hoy se pinta en el `article` (mismo renderizador, mismas variables, mismas URLs) se sigue enviando igual, dentro de un `<template x-ref>` oculto; Alpine lo copia al `article` del `iframe` cuando Livewire lo cambia. Sin peticiones nuevas, sin tocar el debounce ni `insertar()`.
4. **Alto y desplazamiento:** el `iframe` ocupa la columna y desplaza por dentro (sustituye al contenedor desplazable actual), o crece con su contenido (`ResizeObserver`) y desplaza el contenedor de siempre. Se decide en la implementación midiendo las dimensiones aprobadas.
5. **Ancho computadora / celular:** se conserva el selector (768 / 390 px). Diferencia a favor de la fidelidad: dentro del `iframe` las reglas `@media` del estilo responden al ancho real, así que en «celular» el estilo se ve como en un celular.
6. **Tema del portal:** el contenido se ve con los colores del estilo en claro y en oscuro, como el entregable; desaparece la regla del puente que hoy pone papel blanco en oscuro (ya no alcanza al `iframe`).

**Puntos que necesitan la decisión de Alberto:**

- **El marco del portal y el papel del estilo:** tres estilos dibujan su propia hoja en `.cuerpo` (Blueprint, Knowledge Studio y Netjer, con fondo, borde, radio y relleno) y los otros cuatro (Handbook, Neo-brutalism, OpenDocs y Rexten) la dejan a otra capa. Con el `iframe`, el marco de R-48 debería quedar como «ventana» neutra (borde y radio, sin papel blanco ni relleno) y el fondo lo pone el estilo (`body`). Cambia el aspecto exterior de la vista previa aprobado en la 6.6.4.
- **El ancho «computadora»:** las hojas de los estilos están pensadas para 760-1100 px; en una columna de 420 px (pantalla de 1440 con el menú abierto) algunos estilos activan su versión estrecha. Es lo que vería el cliente con esa ventana; no se agrega escala (prohibida).
- **Los enlaces dentro de la vista previa:** hoy un enlace interno cambia el `#` de la página del editor; dentro del `iframe` cambiaría solo el del `iframe` (inofensivo). Se puede dejar así o anularlos.
- **El PDF:** seguirá distinto de la vista previa, porque usa su hoja de impresión (fuera del alcance).

#### Riesgos

| Riesgo | Mitigación |
|---|---|
| Que Livewire reemplace el `iframe` al actualizar | `wire:ignore` en el `iframe`; el HTML viaja en un `<template>` aparte |
| Peso de las hojas (hasta 202 KB por las fuentes incrustadas) | Una vez por carga de página, fuera de la respuesta de Livewire; nunca en cada pulsación |
| Diferencias de ancho (`@media`) | Documentadas; el contenido casi no depende del ancho |
| Imágenes | Mismo origen y las mismas URLs que hoy |
| Accesibilidad | `title` en el `iframe`; el contenido sigue siendo texto real (lectores y búsqueda del navegador dentro del `iframe`) |
| Cambiar de estilo en otra pestaña | Se aplica al recargar el editor (como hoy) |
| Pruebas que miran `section[aria-label="Vista previa"] article.documento` | Se ajustan para buscar dentro del `iframe` (R-47) |

#### Archivos que habría que modificar

- `resources/views/admin/content/editor.blade.php`: incrustar las hojas en un `<template>` (o pasarlas desde la ruta del editor).
- `resources/views/livewire/content/page-editor.blade.php`: zona de la vista previa (`iframe`, `<template x-ref>`, script de Alpine para copiar el HTML y, si se elige, el alto).
- Opcional: `app/Livewire/Content/PageEditor.php` o la ruta del editor, para obtener las hojas (solo lectura de `PlantillaDelDocumento` y `CatalogoDeEstilos`).
- **No se tocan:** los siete estilos, `contenido.css`, `MarkdownRenderer`, `PlantillaDelDocumento`, el armador, el motor, `documento.js`, el puente, `insertar()` ni el guardado.

#### Plan por etapas (si se autoriza)

1. **6.6.4.1-a. Hojas:** obtenerlas con `PlantillaDelDocumento::estilos()` y un `DocumentoArmado` sin páginas; comprobar que son byte a byte las del entregable para los siete estilos.
2. **6.6.4.1-b. `iframe`:** documento mínimo con la envoltura de `documento.js`; carga inicial con el HTML actual.
3. **6.6.4.1-c. Tiempo real:** copiar el HTML al cambiar; medir que no haya peticiones nuevas y que el debounce sea el mismo.
4. **6.6.4.1-d. Marco, alto y anchos:** ajustar el marco (decisión de arriba), el desplazamiento y el selector; medir las dimensiones aprobadas.
5. **6.6.4.1-e. Validación:** la de abajo.

#### Plan de pruebas

- Hojas del `iframe` = `PlantillaDelDocumento::estilos()` del entregable (por estilo).
- Estilos calculados de los 14 tipos de elemento (o los 71 descendientes) del `iframe` iguales a «Ver documento» en los siete estilos, claro y oscuro del portal, computadora y celular; capturas por píxel del contenido contra «Ver documento» al mismo ancho.
- Actualización en vivo: teclado, formato, tabla, enlace, las 8 notas, variables, capturas, plantillas, guardar, navegar; mismas peticiones (sin nuevas) y mismo retraso.
- Contenido sin guardar, cursor y selección con todas las acciones; Ctrl + S.
- Dimensiones de la 6.6.1 y la 6.6.4 en las seis resoluciones y los umbrales 1023/1024 y 1279/1280.
- Que nada del estilo alcance al portal (estilos calculados de la barra, el árbol y la escritura iguales) y que nada del portal ni del puente alcance al `iframe`.
- `editor661`, `arbol662`, `herr663`, `vista664` (ajustados al `iframe`), `func651` a `func655b`, suite, entregables HTML y PDF de los siete estilos iguales.

**Complejidad estimada:** media. Dos vistas y, si se prefiere, una línea en el componente; el riesgo está en el alto del `iframe` y en conservar las dimensiones, no en los estilos (se reutilizan tal cual). Del orden de una entrega como la 6.6.4, con su validación.

**Evidencia:** `_capturas/6.6.4.1-analisis` (por estilo: editor de hoy, «Ver documento», entregable HTML y prototipo `iframe`), con `datos.json`, `matriz.json` y `prototipo.json`. El prototipo se inyectó desde la prueba en la página del editor; no quedó nada en el código.

### 03/12/2026: cierre de la 6.6.4.1 sin `iframe` (decisión de Alberto)

**Decisión:** Alberto detuvo la implementación del `iframe` aislado y decidió **no incorporarlo por ahora**. La vista previa del editor sirve para comprobar la maquetación del contenido mientras se escribe; la apariencia real del estilo elegido se comprueba con «Ver documento». Motivos: simplicidad de la arquitectura, mantenimiento y no sumar riesgos de seguridad innecesarios. El análisis anterior (matriz, comparativas, prototipo y plan) se conserva como referencia futura. Nueva regla R-49.

**Qué se había hecho de la implementación al detenerla:** solo la verificación inicial y medidas «antes» en el entorno de pruebas (copia de seguridad de `app`, `resources`, `routes` y los documentos; script de medidas `rend6641.py`). **No se modificó ningún archivo del aplicativo** para el `iframe`: `diff -rq` de `app`, `resources` y `routes` contra la copia previa sin diferencias, y `page-editor.blade.php` con el md5 de la 6.6.4 (`9d7e64eb…`). No hubo nada que revertir. La imagen de prueba temporal (`prueba664-grande.png`) se borró y la base de pruebas se restauró.

**Medidas de referencia de la vista previa actual** (1440 × 900, página 1 de prueba, entorno local): página del editor 141 KB; carga hasta ver la vista previa 273–448 ms; escribir 40 caracteres a 60 ms por tecla = 1 petición de Livewire (debounce sin cambios), sin recursos nuevos; de la tecla a la vista previa actualizada ≈ 450–465 ms (el debounce). Sirven de base si algún día se retoma el `iframe`.

**Único cambio:** el título de la vista previa pasa de «Así lo verá el cliente» a **«Vista previa del contenido»** (línea del `span` y comentario de la sección en `livewire/content/page-editor.blade.php`; md5 nuevo `7e314a16…`). Se conserva la arquitectura de la 6.6.4 (R-48): marco del portal, `article.documento` con la hoja base, colores del estilo, anchos 768 / 390 px y los mismos controles. Estilos documentales, renderizador, motor, puente y entregables sin tocar.

**Validación:** `npm run build` correcto; suite 453 aprobadas, 10 omitidas, 1361 aserciones; `func655b` 48 ✔ y 0 fallos; `editor661`, `arbol662`, `herr663` y `vista664` (funcional) sin fallos ni errores de JavaScript. Ningún script comprobaba el texto anterior.

**Pendiente:** 6.6.5 (Capturas) sigue en espera de autorización. El posible escalado de la vista previa y la diferencia entre la hoja de impresión del PDF y el estilo HTML se registraron después, por decisión de Alberto, como T-32 (7.0, prioridad baja, solo evaluación) y T-33 (evaluación documental independiente), sin autorización para implementarlos.

### 03/12/2026: fase 6.6.5, Editor (Capturas e imágenes)

**Decisiones previas de Alberto:** cierre de la 6.6.4.1 sin `iframe` aprobado; R-49 aprobada y R-48 vigente; título «Vista previa del contenido»; escala de la vista previa registrada como T-32 (7.0, prioridad baja, solo evaluación) y diferencias PDF/HTML como T-33 (evaluación documental independiente). Autorizados dos ajustes acotados: acciones visibles sin depender del ratón (2.1) y R-39 en el diálogo de eliminar (2.2).

**Verificación inicial:** rama `crea-contenido`, último commit `a2c5d1a`; cambios sin commit de la 6.6.1 a la 6.6.4.1 (5 documentos y `page-editor.blade.php`) y carpetas de capturas sin seguimiento. La copia aislada coincide con el equipo (322 archivos de `app`, `resources` y `routes`, mismo md5 global) y las 139 referencias de Stitch (HTML y PNG) están intactas. Build correcto, suite 453 / 10 / 1 361, `func655b` 48 ✔ y 0 fallos.

**Datos de prueba:** biblioteca desechable en el proyecto 1 de la base aislada (`prepara665.php`): horizontal, vertical, cuadrada (JPG), grande (4200 × 2600), pequeña (60 × 40), con transparencia, GIF, WebP, nombre largo con acentos, PDF y un registro cuyo archivo no existe; la horizontal referenciada en dos páginas. Archivos de prueba aparte para el límite (10,4 MB), el exceso (10,6 MB), un formato no admitido (`.txt`), un archivo falso con extensión `.png` y un nombre con espacios y acentos. El servidor de pruebas corrió con `upload_max_filesize` de 40 MB (el PHP del entorno trae 2 MB; XAMPP suele traer más) para que el límite lo decida la aplicación, como en el equipo.

#### Inventario de Capturas (verificado en el código y probado)

| Tema | Cómo funciona |
|---|---|
| Archivos | `livewire/content/capturas.blade.php` (111 líneas) y `App\Livewire\Content\Capturas` (150); `BibliotecaDeMedios`, `OptimizadorDeImagen`, modelo `Media`. Se monta en `admin/content/editor.blade.php` |
| Abrir y cerrar | Evento `capturas-abrir` (barra de escritura y cabecera de la vista previa) → `abierto = true`. Cerrar: botón «Cerrar (Esc)» y Esc (`x-on:keydown.escape.window`); al cerrar se vacía la búsqueda. Cerrado no consulta nada |
| Cajón | `aside` fijo a la derecha, `max-w-md` (448 px; 390 en celular), z-50, `role="region"`, transición de entrada de 200 ms, **sin velo**, sin atrapar el foco |
| Búsqueda | `wire:model.live.debounce.300ms="buscar"`, `path like %texto%` sobre la ruta lógica (que va sin acentos: «Configuración» no encuentra nada, «configuracion» sí); hasta 120, más recientes primero |
| Carga | `input type=file multiple accept="image/*,application/pdf"`; validación `file|max:10240|mimes:png,jpg,jpeg,gif,webp,pdf` (10 MB = 10 240 KB); error único «No se pudo subir · Solo imágenes o PDF de hasta 10 MB.»; éxito «Captura agregada» / «N capturas agregadas». Indicador: giro y «Subiendo…» (`wire:loading`), sin porcentaje. No hay arrastrar y soltar |
| Procesamiento | El original se guarda **tal cual** (mismo hash) en `storage/app/public/proyectos/{id}/{uuid}.{ext}`; de las imágenes se toman ancho y alto y se crea una miniatura JPG de hasta 480 px (`_mini.jpg`). **Corrección del inventario anterior:** al subir no se reduce la imagen; la reducción ocurre solo al construir el entregable (`comprimirContenido`, ancho máximo de las opciones) |
| Nombres y rutas | Ruta lógica `imagenes/{sección}/{slug}.{ext}` o `documentos/…` para PDF; los repetidos reciben `-2`, `-3`…; espacios y acentos se convierten («con espacios y acentos ñ» → `con-espacios-y-acentos-n.png`) |
| Insertar | Clic en la tarjeta → `insertar(id)` → evento `insertar-en-editor` con `⏎![nombre original sin extensión](ruta)⏎` (PDF: `⏎[nombre](ruta)⏎`); lo recibe `insertar()` del editor en el cursor; el cajón sigue abierto |
| Eliminar | Botón por tarjeta → `confirmarEliminarMedio(id)` (diálogo «¿Eliminar esta captura?» con la consecuencia) → `eliminarMedio(id)` → `BibliotecaDeMedios::eliminar` (borra original, miniatura y registro) → «Captura eliminada» |
| Permisos | Subir, confirmar y eliminar: `authorize('update', page)`; insertar no toca datos. Solo capturas del proyecto de la página (`delProyecto`) |
| Relaciones | `media.project_id`; el Markdown guarda la ruta lógica y el renderizador la resuelve con `resolvedorDeUrls`. No hay registro de en qué páginas se usa una captura |
| Vista ampliada | No existe (no se creó) |
| Clases de color | 65 según el recuento de la 6.6.4; con un criterio más amplio (incluye `bg-white`, sombras con `rgba` y variantes) eran 73 |

**Comportamiento de eliminación documentado antes de probar (y comprobado igual antes y después):**

| Caso | Resultado |
|---|---|
| Captura sin usar | Se borran registro, original y miniatura; la tarjeta desaparece y se notifica |
| Referenciada en dos páginas | Igual; **las páginas no cambian**: el Markdown conserva la ruta y la vista previa la marca como faltante (`data-faltante`), como anuncia el diálogo («quedarán con el hueco marcado»). Es el comportamiento previsto; no se agregó ninguna protección |
| Archivo físico inexistente | El registro se borra sin error (borrar un archivo que no está no falla). En la rejilla, antes de borrarla, se ve como imagen rota (como antes) |

#### Lo que se hizo

- **`capturas.blade.php`** (único archivo de vista): superficies, bordes y textos con tokens; cerrar con `ui-btn-terciario ui-btn-icono`; buscador con `ui-control-buscador`; Subir con `ui-btn-primario` sobre la misma `label`; rejilla en la superficie del cajón con `.barra-discreta`; tarjetas `bg-ui-background` con borde `ui-primary` al pasar el ratón o con el foco dentro; nombre en JetBrains Mono como en Stitch; PDF con el recuadro de Stitch; estado vacío y pie con tokens. Mismos `wire:`, eventos, textos, condiciones, `wire:key`, `accept` y `multiple`.
- **Ajuste 2.1 (autorizado):** «+ Insertar» se ve siempre en el pie de la tarjeta (es parte del mismo botón que inserta) y la papelera queda siempre visible en la esquina inferior derecha, fuera de la miniatura. Nombres accesibles: «Insertar nombre en el texto» y «Eliminar nombre» (se conservan los `title`). Ya no hay `opacity-0` ni `group-hover` para mostrarlas (R-50).
- **Ajuste 2.2 (autorizado):** en `Capturas.php` solo cambian dos parámetros de presentación del diálogo: `'icon' => 'error'` y `'color' => 'negative'` en aceptar (R-39). Textos, método, parámetros, permisos, cancelar y confirmar, iguales.
- No se tocaron `page-editor.blade.php` (md5 `7e314a16…`, el de la 6.6.4.1), la lógica de búsqueda, carga, validación, procesamiento, miniaturas, inserción, eliminación ni guardado.

#### Medidas (1440 × 900; iguales en las demás resoluciones salvo el alto)

| Pieza | Antes | Después |
|---|---|---|
| Cajón | 448 × alto de ventana (390 en celular) | Igual |
| Encabezado | 93 px | 87 px |
| Barra de búsqueda | 65 px (buscador y Subir de 40 px) | 61 px (36 px, el alto de los controles del sistema) |
| Zona desplazable | 702 px | 709 px |
| Rejilla | 2 columnas de 201,5 px, separación 12 px | Igual |
| Tarjeta | 202 × 163 (celular 173 × 163) | 202 × 202 (173 × 202): +39 px por el pie con «Insertar» y la papelera |
| Miniatura | 200 × 112, `object-cover` | Igual |
| Pie | 41 px | 43 px |
| Desborde horizontal de la página | No | No (en las 10 anchuras, claro y oscuro, menú abierto y plegado) |

#### Validación (antes y después con los mismos datos)

- **Apertura y cierre:** desde la barra y desde la vista previa; botón y Esc. **Sin velo:** con el cajón abierto el texto sigue alcanzable y se escribe; no hay fondo modal ni desenfoque.
- **Búsqueda:** «vertical» → 1 resultado y «1 de 11 en el proyecto.»; sin coincidencias → «Ninguna captura se llama así.»; limpiar → 11; el nombre largo se trunca dentro de la tarjeta; con acentos, mismo resultado que antes.
- **Carga (15 archivos + repetido + múltiple):** registros, ruta lógica, tipo, MIME, tamaño, ancho, alto, hash del original y tamaño de la miniatura **idénticos** antes y después; 10,4 MB se acepta, 10,6 MB y `.txt` se rechazan con el mismo aviso; repetido → `vertical-2.png`; dos a la vez → «2 capturas agregadas». Hallazgo anterior al rediseño: el archivo falso con extensión `.png` se acepta (T-34).
- **Inserción:** al inicio, en medio, al final, con selección, en página vacía, PDF y con el cajón abierto: el texto resultante, la posición del cursor y lo que recibe Livewire son **idénticos** antes y después; aparece «Sin guardar», Ctrl+S guarda y la base queda con la captura; la imagen en la vista previa tiene los mismos estilos calculados (ancho, borde, radio, sombra, margen, `filter: none`) y el mismo HTML.
- **Acciones sin ratón:** antes opacidad 0 en las cuatro primeras tarjetas; después 1, en escritorio y en celular táctil. Teclado: búsqueda → Insertar → Eliminar de cada tarjeta, todos con foco visible. Táctil (390 px con pantalla táctil): eliminar abre la confirmación y un toque inserta.
- **Confirmación destructiva:** mismo texto («¿Eliminar esta captura?» y la consecuencia con la ruta); icono y botón en rojo (antes ámbar). Cancelar no borra nada.
- **Eliminación con archivos desechables:** los tres casos de la tabla, iguales antes y después.
- **Permisos:** el creador asignado entra al editor y ve el cajón como antes (subir y eliminar); el servidor sigue autorizando con `update`.
- **Contenido sin guardar y selección** conservados al abrir, cerrar, buscar, limpiar, subir, cancelar una eliminación, cambiar el tema, plegar el menú, mostrar u ocultar la vista previa, cambiar el ancho y redimensionar.
- **Contraste** (texto más bajo del cajón): claro 4,65 («Subir», el botón primario compartido) y 5,74 (peso y ancho); oscuro 7,24.
- **Errores de JavaScript:** ninguno.
- **Entregables:** HTML de los siete estilos idéntico byte a byte; PDF con el mismo texto y sin diferencias de píxel en ninguna de las 9 páginas de cada estilo. No hubo diferencias de fechas ni metadatos que separar.
- **Pruebas:** build correcto; suite 453 / 10 / 1 361; `func655b` 48 ✔ y 0 fallos; `editor661`, `arbol662`, `herr663` y `vista664` sin fallos ni errores de JavaScript; script nuevo `cap665.py` (funcional, subidas, capturas y vacío) sin fallos. Ningún script anterior necesitó cambios.

**T-11 en Capturas:** de 65 clases (73 con el criterio amplio) quedan **0** en `capturas.blade.php`; sin excepciones (los colores de las miniaturas son de las imágenes). Pendientes en el Editor: `comentarios-pagina` (89), `historial-pagina` y la revisión de `page-form` en el editor.

**Riesgos y pendientes:** T-34 (archivo no imagen con extensión de imagen) y T-35 (miniaturas sin transparencia), ambos anteriores al rediseño y sin corregir. La tarjeta crece 39 px: caben dos filas menos por pantalla en 768 px de alto. La barra discreta (8 px) puede dar unos píxeles más de ancho a la rejilla en Windows (como T-31).

**Evidencia:** `_capturas/6.6.5-antes`, `6.6.5-despues` (cajón en 8 anchuras, claro y oscuro, menú plegado, hover, foco, sin resultados, subiendo, error de subida, final de la lista, vacío y diálogo) y `6.6.5-comparativas` (antes · Stitch · después a 1440 px y antes · después a 390 px, con `datos.json`). Los datos de prueba se restauraron y los archivos generados se borraron.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

#### Para la 6.6.6: inventario de Datos, Variables y Notas internas de revisión

| Pieza | Archivos | Cómo funciona hoy | Estado visual |
|---|---|---|---|
| Datos de la página | `Content\PageForm` (208 líneas) y `page-form.blade.php` (115) | Modal que abre «Datos de la página» de la barra superior con `pagina-editar` (id); también `pagina-crear` desde Estructura. Guarda título, resumen, categoría, sección, etiquetas, plantilla; emite `contenido-actualizado`. Permiso `update` de la página o de la sección | Migrado en la 6.5.4 (**0** colores sueltos). **Compartido** con Estructura documental (`admin/content/index`): cualquier cambio alcanza a los dos sitios. En la 6.6.6 solo se revisa dentro del editor |
| Variables del proyecto | `page-editor.blade.php` (desplegable de la zona del árbol, líneas ~205–230) y valores del proyecto | Lista de variables con su valor; clic → `insertar-en-editor` con `{{nombre}}`; la vista previa las aplica e indica «Con variables aplicadas»; aviso de variables sin valor en la barra de estado | Ya con tokens (migrado con el árbol en la 6.6.2). Revisar contraste y foco; sin cambios funcionales |
| Notas de revisión (internas) | `Content\ComentariosPagina` (113) y `comentarios-pagina.blade.php` (120) | Modal `x-studio.modal` (2xl) que abre el botón de la barra de escritura con `comentarios-abrir`. Nueva nota (`comentar`, permiso `view`), resolver y reabrir (`update`), eliminar (autor o admin), «Ver también las resueltas»; emite `comentarios-cambiaron`, que actualiza el contador del editor (`PageEditor`, `#[On('comentarios-cambiaron')]`) | **89** colores sueltos (índigo, slate, rojo); controles propios en `@php` ($control, $btnIcono). El modal compartido `x-studio.modal` ya está migrado |

**Notas internas vs. notas en Markdown:** las notas de revisión son registros en la base (`page_comments`) que **no salen en el documento**; las «notas» de la barra de herramientas («Insertar una nota», 8 tipos) son bloques de Markdown que **sí** forman parte del contenido y del entregable. La 6.6.6 toca solo las primeras (y la revisión del modal de datos y de las variables); las segundas son contenido documental (`.documento`) y no se tocan.

**Componentes compartidos con otros módulos:** `page-form` (Estructura documental), `x-studio.modal`, los diálogos y notificaciones de WireUI, `ui-control`, `ui-btn`, `ui-insignia`. **Eliminar una nota no pide confirmación** (`wire:click="eliminar(id)"` directo): agregar un diálogo sería un cambio funcional y necesita autorización; R-39 no aplica mientras no haya diálogo.

### 04/12/2026: fase 6.6.6, Editor (datos de la página, variables y notas de revisión)

**Cierre de la 6.6.5:** Alberto validó la 6.6.5 en su equipo (todo funciona) y la aprobó el 04/12/2026.

**Autorizado:** revisar Datos de la página y Variables (solo ajustes visuales), migrar las notas de revisión, **confirmación al eliminar una nota (excepción funcional)**, información del estilo en la barra de la vista previa y un diagnóstico de T-34 sin correcciones.

**Verificación inicial:** rama `crea-contenido`, último commit `a2c5d1a`; cambios sin commit de la 6.6.1 a la 6.6.5 (`Capturas.php`, `capturas.blade.php`, `page-editor.blade.php` y los 5 documentos) y carpetas de capturas sin seguimiento. Copia aislada idéntica al equipo (`app`, `resources`, `routes` y documentos con el mismo md5) y las 139 referencias de Stitch intactas. Build correcto; suite 453 / 10 / 1 361; `func655b` 48 ✔ y 0 fallos.

**Datos de prueba** (`prepara666.php` sobre la base de la 6.6.4): la variable `sede`, una con nombre y valor muy largos y otra vacía; en la página 1, 5 notas: una resuelta (del creador), una multilínea (del creador), una con caracteres especiales y HTML (`<b>`, `<script>`, emoji, `{{sede}}`, `**…**`), una de 1 988 caracteres y una corta.

#### Inventario real

| Pieza | Archivos | Funciones y estados reales |
|---|---|---|
| Datos de la página | `Content\PageForm` y `page-form.blade.php` (compartido con Estructura documental) | Modal `pagina-editar` / `pagina-crear`. Campos: título (obligatorio, 255), resumen (255), categoría, estado (borrador / publicada), etiquetas de búsqueda (500, con «Ya se usan»), ruta en el portal (255), identificador (`alpha_dash`, único en la sección) y, solo al crear, plantilla. Guarda y emite `contenido-actualizado`; el editor hace `page->refresh()` |
| Variables | Desplegable en `page-editor.blade.php` (zona del árbol); valores en `projects.settings.variables` | Nombre `{{nombre}}` y valor (o «sin valor»); clic → `insertar-en-editor`; la vista previa aplica los valores; aviso de variables sin valor en la barra de estado |
| Notas de revisión | `Content\ComentariosPagina` y `comentarios-pagina.blade.php`; modelo `PageComment` (`page_comments`) | Abrir con `comentarios-abrir` (permiso `view`). Agregar (`view`, obligatoria, 2 000 caracteres; avisa con `Avisador::comentario`), resolver y volver a abrir (`update`), eliminar (autor o administrador, borrado definitivo), «Ver también las resueltas». Emite `comentarios-cambiaron`; el editor cuenta las pendientes en el botón de la barra de escritura. El revisor del documento advierte antes de construir «Hay N notas de revisión sin resolver» y el estado del contenido y el panel cuentan las pendientes |
| Barra de la vista previa | `page-editor.blade.php` y `PageEditor::render()` | Título, «Con variables aplicadas» (antes desde 1 536 px de ventana), Capturas, ancho computadora / celular y abrir en otra pestaña |

**Notas internas vs. notas del Markdown:** las notas de revisión son registros aparte y no las lee el armador (ninguna clase de construcción ni de exportación usa `PageComment` salvo el revisor, que solo cuenta las pendientes); las «notas» de la barra de herramientas son bloques del contenido y no se tocaron.

#### Lo que se hizo

- **`comentarios-pagina.blade.php`** (migración completa): caja de nueva nota con `ui-tarjeta-interior`, `textarea.ui-control` con `aria-invalid` y error `ui-error` enlazado, `ui-check` y `ui-btn-primario`; contador `ui-insignia-aviso`; cada nota es un `article.ui-tarjeta` con la inicial (`ui-identidad-sm`), autor, fecha en `<time>`, **estado con texto** («Pendiente» o «Resuelta por …», ya no solo color) y el texto (`whitespace-pre-line break-words`; resueltas en muted y tachadas, como antes); acciones `ui-accion` siempre visibles con nombres accesibles («Marcar como resuelta la nota de …», «Eliminar la nota de …»); vacío con los tokens; «Cerrar» `ui-btn-secundario`. Sin avatares, prioridades ni funciones nuevas.
- **Confirmación al eliminar (autorizada):** nuevo `ComentariosPagina::confirmarEliminar($id)` que comprueba el mismo permiso que `eliminar()` (autor o administrador; si no, 403) y abre el diálogo de WireUI: «¿Eliminar esta nota?», «La nota de revisión se borra para todos y no se puede recuperar. El texto de la página no cambia.», icono `error`, «Sí, eliminar» `negative` y «Cancelar». La confirmación llama al mismo `eliminar($id)`, que no cambió.
- **Variables:** el menú desbordaba en horizontal con un nombre largo (antes del rediseño); ahora nombre y valor se recortan (`min-w-0 truncate`) y el botón lleva el nombre completo en `title`. Sin cambios en la inserción.
- **Barra de la vista previa:** «Maquetación orientativa», «Estilo: Nombre» (`ui-insignia` neutra con icono de paleta) y un botón de información con la explicación pedida, que incluye el nombre del estilo. El nombre sale de `CatalogoDeEstilos::resolver($proyecto->estiloEfectivo())->nombre` en `PageEditor::render()` (catálogo con caché por petición y proyecto ya cargado: sin consultas nuevas; con `design` vacío o inexistente, el predeterminado «Netjer corporativo»). Comportamiento adaptable con container queries sobre la barra (R-51). Para no cortar más el título al sumar el botón, «Capturas» queda solo con su icono cuando la barra mide menos de 470 px, y el ojo se oculta por debajo de 520 px; «Con variables aplicadas» pasó de depender de la ventana (≥ 1 536 px) a la barra (≥ 990 px).
- **Datos de la página:** revisado en el editor y en Estructura documental; no hizo falta tocarlo.

**Archivos:** `comentarios-pagina.blade.php`, `ComentariosPagina.php` (solo `confirmarEliminar`), `page-editor.blade.php` (barra y menú de variables) y `PageEditor.php` (solo `nombreDelEstilo`). Sin cambios en `app.css`, rutas, consultas, permisos, migraciones, renderizador, estilos, motor ni `oscuro-puente.css`.

#### Barra de la vista previa: qué se ve en cada ancho (estilo Knowledge Studio)

| Ventana | Barra | Se ve | Título completo |
|---|---|---|---|
| 3840 | 1 496 | Todo (incluye «Con variables aplicadas») | Sí |
| 2560 | 914 | Orientativa, estilo, información | Sí |
| 1920 (menú plegado) | 623 (710) | Información (+ estilo) | Sí |
| 1440 | 420 | Información, Capturas con icono | Sí (antes se cortaba) |
| 1366 | 386 | Información, Capturas con icono | Casi (175 de 176 px; antes 117) |
| 1024 y 1280 | 347 | Información, Capturas con icono | No: 136 px (antes 114) |
| 1023 y 390 (apilado) | 1 023 / 390 | Todo / información | Sí |

En las 26 combinaciones (10 anchuras, claro y oscuro, menú plegado en 1366, 1440 y 1920): alto 51 px como antes, ningún control fuera de la pantalla, sin desborde horizontal y **el área de escritura idéntica** (mismo ancho y alto del texto en las 10 anchuras). El panel de información nunca sale de la pantalla.

#### Validación

- **Datos de la página** (igual antes y después): los 7 campos reales; título vacío → «El campo título es obligatorio.»; guardar persiste y el editor muestra el título nuevo; Esc cierra; el Markdown sin guardar, la selección y «Sin guardar» se conservan; se abre también desde Estructura documental.
- **Variables:** inserción de `{{sede}}` al inicio, en medio, al final, con selección, en página vacía y con texto sin guardar: **texto, cursor y Livewire idénticos** antes y después; la vista previa muestra «Monterrey»; el menú ya no desborda.
- **Notas:** 4 pendientes y contador 4; HTML y Markdown se muestran literales (sin elementos `<b>` ni `<script>`); la multilínea conserva saltos; la extensa no desborda; nota vacía → «Escribe la nota antes de agregarla.»; agregar → 5 y contador 5; resolver → contador 4; «Ver también las resueltas» → 6; volver a abrir → 5.
- **Confirmación:** antes, la papelera borraba sin preguntar. Ahora: diálogo rojo; **cancelar no cambia ninguna nota**; confirmar borra solo esa nota y el contador baja.
- **Permisos:** el creador ve eliminar solo en su nota; llamar a `eliminar` o `confirmarEliminar` de una nota ajena desde el navegador no borra nada y no abre diálogo (403).
- **Editor:** Markdown sin guardar, selección y «Sin guardar» intactos al abrir, usar y cerrar notas y datos; Ctrl+S guarda.
- **Barra:** nombres correctos de los 7 estilos y del predeterminado; cambiar el estilo del proyecto se refleja al recargar el editor; Enter abre la explicación (`aria-expanded="true"`), Esc la cierra y devuelve el foco; un toque la abre en celular; el estilo no es un control.
- **Contraste mínimo:** notas 4,65 en claro (el botón primario compartido) y 7,24 en oscuro; barra 5,24 en claro y 6,46 en oscuro.
- **Errores de JavaScript:** ninguno.
- **Entregables:** HTML de los 7 estilos idéntico byte a byte y PDF con el mismo texto y sin diferencias de píxel en sus 10 páginas, con las notas tal como estaban y también después de agregar, resolver y borrar notas; ninguna nota aparece en los HTML, PDF ni en «Ver documento».
- **Pruebas:** build correcto; suite 453 / 10 / 1 361; `func655b` 48 ✔ y 0 fallos; `editor661`, `arbol662`, `herr663`, `vista664` y `cap665` (funcional) sin fallos; script nuevo `nota666.py` (funcional, barra y capturas) sin fallos. Ningún script anterior necesitó cambios.

**T-11:** `comentarios-pagina.blade.php` pasa de 89 a **0** colores sueltos; `page-form` sigue en 0 y `page-editor` mantiene solo `bg-white` del papel (aprobado en la 6.6.4). Queda el historial (82, 6.6.7).

#### Diagnóstico de T-34

Solo archivos inocuos (textos, un SVG sin script, un ZIP, una PNG truncada), en la copia aislada con el servidor de PHP de desarrollo. Sin cambios en la validación ni en la configuración.

| Archivo de prueba | Validación | Queda en `livewire-tmp` (público) | Cómo se sirve |
|---|---|---|---|
| `t34-texto.php` (texto plano, sin código) | Rechazado | Sí, con `.php` | **Lo procesa PHP** (`X-Powered-By: PHP/8.3.6`, `text/html`) |
| `t34.html` (`<p>hola</p>`) | Rechazado | Sí, con `.html` | `text/html` desde el dominio del portal |
| `t34.svg` (sin script) | Rechazado | Sí | `image/svg+xml` |
| `t34-html.png` (HTML con extensión `.png`) | Rechazado (finfo ve `text/html`) | Sí | `image/png` |
| `t34-zip.pdf` | Rechazado (finfo ve ZIP) | Sí | `application/pdf` |
| `t34-texto.png` y `t34.php.png` (texto) | **Aceptados** como imagen, sin ancho ni miniatura | Sí | `image/png` |
| `t34-pdf-falso.pdf` | **Aceptado** | Sí | `application/pdf` |
| `t34-png-truncado.png` | Aceptado; ancho leído, sin miniatura | Sí | `image/png` |

- **Causas:** (1) `FileUploadController` de Livewire 3.8.2 solo exige `file|max:12288` y guarda en el disco por defecto (`FILESYSTEM_DISK=public`, sin `config/livewire.php`) con el nombre `aleatorio-meta<nombre en base64>-.<extensión del cliente>`, y la respuesta devuelve esa ruta; los temporales rechazados se quedan hasta la limpieza de Livewire (más de 24 h, al subir otro). (2) Para `mimes`, el tipo sale de Flysystem/finfo; cuando finfo dice `text/plain` (dudoso), el detector decide por la extensión, por eso un texto `.png` pasa. (3) Las capturas definitivas se guardan con nombre UUID y una de las 6 extensiones permitidas: ahí no hay ejecución posible; se sirven sin `Content-Disposition` ni `X-Content-Type-Options` y sin autorización (disco público).
- **Clasificación:** deficiencia de validación confirmada (contenido no comprobado); **vulnerabilidad confirmada en el entorno aislado** (archivo `.php` arbitrario en una carpeta pública, procesado por PHP); explotación real condicionada a que el Apache del equipo o del servidor ejecute PHP en `public/storage` (lo habitual con XAMPP o Apache + PHP si no se desactivó) y a una sesión con acceso a cualquiera de los 4 componentes con subidas. Con `.html`, posible página maliciosa en el mismo dominio enviada a un administrador.
- **Nivel:** crítico (ejecución de código por un usuario autenticado sin privilegios de administrador); se avisó a Alberto en cuanto se confirmó y se pidió autorización.
- **Controles que sí hay:** URL de subida firmada y sesión obligatoria, límite de 12 MB (Livewire) y 10 MB (captura), `throttle:60,1`, lista de extensiones y nombres UUID para las capturas definitivas, sin uso del nombre original en disco, `getimagesize` antes de crear miniaturas, `imagecreatefromstring` con retorno al original si falla (la construcción no se rompe).
- **Limitaciones:** no se probó Apache, XAMPP ni producción; no se usó código ejecutable (solo texto); no se probaron bombas de descompresión ni imágenes de dimensiones enormes (posible agotamiento de memoria al hacer la miniatura con GD, sin límite de dimensiones).
- **Recomendación (sin aplicar):** `config/livewire.php` con `temporary_file_upload.disk => 'local'` (privado) y reglas de tipo y tamaño; vaciar `storage/app/public/livewire-tmp`; en el servidor, negar `.php`, `.phtml` y `.phar` dentro de `storage/app/public` (`.htaccess` o configuración de Apache); comprobar el contenido real de las imágenes (`getimagesize` / `image` / `dimensions`) y de los PDF (cabecera `%PDF` y estructura) antes de guardar; límite de dimensiones; `X-Content-Type-Options: nosniff` para `/storage`. Archivos: `config/livewire.php` (nuevo), `Capturas.php` (reglas), los otros 3 componentes con subidas, `BibliotecaDeMedios` (comprobación de contenido) y la configuración de Apache del servidor. Pruebas: los 9 archivos de esta tabla, las capturas legítimas actuales (los 15 archivos de la 6.6.5) y `CapturasTest`. **Impacto en archivos existentes:** ninguno sobre las capturas ya guardadas (están fuera de `livewire-tmp`); conviene revisar las que no tengan ancho siendo imágenes. **Cuándo:** antes de terminar el rediseño y antes de cualquier publicación del portal.

**Pendientes nuevos:** T-36 (Cómo escribir dice que la vista previa es «exactamente» lo que recibe el cliente) y T-37 (restaurar sin confirmación reemplaza el texto sin guardar). Se conservan T-35 y la evaluación de la densidad de las tarjetas de capturas para la 7.0.

**Evidencia:** `_capturas/6.6.6-antes`, `6.6.6-despues` y `6.6.6-comparativas` (notas, datos, variables y barra en claro y oscuro, 1440 y 390; barra en 5 anchuras y con la información abierta; `t34.json`).

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

#### Para la 6.6.7: inventario de Historial y restauración

| Tema | Hoy |
|---|---|
| Archivos | `Content\HistorialPagina` (91 líneas), `historial-pagina.blade.php` (123), servicios `HistorialDePaginas` (máximo 30 versiones por página) y `Diferencias`; modelo `PageVersion` |
| Apertura | Botón «Historial de cambios» de la barra de escritura → `historial-abrir` (permiso `view`); `x-studio.modal` de ancho 5xl |
| Contenido | Lista de versiones (autor y fecha) y, al elegir una (`ver`), diferencias resumidas contra el texto **guardado** (+ agregadas / − quitadas) |
| Restaurar | «Restaurar esta versión» (permiso `update`), **sin confirmación**; guarda lo actual en el historial, cierra, emite `pagina-restaurada` y notifica. El editor (`recargar`) reemplaza el texto, **también si había cambios sin guardar** (T-37) |
| Colores | 82 clases sueltas (verde y rojo de las diferencias, slate e índigo) |
| Compartido | `x-studio.modal` y las notificaciones de WireUI; `Diferencias` solo lo usa el historial |

### 04/12/2026: fase 6.6.6.1, seguridad del almacenamiento y validación de archivos (T-34)

**Autorizado por Alberto:** subfase de seguridad antes de la 6.6.7: temporal privado de Livewire, validación temporal, validación del contenido real (corrige el hallazgo original de T-34), protección localizada del almacenamiento público, inventario de los temporales de su instalación (sin borrarlos) y pruebas solo con archivos inocuos.

**Verificación inicial:** rama `crea-contenido`, último commit `a2c5d1a`, cambios de la 6.6.1 a la 6.6.6 sin commit; copia aislada idéntica al equipo (`app`, `resources`, `routes`, `config` y documentos). Laravel 12.64.0, Livewire 3.8.2, WireUI 2.6.0, PHP 8.3.6 en la copia (`^8.2` en composer). Build correcto, suite 453 / 10 / 1 361, `func655b` 48 ✔.

**Configuración anterior:** `FILESYSTEM_DISK=public` (también en el `.env` del equipo) y sin `config/livewire.php` → temporal de Livewire en `storage/app/public/livewire-tmp` (servido en `/storage/livewire-tmp/…`), filtro temporal `required|file|max:12288` (sin tipos), vista previa con SVG incluido. Discos: `local` = `storage/app/private` (con `serve`: solo con URL firmada), `public` = `storage/app/public` (enlazado en `public/storage`), `builds` privado.

**Avisos de seguridad revisados (sin actualizar nada; T-40):** Livewire CVE-2025-54068 (RCE, corregido en 3.6.4) y CVE-2024-47823 (subidas, 3.5.2) no afectan a 3.8.2; GHSA-vw9g-2c4c-g767 (middleware persistente, ≥ 3.7.4) exige rutas con `domain()`, que no hay. Laravel 12.64.0: CVE-2026-114509 (TokenGuard, < 12.68) — no hay guardia `token`; CVE-2026-114508 (`JsonApiResource`) — no se usa; CVE-2026-102279 (XSS en la página de depuración, < 12.69) — solo con depuración activa. Ninguno exige actualizar ya; conviene hacerlo en mantenimiento.

#### Inventario de mecanismos de carga

| Mecanismo | Formatos | Tamaño | Validación (antes → ahora) | Permiso | Dónde queda | Nombre en disco | Miniatura / vista previa |
|---|---|---|---|---|---|---|---|
| Capturas (`Content\Capturas`) | png, jpg, jpeg, gif, webp, pdf | 10 MB | `file|max|mimes` → + `ContenidoReal(imagen, pdf)` | `update` de la página | `public/proyectos/{id}/` | UUID + extensión permitida | JPG de 480 px (`_mini.jpg`) |
| Logo de cliente (`Clients\Form`) | png, jpg, jpeg, webp | 2 MB | `image|mimes|max` → + `ContenidoReal(imagen)` | `create` / `update` del cliente | `public/logos/` | `cliente-{slug}-{aleatorio}.png` (reducido a 96 px de alto) | vista previa del temporal (ruta firmada de Livewire) |
| Logos de la empresa (`Settings\Form`) | igual | 2 MB | igual (misma regla de `AlmacenDeLogos`) | `administrar-sistema` | `public/logos/` | igual | igual |
| Foto de perfil (Jetstream) | jpg, jpeg, png | 1 MB | `mimes|max` → + `ContenidoReal(imagen)` | el propio usuario | `public/profile-photos/` | `hashName()` (aleatorio, extensión por el contenido) | — |
| Importar desde Word (`Import\DesdeWord`) | docx | declara 60 MB; efectivo 12 MB (T-39) | extensión `docx` + `ValidadorDeWord` → + `ContenidoReal(docx)` antes de revisar | `create` de proyectos | `storage/app/importar/…` (privado) | lo arma el convertidor | — |

No hay otras rutas ni controladores que reciban archivos (`$request->file()` no se usa; la única `response()->file()` sirve logos ya guardados). Acceso: capturas, logos y fotos se sirven públicamente en `/storage/…` (como antes); los entregables y la carpeta de importación son privados. Limpieza: eliminar una captura borra original y miniatura; sustituir o quitar un logo borra el anterior; el temporal lo limpia Livewire (más de 24 h) al subir otro.

#### Correcciones

- **`config/livewire.php` (nuevo, solo lo que cambia):** `temporary_file_upload.disk = 'local'` (privado, fuera de `public/` y sin enlace), filtro `required|file|max:12288|extensions:png,jpg,jpeg,gif,webp,pdf,docx` (la unión de lo que admite algún componente; el tamaño es el que ya regía) y `preview_mimes` solo con imágenes rasterizadas (se quitó SVG). `FILESYSTEM_DISK` no cambió.
- **`App\Rules\ContenidoReal` (nuevo):** imagen → `getimagesize` reconoce PNG/JPEG/GIF/WebP que coincide con la extensión, máximo 40 megapíxeles y 20 000 px por lado, y GD la decodifica entera (`gd.jpeg_ignore_warning` desactivado durante la prueba); PDF → `%PDF-x.y` al principio, `startxref` con desplazamiento dentro del archivo y `%%EOF` al final, y al menos un objeto `n g obj … endobj`; .docx → ZIP que se abre, con `[Content_Types].xml` y `word/document.xml`, no Excel ni PowerPoint renombrados, máximo 10 000 entradas, 512 MB descomprimido y proporción de compresión ≤ 100. Sin dependencias nuevas. Solo lee el archivo.
- **Componentes:** la regla se agregó a Capturas, `AlmacenDeLogos::reglaDeValidacion()` (clientes y configuración), la foto de perfil (`UpdateUserProfileInformation`) y `DesdeWord` (reglas y revisión inmediata al subir). Capturas e Importar desde Word escuchan `livewire-upload-error` para mostrar su aviso de siempre cuando Livewire rechaza el archivo antes (por ejemplo un `.svg` o un `.php`): «No se pudo subir · Solo imágenes o PDF de hasta 10 MB.» y «Solo se pueden importar documentos .docx de hasta 12 MB…».
- **`storage/app/public/.htaccess` (nuevo):** 1) `Require all denied` y solo se permiten `png`, `jpg`, `jpeg`, `gif`, `webp` y `pdf` con un único punto en el nombre (lista de permitidos, no de prohibidos); 2) `<FilesMatch ".*"> SetHandler none`, `php_flag engine off`, `Options -ExecCGI -Indexes -Includes` y `RemoveHandler`/`RemoveType` de las extensiones de script; 3) `X-Content-Type-Options: nosniff`. `storage/app/public/.gitignore` ahora incluye `!.htaccess` para que se versione y se despliegue.
- **Pruebas automatizadas:** `tests/Feature/SeguridadDeSubidasTest.php` (8 pruebas, 40 aserciones): temporal en disco privado, filtro temporal, imágenes, PDF y .docx reales y falsos (incluida una bomba de compresión pequeña), Capturas no guarda un texto `.png`, logos y presencia de la protección.

**Archivos:** `config/livewire.php` y `app/Rules/ContenidoReal.php` (nuevos), `Capturas.php`, `capturas.blade.php` (solo el oyente del error), `AlmacenDeLogos.php`, `DesdeWord.php`, `desde-word.blade.php` (solo el oyente), `UpdateUserProfileInformation.php`, `storage/app/public/.htaccess` (nuevo) y su `.gitignore`, `tests/Feature/SeguridadDeSubidasTest.php` (nuevo). Sin cambios en rutas, permisos, migraciones, base de datos, renderizador, motor, estilos, Editorial Sand ni en los archivos ya guardados.

#### Pruebas de seguridad (archivos inocuos, entorno aislado)

**Con Apache 2.4.58 + mod_php 8.3 (Ubuntu) instalado en el entorno aislado**, sitio de pruebas en el puerto 8125 con `AllowOverride All` y `FollowSymLinks`, y el mismo tipo de manejador de PHP que XAMPP (`<FilesMatch "\.ph(ar|p|tml)$"> SetHandler application/x-httpd-php`). Archivos con un comentario de PHP y un texto (`<?php /* prueba inocua */ ?>T34-SALIDA`): si PHP los procesa se ve solo el texto; si no, se ve el código.

| Petición a `/storage/…` | Sin protección | Con `.htaccess` |
|---|---|---|
| `livewire-tmp/zz-t34.php` | **200, procesado por PHP** («T34-SALIDA») | 403 |
| `proyectos/1/zz-t34.phtml` | **200, procesado por PHP** | 403 |
| `.html`, `.txt`, doble extensión `x.php.png` | 200 | 403 |
| `.png`, `.PNG`, `.pdf` legítimos | 200 | 200, con su `Content-Type` y `nosniff` |
| Capa 2 sola (carpeta de prueba que vuelve a permitir todo): `.php`, `.phtml` | — | 200 **sin ejecutar** (se entrega el código tal cual) |
| Un `.png` con código PHP dentro | — | 200 `image/png`, sin ejecutar |
| `/storage/.htaccess` | — | 403 |

**Con el servidor de PHP de desarrollo (`artisan serve`)**, que no lee `.htaccess`: las subidas reales por la interfaz.

- Capturas (22 archivos): se aceptan los legítimos (PNG, PNG grande de 4 200 × 2 600, PNG pequeña, con transparencia, GIF, WebP, JPG, PDF de Chrome, PDF de PIL, nombre largo de 115 caracteres, 10,4 MB) y se rechazan, con «No se pudo subir», el texto `.png`, el texto `x.php.png`, la PNG truncada, el PDF falso, el ZIP `.pdf`, el HTML `.png`, `.php`, `.html`, `.svg`, el de 10,6 MB y el PDF mínimo sin tabla `xref` de la 6.6.5.
- **Ningún temporal nuevo en la carpeta pública**; todos (también los rechazados) dan 403 o 404 en `/storage/livewire-tmp/…`.
- Carga múltiple con repetidos → `vertical.png` y `vertical-2.png`; carga múltiple con un falso → no se guarda ninguno (como antes ante cualquier error); el original de una imagen válida se guarda idéntico (mismo hash).
- Logo de cliente: el texto `.png` se rechaza con «El archivo no es una imagen PNG, JPG, GIF o WebP válida.»; la vista previa usa `/livewire/preview-file/…` firmado y carga (sin firma: 401); guardar, sustituir (el anterior se borra) y quitar funcionan; se ve en la tabla y en el expediente.
- Configuración: la PNG truncada se rechaza con «La imagen está dañada o incompleta.»; la vista previa de un JPG legítimo carga.
- Importar desde Word: dos .docx legítimos se revisan y uno se importa de principio a fin (proyecto «Guía de prueba 6.6.6.1» con su página); se rechazan con mensaje un texto `.docx`, un Excel renombrado, una bomba de 600 MB descomprimidos (612 KB) y un `.php`.
- Foto de perfil: el texto `.png` se rechaza.
- Permisos: el creador sigue sin entrar a Configuración (403), sube capturas en su proyecto y también se le rechaza el falso.
- Limpieza: un temporal de hace 3 días en el disco privado desaparece al subir otro archivo (limpieza de Livewire).
- Errores de JavaScript: ninguno.

**Regresiones:** build correcto; suite **461 aprobadas, 10 omitidas, 1 401 aserciones** (las 453 / 1 361 de antes más las 8 / 40 nuevas); `func655b` 48 ✔; `editor661`, `arbol662`, `herr663`, `vista664`, `cap665` (funcional y subidas) y `nota666` (funcional y barra) sin fallos. En `cap665` subidas, todo igual que en la 6.6.5 salvo los dos casos esperados: el texto `falso.png` y el PDF mínimo de prueba ahora se rechazan. Entregables de los 7 estilos (misma base y archivos, antes con el código original y después): HTML idéntico byte a byte y PDF con el mismo texto y sin diferencias de píxel en sus 9 páginas.

#### Temporales de la instalación de Alberto (inventario sin abrirlos ni borrarlos)

`storage/app/public/livewire-tmp` tiene **2 archivos**: `….png` (774 343 bytes, 03/12/2026 04:22 UTC, nombre original «CorspePaintFace.png») y `….jpg` (77 415 bytes, 04/12/2026 04:17 UTC, «3D-musculos.jpg»). Los nombres originales salen del propio nombre del temporal, sin abrirlo. En `storage/app/public` no hay archivos `.php*`, `.phtml`, `.phar`, `.htm*`, `.svg` ni `.htaccess`. Sin indicios de intrusión: son dos imágenes subidas desde el portal (la segunda coincide con una captura que Alberto usó). No hay cargas en curso que respetar (las de Livewire caducan a los 5 minutos).

**Procedimiento de limpieza segura (pendiente de autorización):** 1) aplicar estos cambios y `php artisan config:clear`; 2) comprobar que una subida nueva crea su temporal en `storage/app/private/livewire-tmp` y no en `public`; 3) con nadie subiendo archivos, mover `storage/app/public/livewire-tmp` a una carpeta privada fuera de `public` (por ejemplo `storage/app/private/retirado-livewire-tmp-AAAAMMDD`), sin abrir los archivos; 4) comprobar que el portal funciona y, pasado un tiempo, borrar esa carpeta. Si apareciera algún archivo con extensión de script, no se abre ni se borra: se mueve igual a la carpeta privada y se avisa.

#### Comprobación en el Apache de Alberto (XAMPP)

Requisitos: que `public/storage` exista como enlace (`php artisan storage:link`), que el directorio del sitio permita `.htaccess` (`AllowOverride All` en XAMPP por defecto) y que el enlace se siga (`FollowSymLinks`). Pasos con archivos inocuos:
1. En `storage/app/public/proyectos/`, crear `zz-prueba.php` con el texto `<?php /* prueba inocua */ ?>PRUEBA` y copiar una imagen como `zz-prueba.png`.
2. Abrir `…/storage/proyectos/zz-prueba.php`: **debe dar 403**. Si se ve «PRUEBA» sola, PHP la procesó y la protección **no** se aplica; si se ve el código completo, no se ejecuta pero la capa 1 no se aplica.
3. Abrir `…/storage/proyectos/zz-prueba.png`: debe verse la imagen; en las herramientas del navegador, la respuesta debe traer `X-Content-Type-Options: nosniff`.
4. Borrar los dos archivos de prueba.
Si el paso 2 falla (por ejemplo `AllowOverride None` o un enlace que Apache no sigue), la alternativa es configurar el `VirtualHost` o el `<Directory>` de `storage/app/public` con las mismas directivas (y `php_admin_flag engine off`), lo que necesita autorización porque toca la configuración de Apache. Para el servidor Ubuntu de producción vale lo mismo, comprobando `AllowOverride` y el manejador de PHP (mod_php o PHP-FPM).

#### Riesgos residuales

- La protección de `/storage` depende de que Apache lea el `.htaccess` (pendiente de la comprobación anterior). El servidor de desarrollo de PHP no lo lee: ahí la defensa es que la aplicación ya no escribe en `public` nada que no sea una imagen o un PDF válidos con nombre propio.
- Los 2 temporales antiguos siguen en la carpeta pública hasta la limpieza (son imágenes, permitidas por el `.htaccess`).
- PDF: la comprobación es estructural (sin dependencias); un PDF bien formado puede llevar contenido activo que el visor del navegador maneje en su propio entorno. Se sirven sin `Content-Disposition: attachment` para que se sigan abriendo en el navegador.
- Imágenes de hasta 40 megapíxeles se decodifican al validar (memoria ≈ 160 MB en el peor caso).
- T-38 (nombres muy largos), T-39 (límite de Word) y T-40 (actualizaciones) quedan registrados.

**Pasos que tiene que dar Alberto:** `php artisan config:clear`, `php artisan view:clear` y `npm run build`; la comprobación de Apache descrita arriba; y, si la autoriza, la limpieza de los temporales antiguos.

**Validación de Alberto (04/12/2026):** hizo la comprobación en su Apache (XAMPP) y todo salió como se esperaba: el `.php` de prueba da 403, la imagen se entrega con `nosniff` y el temporal de una captura nueva queda en `storage/app/private/livewire-tmp`. T-34 queda pendiente solo de retirar los 2 temporales antiguos de `storage/app/public/livewire-tmp`, que requiere su autorización.

### 04/12/2026: 6.6.6.1, cierre de T-34 y corrección de la importación desde Word (T-41)

**Validación de Alberto en su XAMPP:** el `.php` de prueba da 403, las imágenes se entregan con `nosniff`, los temporales nuevos van a la carpeta privada y las cargas de imágenes y logos funcionan. Autorizó dos bloques: A (retirar los 2 temporales antiguos y cerrar T-34) y B (corregir el nombre al importar desde Word).

#### Bloque A: cierre de T-34

- **Antes de mover:** los 2 archivos de `storage/app/public/livewire-tmp` coincidían con el inventario (mismos nombres, tamaños de 774 343 y 77 415 bytes y fechas). No había cargas en curso que pudieran usarlos: las subidas nuevas ya van a `storage/app/private/livewire-tmp` (allí había 6 temporales recientes de las pruebas de Alberto) y la última actividad era de 11 minutos antes (una carga de Livewire caduca a los 5). Ninguna parte del código hace referencia a `livewire-tmp` (las capturas y los logos se copian a sus propias carpetas con otro nombre).
- **Movidos sin abrirlos** con `mv -n` (sin sobrescribir) a la carpeta nueva `storage/app/private/retirado-livewire-tmp-20261204`: `YtHcQX98…-meta…-.png` («CorspePaintFace.png») y `gIwQSr9T…-meta…-.jpg` («3D-musculos.jpg»), con sus tamaños y fechas. **La carpeta pública de temporales quedó vacía**; no se borró ni se tocó nada más. Alberto borrará la carpeta privada cuando lo decida.
- Las URL anteriores ya no tienen archivo detrás (404) y la carpeta destino no se sirve (disco privado). Las capturas y los logos siguen en su sitio.
- **La lista de permitidos no bloquea nada legítimo:** los 701 archivos de `storage/app/public` del equipo son 426 `.jpg`, 269 `.png` y 6 `.pdf`, todos con un solo punto en el nombre (UUID, `_mini` o `cliente-…-aleatorio`).
- **T-34 queda resuelto en la instalación actual.** Para mantenerlo en futuros despliegues (R-53): desplegar `config/livewire.php`, `app/Rules/ContenidoReal.php` y `storage/app/public/.htaccess` (versionado gracias a `!.htaccess`); que el Apache del servidor permita `.htaccess` en esa carpeta (`AllowOverride All` o, como mínimo, `AuthConfig`, `FileInfo`, `Options` e `Indexes`) y siga el enlace `public/storage` (`FollowSymLinks`), o poner las mismas directivas en su `<Directory>`; correr `php artisan config:clear` tras desplegar; repetir la prueba del `.php` inocuo (403) y de la imagen (200 con `nosniff`); y no volver a apuntar el temporal de Livewire a un disco público.

#### Bloque B: importación desde Word (T-41)

**Diagnóstico (comprobado):**
- El componente (`Import\DesdeWord`) pasa al validador y al convertidor la ruta del temporal de Livewire (`getRealPath()`), cuyo nombre es aleatorio: `aleatorio-meta<nombre original en base64>-.docx`. El nombre original existe (`getClientOriginalName()`), pero no se usaba.
- `ValidadorDeWord::revisar()` toma como título del documento el párrafo con estilo «Título» y, **si no hay ninguno, el nombre de la ruta** (`pathinfo($ruta, PATHINFO_FILENAME)`): es decir, el del temporal. La revisión lo mostraba como «(del nombre del archivo)».
- Ese título se usa para: el nombre del proyecto y su identificador (`ImportadorDeCarpeta`, `Str::slug`); la carpeta intermedia de `storage/app/importar`; y, cuando el documento usa un solo nivel de títulos (los «Título 1» son páginas), **el nombre de la sección que las agrupa** y su identificador. Como la referencia interna de una página es `sección/página`, las rutas internas también lo llevaban. Las páginas toman su título del propio Word (correcto) y las categorías de su contenido. Con dos niveles, las secciones toman los «Título 1» y solo el proyecto salía mal.
- El lector de Word no interpreta hipervínculos: los enlaces internos y externos entran como texto, así que el nombre temporal no llegaba a ningún enlace dentro del contenido.
- Al editar el nombre del proyecto solo cambia el nombre: su identificador (pestaña Entrega) y la sección con su identificador siguen como estaban. Por eso el editor seguía mostrando los caracteres.
- **Es anterior a la fase de seguridad:** reproducido en el entorno aislado con el código de antes de la 6.6.6.1 (temporal en el disco público) y con el actual (privado), con el mismo resultado; el nombre del temporal tiene el mismo formato en los dos discos.
- **Hallazgo relacionado:** el importador crea o actualiza por cliente e identificador (`updateOrCreate`). Importar dos veces un documento con el mismo título para el mismo cliente **actualizaba el proyecto existente sin avisar** (comprobado), aunque la pantalla dice que «la guía entra como un proyecto nuevo». Con nombres de temporal aleatorios eso casi nunca pasaba; al corregir el nombre pasaría con cualquier documento repetido.

**Corrección:**
- `DesdeWord::nombreDelArchivo()`: nombre original sin extensión, tratado como dato no confiable: sin caracteres de control ni `/ \ : * ? " < > |`, espacios simples, máximo 120 caracteres y «Guía importada» si queda vacío. Solo se usa como texto.
- `ValidadorDeWord::revisar($ruta, $nombreDelArchivo = null)` y `ConvertidorDeWord::convertir($docx, $destino, $nombreDelArchivo = null)`: el nombre sirve solo como título de respaldo; los comandos de consola siguen igual (usan el nombre del archivo, que allí sí es el real).
- La importación desde el portal pasa al importador un identificador libre para ese cliente (`Project::slugUnico`, el mecanismo existente): **siempre un proyecto nuevo** («subir-certificados», «subir-certificados-2»…), nunca encima de otro. El aviso del importador («Ya existía…») informa del caso.
- Sin cambios en la validación de archivos, `ContenidoReal`, el temporal privado, el límite de 12 MB, R-53, el lector, el armado de secciones, el renderizador ni el motor. Los proyectos existentes no se modifican.

**Pruebas:**
- Portal, de principio a fin (6 importaciones): «subir certificados» (dos veces), «Configuración de teléfonos ñandú», un nombre de 113 caracteres, un documento con dos niveles y uno con «Título» propio, con «Título 3» como subencabezado, imagen y una dirección web en el texto. Proyectos «subir certificados» (`subir-certificados` y `subir-certificados-2`, el primero intacto), «Configuración de teléfonos ñandú» (`configuracion-de-telefonos-nandu`), el nombre largo completo, «dos niveles» (secciones «Primera sección» y «Segunda sección») y «Título propio del documento» (sin cambios: el título del Word manda). Ningún dato (proyecto, secciones, categorías, páginas, identificadores, referencias internas, medios) contiene el nombre temporal, ni se ve en el listado, el expediente, el formulario de edición, la estructura documental, el editor (etiqueta de sección y ruta interna) ni en «Ver documento». La imagen se ve en la vista previa.
- Entregables del proyecto importado en los 7 estilos: HTML con el título correcto, imágenes incrustadas y sin rastro del temporal; PDF de 6 páginas, igual.
- Pruebas automatizadas nuevas en `ImportarWordPortalTest`: sin «Título», el proyecto, su sección y las referencias toman el nombre original (con acentos y ñ); importar dos veces crea otro proyecto. **Las dos fallan con el código anterior y pasan con el nuevo.**

**Reparar el proyecto que Alberto importó (sin hacerlo todavía):**
1. Copia de seguridad de la base antes de tocar nada.
2. Expediente del proyecto → Editar → pestaña Entrega: identificador «subir-certificados» (si está libre para ese cliente). El nombre ya lo cambió.
3. Estructura documental → editar la sección: nombre (por ejemplo «subir certificados») e identificador «subir-certificados». Las páginas no cambian; sus referencias pasan a `subir-certificados/página` porque se arman con el identificador de la sección.
4. Enlaces internos: el importador no creó ninguno; si después se escribió alguno a mano con la ruta vieja (`#…-meta…/…`), el editor lo marca como enlace roto en su barra de estado. Se corrige en cada página.
5. Construir el HTML y comprobar el índice, las rutas y las imágenes.
6. La carpeta intermedia `storage/app/importar/qc9scfvk…-meta…-20261204-213506` ya no se usa (es solo el punto de revisión de esa importación); puede borrarse más adelante o dejarse.
Alternativa, si el proyecto todavía no tiene trabajo encima: borrarlo y volver a importar el Word con la corrección.

#### Viabilidad del asistente de importación (T-42, sin implementar)

- **El análisis ya va separado de la persistencia:** `ValidadorDeWord::revisar()` no escribe nada y devuelve el árbol (secciones, páginas, imágenes, hallazgos); `ConvertidorDeWord` escribe la carpeta intermedia; `ImportadorDeCarpeta` crea el proyecto dentro de una transacción. Un asistente de tres pasos encaja sin rehacer el importador: el paso 1 es la subida y la revisión de hoy (con el nombre original y el formato y límite admitidos); el paso 2, los datos del proyecto; y el paso 3, el árbol editable antes de convertir.
- **Paso 2:** el importador ya acepta subtítulo, versión, nombre de salida y pie (claves de `guia.txt`) y el identificador de destino. Tipo de documento, estilo y descripción se pueden asignar al crear el proyecto. Para no duplicar lógica convendría extraer de `Projects\Form` las reglas de esos campos (hoy viven en el componente).
- **Paso 3:** cambiar los nombres de secciones y páginas exigiría pasar al convertidor un mapa «título detectado → título definitivo» antes de que arme carpetas y archivos. Los identificadores saldrían de los nombres definitivos con `Str::slug`, como hoy. **No hay enlaces internos que resolver:** el lector no interpreta hipervínculos, así que conservarlos sería una función nueva (leer `w:hyperlink` y los marcadores del Word y traducirlos a referencias `#sección/página`). Las imágenes ya se detectan y se cuentan.
- **Temporales y cancelación:** el `.docx` vive en el temporal privado mientras dure el asistente (Livewire lo conserva hasta 24 h). Cancelar no deja nada en la base mientras no se confirme; la carpeta intermedia solo se crea al confirmar y se puede borrar si falla. Riesgo a vigilar: `importarArchivos` copia imágenes dentro de la transacción; si algo falla después, la base se revierte pero los archivos quedarían huérfanos (habría que limpiarlos).
- **Permisos:** los de hoy (`create` de proyectos); el creador queda asignado como ahora.
- **Recursos:** el documento se lee dos o tres veces (revisión, conversión) y las imágenes se cargan en memoria; con el límite de 12 MB es razonable.
- **Complejidad estimada:** media para los pasos 1 y 2 (formulario y paso de datos), media-alta para renombrar en el paso 3 y alta si se añade la conversión de enlaces. Archivos: `DesdeWord` y su vista, `ConvertidorDeWord` (mapa de nombres), `ImportadorDeCarpeta` (campos del proyecto), `Projects\Form` (reglas compartidas) y pruebas.

#### Bloque C: validación general

- Build correcto; suite **463 aprobadas, 10 omitidas, 1 414 aserciones** (las 461 / 1 401 más las 2 pruebas nuevas de importación); `SeguridadDeSubidasTest` 8 / 40.
- `sec6661` (seguridad y los 5 mecanismos de carga legítima: capturas, logos de clientes y de configuración, foto de perfil e Importar desde Word) sin fallos; `func655b` 48 ✔; `editor661`, `arbol662`, `herr663`, `vista664`, `cap665` y `nota666` sin fallos.
- Entregables de los 7 estilos del proyecto de referencia, contra los construidos con el código de antes de la 6.6.6.1 con los mismos datos: HTML idéntico byte a byte y PDF igual en texto y en píxeles (9 páginas cada uno).

**Pendientes:** T-38 (nombres muy largos, 8.0), T-39 (límite de Word de 12 MB, evaluar después), T-40 (inventario de versiones y avisos: Laravel 12.64.0 → correcciones en 12.68 / 12.69; Livewire 3.8.2 con GHSA-vw9g-2c4c-g767 no aplicable; sin actualizar todavía) y T-42 (asistente). El aviso «Ya existía…» del importador menciona la opción de consola `--proyecto`, que en el portal no existe: es un texto menor a revisar con T-42.

**Pasos que tiene que dar Alberto:** `php artisan view:clear` (no hay cambios de CSS ni de configuración) y, cuando decida, la reparación del proyecto importado y el borrado de `storage/app/private/retirado-livewire-tmp-20261204`.

### 04/12/2026: fase 6.6.7, historial, restauración, navegación agrupada e identidad Doc’s Studio

**Autorizado:** migrar el historial; **confirmación antes de restaurar (T-37, excepción funcional)**; menú lateral agrupado (línea activa, plegado por categorías con menús flotantes) sin cambiar permisos ni rutas; cabecera «Doc’s Studio» sin el logotipo de Netjer; corregir el texto de la guía (T-36). No se tocan T-29, T-30 ni T-42.

**Verificación inicial:** rama `crea-contenido`, último commit `a2c5d1a`; copia aislada idéntica al equipo (md5 de `app`, `resources`, `routes`, `config`, `tests` y los documentos); referencias de Stitch intactas; build correcto; suite 463 / 10 / 1 414; `func655b` 48 ✔. Los siete estilos, el renderizador, el motor, `oscuro-puente.css`, `.documento`, las hojas de impresión e `insertar()` no se tocaron.

**Datos de prueba** (`prepara667.php` sobre la base de la 6.6.6): la página 1 con 4 versiones (2 autores, una restauración); la página 2 sin versiones.

#### Bloque A: historial y restauración

- **Inventario:** el de la 6.6.6 sigue vigente (`HistorialPagina` 91 líneas, vista 123, 82 colores sueltos). La restauración (`HistorialDePaginas::restaurar`) archiva lo **guardado** como versión `restauracion` solo si es distinto, rellena la página (texto, título, resumen, ruta y etiquetas) y la guarda; la poda deja 30 versiones (se va la más antigua). El editor (`PageEditor::recargar`, evento `pagina-restaurada`) reemplaza `body_md` y `guardado`: **lo que no se guardó se pierde** y nunca entra al historial.
- **Migración** (`historial-pagina.blade.php`, de 82 a **0** colores sueltos): lista de versiones como `nav` con fecha en `font-mono`, elegida en `primary-soft` con `aria-current`, restauración con icono `warning` y texto; resumen con `ui-insignia-exito` / `-error`; diferencias con signo (+ / −), tachado y texto oculto («Agregada:», «Quitada:»), no solo color; vacío e idéntico con `ui-vacio`; botones con `x-button`. Misma estructura, apertura y cierre, comparación, permisos y almacenamiento.
- **Confirmación (T-37):** el botón llama a `confirmarRestaurar(sinGuardar)`; `sinGuardar` lo calcula el navegador con el componente del editor (`Livewire.getByName('content.page-editor')`, `body_md !== guardado`). El método comprueba `update` y abre el diálogo de WireUI: «¿Restaurar esta versión?», el contenido actual se reemplaza por el de la versión del *fecha*; lo guardado ahora se conserva en el historial como una versión más (si ya hay 30, se descarta la más antigua). Con cambios sin guardar: «¿Restaurar y descartar los cambios sin guardar?», la advertencia de que no están en el historial y se perderán, icono `error` y botón `negative` «Descartar cambios y restaurar» (R-39). Aceptar llama a `restaurar()`, sin cambios. Cancelar no hace ninguna petición al editor.
- **Qué pasa con el contenido actual:** lo guardado queda como versión «restauración» (se puede volver a él desde el historial mientras esté entre las 30 últimas); los cambios sin guardar se pierden. El diálogo no dice que la restauración «se puede deshacer» en general.

**Archivos:** `historial-pagina.blade.php`, `HistorialPagina.php` (solo `confirmarRestaurar`), `HistorialYComentariosTest.php` (3 pruebas nuevas).

#### Bloque B: menú lateral agrupado

- **Una sola definición** (`$grupos` en `sidebar.blade.php`, R-55): Panel (acceso directo) y Contenido (Clientes, Proyectos), Entrega (Construcciones), Ayuda (Cómo escribir, abre el panel), Administración (Usuarios, Roles y permisos, Configuración). El permiso es el de siempre (`solo_admin` = rol admin), se decide una vez por opción y una categoría vacía no se dibuja en ninguna forma.
- **Abierto (260 px):** misma estructura y orden. La opción activa lleva `primary-soft`, peso 600, línea de 3 px en `primary` a la izquierda y `aria-current`. **Proyectos queda activo también en el editor de páginas** (`admin.pages.*`), que es una vista del proyecto (antes no se marcaba ninguna opción en el editor).
- **Plegado (68 px):** Panel y un icono por categoría (`ri-dashboard-line`, `ri-stack-line`, `ri-box-3-line`, `ri-book-read-line`, `ri-shield-user-line`). La categoría con la página actual en `primary-soft` con línea y «(contiene la página actual)» en su nombre accesible. Menú flotante con título, iconos y nombres completos (DESIGN_SYSTEM §8.8): ratón, clic (queda fijo) y teclado; se cierra al elegir, con Esc (devuelve el foco), al salir, al perder el foco o con clic fuera; uno a la vez; posición fija que se ajusta al borde inferior y no mueve el área de trabajo. Panel, perfil y cerrar sesión muestran una etiqueta propia; se quitaron los `title` nativos del menú.
- **Sin cambios:** persistencia del plegado y del tema (`portal-menu`, `portal-tema` y el script de `layouts/admin.blade.php`), el menú del celular (siempre abierto en el cajón aunque esté guardado como plegado), rutas, eventos, autorización y medidas del shell. El comportamiento vive en una función `menuFlotante()` en línea dentro del mismo archivo (sin dependencias nuevas).

#### Bloque C: identidad

- La cabecera del menú dice **Doc’s Studio** (apóstrofo tipográfico en `primary`) en Playfair Display 20 px; sin logotipo, monograma ni subtítulo. Plegado: solo el botón para desplegar, centrado con los iconos.
- No cambiaron el nombre de la aplicación ni ningún identificador; el archivo del logotipo de Netjer sigue en su lugar y lo siguen usando Welcome, la tarjeta de acceso y los correos. **Para la 6.7 (T-43):** primera miga de la barra superior, sufijo del título de las pestañas, Welcome, login, recuperar y restablecer la contraseña, dos pasos y Perfil.

#### Bloque D: T-36

`resources/ayuda/escribir-contenido.md`: el párrafo que prometía que la vista previa es «exactamente» lo que recibe el cliente se cambió por el texto autorizado (vista previa orientativa; la apariencia definitiva depende del estilo documental; el diseño completo con **Ver documento** o construyendo el entregable). Aparece en la página completa y en el panel lateral; el texto anterior ya no está en ninguno.

#### Validación

- **Historial (`hist667.py funcional`, 29 / 29):** 4 versiones con fecha y autor; restauración marcada con texto; diferencias con signo, tachado y texto oculto; Tab y Enter eligen versión con foco visible; la confirmación explica el reemplazo y el historial; **cancelar** no cambia la base ni el historial y el modal sigue en la misma versión; **confirmar** pone el contenido de la versión, archiva lo anterior como «restauracion», actualiza editor y vista previa y avisa; guardar después funciona; **con cambios sin guardar** la advertencia aparece, cancelar conserva texto, cambios, cursor y selección (4–12), «Sin guardar» y la vista previa; descartar y restaurar deja la versión y el texto no guardado no entra al historial; Esc cierra; vacío en la página 2; el creador con permiso ve el botón; sin errores de JavaScript.
- **Pruebas nuevas:** `test_restaurar_pide_confirmacion_y_no_toca_nada_hasta_aceptar`, `test_con_cambios_sin_guardar_la_confirmacion_lo_advierte`, `test_sin_permiso_de_edicion_no_se_pide_restaurar` (fallan con el código anterior) y `MenuLateralTest` (identidad sin logotipo, cuatro categorías del admin en las dos formas, creador sin Administración, Proyectos activo en el editor; tres fallan con el menú anterior).
- **Menú (`nav667.py funcional`, 54 / 54):** identidad, Playfair y apóstrofo en `primary`; rótulos y orden; activo correcto con línea en 11 rutas (incluidas la ficha de cliente, el proyecto y el editor); plegado a 68 px, cabecera solo con el botón alineado; Panel y 4 categorías; persistencia; hover, paso del icono al menú, salida, clic, Esc con foco de vuelta, Enter, flechas, salida del foco, uno a la vez, elegir navega, Cómo escribir abre el panel, etiqueta de Panel, ajuste al borde inferior (1280 × 560), sin desborde, tema y plegado juntos; creador sin Administración en las dos formas y `/admin/usuarios` sigue en 403; celular: cajón completo con identidad, activa y navegación.
- **Resoluciones (`nav667.py resoluciones`, 20 / 20):** 390, 1023, 1024, 1279, 1280, 1366, 1440, 1920, 2560 y 3840, abierto y plegado: anchos correctos (en < 1024 el menú queda en el cajón), sin desborde y el menú flotante dentro de la ventana.
- **Contraste:** diferencias 8,33 / 8,69 (claro) y 8,28 / 8,76 (oscuro); activa del menú 7,68 / 9,44; línea activa 4,62 / 8,15 (gráfico, mínimo 3).
- **Regresión:** build correcto; suite **470 / 10 / 1 446** (`SeguridadDeSubidasTest` e `ImportarWordPortalTest` 17 / 74); `func655b` 48 ✔; `editor661` 35 ✔, `arbol662` 53 ✔, `herr663`, `vista664` 18 ✔, `cap665` 27 ✔, `nota666` 29 ✔ y barra 8 ✔, sin fallos ni errores de JavaScript.
- **Entregables:** HTML de los 7 estilos **idéntico byte a byte** a la referencia de la 6.6.6.1 y PDF con el mismo texto, las mismas 9 páginas y sin diferencias de píxel en sus 63 páginas.
- **Limpieza:** base de pruebas restaurada; construcciones y subidas de los scripts borradas de la copia aislada.

**Evidencia:** `_capturas/6.6.7-historial` (antes y después en claro y oscuro, 1440, 1024 y 390; confirmación y advertencia de cambios sin guardar en los dos temas; vacío) y `_capturas/6.6.7-menu` (abierto antes y después, plegado, menús Contenido y Administración, categoría activa, borde inferior, identidad en claro y oscuro, celular).

**Pendientes nuevos:** T-43 (identidad en el resto del portal, 6.7) y T-44 (versiones del mismo minuto se ven iguales, 7.0). T-36 y T-37 resueltos. T-29 sigue para la 6.6.8.

**Pasos que tiene que dar Alberto:** `npm run build`, `php artisan view:clear` y `php artisan cache:clear` (la guía también se renueva sola al cambiar la fecha del archivo).

### 05/12/2026: fase 6.6.8.1, diálogos personalizados y tooltips Editorial Sand

**Autorizado:** Alberto aprobó la 6.6.7 y autorizó, como 6.6.8.1, sustituir el aviso nativo de salida del editor por un diálogo propio, crear el tooltip de Editorial Sand y migrar el shell y el editor, y diagnosticar T-29 con una propuesta **sin ampliar** la protección. La 6.6.8.2 (integración y validación final del editor) llegará aparte.

**Verificación inicial:** rama `crea-contenido`, commit `a2c5d1a`; copia aislada idéntica al equipo (md5 de `app`, `resources`, `routes`, `config`, `tests`, `database/seeders` y los documentos); build correcto; suite 470 / 10 / 1 446.

#### Bloque A: diálogo de cambios sin guardar

- **Qué había:** `salir()` del editor llamaba a `window.confirm('Hay cambios sin guardar en esta página. ¿Salir de todos modos?')`. Solo lo usaban los enlaces del árbol y «Ir a la estructura completa». No había `beforeunload`.
- **Qué hay:** el mismo `salir()` abre el diálogo de WireUI que ya usa el portal (`window.$wireui.confirmDialog`, sin componente nuevo): icono de aviso, «Cambios sin guardar», «Si sales de esta página, perderás los cambios que todavía no has guardado.», «Seguir editando» y «Descartar y salir» en `negative` (R-39, R-57).
  - Cancelar, Esc o la X no tocan el editor; el foco vuelve al enlace. Mientras el diálogo está abierto, Esc solo lo cierra a él (antes, el mismo Esc cerraba también el cajón de la guía o de Capturas).
  - «Descartar y salir» navega una sola vez (un doble clic no repite la navegación).
  - Ctrl, Cmd, Mayús o la rueda abren otra pestaña sin preguntar: no se pierde nada.
  - El guardado no cambió; no hay guardado automático.
- La confirmación del historial («Descartar cambios y restaurar», 6.6.7) sigue siendo la suya.

#### Diagnóstico de T-29 (sin cambios en el aplicativo)

Comprobado en el navegador (`ui6681.py t29`): protegen el árbol y «Ir a la estructura completa». **No protegen:** menú lateral (abierto, plegado y sus menús flotantes), migas, resultados del buscador, notificaciones (redirección de Livewire), menú de usuario, «Cerrar sesión», Atrás y Adelante, recarga, cerrar la pestaña ni escribir otra dirección. La propuesta (guardián único para la navegación interna con el diálogo propio y `beforeunload` nativo solo para las acciones del navegador) está en T-29 del PLAN. **No se implementó.**

#### Bloque B: tooltip de Editorial Sand

- **Revisión previa:** el portal no tenía tooltip propio; WireUI 2.6 no trae uno y Alpine tampoco. Se creó uno sin dependencias: `resources/js/tooltip.js` (delegación de eventos en el documento, sirve para lo que Livewire repinta) y `.ui-tip` en `app.css` fuera de `@layer` (R-42). Uso con `data-tip` (R-58, DESIGN_SYSTEM §8.10).
- **Aspecto:** fondo invertido con tokens (`on-surface` / `surface`), Inter 12 / 16, radio de 6 px, sombra de los menús; contraste ≈ 14:1 en los dos temas.
- **Comportamiento:**
  - Aparición: ratón tras 400 ms; foco del teclado tras 150 ms.
  - Se oculta al salir el puntero, al perder el foco, al hacer clic, con Enter o Espacio, al desplazar y con Esc. Si lo abrió el teclado, ese Esc no cierra nada más; si lo abrió el ratón, Esc sigue cerrando el modal o el cajón.
  - Posición: colgado de `<body>` encima de modales y cajones; se voltea si no cabe y queda a 8 px del borde de la ventana.
  - En pantallas táctiles no aparece. No sale en un botón con su menú abierto (salvo `data-tip-siempre`) ni vuelve a salir en el botón recién pulsado.
  - Si quedara un `title`, se retira al pasar por encima. El nombre accesible no cambia; mientras se ve, describe con `aria-describedby` si dice algo distinto.
- **Migrado (de `title` a `data-tip`):**
  - Shell: plegar y desplegar; notificaciones; tema; «Tu cuenta» (nuevo); con el menú plegado, Panel, perfil y cerrar sesión. Estos tres usaban la etiqueta propia de la 6.6.7, que se retiró.
  - Editor: 19 (barra, herramientas Markdown, índice, vista previa, variables, plantillas, estado de borrador del árbol).
  - Cajones y modales: Capturas 3, notas de revisión 3, modal compartido (Cerrar) y panel de Cómo escribir 4.
  - Las categorías del menú plegado conservan su menú flotante, sin tooltip.
- **Inventario pendiente (T-45):** 62 `title` de ayuda en Panel, Clientes, Proyectos, Estructura documental, Construcciones, Administración y la página completa de Cómo escribir; ninguno en autenticación ni en Perfil.

#### Validación

- **Pruebas nuevas:** `TooltipYSalidaDelEditorTest` (3; fallan con el código anterior).
  - El aviso usa el diálogo propio con los textos pedidos y sin `confirm` de «¿Salir de todos modos?».
  - La barra del editor usa `data-tip` y ningún `title`.
  - El menú lateral no tiene `title` y el shell usa `data-tip`.
- **Suite:** **473 / 10 / 1 475** (`SeguridadDeSubidasTest` e `ImportarWordPortalTest` 17 / 74).
- **Scripts nuevos (`ui6681.py`):**
  - diálogo 21 / 21: sin cambios navega directo; con cambios pregunta (árbol, estructura, Enter); colores e icono; Seguir editando, Esc y X conservan texto, selección 10–25, desplazamiento 120 y vista previa; Ctrl+clic sin preguntar; una sola navegación; nada guardado; encima del cajón de la guía y Esc no lo cierra; historial con su propia confirmación; celular; oscuro; ningún `confirm` nativo; sin errores de JavaScript;
  - T-29 8 / 8 (diagnóstico);
  - tooltip 31 / 31: sin `title` fuera del contenido documental, espera, tokens, accesibilidad, clic, modal, Esc según origen, teclado, bordes, tema, desplazamiento, menú abierto y plegado, categorías intactas, táctil y oscuro;
  - resoluciones 20 / 20: de 390 a 3840, abierto y plegado, tooltips dentro de la ventana y sin desborde.
- **Regresión:** `func655b` 48, `editor661` 35, `arbol662` 53, `herr663`, `vista664` 18, `cap665` 27, `nota666` 29 y barra 8, `hist667` 29 y `nav667` 54, sin fallos ni errores de JavaScript.
  - Ajustes de los scripts (R-47, sin bajar la exigencia): los selectores `[title=…]` pasan a `[data-tip=…]`; donde se respondía al `confirm` nativo, ahora se responde al diálogo propio y se cuenta igual; la etiqueta de Panel plegado se lee del tooltip.
- **Entregables:** HTML de los 7 estilos idéntico a la referencia salvo la fecha de generación (05/12 frente a 04/12, única diferencia). PDF con el mismo texto (sin la fecha) y 9 páginas; en las 63 páginas la única diferencia de píxel es el dígito de la fecha (24 px a 50 ppp).
- **Limpieza:** base de pruebas restaurada; construcciones y subidas de los scripts borradas de la copia aislada.

**Archivos:** `resources/js/tooltip.js` (nuevo), `resources/js/app.js` (importación), `resources/css/app.css` (`.ui-tip`), `page-editor.blade.php` (`salir()` y `data-tip`), `capturas`, `comentarios-pagina`, `livewire/ayuda/panel`, `components/studio/modal`, `layouts/includes/admin/sidebar` y `navigation`, `livewire/notificaciones`, `tests/Feature/TooltipYSalidaDelEditorTest.php` (nuevo).

**Evidencia:** `_capturas/6.6.8.1` (diálogo en claro, oscuro y 390; tooltips del editor y de notificaciones en los dos temas, de plegar y de Panel plegado). El aviso y los tooltips nativos anteriores no se pueden capturar sin interfaz; los muestran las capturas que envió Alberto.

**Pendientes:** T-29 (propuesta, necesita autorización) y T-45 (tooltips de otros módulos, 6.7 y 7.0).

**Pasos que tiene que dar Alberto:** `npm run build` (hay JavaScript y CSS nuevos) y `php artisan view:clear`.

### 05/12/2026: fase 6.6.8.2, integración, estabilidad y validación final del editor

**Autorizado:** Alberto aprobó la 6.6.8.1 y autorizó la 6.6.8.2: implementar T-29 con el diálogo propio, diagnosticar T-30 sin implementarlo, revisar la integración del editor, validarlo en todas las resoluciones, repetir el flujo funcional, la seguridad y los entregables, y cerrar la fase 6.6.

**Verificación inicial:** rama `crea-contenido`, commit `a2c5d1a`; los cinco documentos maestros y las referencias de Stitch intactos; reglas R-01 a R-58, T-34 y T-41 vigentes; build correcto; suite 473 / 10 / 1 475; `ui6681` 80 / 80; los 7 estilos iguales a la referencia.

#### Bloque A: T-29, protección de los cambios sin guardar

- **Un solo guardián (R-59)** en `editorMarkdown` (`page-editor.blade.php`): una escucha de clics y una de envíos en fase de captura para todo el documento. Se retiró `salir()` y sus dos `x-on:click` del árbol; no hay lógica de detección ni de confirmación duplicada.
  - **Salida:** clic izquierdo sin Ctrl, Cmd, Mayús ni Alt en un enlace `http(s)` del mismo `target`, que no sea `download` ni un ancla de la misma página; un elemento con `data-salida`; un formulario nativo con `action` que no sea de Livewire (cerrar sesión).
  - **Confirmación:** el diálogo propio de la 6.6.8.1 con los textos autorizados; el foco va a «Seguir editando» y vuelve al origen al cerrar; Esc solo cierra el diálogo. Confirmar repite la acción original una sola vez (`form.submit()`, `click()` o `location.assign`); el doble clic no la repite.
  - **Detección inmediata:** `hayCambios()` usa el valor local del textarea (`local`, actualizado en cada `input`) mientras Livewire no lo haya recibido; así se protege aunque se salga antes de los 400 ms de espera. La fuente de verdad sigue siendo la que pinta «Guardado» / «Sin guardar».
  - **`beforeunload`:** se registra con `Alpine.effect` solo mientras hay cambios, con la advertencia nativa (`returnValue = ''`), y se retira al guardar. Si el guardado falla, sigue. Tras confirmar el diálogo propio no vuelve a preguntar (`saliendo`); si la salida no ocurre, se rearma a los 4 s y con `pageshow`. Sin tocar el historial del navegador.
  - **Notificaciones:** su botón (`$wire.abrir()`, que redirige) lleva `data-salida`.
  - **Textarea con `autocomplete="off"`:** al volver atrás tras descartar, Chrome restauraba el texto descartado en el textarea (restauración de formularios); ahora se ve lo guardado.
  - Cerrar sesión sigue usando su formulario y su método de siempre.
- **Verificado en Chrome (`t29_6682.py`):**
  - `internas` 45 / 45: árbol, «Ir a la estructura completa», menú lateral abierto y plegado, menús flotantes, Panel plegado, migas, buscador (Ctrl+K), notificaciones, menú de usuario, Perfil, cerrar sesión (menú lateral y de usuario: cancelar conserva la sesión, confirmar la cierra). Cancelar, Esc y la X conservan texto, cambios, cursor, selección, desplazamiento y vista previa; confirmar navega una vez y sin advertencia nativa; sin cambios no pregunta. No preguntan: tema, plegar, Capturas, Notas, Historial, Cómo escribir, Datos de la página, ancho de la vista previa y otra pestaña.
  - `navegador` 13 / 13: recarga, dirección escrita, dirección externa, Atrás, Adelante y cerrar la pestaña con advertencia nativa; guardar la retira; sin doble advertencia; Atrás tras descartar muestra lo guardado.
  - `especiales` 16 / 16: escribir y salir de inmediato; inserciones de Markdown, variables y capturas; guardar con botón y con Ctrl+S; guardado en curso; escribir durante el guardado; guardado con error 500; restaurar; doble clic; salida confirmada que falla.
  - `ui6681.py t29` reescrito de diagnóstico a protección (8 «protege», R-47: la exigencia sube).
- **Límites reales de `beforeunload`:** Chrome solo avisa si hubo interacción con la página; el texto es genérico; en celulares (Safari de iOS, Chrome de Android) cerrar la pestaña, pasar a segundo plano o que el sistema descarte la página suelen no avisar; la caché de ida y vuelta puede devolver la página con su estado. No se probó en Firefox ni Safari.
- **Hallazgo T-46 (anterior, sin corregir):** guardar dentro de los 400 ms guarda sin las últimas teclas; el editor sigue en «Sin guardar» y protegido. Corregirlo toca el guardado.

#### Bloque B: diagnóstico de T-30 (sin implementar)

`t30_6682.py`: con el código actual, Ctrl + Z y Ctrl + Y no hacen nada después de ninguna herramienta (Título, Negritas, Cursiva, Pasos, Viñetas, Tabla, Enlace, notas, variables, capturas). Causa: `setRangeText` no pasa por la pila de deshacer. La alternativa `execCommand('insertText')`, inyectada solo en memoria, deshace y rehace en todas, también tras el viaje de Livewire. Propuesta, riesgos y archivos en T-30 del PLAN.

#### Bloque C: integración

- `int6682.py capas` 23 / 23: modales y cajones a la vez, velos, bloqueo del desplazamiento del cuerpo con un modal abierto, el diálogo de salida encima de todo, Capturas no modal; Esc cierra individualmente el menú de notas, el panel de información de la vista previa, el menú de usuario y las notificaciones; Alt+H, Ctrl+K, Ctrl+S y Ctrl+Z / Ctrl+Y funcionan.
- **Anteriores al rediseño, registrados sin corregir:** T-13 (al abrir Historial el foco queda fuera del modal), T-26 (el Tab sale del panel de Cómo escribir a los 5 saltos aunque declara `aria-modal`), T-47 (Esc con el historial sobre Capturas cierra los dos; Esc en el diálogo de borrar una nota cierra también el modal de notas). Ctrl+S con el historial abierto guarda la página (comportamiento anterior, coherente). Propuestas en el PLAN. No se cambió el `z-index` del portal.

#### Bloque D: validación responsiva

`int6682.py responsivo` 29 / 29: 390, 1023, 1024, 1279, 1280, 1366, 1440, 1920, 2560 y 3840 px; 768 y 900 de alto; claro y oscuro; menú abierto y plegado; nombre de proyecto y título largos, página vacía y página abundante. Sin desborde horizontal; medidas aprobadas, modos de la vista previa, «Maquetación orientativa» y nombre del estilo conservados (1440: área 503 × 659, vista previa 420 × 753; 1920: 748 × 887). Siguen para la 7.0: T-15, T-31, T-32, T-35, T-44, T-45 y la densidad de las tarjetas de Capturas.

#### Bloque E: flujo funcional, seguridad y entregables

- **Flujo completo con datos desechables (`flujo6682.py`, 34 / 34):** crear proyecto con una variable; sección, categoría y dos páginas; escribir; Título, Viñetas, Pasos, Tabla, Enlace, nota, variable y captura (subida e insertada); vista previa con la variable resuelta y la tabla; guardar con botón y con Ctrl+S (versiones); nota de revisión agregada y resuelta; historial, comparar, cancelar la restauración y restaurar (deja versión); cambiar de página con cambios sin guardar (seguir editando y descartar, sin aviso nativo y sin guardar lo descartado); publicar; «Ver en el documento» con la página y la variable; construir HTML autocontenido, carpeta, Markdown y PDF (los cuatro listos y se abren).
- **Seguridad:** `sec6661` sin fallos (temporal privado, ningún temporal público ni alcanzable por URL, ContenidoReal, formatos, firmas de vista previa, permisos del creador, limpieza de 24 h); `word6661` con 5 documentos: cada uno crea su proyecto independiente con nombres y rutas limpios y sin temporal en los datos. `.htaccess` de `public` y `storage/app/public` sin cambios. R-53 y el límite de 12 MB intactos.
- **Entregables de los 7 estilos:** HTML idéntico a la referencia normalizando la fecha (0 diferencias en los 7); PDF con el mismo texto y 9 páginas cada uno; en las 63 páginas la única diferencia de píxel es la fecha (≤ 0,003 % a 40 ppp). R-48, R-49 y R-51 se mantienen.

#### Bloque F: cierre

- **Pruebas nuevas:** `ProteccionDeCambiosTest` (6): un solo guardián con el diálogo propio, `beforeunload` solo con cambios, detección inmediata y `autocomplete="off"`, notificaciones con `data-salida`, textos autorizados del diálogo y exclusiones (otra pestaña, modificadores, descargas, anclas, formularios de Livewire, sin manipular el historial). `TooltipYSalidaDelEditorTest`: la comprobación de `salir()` pasa a `x-on:click="salir($event)"` (el menú lateral tiene su propio `salir($event)` de foco, ajeno al aviso).
- **Suite:** **479 / 10 / 1 499.** `SeguridadDeSubidasTest`, `ImportarWordPortalTest`, `HistorialYComentariosTest`, `MenuLateralTest` y `TooltipYSalidaDelEditorTest` 41 / 165.
- **Regresión (sin fallos ni errores de JavaScript):** `func655b` 48, `editor661` 35, `arbol662` 53, `herr663` 6, `vista664` 18, `cap665` 27, `nota666` 29 y barra 8, `hist667` 29, `nav667` 54, `t36` (página y panel), `ui6681` diálogo 21, t29 8, tooltip 31, resoluciones 20, `t29_6682` 45 + 13 + 16, `int6682` 23 + 29, `flujo6682` 34.
  - Ajustes de scripts (R-47): `ui6681 t29` pasa de «no protege» a «protege»; los demás no cambiaron en esta fase.
- **Inventario del editor:** colores sueltos 0 en `page-editor` (salvo `bg-white` del papel, aprobado), `capturas`, `comentarios-pagina`, `historial-pagina`, panel de ayuda, modal compartido, notificaciones, menú lateral y barra superior (T-11 cerrado en el editor). `oscuro-puente.css` (sin tocar): el editor solo depende de sus reglas de `.documento`; el resto lo necesitan las vistas de la 6.7 y los componentes de Jetstream (inventario en el PLAN, fase 7).
- **Inventario de la 6.7** (solo lectura): en el PLAN, fase 6.7.
- **Limpieza:** base de pruebas restaurada; proyectos, construcciones y subidas de los scripts borrados de la copia aislada.

**Archivos:** `resources/views/livewire/content/page-editor.blade.php` (guardián, detección inmediata, `autocomplete`), `resources/views/livewire/notificaciones.blade.php` (`data-salida`), `tests/Feature/ProteccionDeCambiosTest.php` (nuevo), `tests/Feature/TooltipYSalidaDelEditorTest.php` (una comprobación) y los cinco documentos.

**Evidencia:** `_capturas/6.6.8.2` (editor en claro y oscuro de 390 a 3840, plegado, diálogos de salida, historial, Capturas, Datos de la página, panel de ayuda, menús flotantes con el aviso).

**Pendientes:** T-30, T-46 (8.0); T-13, T-26, T-47, T-15, T-31, T-32, T-35, T-44, T-45 y densidad de Capturas (7.0); T-43 y el inventario de la 6.7.

**Pasos que tiene que dar Alberto:** `npm run build` y `php artisan view:clear`.

### 05/12/2026: fase 6.6.8.3, integridad del guardado y ajustes complementarios del editor

**Autorizado:** Alberto validó en su equipo la 6.6.8.2 (la protección funciona en los escenarios comprobados) y autorizó la 6.6.8.3: comprobar las advertencias del navegador, corregir T-46, pasar Cómo escribir a Editorial Sand, corregir el copiado de Sintaxis rápida, actualizar el texto de «Insertar» de la guía y diagnosticar, sin implementar, las notificaciones de construcciones. En un complemento aclaró que desarrolla con HTTP en XAMPP y producirá con HTTPS, que arranca el worker a mano con `php artisan queue:work` y en producción será un proceso supervisado, y aprobó el concepto visual y funcional de las notificaciones (dos grupos) para implementarlo en una subfase de la 8.0.

**Verificación inicial:** rama `crea-contenido`, commit `a2c5d1a`; copia aislada idéntica al equipo (399 archivos de `app`, `resources`, `routes`, `config`, `tests`, `database/seeders` y los documentos, mismo md5 conjunto); R-01 a R-59, T-29, T-34 y T-41 vigentes; build correcto; suite 479 / 10 / 1 499.

#### Bloque A: advertencias del navegador

Sin cambios en T-29. Comprobado de nuevo (`t29_6682.py` internas, navegador y especiales): las salidas que controla el portal (menús, migas, buscador, notificaciones, menú de usuario, Perfil, cerrar sesión, árbol y estructura) usan solo el diálogo de Editorial Sand y, tras «Descartar y salir», no aparece una segunda advertencia nativa; la advertencia nativa queda solo para recargar, otra dirección, Atrás, Adelante y cerrar la pestaña (no se puede personalizar). La única acción de Livewire que redirige en el editor es la de las notificaciones (`Notificaciones::abrir`, con `data-salida`). **Causa probable de lo que vio Alberto:** con T-46, guardar justo después de escribir dejaba el editor en «Sin guardar»; al cerrar la pestaña salía, con razón, la advertencia nativa. Con T-46 resuelto, después de guardar ya no hay nada que advertir.

#### Bloque B: T-46 resuelto

- **Reproducción con el código anterior (`t46_6683.py`, 11 / 28):** botón y Ctrl+S al instante guardaban sin las últimas teclas; tras insertar Markdown, variables o capturas, igual; tres Ctrl+S seguidos no guardaban nada nuevo; doble clic, nada; restaurar y guardar al instante, incompleto. El guardado fallido (500), la respuesta tardía y la recarga ya se comportaban bien.
- **Causa:** el botón (`wire:click="guardar"`) y los atajos (`$wire.guardar()`) llamaban al servidor con el último `body_md` que Livewire tenía; el textarea se lo pasa con 400 ms de espera.
- **Corrección (R-61), solo en el navegador:** `guardar()` de `editorMarkdown` toma `$refs.texto.value` al pulsar, lo pone en `body_md` con `$wire.$set('body_md', texto, false)` y llama a `$wire.guardar()`: los dos viajan en la **misma** petición. `PageEditor::guardar()` no cambió (historial, permisos, validaciones y aviso iguales). Se probó antes enviar el texto como argumento del método: guardaba completo, pero la respuesta traía un `body_md` distinto del que Livewire había enviado y reescribía el textarea, perdiendo lo tecleado durante el guardado; enviándolo como actualización de la propiedad, el servidor devuelve lo mismo que recibió y Livewire no toca el textarea.
  - **Doble clic:** si ya viaja un guardado con el mismo texto, el segundo no se envía; el gancho `commit` de Livewire lo libera al terminar, bien o mal (con un 500 la promesa de Livewire no se resuelve, así que no se usa).
  - **Estados:** «Guardado» sale de `$wire.guardado`, que solo cambia con la respuesta del servidor; lo tecleado durante el viaje queda «Sin guardar» y protegido (T-29).
  - **Orden:** Livewire envía las peticiones de un componente en fila; una respuesta tardía no pisa un texto más nuevo.
  - La espera de 400 ms de la vista previa no cambió (sigue evitando una petición por tecla). Sin guardado automático.
- **Verificado (`t46_6683.py` 28 / 28):** guardar al instante con botón y Ctrl+S; tras Markdown, variables y capturas; escribir durante un guardado lento (se guarda lo del momento, lo nuevo queda pendiente, el siguiente guardado lo completa); tres guardados seguidos; doble clic (una versión); error 500 (la base no cambia, «Sin guardar», el reintento guarda); respuesta tardía; restaurar y guardar al instante; recarga; sin versiones duplicadas; guardar sin cambios no crea versiones. `t29_6682 especiales` sube la exigencia (R-47): el caso «guardar al instante» ahora exige que se guarde completo y que salir ya no pregunte.

#### Bloque C: Cómo escribir con Editorial Sand (excepción R-60)

- **Qué había:** el contenido se dibuja con `.documento`, que sin tema de cliente usa los azules del estilo base (barrita de títulos, pasos, viñetas, cabecera y filas de tablas, código) y, en oscuro, `oscuro-puente.css` lo deja como papel blanco.
- **Qué hay:** el contenedor del cajón y de la página completa lleva `.guia-escritura`. En `app.css` (fuera de `@layer`, con una clase más que `.documento`) esa clase da valor a las variables de tema que `.documento` ya lee, con los tokens del portal, y ajusta código en línea y en bloque, cabeceras de tabla, números de los pasos, notas (rampas de estado, las mismas de las insignias del cajón) y el fondo en oscuro. Los ejemplos siguen viéndose como se escriben y como quedan (pasos numerados, tablas, notas); solo cambian de color.
- **Sin tocar:** `.documento` en general, los siete estilos, MarkdownRenderer, los entregables y `oscuro-puente.css`. La vista previa del editor sigue con el color del estilo del proyecto.
- **Verificado (`guia6683.py visual`, 35 / 35):** sin azules del estilo base en el cajón (Capturas y pasos, Qué puedes escribir) ni en la página completa, en claro y oscuro; texto ≥ 4,5:1 e iconos y números ≥ 3:1; búsqueda, anterior / siguiente e índice siguen; sin desborde a 390, 1366, 1440, 1920, 2560 y 3840 px. Comparativas antes / después en `_capturas/6.6.8.3`.

#### Bloque D: copiar de Sintaxis rápida

- **Diagnóstico (reproducido antes de cambiar nada):** el clic llegaba y la tarjeta mostraba la palomita, pero `copiar()` hacía `navigator.clipboard?.writeText(texto)` sin esperar el resultado. En HTTP con un nombre distinto de `localhost` / `127.0.0.1` (p. ej. un dominio local de XAMPP o la IP de la red) el navegador **no ofrece** `navigator.clipboard` (no es un contexto seguro): el `?.` lo convertía en nada y la palomita salía igual. Comprobado con un dominio local en HTTP: palomita visible y el portapapeles seguía con su contenido anterior. No es un fallo del evento ni de permisos: es la falta de contexto seguro y una confirmación que no comprobaba nada. En `http://localhost` y en HTTPS la API sí existe.
- **Corrección (R-62):** `resources/js/portapapeles.js` (sin dependencias) con `window.copiarTexto(texto)`: API moderna si existe y no la rechazan; si no, la copia con selección que hace Ctrl+C (área temporal fuera de la vista, `execCommand('copy')` dentro del mismo clic, foco y selección restaurados). Devuelve si funcionó. La tarjeta muestra «Copiado» y la palomita en `success` solo entonces; si nada funciona, icono en `error` y «No se pudo copiar. Selecciona el texto del ejemplo y usa Ctrl + C.»; un `role="status"` lo anuncia. Tooltip «Copiar al portapapeles». Copia, no inserta. El mismo código sirve en HTTP y en HTTPS.
- **Verificado (`guia6683.py portapapeles`, 18 / 18):** en `127.0.0.1` (contexto seguro) copia exactamente el ejemplo, también el de varias líneas, y se pega con Ctrl+V; en HTTP con dominio local (sin contexto seguro, sin API) copia con la alternativa, confirma y se pega; con la API rechazada usa la alternativa; si las dos fallan no dice «Copiado» y muestra el mensaje; copiar no cambia el texto del editor ni lo marca «Sin guardar». No hay HTTPS en el entorno aislado: el caso HTTPS es el de contexto seguro (`127.0.0.1` lo es para el navegador).
- **Pendiente (T-49):** «Copiar enlace» de la página completa de Cómo escribir y «Copiar el enlace» de las construcciones tienen el mismo patrón; no se tocaron.
- **Guía:** «luego da clic en la miniatura» pasa a «luego da clic en **Insertar**, en la tarjeta de la captura» (`resources/ayuda/escribir-contenido.md`). Nada más de la guía cambió.

#### Bloque E: notificaciones de construcciones (diagnóstico y propuesta, T-48)

**Lo que hay hoy:**
- **Campana:** `Livewire\Notificaciones`, avisos de base de datos de Laravel (`notifications`), los 8 más recientes y el contador de no leídos; se revisa cada 60 s solo con la pestaña visible (`wire:poll.60s.visible`). Una sola clase de aviso (`Notifications\Aviso`: clase, título, texto, url, icono) para asignaciones, notas de revisión y construcciones.
- **Avisos de construcción (`Avisador::construccion`):** solo cuando `ConstruirDocumento` termina bien; van a los creadores del proyecto y a los administradores, **nunca a quien la pidió**; enlazan a la lista de construcciones. `ConstruirPaquete` (paquete del cliente) no avisa; una construcción fallida (`failed()`) tampoco; lo que está en cola o construyendo no aparece en ninguna parte fuera del lanzador (que pregunta cada 2 s solo mientras está abierto).
- **Estados reales (`BuildStatus`):** `en_cola`, `construyendo`, `lista`, `fallida`. «Con avisos» no es un estado: es `lista` con `warnings` no vacío. Datos: `created_at` (pedida), `updated_at` (último cambio de estado; al pasar a «construyendo» marca, aproximadamente, el inicio), `duration_ms` (al terminar), `error`, `output_mode`, `project_id`, `user_id`. **No hay `started_at`**: el tiempo de ejecución sale de `updated_at`, que es aproximado.
- **Detección existente (`VigilanteDeLaCola`, solo con la cola `database`):** `hayWorkerTrabajando()` (hay un trabajo reservado hace menos de 2 400 s), `colaDetenida()` (sin worker trabajando y un trabajo disponible hace más de 120 s), `rescatarOlvidadas()` (en cola hace más de 10 min sin worker: **la marca «fallida»**). Lo usan la pantalla de construcciones al abrirse, el lanzador y el comando `contenido:revisar-cola` (agendado cada 5 min, solo si corre `schedule:run`). Distingue «espera con un worker ocupado» de «nadie recoge»; no distingue un worker parado de uno que acaba de arrancar hasta pasados 120 s, y no sabe si un «construyendo» sigue vivo.
- **Permisos:** `BuildPolicy` (ver y descargar: `construcciones.descargar` y poder ver el proyecto; el administrador pasa por `Gate::before`); `Builds\Table::visibles()` filtra por los proyectos del usuario.
- **Hallazgos para la 8.1:** `retry_after` de la cola `database` es 90 s por omisión (si `.env` no lo cambia) y el paquete tiene 1 800 s de tiempo límite: con más de un worker, un paquete largo podría tomarse dos veces (Laravel pide `retry_after` mayor que el tiempo límite). La tabla `builds` no tiene índice por `status`.

**Propuesta (fase 8.2, después de 8.1):**
- **Procesos activos (en vivo, sin guardar avisos):** consulta a `builds` con `status` en cola o construyendo, filtrada con la misma regla de `visibles()` y `BuildPolicy`. Estado mostrado:
  - En cola (`info`): menos de 2 min, o con un worker ocupado.
  - Espera prolongada (`warning`): en cola más de 2 min y `colaDetenida()`. Texto: «Nadie la ha tomado todavía. Puede que el worker no esté corriendo.» Nunca «el worker está detenido» solo por el tiempo.
  - Construyendo (`info`): con tiempo desde `updated_at`.
  - Ejecución prolongada (`warning`): construyendo más que un umbral por formato (p. ej. 5 min el documento, 15 min el PDF o el paquete), por debajo del tiempo límite del job.
  - Posiblemente interrumpido (`warning`): construyendo más que el tiempo límite del job (900 s / 1 800 s) más un margen, sin trabajo reservado vigente.
  - Sin porcentajes. Desaparecen solos al llegar a un estado final. La campana no llama a `rescatarOlvidadas()` ni cambia ningún estado.
- **Actividad reciente (avisos guardados):** al terminar bien, con avisos o al fallar, los dos jobs avisan una vez por construcción (`build_id` en los datos del aviso). Se incluye a quien la pidió (es quien se olvida). Si la misma construcción cambia de estado (T-20: «Falló» y luego «Lista»), se actualiza el aviso de esa construcción en vez de crear otro.
- **Cada elemento:** icono, estado con texto, proyecto, formato, tiempo transcurrido, descripción breve y enlace al detalle (lanzador del proyecto o lista de construcciones) si `BuildPolicy::view` lo permite.
- **Frecuencia:** cada 15 s mientras haya procesos activos visibles para esa persona; si no, los 60 s de siempre; solo con la pestaña visible. Una consulta indexada por usuario y vuelta (índice `(status, updated_at)` propuesto, migración a autorizar) y las dos consultas del vigilante solo si hay algo en cola.
- **Relación con pendientes:** T-21 (si dos construcciones comparten archivo, «Lista» podría enlazar a un archivo borrado: corregir antes), T-20 (el aviso debe poder pasar de «Falló» a «Lista»; mejor resolver T-20 antes), T-19 (el detalle debe distinguir «Archivo depurado»), T-24 (la campana compensa en parte que el resultado quede al final del lanzador).

**Mantener el worker funcionando (sin cambios en esta fase; no se arranca desde el portal):**
- **Desarrollo (Windows / XAMPP):** sigue `php artisan queue:work` a mano en una terminal. Alternativas sin instalar nada: un `.bat` con `php artisan queue:work --tries=1 --sleep=3` dentro de un bucle que lo reinicie si se cierra; una tarea del Programador de tareas de Windows al iniciar sesión que ejecute ese `.bat`; o `composer run dev`, que ya trae `queue:listen` junto al servidor y Vite (recarga el código en cada trabajo; más lento, cómodo para desarrollar). Con instalación: NSSM para registrarlo como servicio de Windows (herramienta externa, necesita autorización).
- **Producción (Linux con Apache, el servidor nuevo):** Supervisor (la opción que documenta Laravel) o una unidad de systemd con `Restart=always`, con `php artisan queue:work --tries=1 --max-time=3600 --memory=256`; `php artisan queue:restart` en cada despliegue; `retry_after` mayor que 1 800 s; el cron de `schedule:run` cada minuto para `contenido:revisar-cola` y la limpieza diaria. Horizon necesita Redis y no aplica con la cola `database`.

#### Bloque F: validación

- **Pruebas nuevas:** `GuardadoCompletoTest` (4): botón y atajos pasan por `guardar()` y no por `wire:click` / `$wire.guardar()` directos; el texto del área viaja con la llamada; doble clic sin repetir y liberado al terminar o fallar; el servidor guarda lo recibido con la llamada; dos guardados del mismo texto no duplican versiones.
- **Suite:** **483 / 10 / 1 516.** `SeguridadDeSubidasTest`, `ImportarWordPortalTest`, `HistorialYComentariosTest`, `MenuLateralTest`, `TooltipYSalidaDelEditorTest`, `ProteccionDeCambiosTest` y `GuardadoCompletoTest`: 51 / 207.
- **Navegador (sin fallos ni errores de JavaScript):** `t46_6683` 28, `guia6683` portapapeles 18 y visual 35, `t29_6682` 45 + 13 + 16, `int6682` 23 + 29, `flujo6682` 34, `func655b` 48, `editor661` 35, `arbol662` 53, `herr663` 6, `vista664` 18, `cap665` 27, `nota666` 29 y barra 8, `hist667` 29, `nav667` 54, `t36`, `ui6681` 21 + 8 + 31 + 20, `sec6661` y `word6661` sin fallos.
  - Ajustes de scripts (R-47): `editor661`, `herr663`, `vista664` y `t29_6682` localizaban el botón Guardar por `wire:click="guardar"`; ahora por `wire:target="guardar"` (el mismo botón, que sigue mostrando el estado de carga). `t29_6682 especiales` exige que guardar al instante se guarde completo.
- **Entregables de los 7 estilos:** HTML idéntico a la referencia salvo la fecha (0 diferencias); PDF con el mismo texto y 9 páginas; en las 63 páginas solo cambia el dígito de la fecha. El HTML entregado no contiene `.guia-escritura`.
- **Capturas** (`_capturas/6.6.8.3`): cajón (Capturas y pasos, Qué puedes escribir, Sintaxis rápida) y página completa, antes y después, en claro y oscuro; «Copiado», copia fallida y pegado en HTTP. Las «antes» se tomaron con el mismo código quitando `.guia-escritura` en el navegador, que deja exactamente el aspecto anterior.
- **Limpieza:** base de pruebas restaurada; proyectos, construcciones, importaciones y subidas de los scripts borradas de la copia aislada.

**Archivos:** `resources/views/livewire/content/page-editor.blade.php` (`guardar()` y gancho `commit`), `resources/views/livewire/ayuda/panel.blade.php` (copiar, estados y `.guia-escritura`), `resources/views/admin/ayuda/escribir.blade.php` (`.guia-escritura`), `resources/css/app.css` (ámbito de la guía), `resources/js/portapapeles.js` (nuevo), `resources/js/app.js` (importación), `resources/ayuda/escribir-contenido.md` (texto de Insertar), `tests/Feature/GuardadoCompletoTest.php` (nuevo) y los cinco documentos. `PageEditor.php` no cambió.

**Pendientes:** T-48 (fase 8.2, tras 8.1), T-49 (7.0), T-30 (8.0) y los de la 7.0 ya registrados.

**Pasos que tiene que dar Alberto:** `npm run build` (hay JavaScript y CSS nuevos), `php artisan view:clear` y `php artisan test`.


### 06/12/2026: fase 6.7.1, rediseño del módulo de Usuarios

**Autorizado:** Alberto validó la 6.6.8.3, cerró la fase 6.6 con sus pendientes y autorizó **solo** la 6.7.1: Usuarios con Editorial Sand (listado y formulario), T-45 y T-43 dentro de Usuarios, sin cambiar comportamiento, permisos, autenticación, correos ni Roles y permisos.

**Verificación inicial:** rama `crea-contenido`, commit `a2c5d1a`; copia aislada idéntica al equipo (mismo md5 conjunto); los archivos de Usuarios sin cambios desde la 6.6.8.2; suite 483 / 10 / 1 516.

#### Inventario real (antes)

- **Archivos:** `admin/users/index.blade.php` (página), `admin/users/partials/nombre`, `rol`, `acciones` (celdas de la tabla), `App\Livewire\Users\Table` (rappasoft con `EstiloDeTabla`), `livewire/users/form.blade.php` y `App\Livewire\Users\Form` (alta y edición en `x-studio.modal`). Pruebas: `UsersTest` (8).
- **Lo que existe y se conserva:** buscador (nombre o correo), orden por nombre y correo, paginación de 10 / 25 / 50, columnas Usuario, Correo, Rol, Proyectos y Acciones; editar y eliminar con confirmación (`dialog()->confirm`, R-39); no eliminarse a uno mismo («Eres tú» y sin botón); alta con invitación por correo o contraseña; rol entre los existentes; proyectos asignados con buscador y contador; aviso de acceso total para el administrador. **No hay** filtros, estados, columnas de actividad ni acciones masivas, y no se añadieron.
- **Lo que estaba mal (`usu671.py funcional` con el código anterior, 29 / 33):** un rol personalizado salía como «Creador» en la tabla y como una segunda tarjeta «Creador de contenido» en el formulario (T-50); la foto subida no se veía (la tabla no seleccionaba `profile_photo_path`); no había iniciales; los tooltips eran `title` nativos (T-45). 100 colores sueltos (4 + 4 + 2 + 90).
- **Referencias:** Stitch solo tiene el formulario (`fase_5.1_nuevo_usuario_modo_claro` y `_oscuro`). El listado no tiene HTML: se armó con el patrón de los listados (Clientes, Proyectos) y el PNG `usuarios-listado.png` como lista de funciones.

#### Cambios visuales

- **Página:** encabezado de módulo (título `headline-lg`, la nota de siempre, «Roles y permisos» secundario y «Nuevo usuario» primario) y la tabla en `ui-tarjeta`, como Clientes y Proyectos. Sin tope de ancho.
- **Usuario:** `ui-identidad ui-identidad-persona` (nuevo modificador, R-63): círculo con la foto tal cual si existe y, si no, las iniciales con tokens; nombre que corta en cualquier punto dentro de 22 rem; «Eres tú» como insignia de marca.
- **Correo:** corta en cualquier punto (máx. 20 rem). Con el correo largo de prueba la tabla se ensanchaba y las acciones quedaban fuera de la vista.
- **Rol (R-64):** Administrador con insignia de marca; Creador y roles personalizados con insignia neutra, icono y nombre; «Sin rol» con borde discontinuo. Sin colores de estado.
- **Proyectos:** insignia numérica neutra con «proyectos» en `sr-only`; «Todos» para el administrador.
- **Acciones:** `ui-accion` y `ui-accion-peligro` con `data-tip` (T-45) y su nombre `sr-only`.
- **Formulario:** tokens en todo (0 colores sueltos); invitación como tarjeta de opción con `ui-check`; contraseña con botón «Mostrar / Ocultar» (`x-bind:data-tip`, `aria-pressed`, `aria-controls`, texto `sr-only` que cambia); errores con `aria-invalid` y `aria-describedby`; tarjetas de rol con el patrón de opciones (elegida: `primary-soft`, icono en `primary` y palomita); aviso del administrador `ui-aviso-info`; buscador de proyectos `ui-control-buscador`, contador `ui-insignia` con `role=status`, lista con `barra-discreta`, filas elegidas en `primary-soft` y vacío `ui-vacio`; pie con el error general, «Cancelar» y el botón principal con `cargando`.
- **PHP solo de presentación (documentado):** `Users\Table`: `profile_photo_path` en `setAdditionalSelects` (para pintar la foto) y el formato de las celdas Correo y Proyectos. `Users\Form::render()`: nombre y descripción mostrados de cada rol (T-50). Ninguna regla, validación, método ni consulta de datos cambió.

#### Diferencias con Stitch (formulario)

- Stitch muestra 2 tarjetas de rol; el portal muestra las que existen (con un rol personalizado, 3).
- Se añadió una línea bajo «Qué puede hacer»: «El rol decide qué partes del portal ve y qué puede cambiar.» (texto, no un indicador). Si Alberto prefiere el formulario idéntico a Stitch, se quita.
- La contraseña (cuando no se envía invitación) y el botón para verla no están en Stitch: existen en el portal y se conservan.
- La lista de proyectos dice el cliente debajo, como Stitch; el contador dice «N de M elegidos».
- Stitch no tiene listado ni versión móvil: se resolvieron con los patrones compartidos.

#### Hallazgos

- **T-50:** resuelto (presentación).
- **T-51 (riesgo alto, sin corregir):** el único administrador puede quitarse el rol desde su propia edición y el portal queda sin administradores (reproducido en el entorno aislado con una prueba temporal, ya retirada). Propuesta en `PLAN_IMPLEMENTACION.md`. **Necesita autorización.**
- **T-52:** el menú lateral, la barra superior, `navigation-menu` y Perfil usan `profile_photo_url`, que sin foto apunta a `ui-avatars.com`. Usuarios ya no.
- **T-43:** en Usuarios solo queda el sufijo del `<title>` y la primera miga global, que se coordinan en el paso 7.
- El listado «antes» ya era en parte Editorial Sand por la migración de rappasoft de la 6.3.4 (tabla, buscador, paginación).

#### Validación

- **Pruebas nuevas:** `UsuariosEditorialSandTest` (4): sin colores sueltos ni `title` en las vistas y la tabla; tooltips y nombres accesibles; foto solo si existe, sin `ui-avatars.com`, e iniciales; roles personalizados con su nombre en la tabla y en el formulario.
- **Suite:** **487 / 10 / 1 541.** `UsersTest`, `RolesYPermisosTest` y `UsuariosEditorialSandTest`: 36 / 95.
- **Navegador, Usuarios (`usu671.py`, base desechable, correo `log`):** funcional 32 / 32 (validaciones, correo duplicado, contraseña, buscador y contador de proyectos, crear con contraseña y con invitación, cancelar, editar, administrador, roles personalizados, buscar por nombre y correo, ordenar, eliminar con confirmación y cancelar, la propia cuenta, foto e iniciales); paginación con 13 usuarios a 1440 y 390 px (10 + 3 y 25 por página); seguridad 8 / 8 (un creador recibe 403 en `/admin/usuarios` y las llamadas directas a `Users\Form` y `Users\Table` —crear, editar, guardar, eliminar— responden 403; un administrador tampoco puede eliminarse por llamada directa; nadie se borró); tooltips 8 / 8; responsivo 40 / 40 (390, 768, 1024, 1366, 1440, 1920, 2560 y 3840 px, claro y oscuro, menú abierto y plegado, y el modal) sin desborde horizontal ni errores de JavaScript.
- **Regresión (`regresion671.sh`, 0 fallos):** `func655b` 48, `editor661` 35, `arbol662` 53, `herr663` 6, `vista664` 18, `cap665` 27, `nota666` 29 y barra 8, `hist667` 29, `nav667` 54, `t36` ✔, `ui6681` 21 + 8 + 31 + 20, `t29_6682` 45 + 13 + 16, `int6682` 23 + 29, `flujo6682` 34, `t46_6683` 28, `guia6683` 18 + 35, `sec6661` 20, importación desde Word (6 archivos, nombres y secciones correctos, sin temporales en los datos).
- **Entregables de los 7 estilos** (contra la referencia de la 6.6.8.3): HTML idéntico salvo la fecha; PDF de 9 páginas con el mismo texto y la misma imagen; en las 63 páginas solo cambia el dígito de la fecha. Nota: la primera construcción salió de 8 páginas porque `cap665` había borrado del almacenamiento de pruebas la captura «horizontal.png» (prueba de eliminar); con la biblioteca de pruebas repuesta, idéntico.
- **Capturas:** `_capturas/6.7.1-antes`, `6.7.1-despues` (listado a 390, 1440, 3840 y plegado; nuevo, errores, editar, editar como administrador, eliminar, sin resultados; claro y oscuro) y `6.7.1-comparativas` (app antes / Stitch o PNG de referencia / después).
- **Limpieza:** base de pruebas restaurada; foto, construcciones, importaciones y subidas de los scripts borradas de la copia aislada.

**Archivos:** `resources/views/admin/users/index.blade.php`, `partials/nombre.blade.php`, `partials/rol.blade.php`, `partials/acciones.blade.php`, `resources/views/livewire/users/form.blade.php`, `app/Livewire/Users/Table.php` y `Form.php` (presentación), `resources/css/app.css` (`.ui-identidad-persona`), `tests/Feature/UsuariosEditorialSandTest.php` (nueva) y los cinco documentos.

**Pendientes:** T-51 (autorización), T-52 (6.7 paso 6 o 7.0), T-43 (paso 7), T-45 en Roles y permisos (6.7.2) y los ya registrados.

**Pasos que tiene que dar Alberto:** `npm run build` (hay CSS nuevo), `php artisan view:clear` y `php artisan test`.

### 06/12/2026: fase 6.7.1.1, Super Admin, integridad administrativa e inicialización

**Autorizado:** Alberto validó la 6.7.1 y autorizó resolver T-51 con una cuenta Super Admin protegida creada desde consola, más el complemento de contraseña provisional con cambio obligatorio en el primer acceso. Una migración autorizada si hace falta, sin ejecutarla en su equipo.

**Verificación inicial:** rama `crea-contenido`, commit `a2c5d1a`, R-01 a R-64 vigentes, suite 487 / 10 / 1 541.

#### Auditoría (antes de cambiar código)

- **Primer usuario:** no había comando; `DatabaseSeeder` llamaba a `UsersSeeder`, que crea `admin@local.test`, `creador@local.test` y `creador2@local.test` con contraseña `password` **en cualquier entorno** y vuelve a asignarles el rol en cada ejecución. `ClientsSeeder` y `ProjectsSeeder` usan `updateOrCreate` (pisan datos de ejemplo). No hay script de instalación ni de despliegue en el repositorio (el README documenta `migrate --seed`).
- **Autorización:** Spatie (roles y permisos), `Gate::before` concede todo al rol `admin` salvo borrarse a sí mismo; `UserPolicy` (permisos `usuarios.*`); rutas de administración tras `role:admin`; la habilidad `administrar-sistema`; 12 `hasRole('admin')` repartidos (menú, notas, proyectos, tabla de usuarios). `AuthenticateSession` de Jetstream en las rutas del panel.
- **Lo que modifica usuarios, roles o permisos:** `Users\Form::guardar()` (datos, contraseña, `syncRoles`, proyectos), `Users\Table::eliminar()`, `Roles\Permissions` (`guardar`, `crear`, `eliminar`, `restablecer`), Perfil (Jetstream: datos, contraseña y dos pasos de la propia cuenta), «olvidé mi contraseña» e invitación (Fortify, `ResetUserPassword`), `CreateNewUser` (registro desactivado) y los seeders.
- **Equivalente a Super Admin:** ninguno. Se reutiliza Spatie: no hace falta otra arquitectura de autorización.

#### Arquitectura elegida y por qué

- **Super Admin = roles `admin` + `super-admin`.** Con `admin` hereda todo el acceso por los caminos que ya existen (`Gate::before`, `role:admin`, `administrar-sistema` y los 12 `hasRole('admin')`), sin tocar rutas ni middleware. Con `super-admin` queda marcada como protegida. Un rol aparte sin `admin` habría obligado a cambiar todas esas comprobaciones.
- **Unicidad en la base:** `users.cuenta_protegida`, booleano nulo con índice único (verdadero solo en esa cuenta; muchos nulos permitidos en MySQL y SQLite). Dos cuentas protegidas son imposibles aunque dos procesos lo intenten a la vez. La protección no depende de un correo, nombre o id.
- **Protecciones en el servidor:** `Gate::before` devuelve `null` (decide la política) al editar o eliminar una cuenta protegida; `UserPolicy::update` solo deja a la propia cuenta y `delete` a nadie; `Users\Form` atiende a la cuenta protegida por un camino propio que solo cambia nombre y correo (no confía en la propiedad `protegida` del navegador); el rol `super-admin` se rechaza en la validación del formulario (`Rule::notIn`) y no se ofrece; en Roles y permisos queda fuera de la consulta (`ROLES_OCULTOS`) y el nombre está reservado aunque no exista todavía (`ROLES_SEMBRADOS`).
- **T-51 sin Super Admin:** `CuentaProtegida::serializar()` + `quedariaSinAdministradores()` dentro de una transacción en `guardar()` y `eliminar()`.
- **Contraseña provisional:** columnas `debe_cambiar_password` y `password_provisional_vence`; middleware `CambioDeContrasenaObligatorio` en el grupo `web` (rutas, Perfil y `/livewire/update`); pantalla propia sin Livewire. Fortify y Jetstream no cambian; solo `ResetUserPassword` y `UpdateUserPassword` retiran el indicador al guardar.
- **Migración:** `2026_12_06_120000_cuenta_protegida_y_contrasena_provisional` (3 columnas; `down()` las quita). Probada en SQLite y MariaDB 10.11 (subir, bajar y volver a subir). No toca ninguna cuenta.

#### Diferencias entre Super Admin y Administrador

| | Administrador | Super Admin |
|---|---|---|
| Acceso | Toda la administración | Igual (también tiene el rol `admin`) |
| Cuántas | Las que se quiera | Una por instalación (índice único) |
| Se crea | Desde Usuarios | Solo `php artisan user:super-admin` |
| Rol | Lo cambia otro administrador (salvo el último, T-51) | Nadie lo cambia desde el portal |
| Eliminar | Otro administrador (nadie a sí mismo; nunca el último) | Nadie desde el portal |
| Datos y contraseña | Otro administrador desde Usuarios; la propia en Perfil | Solo ella: nombre y correo en Usuarios, contraseña en Perfil; por consola `user:password` |
| Roles y permisos | Rol de solo lectura | Rol invisible y no modificable |

#### Pantalla «Establece tu contraseña»

Editorial Sand (DESIGN_SYSTEM §8.5.1): «Doc’s Studio» sin logotipo, escudo, título, explicación, vencimiento, contraseña actual, nueva y confirmación con mostrar u ocultar, errores accesibles, «Actualizar contraseña» y «Cerrar sesión». Al terminar: «Tu contraseña quedó actualizada. Inicia sesión con la nueva.» en el inicio de sesión. Integración con el rediseño de autenticación en la 6.7.5.

#### Validación

- **Pruebas nuevas (41):** `SuperAdminTest` (17), `IntegridadAdministrativaTest` (8), `ContrasenaProvisionalTest` (16). `RolesYPermisosTest::test_no_se_crean_dos_roles_con_el_mismo_nombre` contaba 2 roles fijos; ahora compara antes y después (el seeder crea también `super-admin`; la intención no cambia).
- **Suite:** **528 / 10 / 1 804.**
- **De punta a punta (`sa6711.py`, entorno aislado, solo datos desechables):** instalación con base vacía en `production` 43 / 43 (migrar, sembrar sin cuentas, crear por consola, contraseña mostrada una vez y ausente de la base, los logs y los archivos, segunda ejecución rechazada, migrar y sembrar otra vez sin cambios, primer acceso, acceso directo a 5 rutas, Livewire 403, contraseña incorrecta, confirmación distinta, reutilización, sesión paralela cerrada, provisional rechazada por credenciales y no por límite, definitiva, insignia y candado, administrador convencional con provisional, Livewire directo sobre la cuenta protegida 403, `user:password` cierra la sesión abierta, invitación sin cambio obligatorio); actualización de una instalación con 7 usuarios y 18 proyectos 10 / 10 (solo la migración nueva, sin pérdida de datos ni contraseñas, ninguna cuenta marcada, promover con y sin confirmación, promovido entra con su contraseña de siempre); simultaneidad 5 / 5 en SQLite y 4 / 4 en MariaDB (`conc6711_mysql.py`: sin `serializar()` la carrera dejaba **0 administradores**, con él una se aplica y la otra se rechaza; dos `user:super-admin` a la vez crean una sola cuenta); visual 46 / 46 (tooltip del candado con ratón y teclado, formulario protegido, pantalla de cambio en claro y oscuro, errores, foco, mostrar contraseña, 8 anchos × 2 temas sin desborde, contraste ≥ 4,5:1).
- **Regresión (`regresion6711.sh`, 0 fallos):** los scripts del editor, `sec6661` 20, Word (6 archivos), Usuarios `usu671` 32 + 8 + 8 + 40. Las bases de prueba de `/tmp` se migraron antes (como cualquier instalación). Las sesiones guardadas de `usu671` habían vencido (120 min) y se renovaron; no era una regresión.
- **Entregables de los 7 estilos:** HTML idéntico salvo la fecha; PDF de 9 páginas con el mismo texto y la misma imagen; en las 63 páginas solo cambia el dígito de la fecha.
- **Capturas:** `_capturas/6.7.1.1` (listado con Super Admin y tooltip, formulario protegido, «Establece tu contraseña» con y sin errores, móvil; claro y oscuro).
- **Limpieza:** base de pruebas restaurada; archivos generados borrados; MariaDB del entorno aislado detenida.

#### Riesgos y limitaciones

- **SQLite sin `serializar()`** no reproduce la carrera (la segunda escritura falla con «database is locked»); la carrera real se demostró en MariaDB. Con `serializar()`, en SQLite la segunda espera y se rechaza con su mensaje.
- **Sesiones:** se cierran en la base solo con `SESSION_DRIVER=database` (el valor por omisión del proyecto); con otro driver, las rutas del panel las cierran por `AuthenticateSession` al cambiar el hash.
- **Firefox y Safari:** no probados.
- **Vencimiento:** 72 h solo para las provisionales de consola; las que pone un administrador no vencen (puede cambiarlas cuando quiera).
- **Dos pasos perdidos sin códigos:** no hay comando a propósito; procedimiento manual documentado en el PLAN.
- **T-53:** textos del formulario de Usuarios que ya no describen el acceso real (sin corregir).

**Archivos nuevos:** `database/migrations/2026_12_06_120000_cuenta_protegida_y_contrasena_provisional.php`, `app/Support/CuentaProtegida.php`, `app/Console/Commands/CrearSuperAdmin.php`, `app/Console/Commands/RestablecerPassword.php`, `app/Http/Middleware/CambioDeContrasenaObligatorio.php`, `app/Http/Controllers/Auth/EstablecerContrasenaController.php`, `resources/views/auth/establecer-contrasena.blade.php`, `tests/Feature/SuperAdminTest.php`, `IntegridadAdministrativaTest.php`, `ContrasenaProvisionalTest.php`, `_capturas/6.7.1.1`.

**Archivos modificados:** `app/Models/User.php`, `app/Policies/UserPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Support/PermisosDelSistema.php`, `app/Livewire/Users/Form.php`, `app/Livewire/Users/Table.php`, `app/Livewire/Roles/Permissions.php`, `app/Actions/Fortify/ResetUserPassword.php`, `UpdateUserPassword.php`, `bootstrap/app.php`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`, `UsersSeeder.php`, `RolesSeeder.php`, `resources/views/admin/users/partials/rol.blade.php`, `resources/views/livewire/users/form.blade.php`, `tests/Feature/RolesYPermisosTest.php`, `README.md` y los cinco documentos.

**Pendientes:** T-52 (6.7.6), T-53 (autorización), la 6.7.2 y los ya registrados.

### 07/12/2026: fase 6.7.2, Roles y permisos, integridad administrativa y documentación de despliegue

**Autorizado:** Alberto validó y aprobó la 6.7.1.1 el 07/12/2026 y autorizó la 6.7.2 (rediseño de Roles y permisos, representación del Super Admin, T-53 solo textos, T-45 en Roles y el documento permanente de instalación y despliegue), más la instrucción permanente R-70.

**Verificación inicial:** rama `crea-contenido`, commit `a2c5d1a`, 101 entradas sin confirmar en su equipo, 612 archivos idénticos entre su equipo y la copia aislada (md5 combinado `37dcf243f8ca5f16623951b8547f50f8`), R-01 a R-69 vigentes, suite 528 / 10 / 1 804.

#### Inventario real del módulo

- 16 permisos: Clientes, Proyectos y Contenido × Ver, Crear, Editar, Eliminar, más 4 especiales (vista previa, construir, descargar, importar). Sin cambios.
- Roles del sistema `admin` (solo lectura en la pantalla, `Gate::before`), `creador` y `super-admin` (oculto: `ROLES_OCULTOS`, no se carga, guarda, crea ni elimina). Personalizados: crear (consulta, en blanco o copia), editar, eliminar si nadie lo tiene.
- La vista tenía 173 colores sueltos y 1 `title`. Las referencias de Stitch decían «en sus proyectos asignados»: no se copió (T-53).

#### Cambios

- `livewire/roles/permissions.blade.php` reescrita con Editorial Sand (DESIGN_SYSTEM §8.5.2): 0 colores sueltos, 0 `title`.
- `Roles\Permissions`: diálogo de eliminar con R-39 (`icon` error, `accept.color` negative) y el texto corregido (el anterior decía que quien tuviera el rol se quedaba sin permisos, pero un rol con personas no se elimina); `render()` pasa `cuentaProtegida` solo para mostrarla. Nada más.
- Super Admin: tarjeta informativa de solo lectura (R-71).
- T-53: textos de `Users\Form`, `livewire/users/form`, Roles y README. T-45: Administración sin `title`.
- `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md` (nuevo) y README remitiendo a él. R-70, R-71 y R-31b en REGLAS.

#### Pruebas

- `RolesEditorialSandTest` (nueva, 9): sin colores sueltos ni `title`, los 16 permisos, contadores con texto e icono, Super Admin como tarjeta y fuera de la matriz (con y sin cuenta), solo lectura del administrador, «Del sistema» / «Personalizado», R-39 y T-53.
- Suite: **537 aprobadas, 10 omitidas, 1 839 aserciones** (antes 528 / 10 / 1 804).
- `roles672.py` en el navegador sobre `/tmp/bd-672.sqlite`: funcional 31/31 (asignar y quitar con persistencia, fila completa, valores sugeridos sin guardar, crear en blanco y copiando, nombre reservado «Super Admin» rechazado, cancelar y confirmar eliminar, rol con personas no se elimina, textos de T-53 en Usuarios), seguridad 2/2 (creador 403 en `/admin/roles`; pruebas de servidor de roles, Super Admin e integridad), tooltips 24/24 (ratón, Tab, foco visible, Esc, nombres accesibles, solo lectura, sin `title`, contraste ≥ 4,5:1 en claro y oscuro), responsivo 28/28 (390 a 3840 px, claro y oscuro, menú abierto y plegado, sin desborde). 0 errores de JavaScript.
- Regresión completa (`regresion672.sh`): todos los módulos sin fallos; `usu671` dio falsos negativos por sesiones guardadas vencidas (más de 120 min): se renovaron y dio funcional 32/32, seguridad 8/8, tooltips 8/8, responsivo 40/40. `sa6711.py visual` 46/46.
- Siete estilos en HTML y PDF contra `/tmp/ent6683` (base `bd-cap-665-ses`): HTML idéntico salvo la fecha; PDF con las mismas 9 páginas y el mismo texto; las 63 páginas rasterizadas solo difieren en los dígitos de la fecha. Un primer intento con `bd-base-655` dio 8 páginas porque esa base no tiene la captura de la página de «pendiente»: diferencia de datos, no del renderizador.

#### Capturas

`_capturas/6.7.2-antes` (19), `_capturas/6.7.2-despues` (19) y `_capturas/6.7.2-comparativas` (9).

#### Revisión de R-70

Afectados: comandos Artisan, Super Admin, recuperación de acceso, almacenamiento, workers y tareas, despliegue. Se creó el documento con estados por procedimiento. Hallazgos documentados sin corregir: `retry_after` (90 s) menor que el `timeout` de los jobs (hasta 1 800 s), el cron de `schedule:run` no figuraba en el README, y la contraseña SMTP depende de `APP_KEY`.

#### Pendiente

Validación de Alberto. En su equipo hace falta `npm run build` (`public/build` no se versiona).

### 07/12/2026: fase 6.7.3, Configuración, identidad institucional y correo SMTP

**Autorizado:** Alberto validó la 6.7.2 en su XAMPP el 07/12/2026 (todas las comprobaciones correctas) y autorizó la 6.7.3, con la confirmación al quitar logotipos guardados como único cambio funcional.

**Verificación inicial:** rama `crea-contenido`, commit `a2c5d1a`, 107 entradas sin confirmar, 463 archivos idénticos entre su equipo y la copia aislada (md5 combinado `33b5880e30e3b378b62f8495987c3031`), R-01 a R-71 y R-31b vigentes, suite 537 / 10 / 1 839.

#### Inventario real (confirmado contra el código)

- Vista `livewire/settings/form.blade.php`: 343 líneas, 158 colores sueltos, dos pestañas Alpine (Empresa y Correo SMTP, `#correo`), 0 `title`. Un `fieldset` con dos atributos `class` (la opacidad de «apagado» nunca se aplicaba).
- `App\Livewire\Settings\Form`: `guardar` (empresas y logotipos), `quitarLogo` (borra el archivo y guarda el ajuste **en el momento**), `guardarCorreo` (contraseña vacía = se conserva), `probarCorreo` (sin cola; usa lo **guardado** vía `ConfiguradorDeCorreo::aplicar()`). Autorización `administrar-sistema` en todas.
- `AjustesDelSistema`: tabla `settings` + caché permanente; dos emisores; `correo_clave` cifrada con `Crypt` (APP_KEY); si no se puede descifrar, se trata como ausente.
- `ConfiguradorDeCorreo`: si está encendido y completo, sustituye `MAIL_*` del `.env` en cada proceso (enganche a `mail.manager`); si no, se sigue con el `.env`. Los correos no van a la cola.
- `AlmacenDeLogos`: PNG, JPG/JPEG, WebP, 2 MB, `ContenidoReal`, sin SVG; reduce a 96 px de alto con GD y guarda PNG en `storage/app/public/logos`. Los documentos lo llevan incrustado en base64; la vista previa y la pantalla de acceso lo cargan por URL. El menú lateral ya no lo muestra desde la 6.6.7 (la ayuda anterior decía lo contrario).
- Textos inexactos encontrados: «Queda apagado: no saldrá ningún correo» (sale con el `.env` si lo tiene) y «en la barra del portal».

#### Cambios

- Vista reescrita con Editorial Sand (DESIGN_SYSTEM §8.5.3): 0 colores sueltos, 0 `title`, `ui-pestanas` con teclado.
- Logotipos: estados, «Descartar selección» (`$set`, sin confirmación) y **confirmación al quitar un logotipo guardado** (`confirmarQuitarLogo`, R-39). Vista previa sobre fondo claro u oscuro (T-14 local).
- Correo: secciones, «Contraseña configurada», estado de lo guardado, aviso de contraseña ilegible, prueba de envío en tarjeta propia con el resultado en la pantalla (`resultadoPrueba`, clasificado; detalle técnico plegado).
- `Settings\Form`: solo presentación (lo anterior y los textos de la notificación de guardado). Reglas, cifrado, almacenamiento y autorización sin cambios.
- `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md`: 1.6, 1.7, 5.8 a 5.10, lista de control de producción, pendientes y diagnóstico. Sin comandos nuevos. README: tabla de discos, logotipos, `--creadores` (decía que sin él solo lo ve un administrador) y la fila de Configuración.
- R-72 en REGLAS. Hallazgos T-54 (STARTTLS oportunista), T-55 (el detalle técnico muestra el usuario SMTP) y T-56 (propuestas de Stitch sin función).

#### Pruebas

- `ConfiguracionEditorialSandTest` (nueva, 15). Suite: **552 aprobadas, 10 omitidas, 1 892 aserciones**.
- `config673.py` (servidor SMTP de captura local `smtp_falso.py`, 127.0.0.1:2526, credencial desechable; ningún correo salió de la máquina): funcional 57/57, seguridad 3/3, teclado 12/12, responsivo 28/28. 0 errores de JavaScript.
- Regresión completa (`regresion673.sh`) sin fallos, más `roles672 funcional` 31/31 y `sa6711 visual` 46/46.
- Siete estilos contra `/tmp/ent6683` con la base `bd-cap-665-ses`: HTML idéntico salvo la fecha, 9 páginas, mismo texto, mismas imágenes, sin rastro de Editorial Sand; las 63 páginas rasterizadas solo difieren en los dígitos de la fecha.

#### Capturas

`_capturas/6.7.3-antes` (26), `6.7.3-despues` (28) y `6.7.3-comparativas` (12). Ninguna muestra contraseñas.

#### Revisión de R-70

Afectados: variables de entorno (correo), almacenamiento público, respaldos, `APP_KEY`, correo, producción y diagnóstico. Documento actualizado.

#### Validación

✔ **Validada por Alberto en su XAMPP** (registrado el 08/12/2026 al abrir la 6.7.3.1).

### 08/12/2026: fase 6.7.3.1, seguridad SMTP, protección de credenciales y validación de identidad documental

**Autorizado:** Alberto validó la 6.7.3 en su XAMPP (registrada como validada) y autorizó la 6.7.3.1: resolver T-54 y T-55 con las adaptaciones mínimas de la interfaz, y probar la identidad documental sin tocar estilos ni generadores.

**Verificación inicial:** rama `crea-contenido`, HEAD `a2c5d1a`, 113 entradas sin confirmar, 465 archivos idénticos entre su equipo y la copia aislada (md5 combinado `28dee9457b06190e6f2ddb80daf1c736`), R-01 a R-72 y R-31b vigentes, suite 552 / 10 / 1 892. Versiones: Laravel 12.64.0, Symfony Mailer 7.4.14, PHP 8.3.6, OpenSSL 3.0.13.

#### Reproducción (código de 6.7.3)

Servidor SMTP controlado propio (`herr/smtp_tls.py`, 127.0.0.1:2601-2612) con CA de pruebas confiable solo en el entorno aislado (`openssl.cafile` en `/tmp/phpini`), credenciales ficticias y transcript con cada línea marcada antes/después de TLS (AUTH enmascarado).
- **T-54:** con «STARTTLS» contra un servidor sin STARTTLS (2601), el portal mandó `AUTH LOGIN`, usuario, contraseña y el mensaje **en claro** y dijo «aceptado». Lo mismo la invitación y el restablecimiento.
- **T-55:** el detalle técnico y el registro llevaban el usuario; con un servidor que repite lo recibido (2610), también la credencial AUTH PLAIN en base64 (usuario y contraseña decodificables). El aviso de invitación fallida mostraba el mensaje crudo.

#### Cambios

- `App\Services\Correo\SeguridadDelTransporte` (nuevo): a todo mailer `smtp` le pone `require_tls` (nativo de Symfony) en el portal y con usuario, resuelve y anula `MAIL_URL`, quita `verify_peer`. Sin cifrado con usuario solo fuera de producción con `MAIL_SMTP_PERMITIR_SIN_CIFRADO` (`config/mail.php`). Se llama desde el enganche de `mail.manager` (también si falla la base) y desde `ConfiguradorDeCorreo::aplicar()`, que además anula `url` y marca `mail.origen_smtp`.
- `App\Services\Correo\DiagnosticoDeCorreo` (nuevo): 12 categorías, etapa, código SMTP, modalidad y recomendación; registro estructurado.
- `Settings\Form::probarCorreo`: sin `report()` ni `getMessage()`; `resultadoPrueba` = tipo + diagnóstico; estado nuevo `seguridad`. `Users\Form::invitar()`: aviso con el diagnóstico. `bootstrap/app.php`: `report` para `TransportExceptionInterface` (estructurado, detiene el registro por omisión).
- Vista: «STARTTLS obligatorio», «TLS implícito», nota de modos y de sin cifrado, «Envío cancelado por seguridad», detalle técnico estructurado.
- Sin migraciones, sin cambios en `.env`, cifrado, estilos, renderizador, generadores, motor, notificaciones, roles, T-34 ni T-51. Sin dependencias nuevas ni cambios en `vendor`.

#### Pruebas

- `SeguridadSmtpTest` (15, siempre) y `SeguridadSmtpLocalTest` (12, solo con `SMTP_PRUEBAS_LOCAL=1` y el servidor controlado; se omiten en la suite normal). Suite: **567 aprobadas, 22 omitidas, 2 068 aserciones**; con el servidor: 12/12 de la matriz.
- Matriz por guion (`rep6731.sh` y casos del `.env`): ningún AUTH ni contenido antes de TLS en los modos cifrados; `.env` con usuario sin STARTTLS → corta; `MAIL_URL` con `verify_peer=0` → sigue verificando; relé sin usuario → igual que antes; excepción de desarrollo → solo fuera de producción; `array` → intacto.
- Navegador (`capturas6731.py`): 26/26 (claro, oscuro, móvil 390, 4K; contraste del detalle 8,7:1 y 8,8:1; teclado; 0 errores JS; registro sin credenciales).
- Regresión (`regresion6731.sh`) sin fallos, más `roles672 funcional` 31/31, `sa6711 visual` 46/46, `usu671` 32/8/8/40 (sesiones renovadas). `config673 funcional` 54/57: las 3 que fallan usaban el servidor de captura **en claro** con contraseña y ahora dan «Envío cancelado por seguridad» (cambio buscado; cubiertas por la matriz con TLS).
- Identidad documental: dos empresas ficticias (logotipo horizontal azul con transparencia, blanco y negro; vertical verde y naranja) subidas por Configuración; 7 estilos × A / B / sin logotipo × HTML y PDF = 42 entregables: 42/42 (logotipo propio, proporción < 0,05 %, sin recorte, sin imágenes rotas, sin recursos externos, sin estilos del portal, pie en las 9 páginas). Antes y después de los cambios: 21 HTML idénticos byte a byte y 189 páginas sin un píxel distinto. Documentos ya construidos intactos al cambiar de empresa y al quitar el logotipo.

#### Hallazgos

- **T-57** (EHLO→HELO de Symfony: contenido sin cifrar, sin credenciales), propuesta pendiente de decisión.
- Logotipo vertical pequeño en los siete estilos (T-58 desde la 6.7.3.1a; antes anotado en T-14).
- `ui-avatars.com` sigue pidiéndose desde el portal (T-52, reservado para la 6.7.6).

#### Capturas

`_capturas/6.7.3.1-seguridad` (14) y `_capturas/6.7.3.1-logos` (13, con los dos logotipos ficticios). Solo credenciales ficticias; ninguna contraseña visible.

#### Revisión de R-70

Afectados: requisitos (OpenSSL, CA), variables (`MAIL_URL`, `MAIL_SMTP_PERMITIR_SIN_CIFRADO`), correo (1.7, 5.10, 5.11), identidad documental (5.12), catálogo (`openssl s_client`), `deploy.sh`, lista de control, pendientes y diagnóstico. Documento actualizado. Regla nueva R-73.

#### Corrección tras la primera ejecución en XAMPP

En Windows, `test_un_puerto_cerrado_real_se_clasifica_como_servidor_no_disponible` dio `conexion`: Windows describe el puerto cerrado como «actively refused» / «denegó expresamente» y no como «Connection refused». `DiagnosticoDeCorreo` reconoce ahora esas formas (y las de tiempo agotado y DNS de Windows); la prueba de clasificación suma esos cinco mensajes. La prueba no se debilitó. Suite en el entorno aislado: 567 / 22 / 2 103.

#### Pendiente

Validación de Alberto. Decisión sobre T-57. Verificación en producción con el servidor SMTP real (certificado, recepción, invitación y restablecimiento).

### 08/12/2026: fase 6.7.3.1a, cierre de seguridad SMTP (T-57)

**Autorizado:** Alberto autorizó resolver T-57 con la extensión mínima del transporte nativo de Symfony Mailer (sin cliente SMTP propio ni sustituir Symfony Mailer).

**Verificación inicial:** rama `crea-contenido`, HEAD `a2c5d1a`, 121 entradas sin confirmar; código idéntico entre su equipo y la copia aislada (solo difieren tres documentos Word/PDF suyos en `docs/`, `bootstrap/cache/.gitignore` y la base de pruebas). Laravel 12.64.0, Symfony Mailer 7.4.14. Suite 567 / 22 / 2 103 (2 068 + las 35 aserciones de la corrección para Windows); matriz local 12/12.

#### Reproducción

Servidor controlado ampliado (puertos 2611 EHLO rechazado y HELO aceptado, 2613 los dos rechazados, 2614 alterna STARTTLS válido y EHLO rechazado para probar la reconexión). Con «STARTTLS obligatorio» contra 2611, la prueba de envío, la invitación y el restablecimiento salieron **aceptados** con `MAIL FROM`, `RCPT TO`, `DATA` y el contenido **en claro** (sin AUTH).

#### Causa

`require_tls` se comprueba dentro de `EsmtpTransport::doEhloCommand()` tras un EHLO aceptado; en el camino EHLO→HELO se vuelve antes. Además, `SocketStream::isTLS()` indica TLS implícito, no si STARTTLS cifró.

#### Solución

- Primer intento: extender `SocketStream` (previsto como parámetro del constructor). Descartado: Symfony lo declara `final`.
- `App\Services\Correo\Transporte\TransporteSmtpCifrado extends EsmtpTransport`: sobrescribe el método público `executeCommand()`; con cifrado obligatorio, sin TLS real solo admite EHLO, HELO, STARTTLS, RSET, NOOP y QUIT. TLS real = `stream_get_meta_data()['crypto']` del socket (leído de la propiedad protegida `$stream` de `AbstractStream`; si no se puede leer, cuenta como no cifrado: falla cerrado).
- `FabricaDeTransporteSmtp`: crea ese transporte con las mismas opciones que `EsmtpTransportFactory` y `MailManager::configureSmtpTransport` (salvo `verify_peer=false`, nunca); registrada con `Mail::extend('smtp')` en `AppServiceProvider`.
- `SeguridadDelTransporte`: en failover/roundrobin, si un SMTP exige TLS, lo exigen todos los SMTP del grupo.
- `DiagnosticoDeCorreo`: «No se pudo establecer la conexión cifrada» (estado «Envío cancelado por seguridad», con el texto pedido) y «El servidor rechazó el saludo SMTP». Sin cambios visuales.
- Sin cambios en `vendor`, dependencias, `.env`, migraciones, cifrado, roles, motor documental, estilos ni colas.

#### Pruebas

- `SeguridadSmtpTest`: 21 (6 nuevas). `SeguridadSmtpLocalTest` con el servidor: **21/21** (12 de antes + T-57, EHLO y HELO rechazados, `.env`, `MAIL_URL`, failover, roundrobin, transporte local autorizado, simulados, reconexión); cada caso comprueba con el intercambio capturado que hubo conexión y que no salió ningún dato sin TLS. Sin servidor, esas 21 se omiten.
- Suite: **573 aprobadas, 31 omitidas (las 21 locales y 10 previas), 2 131 aserciones**.
- `rep6731.sh` (14 casos): sin datos en claro, registro sin usuario, contraseña ni base64. Navegador `capturas6731.py` 29/29 (nueva captura T-57). `roles672` 31/31, `sa6711` 46/46, `usu671` funcional 32/32 y seguridad 8/8.
- 42 entregables: 42/42; frente a la 6.7.3.1, 21 HTML idénticos byte a byte y 189 páginas sin un píxel distinto.

#### Hallazgos

- T-58 (logotipo vertical pequeño en los entregables), separado de T-14 con causa y solución posible, sin implementar.

#### Revisión de R-70

INSTALACION 5.10 (garantía, mecanismo, dependencia de versión, pruebas tras actualizar, limitaciones), 5.11, 5.12, lista de control, `deploy.sh`, pendientes, diagnóstico e historial. Regla nueva R-74.

#### Pendiente

Validación de Alberto. Verificación en producción con el servidor real.

### 09/12/2026: fase 6.7.4, Welcome: identidad editorial de Doc’s Studio

**Aprobaciones registradas:** Alberto validó en XAMPP las fases 6.7.3.1 y 6.7.3.1a; T-54, T-55 y T-57 quedan resueltos. Siguen pendientes de producción la verificación con el servidor SMTP real y la comprobación de R-73 y R-74.

**Verificación inicial:** rama `crea-contenido`, HEAD `a2c5d1a`, 122 entradas sin confirmar; código idéntico entre su equipo y la copia aislada; suite base 573 aprobadas / 31 omitidas / 2 131 aserciones.

#### Cambios

- `resources/views/bienvenida.blade.php` rehecho (Editorial Sand, R-75): marca Doc’s Studio, H1 Playfair 500 «Documentación con propósito.» con escala propia (excepción a R-36), selector de tema con `portal-tema`, bloque del emisor con lámina fija, ilustración HTML/CSS, seis funciones reales, cuatro pasos, cuatro formatos, cuatro capas de apariencia y pie. 0 colores de la paleta de Tailwind, 0 arbitrarios.
- `routes/web.php`: la vista recibe solo `empresa` y `logo` (antes, todos los ajustes con los del correo); si el archivo del logotipo no existe, `logo` es `null`.
- `tests/Feature/BienvenidaTest.php`: de 3 a 13 pruebas (textos, marca y un solo H1, autenticado sin redirección, sin registro ni funciones retiradas, capas, tema antes de pintar con la misma clave, emisor, sin emisor, logotipo sin recortes, archivo inexistente, nombre largo, datos mínimos, sin recursos externos).
- Retirado de Welcome: franja «Nuevo», maqueta con un cliente real, «Temas por cliente», «Un archivo para todo el cliente», el nombre «Creador Studio» y `config('app.name')`.
- `npm run build` necesario (clases nuevas).

#### Pruebas

- Suite: **583 aprobadas, 31 omitidas, 2 186 aserciones**. Pint sin observaciones.
- Navegador (`welcome674.py`): **152/152** — 9 anchos (320 a 3840) × 2 temas: un H1 en Playfair 500 dentro del rango (34 / 44 / 52 / 60 px), sin desplazamiento horizontal, contenedor ≤ 1152 px, tema aplicado antes de crear el `<body>`; primera visita en claro también con el sistema en oscuro; selector (aria-pressed, `data-tip`, persistencia, una sola clave, continuidad con el App Shell en los dos sentidos); autenticado con «Ir al panel» sin redirección; orden de tabulación y foco visible en los dos temas; «Saltar al contenido»; Espacio activa el selector; `prefers-reduced-motion`; decoración sin enfocables; sin solicitudes externas en Welcome (`ui-avatars.com` solo en el área autenticada, T-52).
- Logotipos: horizontal, vertical, cuadrado (blanco y negro), solo blanco, sin logotipo, archivo inexistente, nombre largo y sin empresa, en 320, 390 y 1440 px y dos temas: proporción exacta, dentro de la lámina, `contain`, sin radio ni filtros, sin imagen rota. El logotipo solo blanco se pierde (limitación de T-14).
- Contraste WCAG AA: texto y botones ≥ 4.65:1 en claro y ≥ 6.46:1 en oscuro.
- Regresión: autenticación, registro, recuperación, Super Admin, contraseña provisional, Configuración, emisores, identidad, correo, roles y menú lateral 162 aprobadas; matriz SMTP local **21/21** sin cambios.
- Entregables: 42 construidos con el código anterior y con el nuevo sobre la misma base: 21 HTML idénticos byte a byte y 168 páginas PDF sin un píxel distinto.

#### Hallazgos

- Login y recuperación no leen `portal-tema` (incompatibilidad temporal, para la 6.7.5). La tarjeta de acceso pone `rounded-xl` sobre el logotipo y no comprueba el archivo.
- T-59: `components/welcome.blade.php` sin uso; no se borró.
- T-43 resuelto en Welcome; quedan miga, títulos de pestaña, tarjeta de acceso y Perfil.

#### Revisión de R-70

INSTALACION: 5.13 (Welcome tras una instalación, datos, tema, limitaciones, recursos y compilación, comprobación), aprobaciones, criterio de aceptación del correo en producción, lista de control, `deploy.sh`, pendientes, diagnóstico e historial. Regla nueva R-75.

#### Pendiente

Validación de Alberto. No se inicia la 6.7.5.

### 09/12/2026: fase 6.7.5, Autenticación: identidad editorial y continuidad visual de Doc’s Studio

**Aprobación registrada:** Alberto validó en XAMPP la 6.7.4 (Welcome).

**Verificación inicial:** rama `crea-contenido`, HEAD `a2c5d1a`; suite base 583 aprobadas / 31 omitidas / 2 186 aserciones; la base del servidor de pruebas es una copia desechable (no la instalación de Alberto).

**Aclaración 168 / 189 páginas (A.3):** la 6.7.4 construyó los 42 entregables sobre otra base (sin los archivos del proyecto de ejemplo y con otros logotipos ficticios), por eso dio 168 páginas; su comparación antes/después era válida dentro de esa base. Con la base de la matriz aprobada en la 6.7.3.1a (`bd-cap-665-ses` + archivos del proyecto 1, Aurora Datos / Bosque Norte / sin logotipo), el código actual da **189** páginas, iguales a la referencia de la 6.7.3.1a salvo la fecha. No hay regresión; no se tocaron generadores ni datos. `e42_675.sh` usa esa base desde ahora.

#### Cambios

- Nuevos: `resources/data/frases-autenticacion.json` (50 frases: 30 propias, 20 históricas con autor, obra, original, traducción y fuente), `app/Support/FrasesEditoriales.php`, `partials/tema-inicial`, `components/selector-tema`, `components/acceso/{campo,aviso,errores,frase}`, `tests/Feature/AccesoEditorialTest.php` (16 pruebas, 481 aserciones).
- Rehechos: `layouts/guest` (título «X · Doc’s Studio», `noindex`, tema antes de `@vite`, Livewire opcional), `components/authentication-card` (panel editorial 45 % + área funcional 55 %, R-76), `auth/login`, `forgot-password`, `reset-password`, `two-factor-challenge` (un solo campo con cambio a código de recuperación), `confirm-password`, `establecer-contrasena` (misma composición, sin salidas ni Livewire).
- `bienvenida.blade.php`: usa `partials/tema-inicial` y `components/selector-tema` (mismo comportamiento; Welcome 152/152).
- Sin cambios: Fortify, Jetstream y sus componentes (`x-input`, `x-label`, `x-button`… siguen para Perfil), rutas, middleware, controlador de la provisional, políticas, límites, traducciones, SMTP, plantillas de correo, colas, migraciones, `.env`, `APP_NAME`, estilos documentales, generadores y motor. `verify-email` y `register` no tienen ruta y no se tocaron.
- 0 colores sueltos, 0 colores arbitrarios, 0 `title` y 0 `config('app.name')` en las 14 vistas nuevas o rehechas.
- `npm run build` necesario (clases nuevas).

#### Pruebas

- Suite: **599 aprobadas, 31 omitidas, 2 667 aserciones** (+16 pruebas). Pint sin observaciones.
- Navegador, matriz (`acceso675.py matriz`): **768/768** — 6 pantallas × 9 anchos (320 a 3840) × 2 temas, alturas reducidas (1366×600, 1024×560, 390×500, 320×480) y ampliación al 200 %: un H1 en Inter, título «… · Doc’s Studio», tema antes del `<body>`, sin desplazamiento horizontal, formulario ≤ 420 px, panel editorial en escritorio y frase debajo del formulario en celular y tableta, una frase visible en Playfair 500, botón alcanzable con poco alto, sin recursos externos ni errores de JavaScript. Campos y botón de 44 px comprobados en celular (recorridos).
- Recorridos (`flujos`): **69/69** — tema Welcome→Login→Recuperar→Restablecer, Login→2FA, Login→provisional, acceso→portal, portal→cerrar sesión, acceso→Welcome, sin destello; provisional con cambio y nuevo acceso; provisional vencida; selector y mostrar contraseña; frase distinta al recargar y estable al escribir, cambiar el tema o mostrar la contraseña; estados del login y límite (429); 2FA con código, con código de recuperación, código usado y sesión temporal; recuperar y restablecer (token inválido, usado, correo distinto, política); confirmar; teclado y foco; movimiento reducido; celular con teclado virtual.
- Logotipos (`logos:*`): **96/96** — horizontal, vertical, cuadrado, blanco, sin logotipo, archivo inexistente, nombre largo y sin empresa, en 1440, 1024 y 390 px y dos temas.
- Welcome (`welcome674.py matriz`, selectores del acceso adaptados): **152/152**.
- Regresión: Roles y permisos 31/31 + 2/2; Super Admin instalación 43/43, visual 46/46, concurrencia 5/5, actualización 9/10 (falso negativo: la base de prueba ya tenía la migración de la 6.7.1.1 desde el 06/12; la 6.7.5 no tiene migraciones); Usuarios 32/8/8/40 (sesiones renovadas). Las herramientas que escribían en `#email` y `#password` pasan a `input[name=…]` (los ids cambiaron a `campo-*`; los nombres de Fortify no).
- Matriz SMTP local: **21/21** sin cambios.
- Entregables: 42 con la base de referencia; 21 HTML idénticos byte a byte (salvo «generado») y **189** páginas PDF iguales salvo la fecha.

#### Hallazgos

- **T-60** (seguridad, anterior al rediseño): la recuperación revela si un correo tiene cuenta y no hay límite por IP en recuperar y restablecer. Reproducido; **no corregido** (requiere autorización).
- El login anterior pintaba una maqueta con proyectos y un cliente real (texto fijo en la vista); se retiró. Las capturas «antes» se publican con esa zona y el nombre de la empresa difuminados.
- El logotipo vertical se ve pequeño en el panel (32 px de alto), como en Welcome; se lee el nombre al lado.

#### Revisión de R-70

INSTALACION: aprobación de 6.7.4 y aclaración de páginas (7), recorrido de instalación nueva (1.4), comprobaciones (1.5, 7), recuperación (4.4, 4.5), pantallas de acceso y catálogo (5.14), recuperación, T-60 y correo (5.15), `deploy.sh` (6), pendientes, diagnóstico e historial. Regla nueva R-76 (extiende R-75 solo para marca y frase de acceso).

#### Pendiente

Validación de Alberto. Autorización o no de T-60. No se inicia la 6.7.6.

### 10/12/2026: fase 6.7.5.1, Seguridad de autenticación y validación multientorno

Estado: **terminada en el entorno aislado; pendiente de los resultados de las pruebas locales, la validación funcional y
la autorización de Alberto** antes de la 6.7.6. Origen: error 500 reportado por Alberto al recuperar la contraseña
(T-61) y el hallazgo T-60 de la 6.7.5.

#### Cambios

- Nuevos: `app/Support/RecuperacionDeContrasena.php`, `app/Http/Controllers/Auth/SolicitudDeRecuperacionController.php`,
  `app/Http/Responses/RespuestaNeutraDeRecuperacion.php`, `tests/Soporte/VerificadorDeAislamiento.php`,
  `tests/Feature/RecuperacionSeguraTest.php` (24), `RecuperacionConCacheEnBaseDeDatosTest.php` (2),
  `VerificadorDeAislamientoTest.php` (7), `phpunit.mariadb.xml.dist`, `pruebas-locales/` (SQL de la base de pruebas y
  dos procedimientos de PowerShell).
- Modificados: `app/Providers/FortifyServiceProvider.php` (dos limitadores y la respuesta neutra), `routes/web.php`
  (POST de recuperar y restablecer con su limitador), `auth/forgot-password` y `auth/reset-password` (avisos neutro y de
  límite), `tests/TestCase.php` (verificador), `.gitignore`, INSTALACION (1.1, 2, 3, 5.15, 5.16, 6, 7, 8, 9), REGLAS
  (R-77), PLAN (fila, T-60, T-61, T-62), DESIGN_SYSTEM, INVENTARIO, README.
- Sin cambios: Login, 2FA, transporte SMTP, TLS, plantillas de correo, colas, migraciones, comandos administrativos,
  Super Admin, políticas de contraseñas, `.env`, `vendor`, estilos documentales, generadores.

#### Pruebas

- Suite: SQLite 663 / 2 885 / 632 aprobadas / 31 omitidas; MariaDB 10.11.14 igual (antes: 630 / 2 667 / 599 / 31).
- Integración HTTP (servidor real, caché y sesiones en base, SMTP controlado): MariaDB 52/52; SQLite en archivo 48/52
  (4 bloqueos «database is locked» propios de SQLite con caché en base) y 6/6 con caché en archivos.
- Tiempos antes y después (n = 40): ver T-60c; el canal sigue.
- Actualización a Super Admin desde bases previas generadas con el código de `a2c5d1a` (195 de 210 archivos de
  `app`, `config`, `database`, `routes` y `bootstrap` idénticos por md5 al `git archive`; las 15 diferencias son
  pantallas y servicios que no intervienen en migrar ni sembrar): 24/24 en SQLite y en MariaDB (incluye los 10 de la
  6.7.1.1: 10/10). T-51 en MariaDB: 4/4.
- Navegador: matriz 768/768, recorridos 77/77 (con los estados nuevos). SMTP local 21/21. 42 entregables idénticos, 189 páginas.
- Pruebas críticas con `phpunit.mariadb.xml.dist` en el entorno aislado: 231 / 1 531, todas aprobadas.

#### Hallazgos

- **T-62** (correos con mayúsculas en SQLite/PostgreSQL), carrera de clave primaria en `password_reset_tokens`
  (corregida), `X-RateLimit-Remaining` del límite por correo (aceptado), `TrustProxies` sin configurar (requisito de
  despliegue), prueba de Jetstream incompatible con sesiones en base en las pruebas.

#### Revisión de R-70

- INSTALACION actualizado (ver su historial).

#### Pendiente

- Resultados de Alberto: procedimiento 1 (SQLite, PHP 8.5.12) y 2 (MariaDB 10.4.32, `crea_contenido_pruebas`).
- T-60c en la 8.1. Fallos de correo sin 500 en los otros flujos. `trustProxies` si hay proxy. T-62 con autorización.

### 15/12/2026: fase 6.7.6, Perfil, avatares, verificación en dos pasos y sesiones

Estado: **terminada en el entorno aislado; pendiente de la validación visual de Alberto**. No se inicia la 6.7.7 sin su
autorización.

**Decisión de Alberto (15/12/2026):** autoriza continuar con la 6.7.6 sin esperar las pruebas locales de la 6.7.5.1.
Eso no significa que las pruebas locales se hayan ejecutado, que los hallazgos pendientes estén resueltos, que la
6.7.5.1 tenga validación funcional definitiva ni que el sistema esté autorizado para producción. Esas validaciones pasan
a la fase 8.0 y dejan de bloquear el rediseño. Prioridad: 6.7.6 → 6.7.7 → 7.0; después, estabilidad funcional.
Pendientes reorganizados en 8.0, 8.1, 8.2 y preparación del despliegue (PLAN, Fase 8.0).

#### Cambios

- Nuevos: `app/Support/Iniciales.php`, `resources/views/components/avatar.blade.php`,
  `resources/views/components/perfil/tarjeta.blade.php`, `tests/Feature/PerfilEditorialSandTest.php` (5).
- Rehechos (solo presentación): `profile/show`, `update-profile-information-form`, `update-password-form`,
  `two-factor-authentication-form`, `logout-other-browser-sessions-form`.
- Componentes de Jetstream reestilizados (solo los usan Perfil y pantallas apagadas): `modal`, `dialog-modal`,
  `confirms-password`, `action-message`.
- Avatares (T-52): `layouts/includes/admin/sidebar`, `layouts/includes/admin/navigation` (más `aria-label` del botón
  de cuenta), `admin/users/partials/nombre`, `navigation-menu` (sin uso); `User::defaultProfilePhotoUrl()` local;
  `.ui-avatar` en `resources/css/app.css`.
- Prueba ajustada: `UsuariosEditorialSandTest` (la foto se pinta si el archivo existe; si no, iniciales).
- Sin cambios: Fortify, lógica de Jetstream, rutas, políticas, roles, Super Admin, SMTP, colas, migraciones,
  dependencias, `.env`, Welcome, Autenticación, motor documental, estilos de documentos, `oscuro-puente.css`.

#### Pruebas

- Suite SQLite: 668 pruebas, 2 934 aserciones, 637 aprobadas, 31 omitidas (antes 663 / 632 / 31).
- MariaDB 10.11.14: testsuite `Criticas` 231 / 1 531 y las de Perfil (`PerfilEditorialSandTest`,
  `ProfileInformationTest`, `BrowserSessionsTest`, `UpdatePasswordTest`, `TwoFactorAuthenticationSettingsTest`,
  `UsuariosEditorialSandTest`), todas aprobadas.
- Navegador (`perfil676.py`): recorridos 48/48 (secciones y ancla, nombre y validaciones, foto subir / no imagen /
  quitar, contraseña incorrecta / distinta / correcta, mostrar u ocultar, 2FA activar con contraseña incorrecta y
  cancelar, QR, código incorrecto y correcto con TOTP, regenerar, mostrar y desactivar, sesiones con Escape,
  contraseña incorrecta y correcta, tema, creador), avatares 13/13, accesibilidad 11/11, matriz 80/80 (320 a 3840 px,
  claro y oscuro, 4 secciones, sin desbordamiento, tarjeta ≤ 820 px), App Shell 4/4. 0 errores de JavaScript y 0
  peticiones externas.
- Regresiones: acceso 77/77 y 768/768 (base con la provisional renovada: la de la 6.7.5 vencía el 12/12), Welcome
  152/152, SMTP local 21/21, 42 entregables sin diferencias (189 páginas). Las 4 comprobaciones HTTP de SQLite en
  archivo de la 6.7.5.1 siguen registradas (fase 8.0).
- Evidencias: `_capturas/6.7.6-perfil/` (secretos de 2FA ocultos en las capturas).

#### Hallazgos

- **T-52** resuelto. Nuevos: **T-63** (nombre del menú lateral y la barra superior sin refrescar tras guardar) y
  **T-64** (quitar foto sin confirmación). Pendientes de autorización.

#### Revisión de R-70

- INSTALACION: 5.17 nueva, 5.16, 7, 8 e historial.

#### Pendiente

- Validación visual de Alberto. Después, autorización para la 6.7.7 (identidad visual global).

### 15/12/2026: fase 6.7.7, identidad visual global

Estado: **terminada; validada, aprobada y cerrada por Alberto (16/12/2026)**. **6.7.6 validada y aprobada por Alberto (15/12/2026)**; T-63 y T-64 quedan para la 7.0 sin resolver.

#### Inventario de identidad (antes)

- Menú lateral: solo el nombre «Doc’s Studio» (6.6.7); plegado, solo el botón. Primera miga: `APP_NAME` («Creador de
  Contenidos»). Títulos del portal «Sección | Creador de Contenidos» (14 vistas; «Cómo escribir contenido» sin sufijo)
  y del acceso «Operación · Doc’s Studio». `public/favicon.ico` vacío (0 bytes): sin favicon en ninguna pantalla.
  Errores: las páginas de Laravel en inglés («404 | NOT FOUND»).
- Se conserva (técnico o fuera de alcance): `APP_NAME`, rutas, clases, carpetas, base de datos y cookies; asunto y
  firma de los correos; marcador «Nombre del remitente» (valor real del correo); vista previa del documento (título
  del documento, identidad documental); componentes de Jetstream sin uso (T-59, inventario ampliado).

#### Cambios

- Nuevos: `app/Support/Identidad.php`, `components/marca.blade.php`, `partials/favicon.blade.php`,
  `errors/plantilla.blade.php` y `errors/{403,404,419,429,500,503,4xx,5xx}.blade.php`, `public/favicon.svg`,
  `public/apple-touch-icon.png`, `tests/Feature/IdentidadVisualTest.php` (8).
- Reemplazado: `public/favicon.ico` (0 bytes → ICO de 16/32/48 px).
- Modificados: `layouts/admin` (título con `Identidad::titulo`, favicon), `layouts/guest` (separador « | », favicon),
  `bienvenida` (favicon; la palabra de marca con `<x-marca>`, sin cambio visual), `components/authentication-card`
  (marca con `<x-marca>`, sin cambio visual), `layouts/includes/admin/sidebar` (símbolo + nombre; plegado, símbolo),
  `navigation` (botón «Desplegar menú» con el menú plegado), `breadcrumbs` (primera miga), los títulos de 11 vistas
  del portal, `resources/css/app.css` (`.ui-marca*`).
- Pruebas ajustadas (cambio visual autorizado): `MenuLateralTest` (la cabecera lleva símbolo y nombre; existe la
  variante plegada) y `AccesoEditorialTest` (título « | Doc’s Studio» en lugar de «· Doc’s Studio»).
- Sin cambios: `.env`, `APP_NAME`, rutas, autenticación, Fortify, Jetstream, Super Admin, roles, SMTP, colas,
  notificaciones, catálogo de frases, motor documental, estilos documentales, `oscuro-puente.css`.

#### Pruebas

- Suite SQLite: 676 pruebas, 2 999 aserciones, 645 aprobadas, 31 omitidas (antes 668 / 637 / 31).
- MariaDB 10.11.14: testsuite `Criticas` 231 / 1 531 e `IdentidadVisualTest`, `MenuLateralTest`, `BienvenidaTest`,
  `PerfilEditorialSandTest`, todas aprobadas.
- Navegador (`identidad677.py`): comprobaciones 39/39 (títulos de 9 secciones, proyecto, estructura y acceso; favicon
  sin duplicados y recursos presentes; marca abierta, plegada, foco, desplegar desde la barra, celular y Escape;
  Welcome; 404 en claro y oscuro, JSON intacto, 404 de un proyecto inexistente; 0 errores JS, 0 peticiones externas,
  0 recursos locales con error) y matriz 26/26 (320 a 3840 px, claro y oscuro, abierto, plegado y celular).
- Welcome idéntica píxel a píxel antes y después; acceso: misma imagen salvo la frase aleatoria y ruido de compresión.
- Regresiones: acceso 77/77 y 768/768, Welcome 152/152, Perfil 48/48 (una primera corrida dio 47/48 por la espera
  de cierre del modal de sesiones; la repetición dio 48/48), avatares 13/13, matriz de Perfil 80/80, shell 4/4,
  editor, estructura, ficha y vista previa sin errores, SMTP 21/21, 42 entregables sin diferencias (189 páginas).
- Evidencias: `_capturas/6.7.7-identidad-visual/`.

#### Hallazgos

- Sin hallazgos funcionales nuevos. Visuales: `components/banner` con colores de Jetstream (no se muestra hoy;
  registrado en T-59 y en el inventario de la 7.0).

#### Revisión de R-70

- INSTALACION: 5.18 nueva, 6, 8 e historial.

#### Pendiente

- Validación de Alberto. Después, autorización para la 7.0 (inventario consolidado en PLAN, antes de la Fase 8.0).

### 16/12/2026: fase 7.0, integración, refinamiento y cierre visual de Editorial Sand

Estado: **terminada en el entorno aislado; candidata al cierre del rediseño visual, pendiente de la validación de
Alberto**. No se inicia la 8.0 sin su autorización. **6.7.7 validada, aprobada y cerrada por Alberto (16/12/2026).**

#### Entorno

- El contenedor de trabajo se reemplazó: la copia aislada se rehízo desde el equipo de Alberto (rama `crea-contenido`,
  `a2c5d1a`, 184 entradas de `git status`, los mismos hashes del cierre de la 6.7.7), con `composer install`, `npm ci`,
  SQLite propia y MariaDB 10.11.14 propia. Suite de partida idéntica a la de la 6.7.7 (676 / 645 / 31 / 2 999).
- **Base de demostración rehecha** (`herr/fixture70.php`, datos ficticios): 8 clientes con los 9 casos de logotipo
  de T-14, 12 páginas en 5 secciones, 7 personas, dos empresas emisoras ficticias. Por ser otra base, los 42
  entregables suman 357 páginas PDF (la referencia de la 6.7.3.1a, con su base, daba 189). La referencia «antes» se
  generó con el código original sin cambios (`/home/claude/c7ref`) sobre esta misma base.
- Hallazgo del cierre de la 6.7.7: al copiar `public/favicon.svg` al equipo, el canal de copia le agregó metadatos C2PA
  (un `xmlns:c2pa="http://c2pa.org/manifest"` y un bloque `<metadata>`); el dibujo es el mismo, pero
  `IdentidadVisualTest::test_los_recursos_del_icono_existen_y_son_locales` falla en el equipo porque busca `http://`.
  En la copia aislada se usa el SVG limpio (md5 `f5157ac3…`, el de la 6.7.7). **Decisión de Alberto (17/12/2026): se conservan
  los metadatos en el equipo**; la prueba se adaptará en la 8.0 (ver la entrada del 17/12/2026).

#### Auditoría y cambios

- **T-11 / `oscuro-puente.css`:** sonda en 46 estados en oscuro (pantallas, modales, cajones, menús y pestañas) quitando
  sus 214 reglas del CSSOM: solo cambiaban `input.sr-only` invisibles. Retirado; `.dark { color-scheme: dark }` y las dos
  reglas de `.documento` pasaron a `app.css` en el mismo lugar de la cascada. Capturas en oscuro con y sin el puente:
  iguales salvo contenido dinámico. CSS compilado de 529,7 kB a ~506 kB.
- **Colores sueltos:** en vistas activas solo quedan el papel del editor y los valores de color de marca de
  Configuración; el resto está en vistas de funciones de Jetstream apagadas.
- **`components/banner`** con tokens semánticos, icono y «Cerrar aviso», al principio del contenido (antes quedaba debajo
  de la barra superior fija). **`x-button` sin variante** = primario de Editorial Sand.
- **T-63:** `App\Livewire\IdentidadDeCuenta` + `livewire/identidad-de-cuenta` (lateral, botón, menú y Perfil).
- **T-64:** «Quitar foto» con `$wireui.confirmDialog` → `deleteProfilePhoto`.
- **T-13:** foco al abrir y al cerrar en `x-studio.modal`. **T-26:** `x-trap` y foco de vuelta en Cómo escribir.
  **T-47:** `resources/js/capas.js`.
- **T-14:** lámina de logotipos (`--ui-logo-lamina*`, `.ui-lamina-logo`, `resources/js/logos.js`,
  `AlmacenDeLogos::urlSiExiste`).
- **T-15:** punto `3xl` (2200 px) en `tailwind.config.js`; Panel y Configuración.
- **T-24, T-44, T-45** como se describe en PLAN. **T-59:** 11 archivos retirados.
- **Accesibilidad:** selector «Filas por página» con nombre; campos de Nuevo proyecto con etiqueta asociada; archivo de
  foto con nombre; acciones de fila de la estructura sin atenuar (contraste 2,5–2,9 → AA).
- **R-80** nueva; R-27 cumplida.

#### Pruebas

- Suite SQLite: 687 pruebas, 3 074 aserciones, 656 aprobadas, 31 omitidas, 0 fallos. Nueva `CierreVisualTest` (11).
- MariaDB 10.11.14: testsuite `Criticas` 231 / 1 531; `CierreVisualTest`, `IdentidadVisualTest`, `MenuLateralTest`,
  `BienvenidaTest`, `PerfilEditorialSandTest`, `HistorialYComentariosTest`, `ClientsTest`: 70 / 350, todas aprobadas.
- Navegador (herramientas nuevas): `perfil70` 25/25 (T-63, T-64), `capas70` 33/33 (T-13, T-26, T-47), `logos70`
  32/32 (T-14), `lanzador70` 3/3 (T-24), `sonda70` (puente), axe-core 4.14: 0 infracciones en 29 pantallas y estados × 2
  temas (comprobación parcial de WCAG 2.2 AA), galería de 20 pantallas × 2 temas × 10 anchos (320 a 3840 px, 400 capturas): 0 errores de JavaScript, 0 peticiones externas, 0 recursos con error; un desborde de 18 px a 320 px en Estructura documental, **anterior a la 7.0** (también en el código original), corregido (el resumen se acomoda en dos líneas debajo de 640 px).
- Regresiones con las herramientas anteriores: identidad de la 6.7.7 39/39 y matriz 26/26 (con los tres ajustes del
  arnés que ya se habían hecho en la 6.7.7); acceso de la 6.7.5, recorridos: 62/66 **iguales en el código original**
  (las 4 diferencias son del arnés de la 6.7.5 frente a la base y a la 6.7.7, no de la 7.0); la matriz de acceso y las
  pruebas de Perfil de la 6.7.6 dependen de su base anterior y se detienen en el mismo paso en el código original y en
  el nuevo: se sustituyen por las nuevas de esta fase.
- 42 entregables: 21 HTML iguales (sin fechas) y 357 / 357 páginas PDF iguales píxel a píxel frente a la referencia
  generada con el código original. Ningún entregable contiene la marca ni estilos del portal.
- Evidencias: `_capturas/7.0-cierre-visual/`.

#### Revisión de R-70

- INSTALACION: 5.19 nueva, sección 6, diagnóstico e historial. README actualizado.

#### Pendiente

- Validación de Alberto. Después, autorización para la 8.0 (inventario final en PLAN).

### 17/12/2026: aclaraciones y decisiones de Alberto sobre la 7.0

Estado: **la 7.0 sigue pendiente de la validación visual definitiva de Alberto.** Solo se actualizó la documentación
(PLAN, PROGRESO, DESIGN_SYSTEM §15.13 e INSTALACION §8 y §9). Sin cambios de código, sin commits; la 8.0 no se inicia.

#### Integridad documental: 357 frente a 189 páginas

- Las 189 páginas salían de la base aprobada en la 6.7.3.1a (`bd-cap-665-ses` con los archivos del proyecto 1),
  usada hasta la 6.7.7. Esa base estaba en el contenedor anterior y se perdió al reemplazarlo.
- La 7.0 usa otra base ficticia (`herr/fixture70.php`) con más contenido: 21 PDF que suman 357 páginas. Las cifras solo
  se comparan dentro de la misma base.
- Antes y después usaron **los mismos datos**: la misma base y los mismos logotipos. «Antes» se generó el 16/12 a las
  21:05 con el código original sin cambios y «después» a las 21:41 con el código de la 7.0.
- Comprobado de nuevo el 17/12 sobre los archivos guardados: 21 / 21 HTML idénticos byte a byte y 357 / 357 páginas PDF
  idénticas. El motor documental, sus vistas y los servicios de construcción y estilo no cambiaron; el único servicio
  tocado (`AlmacenDeLogos::urlSiExiste`) solo lo usa el portal. **La diferencia de páginas se debe a los datos, no al
  rediseño.**

#### Decisiones

- **T-12:** se conserva como solución técnica justificada; revisar al actualizar rappasoft.
- **T-31:** se conserva como decisión visual aprobada.
- **T-32:** mejora opcional futura, no defecto visual pendiente.
- **T-35:** pasa a la 8.0 como mejora de baja prioridad (miniaturas y transparencia).
- Ninguno bloquea el cierre visual.
- **Favicon:** no se eliminan los metadatos C2PA del equipo. La adaptación de `IdentidadVisualTest` (análisis XML
  seguro, sin red ni entidades externas, lista de permitidos, procedencia conservada, identidad del símbolo, límite de
  tamaño; la seguridad se valida sobre el archivo completo antes de excluir los metadatos) queda para la 8.0, sin
  implementar. Detalle en PLAN.
- **Scripts de navegador anteriores** (`acceso675`, `perfil676`, `identidad677`): resultados clasificados en PLAN
  (aprobadas, fallos preexistentes, incompletas, datos de referencia, selectores, arnés y posibles defectos reales).
  Ninguno de esos resultados cambia entre el código original y el de la 7.0. Se atienden en la 8.0, evaluando
  consolidarlos para no depender de bases antiguas, cuentas concretas ni estados temporales. No se corrigen todavía.
- Dos observaciones al clasificarlos, ambas iguales en el código original: el límite de inicio de sesión no tiene prueba
  PHPUnit (el arnés espera el bloqueo en el quinto intento; el limitador bloquea el sexto), y con movimiento reducido el
  campo de correo hace una transición de 0,12 s al cargar.

#### Pendiente

- Validación visual definitiva de Alberto y autorización formal del cierre del rediseño. Después, autorización de la 8.0.

### 17/12/2026: cierre de la fase 7.0 y del rediseño visual

Estado: **7.0 validada visualmente, aprobada y cerrada por Alberto. Rediseño visual concluido y aprobado.** Solo se
actualizó documentación. Sin cambios de código, bases de datos ni motor documental; sin commits. La 8.0 no se inicia
sin autorización.

#### Qué queda registrado

- **Editorial Sand — Professional Content Studio**, Design System definitivo del portal (DESIGN_SYSTEM §15 y §16 nueva).
- **Doc’s Studio**, identidad oficial del producto (R-79).
- Componentes, tokens y reglas consolidados; las reglas pasan a ser **permanentes**. R-81 nueva protege el diseño
  aprobado.
- Excepciones visuales aceptadas:
  - T-12: solución técnica.
  - T-31: decisión visual.
  - Metadatos C2PA del favicon: se conservan.
  - T-32: mejora opcional futura.
  - T-35: baja prioridad, 8.0.
- **Cierre visual ≠ validación funcional.** Siguen pendientes:
  - las pruebas locales de XAMPP y PowerShell (P-01);
  - la validación funcional de la autenticación de la 6.7.5.1 (P-02);
  - los hallazgos funcionales;
  - la preparación del despliegue.

  El sistema no está autorizado para producción.
- La 6.7.5 tenía su aspecto visual pendiente de validación: queda aprobado con el cierre del rediseño. Su validación
  funcional sigue pendiente (P-02).

#### Integridad documental

- 189 páginas: base de la 6.7.3.1a, usada hasta la 6.7.7 y perdida con el contenedor anterior.
- 357 páginas: base rehecha en la 7.0.
- Dentro de la 7.0, «antes» y «después» usaron exactamente los mismos datos. Resultado: 21 / 21 HTML idénticos byte a
  byte y 357 / 357 páginas PDF idénticas.
- **No se declara equivalencia entre las dos referencias:** no existe una comparación directa entre ellas. Base de
  referencia permanente propuesta para la 8.0 (P-06).

#### Inventario consolidado

- En PLAN, «Inventario consolidado de pendientes (cierre del rediseño visual, 17/12/2026)». Cubre 8.0, 8.1, 8.2,
  preparación del despliegue y mejoras opcionales, con diez campos por pendiente.
- Nuevos identificadores, sin duplicar los existentes:
  - T-65: límite de inicio de sesión sin prueba automática;
  - T-66: transición con movimiento reducido;
  - T-67: `IdentidadVisualTest` y C2PA;
  - T-68: scripts de navegador anteriores;
  - P-01 a P-21: pendientes de proceso, configuración y despliegue.
- Las descripciones originales de los hallazgos no se modificaron.

#### Documentación

- PLAN: estado de las fases, hallazgos T-65 a T-68, cierre e inventario.
- PROGRESO: estado actual y esta entrada.
- DESIGN_SYSTEM: estado, §15 y §16 nueva.
- INVENTARIO_VISTAS: estado y nota de cierre.
- REGLAS: reglas permanentes y R-81.
- INSTALACION: estado de §5.19, pendientes conocidos e historial.
- README.
- Se conservan todos los informes históricos y las referencias originales de Stitch.

#### Pendiente

- Autorización de Alberto para iniciar la siguiente etapa (8.0).

### 17/12/2026: fase 8.0.1, consolidación de pruebas y referencias permanentes

Estado: **terminada en el entorno aislado; pendiente de la validación de Alberto.** Autorizada por Alberto el
17/12/2026 (P-06, T-67, T-68 y T-65). No se inicia la 8.0.2 sin su autorización. Sin cambios en el portal, el motor
documental, la interfaz, las bases de datos del equipo ni las dependencias; sin commits.

#### Auditoría inicial

- Rama `crea-contenido`, commit `1ad809c` (Alberto, documentación del cierre visual; antes `654bdd6`), árbol limpio.
- La copia aislada coincide con el equipo en `app`, `resources`, `routes`, `config`, `database`, `lang`, `tests`,
  `pruebas-locales` y `composer.*`/`package*`. Se trajo el `public/favicon.svg` real (con C2PA) para probar ese archivo.
- Versiones (entorno aislado): PHP 8.3.6, Laravel 12.64.0, SQLite 3.45.1, MariaDB 10.11.14, PHPUnit 11.5.56,
  dompdf 3.1.6, commonmark 2.10.7, GD 2.3.3, zlib 1.3, libxml 2.9.14, Playwright (Python) 1.63.0 con Chromium,
  Poppler 24.02, Node 22.23.5, npm 10.9.9, Composer 2.8.12.
- Los scripts de navegador históricos y las bases `bd-70*` vivían en el entorno de Claude (`/home/claude/herr`, `/tmp`),
  no en el repositorio.

#### Línea base (antes de modificar nada)

- SQLite: 687 pruebas, 3 073 aserciones, **655 aprobadas, 31 omitidas, 1 fallo** (`IdentidadVisualTest` del favicon con
  C2PA, conocido T-67). El histórico de la 7.0 (656/31/0) se medía con el SVG limpio.
- MariaDB: `Criticas` 231 / 1 531 sin fallos; las 70 adicionales: 69 aprobadas y el mismo fallo del favicon.
- Navegador (scripts históricos): `perfil70` 25/25, `capas70` 33/33, `logos70` 32/32, `lanzador70` 3/3,
  `identidad677` 39/39 y 26/26; `acceso675` recorridos 62/66 (los 4 de siempre); `acceso675` matriz **incompleta**
  (esta vez se detuvo en otro paso: `fraseTop` nulo, antes `scrollIntoView` sobre nulo); `perfil676` funcional
  incompleto (10 aprobadas, 2 fallos), avatares 4/13 (completo; 9 fallos por datos de referencia de una base antigua),
  matriz incompleta (20 aprobadas y se detiene por tiempo).
- SMTP: los 21 casos, omitidos: el servidor controlado no existe en este entorno (ver «No ejecutado»).

#### P-06: referencia documental permanente `referencia-documental-v1`

- Datos ficticios desde el código (`tests/Soporte/ReferenciaDocumental/`): 2 empresas emisoras, cliente, proyecto con
  3 secciones, categorías, páginas con y sin categoría, un borrador, tablas, capturas con pasos, imagen con
  transparencia, 6 tipos de nota, código, enlaces internos, externos y a un adjunto, variables, acentos y símbolos.
  Imágenes dibujadas con GD: ningún binario en el repositorio. Se cargan con los servicios del portal.
- Matriz: 7 estilos × A/B/S × HTML/PDF = **42 entregables (21 HTML, 21 PDF, 294 páginas PDF)**, más 2 ZIP
  complementarios (HTML con carpeta y Markdown). Las 294 páginas no se comparan con 189 ni con 357: es otra base.
- Manifiesto `tests/Fixtures/ReferenciaDocumental/referencia-documental-v1.json` (89 KB) y huellas raster opcionales
  (22 KB, Poppler 24.02). Comparador en PHP sin herramientas externas: HTML byte a byte en el mismo entorno y por páginas,
  PDF por páginas (tamaño y flujo de dibujo) y huella normalizada (solo ignora `/Info`, `/ID`, `/Length`), ZIP por
  inventario y contenido.
- **Reproducibilidad:** dos generaciones en procesos y carpetas independientes → manifiestos idénticos; 21/21 HTML
  idénticos byte a byte; PDF iguales salvo fecha de creación e `/ID`; raster 294/294 páginas idénticas. En MariaDB, la
  misma referencia sin diferencias.
- **Prueba negativa** (copias de resultados reales): detecta una letra cambiada en una página del HTML, el tamaño de una
  página del PDF, el PDF de otra emisión, una entrada de ZIP cambiada o añadida, un entregable que falta y una página
  distinta; los metadatos del PDF solos no cuentan. Raster: un PDF cambiado → «páginas distintas 1».
- Conservación: solo texto en Git (111 KB). Los 44 archivos generados (~6 MB) no se versionan (ver la guía).

#### T-67: favicon con C2PA

- `tests/Soporte/Identidad/ValidadorDeSvg.php` + `FaviconAprobado.php`; `IdentidadVisualTest` lo usa y
  `FaviconSeguroTest` suma 43 pruebas (4 aceptados, 28 rechazos por seguridad, 8 por identidad y 3 de base). Se comprobó
  que el analizador no expande entidades ni lee archivos. Tope: 16 KiB (aprobado 610 B; con C2PA 8 384 B).
- El favicon del equipo (md5 `e4ebaa23…`, con C2PA) pasa; el aprobado de la 6.7.7 (`f5157ac3…`) también. No se tocó.

#### T-68: colección permanente de navegador (`tests/Navegador/`)

- 7 conjuntos por funcionalidad (autenticación, perfil, identidad, capas, logotipos, construcciones, accesibilidad),
  datos propios (`preparar.php`), servidor `php -S` con base y storage propios (`router.php`), esperas por estado.
  Trazabilidad completa en la guía (§13).
- **Resultados:** por ejecución, 406 comprobaciones: **398 aprobadas y 8 «conocido»** (T-66, T-69 y, en accesibilidad,
  T-72, T-73 y T-74 en claro y oscuro). Dos repeticiones seguidas y una en orden inverso: idénticas. Sin axe, el conjunto
  de accesibilidad queda «omitido».
- **Intermitente:** en 1 de unas 12 ejecuciones del conjunto `capas`, el foco cayó en `<body>` dentro del panel de Cómo
  escribir (T-75); en las otras 11 (incluidas 5 seguidas), 50 saltos sin salir.
- **Los cuatro fallos de `acceso675`:**

| Fallo | Clasificación | Detalle |
|---|---|---|
| Límite de intentos | Expectativa de la prueba incorrecta + comportamiento por decidir (T-69) | El arnés hacía 5 intentos y esperaba el bloqueo; el limitador permite 5 y bloquea el 6.º. Además buscaba «Demasiados intentos», pero se muestra la página 429 «Demasiadas solicitudes» (lo que INSTALACION documentaba no coincide) |
| Orden de tabulación (claro) | Problema del arnés + cambio legítimo de la interfaz | El arnés quitaba el foco del correo (con enfoque automático) y medía desde la mitad del recorrido. El orden real del documento es: marca (6.7.7), selector de tema, correo, contraseña, mostrar, recordar, «¿Olvidaste…?», «Iniciar sesión», «Volver al inicio»: el aprobado en la 6.7.5 más la marca aprobada en la 6.7.7 |
| Orden de tabulación (oscuro) | Igual que en claro | — |
| Movimiento reducido y decoración | La decoración `aria-hidden` está bien; el movimiento es T-66 (sin determinar) | Con movimiento reducido, el correo con enfoque automático hace una transición de 0,12 s. Se informa como «conocido» T-66 |

- **Pruebas que no se completaban:** `acceso675` matriz (arnés: suponía formulario y frase en todas las pantallas y
  dependía del estado de la base) → matriz nueva de 5 pantallas × 6 anchos × 2 temas, completa. `perfil676` funcional
  (selector ambiguo «Sin guardar» y expectativa de error del servidor cuando el campo tiene `required`) → la validación
  nativa y la del servidor, por separado. `perfil676` avatares (cuentas de una base antigua) → cuentas propias, incluidas
  «Ana» y «Ñandú Öster». `perfil676` matriz (selector que no siempre está visible) → anclas en la dirección.

#### T-65: límite de inicio de sesión

- Política real (sin cambios): limitador `login` de FortifyServiceProvider, 5 por minuto con la clave
  `transliterar(minúsculas(correo))|IP`, aplicado como `throttle:login` en POST /login (EnsureLoginIsNotThrottled no
  participa). 6.º intento: 429 con `Retry-After` y la página «Demasiadas solicitudes».
- `LimiteDeInicioDeSesionTest` (10) y `…ConCacheEnBaseDeDatosTest` (11). SQLite con caché `array` y con caché
  `database`; **MariaDB con caché `database`: validado** (21 aprobadas en `Criticas`).
- Hallazgos: T-69 (el éxito no reinicia el contador; mensaje documentado distinto) y T-70 (correo e IP en claro en la
  tabla `cache`).

#### Hallazgos nuevos (sin corregir)

T-69 y T-70 (8.0.3), T-71 (PDF: enlaces internos vacíos; documental), T-72 (contraste del código en línea del estilo
«netjer-corporativo»; documental), T-73 (zona desplazable del editor sin foco; 8.0.7), T-74 (paginación de rappasoft
con `aria-label` prohibido; 8.0.7) y T-75 (foco intermitente en Cómo escribir; 8.0.7). Detalle en PLAN.

#### Regresión final

- SQLite: **754 pruebas, 723 aprobadas, 31 omitidas, 0 fallos, 3 632 aserciones** (52 s). Las 31 omitidas, las mismas:
  10 de funciones de Jetstream apagadas y 21 de la matriz SMTP.
- MariaDB 10.11.14: `Criticas` **295 / 1 918** sin fallos (ahora incluye T-65 y T-67); 73 adicionales (identidad,
  Perfil, historial, clientes, referencia documental) sin fallos. Las 24 advertencias de PHPUnit al correr sin
  `--testsuite` son las de siempre (archivos repetidos en dos testsuites).
- Navegador, referencia documental y raster: arriba.
- **No ejecutado:** la matriz SMTP de 21 casos (el servidor controlado de la 6.7.3.1 no está en el repositorio ni en este
  entorno). Queda como no ejecutada, no como aprobada.

#### Archivos

- Nuevos: `tests/Soporte/ReferenciaDocumental/` (7), `tests/Soporte/Identidad/` (2), `tests/Feature/` (4:
  `FaviconSeguroTest`, `LimiteDeInicioDeSesionTest`, `LimiteDeInicioDeSesionConCacheEnBaseDeDatosTest`,
  `ReferenciaDocumentalTest`), `tests/Fixtures/ReferenciaDocumental/` (2), `tests/Herramientas/referencia_raster.py`,
  `tests/Navegador/` (11), `docs/pruebas/GUIA_DE_PRUEBAS.md`.
- Modificados: `tests/Feature/IdentidadVisualTest.php` (validación estructural), `phpunit.mariadb.xml.dist` (3 archivos
  en `Criticas`), `pruebas-locales/comun.ps1` (limpia 3 variables nuevas), `.gitignore` (`__pycache__/`); documentos
  maestros, INSTALACION y README.
- Eliminados: ninguno.

#### Revisión de R-70

INSTALACION: §5.20 nueva (pruebas permanentes), diagnóstico (favicon y navegador), pendientes e historial.

#### Pendiente

- Validación de Alberto. Para la 8.0.2 (P-01): ejecutar en XAMPP la suite (ahora 754) y la crítica MariaDB (295), con el
  favicon real; probar la referencia documental con PHP 8.5 en Windows (si cambia el entorno de herramientas, el HTML se
  compara por contenido y la diferencia de bytes se informa como aviso); decidir si se instala Python + Playwright en el
  equipo para la colección de navegador.

### 18/12/2026: fase 8.0.2, validación multientorno

**Autorizado:** Alberto aprobó la 8.0.1 (trabajo en el entorno aislado; no valida las pruebas en Windows ni resuelve los
hallazgos) y autorizó solo la 8.0.2: P-01 y P-05, la referencia documental en Windows, la preparación de herramientas de
navegador (sin instalar sin aprobación), la trazabilidad de la cobertura histórica, la propuesta de regresión visual y
la del servidor SMTP controlado, y el registro de sus orientaciones sobre T-69 a T-75.

**Estado inicial (verificado):** rama `crea-contenido`, último commit `1ad809c`; en el árbol, exactamente los 11
modificados y 10 nuevos de la 8.0.1 (huella conjunta `61cbd8213de1ddca2d9985368cf08d63`, igual a la entrega);
`public/favicon.svg` con C2PA (md5 `e4ebaa23…`); sin configuración cacheada.

**Versiones reales en Windows:** PHP 8.5.12 (ZTS, VS 2022, x64, `C:\xampp\php\php.exe`), MariaDB 10.4.32, SQLite
3.53.4 (PDO), GD «bundled (2.1.0 compatible)», zlib 1.3.2, libxml 2.11.9, Composer 2.9.5, Node 24.22.1, npm 12.2.3.

**P-01 (en el equipo de Alberto):**

- Los scripts de `pruebas-locales\` no corren: el equipo tiene `MachinePolicy = AllSigned` y gana a
  `-ExecutionPolicy Bypass` (**T-76**). Se usaron los comandos directos de PHPUnit (mismas configuraciones y verificador).
- SQLite: **754 pruebas, 721 aprobadas, 31 omitidas, 2 fallas, 3 630 aserciones**. Fallas: **T-77**
  (`VerificadorDeAislamientoTest`, ruta temporal de Windows) y **T-78** (`ReferenciaDocumentalTest`, compilación de GD).
- MariaDB: la base `crea_contenido_pruebas` no existía; el verificador detuvo la suite **sin tocar ninguna base** (dos
  veces). Al crearla, `mysql.db` resultó dañada (**T-79**); Alberto la respaldó y la reparó. Después, `Criticas`:
  **295 pruebas, 294 aprobadas, 1 falla (T-77), 1 916 aserciones**.

**P-05 (entorno aislado, base SQLite de prueba en archivo temporal):** «database is locked» reproducido con 6 procesos ×
100 operaciones del limitador. Sin `busy_timeout` 14 a 53 bloqueos; con 5 s, 14; con WAL, 130 a 135; con
`busy_timeout = 0`, 447 a 511; con transacciones `IMMEDIATE`, 0 en 6 corridas. Causa: `DatabaseStore::increment`
(transacción `DEFERRED`, lectura y luego escritura). Laravel 12 aplica `transaction_mode` solo con PHP ≥ 8.4 (en el
entorno aislado, PHP 8.3, se emuló). Sin cambios de configuración.

**Referencia documental en Windows:** los 44 entregables quedaron en
`storage\framework\testing\referencia-documental-windows` (fuera de Git) con `candidata-windows.json`. Comparados con
la referencia: texto, estructura, 294 páginas y flujos de contenido iguales; píxeles de las 6 imágenes de entrada
iguales; el logotipo del cliente reducido a 96 × 96 difiere en 1 nivel de color (328 píxeles) y en la portada de cada
PDF (70 píxeles, Poppler 24.02). Entorno, no regresión. La referencia esperada no se tocó.

**Archivos:** nuevo `pruebas-locales/entorno-y-referencia.ps1`. Modificados: PLAN, PROGRESO, INSTALACION (5.16, 5.20, 8,
pendientes, historial) y `docs/pruebas/GUIA_DE_PRUEBAS.md` (§14 a §16). Sin cambios en el portal, el motor documental,
la interfaz, el favicon, `.env`, XAMPP (salvo la reparación de `mysql.db`, hecha por Alberto) ni las dependencias.

**Hallazgos nuevos:** T-76 a T-79. **Orientaciones de Alberto** sobre T-69 a T-75 registradas en PLAN (8.0) sin
implementar.

**Pendiente:** revisión de Alberto del INFORME_8.0.2; aprobación de las herramientas de navegador; decisión sobre T-78 y
P-05. No se inicia la 8.0.3.

### 18/12/2026: fase 8.0.3, bloques A, B y C (prevalidación)

**Autorizado:** Alberto aprobó la 8.0.2 como validación y diagnóstico y autorizó la 8.0.3 por bloques; solo A, B y C
antes del punto de control.

**Bloque A:** T-76 (comandos directos como procedimiento principal; sintaxis de los scripts revisada en Windows con el
analizador, 0 errores; PowerShell 7 bloqueado por un control de seguridad, registrado). T-77 resuelto en la prueba. T-78
resuelto con la tolerancia acotada y dos complementos de referencia generados en el entorno de referencia. Respaldos de
los 44 + 44 entregables en `C:\herramientas\docs-studio-pruebas\respaldos\referencia-documental-v1\`. P-05: decisión
registrada, sin cambiar la configuración.

**Bloque B:** en `C:\herramientas\docs-studio-pruebas\`: Python 3.13 (venv), Playwright 1.63.0, Chrome for Testing
153.0.8010.12, axe-core 4.14.1 (sha256 verificado), Poppler 24.02.0 (y 26.09.0, no usado). Colección en Windows: 406
comprobaciones, 396 aprobadas, 10 conocidas (T-66, T-69, T-72, T-73, T-74 y T-75), 0 fallidas.

**Bloque C:** `tests/Herramientas/smtp_controlado.py` (2601–2614 y 2701–2711, solo 127.0.0.1, certificados temporales).
`SeguridadSmtpLocalTest` 21/21 en Linux (4 veces) y en Windows. En Windows, `openssl ca` de XAMPP termina con
0xC0000409: los certificados del servidor se arman en DER y solo se firman con `openssl dgst`.

**Archivos:** nuevos `ToleranciaDeRemuestreo.php`, `smtp_controlado.py` y los dos complementos JSON; modificados las
huellas, el manifiesto, `ImagenesDeReferencia.php`, `ReferenciaDocumentalTest.php`, `VerificadorDeAislamientoTest.php`,
`referencia_raster.py` y los documentos. Portal, motor documental, interfaz, favicon, `.env`, dependencias: sin cambios.

**Hallazgo nuevo:** T-80. **Pendiente:** revisión de Alberto; los bloques D a I no se inician.

### 18/12/2026: fase 8.0.3, bloque previo (T-80 y confirmación de las suites)

Alberto aprobó A, B y C y autorizó los bloques D a I, condicionados a resolver T-80 y confirmar SQLite en Windows.

- **T-80** resuelto solo en la prueba (reloj fijo, `Retry-After` exacto, expiración a 59 y 61 s). 20/20 seguidas en
  SQLite y MariaDB, con caché array y en base, en Linux y en Windows.
- **Linux:** SQLite 758 / 727 / 31 omitidas / 0 fallas (3 818 aserciones); MariaDB 10.11.14 Críticas 296 / 0 (1 963);
  referencia 6/6 (312); SMTP 21/21.
- **Windows:** SQLite 758 / 727 / 31 / 0 (3 817); MariaDB 10.4.32 Críticas 296 / 0 (1 963); referencia 6/6 (311); SMTP
  21/21 (dos corridas). La aserción de menos en Windows es la comparación exacta que solo se hace en el entorno de
  referencia (`test_la_tolerancia_del_html_solo_acepta_lo_autorizado`).
- Portal, favicon y referencia v1 sin cambios. Punto de control: inventario y propuesta de commit de consolidación en
  el informe de Claude. **El bloque D no se inicia sin la confirmación de Alberto.**

### 19/12/2026: fase 8.0.3, bloques D a I

Alberto hizo el commit de consolidación `6497acd` (45 archivos, árbol limpio; punto de recuperación) y autorizó D a I.

- **D (T-69, T-70):** limitador de solicitudes (5/min por correo+IP, no se reinicia al entrar) y contador de fallos
  (5 permitidos, 6.º bloqueado, se reinicia solo al completar la autenticación, también con 2FA). 429 + `Retry-After` con
  el aviso «Demasiados intentos…» en Login. Claves HMAC-SHA256 por propósito (`ClavesDeLimitador`); sin correo ni IP en
  claro en array, base ni archivos. Concurrencia en MariaDB: 8 procesos × 5 fallos = 40/40 contados.
- **E (T-62):** correos de usuario en minúsculas al guardar; migración que se detiene sin cambios ante conflictos;
  reversión con respaldo externo. Almacenamiento persistente de originales: propuesta, sin implementar.
- **F (P-04):** tiempo de espera SMTP de 10 s; el correo de prueba ya no trata como SMTP un error de programación.
  42/42 escenarios con el servidor controlado (invitación, prueba y recuperación).
- **G (P-02):** `FlujoDeAccesoTest` 8 pruebas; hallazgo H-8.0.3-03 registrado (incompleta, sin corregir).
- **H (P-03):** árbol completo de `a2c5d1a` (md5 del archivo `a59542d3…`), SQLite 34/34, MariaDB 34/34, conflicto 37/37.
- **I (Linux):** SQLite 864 / 0 fallas, Críticas 360 / 0, SMTP 63/63. Windows: pendiente de Alberto.

### 19/12/2026: fase 8.0.3, correcciones de cierre

Alberto aceptó provisionalmente D–I en Linux, decidió la reversión de T-62 y autorizó corregir H-8.0.3-03.

- **H-8.0.3-03:** respuesta neutra «El enlace de restablecimiento no es válido o ha expirado…» para cuenta inexistente
  y token inventado, caducado, usado o de otra cuenta (texto, código, redirección, claves, JSON y cabeceras iguales).
- **T-62:** respaldo completo = recuperación oficial. Probado con datos ficticios: restaurar devuelve el estado inicial
  exacto y pierde los cambios posteriores. `migrate:rollback` da la migración por revertida sin devolver los correos.
- **H-8.0.3-04:** comprobación previa de solo lectura (detector existente vía `tinker`), probada en P-03.
- **H-8.0.3-01:** una falla en SQLite y otra en MariaDB, no capturadas; nueva herramienta `con_evidencias.py`.
- **Concurrencia:** hallazgo H-8.0.3-05 (admisión y conteo no atómicos). **Normalización:** hallazgo H-8.0.3-06.
- **Linux:** SQLite 873 / 0 fallas / 0 incompletas, Críticas 369 / 0, SMTP 63/63, referencia exacta y raster sin
  diferencias, P-03 43/43, 43/43 y 39/39. Windows: pendiente de Alberto.

### 19/12/2026: fase 8.0.3, estabilización

Alberto aceptó el cierre en Linux y autorizó tres correcciones.

- **H-8.0.3-05:** bloqueos por clave (`Cache::lock`, sin bloqueo global ni Redis) en el límite de solicitudes y en el
  contador de fallos de Login. Incrementos 50/50 exactos; ráfagas HTTP de 20: A (contador vacío) máx. 5 y B (un
  intento disponible) máx. 1 en 100/100; C–G (otras cuentas e IP, accesos correctos, 2FA) 50/50.
- **H-8.0.3-08 (nuevo, corregido):** un deadlock de `cache_locks` en MariaDB dio un 500 en 1 de 100 ráfagas; ahora se
  reintenta dentro de la espera.
- **H-8.0.3-06:** el correo de `POST /reset-password` se normaliza antes de buscar la cuenta.
- **T-62:** `down()` lanza una excepción; rollback, reset y refresh conservan el registro.
- **H-8.0.3-07 (nuevo, sin corregir):** los demás limitadores con nombre no tienen admisión atómica.
- **Linux:** SQLite 910 / 0, Críticas 406 / 0, SMTP 63/63, referencia exacta y raster sin diferencias, P-03 51/51,
  51/51 y 39/39. Windows: pendiente de Alberto.

### 20/12/2026: fase 8.0.3, validación final en Windows

Alberto ejecutó GUIA §19.1 completa. La primera corrida de MariaDB tuvo 1 falla en
`LimiteDeInicioDeSesionTest::test_al_vencer_la_ventana_se_puede_volver_a_intentar`: la prueba medía los «59 s» desde
el 6.º intento y no desde el 1.º; en Windows los seis intentos tardan más de 1 s y la ventana ya había vencido. Se
reprodujo en Linux con un retraso artificial y se corrigió fijando el reloj en la prueba (el límite no cambió). Repetida:
406 / 0. Resto: SQLite 910 / 0, incrementos 50/50, SMTP 21 + 42, referencia multientorno 6/6, raster 0 diferencias,
navegador 411 + 9 conocidas (todas las comprobaciones nuevas de T-69, H-8.0.3-03 y H-8.0.3-06 aprobadas).

### 20/12/2026: cierre definitivo de la fase 8.0.3

Alberto aprobó los resultados finales de Linux y Windows y dio por cumplido el alcance de la 8.0.3. Registrada la
incidencia del reloj en `LimiteDeInicioDeSesionTest` (corregida sin cambiar la política; R-87). H-8.0.3-07 se pospone
a la 8.1 con prioridad media. Limpieza: el servidor SMTP controlado seguía en marcha y se detuvo con el archivo
`detener`, que borró sus certificados y claves de prueba; se conservan las evidencias (ignoradas por Git). Inventario
para el commit: 24 modificados y 26 nuevos sobre `6497acd`. El sistema no está autorizado para producción.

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
