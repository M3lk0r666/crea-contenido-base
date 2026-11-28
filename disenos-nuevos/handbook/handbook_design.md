---
name: "Netjer / UACM — Manual Técnico Ilustrado"
description: "Sistema de diseño editorial técnico de alto contraste inspirado en manuales ilustrados impresos para la documentación de Netjer Networks y la Universidad Autónoma de la Ciudad de México."
---

## Overview

Este sistema de diseño transforma la documentación técnica de **Netjer Networks / UACM** en un manual técnico ilustrado moderno: legible como un libro impreso de referencia rápida y funcional como una aplicación web profesional.

La personalidad visual combina **claridad editorial educativa** con **precisión de ingeniería**: papel blanco y gris cálido para lectura prolongada sin fatiga, tinta negra profunda para jerarquías nítidas, amarillo señal para encabezados, marcadores de capítulo e indicadores activos, y un sistema propio de iconografía didáctica en SVG con trazos negros visibles y colores planos. No utiliza sombras difusas ni efectos de cristal; la profundidad se construye mediante contraste tipográfico, filetes negros y bloques didácticos claramente diferenciados.

## Colors

La paleta se ancla en el binomio editorial **Amarillo Principal (`#FFD600`)** y **Negro Tinta (`#171717`)** sobre superficies de lectura blancas y gris papel (`#F5F5F2`, `#E8E8E4`). Los dos colores predominantes se exponen también como variables CSS (`--color-brand-primary` y `--color-brand-ink`) para permitir su personalización desde el aplicativo original sin alterar la estructura.

- **Amarillo Principal (`brand-yellow`) y Negro (`brand-ink`):** Dominan la identidad visual en encabezados de capítulo, numeración de pasos, etiquetas de categoría, selección activa de la barra lateral y botones principales.
- **Superficies de lectura (`surface`, `surface-paper`, `surface-secondary`):** Blancos y grises cálidos neutros que garantizan una lectura cómoda en monitores Full HD, 2K y 4K.
- **Semántica didáctica (`info`, `success`, `danger`):** Reservada exclusivamente para los bloques didácticos (*Consejo Técnico*, *¡Cuidado!*, *Recuerda*, *Detalle Técnico*, *Comprobación*, *Para Profundizar*) y estados de validación técnica.

```yaml
colors:
  brand-yellow: "#FFD600"
  on-brand-yellow: "#171717"
  brand-ink: "#171717"
  on-brand-ink: "#FFFFFF"
  surface: "#FFFFFF"
  on-surface: "#171717"
  surface-paper: "#F5F5F2"
  on-surface-paper: "#171717"
  surface-secondary: "#E8E8E4"
  on-surface-secondary: "#171717"
  surface-ink: "#171717"
  on-surface-ink: "#FFFFFF"
  info: "#2776C7"
  on-info: "#FFFFFF"
  info-container: "#EBF1FF"
  on-info-container: "#00315D"
  success: "#279B55"
  on-success: "#00210C"
  success-container: "#E9F8EE"
  on-success-container: "#003919"
  warning-container: "#FFF0C4"
  on-warning-container: "#221B00"
  danger: "#D94A38"
  on-danger: "#101010"
  danger-container: "#FFEDEA"
  on-danger-container: "#680100"
  outline: "#5D5F5D"
  outline-variant: "#D0D0CA"
  muted: "#454745"
```

## Typography

La tipografía emula la jerarquía de un manual técnico impreso contemporáneo:

- **Títulos y capítulos (`Red Hat Display`):** Sans-serif geométrica de alto impacto en pesos `700` y `800` para títulos de capítulo, numeración visible y encabezados de sección.
- **Lectura prolongada (`Reddit Sans`):** Sans-serif humanista de apertura amplia y excelente legibilidad en párrafos largos, tablas de configuración y listas de pasos, compatible con controles de zoom (`A−`, `100%`, `A+`, `Auto`).
- **Código, IPs y parámetros (`Source Code Pro`):** Monoespaciada nítida con `tabular-nums` para direcciones IP, puertos SIP/TLS, VLANs, comandos CLI y tablas técnicas.

**Regla de iconografía (Inline SVG obligatorio):** No cargar ni utilizar fuentes de iconos (como Material Symbols) ni emojis. Todos los iconos —tanto los de interfaz como las 7 familias didácticas (*Consejo Técnico*, *¡Cuidado!*, *Recuerda*, *Detalle Técnico*, *Comprobación*, *Para Profundizar*, *Paso Importante*)— deben implementarse mediante `<svg>` inline autocontenido con trazos negros (`#171717`) visibles, siluetas sencillas y rellenos planos.

```yaml
typography:
  display-lg:
    fontFamily: "Red Hat Display"
    fontSize: 40px
    fontWeight: 800
    lineHeight: 46px
    letterSpacing: -0.75px
  display-lg-mobile:
    fontFamily: "Red Hat Display"
    fontSize: 30px
    fontWeight: 800
    lineHeight: 36px
    letterSpacing: -0.5px
  headline-lg:
    fontFamily: "Red Hat Display"
    fontSize: 30px
    fontWeight: 800
    lineHeight: 36px
    letterSpacing: -0.4px
  headline-md:
    fontFamily: "Red Hat Display"
    fontSize: 22px
    fontWeight: 700
    lineHeight: 28px
    letterSpacing: -0.25px
  title-lg:
    fontFamily: "Red Hat Display"
    fontSize: 18px
    fontWeight: 700
    lineHeight: 24px
    letterSpacing: -0.1px
  title-md:
    fontFamily: "Reddit Sans"
    fontSize: 16px
    fontWeight: 700
    lineHeight: 22px
  body-lg:
    fontFamily: "Reddit Sans"
    fontSize: 17px
    fontWeight: 400
    lineHeight: 28px
  body-md:
    fontFamily: "Reddit Sans"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 24px
  label-lg:
    fontFamily: "Reddit Sans"
    fontSize: 13px
    fontWeight: 700
    lineHeight: 18px
    letterSpacing: 0.3px
  label-sm:
    fontFamily: "Reddit Sans"
    fontSize: 11px
    fontWeight: 700
    lineHeight: 14px
    letterSpacing: 0.8px
  code-md:
    fontFamily: "Source Code Pro"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 22px
  code-sm:
    fontFamily: "Source Code Pro"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 18px
```

## Layout & Spacing

El visor de documentación sigue una **retícula editorial adaptable** pensada para escritorio (Full HD 1280px–1920px, 2K y 4K) con barra superior fija, índice lateral de libro técnico (`272px`) y área central de lectura optimizada a `65ch–78ch` para evitar líneas interminables en monitores ultra anchos. Las vistas con panel contextual incorporan una columna derecha (`312px`) para notas técnicas, parámetros y enlaces relacionados. La escala de espaciado parte de una unidad base de `4px`.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

Se evita la elevación por sombras difusas o desenfoques. La jerarquía entre papel, tarjetas de capítulo, figuras técnicas y bloques didácticos se logra mediante **bordes nítidos de `1px` y `2px`** en tinta negra (`#171717`) o gris estructural (`#D0D0CA`), complementados en elementos clave (tarjetas de colección, botones primarios y recuadros de pasos críticos) con un filete sólido inferior o desplazamiento editorial de `2px` en negro.

## Shapes

Las esquinas son contenidas y técnicas: radios pequeños (`4px` a `8px`) en tarjetas, tablas, recuadros didácticos y campos de búsqueda para evocar papel impreso y fichas técnicas, reservando `9999px` exclusivamente para los círculos numerados de pasos y etiquetas compactas.

```yaml
rounded:
  sm: 4px
  DEFAULT: 6px
  md: 8px
  lg: 12px
  full: 9999px
```

## Motion & Micro-interaction

Las transiciones son secas, rápidas y funcionales: el cambio de estado en botones, filtros y elementos del índice lateral responde en `100ms` sin animaciones decorativas ni bucles. Se respeta `prefers-reduced-motion` y el cambio de escala tipográfica (`A−`, `100%`, `A+`, `Auto`) ajusta únicamente la variable de tamaño de lectura sin reordenar la retícula.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
```

## Voice & Content Strategy

El tono es **didáctico, directo y técnicamente riguroso** en español institucional (UACM / Netjer Networks). Se evitan muletillas comerciales y se priorizan verbos de acción concretos (*Consultar capítulo*, *Verificar registro SIP*, *Aplicar cambios*). Los encabezados de capítulos conservan su numeración jerárquica (`1.1.1`, `2.2.1`) y los recuadros didácticos usan siempre las siete etiquetas canónicas: **CONSEJO TÉCNICO**, **¡CUIDADO!**, **RECUERDA**, **DETALLE TÉCNICO**, **COMPROBACIÓN**, **PARA PROFUNDIZAR** y **PASO IMPORTANTE**.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Alert** → `@components/alert.html`: `alert-info`
- **Button** → `@components/button.html`: `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html`: `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Searchbar** → `@components/searchbar.html`: `searchbar-standard`, `searchbar-with-suggestions`
- **Table** → `@components/table.html`: `table-standard`, `table-interactive`, `table-selectable`
