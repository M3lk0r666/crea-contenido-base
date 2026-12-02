# Inventario: diseños de Stitch frente al aplicativo real

> Correspondencia entre cada referencia de `docs/redesign-editorial-sand/` y las vistas, los componentes Livewire y los componentes compartidos del código actual de la rama `crea-contenido` (commit `f78f54e`).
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
| `02-app-shell/…expandido_*`, `…contra_do_*`, `03-dashboard/…men_de_perfil_*` | `layouts/admin.blade.php`, `layouts/includes/admin/sidebar.blade.php` (43 colores), `navigation.blade.php` (46), `breadcrumbs.blade.php` (14) | `Buscador`, `Notificaciones` | `x-banner`, `x-wire-notifications`, `x-wire-dialog`, `livewire:ayuda.panel` | Menú lateral de 240 → 260 px, plegado de 64 → 68 px y barra superior de 64 → 52 px. Mismos grupos y elementos. Se quita el `backdrop-blur` del velo. Panel de resultados del buscador y panel de la campana sin diseño | V | M | Lo usan **todas** las pantallas. El plegado y el tema se guardan en `localStorage` antes de pintar: no romper ese script |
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

> **Migrado en la 6.5.6 (01/12/2026).** Página completa (`admin/ayuda/escribir`) y panel lateral (`livewire/ayuda/panel`), sin desenfoque en el velo. La guía (`.documento`) conserva el aspecto del entregable. **Efecto fuera de Cómo escribir:** el panel se monta en el layout, así que se ve migrado desde el editor, el Panel, la estructura y cualquier pantalla (Alt + H). El editor en sí no cambió. El panel sigue a la izquierda (Stitch lo dibuja a la derecha).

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

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| `09-editor/…editor_dividido_*`, `…modo_edici_n_*`, `…modo_vista_previa_*` | `livewire/content/page-editor.blade.php` (497 líneas, 235 colores), `admin/content/editor.blade.php` | `Content\PageEditor` | Índice del documento (cajón por debajo de `xl`), barra de herramientas Markdown, variables, guardado con Ctrl+S, aviso de cambios sin guardar, vista previa en vivo con el estilo del proyecto, ancho escritorio/móvil, barra de estado | El HTML agrega el indicador **«Markdown válido»** y el control de **escala «Auto · 100 %»** de la vista previa. **No existen hoy (N)** | V (+N) | A | La vista previa es un `.documento` con las variables del estilo: **no** debe heredar Editorial Sand. El estado de Alpine `editorMarkdown` (líneas, palabras, `hayCambios`, `salir`) |
| `09-editor/…con_capturas_del_proyecto_*` | `livewire/content/capturas.blade.php` | `Content\Capturas` | Cajón de capturas, insertar, subir y miniaturas | Ninguna funcional | V | M | Las miniaturas necesitan `storage:link` |
| `09-editor/…historial_de_la_p_gina_*` | `livewire/content/historial-pagina.blade.php` | `Content\HistorialPagina` | Versiones, diferencias y restaurar | Ninguna funcional | V | B | El `@php` en línea antes de un bloque rompe la compilación (ya pasó) |
| `09-editor/…notas_de_revisi_n_*` | `livewire/content/comentarios-pagina.blade.php` | `Content\ComentariosPagina` | Notas pendientes y resueltas, agregar y resolver | Ninguna funcional | V | B | — |
| `09-editor/…con_c_mo_escribir_abierto_*` | `livewire/ayuda/panel.blade.php` | `Ayuda\Panel` | El mismo panel de 4.6 | — | V | — | — |
| `00-identidad-visual/editor-dividio-*` | — | — | — | Editor **por bloques**: no existe y no se propone | — | — | Solo como referencia de tono |

### 4.9 Usuarios, roles y permisos

| Stitch | Blade | Livewire | Funciones que hay que conservar | Diferencias | Tipo | Compl. | Riesgos |
|---|---|---|---|---|---|---|---|
| **Sin HTML** (solo `10-…/usuarios-listado.png`) | `admin/users/index.blade.php`, `partials/*` (3) | `Users\Table` | Listado, rol, acciones, alta y edición | Se arma con el patrón de los listados | V | M | La vista todavía usa colores `gray` del diseño anterior (4 en el índice) y **ninguna clase `dark:`**; su modo oscuro hoy depende de `oscuro-puente.css` |
| `10-…/nuevo_usuario_*` | `livewire/users/form.blade.php` | `Users\Form` | Nombre, correo, invitación por correo, rol y proyectos asignados con filtro y contador | Texto de I-08 | V | B | — |
| `10-…/roles_y_permisos_*`, `…nuevo_rol_personalizado_*` | `livewire/roles/permissions.blade.php` (255 líneas, 173 colores) | `Roles\Permissions` | Tarjetas de rol, matriz por módulo, permisos especiales, valores sugeridos, crear y eliminar rol, «Cambios sin guardar» | Ninguna funcional | V | M | `wire:model.live` en las casillas. Permisos tras `role:admin` (pendiente previo, sin tocar) |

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
| `12-…/welcome_completa_claro` | `bienvenida.blade.php` (365 líneas, 134 colores, **0 `dark:`**) | — | Banner de novedades, entrada al portal, «cómo funciona», ejemplo, logo de la empresa | Ninguna funcional | V | M | Es pública y hoy solo existe en claro |
| `12-…/inicio_de_sesi_n_*` | `auth/login.blade.php`, `layouts/guest.blade.php`, `components/authentication-card.blade.php` | Fortify | Correo, contraseña, recordar sesión, «¿Olvidaste tu contraseña?», «Volver al inicio» y el aviso de que las cuentas las da de alta el administrador | Ninguna funcional: ese texto y el enlace **ya existen** (corregido en la 6.1) | V | B | **No** habilitar el registro ni tocar Fortify |
| `12-…/solicitar_restablecimiento_*` | `auth/forgot-password.blade.php` | Fortify | Enviar el enlace | Ninguna funcional | V | B | — |
| `12-…/establecer_nueva_contrase_a_*` | `auth/reset-password.blade.php` | Fortify | Correo, nueva contraseña y confirmación | Ninguna funcional | V | B | — |
| `13-perfil/perfil_e_informaci_n_personal_*` | `profile/show.blade.php`, `profile/update-profile-information-form.blade.php` | Jetstream `UpdateProfileInformationForm` | Foto, nombre y correo | Ninguna funcional | V | M | Usa los componentes de Jetstream (`x-form-section`, `x-input`…): conviene reestilizarlos, no reemplazarlos |
| `12-…/actualizar_contrase_a_*` | `profile/update-password-form.blade.php` | Jetstream `UpdatePasswordForm` | Contraseña actual, nueva y confirmación | Ninguna funcional | V | B | — |
| `12-…/autenticaci_n_de_dos_factores_*` | `profile/two-factor-authentication-form.blade.php` | Jetstream `TwoFactorAuthenticationForm` | Habilitar, QR, confirmar y códigos de recuperación | Ninguna funcional | V | M | Hay estados que dependen de la confirmación de contraseña |
| `13-perfil/sesiones_del_navegador_*` | `profile/logout-other-browser-sessions-form.blade.php` | Jetstream `LogoutOtherBrowserSessionsForm` | Lista de sesiones y cerrar las demás | Ninguna funcional | V | B | — |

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
| Desafío de dos factores al entrar | `auth/two-factor-challenge` | Tarjeta del login |
| Confirmar contraseña | `auth/confirm-password`, `x-confirms-password` | Tarjeta del login / modal chico |
| Verificar correo | `auth/verify-email` | Tarjeta del login |
| Banner de Jetstream | `components/banner` | Alerta en línea (§8.9) |
| Páginas de error 403, 404, 419 y 500 | Laravel por omisión: no hay `resources/views/errors` | Estado vacío. Crear esas vistas sería **N** menor: requiere autorización |

**Sin uso, no se rediseñan:** `auth/register` (registro público deshabilitado en Fortify), `api/*` (la función de API de Jetstream no está activa), `profile/delete-user-form` (la eliminación de cuenta está desactivada en Jetstream), `navigation-menu.blade.php` y `layouts/app.blade.php` (el shell viejo de Jetstream; el perfil ya usa `x-admin-layout`), `components/welcome`, `switchable-team`, `policy`, `terms` y `emails/team-invitation`.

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
| `oscuro-puente.css` | Parche del modo oscuro (263 líneas) | Se **retira** | Al final de la fase 7, cuando ninguna vista dependa de él |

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
