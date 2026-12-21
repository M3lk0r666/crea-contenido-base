# Guía de pruebas de Doc’s Studio

> Documento permanente (fase 8.0.1, 17/12/2026). Explica qué pruebas existen, cómo se ejecutan, qué datos usan y cómo
> se interpretan. Se mantiene al día en cada fase que toque pruebas (R-70, R-82).
>
> **Leyenda de verificación.** ✔ = comando ejecutado en el entorno aislado de Claude (Linux, PHP 8.3.6, MariaDB
> 10.11.14) en la 8.0.1. ⏳ = procedimiento de Windows/XAMPP **pendiente de validar** (fase 8.0.2, P-01).

## 1. Tipos de pruebas

| Grupo | Dónde | Qué comprueba | Cuándo ejecutarlo |
|---|---|---|---|
| Suite PHPUnit (SQLite en memoria) | `tests/Feature`, `tests/Unit`, `phpunit.xml` | Reglas de negocio, permisos, autenticación, correo, construcción, identidad, favicon (T-67), límite de inicio de sesión (T-65) y la referencia documental (P-06) | Antes de entregar cualquier cambio de código |
| Suite crítica MariaDB | testsuite `Criticas` de `phpunit.mariadb.xml.dist` | Lo crítico con el motor de producción: acceso, recuperación, Super Admin, roles, usuarios, correo, aislamiento, límite de inicio de sesión con caché persistente, favicon | Antes de entregar cambios de autenticación, usuarios o base de datos; después de actualizar dependencias |
| Referencia documental | `tests/Feature/ReferenciaDocumentalTest.php` (grupo `referencia-documental`) | Que el motor documental produce exactamente los 42 entregables de `referencia-documental-v1` | Siempre (es parte de la suite); obligatoria si se toca algo cerca del motor o se actualizan dompdf, commonmark, GD o PHP |
| Comparación visual de PDF (opcional) | `tests/Herramientas/referencia_raster.py` | Las páginas PDF rasterizadas, píxel a píxel, con Poppler | Cuando la referencia o el motor estén en duda; requiere `pdftoppm` |
| Navegador | `tests/Navegador/` (Python + Playwright) | Comportamiento real en Chromium: autenticación, Perfil, identidad, capas, logotipos, construcciones, accesibilidad | Antes de cerrar una fase con cambios de interfaz o de autenticación |
| SMTP local | `tests/Feature/SeguridadSmtpLocalTest.php` (21 casos) | Seguridad del transporte de correo contra un servidor controlado | Solo con el servidor SMTP de pruebas (no existe en el repositorio; ver 9) |
| Procedimientos de XAMPP | `pruebas-locales/*.ps1` | Las suites anteriores en el equipo de Alberto | Fase 8.0.2 (P-01) ⏳ |

## 2. Aislamiento (R-77)

- **PHPUnit** nunca usa la base del portal. `tests/Soporte/VerificadorDeAislamiento.php` revisa, antes de tocar
  nada, a qué base apunta el proceso: solo admite SQLite `:memory:` o en la carpeta temporal / `storage/framework/testing`,
  y MariaDB/MySQL local con base `c3_…` o `crea_contenido_pruebas`. Si no, se detiene con código 70.
- **Navegador**: `tests/Navegador/preparar.php` solo crea su base dentro de `storage/framework/testing` o de la carpeta
  temporal, se niega con la configuración en caché, y el servidor de pruebas usa **su propio storage**
  (`LARAVEL_STORAGE_PATH`): logotipos, fotos, sesiones y vistas compiladas no tocan `storage/` del portal.
- La **referencia documental** usa discos falsos (`Storage::fake`) y una base en memoria.
- Ninguna prueba usa correo real (`MAIL_MAILER=array`) ni servicios externos.

Comprobar el aislamiento a mano: `PRUEBAS_MOSTRAR_ENTORNO=1 php vendor/bin/phpunit --filter VerificadorDeAislamientoTest` ✔
(imprime motor, base, caché, sesiones y colas, sin contraseñas).

## 3. Preparar el entorno

Requisitos comunes: PHP 8.2+ con `pdo_sqlite`, `gd`, `dom`, `xml`, `zip`, `mbstring`; `composer install` hecho; sin
configuración en caché (`php artisan config:clear`). Navegador, además: Python 3.10+ con `playwright` y su Chromium
(`pip install playwright` y `playwright install chromium`), y `npm run build` hecho. **Python y Playwright no son
dependencias del portal**: solo se necesitan para las pruebas de navegador y no se instalan solos.

Comprobaciones previas en Windows (solo lectura) ⏳:

```powershell
php -v
where.exe php
php -m
composer --version
node --version
npm --version
```

## 4. Comandos

Todos se ejecutan **desde la raíz del proyecto**.

| Comando | Propósito | Entorno | Efectos sobre la base | Resultado esperado | Precauciones | Verificado |
|---|---|---|---|---|---|---|
| `php vendor/bin/phpunit` | Suite completa con SQLite en memoria | `phpunit.xml` | Ninguno (memoria) | 754 pruebas: 723 aprobadas, 31 omitidas, 0 fallos, 3 632 aserciones (17/12/2026) | Sin config en caché | ✔ |
| `php vendor/bin/phpunit --filter LimiteDeInicioDeSesion` | T-65 | SQLite | Ninguno | 21 pruebas aprobadas (10 + 11) | — | ✔ |
| `php vendor/bin/phpunit --filter 'FaviconSeguroTest\|IdentidadVisualTest'` | T-67 | SQLite | Ninguno | Aprobadas, también con el favicon con C2PA | No tocar `public/favicon.svg` | ✔ |
| `php vendor/bin/phpunit --group referencia-documental` | P-06, solo la referencia | SQLite, discos falsos | Ninguno | 3 pruebas aprobadas en ~7 s | Necesita `gd` | ✔ |
| `DB_PASSWORD=… php vendor/bin/phpunit -c phpunit.mariadb.xml.dist --testsuite Criticas` | Crítica con MariaDB | Base `c3_*`/`crea_contenido_pruebas` | Crea y vacía tablas **solo** de la base de pruebas | 295 pruebas, 1 918 aserciones, 0 fallos (17/12/2026) | La contraseña solo en el proceso; nunca la base del portal | ✔ (Linux) |
| `powershell -ExecutionPolicy Bypass -File pruebas-locales\suite-sqlite.ps1` | Suite completa en XAMPP | SQLite en memoria | Ninguno | Informe en `storage\logs\pruebas-locales\` | — | ⏳ |
| `powershell -ExecutionPolicy Bypass -File pruebas-locales\criticas-mariadb.ps1` | Crítica en XAMPP | `crea_contenido_pruebas` | Solo esa base | Informe en `storage\logs\pruebas-locales\` | Pide la contraseña del usuario de pruebas | ⏳ |
| `python3 tests/Navegador/ejecutar.py` | Colección de navegador completa | Base y storage propios en `storage/framework/testing/navegador` | Solo esa carpeta (se rehace en cada ejecución) | Sin «fallido»; «conocido» cita su hallazgo | Puerto 8124 libre; Playwright instalado | ✔ |
| `python3 tests/Navegador/ejecutar.py --conjuntos perfil,capas` | Algunos conjuntos | Igual | Igual | Igual | — | ✔ |
| `python3 tests/Navegador/ejecutar.py --repeticiones 2` / `--orden inverso` | Repetibilidad e independencia del orden | Igual | Igual | Mismos resultados | — | ✔ |
| `NAVEGADOR_AXE=<ruta>/axe.min.js python3 tests/Navegador/ejecutar.py --conjuntos accesibilidad` | axe-core (parcial) | Igual | Igual | Sin infracciones fuera de las registradas | axe-core no es dependencia: sin la variable, el conjunto queda «omitido» | ✔ |
| `python3 tests/Herramientas/referencia_raster.py verificar <carpeta> tests/Fixtures/ReferenciaDocumental/referencia-documental-v1.raster.json` | PDF píxel a píxel | Poppler 24.02 | Ninguno | `diferencias: 0` (código 0) | Con otra versión de Poppler sale «no comparable» (código 3) | ✔ |

En Windows, `py` en lugar de `python3` y `$env:VARIABLE='valor'` para las variables de entorno ⏳.

## 5. Datos ficticios

- **Referencia documental**: `tests/Soporte/ReferenciaDocumental/DatosDeReferencia.php` (empresas «Aurora Datos
  Ficticios» y «Bosque Norte Ficticio», cliente «Cooperativa Ficticia del Valle», proyecto con 3 secciones, categorías,
  páginas con y sin categoría, un borrador, tablas, capturas con pasos, imagen con transparencia, notas de los 6 tipos
  usados, código, enlaces internos, externos y a un adjunto, variables, acentos, eñes y símbolos). Las imágenes se
  dibujan con GD en `ImagenesDeReferencia.php`: **no hay binarios** en el repositorio.
- **Navegador**: `tests/Navegador/preparar.php` crea la base desde cero con los sembradores de instalación (roles,
  ajustes, plantillas), los mismos datos de la referencia y cuentas ficticias `*@ejemplo.test` (administración,
  creador, perfil, límite, dos pasos con un secreto ficticio, provisional, vencida, foto perdida, «Ana», «Ñandú Öster»).
  La contraseña de esas cuentas solo existe en esa base de pruebas (`tests/Navegador/comun.py`).
- Nada depende de bases antiguas, cuentas personales ni contenedores anteriores.

## 6. Referencia documental permanente (P-06)

**Identificador:** `referencia-documental-v1` (versión de datos 1). **No** es una versión del producto.

| Pieza | Archivo |
|---|---|
| Datos | `tests/Soporte/ReferenciaDocumental/DatosDeReferencia.php`, `ImagenesDeReferencia.php` |
| Generador | `GeneradorDeReferencia.php` (usa el motor real, sin modificarlo) |
| Huellas | `HuellaDeHtml.php`, `HuellaDePdf.php`, `HuellaDeZip.php` |
| Manifiesto y comparador | `ManifiestoDeReferencia.php` |
| Manifiesto esperado | `tests/Fixtures/ReferenciaDocumental/referencia-documental-v1.json` (89 KB) |
| Huellas raster (opcional) | `tests/Fixtures/ReferenciaDocumental/referencia-documental-v1.raster.json` (22 KB, Poppler 24.02, 60 ppp) |
| Prueba | `tests/Feature/ReferenciaDocumentalTest.php` |

**Matriz:** 7 estilos × emisiones A (emisora 1, logotipo horizontal), B (emisora 2, logotipo vertical) y S (emisora 1
sin logotipo) × HTML autocontenido y PDF = **42 entregables** (21 HTML, 21 PDF, **294 páginas PDF**). Complementarios,
aparte: ZIP de HTML con carpeta y ZIP de Markdown (inventario y contenido de cada archivo, rutas válidas, recursos
presentes, sin archivos inesperados).

**Determinismo** (lo controla la prueba, no el motor): reloj fijo `2026-12-01 10:00:00` America/Mexico_City que avanza un
segundo por construcción (la ruta del archivo lleva la hora; ver T-21), identificadores y cadenas aleatorias en
secuencia, discos falsos, base en memoria. Lo que no se puede fijar desde la prueba:

- PDF: `/CreationDate`, `/ModDate` (reloj del sistema, dentro de dompdf) y `/ID`. Son metadatos: no se comparan.
- ZIP: la fecha interna de cada entrada. No se compara; sí el contenido.
- Codificación PNG (libpng/zlib) de las imágenes incrustadas: se comparan por **píxeles**.

**Cómo compara** (sin normalizaciones indiscriminadas):

- HTML: byte a byte cuando el entorno de herramientas es el de la referencia (PHP, dompdf, commonmark, GD, zlib,
  libxml); además, por partes: plantilla, datos, **cada página** (para decir cuál cambió), imágenes por píxeles, recursos
  externos (ninguno) y rutas sin incrustar (ninguna).
- PDF: número de páginas, tamaño de cada página, **flujo de dibujo de cada página** (para decir cuál cambió), fuentes y
  una huella normalizada de todo el contenido con los flujos descomprimidos (ignora solo `/Info`, `/ID` y `/Length`).
  Igual número de páginas no basta; distintos metadatos no son una diferencia.
- Raster (opcional): cada página rasterizada a 60 ppp, en PPM sin compresión. Solo con la misma versión de Poppler; con
  otra, «no comparable», sin ampliar tolerancias.

**Reproducibilidad (17/12/2026):** dos generaciones en procesos y carpetas independientes dieron manifiestos idénticos
(los 21 HTML idénticos byte a byte; los PDF idénticos salvo `/CreationDate`, `/ModDate` e `/ID`) y raster idéntico en
las 294 páginas. La comprobación negativa (`test_el_comparador_detecta_modificaciones_intencionadas`) altera copias de
resultados reales y confirma que se detectan: una letra en una página del HTML, el tamaño de una página del PDF, el PDF
de otra emisión, una entrada de ZIP cambiada o añadida, un entregable que falta y una página distinta; y que cambiar
solo los metadatos del PDF no cuenta como diferencia.

**Conservación:** en Git, solo texto (código, manifiesto y huellas raster, 111 KB). Los 44 archivos generados pesan
unos 6 MB (21 HTML que suman 4,4 MB y 21 PDF que suman 1,4 MB): **no se versionan**. Ventaja: el repositorio no crece con
binarios y la referencia no se pierde con un contenedor. Desventaja: si algo cambia, no se puede abrir el archivo
anterior para mirarlo: se sabe **qué** página cambió, no **cómo** se veía antes. Alternativa (no aplicada, sin
autorización): versionar los 21 HTML (~4,4 MB de texto) para poder ver la diferencia línea a línea; Git LFS o
almacenamiento externo quedan descartados sin autorización.

**Actualizar la referencia (solo con autorización, R-82):**

1. Explicar el cambio que la justifica (p. ej., un cambio aprobado de un estilo documental).
2. Generar una candidata **en otro archivo**:
   `REFERENCIA_DOCUMENTAL_SALIDA=/tmp/ref REFERENCIA_DOCUMENTAL_CANDIDATA=/tmp/candidata.json php vendor/bin/phpunit --group referencia-documental` ✔
   (la prueba se niega a escribir sobre el manifiesto esperado).
3. Revisar las diferencias que informa la prueba (`/tmp/ref/informe.json`) y los archivos de `/tmp/ref`.
4. Con autorización: copiar la candidata como nueva versión (`referencia-documental-v2.json`, nunca sobrescribir la v1
   sin dejar constancia), subir `VERSION_DE_DATOS` si cambiaron los datos y regenerar las huellas raster:
   `python3 tests/Herramientas/referencia_raster.py generar /tmp/ref <archivo.raster.json>` ✔.
5. Registrar en PROGRESO qué cambió y por qué.

### 6.1 Comparación multientorno (8.0.3, T-78)

Modo **entorno de referencia** (mismas versiones de PHP, dompdf, commonmark, GD, zlib y libxml que el manifiesto):
comparación exacta, sin tolerancia. Modo **multientorno** (cualquier otro): la prueba lo elige sola y lo dice en
`informe.json` («modo»).

| Elemento | Multientorno |
|---|---|
| Recursos originales (6 imágenes de entrada) | Píxeles idénticos |
| Texto, secciones, páginas, plantilla, datos, número de imágenes, recursos externos | Idénticos |
| PDF: páginas, tamaños, flujo de dibujo de cada página (posición de cada imagen), fuentes, resto de objetos | Idénticos (`sha256_sin_imagenes` del complemento) |
| PDF: cada imagen | Muestras decodificadas idénticas, salvo las remuestreadas |
| ZIP: inventario e imágenes; `index.html` | Idénticos; `index.html` sin los bytes de sus imágenes |
| `logo-cliente` (128 × 128 → 96 × 96) y `logo-emisora-b` (96 × 160 → 58 × 96), remuestreadas por `AlmacenDeLogos::reducir` | Mismas dimensiones; ≤ 1 nivel por canal; ≤ 5 % de los píxeles; cada aceptación en los avisos |
| Raster (`referencia_raster.py verificar-multientorno`, Poppler 24.02, 60 ppp) | Página idéntica, o idéntica fuera de las regiones de esas dos imágenes (caja del PDF + 1 px) y, dentro, ≤ 1 nivel y ≤ 5 % de la región |

**Complementos versionados** (en `tests/Fixtures/ReferenciaDocumental/`, generados en el entorno de referencia con un
manifiesto idéntico al esperado; nunca desde candidatos):

| Archivo | Contenido | Procedencia | Tamaño |
|---|---|---|---|
| `referencia-documental-v1.remuestreo.json` | Píxeles de las 2 imágenes remuestreadas (GD «N», gzip, base64), 4 juegos de muestras del PDF, por PDF: `sha256_normalizado` (= v1), `sha256_sin_imagenes`, imágenes y regiones en puntos; `index.html` del ZIP | `REFERENCIA_DOCUMENTAL_COMPLEMENTO_CANDIDATO=… phpunit --group referencia-documental` en Linux (PHP 8.3.6, GD 2.3.3); registra el sha256 del manifiesto esperado | ≈ 60 KB |
| `referencia-documental-v1.raster-regiones.json` | Por PDF, página 1: regiones en píxeles, huella de la página con las regiones tapadas y píxeles de cada región | `referencia_raster.py generar-regiones` con Poppler 24.02 sobre PDF cuyas páginas son idénticas al raster v1; registra el sha256 de los dos archivos de los que sale | ≈ 24 KB |

Pruebas: `test_el_complemento_de_remuestreo_es_coherente_con_la_referencia`, `test_la_tolerancia_del_html_solo_acepta_lo_autorizado`
y `test_la_tolerancia_del_pdf_solo_acepta_lo_autorizado` (rechazan texto, estructura, imagen sustituida, más de 1 nivel,
más del 5 %, imágenes no remuestreadas, dimensiones, posición, páginas añadidas o quitadas, otros objetos del PDF,
imágenes de más o de menos, entregables faltantes y la falta del complemento) y `referencia_raster.py autoprueba` (8/8).

## 7. Favicon con metadatos C2PA (T-67)

`IdentidadVisualTest` y `FaviconSeguroTest` validan `public/favicon.svg` **tal como está** (limpio o con C2PA) con
`tests/Soporte/Identidad/ValidadorDeSvg.php`:

1. **Seguridad, sobre el archivo completo:** tope de 16 KiB (el aprobado mide 610 bytes y con su C2PA 8 384); UTF-8;
   rechazo previo de `<!DOCTYPE`, `<!ENTITY`, CDATA, comentarios e instrucciones de procesamiento; análisis con
   `LIBXML_NONET` y **sin** `LIBXML_NOENT`, `DTDLOAD` ni `XINCLUDE` (comprobado: una entidad externa no se lee);
   lista explícita de elementos (`svg`, `title`, `style`, `rect`, `path`, `metadata` y, dentro de este, un solo
   `c2pa:manifest`) y de atributos con formato estricto; ningún atributo `on*`, ningún espacio de nombres distinto de SVG
   y `http://c2pa.org/manifest`; CSS solo con reglas `.x{fill:#RRGGBB}` y el bloque `prefers-color-scheme:dark`; el
   manifiesto, base64 cuyo primer bloque es una caja JUMBF.
2. **Identidad, después:** se quitan el bloque `<metadata>` y su espacio de nombres y se compara la forma canónica (C14N)
   con el símbolo aprobado de la 6.7.7, guardado como texto en `tests/Soporte/Identidad/FaviconAprobado.php`
   (md5 `f5157ac3…`, comprobado por la prueba).

**No** se verifica la firma criptográfica de C2PA: solo su compatibilidad estructural. Casos: 4 aceptados, 28 rechazados
por seguridad y 8 por identidad (`FaviconSeguroTest`).

## 8. Navegador (T-68)

`python3 tests/Navegador/ejecutar.py` prepara los datos, arranca `php -S 127.0.0.1:8124 -t public
tests/Navegador/router.php` con base y storage propios, ejecuta los conjuntos y escribe
`storage/framework/testing/navegador/informe-navegador.json`. Cada conjunto empieza con la base recién copiada (no
depende del orden ni de restos de otro conjunto).

| Conjunto | Cubre |
|---|---|
| `autenticacion` | Login (errores, validación nativa, mostrar contraseña, teclado), selector de tema y frase, orden de tabulación aprobado, límite de intentos (T-65), recuperación neutra, restablecimiento, confirmación, dos pasos y códigos de recuperación, contraseña provisional y vencida, temas sin destello, movimiento reducido, matriz de 5 pantallas × 6 anchos × 2 temas, celular |
| `perfil` | Secciones y anclas, validaciones (nativa y del servidor), nombre en el marco sin recargar (T-63), foto y «Quitar foto» con confirmación (T-64), archivo que no es imagen, contraseña, dos pasos completo, sesiones, iniciales (ñ, diéresis, una palabra, foto perdida), matriz de 7 anchos × 2 temas × 4 secciones |
| `identidad` | Títulos, favicon, marca abierta y plegada, barra superior, migas, menú de cuenta, celular, páginas de error, matriz de 8 anchos × 2 temas × menú |
| `capas` | Foco al abrir y cerrar (T-13), foco atrapado en Cómo escribir (T-26), un Esc por capa (T-47), diálogos sobre modales |
| `logotipos` | Lámina de logotipos (T-14) en Clientes, ficha, Proyectos, Welcome, acceso y Configuración |
| `construcciones` | Lanzador con cola síncrona, resultado a la vista (T-24), historial (no cubre T-19, T-20, T-21) |
| `accesibilidad` | axe-core en 13 estados con sesión y 3 públicos, claro y oscuro (opcional, `NAVEGADOR_AXE`) |

**Estados de cada comprobación:** aprobado · fallido · **conocido** (reproduce un hallazgo registrado y lo cita: no se
oculta ni se da por bueno) · **omitido** (no se pudo comprobar, con el motivo). El código de salida es 1 si hay algún
fallido.

**Esperas:** por estado (elemento visible, foco, atributo, ausencia de desborde), nunca pausas fijas. El límite de
inicio de sesión cuenta también los accesos correctos (T-69), así que los conjuntos inician sesión una vez por cuenta y
reutilizan las cookies (`ctx.pagina(cuenta=…)`).

**Selectores:** roles y nombres accesibles, etiquetas, `id` estables y atributos `data-*` que el portal ya tiene. No se
añadió ningún atributo al portal para las pruebas.

## 9. Pruebas omitidas (31) y no ejecutadas

| Pruebas | Motivo | Cómo se ejecutarían |
|---|---|---|
| 10 de Jetstream (registro 2, verificación de correo 3, eliminar cuenta 2, tokens de API 3) | Funciones apagadas a propósito | No se habilitan para quitar omisiones |
| 21 de `SeguridadSmtpLocalTest` | Necesitan el servidor SMTP controlado (127.0.0.1:2601-2612 con su CA de pruebas) y `SMTP_PRUEBAS_LOCAL=1` | El servidor vivía en el contenedor de la 6.7.3.1 y no está en el repositorio: **no ejecutadas** desde entonces. Recuperarlo es una decisión pendiente |

## 10. Interpretar e investigar un fallo

1. Repetir solo esa prueba (`--filter`, o `--conjuntos` en navegador) dos veces: si cambia, es intermitente; registrarlo.
2. Leer el detalle: la referencia documental dice entregable, página y tipo de diferencia; el navegador guarda el
   detalle en el informe JSON.
3. Clasificar: expectativa de la prueba incorrecta, selector, datos, cambio legítimo aprobado, arnés, defecto real o
   sin determinar. Que falle igual con el código anterior prueba que no es una regresión, **no** que sea del arnés.
4. Un defecto real se documenta, se reproduce, se le da identificador nuevo (T-74 en adelante) y fase, y **no** se corrige
   sin autorización (R-44). No se cambian expectativas para que coincidan con el comportamiento.

**Evidencias:** informes JSON, salida de PHPUnit (`--log-junit`), `informe.json` de la referencia. Nunca contraseñas,
tokens, secretos de dos pasos ni datos reales.

## 11. Incorporar pruebas nuevas

- PHPUnit: datos con factories o servicios del portal; nada aleatorio si el resultado se compara con una referencia.
- Navegador: un módulo nuevo en `tests/Navegador/` con `def ejecutar(ctx)`, agregado a `CONJUNTOS` de `ejecutar.py`;
  sus datos en `preparar.php`; selectores por rol o nombre accesible.
- Una prueba que falla no se convierte en omitida ni se borra para que la suite «pase» (R-82).

## 12. Después de actualizar dependencias

Suite completa SQLite, crítica MariaDB, referencia documental (si cambia el entorno de herramientas, el HTML puede dejar
de ser idéntico byte a byte: la prueba lo informa como aviso y sigue exigiendo el mismo contenido), raster si hay Poppler,
colección de navegador y, cuando exista el servidor controlado, la matriz SMTP (P-19).

## 13. Trazabilidad con los scripts históricos

Los scripts históricos vivían en el entorno de Claude (`/home/claude/herr`), **no** en el repositorio. Quedan así:

| Script histórico | Estado | Equivalente consolidado | Notas |
|---|---|---|---|
| `acceso675` recorridos (66) | Sustituido | `autenticacion` | Los 4 fallos clasificados (PROGRESO 8.0.1). Cobertura conservada; el orden de tabulación se mide ahora en el orden del documento |
| `acceso675` matriz (768) | Sustituido | `autenticacion`, matriz de pantallas | 5 pantallas × 6 anchos × 2 temas (la histórica: 6 × 9 × 2 más alturas reducidas). La pantalla «provisional» queda en los recorridos |
| `acceso675` logos | Integrado | `logotipos` | Lámina de logotipos de la emisora en acceso y Welcome |
| `perfil676` funcional | Sustituido | `perfil` | Nombre vacío: la validación nativa (aprobada) y la del servidor, por separado |
| `perfil676` avatares (13) | Sustituido | `perfil` (Usuarios y foto perdida) | Con cuentas propias, no las de una base antigua |
| `perfil676` matriz (80) | Sustituido | `perfil`, matriz | 7 anchos × 2 temas × 4 secciones |
| `identidad677` comprobar (39) y matriz (26) | Sustituido | `identidad` | — |
| `perfil70` (25) | Integrado | `perfil` | T-63, T-64 |
| `capas70` (33) | Integrado | `capas` | T-13, T-26, T-47 |
| `logos70` (32) | Integrado | `logotipos` | T-14 |
| `lanzador70` (3) | Integrado | `construcciones` | T-24 |
| `a11y70` (29 estados × 2 temas) | Integrado en parte | `accesibilidad` (16 estados × 2) | Sin los estados con modales abiertos del editor, salvo «Nuevo cliente» |
| `galeria70` (capturas) | Archivado | — | Herramienta de evidencias, sin comparación automática |
| `sonda70` (puente de modo oscuro) | Archivado | — | Su propósito terminó al retirar `oscuro-puente.css` (7.0) |
| `e42.php`, `compara42.py` | Sustituidos | Referencia documental permanente | Ya no dependen de una base del contenedor |
| `fixture70.php`, `acceso70.php` | Sustituidos | `DatosDeReferencia`, `preparar.php` | — |

## 14. Windows y XAMPP (8.0.2)

**Directiva `AllSigned`.** Si la organización fija `MachinePolicy = AllSigned`, los scripts de `pruebas-locales\` no
corren aunque se use `-ExecutionPolicy Bypass` (T-76). No se salta la directiva: se usan los comandos directos de
INSTALACION §5.16, que cargan las mismas configuraciones y el mismo verificador. Para la referencia documental:

```powershell
$s = "$PWD\storage\framework\testing\referencia-documental-windows"; New-Item -ItemType Directory -Force $s | Out-Null
$env:REFERENCIA_DOCUMENTAL_SALIDA = $s; $env:REFERENCIA_DOCUMENTAL_CANDIDATA = "$s\candidata-windows.json"
php vendor\bin\phpunit -c phpunit.xml --group referencia-documental --log-junit storage\logs\pruebas-locales\manual\referencia.xml
Remove-Item Env:REFERENCIA_DOCUMENTAL_SALIDA, Env:REFERENCIA_DOCUMENTAL_CANDIDATA
```

En PowerShell, pegar las líneas de una en una: varias líneas pegadas a la vez pueden ejecutarse en otro orden y dejar
PHPUnit sin las variables de la base (el verificador lo detiene sin tocar nada).

**Resultado de referencia en Windows (18/12/2026).** PHP 8.5.12, GD «bundled (2.1.0 compatible)», zlib 1.3.2, libxml
2.11.9, SQLite 3.53.4:

| Suite | Pruebas | Aprobadas | Omitidas | Fallas | Fallas conocidas |
|---|---|---|---|---|---|
| SQLite (`phpunit.xml`) | 754 | 721 | 31 | 2 | T-77, T-78 |
| MariaDB 10.4.32 (`Criticas`) | 295 | 294 | 0 | 1 | T-77 |
| **8.0.3:** SQLite (antes de corregir las dos pruebas negativas nuevas) | 758 | 725 | 31 | 2 | las 2 pruebas nuevas de T-78, corregidas; el grupo `referencia-documental` dio después 6/6 |
| **8.0.3:** referencia documental (`--group referencia-documental`) | 6 | 6 | 0 | 0 | — |
| **8.0.3:** MariaDB 10.4.32 (`Criticas`) | 296 | 295 | 0 | 1 | T-80 (intermitente) |
| **8.0.3:** `SeguridadSmtpLocalTest` con el servidor controlado | 21 | 21 | 0 | 0 | — |
| **8.0.3 D–I (Linux):** SQLite completo | 864 | 790 | 73 | 0 | 1 incompleta (H-8.0.3-03); 42 omitidas nuevas = P-04 sin servidor |
| **8.0.3 D–I (Linux):** MariaDB 10.11.14 `Criticas` | 360 | 359 | 0 | 0 | 1 incompleta (H-8.0.3-03) |
| **8.0.3 D–I (Linux):** SMTP controlado (`SeguridadSmtpLocalTest` + `FallosDeCorreoAdministrativoTest`) | 63 | 63 | 0 | 0 | — |
| **8.0.3 cierre (Linux):** SQLite completo | 873 | 800 | 73 | 0 | 0 incompletas; +9 = 8 `RestablecimientoNeutroTest` + 1 rollback |
| **8.0.3 cierre (Linux):** MariaDB 10.11.14 `Criticas` | 369 | 369 | 0 | 0 | 0 incompletas |
| **8.0.3 cierre (Linux):** SMTP controlado | 63 | 63 | 0 | 0 | — |
| **8.0.3 estabilización (Linux):** SQLite completo | 910 | 837 | 73 | 0 | 0 incompletas; +37 = 19 atomicidad (2 clases) + 15 restablecer normalizado + 3 de `down()` |
| **8.0.3 estabilización (Linux):** MariaDB 10.11.14 `Criticas` | 406 | 406 | 0 | 0 | +37, las mismas |
| **8.0.3 estabilización (Linux):** SMTP controlado | 63 | 63 | 0 | 0 | — |
| **8.0.3 final (Windows, 20/12/2026):** SQLite completo | 910 | 837 | 73 | 0 | 4 940 aserciones |
| **8.0.3 final (Windows):** MariaDB 10.4.32 `Criticas` | 406 | 406 | 0 | 0 | 2.ª corrida, tras fijar el reloj de `LimiteDeInicioDeSesionTest` |
| **8.0.3 final (Windows):** SMTP histórico + administrativo | 63 | 63 | 0 | 0 | — |
| **8.0.3 final (Windows):** referencia multientorno · raster | 6 · 21 PDF | 6 · 294 págs. | 0 | 0 | 0 diferencias |
| **8.0.3 final (Windows):** navegador | 420 | 411 | — | 0 | 9 conocidas (T-66, T-72 ×2, T-73 ×2, T-74 ×2, T-75 ×2) |

**Comparar la referencia entre entornos.** La candidata (`candidata-windows.json`) se compara con el manifiesto esperado
campo por campo; nunca lo sustituye (R-82). En la 8.0.2, Windows frente a Linux:

| Elemento | Resultado | Clasificación |
|---|---|---|
| Entregables, páginas (294), texto, estructura, flujos de cada página del PDF | Iguales | — |
| Píxeles de las 6 imágenes de entrada | Iguales | — |
| Bytes de los PNG (entrada, HTML, ZIP) | Distintos | Entorno: codificación de GD y zlib |
| Logotipo del cliente reducido a 96 × 96 | 328 píxeles con 1 nivel de diferencia (rojo y azul) | Entorno: redondeo del remuestreo de GD |
| «La plantilla cambió» en los HTML | Consecuencia de lo anterior (la huella de la plantilla incluye la de las imágenes) | Entorno |
| PDF «contenido fuera de los flujos» | Imágenes recodificadas | Entorno |
| Raster de los PDF de Windows con Poppler 24.02 | 1 página por PDF (la portada): 70 píxeles, 1 nivel, en el logotipo | Entorno |
| Diferencia visual real o regresión funcional | Ninguna | — |

**Raster fiable.** Solo con la misma versión de Poppler y la misma resolución (24.02, 60 ppp); con otra versión
`referencia_raster.py` sale con código 3 («no comparable»). Los PDF de Windows pueden rasterizarse en el entorno aislado
para compararlos con la misma versión. Poppler para Windows queda en la propuesta de herramientas (§16).

## 15. Cobertura histórica: trazabilidad detallada (8.0.2)

| Cobertura | Conservado | Sustituido | Redundante | Eliminado | Justificación | Riesgo | Recuperación recomendada |
|---|---|---|---|---|---|---|---|
| Matriz de acceso: pantallas | login, recuperar, restablecer, dos pasos, confirmar | — | — | «provisional» en la matriz (sigue en los recorridos) | La provisional necesita una cuenta por cada estado | Desborde de la provisional en anchos extremos sin detectar | Añadirla a la matriz con su cuenta propia (8.0.7) |
| Matriz de acceso: anchos | 320, 390, 768, 1024, 1440, 3840 | — | Anchos intermedios (las reglas cambian en 768 y 1024) | 3 de los 9 anchos | Cubren cada punto de quiebre y los extremos | Bajo | Ninguna, salvo un punto de quiebre nuevo |
| Alturas reducidas (1366×600, 1024×560, 390×500, 320×480) y ampliación al 200 % | — | — | — | Sí | No se migraron en la 8.0.1 | Medio: recortes con teclado virtual o zoom (WCAG 1.4.4 y 1.4.10) | Recuperar en la 8.0.7 |
| Accesibilidad: estados con sesión | 13 pantallas | — | — | Menú de cuenta, ficha de cliente, nuevo proyecto, construir, capturas, historial y ayuda del editor, nuevo usuario, SMTP, 2FA, confirmar, 404 | Muchos dependían de datos de una base antigua | Medio: los modales son donde hubo hallazgos (T-13, T-26, T-47) | Recuperar los modales del editor y de proyectos en la 8.0.7 |
| Accesibilidad: públicos | welcome, login, recuperar | — | — | restablecer | Necesita un token válido | Bajo (misma estructura que recuperar) | Usar `preparar.php token` |
| Comparación de capturas | — | — | — | Sí | Las capturas cambian con datos y hora; hacían falta referencias estables | Medio: un cambio visual no funcional pasa sin aviso | Estrategia propuesta (§16 y INFORME_8.0.2) |

## 16. Propuestas registradas en la 8.0.2 (sin implementar)

**Herramientas locales: instaladas en la 8.0.3 (18/12/2026), ver §16.1.** Plan original: Todo en `C:\herramientas\docs-studio-pruebas\`, fuera
del repositorio y de XAMPP; no cambia `composer.json` ni `package.json`.

| Herramienta | Versión | Ubicación | Comando |
|---|---|---|---|
| Python | 3.13 (instalador oficial, por usuario, con `py`) | instalación de Windows | Solo si `py --version` no existe |
| Entorno virtual | — | `…\venv` | `py -3.13 -m venv C:\herramientas\docs-studio-pruebas\venv` |
| Playwright | 1.63.0 | `…\venv` | `…\venv\Scripts\python.exe -m pip install playwright==1.63.0` |
| Chromium | el de Playwright 1.63 | `…\navegadores` | `$env:PLAYWRIGHT_BROWSERS_PATH='C:\herramientas\docs-studio-pruebas\navegadores'; …\venv\Scripts\python.exe -m playwright install chromium` |
| axe-core | 4.14.1 | `…\axe` | `npm.cmd install --prefix C:\herramientas\docs-studio-pruebas\axe axe-core@4.14.1`; sha256 de `axe.min.js`: `29348999450cdf2849a8e70b7912fc2da85a849da39c0d0d5394f51d4a9ed95c` |
| Poppler | 24.02 | `…\poppler` | Paquete para Windows de esa versión, descomprimido; `pdftoppm -v` debe decir 24.02 |

Ejecución, una vez instaladas: `…\venv\Scripts\python.exe tests\Navegador\ejecutar.py` con `NAVEGADOR_AXE` apuntando a
`axe.min.js`. Con `AllSigned`, los `Activate.ps1` del entorno virtual tampoco corren: se llama al `python.exe` del
entorno directamente.

**Regresión visual.** Ver INFORME_8.0.2 §18 (estrategia compatible con R-81, sin implementar).

**Servidor SMTP controlado.** Reconstruido en la 8.0.3: §17.

### 16.1 Herramientas instaladas (8.0.3)

| Herramienta | Versión exacta | Fuente | Ubicación |
|---|---|---|---|
| Python | 3.13 (instalador oficial; `py -3.13`) | python.org (firma de Python Software Foundation) | instalación de Windows del usuario |
| Entorno virtual | — | `py -3.13 -m venv` | `C:\herramientas\docs-studio-pruebas\venv` |
| Playwright (Python) | 1.63.0 (con greenlet 3.5.6, pyee 13.0.1, typing-extensions 4.16.0) | PyPI | `…\venv` |
| Chromium | Chrome for Testing 153.0.8010.12 (chromium v1243), headless shell, ffmpeg v1011, winldd v1007 | cdn.playwright.dev (vía `playwright install`) | `…\navegadores` |
| axe-core | 4.14.1; sha256 de `axe.min.js` `29348999450CDF2849A8E70B7912FC2DA85A849DA39C0D0D5394F51D4A9ED95C` | npm (`--ignore-scripts`) | `…\axe\node_modules\axe-core` |
| Poppler | 24.02.0 (la del raster de referencia); también hay 26.09.0, que no es comparable y no se usa | github.com/oschwartz10612/poppler-windows, Release-24.02.0-0 | `…\poppler-24.02` (y `…\poppler`) |
| OpenSSL (para el servidor SMTP) | el de XAMPP | `C:\xampp\apache\bin\openssl.exe` | — |

**Variables** (solo en la consola de la corrida): `PYTHONUTF8=1`, `PLAYWRIGHT_BROWSERS_PATH=C:\herramientas\docs-studio-pruebas\navegadores`,
`NAVEGADOR_AXE=C:\herramientas\docs-studio-pruebas\axe\node_modules\axe-core\axe.min.js` y, para el raster, la carpeta de
`pdftoppm.exe` de 24.02 al principio de `PATH`. Con `AllSigned` no se usa `Activate.ps1`: se llama a `venv\Scripts\python.exe`.

**Ejecución reproducible** (desde la carpeta del proyecto, cada bloque en una línea):

```powershell
$env:PYTHONUTF8='1'; $env:PLAYWRIGHT_BROWSERS_PATH='C:\herramientas\docs-studio-pruebas\navegadores'; $env:NAVEGADOR_AXE='C:\herramientas\docs-studio-pruebas\axe\node_modules\axe-core\axe.min.js'; C:\herramientas\docs-studio-pruebas\venv\Scripts\python.exe tests\Navegador\ejecutar.py; Remove-Item Env:NAVEGADOR_AXE
$pb=(Get-ChildItem C:\herramientas\docs-studio-pruebas\poppler-24.02 -Recurse -Filter pdftoppm.exe | Select-Object -First 1).DirectoryName; $env:PATH="$pb;$env:PATH"; C:\herramientas\docs-studio-pruebas\venv\Scripts\python.exe tests\Herramientas\referencia_raster.py verificar-multientorno <carpeta-con-los-pdf> tests\Fixtures\ReferenciaDocumental\referencia-documental-v1.raster.json tests\Fixtures\ReferenciaDocumental\referencia-documental-v1.raster-regiones.json
```

**Actualizar:** con autorización y registro en PROGRESO. Playwright: `venv\Scripts\python.exe -m pip install playwright==<versión>`
y otra vez `-m playwright install chromium`; axe-core: `npm.cmd install --prefix …\axe axe-core@<versión> --ignore-scripts`
y anotar su sha256; Poppler: otra carpeta `poppler-<versión>` (el raster de referencia exige 24.02: con otra versión el
resultado es «no comparable»).

**Desinstalar:** borrar `C:\herramientas\docs-studio-pruebas\venv`, `…\navegadores`, `…\axe` y `…\poppler*` (y Python desde
«Aplicaciones» si no se usa para otra cosa). **No borrar `…\respaldos`.** Nada de esto toca el portal ni XAMPP.

**Resultado en Windows (18/12/2026):** 406 comprobaciones, 396 aprobadas, 10 conocidas, 0 fallidas, 0 omitidas. Frente a
la 8.0.1 (398 + 8): las mismas conocidas (T-66, T-69, T-72 ×2, T-73 ×2, T-74 ×2) más 2 de T-75 (intermitente, registrado).

### 16.2 Respaldo permanente de la referencia

`C:\herramientas\docs-studio-pruebas\respaldos\referencia-documental-v1\`: `linux-referencia-2026-12-18\` (entorno de
referencia; comparación exacta: 0 diferencias), su `.tgz`, `windows-gd-bundled-2026-12-18\` (modo multientorno: 0
diferencias) y `LEEME.md`. Cada carpeta lleva `SHA256SUMS`. Fuera de Git; un respaldo nuevo va en otra carpeta con fecha.

## 17. Servidor SMTP controlado (8.0.3)

`tests/Herramientas/smtp_controlado.py`: solo biblioteca estándar de Python y `openssl`. Escucha **solo en 127.0.0.1**:

| Puertos | Escenarios |
|---|---|
| 2601–2614 | 6.7.3.1 (`SeguridadSmtpLocalTest`): sin STARTTLS, STARTTLS válido, STARTTLS que falla, certificado no confiable, caducado y de otro nombre, TLS implícito válido y no confiable, AUTH rechazada, respuesta que repite el usuario, EHLO rechazado con HELO aceptado, relé sin cifrar, EHLO y HELO rechazados, conexiones alternas. 2699: nadie escucha |
| 2701–2711 | 6.7.5.1 (recuperación): aceptado, RCPT 501, 550 y 450, AUTH 535, mudo, corte en DATA, certificado no confiable, sin STARTTLS, DATA 554, corte tras el punto |

Lista completa: `python tests\Herramientas\smtp_controlado.py escenarios`.

**Garantías:** certificados y claves se generan al iniciar en `storage/framework/testing/smtp-controlado/certs` (ignorada
por Git) y se borran al detener o si `openssl` falla; no se toca el almacén de certificados ni ningún `php.ini`; el
registro (`transcript.jsonl`) guarda puerto, cifrado, dirección y comando, con AUTH, usuario y contraseña enmascarados y
del mensaje solo el tamaño; credenciales ficticias de la prueba. En Windows, los certificados del servidor se arman en
DER y solo se firman con `openssl dgst` (el `openssl ca` de XAMPP termina con 0xC0000409).

**Iniciar** (consola 1; esperar «listo: 25 puertos»):

```powershell
$env:PYTHONUTF8='1'; C:\herramientas\docs-studio-pruebas\venv\Scripts\python.exe tests\Herramientas\smtp_controlado.py iniciar --openssl C:\xampp\apache\bin\openssl.exe --transcript "$PWD\storage\framework\testing\smtp-controlado\transcript.jsonl"
```

**Ejecutar la matriz** (consola 2):

```powershell
$env:SMTP_PRUEBAS_LOCAL='1'; $env:SMTP_TRANSCRIPT="$PWD\storage\framework\testing\smtp-controlado\transcript.jsonl"; php -d openssl.cafile="$PWD\storage\framework\testing\smtp-controlado\certs\ca.pem" vendor\bin\phpunit -c phpunit.xml tests\Feature\SeguridadSmtpLocalTest.php; Remove-Item Env:SMTP_*
```

En Linux: `python3 tests/Herramientas/smtp_controlado.py iniciar --transcript /tmp/smtp.jsonl` y
`SMTP_PRUEBAS_LOCAL=1 SMTP_TRANSCRIPT=/tmp/smtp.jsonl php -d openssl.cafile=storage/framework/testing/smtp-controlado/certs/ca.pem vendor/bin/phpunit tests/Feature/SeguridadSmtpLocalTest.php`.

**Diagnóstico:** `smtp_controlado.py diagnostico` (saludo de cada puerto, TLS implícito y 2699 libre). Si todas las pruebas
dan «conexion», el servidor no está escuchando. **Apagar:** Ctrl+C en la consola 1 o crear el archivo
`storage/framework/testing/smtp-controlado/detener`.

**Resultado (18/12/2026):** 21/21 en Linux (cuatro corridas) y en Windows; registro sin usuario, contraseña ni sus base64.

## 18. Pruebas de la 8.0.3, bloques D a H

| Prueba | Qué cubre | Cómo |
|---|---|---|
| `PoliticaDeInicioDeSesionTest` (+ `…ConCacheEnBaseDeDatos`, `…ConCacheEnArchivos`) | T-69/T-70: 5+1, independencia de límites, reinicio solo al autenticar, 2FA (contraseña sola, código erróneo, correcto, de recuperación, abandono), variantes de mayúsculas, IP distintas e IPv6, JSON, claves HMAC, sin correo ni IP en la caché | En la suite normal; reloj fijo (`travelTo`) |
| `NormalizacionDeCorreosTest` | T-62: altas, edición, perfil, unicidad, login, recuperación, migración con y sin conflictos, sin cambios parciales, reversión e integridad de roles, permisos y proyectos | En la suite normal; en MariaDB el duplicado por mayúsculas lo rechaza el índice |
| `FlujoDeAccesoTest` | P-02: sesión regenerada, 2FA, códigos de recuperación de un solo uso, restablecer no salta 2FA, neutralidad del restablecimiento | En la suite (la incompleta de H-8.0.3-03 quedó resuelta en el cierre) |
| `AtomicidadDeInicioDeSesionTest` (+ `…ConCacheEnBaseDeDatos`) | H-8.0.3-05: bloqueo no disponible (429 sin validar; «ocupado» distinto de «límite»), bloqueos por clave (otra cuenta u otra IP no esperan), liberación ante excepciones, reentrada con 2FA, segundo paso sin bloqueo disponible, expiración, choques transitorios reintentados y errores reales propagados, `cache_locks` sin correo ni IP | En la suite; reloj fijo |
| `RestablecimientoConCorreoNormalizadoTest` | H-8.0.3-06: minúsculas, mayúsculas, mixta, espacios; token válido, inválido, caducado, usado, de otra cuenta; cuenta inexistente; 2FA; HTML y JSON; puntos y «+» conservados; prueba negativa sin la normalización | En la suite (SQLite y `Criticas`) |
| `RestablecimientoNeutroTest` | H-8.0.3-03: cuenta inexistente, token inventado, caducado, usado y de otra cuenta comparados por texto, código, redirección, claves, JSON y cabeceras; pantalla; contraseña y token intactos ante fallo; éxito distinguible; 2FA; límite por IP | En la suite; reloj fijo, una IP por caso |
| `FallosDeCorreoAdministrativoTest` | P-04: 14 escenarios × invitación, correo de prueba y recuperación | Solo con el servidor de §17: `$env:SMTP_PRUEBAS_LOCAL='1'; $env:SMTP_TRANSCRIPT="$PWD\storage\framework\testing\smtp-controlado\transcript.jsonl"; php -d openssl.cafile="$PWD\storage\framework\testing\smtp-controlado\certs\ca.pem" vendor\bin\phpunit -c phpunit.xml tests\Feature\FallosDeCorreoAdministrativoTest.php; Remove-Item Env:SMTP_*` |
| `tests/Herramientas/concurrencia_limitador.php` | T-69 en MariaDB: **incrementos** concurrentes (N procesos sumando fallos a la misma clave, con `BloqueoDeLimitador`; `--sin-bloqueo` para comparar); no prueba la admisión HTTP | Solo con `DB_CONNECTION=mysql`, `DB_DATABASE=crea_contenido_pruebas` y la tabla `cache` (si no, sale con 2): `php tests\Herramientas\concurrencia_limitador.php 8 5`. Estabilización: 50/50 exactas (sin bloqueo: 19/20) |
| `tests/Herramientas/concurrencia_http.py` | T-69/H-8.0.3-05: **admisión** de solicitudes HTTP simultáneas reales a `POST /login`: A contador vacío (≤ 5), B un intento disponible (≤ 1), C solo el contador de fallos en 4 (≤ 1 validada), D 20 cuentas, E 20 IP (sin esperas ajenas), F accesos correctos (1–5, no se rechaza todo), G 2FA pendiente y completado; Q y R informativos (H-8.0.3-07). Distingue «ocupado» (registro) de «límite» | Solo Linux (el servidor de PHP de Windows no atiende en paralelo) y solo `crea_contenido_pruebas`; rehace el esquema con `migrate:fresh`. `python3 tests/Herramientas/concurrencia_http.py 50 20 AB`. Estabilización: A y B 100/100, C–G 50/50 |
| P-03 (fuera del repositorio) | Actualización a Super Admin desde el árbol de `a2c5d1a` | Ver abajo |

**P-03, procedimiento.** (1) En la máquina, sin tocar el árbol habitual: `git --no-optional-locks archive --format=tar.gz
-o C:\herramientas\docs-studio-pruebas\historico\a2c5d1a.tgz a2c5d1a4218021935f9f12dd1b71f3d4b51def66` (el comentario
del archivo guarda el id del commit). (2) En el entorno aislado: extraer en una carpeta propia, `composer install` con
su `composer.lock` (idéntico al actual, md5 `10407179…`), `.env` ficticio (APP_KEY de prueba, base SQLite o MariaDB
`crea_historico_p03` con usuario `p03`). (3) `migrate`, `RolesSeeder` y datos ficticios (dos administradores, un
creador con permiso directo y proyecto, sesión y token de recuperación, correos con mayúsculas); estado inicial a JSON.
(4) Respaldo; código actual en otra carpeta con la misma base y una copia del storage; INSTALACION §2 pasos 2 a 10.
(5) Estado final a JSON y comparación. (6) Limpieza: carpetas borradas, base y usuario `p03` eliminados; quedan solo
los JSON de evidencia.

**Limitación:** el arnés de navegador corre en Windows (en el entorno aislado no hay navegador instalado).

## 19. Evidencias de cada ejecución (8.0.3, R-86)

`tests/Herramientas/con_evidencias.py <nombre> <comando…>` ejecuta el comando y deja en
`storage/framework/testing/evidencias/<fecha-hora>-<nombre>/` (ignorada por Git): `salida.txt` (completa), `codigo.txt`,
`junit.xml` (agrega `--log-junit` si el comando es PHPUnit), `fallas.txt` (pruebas fallidas o con error, con su traza),
`entorno.json` (fecha y hora de inicio y fin, sistema, PHP, commit, comando y solo los **nombres** de las variables
`DB_`, `MAIL_`, `SMTP_`, `CACHE_`). Los valores de `DB_PASSWORD`, `MAIL_PASSWORD` y `SMTP_*CLAVE*` presentes se
reemplazan por «(oculto)». Sale con el mismo código que el comando. Probado con una falla y un error deliberados.

### 19.1 Validación final en Windows (cierre de la 8.0.3)

Desde la carpeta del proyecto, en PowerShell, **una línea cada vez**. `AllSigned` no se toca. Primero, en cada consola:

```powershell
$py='C:\herramientas\docs-studio-pruebas\venv\Scripts\python.exe'; $env:PYTHONUTF8='1'
```

1. SQLite completa (esperado: 910 pruebas, 73 omitidas, 0 fallas, 0 incompletas; 1 aserción menos que Linux):
   `& $py tests\Herramientas\con_evidencias.py sqlite php vendor\bin\phpunit -c phpunit.xml`
2. MariaDB críticas. La línea confirma que la base es la de pruebas, pide la contraseña sin mostrarla ni guardarla y
   limpia las variables al final (esperado: 406, 0 fallas). El verificador de aislamiento detiene la suite si la base no
   es la de pruebas:
   `$env:DB_DATABASE='crea_contenido_pruebas'; if ((Read-Host "Base de pruebas: $env:DB_DATABASE. Escribe SI para continuar") -eq 'SI') { $env:DB_PASSWORD=[Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR((Read-Host -AsSecureString 'Clave de crea_pruebas'))); & $py tests\Herramientas\con_evidencias.py mariadb-criticas php vendor\bin\phpunit -c phpunit.mariadb.xml.dist --testsuite Criticas }; Remove-Item Env:DB_* -ErrorAction SilentlyContinue`
3. Concurrencia de incrementos, justo después de la 2 (necesita la tabla `cache` que deja la suite). 50 corridas de 8
   procesos × 5; la salida queda en `storage\framework\testing\evidencias\incrementos-50.txt`:
   `$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_DATABASE='crea_contenido_pruebas'; $env:DB_USERNAME='crea_pruebas'; if ((Read-Host "Base de pruebas: $env:DB_DATABASE. Escribe SI para continuar") -eq 'SI') { $env:DB_PASSWORD=[Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR((Read-Host -AsSecureString 'Clave de crea_pruebas'))); New-Item -ItemType Directory -Force storage\framework\testing\evidencias | Out-Null; 1..50 | ForEach-Object { php tests\Herramientas\concurrencia_limitador.php 8 5; "rc=$LASTEXITCODE" } | Tee-Object storage\framework\testing\evidencias\incrementos-50.txt; Select-String -Path storage\framework\testing\evidencias\incrementos-50.txt -Pattern 'contados=40 ' | Measure-Object | Select-Object Count }; Remove-Item Env:DB_* -ErrorAction SilentlyContinue`
   (esperado: `Count` 50, todas con `modo=con-bloqueo … contados=40 bloqueado=sí` y `rc=0`). La admisión HTTP
   concurrente solo se prueba en Linux: el servidor de PHP de Windows atiende de a una solicitud y no hay en el equipo
   un servidor de pruebas paralelo apropiado; queda validada con `concurrencia_http.py` (A y B 100/100, C–G 50/50).
4. SMTP histórico y 5. SMTP administrativo: iniciar el servidor (§17, consola 1) y en la consola 2:
   `$env:SMTP_PRUEBAS_LOCAL='1'; $env:SMTP_TRANSCRIPT="$PWD\storage\framework\testing\smtp-controlado\transcript.jsonl"; & $py tests\Herramientas\con_evidencias.py smtp-historico php -d openssl.cafile="$PWD\storage\framework\testing\smtp-controlado\certs\ca.pem" vendor\bin\phpunit -c phpunit.xml tests\Feature\SeguridadSmtpLocalTest.php; & $py tests\Herramientas\con_evidencias.py smtp-administrativo php -d openssl.cafile="$PWD\storage\framework\testing\smtp-controlado\certs\ca.pem" vendor\bin\phpunit -c phpunit.xml tests\Feature\FallosDeCorreoAdministrativoTest.php; Remove-Item Env:SMTP_*`
   (esperado: 21/21 y 42/42).
6. Referencia multientorno (esperado: 6/6):
   `$s="$PWD\storage\framework\testing\referencia-documental-windows-cierre"; New-Item -ItemType Directory -Force $s | Out-Null; $env:REFERENCIA_DOCUMENTAL_SALIDA=$s; & $py tests\Herramientas\con_evidencias.py referencia php vendor\bin\phpunit -c phpunit.xml --group referencia-documental; Remove-Item Env:REFERENCIA_DOCUMENTAL_SALIDA`
7. Raster con Poppler 24.02 sobre esa salida (esperado: 21 PDF, 294 páginas, 0 diferencias fuera de las regiones autorizadas):
   `$pb=(Get-ChildItem C:\herramientas\docs-studio-pruebas\poppler-24.02 -Recurse -Filter pdftoppm.exe | Select-Object -First 1).DirectoryName; $env:PATH="$pb;$env:PATH"; & $py tests\Herramientas\con_evidencias.py raster $py tests\Herramientas\referencia_raster.py verificar-multientorno "$PWD\storage\framework\testing\referencia-documental-windows-cierre" tests\Fixtures\ReferenciaDocumental\referencia-documental-v1.raster.json tests\Fixtures\ReferenciaDocumental\referencia-documental-v1.raster-regiones.json`
8. Colección de navegador (esperado: 420 comprobaciones, 411 aprobadas, 9 conocidas; ver §19.2; el restablecimiento
   correcto se hace con el correo en mayúsculas y espacios, H-8.0.3-06, sin cambiar el número de comprobaciones):
   `$env:PLAYWRIGHT_BROWSERS_PATH='C:\herramientas\docs-studio-pruebas\navegadores'; $env:NAVEGADOR_AXE='C:\herramientas\docs-studio-pruebas\axe\node_modules\axe-core\axe.min.js'; & $py tests\Herramientas\con_evidencias.py navegador $py tests\Navegador\ejecutar.py; Remove-Item Env:NAVEGADOR_AXE, Env:PLAYWRIGHT_BROWSERS_PATH`

Las evidencias quedan en `storage\framework\testing\evidencias\`. Ninguna corrida de Windows se da por aprobada sin
sus resultados reales.

### 19.2 Variación esperada en el navegador

Frente a la corrida del 18/12/2026 (406 = 396 + 10 conocidas): el límite de Login pasa de 3 aprobadas + 1 conocida
(T-69) a 11 aprobadas (5 fallos y 5 comprobaciones en claro y 5 en oscuro, más la inicial); el restablecimiento pasa de
10 a 17 (mensaje neutro con y sin cuenta, y aviso neutro en oscuro, en celular claro y en celular oscuro, con su
desbordamiento). Total esperado: 420; aprobadas 411; conocidas 9 (T-66, T-72 ×2, T-73 ×2, T-74 ×2 y T-75 ×2, que es
intermitente y puede variar).

## 20. Criterio de reloj controlado (R-87)

Las pruebas de ventanas, expiraciones y `Retry-After` fijan el reloj en `setUp` (`travelTo`) y lo liberan en
`tearDown` (`travelBack`); avanzan con `travel()`. Origen: la 1.ª corrida de MariaDB en Windows del 20/12/2026 falló en
`test_al_vencer_la_ventana_se_puede_volver_a_intentar` porque los «59 s» se medían desde el 6.º intento. Ya siguen
esta regla `LimiteDeInicioDeSesionTest` (y su subclase), `PoliticaDeInicioDeSesionTest`, `AtomicidadDeInicioDeSesionTest`,
`RestablecimientoNeutroTest` y `RestablecimientoConCorreoNormalizadoTest`.

## 21. Resultados finales de la 8.0.3 (20/12/2026)

| Prueba | Linux | Windows |
|---|---|---|
| SQLite completa | 910 · 0 fallas · 0 incompletas · 73 omitidas · 4 941 aserciones | 910 · 0 · 0 · 73 · 4 940 |
| MariaDB `Criticas` | 406 · 0 fallas · 3 081 | 406 · 0 fallas (corrida final) · 3 081 |
| Incrementos concurrentes | 50/50 | 50/50 |
| Concurrencia HTTP | A y B 100/100, C–G 50/50 | Solo Linux |
| SMTP | 21/21 y 42/42 | 21/21 y 42/42 |
| Referencia | 6/6, comparación exacta | 6/6, multientorno con tolerancias autorizadas |
| Raster Poppler 24.02 | 21 PDF · 294 páginas · 0 diferencias | igual |
| Navegador | — | 420 = 411 + 9 conocidas |

Las 73 omitidas son 31 de siempre y 42 de `FallosDeCorreoAdministrativoTest`, que necesitan el servidor SMTP
controlado. Las evidencias quedan en `storage/framework/testing/evidencias/` (ignorada por Git).
