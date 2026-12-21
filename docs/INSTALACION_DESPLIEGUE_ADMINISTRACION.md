# Instalación, despliegue y administración

Documento técnico **permanente y vivo** del portal «Creador de Contenidos». No pertenece a una
fase: se revisa al cerrar cada fase (regla R-70 de `docs/redesign-editorial-sand/REGLAS_IMPLEMENTACION.md`)
y es la fuente de la que saldrá el futuro `deploy.sh`.

- Creado en la fase 6.7.2 (07/12/2026) a partir del código y la configuración de la rama `crea-contenido`.
- El `README.md` conserva el resumen para empezar a trabajar; **este documento manda** cuando haya diferencias.
- Aquí no hay contraseñas, secretos, tokens ni valores reales del `.env`. Los correos son de ejemplo
  (`correo@ejemplo.com`).

## Cómo leer los estados

Cada procedimiento lleva uno de estos estados:

| Estado | Significado |
|---|---|
| **Implementado y verificado** | Existe en el código y se probó (pruebas automáticas, entorno aislado o el equipo de Alberto). |
| **Implementado, pendiente de verificar en producción** | Existe y se probó en desarrollo, pero no en el servidor definitivo. |
| **Propuesto, pendiente de implementación** | Se describe lo que hará falta; hoy no existe. |
| **Obsoleto o sustituido** | Ya no se usa; se deja para entender instalaciones viejas. |

Todavía **no hay instalación de producción**: nada está «verificado en producción».

## Índice

1. [Instalación nueva (F.1)](#1-instalación-nueva)
2. [Actualización de una instalación existente (F.2)](#2-actualización-de-una-instalación-existente)
3. [Catálogo de comandos (F.3)](#3-catálogo-de-comandos)
4. [Administración y recuperación de acceso (F.4)](#4-administración-y-recuperación-de-acceso)
5. [Seguridad y producción (F.5)](#5-seguridad-y-producción)
6. [Requisitos del futuro `deploy.sh` (F.6)](#6-requisitos-del-futuro-deploysh)
7. [Preparación para el despliegue en producción](#7-preparación-para-el-despliegue-en-producción)
8. [Diagnóstico](#8-diagnóstico)
9. [Historial de cambios del documento](#9-historial-de-cambios-del-documento)

---

## 1. Instalación nueva

### 1.1 Requisitos del servidor

Estado: **Implementado, pendiente de verificar en producción** (verificado en desarrollo con XAMPP y en el entorno aislado).

| Componente | Versión / detalle |
|---|---|
| PHP | 8.2 o superior, con `zip`, `gd` (o `imagick`), `fileinfo`, `mbstring`, `pdo_mysql`, `intl` |
| Composer | 2.x |
| Node.js | 20 o superior; solo para compilar los estilos (`npm run build`). Puede compilarse en el equipo de desarrollo y subir `public/build` |
| MariaDB / MySQL | 10.6+ / 8.0+, `utf8mb4` (`utf8mb4_unicode_ci`). Validado en MariaDB 10.11.14 (suite completa, recuperación, actualización y T-51, fase 6.7.5.1). El MariaDB 10.4.32 del XAMPP de desarrollo es una excepción temporal, no un requisito (5.16) |
| Apache | 2.4 con `mod_rewrite`; el VirtualHost apunta a `public/` y debe permitir `.htaccess` en `storage/app/public` (ver 5.3) |
| `php.ini` (construcciones grandes) | `upload_max_filesize = 32M`, `post_max_size = 64M`, `memory_limit = 512M`, `max_execution_time = 300` |
| OpenSSL (correo cifrado) | Extensión `openssl` de PHP (OpenSSL 1.1.1 o 3.x; verificado con 3.0.13) y el almacén de autoridades de confianza del sistema actualizado (`ca-certificates` en Ubuntu/Debian). Sin ellos no se puede validar el certificado del servidor SMTP y el correo no sale (5.10) |
| `php.ini` (producción) | `zend.exception_ignore_args = On` (valor por omisión de `php.ini-production`): las trazas no llevan argumentos de funciones |

No se instalan servicios externos (CDN, fuentes remotas, avatares remotos): todo se sirve desde el propio servidor.

### 1.2 Variables de entorno (`.env`)

Se parte de `.env.example`. Solo se nombran las variables; los valores reales nunca se escriben aquí.

| Variable | Desarrollo | Producción |
|---|---|---|
| `APP_ENV` | `local` | `production` (decide si los seeders crean cuentas de prueba, R-68) |
| `APP_DEBUG` | `true` | `false` |
| `APP_KEY` | `php artisan key:generate` | Igual, **solo en una instalación nueva**. Se conserva siempre después: cifra la contraseña SMTP y el segundo factor (2FA). Ver 5.9 antes de tocarla |
| `APP_URL` | dirección local | dirección pública con `https://` |
| `DB_*` | base local | base y usuario propios, con contraseña |
| `SESSION_DRIVER` | `database` | `database` (los comandos de acceso cierran sesiones en esta tabla) |
| `CACHE_STORE` | `database` | `database` |
| `QUEUE_CONNECTION` | `database` | `database` |
| `FILESYSTEM_DISK` | `public` | `public` |
| `MAIL_*` | `MAIL_MAILER=log` | Respaldo del correo: solo se usa mientras el correo de Configuración esté apagado o incompleto (ver 1.7). Si no hay ninguno de los dos, las invitaciones y la recuperación por correo no llegan (4.5). Pasa por las mismas reglas de seguridad que el portal (5.10): con `MAIL_USERNAME` exige TLS |
| `MAIL_URL` | sin definir | Sin definir. Si se define, nunca pisa al correo de Configuración y sus opciones `verify_peer` / `require_tls` se ignoran (5.10) |
| `MAIL_SMTP_PERMITIR_SIN_CIFRADO` | sin definir (o `true` solo para un servidor de captura con usuario) | **Sin definir.** En producción se ignora aunque esté en `true` |

### 1.3 Pasos

Estado: **Implementado y verificado** en el entorno aislado (`sa6711.py instalacion`, 43/43, fase 6.7.1.1);
**pendiente de verificar en producción**.

| Paso | Desarrollo (Windows/XAMPP) | Producción (Apache) |
|---|---|---|
| Código y dependencias | `composer install` | `composer install --no-dev --optimize-autoloader` |
| Entorno | copiar `.env.example` a `.env`, `php artisan key:generate` | igual, con `APP_ENV=production` y `APP_DEBUG=false` |
| Base de datos | `php artisan migrate --seed` (siembra también cuentas de prueba) | `php artisan migrate --force` y `php artisan db:seed --force` (roles, ajustes y plantillas; **ninguna cuenta**) |
| Enlace de archivos públicos | `php artisan storage:link` | igual |
| Estilos | `npm install` y `npm run build` (o `npm run dev` mientras se trabaja) | `npm ci && npm run build`, o subir `public/build` compilado |
| Cuenta Super Admin | opcional en desarrollo | `php artisan user:super-admin` (interactivo, ver 4.2) |
| Permisos de carpetas | — | escritura para el usuario de Apache en `storage/` y `bootstrap/cache/` |
| Cachés | — | `php artisan config:cache`, `route:cache`, `view:cache` |
| Cola y tareas | — | ver 5.6 y 5.7 (configuración provisional) |

### 1.4 Primer acceso del Super Admin

Estado: **Implementado y verificado** (pruebas `SuperAdminTest`, `ContrasenaProvisionalTest` y `sa6711.py`).

1. `user:super-admin` pide nombre y correo, genera una **contraseña provisional** y la muestra **una sola vez**.
   Vence a las **72 horas**. No se guarda en archivos ni en logs.
2. La persona entra con esa contraseña. El portal solo deja ver «Establece tu contraseña» y cerrar sesión.
3. Elige la contraseña definitiva (se pide la actual; no puede repetir la provisional). El portal cierra la sesión.
4. Entra de nuevo con la contraseña definitiva.

**Recorrido completo de una instalación nueva (6.7.5, O.4).** Estado: **Implementado y verificado** en el entorno
aislado (navegador y pruebas automáticas); **pendiente de verificar en producción**.

| Paso | Pantalla | Qué ve la persona |
|---|---|---|
| 1 | `/` (Welcome) | Marca Doc’s Studio, empresa emisora si ya existe, selector de tema e «Iniciar sesión» |
| 2 | `/login` | Panel editorial (marca, frase, empresa emisora) y formulario «Iniciar sesión». El tema elegido en Welcome se conserva |
| 3 | `/establecer-contrasena` | La misma composición, sin «Volver al inicio» ni enlaces al portal: solo el cambio y «Cerrar sesión» |
| 4 | `/login` | «Tu contraseña quedó actualizada. Inicia sesión con la nueva.» |
| 5 | `/admin` | El portal, con el mismo tema |

Si la verificación en dos pasos está activa, entre el paso 4 y el 5 aparece «Verificación en dos pasos» (5.14). En una
instalación sin empresa emisora configurada, el panel muestra solo la marca y la frase; la empresa aparece en cuanto se
guarda en Configuración › Empresa (1.6).

### 1.5 Comprobaciones posteriores a la instalación

Estado: **Implementado y verificado** en desarrollo; **pendiente de verificar en producción**.

- `/login` carga con estilos (si no, falta `npm run build` o subir `public/build`), con la marca Doc’s Studio, una
  frase en el panel (en pantallas anchas) y sin enlace de registro (5.14).
- El Super Admin entra, cambia la contraseña y ve Usuarios, Roles y permisos y Configuración.
- `Roles y permisos` muestra Administrador y Creador, y la tarjeta informativa de la cuenta Super Admin.
- Una imagen subida se ve en `/storage/...` y un archivo `.php` dentro de `storage/app/public` responde 403 (5.3).
- Una construcción de prueba pasa de «En cola» a «Lista» (requiere el worker, 5.6).
- `php artisan about` muestra `production`, depuración desactivada y las cachés hechas.
- Configuración › Empresa: la empresa que emite tiene nombre y, si se quiere, logotipo (1.6).
- Configuración › Correo: «Guardado: encendido» y una prueba de envío aceptada a un buzón propio (1.7).

### 1.6 Configuración inicial del portal: empresas emisoras y logotipos

Estado: **Implementado y verificado** en el entorno aislado (fase 6.7.3, `config673.py` y pruebas
`ConfiguracionEditorialSandTest`, `EmisoresTest`, `IdentidadTest`, `SeguridadDeSubidasTest`);
**pendiente de verificar en producción**.

Después del primer acceso del Super Admin, en **Configuración › Empresa**:

1. **Quién emite.** Hay exactamente dos empresas emisoras (1 y 2). La marcada firma los documentos que se construyan
   desde ese momento y aparece en la pantalla de acceso. Cambiarla cambia de golpe el nombre, el color, el pie y el
   logotipo; los datos de la otra se conservan.
2. **Datos de cada empresa.**

   | Campo | Regla real |
   |---|---|
   | Nombre | Obligatorio solo en la que emite; hasta 120 caracteres |
   | Sitio web | Opcional; hasta 255 |
   | Correo | Opcional; dirección válida |
   | Teléfono | Opcional; hasta 50 |
   | Color de marca | Obligatorio, `#` y seis dígitos hexadecimales. Es el color de la banda de los correos |
   | Pie del documento | Opcional; hasta 160. Vacío: se usa el nombre de la empresa |

3. **Logotipo.**
   - Formatos: **PNG, JPG/JPEG o WebP**, hasta **2 MB**. **SVG no** (podría traer scripts dentro del documento).
     Se valida el contenido real del archivo (`ContenidoReal`, T-34), no solo la extensión.
   - Al guardar se reduce a **96 px de alto**, conservando proporción y transparencia, y se guarda como PNG en
     `storage/app/public/logos/emisor{1|2}-<aleatorio>.png` (nombre puesto por la aplicación). Requiere la extensión
     `gd` de PHP; sin ella se guarda el archivo original.
   - El temporal de la subida va al disco privado (`storage/app/private/livewire-tmp`), nunca al público.
   - Elegir una imagen solo la muestra: se aplica con **Guardar cambios**. «Descartar selección» la retira sin tocar
     lo guardado.
   - **Quitar logotipo** pide confirmación y actúa **en el momento** (borra el archivo y guarda el ajuste, sin
     esperar a Guardar cambios).
   - La vista previa puede verse sobre fondo claro u oscuro para comprobar logotipos con transparencia; la imagen no
     se modifica.
4. **Relación con los documentos.** El logotipo viaja **incrustado** (base64) en cada documento construido, así que
   los documentos ya construidos no cambian si después se cambia o quita. La vista previa del portal lo carga desde
   `/storage`.
5. Se guarda con **Guardar cambios**; los ajustes viven en la tabla `settings` y en la caché de la aplicación, y se
   aplican en la siguiente petición (no hace falta limpiar cachés).

**Comprobaciones:** el logotipo se ve en la vista previa y en la pantalla de acceso; `https://…/storage/logos/<archivo>.png`
responde 200; una construcción de prueba lo muestra arriba a la izquierda. Después de instalar o migrar, validar la
identidad documental con el procedimiento de 5.12.

### 1.7 Correo SMTP

Estado: **Implementado y verificado** en el entorno aislado con un servidor SMTP controlado local (con TLS y una
autoridad certificadora de pruebas) y credenciales ficticias (fases 6.7.3 y 6.7.3.1); **pendiente de verificar en
producción** con el servidor real.

**Requisitos:** un buzón con envío SMTP autenticado, el servidor y el puerto, el tipo de cifrado, y que el servidor
del portal pueda salir a ese puerto (cortafuegos).

**Campos de Configuración › Correo (SMTP):**

| Campo | Regla real | Nota |
|---|---|---|
| Usar este correo | Casilla | Encendido y completo: todo correo del portal sale con estos datos |
| Servidor | Obligatorio si está encendido; hasta 255 | Por omisión `smtp.office365.com` |
| Puerto | Obligatorio si está encendido; 1 a 65535 | Por omisión 587 |
| Cifrado | `tls` (**STARTTLS obligatorio**) o `ssl` (**TLS implícito**) | En los dos el portal exige cifrado y certificado válido; no hay opción sin cifrar (5.10) |
| Usuario | Obligatorio si está encendido; dirección de correo | |
| Contraseña | Hasta 255; obligatoria para encender si no hay una guardada | Se guarda **cifrada con `APP_KEY`**; nunca se muestra; vacía al guardar = se conserva |
| Correo remitente | Opcional; dirección válida | Vacío: la cuenta de usuario |
| Nombre del remitente | Opcional; hasta 120 | Vacío: el nombre de la empresa que emite |

**Qué configuración manda (verificado en `ConfiguradorDeCorreo` y `AppServiceProvider`):**

- Si el correo de Configuración está **encendido y completo** (servidor, usuario y una contraseña que se pueda
  descifrar), se aplica en cada proceso justo antes del primer envío y **tiene prioridad sobre `MAIL_*` del `.env`**.
- Si está **apagado o incompleto**, el portal no toca nada y el correo sale con `MAIL_*` del `.env` (en desarrollo,
  `MAIL_MAILER=log`, que solo escribe en el log).
- Los correos se mandan en la misma petición (no van a la cola), así que un cambio guardado se aplica en el siguiente
  envío sin reiniciar nada.
- No hay operación para borrar la contraseña guardada: apagar el correo la conserva sin usarla. Para sustituirla,
  escribir una nueva y guardar.

**Guardar y probar:**

1. Completar los campos y **Guardar correo**. Guardar **no comprueba** la conexión.
2. En **Prueba de envío**, escribir un buzón propio y pulsar **Enviar prueba**. La prueba usa la configuración
   **guardada**, no lo escrito sin guardar.
3. Interpretar el resultado:

   | Resultado en pantalla | Qué significa |
   |---|---|
   | «El servidor aceptó el mensaje» + «Conexión: STARTTLS obligatorio / TLS implícito, certificado verificado» | El servidor SMTP lo aceptó por una conexión cifrada y verificada. **Aceptado no es recibido**: revisar la bandeja y no deseados |
   | «No se envió: el correo no está listo» | Está apagado o le falta servidor, usuario o contraseña guardados |
   | «Envío cancelado por seguridad» | Sin STARTTLS, negociación TLS fallida o certificado inválido. El portal cortó **antes** de enviar usuario, contraseña o mensaje |
   | «El servidor rechazó el usuario o la contraseña» | Error de autenticación (535, 534, 530…), ya dentro del canal cifrado |
   | «No se pudo conectar con el servidor» | DNS, servidor no disponible, tiempo agotado o conexión fallida |
   | «No se pudo enviar» | El servidor rechazó el mensaje o respondió algo no reconocido |

   **Detalle técnico** (desplegable, desde 6.7.3.1): solo datos estructurados — categoría, código SMTP, etapa
   (conexión, cifrado, autenticación, envío), modalidad de seguridad y qué hacer. **Nunca** el mensaje de la
   excepción, la traza, la conversación SMTP, el usuario ni la contraseña (T-55). Las categorías posibles están en
   5.11.

**Diagnóstico habitual:** contraseña de aplicación exigida por el proveedor (Office 365 y otros); el puerto y el modo
deben coincidir con lo que ofrece el proveedor (habitualmente 587 con STARTTLS y 465 con TLS implícito, pero manda el
proveedor); el proveedor solo permite enviar como la cuenta autenticada (dejar vacío el correo remitente); salida al
puerto bloqueada en el servidor. Guía completa en 5.11.

**Invitaciones y recuperación:** con el correo funcionando, comprobar una invitación de alta y un «¿Olvidaste tu
contraseña?» con cuentas de prueba propias.

---

## 2. Actualización de una instalación existente

Estado: **Implementado y verificado** en el entorno aislado (`sa6711.py actualizacion`, 10/10, fase 6.7.1.1; repetido
en la 6.7.5.1 desde bases previas a Super Admin generadas con el código de `a2c5d1a`, en SQLite y MariaDB 10.11.14:
`actualiza6751.py`, 24/24 en cada motor); **pendiente de verificar en producción**.

1. **Respaldo** de la base de datos y de `storage/app` antes de tocar nada (5.8).
2. Modo mantenimiento: `php artisan down`.
3. Código: `git pull` (o subir los archivos) y `composer install --no-dev --optimize-autoloader`.
4. Migraciones: `php artisan migrate --force`.
5. Roles y permisos que falten: `php artisan db:seed --class=RolesSeeder --force`. No borra roles personalizados ni
   cambia permisos ya ajustados; solo agrega lo que falta (R-68).
6. Estilos: `npm ci && npm run build` o subir `public/build`.
7. Cachés: `php artisan config:cache`, `route:cache`, `view:cache`.
8. Worker: `php artisan queue:restart` (5.6).
9. `php artisan up`.
10. Si la instalación **no tiene** cuenta Super Admin: promover a un administrador existente, sin cambiar su
    contraseña: `php artisan user:super-admin --promover=correo@ejemplo.com` (interactivo, 4.3).
11. Comprobaciones de 1.5.

**Reproducción histórica (8.0.3, P-03).** Desde el árbol completo de `a2c5d1a` (git archive en una carpeta aislada,
base y storage ficticios) hasta el código de la 8.0.3: SQLite 34/34, MariaDB 10.11.14 34/34 y SQLite con correos en
conflicto 37/37 (`--pretend` lista `cuenta_protegida…` y `normalizar_correos…`; ids, contraseñas, `remember_token`,
roles, permisos directos, proyectos y sesiones sin cambios; correos normalizados; promoción con el correo en otra
capitalización; el promovido entra por `/login`). Procedimiento en GUIA §18.

**Qué se comprobó en la actualización (6.7.5.1).** `migrate --pretend` muestra solo
`2026_12_06_120000_cuenta_protegida_y_contrasena_provisional` y no toca la base; `migrate` agrega `cuenta_protegida`
(nula, índice único), `debe_cambiar_password` (falso) y `password_provisional_vence` (nula) sin cambiar ningún dato,
contraseña, sesión ni token; una segunda ejecución no tiene nada pendiente. `RolesSeeder` agrega el rol `super-admin`
(sin permisos ni titulares) y no cambia permisos de roles, asignaciones de roles, permisos directos ni asignaciones a
proyectos; ejecutarlo dos veces no cambia nada (idempotente, sin escalada). `user:super-admin --promover` rechaza a quien
no es administrador, no cambia nada sin confirmar, promueve con confirmación sin tocar la contraseña, rechaza un segundo
Super Admin, y la cuenta promovida entra con su contraseña de siempre.

**Revertir la migración (`migrate:rollback --step=1`).** Quita las tres columnas y el índice sin tocar otros datos, pero
**la marca de Super Admin se pierde** mientras el rol `super-admin` sigue asignado; al volver a migrar ninguna cuenta queda
protegida. Si alguna vez se revierte, después de migrar de nuevo hay que repetir
`php artisan user:super-admin --promover=correo@ejemplo.com`. Solo con respaldo previo.

> No usar `db:seed` completo en una actualización si no hace falta: en producción no crea cuentas, pero
> `RolesSeeder` es lo único que una actualización necesita.

---

## 3. Catálogo de comandos

Verificado contra el código (`app/Console/Commands`, `routes/console.php`, `config/*`, `composer.json` y
`package.json`) el 07/12/2026. **No es una secuencia obligatoria**: cada comando dice cuándo usarlo.
Las categorías son: instalación, actualización, mantenimiento y recuperación.

### `php artisan user:super-admin`

| | |
|---|---|
| Qué hace | Crea la cuenta Super Admin protegida (roles `admin` y `super-admin`, `cuenta_protegida`) con una contraseña provisional generada |
| Cuándo | Instalación nueva, una vez que existen los roles |
| Categoría | Instalación |
| Requisitos | Migraciones aplicadas y roles sembrados (si faltan, lo dice y no crea nada); terminal interactiva |
| Modifica la BD | Sí: una fila en `users` y sus roles |
| Contraseñas, roles o sesiones | Genera una contraseña provisional (vence en 72 h) y asigna roles |
| Interactivo | Sí. Rechaza `--no-interaction` |
| Resultado esperado | Muestra la contraseña provisional una sola vez. Si ya existe un Super Admin, termina con error y no cambia nada |
| Precauciones | Copiar la contraseña en el momento; no ejecutarlo desde scripts desatendidos ni redirigir la salida a archivos |
| Ejemplo | `php artisan user:super-admin` |
| Estado | Implementado y verificado |

### `php artisan user:super-admin --promover=correo@ejemplo.com`

| | |
|---|---|
| Qué hace | Convierte a un **administrador existente** en la cuenta Super Admin |
| Cuándo | Instalación que ya tiene usuarios y aún no tiene Super Admin |
| Categoría | Actualización |
| Requisitos | El correo existe y tiene rol `admin`; no hay otro Super Admin; terminal interactiva |
| Modifica la BD | Sí: agrega el rol `super-admin` y marca `cuenta_protegida` |
| Contraseñas, roles o sesiones | Conserva su contraseña, sus datos y sus sesiones |
| Interactivo | Sí: pide confirmación (por omisión «no») |
| Resultado esperado | La cuenta queda protegida; si el correo no es administrador, no cambia nada |
| Precauciones | Nunca elige a nadie automáticamente; comprobar el correo antes |
| Ejemplo | `php artisan user:super-admin --promover=correo@ejemplo.com` |
| Estado | Implementado y verificado |

### `php artisan user:password correo@ejemplo.com`

| | |
|---|---|
| Qué hace | Pone una contraseña provisional (generada o escrita dos veces de forma oculta) a una cuenta existente |
| Cuándo | Recuperación de acceso sin correo (SMTP caído, Super Admin sin acceso) |
| Categoría | Recuperación |
| Requisitos | La cuenta existe; terminal interactiva. `--generar` salta la pregunta y la genera |
| Modifica la BD | Sí: contraseña (solo el hash), indicador y vencimiento de provisional, sesiones y «recordarme» |
| Contraseñas, roles o sesiones | Cambia la contraseña, cierra todas sus sesiones y la cookie «recordarme». No cambia rol, permisos ni verificación en dos pasos |
| Interactivo | Sí. Rechaza `--no-interaction`; la contraseña nunca va como argumento |
| Resultado esperado | Muestra la provisional generada una vez; vence en 72 h; en el siguiente acceso se exige cambiarla |
| Precauciones | No crea cuentas: si el correo no existe, termina con error |
| Ejemplo | `php artisan user:password correo@ejemplo.com` |
| Estado | Implementado y verificado |

### `php artisan migrate`

| | |
|---|---|
| Qué hace | Aplica las migraciones pendientes |
| Cuándo | Instalación y cada actualización que traiga migraciones |
| Categoría | Instalación, actualización |
| Requisitos | `.env` con la base correcta; respaldo previo en producción |
| Modifica la BD | Sí (estructura) |
| Contraseñas, roles o sesiones | No directamente |
| Interactivo | En producción pide confirmación; en scripts usar `--force` |
| Resultado esperado | «Nothing to migrate» o la lista aplicada |
| Precauciones | Nunca `migrate:fresh` ni `migrate:reset` en producción: borran todo |
| Ejemplo | `php artisan migrate --force` |
| Estado | Implementado y verificado |

### `php artisan db:seed --class=RolesSeeder`

| | |
|---|---|
| Qué hace | Crea los roles `admin`, `creador` y `super-admin` y los 16 permisos que falten |
| Cuándo | Instalación (incluido en `db:seed`) y actualizaciones |
| Categoría | Instalación, actualización |
| Requisitos | Migraciones aplicadas |
| Modifica la BD | Sí: solo agrega lo que falta; respeta roles personalizados y permisos ajustados |
| Contraseñas, roles o sesiones | Roles y permisos; no toca cuentas ni contraseñas |
| Interactivo | En producción pide confirmación; usar `--force` |
| Resultado esperado | Sin cambios si todo existía |
| Precauciones | Es el único seeder necesario en una actualización |
| Ejemplo | `php artisan db:seed --class=RolesSeeder --force` |
| Estado | Implementado y verificado |

### `npm run build`

| | |
|---|---|
| Qué hace | Compila estilos y scripts con Vite en `public/build` |
| Cuándo | Después de cambios en `resources/css`, `resources/js` o en clases de las vistas |
| Categoría | Instalación, actualización (build) |
| Requisitos | Node 20+ y `npm ci` o `npm install` previo |
| Modifica la BD | No |
| Contraseñas, roles o sesiones | No |
| Interactivo | No |
| Resultado esperado | «built in …» y un `public/build/manifest.json` nuevo |
| Precauciones | Puede hacerse en el equipo de desarrollo y subir `public/build`; en producción no se usa `npm run dev` |
| Ejemplo | `npm ci && npm run build` |
| Estado | Implementado y verificado |

### `php artisan config:clear`

| | |
|---|---|
| Qué hace | Borra la caché de configuración |
| Cuándo | Tras cambiar el `.env` o un archivo de `config/` |
| Categoría | Mantenimiento |
| Requisitos | Ninguno |
| Modifica la BD | No |
| Contraseñas, roles o sesiones | No |
| Interactivo | No |
| Resultado esperado | «Configuration cache cleared» |
| Precauciones | En producción, volver a generar con `config:cache`; con la caché hecha, `env()` fuera de `config/` devuelve `null` |
| Ejemplo | `php artisan config:clear && php artisan config:cache` |
| Estado | Implementado y verificado |

### `php artisan view:clear`

| | |
|---|---|
| Qué hace | Borra las vistas Blade compiladas |
| Cuándo | Tras actualizar vistas si se ve una versión vieja |
| Categoría | Mantenimiento |
| Requisitos | Ninguno |
| Modifica la BD | No |
| Contraseñas, roles o sesiones | No |
| Interactivo | No |
| Resultado esperado | «Compiled views cleared» |
| Precauciones | En producción, regenerar con `view:cache` |
| Ejemplo | `php artisan view:clear` |
| Estado | Implementado y verificado |

### `php artisan cache:clear`

| | |
|---|---|
| Qué hace | Vacía la caché de la aplicación (`CACHE_STORE=database`) |
| Cuándo | Diagnóstico; permisos que no se reflejan; desbloquear intentos de inicio de sesión |
| Categoría | Mantenimiento, recuperación |
| Requisitos | Ninguno |
| Modifica la BD | Sí: vacía la tabla `cache` |
| Contraseñas, roles o sesiones | No cambia contraseñas ni roles; **reinicia los contadores de intentos de inicio de sesión** y la caché de permisos de Spatie. No cierra sesiones (`SESSION_DRIVER=database`) |
| Interactivo | No |
| Resultado esperado | «Application cache cleared» |
| Precauciones | Ninguna destructiva; no sustituye a `config:clear` ni `view:clear` |
| Ejemplo | `php artisan cache:clear` |
| Estado | Implementado y verificado |

### `php artisan test`

| | |
|---|---|
| Qué hace | Ejecuta las pruebas automáticas (PHPUnit) |
| Cuándo | Desarrollo y antes de desplegar |
| Categoría | Mantenimiento (desarrollo) |
| Requisitos | Dependencias de desarrollo (`composer install` sin `--no-dev`); usa su propia base de pruebas |
| Modifica la BD | No la operativa: el verificador de aislamiento (5.16) detiene todo si la base no es de pruebas |
| Contraseñas, roles o sesiones | No en la instalación real |
| Interactivo | No |
| Resultado esperado | Todas en verde (10/12/2026, fase 6.7.5.1: 663 pruebas, 632 aprobadas, 31 omitidas, en SQLite y en MariaDB 10.11.14). En XAMPP, usar los procedimientos de 5.16 |
| Precauciones | **No ejecutar en el servidor de producción**: no tiene dependencias de desarrollo y no es su lugar |
| Ejemplo | `php artisan test --filter=RolesYPermisosTest` |
| Estado | Implementado y verificado |

### `php artisan queue:work`

| | |
|---|---|
| Qué hace | Procesa la cola `database`: las construcciones del documento y del paquete del cliente |
| Cuándo | Siempre que se quiera construir; en el servidor, de forma permanente o periódica |
| Categoría | Mantenimiento (producción) |
| Requisitos | Tabla `jobs`; mismo usuario que Apache para escribir en `storage` |
| Modifica la BD | Sí: `jobs`, `failed_jobs`, `builds` |
| Contraseñas, roles o sesiones | No |
| Interactivo | No |
| Resultado esperado | Las construcciones pasan de «En cola» a «Lista» o «Falló» |
| Precauciones | Los jobs tienen `timeout` de 900 s (documento) y 1 800 s (paquete) y `retry_after` de la cola es 90 s: **configuración no definitiva hasta las fases 8.1 y 8.2** (5.6) |
| Ejemplo | `php artisan queue:work --stop-when-empty` (lo que hoy indica el README para cron) |
| Estado | Implementado, pendiente de verificar en producción |

### `php artisan queue:restart`

| | |
|---|---|
| Qué hace | Pide a los workers en marcha que terminen su trabajo actual y se detengan, para que arranquen con el código nuevo |
| Cuándo | Después de cada actualización de código |
| Categoría | Actualización |
| Requisitos | Caché funcionando (la señal se guarda ahí) |
| Modifica la BD | Sí: una entrada en la caché |
| Contraseñas, roles o sesiones | No |
| Interactivo | No |
| Resultado esperado | «Broadcasting queue restart signal» |
| Precauciones | Solo sirve si algo vuelve a arrancar el worker (supervisor o cron) |
| Ejemplo | `php artisan queue:restart` |
| Estado | Implementado, pendiente de verificar en producción |

### `php artisan schedule:run`

| | |
|---|---|
| Qué hace | Ejecuta las tareas programadas que tocan: `contenido:revisar-cola` (cada 5 min) y `contenido:limpiar-construcciones` (diario a las 03:30) |
| Cuándo | Cada minuto desde cron en el servidor |
| Categoría | Mantenimiento (producción) |
| Requisitos | Entrada de cron del usuario de Apache |
| Modifica la BD | Sí: estados de construcciones perdidas y archivos viejos de construcciones (conserva el historial) |
| Contraseñas, roles o sesiones | No |
| Interactivo | No |
| Resultado esperado | Sin salida si no toca nada |
| Precauciones | Sin esta entrada, la limpieza solo ocurre al construir y la revisión de la cola solo al abrir Construcciones |
| Ejemplo | `* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1` |
| Estado | Implementado (tareas definidas en `routes/console.php`), entrada de cron **pendiente de implementación** en el servidor |

### `openssl s_client -starttls smtp -connect <servidor>:<puerto> -servername <servidor> -verify_hostname <servidor> -brief`

| | |
|---|---|
| Qué hace | Abre una conexión al servidor SMTP, pide STARTTLS y muestra el protocolo, el certificado y si la verificación de cadena, vigencia y nombre es correcta. **No autentica ni envía correo** |
| Cuándo | Cuando la prueba de envío dice «Envío cancelado por seguridad» y hace falta saber si es el certificado, el nombre o la falta de STARTTLS. Para TLS implícito (465): quitar `-starttls smtp` |
| Categoría | Diagnóstico (solo lectura) |
| Requisitos | Paquete `openssl` en el servidor; salida de red al puerto |
| Modifica la BD | No |
| Contraseñas, roles o sesiones | No. **No escribir credenciales** en la sesión (escribir `QUIT` para salir) |
| Interactivo | Sí, queda conectado; `echo QUIT \| openssl s_client …` para que termine solo |
| Resultado esperado | `Verification: OK` y `Verified peername: <servidor>`. Fallos típicos: `Didn't find STARTTLS in server response` (sin STARTTLS), `certificate has expired`, `unable to get local issuer certificate` (autoridad no confiable), `hostname mismatch` |
| Precauciones | Usa el almacén de confianza de OpenSSL del sistema, que es el mismo que usa PHP. Para una CA privada añadir `-CAfile /ruta/ca.pem` |
| Ejemplo | `echo QUIT \| openssl s_client -starttls smtp -connect smtp.ejemplo.com:587 -servername smtp.ejemplo.com -verify_hostname smtp.ejemplo.com -brief` |
| Estado | **Verificado** en la fase 6.7.3.1 solo contra el servidor SMTP controlado local (válido, caducado, sin STARTTLS). No se ejecutó contra servidores reales |

### Otros comandos del proyecto (referencia)

| Comando | Para qué | Estado |
|---|---|---|
| `php artisan contenido:importar` | Importar una carpeta del generador anterior | Implementado y verificado |
| `php artisan contenido:validar-word` / `contenido:convertir-word` | Revisar y convertir un .docx antes de importar | Implementado y verificado |
| `php artisan contenido:revisar-apariencias` | Ver el estilo y colores con que sale cada documento | Implementado y verificado |
| `php artisan migrate:fresh --seed` | Reiniciar la base con datos de prueba. **Solo desarrollo**: borra todo | Implementado y verificado |
| `./vendor/bin/pint` | Formatear el código (desarrollo) | Implementado y verificado |

---

## 4. Administración y recuperación de acceso

### 4.1 Super Admin, Administrador, Creador y roles personalizados

Estado: **Implementado y verificado** (R-65, R-66; pruebas `SuperAdminTest`, `IntegridadAdministrativaTest`, `RolesEditorialSandTest`).

| | Super Admin | Administrador | Creador | Rol personalizado |
|---|---|---|---|---|
| Qué es | **Una cuenta protegida**, no un rol asignable | Rol del sistema | Rol del sistema | Rol creado en Roles y permisos |
| Cuántas | Una por instalación (índice único) | Las que se quieran | Las que se quieran | Las que se quieran |
| Acceso | Todo lo de administrador | Toda la administración (no se edita en Roles y permisos) | Todos los clientes y proyectos; lo que puede hacer lo deciden sus casillas | Lo que marquen sus casillas |
| Se crea | Solo por consola (`user:super-admin`) | Desde Usuarios | Desde Usuarios | El rol en Roles y permisos; las personas en Usuarios |
| Se elimina o degrada desde el portal | Nunca | Sí, salvo dejar el sistema sin administradores (T-51) | Sí | Si nadie lo tiene |
| En Roles y permisos | Tarjeta informativa de solo lectura, fuera de la matriz | Solo lectura | Editable | Editable y eliminable |

La asignación de proyectos **no limita el acceso**: indica quién está a cargo y quién recibe los avisos de notas de
revisión y construcciones de ese proyecto (los administradores reciben los de todos).

### 4.2 Crear la cuenta Super Admin

Ver 1.4 y el comando `user:super-admin`. Si ya existe, el comando no crea otra ni cambia la existente.

### 4.3 Promover a un administrador existente

`php artisan user:super-admin --promover=correo@ejemplo.com`. Conserva su contraseña. Solo para instalaciones
que todavía no tienen Super Admin. Mientras no exista, el portal impide igualmente quedarse sin administradores.

### 4.4 Recuperar el acceso desde consola

Estado: **Implementado y verificado** (`ContrasenaProvisionalTest`).

1. `php artisan user:password correo@ejemplo.com` y elegir «Generarla».
2. Entregar la contraseña provisional a la persona por un medio seguro. Vence a las 72 horas.
3. Todas sus sesiones y su «recordarme» quedan cerrados al momento.
4. En el siguiente acceso, el portal exige elegir una contraseña nueva, cierra la sesión y pide entrar otra vez.
5. Si la provisional vence antes de usarla, el portal cierra la sesión y pide solicitar otra: repetir el paso 1.

**Qué ve la persona (6.7.5, O.5).** Con la provisional entra por `/login` y llega a «Establece tu contraseña», con la
misma composición de las pantallas de acceso pero sin «Volver al inicio» ni enlaces al portal. Si la provisional ya
venció, vuelve a `/login` con el aviso «Tu contraseña provisional venció. Pide una nueva a quien administra el portal.»
El tema (claro u oscuro) se conserva durante todo el cambio.

### 4.5 Recuperación sin correo

Estado: **Implementado y verificado**.

Las invitaciones y «¿Olvidaste tu contraseña?» dependen del correo de Configuración o, si está apagado, de `MAIL_*`
(1.7). Sin correo configurado, la única vía es la consola (4.4). Esto incluye al propio Super Admin.

### 4.6 Pérdida del segundo factor (2FA)

Estado: **Implementado y verificado** el límite; el procedimiento manual es el **autorizado actualmente**.

- `user:password` **no desactiva** la verificación en dos pasos.
- Primero, usar uno de los **códigos de recuperación** que el portal muestra al activarla.
- Sin códigos, alguien con acceso al servidor debe vaciar las columnas `two_factor_*` de esa cuenta en la base de
  datos (respaldo previo), y la persona vuelve a activarla desde Perfil.
- **Propuesto, pendiente de implementación:** un comando de consola para retirar el 2FA de una cuenta sin editar la
  base a mano. Necesita autorización.

---

## 5. Seguridad y producción

### 5.1 Temporal de Livewire en disco privado (T-34)

Estado: **Implementado y verificado** (6.6.6.1; Alberto lo validó en su XAMPP el 04/12/2026); **pendiente de verificar en producción**.

`config/livewire.php` usa el disco `local` (privado) para los temporales, con la unión de extensiones
`png, jpg, jpeg, gif, webp, pdf, docx` y el límite de 12 MB. Cada subida valida además el contenido real
(`App\Rules\ContenidoReal`) y los nombres en disco los pone la aplicación (R-53). **No volver a usar almacenamiento
temporal público.**

### 5.2 Arquitectura administrativa (T-51)

Estado: **Implementado y verificado** (6.7.1.1).

Ninguna operación deja el sistema sin administradores; las que cambian quién administra van en una transacción con
`CuentaProtegida::serializar()` (R-66). Verificado con dos procesos simultáneos en MariaDB 10.11.

### 5.3 Protección de `/storage` en Apache

Estado: **Implementado y verificado** en Apache 2.4 + mod_php (entorno aislado) y en XAMPP; **pendiente de verificar en producción**.

`storage/app/public/.htaccess` solo entrega `png`, `jpg`, `jpeg`, `gif`, `webp` y `pdf`, no ejecuta nada y envía
`nosniff`. Se versiona y no se borra. Requiere que el VirtualHost permita `.htaccess` en esa carpeta
(`AllowOverride All`, o al menos `FileInfo AuthConfig Options Indexes`).

**Comprobación en el servidor** (con un archivo inocuo, nunca código real):

1. Crear `storage/app/public/prueba.php` con un texto cualquiera y pedir `https://…/storage/prueba.php` → debe dar **403**.
2. Pedir una imagen existente → **200** con la cabecera `X-Content-Type-Options: nosniff`.
3. Borrar el archivo de prueba.

Si el paso 1 devuelve el texto o lo ejecuta, Apache no está leyendo el `.htaccess`: revisar `AllowOverride` (sin
modificar configuraciones globales sin autorización).

### 5.4 HTTPS

Estado: **Propuesto, pendiente de implementación.** El portal no fuerza HTTPS por código. En producción: certificado
en Apache, redirección de HTTP a HTTPS en el VirtualHost y `APP_URL` con `https://`. Comprobar después que las
cookies de sesión salen con `Secure` (`SESSION_SECURE_COOKIE=true` si hiciera falta).

### 5.5 Seeders en producción y cuentas con contraseña conocida

Estado: **Implementado y verificado** (R-68).

- Con `APP_ENV=production`, `db:seed` crea roles, ajustes y plantillas, **pero ninguna cuenta**.
- Las cuentas de prueba (`admin@local.test`, etc., con contraseña conocida) solo existen en desarrollo. **Nunca** copiar
  una base de desarrollo a producción.
- Comprobación: en producción, la tabla `users` no debe tener correos `@local.test`.
- El registro público está desactivado (`config/fortify.php`).

### 5.6 Worker de la cola

Estado: **Implementado, pendiente de verificar en producción. Configuración no definitiva** mientras sigan pendientes
las fases 8.1 (motor de construcción: T-19, T-20, T-21 y `retry_after`) y 8.2 (notificaciones, T-48).

- Hoy el README indica un cron cada minuto con `php artisan queue:work --stop-when-empty --tries=3`.
  Los jobs declaran `tries = 1`, que manda sobre `--tries`.
- `retry_after` (90 s) es menor que el `timeout` de los jobs (900 s y 1 800 s): una construcción larga podría
  volver a la cola mientras sigue corriendo. Se decidirá en la 8.1.
- Alternativa a evaluar en la 8.1: worker permanente con supervisor o un servicio de systemd, y `queue:restart` en cada despliegue.

### 5.7 Tareas programadas

Estado: tareas **implementadas** (`routes/console.php`); entrada de cron **propuesta, pendiente de implementación**.
Ver `schedule:run` en el catálogo.

### 5.8 Respaldos y restauración

Estado: **Propuesto, pendiente de implementación.** Nada de esto se ha probado todavía en un servidor.

- Qué respaldar:
  - La base de datos (volcado con `mysqldump` o `mariadb-dump`): usuarios, roles, proyectos y la tabla `settings`
    (empresas emisoras y correo, con la contraseña SMTP cifrada).
  - `storage/app` completo: `public/` (logotipos de empresas y clientes, capturas y PDF de los proyectos) y
    `private/` (temporales y archivos privados). `builds/` guarda los documentos construidos.
  - El `.env`, y en particular **`APP_KEY`**, en un lugar seguro y separado del volcado (5.9). Sin la misma
    `APP_KEY`, el volcado se restaura pero la contraseña SMTP y el 2FA no se pueden descifrar.
- Migración a otro servidor: copiar código, `.env` **con la misma `APP_KEY`**, volcado y `storage/app`; después
  `storage:link`, `cache:clear` y las comprobaciones de 1.5. **No** ejecutar `key:generate`.
- Cuándo: diario, y siempre antes de una actualización.
- Restaurar: modo mantenimiento, cargar el volcado, reponer `storage/app`, `php artisan storage:link` si hace falta,
  `cache:clear`, `config:cache`, `queue:restart`, `up`, y las comprobaciones de 1.5.
- Probar la restauración en un entorno aparte antes de necesitarla.

### 5.9 `APP_KEY` y credenciales cifradas

Estado: **Implementado y verificado** el comportamiento (revisado en el código el 07/12/2026; el aviso de contraseña
ilegible lo cubre `ConfiguracionEditorialSandTest`). Los procedimientos de esta sección **no se han ejecutado** en
ninguna instalación real.

**Qué cifra `APP_KEY` en esta instalación (según el código):**

| Dato | Dónde | Si la clave cambia o se pierde |
|---|---|---|
| Contraseña SMTP de Configuración | `settings.correo_clave` (`Crypt::encryptString`) | No se puede descifrar: el portal la trata como ausente, deja de usar el correo de Configuración, vuelve a `MAIL_*` del `.env` y muestra «contraseña guardada que no se puede descifrar». Hay que escribirla de nuevo |
| Secreto y códigos de recuperación del 2FA | `users.two_factor_secret`, `two_factor_recovery_codes` (Fortify) | Quien tenga 2FA no puede completar el acceso. Procedimiento de 4.6 (vaciar `two_factor_*` y reactivar desde Perfil) |
| Cookies de sesión y «recordarme» | Navegador | Todas las sesiones se cierran; hay que volver a entrar |

Las contraseñas de las cuentas (hash) y los enlaces de restablecimiento pendientes no dependen de `APP_KEY`.

**Casos:**

- **Instalación nueva:** `php artisan key:generate` una sola vez, antes de guardar nada cifrado.
- **Actualización:** se conserva el `.env` existente; nunca `key:generate`.
- **Migración de servidor:** se copia la misma `APP_KEY` (5.8).
- **Pérdida sin respaldo:** no hay forma de recuperar lo cifrado. Generar una clave nueva, volver a escribir la
  contraseña SMTP en Configuración y retirar el 2FA de quien lo tuviera (4.6).
- **Rotación por seguridad** (**Propuesto, pendiente de implementación**): Laravel admite claves anteriores en
  `APP_PREVIOUS_KEYS` (`config/app.php`), que permiten descifrar lo cifrado con la clave vieja. Procedimiento
  propuesto, sin probar: respaldo; poner la clave actual en `APP_PREVIOUS_KEYS` y una nueva en `APP_KEY`;
  `config:clear`/`config:cache`; volver a guardar la contraseña SMTP para que quede cifrada con la nueva; comprobar
  el acceso con 2FA; retirar la anterior cuando ya nada dependa de ella. Necesita prueba en un entorno aparte.
- Nunca se escribe el valor de `APP_KEY` en documentos, capturas ni informes.

### 5.10 Seguridad del correo saliente (T-54)

Estado: **Implementado y verificado** en el entorno aislado (fase 6.7.3.1: servidor SMTP controlado con TLS, autoridad
de pruebas confiable solo allí, matriz de 15 casos con captura del intercambio; pruebas `SeguridadSmtpTest` y
`SeguridadSmtpLocalTest`; ampliada en 6.7.3.1a a 21 casos con T-57); **pendiente de verificar en producción**.

**Modos de seguridad.** La seguridad depende del modo, no del número de puerto: los puertos habituales (587 y 465)
se indican como referencia; vale el que dé el proveedor.

| Modo | Dónde | Qué garantiza |
|---|---|---|
| **TLS implícito** (`ssl`, esquema `smtps`; habitual 465) | Configuración › Correo, o `MAIL_SCHEME=smtps` | Cifrado desde el primer byte; certificado y nombre validados; sin degradación posible |
| **STARTTLS obligatorio** (`tls`, esquema `smtp`; habitual 587) | Configuración › Correo, o `.env` con usuario | La conexión empieza en claro; el servidor debe anunciar STARTTLS, la negociación debe completarse y el certificado debe ser válido **antes** de AUTH. Si algo falla se corta: no se envían ni usuario, ni contraseña, ni mensaje, y no se reintenta sin cifrar |
| **Sin cifrado** | Solo `.env`; no se puede elegir en el portal | Sin usuario (relé interno): se mantiene como antes, cifra si el servidor lo ofrece. Con usuario: **prohibido en producción**; fuera de producción solo con `MAIL_SMTP_PERMITIR_SIN_CIFRADO=true` (servidor de captura de desarrollo) |
| Transportes simulados (`log`, `array`) | `.env` y pruebas | No conectan con nada; no se tocan |

**Cómo está implementado.** Con las capacidades nativas de Symfony Mailer 7.4 / Laravel 12 (sin cliente SMTP propio,
sin tocar `vendor`, sin dependencias nuevas). `App\Services\Correo\SeguridadDelTransporte` revisa **todos** los
mailers con transporte `smtp` (el del portal, el del `.env` y los que use un failover/roundrobin) justo antes del
primer envío de cada proceso (enganche en `AppServiceProvider`) y cada vez que se aplica el correo del portal:

1. Resuelve `MAIL_URL` y la anula: no puede pisar al portal ni colar `verify_peer=0` o `require_tls=0`.
2. Quita `verify_peer` (la opción solo sirve para apagar la verificación): **nunca** se desactiva la validación de
   cadena, vigencia y nombre.
3. Pone `require_tls` (y mantiene `auto_tls`): siempre en el portal; siempre con usuario salvo la excepción de
   desarrollo. Symfony comprueba, tras el EHLO y antes de AUTH, que la conexión quedó cifrada.

Cubre la prueba de envío, la invitación de alta, el restablecimiento de contraseña y cualquier envío futuro, porque
todos pasan por el mismo gestor de correo. Hoy ningún correo va a la cola; si alguno llegara a encolarse, el worker
también resuelve el gestor y recibe las mismas reglas.

**El `.env` de respaldo.** Solo se usa cuando el correo del portal está apagado o incompleto (o su contraseña no se
puede descifrar, ver 5.9). **Nunca** se activa porque falle el TLS del portal: un fallo de TLS termina en error, no
en otro transporte. Con `MAIL_USERNAME` exige TLS igual que el portal.

**Certificados.**

- Se usa el almacén de autoridades del sistema a través de OpenSSL (en Ubuntu, `/etc/ssl/certs`, paquete
  `ca-certificates`). Mantenerlo actualizado.
- Se rechazan certificados caducados, autofirmados, de autoridades desconocidas y de otro nombre. **No** usar
  `verify_peer=false`, `verify_peer_name=false`, aceptar autofirmados ni bajar el nivel de seguridad de OpenSSL.
- El nombre que se escribe en «Servidor» es el que se valida: escribir el nombre del certificado
  (p. ej. `smtp.office365.com`), no una IP, salvo que el certificado incluya esa IP.
- **CA privada** (servidor de correo interno con certificado propio): añadir su certificado raíz al almacén del
  sistema (`/usr/local/share/ca-certificates/<nombre>.crt` y `update-ca-certificates`) o apuntar `openssl.cafile`
  de `php.ini` a un archivo que la incluya. No se desactiva la verificación. Procedimiento verificado solo en el
  entorno aislado con `openssl.cafile`; **pendiente de verificar en producción**.

**Cifrado obligatorio aunque el servidor rechace EHLO (T-57, fase 6.7.3.1a).** Estado: **Implementado y
verificado** en el entorno aislado; **pendiente de verificar en producción**.

- *El problema.* En Symfony Mailer 7.4, `require_tls` se comprueba dentro del manejo del EHLO. Si el servidor
  rechaza EHLO, Symfony cae a HELO y en ese camino no hace la comprobación: no autenticaba, pero sí enviaba
  `MAIL FROM`, `RCPT TO`, `DATA` y el mensaje sin cifrar. Comprobado antes de corregir: la prueba de envío, la
  invitación (con su enlace de restablecimiento) y el restablecimiento salían en claro y «aceptados».
- *La garantía ahora.* Con cifrado obligatorio (STARTTLS obligatorio o TLS implícito), ningún comando con datos
  sale hasta que TLS esté **establecido de verdad**: sin cifrar solo se admiten `EHLO`, `HELO`, `STARTTLS`,
  `RSET`, `NOOP` y `QUIT`, que no llevan credenciales ni contenido. Si EHLO se rechaza y no hay cifrado, el envío
  se cancela con «El servidor SMTP no permite establecer la conexión cifrada requerida. El envío se canceló por
  seguridad». Si se rechazan EHLO y HELO, el error es «El servidor rechazó el saludo SMTP».
- *Cómo.* `App\Services\Correo\Transporte\TransporteSmtpCifrado` extiende `EsmtpTransport` de Symfony y
  sobrescribe su método público `executeCommand()`, por el que pasan todos los comandos (los del diálogo, los de
  autenticación y `DATA`, que siempre precede al cuerpo). `FabricaDeTransporteSmtp` lo crea con las mismas
  opciones que la fábrica de Symfony y Laravel, y se registra con `Mail::extend('smtp')` en `AppServiceProvider`:
  cubre el mailer del portal, el del `.env`, `MAIL_URL`, failover y roundrobin. El diálogo SMTP, STARTTLS y la
  autenticación siguen siendo de Symfony: no hay cliente propio, ni cambios en `vendor`, ni dependencias nuevas.
- *Qué cuenta como cifrado.* El estado real del socket PHP (`stream_get_meta_data()['crypto']`), que solo existe
  si OpenSSL completó el handshake. `SocketStream::isTLS()` no sirve: indica si la conexión se abre como
  `ssl://`, no si STARTTLS cifró. Cada reconexión abre un socket nuevo: no se hereda el cifrado anterior
  (probado con desconexión y reconexión del mismo transporte).
- *Grupos.* En un `failover` o `roundrobin`, si un mailer SMTP exige TLS, lo exigen todos los SMTP del grupo: un
  fallo de TLS no puede pasar el mensaje a un relé del grupo que lo mandaría en claro.
- *Dependencia de la versión.* Verificado con Symfony Mailer **7.4.14** y Laravel **12.64.0**. Depende de: que
  `EsmtpTransport` no sea `final`, la firma de su constructor y de `executeCommand()`, las opciones que lee
  `EsmtpTransportFactory::create()` (replicadas en la fábrica) y la propiedad protegida `$stream` de
  `AbstractStream` (`SocketStream` es `final` y no expone el socket). Si esa propiedad cambiara, la conexión se
  considera **no cifrada**: falla cerrado (no se envía), nunca abierto.
- *Después de actualizar Laravel o Symfony Mailer* (obligatorio): ejecutar en un entorno aislado con el servidor
  SMTP controlado `SMTP_PRUEBAS_LOCAL=1 php artisan test tests/Feature/SeguridadSmtpLocalTest.php` (21 pruebas: T-54,
  T-55, certificados, T-57, `.env`, `MAIL_URL`, failover, roundrobin, reconexión) y `php artisan test
  tests/Feature/SeguridadSmtpTest.php`, y revisar los puntos de la dependencia anterior. Si cambió algo, no
  desplegar hasta adaptarlo.
- *Limitación conocida.* Los comandos de saludo (`EHLO`/`HELO`) y `RSET`/`NOOP`/`QUIT` siempre viajan sin cifrar
  antes de STARTTLS: es propio del protocolo y no llevan datos. Un `failover` que incluya el mailer `log`
  escribe el mensaje en el registro si los SMTP fallan; no usar `log` como respaldo en producción.

### 5.11 Errores del correo y diagnóstico seguro (T-55)

Estado: **Implementado y verificado** en el entorno aislado (6.7.3.1); **pendiente de verificar en producción**.

**Qué no se muestra ni se registra nunca:** la contraseña (ni parcial), el usuario SMTP en los detalles y avisos,
tokens, credenciales en URL o DSN, credenciales en base64, cabeceras sensibles, la conversación SMTP, el mensaje de
la excepción y la traza. `App\Services\Correo\DiagnosticoDeCorreo` solo **lee** el mensaje para clasificarlo;
lo que sale son valores de una lista cerrada y el código SMTP de tres cifras. No depende de buscar y reemplazar la
contraseña (podría llegar codificada).

| Categoría | Etapa | Qué hacer |
|---|---|---|
| Configuración incompleta | Configuración | Completar servidor, usuario y contraseña; encender y guardar |
| El nombre del servidor no existe (DNS) | Conexión | Revisar el nombre |
| Tiempo de espera agotado | Conexión | Servidor, puerto y salida de red |
| Servidor no disponible | Conexión | Puerto y que el servidor esté en línea |
| Error de conexión | Conexión | Servidor, puerto y red |
| No se pudo establecer la conexión cifrada (6.7.3.1a) | Cifrado | El servidor rechazó EHLO y no hay TLS: no se envió nada. Revisar servidor, puerto y modo |
| El servidor rechazó el saludo SMTP (6.7.3.1a) | Conexión | No acepta EHLO ni HELO: servidor o puerto equivocados |
| El servidor no ofrece STARTTLS | Cifrado | Puerto equivocado o servidor sin STARTTLS; probar TLS implícito si el proveedor lo admite |
| Falló la negociación TLS | Cifrado | Puerto y modo (p. ej. STARTTLS contra un puerto de TLS implícito) |
| El certificado no corresponde al servidor | Cifrado | Escribir el nombre exacto del certificado |
| Certificado no válido o no confiable | Cifrado | Caducado, autofirmado o de una CA desconocida: lo arregla quien administra el servidor de correo (o CA privada, 5.10). PHP no distingue cuál de los tres: usar `openssl s_client` (catálogo) |
| Autenticación rechazada | Autenticación | Usuario, contraseña o contraseña de aplicación |
| Mensaje rechazado por el servidor | Envío | Remitente y permisos de la cuenta |
| Respuesta inesperada | Sin identificar | Revisar el registro con quien administra el servidor |

**Dónde se aplica:** prueba de envío (pantalla, estado de Livewire y registro), aviso de invitación fallida, y
cualquier fallo de correo no atrapado (restablecer contraseña y futuros): un `report` en `bootstrap/app.php` registra
solo el diagnóstico (`Fallo del correo saliente` con `categoria`, `etapa`, `codigo`, `modalidad`, `flujo`,
`excepcion`) y detiene el registro por omisión. El resto de errores del sistema se registra igual que antes.

**En producción:** `APP_DEBUG=false` (con depuración activa, la página de error de Laravel mostraría el mensaje
completo de una excepción no atrapada, por ejemplo en «¿Olvidaste tu contraseña?») y `zend.exception_ignore_args=On`.

**Las contraseñas siguen como en 6.7.3:** cifradas con `APP_KEY`, fuera del HTML y del estado de Livewire, campo
vacío = se conserva, una nueva la sustituye, «mostrar» solo revela lo recién escrito, apagar la conserva.

**Configuraciones existentes que dejan de funcionar** (no se corrigen solas; el portal no modifica datos guardados):

- Correo del portal con STARTTLS contra un servidor que no lo ofrece → «El servidor no ofrece STARTTLS». Cambiar el
  puerto/modo al que indique el proveedor.
- Servidor escrito como IP o con otro nombre que el del certificado → «El certificado no corresponde al servidor».
  Escribir el nombre del certificado.
- Servidor con certificado autofirmado o de CA privada → «Certificado no válido o no confiable». Añadir la CA al
  almacén (5.10) o pedir un certificado válido.
- `.env` con usuario contra un servidor sin cifrar → falla en producción. En desarrollo, usar un servidor de captura
  sin usuario o `MAIL_SMTP_PERMITIR_SIN_CIFRADO=true`.

### 5.12 Validación de la identidad documental después de instalar o migrar

Estado: **Implementado y verificado** en el entorno aislado (6.7.3.1: dos empresas con logotipos ficticios × siete
estilos × HTML y PDF, 42 entregables, más el caso sin logotipo); **pendiente de verificar en producción**.

1. Configuración › Empresa: comprobar nombre, color, pie y logotipo de las **dos** empresas y cuál emite.
2. Construir un documento de prueba en HTML y en PDF con la empresa que emite. Comprobar: el logotipo correcto
   (no el de la otra empresa), sin deformar ni recortar, el nombre en el pie de todas las páginas del PDF, y que el
   HTML abre sin conexión.
3. Si se usan las dos empresas, cambiar la que emite, construir de nuevo y comprobar lo mismo.
4. Comprobar que un documento construido antes **no cambia** al cambiar de empresa o quitar el logotipo (el logotipo
   va incrustado en base64).
5. Matriz completa para una revisión mayor (como la de 6.7.3.1): los siete estilos (`blueprint`, `handbook`,
   `knowledge-studio`, `neo-brutalism`, `netjer-corporativo`, `opendocs`, `rexten-corporativo`) × empresa 1 / empresa 2 /
   sin logotipo × HTML y PDF.

Observación de 6.7.3.1: los estilos muestran el logotipo con una altura fija (26–36 px en HTML), así que un logotipo
**vertical** queda pequeño y su texto puede no leerse en pantalla; uno horizontal se lee bien. Para la empresa que
tenga logotipo vertical, preferir una versión horizontal. Hallazgo documental **T-58** (causa y propuesta en el PLAN);
no se modifican los estilos sin autorización expresa.

### 5.13 Página pública de bienvenida (Welcome)

Estado: **Implementado y verificado** en el entorno aislado y con pruebas automáticas (6.7.4); **pendiente de verificar
en producción**.

**Qué se ve tras una instalación (J.2).** La raíz `/` es la única página pública. Muestra la marca **Doc’s Studio**
(no `APP_NAME`: el nombre de la aplicación no cambia en ningún otro sitio), un encabezado con selector de tema y la
acción de acceso, y el bloque «Portal de documentación de …» con el nombre y el logotipo de la **empresa emisora activa**
(Configuración › Empresa, 1.6).

| Situación | Qué muestra |
|---|---|
| Instalación recién hecha, sin empresa configurada | Doc’s Studio sin bloque de empresa; el pie solo con el año |
| Empresa con nombre y sin logotipo | El nombre, sin imagen |
| Empresa con logotipo | El logotipo completo sobre una lámina clara fija (no se recorta, invierte ni recolorea) |
| El archivo del logotipo ya no existe (restauración incompleta, `storage` sin copiar) | Se trata como «sin logotipo»: no hay imagen rota. Revisar 5.8 y volver a subirlo |
| Visitante sin sesión | «Iniciar sesión» → `/login`. No hay registro público |
| Usuario con sesión | «Ir al panel» → `/admin`, sin redirección automática |

- **Tema.** Usa la misma preferencia del navegador que el resto del portal (`localStorage`, clave `portal-tema`,
  valores `claro` / `oscuro`). Sin preferencia guardada se ve en **claro**, como el App Shell; no se consulta el tema
  del sistema operativo. Lo que se elige en Welcome se conserva al entrar al portal y al revés.
- **Datos.** La ruta solo entrega a la vista el nombre y la URL del logotipo de la empresa emisora (antes entregaba
  todos los ajustes, incluidos los del correo). Ningún dato de clientes aparece en la página.
- **Limitación conocida.** Un logotipo con elementos **blancos** sobre fondo transparente se pierde sobre la lámina
  clara. Usar una versión para fondo claro. El tratamiento global de logotipos con poco contraste es T-14 (fase 7.0).
- ~~**Limitación conocida (6.7.5).** Las pantallas de acceso no leían `portal-tema`.~~ **Resuelta en la 6.7.5:** el
  tema elegido en Welcome se conserva en todas las pantallas de acceso y al entrar al portal (5.14).

**Recursos y compilación (J.3).** Todo es local: CSS y JS de Vite (`public/build`), Inter y Playfair Display de
`@fontsource` dentro del CSS compilado, Remix Icon en `public/assets/remix-icon`, `favicon.ico`. La ilustración es HTML
y CSS. No hay CDN, fuentes de Google ni imágenes externas. **Después de actualizar el código hay que ejecutar
`npm run build`** (o subir `public/build` compilado): Welcome usa clases nuevas y sin la compilación se ve sin
estilos. Esto no significa que la página funcione sin conexión: necesita el servidor del portal.

**Comprobación tras desplegar.** Abrir `/` en una ventana privada: carga en claro, sin errores en la consola y sin
solicitudes a otros dominios; el selector cambia a oscuro y lo conserva al recargar; «Iniciar sesión» lleva a
`/login`; el logotipo de la empresa emisora se ve entero; en un teléfono no hay desplazamiento horizontal.

### 5.14 Pantallas de acceso (autenticación)

Estado: **Implementado y verificado** en el entorno aislado y con pruebas automáticas (6.7.5); **pendiente de verificar
en producción**.

**Arquitectura (O.2).** La autenticación **no cambió**: Fortify y Jetstream, las mismas rutas, campos, límites,
políticas de contraseña, middleware y contraseña provisional. Solo cambió la presentación.

| Pantalla | Ruta | Vista | Notas |
|---|---|---|---|
| Iniciar sesión | `/login` | `auth/login` | Correo, contraseña (con botón para mostrarla), «Recordarme», «¿Olvidaste tu contraseña?». Dos límites (8.0.3, 5.15.1): 5 solicitudes por minuto por correo e IP y 5 fallos de autenticación; al pasarlos responde HTTP 429 con `Retry-After` y el aviso «Demasiados intentos de inicio de sesión. Espera unos instantes antes de volver a intentarlo.» en el mismo formulario |
| Recuperar contraseña | `/forgot-password` | `auth/forgot-password` | Pide el correo y envía el enlace (1.7). Ver 5.15 |
| Restablecer | `/reset-password/{token}` | `auth/reset-password` | El token va oculto en el formulario; no se muestra ni se registra |
| Verificación en dos pasos | `/two-factor-challenge` | `auth/two-factor-challenge` | Un solo campo: código de la aplicación o, con «Usar un código de recuperación», uno de los códigos de recuperación |
| Confirmar contraseña | `/user/confirm-password` | `auth/confirm-password` | Antes de acciones sensibles de Perfil |
| Contraseña provisional | `/establecer-contrasena` | `auth/establecer-contrasena` | Sin Livewire ni enlaces de salida, salvo «Cerrar sesión» (4.4) |

- **No existen:** registro público (`/register` da 404), verificación de correo (desactivada en Fortify; la vista
  `verify-email` existe pero no tiene ruta) e inicio de sesión con proveedores externos o llaves de acceso.
- **Composición común.** `layouts/guest` y `components/authentication-card`: a la izquierda (desde 1024 px) un panel
  editorial con la marca Doc’s Studio, una frase y la empresa emisora; a la derecha el formulario (380–440 px de ancho).
  En celular y tableta solo el formulario, con la marca arriba y la frase debajo del formulario.
- **Marca.** «Doc’s Studio» en todas las pantallas de acceso y en el `<title>` («Iniciar sesión · Doc’s Studio»).
  `APP_NAME` no cambió y sigue usándose en los correos y en el resto del portal (T-43, fase 6.7.7).
- **Empresa emisora.** Debajo de la marca, «Portal de documentación de …» con el logotipo completo sobre una lámina
  clara fija, como en Welcome (5.13). Un archivo de logotipo inexistente se trata como «sin logotipo».
- **Tema.** La misma preferencia que Welcome y el portal (`localStorage` `portal-tema`, `claro` / `oscuro`; sin
  preferencia, claro), aplicada por un script en el `<head>` antes de los estilos: no hay destello claro al recargar en
  oscuro. Hay un selector en todas las pantallas de acceso.
- **Recursos.** Todo local, como Welcome (5.13). Requiere `npm run build` después de actualizar: las pantallas usan
  clases nuevas.
- Las pantallas llevan `noindex`.

**Catálogo de frases (O.3).** El panel muestra una frase de `resources/data/frases-autenticacion.json` (50 frases: 30
propias, firmadas «Reflexiones de Doc’s Studio», y 20 citas históricas con autor, obra, texto original, traducción y
fuente de verificación). La elige `App\Support\FrasesEditoriales` cada vez que se dibuja una pantalla; para no repetir
la anterior guarda en la sesión **solo el identificador** de la frase (clave `frase-editorial.anterior`). No hay base de
datos, administración, temporizadores ni servicios externos.

- **Editar el catálogo.** Es un archivo del código: se cambia en el repositorio, se revisa y se despliega. No requiere
  migraciones ni `npm run build`; basta con desplegar el archivo. Una entrada mal formada (sin texto, categoría
  desconocida, cita histórica sin autor u obra) se descarta; `php artisan test --filter=AccesoEditorialTest` comprueba
  el catálogo completo.
- **Si falta o está dañado,** las pantallas se dibujan sin frase. **Nunca** impide entrar, recuperar la contraseña ni
  completar los dos pasos (probado con el archivo inexistente, con JSON inválido y con entradas inválidas).
- El texto se escapa siempre: el catálogo no puede insertar HTML.

### 5.15 Recuperación de contraseña, enumeración de cuentas y correo (T-60, T-61)

Estado: **Implementado y verificado** en el entorno aislado (SQLite y MariaDB 10.11.14) en la fase 6.7.5.1;
**pendiente de verificar** en el XAMPP de Alberto (5.16) y en producción. T-60a, T-60b y T-61 corregidos;
**T-60c (tiempos de respuesta) sigue pendiente** (ver abajo).

**Mensaje público neutro (T-60a).** `POST /forgot-password` responde siempre lo mismo, exista o no la cuenta, se haya
enviado el correo o lo haya rechazado el servidor: redirección 302 a `/forgot-password` con el aviso informativo
«Si existe una cuenta asociada a este correo, recibirás un enlace para restablecer tu contraseña.» y «Revisa también tu
carpeta de correo no deseado. El enlace caduca y solo sirve una vez.» (en JSON: 200 con el mismo `message`). Lo que sí
cambia la respuesta son los errores de lo escrito: campo vacío, formato inválido, más de 255 caracteres (validación
normal, la misma para cualquier correo) y el límite de solicitudes (429).

| Caso | Respuesta pública | Token guardado | Registro |
|---|---|---|---|
| Cuenta inexistente | Neutra | — | — |
| Cuenta existente, correo aceptado | Neutra | 1 (hash bcrypt) | — |
| Segunda solicitud antes de 60 s (espera del broker) | Neutra | El anterior, sin reenvío | — |
| Destinatario rechazado (p. ej. 501 «RFC 2606»), 550, 450, autenticación 535 | Neutra | **Se borra** | `DiagnosticoDeCorreo`, flujo `restablecer` |
| Servidor inaccesible, tiempo agotado, certificado no confiable, sin STARTTLS | Neutra | **Se borra** | Ídem |
| Conexión cortada **después** de entregar el mensaje completo (resultado incierto) | Neutra | **Se conserva** (el enlace pudo llegar) | Ídem |
| Formato inválido / vacío / > 255 | Validación normal | — | — |
| Límite alcanzado | 429 con aviso de límite | — | — |

**Fallos del correo sin error 500 (T-61).** Antes, un destinatario rechazado por el servidor SMTP producía un error 500
(`UnexpectedResponseException 501 5.1.4`). Ahora `App\Support\RecuperacionDeContrasena::enviar()` atrapa **solo** los
fallos de correo (`DiagnosticoDeCorreo::esDeCorreo`), los registra una vez con `DiagnosticoDeCorreo` (categoría,
etapa, código, recomendación, flujo `restablecer`; sin correo, enlace, token ni credenciales) y responde neutro.
Cualquier otro error sigue su curso normal. El transporte protegido (`TransporteSmtpCifrado`, 5.10) no cambió.
Solo se trató la recuperación pública; la invitación, el correo de prueba y los avisos siguen como estaban (anotado
para fases posteriores).

**Ciclo del token.** Si el fallo es definitivo (el servidor respondió con un código, o la conexión no llegó a entregar el
mensaje), el token de **esa** solicitud se borra con una condición atómica (correo **y** hash): nunca se borra el token de
otra solicitud, y la persona puede pedir otro enlace de inmediato. Si el resultado es incierto, se conserva. Varias
solicitudes simultáneas del mismo correo se serializan con un candado de caché por correo
(`recuperacion|<HMAC del correo>`, 60 s de vida, 15 s de espera): antes, el borrado e inserción del broker de Laravel
chocaban con la clave primaria de `password_reset_tokens` y respondían 500 con el correo en el registro (hallazgo de esta
fase, corregido). Restablecer cambia la contraseña, renueva `remember_token`, consume el token y cierra las demás
sesiones del área administrativa (`AuthenticateSession` de Jetstream). Caducidad: `AUTH_PASSWORD_RESET_EXPIRE`
(1 440 minutos si no se define).

**Límites (T-60b).** Independientes de que exista la cuenta:

| Ruta | Límite | Clave |
|---|---|---|
| `POST /forgot-password` | 5 por minuto por IP **y** 3 cada 15 minutos por correo | `ip\|<IP>` y `correo\|<HMAC-SHA256 del correo normalizado con APP_KEY>` |
| `POST /reset-password` | 10 por minuto por IP | `ip\|<IP>` |
| Inicio de sesión y 2FA | Sin cambios (los de Fortify) | — |

El correo se normaliza (espacios, mayúsculas, transliteración) antes de calcular la clave, así que «Ana@Empresa.com » y
«ana@empresa.com» cuentan juntos. Ni el correo ni la IP se guardan en claro en la caché. Al alcanzar el límite: 429,
cabecera `Retry-After` y el aviso «Has realizado demasiadas solicitudes. Espera un momento antes de intentarlo
nuevamente.». Los contadores viven en la caché configurada (`CACHE_STORE`; con `database`, en la tabla `cache`), así que
valen para todos los procesos de PHP y sobreviven a reinicios; `php artisan cache:clear` los pone en cero.
Las cabeceras `X-RateLimit-Remaining` del límite por correo dejan ver si **alguien** pidió enlaces para ese correo en los
últimos 15 minutos, no si la cuenta existe (aceptado).

**Proxy inverso (requisito de despliegue).** Los límites por IP usan `$request->ip()`. El proyecto **no** configura
proxies de confianza (`TrustProxies`): detrás de un balanceador o proxy inverso, todas las personas compartirían la IP
del proxy y el límite de 5 por minuto sería para todo el portal. Si producción usa proxy, hay que configurar
`trustProxies` en `bootstrap/app.php` con las IP del proxy **antes** de publicar (cambio pendiente de autorización; hoy
nada que hacer si Apache sirve directo).

**Tiempos de respuesta (T-60c, pendiente).** Medido con servidor HTTP real, MariaDB, caché y sesiones en base de
datos, SMTP controlado con 20 ms de latencia, bcrypt 12, n = 40 por escenario (medianas): cuenta inexistente
≈ 225 ms; existente con envío aceptado ≈ 673 ms; existente con rechazo 501 ≈ 849 ms; servidor inaccesible ≈ 519 ms;
en espera del broker ≈ 227 ms. La diferencia (hash del token y conversación SMTP síncrona) deja distinguir una cuenta
existente midiendo tiempos; el `Timebox` de 200 ms de Laravel no la cubre. La solución robusta es enviar el correo
**fuera** de la respuesta (cola o `defer()` tras la respuesta con PHP-FPM), lo que corresponde a la fase 8.1. Mitigación
actual: los límites de 5/min por IP y 3/15 min por correo hacen lenta una enumeración masiva. **T-60 no se da por
resuelto completo** mientras siga este canal.

**Seguridad del correo.** Los correos de restablecimiento siguen las reglas de 5.10 (TLS obligatorio y certificado
verificado); asunto y texto no cambiaron. **No usar `MAIL_MAILER=log` en producción**: escribiría el enlace completo.

### 5.15.1 Inicio de sesión, límites, claves y correos de usuario (8.0.3)

Estado: **Implementado y verificado en el entorno aislado** (SQLite y MariaDB 10.11.14, 19/12/2026); **pendiente de
verificar** en el XAMPP de Alberto y en producción.

**Límites independientes (T-69).**

| Límite | Clave | Cuenta | Se reinicia |
|---|---|---|---|
| Solicitudes (`throttle:login`) | correo+IP | toda solicitud POST `/login`, también las correctas: 5 por minuto | nunca; expira a los 60 s |
| Fallos (`ContadorDeFallosDeInicio`) | correo+IP | credenciales incorrectas: 5 permitidos, el 6.º se bloquea | al completar la autenticación |
| Segundo paso (`two-factor`) | desafío en curso | 5 por minuto | expira |

Con dos pasos, la contraseña sola **no** reinicia el contador de fallos, tampoco un código erróneo ni abandonar el
desafío: solo un código válido o un código de recuperación. El bloqueo es igual con y sin cuenta (sin enumeración por
contenido; la diferencia de tiempos, T-60c, sigue pendiente para la 8.1).

**Claves y secretos (T-70).** Las claves de todos los limitadores (inicio de sesión, recuperación y restablecimiento)
son `propósito:HMAC-SHA256`, con un secreto por propósito derivado de `APP_KEY` (HKDF). Alcance: los limitadores activos
`login-solicitudes`, `login-fallos`, `recuperar-ip`, `recuperar-correo` y `restablecer-ip`; `two-factor` usa el id
interno del desafío (sin correo ni IP) y `passkeys` está desactivado (H-8.0.3-02). En la tabla `cache` o en
`storage/framework/cache` no quedan correos ni IP en claro. **Rotar `APP_KEY`** (no se hace en esta fase) cambia todas
las claves: los contadores en curso se pierden (a lo sumo 1 minuto en el inicio de sesión y 15 en la recuperación) y
las entradas viejas expiran solas. No hay secretos nuevos que configurar.

**Correos de usuario (T-62).** El correo de cada cuenta se guarda en minúsculas y sin espacios en los extremos (no se
quitan puntos ni etiquetas `+`). La actualización incluye la migración `2026_12_19_120000_normalizar_correos_de_usuarios`.

*Recuperación (decisión de Alberto, 19/12/2026).* El **respaldo completo previo de la base** es el único mecanismo oficial:

- La conversión a minúsculas **no se puede deshacer por sí misma**: la escritura original solo queda en el respaldo.
- Restaurar el respaldo **no revierte solo los correos**: devuelve toda la base al momento del respaldo.
- Si se restaura **después de reanudar** el servicio, se pierden los cambios legítimos posteriores (cuentas, contraseñas,
  proyectos, sesiones…). Probado con datos ficticios en P-03: el estado vuelve exacto y el alta posterior desaparece.
- La actualización y una eventual restauración se hacen **en una ventana de mantenimiento** (`php artisan down`), sin
  usuarios trabajando.
- El respaldo se **verifica antes de actualizar**: SQLite, copia del archivo y `PRAGMA integrity_check` = `ok`;
  MariaDB, `mysqldump` restaurado en una base temporal y comparado el número de usuarios.
- `migrate:rollback`, `migrate:reset` y `migrate:refresh` **se niegan** en esta migración (estabilización de la 8.0.3):
  su `down()` lanza «La normalización de correos (T-62) no se revierte con migrate:rollback. Restaura el respaldo
  completo…», el registro de la migración se conserva, los correos no cambian y `migrate:status` la sigue mostrando como
  aplicada (probado en SQLite, MariaDB y P-03). `migrate:fresh` no llama a `down()` y solo se usa en bases desechables.
- **Migraciones futuras:** si después de T-62 se agregan otras migraciones, un `migrate:rollback` revertiría primero
  esas (las más nuevas) y se detendría al llegar a T-62. La excepción no hace atómico el rollback completo: por eso la
  recuperación sigue siendo el respaldo, en mantenimiento y con la comprobación previa de conflictos.

*Comprobación previa de conflictos (H-8.0.3-04), de solo lectura.* Con el código nuevo ya copiado (§2 paso 3) y **antes**
de `migrate`, usa el mismo detector que la migración, sin comando nuevo:

```bash
php artisan tinker --execute "echo json_encode(['usuarios' => App\Support\NormalizacionDeCorreos::conflictos(), 'tokens' => App\Support\NormalizacionDeCorreos::conflictosDeTokens()]);"
```

`{"usuarios":[],"tokens":[]}` significa que la migración no se detendrá. Si lista grupos de ids, un administrador decide
qué correo cambiar **antes** de migrar (no se fusionan ni borran cuentas). Solo muestra ids. **No se ejecuta sobre la base
habitual sin la autorización de Alberto.** Probado en P-03 (SQLite y MariaDB, con y sin conflicto).

*Actualización parcial.* Laravel aplica las migraciones **una por una**: si la de T-62 se detiene por un conflicto, la
anterior (`cuenta_protegida…`) ya quedó aplicada y registrada; la de T-62 no cambió nada. Para seguir:

1. Mantener el portal en mantenimiento.
2. Opción A (recomendada): resolver los conflictos que lista el error (o la comprobación previa) y volver a ejecutar
   `php artisan migrate --force`; continúa desde la migración pendiente.
3. Opción B: restaurar el respaldo y el código anterior, y repetir la actualización más tarde.
4. No usar `migrate:rollback` para volver atrás la migración ya aplicada.

**Restablecimiento neutro (H-8.0.3-03).** Un enlace de restablecimiento que no sirve (cuenta inexistente, token inventado,
caducado, ya usado o de otra cuenta) responde siempre «El enlace de restablecimiento no es válido o ha expirado. Solicita
uno nuevo para continuar.», igual en HTML y JSON. El token, su caducidad, su consumo, las reglas de contraseña, el 2FA y
los límites no cambian. Los tiempos de respuesta siguen sin tratarse (T-60c, 8.1).

**Correo al restablecer (H-8.0.3-06).** `POST /reset-password` normaliza el correo (recorte y minúsculas) antes de buscar
la cuenta, igual que al guardarla: con SQLite, un correo tecleado con mayúsculas o espacios ya encuentra su cuenta.

**Límites atómicos del inicio de sesión (H-8.0.3-05).** El límite de solicitudes y el contador de fallos se comprueban y
se suman bajo un bloqueo de caché **de su propia clave** (`Cache::lock`, nombre `bloqueo:<clave HMAC>`), así que
solicitudes simultáneas no pasan del límite. Requisitos y límites:

- Usa el almacén de los limitadores (`CACHE_STORE`; `database` necesita la tabla `cache_locks`, que ya crea la migración
  original de caché; `file` usa la carpeta de la caché). **No requiere Redis.** Con `array` solo protege dentro de un
  proceso (pruebas). En producción la caché debe ser compartida por todos los procesos, como ya exigía 5.15.
- Solo se serializan las solicitudes de la **misma cuenta e IP**; no hay bloqueo global.
- Espera máxima 5 s y vida máxima 15 s; se libera siempre, también ante errores. Si no se obtiene a tiempo, la solicitud
  recibe el mismo 429 (con `Retry-After: 1`) sin validar la contraseña, y el registro anota «Limitador ocupado» con solo
  el propósito.
- Con MariaDB, un choque transitorio al tomar el bloqueo (deadlock 1213, espera 1205) se reintenta dentro de esa espera
  (H-8.0.3-08); cualquier otro error de la base se muestra como error.
- `two-factor`, la recuperación y el restablecimiento conservan el limitador de Laravel, sin admisión atómica
  (H-8.0.3-07, pospuesto a la 8.1 con prioridad media; **se resuelve antes de autorizar producción**): bajo
  ráfagas pueden admitir algunas solicitudes de más.
- **Pendiente de validar (8.1):** los bloqueos bajo Apache (los ensayos de concurrencia usaron el servidor de PHP),
  con la caché compartida de producción, sus tiempos de espera y expiración, y la recuperación ante interrupciones
  (un proceso que muere con el bloqueo tomado libera la clave al vencer los 15 s).

**Estado (20/12/2026):** la fase 8.0.3 está aprobada técnicamente. **El sistema no está autorizado para producción.**

**Fallos del correo (P-04).** El servidor SMTP del portal tiene un tiempo de espera de 10 s. La invitación, el correo de
prueba y la recuperación tratan los fallos del transporte (inaccesible, AUTH, rechazo, certificado, STARTTLS, TLS
implícito, cortes, tiempo agotado) sin error 500 y sin informar éxito; cualquier otro error no se oculta.

### 5.16 Entornos, compatibilidad de motores y pruebas locales (R-77)

Estado: **Implementado y verificado** en el entorno aislado; procedimientos de XAMPP **entregados, pendientes de
que Alberto los ejecute** (sus resultados se anotarán aquí). **Planificación (decisión de Alberto, 15/12/2026):** las
pruebas locales y la validación de los scripts de PowerShell pasan a la fase 8.0; no bloquean el rediseño visual.

**Tres entornos, tres reglas.**

| Entorno | Para qué | Regla |
|---|---|---|
| Aislado (Claude) | Desarrollo y validación de cada fase | Bases desechables `c3_*` o SQLite temporal; datos ficticios; sin correo real |
| Desarrollo (XAMPP de Alberto) | Pruebas funcionales y locales | Flexible y experimental (se puede restaurar), pero las pruebas automáticas van **solo** a la base independiente `crea_contenido_pruebas`; `crea_contenido` nunca |
| Producción | Portal real | Estricto: sin pruebas automáticas, sin dependencias de desarrollo, sin `MAIL_MAILER=log`; requisitos de 1.1 |

**Matriz de validación.**

| # | Motor | PHP | Dónde | Estado (6.7.5.1) |
|---|---|---|---|---|
| 1 | SQLite 3.45.1 (`:memory:`) | 8.3.6 | Aislado | Suite completa: 663 pruebas, 2 885 aserciones, 632 aprobadas, 31 omitidas, 0 fallas |
| 2 | MariaDB 10.11.14 (`c3_suite`, estricto, `utf8mb4_unicode_ci`) | 8.3.6 | Aislado | Suite completa: 663 / 2 885 / 632 aprobadas / 31 omitidas / 0 fallas; integración HTTP 52/52; actualización 24/24; T-51 4/4 |
| 3 | SQLite (versión a confirmar) | 8.5.12 | XAMPP | **Pendiente**: procedimiento 1 |
| 4 | MariaDB 10.4.32 (`crea_contenido_pruebas`) | 8.5.12 | XAMPP | **Pendiente**: procedimiento 2 |

MariaDB 10.4.32 es una **excepción temporal de desarrollo** (sin soporte del fabricante desde 2024); no rebaja los
requisitos de producción (1.1: MariaDB 10.6+ o MySQL 8.0+).

**Diferencias de motor conocidas.**

- Mayúsculas en el correo (T-62, preexistente): Fortify pasa a minúsculas el correo al iniciar sesión y al recuperar,
  pero el formulario de usuarios lo guarda tal como se escribe. En MariaDB/MySQL con `utf8mb4_unicode_ci` la búsqueda
  no distingue mayúsculas y funciona; en SQLite (y PostgreSQL) una cuenta guardada como «Ana.Lopez@…» **no puede
  entrar ni recuperar**. Producción usa MariaDB: sin efecto hoy. Corrección propuesta (requiere autorización):
  guardar el correo en minúsculas y normalizar las cuentas existentes.
- Zona horaria: la aplicación usa `America/Mexico_City`; `NOW()` de MariaDB usa la del servidor. Toda fecha se
  calcula en la aplicación (`now()`), nunca con `NOW()` en SQL.
- SQLite en archivo con caché en base de datos y varias peticiones simultáneas: «database is locked» al escribir los
  contadores (Laravel deja `busy_timeout` sin definir). No ocurre con caché en archivos ni con MariaDB; la suite usa
  `:memory:` con caché `array`.
- `BrowserSessionsTest::test_other_browser_sessions_can_be_logged_out` (prueba original de Jetstream) falla si la
  propia suite se ejecuta con `SESSION_DRIVER=database` («Session store not set on request») en **cualquier** motor;
  con la configuración de PHPUnit (sesiones `array`) pasa. No es un defecto del portal.

**Verificador de aislamiento.** `tests/Soporte/VerificadorDeAislamiento.php` corre en `Tests\TestCase::createApplication()`,
antes de `RefreshDatabase` o cualquier otra preparación, con la configuración que **ese mismo proceso** ya cargó. Revisa
todas las conexiones que usarán las pruebas (principal, sesiones, caché, colas y tokens) y pregunta al motor qué base
tiene abierta. Solo admite: SQLite `:memory:`, SQLite en archivo dentro de la carpeta temporal o de
`storage/framework/testing`, y MariaDB/MySQL en `127.0.0.1`/`localhost`/`::1` con base `c3_…` o
`crea_contenido_pruebas`. Detiene todo (código de salida 70) si hay configuración cacheada, si `APP_ENV` no es
`testing`, si se usa `DB_URL` o si la base no está autorizada; nunca muestra contraseñas ni `APP_KEY`. Variables:
`PRUEBAS_MOSTRAR_ENTORNO=1` imprime un resumen; `PRUEBAS_INFORME_ENTORNO=<archivo>` guarda el informe JSON.

**Preparar la base de pruebas en XAMPP (una vez).** En phpMyAdmin, pestaña SQL, ejecutar
`pruebas-locales/crear-base-de-pruebas.sql` después de cambiar `CAMBIA-ESTA-CLAVE` por una clave solo para pruebas.
Crea `crea_contenido_pruebas` (`utf8mb4_unicode_ci`) y el usuario `crea_pruebas` con privilegios **solo** sobre esa base.
No toca `crea_contenido`. La clave no se guarda en ningún archivo del proyecto.

**Procedimiento 1 — suite completa con SQLite (PHP 8.5.12).** Desde la carpeta del proyecto, con `bootstrap/cache/config.php`
ausente (si existe: `php artisan config:clear`):

```powershell
powershell -ExecutionPolicy Bypass -File pruebas-locales\suite-sqlite.ps1
```

**Procedimiento 2 — pruebas críticas con MariaDB 10.4.32.** Con MariaDB de XAMPP encendido:

```powershell
powershell -ExecutionPolicy Bypass -File pruebas-locales\criticas-mariadb.ps1
# toda la suite sobre MariaDB (opcional):
powershell -ExecutionPolicy Bypass -File pruebas-locales\criticas-mariadb.ps1 -Completa
```

Pide la clave de `crea_pruebas` (no se muestra ni se guarda), usa `phpunit.mariadb.xml.dist` (testsuite `Criticas`:
21 archivos de acceso, recuperación, Super Admin, roles, usuarios, correo, proyectos y el propio verificador) y no
modifica `.env` ni `phpunit.xml`. Ninguno de los dos ejecuta Artisan.

**Informe.** Cada ejecución deja en `storage/logs/pruebas-locales/<fecha>-<procedimiento>/` (ignorado por Git):
`resumen.txt`, `informe.json` (fecha, PHP real de la consola, Laravel, motor y versión, base, caché, sesiones, conteos y
nombres de pruebas fallidas), `entorno.json` (informe del verificador), `junit.xml` y `salida.txt`. No contienen
contraseñas. Si el verificador detiene la ejecución, el informe lo dice y no se tocó ninguna base.

**Procedimiento principal en el equipo de Alberto (decisión del 18/12/2026, 8.0.3, T-76).** Mientras rija `AllSigned`,
el procedimiento local son los comandos directos de abajo; los scripts de `pruebas-locales\` se conservan (su sintaxis
se revisó en Windows con el analizador de PowerShell, sin ejecutarlos: 0 errores). No se cambian ni se evaden las
políticas. Son equivalentes: cargan los mismos `phpunit.xml` / `phpunit.mariadb.xml.dist`, con el mismo verificador de
aislamiento. Lo que agrega el script (limpieza de variables, `resumen.txt`) se hace así: **antes de cada corrida**,

```powershell
Remove-Item Env:APP_ENV,Env:APP_CONFIG_CACHE,Env:DB_*,Env:CACHE_STORE,Env:SESSION_DRIVER,Env:QUEUE_CONNECTION,Env:MAIL_MAILER,Env:REFERENCIA_DOCUMENTAL_*,Env:LARAVEL_STORAGE_PATH,Env:SMTP_* -ErrorAction SilentlyContinue
```

y el resultado se lee del `--log-junit`. Cada bloque va **en una sola línea**: en esa consola, varias líneas pegadas
juntas se ejecutaron en otro orden (el verificador detuvo la corrida sin tocar nada).

**Equipos con la directiva `AllSigned` (8.0.2, T-76).** Si `Get-ExecutionPolicy -List` muestra `MachinePolicy` o
`UserPolicy` en `AllSigned` (la fija la organización), `-ExecutionPolicy Bypass` no tiene efecto y los scripts de
`pruebas-locales\` no se ejecutan («no está firmado digitalmente»). No se debe saltar esa directiva. Equivalente con
PHPUnit directo (mismas configuraciones y el mismo verificador de aislamiento; falta solo el informe `resumen.txt`):

```powershell
New-Item -ItemType Directory -Force storage\logs\pruebas-locales\manual | Out-Null
# Procedimiento 1: SQLite en memoria
php vendor\bin\phpunit -c phpunit.xml --log-junit storage\logs\pruebas-locales\manual\sqlite.xml
# Procedimiento 2: MariaDB (escribir una línea por vez; la clave no se muestra ni se guarda)
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='crea_contenido_pruebas'; $env:DB_USERNAME='crea_pruebas'
$env:DB_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR([Runtime.InteropServices.Marshal]::SecureStringToBSTR((Read-Host 'Contraseña de crea_pruebas' -AsSecureString)))
php vendor\bin\phpunit -c phpunit.mariadb.xml.dist --testsuite Criticas --log-junit storage\logs\pruebas-locales\manual\mariadb.xml
Remove-Item Env:DB_*
```

Con esa directiva `npm` tampoco corre desde PowerShell (`npm.ps1`): usar `npm.cmd`.

**Resultado en el XAMPP de Alberto (18/12/2026, fase 8.0.2).** PHP 8.5.12 (ZTS, VS 2022, x64), MariaDB 10.4.32,
SQLite 3.53.4 (PDO), Composer 2.9.5, Node 24.22.1, npm 12.2.3. SQLite: 754 pruebas, 721 aprobadas, 31 omitidas,
2 fallas. MariaDB, `Criticas`: 295 pruebas, 294 aprobadas, 1 falla. Las fallas no son del portal: T-77 (la prueba de
configuración cacheada usa una ruta temporal de Windows) y T-78 (la referencia documental distingue la compilación de
GD). El verificador detuvo la suite, sin tocar ninguna base, mientras `crea_contenido_pruebas` no existía.

**Si el script de la base de pruebas falla con `#1034 Clave de archivo errónea para la tabla 'db'` (T-79).** La tabla de
sistema `mysql.db` está dañada. Con `root`: respaldar
(`mysqldump -u root -p mysql db user global_priv > respaldo-mysql-permisos.sql`), `CHECK TABLE mysql.db;`,
`REPAIR TABLE mysql.db;`, volver a comprobar y ejecutar solo las líneas `GRANT` y `FLUSH PRIVILEGES` del script.

**Entorno y referencia documental (8.0.2).** `pruebas-locales\entorno-y-referencia.ps1` anota versiones y extensiones
(`storage\logs\pruebas-locales\<fecha>-entorno\entorno.txt`) y ejecuta la referencia documental dejando los 44
entregables en `storage\framework\testing\referencia-documental-windows` (ignorado por Git). Con `AllSigned` se usa el
equivalente de `docs/pruebas/GUIA_DE_PRUEBAS.md` §14.

**SQLite en archivo con la caché en la base (P-05). Decisión de Alberto (18/12/2026): combinación no admitida;
`config/database.php` no se cambia; para desarrollo con concurrencia, MariaDB.** Diagnóstico de la 8.0.2: Con peticiones simultáneas puede salir
«database is locked»: el limitador lee y escribe dentro de una transacción `DEFERRED` y SQLite rechaza la escritura sin
esperar, así que subir `busy_timeout` no lo evita. Para desarrollo: usar MariaDB, o la caché en archivos
(`CACHE_STORE=file`). La opción `transaction_mode = IMMEDIATE` lo eliminó en las pruebas, pero cambiar la configuración
del portal necesita autorización. Producción usa MariaDB y no tiene este problema.

**Git.** `.gitignore` incluye `.env.testing` y `phpunit.mariadb.xml` (por si alguien crea una copia con datos locales);
`phpunit.mariadb.xml.dist` y `pruebas-locales/` sí van al repositorio porque no llevan secretos.

### 5.17 Perfil: foto, avatares locales, verificación en dos pasos y sesiones (6.7.6)

Estado: **Implementado y verificado** en el entorno aislado (fase 6.7.6) y **validado y aprobado por Alberto
(15/12/2026)**; pendiente de verificar en producción. Es un cambio de presentación: no hay migraciones, dependencias, rutas ni configuración nuevas.

**Qué ofrece Perfil (`/user/profile`).** Solo lo que Jetstream y Fortify tienen activo: información personal
(nombre, correo y foto), contraseña, verificación en dos pasos (con confirmación por código y contraseña en cada
acción) y sesiones del navegador (cerrar las demás con contraseña). **No** hay eliminación de cuenta, tokens de API,
verificación de correo ni registro: siguen apagados en `config/jetstream.php` y `config/fortify.php`. Una sección a la
vez, con navegación interna y ancla en la dirección (`#informacion`, `#contrasena`, `#dos-pasos`, `#sesiones`).

**Foto de perfil.** Igual que antes: JPG o PNG de hasta 1 MB (más la comprobación de contenido real de la imagen,
`ContenidoReal`), guardada por Jetstream en el disco `public` (`storage/app/public/profile-photos`), servida por
`/storage` (requiere `php artisan storage:link`, 1.3). Quitar la foto la borra del disco al momento.

**Avatares locales (T-52 resuelto).** Sin foto, el portal muestra las iniciales con HTML y CSS (componente
`<x-avatar>`, `App\Support\Iniciales`) en Perfil, el menú lateral, la barra superior y Usuarios. Antes, Jetstream
pedía la imagen a `ui-avatars.com`, mandándole las iniciales, y sin Internet se veía rota. Ahora `profile_photo_url`
sin foto es una imagen SVG local (`data:`) y el portal no hace ninguna petición a terceros para los avatares. Si una
cuenta tiene una foto registrada cuyo archivo ya no existe (p. ej. tras restaurar la base sin `storage/app`), se ven
las iniciales en lugar de una imagen rota: para recuperar las fotos, restaurar también `storage/app/public` (5.8).

**Verificación en dos pasos.** Sin cambios de funcionamiento (TOTP de Fortify, confirmación obligatoria, contraseña
en cada acción, recuperación de 4.6). El QR se genera en el servidor (SVG) y se muestra sobre una lámina clara fija
para que se pueda escanear también en modo oscuro. Los códigos de recuperación solo se muestran en su sección y no se
guardan en el navegador.

**Sesiones.** La lista sale de la tabla `sessions`: solo con `SESSION_DRIVER=database` (el valor de producción y de
desarrollo). Con otro controlador la sección indica que no hay sesiones para mostrar; cerrar las demás sigue
funcionando. El sistema y el navegador se deducen del *user agent* en el propio servidor.

**Después de actualizar.** `npm run build` (estilos nuevos de Perfil y de los avatares) y `php artisan view:clear`.

### 5.18 Identidad del producto, favicon y páginas de error (6.7.7)

Estado: **Implementado y verificado** en el entorno aislado (fase 6.7.7) y **validado y aprobado por Alberto (16/12/2026)**;
pendiente de verificar en producción.
Solo presentación: sin migraciones, dependencias, rutas ni configuración nuevas.

**Marca pública.** El portal se presenta como **Doc’s Studio** (menú lateral, primera miga, títulos de las pestañas
«Sección | Doc’s Studio», Welcome, acceso, páginas de error). La marca vive en el código (`App\Support\Identidad`,
`<x-marca>`) y **no depende de `APP_NAME`**: cambiar `APP_NAME` en el `.env` no cambia lo que ve la gente en el portal
(sí el asunto o la firma de algunos correos, que siguen usándolo). Tampoco depende de la empresa emisora configurada
(1.6), que aparece junto a la marca, nunca en su lugar, ni de los estilos documentales: los entregables no llevan la
marca ni el favicon del portal.

**Recursos locales.** `public/favicon.svg` (con versión para barras oscuras), `public/favicon.ico` (16, 32 y 48 px) y
`public/apple-touch-icon.png` (180 px), versionados con el código: se despliegan con él y no requieren pasos extra. No
hay servicios externos, CDN ni manifiesto de aplicación instalable. Para actualizar el símbolo, sustituir esos tres
archivos (el dibujo es el mismo que el de `<x-marca>`).

**Páginas de error.** `resources/views/errors/` cubre 403, 404, 419, 429, 500, 503 y las demás 4xx/5xx, en español y
con la marca. No usan base de datos, sesión, Livewire, configuración institucional ni correo, y siguen funcionando si
faltan los estilos compilados. No muestran mensajes de excepciones ni trazas. Con `APP_DEBUG=true` Laravel sigue
mostrando su página de depuración (desarrollo); en producción `APP_DEBUG=false` (1.2). Las peticiones que esperan JSON
siguen recibiendo JSON. El modo mantenimiento (`php artisan down`) muestra la 503.

**Después de actualizar.** `npm run build` (estilos de la marca) y `php artisan view:clear`. Si el navegador sigue
mostrando el icono anterior, es su caché: recarga forzada o cerrar y abrir la pestaña.

### 5.19 Arquitectura visual definitiva (7.0)

Estado: **Implementado y verificado** en el entorno aislado (fase 7.0) y **validado visualmente por Alberto en su equipo
(17/12/2026)**. Rediseño visual concluido. **Pendiente de verificar en producción**, como todo lo demás (sección 7).
Solo presentación: sin migraciones, dependencias, rutas ni configuración nuevas.

**Estilos.** Todo el portal sale de `resources/css/app.css` (tokens `ui-*` de Editorial Sand) compilado con Vite.
`resources/css/oscuro-puente.css` **se retiró**: si al actualizar aparece de nuevo en el servidor, no hace nada (ya no
se importa) y puede borrarse. Los documentos entregados no usan esta hoja.

**JavaScript del portal** (`resources/js`, compilado con Vite, sin dependencias nuevas): `capas.js` (un Esc cierra una
sola capa), `logos.js` (lámina de logotipos) y los que ya existían (`tooltip.js`, `portapapeles.js`).

**Logotipos.** Clientes y empresa emisora se ven sobre una lámina fija; un logotipo claro con transparencia pasa solo a
la lámina oscura (lo decide el navegador; el archivo no cambia y no hay campos nuevos). Si un logotipo se borra a mano
del disco, el portal muestra las iniciales en lugar de una imagen rota.

**Perfil.** El nombre y la foto del marco se actualizan al guardar sin recargar; «Quitar foto» pide confirmación.

**Vistas retiradas** (sin uso comprobado): el shell viejo de Jetstream (`layouts/app`, `navigation-menu`, la clase
`App\View\Components\AppLayout`) y sus componentes. Las vistas de funciones apagadas (registro, verificación de
correo, API, eliminar cuenta, términos) siguen en el repositorio: activar una de esas funciones exige rediseñarla antes.

**Después de actualizar:** `npm run build`, `php artisan view:clear` y `composer dump-autoload` (se retiró una clase).
Si el navegador muestra estilos viejos, recarga forzada.

---

### 5.20 Pruebas automáticas permanentes (8.0.1)

Estado: **Implementado y verificado** en el entorno aislado (fase 8.0.1, aprobada por Alberto el 18/12/2026),
**ejecutado en XAMPP** en la 8.0.2 y **estabilizado en la 8.0.3** (T-77 y T-78 resueltos en las pruebas; en Windows:
referencia 6/6, raster 0 diferencias, navegador sin fallidas, matriz SMTP 21/21).

- **Herramientas locales (8.0.3, fuera de producción y del repositorio):** `C:\herramientas\docs-studio-pruebas\`
  (Python 3.13 con entorno virtual, Playwright 1.63.0 y su Chromium, axe-core 4.14.1, Poppler 24.02). Instalación,
  actualización, desinstalación y uso en `docs/pruebas/GUIA_DE_PRUEBAS.md` §16. No son dependencias del portal.
- **Servidor SMTP controlado (8.0.3):** `tests/Herramientas/smtp_controlado.py`, solo 127.0.0.1, credenciales ficticias,
  certificados temporales; el PHP de las pruebas confía en su CA con `php -d openssl.cafile=…` (no se toca `php.ini`).
  Guía §17.
- **Respaldo permanente de la referencia:** `C:\herramientas\docs-studio-pruebas\respaldos\referencia-documental-v1\`
  (Linux y Windows, con `SHA256SUMS`). No va a Git. Solo pruebas: no cambia la instalación, la configuración ni la base de datos.

Procedimientos completos en `docs/pruebas/GUIA_DE_PRUEBAS.md`. Lo que importa para administrar:

- **Referencia documental permanente** (`referencia-documental-v1`): forma parte de `php artisan test`. Fuera del
  entorno de referencia (por ejemplo, Windows con el GD incluido en PHP) solo tolera 1 nivel de color en hasta el 5 % de
  los píxeles de los dos logotipos que el portal reduce, en su sitio; todo lo demás, exacto (T-78). Comprueba que el
  motor produce exactamente los 42 entregables de referencia (7 estilos × 3 emisiones × HTML y PDF). Si falla después
  de actualizar dompdf, commonmark, GD o PHP, no se «arregla» regenerando la referencia: se revisa qué cambió y se pide
  autorización (R-82).
- **Favicon:** las pruebas aceptan `public/favicon.svg` con sus metadatos de procedencia C2PA y rechazan contenido activo;
  el archivo no se modifica.
- **Pruebas de navegador** (opcionales, fuera de producción): `python3 tests/Navegador/ejecutar.py` crea su base y su
  storage en `storage/framework/testing/navegador` (ignorado por Git) y arranca un servidor de pruebas en el puerto 8124.
  Necesita Python 3.10+ y Playwright, que no son dependencias del portal. Nunca usa la base ni el storage del portal.
- En producción no se ejecuta ninguna de estas pruebas (5.16).

## 6. Requisitos del futuro `deploy.sh`

Estado: **Propuesto, pendiente de implementación.** No existe el script y no se debe generar ni ejecutar sin
autorización. Se construirá a partir de este documento.

| Bloque | Requisitos |
|---|---|
| Instalación | Solo comprobaciones (PHP y extensiones, permisos de carpetas, `.env` presente, `APP_ENV=production`, `APP_DEBUG=false`). La instalación inicial sigue siendo manual |
| Actualizaciones | `php artisan down`; traer el código; `composer install --no-dev --optimize-autoloader`; terminar con `up` aunque algo falle (con mensaje claro) |
| Migraciones | Respaldo de la base antes; `migrate --force`; `db:seed --class=RolesSeeder --force` |
| Compilación de estilos | `npm ci && npm run build`, o comprobar que existe `public/build/manifest.json` subido. Obligatorio en cada actualización que toque vistas: Welcome (6.7.4) y las pantallas de acceso (6.7.5) dependen de clases nuevas. Después, `view:clear` (o `view:cache`) |
| Página pública (6.7.4) | Tras desplegar, comprobar que `/` responde 200 sin sesión y contiene «Doc’s Studio»; que no hay enlace a `/register`; que `public/build/manifest.json` existe. Solo comprobar: el script no modifica la vista, la marca ni `APP_NAME` |
| Pantallas de acceso (6.7.5) | Comprobar que `/login` y `/forgot-password` responden 200 sin sesión y contienen «Doc’s Studio»; que `/register` da 404; que `resources/data/frases-autenticacion.json` existe y es JSON válido (si no, **avisar**: las pantallas funcionan sin frase). Solo comprobar: el script no edita el catálogo, no inicia sesión, no pide enlaces de recuperación ni envía correos |
| Configuración y cachés | `config:cache`, `route:cache`, `view:cache` |
| Reinicio del worker | `queue:restart` |
| Comprobaciones de seguridad | `.htaccess` de `storage/app/public` presente; `public/storage` es un enlace; ninguna cuenta `@local.test`; `APP_DEBUG=false`; `APP_KEY` presente y **sin regenerar** (el script nunca ejecuta `key:generate` sobre una instalación existente); `storage/app/public/logos` con permisos de escritura |
| Correo seguro (6.7.3.1 y 6.7.3.1a) | **Requisito:** una conexión configurada con TLS obligatorio no puede transmitir mensajes sin una conexión cifrada válida (garantizado por `TransporteSmtpCifrado`; el script no debe sustituir ni desactivar `Mail::extend('smtp')`). Si el despliegue actualiza dependencias, ejecutar antes la matriz SMTP local (5.10) y no continuar si falla. Comprobar la extensión `openssl` de PHP y el almacén de confianza (`ca-certificates` instalado y `update-ca-certificates` reciente); que `MAIL_SMTP_PERMITIR_SIN_CIFRADO` no esté en `true` y que `MAIL_URL` no lleve `verify_peer`; `APP_DEBUG=false`. **Nunca** escribir credenciales SMTP en el script ni generarlas; nunca `key:generate`. Tras desplegar, **recordar** (no ejecutar) la prueba de envío de Configuración › Correo y la revisión de un buzón controlado |
| Recuperación de contraseña (6.7.5.1) | Comprobar sin enviar correos: `route:list` muestra `throttle:recuperar-contrasena` en `POST forgot-password` y `throttle:restablecer-contrasena` en `POST reset-password`; `CACHE_STORE` es compartida por todos los procesos (`database` o `redis`, no `array`); `MAIL_MAILER` no es `log`. Si hay proxy inverso: **detener** y avisar si `trustProxies` no está configurado (5.15). El script nunca pide enlaces de recuperación |
| Identidad (6.7.7) | Comprobar que existen y no están vacíos `public/favicon.ico`, `public/favicon.svg` y `public/apple-touch-icon.png`, y que `resources/views/errors/` está presente. Ejecutar `php artisan view:clear` tras desplegar |
| Arquitectura visual (7.0) | `npm run build`, `php artisan view:clear` y `composer dump-autoload`; comprobar que `public/build/manifest.json` es nuevo. `resources/css/oscuro-puente.css` ya no existe en el repositorio |
| Pruebas | No ejecuta pruebas en producción. Antes de desplegar, en desarrollo: suite SQLite y críticas en MariaDB (5.16) en verde |
| Inicialización administrativa | Solo **informar**: si no hay Super Admin, imprimir «php artisan user:super-admin». Nunca crearlo |
| Recuperación de acceso | Solo **recordar** «php artisan user:password <correo>». Nunca generar contraseñas |

Los comandos administrativos interactivos (`user:super-admin`, `user:password`) quedan **fuera** del despliegue
desatendido: rechazan `--no-interaction` a propósito (R-69).

---

## 7. Preparación para el despliegue en producción

Esta sección se mantiene al día en cada fase. Al llegar el despliegue definitivo se seguirán, en orden:

1. Leer íntegramente este documento.
2. Revisarlo contra el código y la configuración vigentes.
3. Identificar los pendientes (estados «propuesto» o «pendiente de verificar»).
4. Verificar el entorno del servidor (1.1, 1.2).
5. Preparar la instalación inicial (1.3 a 1.5).
6. Preparar la actualización (2).
7. Diseñar `deploy.sh` (6).
8. Preparar las comprobaciones posteriores (1.5, 1.6, 1.7, 5.3, 5.5).
9. Preparar el mantenimiento y la recuperación (4, 5.6 a 5.10).

**Fases validadas por Alberto (J.1).**

| Fase | Validación | Resultado |
|---|---|---|
| 6.7.3.1 Seguridad SMTP | Validada en el equipo de Alberto (XAMPP, Windows), incluida la corrección de los mensajes de Windows | T-54 y T-55 resueltos |
| 6.7.3.1a Cifrado aunque el servidor rechace EHLO | Validada en XAMPP | T-57 resuelto |
| 6.7.4 Welcome | Validada en XAMPP (09/12/2026) | Welcome aprobado; T-43 resuelto en Welcome |

**Aclaración sobre las páginas PDF de los 42 entregables (6.7.5, O.1).** El informe de la 6.7.4 dio **168** páginas PDF y
el de la 6.7.3.1a **189**. No es una regresión: la 6.7.4 construyó los 42 entregables sobre otra base de pruebas (la
copia del inicio de esa fase, sin los archivos e imágenes del proyecto de ejemplo, y con otros logotipos ficticios), así
que sus documentos eran más cortos; su comparación antes/después era válida dentro de esa base. En la 6.7.5 se volvió a
la base de la matriz aprobada en la 6.7.3.1a (mismo proyecto, archivos y logotipos): el código actual produce las mismas
**189** páginas, iguales página por página salvo la fecha de construcción. No se cambiaron generadores ni datos. Desde
la 6.7.5, la comparación de los 42 entregables usa siempre esa base de referencia.

Siguen **pendientes de producción**: la verificación con el servidor SMTP real (certificado, envío y recepción) y la
comprobación de R-73 y R-74 en el servidor definitivo (transporte con TLS obligatorio y creación de todo transporte SMTP
con `FabricaDeTransporteSmtp`).

**Criterio de aceptación del correo en producción (J.5).** El correo no se da por aceptado mientras falte cualquiera de
estos puntos:

1. Ningún mailer `failover` o `roundrobin` usado para correos reales tiene `log` (ni otro transporte que no entrega) como
   respaldo: un fallo del SMTP debe verse como fallo, no quedar «enviado» en un archivo.
2. Los enlaces de invitación y de restablecimiento de contraseña, y sus tokens, no aparecen en `storage/logs` ni en otro
   registro (revisarlo tras una invitación y una recuperación de prueba).
3. El transporte no se modifica para conseguir que el envío funcione: ni `verify_peer=false`, ni
   `MAIL_SMTP_PERMITIR_SIN_CIFRADO`, ni otro creador `smtp`. Si el servidor real no cumple, se corrige el servidor o
   la configuración, no la seguridad (5.10).

**Comprobaciones de producción (lista de control):**

- [ ] Empresa que emite con nombre, color y pie; logotipo cargado y visible en la pantalla de acceso (1.6).
- [ ] `storage/app/public` y `storage/app/public/logos` escribibles por el usuario de Apache; `public/storage` es enlace.
- [ ] Un `.php` de prueba en `/storage` da 403 y una imagen 200 con `nosniff` (5.3).
- [ ] Correo de Configuración guardado, «Guardado: encendido» y prueba de envío aceptada a un buzón propio (1.7).
- [ ] Criterio de aceptación del correo cumplido: sin `log` de respaldo, sin enlaces ni tokens en registros (J.5).
- [ ] Welcome (5.13, J.4): `/` en ventana privada carga en claro con estilos y sin solicitudes externas; el selector
      de tema funciona y se conserva; «Iniciar sesión» lleva a `/login`; sin enlace de registro; el logotipo de la
      empresa emisora se ve entero; sin desplazamiento horizontal en un teléfono; con sesión muestra «Ir al panel».
- [ ] Pantallas de acceso (5.14, O.6): en una ventana privada, elegir oscuro en `/` y pasar a «Iniciar sesión» sin
      destello claro; marca Doc’s Studio, frase y logotipo de la empresa emisora entero; sin solicitudes a otros dominios;
      `/register` da 404; «¿Olvidaste tu contraseña?» con una cuenta de prueba propia envía el enlace y el restablecimiento
      funciona; el sexto intento fallido en un minuto muestra «Demasiados intentos de inicio de sesión…» (5.15.1); una cuenta con dos pasos pide el
      código; una contraseña provisional lleva a «Establece tu contraseña» y, tras el cambio, a entrar de nuevo; en un
      teléfono, sin desplazamiento horizontal y el formulario visible primero.
- [ ] `storage/logs` sin enlaces ni tokens de restablecimiento tras la prueba de recuperación (5.15).

**Correo seguro (6.7.3.1) — verificado localmente / pendiente en producción:**

| Comprobación | Local (entorno aislado) | Producción |
|---|---|---|
| Transporte configurado (portal o `.env`) | Verificado | Pendiente |
| Cifrado verificado: «Conexión: STARTTLS obligatorio / TLS implícito, certificado verificado» en la prueba | Verificado | Pendiente |
| Certificado válido del servidor real y nombre verificado (`openssl s_client`, catálogo) | Verificado contra el servidor controlado | Pendiente |
| Autoridades de confianza disponibles (`ca-certificates`) | Verificado (CA de pruebas solo en el entorno aislado) | Pendiente |
| Credenciales protegidas: detalles, avisos y registro sin usuario ni contraseña | Verificado | Pendiente (revisar `storage/logs` tras una prueba fallida) |
| Sin degradación: no hay envío sin cifrar con usuario; `MAIL_SMTP_PERMITIR_SIN_CIFRADO` sin definir | Verificado | Pendiente |
| Sin degradación a HELO: con EHLO rechazado no sale nada (T-57) | Verificado con el servidor controlado | Pendiente (no se prueba contra el servidor real) |
| Failover/roundrobin sin relés en claro ni `log` de respaldo | Verificado | Pendiente |
| Prueba de envío **aceptada** | Verificado | Pendiente |
| **Recepción** comprobada en un buzón controlado | No aplica (sin correo real) | Pendiente |
| Invitación de alta recibida | Aceptada por el servidor controlado | Pendiente |
| Restablecimiento de contraseña recibido | Aceptado por el servidor controlado | Pendiente |
| Notificaciones | Son de la campana (base de datos), no salen por correo | — |
| `APP_KEY` preservada (5.9) | — | Pendiente |
| Registro protegido (`APP_DEBUG=false`, `zend.exception_ignore_args=On`) | Verificado el registro estructurado | Pendiente |
- [ ] `APP_KEY` respaldada aparte del volcado; nadie ejecuta `key:generate` (5.9).
- [ ] HTTPS activo y `APP_URL` con `https://` (5.4).
- [ ] Una invitación de alta y una recuperación de contraseña llegan, con cuentas de prueba propias (1.7).
10. Solicitar autorización a Alberto antes de ejecutar nada.

**Pendientes conocidos al 09/12/2026 (revisados en la 6.7.5).** Desde el 17/12/2026, el inventario vigente con
identificador, prioridad, dependencias, riesgo y pruebas de cada pendiente es el **inventario consolidado** de
`PLAN_IMPLEMENTACION.md` (fase 7, cierre del rediseño). Esta tabla se conserva y se corresponde con él (P-01 a P-21,
T-40, T-58, T-60c, T-62). El cierre visual **no** autoriza producción:

| Pendiente | Sección | Depende de |
|---|---|---|
| Configuración definitiva del worker y `retry_after` | 5.6 | Fases 8.1 y 8.2 |
| Entrada de cron para `schedule:run` | 5.7 | Servidor |
| HTTPS y cookies seguras | 5.4 | Servidor y certificado |
| Respaldos y restauración probados | 5.8 | Servidor |
| Comprobación de `/storage` en el Apache de producción | 5.3 | Servidor |
| Comando para retirar el 2FA (opcional) | 4.6 | Autorización |
| Procedimiento de rotación de `APP_KEY` probado | 5.9 | Entorno de pruebas |
| ~~Exigir STARTTLS en el correo~~ | 5.10 | Resuelto en 6.7.3.1 (T-54) |
| ~~Degradación EHLO→HELO de Symfony~~ | 5.10 | Resuelto en 6.7.3.1a (T-57) |
| Repetir la matriz SMTP local tras actualizar Laravel o Symfony Mailer | 5.10 | Cada actualización |
| Probar certificado y recepción con el servidor SMTP real | 5.10, 7 | Servidor |
| Comprobar R-73 y R-74 en el servidor definitivo y el criterio de aceptación del correo (J.5) | 7 | Servidor |
| Comprobar Welcome tras el primer despliegue (5.13) | 5.13, 7 | Servidor |
| ~~Login y recuperación sin leer `portal-tema`~~ | 5.13 | Resuelto en 6.7.5 |
| Comprobar las pantallas de acceso tras el primer despliegue | 5.14, 7 | Servidor |
| ~~La recuperación revela si un correo tiene cuenta (T-60a); sin límites (T-60b); error 500 con correo rechazado (T-61)~~ | 5.15 | Resuelto en 6.7.5.1 (pendiente de validación de Alberto) |
| Canal de tiempos de la recuperación (T-60c): enviar el correo fuera de la respuesta | 5.15 | Fase 8.1 (construcciones, colas y workers) |
| ~~Fallos del correo sin 500 en invitación, correo de prueba y otros flujos administrativos~~ | 5.15.1 | Resuelto en la 8.0.3 en el entorno aislado (notificaciones: 8.2) |
| `trustProxies` si producción usa proxy inverso | 5.15, 6 | Preparación del despliegue |
| Correos con mayúsculas inaccesibles en SQLite/PostgreSQL (T-62) y revisión de la normalización de correos | 5.16 | Fase 8.0 |
| Resultados de los procedimientos de XAMPP (SQLite en PHP 8.5.12 y MariaDB 10.4.32): **ejecutados en la 8.0.2** con PHPUnit directo; pendientes T-76 (scripts con `AllSigned`), T-77 y T-78 | 5.16, 5.20 | Fase 8.0.3 (propuesta) |
| Reproducción histórica exacta de la actualización a Super Admin (árbol completo de `a2c5d1a`) | 2 | Fase 8.0 |
| Versiones definitivas de producción, compatibilidad de infraestructura, respaldos y restauración | 1.1, 5.8 | Preparación del despliegue |
| ~~Asunto y texto de los correos con `APP_NAME` (T-43 global)~~ | 5.15 | Decidido en la 6.7.7: se conservan a propósito (fila T-43 de PLAN) |
| Logotipo vertical pequeño en los entregables (T-58) | 5.12 | Autorización expresa |
| «Estado del sistema» en Configuración (propuesta de Stitch) | — | Después de las fases 8.1 y 8.2 |
| `deploy.sh` | 6 | Todo lo anterior |
| Actualización de Laravel y Livewire (T-40) | — | Fase de mantenimiento |

---

## 8. Diagnóstico

| Síntoma | Causa probable | Qué hacer |
|---|---|---|
| Página sin estilos | Falta `public/build` | `npm run build` o subir la carpeta |
| Welcome se ve con el diseño anterior o con huecos | `public/build` de una compilación vieja | `npm run build` y `php artisan view:clear` |
| Welcome sin logotipo aunque Configuración dice que hay uno | El archivo no existe en `storage/app/public/logos` | Restaurar `storage` (5.8) o volver a subirlo (1.6) |
| «Demasiados intentos» al entrar | Límite de 5 por minuto | Esperar un minuto o `php artisan cache:clear` |
| Pantallas de acceso con el diseño anterior, sin panel o con huecos | `public/build` viejo o vistas en caché | `npm run build` y `php artisan view:clear` |
| Pantallas de acceso sin frase | Falta `resources/data/frases-autenticacion.json` o no es JSON válido | Restaurar el archivo del repositorio; el acceso funciona igual (5.14) |
| Pantallas de acceso en claro aunque se eligió oscuro | Navegador sin `localStorage` (modo muy restrictivo) o JavaScript bloqueado | Comportamiento esperado: sin preferencia, claro (5.14) |
| «Si existe una cuenta asociada…» pero no llega nada | La cuenta no existe, el correo fue rechazado o el servidor SMTP falló (la pantalla no lo distingue a propósito, 5.15) | Buscar «Fallo del correo saliente» con flujo `restablecer` en `storage/logs` (5.11); comprobar el correo en Usuarios; sin correo, `user:password` (4.4) |
| «Has realizado demasiadas solicitudes» al recuperar | Límite de 5/min por IP o 3 cada 15 min por correo (5.15) | Esperar lo que indica `Retry-After` o `php artisan cache:clear`. Si le pasa a todo el portal a la vez detrás de un proxy: falta `trustProxies` |
| Tras actualizar, error «Class App\View\Components\AppLayout not found» | Autoload viejo de Composer | `composer dump-autoload` |
| Un logotipo de cliente se ve como iniciales | El archivo ya no está en `storage/app/public/logos` | Volver a subirlo desde la ficha del cliente |
| La pestaña sigue con el icono anterior o sin icono | Caché del navegador, o faltan los archivos de 5.18 | Recarga forzada; comprobar `public/favicon.*` y `apple-touch-icon.png` |
| Falla `IdentidadVisualTest::test_los_recursos_del_icono_existen_y_son_locales` | Antes de la 8.0.1: la prueba buscaba el texto `http://` y los metadatos C2PA de `public/favicon.svg` lo contienen. Desde la 8.0.1 (T-67) la prueba valida la estructura y acepta C2PA; si vuelve a fallar, el SVG tiene algo no permitido o cambió el símbolo | **No quitar los metadatos.** Leer el motivo que da la prueba (`FaviconSeguroTest` lista los casos). Si el archivo se reemplazó, restaurarlo del repositorio |
| `tests/Navegador/ejecutar.py` dice «Carpeta no permitida» o «configuración en caché» | La carpeta de pruebas no está en `storage/framework/testing` ni en la temporal, o existe `bootstrap/cache/config.php` | Usar la carpeta por omisión; `php artisan config:clear`. Es la protección del aislamiento (R-77), no un error |
| Los errores salen en inglés o con la página de depuración | `APP_DEBUG=true` (desarrollo) o caché de vistas | En producción `APP_DEBUG=false`; `php artisan view:clear` |
| La foto de perfil no se ve y salen las iniciales | El archivo de la foto ya no está en `storage/app/public/profile-photos` (restauración parcial) | Restaurar `storage/app/public` (5.8); la persona también puede volver a subirla desde Perfil. (Si la foto sale rota en lugar de las iniciales, falta `storage:link`: ver «`/storage/...` da 404») |
| Perfil no lista sesiones | `SESSION_DRIVER` distinto de `database` | Es lo esperado con ese controlador (5.17) |
| Pruebas «DETENIDAS» por el verificador de aislamiento | Configuración cacheada o base que no es de pruebas (5.16) | `php artisan config:clear`; usar los procedimientos de `pruebas-locales/` |
| «DETENIDAS… no se pudo consultar el motor (QueryException)» con MariaDB | No existe `crea_contenido_pruebas`, el usuario o la clave no coinciden, o MariaDB está apagado | Probar con `mysql.exe -h 127.0.0.1 -u crea_pruebas -p crea_contenido_pruebas -e "select database()"` (5.16) |
| «… no está firmado digitalmente» al ejecutar `pruebas-locales\*.ps1` | Directiva `AllSigned` de la organización (T-76) | Comandos directos de PHPUnit (5.16); no saltar la directiva |
| `#1034 Clave de archivo errónea para la tabla 'db'` al crear la base de pruebas | `mysql.db` dañada (T-79) | Respaldar, `REPAIR TABLE mysql.db` (5.16) |
| Falla `test_detiene_la_suite_si_hay_configuracion_cacheada` solo en Windows | T-77 (antes de la 8.0.3) | Resuelto en la prueba (8.0.3) |
| Falla `ReferenciaDocumentalTest` en Windows con «cambiaron los píxeles» y «la plantilla cambió» | T-78 (antes de la 8.0.3) | Resuelto: modo multientorno; si vuelve a fallar, es un cambio real o fuera de la tolerancia (GUIA §6) |
| `LimiteDeInicioDeSesion…::test_la_respuesta_publica_no_distingue_si_la_cuenta_existe` falla con «60» frente a «59» | T-80, prueba intermitente (reloj real) | Repetir; corrección propuesta |
| `smtp_controlado.py` dice «openssl … falló (código 3221226505)» | El `openssl ca` de XAMPP termina con 0xC0000409 | Desde la 8.0.3 no se usa `openssl ca`; actualizar el script |
| `SeguridadSmtpLocalTest`: todo «conexion» o «servidor-no-disponible» | El servidor SMTP controlado no está escuchando | Iniciarlo y esperar «listo: 25 puertos» (GUIA §17) |
| Una cuenta con mayúsculas en el correo no puede entrar (SQLite/PostgreSQL) | T-62 (5.16) | Guardar el correo en minúsculas desde Usuarios |
| Un cambio de permisos no se refleja | Caché de permisos | `php artisan cache:clear` |
| Construcciones que no pasan de «En cola» | No hay worker | Ver 5.6 |
| `/storage/...` da 404 | Falta el enlace | `php artisan storage:link` |
| Un `.php` en `/storage` no da 403 | Apache no lee el `.htaccess` | Ver 5.3 |
| Cambios del `.env` sin efecto | Configuración en caché | `config:clear` y `config:cache` |
| Nadie puede administrar | Sin Super Admin y sin acceso | `user:password` a un administrador o `user:super-admin --promover` |
| «Contraseña guardada que no se puede descifrar» | `APP_KEY` distinta de la que la cifró | Restaurar la `APP_KEY` original o escribir la contraseña de nuevo (5.9) |
| No salen correos con el correo apagado | Se usa `MAIL_*` del `.env` | Encender y completar el correo de Configuración, o configurar el `.env` (1.7) |
| La prueba dice «rechazó el usuario o la contraseña» | Credenciales o contraseña de aplicación | Revisar en el proveedor y volver a guardar (1.7) |
| La prueba dice «No se pudo conectar» | DNS, servidor caído, puerto, tiempo agotado o cortafuegos | Ver la categoría en «Detalle técnico» (5.11) |
| «Envío cancelado por seguridad»: el servidor no ofrece STARTTLS | Puerto equivocado o servidor sin STARTTLS | Usar el puerto/modo del proveedor; nunca desactivar TLS (5.10) |
| «Envío cancelado por seguridad»: certificado no válido | Caducado, autofirmado o CA desconocida | `openssl s_client` (catálogo) para saber cuál; renovar el certificado o añadir la CA privada (5.10) |
| «Envío cancelado por seguridad»: el certificado no corresponde | Se escribió una IP u otro nombre | Escribir en «Servidor» el nombre del certificado |
| «Envío cancelado por seguridad»: no se pudo establecer la conexión cifrada | El servidor rechazó EHLO y no hay TLS (servidor anómalo o conexión alterada) | Revisar servidor, puerto y modo con el proveedor; probar con `openssl s_client` (catálogo). Nunca desactivar TLS |
| «El servidor rechazó el saludo SMTP» | El servidor no acepta EHLO ni HELO | Servidor o puerto que no es de envío SMTP |
| La prueba dice «Falló la negociación TLS» | STARTTLS contra un puerto de TLS implícito o al revés | Cambiar el modo o el puerto |
| Una contraseña guardada no se puede descifrar | `APP_KEY` distinta | El portal vuelve al `.env` y lo avisa; escribirla de nuevo (5.9) |
| Con el correo apagado no sale nada y el `.env` tiene usuario | El `.env` exige TLS (6.7.3.1) | Configurar el `.env` con un servidor cifrado o usar el correo del portal |
| Un ajuste cambiado a mano en la base no se ve | Caché de ajustes | `php artisan cache:clear` |

---

## 9. Historial de cambios del documento

| Fecha | Fase | Cambio |
|---|---|---|
| 18/12/2026 | 8.0.3 (A–C) | 5.16: comandos directos como procedimiento principal (T-76) con limpieza de variables, decisión de P-05; 5.20: estabilización (T-77, T-78), herramientas locales, servidor SMTP controlado y respaldo permanente; diagnóstico (8) actualizado. Sin cambios de instalación, configuración ni base |
| 18/12/2026 | 8.0.2 | 5.16: equipos con `AllSigned` y comandos directos equivalentes, resultado en el XAMPP de Alberto, reparación de `mysql.db`, `entorno-y-referencia.ps1` y diagnóstico de P-05; 5.20 con el resultado en XAMPP; diagnóstico (8) con 5 casos nuevos; pendientes actualizados. Sin cambios de instalación, configuración ni base |
| 17/12/2026 | 8.0.1 | 5.20 nueva (pruebas permanentes: referencia documental, favicon con C2PA, navegador); diagnóstico del favicon actualizado y del arranque de las pruebas de navegador; pendientes de XAMPP con la 8.0.1. Sin cambios de instalación |
| 17/12/2026 | Cierre del rediseño | 5.17 y 5.18 con su validación (6.7.6 y 6.7.7) y 5.19 validada visualmente; el cierre visual no cambia la instalación ni autoriza producción; los pendientes de 7 remiten al inventario consolidado de PLAN; T-43 global marcado como decidido. Sin cambios de comandos ni de requisitos |
| 17/12/2026 | 7.0 | Diagnóstico (8): fallo conocido de `IdentidadVisualTest` con el favicon con metadatos C2PA (decisión de Alberto: se conservan; prueba a adaptar en la 8.0). Sin cambios de instalación |
| 16/12/2026 | 7.0 | Arquitectura visual definitiva (5.19): `oscuro-puente.css` retirado, `capas.js` y `logos.js`, vistas sin uso retiradas; requisito de despliegue (6) y diagnóstico (8) |
| 15/12/2026 | 6.7.7 | Identidad del producto (5.18): marca Doc’s Studio independiente de `APP_NAME`, de la empresa y de los documentos; favicon local; páginas de error; requisito de `deploy.sh` (6) y diagnóstico (8) |
| 15/12/2026 | 6.7.6 | Perfil (5.17): funciones activas, foto, avatares locales (T-52 resuelto: sin `ui-avatars.com`), 2FA y sesiones; diagnóstico de foto y sesiones (8); planificación de pendientes en las fases 8.0, 8.1, 8.2 y preparación del despliegue (5.16, 7). Sin dependencias, migraciones ni configuración nuevas |
| 10/12/2026 | 6.7.5.1 | Recuperación segura: mensaje neutro (T-60a), límites por IP y por correo (T-60b), fallos del correo sin error 500 (T-61), ciclo del token y candado por correo, tiempos medidos y T-60c pendiente, proxy inverso (5.15); entornos, matriz R-77, diferencias de motor, verificador de aislamiento y procedimientos de XAMPP (5.16); actualización a Super Admin repetida desde `a2c5d1a` en SQLite y MariaDB y consecuencias del rollback (2); MariaDB validado (1.1); `php artisan test` (3); requisitos de `deploy.sh` (6) |
| 09/12/2026 | 6.7.5 | Aprobación de 6.7.4 y aclaración de las páginas PDF de los 42 entregables (7, O.1); arquitectura de las pantallas de acceso y catálogo de frases (5.14, O.2 y O.3); recorrido de una instalación nueva (1.4, O.4); recuperación y administración, T-60 (4.4, 4.5, 5.15, O.5); comprobaciones tras desplegar (1.5, 7, O.6); seguridad del correo de recuperación (5.15, O.7); requisitos de `deploy.sh` (6, O.8); limitación de tema de Welcome resuelta (5.13); pendientes y diagnóstico |
| 09/12/2026 | 6.7.4 | Aprobación de 6.7.3.1 y 6.7.3.1a (J.1); Welcome tras una instalación, datos que recibe, tema y limitaciones (5.13, J.2); recursos y compilación (J.3); comprobaciones tras desplegar (J.4); criterio de aceptación del correo en producción (J.5); requisitos de `deploy.sh` (J.6); pendientes y diagnóstico |
| 08/12/2026 | 6.7.3.1a | T-57 resuelto: cifrado obligatorio aunque el servidor rechace EHLO (5.10: garantía, mecanismo, dependencia de Symfony Mailer 7.4.14 y pruebas a repetir tras actualizar), failover/roundrobin, diagnóstico (cifrado no establecido, saludo rechazado), lista de control, requisito de `deploy.sh`, pendientes. Logotipo vertical pasa a T-58 |
| 08/12/2026 | 6.7.3.1 | Seguridad SMTP: STARTTLS obligatorio y TLS implícito (5.10, T-54), diagnóstico estructurado sin credenciales (5.11, T-55), validación de identidad documental y matriz de siete estilos (5.12), OpenSSL y almacén de confianza (1.1), `MAIL_URL` y `MAIL_SMTP_PERMITIR_SIN_CIFRADO` (1.2), resultados de la prueba (1.7), comando de diagnóstico `openssl s_client` (catálogo, 14 entradas), lista de control del correo, requisitos de `deploy.sh`, pendientes y diagnóstico |
| 07/12/2026 | 6.7.3 | Configuración inicial (1.6, empresas y logotipos), correo SMTP (1.7, prioridad sobre `.env`, prueba de envío y resultados), respaldos y migración (5.8), `APP_KEY` y datos cifrados (5.9), seguridad del correo saliente (5.10), comprobaciones de producción, pendientes y diagnóstico. Sin comandos nuevos |
| 07/12/2026 | 6.7.2 | Creación: instalación, actualización, catálogo de 13 comandos, administración y recuperación, seguridad, requisitos de `deploy.sh`, preparación para producción y diagnóstico. Detalle de Super Admin trasladado desde el README |
