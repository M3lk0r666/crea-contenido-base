# Inventario: diseños de Stitch frente al aplicativo real

> Correspondencia entre cada referencia de `docs/redesign-editorial-sand/` y las vistas, los componentes Livewire y los componentes compartidos del código actual de la rama `crea-contenido` (commit `f78f54e`).
>
> **Estado (17/12/2026):** rediseño visual concluido y aprobado por Alberto. Todas las vistas activas de la matriz quedan con Editorial Sand definitivo; las referencias de Stitch se conservan sin cambios como origen del diseño. Las propuestas de Stitch sin función (T-56) siguen como mejoras futuras.
>
> Fase 6.0, 27/11/2026. Corregido en la 6.1 con lo que se vio al ejecutar el aplicativo: login y «Eliminar cuenta». Las rutas de código son relativas a la raíz del proyecto.

## 1. Qué hay en la carpeta de referencias

**143 archivos:** 87 HTML, 55 PNG y 1 MD. No se renombró, movió ni borró ninguno.

| Carpeta | HTML | PNG | Qué contiene |
|---|---|---|---|
| `00-identidad-visual` | 8 | 0 | Exploración inicial de la identidad. **Superada** por las fases 3.x (ver I-05 en `DESIGN_SYSTEM.md`) |
| `01-design-system` | 0 | 0 | `editorial_sand_design_system.md`, la especificación base |
| `02-app-shell` | 6 | 0 | Shell expandido y plegado, y biblioteca de componentes globales |
| `03-dashboard` | 6 | 5 | Panel: menú expandido, plegado y menú de perfil |
| `04-clientes` | 7 | 9 | Listado, expediente, alta (2 pestañas) y confirmar eliminación |
| `05-proyectos` | 8 | 7 | Expediente, alta (3 de 4 pestañas), duplicar e importar de Word |
| `06-estructura-documental` | 7 | 6 | Estructura expandida y en reordenamiento, modales de sección y página, toasts |
| `07-como-escribir` | 7 | 6 | Guía completa y panel lateral (5 estados) |
| `08-construcciones` | 7 | 4 | Listado, selector de proyecto y modal de construir (3 estados) |
| `09-editor` | 10 | 6 | Editor dividido, edición, vista previa, capturas, historial, notas y ayuda |
| `10-usuarios-y-roles` | 5 | 5 | Roles y permisos, nuevo rol y nuevo usuario |
| `11-configuracion` | 7 | 2 | Empresa, SMTP, almacenamiento, estado del sistema y preferencias |
| `12-welcome-y-autenticacion` | 7 | 3 | Welcome, login, recuperar y restablecer contraseña, y 2 de perfil |
| `13-perfil` | 2 | 1 | Información personal y sesiones del navegador |

**Hallazgos sobre los archivos:**

- **Los 55 PNG son capturas del portal actual** (índigo y slate), no diseños. Sirven como referencia de **qué funciones debe conservar** cada pantalla.
- **Los 87 HTML son el diseño objetivo.** Corresponden a **61 pantallas únicas**:
  - 26 con variante clara y oscura;
  - 33 solo en claro;
  - 2 solo en oscuro (el archivo de toasts junta los dos modos).
- **Todos los HTML** cargan Tailwind, Google Fonts y Remix por CDN (`cdn.tailwindcss.com`, `fonts.googleapis.com`, `cdn.jsdelivr.net`). Son referencia, no código para copiar.
- **No hay archivos duplicados exactos.** Hay **tres variantes del panel** con el mismo contenido (menú expandido, plegado y con menú de perfil): son estados de una sola pantalla, no versiones en conflicto.
- **Referencias faltantes:** los 5 `components/*.html` que cita el documento de diseño (I-04).

## 2. El aplicativo, en cifras

| | Cantidad |
|---|---|
| Vistas Blade | 118 (9 005 líneas) |
| Componentes Livewire propios | 30 (`app/Livewire/**`) |
| Componentes Livewire de Jetstream | 5 de perfil (vistas publicadas en `resources/views/profile`) |
| Tablas de rappasoft | 4 (Clientes, Proyectos, Construcciones, Usuarios) |
| Componentes `x-studio` | 3 (`modal`, `seccion`, `campo`), con unos 75 usos en 11 vistas |
| Componentes heredados de Jetstream (`x-button`, `x-input`…) | 28 archivos en `resources/views/components`; unos 20 en uso, solo en autenticación y perfil |
| Uso de WireUI | 12 `x-wire-button`, 4 `x-wire-modal-card`, 2 `x-wire-toggle`, 1 `x-wire-input`, 1 `x-wire-modal` (dentro de `x-studio.modal`), `x-wire-notifications` y `x-wire-dialog` |
| Clases de color de Tailwind escritas a mano | 3 763 |
| Clases `dark:` | 1 471 |
| Pruebas | 417: 407 pasan y 10 se omiten porque prueban funciones de Jetstream desactivadas (API, registro, verificación de correo y eliminación de cuenta). Resultado real de la 6.1 |

## 3. Cobertura

Se cuentan las **pantallas y modales** del portal que tienen operación propia.

| Cobertura | Cantidad | Cuáles |
|---|---|---|
| **Completa** | 34 | La mayoría de los módulos y los 4 apartados de perfil que tienen diseño. Ver la sección 4 |
| **Parcial** | 2 | **Shell:** falta el panel de resultados del buscador y el de la campana. **Formulario de proyecto:** falta la pestaña «Documento» |
| **Sin referencia** | 11 | Ver la sección 5 (sin contar las 3 piezas que ya figuran como faltantes de las parciales) |
| Fuera de alcance | 4 | Vista previa del entregable, PDF, correos, registro público (deshabilitado) |

**Cobertura sobre las 47 pantallas y modales en alcance:**

- 72 % completa;
- 4 % parcial;
- 23 % sin referencia, todas resolubles con los componentes compartidos.

«Eliminar cuenta» salió del conteo en la 6.1: la función está **desactivada** en Jetstream, y la prueba correspondiente se omite por eso.

**Aparte del conteo:** las 3 pestañas conceptuales de Configuración (almacenamiento, estado del sistema y preferencias) **no existen en el aplicativo**. Son funcionalidad nueva (sección 4.10).

## 4. Matriz de correspondencia

**Leyenda:**

- **Tipo:** V = solo visual; V+ = visual con texto nuevo o un ajuste menor de presentación; N = funcionalidad nueva, **requiere autorización**.
- **Complejidad:** B = baja, M = media, A = alta.
- **Colores a mano:** las clases de color escritas a mano en la vista; sirven para medir el trabajo.

### 4.1 Shell y navegación

> **Migrado en la 6.4 (29/11/2026).** Ver `DESIGN_SYSTEM.md` §14.4 y `PROGRESO.md`. El panel de notificaciones y el de resultados del buscador, que no tenían diseño en Stitch, se resolvieron con `ui-menu`. Sin opciones nuevas: no se agregaron «Nuevo proyecto», «Biblioteca de temas» ni el selector de dos botones de tema de la referencia.

| Stitch | Blade | Livewire | Compartidos | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `02-app-shell/…expandido_*`, `…contra_do_*`, `03-dashboard/…men_de_perfil_*` | `layouts/admin.blade.php`, `layouts/includes/admin/sidebar.blade.php` (43 colores), `navigation.blade.php` (46), `breadcrumbs.blade.php` (14) | `Buscador`, `Notificaciones` | `x-banner`, `x-wire-notifications`, `x-wire-dialog`, `livewire:ayuda.panel` | Menú lateral de 240 → 260 px, plegado de 64 → 68 px y barra superior de 64 → 52 px. Mismos grupos y elementos. Se quita el `backdrop-blur` del velo. Panel de resultados del buscador y panel de la campana sin diseño | V | M | Lo usan **todas** las pantallas. El plegado y el tema se guardan en `localStorage` antes de pintar: no romper ese script. **6.6.7:** una sola definición de navegación (R-55), línea activa, plegado por categorías con menús flotantes y «Doc’s Studio» sin logotipo en la cabecera del menú |
| `02-app-shell/…biblioteca_de_componentes_globales_*` | — | — | Base de todo | Es la fuente de los componentes (`DESIGN_SYSTEM.md` §8) | V | — | — |

### 4.2 Panel

> **Migrado en la 6.5.1 (29/11/2026).** Mismas métricas, datos, pestañas, filtro, acciones, enlaces y permisos. Establece los patrones de módulo de `DESIGN_SYSTEM.md` §14.4.

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `03-dashboard/fase_3.1_dashboard_real_*` (6) | `admin/dashboard.blade.php` (450 líneas, 262 colores) | Ninguno: datos de `ResumenDelPanel` en la ruta | Métricas, avance del contenido, proyectos recientes con pestañas y filtro, acciones rápidas, actividad reciente | Mismo contenido; el saludo va en `display-lg` (Playfair) | V | M | Vista grande y sin componentes: hay que reescribir las clases a mano |

### 4.3 Clientes

> **Migrado en la 6.5.2 (30/11/2026).** Listado, cifras, tabla, formulario de dos pestañas, expediente, entrega en un archivo (`paquete/constructor`, ahora `x-studio.modal`) y confirmación de eliminación. La tabla de proyectos del expediente es del módulo Proyectos: solo cambió su marco (6.5.3).

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `04-clientes/…listado_de_clientes_con_filtros_*` | `admin/clients/index.blade.php`, `partials/*` (6) | `Clients\Table`, `Clients\Resumen` | Buscar, filtro de estado, ordenar, exportar, resumen, acciones | Tarjetas de resumen arriba y franja de filtros | V | M | Tabla de rappasoft: `setAdditionalSelects` y piezas internas del paquete (sección 6) |
| `04-clientes/…nuevo_cliente_datos_*`, `…identidad_de_documentos_*` | `livewire/clients/form.blade.php` | `Clients\Form` | Pestañas «Datos» e «Identidad», logo, slug, estado y notas | Ninguna funcional. Sirve también para **editar** | V | B | El modal de WireUI se teletransporta: el botón que lo abre va en la vista padre |
| `04-clientes/…confirmar_eliminar_cliente_*` | Diálogo `x-wire-dialog` | `Clients\Table` | Confirmar y eliminar en cascada | Modal destructivo con icono | V | B | Reestilizar `x-wire-dialog` afecta **todas** las confirmaciones |
| `04-clientes/…expediente_del_cliente_*` | `admin/clients/show.blade.php` (182 líneas, 107 colores) | `Projects\Table` incrustada, `Paquete\Constructor` | Datos y contacto, notas, cifras, proyectos con pestañas y filtros, «Entregar todo en un archivo» | Ninguna funcional | V | M | `Paquete\Constructor` usa `x-wire-modal-card` sin diseño propio |

### 4.4 Proyectos

> **Migrado en la 6.5.3 (30/11/2026).** Listado (cifras encima de la tabla, como Clientes), tabla de rappasoft con sus 6 celdas (también dentro del expediente del cliente), expediente, formulario de 5 pestañas (Documento, **Equipo**, Apariencia, Variables, Entrega), duplicar (ahora `x-studio.modal`), importar desde Word y confirmación de eliminación en rojo. Funciones posteriores a Stitch conservadas: autor («Creador») y colaboradores en la tabla, pestaña «Equipo» con creadores asignados, «Empezar con contenido de ejemplo» (plantilla de proyecto, solo en el alta) y aviso «sin creadores». El emisor no es un dato del proyecto: se elige en Configuración (`DOS-EMPRESAS-EMISORAS`), así que no aparece en este módulo. El lanzador de construcción solo se integró (6.5.5).

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| **Sin HTML** (solo `05-proyectos/listado-proyectos.png`) | `admin/projects/index.blade.php`, `partials/*` (6) | `Projects\Table`, `Projects\Resumen` | Pestañas por estado, buscar, filtros (cliente, tipo, estado), «Importar de Word», «Nuevo proyecto» y acciones de fila | Se arma con el patrón del listado de clientes | V | M | Tabla de rappasoft |
| `05-proyectos/…nuevo_proyecto_apariencia_*`, `…variables_*`, `…entrega_*` | `livewire/projects/form.blade.php` (285 líneas) | `Projects\Form` | 4 pestañas: Documento, Apariencia, Variables y Entrega. Selector de estilo con miniaturas, tipografía, variables, formato y nombre del archivo | **Falta el HTML de la pestaña «Documento»**, que se deriva de las otras. Las opciones de tipografía del diseño no coinciden con las del código (I-07): se conservan las del código | V | M | `x-selector-estilo` muestra las miniaturas **con los colores de cada estilo**: no recolorearlas |
| `05-proyectos/…expediente_del_proyecto_*` | `admin/projects/show.blade.php` (443 líneas, 286 colores) | `Builds\Launcher`, `Projects\Duplicar`, `Projects\Form` | Tres accesos (contenido, vista previa y entrega), estado del contenido, cifras, páginas sin captura, construcción y entrega | Ninguna funcional | V | A | La vista más cargada de colores después del editor |
| `05-proyectos/…duplicar_documento_*` | `livewire/projects/duplicar.blade.php` | `Projects\Duplicar` | Nombre, cliente y valores de las variables | Hoy usa `x-wire-modal-card` y pasa a `x-studio.modal` | V | B | El modal se teletransporta |
| `05-proyectos/…importar_una_gu_a_de_word_*` | `livewire/import/desde-word.blade.php` | `Import\DesdeWord` | Cliente, creadores, `.docx`, revisión previa e importación | Ninguna funcional | V | M | Tiene estados intermedios (revisión) que no salen en el HTML: diseñarlos con los mismos componentes |

### 4.5 Estructura documental

> **Migrado en la 6.5.4 (01/12/2026).** Pantalla (`livewire/content/structure`), fila de página (`admin/content/partials/pagina`), modales de sección, categoría, página y etiquetas, «Traer páginas» (ahora `x-studio.modal`), menú de la sección, ayuda fija y diálogos de eliminación en rojo. **Compartido con el editor:** `livewire/content/page-form` («Datos» de la barra del editor) se ve migrado también allí. Los demás componentes del editor (`page-editor`, `capturas`, `historial-pagina`, `comentarios-pagina`) no se tocaron. «Cómo escribir» no tiene acceso desde la estructura; se llega por el menú lateral, sin cambios.

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `06-…/estructura_documental_expandida_*`, `…en_reordenamiento_*` | `livewire/content/structure.blade.php` (360 líneas, 194 colores), `admin/content/partials/pagina.blade.php` | `Content\Structure` | Filtros (todas, publicadas, borradores, sin capturas), expandir y colapsar, buscar, arrastrar para reordenar, menús ⋮, barra de ayuda fija | Ninguna funcional | V | A | **SortableJS** depende de `data-ordenable`, `data-padre`, `data-id` y `data-asa`: no tocarlos. El estado de Alpine (plegados, filtros) va en el elemento raíz |
| `06-…/modal_nueva_secci_n_*` | `livewire/content/section-form.blade.php` | `Content\SectionForm` | Nombre, descripción, estado e identificador | Ninguna funcional | V | B | — |
| `06-…/modal_nueva_p_gina_*`, `…modal_datos_de_la_p_gina_*` | `livewire/content/page-form.blade.php` | `Content\PageForm` | Título, resumen, categoría, estado, etiquetas sugeridas, ruta, identificador y plantilla inicial | Ninguna funcional | V | B | — |
| `06-…/biblioteca_de_notificaciones_toast_*` | `x-wire-notifications` en el layout | Todos los que notifican | Toast de éxito, error, aviso e información | Reestilizar WireUI, no reemplazarlo | V | M | Es el marcado de WireUI: se cambian clases y colores, no la estructura (sección 6) |

### 4.6 Cómo escribir

> **Migrado en la 6.5.6 (01/12/2026).** Página completa (`admin/ayuda/escribir`) y panel lateral (`livewire/ayuda/panel`), sin desenfoque en el velo. La guía (`.documento`) conserva el aspecto del entregable. **6.6.8.3:** el contenido de la guía (cajón y página completa) pasa a Editorial Sand con el ámbito `.guia-escritura` (excepción R-60); `.documento` y los entregables no cambian. Sintaxis rápida copia con `window.copiarTexto()` (R-62). El «Copiar enlace» de la página completa sigue con el mecanismo anterior (T-49). **Efecto fuera de Cómo escribir:** el panel se monta en el layout, así que se ve migrado desde el editor, el Panel, la estructura y cualquier pantalla (Alt + H). El editor en sí no cambió. El panel sigue a la izquierda (Stitch lo dibuja a la derecha).

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `07-…/gu_a_completa_*` | `admin/ayuda/escribir.blade.php` (154 líneas) | — (`GuiaDeEscritura`) | Índice fijo con seguimiento del scroll, copiar enlace, abrir como panel y selector en móvil | Ninguna funcional | V | M | El contenido sale de un `.md` renderizado con la clase `.documento`. Ver la regla R-08 |
| `07-…/panel_lateral_*` (5) | `livewire/ayuda/panel.blade.php` (289 líneas, 188 colores) | `Ayuda\Panel` | Apartados por h2, sintaxis rápida, buscador, Alt+H, selector vertical con flechas y Escape | Ninguna funcional | V | M | Panel de 460 px. Escape con `stopPropagation` cuando la lista está abierta |

### 4.7 Construcciones

> **Migrado en la 6.5.5 (01/12/2026).** Listado (cifras encima de la tabla, después del aviso de la cola), aviso de la cola, tabla de rappasoft con sus celdas y pestañas, selector «Nueva construcción», lanzador (ahora `x-studio.modal`, el último que quedaba con `x-wire-modal-card`) y confirmación de eliminación en rojo. El lanzador se abre desde el expediente del proyecto (botón «Construir documento» y `?construir=1`, al que lleva el selector del listado); no tiene otros usos.

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `08-…/listado_general_con_filtros_*`, `…selector_de_proyecto_desplegado_*` | `admin/builds/index.blade.php`, `partials/*` (6) | `Builds\Table`, `Builds\Resumen` | Resumen, pestañas por formato y avisos, filtros (cliente, formato, avisos), diagnóstico, descargar y borrar, «Nueva construcción» | Ninguna funcional | V | M | Tabla de rappasoft. `builds.user_id` y `builds.error` en `setAdditionalSelects` |
| `08-…/construir_documento_con_avisos_*`, `…sin_pendientes_*`, `…en_cola_con_advertencia_*` | `livewire/builds/launcher.blade.php` (223 líneas), `livewire/builds/aviso-de-la-cola.blade.php` | `Builds\Launcher`, `Builds\AvisoDeLaCola` | Resumen, avisos, formatos (HTML, ZIP, PDF, MD), reducir capturas, en cola, aviso del trabajador detenido y construcciones recientes | Hoy usa `x-wire-modal-card` y `x-wire-button`, y pasa a `x-studio.modal` | V | M | **No tocar** `CatalogoDeEstilos` ni el despacho del trabajo. El modal se teletransporta. Nada de `x-wire-select` dentro del modal |

### 4.8 Editor

> **6.6.4.1 (03/12/2026, cerrada sin `iframe`):** la vista previa del editor sigue usando la hoja base con los colores del estilo y ahora se titula «Vista previa del contenido». Alberto decidió **no** incorporar el `iframe` por ahora: la vista previa sirve para revisar la maquetación del contenido y «Ver documento» para la apariencia real del estilo. El análisis queda en `PROGRESO.md` como referencia.
>
> **6.6.6.1, complemento (04/12/2026):** Importar desde Word muestra «(del nombre del archivo)» con el nombre original del documento y no con el del temporal; sin otros cambios visuales.

> **6.6.6.1 (04/12/2026, seguridad):** sin cambios visuales. Capturas, logos de clientes y de configuración, foto de perfil e Importar desde Word validan el contenido real del archivo; los dos componentes cuyos archivos puede rechazar Livewire antes de llegar al servidor (Capturas e Importar desde Word) muestran su aviso de siempre en ese caso.

> **6.6.8.3 (05/12/2026):** Guardar y Ctrl+S guardan el texto del área en ese momento (T-46 resuelto, R-61); sin cambios visuales en el editor. El cajón de Cómo escribir pasa su contenido a Editorial Sand (`.guia-escritura`, R-60) y Sintaxis rápida copia de verdad también en HTTP, con «Copiado» solo si funcionó y un aviso si falla (R-62). La guía dice ahora «da clic en **Insertar**» para las capturas.
>
> **6.6.8.2 (05/12/2026, cierre de la fase 6.6):** sin cambios visuales salvo el aviso de salida, que ahora protege **todas** las salidas del editor (menú lateral abierto y plegado, menús flotantes, migas, buscador, notificaciones, menú de usuario, Perfil, cerrar sesión) con el mismo diálogo y, para Atrás, Adelante, recarga, cierre u otra dirección, con la advertencia nativa del navegador (T-29, R-59). El botón de cada notificación lleva `data-salida`. El textarea lleva `autocomplete="off"` para que Chrome no restaure un texto viejo al volver atrás. **Componentes del editor migrados (fase 6.6):** barra superior, árbol, barra de herramientas, área de escritura, plantillas, avisos, barra de estado, vista previa y su barra, Capturas, Datos de la página, variables, notas de revisión, historial, diálogo de salida y tooltips. Colores sueltos en el editor y sus cajones: **0**, salvo `bg-white` del papel de la vista previa (excepción aprobada en la 6.6.4). Validado de 390 a 3840 px, a 768 y 900 de alto, claro y oscuro, menú abierto y plegado, con nombres largos, página vacía y contenido abundante, sin desborde horizontal.
>
> **6.6.8.1 (05/12/2026):** el aviso de salida del editor (árbol y «Ir a la estructura completa») usa el diálogo propio «Cambios sin guardar» en lugar del `confirm()` nativo (R-57). El shell, el editor, Capturas, notas de revisión, el modal compartido y el panel de Cómo escribir pasan de `title` a `data-tip` con el tooltip de Editorial Sand (R-58, DESIGN_SYSTEM §8.10). Quedan 62 `title` de ayuda en otros módulos (T-45).
>
> **6.6.7 (04/12/2026):** historial migrado (lista de versiones, resumen, diferencias con signo, tachado y texto oculto, vacío) y confirmación antes de restaurar con aviso de cambios sin guardar (T-37, R-56). `historial-pagina.blade.php` pasa de 82 a 0 colores sueltos: **el Editor queda sin colores sueltos** (salvo el papel de la vista previa). Texto de la guía corregido (T-36). En el shell, menú lateral agrupado con una sola definición, plegado por categorías con menús flotantes y la identidad «Doc’s Studio».
>
> **6.6.6 (04/12/2026):** notas de revisión migradas (tarjetas con autor, fecha, estado con texto y acciones visibles; confirmación al borrar, R-52), menú de variables sin desborde con nombres largos y barra de la vista previa con «Maquetación orientativa», el estilo del proyecto y un botón de información (R-51). Datos de la página revisado sin cambios. Sigue el historial (6.6.7).

> **6.6.5 (03/12/2026):** cajón de Capturas migrado (encabezado, buscador, Subir, rejilla, tarjetas, estado vacío, pie y su barra de desplazamiento); acciones Insertar y Eliminar visibles sin pasar el ratón (R-50) y diálogo de eliminar en rojo (R-39). `capturas.blade.php` queda sin colores sueltos. Siguen las notas de revisión (6.6.6) y el historial (6.6.7).

> **6.6.4 (03/12/2026):** vista previa migrada (cabecera, selector de ancho con `ui-segmentado`, marco del portal separado de `article.documento`). `page-editor.blade.php` queda sin colores sueltos; siguen el cajón de capturas, el historial y las notas de revisión.
>
> **6.6.3 (02/12/2026):** barra de herramientas, plantillas, área de escritura, aviso «Hay que revisar» y barra de estado migrados; «Insertar una nota» pasó del árbol a la barra (una sola instancia, T-28). Queda la vista previa (6.6.4) y los modales y cajones (6.6.5 a 6.6.7).
>
> **6.6.2 (02/12/2026):** árbol de navegación migrado (encabezado, buscador, secciones, grupos, páginas, variables y enlace a la estructura). «Insertar una nota» sigue dentro del árbol hasta la 6.6.3 (T-28).
>
> **6.6.1 (02/12/2026):** barra de trabajo, superficies de los tres paneles y velo del cajón migrados. El resto del editor sigue con el diseño anterior hasta las entregas 6.6.2 a 6.6.7. El inventario completo (eventos, estados, contratos, distribución y medidas) está en `PROGRESO.md`. Stitch dibuja modos Edición / Dividido / Vista previa que **no existen**: el aplicativo solo muestra u oculta la vista previa.

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `09-editor/…editor_dividido_*`, `…modo_edici_n_*`, `…modo_vista_previa_*` | `livewire/content/page-editor.blade.php` (497 líneas, 235 colores), `admin/content/editor.blade.php` | `Content\PageEditor` | Índice del documento (cajón por debajo de `xl`), barra de herramientas Markdown, variables, guardado con Ctrl+S, aviso de cambios sin guardar, vista previa en vivo con el estilo del proyecto, ancho escritorio/móvil, barra de estado | El HTML agrega el indicador **«Markdown válido»** y el control de **escala «Auto · 100 %»** de la vista previa. **No existen hoy (N)** | V (+N) | A | La vista previa es un `.documento` con las variables del estilo: **no** debe heredar Editorial Sand. El estado de Alpine `editorMarkdown` (líneas, palabras, `hayCambios`, `salir`) |
| `09-editor/…con_capturas_del_proyecto_*` | `livewire/content/capturas.blade.php` | `Content\Capturas` | Cajón de capturas, insertar, subir y miniaturas | Ninguna funcional | V | M | Las miniaturas necesitan `storage:link` |
| `09-editor/…historial_de_la_p_gina_*` | `livewire/content/historial-pagina.blade.php` | `Content\HistorialPagina` | Versiones, diferencias y restaurar | **6.6.7 ✔:** confirmación antes de restaurar (`confirmarRestaurar`, autorizada) | V | B | El `@php` en línea antes de un bloque rompe la compilación (ya pasó) |
| `09-editor/…notas_de_revisi_n_*` | `livewire/content/comentarios-pagina.blade.php` | `Content\ComentariosPagina` | Notas pendientes y resueltas, agregar y resolver | Ninguna funcional | V | B | — |
| `09-editor/…con_c_mo_escribir_abierto_*` | `livewire/ayuda/panel.blade.php` | `Ayuda\Panel` | El mismo panel de 4.6 | — | V | — | — |
| `00-identidad-visual/editor-dividio-*` | — | — | — | Editor **por bloques**: no existe y no se propone | — | — | Solo como referencia de tono |

### 4.9 Usuarios, roles y permisos

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| **Sin HTML** (solo `10-…/usuarios-listado.png`) | `admin/users/index.blade.php`, `partials/*` (3) | `Users\Table` | Listado, rol, acciones, alta y edición | Se arma con el patrón de los listados | V | M | La vista todavía usa colores `gray` del diseño anterior (4 en el índice) y **ninguna clase `dark:`**; su modo oscuro hoy depende de `oscuro-puente.css` |
| `10-…/nuevo_usuario_*` | `livewire/users/form.blade.php` | `Users\Form` | Nombre, correo, invitación por correo, rol y proyectos asignados con filtro y contador | Texto de I-08 | V | B | — |
| `10-…/roles_y_permisos_*`, `…nuevo_rol_personalizado_*` | `livewire/roles/permissions.blade.php` (255 líneas, 173 colores) | `Roles\Permissions` | Tarjetas de rol, matriz por módulo, permisos especiales, valores sugeridos, crear y eliminar rol, «Cambios sin guardar» | Ninguna funcional | V | M | `wire:model.live` en las casillas. Permisos tras `role:admin` (pendiente previo, sin tocar) |

> **6.7.1 (06/12/2026), Usuarios migrado:** encabezado de módulo (título, nota de registro desactivado, «Roles y permisos» y «Nuevo usuario») y la tabla dentro de `ui-tarjeta`. Columnas sin cambios (Usuario, Correo, Rol, Proyectos, Acciones), con el buscador, el orden, la paginación y «por página» de siempre. **Usuario:** `ui-identidad-persona` con la foto si existe o las iniciales (R-63), nombre que corta en cualquier punto y «Eres tú» como insignia de marca. **Correo:** corta en cualquier punto (un correo largo ensanchaba la tabla y sacaba de la vista las acciones). **Rol:** insignia neutra o de marca con icono y nombre, también para roles personalizados (R-64, T-50). **Proyectos:** insignia numérica o «Todos» para el administrador. **Acciones:** `ui-accion` / `ui-accion-peligro` con `data-tip` y nombre `sr-only`; eliminar con el diálogo de siempre (R-39). **Formulario:** el de la referencia `nuevo_usuario_*` con tokens: secciones A (datos y acceso) y B (rol y proyectos), invitación como tarjeta de opción con `ui-check`, contraseña con `ui-accion` «Mostrar / Ocultar» (`x-bind:data-tip`, `aria-pressed`), tarjetas de rol del patrón de opciones, aviso del administrador `ui-aviso-info`, buscador y contador de proyectos, lista con `barra-discreta` y estado vacío `ui-vacio`; pie con error general, «Cancelar» y el botón principal con `cargando`. Colores sueltos: **0**. `title` nativos: **0**. Sin cambios de comportamiento.

> **6.7.7 (15/12/2026), identidad visual global:** marca `<x-marca>` (símbolo + Doc’s Studio) en el menú lateral abierto y en el celular, símbolo solo con el menú plegado (el botón para desplegar pasa a la barra superior), primera miga «Doc’s Studio», favicon propio, títulos «Sección | Doc’s Studio» en todas las vistas del portal y del acceso, y páginas de error. Welcome y acceso usan `<x-marca variante="palabra">` sin cambio visual.

> **8.0.1 (17/12/2026), cobertura de navegador:** la colección `tests/Navegador/` recorre Welcome, las pantallas de acceso (login, recuperar, restablecer, dos pasos, confirmar, contraseña provisional), Panel, Clientes (lista y ficha), Proyectos (lista y ficha), Estructura documental, Editor (Capturas, Historial, Notas, Cómo escribir), Construcciones, Usuarios, Roles, Configuración, Cómo escribir, Perfil (4 secciones) y las páginas de error. Sin cambios en las vistas.

> **Cierre del rediseño (17/12/2026):** Alberto validó la 7.0 y aprobó el rediseño visual completo. Las vistas activas de esta matriz quedan como referencia definitiva (DESIGN_SYSTEM §16, R-81). Las vistas de funciones apagadas de Jetstream siguen sin migrar a propósito (DESIGN_SYSTEM §15.13).

> **7.0 (16/12/2026), cierre visual:** todas las pantallas activas revisadas en claro y oscuro de 320 a 3840 px. Cambios: identidad de la cuenta en el marco con `livewire/identidad-de-cuenta` (T-63); confirmación de «Quitar foto» en Perfil (T-64); lámina de logotipos en Clientes, Proyectos, Welcome y acceso (T-14); Panel y Configuración con distribución para pantallas anchas (T-15); tooltips `data-tip` en lugar de `title` (T-45); acciones de fila de la estructura sin atenuar; foco de modales, panel de Cómo escribir y Esc por capas (T-13, T-26, T-47); resultado del lanzador a la vista (T-24); historial con segundos (T-44).

> **6.7.6 (15/12/2026), Perfil y avatares:** Perfil rediseñado (ver la tabla de autenticación y perfil) y **un solo avatar de persona** `<x-avatar>` en Perfil, menú lateral, barra superior y la tabla de Usuarios (antes `ui-identidad-persona` neutra; ahora iniciales en `primary-soft`, como Stitch). T-52 resuelto.

> **6.7.1.1 (06/12/2026), Super Admin:** en el listado, la cuenta protegida sale con la insignia «Super Admin» y el candado con tooltip; sus acciones son las que la política permite (otros administradores: ninguna; ella misma: «Editar», nunca «Eliminar»). El formulario, al editarla, muestra el aviso de cuenta protegida en lugar de rol y proyectos y no ofrece contraseña. El rol `super-admin` no aparece entre las tarjetas de rol. La ayuda de la contraseña avisa que la que teclea un administrador es provisional. **Pantalla nueva:** `auth/establecer-contrasena.blade.php` (controlador `Auth\EstablecerContrasenaController`, rutas `password.provisional` y `password.provisional.actualizar`), sin referencia de Stitch; patrón en DESIGN_SYSTEM §8.5.1. Para la 6.7.5 (autenticación).

> **6.7.2 (07/12/2026), Roles y permisos migrado:** `livewire/roles/permissions.blade.php` pasa de 173 colores sueltos y 1 `title` a **0 y 0** (solo tokens `--ui-*`). Mismas funciones que el PNG del estado actual (tarjetas de rol, matriz, especiales, valores sugeridos, crear, eliminar, cambios sin guardar) más la tarjeta informativa de la cuenta Super Admin (R-71). `App\Livewire\Roles\Permissions` solo cambia en presentación: el diálogo de eliminar (R-39) y el dato `cuentaProtegida` para mostrarla. Textos de T-53 corregidos también en `livewire/users/form.blade.php` y `Users\Form`. Ver DESIGN_SYSTEM §8.5.2.

> **6.7.3 (07/12/2026), Configuración migrada:** `livewire/settings/form.blade.php` pasa de 158 colores sueltos a **0** (solo tokens `--ui-*`), sin `title`. Mismas funciones que el PNG del estado actual (empresas emisoras, logotipos, correo SMTP, prueba) más «Descartar selección», la confirmación al quitar un logotipo y el resultado de la prueba en la pantalla. `App\Livewire\Settings\Form` cambia solo en presentación: `confirmarQuitarLogo`, `resultadoPrueba` (y su clasificación), textos de la notificación de guardado y datos de estado para la vista (`correoListo`, `correoGuardadoActivo`, `claveIlegible`). Ver DESIGN_SYSTEM §8.5.3.

> **6.7.3.1 (08/12/2026), seguridad SMTP:** misma vista, 0 colores sueltos y 0 `title`. Cambian los textos del modo de cifrado, aparece el estado «Envío cancelado por seguridad» y el detalle técnico pasa a datos estructurados. Nuevos servicios `App\Services\Correo\SeguridadDelTransporte` y `DiagnosticoDeCorreo`; `Users\Form::invitar()` ya no muestra el mensaje del transporte. Ver DESIGN_SYSTEM §8.5.3 y R-73.

> **6.7.3.1a (08/12/2026), T-57:** sin cambios en la vista (0 colores sueltos, 0 `title`). Nuevos `App\Services\Correo\Transporte\TransporteSmtpCifrado` y `FabricaDeTransporteSmtp`; categorías nuevas en `DiagnosticoDeCorreo` (cifrado no establecido, saludo rechazado). R-74.

### 4.10 Configuración

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `11-…/configuraci_n_empresa_*` | `livewire/settings/form.blade.php` (305 líneas) | `Settings\Form` | Datos de la empresa, logo y pie del documento | El HTML agrega una **vista previa referencial del pie del documento** (V+, solo maqueta estática) | V+ | B | — |
| `11-…/configuraci_n_correo_smtp_*` | Mismo componente | `Settings\Form` | Correo encendido o apagado, servidor, puerto, cifrado, cuenta, contraseña, remitente y probar | Ninguna funcional | V | B | La contraseña nunca se vuelve a mostrar |
| `11-…/configuraci_n_almacenamiento_claro` | — | — | — | **Pestaña nueva** (el propio HTML dice «Propuesta conceptual»): uso de disco por categoría | **N** | M | Requiere medir el disco |
| `11-…/configuraci_n_estado_del_sistema_claro` | — | — | — | **Pestaña nueva**: estado de la aplicación, la cola, el correo y el almacenamiento, y resumen del entorno | **N** | M | Expone variables de entorno: revisar qué se muestra |
| `11-…/configuraci_n_preferencias_de_documentos_claro` | — | — | — | **Pestaña nueva**: formato predeterminado, reducir capturas y **apariencia clara u oscura del documento entregado** | **N** | A | La «apariencia inicial» tocaría el entregable, que está **fuera de alcance** (regla R-08) |

### 4.11 Welcome, autenticación y perfil

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `12-…/welcome_completa_claro` | `bienvenida.blade.php` ✔ **rehecho en la 6.7.4** (tokens `ui-*`, claro y oscuro, 0 colores sueltos; antes 365 líneas, 134 colores, 0 `dark:`) y la ruta `/` (solo `empresa` y `logo`) | — | Entrada al portal («Iniciar sesión» o «Ir al panel»), «qué incluye», «cómo funciona», el entregable, logotipo y nombre de la empresa emisora. **Se retiró** la franja «Nuevo» y la maqueta con datos de un cliente; se añadieron el selector de tema y las capas de apariencia | Marca Doc’s Studio en lugar de «Creador-Contenido»; textos de Stitch corregidos («Temas por documento» → estilos documentales) | V | M | ~~Login aún no lee `portal-tema`~~ (resuelto en 6.7.5). `components/welcome` sin uso (T-59) |
| `12-…/inicio_de_sesi_n_*` | `auth/login.blade.php`, `layouts/guest.blade.php`, `components/authentication-card.blade.php` ✔ **rehechos en la 6.7.5** (panel editorial 45/55, marca Doc’s Studio, frase del catálogo, tema `portal-tema`, `components/acceso/*`) | Fortify | Correo, contraseña, recordar sesión, «¿Olvidaste tu contraseña?», «Volver al inicio» y el aviso de que las cuentas las da de alta el administrador. **8.0.3 (T-69):** con el límite alcanzado, la misma vista responde 429 con `x-acceso.aviso` de error «Demasiados intentos de inicio de sesión…» (`data-bloqueo`) | Ninguna funcional: ese texto y el enlace **ya existen** (corregido en la 6.1) | V | B | **No** habilitar el registro ni tocar Fortify |
| `12-…/solicitar_restablecimiento_*` | `auth/forgot-password.blade.php` ✔ 6.7.5; **6.7.5.1:** aviso neutro (info) y aviso de límite (429) | Fortify (vista) + `SolicitudDeRecuperacionController` (POST, 6.7.5.1) | Enviar el enlace | Ninguna funcional | V | B | T-60a y T-60b resueltos en la 6.7.5.1; T-60c (tiempos) pendiente |
| `12-…/establecer_nueva_contrase_a_*` | `auth/reset-password.blade.php` ✔ 6.7.5; **6.7.5.1:** aviso de límite (10/min por IP); **8.0.3 (H-8.0.3-03):** un enlace que no sirve muestra en `x-acceso.errores` «El enlace de restablecimiento no es válido o ha expirado. Solicita uno nuevo para continuar.», con o sin cuenta | Fortify | Correo, nueva contraseña y confirmación | Ninguna funcional | V | B | — |
| `13-perfil/perfil_e_informaci_n_personal_*` | `profile/show.blade.php`, `profile/update-profile-information-form.blade.php` ✔ **6.7.6** (navegación interna, `x-perfil.tarjeta`, `<x-avatar>`) | Jetstream `UpdateProfileInformationForm` | Foto, nombre y correo | Ninguna funcional | V | M | Mismos campos, acciones y validaciones. T-52 resuelto; T-63 y T-64 registrados |
| `12-…/actualizar_contrase_a_*` | `profile/update-password-form.blade.php` ✔ 6.7.6 (`x-acceso.campo` con mostrar u ocultar) | Jetstream `UpdatePasswordForm` | Contraseña actual, nueva y confirmación | Ninguna funcional | V | B | — |
| `12-…/autenticaci_n_de_dos_factores_*` | `profile/two-factor-authentication-form.blade.php` ✔ 6.7.6 (estados con insignia, QR en lámina clara) | Jetstream `TwoFactorAuthenticationForm` | Habilitar, QR, confirmar y códigos de recuperación | Ninguna funcional | V | M | Cada acción sigue detrás de `x-confirms-password` |
| `13-perfil/sesiones_del_navegador_*` | `profile/logout-other-browser-sessions-form.blade.php` ✔ 6.7.6 | Jetstream `LogoutOtherBrowserSessionsForm` | Lista de sesiones y cerrar las demás | Ninguna funcional | V | B | Solo con `SESSION_DRIVER=database` |
| — | `auth/establecer-contrasena.blade.php` ✔ integrada en la composición de acceso en la 6.7.5 | — (controlador propio, sin Livewire) | Contraseña actual, nueva y confirmación; vencimiento; «Cerrar sesión» | Sin «Volver al inicio» ni enlaces al portal | V | B | Middleware `CambioDeContrasenaObligatorio` sin cambios |

## 5. Módulos sin referencia visual específica

Todos se pueden adaptar con los componentes compartidos. **Ninguno necesita un diseño nuevo de Stitch.**

| Módulo | Blade / Livewire | Con qué se resuelve |
|---|---|---|
| Listado de proyectos | `admin/projects/index`, `Projects\Table` | Patrón del listado de clientes (tabla, pestañas, resumen) |
| Pestaña «Documento» del proyecto | `livewire/projects/form` | `x-studio.modal` + `x-studio.seccion` + `x-studio.campo`, como las otras pestañas |
| Listado de usuarios | `admin/users/index`, `Users\Table` | Patrón de los listados |
| Modal de categoría | `Content\CategoryForm` | Patrón de «Nueva sección» |
| Modal de etiquetas | `Content\Etiquetas` | `x-studio.modal` + insignias |
| Traer páginas | `Content\TraerPaginas` (hoy `x-wire-modal-card`) | `x-studio.modal` + lista con casillas |
| Entregar todo en un archivo (paquete) | `Paquete\Constructor` (hoy `x-wire-modal-card`) | `x-studio.modal` + tarjetas con radios, igual que el modal de construir |
| Panel de la campana | `Notificaciones` | Menú desplegable (§8.8) + elementos tipo «actividad reciente» del panel |
| Resultados del buscador global | `Buscador` | Menú desplegable con grupos (clientes, proyectos, páginas) |
| Desafío de dos factores al entrar | `auth/two-factor-challenge` | ✔ 6.7.5: composición de acceso, un solo campo con cambio a código de recuperación |
| Confirmar contraseña | `auth/confirm-password`, `x-confirms-password` | ✔ 6.7.5 la página (composición de acceso); ✔ 6.7.6 el modal `x-confirms-password` (con `dialog-modal` y `modal` de Jetstream, aspecto de `x-studio.modal`) |
| Verificar correo | `auth/verify-email` | **Inactiva** (Fortify sin `emailVerification`, sin ruta): no se tocó en la 6.7.5 |
| Banner de Jetstream | `components/banner` ✔ **7.0:** tokens semánticos, icono, «Cerrar aviso», al principio del contenido | Alerta en línea (§8.9) |
| Páginas de error 403, 404, 419, 429, 500 y 503 (+ 4xx/5xx) | ✔ **6.7.7:** `resources/views/errors/*` con `errors/plantilla` (antes, las de Laravel en inglés) | Marca, código, mensaje y «Ir al inicio» / «Volver» (DESIGN_SYSTEM §8.11). Sin base de datos ni sesión; JSON intacto |

**Sin uso, no se rediseñan:** `auth/register` (registro público deshabilitado en Fortify), `api/*` (la función de API de Jetstream no está activa), `profile/delete-user-form` (la eliminación de cuenta está desactivada en Jetstream), `navigation-menu.blade.php` y `layouts/app.blade.php` (el shell viejo de Jetstream; el perfil ya usa `x-admin-layout`), `components/welcome`, `switchable-team`, `policy`, `terms` y `emails/team-invitation`.

> **7.0 (16/12/2026), T-59:** se **retiraron** `navigation-menu.blade.php`, `layouts/app.blade.php` (y su clase `App\View\Components\AppLayout`), `components/welcome`, `application-logo`, `application-mark`, `nav-link`, `responsive-nav-link`, `dropdown`, `dropdown-link` y `switchable-team`, tras comprobar que nada los usa. Se **conservan** (no se muestran; los usaría Jetstream si una función se activara): `auth/register`, `auth/verify-email`, `api/*`, `profile/delete-user-form`, `policy`, `terms`, `emails/team-invitation` y sus componentes (DESIGN_SYSTEM §15.13).

## 6. Componentes y piezas que se pueden centralizar

> **Estado al cerrar la 6.3 (29/11/2026):** paleta, tipografía y WireUI (6.2) ✔; `x-studio.*` ✔; tablas (trait + CSS acotado a `.ui-tabla`, sin publicar vistas) ✔; toasts y diálogo ✔; acciones de fila (ahora `.ui-accion`) ✔; rayado y barras ✔; `x-button` ampliado con `variante` ✔. Los demás componentes de Jetstream **se dejaron igual** a propósito: solo los usan autenticación y perfil, que no se tocan hasta la 6.7 (ver `PROGRESO.md`, sesión del 29/11). `.accion-fila*` quedó sin uso.

| Pieza | Hoy | Centralizable | Cómo |
|---|---|---|---|
| Paleta claro / oscuro | Escrita a mano en cada vista | **Sí** | Variables CSS + colores semánticos en `tailwind.config.js` (fase 6.2) |
| Tipografía | Inter local | **Sí** | `fontFamily` y `fontSize` con los tokens de §3 |
| Colores de WireUI | Preset: `primary` = índigo, `secondary` = slate | **Sí** | Apuntar el preset a una rampa de `primary` y `secondary` a partir de las variables |
| `x-studio.modal`, `x-studio.seccion`, `x-studio.campo` | Un archivo cada uno | **Sí** | Se reestilizan una vez y alcanzan a unos 75 usos en 11 vistas |
| Tablas de rappasoft: encabezado, filas, buscador, «por página», píldoras | Trait `EstiloDeTabla` | **Sí** | Cambiar las clases del trait |
| Tablas de rappasoft: menú de filtros, selector de columnas, paginación, acciones masivas, barra de herramientas | 77 vistas del paquete (378 clases `gray` / `indigo` / `blue`) | **Parcial** | Publicar **solo** las vistas necesarias (`php artisan vendor:publish --tag=livewire-tables-views`) o anular con CSS. Ver el riesgo T-03 |
| Toasts y diálogos de WireUI | Marcado de WireUI | **Parcial** | Colores vía preset y algo de CSS; la estructura queda igual |
| Componentes de Jetstream (`x-button`, `x-input`, `x-label`, `x-form-section`, `x-action-section`, `x-dialog-modal`…) | 20 archivos en uso (13 todavía con `gray`) | **Sí** | Reestilizar esos archivos: alcanzan a autenticación y perfil completos |
| Clases `.accion-fila*` (app.css) | `@apply` en azul | **Sí** | Pasarlas a tokens |
| Rayado de filas de rappasoft y barras de desplazamiento (app.css) | `rgb(...)` fijos | **Sí** | Pasarlas a tokens |
| Vistas de módulo (panel, expedientes, estructura, editor…) | Clases a mano | **No** | Migración individual, vista por vista |
| `oscuro-puente.css` | Parche del modo oscuro (263 líneas) | ✔ **Retirado en la 7.0** | Sus tres reglas vigentes (`color-scheme` y el papel de `.documento`) pasaron a `app.css` |

## 7. Dependencias entre módulos

```
Tokens (6.2) ─┬─> Componentes compartidos (6.3) ─┬─> Shell (6.4) ─┬─> Panel y módulos (6.5)
              │   x-studio, Jetstream, WireUI,   │               ├─> Editor (6.6)
              │   EstiloDeTabla, rappasoft       │               └─> Admin, configuración, auth, perfil (6.7)
              └─> app.css (.accion-fila, filas, barras)
Estructura documental ──> Editor   (comparten el modal de datos de la página y el índice)
Cómo escribir (panel) ──> Editor y layout   (el panel se monta en el layout)
Construcciones (launcher) ──> Expediente del proyecto y Construcciones
Selector de estilo ──> Formulario de proyecto   (miniaturas con los colores del estilo: no tocar)
```

## 8. Orden recomendado

1. Panel y el listado de clientes. Son los más vistos y validan juntos la tabla, las tarjetas y las métricas.
2. Expediente del cliente.
3. Proyectos: el listado, el formulario y el expediente.
4. Estructura documental y sus modales.
5. Construcciones: el listado y el lanzador.
6. Cómo escribir: la página y el panel.
7. Editor: el último de los operativos, por ser el más delicado.
8. Usuarios, roles y configuración.
9. Welcome, autenticación y perfil.

El detalle por fases está en `PLAN_IMPLEMENTACION.md`.
