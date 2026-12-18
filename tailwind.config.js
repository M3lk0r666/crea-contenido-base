import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";
import typography from "@tailwindcss/typography";

/*
 * Editorial Sand (fase 6.2): los tokens del portal viven como variables CSS
 * en resources/css/app.css y aquí solo se exponen. Todo lo nuevo lleva el
 * prefijo «ui-» para no pisar los nombres de Tailwind ni los del preset de
 * WireUI: las vistas que aún no se migran se ven exactamente igual.
 * Ver docs/redesign-editorial-sand/DESIGN_SYSTEM.md.
 */
const token = (nombre) => `rgb(var(--ui-${nombre}) / <alpha-value>)`;

/*
 * Rampas para WireUI 2.6, que pinta con primary-500, secondary-200, etc.
 * Los tonos clave son los de la paleta: 500 = color base del estado, 600 = su
 * hover, 100 = su versión suave; en secondary, 100–300 y 700–950 son las
 * superficies y filetes de cada modo. Son fijas (no cambian con .dark): WireUI
 * ya elige otro tono en oscuro con sus propias clases dark:.
 */
const rampas = {
    primary: { 50: '#F8F5EE', 100: '#EDE8DC', 200: '#E5D7B3', 300: '#D7C59B', 400: '#C7B58A', 500: '#82734F', 600: '#6B5D3B', 700: '#5E5130', 800: '#524525', 900: '#3D3420', 950: '#332E24' },
    secondary: { 50: '#FAF8F4', 100: '#F3F0EA', 200: '#EAE6DE', 300: '#DCD6CC', 400: '#B4AB9C', 500: '#8F8778', 600: '#635D52', 700: '#3B3730', 800: '#2B2823', 900: '#211F1C', 950: '#171614' },
    positive: { 50: '#F1F8F4', 100: '#E4F1EA', 200: '#C2E6D2', 300: '#95D9B5', 400: '#6FC297', 500: '#2E6F4E', 600: '#245C40', 700: '#1E4D35', 800: '#1D3327', 900: '#10281B', 950: '#0A1A11' },
    negative: { 50: '#FCF2F1', 100: '#F9E3E2', 200: '#F8B4AE', 300: '#F28B82', 400: '#E05A50', 500: '#BA1A1A', 600: '#9C1515', 700: '#7E1010', 800: '#5A1414', 900: '#3A1E1E', 950: '#3B0707' },
    warning: { 50: '#FCF6EF', 100: '#F7EBDD', 200: '#ECC082', 300: '#E0A458', 400: '#C98530', 500: '#9A5B13', 600: '#834D10', 700: '#6E3F0B', 800: '#4E3216', 900: '#36291A', 950: '#2B1904' },
    info: { 50: '#F3F7FB', 100: '#E6EEF5', 200: '#ACCBE8', 300: '#86B0D9', 400: '#6390BD', 500: '#3A5F82', 600: '#30506E', 700: '#264059', 800: '#1F3245', 900: '#1E2B38', 950: '#102130' },
};

/** @type {import('tailwindcss').Config} */
export default {
    presets: [require("./vendor/wireui/wireui/tailwind.config.js")],
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./vendor/laravel/jetstream/**/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
        "./vendor/wireui/wireui/src/*.php",
        "./vendor/wireui/wireui/ts/**/*.ts",
        "./vendor/wireui/wireui/src/WireUi/**/*.php",
        "./vendor/wireui/wireui/src/Components/**/*.php",
        "./vendor/rappasoft/laravel-livewire-tables/resources/views/**/*.blade.php",
        "./app/Livewire/**/*.php",
    ],

    theme: {
        extend: {
            /*
             * Fase 7.0 (T-15): «3xl» = 2200 px, pantallas anchas y 4K (3840 a 100 %,
             * 2560 a 150 %). Se usa pantalla por pantalla, nunca como ancho máximo global.
             */
            screens: { '3xl': '2200px' },
            colors: {
                ...rampas,
                // El anillo de foco de WireUI se separa con este color.
                background: { white: '#FFFEFC', dark: '#211F1C' },
                ui: {
                    'background': token('background'),
                    'on-background': token('on-background'),
                    'surface': token('surface'),
                    'on-surface': token('on-surface'),
                    'on-surface-muted': token('on-surface-muted'),
                    'surface-secondary': token('surface-secondary'),
                    'on-surface-secondary': token('on-surface-secondary'),
                    'border': token('border'),
                    'border-strong': token('border-strong'),
                    'primary': token('primary'),
                    'on-primary': token('on-primary'),
                    'primary-hover': token('primary-hover'),
                    'primary-soft': token('primary-soft'),
                    'on-primary-soft': token('on-primary-soft'),
                    'primary-text': token('primary-text'),
                    'success': token('success'),
                    'on-success': token('on-success'),
                    'success-soft': token('success-soft'),
                    'on-success-soft': token('on-success-soft'),
                    'warning': token('warning'),
                    'on-warning': token('on-warning'),
                    'warning-soft': token('warning-soft'),
                    'on-warning-soft': token('on-warning-soft'),
                    'error': token('error'),
                    'on-error': token('on-error'),
                    'error-soft': token('error-soft'),
                    'on-error-soft': token('on-error-soft'),
                    'info': token('info'),
                    'on-info': token('on-info'),
                    'info-soft': token('info-soft'),
                    'on-info-soft': token('on-info-soft'),
                    'overlay': token('overlay'),
                },
            },
            fontFamily: {
                sans: ["Inter", ...defaultTheme.fontFamily.sans],
                "ui-display": ['"Playfair Display"', "Georgia", "serif"],
                "ui-mono": ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            fontSize: {
                "ui-display-lg": ["32px", { lineHeight: "38px", letterSpacing: "-0.5px", fontWeight: "500" }],
                "ui-display-lg-mobile": ["26px", { lineHeight: "32px", letterSpacing: "-0.25px", fontWeight: "500" }],
                "ui-headline-lg": ["24px", { lineHeight: "30px", letterSpacing: "-0.3px", fontWeight: "600" }],
                "ui-headline-md": ["18px", { lineHeight: "24px", letterSpacing: "-0.2px", fontWeight: "600" }],
                "ui-title-md": ["15px", { lineHeight: "20px", letterSpacing: "-0.1px", fontWeight: "600" }],
                "ui-title-sm": ["14px", { lineHeight: "20px", letterSpacing: "0px", fontWeight: "600" }],
                "ui-body-md": ["14px", { lineHeight: "21px", letterSpacing: "0px", fontWeight: "400" }],
                "ui-body-sm": ["13px", { lineHeight: "18px", letterSpacing: "0px", fontWeight: "400" }],
                "ui-label-lg": ["13px", { lineHeight: "18px", letterSpacing: "0px", fontWeight: "500" }],
                "ui-label-md": ["12px", { lineHeight: "16px", letterSpacing: "0.1px", fontWeight: "500" }],
                "ui-label-sm": ["11px", { lineHeight: "14px", letterSpacing: "0.4px", fontWeight: "600" }],
                "ui-mono-sm": ["12px", { lineHeight: "16px", letterSpacing: "0px", fontWeight: "500" }],
            },
            borderRadius: {
                "ui-xs": "4px",
                "ui-sm": "6px",
                ui: "8px",
                "ui-md": "10px",
                "ui-lg": "12px",
            },
            boxShadow: {
                "ui-card": "var(--ui-shadow-card)",
                "ui-overlay": "var(--ui-shadow-overlay)",
            },
            height: { "ui-control": "36px" },
            minHeight: { "ui-control": "36px" },
            // Medidas del shell (fase 6.4): una sola fuente para anchos,
            // márgenes y desplazamientos (w-, pl-, left-, top-, h-…).
            spacing: {
                "ui-topbar": "52px",
                "ui-sidebar": "260px",
                "ui-sidebar-plegado": "68px",
            },
            transitionDuration: { "ui-state": "120ms", "ui-enter": "180ms" },
            transitionTimingFunction: { "ui-enter": "cubic-bezier(0.2, 0, 0, 1)" },
        },
    },

    plugins: [forms, typography],
};
