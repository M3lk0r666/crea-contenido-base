# Plan de implementación del rediseño Editorial Sand

> Fases, dependencias y puntos de validación. Se apoya en `DESIGN_SYSTEM.md` (qué se ve), `INVENTARIO_VISTAS.md` (dónde va) y `REGLAS_IMPLEMENTACION.md` (qué no se toca).
>
> **Ninguna fase empieza sin la autorización de Alberto**, y cada una termina con una validación suya.

## Estado de las fases

| Fase | Estado |
|---|---|
| 6.0 Auditoría | ✔ Terminada |
| 6.1 Validación | ✔ Terminada el 27/11/2026 |
| 6.2 Tokens | ✔ Terminada el 27/11/2026. Validada por Alberto (commit `1d9a880`) |
| 6.3 Componentes compartidos | ✔ Terminada el 29/11/2026. Validada por Alberto (commit `314d621`) |
| 6.4 Shell y navegación | ✔ Terminada el 29/11/2026. Validada por Alberto (commit `b489e21`) |
| 6.5.1 Panel | ✔ Terminada el 29/11/2026. Validada por Alberto (commit `9770350`) |
| 6.5.2 Clientes | ✔ Terminada el 30/11/2026. Validada por Alberto (commit `ac04841`) |
| 6.5.3 Proyectos | ✔ Terminada el 30/11/2026. Validada por Alberto (commit `ac04841`) |
| 6.5.4 Estructura documental | ✔ Terminada el 01/12/2026. Validada por Alberto (commit `a2c5d1a`) |
| 6.5.4.9 Corrección de T-16 | ✔ 01/12/2026. **Excepción funcional autorizada expresamente.** Validada (commit `a2c5d1a`) |
| 6.5.5 Construcciones | ✔ Terminada el 01/12/2026. Validada por Alberto (commit `a2c5d1a`) |
| 6.5.5.9 Corrección de T-18 | ✔ 01/12/2026. **Excepción funcional autorizada expresamente.** Validada (commit `a2c5d1a`) |
| 6.5.6 Cómo escribir | ✔ Terminada el 01/12/2026. Validada por Alberto el 02/12/2026 (commit `a2c5d1a`). **Fase 6.5 terminada** |
| 6.6.1 Editor: distribución general y barra superior | ✔ Terminada el 02/12/2026, con el inventario del Editor. Aprobada por Alberto el 02/12/2026 (commit pendiente) |
| 6.6.2 Editor: árbol de navegación documental | ✔ Terminada el 02/12/2026. Aprobada por Alberto el 02/12/2026 (commit pendiente) |
| 6.6.3 Editor: área de escritura y barra de herramientas | ✔ Terminada el 02/12/2026, con la corrección de T-28 (**excepción funcional autorizada expresamente**). Aprobada por Alberto el 03/12/2026 (commit pendiente) |
| 6.6.4 Editor: vista previa y modos de trabajo | ✔ Terminada el 03/12/2026, con la separación del marco y la hoja (autorizada expresamente). Aprobada por Alberto el 03/12/2026 (commit pendiente) |
| 6.6.4.1 Fidelidad de la vista previa documental | ✔ Cerrada sin `iframe` el 03/12/2026 (decisión de Alberto). Solo cambió el título a «Vista previa del contenido». R-49 aprobada. Análisis conservado en `PROGRESO.md` |
| 6.6.5 Editor: Capturas e imágenes | ✔ Terminada el 03/12/2026, con los dos ajustes autorizados (acciones visibles sin depender del ratón y R-39 en el diálogo de eliminar). Validada en el equipo y aprobada por Alberto el 04/12/2026 (commit pendiente) |
| 6.6.6 Editor: datos de la página, variables y notas de revisión | ✔ Terminada el 04/12/2026, con la confirmación al eliminar notas (**excepción funcional autorizada expresamente**) y la información del estilo en la barra de la vista previa. Diagnóstico de T-34: **riesgo crítico confirmado**, sin corregir (pendiente de autorización). **Pendiente de la revisión visual y la validación de Alberto** |
| 6.6.6.1 Seguridad del almacenamiento y validación de archivos (T-34) | ✔ Terminada el 04/12/2026 en el entorno aislado: temporal de Livewire en disco privado, validación del contenido real de imágenes, PDF y .docx, protección de `/storage` para Apache verificada con Apache 2.4 + mod_php. Alberto la validó en su equipo el 04/12/2026, incluida la comprobación en su Apache (XAMPP). Los 2 temporales antiguos se retiraron a `storage/app/private/retirado-livewire-tmp-20261204` (autorizado) y T-34 queda resuelto en su instalación. Complemento del mismo día: corrección de T-41 (nombres al importar desde Word). **Pendiente de la validación de Alberto** |
| 6.6.7 Historial, restauración, navegación agrupada e identidad Doc’s Studio | ✔ Terminada el 04/12/2026: historial migrado, confirmación antes de restaurar (T-37, **excepción funcional autorizada**), menú lateral con una sola definición de navegación (línea activa, menú plegado por categorías con menús flotantes), cabecera «Doc’s Studio» sin logotipo y texto de la guía corregido (T-36). **Pendiente de la revisión visual de Alberto** |
| 6.6.8.1 Diálogos personalizados y tooltips Editorial Sand | ✔ Terminada el 05/12/2026: aviso de salida del editor con diálogo propio (sustituye al `confirm()` nativo), tooltip transversal `data-tip` en el shell, el editor y sus cajones, diagnóstico y propuesta de T-29 (sin ampliar la protección). Aprobada por Alberto el 05/12/2026 |
| 6.6.8.2 Integración y validación final del editor | ✔ Terminada el 05/12/2026: **T-29 resuelto** (guardián único de salida con el diálogo propio y `beforeunload` nativo, R-59), diagnóstico y propuesta de T-30, integración (capas, Esc, foco, atajos), validación responsiva de 390 a 3840 px, flujo funcional completo, seguridad y entregables de los 7 estilos. **Cierra la fase 6.6.** Validada y aprobada por Alberto el 05/12/2026 |
| 6.6.8.3 Integridad del guardado y ajustes complementarios del editor | ✔ Terminada el 05/12/2026: **T-46 resuelto** (Guardar y Ctrl+S guardan el texto del área en ese momento, R-61), advertencias del navegador comprobadas sin cambios en T-29, Cómo escribir con Editorial Sand en el cajón y la página completa (excepción R-60), copiar de Sintaxis rápida corregido con alternativa para HTTP (R-62) y texto de «Insertar» en la guía. Diagnóstico y propuesta de las notificaciones de construcciones (T-48, concepto visual aprobado por Alberto) para la fase 8.2. **Pendiente de la revisión y la autorización de Alberto** |
| 6.7.1 Usuarios | ✔ Terminada el 06/12/2026: listado y formulario de alta y edición con Editorial Sand, foto o iniciales en círculo (sin servicios externos), roles con insignia neutra o de marca (nunca de estado), roles personalizados con su nombre (T-50, solo presentación), tooltips propios en las acciones y en «Mostrar contraseña» (T-45 en Usuarios). Sin cambios de comportamiento. Hallazgos sin corregir: **T-51 (riesgo alto: el único administrador puede quitarse el rol)** y T-52. Inventario preliminar de la 6.7.2. Validada y aprobada por Alberto el 06/12/2026 |
| 6.7.1.1 Super Admin, integridad administrativa e inicialización | ✔ Terminada el 06/12/2026 en el entorno aislado: cuenta Super Admin protegida (rol `super-admin` sumado a `admin`, única por índice, solo por consola), **T-51 resuelto** (ninguna operación deja el sistema sin administradores, también con operaciones simultáneas), contraseña provisional con cambio obligatorio en el primer acceso, comandos `user:super-admin` y `user:password`, seeders sin cuentas en producción. Una migración (3 columnas en `users`), **sin ejecutar en el equipo de Alberto**. Validada y aprobada por Alberto el 07/12/2026 |
| 6.7.2 Roles y permisos, integridad administrativa y documentación de despliegue | ✔ Terminada el 07/12/2026 en el entorno aislado: Roles y permisos con Editorial Sand en claro y oscuro (0 colores sueltos, tarjetas de opción con «Del sistema» o «Personalizado», matriz en `ui-tarjeta` con contadores de icono y texto, en el celular cada fila con sus 4 casillas rotuladas), la cuenta Super Admin como tarjeta informativa de solo lectura fuera de la matriz (R-71), confirmación de eliminar con R-39, **T-45 resuelto en Administración** y **T-53 resuelto** (textos). Documento permanente `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md` y regla R-70. Sin cambios de autorización, rutas, políticas ni migraciones. Validada y aprobada por Alberto en su XAMPP el 07/12/2026 |
| 6.7.3 Configuración, identidad institucional y correo SMTP | ✔ Terminada el 07/12/2026 en el entorno aislado: Configuración con Editorial Sand en claro y oscuro (0 colores sueltos, pestañas `ui-pestanas` con flechas y `#correo`, tarjetas y secciones), Empresa con las dos emisoras, logotipos con estados (sin logotipo, guardado, sin guardar, subiendo, error), «Descartar selección» y **confirmación al quitar un logotipo guardado** (R-39, autorizada), vista previa sobre fondo claro u oscuro (**T-14 en Configuración**, local), correo SMTP agrupado (servidor y conexión, autenticación, remitente), «Contraseña configurada» sin mostrarla, estado de lo guardado, aviso de contraseña ilegible y prueba de envío con el resultado en la pantalla (aceptado, sin configurar, autenticación, conexión, otro). Documento permanente ampliado (1.6, 1.7, 5.8 a 5.10). Sin cambios de reglas, cifrado, almacenamiento, rutas ni permisos. Hallazgos T-54 a T-56. **Validada por Alberto en su XAMPP (08/12/2026)** |
| 6.7.3.1 Seguridad SMTP, protección de credenciales y validación de identidad documental | ✔ Terminada el 08/12/2026 en el entorno aislado: **T-54 resuelta** (STARTTLS obligatorio y TLS implícito con certificado verificado, con la opción nativa `require_tls` de Symfony aplicada por `SeguridadDelTransporte` a todo mailer `smtp`, portal y `.env`; `MAIL_URL` no pisa al portal ni puede apagar la verificación; sin cifrado con usuario prohibido en producción) y **T-55 resuelta** (`DiagnosticoDeCorreo`: categoría, código SMTP, etapa, modalidad y recomendación; nunca el mensaje, la traza, el usuario ni la contraseña, en pantalla, estado de Livewire, aviso de invitación ni registro). Servidor SMTP controlado con CA de pruebas: matriz de 15 casos con el intercambio capturado (ningún AUTH ni contenido antes de TLS). Textos de modo en Configuración (STARTTLS obligatorio, TLS implícito, sin cifrado restringido) y estado «Envío cancelado por seguridad». Logotipos de dos empresas ficticias en los siete estilos: 42 entregables revisados, idénticos antes y después. Documento permanente: 5.10 a 5.12, catálogo (`openssl s_client`), lista de control y `deploy.sh`. Hallazgos T-57 (EHLO→HELO de Symfony, resuelta en la 6.7.3.1a) y logotipo vertical pequeño (T-58). **Pendiente de la validación de Alberto** |
| 6.7.3.1a Cierre de seguridad SMTP: T-57 | ✔ Terminada el 08/12/2026 en el entorno aislado: **T-57 resuelta**. `TransporteSmtpCifrado` (extiende `EsmtpTransport`, sobrescribe el método público `executeCommand()`) impide cualquier comando con datos sin TLS real cuando el cifrado es obligatorio; `FabricaDeTransporteSmtp` lo crea para todo mailer `smtp` vía `Mail::extend('smtp')`. Failover/roundrobin: todos los SMTP del grupo exigen TLS si uno lo exige. Diagnóstico «No se pudo establecer la conexión cifrada» y «El servidor rechazó el saludo SMTP». Matriz local 21/21 (incluye reconexión). Suite 573 / 31 / 2 131. 42 entregables idénticos. Logotipo vertical separado como T-58. Dependencia de Symfony Mailer 7.4.14 documentada (INSTALACION 5.10). **Pendiente de la validación de Alberto** |
| 6.7.4 Welcome: identidad editorial de Doc’s Studio | ✔ Terminada el 09/12/2026 y **validada por Alberto en XAMPP** (registrado en la 6.7.5). **6.7.3.1 y 6.7.3.1a aprobadas** por Alberto (validadas en XAMPP; T-54, T-55 y T-57 resueltos). Welcome rehecho con tokens `ui-*` en claro y oscuro (0 colores sueltos de Tailwind, 0 colores arbitrarios): marca «Doc’s Studio» en Playfair como en el menú lateral, H1 «Documentación con propósito.» en Playfair 500 (34 / 44 / 52 / 60 px, tope 60 px; **excepción a R-36 solo en Welcome**, R-75), selector de tema con la misma clave `portal-tema` (sin preferencia: claro; script antes de pintar), bloque de la empresa emisora debajo de la marca con el logotipo completo sobre una lámina clara fija, seis funciones reales, cuatro pasos, cuatro formatos de entrega y las cuatro capas de apariencia (tema, estilo, emisor, cliente). Se retiraron la franja «Nuevo», la maqueta con un cliente real, «Temas por cliente» y «Un archivo para todo el cliente». La ruta `/` solo entrega nombre y logotipo (antes todos los ajustes) y trata un archivo de logotipo inexistente como «sin logotipo». **T-43 resuelto en Welcome** (el resto sigue pendiente). Verificado: BienvenidaTest 13 (antes 3), suite 583 aprobadas / 31 omitidas, navegador 152/152 (9 anchos × 2 temas, tema, teclado, foco, movimiento reducido, red) y 7 escenarios de logotipo, matriz SMTP local 21/21 sin cambios, 42 entregables idénticos antes y después (21 HTML byte a byte, 168 páginas PDF sin diferencias). Sin cambios en estilos documentales, motor, autenticación, Fortify, Jetstream, roles, SMTP, colas, migraciones ni `.env` |
| 6.7.5 Autenticación: identidad editorial y continuidad visual | ✔ Terminada el 09/12/2026 en el entorno aislado. **Aspecto visual aprobado con el cierre del rediseño (Alberto, 17/12/2026)**; la validación funcional de la autenticación sigue pendiente (P-02, fase 8.0). Login, recuperar, restablecer, dos pasos, confirmar contraseña y contraseña provisional con una composición común (`layouts/guest` + `authentication-card`, R-76): panel editorial 45 % en `surface-secondary` con la marca «Doc’s Studio», ilustración CSS, frase y empresa emisora (logotipo entero sobre lámina, archivo inexistente = sin logotipo) y área funcional 55 % con formulario de 420 px; en celular, primero el formulario. Tema compartido con Welcome y el portal (`portal-tema`, `partials/tema-inicial` + `components/selector-tema`, sin destello). Catálogo local de 50 frases (30 propias, 20 citas históricas con fuente, original y traducción) en `resources/data/frases-autenticacion.json` con `App\Support\FrasesEditoriales` (sin repetir la anterior; catálogo dañado = sin frase). Campos con mostrar contraseña (`components/acceso/campo`), avisos y resumen de errores accesibles; dos pasos en un solo campo. T-43 resuelto en acceso. Sin cambios en Fortify, Jetstream, middleware, rutas, políticas, límites, SMTP, plantillas, colas, migraciones ni `.env`. Verificado: `AccesoEditorialTest` 16, suite 599 / 31 / 2 667, navegador 768/768 (6 pantallas × 9 anchos × 2 temas, alturas reducidas, 200 %), recorridos 69/69, logotipos 96/96, Welcome 152/152, matriz SMTP 21/21, 42 entregables idénticos (189 páginas PDF; aclarado el 168 de la 6.7.4). Hallazgo **T-60** (la recuperación revela si existe la cuenta), sin corregir: requiere autorización |
| 6.7.5.1 Seguridad de autenticación y validación multientorno | ✔ Terminada el 10/12/2026 en el entorno aislado, **pendiente de los resultados locales y la validación funcional de Alberto** (P-01 y P-02, fase 8.0; el cierre visual no la incluye). Recuperación con mensaje público neutro (**T-60a resuelto**), límites de 5/min por IP y 3 cada 15 min por correo en `POST /forgot-password` y 10/min por IP en `POST /reset-password` con claves HMAC y aviso 429 (**T-60b resuelto**), fallos del correo atrapados y registrados con `DiagnosticoDeCorreo` sin error 500 (**T-61 resuelto**), token borrado solo si el fallo es definitivo (borrado atómico de la propia solicitud) y candado por correo contra la carrera de clave primaria del *broker*. **T-60c (tiempos) pendiente**: medido (inexistente ≈ 225 ms, envío aceptado ≈ 673 ms, rechazo ≈ 849 ms); se propone enviar fuera de la respuesta en la 8.1. Verificador de aislamiento de pruebas, regla **R-77**, procedimientos de XAMPP (`pruebas-locales/`, `phpunit.mariadb.xml.dist`). Validado: suite SQLite y MariaDB 10.11.14 663 / 632 aprobadas / 31 omitidas / 2 885; integración HTTP MariaDB 52/52 y SQLite 48/52 (las 4 son bloqueos propios de SQLite en archivo con caché en base; 6/6 con caché en archivos); actualización a Super Admin desde `a2c5d1a` 24/24 por motor; T-51 en MariaDB 4/4; navegador 768/768 y recorridos 77/77; matriz SMTP 21/21; 42 entregables idénticos (189 páginas). Sin cambios en Login, 2FA, transporte SMTP, plantillas, colas, migraciones, comandos ni `.env`. Hallazgo nuevo **T-62** |
| 6.7.6 Perfil, avatares, verificación en dos pasos y sesiones | ✔ Terminada el 15/12/2026 y **validada y aprobada por Alberto (15/12/2026)**; T-63 y T-64 quedan para la 7.0, sin resolver. **Decisión de Alberto (15/12/2026):** continuar con la 6.7.6 sin esperar las pruebas locales de la 6.7.5.1; eso **no** significa que esas pruebas se hayan ejecutado, que sus hallazgos estén resueltos, que la 6.7.5.1 tenga validación funcional definitiva ni que el sistema esté autorizado para producción; esas validaciones pasan a la fase 8.0 y dejan de bloquear el rediseño. Prioridad inmediata: 6.7.6 → 6.7.7 → 7.0, después la estabilidad funcional. Perfil con la referencia de Stitch `13-perfil` (y `12-…/actualizar_contrase_a`, `autenticaci_n_de_dos_factores`): encabezado de módulo, navegación interna de 280 px con resumen de la cuenta y una sección a la vez en una columna de 820 px como máximo (ancla en la dirección), tarjetas `x-perfil.tarjeta` con cabecera, cuerpo y pie de estado y acciones. Información personal (foto con vista previa, «Sin guardar», subir y quitar; nombre y correo; «Cambios sin guardar» y «Guardado»), contraseña con mostrar u ocultar (`x-acceso.campo`), verificación en dos pasos con estados desactivada / pendiente de confirmar / activada, QR sobre lámina clara fija, clave y códigos de recuperación en monoespaciada, sesiones con sistema · navegador, IP, «Este dispositivo» y última actividad. Modales de Jetstream (`modal`, `dialog-modal`, `confirms-password`) con el aspecto de `x-studio.modal`. **T-52 resuelto**: `<x-avatar>` local (iniciales con HTML y CSS, foto si existe el archivo) en Perfil, menú lateral, barra superior y Usuarios, y `profile_photo_url` sin foto como SVG local. Sin cambios de Fortify, Jetstream (lógica), rutas, políticas, roles, SMTP, colas, migraciones, dependencias ni `.env`. Verificado: `PerfilEditorialSandTest` 5, suite SQLite 668 / 637 aprobadas / 31 omitidas / 2 934, críticas y Perfil en MariaDB 10.11.14, recorridos de Perfil 48/48, avatares 13/13, accesibilidad 11/11, matriz 80/80 (10 anchos × 2 temas × 4 secciones), App Shell 4/4, acceso 77/77 y 768/768, Welcome 152/152, SMTP 21/21, 42 entregables (189 páginas) sin diferencias. Hallazgos nuevos T-63 y T-64 |
| 6.7.7 Identidad visual global | ✔ Terminada el 15/12/2026 y **validada, aprobada y cerrada por Alberto (16/12/2026)**. Marca del producto en un solo componente `<x-marca>` (palabra, completa, símbolo) con el símbolo de Stitch (`00-identidad-visual`, `02-app-shell`: cuadro `primary` con el libro abierto, SVG local): menú lateral abierto y celular con símbolo + «Doc’s Studio»; plegado, solo el símbolo centrado y el botón «Desplegar menú» en la barra superior (como Stitch 02). Primera miga «Doc’s Studio» (antes `APP_NAME`). Favicon propio (SVG con versión oscura, ICO 16/32/48, apple-touch-icon 180) en App Shell, acceso, Welcome y errores (antes `favicon.ico` vacío de 0 bytes). Títulos «Sección \| Doc’s Studio» con `App\Support\Identidad` en las 14 vistas del portal y en el acceso (antes «… \| Creador de Contenidos» y «… · Doc’s Studio»); Welcome sin cambios. Páginas de error 403, 404, 419, 429, 500, 503 y 4xx/5xx con la marca, sin base de datos ni sesión (antes las de Laravel en inglés). Welcome y acceso usan `<x-marca variante="palabra">` sin cambio visual. Regla **R-79** (capas de identidad). **T-43 resuelto en el portal.** Sin cambios de `.env`, `APP_NAME`, rutas, autenticación, Jetstream, motor documental ni `oscuro-puente.css`. Verificado: `IdentidadVisualTest` 8, suite SQLite 676 / 645 aprobadas / 31 omitidas / 2 999, críticas y pruebas de identidad en MariaDB 10.11.14, identidad 39/39 y matriz 26/26 (8 anchos, 2 temas, abierto / plegado / celular), Perfil 48/48 · 13/13 · 80/80 · 4/4, acceso 77/77 y 768/768, Welcome 152/152, SMTP 21/21, 42 entregables sin diferencias (189 páginas) |
| 7.0 Integración, refinamiento y cierre visual de Editorial Sand | ✔ Terminada el 16/12/2026 y **validada visualmente, aprobada y cerrada por Alberto (17/12/2026)**. Resueltos T-11, T-13, T-14 (portal), T-15, T-24, T-26, T-44, T-45, T-47, T-59 (limpieza), T-63 y T-64; revisados y conservados con justificación T-12, T-31, T-32 (evaluación) y T-35. `oscuro-puente.css` retirado; `components/banner` y `x-button` por omisión con Editorial Sand; R-80. Accesibilidad parcial con axe-core 4.14 (WCAG 2.0/2.1/2.2 A y AA): 0 infracciones en 29 pantallas y estados × 2 temas. Suite SQLite 687 (656 aprobadas, 31 omitidas, 3 074 aserciones), MariaDB 10.11.14 Críticas 231 / 1 531 y 70 pruebas de identidad y Perfil; 42 entregables sin diferencias (21 HTML y 357 páginas PDF sobre la base rehecha de la 7.0). **Decisiones de Alberto del 17/12/2026** (sección «Decisiones de Alberto sobre el cierre de la 7.0», abajo): T-12 y T-31 conservados, T-32 mejora opcional futura, T-35 a la 8.0; favicon con C2PA conservado y adaptación de `IdentidadVisualTest` para la 8.0; scripts anteriores registrados para la 8.0. Ver PROGRESO |
| **Rediseño visual Editorial Sand (6.0 a 7.0)** | ✔ **Concluido y aprobado por Alberto el 17/12/2026.** Editorial Sand — Professional Content Studio es el Design System definitivo del portal y Doc’s Studio su identidad oficial. Ver «Cierre del rediseño visual» en la fase 7 |
| 8.0 Estabilidad y correcciones funcionales | **Propuesta** (01/12/2026). No iniciada: necesita la autorización de Alberto. Inventario consolidado de pendientes en la fase 7 (17/12/2026) |

El detalle está en `PROGRESO.md`.

## Principio

Primero lo que cambia todo de una vez y no se ve; después, vista por vista:

1. **Tokens** (6.2): la paleta, la tipografía y los radios se definen en un solo lugar. **Sin cambios visibles todavía.**
2. **Componentes compartidos** (6.3): una vez reestilizados, alcanzan a decenas de pantallas.
3. **Vistas** (6.4–6.7): cada una se migra quitando sus colores escritos a mano.

Este orden convierte un trabajo de 3 763 clases de color sueltas en uno donde la mayor parte del aspecto sale de unos 10 archivos centrales.

## Ajustes al orden propuesto

El orden original se respeta, con tres ajustes justificados por dependencias técnicas:

1. **La 6.2 incluye el preset de WireUI.** Los toasts, diálogos, botones e interruptores de WireUI aparecen en casi todas las pantallas. Si se dejan para después, cada vista migrada convive con piezas índigo.
2. **La 6.3 incluye los componentes de Jetstream** (`x-button`, `x-input`, `x-form-section`…), aunque solo los usen autenticación y perfil. Son 20 archivos chicos que se resuelven junto con `x-studio`, y así la 6.7 queda casi solo en maquetación.
3. **Cómo escribir pasa a la 6.5** y no a la 6.6. Su panel se monta en el **layout**, así que aparece en todas las pantallas desde la 6.4. Migrarlo junto con los módulos evita que sea la única pieza vieja durante la 6.5.

## Fases

### Fase 6.1: auditoría y validación de correspondencias

**Objetivo:** que Alberto confirme este inventario y tome las decisiones pendientes antes de tocar código.

- Revisar `INVENTARIO_VISTAS.md` y, para cada pantalla, confirmar que su HTML es la versión buena.
- Resolver las decisiones de la tabla siguiente.
- Tomar las **capturas de referencia «antes»** de todas las pantallas, en claro y oscuro y a 1440 y 390 px. Son la base de comparación de la fase 7.

**Decisiones:** todas autorizadas por Alberto el 27/11/2026, tal como se recomendaron. El registro está en `PROGRESO.md`.

| # | Decisión | Opciones | Recomendación |
|---|---|---|---|
| D-01 | Tipografías Playfair Display y JetBrains Mono | A: locales con `@fontsource` · B: las del sistema · C: solo la mono local | A |
| D-02 | Forma de los tokens | Variables CSS con una sola clase semántica · pares `light-*`/`dark-*` como en Stitch | Variables CSS |
| D-03 | Espacio de nombres de los tokens | `ui-` · otro | `ui-` |
| D-04 | Ancho del menú lateral | 260 px (HTML) · 248 px (documento de diseño) | 260 px |
| D-05 | Sombra de superpuestos | Un solo nivel (`DESIGN_SYSTEM.md` §6) · como venga en cada HTML | Un nivel |
| D-06 | Encabezados de tabla | Mayúsculas de oración · VERSALITAS | Oración |
| D-07 | Altura de botones y campos | 36 px · 34 px (HTML) · 40 px (actual) | 36 px |
| D-08 | Contorno de campos más visible (`border-strong`) | Sí · no | Sí |
| D-09 | Ancho del área de trabajo | Fluido · tope de 1440 px | Fluido |
| D-10 | Dejar de cargar Line Awesome (sin uso) | Sí · no | Sí |
| D-11 | Vistas de rappasoft | Publicar solo las necesarias · anular con CSS | Publicar solo las necesarias |
| D-12 | Funcionalidad nueva (N): pestañas de Configuración, «Markdown válido», escala de la vista previa, páginas de error | Cada una por separado | Dejarlas fuera del rediseño y evaluarlas después |

**Cómo quedaron:** D-01 A · D-02 variables CSS · D-03 `ui-` · D-04 260/68 px · D-05 un nivel · D-06 oración · D-07 36 px, con variantes compactas · D-08 sí · D-09 fluido · D-10 sí, tras verificar · D-11 solo las indispensables · D-12 pospuestas.

- **Validación:** las decisiones quedan escritas en `PROGRESO.md`.
- **Riesgo:** ninguno, porque no se toca código.

### Fase 6.2: tokens y fundamentos

**Objetivo:** que exista el vocabulario de Editorial Sand sin que cambie nada visible.

**Archivos:**

- `resources/css/app.css`: variables `:root` y `.dark` con los 29 + 29 tokens (más `border-strong` si se aprueba la D-08), en canales RGB.
- `tailwind.config.js`: `colors` semánticos sobre las variables, más `fontFamily` (`display`, `mono`) y `fontSize` con los 12 tokens de texto. Radios con nombre propio (regla R-12).
- `tailwind.config.js` + `config/wireui.php`:
  - el preset de WireUI pasa a `primary` = rampa de arena calculada a partir de `#82734F`/`#C7B58A` y `secondary` = rampa de neutros cálidos;
  - si la D-02 se aprueba, la rampa también va sobre variables para que cambie en oscuro;
  - `positive`, `negative`, `warning` e `info` pasan a los estados.
- `package.json`: las fuentes, solo si se aprueba la D-01.
- `layouts/admin.blade.php`: carga de las fuentes y, si se aprueba la D-10, deja de cargar Line Awesome.

**Validación:**

- 409 pruebas en verde.
- `npm run build` sin errores.
- Capturas idénticas a las de la 6.1, **excepto** WireUI (toasts, diálogos y botones), que ya sale en arena.
- Una página de prueba temporal (no se versiona) muestra todos los tokens en claro y oscuro.

**Riesgos:**

| # | Riesgo | Cómo se controla |
|---|---|---|
| T-01 | La rampa de WireUI: el preset espera tonos 50–950 | Generar la rampa y revisar cada componente de WireUI en uso: notificaciones, diálogo, botón, interruptor, campo y modal |
| T-02 | Que un nombre nuevo choque con uno existente | Regla R-12 y revisión de `npm run build` |

**Resultado (27/11/2026):** hecha. Las 1 339 reglas de CSS que cambiaron pertenecen todas a las rampas de WireUI (o a su barra de desplazamiento) o a las variables de `.dark`, y ninguna alcanza a `.documento`. El detalle está en `PROGRESO.md`.

### Fase 6.3: componentes compartidos

**Objetivo:** que las piezas que se repiten ya salgan en Editorial Sand.

**Archivos:**

- `components/studio/modal.blade.php`, `seccion.blade.php`, `campo.blade.php`: encabezado, apartados con letra, campos, pie y velo sin blur.
- `app/Livewire/Concerns/EstiloDeTabla.php`: encabezado, filas, buscador, «por página» y píldoras.
- Vistas de rappasoft publicadas (D-11): el menú de filtros, el selector de columnas, la paginación y la barra de herramientas. **Resultado de la 6.3:** no hizo falta publicar ninguna (ver T-12).
- Componentes de Jetstream: `button`, `secondary-button`, `danger-button`, `input`, `label`, `checkbox`, `input-error`, `validation-errors`, `form-section`, `action-section`, `section-title`, `section-border`, `dialog-modal`, `confirmation-modal`, `modal`, `dropdown`, `dropdown-link`, `action-message`, `banner`, `authentication-card`.
- `resources/css/app.css`: `.accion-fila*`, rayado de rappasoft, `.barra-discreta`.
- Toasts y diálogo de WireUI: lo que no alcance el preset, con CSS acotado.
- `components/selector-estilo.blade.php`: solo el marco, **no** las miniaturas.

**Validación:**

- Pruebas en verde.
- Capturas de **cada modal** (cliente, proyecto, sección, página, usuario, categoría, etiquetas, historial, notas, construir, duplicar, traer páginas, paquete, importar) y de **cada tabla** (clientes, proyectos, construcciones, usuarios), en claro y oscuro.

**Riesgos:**

| # | Riesgo |
|---|---|
| T-03 | Las vistas publicadas de rappasoft dejan de recibir arreglos del paquete. Se registra cuáles se publicaron |
| T-04 | **Paquete resuelto en la 6.5.2** (solo lo usa el expediente del cliente). **Duplicar resuelto en la 6.5.3** (`livewire/projects/duplicar` usa `x-studio.modal`; la importación desde Word ya lo usaba). **Traer páginas resuelto en la 6.5.4. Lanzador resuelto en la 6.5.5:** ya no queda ningún `x-wire-modal-card` en las vistas (T-04 cerrado). Los modales que todavía usan `x-wire-modal-card` **no** heredan `x-studio.modal`. Pasarlos a `x-studio.modal` es V, pero toca su marcado: se hace en la vista de su módulo, respetando la regla R-16 |
| T-09 | ✔ **Resuelto en la 6.3.1.** En oscuro, `oscuro-puente.css` pinta de slate **todo** `input`, `select` y `textarea` sin `bg-transparent`. **Corrección:** en la 6.2 se anotó que su regla pesa (0,1,1); en realidad pesa **(0,2,1)** (`.dark :is(input…)` más el `:where`, que no suma). La regla de casillas también pesa (0,2,1). **Solución, sin tocar el puente (regla R-27):** los controles migrados usan `:is(:root, .dark) :is(input, select, textarea).ui-control`, que pesa (0,2,1) y sale después en la hoja, así que gana en los dos modos. Verificado con capturas en claro y oscuro |
| T-10 | ✔ **Resuelto en la 6.3.3.** Los 12 `x-wire-button` se cambiaron por `<x-button variante="…">`. El terciario usa `on-surface-muted`: 6.47:1 en claro y 7.24:1 en oscuro (antes 3.1:1) |
| T-11 | ✔ **Resuelto en la 7.0 (16/12/2026).** Barrido final: en las vistas activas no queda ningún color de la paleta de Tailwind, blanco/negro fijo ni hexadecimal salvo las excepciones de DESIGN_SYSTEM §15.13 (papel del editor y valores de color de marca de Configuración); lo demás está en vistas de funciones de Jetstream apagadas. `oscuro-puente.css` retirado (sonda de 46 estados en oscuro: solo afectaba a `input.sr-only`). `components/banner` y el `x-button` sin variante pasaron a Editorial Sand. **Historial:** **Panel (6.5.1), Clientes (6.5.2), Proyectos (6.5.3) Estructura documental (6.5.4), Construcciones (6.5.5) y Cómo escribir (6.5.6) resueltos (los seis módulos operativos; dado por resuelto por Alberto el 02/12/2026). **Editor resuelto en la 6.6.7:** `page-editor` (solo conserva `bg-white` del papel, aprobado en la 6.6.4), `capturas` (6.6.5), `comentarios-pagina` (6.6.6) e `historial-pagina` (6.6.7, de 82 a **0** colores sueltos) quedan sin colores sueltos. **Usuarios resuelto en la 6.7.1** (de 100 colores sueltos a **0** en `admin/users/index`, `partials/*`, `livewire/users/form` y `Users\Table`). Quedan las vistas de la 6.7 (Roles y permisos, Configuración, Welcome, autenticación y perfil), que siguen con slate e índigo a propósito |
| T-12 | **Decisión de Alberto (17/12/2026): se conserva como solución técnica justificada; revisar cuando se actualice rappasoft.** No bloquea el cierre visual. **Revisado en la 7.0 (16/12/2026), se conserva.** El CSS acotado a `.ui-tabla` sigue siendo necesario (no se publican vistas de rappasoft). Se agregó el nombre accesible del selector de filas con `setPerPageFieldAttributes` («Filas por página»). **Historial:** **Encontrado en la 6.3.** Para no publicar vistas de rappasoft, lo que el paquete deja fijo (botón «Filtros», paginación, la «x» del buscador, tabla vacía, etiquetas y selectores de filtros) se pinta con CSS acotado a `.ui-tabla`, apoyado en atributos de su marcado de la **3.7.3**. Al actualizar el paquete hay que revisar esas capturas |
| T-14 | ✔ **Resuelto en la 7.0 (16/12/2026), solo en el portal.** Lámina de logotipos fija en los dos temas (`--ui-logo-lamina`, tonos de la rampa `secondary` que ya usaban Welcome y el acceso) en Clientes (lista y ficha), Proyectos (columna Cliente), Welcome y acceso; un logotipo claro con transparencia pasa solo a la lámina oscura (`resources/js/logos.js` mide la luminancia en el navegador; sin tocar el archivo, sin filtros ni campos nuevos). Configuración conserva su selector y empieza en la lámina que usará el portal. Logotipo inexistente: iniciales, sin imagen rota. 9 casos ficticios, claro y oscuro: `logos70.py` 32/32. Límite: un logotipo claro sin transparencia se queda en la lámina clara (trae su fondo). Documentos sin cambios (T-58). **Historial:** **Registrado en la 6.5.3 para la fase 7.0, sin implementar (decisión de Alberto).** Posible token `logo-surface` (blanco fijo en los dos modos) para el fondo de los logotipos de cliente en `.ui-identidad`: hoy usan `surface`, que en oscuro es oscuro y algunos logos con transparencia pierden contraste **6.7.3 (solo Configuración):** la vista previa del logotipo de cada empresa emisora tiene un control «Fondo claro / Fondo oscuro» (fondos fijos de la paleta, `secondary-50` y `secondary-900`) para revisar logotipos con transparencia y elementos blancos o negros; la imagen no se toca. El token global y `.ui-identidad` siguen pendientes para la 7.0. (La observación del logotipo vertical en los entregables, anotada aquí en la 6.7.3.1, pasó a **T-58** en la 6.7.3.1a: T-14 conserva su alcance.) **Inventario de la 6.7.7 (sin cambios, solución para la 7.0):** superficies donde un logotipo blanco o muy claro puede perderse: (1) la lámina fija clara de Welcome y del acceso (`secondary-50`, aprobada en R-75/R-76: un logotipo blanco sin contorno no se ve); (2) `.ui-identidad` de clientes en Clientes (listado y ficha), Proyectos (columna Cliente, `ui-identidad-sm`) y el Panel: fondo `surface` (claro en modo claro, oscuro en modo oscuro), así que un blanco se pierde en claro y uno negro en oscuro; (3) la vista previa de Configuración ya tiene el conmutador claro / oscuro (6.7.3). El menú lateral y la barra superior no muestran logotipos (solo la marca del producto). Ningún entregable cambia (T-58). No se aplicó ninguna inversión de color |
| T-15 | ✔ **Resuelto en la 7.0 (16/12/2026).** Punto `3xl` = 2200 px, pantalla por pantalla, sin ancho máximo global: Panel con Avance y Proyectos recientes lado a lado; Configuración con los datos de la empresa en 4 columnas; listados y editor a todo lo ancho; Perfil 280 + 820 px (aprobado); Welcome y acceso sin estirar. Revisado de 320 a 3840 px. **Historial:** **Fase 7.0.** Ajustes de 4K (3840 px): los módulos migrados son fluidos y a 4K las tarjetas y tablas se estiran a todo lo ancho. No se tocó en la 6.5.3 por decisión de Alberto |
| T-16 | ✔ **Corregido en la 6.5.4.9 (excepción funcional autorizada por Alberto el 01/12/2026).** El `onEnd` de `resources/js/app.js` enviaba todos los `data-id` de dentro de la lista, también los de categorías y páginas anidadas; un número repetido desordenaba las secciones (reproducido: se pedía `8,5,6,7` y se guardaba `5,8,6,7`). Ahora, **solo para la lista de secciones**, se envían sus hijos directos (`:scope > [data-id]`). Categorías y páginas siguen con el selector de antes. Servidor, base de datos y demás funciones sin cambios. Validación en `PROGRESO.md` |
| T-17 | **Investigado en la 6.5.4.9, sin corregir.** El JavaScript sí envía el evento y los ids correctos (`tipo: pagina`, `padre: ''`, solo las páginas sueltas). El servidor (`Structure::reordenar`) busca `Page::where('category_id', (int) '')`, es decir `category_id = 0`, no encuentra ninguna página y sale sin guardar ni avisar; al volver a dibujarse, la lista recupera su orden. El método de persistencia sí serviría (`Page::consultaDelGrupo` agrupa por sección y categoría nula), pero el servidor no sabe de qué sección son, porque `data-padre` va vacío. **Corrección posible:** en `livewire/content/structure.blade.php`, dar a la lista suelta un identificador de su sección (por ejemplo `data-ordenable="pagina-suelta" data-padre="{id de la sección}"`), y en `Content/Structure.php` añadir ese caso: `Page::whereNull('category_id')->where('section_id', $padre)`, comprobando que la sección es del proyecto. **Riesgos:** cambia el contrato de SortableJS (R-22, R-43) y la autorización (hoy `reordenar` no comprueba que el padre sea del proyecto). La corrección de T-16 no lo resuelve |
| T-18 | ✔ **Corregido en la 6.5.5.9 (excepción funcional autorizada por Alberto el 01/12/2026).** La lista de **categorías** enviaba también los `data-id` de sus páginas; con un número repetido se pedía `12,7,8,9,11` y se guardaba `7,12,8,9,11`. Corrección mínima en `resources/js/app.js`: la condición de `:scope > [data-id]` incluye ahora `categoria` además de `seccion`. La lista de páginas no cambió. Reproducción antes y después en `PROGRESO.md` |
| T-19 | **Encontrado en la 6.5.5, anterior al rediseño.** La tabla de construcciones nunca dice «Archivo depurado»: `setAdditionalSelects` de `Builds/Table.php` no pide `purged_at`, así que `fueDepurada()` da siempre falso y toda construcción sin archivo sale como «Archivo borrado». Corrección posible: añadir `'builds.purged_at as purged_at'` (cambia la consulta; necesita autorización) |
| T-20 | **Observado en la 6.5.5, anterior al rediseño.** Una construcción que el vigilante dio por perdida («Falló») sigue con su trabajo en la cola; si después se enciende el worker, la construye y queda «Lista». No se tocó el job |
| T-21 | **Prioridad alta (decisión de Alberto, 01/12/2026): posible colisión y borrado de archivos.** **Observado en la 6.5.5 con un script de construcciones en ráfaga, anterior al rediseño.** Dos construcciones del mismo proyecto y formato en el mismo segundo comparten nombre de archivo; al podar las antiguas (se conservan 3 por formato), se borró el archivo compartido y faltaron 3 de 19 copias. Repetidas con un segundo de separación salieron bien. Causa probable, no investigada a fondo; desde la interfaz es improbable |
| T-22 | **Registrado en la 6.5.4 para revisión funcional.** En «Traer páginas», el contador de páginas elegidas solo se actualiza con la siguiente petición (`wire:model` diferido) |
| T-23 | **Registrado en la 6.5.4 para la revisión de accesibilidad.** No hay reordenamiento con teclado en la estructura: las asas no se enfocan |
| T-24 | ✔ **Resuelto en la 7.0 (16/12/2026).** Al aparecer el resultado (en marcha, lista o fallida) se desplaza a la vista dentro del modal (`scrollIntoView` tras el redibujo de Livewire, sin animación con `prefers-reduced-motion`); mientras no cambia de estado no vuelve a mover nada. `lanzador70.py` 3/3 a 900 px de alto. **Historial:** **Fase 7.0.** En el lanzador, al construir, el resultado («En cola…», el aviso de `queue:work`, «Descargar») queda al final del cuerpo desplazable del modal; con 900 px de alto hay que desplazarse para verlo (antes el modal crecía con la página). Se valoró desplazarlo solo, pero sería una función nueva |
| T-25 | **Encontrado en la 6.5.6, anterior al rediseño, sin corregir.** Para la fase 8.0 (decisión de Alberto, 02/12/2026). En la página completa de Cómo escribir, al elegir en el índice el **último** apartado, al terminar el desplazamiento el índice marca el anterior: el último título no llega al umbral de 170 px |
| T-26 | ✔ **Resuelto en la 7.0 (16/12/2026).** El panel (velo y `aria-modal`) atrapa el foco con `x-trap` y lo devuelve al botón que lo abrió (50 saltos de Tab y Mayús+Tab sin salir). **Historial:** **Encontrado en la 6.5.6, anterior al rediseño.** Agrupado con T-13 para la revisión de accesibilidad de la fase 7.0 (decisión de Alberto, 02/12/2026). El panel de Cómo escribir declara `aria-modal="true"` pero no atrapa el foco. **Confirmado en la 6.6.8.2 (`int6682.py capas`):** con el panel abierto desde el editor, el Tab sale del panel a los 5 saltos. **Propuesta:** atrapar el foco (`x-trap` de Alpine, ya incluido, sin dependencias nuevas) o, si el panel debe convivir con el editor como Capturas, quitar `aria-modal` y tratarlo como cajón no modal. Necesita autorización |
| T-27 | ✔ **Decidido (Alberto, 02/12/2026):** los bloques de código de la guía conservan el ajuste de línea. No se modifica `.documento` |
| T-28 | ✔ **Resuelto (Alberto, 03/12/2026). Corregido en la 6.6.3 (excepción funcional autorizada por Alberto el 02/12/2026).** El desplegable «Insertar una nota» estaba dentro del bucle del índice (una instancia por grupo: 8 en la página de prueba, 12 en el documento de 37 páginas), no se veía con los grupos cerrados ni en el celular, y su menú (288 px) se recortaba dentro del índice (256 px) y por la ventana. Ahora hay **una sola instancia** en la barra de herramientas, después de «Enlace a otra página», con las mismas 8 opciones, la misma función `insertar()` (sin cambios) y el mismo evento `input`. El menú ya no se recorta en ninguna de las seis resoluciones. El comentario que decía «cinco tipos» dice ahora ocho. Reproducción antes y después en `PROGRESO.md` |
| T-29 | ✔ **Resuelto en la 6.6.8.2 (autorizado por Alberto, 05/12/2026), en los escenarios verificados en Chrome.** Antes (diagnóstico de la 6.6.8.1) solo protegían el árbol y «Ir a la estructura completa». **Ahora:** un único guardián en `editorMarkdown` (R-59) intercepta en captura todos los clics de salida y los envíos de formularios nativos, y abre el diálogo propio «Cambios sin guardar» (R-57); `beforeunload` nativo solo mientras hay cambios. Detección inmediata: un valor local del textarea cuenta antes de la espera de 400 ms de Livewire. **Verificado (`t29_6682.py`, 74 comprobaciones, y `ui6681.py t29` 8 / 8):** árbol, «Ir a la estructura completa», menú lateral abierto y plegado con sus menús flotantes y Panel plegado, migas, resultados del buscador (Ctrl+K), notificaciones (`data-salida`), menú de usuario, Perfil, cerrar sesión del menú lateral y del menú de usuario (cancelar conserva la sesión; confirmar la cierra con su método de siempre), recarga, otra dirección, dirección externa, Atrás, Adelante y cerrar la pestaña (advertencia nativa). Cancelar, Esc o la X conservan texto, cambios, cursor, selección, desplazamiento y vista previa; confirmar ejecuta la acción una vez y sin segunda advertencia nativa; guardar retira `beforeunload`; un guardado fallido (500) la conserva; una salida confirmada que no ocurre vuelve a proteger. No preguntan: tema, plegar el menú, Capturas, Notas, Historial, Cómo escribir, Datos de la página, ancho de la vista previa y abrir en otra pestaña. Casos especiales: escribir y salir de inmediato, inserciones de Markdown, capturas y variables, guardar con botón y Ctrl+S, guardado en curso, escribir durante el guardado, restaurar, doble clic. **Límites reales:** Chrome solo muestra la advertencia de `beforeunload` si hubo interacción del usuario con la página; su texto es genérico y no se puede cambiar; en celulares (Safari de iOS, Chrome de Android) cerrar la pestaña, pasar a segundo plano o que el sistema descarte la página suelen no avisar; una página restaurada desde la caché de ida y vuelta (bfcache) vuelve con su estado. No se probó en Firefox ni en Safari. Ver T-46 |
| T-30 | **Observado en la 6.6.3, anterior al rediseño, sin corregir. Diagnóstico de la 6.6.8.2 (`t30_6682.py`, en el navegador):** después de cada herramienta (Título, Negritas, Cursiva, Pasos, Viñetas, Tabla, Enlace, las 8 notas, variables y capturas), Ctrl + Z **no hace nada** y Ctrl + Y tampoco; dos inserciones seguidas tampoco se deshacen. Lo escrito con el teclado sí. **Causa:** `insertar`, `envolver`, `envolverLinea` y `listaNumerada` escriben con `setRangeText`, que cambia el valor sin pasar por la pila de deshacer del navegador (y luego disparan `input` a mano). **Propuesta (sin implementar):** escribir con `document.execCommand('insertText', false, texto)` tras fijar la selección, con `setRangeText` como respaldo si devuelve `false`. Probado en memoria sobre el editor real: Ctrl + Z y Ctrl + Y funcionan en todas las herramientas, también tras el viaje de ida y vuelta de Livewire, y el evento `input` llega solo (sin disparo manual). **Riesgos:** `execCommand` está marcado como obsoleto (sigue soportado en Chrome, Edge, Firefox y Safari); cambia el mecanismo de inserción, así que hay que repetir `herr663`, `cap665`, `nota666` y T-29; en Firefox el textarea necesita el foco. **Archivos:** `page-editor.blade.php` (las 4 funciones de inserción) y una prueba nueva. **Prioridad media-alta para la fase 8.0 (decisión de Alberto, 03/12/2026); necesita autorización** |
| T-31 | **Decisión de Alberto (17/12/2026): se conserva como decisión visual aprobada.** No bloquea el cierre visual. **Revisado en la 7.0 (16/12/2026), se conserva como está** (excepción justificada, DESIGN_SYSTEM §15.13): sin regresión medida y con más ancho útil en Windows. **Historial:** **Observado en la 6.6.4 (efecto del rediseño, sin regresión medida).** La barra de desplazamiento discreta (`.barra-discreta`, 8 px) que llevan desde la 6.6.2 y la 6.6.3 la lista del índice y el textarea es más angosta que la clásica de Windows (~17 px): en Windows esas dos zonas ganan unos 9 px de ancho útil frente a antes. En el navegador de pruebas (barras superpuestas) las medidas no cambian. **No se aplicó al contenedor de la vista previa** para no alterar el ancho de la hoja. Para la revisión general de la 7.0 |
| T-32 | **Decisión de Alberto (17/12/2026): mejora opcional futura, no defecto visual pendiente.** No bloquea el cierre visual. **Evaluado en la 7.0 (16/12/2026), sin implementar** (solo evaluación autorizada). El portal no tiene controles de zoom propios; la vista previa ya se adapta a computadora/celular (R-48) y el zoom del navegador se cubre con la matriz de anchos. Una escala propia exigiría un segundo mecanismo de zoom (prohibido en la 7.0) y tocaría la presentación de la hoja: queda como propuesta. **Historial:** **Fase 7.0, prioridad baja (decisión de Alberto, 03/12/2026). Solo evaluación, sin autorización para implementarla.** Escala o zoom de la vista previa del editor (registrada en el análisis 6.6.4.1) |
| T-33 | **Evaluación documental independiente (decisión de Alberto, 03/12/2026), sin autorización para modificar nada.** Diferencias visuales entre el PDF (hoja de impresión `deliverable/impresion.blade.php`, solo la paleta del estilo) y el HTML (hojas completas del estilo), observadas en el análisis 6.6.4.1 |
| T-34 | **✔ Resuelto en la instalación actual (04/12/2026).** Corregido en la 6.6.6.1: temporal de Livewire en el disco privado, `App\Rules\ContenidoReal` en los 5 mecanismos de carga y `storage/app/public/.htaccess` (lista de permitidos, nada se ejecuta, `nosniff`). Verificado con Apache 2.4 + mod_php en el entorno aislado y por Alberto en su XAMPP (`.php` → 403, imagen → 200 con `nosniff`, temporal nuevo en la carpeta privada). Los 2 temporales antiguos se movieron a `storage/app/private/retirado-livewire-tmp-20261204` (Alberto la borrará). Los 701 archivos legítimos de `storage/app/public` (426 jpg, 269 png, 6 pdf) cumplen la lista de permitidos. Condiciones para mantenerlo en futuros despliegues: R-53 |
| T-35 | **Decisión de Alberto (17/12/2026): pasa a la 8.0 como mejora de baja prioridad** (tratamiento de miniaturas y transparencia). No bloquea el cierre visual. **Revisado en la 7.0 (16/12/2026), se conserva** (excepción justificada): la miniatura es JPG por almacenamiento; cambiarla toca el guardado de medios, fuera de lo visual. Original y documento intactos. **Historial:** **Observado en la 6.6.5, anterior al rediseño (solo visual).** Las miniaturas del cajón se guardan como JPG (`_mini.jpg`): una imagen con transparencia se ve sobre fondo blanco en la rejilla. El original y el documento no cambian. Para la revisión general de la 7.0 |
| T-36 | **✔ Resuelto en la 6.6.7 (autorizado por Alberto, 04/12/2026).** `resources/ayuda/escribir-contenido.md` (líneas 7 a 10) dice ahora que la vista previa del contenido permite revisar de manera orientativa la organización del texto, las imágenes, las tablas y otros elementos; que la apariencia definitiva depende del estilo documental del proyecto, y que el diseño completo se consulta con **Ver documento** o construyendo el entregable. Verificado en la página completa y en el panel lateral (la caché de la guía se renueva sola por la fecha del archivo). Solo cambió el texto; el aspecto de la guía no (R-45) |
| T-37 | **✔ Resuelto en la 6.6.7 (excepción funcional autorizada por Alberto, 04/12/2026).** «Restaurar esta versión» abre un diálogo de WireUI (`HistorialPagina::confirmarRestaurar`) que explica que el contenido actual se reemplazará y que lo guardado queda en el historial como una versión más (si ya hay 30, se descarta la más antigua). Si el editor tiene cambios sin guardar, el diálogo lo advierte en rojo («Descartar cambios y restaurar»): esos cambios no están en el historial y se pierden. Cancelar no toca nada (texto, cambios, cursor, selección y vista previa intactos); aceptar usa el `restaurar()` de siempre. Las diferencias siguen calculándose contra lo **guardado** (sin cambios). No es T-29 (R-56) |
| T-38 | **Observado en la 6.6.6.1, anterior al rediseño, sin corregir.** Un archivo con un nombre muy largo (unos 180 caracteres o más) no se puede subir: Livewire arma el nombre del temporal con el nombre original en base64 y supera el límite de 255 del sistema de archivos; la subida termina en un error del servidor en lugar de un aviso. Para la 8.0 |
| T-39 | **Decisión pendiente (6.6.6.1).** Importar desde Word declara 60 MB, pero el filtro temporal de Livewire siempre fue de 12 MB (valor por defecto), así que un .docx de más de 12 MB nunca se pudo importar. Se conservó el límite efectivo (12 MB) y ahora el aviso lo dice; subirlo a 60 MB necesita autorización |
| T-40 | **Mantenimiento recomendado (6.6.6.1), sin autorización para actualizar.** Laravel 12.64.0 tiene publicados avisos corregidos en 12.68/12.69 (TokenGuard, JsonApiResource y la página de depuración) y Livewire 3.8.2 uno sobre middleware persistente con rutas de dominio. Revisados: ninguno aplica a la configuración actual (no hay guardia `token`, ni `JsonApiResource`, ni rutas con `domain()`, y la depuración solo en desarrollo). Conviene actualizar en una fase de mantenimiento |
| T-41 | **✔ Corregido el 04/12/2026 (6.6.6.1, complemento); anterior a la fase de seguridad.** Al importar desde Word un documento sin estilo «Título», el proyecto (y, si el documento usa un solo nivel de títulos, su sección y la referencia interna de cada página) tomaba el nombre del temporal de Livewire («aB3…-meta…-»). Ahora se usa el nombre original del documento, sin extensión y normalizado, solo como texto; los identificadores salen de él con `Str::slug`. Además, importar desde el portal siempre crea un proyecto nuevo con identificador libre (`Project::slugUnico`): antes, un documento con el mismo título para el mismo cliente actualizaba el proyecto existente sin avisar. El proyecto que Alberto importó durante la validación queda como está; procedimiento de reparación en `PROGRESO.md` |
| T-42 | **Propuesta para una fase funcional posterior (no implementar todavía).** Asistente de importación en tres pasos (archivo, datos del proyecto, revisión y ajuste de la estructura). Evaluación de viabilidad en `PROGRESO.md` (6.6.6.1, complemento) |
| T-43 | ✔ **Resuelto en el portal en la 6.7.7 (15/12/2026).** La primera miga dice «Doc’s Studio» y todos los `<title>` siguen «Sección \| Doc’s Studio» (`App\Support\Identidad`); `APP_NAME` no cambió y ya no se muestra como marca en el portal. **Se conserva a propósito:** el asunto y la firma de los correos (plantillas fuera de alcance: siguen con `APP_NAME` o la empresa emisora) y el marcador «Nombre del remitente» de Configuración, que muestra el valor real que usará el correo si se deja vacío. **Antes, en la 6.7.4 y 6.7.5:** resuelto en Welcome y en las pantallas de acceso (09/12/2026). **6.7.6:** Perfil ya muestra «Perfil» (H1, miga y `<title>` «Perfil | …»); el sufijo del `<title>` sigue siendo `config('app.name')` como en el resto del portal (6.7.7). **6.7.5:** login, recuperar, restablecer, dos pasos, confirmar contraseña y contraseña provisional muestran «Doc’s Studio» (panel, cabecera de celular, pie y `<title>` «… · Doc’s Studio»), con la empresa emisora debajo; `config('app.name')` ya no aparece en `layouts/guest` ni en la tarjeta; `APP_NAME` y los correos no cambiaron. Quedan: la primera miga, el sufijo `| Creador de Contenidos` del `<title>` del portal, Perfil (6.7.6) y los correos (asunto y texto con `APP_NAME`). En Welcome, «Doc’s Studio» es la marca de la cabecera, del `<title>` y del pie, y la empresa emisora aparece debajo («Portal de documentación de …»); el nombre «Creador Studio» y `config('app.name')` ya no se usan ahí. `APP_NAME` no cambió. Quedan: la primera miga, el sufijo del `<title>` del portal, la tarjeta de acceso (6.7.5) y Perfil (6.7.6). **Registro original (6.6.7):** «Doc’s Studio» solo se aplicó a la cabecera del menú lateral. Siguen con el nombre de la aplicación (`config('app.name')`, «Creador de Contenidos») o con el logotipo de la empresa: la primera miga de la barra superior (`breadcrumbs.blade.php`), el sufijo del `<title>` de las pantallas del portal (`… | Creador de Contenidos`), Welcome (`bienvenida.blade.php`: cabecera, maqueta y pie), la tarjeta de acceso (`components/authentication-card.blade.php`: login, recuperar y restablecer la contraseña, dos pasos) y Perfil. No se tocan el nombre de la aplicación, los correos, los documentos ni los logotipos de clientes, proveedores y emisores. **6.7.1:** dentro de Usuarios el único rastro es el sufijo del `<title>` (`config('app.name')`) y la primera miga global; no se cambiaron, porque cambiarlos solo en Usuarios dejaría el portal con dos nombres. Se coordinan en el paso 7 de la 6.7 |
| T-44 | ✔ **Resuelto en la 7.0 (16/12/2026).** El historial muestra la hora con segundos (`d/m/Y H:i:s`), también en la confirmación de restaurar y en el aviso posterior. Solo presentación. **Historial:** **Observado en la 6.6.7, anterior al rediseño (para la 7.0).** Las versiones del historial muestran la fecha con minutos (`d/m/Y H:i`): dos versiones guardadas en el mismo minuto se ven iguales en la lista (solo cambia el autor, si es otro). El orden y la comparación son correctos; solo es difícil distinguirlas. Mostrar segundos o «hace N minutos» sería un cambio de presentación |
| T-45 | ✔ **Resuelto en la 7.0 (16/12/2026).** 58 `title` → `data-tip` en las vistas activas; los botones de solo icono conservan su nombre accesible (texto oculto o `aria-label`; 2 agregados); «Mostrar u ocultar» con `data-tip-siempre`. `CierreVisualTest` impide que vuelvan. **Historial:** **Tooltips nativos pendientes (inventario de la 6.6.8.1, para la 6.7 y la 7.0).** 62 atributos `title` usados como ayuda en vistas que no son el shell ni el editor: Panel 5 (`admin/dashboard`), Clientes 4 (`clients/partials/acciones`, `livewire/clients/form`), Proyectos 17 (`projects/partials/acciones`, `autor`, `cliente`, `colaboradores`, `nombre`, `projects/show`, `livewire/projects/form`, `resumen`, `components/selector-estilo`), Estructura documental 18 (`livewire/content/structure` 10, `content/partials/pagina` 6, `livewire/content/etiquetas` 2), Construcciones 12 (`builds/partials/archivo` 6, `acciones` 3, `diagnostico` 2, `cuando` 1), Administración 4 (`users/partials/acciones`, `livewire/users/form`, `livewire/roles/permissions`) y la página completa de Cómo escribir 2. Autenticación y Perfil: ninguno. No cuentan los `title` de `x-admin-layout` (título de la pestaña), las tablas de rappasoft ni el contenido documental. **Antes de migrar cada uno se revisa su propósito** (acción con icono, texto truncado o descripción larga); se pasan a `data-tip` (R-58) en la fase de su módulo. **6.7.1: Usuarios resuelto** (3 de los 4 de Administración: «Editar» y «Eliminar» de las acciones con `data-tip` y su nombre `sr-only`; «Mostrar / Ocultar contraseña» con `x-bind:data-tip`, `aria-pressed` y texto `sr-only` que cambia). **6.7.2: Administración resuelta** («Marcar o desmarcar toda la fila» con `data-tip` solo cuando la fila es editable y su texto `sr-only`; en solo lectura las filas quedan deshabilitadas y sin tooltip; más el icono de la cuenta Super Admin). Quedan los de Panel, Clientes, Proyectos, Estructura documental, Construcciones y Cómo escribir para la 7.0 |
| T-13 | ✔ **Resuelto en la 7.0 (16/12/2026).** `<x-studio.modal>`: al abrir (también por evento) el foco va al primer control del cuerpo o al título; al cerrar vuelve al elemento que lo abrió (`capas70.py`: Nuevo cliente con Enter, Historial desde el editor; Tab dentro; Esc devuelve el foco). **Historial:** **Anterior al rediseño.** Al abrir un modal de WireUI por evento, el foco se queda en la página; la trampa de foco empieza cuando el foco ya está dentro. No se cambió (sería una función nueva). **Confirmado en la 6.6.8.2 (`int6682.py capas`):** al abrir Historial, el foco queda en el botón «Historial», fuera del modal. El diálogo de salida de T-29 sí lleva el foco a «Seguir editando» y lo devuelve al cerrar. **Propuesta:** en `components/studio/modal`, al abrirse, llevar el foco al primer control (o al título con `tabindex="-1"`) y devolverlo al cerrar. Necesita autorización (fase 7.0) |
| T-46 | ✔ **Resuelto en la 6.6.8.3 (autorizado por Alberto, 05/12/2026).** Antes: guardar (botón o Ctrl + S) dentro de los 400 ms de espera de `wire:model.live.debounce` guardaba el texto sin las últimas teclas; tres Ctrl + S seguidos no guardaban nada nuevo y el doble clic no hacía nada útil (`t46_6683.py` con el código anterior: 11 / 28). **Causa:** `wire:click="guardar"` y `$wire.guardar()` llamaban al servidor con el último `body_md` que Livewire había recibido, no con el del área. **Ahora (R-61):** el botón y los atajos pasan por `guardar()` del navegador, que toma `$refs.texto.value` al pulsar y lo pone en `body_md` (`$wire.$set(…, false)`) en la **misma petición** que llama a `guardar`. El servidor (`PageEditor::guardar`) no cambió: historial, permisos, aviso y el resto siguen igual. Como el servidor devuelve el mismo texto que recibió, Livewire no reescribe el textarea: lo tecleado durante el viaje se conserva y queda «Sin guardar». «Guardado» solo cambia con la respuesta del servidor; si falla (500), sigue «Sin guardar». Livewire envía las peticiones del componente en fila, así que una respuesta tardía no pisa un texto más nuevo. Un segundo clic con el mismo texto mientras el primero viaja no se envía (se libera con el gancho `commit` de Livewire al terminar, bien o mal). La espera de 400 ms de la vista previa no cambió. **Verificado (`t46_6683.py` 28 / 28):** guardar al instante con botón y Ctrl + S, tras Markdown, variables y capturas, escribir durante el guardado, consecutivos, doble clic, error 500 y reintento, respuesta tardía, restaurar y guardar, recarga, base de datos, sin versiones duplicadas |
| T-47 | ✔ **Resuelto en la 7.0 (16/12/2026).** `resources/js/capas.js`: un Esc cierra solo la capa de arriba (diálogo de WireUI → modal de WireUI → cajones y menús; los modales `persistent` se respetan). Historial sobre Capturas y diálogo de borrar nota sobre Notas: una capa por Esc. Sin cambios de `z-index`. **Historial:** **Encontrado en la 6.6.8.2, anterior al rediseño.** Un Esc puede cerrar dos capas: con el historial abierto encima de Capturas, cierra los dos (Capturas escucha `keydown.escape.window`); en el diálogo de eliminar una nota, cierra también el modal de notas. El diálogo de salida de T-29 ya no tiene este problema (captura su Esc). **Propuesta:** que los cajones y modales ignoren el Esc si hay encima un modal o diálogo abierto (comprobar el elemento superior antes de cerrar). No se cambió el `z-index` del portal. Necesita autorización (fase 7.0) |
| T-48 | **Notificaciones de construcciones (propuesta de la 6.6.8.3; concepto visual y funcional aprobado por Alberto el 05/12/2026; implementación en la fase 8.2).** Hoy la campana solo recibe un aviso cuando una construcción de documento termina bien, y nunca lo recibe quien la pidió; el paquete del cliente y las fallidas no avisan, y lo que está en cola o construyendo no se ve fuera del lanzador. **Propuesta:** dos grupos en la campana, «Procesos activos» (en cola, construyendo, espera prolongada, ejecución prolongada, posiblemente interrumpido) calculado en vivo desde la tabla `builds` (sin guardar avisos ni cambiar estados) y «Actividad reciente» (lista, lista con avisos, fallida) como un aviso por construcción y persona, actualizable. Diagnóstico completo, estados, permisos, frecuencia de consulta, relación con T-19, T-20, T-21 y T-24 y alternativas para el worker en `PROGRESO.md` (sesión de la 6.6.8.3). **No implementado** |
| T-49 | **Encontrado en la 6.6.8.3, anterior al rediseño.** Dos botones más copian con `navigator.clipboard?.writeText()` sin comprobar el resultado: «Copiar enlace» de la página completa de Cómo escribir (`admin/ayuda/escribir.blade.php`) y «Copiar el enlace» de las construcciones (`builds/partials/acciones`). En HTTP con un nombre distinto de `localhost` no copian y no avisan. **Propuesta:** usar `window.copiarTexto()` (R-62), como Sintaxis rápida. Necesita autorización (fase 7.0) |
| T-50 | ✔ **Resuelto en la 6.7.1 (presentación).** Un rol creado en Roles y permisos (p. ej. `revisor-de-contenido`) salía como «Creador» en la tabla y como otra tarjeta «Creador de contenido» en el formulario (dos tarjetas iguales). Ahora sale con su nombre («Revisor de contenido») y la descripción «Rol personalizado: lo que puede hacer se define en Roles y permisos.». Solo cambian textos (`partials/rol`, `Users\Form::render()`); el valor que se guarda y las reglas siguen iguales |
| T-51 | ✔ **Resuelto en la 6.7.1.1 (autorizado por Alberto, 06/12/2026).** Antes: el único administrador podía quitarse el rol y el portal quedaba sin administradores (reproducido en la 6.7.1). **Ahora:** (1) la cuenta Super Admin, creada desde consola, también es administradora y nadie la edita ni la elimina desde el portal, así que con ella siempre hay acceso; (2) sin ella, `Users\Form::guardar()` y `Users\Table::eliminar()` rechazan quitar el rol o eliminar a la última cuenta de administrador, dentro de una transacción con `CuentaProtegida::serializar()`. **Verificado:** `IntegridadAdministrativaTest` y, con dos procesos simultáneos, en MariaDB 10.11 (REPEATABLE READ): sin serializar la carrera dejaba 0 administradores; con la corrección, una operación se aplica y la otra se rechaza. En SQLite la segunda espera el bloqueo y se rechaza limpiamente |
| T-52 | ✔ **Resuelto en la 6.7.6 (15/12/2026).** Componente `<x-avatar>` (`resources/views/components/avatar.blade.php`, clase `.ui-avatar`, iniciales de `App\Support\Iniciales`): pinta la foto si existe el archivo en el disco de Jetstream y, si no, las iniciales en `primary-soft` / `on-primary-soft` (contraste ≥ 4,5 : 1 en los dos temas), o un icono si el nombre está vacío; nunca el correo. Se usa en Perfil, el pie del menú lateral (abierto y plegado), el botón de cuenta de la barra superior y la tabla de Usuarios (antes `ui-identidad-persona` neutra: se homologó al color de las referencias de Stitch). `User::defaultProfilePhotoUrl()` devuelve una imagen SVG local (`data:`) en lugar de `ui-avatars.com`, así que `profile_photo_url`, que va en `$appends`, tampoco apunta fuera en ninguna serialización. Verificado sin Internet: 0 peticiones externas en Perfil, menú y Usuarios; nombres cortos, largos, con acentos, de una palabra, con partículas, vacío y con foto registrada cuyo archivo falta. **Registro original (6.7.1):** sin foto, `profile_photo_url` apuntaba a `ui-avatars.com` (servicio externo) en el pie del menú lateral, la barra superior, `navigation-menu` y Perfil |
| T-53 | ✔ **Resuelto en la 6.7.2 (autorizado por Alberto, 07/12/2026; solo textos).** Antes: el formulario de Usuarios y Roles y permisos decían que un creador solo ve o edita los proyectos asignados, y la tarjeta Administrador mencionaba «temas». **Ahora:** Administrador «Acceso total: clientes, proyectos, usuarios y configuración»; Creador «Edita y construye el contenido de todos los proyectos, según sus permisos»; sección C de Usuarios «Marca los proyectos de los que está a cargo: recibirá sus avisos. No limita lo que ve; eso lo deciden los permisos de su rol»; aviso del administrador «…y recibe los avisos de todos»; tarjeta Creador de Roles «Trabaja en todos los proyectos con lo que marques aquí» y nota final de Roles corregida. También el README (tabla «Qué se puede hacer hoy» y «Roles y permisos»). Verificado contra `User::veTodoElContenido()` y `Avisador::interesados()`. Sin cambios de políticas, asignaciones, permisos ni consultas. La línea bajo «Qué puede hacer» se conservó |
| T-54 | ✔ **Resuelta en la 6.7.3.1 (08/12/2026)**, demostrado con el intercambio SMTP capturado: con «STARTTLS» el portal exige TLS (`require_tls` nativo de Symfony vía `App\Services\Correo\SeguridadDelTransporte`); sin STARTTLS, con TLS fallido o certificado inválido corta antes de AUTH y no reintenta en claro. También el `.env` con usuario. Ver INSTALACION 5.10. *Texto original:* **Encontrado en la 6.7.3 (seguridad, sin corregir).** Con cifrado «STARTTLS» (`correo_cifrado = tls`, esquema `smtp`), Symfony Mailer cifra **solo si el servidor ofrece STARTTLS**: si no lo ofrece o alguien lo retira en el camino, el usuario y la contraseña SMTP viajan en claro. Comprobado con el servidor de captura local (sin STARTTLS: autenticó sin cifrar). Con proveedores reconocidos no ocurre. **Propuesta:** exigir STARTTLS cuando se elige «STARTTLS» con `EsmtpTransport::setRequireTls(true)` de Symfony (Laravel 12 no lo expone en `config/mail.php`: habría que ajustarlo al crear el transporte), o advertirlo; cambio de comportamiento, necesita autorización. Documentado en INSTALACION 5.10 |
| T-55 | ✔ **Resuelta en la 6.7.3.1 (08/12/2026).** Además del usuario, el mensaje podía traer la credencial AUTH PLAIN en base64 (usuario y contraseña) si el servidor la repetía, y llegaba al registro con `report()` y al aviso de invitación. Ahora solo sale el diagnóstico estructurado de `DiagnosticoDeCorreo` (lista cerrada + código SMTP), también en el registro de excepciones no atrapadas. Ver INSTALACION 5.11. *Texto original:* **Encontrado en la 6.7.3 (información, sin corregir).** El detalle técnico de una prueba de envío fallida es el mensaje del transporte: puede mostrar el servidor y el **usuario** SMTP a quien administra (nunca la contraseña; comprobado). Solo lo ve el administrador. Se conserva porque es lo que permite diagnosticar; queda plegado en «Detalle técnico». Si se quisiera ocultar el usuario, habría que filtrarlo (con autorización) |
| T-57 | ✔ **Resuelta en la 6.7.3.1a (08/12/2026, autorizada por Alberto).** Demostrado con el intercambio capturado: con cifrado obligatorio, si el servidor rechaza EHLO no sale AUTH, MAIL FROM, RCPT TO, DATA ni contenido (prueba de envío, invitación y restablecimiento), ni en el `.env`, `MAIL_URL`, failover, roundrobin o tras reconectar. Mecanismo: `TransporteSmtpCifrado` (subclase de `EsmtpTransport`, sobrescribe `executeCommand()`; cifrado = estado real del socket) creado por `FabricaDeTransporteSmtp` vía `Mail::extend('smtp')`; en failover/roundrobin todos los SMTP exigen TLS si uno lo exige. Ver INSTALACION 5.10. *Texto original:* **Encontrado en la 6.7.3.1 (seguridad, sin corregir; decisión de Alberto).** Symfony Mailer 7.4: si el servidor rechaza `EHLO`, el cliente cae a `HELO` y en ese camino no aplica `require_tls`: no envía AUTH (credenciales a salvo) pero sí `MAIL`/`RCPT`/`DATA` sin cifrar (comprobado con el servidor controlado, puerto 2611). Solo lo provoca un servidor anómalo o alguien que altere la conexión; el contenido de una invitación lleva un enlace de restablecimiento. **Propuesta:** subclase mínima de `EsmtpTransport` registrada con `Mail::extend('smtp')` que rechace `MAIL FROM` si se exige TLS y la conexión no es TLS (sin cliente propio ni vendor). Fuera de lo autorizado en 6.7.3.1 |
| T-58 | **Hallazgo documental de la 6.7.3.1, sin corregir (separado de T-14 en la 6.7.3.1a).** En los siete estilos, el logotipo de la empresa emisora se muestra en la cabecera con **altura fija** (26–36 px en HTML según el estilo; en el PDF, en la portada) y ancho automático (`object-fit: contain`): uno horizontal se lee bien, pero uno **vertical** (p. ej. 63×96 px tras el procesado) queda en 17–24 × 26–36 px y su texto no se lee en pantalla; en el PDF se lee, pero chico. Sin deformación ni recorte; no es regresión. **Causa:** la regla de cabecera de cada estilo fija solo la altura del logotipo. **Solución posible (sin implementar):** en la cabecera de los estilos, para logotipos con proporción menor que 1, una altura mayor (p. ej. hasta 56 px) o un ancho mínimo, o permitir un logotipo horizontal alternativo por empresa. **Requiere autorización expresa:** no se modifican los estilos documentales, tampoco en la 7.0, sin ella. Mientras tanto: usar una versión horizontal del logotipo (INSTALACION 5.12) |
| T-60 | **6.7.5.1: T-60a y T-60b resueltos; T-60c pendiente (fase 8.1).** **T-60a (mensajes):** `POST /forgot-password` responde siempre «Si existe una cuenta asociada a este correo, recibirás un enlace para restablecer tu contraseña.» (cuenta inexistente, existente, espera del *broker*, rechazo o fallo SMTP), con respuestas equivalentes en estado, `Location`, cabeceras, *flash*, HTML y JSON; las validaciones de formato siguen normales e iguales para cualquier correo (`SolicitudDeRecuperacionController`, `RespuestaNeutraDeRecuperacion`, sin tocar traducciones). **T-60b (límites):** 5/min por IP y 3 cada 15 min por correo normalizado (clave HMAC con `APP_KEY`) al pedir el enlace; 10/min por IP al restablecer; 429 con `Retry-After`; independientes de que exista la cuenta; login y 2FA sin cambios. **T-60c (tiempos):** con servidor HTTP, MariaDB, caché y sesiones en base, SMTP con 20 ms y bcrypt 12 (n = 40): inexistente 225 ms, envío aceptado 673 ms, rechazo 501 849 ms, inaccesible 519 ms, espera 227 ms (sin latencia SMTP: 226 / 322 / 524 / 515 / 224). El hash del token y la conversación SMTP síncrona delatan la cuenta; el `Timebox` de 200 ms no lo cubre. Propuesta: envío fuera de la respuesta (cola o `defer()` con PHP-FPM) en la 8.1; un hash ficticio solo igualaría bcrypt. **T-60 no se declara resuelto completo.** **Registro original (6.7.5):** la recuperación revelaba si un correo tenía cuenta y no había límite por IP. INSTALACION 5.15 |
| T-61 | **Resuelto en la 6.7.5.1 (reportado por Alberto el 09/12/2026).** Un destinatario rechazado por el servidor SMTP (`501 5.1.4 Recipient address reserved by RFC 2606`) producía error 500 en `/forgot-password`. Ahora `RecuperacionDeContrasena::enviar()` atrapa solo fallos de correo (`DiagnosticoDeCorreo::esDeCorreo`), registra una entrada saneada con flujo `restablecer` y responde neutro; los demás errores no se ocultan. Token: borrado si el fallo es definitivo, conservado si el resultado es incierto (corte tras entregar el mensaje). Solo la recuperación pública; invitación, correo de prueba y avisos quedan para otra fase. Hallazgo asociado corregido: solicitudes simultáneas del mismo correo chocaban con la clave primaria de `password_reset_tokens` (500 con el correo en el registro); ahora se serializan con un candado de caché por correo. INSTALACION 5.15 |
| T-62 | **Hallazgo de la 6.7.5.1, anterior al rediseño (R-02), sin corregir: requiere autorización.** Fortify convierte a minúsculas el correo al iniciar sesión y al recuperar (`fortify.lowercase_usernames`), pero el formulario de usuarios lo guarda tal como se escribe y `NewPasswordController` no lo convierte. En MariaDB/MySQL (`utf8mb4_unicode_ci`) la comparación no distingue mayúsculas y todo funciona; en SQLite o PostgreSQL una cuenta guardada como «Mixto.Caso@…» no puede entrar ni recuperar (comprobado en la integración SQLite). Producción usa MariaDB: sin efecto hoy. **Propuesta:** guardar el correo en minúsculas en el formulario de usuarios y una migración de datos que normalice los existentes (con comprobación de duplicados). INSTALACION 5.16 **Planificado para la fase 8.0 (decisión de Alberto, 15/12/2026)**, junto con la revisión de la normalización de correos |
| T-63 | ✔ **Resuelto en la 7.0 (16/12/2026).** `<livewire:identidad-de-cuenta>` en el pie del menú lateral, el botón y el menú de la cuenta y la tarjeta de Perfil: escucha `refresh-navigation-menu` (lo que Jetstream ya avisaba) y se redibuja con el usuario recién leído; sin consultas periódicas ni recargas, con el mismo `<x-avatar>` (R-78). `perfil70.py` 25/25 (claro y oscuro, menú abierto y plegado). **Historial:** **Observado en la 6.7.6, anterior al rediseño, sin corregir.** Al guardar un nombre o una foto nuevos en Perfil, el pie del menú lateral y el menú de cuenta de la barra superior siguen con el nombre (y el avatar) anteriores hasta recargar: Jetstream solo avisa con `refresh-navigation-menu` a su `navigation-menu` (sin uso), y el marco del portal no es un componente de Livewire. Al guardar una foto Jetstream recarga la página, así que el caso visible es el del nombre. **Impacto:** bajo (se corrige al navegar). **Propuesta:** escuchar ese evento en el marco y recargar solo los dos bloques, o recargar la página tras guardar el nombre. Fase 7.0; necesita autorización |
| T-64 | ✔ **Resuelto en la 7.0 (16/12/2026).** «Quitar foto» abre el diálogo de confirmación de WireUI (el mismo de «Quitar logotipo», R-39) y solo al confirmar llama a `deleteProfilePhoto` de Jetstream; cancelar o Esc la conservan. **Historial:** **Observado en la 6.7.6, anterior al rediseño, sin corregir.** «Quitar foto» en Perfil borra la foto al momento, sin confirmación (comportamiento de Jetstream que se conservó), mientras que quitar un logotipo guardado en Configuración pide confirmar (R-39). **Impacto:** bajo (la persona puede volver a subirla). **Propuesta:** confirmación con el diálogo del portal, si Alberto lo decide. Fase 7.0 o 8.0; necesita autorización |
| T-59 | ✔ **Limpieza hecha en la 7.0 (16/12/2026).** Retirados tras comprobar referencias (Blade, `@livewire`, clases, rutas, pruebas): `components/welcome`, `application-logo`, `application-mark`, `nav-link`, `responsive-nav-link`, `dropdown`, `dropdown-link`, `switchable-team`, `navigation-menu`, `layouts/app` y `App\View\Components\AppLayout`. **Se conservan, documentado:** las vistas de funciones de Jetstream apagadas y sus componentes (DESIGN_SYSTEM §15.13): no se muestran, y si una función se activara las necesitaría (rediseñándolas antes). `components/banner` se conserva con Editorial Sand. **Historial:** **Componente `components/welcome.blade.php` sin uso (registrado en la 6.7.4, sin borrar).** Es el de Jetstream; ninguna vista lo usa (`x-welcome`, `components.welcome`, `view('welcome')`: 0 referencias en `resources`, `app` y `routes`; solo lo nombra el *stub* `vendor/laravel/jetstream/stubs/livewire/resources/views/dashboard.blade.php`, que el proyecto no publicó ni usa) y Welcome es `bienvenida.blade.php`. Retirarlo en una limpieza posterior, con autorización y volviendo a buscar referencias **Inventario ampliado en la 6.7.7 (sin borrar nada; limpieza en la 7.0 tras comprobar referencias):** con identidad de Laravel o Jetstream y sin uso o apagados: `components/welcome` («Welcome to your Jetstream application!»), `application-logo`, `application-mark`, `authentication-card-logo` (logotipo de Jetstream), `navigation-menu` y `layouts/app` (shell viejo; `<title>` con `APP_NAME`), `policy`, `terms`, `auth/register`, `auth/verify-email`, `api/*`, `emails/team-invitation`, `profile/delete-user-form`, `form-section`, `action-section`, `section-border`, `section-title`, `nav-link`, `responsive-nav-link`, `dropdown(-link)`, `confirmation-modal`, `switchable-team`, `input`, `label`, `checkbox`, `secondary-button`, `danger-button`, `validation-errors`. **Activo pero sin uso real:** `components/banner` (en el App Shell; colores índigo de Jetstream) solo aparece con `flash.banner`, que ninguna parte del portal pone (solo invitaciones de equipos, apagadas) |
| T-56 | **Propuestas de Stitch sin función en el portal (6.7.3).** Las referencias de `11-configuracion` incluyen «Almacenamiento», «Estado del sistema» y «Preferencias de documentos» (y en el menú, «Formato y apariencia», «Uso de disco», «Servicios y cola»). No existen y no se crearon pestañas vacías ni indicadores simulados. **Estado del sistema** se conserva como mejora a evaluar después de las fases 8.1 y 8.2 (dependería del worker, la cola y las tareas programadas); las demás, como propuestas futuras |
| T-65 | **Registrado al cerrar la 7.0 (17/12/2026), preexistente, sin corregir.** El límite de inicio de sesión (`Limit::perMinute(5)`, bloqueo al sexto intento, como dice INSTALACION §7) no tiene prueba automática; el script `acceso675` espera el bloqueo en el quinto intento (fallo del arnés, igual en el código original). Para la 8.0 |
| T-66 | **Registrado al cerrar la 7.0 (17/12/2026), preexistente, sin investigar.** Con `prefers-reduced-motion: reduce`, el campo de correo del acceso (enfoque automático) hace al cargar una transición de 0,12 s de borde, sombra y fondo. Falta decidir si una transición de color cuenta como movimiento. Para la 8.0 |
| T-67 | **Registrado al cerrar la 7.0 (17/12/2026), decisión de Alberto.** `IdentidadVisualTest::test_los_recursos_del_icono_existen_y_son_locales` falla en el equipo porque `public/favicon.svg` conserva los metadatos C2PA que agregó la copia (`xmlns:c2pa="http://…"` y `<metadata>`), y la prueba busca el texto `http://`. **No se quitan los metadatos.** La prueba se adaptará en la 8.0 con los requisitos de la sección «8.0: adaptación de `IdentidadVisualTest`» (fase 7). Sin implementar |
| T-68 | **Registrado al cerrar la 7.0 (17/12/2026), decisión de Alberto.** Los scripts de navegador de fases anteriores (`acceso675`, `perfil676`) dependen de bases antiguas, cuentas concretas y selectores frágiles; varios no se completan. Clasificación en la sección «8.0: scripts de navegador de fases anteriores» (fase 7). Consolidación en la 8.0; no se corrigen todavía |

### Fase 6.4: shell y navegación

**Archivos:** `layouts/admin.blade.php`, `layouts/includes/admin/sidebar.blade.php`, `navigation.blade.php`, `breadcrumbs.blade.php`, `livewire/buscador.blade.php`, `livewire/notificaciones.blade.php`.

**Qué cambia:**

- Menú lateral de 260/68 px con grupos en versalitas, activo en `primary-soft` y tarjeta de usuario.
- Barra superior de 52 px con migas, buscador `Ctrl K`, campana, tema y avatar con menú.
- Velo sin blur.
- Paneles de resultados del buscador y de la campana con el patrón de menú desplegable.

**Validación:**

- Plegar y desplegar, cambiar de tema y recargar (no debe parpadear).
- Menú en cajón a menos de 1024 px.
- Escape cierra.
- `Ctrl K`.
- Notificaciones leídas y no leídas.
- Capturas del panel con menú expandido, plegado y menú de perfil frente a los 6 HTML de `03-dashboard`.

**Riesgo:** T-05. El cambio de 64 a 52 px de la barra mueve los elementos fijos y pegajosos de varias vistas: la barra de ayuda de estructura, la barra de estado del editor y el índice de «Cómo escribir», cuyo seguimiento del scroll usa un umbral de 170 px. Hay que revisarlos uno por uno.

**Resultado de la 6.4 (T-05 resuelto):** se revisaron todos los elementos que dependían de los 64 px y se ajustaron con los tokens (detalle en `PROGRESO.md`, sesión 6.4):

| Elemento | Antes | Ahora |
|---|---|---|
| `main` (layout) | `pt-16`, `lg:pl-60`, plegado `pl-16` | `pt-ui-topbar`, `lg:pl-ui-sidebar`, plegado `pl-ui-sidebar-plegado` |
| Barra superior | `h-16`, `lg:left-60`, plegado `left-16` | `h-ui-topbar`, `lg:left-ui-sidebar`, plegado `left-ui-sidebar-plegado` |
| Menú lateral | `w-60` / `w-16`, marca `h-16` | `w-ui-sidebar` / `w-ui-sidebar-plegado`, marca `h-ui-topbar` |
| Editor (`page-editor`) | `lg:h-[calc(100vh-4rem)]` | `lg:h-[calc(100vh-theme(spacing.ui-topbar))]`: ocupa justo el alto disponible en las 4 resoluciones |
| «Cómo escribir», índice lateral | `sticky top-24` (64 + 32) | `top-[calc(theme(spacing.ui-topbar)+2rem)]`: conserva los 32 px de aire |
| «Cómo escribir», selector del índice en celular | `sticky top-16` | `sticky top-ui-topbar` |
| «Cómo escribir», umbral de 170 px | — | Sin cambio: los títulos quedan a 112 px (escritorio) y 144 px (celular), dentro del umbral. Verificado |
| Buscador en celular | campo `top-3`, resultados `top-16` | campo `top-2` (centrado en 52), resultados `top-ui-topbar` |
| Buscador en escritorio | resultados `md:top-12` | `md:top-11` (campo de 36 px) |
| Panel de notificaciones en celular | `top-16` | `top-ui-topbar` |
| Configuración, índice pegajoso | `lg:top-6`: quedaba **debajo** de la barra (anterior al rediseño) | `lg:top-[calc(theme(spacing.ui-topbar)+1.5rem)]` |
| Barra de ayuda de la estructura | fija abajo, centrada con `lg:left-60` / plegado `left-16` | **6.5.4:** `lg:left-ui-sidebar` / plegado `lg:left-ui-sidebar-plegado` (R-34): queda centrada en el área de trabajo exacta (antes se desviaba 10 / 2 px) |

### Fase 6.5: panel y módulos operativos

**Entregas (decisión de Alberto, 29/11/2026):** la fase se divide en entregas independientes, cada una con su propia autorización: 6.5.1 Panel ✔, 6.5.2 Clientes ✔, 6.5.3 Proyectos ✔, 6.5.4 Estructura documental ✔, 6.5.5 Construcciones ✔ y 6.5.6 Cómo escribir ✔ (que incluye quitar el desenfoque de su panel lateral).

**Tipografía de los títulos (decisión de Alberto):** `display-lg` (Playfair) **solo** en el saludo del Panel. Los títulos de Clientes, Proyectos, Construcciones y demás van en `headline-lg` (Inter), salvo que una referencia definitiva justifique otra cosa (regla R-36).

**Orden y alcance:**

| Paso | Módulo | Archivos |
|---|---|---|
| 1 | Panel | `admin/dashboard.blade.php` |
| 2 | Clientes | `admin/clients/index` + `partials/*`, `livewire/clients/resumen`, `livewire/clients/form`, `admin/clients/show`, `livewire/paquete/constructor` |
| 3 | Proyectos | `admin/projects/index` + `partials/*` (sin HTML: patrón del listado de clientes), `livewire/projects/resumen`, `livewire/projects/form` (pestaña «Documento» sin HTML), `admin/projects/show`, `livewire/projects/duplicar`, `livewire/import/desde-word` |
| 4 | Estructura | `livewire/content/structure`, `admin/content/partials/pagina`, `section-form`, `category-form`, `page-form`, `etiquetas`, `traer-paginas` |
| 5 | Construcciones | `admin/builds/index` + `partials/*`, `livewire/builds/resumen`, `launcher`, `aviso-de-la-cola` |
| 6 | Cómo escribir | `admin/ayuda/escribir`, `livewire/ayuda/panel` |

**Validación por módulo:**

- Pruebas del módulo y luego la suite completa.
- Capturas frente al HTML y al PNG.
- Recorrido funcional: crear, editar, filtrar, ordenar, eliminar con confirmación, exportar, arrastrar para reordenar y construir.

**Riesgos:**

- Las tres vistas más cargadas (`dashboard` con 262 colores, `projects/show` con 286 y `structure` con 194) se reescriben de punta a punta. Conviene hacerlas en una sesión cada una.
- SortableJS (regla R-22).

### Fase 6.6: editor de contenido

**División aprobada por Alberto (02/12/2026).** Cada entrega con su autorización:

| Entrega | Alcance | Archivos previstos | Riesgo principal |
|---|---|---|---|
| 6.6.1 ✔ Distribución general y barra superior | Barra de trabajo (título, número, sección, referencia, estados, Ver en el documento, Datos, Guardar), superficies exteriores de los tres paneles, velo del cajón sin desenfoque | `livewire/content/page-editor` (solo esas zonas) | El botón Guardar y sus estados |
| 6.6.2 ✔ Árbol de navegación documental | Interior del índice: encabezado «Estructura» y versión, buscador, secciones, grupos, páginas (actual, borrador), variables del proyecto, «Ir a la estructura completa», cajón en < 1280 px | `page-editor` (bloque `nav`) | El filtro, el `aria-current`, el aviso `salir()` de sus enlaces y T-28 (el desplegable de notas vive ahí) |
| 6.6.3 ✔ Área de escritura y barra de herramientas | **Trasladar «Insertar una nota» (T-28) a una sola instancia en la barra de herramientas**, conservando sus 8 opciones, eventos, selección, cursor e inserción. Botones de formato, accesos (Capturas, Notas con contador, Historial, Cómo escribir, vista previa), plantillas de página vacía, textarea, aviso «Hay que revisar», barra de estado | `page-editor` (sección «Texto de la página») | La inserción en el cursor (`insertar`, `envolver`, `envolverLinea`, `listaNumerada`), `x-ref="texto"`, `wire:model.live.debounce.400ms` |
| 6.6.4 ✔ Vista previa y modos de trabajo | Cabecera «Vista previa del contenido» (título cambiado en la 6.6.4.1; antes «Así lo verá el cliente»), insignia de variables, ancho computadora / celular, abrir en otra pestaña, marco de la hoja. **Solo los modos que existen** (mostrar u ocultar la vista previa); un selector Edición / Dividido / Vista previa como el de Stitch sería una función nueva y necesita autorización | `page-editor` (sección «Vista previa») | `.documento` y los colores del estilo (R-08, R-45, T-06) |
| 6.6.4.1 ✔ Cerrada sin `iframe` (decisión de Alberto, 03/12/2026) | **No se implementa el `iframe` por ahora.** La vista previa del editor sirve para comprobar la maquetación del contenido mientras se escribe; la apariencia real del estilo se comprueba con «Ver documento». Motivos: simplicidad de la arquitectura, mantenimiento y no sumar riesgos de seguridad innecesarios. Se conserva la arquitectura de la 6.6.4 (R-48) y solo cambia el título a «Vista previa del contenido». El análisis y las comparativas quedan en `PROGRESO.md` como referencia futura | `livewire/content/page-editor.blade.php` (texto del título y su comentario) | Ninguna: estilos, renderizador, motor y puente intactos |
| 6.6.5 ✔ Capturas e imágenes | Cajón de capturas (sin velo a propósito), subir, buscar, insertar, eliminar. Acciones visibles sin depender del ratón y R-39 en el diálogo (autorizados) | `livewire/content/capturas` | Subidas y el texto insertado |
| 6.6.6 ✔ Datos de página, variables y notas | Modal «Datos de la página» (ya migrado en la 6.5.4, revisar en el editor), popover de variables, notas de revisión | `livewire/content/page-form` (revisión), `comentarios-pagina`, `page-editor` (variables) | El contador de notas pendientes |
| 6.6.7 ✔ Historial, restauración, navegación agrupada e identidad | Modal de historial, diferencias, restaurar con confirmación (T-37); menú lateral agrupado y plegado por categorías; «Doc’s Studio»; texto de la guía (T-36) | `livewire/content/historial-pagina`, `Content\HistorialPagina`, `layouts/includes/admin/sidebar`, `resources/ayuda/escribir-contenido.md` | Restaurar sobrescribe el texto (evento `pagina-restaurada`); permisos del menú |
| 6.6.8 ✔ Integración y validación completa (6.6.8.1 diálogos y tooltips; 6.6.8.2 integración y T-29) | **T-29 resuelto en la 6.6.8.2** (guardián único, R-59). Diagnóstico de T-30. Capas, Esc, foco y atajos; resoluciones, claro y oscuro; flujo completo; seguridad; entregables; barrido de colores del editor | `page-editor`, `notificaciones` | Las salidas que no son enlaces (`data-salida`) |

El panel de Cómo escribir ya está migrado (6.5.6) y se abre desde el editor sin tocarlo.

**Archivos:** `livewire/content/page-editor`, `capturas`, `historial-pagina`, `comentarios-pagina`, `admin/content/editor` (este último no necesita cambios: solo monta los componentes).

**Qué cambia:**

- Tres paneles: índice de 232–250 px, editor y vista previa.
- Barra de herramientas.
- Control segmentado Edición / Dividido / Vista previa: **no existe en el aplicativo** (solo mostrar u ocultar la vista previa). No se implementa sin autorización.
- Barra de estado.
- Cajón de capturas; historial y notas como modales.

**Validación:**

- Escribir y guardar con Ctrl+S.
- El aviso de cambios sin guardar al salir.
- Insertar una captura.
- Restaurar una versión.
- Notas pendientes y resueltas.
- La vista previa conserva el **estilo del proyecto** en claro y en oscuro (regla R-08).
- Ancho escritorio y móvil.
- Popover de variables.

**Riesgos:**

| # | Riesgo |
|---|---|
| T-06 | Que una regla nueva del portal alcance a `.documento` y recoloree la vista previa |
| T-07 | El estado de Alpine `editorMarkdown` |

«Markdown válido» y la escala de la vista previa **solo con autorización** (D-12).

### Fase 6.7: administración, configuración, autenticación y perfil

| Paso | Qué | Archivos |
|---|---|---|
| 1 | Usuarios ✔ (6.7.1) | `admin/users/index` + `partials/*` (sin HTML), `livewire/users/form` |
| 2 | Roles y permisos | `livewire/roles/permissions` |
| 3 | Configuración | `livewire/settings/form` (empresa y SMTP; la vista previa del pie es una maqueta estática). Las 3 pestañas conceptuales, **solo con autorización** |
| 4 | Welcome ✔ (6.7.4) | `bienvenida.blade.php`, ruta `/` |
| 5 | Autenticación ✔ (6.7.5) | `layouts/guest`, `authentication-card`, `auth/login`, `forgot-password`, `reset-password`, `two-factor-challenge`, `confirm-password`, `establecer-contrasena`. `verify-email` no está activa (Fortify sin `emailVerification`) y no se tocó |
| 6 | Perfil | `profile/show` y sus 4 formularios activos. «Eliminar cuenta» está desactivada en Jetstream y no se toca |
| 7 | Identidad Doc’s Studio en el resto del portal (T-43) | Welcome, tarjeta de acceso, primera miga, títulos de pestaña, Perfil. **Solo con autorización**; el nombre de la aplicación y los logotipos no cambian |

**Inventario de entrada (6.6.8.2, solo lectura, sin cambios):**

| Pantalla | Archivos | Colores sueltos | Tooltips `title` (T-45) | Identidad (T-43) |
|---|---|---|---|---|
| Usuarios | `admin/users/index`, `partials/acciones`, `rol`, `nombre`, `livewire/users/form` | 4 + 4 + 2 + 90 | «Editar», «Eliminar» (acciones) y «Mostrar / Ocultar contraseña» (`x-bind:title` en el formulario) | Sufijo del `<title>` |
| Roles y permisos | `livewire/roles/permissions` | 173 | «Marcar o desmarcar toda la fila» | Sufijo del `<title>` |
| Configuración | `livewire/settings/form` | 158 | Ninguno | Sufijo del `<title>` |
| Welcome | `bienvenida.blade.php`, `components/welcome` | 132 + 14 | Ninguno | Cabecera, maqueta y pie |
| Login | `layouts/guest`, `auth/login`, `components/authentication-card` | 1 + 15 + 30 | Ninguno | Tarjeta de acceso |
| Recuperar y restablecer la contraseña | `auth/forgot-password`, `auth/reset-password` | 2 + 0 (más la tarjeta) | Ninguno | Tarjeta de acceso |
| Verificar correo y confirmar contraseña | `auth/verify-email`, `auth/confirm-password` | 8 + 0 | Ninguno | Tarjeta de acceso |
| Perfil | `profile/show`, `update-profile-information-form`, `update-password-form` | 2 + 4 + 0 | Ninguno | Encabezado de Perfil |
| 2FA | `profile/two-factor-authentication-form`, `auth/two-factor-challenge` | 6 + 6 | Ninguno | Tarjeta de acceso (desafío) |
| Sesiones | `profile/logout-other-browser-sessions-form` | 6 | Ninguno | — |
| Componentes de Jetstream que usan | `components/input`, `button`, `secondary-button`, `danger-button`, `checkbox`, `confirmation-modal`, `dialog-modal`, `validation-errors`, `section-title`, `banner`, `navigation-menu`, `nav-link`, `responsive-nav-link`, `dropdown-link` | 7, 4, 4, 4, 3, 5, 3, 4, 2, 13, 27, 8, 13, 3 | — | — |

**Inventario preliminar de la 6.7.2 Roles y permisos (hecho en la 6.7.1, solo lectura, sin cambios):**

| Qué | Detalle |
|---|---|
| Archivos | `admin/roles/index.blade.php` (página, miga y `<title>`), `livewire/roles/permissions.blade.php` (255 líneas), `App\Livewire\Roles\Permissions` (311 líneas), `App\Support\PermisosDelSistema` (catálogo). Pruebas: `RolesYPermisosTest` (24) |
| Referencias de Stitch | `10-…/fase_5.1_roles_y_permisos_modo_claro.html`, `…_modo_oscuro.html`, `fase_5.1_nuevo_rol_personalizado_modo_claro.html` (sin versión oscura). PNG del estado actual (funciones que no se pierden): `roles_permisos-listado.png`, `roles_permisos-asignacion.png`, `roles_permisos-crear-rol.png` |
| Componentes compartidos a reutilizar | `x-studio.campo`, `x-button` (primario, secundario, peligro, `cargando`), `ui-tarjeta`, `ui-check`, `ui-insignia` (neutra y marca, como los roles de Usuarios), tarjetas de opción (`$tarjetaOpcion` / `$tarjetaElegida`, como «Empieza con»), `ui-aviso-info`, `data-tip` |
| Matriz real de permisos | 16 permisos: 3 módulos (Clientes, Proyectos, Contenido) × 4 acciones (Ver, Crear, Editar, Eliminar) más 4 especiales (vista previa, construir, descargar, importar). `admin` puede todo y es de solo lectura en la pantalla (entra por `Gate::before`); `creador` trae los 16; «Solo lectura» (`consulta`) es punto de partida de un rol nuevo (5 permisos). Administrar usuarios, configuración y roles no está en la matriz: es exclusivo de `admin` (`role:admin` y la habilidad `administrar-sistema`). `admin` y `creador` no se eliminan; un rol con personas asignadas tampoco. Todas las acciones de Livewire llaman a `authorize('administrar-sistema')` |
| Colores sueltos | 173 en `livewire/roles/permissions` (48 clases `dark:`); el índice, 0 |
| Tooltips | 1 `title`: «Marcar o desmarcar toda la fila» (vacío en solo lectura). Pasa a `data-tip` (T-45) |
| Confirmaciones | Eliminar rol con el diálogo de WireUI (`dialog()->confirm`): revisar R-39. «Valores sugeridos» cambia las casillas sin guardar (aviso informativo); «Guardar» aplica. Hay aviso de cambios sin guardar (`hayCambios`) |
| Riesgos | (1) Stitch dice «Un creador necesita además tener el proyecto asignado» y «en sus proyectos asignados»: **desde el 27/11/2026 todo el que entra al panel alcanza todos los clientes y proyectos** (`User::veTodoElContenido()`); copiar ese texto sería falso. (2) Las casillas son permisos reales que consultan las políticas: un cambio de marcado no debe cambiar nombres (`wire:model` de `permisos`) ni el orden del catálogo. (3) Estados de la matriz (completo, parcial, vacío, solo lectura) sin depender solo del color (R-30). (4) Los contadores «N de 16 permisos» y «n/4» ya existen; «4/4» hoy se pinta en verde (`text-green-600`): al migrar no debe usar un color de estado como única señal. (5) T-51 de Usuarios se relaciona: el rol `admin` no se edita aquí, pero sí se puede quitar desde Usuarios |

Los demás lugares de T-43 son la primera miga (`breadcrumbs.blade.php`) y el sufijo `| Creador de Contenidos` de todas las pantallas. `terms`, `policy`, `register` y `api/*` no se usan (registro y tokens desactivados) y no entran en la 6.7 salvo decisión de Alberto. «Colores sueltos» cuenta `bg-`, `text-`, `border-`, `ring-`, `divide-` y `placeholder-` con gris, slate, índigo, azul, rojo, verde, esmeralda, ámbar o amarillo numerados.

**Validación:**

- Iniciar y cerrar sesión.
- Recuperar la contraseña: correo y restablecer.
- 2FA: habilitar, confirmar, códigos y desafío al entrar.
- Cambiar la contraseña.
- Cerrar las demás sesiones.
- Foto de perfil.
- Usuario con invitación.
- Crear y eliminar un rol.
- Probar el SMTP.
- **El registro sigue sin existir.**

**Riesgo:** T-08. Las vistas de Fortify y Jetstream dependen de sus nombres de campo y de sus rutas: se respetan tal cual.

**Inventario preliminar de la 6.7.5 Autenticación (hecho en la 6.7.4, solo lectura, sin cambios):**

| Qué | Detalle |
|---|---|
| Archivos | `layouts/guest` (26 líneas), `auth/login` (72), `forgot-password` (34), `reset-password` (36), `two-factor-challenge` (58), `confirm-password` (28), `verify-email` (45), `components/authentication-card` (106, la tarjeta con marca y logotipo), `authentication-card-logo` (6, su slot se ignora). `auth/establecer-contrasena` (138) ya es Editorial Sand y lee `portal-tema` |
| Referencias de Stitch | `12-welcome-y-autenticacion/`: inicio de sesión (claro y oscuro), solicitar restablecimiento, establecer nueva contraseña, actualizar contraseña y dos factores (solo claro), y los PNG del estado actual `portal-inicio-sesion.png`, `portal-olvidar-contraseña.png` |
| Colores sueltos | 1 + 15 + 2 + 0 + 6 + 1 + 8 en las vistas y 31 en la tarjeta; ninguna clase `dark:` |
| Tema | `guest` no tiene el script de `portal-tema`: quien elige oscuro en Welcome ve Login en claro. **Incompatibilidad temporal registrada en la 6.7.4**, a resolver en la 6.7.5 con la misma clave y el mismo script antes de pintar |
| Identidad (T-43) | La tarjeta usa `config('app.name')` (3 veces) y el logotipo de la empresa emisora con `rounded-xl` sobre el `img` (puede recortar esquinas) y sin comprobar que el archivo exista (imagen rota si falta). Welcome ya resolvió los dos casos (lámina, `object-contain`, comprobación en la ruta): reutilizar el criterio |
| Funciones que no se pierden | Recordarme, «¿Olvidaste tu contraseña?» (`password.request`), límite de intentos, 2FA con código o código de recuperación, contraseña provisional (T-51/6.7.1.1), confirmar contraseña, verificar correo. **Sin registro** |
| Riesgos | (1) T-08: nombres de campos y rutas de Fortify intactos. (2) No cambiar la arquitectura de autenticación ni los límites. (3) Mensajes de error de Fortify en español sin revelar si existe una cuenta. (4) Mismo selector de tema que Welcome sin crear otra preferencia |

**Inventario preliminar de la 6.7.6 Perfil, 2FA y sesiones (hecho en la 6.7.5, solo lectura, sin cambios):**

| Qué | Detalle |
|---|---|
| Archivos | `profile/show` (42 líneas; `<title>` con `config('app.name')`), `update-profile-information-form` (95), `update-password-form` (39), `two-factor-authentication-form` (124), `logout-other-browser-sessions-form` (98), `delete-user-form` (53, **inactiva**: `Features::accountDeletion()` comentada en `config/jetstream.php`), `components/confirms-password` (modal de confirmación) |
| Referencias de Stitch | `13-perfil/`: perfil e información personal, sesiones del navegador (claro) y el PNG del estado actual; `12-welcome-y-autenticacion/`: actualizar contraseña y autenticación de dos factores (claro) |
| Colores sueltos | 2 + 4 + 0 + 6 + 6 + 1 en las vistas (show, información, contraseña, 2FA, sesiones, eliminar); 1 clase `dark:` en `show`; 0 `title` |
| Componentes de Jetstream | `x-form-section`, `x-action-section`, `x-section-border`, `x-label`, `x-input`, `x-input-error`, `x-button`, `x-secondary-button`, `x-danger-button`, `x-dialog-modal`, `x-action-message`. **La 6.7.5 no los tocó** (las pantallas de acceso usan `components/acceso/*`); siguen con su estilo de Jetstream y los usan también `register`, `verify-email`, `api/*` (inactivos) y varios formularios del portal: cambiar su aspecto global afecta a esas pantallas |
| Identidad (T-43) | `<title>` «Profile \| Creador de Contenidos» y miga «Profile» sin traducir |
| Foto (T-52) | `profile_photo_url` apunta a `ui-avatars.com` sin foto subida (también en el menú lateral y la barra superior). Reservado para la 6.7.6 |
| Funciones que no se pierden | Nombre, correo y foto; cambio de contraseña (actual, nueva, confirmación; las mismas reglas); activar 2FA con QR, confirmar con código, ver y regenerar códigos de recuperación, desactivar (todo con `confirmPassword`); cerrar otras sesiones del navegador con contraseña. **No** hay eliminación de cuenta ni tokens de API |
| Reutilizable de la 6.7.5 | `components/acceso/campo` (campo con mostrar contraseña), `acceso/aviso`, `acceso/errores`, el criterio de una sola fuente de tema (`portal-tema`). La pantalla de dos pasos del acceso ya resuelve código / código de recuperación en un solo campo |
| Riesgos | (1) T-08: no cambiar nombres de campos, `wire:model` ni acciones de Jetstream/Livewire. (2) Los códigos QR y de recuperación son secretos: no deben aparecer en capturas reales ni en registros. (3) Cambiar componentes de Jetstream es global. (4) T-52: sustituir `ui-avatars.com` por iniciales sin tocar Jetstream |

**Inventario de la 6.7.4 Welcome, actualizado en la 6.7.3.1 (solo lectura, sin cambios):** sin cambios desde la 6.7.3. `bienvenida.blade.php` sigue en 365 líneas, con 154 colores sueltos de la paleta de Tailwind (conteo de 6.7.3.1, regla más amplia que la de 6.7.3, que daba 153), 0 `title`, 0 clases `dark:`; siguen los textos «Temas por cliente», «Tema del cliente» y «su tema», y el logotipo con `rounded-lg`. Nuevo para la 6.7.4: la página muestra el logotipo de la empresa que emite (`routes/web.php`, `empresa_logo`); con un logotipo vertical, `h-9 w-auto` lo deja de 36 px de alto (mismo criterio que T-58). La 6.7.4 no toca el correo: la seguridad SMTP de 6.7.3.1 no le afecta.

**Inventario preliminar de la 6.7.4 Welcome (hecho en la 6.7.3, solo lectura, sin cambios):**

| Qué | Detalle |
|---|---|
| Archivos | `resources/views/bienvenida.blade.php` (365 líneas, página independiente con su propio `<head>` y `@vite`), ruta `/` en `routes/web.php` (pasa `ajustes` y la URL del logotipo de la empresa que emite). `components/welcome.blade.php` (Jetstream) no lo usa ninguna vista. Prueba: `BienvenidaTest` (3) |
| Referencias de Stitch | `12-welcome-y-autenticacion/welcome_completa_claro.html` (solo claro) y `portal-welcome.png` (estado actual) |
| Colores sueltos | 153 en `bienvenida` (sin ninguna clase `dark:`: la página no tiene modo oscuro ni el script del tema) |
| Tooltips | 0 `title` |
| Contenido | Franja superior «Nuevo», cabecera con logotipo y nombre de la empresa, héroe con dos botones, «Qué hace», «Cómo funciona», «Lo que recibe el cliente», llamada final y pie. El destino de «Entrar» depende de si hay sesión |
| Riesgos | (1) Textos que ya no son ciertos: «Temas por cliente» y «su tema» (los temas se retiraron el 26/11/2026; hoy son estilos documentales y apariencia). (2) T-43: identidad Doc’s Studio frente al nombre de la aplicación en la cabecera, el `<title>` y el pie, solo con autorización. (3) El logotipo de la empresa se pinta con `rounded-lg`, que puede recortar esquinas de logotipos sin margen. (4) Decidir si la página sigue el tema claro/oscuro del portal (hoy no tiene modo oscuro). (5) R-36: el héroe es candidato a `display-lg` solo si Alberto lo aprueba |

**Inventario preliminar de la 6.7.3 Configuración (hecho en la 6.7.2, solo lectura, sin cambios):**

| Qué | Detalle |
|---|---|
| Archivos | `admin/settings/index.blade.php` (página), `livewire/settings/form.blade.php` (343 líneas, dos pestañas Alpine: Empresa y Correo SMTP, con `#correo` en la dirección), `App\Livewire\Settings\Form` (338 líneas, `WithFileUploads`). Servicios: `AjustesDelSistema` (la contraseña SMTP se guarda cifrada con `APP_KEY`), `ConfiguradorDeCorreo`, `AlmacenDeLogos`. Pruebas: `IdentidadTest`, `EmisoresTest`, `CorreoTest`, `SeguridadDeSubidasTest` |
| Referencias de Stitch | `11-configuracion/`: empresa (claro y oscuro), correo SMTP (claro y oscuro), almacenamiento, estado del sistema y preferencias de documentos (solo claro), más 2 PNG del estado actual. **Almacenamiento, estado del sistema y preferencias de documentos no existen en el portal**: no se crean (no hay funciones que mostrar) |
| Funciones reales | Datos de las dos empresas emisoras y cuál está activa, dos logos (subir y quitar, con `ContenidoReal`, R-53), correo saliente (activar, servidor, puerto, cifrado, usuario, contraseña guardada sin mostrarse, remitente) y correo de prueba |
| Colores sueltos | 158 en `livewire/settings/form` (botones, pestañas y campos con clases propias) |
| Tooltips | 0 `title` |
| Confirmaciones | «Quitar logo» sin confirmación (revisar R-39 si se considera destructivo); notificaciones de WireUI al guardar y probar |
| Componentes a reutilizar | `ui-pestanas`, `x-studio.campo`, `x-studio.seccion`, `ui-control`, `ui-check`, `x-button`, `ui-aviso`, `ui-tarjeta` |
| Riesgos | (1) No reproducir pestañas de Stitch sin función. (2) La contraseña SMTP no debe volver a la vista ni a los registros. (3) Las subidas de logos deben seguir con R-53. (4) El cambio de pestaña por `#correo` lo usan enlaces existentes. (5) R-70: un cambio en el correo o los logos puede tocar el documento de despliegue (SMTP y respaldo de `APP_KEY`) |

### Inicialización y recuperación de acceso (fase 6.7.1.1)

**Comandos definitivos** (sin ruta web; las contraseñas nunca van como argumento ni se escriben en archivos o logs):

| Comando | Qué hace |
|---|---|
| `php artisan user:super-admin` | Pide nombre y correo (validados), genera una contraseña provisional de 20 caracteres (`random_int`, ~116 bits), la muestra **una vez**, guarda solo su hash y crea la cuenta con los roles `admin` y `super-admin`, `cuenta_protegida`, cambio obligatorio y vencimiento a 72 h. Si ya hay Super Admin, no hace nada |
| `php artisan user:super-admin --promover=<correo>` | Convierte a un **administrador** existente en Super Admin, previa confirmación (por omisión «no»). Conserva contraseña y datos. Nunca elige a nadie solo |
| `php artisan user:password <correo>` | Contraseña provisional nueva, generada (recomendado, `--generar`) o escrita oculta dos veces con las reglas de Perfil. Cambio obligatorio y 72 h; cierra sesiones en la base, «recordarme» y enlaces de restablecimiento pendientes. No cambia rol, permisos, datos ni dos pasos; no crea cuentas |

Los tres exigen una terminal interactiva (con `--no-interaction` no hacen nada).

**1. Instalación nueva (base vacía):**

1. `php artisan migrate --force`
2. `php artisan db:seed --force` (con `APP_ENV=production` solo roles, ajustes y plantillas; ninguna cuenta)
3. `php artisan user:super-admin` y anotar la contraseña provisional
4. Entrar en `/login` con el correo y la provisional → «Establece tu contraseña» → entrar de nuevo con la definitiva
5. Crear los demás usuarios desde `/admin/usuarios`

**2. Actualización de una instalación con usuarios y proyectos:**

1. Respaldo de la base (recomendado)
2. `php artisan migrate --force` (solo agrega las 3 columnas; ninguna cuenta cambia)
3. `php artisan db:seed --class=RolesSeeder --force` (crea el rol `super-admin`; respeta permisos y roles personalizados)
4. `php artisan user:super-admin --promover=<correo de un administrador>` y confirmar (o crear una cuenta nueva sin `--promover`)
5. Mientras no exista Super Admin, el portal no deja que nadie se quede sin administradores (T-51)

**3. Recuperación:**

- Contraseña perdida o provisional vencida: `php artisan user:password <correo>`.
- Sin segundo factor: un código de recuperación. Sin códigos: quien tenga acceso al servidor pone en nulo `two_factor_secret`, `two_factor_recovery_codes` y `two_factor_confirmed_at` de esa cuenta (no hay comando: desactivar el segundo factor es una decisión que se toma a mano) y la persona lo vuelve a activar desde Perfil.

**`deploy.sh`:** los requisitos vigentes están en `docs/INSTALACION_DESPLIEGUE_ADMINISTRACION.md` (sección 6, R-70), que sustituye a esta propuesta original. **Propuesta original de la 6.7.1.1 (no implementada):** el repositorio no tiene script de despliegue. Cuando se haga, en este orden: `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan db:seed --class=RolesSeeder --force`, `npm ci && npm run build` (o subir `public/build`), `php artisan config:cache route:cache view:cache`, `php artisan queue:restart`, `php artisan up`. Al final, un recordatorio que **solo informe** (sin crear nada): si `CuentaProtegida::existe()` es falso, imprimir «Esta instalación no tiene cuenta Super Admin: php artisan user:super-admin»; y siempre «Recuperar acceso sin correo: php artisan user:password <correo>». Nunca debe crear la cuenta ni generar contraseñas de forma desatendida.

**Super Admin en Roles y permisos (✔ hecho en la 6.7.2, R-71; propuesta original):** hoy la pantalla no muestra el rol `super-admin` y el servidor no lo carga, guarda ni elimina (`ROLES_OCULTOS`). En el rediseño, proponer una tarjeta de solo lectura junto a Administrador: insignia de marca con `ri-shield-star-line`, candado con el tooltip «Cuenta protegida del sistema», «1 persona» y el texto «Acceso total. Se administra desde consola; no se edita ni se elimina desde el portal», sin casillas ni acciones. «Administrador» sigue contando a la cuenta Super Admin entre sus personas, porque también tiene ese rol.

### Fase 7: pruebas, ajustes y validación final

- Suite completa de pruebas.
- Capturas «después» de todas las pantallas frente a las «antes» de la 6.1 y frente a los HTML, en claro y oscuro y a 1440, 1920 y 390 px.
- **Barrido de colores sueltos:** búsqueda de `slate-`, `gray-`, `indigo-`, `blue-` y `dark:bg-` en `resources/views` (sin contar `deliverable/`).
  - La meta es cero en las vistas migradas.
  - Las excepciones deliberadas, como las miniaturas de estilo, quedan anotadas en `PROGRESO.md`.
- Retirar `oscuro-puente.css`, si ya nada depende de él. **Inventario de la 6.6.8.2:** el editor solo depende de sus reglas de `.documento` (papel blanco y `color-scheme: light` en oscuro), igual que Cómo escribir, su panel y el PDF; las reglas de traducción de grises las necesitan todavía las vistas de la 6.7 (Roles y permisos 173 colores sueltos, Configuración 158, Welcome 132, Usuarios 90 + 10, la tarjeta de acceso 30, `navigation-menu` 27, login 15) y los componentes de Jetstream (`components/*`, `profile/*`, `auth/*`, `api/*`). Antes de borrarlo, la regla de `.documento` tiene que pasar a `app.css`.
- Revisión de accesibilidad: foco, contraste y navegación con teclado (T-13, T-26, T-47).
- **Pendientes del editor para la 7.0 (registrados en la 6.6):** T-15, T-31, T-32, T-35, T-44, T-45 y la densidad de las tarjetas de Capturas.
- **Prueba de humo del entregable:** construir un documento en cada uno de los 7 estilos y comparar con una construcción anterior. Debe ser idéntico (regla R-08).
- Alberto valida y decide la integración con `main` (merge o Pull Request). **No es parte de este plan sin su autorización.**

**Inventario consolidado de pendientes visuales para la 7.0 (preparado en la 6.7.7, 15/12/2026; sin resolver, cada uno con su descripción en la tabla de hallazgos).** Solo pendientes visuales; los funcionales siguen en 8.0, 8.1 y 8.2.

| Grupo | Pendientes |
|---|---|
| Superficies y modo oscuro | **T-11:** los seis módulos operativos y el editor quedaron resueltos; queda el barrido final de vistas y componentes heredados. **Revisión de `oscuro-puente.css`:** retirarlo cuando nada dependa de él; antes, la regla de `.documento` pasa a `app.css` (inventario de la 6.6.8.2). Estilos transitorios: `x-button` sin `variante` (estilo de Jetstream), `components/banner` (índigo) |
| Logotipos | **T-14:** fondo de logotipos blancos o claros (token `logo-surface` u otra solución) en `.ui-identidad` y en la lámina de Welcome y acceso; inventario de superficies en la fila de T-14. T-58 sigue siendo documental (fuera de la 7.0 visual del portal salvo decisión de Alberto) |
| Espacio y resoluciones | **T-15:** aprovechamiento del espacio a 4K (tarjetas y tablas a todo lo ancho; Perfil limita a 820 px). **T-31:** barra de desplazamiento discreta. **T-32:** zoom de la vista previa (solo evaluación) |
| Foco, teclado y capas | **T-13:** foco al abrir modales por evento. **T-26:** panel de Cómo escribir con `aria-modal` sin trampa de foco. **T-47:** un Esc que cierra dos capas |
| Componentes y estados | **T-24:** resultado del lanzador al final del cuerpo desplazable. **T-35:** miniaturas JPG con transparencia. **T-44:** fechas del historial solo con minutos (dos versiones del mismo minuto se ven iguales). **T-45:** `title` nativos que pasan a `data-tip` (Panel, Clientes, Proyectos, Estructura, Construcciones, Cómo escribir). **T-49:** copiar enlace sin comprobar el resultado. **T-12:** CSS acotado a `.ui-tabla` para rappasoft (revisar) |
| Perfil y usuario | **T-63:** refrescar nombre, foto e iniciales del marco al guardar Perfil. **T-64:** confirmar antes de quitar la foto |
| Limpieza | **T-59:** componentes y vistas sin uso de Laravel/Jetstream (lista en su fila), tras comprobar referencias |
| Revisión general | Consistencia de espaciados, tipografía (escala `ui-*`), iconografía (Remix local), contrastes y estados visuales en todas las pantallas; barrido de colores sueltos (`slate-`, `gray-`, `indigo-`, `blue-`): en la 6.7.7 solo quedan en vistas y componentes sin uso (T-59) y en `components/banner` y el `x-button` por omisión; capturas «después» frente a la 6.1 |

**Resultado de la 7.0 (16/12/2026; validada, aprobada y cerrada por Alberto el 17/12/2026).** Cada pendiente del inventario de arriba quedó atendido; el detalle está en su fila de la tabla de hallazgos y en PROGRESO.

| Grupo | Resultado |
|---|---|
| Superficies y modo oscuro | ✔ T-11; `oscuro-puente.css` retirado; `banner` y `x-button` por omisión con Editorial Sand |
| Logotipos | ✔ T-14 en el portal (lámina de logotipos). T-58 sigue documental, sin cambios |
| Espacio y resoluciones | ✔ T-15. T-31 conservado (justificado). T-32 evaluado, sin implementar |
| Foco, teclado y capas | ✔ T-13, T-26, T-47 |
| Componentes y estados | ✔ T-24, T-44, T-45. T-35 conservado (justificado). T-12 revisado y conservado. **T-49 no se tocó** (fuera del alcance de la 7.0 por indicación de Alberto; pasa a 8.0) |
| Perfil y usuario | ✔ T-63, T-64 |
| Limpieza | ✔ T-59 (vistas y componentes sin uso retirados; los de funciones apagadas, conservados y documentados) |
| Revisión general | ✔ Sin colores sueltos en vistas activas fuera de las excepciones; accesibilidad automática sin infracciones (parcial, DESIGN_SYSTEM §15.12) |

**Inventario final de pendientes para las fases posteriores (7.0, 16/12/2026).** Se conserva como registro; **lo sustituye el inventario consolidado del 17/12/2026** (abajo). Mismos identificadores y descripciones de la tabla de hallazgos; ninguno se da por resuelto aquí.

| Fase | Pendientes |
|---|---|
| **8.0 Estabilidad funcional** | Pruebas locales en XAMPP de SQLite y MariaDB y scripts de PowerShell (procedimientos de la 6.7.5.1, R-77); validaciones pendientes de autenticación de la 6.7.5.1; **T-62** (normalización de correos); reproducción histórica de la actualización a Super Admin; hallazgos funcionales del editor **T-30** (deshacer y rehacer) y **T-49** (copiar sin comprobar); T-17, T-22, T-23 (reordenar con teclado), T-25, T-38, T-39 (decisión pendiente) y T-40 (mantenimiento); T-42 queda como propuesta. **Añadidos el 17/12/2026 (decisión de Alberto):** T-35 (baja prioridad), adaptación de `IdentidadVisualTest` al favicon con metadatos C2PA y consolidación de los scripts de navegador anteriores (ver abajo) |
| **8.1 Construcciones, colas y workers** | **T-21** (prioridad alta), T-19, T-20, **T-60c**; construcciones simultáneas, colisiones, concurrencia, colas, workers, reintentos, trabajos fallidos y tiempos de ejecución |
| **8.2 Notificaciones** | **T-48** (concepto aprobado), avisos administrativos, fallos de correo asociados (invitaciones y notificaciones) |
| **Preparación del despliegue** | Infraestructura y versiones definitivas, proxies (`trustProxies`), seguridad de producción, HTTPS, SMTP de producción, respaldos, restauración y procedimientos de despliegue (INSTALACION 6 y 7) |
| Documental (decisión de Alberto) | T-33 (evaluación de diferencias visuales), **T-58** (logotipo vertical en los entregables) |
| Visual, conservado con justificación | T-12 (solución técnica; revisar al actualizar rappasoft), T-31 (decisión visual aprobada), T-56 (propuestas de Stitch sin función) |
| Mejora opcional futura | T-32 (zoom propio de la vista previa; no es un defecto visual pendiente) |

**Decisiones de Alberto sobre el cierre de la 7.0 (17/12/2026).** Registradas antes de su validación visual; quedan definitivas con el cierre del mismo día. No cambian código.

| Tema | Decisión |
|---|---|
| T-12 | Conservar como solución técnica justificada. Revisar cuando se actualice rappasoft |
| T-31 | Conservar como decisión visual aprobada |
| T-32 | Mejora opcional futura, no defecto visual pendiente |
| T-35 | A la 8.0 como mejora de baja prioridad (miniaturas y transparencia) |
| Cierre visual | Ninguno de los cuatro lo bloquea |
| Favicon y C2PA | No se eliminan los metadatos C2PA de `public/favicon.svg` en el equipo. La adaptación de `IdentidadVisualTest` pasa a la 8.0 (abajo). No se implementa todavía |
| Scripts de navegador anteriores | Registrados abajo; se atienden en la 8.0. No se corrigen todavía |

**8.0: adaptación de `IdentidadVisualTest` al favicon con metadatos de procedencia (decisión de Alberto, 17/12/2026, sin implementar).** Hoy `test_los_recursos_del_icono_existen_y_son_locales` busca el texto `http://` y `https://` en el SVG; falla en el equipo porque la copia agregó `xmlns:c2pa="http://c2pa.org/manifest"` y un bloque `<metadata>` (identificadores, no peticiones; el dibujo es el mismo). La comprobación futura deberá:

1. Analizar el SVG como XML de manera segura.
2. Deshabilitar el acceso a red y la expansión de entidades externas (rechazar `<!DOCTYPE>` y `<!ENTITY>`).
3. Rechazar elementos, atributos y referencias activas no autorizados (por ejemplo `<script>`, `<foreignObject>`, `<image>`, atributos `on*`, `href`/`xlink:href`/`src`/`url(…)` externos, `@import`).
4. Preferir una lista explícita de elementos y atributos permitidos.
5. Conservar los metadatos de procedencia.
6. Comprobar la identidad gráfica respecto al símbolo aprobado (título, rectángulo, trazo del libro y colores de marca).
7. Evaluar un límite razonable de tamaño.

**Orden obligatorio:** la validación de seguridad se aplica al archivo completo, metadatos incluidos, **antes** de excluir los metadatos de la comparación visual.

**8.0: scripts de navegador de fases anteriores (registro del 17/12/2026, sin corregir).** Ejecutados en la 7.0 sobre el código de la 7.0 y sobre el código original sin cambios (`c7ref`), con la base de la 7.0. Resultados iguales en los dos códigos: nada de esta tabla lo causó la 7.0.

| Script | Resultado | Clasificación | Detalle |
|---|---|---|---|
| `acceso675` recorridos | 62 / 66 | Pruebas aprobadas | 62 comprobaciones aprobadas en los dos códigos |
| `acceso675` recorridos: «orden de tabulación del formulario» (claro y oscuro) | 2 fallos | Fallo preexistente · problema del arnés | El arnés espera el orden anterior a la 6.7.7 y no contempla los dos enlaces de marca. Orden actual: campos del formulario, «Iniciar sesión», «Volver al inicio», marca, tema y vuelta al correo. Al consolidar, confirmar que ese orden (marca y tema, arriba en pantalla, después del formulario) es el deseado |
| `acceso675` recorridos: «Límite de intentos (5 por minuto)» | 1 fallo | Fallo preexistente · problema del arnés (probable), por confirmar | El arnés hace 5 intentos y espera el bloqueo; el limitador (`Limit::perMinute(5)`) permite 5 y bloquea el sexto. La suite PHPUnit no tiene una prueba del límite de inicio de sesión (sí del de recuperación): confirmarlo con una prueba en la 8.0 |
| `acceso675` recorridos: «Sin animaciones; decoración aria-hidden sin enfocables» | 1 fallo | Fallo preexistente · posible defecto real pendiente de investigación (menor) | Con movimiento reducido, el campo de correo con enfoque automático hace una transición de 0,12 s (borde, sombra y fondo) al cargar; la decoración `aria-hidden` no tiene enfocables. Decidir si una transición de color cuenta como movimiento o si el arnés es demasiado estricto |
| `acceso675` matriz | Se detiene en el mismo paso | Prueba incompleta · problema de selectores | `main form button[type=submit]` no existe en una de las pantallas recorridas (`scrollIntoView` sobre nulo) |
| `perfil676` funcional | 10 aprobadas, 2 fallos, se detiene | Prueba incompleta · problema de selectores y de datos de referencia | «Sin guardar» aparece dos veces (modo estricto de Playwright); fallan «Nombre vacío: error de validación» y «Campo con error marcado aria-invalid» antes de detenerse; usa cuentas de su base anterior |
| `perfil676` avatares | 4 aprobadas, 9 fallos | Prueba incompleta · problema de datos de referencia | Busca personas de la base de la 6.7.6 (`maria.nunez`, `ana`, `nandu`, `foto.perdida`) que no existen en la base de la 7.0, y la lista de iniciales de Usuarios de esa base |
| `perfil676` matriz | 20 aprobadas, se detiene por tiempo | Prueba incompleta · problema de selectores | Espera `nav[aria-label=Secciones] a[href="#informacion"]`, que no está visible en el paso donde se detiene |
| `identidad677` (versión adjunta) | 39 / 39 y 26 / 26 | Pruebas aprobadas · problema del arnés corregido | Necesitó los mismos tres ajustes del arnés hechos en la 6.7.7 |

En la 7.0 los sustituyeron `perfil70` (25 / 25), `capas70` (33 / 33), `logos70` (32 / 32), `lanzador70` (3 / 3) y la suite PHPUnit. **Durante la 8.0** se evaluará consolidarlos para no depender de bases antiguas, cuentas concretas ni estados temporales (por ejemplo, crear sus datos con un fixture propio y elegir elementos por rol y nombre accesible).

### Cierre del rediseño visual (17/12/2026)

**Alberto validó visualmente la 7.0 en su equipo y autorizó formalmente su cierre. Con ella da por concluida y aprobada la
etapa completa de rediseño visual de Doc’s Studio (fases 6.0 a 7.0).**

| Se cierra | Estado |
|---|---|
| Fase 7.0 | ✔ Validada visualmente y aprobada por Alberto (17/12/2026) |
| Rediseño visual | ✔ Concluido |
| Design System | **Editorial Sand — Professional Content Studio**, definitivo para el portal (DESIGN_SYSTEM §15 y §16) |
| Identidad del producto | **Doc’s Studio**, oficial (R-79, DESIGN_SYSTEM §8.11) |
| Componentes, tokens y reglas | Consolidados (DESIGN_SYSTEM, REGLAS) |
| Excepciones visuales | Aceptadas: T-12 (solución técnica), T-31 (decisión visual), las de DESIGN_SYSTEM §15.13 y los metadatos C2PA del favicon. T-32 es mejora opcional futura; T-35 pasa a la 8.0 (baja prioridad) |
| Pendientes funcionales | Trasladados a 8.0, 8.1, 8.2 y a la preparación del despliegue (inventario consolidado, abajo) |

**El cierre es solo visual.** No valida lo funcional. Siguen pendientes, entre otros:
- las pruebas locales de XAMPP y los scripts de PowerShell (P-01);
- la validación funcional de la autenticación de la 6.7.5.1 (P-02);
- los hallazgos funcionales del inventario;
- todo lo de producción (INSTALACION §7).

El sistema **no** está autorizado para producción.

**Se conservan como definitivos:**
- la identidad visual, la paleta Editorial Sand, los temas claro y oscuro, la tipografía y la iconografía;
- el App Shell, los componentes reutilizables y las distribuciones responsivas;
- la independencia del motor documental;
- las reglas permanentes de implementación.

**Protección del diseño aprobado** (R-81): Editorial Sand es la referencia visual definitiva de las fases siguientes. No
se inician rediseños generales. Un cambio sustancial de la identidad o del Design System necesita la autorización
expresa de Alberto.

**Integridad documental: 189 frente a 357 páginas.**
- Las **189** páginas (6.7.3.1a a 6.7.7) salen de la base de referencia de la 6.7.3.1a. Esa base se perdió con el
  contenedor anterior.
- Las **357** páginas de la 7.0 salen de otra base ficticia, rehecha al inicio de la fase.
- Dentro de la 7.0, «antes» y «después» usaron **exactamente los mismos datos**: la misma base y los mismos logotipos;
  «antes» con el código original sin cambios. Resultado: 21 / 21 HTML idénticos byte a byte y 357 / 357 páginas PDF
  iguales píxel a píxel.
- **No se declara equivalencia entre las dos referencias:** no hay comparación directa entre la base de 189 y la de
  357. La continuidad entre fases se apoya en que el motor documental, sus vistas y sus servicios no cambiaron en la
  7.0, y en la comparación dentro de cada base. Una base de referencia permanente queda propuesta para la 8.0 (P-06).

### Inventario consolidado de pendientes (cierre del rediseño visual, 17/12/2026)

**Base.** Reúne todo lo que sigue abierto al cerrar el rediseño visual: los hallazgos `T-` de la tabla de arriba y los
pendientes de proceso de PROGRESO e INSTALACION (§5.16 y §7). Las descripciones completas e históricas **siguen en sus
filas** y no se modifican; aquí van resumidas.

**Identificadores.**
- `T-01` a `T-64`: los de siempre, sin cambios.
- `T-65` a `T-68`: nuevos, para los cuatro hallazgos registrados al cerrar la 7.0 (17/12/2026). Antes no tenían
  identificador. Su fila está en la tabla de hallazgos.
- `P-01` a `P-21`: tareas pendientes que no son hallazgos (validaciones, configuración de servidor, procedimientos).
  Prefijo nuevo, sin coincidencias con los existentes (`T-`, `D-`, `R-`).

**Prioridad:** alta, media-alta, media, baja. **Riesgo:** qué puede pasar si no se atiende.

**Fuera del inventario** (cerrados o aceptados):
- Resueltos: T-04, T-09 a T-11, T-13 a T-16, T-18, T-24, T-26 a T-29, T-34, T-36, T-37, T-41, T-43 a T-47, T-50 a T-55,
  T-57, T-59, T-61, T-63 y T-64.
- Aceptado como decisión visual: T-31.
- Riesgos permanentes del rediseño: T-01 a T-03 y T-06 a T-08 (T-05 se resolvió en la 6.4). Siguen vigentes como
  reglas (R-08, R-20, R-22 y R-43, entre otras), no como tareas.

Ningún punto de este inventario se da por resuelto por figurar aquí. Cada corrección necesita la autorización expresa
de Alberto (R-44).

#### Fase 8.0: estabilidad funcional

| ID | Descripción | Origen | Estado actual | Prioridad | Dependencias | Riesgo | Propuesta de resolución | Pruebas necesarias | Fase recomendada |
|---|---|---|---|---|---|---|---|---|---|
| P-01 | Pruebas locales en XAMPP: SQLite (PHP 8.5.12) y MariaDB 10.4.32 (`crea_contenido_pruebas`), y validación de los scripts de PowerShell (procedimientos 1 y 2, R-77) | 6.7.5.1 | Procedimientos entregados; **no ejecutados** | Alta | Alberto los ejecuta en su equipo | Diferencias de motor o de PHP 8.5 no vistas en el entorno aislado | Ejecutar los procedimientos de INSTALACION §5.16 y anotar los resultados en la matriz de validación | Suite completa en los dos motores; verificador de aislamiento; scripts de PowerShell | 8.0 (primero: es la base del resto) |
| P-02 | Validación funcional de la seguridad de autenticación: mensaje neutro (T-60a), límites (T-60b), sin 500 con correo rechazado (T-61) | 6.7.5.1 | Resuelto en el entorno aislado; **sin validación funcional de Alberto** | Alta | P-01 | Que el comportamiento en XAMPP difiera del aislado | Repetir los recorridos de recuperación con cuentas de prueba propias | `RecuperacionSeguraTest`; recorrido manual de recuperación y restablecimiento | 8.0 |
| P-03 | Reproducción histórica exacta de la actualización a Super Admin (árbol completo de `a2c5d1a`) | 6.7.1.1 / 6.7.2 | Pendiente | Media | P-01 | Que la actualización de una instalación anterior no deje la cuenta como se describe | Restaurar una copia con el árbol de `a2c5d1a` y aplicar INSTALACION §2 paso a paso | `actualiza6751.py` o equivalente; comprobación de roles y de la cuenta | 8.0 |
| P-04 | Fallos del correo sin 500 en la invitación, el correo de prueba y otros flujos administrativos | 6.7.5.1 (INSTALACION §5.15) | Pendiente; la recuperación ya está resuelta (T-61) | Media-alta | P-01 | Un servidor SMTP que rechaza deja a la persona ante un error del servidor | Revisar cada envío administrativo con el mismo tratamiento que la recuperación | Pruebas de cada flujo con SMTP que rechaza y servidor inaccesible (servidor controlado) | 8.0 (los de notificaciones, 8.2) |
| P-05 | SQLite en archivo con caché en base: «database is locked» con peticiones simultáneas (las 4 comprobaciones HTTP de la 6.7.5.1) | 6.7.5.1 | Registrado, sin corregir | Baja (producción usa MariaDB) | P-01 | Solo en desarrollo con esa combinación | Documentar la combinación no admitida o definir `busy_timeout`; decidir con P-01 | Las 4 comprobaciones HTTP en SQLite en archivo | 8.0 |
| P-06 | Base de referencia permanente para la integridad documental (los 42 entregables) | Cierre 7.0 | Propuesta. Las bases de 189 páginas (6.7.3.1a) y de 357 (7.0) vivían en contenedores temporales | Media | Ninguna | Comparaciones entre fases con datos distintos; no se puede declarar equivalencia entre referencias diferentes | Guardar con el proyecto un generador de datos ficticios versionado y su juego «antes» | Generar dos veces y comparar HTML byte a byte y PDF píxel a píxel | 8.0 |
| T-62 | Correos con mayúsculas: Fortify los compara en minúsculas, pero el formulario de usuarios los guarda tal cual; en SQLite o PostgreSQL la cuenta no puede entrar ni recuperar | 6.7.5.1 (preexistente) | Sin corregir; planificado para la 8.0 | Media | P-01; migración de datos (autorización) | Cuentas inaccesibles al cambiar de motor | Guardar en minúsculas y normalizar las existentes, comprobando duplicados | Alta y edición con mayúsculas, login y recuperación en SQLite y MariaDB, migración con duplicados | 8.0 |
| T-30 | Ctrl + Z y Ctrl + Y no deshacen ni rehacen las inserciones de las herramientas del editor | 6.6.3 (preexistente) | Diagnosticado, propuesta probada en memoria, sin implementar | Media-alta | Ninguna | Pérdida de trabajo al no poder deshacer | `execCommand('insertText')` con `setRangeText` de respaldo (ver su fila) | Prueba nueva de deshacer y rehacer; repetir `herr663`, `cap665`, `nota666` y T-29 | 8.0 |
| T-49 | «Copiar enlace» de Cómo escribir y de construcciones no comprueban el resultado: en HTTP con nombre distinto de `localhost` no copian ni avisan | 6.6.8.3 (preexistente) | Sin corregir (se sacó de la 7.0) | Media | Ninguna | La persona cree que copió y no copió | Usar `window.copiarTexto()` (R-62) | Navegador en HTTP con nombre de equipo y en HTTPS | 8.0 |
| T-17 | El orden de las páginas sin categoría no se guarda (el servidor busca `category_id = 0`) | 6.5.4.9 (preexistente) | Investigado, sin corregir | Media | Ninguna | Reordenar parece funcionar y se pierde sin aviso | Identificar la sección de la lista suelta y comprobar que es del proyecto (ver su fila) | Reordenar páginas sueltas; autorización del padre; T-16 y T-18 sin regresión | 8.0 |
| T-23 | No hay reordenamiento con teclado en la estructura: las asas no se enfocan | 6.5.4 | Sin corregir | Media | T-17 (mismo componente) | Barrera de accesibilidad (WCAG 2.1.1) | Asas enfocables con mover arriba y abajo por teclado y anuncio del cambio | Teclado de principio a fin; axe; lector de pantalla | 8.0 |
| T-38 | Un archivo con nombre muy largo (~180 caracteres o más) da error del servidor al subirlo | 6.6.6.1 (preexistente) | Sin corregir | Media-baja | Ninguna | Error 500 en vez de un aviso | Validar la longitud del nombre antes de la subida o acortar el temporal | Subida con 180, 250 y 255 caracteres en cada mecanismo de carga | 8.0 |
| T-22 | En «Traer páginas», el contador de páginas elegidas se actualiza con la siguiente petición | 6.5.4 | Sin corregir | Baja | Ninguna | Confusión menor | Contar en el navegador o con `wire:model.live` | Navegador: elegir y quitar páginas | 8.0 |
| T-25 | En Cómo escribir, al elegir el último apartado el índice marca el anterior | 6.5.6 (preexistente) | Sin corregir | Baja | Ninguna | Confusión menor | Activar el último apartado al llegar al final del desplazamiento | Navegador a varias alturas de ventana | 8.0 |
| T-39 | Importar desde Word declara 60 MB, pero el límite efectivo es 12 MB | 6.6.6.1 | **Decisión pendiente de Alberto**; el aviso ya dice 12 MB | Baja | Decisión de Alberto | Ninguno hoy (el aviso es correcto) | Conservar 12 MB o subir el límite temporal de Livewire a 60 MB | Importación de 11, 13 y 59 MB | 8.0 |
| T-35 | Las miniaturas de Capturas se guardan como JPG: una imagen con transparencia se ve sobre blanco | 6.6.5 | Decisión de Alberto (17/12/2026): mejora de baja prioridad | Baja | Ninguna | Solo visual en la rejilla; el original y el documento no cambian | Miniaturas en PNG o WebP cuando el original tiene transparencia | Subida de PNG con y sin transparencia; tamaño de las miniaturas | 8.0 |
| T-65 | El límite de inicio de sesión (5 por minuto) no tiene prueba automática. El arnés de la 6.7.5 espera el bloqueo en el quinto intento y el limitador bloquea el sexto (como dice INSTALACION §7) | Cierre 7.0 (preexistente) | Registrado, sin corregir | Media | Ninguna | Un cambio futuro del límite pasaría sin detectarse | Prueba PHPUnit del limitador `login`; corregir el arnés al consolidarlo (T-68) | Cinco intentos permitidos y el sexto bloqueado; clave por correo e IP | 8.0 |
| T-66 | Con movimiento reducido, el campo de correo con enfoque automático hace una transición de 0,12 s (borde, sombra y fondo) al cargar el acceso | Cierre 7.0 (preexistente) | Registrado, sin investigar | Baja | Ninguna | Posible incumplimiento menor de la preferencia de movimiento reducido | Decidir si una transición de color cuenta como movimiento; si cuenta, anular transiciones con `prefers-reduced-motion` | Navegador con movimiento reducido; `document.getAnimations()` | 8.0 |
| T-67 | `IdentidadVisualTest::test_los_recursos_del_icono_existen_y_son_locales` falla en el equipo: el favicon conserva metadatos C2PA y la prueba busca el texto `http://` | Cierre 7.0 | Decisión de Alberto (17/12/2026): **no se quitan los metadatos**; la prueba se adapta en la 8.0 | Media | Ninguna | La suite del equipo no queda en verde; una comprobación por texto no detecta, por ejemplo, un `<script>` sin URL | Requisitos de PLAN («8.0: adaptación de `IdentidadVisualTest`»): XML seguro, sin red ni entidades externas, lista de permitidos, procedencia conservada, identidad del símbolo, límite de tamaño. La seguridad se valida sobre el archivo completo antes de excluir los metadatos | SVG limpio y con C2PA aprobados; SVG con `<script>`, `on*`, `href` externo, `<!ENTITY>` o símbolo alterado rechazados | 8.0 |
| T-68 | Los scripts de navegador de fases anteriores (`acceso675`, `perfil676`) dependen de bases antiguas, cuentas concretas y selectores frágiles; varios no se completan (clasificación en PLAN, 17/12/2026) | Cierre 7.0 | Registrado, sin corregir | Media | P-06 | Pérdida de cobertura de regresión del acceso y de Perfil | Consolidarlos con datos propios y selectores por rol y nombre accesible; incorporar `perfil70`, `capas70`, `logos70` y `lanzador70` | Los scripts consolidados completos en código original y nuevo | 8.0 |

#### Fase 8.1: construcciones, concurrencia, colas y workers

| ID | Descripción | Origen | Estado actual | Prioridad | Dependencias | Riesgo | Propuesta de resolución | Pruebas necesarias | Fase recomendada |
|---|---|---|---|---|---|---|---|---|---|
| T-21 | Dos construcciones del mismo proyecto y formato en el mismo segundo comparten nombre de archivo; al podar las antiguas se borra el archivo compartido | 6.5.5 (preexistente) | Observado, causa probable, sin corregir | **Alta** (decisión de Alberto) | Ninguna | **Pérdida de entregables** | Nombre de archivo único por construcción | Construcciones en ráfaga y simultáneas; poda; ningún archivo faltante | 8.1 (primero) |
| T-20 | Una construcción dada por perdida («Falló») sigue en la cola y, si se enciende el worker, queda «Lista» | 6.5.5 (preexistente) | Sin corregir | Media | T-21 | Estado contradictorio; avisos falsos cuando exista T-48 | Retirar o ignorar su trabajo en la cola | Worker apagado, vigilante, worker encendido | 8.1 |
| T-19 | La tabla de construcciones nunca dice «Archivo depurado» (`purged_at` no se consulta) | 6.5.5 (preexistente) | Sin corregir | Baja-media | Ninguna | Estado mal informado | Añadir `purged_at` a la consulta | Construcción depurada frente a archivo borrado | 8.1 |
| T-60c | Canal de tiempos de la recuperación: el hash del token y el SMTP síncrono delatan si la cuenta existe | 6.7.5.1 | Medido, sin corregir | Media (seguridad) | Worker y colas definitivos (P-07) | Enumeración de cuentas por tiempos | Enviar el correo fuera de la respuesta (cola o `defer()` con PHP-FPM) | Medición de tiempos con n ≥ 40 en los cinco casos | 8.1 |
| P-07 | Configuración definitiva del worker y de `retry_after` (hoy 90 s frente a 1 800 s del paquete) | 6.6.8.3 (INSTALACION §5.6) | Configuración no definitiva | Media | T-21, T-20 | Reintentos de trabajos largos que aún corren | Fijar `retry_after` mayor que el tiempo límite más largo y documentar el worker | Construcción larga con el worker; reinicio de la cola | 8.1 |

#### Fase 8.2: notificaciones y comunicaciones

| ID | Descripción | Origen | Estado actual | Prioridad | Dependencias | Riesgo | Propuesta de resolución | Pruebas necesarias | Fase recomendada |
|---|---|---|---|---|---|---|---|---|---|
| T-48 | Notificaciones de construcciones: hoy la campana solo avisa de un documento terminado y nunca a quien lo pidió | 6.6.8.3 | **Concepto aprobado** (05/12/2026), sin implementar | Media | 8.1 completa (T-19, T-20, T-21) | Información falsa o ausente sobre los procesos | «Procesos activos» en vivo y «Actividad reciente» por construcción y persona (DESIGN_SYSTEM §8.9) | Cada estado, permisos por rol, sin duplicados, T-20 | 8.2 |
| P-08 | Avisos administrativos y fallos de correo asociados a las notificaciones | 6.7.5.1 (INSTALACION §5.15) | Pendiente | Media | T-48, P-04 | Fallos de correo silenciosos o con error del servidor | Mismo tratamiento que P-04 para los avisos | Avisos con SMTP que rechaza e inaccesible | 8.2 |

#### Preparación del despliegue

| ID | Descripción | Origen | Estado actual | Prioridad | Dependencias | Riesgo | Propuesta de resolución | Pruebas necesarias | Fase recomendada |
|---|---|---|---|---|---|---|---|---|---|
| P-09 | `trustProxies` si producción usa proxy inverso | 6.7.5.1 | Pendiente | Alta si hay proxy | Infraestructura | Límites por IP y URL mal calculados | Configurar los proxies de confianza según el servidor | Límites por IP y URL `https` detrás del proxy | Despliegue |
| P-10 | HTTPS y cookies seguras | INSTALACION §5.4 | Propuesto | Alta | Certificado | Credenciales en claro | Certificado, redirección, `APP_URL` con `https://`, `SESSION_SECURE_COOKIE` | Lista de control de INSTALACION §7 | Despliegue |
| P-11 | Entrada de cron para `schedule:run` | INSTALACION §5.7 | Tareas implementadas; cron pendiente | Media | Servidor | Las tareas programadas no corren | Entrada de cron del usuario del servidor web | `schedule:list` y una ejecución | Despliegue |
| P-12 | Respaldos y restauración probados | INSTALACION §5.8 | Propuesto, sin probar | Alta | Servidor | Pérdida de datos sin recuperación | Procedimiento de §5.8 con `APP_KEY` aparte | Restauración completa en un servidor de prueba | Despliegue |
| P-13 | Protección de `/storage` en el Apache de producción | INSTALACION §5.3 | Verificado en XAMPP y en el aislado | Alta | Servidor | Ejecución de archivos subidos | Aplicar `.htaccess` y comprobar | `.php` → 403; imagen → 200 con `nosniff` | Despliegue |
| P-14 | Correo con el servidor SMTP real: certificado, recepción, R-73 y R-74 y el criterio de aceptación J.5 | 6.7.3.1 | Verificado contra el servidor controlado | Alta | Servidor SMTP real | Correo que no llega o sin cifrado | Lista de «Correo seguro» de INSTALACION §7 | Prueba de envío, invitación y recuperación recibidas; registros sin tokens | Despliegue |
| P-15 | Comprobar Welcome y las pantallas de acceso tras el primer despliegue | 6.7.4 / 6.7.5 | Pendiente | Media | Primer despliegue | Diferencias de servidor (caché, `public/build`) | Lista de control de INSTALACION §7 | La misma lista | Despliegue |
| P-16 | Versiones definitivas de producción y compatibilidad de infraestructura | INSTALACION §1.1 | Pendiente | Alta | Servidor | Incompatibilidades al instalar | Fijar versiones (PHP, MariaDB 10.6+ o MySQL 8.0+) | Instalación nueva completa | Despliegue |
| P-17 | Procedimiento de rotación de `APP_KEY` probado | INSTALACION §5.9 | Propuesto | Media | Entorno de pruebas | Credenciales cifradas ilegibles tras la rotación | Probar `APP_PREVIOUS_KEYS` | Rotación con credenciales SMTP guardadas | Despliegue |
| P-18 | `deploy.sh` | INSTALACION §6 | Requisitos documentados | Alta | Todo lo anterior | Despliegues manuales inconsistentes | Script según los requisitos de §6 | Ejecución en servidor de prueba | Despliegue (al final) |
| P-19 | Repetir la matriz SMTP local tras actualizar Laravel o Symfony Mailer | 6.7.3.1 | Recurrente | Media | Cada actualización | Regresión de la seguridad del correo | Ejecutar la matriz | 21 casos SMTP | Cada actualización |
| T-40 | Avisos de seguridad de Laravel 12.64 y Livewire 3.8.2: ninguno aplica a la configuración actual | 6.6.6.1 | Revisado, sin actualizar | Media | Autorización; P-19 | Quedar atrás en correcciones de seguridad | Actualizar en una fase de mantenimiento antes del despliegue | Suite completa, P-19 y T-12 | Despliegue (mantenimiento) |
| T-12 | Estilos de rappasoft acotados a `.ui-tabla`, apoyados en el marcado de la 3.7.3 | 6.3 | Decisión de Alberto (17/12/2026): solución técnica aceptada | Baja | Actualización de rappasoft | Tablas mal pintadas tras actualizar el paquete | Revisar los atributos de la tabla de «Vistas de rappasoft publicadas» (PROGRESO) | Galería de tablas en claro y oscuro | Al actualizar rappasoft |

#### Mejoras opcionales futuras

| ID | Descripción | Origen | Estado actual | Prioridad | Dependencias | Riesgo | Propuesta de resolución | Pruebas necesarias | Fase recomendada |
|---|---|---|---|---|---|---|---|---|---|
| T-32 | Escala o zoom propio de la vista previa del editor | 6.6.4.1 | Decisión de Alberto (17/12/2026): mejora opcional, no defecto | Baja | Decisión de Alberto | Ninguno hoy | Evaluar sin crear un segundo mecanismo de zoom | Vista previa a varios anchos y zoom del navegador | Sin fase |
| T-42 | Asistente de importación en tres pasos | 6.6.6.1 | Propuesta | Baja | Ninguna | Ninguno | Ver la evaluación de viabilidad en PROGRESO | Importaciones reales con estructura variada | Sin fase |
| T-56 | Propuestas de Stitch sin función: «Estado del sistema», «Almacenamiento», «Preferencias de documentos» | 6.7.3 | «Estado del sistema» a evaluar después de 8.1 y 8.2 | Baja | 8.1 y 8.2 | Indicadores simulados si se adelanta | Implementar solo con datos reales del worker y la cola | Estados reales del worker | Después de 8.2 |
| T-33 | Diferencias visuales entre el PDF (hoja de impresión) y el HTML de cada estilo | 6.6.4.1 | Evaluación documental, sin autorización | Baja | Autorización expresa (motor documental) | Ninguno funcional | Evaluación independiente | Comparación de los 42 entregables (P-06) | Documental (decisión de Alberto) |
| T-58 | Un logotipo vertical se lee pequeño en la cabecera de los entregables | 6.7.3.1 | Sin corregir; mientras tanto, versión horizontal (INSTALACION §5.12) | Baja | Autorización expresa (estilos documentales) | Logotipo poco legible en pantalla | Altura mayor para proporciones verticales o logotipo horizontal alternativo | 42 entregables con logotipos horizontal y vertical | Documental (decisión de Alberto) |
| P-20 | Comando de consola para retirar el 2FA de una cuenta | INSTALACION §4.6 | Propuesto | Baja | Autorización | Hoy se hace editando la base a mano | Comando `artisan` con confirmación y registro | Cuenta con 2FA, sin códigos | Sin fase |
| P-21 | Densidad de las tarjetas de Capturas | 6.6.5 | Evaluación prevista para la 7.0 que no se registró aparte; la vista quedó aprobada con el cierre visual | Baja | Ninguna | Ninguno | Evaluar solo si Alberto lo pide | Galería de Capturas a varios anchos | Sin fase |

**Orden sugerido para la 8.0:**
1. P-01, P-02 y P-06 (la base para validar todo lo demás).
2. T-67, T-65 y T-68 (pruebas confiables).
3. T-30, P-04 y T-62.
4. El resto, por prioridad.

La 8.1 empieza por T-21.

### Fase 8.0: estabilidad y correcciones funcionales (propuesta)

**Registrada como propuesta por decisión de Alberto (01/12/2026). No iniciada.** El rediseño ya está cerrado (17/12/2026); la 8.0 empieza solo con autorización expresa. **El inventario vigente es el consolidado del 17/12/2026 (fase 7)**; las listas de abajo se conservan como historial. Reúne los defectos funcionales encontrados durante el rediseño que quedaron documentados sin corregir:

- **T-21 (prioridad alta):** colisión de nombre de archivo de dos construcciones en el mismo segundo y borrado al podar.
- T-17: el orden de las páginas sin categoría no se guarda.
- T-19: la tabla de construcciones no distingue «Archivo depurado».
- T-20: una construcción dada por perdida se construye después.
- T-22: contador diferido en «Traer páginas».
- T-23 y T-26: teclado y foco (reordenar con teclado; foco del panel de Cómo escribir).
- T-25: apartado activo del último apartado de Cómo escribir.
- ~~T-29~~: resuelto en la 6.6.8.2.
- ~~T-46~~: resuelto en la 6.6.8.3.
- **T-30 (prioridad media-alta):** deshacer y rehacer no alcanzan a las inserciones de las herramientas.
- T-13: foco de los modales abiertos por evento (propuesta en la 6.6.8.2; también puede ir a la 7.0).
- T-47: un Esc que cierra dos capas.

**Reorganización de pendientes (decisión de Alberto, 15/12/2026).** Se conservan todos los hallazgos y su historial; ninguno se marca como resuelto por moverse. Prioridad inmediata: 6.7.6 → 6.7.7 → 7.0; después, la estabilidad funcional. Los hallazgos funcionales nuevos de esas fases se registran y esperan. Un problema crítico de seguridad, de pérdida de información o que impida seguir con el rediseño se informa y se pide autorización antes de ampliar el alcance.

- **8.0 Estabilidad funcional:** pruebas locales de SQLite y de MariaDB en XAMPP (procedimientos de la 6.7.5.1, R-77) y validación de los scripts de PowerShell; validación funcional pendiente de la 6.7.5.1; T-62 y revisión de la normalización de correos; reproducción histórica exacta de la actualización a Super Admin (árbol completo de `a2c5d1a`); fallos de correo en invitaciones y otros flujos administrativos; las 4 comprobaciones HTTP de SQLite en archivo (bloqueos del motor, 6.7.5.1) siguen registradas sin ocultarse; los demás hallazgos funcionales de esta lista (T-17 a T-30, T-47…).
- **8.1 Construcciones, colas y workers:** T-60c (enumeración por tiempos) y evaluación del envío asíncrono de la recuperación; construcciones simultáneas, concurrencia, colas, workers, reintentos, trabajos fallidos y tiempos de ejecución; T-19, T-20, T-21 (tabla de abajo).
- **8.2 Notificaciones:** sistema de notificaciones (T-48), avisos administrativos, fallos de correo de las notificaciones y hallazgos asociados.
- **Preparación del despliegue:** configuración de proxies (`trustProxies`), versiones definitivas de producción, compatibilidad de infraestructura, validación de requisitos, respaldos, restauración y seguridad de producción (INSTALACION, secciones 6 y 7).

Cada corrección seguirá la regla R-44: autorización expresa, reproducción antes y después, corrección mínima.

**Subfases propuestas en la 6.6.8.3 (orden por dependencia, cada una con su autorización):**

| Subfase | Alcance | Por qué en este orden |
|---|---|---|
| 8.1 Correcciones del motor de construcción | T-21 (nombre de archivo único por construcción), T-20 (no construir lo que ya se dio por perdido: el job ya lo comprueba; falta retirar o ignorar su trabajo en la cola), T-19 (`purged_at` en la tabla) y, si Alberto lo decide, `retry_after` de la cola mayor que el tiempo límite más largo (hoy 90 s por omisión frente a 1 800 s del paquete) | Las notificaciones informan de estos estados: si el motor pierde archivos o cambia de «Falló» a «Lista» a destiempo, el aviso diría algo falso |
| 8.2 Notificaciones de construcciones (T-48) | Grupos «Procesos activos» y «Actividad reciente» en la campana según el concepto aprobado (DESIGN_SYSTEM §8.9). Activos calculados en vivo desde `builds` con los permisos de `BuildPolicy`; finales como un aviso por construcción y persona, que se actualiza en vez de duplicarse; consulta cada 15 s solo mientras haya procesos activos visibles (si no, la de siempre, cada 60 s). Sin porcentajes, sin arrancar workers desde la web, sin cambiar estados para avisar. Pruebas: cada estado, permisos por rol, duplicados, T-20 (de «Falló» a «Lista») | Depende de 8.1. Toca `Avisador`, los dos jobs (avisar al terminar o fallar), `Notificaciones` y su vista; quizá un índice `(status, updated_at)` en `builds` (migración, a autorizar) |

## Estimación

En sesiones de trabajo. Es orientativa.

| Fase | Sesiones |
|---|---|
| 6.1 | 1 (con Alberto) |
| 6.2 | 1 |
| 6.3 | 2 |
| 6.4 | 1 |
| 6.5 | 4–5 |
| 6.6 | 2 |
| 6.7 | 2–3 |
| 7 | 1–2 |

## Punto de partida recomendado

**Siguiente:** la fase 6.5, cuando Alberto valide la 6.4. Las recomendaciones para empezarla están en `PROGRESO.md`, en la sesión 6.4 del 29/11.
