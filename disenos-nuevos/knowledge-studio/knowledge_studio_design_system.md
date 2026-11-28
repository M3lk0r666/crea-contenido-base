---
name: "Knowledge Studio"
description: "Sistema editorial de documentación y aprendizaje con estética de libro digital contemporáneo, paleta verde profundo y terracota sobre papel cálido, e iconografía SVG lineal."
---

# Knowledge Studio — Design System

## Overview

**Knowledge Studio** es un sistema visual editorial diseñado para la lectura prolongada, consulta técnica y aprendizaje autodirigido en documentos HTML autocontenidos y portales de conocimiento offline. Su personalidad combina la calma y elegancia de una publicación editorial contemporánea con la precisión funcional de un manual técnico profesional.

- **Estilo visual:** Editorial minimalista y cálido. Amplios espacios en blanco, jerarquía tipográfica marcada (serif para títulos de capítulo, sans-serif humanista para lectura fluida, monoespaciada para comandos y parámetros), bordes suaves y ausencia total de sombras pesadas o degradados llamativos.
- **Audiencia:** Personal técnico, administradores de sistemas, docentes y usuarios finales (ej. Universidad Autónoma de la Ciudad de México — infraestructura de voz IP Netjer Networks) que consultan procedimientos, tutoriales y guías de referencia sin conexión.
- **Regla de iconografía:** Utilizar exclusivamente iconos **SVG inline** con estilo editorial de trazos redondeados (`stroke-linecap="round"`, `stroke-linejoin="round"`, `stroke-width="1.75"`), acompañados siempre de su etiqueta textual en bloques de llamada. No utilizar fuentes de iconos externas (como Material Symbols).

---

## Colors

La paleta parte de un fondo de papel cálido (`#F6F3EC`) que reduce la fatiga visual en sesiones largas, acompañado de superficies blancas puras (`#FFFFFF`) para los lienzos de lectura y un tono salvia suave (`#E7EFE8`) para bloques complementarios. El verde profundo (`#285C4D`) ancla la identidad y la navegación activa, mientras el terracota cálido (`#C47D45`) aporta acentos editoriales configurables.

```yaml
colors:
  primary: "#285C4D"
  on-primary: "#FFFFFF"
  primary-container: "#E7EFE8"
  on-primary-container: "#1A4F41"
  secondary: "#C47D45"
  on-secondary: "#191C1B"
  secondary-text: "#8C4F1B"
  secondary-container: "#FFEDE3"
  on-secondary-container: "#4F2500"
  background: "#F6F3EC"
  on-background: "#262C29"
  surface: "#FFFFFF"
  on-surface: "#262C29"
  surface-alt: "#E7EFE8"
  on-surface-alt: "#262C29"
  surface-muted: "#F0F1EE"
  on-surface-muted: "#58605C"
  text-secondary: "#5D645E"
  outline: "#D9DED8"
  outline-subtle: "#E8ECE7"
  success: "#15803D"
  on-success: "#FFFFFF"
  success-container: "#ECFDF3"
  on-success-container: "#003916"
  warning: "#9B4500"
  on-warning: "#FFFFFF"
  warning-container: "#FFEDE5"
  on-warning-container: "#532200"
  error: "#B91C1C"
  on-error: "#FFFFFF"
  error-container: "#FFEDEA"
  on-error-container: "#690005"
  info: "#1D5E7A"
  on-info: "#FFFFFF"
  info-container: "#E2F3FF"
  on-info-container: "#003548"
```

---

## Typography

Jerarquía editorial clara que separa la voz narrativa de la instrucción técnica. **Source Serif 4** otorga autoridad y calidez a los títulos de capítulo y sección; **Open Sans** garantiza legibilidad óptima en párrafos extensos y listas de pasos; **Source Code Pro** distingue comandos, rutas, parámetros SIP/TLS y fragmentos de configuración.

```yaml
typography:
  display-lg:
    fontFamily: "Source Serif 4"
    fontSize: 40px
    fontWeight: 600
    lineHeight: 48px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Source Serif 4"
    fontSize: 30px
    fontWeight: 600
    lineHeight: 38px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Source Serif 4"
    fontSize: 32px
    fontWeight: 600
    lineHeight: 40px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Source Serif 4"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 32px
    letterSpacing: -0.15px
  headline-sm:
    fontFamily: "Open Sans"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Open Sans"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: 0px
  title-md:
    fontFamily: "Open Sans"
    fontSize: 15px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Open Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 27px
    letterSpacing: 0px
  body-md:
    fontFamily: "Open Sans"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Open Sans"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0.1px
  label-lg:
    fontFamily: "Open Sans"
    fontSize: 13px
    fontWeight: 600
    lineHeight: 18px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Open Sans"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.6px
  mono-md:
    fontFamily: "Source Code Pro"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 22px
    letterSpacing: 0px
  mono-sm:
    fontFamily: "Source Code Pro"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

---

## Layout & Spacing

El sistema utiliza una estructura de **tres zonas fijas en escritorio**: barra superior discreta de herramientas de lectura (`56px`), barra lateral izquierda tipo índice de libro digital (`272px`, colapsable) y lienzo central de lectura fluida con anchura controlada (`max-w-[74ch]` para prosa, acompañado opcionalmente por un índice contextual derecho `220px` en pantallas anchas). En pantallas pequeñas, la barra lateral se oculta tras un botón de menú y las columnas múltiples colapsan a una sola columna.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 32px
```

---

## Elevation & Depth

La profundidad se construye mediante **capas tonales planas y bordes suaves de 1px** (`#D9DED8`), evitando sombras paralelas intensas. El fondo general (`#F6F3EC`) actúa como escritorio sobre el cual reposan las tarjetas blancas (`#FFFFFF`) y los bloques complementarios (`#E7EFE8`). Solo los controles flotantes o menús desplegables utilizan una sombra ambiental mínima casi imperceptible.

---

## Shapes

Geometría serena con esquinas suavemente redondeadas que evocan papelería editorial moderna sin resultar infantiles.

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 20px
  full: 9999px
```

---

## Motion & Micro-interaction

Transiciones breves y silenciosas que acompañan la lectura sin distraer. Respeta `prefers-reduced-motion` y solo anima `opacity`, `color` y `transform`.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

---

## Voice & Content Strategy

- **Tono de voz:** Claro, instructivo, sereno y preciso. Evita tecnicismos innecesarios cuando explica conceptos y mantiene rigor exacto al nombrar comandos, puertos o rutas.
- **Capitalización:** Tipo oración (*Sentence case*) en encabezados, títulos de capítulos, botones y etiquetas de navegación.
- **Idioma y etiquetas:** Español neutro técnico. Los botones nombran acciones concretas ("Abrir colección", "Copiar comando", "Ampliar figura", "Siguiente capítulo").
- **Parámetros de demostración:** Todo dato técnico de ejemplo (IPs, dominios, extensiones) debe identificarse claramente como parámetro de referencia o demostración.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Accordion** → `@components/accordion.html` — `accordion-single`, `accordion-group`
- **Alert** → `@components/alert.html` — `alert-info`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
