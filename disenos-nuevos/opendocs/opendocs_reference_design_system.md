---
name: "OpenDocs Reference"
description: "Plantilla minimalista de documentación técnica inspirada en Apache Guacamole, optimizada para lectura prolongada, jerarquía tipográfica clara y portabilidad autocontenida."
---

## Overview

**OpenDocs Reference** es un sistema de diseño para visores de documentación técnica, manuales operativos, guías de usuario y procedimientos paso a paso. Su estética sigue la tradición de documentación técnica de ingeniería (inspirada en la documentación oficial de Apache Guacamole): fondo blanco uniforme, amplio espacio en blanco, bordes finos discretos, escasa decoración y máxima legibilidad.

La interfaz nunca compite con el contenido. No utiliza degradados, efectos glassmorphism, tarjetas decorativas innecesarias ni bloques de color saturado. Todo el sistema está pensado para funcionar en entornos locales sin conexión y con variables CSS semánticas configurables para adaptar los colores primario y secundario de cada cliente.

## Colors

La paleta parte de un fondo blanco puro (`#FFFFFF`) con texto principal en azul pizarra oscuro (`#243244`) y un azul técnico (`#2563EB`) reservado para enlaces, indicadores de sección activa y controles interactivos clave. Las superficies auxiliares (`#F1F3F5`) y bordes (`#DCE1E6`) delimitan tablas, bloques de código y paneles de navegación sin peso visual.

Los bloques informativos utilizan colores semánticos independientes (información, consejo, importante, advertencia/peligro) con encabezados suavemente tintados y cuerpo blanco.

```yaml
colors:
  primary: "#2563EB"
  on-primary: "#FFFFFF"
  primary-subtle: "#EEF0FF"
  on-primary-subtle: "#002A78"
  secondary: "#243244"
  on-secondary: "#FFFFFF"
  surface: "#FFFFFF"
  on-surface: "#243244"
  surface-aux: "#F1F3F5"
  on-surface-aux: "#243244"
  border: "#DCE1E6"
  text-secondary: "#64748B"
  code-bg: "#F8FAFC"
  code-border: "#DCE1E6"
  info: "#2563EB"
  on-info: "#FFFFFF"
  info-container: "#EBF3FE"
  on-info-container: "#002A78"
  success: "#15803D"
  on-success: "#FFFFFF"
  success-container: "#ECFDF3"
  on-success-container: "#003914"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-container: "#FEF6E7"
  on-warning-container: "#4D2600"
  danger: "#B91C1C"
  on-danger: "#FFFFFF"
  danger-container: "#FEF2F2"
  on-danger-container: "#690005"
```

## Typography

Se emplea una tríada tipográfica técnica y altamente legible: **Schibsted Grotesk** para encabezados jerárquicos, **Lato** para párrafos de lectura prolongada, listas, tablas y navegación, y **Source Code Pro** para comandos, rutas, parámetros técnicos y código en línea.

Todos los iconos del sistema deben renderizarse como **iconos SVG lineales integrados** (`stroke="currentColor"`, `stroke-width="1.75"`, 16px a 20px), sin cargar fuentes de iconos externas ni Material Symbols.

```yaml
typography:
  display-lg:
    fontFamily: "Schibsted Grotesk"
    fontSize: 36px
    fontWeight: 600
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Schibsted Grotesk"
    fontSize: 28px
    fontWeight: 600
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Schibsted Grotesk"
    fontSize: 28px
    fontWeight: 600
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Schibsted Grotesk"
    fontSize: 22px
    fontWeight: 600
    lineHeight: 30px
    letterSpacing: -0.1px
  headline-sm:
    fontFamily: "Schibsted Grotesk"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Schibsted Grotesk"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Lato"
    fontSize: 15px
    fontWeight: 700
    lineHeight: 22px
    letterSpacing: 0px
  title-sm:
    fontFamily: "Lato"
    fontSize: 13px
    fontWeight: 700
    lineHeight: 18px
    letterSpacing: 0.2px
  body-lg:
    fontFamily: "Lato"
    fontSize: 17px
    fontWeight: 400
    lineHeight: 28px
    letterSpacing: 0px
  body-md:
    fontFamily: "Lato"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 25px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Lato"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Lato"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Lato"
    fontSize: 13px
    fontWeight: 600
    lineHeight: 18px
    letterSpacing: 0px
  label-sm:
    fontFamily: "Lato"
    fontSize: 11px
    fontWeight: 700
    lineHeight: 16px
    letterSpacing: 0.4px
  code-md:
    fontFamily: "Source Code Pro"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  code-sm:
    fontFamily: "Source Code Pro"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

El visor utiliza una distribución adaptable de **tres columnas**:

1. **Sidebar izquierdo** (`272px` de ancho): navegación jerárquica colapsable con desplazamiento independiente, selector de documento y línea vertical primaria (`2px`–`3px`) en el elemento activo.
2. **Barra superior fija** (`52px` de alto): blanca, compacta, con borde inferior de `1px` (`#DCE1E6`), botón de sidebar, buscador global único (`Ctrl + K`), controles de zoom (`A−`, indicador, `A+`, `Auto`, `100%`), pantalla completa y logotipo institucional.
3. **Área central de lectura** (`760px` a `1000px` de ancho máximo): centrada con generoso margen lateral, flujo editorial continuo sin envolver cada párrafo en tarjetas.
4. **Sidebar derecho «En esta página»** (`220px` de ancho): índice contextual discreto que se oculta automáticamente en pantallas estrechas o en modo de lectura ampliado cuando el espacio disponible es insuficiente.

```yaml
spacing:
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 32px
  2xl: 48px
  3xl: 64px
```

## Elevation & Depth

Superficie plana y limpia. La jerarquía se construye mediante tipografía, espacio en blanco, divisores horizontales de `1px` (`#DCE1E6`) y fondos sutiles (`#F1F3F5`). Las sombras se evitan por completo salvo una elevación mínima casi imperceptible en bloques informativos o capturas de pantalla anotadas. Prohibido el uso de degradados y glassmorphism.

## Shapes

Geometría sobria y funcional con radios contenidos: `4px` en bloques de código, botones compactos, badges y bloques informativos tipo Apache Guacamole; `6px` en campos de entrada y contenedores de capturas anotadas.

```yaml
rounded:
  none: 0px
  sm: 2px
  DEFAULT: 4px
  md: 6px
  lg: 8px
  full: 9999px
```

## Motion & Micro-interaction

Transiciones secas, rápidas y funcionales para estados hover, despliegue de categorías en el menú lateral y cambio de nivel de zoom. Sin animaciones decorativas ni bucles.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 180ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-in
```

## Voice & Content Strategy

- **Tono:** Técnico, claro, directo y sin adornos comerciales. Orientado a ingenieros, administradores de telefonía y personal operativo.
- **Mayúsculas:** Tipo oración (*sentence case*) en títulos, subtítulos, botones y elementos de navegación.
- **Enlaces:** Texto descriptivo en azul (`#2563EB`) con subrayado explícito en el cuerpo del documento.
- **Valores de ejemplo:** Todo parámetro de red, IP, dominio o credencial de demostración debe identificarse claramente como ejemplo ilustrativo.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Alert** → `@components/alert.html` — `alert-info`
- **Breadcrumb** → `@components/breadcrumb.html` — `breadcrumb-standard`, `breadcrumb-with-icon`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`

## Do's and Don'ts

- **Hacer:** Mantener el fondo `#FFFFFF` uniforme en las tres columnas; usar bloques informativos con encabezado ligeramente coloreado, icono SVG pequeño, borde lateral y cuerpo blanco; usar variables CSS semánticas (`--od-primary`, `--od-secondary`) en `:root` para permitir personalización.
- **No hacer:** No usar degradados, glassmorphism, sombras pesadas, tarjetas decorativas alrededor de párrafos normales, ni duplicar el buscador en la barra lateral. No usar Material Symbols ni fuentes de iconos externas; usar únicamente `<svg>` inline.
