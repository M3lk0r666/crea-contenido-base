---
name: "Editorial Sand — Professional Content Studio"
description: "Warm editorial minimalism for a technical documentation creation and publishing studio, pairing sand-toned surfaces with crisp Inter typography and linear Remix Icons across light and dark modes."
---

## Overview

**Editorial Sand** transforms a technical documentation management portal into a refined, contemporary editorial studio. Designed for technical writers, documentation leads, and administrators who author, organize, build, and publish client-facing manuals, infrastructure guides, and operational procedures, the interface balances warm tactile surfaces with high-density functional precision.

- **Personality:** Editorial, composed, precise, and unhurried. Inspired by modern publishing studios and high-efficiency engineering tools, it avoids generic SaaS templates, heavy shadows, and decorative clutter.
- **Hierarchy:** Clear typographic contrast using **Inter** for all functional UI (navigation, tables, forms, controls, editor) and **Playfair Display** reserved strictly for featured editorial headings and brand identity moments.
- **Surface Discipline:** Tonal layering over warm sand and charcoal neutrals, restrained 1px borders, and moderate corner radii.

## Colors

The palette is anchored in warm sand neutrals for light mode and deep warm charcoal surfaces for dark mode (avoiding pure `#000000` or cool blue-gray casts). Brand accent `#82734F` (light) and `#C7B58A` (dark) signal primary actions, active navigation, and focus states. Semantic status colors (`success`, `warning`, `error`, `info`) remain independent of the brand hue and meet WCAG AA contrast in both modes.

```yaml
colors:
  light:
    background: "#F3F0EA"
    on-background: "#292824"
    surface: "#FFFEFC"
    on-surface: "#292824"
    on-surface-muted: "#635D52"
    surface-secondary: "#EAE6DE"
    on-surface-secondary: "#292824"
    border: "#DCD6CC"
    primary: "#82734F"
    on-primary: "#FFFFFF"
    primary-hover: "#6B5D3B"
    primary-soft: "#EDE8DC"
    on-primary-soft: "#524525"
    success: "#2E6F4E"
    on-success: "#FFFFFF"
    success-soft: "#E4F1EA"
    on-success-soft: "#1E4D35"
    warning: "#9A5B13"
    on-warning: "#FFFFFF"
    warning-soft: "#F7EBDD"
    on-warning-soft: "#6E3F0B"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-soft: "#F9E3E2"
    on-error-soft: "#7E1010"
    info: "#3A5F82"
    on-info: "#FFFFFF"
    info-soft: "#E6EEF5"
    on-info-soft: "#264059"
  dark:
    background: "#171614"
    on-background: "#F0EDE6"
    surface: "#211F1C"
    on-surface: "#F0EDE6"
    on-surface-muted: "#B4AB9C"
    surface-secondary: "#2B2823"
    on-surface-secondary: "#F0EDE6"
    border: "#3B3730"
    primary: "#C7B58A"
    on-primary: "#171614"
    primary-hover: "#D7C59B"
    primary-soft: "#332E24"
    on-primary-soft: "#E5D7B3"
    success: "#6FC297"
    on-success: "#10281B"
    success-soft: "#1D3327"
    on-success-soft: "#95D9B5"
    warning: "#E0A458"
    on-warning: "#2B1904"
    warning-soft: "#36291A"
    on-warning-soft: "#ECC082"
    error: "#F28B82"
    on-error: "#3B0707"
    error-soft: "#3A1E1E"
    on-error-soft: "#F8B4AE"
    info: "#86B0D9"
    on-info: "#102130"
    info-soft: "#1E2B38"
    on-info-soft: "#ACCBE8"
```

## Typography

**Inter** is the workhorse typeface across 95% of the interface: sidebar navigation, tables, forms, buttons, badges, metadata, and editor content. **Playfair Display** is used exclusively for featured editorial display headings (such as workspace greetings and brand wordmark accents) and never in tables, forms, or dense controls. **JetBrains Mono** handles technical identifiers, version tags, and document codes.

Icons: Remix Icon

```yaml
typography:
  display-lg:
    fontFamily: "Playfair Display"
    fontSize: 32px
    fontWeight: 500
    lineHeight: 38px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Playfair Display"
    fontSize: 26px
    fontWeight: 500
    lineHeight: 32px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Inter"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 30px
    letterSpacing: -0.3px
  headline-md:
    fontFamily: "Inter"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: -0.2px
  title-md:
    fontFamily: "Inter"
    fontSize: 15px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: -0.1px
  title-sm:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  body-md:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 21px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Inter"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Inter"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
  label-md:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Inter"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.4px
  mono-sm:
    fontFamily: "JetBrains Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

Desktop-first studio architecture built on a strict **4px / 8px** spacing rhythm. The persistent application shell pairs a `248px` collapsible sidebar with a `52px` compact top bar and a fluid workspace area that adapts per screen family (editorial grid on Workspace, high-density table on Management, responsive 3–4 column gallery on Library, and 3-pane split studio on Editor).

```yaml
spacing:
  xs: 4px
  sm: 8px
  md: 12px
  lg: 16px
  xl: 24px
  2xl: 32px
  3xl: 48px
```

## Elevation & Depth

Hierarchy relies on **tonal surface stepping** (`background` -> `surface-secondary` -> `surface`) and crisp `1px` `border` hairlines rather than drop shadows. Cards use either flat `1px` borders or an ultra-subtle ambient shadow (`0 1px 2px rgba(41, 40, 36, 0.04)`). Glassmorphism, backdrop-blur, neumorphism, and heavy shadows are strictly prohibited.

## Shapes

Moderate, architectural corner radii that keep the studio feeling crisp and functional—never pill-bloated or overly sharp.

```yaml
rounded:
  xs: 4px
  sm: 6px
  DEFAULT: 8px
  md: 10px
  lg: 12px
  full: 9999px
```

## Motion & Micro-interaction

Transitions are immediate and restrained (`120ms`–`200ms`), animating only color, opacity, and transform. No decorative loops or layout-shifting transitions.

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
```

## Voice & Content Strategy

- **Language & Tone:** Clear, professional Spanish with editorial poise. Concise labels, verb-led primary actions (`Nuevo proyecto`, `Nuevo cliente`, `Guardar cambios`), and domain-authentic technical documentation terminology (`Manual`, `Guía`, `Procedimiento`, `Construcción`, `Publicación`).
- **Capitalisation:** Sentence case across all headings, navigation items, buttons, and table headers (`Tu espacio de trabajo`, `Biblioteca de temas`), reserving uppercase solely for compact `11px` sidebar section eyebrows (`ESPACIO DE TRABAJO`, `PRODUCCIÓN`, `ADMINISTRACIÓN`).
- **Numbers & Dates:** Tabular numerals (`tabular-nums`) for all metrics, document counts, and timestamps.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`

## Do's and Don'ts

- **Do** pair every `light-*` color utility with its exact `dark-*` counterpart on theme-aware elements.
- **Do** use linear Remix Icon glyphs (`ri-*-line`) consistently across navigation, toolbars, and cards.
- **Do** preserve each final document theme's own palette inside Library thumbnails and the Editor live preview—never recolor final client documents with Editorial Sand.
- **Don't** use emojis as functional icons, glassmorphism (`backdrop-blur`), heavy shadows, or decorative gradients.
- **Don't** use serif typography inside tables, forms, buttons, or dense administrative controls.
