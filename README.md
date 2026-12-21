# Creador de Contenidos

Sistema web para diseñar manuales, guías paso a paso y tutoriales por cliente, y **construir
un entregable autocontenido** (HTML + ZIP) que el cliente abre con doble clic, sin instalar nada.

- **Especificación y plan por fases:** `ESPECIFICACION.md`
- **Auditoría del proyecto base:** `AUDITORIA-FASE0.md`
- Estado actual: **Fase 2 — contenido: estructura, editor e importación**

---

## Requisitos

| Componente | Versión |
|---|---|
| PHP | 8.2 o superior, con `zip`, `gd` (o `imagick`), `fileinfo`, `mbstring`, `pdo_mysql`, `intl` |
| Composer | 2.x |
| Node.js | 20 o superior (solo para compilar los estilos, no en producción) |
| MariaDB / MySQL | 10.6+ / 8.0+, charset `utf8mb4` |
| Servidor web | Apache con `mod_rewrite`, apuntando a la carpeta `public/` |

Comprobar las extensiones de PHP:

```
php -m
```

Si falta `zip`, `gd`, `fileinfo` o `intl`, quitar el `;` de la línea correspondiente en `php.ini`
(`extension=zip`, etc.) y reiniciar Apache.

---

## Instalación en desarrollo (Windows)

```
cd C:\xampp\htdocs\laravel\creador-contenido

composer install
copy .env.example .env
php artisan key:generate
```

Crear la base de datos (por ejemplo `crea_contenido`) y ajustar en `.env`:

```
APP_NAME="Creador de Contenidos"
APP_URL=http://crea-contenido.mx
DB_DATABASE=crea_contenido
DB_USERNAME=root
DB_PASSWORD=
```

Luego:

```
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

Para trabajar con recarga automática de estilos: `npm run dev` en una terminal aparte.

### Usuarios de prueba

Solo se siembran con `APP_ENV=local` (o en las pruebas). En una instalación con
`APP_ENV=production`, `db:seed` crea roles, ajustes y plantillas, pero **ninguna cuenta**.

| Correo | Rol | Contraseña |
|---|---|---|
| admin@local.test | admin | password |
| creador@local.test | creador | password |
| creador2@local.test | creador | password |

> El **registro público está desactivado**: los usuarios los crea el administrador.
> Para volver a activarlo, descomentar `Features::registration()` en `config/fortify.php`.

---

## Instalación en el servidor (Apache)

> Guía completa, actualizaciones, catálogo de comandos, seguridad y preparación del despliegue:
> [`docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md`](docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md).

1. Clonar el repositorio y ejecutar `composer install --no-dev --optimize-autoloader`.
2. Copiar `.env`, poner `APP_ENV=production`, `APP_DEBUG=false` y la URL real.
3. `php artisan key:generate` (si es una instalación nueva), `php artisan migrate --force`,
   `php artisan storage:link`.
4. Roles, ajustes y plantillas: `php artisan db:seed --force` (en producción no crea cuentas).
5. Cuenta Super Admin: `php artisan user:super-admin` (ver «Cuenta Super Admin», abajo).
6. Compilar los estilos: `npm ci && npm run build` (se puede hacer en el equipo de desarrollo y
   subir la carpeta `public/build`).
7. Apuntar el VirtualHost a `public/` y dar permisos de escritura a `storage/` y `bootstrap/cache`.
8. Cachear configuración: `php artisan config:cache route:cache view:cache`.

### Cuenta Super Admin y recuperación de acceso

Hay una sola cuenta Super Admin por instalación; se crea **solo desde consola** y nadie puede
eliminarla ni degradarla desde el portal.

```
php artisan user:super-admin                                   Instalación nueva
php artisan user:super-admin --promover=correo@ejemplo.com     Instalación con usuarios
php artisan user:password correo@ejemplo.com                   Recuperar el acceso sin correo
```

Los tres son interactivos y nunca reciben contraseñas como argumento. El procedimiento completo
(contraseña provisional, primer acceso, pérdida del segundo factor) está en
[`docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md`](docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md).

### Cola de construcciones

Las construcciones del entregable se procesan en cola (`QUEUE_CONNECTION=database`).
Configuración provisional hasta las fases 8.1 y 8.2 (ver el documento de despliegue, 5.6).
En el servidor, programar en cron (cada minuto):

```
* * * * * cd /ruta/al/proyecto && php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
```

### Límites de PHP para construcciones grandes

En `php.ini`, para manuales con muchas capturas:

```
upload_max_filesize = 32M
post_max_size = 64M
memory_limit = 512M
max_execution_time = 300
```

---

## Estructura del sistema

```
app/
├── Models/        Client, Theme, Project, Section, Category, Page, Build, User
├── Livewire/      Componentes del panel (CRUD y editor)
├── Services/
│   ├── Markdown/  Markdown → HTML (mismo render para vista previa y entregable)
│   ├── Documento/ Arma el documento completo desde la base de datos
│   ├── Build/     Revisión previa y generación del entregable (HTML o ZIP)
│   ├── Duplicar/  Copiar proyectos, secciones y páginas (con sus archivos)
│   ├── Historial/ Versiones de página y comparación entre ellas
│   ├── Etiquetas/ Las etiquetas del documento, vistas en conjunto
│   ├── Estado/    Qué le falta al contenido para estar listo
│   ├── Paquete/   Varios documentos de un cliente en un solo archivo
│   ├── Variables/ Sustitución de {{sede}} y compañía
│   └── Import/    Importador de carpetas del prototipo
└── Jobs/          BuildProjectJob
routes/
├── web.php        Redirecciones (todo vive bajo /admin)
└── admin.php      Panel (prefijo /admin, nombres admin.*)
resources/
└── deliverable/   Lo que viaja dentro del documento entregado
    ├── interfaz.css   Encabezado, menú, buscador, portada
    ├── contenido.css  Cuerpo de las páginas (también lo usa el editor)
    └── documento.js   Navegación y búsqueda, sin dependencias
```

El documento entregado no carga nada de la red: `PlantillaDelDocumento`
incrusta esos tres archivos dentro del HTML. Por eso **no se tocan desde
Vite**: al cambiarlos basta recargar la vista previa.

## Qué se puede hacer hoy

| Pantalla | Ruta | Quién |
|---|---|---|
| Bienvenida (Doc’s Studio, claro y oscuro) | `/` | pública: «Iniciar sesión», o «Ir al panel» con sesión |
| Acceso: iniciar sesión, recuperar y restablecer la contraseña, dos pasos, contraseña provisional (Doc’s Studio, claro y oscuro) | `/login`, `/forgot-password`, `/reset-password/{token}`, `/two-factor-challenge`, `/establecer-contrasena` | pública; sin registro |
| Panel | `/admin` | admin y creador |
| Clientes (alta, edición, baja) | `/admin/clientes` | ver: ambos · gestionar: admin |
| Ficha del cliente con sus proyectos | `/admin/clientes/{slug}` | ambos |
| Proyectos | `/admin/proyectos` | admin y creador (todos los proyectos) |
| Ficha del proyecto | `/admin/proyectos/{id}` | admin y creador |
| Usuarios y roles | `/admin/usuarios` | solo admin |
| Construcciones (historial) | `/admin/construcciones` | quien tenga permiso de construir o descargar |
| Roles y permisos | `/admin/roles` | solo admin |
| Configuración (empresas emisoras, logotipos y correo SMTP) | `/admin/configuracion` | solo admin |
| Estructura del documento | `/admin/proyectos/{id}/contenido` | admin y creador, según sus permisos |
| Editor de una página | `/admin/paginas/{id}/editar` | admin y creador, según sus permisos |
| Vista previa del documento | `/admin/proyectos/{id}/vista-previa` | quien tenga `documentos.previsualizar` |
| Cómo escribir contenido (ayuda) | `/admin/como-escribir` | admin y creador |
| Perfil: información personal y foto, contraseña, verificación en dos pasos, sesiones del navegador | `/user/profile` | cada persona, la suya |

El correo SMTP siempre sale cifrado y con el certificado del servidor verificado: **STARTTLS obligatorio** (si el
servidor no lo ofrece, no se envía nada) o **TLS implícito**. No hay opción sin cifrar en el portal, y el `.env` con
usuario también exige cifrado. Con cifrado obligatorio no sale nada hasta que TLS está establecido, aunque el servidor rechace
EHLO (fase 6.7.3.1a). Los errores se muestran como categoría y código, nunca con el usuario ni la contraseña.
Detalle, requisitos (OpenSSL y almacén de confianza) y diagnóstico en `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md`
(5.10 y 5.11).

La página de bienvenida usa la marca Doc’s Studio, el nombre y logotipo de la empresa emisora activa y la misma
preferencia de tema que el portal (`portal-tema` en el navegador). Tras actualizar el código hay que ejecutar
`npm run build`. Detalle en `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md` (5.13).

Las pantallas de acceso usan la misma marca, empresa emisora y tema, con una frase de
`resources/data/frases-autenticacion.json` (si el archivo falta, se ven sin frase y el acceso funciona igual). Detalle en
la sección 5.14 del mismo documento.

La marca del portal es **Doc’s Studio** (menú lateral, títulos «Sección | Doc’s Studio», icono del navegador y
páginas de error). No sale de `APP_NAME` ni de la empresa emisora, y no aparece en los documentos generados. Detalle
en la sección 5.18.

El rediseño visual Editorial Sand está **concluido y aprobado** (fase 7.0, 17/12/2026). Editorial Sand es el Design System
definitivo y Doc’s Studio la identidad oficial; las funciones nuevas usan sus tokens y componentes (regla R-81). El
cierre es solo visual: los pendientes funcionales y de producción siguen en `PLAN_IMPLEMENTACION.md` (inventario
consolidado). El portal sale solo de `app.css`
(se retiró `oscuro-puente.css`); los logotipos van sobre una lámina que se adapta a logotipos claros; el nombre y la foto
del marco se actualizan al guardar Perfil; y Esc cierra una capa a la vez. Detalle en la sección 5.19 y en
`docs/redesign-editorial-sand/DESIGN_SYSTEM.md` §15. Tras actualizar: `npm run build`, `php artisan view:clear` y
`composer dump-autoload`.

Perfil muestra una sección a la vez (`#informacion`, `#contrasena`, `#dos-pasos`, `#sesiones`). Sin foto, cada persona
se ve con sus iniciales en todo el portal (avatar local `<x-avatar>`): no se consulta ningún servicio externo de
avatares. Detalle en la sección 5.17.

La vista previa muestra el documento completo tal como lo verá el cliente.
Con `?borradores=0` deja fuera las páginas en borrador, que es lo que se
entregará. El archivo final se genera con **Construir** desde la ficha del
proyecto.

## Importar una carpeta del generador anterior

Trae al sistema un proyecto hecho con `construir.py` (guia.txt, contenido/, imagenes/, documentos/):

```
php artisan contenido:importar "C:\ruta\a\GuiaTelefonia" --cliente=uacm --creadores=creador@local.test
```

Opciones:

| Opción | Para qué |
|---|---|
| `--cliente=` | Identificador del cliente. Sin ella, el comando pregunta. |
| `--creadores=` | Correos, separados por coma, de quienes quedan a cargo del proyecto (reciben sus avisos). No limita quién lo ve: quien entra al panel ve todos los proyectos. |
| `--proyecto=` | Identificador de un proyecto existente, para actualizarlo en vez de crear otro. |
| `--usuario=` | Correo de quien queda registrado como autor de las páginas. |

Conserva el orden de secciones y páginas, el estado de borrador, las tareas frecuentes
y las rutas de las imágenes tal como están escritas en el Markdown. No modifica la
carpeta de origen y se puede ejecutar varias veces sin duplicar nada.

## Acceso y seguridad (8.0.3)

Fase 8.0.3 aprobada técnicamente (20/12/2026). El sistema **no está autorizado para producción**: quedan pendientes de
seguridad registrados en `PLAN_IMPLEMENTACION.md` (por ejemplo H-8.0.3-07, en la 8.1).

- **Inicio de sesión:** dos límites independientes, 5 solicitudes por minuto por correo e IP y 5 fallos de
  autenticación; el contador de fallos se reinicia solo al completar la autenticación (con dos pasos, tras el código).
  Al pasarlos: HTTP 429 con el aviso «Demasiados intentos de inicio de sesión…» en el formulario. Los dos se comprueban
  bajo un bloqueo por cuenta e IP, así que tampoco se superan con solicitudes simultáneas (sin Redis).
- **Claves de los límites:** HMAC-SHA256 derivadas de `APP_KEY`; la caché no guarda correos ni IP en claro.
- **Correos de las cuentas:** se guardan en minúsculas; la actualización los normaliza y se detiene si dos cuentas solo
  difieren en mayúsculas (INSTALACION 5.15.1). La única vuelta atrás es el respaldo completo previo de la base.
- **Restablecer contraseña:** un enlace que no sirve responde siempre el mismo mensaje, exista o no la cuenta; el
  correo se acepta con mayúsculas o espacios.
- **Actualización:** la normalización de correos no se revierte con `migrate:rollback` (se niega); se recupera con el
  respaldo completo.
- **Correo saliente:** los fallos del servidor SMTP no dan error 500 ni se informan como envíos correctos.

## Roles y permisos

El catálogo vive en `app/Support/PermisosDelSistema.php` y se administra en
`/admin/roles`: una matriz de módulos (clientes, proyectos, contenido)
por acciones (ver, crear, editar, eliminar), más los permisos especiales.

Cada casilla es un permiso que las políticas consultan de verdad, así que
quitarla bloquea la acción en el portal. Quien entra al panel ve todos los
clientes y proyectos (`User::veTodoElContenido()`); los permisos deciden qué
puede hacer. **Asignar un proyecto no limita el acceso**: indica quién está a
cargo y quién recibe los avisos de notas de revisión y construcciones.

La cuenta **Super Admin** no aparece en la matriz: es una cuenta protegida,
no un rol asignable (se muestra como tarjeta informativa).

El rol **admin** no se edita desde esa pantalla. Pasa por `Gate::before`, y
dejarlo editable permitiría que un administrador se cerrara la puerta.

Al volver a sembrar (`RolesSeeder`) se crean los permisos que falten, pero no se
pisa lo que ya se haya ajustado en la pantalla.


## Discos de archivos

| Disco | Ruta | Uso |
|---|---|---|
| `public` | `storage/app/public` | Imágenes de las páginas, logotipos de las empresas emisoras (`logos/`) y de los clientes, y fotos de perfil (`profile-photos/`) (requiere `storage:link`) |
| `builds` | `storage/app/builds` | Entregables generados (privados, se descargan por controlador) |

## Notas para quien desarrolla

**Tablas (rappasoft/laravel-livewire-tables).** El paquete arma el `SELECT` solo con las
columnas declaradas en `columns()`. Cualquier campo que usen las vistas de las celdas —
empezando por la clave primaria y las llaves foráneas de los `with()` — hay que pedirlo
con `setAdditionalSelects()`, o la fila llegará sin esos atributos.
Las columnas calculadas (`withCount`) no son columnas reales: van como `->label()`, no como
columna ordenable. Los callbacks `format()` y `label()` con `->html()` deben devolver
**texto**: si se usa una vista, hay que cerrarla con `->render()`.

**WireUI.** Este proyecto usa el prefijo `wire-` (ver `config/wireui.php`), así que los
componentes se escriben `<x-wire-input>`, `<x-wire-select>`, `<x-wire-button>`. Los
`<x-input>` y `<x-button>` sin prefijo son los de Jetstream.

**Paquete del cliente.** Desde la ficha del cliente se arma **un solo archivo con varios
documentos**: el cliente lo abre con doble clic, elige documento en la portada y el buscador
atraviesa todos, diciendo de cuál viene cada resultado. El mismo `documento.js` sirve para un
documento y para un paquete: un documento suelto se trata como un paquete de uno y lo único
que cambia es si aparecen el selector y la portada.

El paquete **solo existe como archivo único**: en modo carpeta dos documentos tendrían una
imagen con la misma ruta (`imagenes/alta-1.png`) y se pisarían. Usa un solo tema, el del
cliente, porque es un archivo con una identidad. Medido con 5 documentos de 50 páginas y 125
imágenes: 69 MB y 0.7 s para abrir, así que el límite real no es el navegador sino el correo;
por encima de 20 MB la pantalla lo avisa.

**Plantillas.** `page_templates` guarda el esqueleto con el que arranca una página; una de
ellas es general y se ofrece en cualquier documento, el resto se filtran por tipo de proyecto.
Se eligen al crear la página y, si la página quedó vacía, el editor las vuelve a ofrecer. Al
editar no se muestran: pisarían lo escrito. El seeder usa `firstOrCreate`, así que ajustarlas
a mano es seguro; para recuperar el texto original de una, se borra y se vuelve a sembrar.

**Etiquetas.** Siguen siendo texto en `pages.tags`, sin tabla aparte: lo que faltaba no era
estructura, sino verlas juntas. El panel de Etiquetas (pantalla de Contenido) las lista con
cuántas páginas usan cada una y permite renombrarlas o quitarlas en todas de una vez;
«Área común» y «area comun» cuentan como la misma.

**Historial y notas.** Cada vez que el contenido de una página cambia de verdad se archiva
cómo estaba (`page_versions`); guardar sin tocar nada no deja fila, o el historial dejaría de
servir. Se conservan las últimas 30 por página. La comparación (`Services/Historial/Diferencias`)
es un diff de líneas propio: son pocas líneas, no cambia nunca y evita una dependencia más en
un servidor ajeno. Las notas de revisión (`page_comments`) no salen nunca en el documento, y
las que queden sin resolver se avisan antes de construir.

**Variables.** Los datos que cambian entre documentos ({{sede}}, extensiones, responsable)
se capturan por proyecto y viven en `projects.settings['variables']`. Se escriben en el
contenido como `{{sede}}` y se sustituyen al armar el documento: en el título, el subtítulo,
los títulos de página, los resúmenes, la ruta del portal y el cuerpo. **Una variable sin
valor se deja escrita tal cual y se avisa**, en vez de desaparecer sin que nadie lo note.
En la base se guarda siempre el Markdown original; la sustitución ocurre al mostrar.

**Duplicar.** `app/Services/Duplicar/Duplicador.php` copia un proyecto completo (a otro
cliente o al mismo), una sección, una página, o trae páginas sueltas de otro documento.
Los archivos **se copian de verdad**: dos proyectos apuntando a la misma imagen se romperían
entre ellos al borrar uno. La ruta lógica (`imagenes/alta-1.png`) se conserva para que el
contenido copiado siga encontrándolos.

**Ayuda al vuelo.** `App\Livewire\Ayuda\Panel` vive en el armazón del panel, así que se
abre desde cualquier pantalla con `$dispatch('ayuda-abrir')` (el sidebar y el «?» del
editor). La guía es larga: solo se arma cuando alguien la abre, no en cada página. La
página completa sigue en `/admin/como-escribir` para leerla de corrido.

**Acciones de fila.** Las de la pantalla de contenido usan `.accion-fila` (y sus variantes
`-principal`, `-peligro`, `-icono`), definidas en `resources/css/app.css`. Aparecen al pasar
el ratón, así que necesitan contorno propio: sobre el fondo blanco, un texto gris suelto no
se lee como algo que se pueda presionar.

**Modales de WireUI.** El modal se teletransporta al final del `body`, fuera del árbol del
componente. Por eso el botón que lo abre no puede vivir dentro del mismo componente: los
`wire:model` de adentro se quedan huérfanos y Livewire responde «Property [$x] not found».
El patrón del proyecto es el de todos los formularios: el botón va en la vista y despacha
un evento (`$dispatch('construccion-abrir')`), y el componente solo contiene el modal y
escucha con `#[On(...)]`.

**Guía de escritura.** El texto vive en `resources/ayuda/escribir-contenido.md` y se muestra
con el propio motor del documento, así que sus ejemplos se ven igual que en el entregable.
Para cambiarla, se edita ese archivo: la caché se renueva sola al guardarlo.

**Markdown.** Un solo motor (`app/Services/Markdown`) produce el HTML de la vista previa
y el del archivo entregado, así que lo que se ve editando es lo que recibe el cliente.
Sus reglas propias están documentadas en la clase.

**Imágenes.** `app/Services/Media` guarda el archivo con un nombre único y conserva aparte
la ruta que se escribe en el Markdown (`imagenes/zoom/alta-1.png`). Las miniaturas se
generan con GD, sin paquetes extra.

**El documento no carga nada de la red.** Livewire y Rappasoft agregan sus `<link>` y
`<script>` a toda respuesta HTML de 200 (escuchan `RequestHandled`, después del middleware).
En el documento esos archivos no existirían al abrirlo con doble clic, así que la ruta de
vista previa pasa por `DocumentoSinInyecciones`, que apaga ambas inyecciones y las restaura
en `terminate()`. Cualquier ruta nueva que devuelva el documento necesita ese middleware;
el archivo que se escribe en disco (Fase 5) no, porque no pasa por HTTP.

**Construir.** `app/Services/Build` arma lo que recibe el cliente: `RevisorDelDocumento`
separa lo que impide entregar de lo que solo conviene saber, y `ConstructorDeDocumento`
genera el archivo. Nunca se incluyen borradores.

Dos formas de entrega: **archivo único** (todo en base64 dentro del `.html`) y **carpeta**
(ZIP con `index.html`, `imagenes/`, `documentos/` y un `LEEME.txt`). La compresión opcional
reduce las capturas a 1600 px **conservando el formato**: el HTML ya apunta a
`imagenes/alta-1.png` y cambiar el archivo a JPEG dejaría un nombre que miente.

Los entregables viven en el disco privado `builds` y solo se bajan por
`admin.builds.download`, que comprueba permisos. Al borrar el registro se borra el archivo.

La construcción es **síncrona**: quien la pide está mirando la pantalla. Si algún documento
llega a tardar de más, el camino es mover `ConstructorDeDocumento` a un job en la cola
`database`, que ya está configurada.

**Temas.** Un tema son dos colores y una tipografía (`app/Models/Theme.php`). Los tonos
suaves del menú y los avisos se calculan mezclando con blanco, para no pedir ocho colores
que combinen. El documento manda sobre el cliente: **proyecto → cliente → predeterminado**.

El tema se aplica incrustando un `:root` **después** de las hojas de estilo, así que todo
color que deba seguir a la marca tiene que estar escrito como `var(--primario)` o
`var(--acento)`; un hex suelto en el CSS se queda fijo y rompe el tema. `contenido.css`
toma esas variables con respaldo (`var(--primario, #2563EB)`) porque también se usa en el
editor del portal, donde no hay tema. Los colores de estado (notas, borradores, avisos) son
semánticos y sí van fijos a propósito.

Solo tipografías del sistema: el documento se abre sin red y no puede descargar fuentes.

**Logos.** El de cada una de las dos empresas emisoras, en `/admin/configuracion` (PNG, JPG o
WebP, hasta 2 MB), y el de cada cliente, en su ficha. `AlmacenDeLogos` los reduce al alto de la barra (96 px) con GD y los guarda en el
disco `public`. Viajan dentro del documento en base64, por eso **no se aceptan SVG**: un
SVG puede traer scripts y el documento se abre en la máquina del cliente.

**Permisos.** `Gate::before` concede todo al rol admin, salvo eliminar su propia cuenta y
editar o eliminar la cuenta Super Admin (lo decide `UserPolicy`).
Los formularios modales solo se montan para quien tiene permiso: el modal va en el HTML
aunque esté cerrado, así que montarlo siempre filtraría su contenido.

## Comandos útiles

```
php artisan migrate:fresh --seed     Reiniciar la base de datos con datos de prueba (solo local)
php artisan user:super-admin         Crear la cuenta Super Admin (una por instalación)
php artisan user:password <correo>   Poner una contraseña provisional desde consola
php artisan test                     Ejecutar las pruebas
php artisan test --filter=ClientsTest   Solo las pruebas de clientes
./vendor/bin/pint                    Formatear el código
npm run build                        Compilar estilos y scripts
```

### Pruebas en el equipo de desarrollo (R-77)

Las pruebas nunca usan la base de trabajo (`crea_contenido`): un verificador de aislamiento las detiene antes de tocar
cualquier base que no sea de pruebas. En XAMPP (Windows):

```
powershell -ExecutionPolicy Bypass -File pruebas-locales\suite-sqlite.ps1        Suite completa, SQLite en memoria
powershell -ExecutionPolicy Bypass -File pruebas-locales\criticas-mariadb.ps1    Pruebas críticas en crea_contenido_pruebas
```

La base `crea_contenido_pruebas` se crea una vez con `pruebas-locales/crear-base-de-pruebas.sql` (phpMyAdmin). Detalle,
informes y diferencias entre motores: `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md`, sección 5.16.
Si el equipo tiene la directiva `AllSigned` (los scripts dicen «no está firmado digitalmente»), se usan los comandos
directos de PHPUnit de esa misma sección.

Desde la fase 8.0.1 la suite incluye la **referencia documental permanente** (`referencia-documental-v1`: 42
entregables comparados con un manifiesto versionado) y la validación segura del favicon con sus metadatos C2PA. Las
**pruebas de navegador** son opcionales y aparte (`python3 tests/Navegador/ejecutar.py`, con Python y Playwright; no son
dependencias del portal). Todo está explicado, con comandos, en `docs/pruebas/GUIA_DE_PRUEBAS.md`.
Desde la fase 8.0.3 la referencia también se compara en otros entornos (Windows y XAMPP) con una tolerancia acotada a
los logotipos que el portal reduce, y hay un servidor SMTP de pruebas (`tests/Herramientas/smtp_controlado.py`, solo
127.0.0.1) para la matriz de seguridad del correo.
