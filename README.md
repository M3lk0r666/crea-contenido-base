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

| Correo | Rol | Contraseña |
|---|---|---|
| admin@local.test | admin | password |
| creador@local.test | creador | password |
| creador2@local.test | creador | password |

> El **registro público está desactivado**: los usuarios los crea el administrador.
> Para volver a activarlo, descomentar `Features::registration()` en `config/fortify.php`.

---

## Instalación en el servidor (Apache)

1. Clonar el repositorio y ejecutar `composer install --no-dev --optimize-autoloader`.
2. Copiar `.env`, poner `APP_ENV=production`, `APP_DEBUG=false` y la URL real.
3. `php artisan key:generate` (si es una instalación nueva), `php artisan migrate --force`,
   `php artisan storage:link`.
4. Compilar los estilos: `npm ci && npm run build` (se puede hacer en el equipo de desarrollo y
   subir la carpeta `public/build`).
5. Apuntar el VirtualHost a `public/` y dar permisos de escritura a `storage/` y `bootstrap/cache`.
6. Cachear configuración: `php artisan config:cache route:cache view:cache`.

### Cola de construcciones

Las construcciones del entregable se procesan en cola (`QUEUE_CONNECTION=database`).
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
| Panel | `/admin` | admin y creador |
| Clientes (alta, edición, baja) | `/admin/clientes` | ver: ambos · gestionar: admin |
| Ficha del cliente con sus proyectos | `/admin/clientes/{slug}` | ambos |
| Proyectos | `/admin/proyectos` | el creador solo ve los asignados |
| Ficha del proyecto | `/admin/proyectos/{id}` | admin, o creador asignado |
| Usuarios y roles | `/admin/usuarios` | solo admin |
| Construcciones (historial) | `/admin/construcciones` | admin, o creador con sus proyectos |
| Temas (colores y tipografía) | `/admin/temas` | quien tenga `temas.gestionar` |
| Roles y permisos | `/admin/roles` | solo admin |
| Configuración de la empresa | `/admin/configuracion` | solo admin |

| Estructura del documento | `/admin/proyectos/{id}/contenido` | admin, o creador asignado |
| Editor de una página | `/admin/paginas/{id}/editar` | admin, o creador asignado |
| Vista previa del documento | `/admin/proyectos/{id}/vista-previa` | admin, o creador asignado |
| Cómo escribir contenido (ayuda) | `/admin/como-escribir` | admin y creador |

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
| `--creadores=` | Correos, separados por coma, de quienes podrán trabajarlo. **Sin esto el proyecto solo lo ve un administrador.** |
| `--proyecto=` | Identificador de un proyecto existente, para actualizarlo en vez de crear otro. |
| `--usuario=` | Correo de quien queda registrado como autor de las páginas. |

Conserva el orden de secciones y páginas, el estado de borrador, las tareas frecuentes
y las rutas de las imágenes tal como están escritas en el Markdown. No modifica la
carpeta de origen y se puede ejecutar varias veces sin duplicar nada.

## Roles y permisos

El catálogo vive en `app/Support/PermisosDelSistema.php` y se administra en
`/admin/roles`: una matriz de módulos (clientes, proyectos, contenido, usuarios)
por acciones (ver, crear, editar, eliminar), más los permisos especiales.

Cada casilla es un permiso que las políticas consultan de verdad, así que
quitarla bloquea la acción en el portal. **El permiso dice qué puede hacer la
persona; la asignación de proyectos dice sobre cuáles**: un creador necesita
`contenido.editar` *y* tener el proyecto asignado.

El rol **admin** no se edita desde esa pantalla. Pasa por `Gate::before`, y
dejarlo editable permitiría que un administrador se cerrara la puerta.

Al volver a sembrar (`RolesSeeder`) se crean los permisos que falten, pero no se
pisa lo que ya se haya ajustado en la pantalla.


## Discos de archivos

| Disco | Ruta | Uso |
|---|---|---|
| `public` | `storage/app/public` | Imágenes de las páginas, logos de los temas (requiere `storage:link`) |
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

**Logos.** Dos: el de la empresa, en `/admin/configuracion`, y el de cada cliente, en su
ficha. `AlmacenDeLogos` los reduce al alto de la barra (96 px) con GD y los guarda en el
disco `public`. Viajan dentro del documento en base64, por eso **no se aceptan SVG**: un
SVG puede traer scripts y el documento se abre en la máquina del cliente.

**Permisos.** `Gate::before` concede todo al rol admin, salvo eliminar su propia cuenta.
Los formularios modales solo se montan para quien tiene permiso: el modal va en el HTML
aunque esté cerrado, así que montarlo siempre filtraría su contenido.

## Comandos útiles

```
php artisan migrate:fresh --seed     Reiniciar la base de datos con datos de prueba
php artisan test                     Ejecutar las pruebas
php artisan test --filter=ClientsTest   Solo las pruebas de clientes
./vendor/bin/pint                    Formatear el código
npm run build                        Compilar estilos y scripts
```
