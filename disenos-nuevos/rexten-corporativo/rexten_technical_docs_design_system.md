---
name: "Rexten Technical Docs"
description: "Sistema de diseño técnico, sobrio y minimalista para la plantilla de documentación corporativa de REXTEN Global Communications."
---

## Overview

**Rexten Technical Docs** es un sistema de diseño editorial y técnico para el visualizador final de documentación de **REXTEN Global Communications** (manuales de usuario, procedimientos operativos, guías de telefonía IP, topologías de red y documentación de infraestructura tecnológica).

Inspirado en la claridad estructural de **Apache Guacamole** y **OpenDocs Reference**, prioriza la legibilidad prolongada, la jerarquía tipográfica nítida y el predominio del blanco sobre cualquier adorno visual. La interfaz debe sentirse como un manual de ingeniería en telecomunicaciones: precisa, confiable, directa y libre de ruido administrativo (sin dashboards, métricas KPI, avatares, degradados ni glassmorphism).

## Colors

La paleta combina la identidad corporativa de REXTEN (azul eléctrico `#1000F5` usado estratégicamente en logotipo, indicadores de selección y acentos de enfoque; negro corporativo `#000000`; blanco `#FFFFFF`) con azules funcionales de alto contraste y neutros azulados muy claros. Los colores semánticos de estado (información, éxito, advertencia y peligro) permanecen independientes de la personalización corporativa.

- **Identidad REXTEN:** `electric-blue` (`#1000F5`) reservado exclusivamente para el símbolo del logotipo, la línea vertical de elemento activo y estados de enfoque. Nunca se usa en grandes superficies.
- **Azules funcionales:** `primary` (`#003D9B`) para títulos principales, encabezados de sección, navegación activa y botones primarios; `action` (`#0052CC`) para enlaces, referencias cruzadas y navegación anterior/siguiente; `secondary` (`#285AB9`) y `selected-container` (`#DAE2FF`) para estados seleccionados.
- **Neutros y superficies:** Predominio de `surface` (`#FFFFFF`), superficies auxiliares `surface-aux` (`#F4F5F7`) y `surface-secondary` (`#F3F3FD`) para bloques de código, encabezados de tabla y notas, y bordes finos `outline` (`#C3C6D6`).

```yaml
colors:
  electric-blue: "#1000F5"
  brand-black: "#000000"
  brand-white: "#FFFFFF"
  primary: "#003D9B"
  on-primary: "#FFFFFF"
  action: "#0052CC"
  on-action: "#FFFFFF"
  secondary: "#285AB9"
  on-secondary: "#FFFFFF"
  accent-light: "#709BFE"
  selected-container: "#DAE2FF"
  on-selected-container: "#001848"
  surface: "#FFFFFF"
  surface-aux: "#F4F5F7"
  surface-secondary: "#F3F3FD"
  surface-elevated: "#EDEDF8"
  outline: "#C3C6D6"
  on-surface: "#191B23"
  on-surface-variant: "#434654"
  on-surface-muted: "#737685"
  info: "#0052CC"
  info-container: "#EEF0FF"
  on-info-container: "#001848"
  success: "#137333"
  success-container: "#E6F4EA"
  on-success-container: "#0D5325"
  warning: "#B06000"
  warning-container: "#FEF7E0"
  on-warning-container: "#5C3000"
  danger: "#BA1A1A"
  danger-container: "#FFDAD6"
  on-danger-container: "#410002"
```

## Typography

Se utiliza **Inter** como familia tipográfica principal para encabezados, cuerpo de lectura y controles de navegación, acompañada de **Source Code Pro** para bloques de comandos, código en línea, rutas técnicas y parámetros SIP/TLS. El interlineado del contenido se mantiene entre `1.65` y `1.75` para lectura prolongada sin fatiga visual, con soporte relativo para escalado de zoom (`100%`, `130%`, `Auto`).

Icons: Inline SVG (familia original de iconos SVG lineales de 1.75px de trazo, autocontenidos, sin dependencias externas de Material Symbols).

```yaml
typography:
  headline-xl:
    fontFamily: "Inter"
    fontSize: 34px
    fontWeight: 600
    lineHeight: 42px
    letterSpacing: -0.5px
  headline-xl-mobile:
    fontFamily: "Inter"
    fontSize: 26px
    fontWeight: 600
    lineHeight: 34px
    letterSpacing: -0.3px
  headline-lg:
    fontFamily: "Inter"
    fontSize: 26px
    fontWeight: 600
    lineHeight: 34px
    letterSpacing: -0.3px
  headline-md:
    fontFamily: "Inter"
    fontWeight: 600
    fontSize: 21px
    lineHeight: 28px
    letterSpacing: -0.2px
  headline-sm:
    fontFamily: "Inter"
    fontSize: 17px
    fontWeight: 600
    lineHeight: 24px
  body-lg:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 27px
  body-md:
    fontFamily: "Inter"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 25px
  nav-md:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
  nav-sm:
    fontFamily: "Inter"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
  meta-sm:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
  code-md:
    fontFamily: "Source Code Pro"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 20px
  label-lg:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
  label-sm:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
```

## Layout & Spacing

Arquitectura adaptable de tres columnas inspirada en Apache Guacamole:
- **Barra superior fija (`52px`):** Fondo blanco con borde inferior fino (`#C3C6D6`), botón para colapsar sidebar, buscador global (`Ctrl + K`), controles de zoom (`A−`, indicador `%`, `A+`, `Auto`, `100%`), pantalla completa, impresión y toggle de índice derecho.
- **Sidebar izquierdo (`272px`):** Fondo blanco o `#F4F5F7`, borde derecho fino, logotipo original de REXTEN arriba, selector de documento/versión, navegación jerárquica desplegable con sangrías y desplazamiento independiente.
- **Área central de lectura (`760px` a `960px`):** Superficie blanca continua con amplio espacio en blanco, sin envolver cada sección en tarjetas.
- **Índice contextual derecho (`224px`):** «En esta página», sticky, fondo blanco, separador izquierdo fino, ocultamiento automático en laptops o zoom elevado (`130%+`).

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 40px
  page-margin: 32px
```

## Elevation & Depth

Superficies planas sobre blanco (`#FFFFFF`) separadas por líneas divisorias finas (`1px solid #C3C6D6`) y cambios tonales sutiles (`#F4F5F7`, `#F3F3FD`). Las sombras se limitan al mínimo indispensable en menús desplegables o resultados de búsqueda flotantes. Prohibidos los degradados, efectos neón y glassmorphism (`backdrop-blur`).

## Shapes

Esquinas ligeramente redondeadas de carácter técnico y preciso, estrictamente entre `4px` y `6px` para controles, bloques de código, tablas y avisos informativos.

```yaml
rounded:
  sm: 4px
  DEFAULT: 6px
  md: 6px
  lg: 6px
  full: 9999px
```

## Motion & Micro-interaction

Transiciones rápidas y discretas (`100ms–150ms`) únicamente en color, opacidad y desplazamiento de paneles laterales. Sin animaciones decorativas ni bucles.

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
    duration: 140ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

Tono técnico, preciso, claro y corporativo en español neutro profesional. Uso de infinitivo o imperativo directo en pasos operativos («Acceda al portal», «Verifique el estado de la troncal»). Los datos de ejemplo en procedimientos técnicos deben identificarse claramente como demostración, sin inventar credenciales, teléfonos ni direcciones de soporte reales.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Alert** → `@components/alert.html` — `alert-info`
- **Breadcrumb** → `@components/breadcrumb.html` — `breadcrumb-standard`, `breadcrumb-with-icon`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Searchbar** → `@components/searchbar.html` — `searchbar-standard`, `searchbar-with-suggestions`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`

## Do's and Don'ts

- **Do:** Mantener el predominio del blanco y el texto grafito (`#191B23`) para lectura prolongada.
- **Do:** Usar iconos SVG lineales propios embebidos (`stroke-width="1.75"`) y variables CSS semánticas para permitir personalización de color primario/secundario.
- **Do:** Acompañar siempre el color con icono y etiqueta textual en bloques informativos (`Nota`, `Consejo`, `Importante`, `Precaución`, `Advertencia`, `Peligro`, `Resultado satisfactorio`, `Seguridad`).
- **Don't:** No convertir el visualizador en un dashboard ni incluir tarjetas KPI, gráficas, avatares de usuario, notificaciones ni menús de administración.
- **Don't:** No usar menús laterales oscuros, grandes superficies en azul eléctrico `#1000F5`, degradados ni `backdrop-blur`.
- **Don't:** No envolver cada párrafo o paso numerado en tarjetas pesadas; priorizar flujo editorial continuo.
