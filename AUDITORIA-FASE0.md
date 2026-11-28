# Auditoría Fase 0 — proyecto base `creador-contenido`

Ruta: `C:\xampp\htdocs\laravel\creador-contenido` · Revisado: 2026-11-14

## 1. Qué hay

| Punto | Hallazgo |
|---|---|
| Framework | Laravel **12.64**, PHP `^8.2`, Composer con `optimize-autoloader` |
| Autenticación | **Jetstream 5.5.3 (stack Livewire)** + Fortify: login, registro, recuperación, 2FA, passkeys, API tokens (Sanctum), perfil, borrar cuenta. Sin "teams". |
| UI | **Livewire 3.8.2**, **WireUI 2.6.0**, Rappasoft Livewire Tables 3.7.3, Tailwind **3.4.19** + `@tailwindcss/forms` + `typography`, Alpine (vía Livewire) |
| Layout admin | `x-admin-layout` con `navigation` (barra superior), `sidebar` (array `$links` con encabezados) y `breadcrumbs`. Rutas en `routes/admin.php` con prefijo `/admin` y nombre `admin.` registradas en `bootstrap/app.php`. `/` redirige a `/admin`. |
| Permisos | `spatie/laravel-permission` 8.3 **instalado y con migración**, pero `User` aún no usa `HasRoles` y no hay seeder de roles. |
| Idioma | `laravel-lang/common` con `lang/es` publicado, pero `.env` sigue en `APP_LOCALE=en`. |
| Base de datos | MySQL/MariaDB `crea_contenido`; sesión, caché y **colas en `database`** (ya hay tabla `jobs`). Pruebas con SQLite en memoria. |
| Assets locales | `public/assets/remix-icon`, `lineawesome`, **Prism** (resaltado de código: útil para bloques de código en los manuales). |
| Calidad | Pint, PHPUnit 11 (no Pest), pruebas de Jetstream incluidas, `.editorconfig`. Sin Larastan ni CI. |
| Git | 3 commits; `package.json` y `package-lock.json` con cambios sin commit. `.env` ignorado correctamente. |

## 2. Problemas encontrados (arreglar en Fase 0)

| # | Problema | Efecto | Acción propuesta |
|---|---|---|---|
| P1 | **Mezcla Tailwind v3 / v4.** `tailwindcss` 3.4 con `postcss` + `tailwind.config.js` (v3), pero `resources/css/app.css` usa sintaxis v4 (`@import "flowbite/src/themes/default"`, `@plugin`, `@source`) y hay `@tailwindcss/vite` v4 instalado sin usarse. **Flowbite 4** requiere Tailwind v4. | El build puede romperse o ignorar estilos; dependencias contradictorias. | Quedarse en **Tailwind 3** (WireUI 2.6 está hecho para v3). Quitar Flowbite y `@tailwindcss/vite`; limpiar `app.css` a `@tailwind base/components/utilities`. El único uso de Flowbite es el botón del sidebar en móvil → se hace con Alpine (`x-data`), que ya viene con Livewire. |
| P2 | `package.json` con paquetes basura: `and`, `build`, `npm`, `run` (resultado de un `npm install and run build` mal escrito). | Peso y confusión. | Eliminarlos. |
| P3 | Recursos desde **CDN** en el layout: Flowbite JS (jsdelivr) y fuente Figtree (bunny.net). | El sistema vivirá en servidor interno; si no hay salida a internet el layout falla. | Todo local y empaquetado con Vite (fuente incluida o fuente del sistema). |
| P4 | `layouts/admin.blade.php` tiene un `<div>` **antes** de `<!DOCTYPE html>`. | El navegador entra en *quirks mode*. | Quitarlo. |
| P5 | **Registro público activo** (`Features::registration()`). | Cualquiera con la URL podría crear cuenta. | Desactivar; los usuarios los crea el admin. Dejar 2FA opcional; evaluar quitar passkeys y API tokens si no se usarán (menos superficie). |
| P6 | `APP_LOCALE=en`, `APP_FAKER_LOCALE=en_US`. | Interfaz y validaciones en inglés. | `es` / `es_MX`; zona horaria `America/Mexico_City` en `config/app.php`. |
| P7 | `FILESYSTEM_DISK=local` y **no existe `public/storage`**. | Las imágenes subidas no se pueden servir. | `php artisan storage:link`; disco `public` para imágenes/logos; disco privado `builds` para los entregables (se descargan por controlador con permiso). |
| P8 | `User` sin `HasRoles`; sin roles ni seeders. | — | Agregar trait, seeder `RolesSeeder` (admin, creador) y usuarios de prueba. |
| P9 | Sidebar/navegación con logo y textos de ejemplo (Flowbite, nombre1…), README genérico de Laravel, `dashboard.blade.php` duplicado (`views/dashboard` y `views/admin/dashboard`). | — | Personalizar en Fase 0/1; README propio de instalación. |
| P10 | Cambios sin commit en `package.json`. | — | Hacer commit limpio tras arreglar P1/P2. |

## 3. Se conserva / se quita / se agrega

**Se conserva** (sin cambios o con ajustes menores)
- Laravel 12, Jetstream+Fortify (login, 2FA, perfil), Livewire 3, WireUI 2, Rappasoft Tables (listados con filtros/paginación), Tailwind 3 + forms + typography, spatie/permission, laravel-lang, layout admin (nav/sidebar/breadcrumbs), `routes/admin.php`, Remix Icon, Prism, colas en `database`, Pint, PHPUnit.

**Se quita**
- Flowbite (npm y CDN), `@tailwindcss/vite`, `and`/`build`/`npm`/`run`, fuente desde CDN, `views/welcome.blade.php` y `views/dashboard.blade.php` (se usa `admin/dashboard`), registro público. *(Opcional: passkeys y API tokens de Jetstream.)*

**Se agrega** (Composer)
| Paquete | Para qué | Fase |
|---|---|---|
| `league/commonmark` | Markdown → HTML en servidor (GFM, front matter, extensiones propias) | 2 |
| `spatie/laravel-medialibrary` | Imágenes y PDFs por página/tema, orden, conversiones | 2 |
| `intervention/image` (v3) | Redimensionar/recomprimir en la construcción | 5 |
| `spatie/eloquent-sortable` | Orden de secciones/categorías/páginas | 2 |
| `spatie/laravel-activitylog` | Quién cambió qué | 2 |
| `larastan/larastan` (dev) | Análisis estático | 0 (opcional) |

**Se agrega** (npm, empaquetado con Vite — nada por CDN)
| Paquete | Para qué | Fase |
|---|---|---|
| `easymde` (o CodeMirror 6) | Editor Markdown con barra de herramientas | 2 |
| `sortablejs` | Drag & drop de orden | 2 |
| `@fontsource/figtree` o fuente del sistema | Tipografía sin CDN | 0 |

> `ZipArchive` es nativo de PHP; verificar que la extensión `zip` esté activa en Windows y en el servidor (`php -m`), igual que `gd` o `imagick` para Intervention y `fileinfo` para validar MIME.

## 4. Estructura propuesta para el código nuevo

```
app/
├── Models/            Client, Theme, Project, Section, Category, Page, Build (+ User con HasRoles)
├── Livewire/
│   ├── Clients/       Index, Form
│   ├── Projects/      Index, Form, Structure (árbol secciones/categorías/páginas)
│   ├── Pages/         Editor (Markdown + vista previa), Media
│   ├── Themes/        Index, Form
│   ├── Builds/        Index (historial), Launch (opciones + avisos)
│   └── Users/         Index, Form
├── Services/
│   ├── Markdown/      MarkdownRenderer + extensiones (ScreenshotCard, Callouts, InternalLinks, InlineIcons)
│   ├── Build/         BuildService, Validators, Packagers (SelfContained, FolderZip), ImageOptimizer
│   └── Import/        FolderImporter (lee GuiaTelefonia/)
├── Jobs/              BuildProjectJob
└── Policies/          por modelo (admin todo; creador solo sus proyectos)
resources/views/
├── deliverable/       plantilla del entregable (Blade) — la misma para preview y build
└── livewire/...
```

## 5. Decisiones que necesitan visto bueno antes de tocar código

1. **Tailwind 3 sin Flowbite** (sidebar móvil con Alpine) en lugar de migrar todo a Tailwind 4. *Recomendado: menos riesgo con WireUI.*
2. **Desactivar registro público**; mantener 2FA opcional. ¿Quitar también passkeys y API tokens?
3. **Medialibrary** para imágenes/PDF (más completo) vs. Storage nativo con tabla propia (más simple). *Recomendado: Medialibrary.*
4. Pruebas: seguir con **PHPUnit** (ya configurado) en vez de Pest. *Recomendado: PHPUnit.*

## 6. Plan de trabajo Fase 0 (una vez aprobado)

1. Limpiar frontend (P1–P4), `npm install`, `npm run build` y verificar que el panel se ve igual.
2. Configuración: locale/zona horaria, disco `public` + `storage:link`, disco `builds`, registro desactivado.
3. Roles: `HasRoles` en `User`, `RolesSeeder` (admin, creador), `UsersSeeder` (`admin@local.test`, `creador@local.test`, contraseña `password`), middleware `role:` en `routes/admin.php`.
4. Sidebar con las secciones reales (Clientes, Proyectos, Temas, Usuarios) y logo propio.
5. README de instalación (Windows con Apache/PHP 8.2/MariaDB y servidor) + `.env.example` actualizado.
6. Commit "Fase 0: cimientos".
