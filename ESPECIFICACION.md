# Creador de Contenidos — especificación y plan de construcción

> Sistema web (Laravel) para que un administrador diseñe manuales, guías paso a paso y tutoriales para distintos clientes y tecnologías, los visualice en vivo y, al final, **construya un entregable autocontenido** (HTML único + ZIP) que el cliente abre con doble clic, sin instalar nada.
>
> Punto de partida: el prototipo "Guía de Administración de Telefonía" (carpeta `GuiaTelefonia/`: contenido en Markdown + `construir.py` + `motor/plantilla.html`). Este sistema es la generalización de ese prototipo.

---

## 1. Qué se quiere lograr

| Hoy (prototipo) | Mañana (sistema) |
|---|---|
| Un cliente (UACM), una guía | N clientes, N proyectos por cliente |
| Contenido en archivos `.md` editados a mano | Contenido en base de datos, editado desde el navegador |
| Imágenes copiadas a carpetas | Imágenes subidas desde el editor, con orden y vista previa |
| Colores y logos fijos en la plantilla | **Tema por cliente** (colores, logos, tipografía, pie) |
| Revisión: generar y abrir el HTML | **Vista previa en vivo** idéntica al entregable |
| `construir.bat` (requiere Python) | Botón **Construir** → HTML + ZIP descargable, con historial de versiones |
| Un solo tipo de documento | Tipos: manual, guía de procedimientos, tutorial, guía rápida… |

**Lo que NO cambia:** el entregable sigue siendo un HTML autocontenido (texto, imágenes, PDFs y diseño adentro), que funciona offline en cualquier navegador y en celular. El cliente nunca toca Laravel.

---

## 2. Decisiones de diseño (propuestas)

### 2.1 Un solo motor de render para vista previa y entregable
El punto más importante. El prototipo renderiza Markdown **en el navegador** (marked.js) dentro del HTML final. En el sistema conviene renderizar **en el servidor** (PHP, `league/commonmark`) y usar **la misma salida HTML** para:
- la vista previa dentro del administrador, y
- el archivo entregable.

Ventajas: lo que se ve es exactamente lo que se entrega; el HTML final ya no necesita marked.js; el buscador del entregable indexa texto ya limpio.

### 2.2 El contenido se sigue escribiendo en Markdown
- El equipo ya tiene contenido en ese formato y la sintaxis del LEEME sigue valiendo (`![captura](...)` + pasos, `> **Importante:**`, tablas, enlaces `#seccion/id`).
- El editor web es Markdown con barra de herramientas y **vista previa al lado** (split). Se pueden agregar botones de "insertar captura", "insertar nota", "insertar enlace a procedimiento".
- Importar el proyecto actual (`GuiaTelefonia/`) es trivial: un comando `artisan` lee `guia.txt`, `_plataforma.txt`, los `.md` y las imágenes.
- Un editor por bloques (Editor.js / Tiptap) queda como mejora futura opcional; no bloquea nada.

### 2.3 Jerarquía de contenido
```
Cliente (UACM, …)
└── Proyecto / Documento  (Guía de Administración de Telefonía)   ← lo que se construye y entrega
    ├── Tema (colores, logos, pie)            ← heredado del cliente, se puede sobreescribir
    ├── Sección (Zoom Phone, PBX Grandstream, Uso de teléfonos)   ← "plataforma" del prototipo
    │   ├── estado: activa / en preparación, frecuentes, placeholder del buscador
    │   └── Categoría (Usuarios, Teléfonos y aprovisionamiento…)   ← orden definido
    │       └── Procedimiento / Página          ← título, ruta en el portal, resumen, etiquetas,
    │           ├── cuerpo Markdown                 estado (borrador/publicado), orden
    │           ├── imágenes (galería propia)
    │           └── adjuntos (PDF descargable)
    └── Construcciones (builds)                ← historial: versión, fecha, quién, HTML, ZIP
```
Los **tipos de documento** (manual, guía de pasos, tutorial, guía rápida) se modelan como una **plantilla de estructura** (qué secciones/encabezados sugiere al crear una página) y un **layout de salida** (misma base, variantes). No son tablas distintas.

### 2.4 Tema por cliente
Tokens, no CSS libre: `color_primario`, `color_secundario`, `color_acento`, `logo_izquierdo`, `logo_derecho`, `tipografía`, `pie_de_pagina`, `favicon`. La plantilla del entregable usa variables CSS (`--naranja`, `--guinda`… pasan a `--primario`, `--secundario`). El administrador ve el tema aplicado en la vista previa de inmediato.

### 2.5 Construcción (build)
Dos **modos de salida**, elegibles por proyecto al construir:

| Modo | Qué se entrega | Cuándo conviene |
|---|---|---|
| **Autocontenido** | Un solo `.html` con imágenes y PDFs incrustados (como el prototipo) | Documentos chicos/medianos; se manda por correo o USB sin riesgo de perder archivos |
| **HTML + carpeta** | ZIP con `index.html` + `imagenes/` + `documentos/` (rutas relativas) | Documentos grandes; el HTML pesa poco y las imágenes se cargan desde su carpeta |

Ambos modos usan la misma plantilla y el mismo HTML ya renderizado; solo cambia si la imagen va como `data:` o como `imagenes/archivo.png`. El modo "HTML + carpeta" funciona con `file://` porque los navegadores sí cargan `<img src="imagenes/...">` relativo; lo que **no** funciona con `file://` es que la página lea archivos `.md` o `.json` externos en tiempo de ejecución (Chrome y Edge lo bloquean), por eso el contenido siempre va dentro del HTML.

**Compresión de imágenes** (opcional, por proyecto o por página): ancho máximo (p. ej. 1600 px) y recodificación a JPG/WebP con calidad configurable; las capturas con texto fino pueden marcarse "sin comprimir". El original siempre se conserva en el servidor.

Portar `construir.py` a un servicio PHP `BuildService`:
1. Carga proyecto → secciones → categorías → páginas (publicadas, o incluir borradores si se pide).
2. Renderiza Markdown → HTML (commonmark + extensiones propias: tarjeta captura+pasos, notas de colores, enlaces internos, iconos en línea).
3. Valida: imágenes faltantes, enlaces internos rotos, ids repetidos, categorías vacías → **reporte de avisos** antes de generar.
4. Según el modo: incrusta imágenes y PDFs (base64) o los copia a `imagenes/` y `documentos/` con rutas relativas; aplica compresión si está activa.
5. Inyecta JSON + CSS del tema en la plantilla y guarda `storage/builds/{proyecto}/{version}/` (`.html` y `.zip`; en modo carpeta el ZIP incluye `index.html`, `imagenes/`, `documentos/` y un LEEME del cliente).
6. Registra la construcción (versión, tamaño, avisos, usuario) y ofrece descarga.
Se ejecuta en **cola** (queue) para proyectos grandes, con barra de progreso.

### 2.6 Vista previa
Una ruta `/preview/{proyecto}` que sirve **la misma plantilla** del entregable, pero leyendo de la base de datos (imágenes por URL, no base64) y con un banner "VISTA PREVIA — borradores visibles". Desde el editor de una página, un botón "Ver en el documento" abre la vista previa posicionada en esa página. Opcional: **enlace de revisión** temporal para que el cliente revise antes de la entrega.

---

## 3. Stack y paquetes propuestos

Base: **Laravel 12 · PHP 8.2 · MariaDB · Apache** (entorno actual). Todo gratuito/open source.

| Necesidad | Propuesta | Alternativa |
|---|---|---|
| Interfaz de administración | **Livewire 3 + WireUI + Tailwind** (lo que ya trae el proyecto base; los CRUD se escriben a mano como hasta ahora) | Filament solo si en la auditoría se ve que ahorra trabajo sin chocar con WireUI |
| Markdown → HTML | `league/commonmark` (GFM, front matter, extensiones propias) | — |
| Editor Markdown | EasyMDE o CodeMirror 6 (ligero, con toolbar) | Tiptap/Editor.js (bloques) a futuro |
| Imágenes y adjuntos | `spatie/laravel-medialibrary` (conversiones, orden, colecciones) + `intervention/image` | Storage nativo |
| Roles y permisos | `spatie/laravel-permission` | Gates nativos si solo hay 1–2 roles |
| Orden drag & drop | SortableJS + Livewire | `spatie/eloquent-sortable` |
| ZIP | `ZipArchive` (PHP nativo) | — |
| Auditoría de cambios | `spatie/laravel-activitylog` | — |
| Respaldo | `spatie/laravel-backup` (opcional) | — |
| Pruebas | Pest + factories + seeders | PHPUnit |

> El proyecto base ya usa Livewire + WireUI con CRUD propios; se respeta ese estilo. La auditoría (§6) confirma versiones y qué más se puede reutilizar.

---

## 4. Modelo de datos (borrador)

```
users                  id, name, email, password, role
clients                id, name, slug, contact, notes, is_active
themes                 id, client_id (nullable=tema global), name, primary, secondary, accent,
                       font, logo_left_path, logo_right_path, favicon_path, footer_text
projects               id, client_id, theme_id (nullable → usa el del cliente), name, slug, type
                       (manual|guia|tutorial|referencia), subtitle, version, output_filename,
                       status (en_edicion|listo|entregado), settings(json)
sections               id, project_id, name, slug, description, status (activa|preparacion),
                       search_placeholder, order
categories             id, section_id, name, slug, order
pages                  id, section_id, category_id, slug, title, short_title, portal_path,
                       summary, tags, body_md, body_html (cache), status (borrador|publicado),
                       order, updated_by, reviewed_at
section_featured       section_id, page_id, order          (tareas "frecuentes")
media                  (medialibrary) — colecciones: pages.images, pages.attachments,
                       themes.logos
page_links             page_id, target_page_id             (para detectar enlaces rotos)
builds                 id, project_id, version, user_id, html_path, zip_path, size_bytes,
                       warnings(json), include_drafts, created_at
page_templates         id, type, name, body_md (esqueleto: "Antes de empezar / Pasos / Verificar")
activity_log           (spatie)
```
Reglas: `slug` único por sección (es el identificador de los enlaces `#seccion/slug`); borrar una página avisa qué páginas la enlazan; cambiar un slug actualiza los enlaces en `body_md` de las demás.

---

## 5. Fases de construcción

Cada fase termina con: migraciones + seeders de prueba + pruebas Pest básicas + checklist manual. No se pasa a la siguiente sin que la anterior esté usable.

### Fase 0 — Auditoría del proyecto base y cimientos
- Revisar el proyecto Laravel base (ver §6) y decidir qué se conserva.
- Confirmar stack (Livewire 3 + WireUI + Tailwind del proyecto base), estructura de carpetas (`app/Domain/Content`, `app/Services/Build`).
- `.env` de desarrollo, base de datos, Storage `public`, colas (`database` driver basta).
- **Seeder:** usuario administrador (`admin@local.test / password`) y un usuario editor.
- **Entregable:** login funcionando, layout del panel vacío, README de instalación.

### Fase 1 — Clientes, proyectos y usuarios
- CRUD Clientes · CRUD Proyectos (tipo, versión, nombre de archivo de salida, modo de salida) · CRUD Usuarios y roles (**admin**: todo; **creador**: contenido de los proyectos que tenga asignados). Los clientes **no** tienen acceso al sistema: solo reciben el entregable.
- **Seeder:** cliente "UACM" con proyecto "Guía de Administración de Telefonía"; cliente "Demo S.A." con proyecto vacío.
- **Entregable:** navegar Cliente → Proyecto.

### Fase 2 — Estructura de contenido y editor
- Secciones, categorías, páginas con orden drag & drop.
- Editor Markdown con vista previa lateral, barra de botones (captura, nota, enlace interno, tabla, pasos).
- Subida de imágenes por arrastre al editor (inserta `![](media:ID)` o ruta); galería de la página; adjuntos PDF.
- Servicio `MarkdownRenderer` con las extensiones del prototipo (tarjeta captura+pasos, notas, enlaces internos, iconos, tablas con scroll).
- **Comando `content:import-folder {ruta}`** que importa el proyecto `GuiaTelefonia/` tal cual (guia.txt, _plataforma.txt, .md, imágenes, documentos). Sirve como seeder real.
- **Seeder:** importar una copia reducida (3–4 páginas por sección) para pruebas.
- **Entregable:** escribir una página nueva con capturas y verla renderizada.

### Fase 3 — Vista previa del documento completo
- Ruta `/preview/{proyecto}` con la plantilla del entregable leyendo de BD (menú, buscador, tarjetas, A−/A+, modo móvil).
- Banner de vista previa, filtro "ver borradores", botón "Ver en el documento" desde el editor.
- Enlace de revisión con token y caducidad (opcional).
- **Entregable:** el documento navegable en el navegador, idéntico al prototipo actual.

### Fase 4 — Temas y marca por cliente
- CRUD Temas (tokens de color, logos, tipografía, pie); tema por cliente con sobreescritura por proyecto.
- Plantilla basada en variables CSS; previsualización instantánea del tema con un proyecto de ejemplo.
- **Seeder:** tema "Netjer + UACM" (naranja #FF7F00 / guinda #A31F36) y tema "Demo" (azul/gris).
- **Entregable:** el mismo contenido con dos temas distintos.

### Fase 5 — Construcción y entrega
- `BuildService` (§2.5) en cola con progreso; validaciones y reporte de avisos **antes** de construir.
- Opciones: modo de salida (autocontenido / HTML + carpeta), incluir borradores, compresión de imágenes (ancho máx., calidad, excepciones por página), LEEME del cliente.
- Historial de construcciones por proyecto: descargar, comparar tamaño/avisos, marcar como "entregada".
- **Prueba de aceptación:** abrir el HTML generado con `file://` en Edge/Chrome/Firefox y en celular; buscador, descargas de PDF, imágenes, A−/A+.
- **Entregable:** botón Construir → ZIP descargable equivalente al prototipo.

### Fase 6 — Mejoras (según prioridad)
- Plantillas de página por tipo (manual / tutorial / guía rápida) y páginas de "referencia" con tablas.
- Duplicar proyecto o sección (ej. misma guía para otra sede/cliente), copiar páginas entre proyectos.
- Historial de versiones de página (diff) y comentarios de revisión.
- Exportar a PDF (misma fuente, estilos de impresión) y a Markdown/carpeta (compatibilidad con `construir.py`).
- Editor por bloques, multi-idioma, glosario, etiquetas globales, estadísticas de contenido.
- API/CLI para construir desde línea de comandos o en CI.

---

## 6. Auditoría del proyecto Laravel base (checklist para la Fase 0)

Cuando se agregue la carpeta del proyecto base, revisar y documentar:

1. **Versiones:** Laravel, PHP (`composer.json`), Node, gestor de paquetes, Vite.
2. **Autenticación y UI existentes:** Breeze / Jetstream / Fortify / Filament; layout, Tailwind o Bootstrap; Livewire/Inertia/Vue ya presentes.
3. **Paquetes instalados** (`composer.json`, `package.json`): cuáles sirven (permission, medialibrary, debugbar, telescope…) y cuáles sobran.
4. **Estructura:** módulos o carpetas de dominio, convenciones de nombres, traits/helpers reutilizables, componentes Blade.
5. **Base de datos:** migraciones existentes (users, roles…), seeders, factories; driver (MariaDB/MySQL) y charset `utf8mb4`.
6. **Configuración:** Storage (`public` link), colas, correo, zonas horarias/idioma (`es`), `APP_URL`, límites de subida en PHP (`upload_max_filesize`, `post_max_size`, `memory_limit` para builds grandes).
7. **Calidad:** Pest/PHPUnit, Pint, Larastan, CI; `.editorconfig`, `.gitignore`.
8. **Seguridad:** políticas, middleware, CSRF, validación de subidas (MIME real), tamaño máximo de imágenes y PDFs.
9. **Despliegue:** cómo se publica hoy en el servidor Apache de producción (vhost, `public/`, permisos de `storage/`), y cómo correr la cola de builds ahí (cron con `queue:work --stop-when-empty` o servicio); límites de PHP para construcciones grandes.

Resultado de la auditoría: tabla "se conserva / se quita / se agrega" y lista de paquetes a instalar.

---

## 7. Datos de prueba (seeders)

| Seeder | Contenido |
|---|---|
| `UsersSeeder` | `admin@local.test` (admin), `creador@local.test` (creador con acceso a UACM), `creador2@local.test` (creador con acceso a Demo). Contraseña `password`. |
| `ClientsSeeder` | UACM (tema Netjer/UACM), Demo S.A. (tema Demo), Cliente Sin Tema (usa tema global). |
| `ProjectsSeeder` | Guía de Administración de Telefonía (importada del prototipo, reducida), Manual Demo (3 secciones, 6 páginas con todos los tipos de bloque: capturas, notas, tablas, PDF adjunto, enlaces internos, uno roto a propósito para probar el reporte). |
| `ThemesSeeder` | Netjer+UACM, Demo, Global. |
| `BuildsSeeder` | Una construcción histórica del proyecto UACM para probar el listado. |

Factories para `Client`, `Project`, `Section`, `Category`, `Page` con Markdown de ejemplo realista (lorem no sirve para probar el render).

---

## 8. Criterios de aceptación globales

- El HTML construido abre con `file://`, sin internet, en Edge, Chrome, Firefox y en móvil; buscador, menú, A−/A+, ampliar imagen y descarga de PDF funcionan.
- La vista previa y el entregable se ven iguales (misma plantilla, mismo render).
- El contenido del prototipo actual importa completo sin edición manual y la construcción produce un HTML equivalente.
- Un editor sin conocimientos de Markdown avanzado puede crear una página con capturas y pasos siguiendo la barra de herramientas.
- Cambiar el tema de un cliente cambia todos sus proyectos sin tocar contenido.
- Todo cambio de contenido queda registrado (quién, cuándo).

---

## 9. Decisiones tomadas y preguntas abiertas

**Decidido (2026-11-14):**
1. **Interfaz:** Livewire 3 + WireUI (lo que trae el proyecto base), CRUD escritos a mano. Filament queda descartado salvo que la auditoría muestre una ventaja clara.
2. **Roles:** `admin` (todo, administración global) y `creador` (crea y edita contenido de sus proyectos). Los clientes no entran al sistema; reciben el entregable listo.
3. **Estructura única:** manual, guía, tutorial y guía rápida comparten sección → categoría → página; las diferencias se resuelven con plantillas de página y ajustes puntuales.
4. **Imágenes:** compresión opcional (por proyecto, con excepciones por página) y dos modos de salida: autocontenido o HTML + carpeta `imagenes/`.
5. **Autoría en Markdown:** se conserva la sintaxis del prototipo (símbolos, capturas, notas, enlaces). El navegador del cliente **no necesita nada**: el sistema convierte el Markdown a HTML en el servidor y el entregable ya es HTML puro.

6. **PDF:** adjuntar PDFs a una página (botón "Descargar") es parte del contenido desde la Fase 2. Exportar el documento completo a PDF queda como opción de Fase 6, **no como entregable principal**: el valor del sistema es justo evitar el documento largo (secciones, página por tarea, buscador); el PDF solo para quien lo pida expresamente.
7. **Dónde corre el sistema:** en el **servidor de producción de Netjer** (Apache, PHP, MariaDB; también tiene Python), al que entran admin y creadores. Desarrollo en el equipo Windows. El **entregable** no depende de nada: cualquier PC o celular con navegador, sin instalar nada.
8. **Reemplazo de `construir.py`:** el botón **Construir** del sistema hace lo mismo que `construir.bat` (validar → avisos → generar HTML/ZIP), pero en PHP y mostrando los avisos en pantalla. `construir.py` se conserva solo para la carpeta `GuiaTelefonia/` actual hasta importarla; después se puede exportar un proyecto a carpeta (Fase 6) si se quiere mantener compatibilidad.
9. **Idioma:** interfaz y contenido en español (`APP_LOCALE=es`); el inglés solo aparece en capturas de pantalla. Sin multi-idioma.

**Pendientes:** ninguna que bloquee la Fase 0.

---

## 10. Prompt de arranque (copiar al iniciar con el proyecto)

```
Contexto: vamos a construir "Creador de Contenidos", un sistema Laravel para diseñar manuales,
guías y tutoriales por cliente y construir un entregable HTML autocontenido. La especificación
completa está en el documento ESPECIFICACION.md del proyecto (léelo primero y respétalo).

Carpeta del proyecto Laravel base: <ruta>. Carpeta del prototipo a importar: <ruta>/GuiaTelefonia.

Tarea de hoy: FASE 0.
1. Audita el proyecto base siguiendo el checklist de la sección 6 de la especificación y entrega
   la tabla "se conserva / se quita / se agrega" con los paquetes a instalar y por qué.
2. Confirma el stack (Livewire 3 + WireUI + Tailwind, CRUD a mano) con base en lo que ya trae el
   proyecto y las decisiones de la sección 9; señala cualquier paquete que convenga agregar o quitar.
3. Con mi visto bueno, deja los cimientos: configuración, estructura de carpetas, migraciones y
   seeders de usuarios de prueba, login funcionando, README de instalación en Windows (Apache,
   PHP 8.2, MariaDB) y en el servidor.
Trabaja por fases; al terminar cada una dime cómo probarla manualmente y qué pruebas automáticas
quedaron. No avances a la siguiente fase sin confirmación.
```

---

## 11. Ideas adicionales (para evaluar después)

- **"Modo captura guiada":** una lista de capturas pendientes por página (las que el texto referencia y aún no existen), para ir tomándolas en orden.
- **Biblioteca de bloques reutilizables:** advertencias legales, contactos de soporte, tablas de inventario, que se insertan en varias páginas y se actualizan en un solo lugar.
- **Variables por proyecto:** `{{cliente}}`, `{{sede}}`, `{{numero_principal}}` dentro del Markdown, para duplicar guías entre sedes cambiando solo valores.
- **Verificación de obsolescencia:** aviso cuando una página no se revisa en X meses (las interfaces de los portales cambian).
- **Modo kiosco / intranet:** además del HTML suelto, publicar el documento en una URL interna del cliente si algún día lo pide.
