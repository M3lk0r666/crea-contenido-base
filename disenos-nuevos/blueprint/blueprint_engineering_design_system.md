---
name: "Blueprint Engineering"
description: "Precision technical documentation viewer inspired by engineering blueprints, industrial manuals, and telecommunications schematics."
---

## Overview

**Blueprint Engineering** is a high-precision technical documentation viewer designed for offline, self-contained HTML manuals, operational procedures, and telecommunications infrastructure guides (such as Netjer Networks documentation for UACM).

The aesthetic pairs the structural rigor of an engineering blueprint—fine hairlines, technical figure numbering, schematic diagrams, coordinate callouts, and title-block footers—with the clean readability of modern technical documentation. It is ordered, authoritative, and calm, built for prolonged reading in NOCs and engineering environments.

**Design Style:** Technical / Engineering Blueprint Minimalism. Strictly light-mode, flat tonal surfaces with crisp 1px borders, zero glassmorphism, zero neon, zero decorative blurs, and zero HUD clutter.

**Iconography Rule:** Use **inline geometric linear `<svg>` icons** (`stroke-width="1.5"`, `stroke-linecap="square"`, `stroke-linejoin="miter"`, 16px–24px) inspired by technical schematic symbology (monochrome or two-tone using `currentColor` and `secondary`). **Do NOT load or use Material Symbols or any external icon font.**

## Colors

The palette is anchored on deep blueprint navy (`#12304A`) and technical cyan-blue (`#007EA7`), designed so primary and secondary tokens can be swapped at export time via CSS custom properties while preserving contrast and structural hierarchy.

- **Primary (`#12304A`):** Deep blueprint navy for headers, active navigation states, primary actions, and title-block frames.
- **Secondary (`#007EA7`):** Technical cyan-blue for links, figure tags, active indicators, schematic accents, and interactive highlights.
- **Surfaces:** Cool blueprint paper ground (`#F7F9FC`), technical callout tint (`#EAF3F8`), and pure white document cards (`#FFFFFF`).
- **Text & Borders:** High-legibility slate ink (`#17232E`) and crisp structural borders (`#C7D5E0`).
- **Semantic Status:** Independent, high-contrast hues for verification success, technical recommendations, warnings, and critical safety/error alerts.

```yaml
colors:
  primary: "#12304A"
  on-primary: "#FFFFFF"
  primary-container: "#DCE6F0"
  on-primary-container: "#12304A"
  secondary: "#007EA7"
  on-secondary: "#FFFFFF"
  secondary-container: "#EAF3F8"
  on-secondary-container: "#004D67"
  background: "#F7F9FC"
  on-background: "#17232E"
  surface: "#FFFFFF"
  on-surface: "#17232E"
  surface-tech: "#EAF3F8"
  on-surface-tech: "#12304A"
  surface-variant: "#E6EEF5"
  on-surface-variant: "#435364"
  outline: "#7A8FA3"
  outline-variant: "#C7D5E0"
  success: "#157347"
  on-success: "#FFFFFF"
  success-container: "#E8F6EE"
  on-success-container: "#0F5132"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-container: "#FEF5E7"
  on-warning-container: "#78350F"
  error: "#B91C1C"
  on-error: "#FFFFFF"
  error-container: "#FEECEC"
  on-error-container: "#7F1D1D"
  info: "#0369A1"
  on-info: "#FFFFFF"
  info-container: "#E0F2FE"
  on-info-container: "#0C4A6E"
```

## Typography

A three-role technical type system built for prolonged reading and unambiguous scanning of commands, IP addresses, and procedure identifiers:

- **Headline & Body (`IBM Plex Sans`):** Neutral, humanist-grotesque sans-serif with open apertures and crisp legibility across dense technical manuals.
- **Technical Labels (`Barlow Semi Condensed`):** DIN-inspired condensed uppercase eyebrows, figure IDs, revision tags, and section codes with generous letter-spacing.
- **Monospace (`IBM Plex Mono`):** Slashed/distinctive numerals and clear punctuation for CLI commands, IPv4/IPv6 addresses, SIP ports, FQDN hosts, and document IDs.

```yaml
typography:
  display-lg:
    fontFamily: "IBM Plex Sans"
    fontSize: 36px
    fontWeight: 600
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "IBM Plex Sans"
    fontSize: 28px
    fontWeight: 600
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "IBM Plex Sans"
    fontSize: 26px
    fontWeight: 600
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "IBM Plex Sans"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: 0px
  headline-sm:
    fontFamily: "IBM Plex Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "IBM Plex Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 26px
    letterSpacing: 0px
  body-md:
    fontFamily: "IBM Plex Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-sm:
    fontFamily: "IBM Plex Sans"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 19px
    letterSpacing: 0px
  label-tech:
    fontFamily: "Barlow Semi Condensed"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.9px
  label-md:
    fontFamily: "IBM Plex Sans"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.2px
  mono-md:
    fontFamily: "IBM Plex Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0px
  mono-sm:
    fontFamily: "IBM Plex Mono"
    fontSize: 11px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

Desktop-first documentation shell (`1280px+`, scaling cleanly down to `390px` mobile and up to QHD/4K) built on a **4px / 8px structural grid**:

- **Global Top Bar (`h-14` / `56px`):** Sticky header with provider mark, client organization, document/page counter, global search (`Ctrl + K`), zoom controls (`A-`, `%`, `A+`, `Auto`), and client badge.
- **Collapsible Left Sidebar (`w-64` / `256px`):** Expandable chapters and numbered procedures with active state indicator and collapse toggle.
- **Main Reading Column:** Constrained to `max-w-4xl` (`72ch`–`80ch` optimal reading measure) with optional contextual right-hand index (`w-60`) on standard/advanced procedure views, collapsible in enlarged reading mode (`130%`).
- **Blueprint Grid Rule:** Subtle `16px`/`24px` engineering dot or line grids are reserved strictly for schematic diagrams, technical headers, and figure frames—never behind long body paragraphs.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 40px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy is established through **crisp 1px structural borders** (`outline-variant: #C7D5E0`) and **tonal surface contrast** (`#F7F9FC` ground → `#FFFFFF` primary card → `#EAF3F8` technical callout) rather than drop shadows.

- **No heavy shadows, no glassmorphism, no backdrop-blur.**
- Interactive cards use a subtle border shift (`border-outline-variant` → `border-secondary`) on hover.
- Technical frames (diagrams, screenshots, title-block footer) use double-rule or corner-tick accents to evoke drafting sheets.

## Shapes

Sharp, engineered rectangular geometry with restrained corner softening so cards and controls feel like technical spec sheets.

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

Crisp, mechanical state transitions that feel immediate and never distract during technical reading.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  panel-toggle:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
```

## Voice & Content Strategy

- **Tone:** Precise, technical, objective, and direct (Spanish throughout all screens, matching the UACM / Netjer Networks documentation domain).
- **Capitalisation:** Sentence case for headings, steps, and prose; uppercase `Barlow Semi Condensed` (`label-tech`) for document IDs, figure numbers (`FIG. 2.1`), revision tags (`REV. 1.4`), and section eyebrows.
- **Identifiers & Numbers:** Always use `IBM Plex Mono` with `tabular-nums` for IP addresses, VLANs, ports, step counters (`01/05`), and zoom percentages (`100%`, `130%`).
- **No decorative buzzwords:** Every label, badge, and table cell communicates concrete operational or architectural data.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Alert** → `@components/alert.html` — `alert-info`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`

## Do's and Don'ts

- **DO** use inline geometric linear `<svg>` icons for all 15 technical icon categories.
- **DO** keep the global top bar, left collapsible sidebar, and blueprint title-block footer consistent across all 5 screens.
- **DO** reserve blueprint grid backgrounds strictly for diagrams, technical headers, and figure frames—never behind long paragraphs.
- **DON'T** use Material Symbols, external icon fonts, neon glows, gradients, glassmorphism, or heavy drop shadows.
- **DON'T** place arbitrary hex colors or generic Tailwind color classes in HTML—use only `tailwind.config.js` tokens.
