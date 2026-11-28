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
| **Fase en curso** | 6.2 terminada. **Esperando la validación de Alberto.** La 6.3 no está autorizada |
| **Rama** | `crea-contenido` |
| **Último commit** | `f78f54e` «proyecto creador de contenido version_1» (hecho por Alberto). Los cambios de la 6.2 están **sin commit** |
| **Pruebas** | Antes: 407 pasan, 10 se omiten · Después: 407 pasan, 10 se omiten |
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
| D-06 | Encabezados de tabla en mayúsculas de oración | ✔ | Se aplica en la 6.3 (`EstiloDeTabla`) |
| D-07 | Botones y campos de 36 px, con variantes compactas | ✔ como token | `h-ui-control` |
| D-08 | `border-strong` | ✔ | `ui-border-strong` (claro `#8F8778`, oscuro `#736B5E`) |
| D-09 | Área de trabajo fluida; topes de lectura solo donde tengan sentido | ✔ | Se aplica en la 6.4 |
| D-10 | Retirar Line Awesome si no tiene dependencias | ✔ retirado | `layouts/admin.blade.php` |
| D-11 | Publicar solo las vistas indispensables de rappasoft | ✔ | Se aplica en la 6.3 |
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

- **T-09.** `oscuro-puente.css` repinta en oscuro todo `input`/`select`/`textarea` sin `bg-transparent`, y le gana a `bg-ui-surface`. Se resuelve sin tocar el puente (ver la regla R-27).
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

## Vistas de rappasoft publicadas

Ninguna todavía (regla R-20).

## Excepciones deliberadas a «sin colores sueltos»

- Miniaturas del selector de estilo y vistas previas del documento: conservan los colores de cada estilo (regla R-08).
