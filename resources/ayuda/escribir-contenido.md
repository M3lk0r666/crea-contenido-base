## Cómo funciona

Tú escribes cada procedimiento como una **página**. El sistema arma solo el menú, las
tarjetas de inicio, el buscador y los botones de anterior y siguiente. Al final, un botón
genera el archivo que recibe el cliente: un HTML que abre con doble clic, sin instalar nada.

La vista previa del contenido permite revisar de manera orientativa la organización del
texto, las imágenes, las tablas y otros elementos del documento. La apariencia definitiva
depende del estilo documental seleccionado en el proyecto. Para consultar el diseño completo,
utiliza la opción **Ver documento** o construye el entregable correspondiente.

El texto se escribe en **Markdown**, un formato de texto con marcas sencillas. No hace falta
aprenderlo de memoria: esta guía tiene todo lo que se usa, y el editor trae botones para lo
más común.

> **Nota:** una página equivale a una tarea. Si un procedimiento se vuelve muy largo, suele
> ser señal de que son dos tareas distintas y conviene separarlas.

## Crear una página

**1. Entra al contenido del proyecto.** En el menú lateral, abre **Proyectos**, elige el tuyo
y da clic en el recuadro **Contenido**.

**2. Elige dónde va.** La estructura tiene tres niveles:

| Nivel | Qué es | Ejemplo |
|---|---|---|
| Sección | Cada botón del menú que verá el cliente | Zoom Phone, Uso de teléfonos |
| Categoría | Grupo de páginas dentro de la sección | Usuarios, Teléfonos y aprovisionamiento |
| Página | Un procedimiento | Dar de alta un usuario |

**3. Da clic en «+ Página»** en la categoría donde va. Si todavía no existe la categoría,
usa «+ Categoría» en la sección.

**4. Llena los datos.** Es la ventana que aparece:

| Campo | Para qué sirve |
|---|---|
| Título | Empieza con un verbo: «Dar de alta un usuario», «Cambiar la extensión». |
| Resumen | Una línea. Aparece en la tarjeta de inicio y en los resultados de búsqueda. |
| Categoría | El grupo del menú. |
| Ruta en el portal | El camino de menús donde se hace, separado con `>`. Se muestra como la ruta a seguir. |
| Etiquetas de búsqueda | Palabras con las que alguien buscaría esto, separadas por coma. Incluye sinónimos y términos en inglés. |
| Estado | Mientras escribes déjala en **borrador**; al terminar, cámbiala a **publicada**. |

**5. Escribe el contenido.** Da clic en el título de la página para abrir el editor.

**6. Revisa y publica.** Comprueba en la vista previa que las capturas coincidan con sus pasos
y que el recuadro de avisos esté vacío. Luego cambia el estado a **publicada**.

### Cómo organizar una página

Conviene que todas sigan la misma estructura, para que el lector siempre encuentre las cosas
en el mismo lugar:

```
## Antes de empezar
Qué datos o permisos hacen falta, y qué hay que hacer antes.

## Pasos
Las capturas con sus pasos numerados.

## Verificar
Cómo saber que quedó bien.

## Siguiente paso
Enlaces a lo que normalmente se hace después.
```

## Capturas y pasos

Es la regla más importante de todas.

Una captura sola en su línea, y **los pasos que van justo debajo** se muestran juntos, en una
misma tarjeta:

```
![Agregar usuarios](imagenes/zoom/alta-usuario-1.png)
1. Abrir **Administración de usuario** y entrar a Usuarios.
2. Dar clic en **Agregar usuarios**.
3. Escribir el correo del usuario.
```

Reglas:

- La captura va **sola en su línea**, sin texto antes ni después.
- **Cada captura reinicia la numeración en 1**, igual que los marcadores que dibujaste encima
  de la imagen. Si necesitas continuar, escribe el número que toca: `4.`
- La tarjeta se cierra con la siguiente captura, un título, una nota o una tabla.
- Las capturas verticales, como las fotos de un teléfono, se acomodan solas a la derecha de los pasos.

### Preparar las capturas

1. Marca los clics con números (1, 2, 3…) sobre la imagen. Los pasos escritos van a coincidir
   con esos números.
2. Recorta lo que no aporte: barras del navegador, espacios vacíos.
3. Usa PNG para capturas de pantalla y JPG para fotos. Ancho recomendado: hasta 1900 px.
4. **Una captura por pantalla del proceso.** Si se abre una ventana o cambia la página, es otra captura.

### Insertarlas

En el editor, el botón de imagen de la barra de herramientas abre **Capturas del proyecto**
a la derecha. Sube los archivos con el botón «Subir» y luego da clic en **Insertar**, en la
tarjeta de la captura: se inserta donde tengas el cursor.

Si dos archivos se llaman igual, el segundo se guarda como `nombre-2.png` en vez de pisar al
primero.

## Qué puedes escribir

Esta es la referencia completa. A la izquierda lo que se escribe, a la derecha cómo se ve.

### Títulos

```
## Pasos
### Opción A
```

Usa `##` para las secciones de la página y `###` para subdivisiones. Ojo: un título **cierra**
la tarjeta de una captura. Si quieres un subtítulo dentro de la tarjeta, usa negritas en su
propia línea.

### Texto

| Para | Se escribe | Se ve |
|---|---|---|
| Negritas, para botones y menús | `Dar clic en **Guardar**` | Dar clic en **Guardar** |
| Cursiva, para ejemplos | `*Recepción PB*` | *Recepción PB* |
| Código o valores | `` `extension 1001` `` | `extension 1001` |

### Listas

```
- Primer punto
- Segundo punto
   - Sub-punto (tres espacios antes del guion)
```

- Primer punto
- Segundo punto
   - Sub-punto (tres espacios antes del guion)

Para pasos numerados:

```
1. Primer paso
2. Segundo paso
```

1. Primer paso
2. Segundo paso

Cuando la pantalla muestra sub-pasos tipo 4.1 y 4.2, escríbelos como viñetas:

```
- 4.1 Seleccionar la llamada.
- 4.2 Tocar Recuperar.
```

### Notas de aviso

Hay ocho, según lo que quieras decir. El tipo que elijas se guarda con el contenido, así que
la nota se seguirá viendo como lo que es aunque el documento cambie de estilo.

```
> **Consejo:** un atajo o una buena práctica. No es obligatorio.
> **Recuerda:** algo que ya se dijo y conviene tener presente aquí.
> **Advertencia:** si se hace mal, algo se rompe o se pierde.
> **Detalle técnico:** el fondo del asunto. Se puede saltar.
> **Pendiente:** algo que falta por confirmar o por escribir.
> **Comprobación:** cómo saber que lo anterior salió bien.
> **Para profundizar:** una lectura o un dato extra para quien quiera más.
> **Paso importante:** el paso del que depende todo lo que sigue.
```

> **Consejo:** un atajo o una buena práctica. No es obligatorio.

> **Recuerda:** algo que ya se dijo y conviene tener presente aquí.

> **Advertencia:** si se hace mal, algo se rompe o se pierde.

> **Detalle técnico:** el fondo del asunto. Se puede saltar.

> **Pendiente:** algo que falta por confirmar o por escribir.

> **Comprobación:** cómo saber que lo anterior salió bien.

> **Para profundizar:** una lectura o un dato extra para quien quiera más.

> **Paso importante:** el paso del que depende todo lo que sigue.

Cualquier otra cita sale como nota informativa. **Importante:** y **Atención:** siguen valiendo:
cuentan como advertencia, así que no hay que corregir nada de lo ya escrito.

### Tablas

```
| Sede | Sitio en Zoom | Extensiones |
|---|---|---|
| GaDi | Sitio GaDi | 17000 – 17999 |
| Centro | Sitio Centro | 18000 – 18099 |
```

| Sede | Sitio en Zoom | Extensiones |
|---|---|---|
| GaDi | Sitio GaDi | 17000 – 17999 |
| Centro | Sitio Centro | 18000 – 18099 |

### Iconos dentro del texto

Para los botones de un teléfono, inserta la imagen dentro de la línea, sin dejarla sola:

```
Presione el botón ![Altavoz](imagenes/telefonos/altavoz.png) para contestar.
```

Así se ve pequeño, a la altura del texto, en lugar de convertirse en una tarjeta.

## Enlaces entre páginas

Para mandar al lector a otro procedimiento:

```
Antes hay que [dar de alta el teléfono](#zoom/agregar-telefono).
```

El formato es `#identificador-de-la-sección/identificador-de-la-página`. Los identificadores
se ven en el editor, bajo el título de la página, así: `#zoom/alta-usuario`.

Si el enlace no lleva a ninguna página, el editor te avisa en el recuadro ámbar mientras
escribes. También avisa de las imágenes que no existen.

Para enlaces fuera de la guía, escribe la dirección completa:

```
Ver la [documentación de Zoom](https://support.zoom.com).
```

Se abren en otra pestaña.

## Varias sedes en un mismo documento

Algunos procedimientos son iguales en todas las sedes y otros cambian. Recomendación:

| Tipo | Cómo documentarlo |
|---|---|
| Igual en todas | Una sola página. Si hay que elegir la sede, dilo en un paso: «Seleccionar el **sitio** de la sede». |
| Cambia por sede | Una página por sede, con la sede en el título: `Sede Centro · Dar de alta un área común`. |
| Datos de cada sede | Una página de referencia con una tabla: número principal, rango de extensiones, sitio, contactos. Enlázala desde los procedimientos. |

**Truco del título.** Si el título lleva un punto medio (` · `), en el menú solo se ve lo que
va después, pero el buscador encuentra el título completo. Así, `Sede Centro · Dar de alta un
área común` aparece en el menú como «Dar de alta un área común» y de todos modos se encuentra
buscando «Centro». Lo mismo sirve para los modelos de teléfono: `GRP2670 · Transferir`.

## Ordenar, mover y eliminar

| Quiero | Cómo |
|---|---|
| Cambiar el orden | Arrastra la página, categoría o sección con el asa `⠿` que aparece al pasar el cursor. |
| Cambiar de categoría | Abre «Datos» de la página y elige otra. |
| Ocultar sin borrar | Cámbiala a estado **borrador**: no sale en el archivo entregado. |
| Eliminar | El botón del bote de basura. Revisa antes si otras páginas la enlazan. |
| Cambiar el identificador | En «Datos», el campo del final. Si lo cambias, actualiza los enlaces `#…` que apuntaban a él. |

## Secciones, categorías y tareas frecuentes

Una **sección** es cada botón del menú del cliente. Al crearla puedes indicar:

- **Descripción:** se muestra bajo el buscador, en el inicio de la sección.
- **Estado:** si la pones *en preparación*, aparece marcada así para el cliente.
- **Ejemplo del buscador:** el texto gris dentro del campo de búsqueda.

Las **categorías** agrupan páginas dentro de una sección y son los encabezados del menú.

## Si algo no se ve como esperabas

| Lo que pasa | Por qué | Cómo se arregla |
|---|---|---|
| La captura sale pegada al texto de arriba | No está sola en su línea | Déjale una línea vacía antes y después. |
| Los pasos no salen junto a su captura | Hay un título, una nota o una tabla entre la captura y los pasos | Quítalo, o usa **negritas** en vez del título. |
| La numeración vuelve a empezar en 1 | Cada captura reinicia la cuenta | Escribe el número real: `4.` |
| Una sub-viñeta sale al mismo nivel | Falta la sangría | Pon tres espacios antes del guion. |
| Aparece el recuadro ámbar de avisos | Falta una imagen o un enlace no lleva a ninguna página | Revisa el nombre; los identificadores se ven bajo el título de cada página. |
| La tabla sale como texto corrido | Falta la línea de guiones bajo los encabezados | Agrega `|---|---|` en la segunda línea. |
| Un acento se ve raro | El texto se pegó desde Word | Vuelve a escribir esa palabra, o pega sin formato. |

## Antes de entregar

- Todas las páginas que deban verse, en estado **publicada**.
- Ningún aviso pendiente en el editor.
- El buscador encuentra cada página con dos o tres palabras distintas. Si no, agrega etiquetas.
- Las capturas corresponden a la versión actual del portal. Las interfaces cambian seguido.

> **Importante:** el archivo que recibe el cliente **no está cifrado**. Si incluyes accesos o
> contraseñas, trátalo como información confidencial. Otra opción es dejar en la guía solo las
> direcciones y los usuarios, y entregar las contraseñas por un canal aparte.
