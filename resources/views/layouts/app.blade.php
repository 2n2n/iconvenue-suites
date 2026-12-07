<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>@yield('title', 'Icon Venue & Suites')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
    <script src="https://cdn.tailwindcss.com"></script>
    {{-- Design tokens → Tailwind theme. Single source of truth for colors, type and radius.
         @see docs/decisions/2026-12-07-saas-design-tokens.md
         @see docs/architecture.md "Frontend design system" --}}
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        canvas: 'rgb(var(--canvas) / <alpha-value>)',
                        surface: {
                            DEFAULT: 'rgb(var(--surface) / <alpha-value>)',
                            sunken: 'rgb(var(--surface-sunken) / <alpha-value>)',
                            raised: 'rgb(var(--surface-raised) / <alpha-value>)',
                        },
                        fg: {
                            DEFAULT: 'rgb(var(--fg) / <alpha-value>)',
                            muted: 'rgb(var(--fg-muted) / <alpha-value>)',
                            subtle: 'rgb(var(--fg-subtle) / <alpha-value>)',
                        },
                        line: {
                            DEFAULT: 'rgb(var(--accent) / 0.18)',
                            strong: 'rgb(var(--accent) / 0.40)',
                        },
                        accent: {
                            DEFAULT: 'rgb(var(--accent) / <alpha-value>)',
                            hover: 'rgb(var(--accent-hover) / <alpha-value>)',
                            deep: 'rgb(var(--accent-deep) / <alpha-value>)',
                        },
                        'on-accent': 'rgb(var(--on-accent) / <alpha-value>)',
                        success: 'rgb(var(--success) / <alpha-value>)',
                        warning: 'rgb(var(--warning) / <alpha-value>)',
                        danger: 'rgb(var(--danger) / <alpha-value>)',
                        info: 'rgb(var(--info) / <alpha-value>)',
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                },
                // Compact SaaS scale: overrides Tailwind's defaults so every page tightens at once.
                fontSize: {
                    xs: ['11px', '16px'],
                    sm: ['12.5px', '18px'],
                    base: ['13.5px', '20px'],
                    lg: ['15px', '22px'],
                    xl: ['17px', '24px'],
                    '2xl': ['20px', '26px'],
                    '3xl': ['22px', '28px'],
                    '4xl': ['26px', '32px'],
                    '5xl': ['32px', '38px'],
                    '6xl': ['40px', '46px'],
                },
                borderRadius: {
                    none: '0',
                    sm: '3px',
                    DEFAULT: '4px',
                    md: '5px',
                    lg: '6px',
                    xl: '8px',
                    '2xl': '10px',
                    '3xl': '12px',
                    full: '9999px',
                },
                boxShadow: {
                    sm: '0 1px 1px rgb(0 0 0 / 0.25)',
                    DEFAULT: '0 1px 2px rgb(0 0 0 / 0.30)',
                    md: '0 2px 6px rgb(0 0 0 / 0.30)',
                    lg: '0 6px 16px rgb(0 0 0 / 0.35)',
                    xl: '0 10px 24px rgb(0 0 0 / 0.40)',
                    '2xl': '0 16px 40px rgb(0 0 0 / 0.45)',
                    inner: 'inset 0 1px 2px rgb(0 0 0 / 0.30)',
                    none: 'none',
                },
            },
        };
    </script>
    {{-- Heroicons for icons that page scripts build at runtime (innerHTML / template literals).
         @see docs/decisions/2026-12-07-heroicons-sweep.md --}}
    @php
        $scriptIcons = [];
        foreach (['arrow-uturn-left', 'bolt', 'building-office-2', 'check', 'home-modern', 'minus', 'plus'] as $iconName) {
            $scriptIcons[$iconName] = svg('heroicon-o-' . $iconName, 'hi', ['aria-hidden' => 'true'])->toHtml();
        }
    @endphp
    <script>
        window.ICONS = @json($scriptIcons);

        /**
         * Returns a Heroicon's SVG markup for page scripts that build HTML strings; mirrors the x-hi Blade component.
         *
         * @see docs/decisions/2026-12-07-heroicons-sweep.md
         * @param {string} name Heroicon outline name registered in window.ICONS.
         * @param {string} [cls] Extra classes (size via text-*, spacing, color).
         * @returns {string}
         */
        window.heroIcon = (name, cls = '') => (window.ICONS[name] || '').replace('class="hi"', 'class="hi ' + cls + '"');
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
/* ── Design tokens (RGB channels so Tailwind opacity modifiers work) ─────────
   @see docs/decisions/2026-12-07-saas-design-tokens.md */
:root {
    --canvas: 26 14 5;            /* #1a0e05 */
    --surface: 45 26 8;           /* #2d1a08 */
    --surface-sunken: 31 18 8;    /* #1f1208 */
    --surface-raised: 58 36 16;   /* #3a2410 */
    --fg: 255 248 231;            /* #fff8e7 */
    --fg-muted: 212 184 122;      /* #d4b87a */
    --fg-subtle: 166 124 42;      /* #a67c2a */
    --accent: 201 168 76;         /* #c9a84c */
    --accent-hover: 240 208 128;  /* #f0d080 */
    --accent-deep: 139 105 20;    /* #8b6914 */
    --on-accent: 26 14 5;         /* #1a0e05 */
    --success: 110 231 183;       /* #6ee7b7 */
    --warning: 253 230 138;       /* #fde68a */
    --danger: 252 165 165;        /* #fca5a5 */
    --info: 147 197 253;          /* #93c5fd */

    /* Legacy aliases — keep until every view uses the tokens above */
    --gold: rgb(var(--accent));
    --gold-dark: rgb(var(--accent-deep));
    --gold-bright: rgb(var(--accent-hover));
    --bg-dark: rgb(var(--canvas));
    --bg-card: rgb(var(--surface));
    --bg-card-alt: rgb(var(--surface));
    --text-gold: rgb(var(--accent));
    --text-light: rgb(var(--fg));
    --text-muted: rgb(var(--fg-subtle));
    --border-gold: rgb(var(--accent) / 0.18);
    --border-gold-strong: rgb(var(--accent) / 0.40);
}

/* ── Base ─────────────────────────────────────────────────────────────────── */
html { font-size: 16px; }
body {
    font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
    font-feature-settings: 'cv11', 'ss01';
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    background: rgb(var(--canvas));
    min-height: 100vh;
    color: rgb(var(--fg));
    font-size: 13.5px;
    line-height: 20px;
}
h1, h2, h3, h4 { letter-spacing: -0.01em; }
table, .tabular-nums, .font-mono, input[type="number"] { font-variant-numeric: tabular-nums; }
.font-bold, .font-extrabold { font-weight: 600 !important; }

/* Heroicons rendered by blade-heroicons */
svg[class*="size-"], svg.hi { flex-shrink: 0; stroke-width: 1.5; }

/* ── Legacy helper classes (flattened, now token-driven) ─────────────────── */
.gradient-bg { background: rgb(var(--surface)); border-bottom: 1px solid rgb(var(--accent) / 0.18); }
.gradient-bg-alt { background: rgb(var(--accent)); }
.card-hover { transition: border-color .15s ease, background-color .15s ease; }
.card-hover:hover { border-color: rgb(var(--accent) / 0.45) !important; }
.fade-in { animation: fadeIn .2s ease-out; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
.slide-in { animation: none; }
.badge {
    display: inline-flex; align-items: center; height: 20px; padding: 0 6px;
    border-radius: 4px; font-size: 11px; font-weight: 500; line-height: 1;
}
.glass-effect { background: rgb(var(--surface) / 0.9); border: 1px solid rgb(var(--accent) / 0.18); }
.shadow-glow { box-shadow: none; }
.gold-card {
    background: rgb(var(--surface));
    border: 1px solid rgb(var(--accent) / 0.18);
    border-radius: 8px;
    position: relative;
    overflow: hidden;
}

/* ── Legacy Tailwind repaint (pages not yet migrated to tokens; shrinks in Phase 3) ── */
.bg-white {
    background: rgb(var(--surface)) !important;
    border: 1px solid rgb(var(--accent) / 0.18) !important;
    color: rgb(var(--fg)) !important;
}
.bg-gray-50  { background: rgb(var(--canvas) / 0.5) !important; }
.bg-gray-100 { background: rgb(var(--canvas) / 0.7) !important; }
.bg-gray-200 { background: rgb(var(--surface-raised) / 0.7) !important; }

.text-gray-900 { color: rgb(var(--fg)) !important; }
.text-gray-800 { color: rgb(var(--fg)) !important; }
.text-gray-700 { color: rgb(232 213 168) !important; }
.text-gray-600 { color: rgb(var(--fg-muted)) !important; }
.text-gray-500 { color: rgb(var(--fg-muted)) !important; }
.text-gray-400 { color: rgb(var(--fg-subtle)) !important; }

.border-gray-200, .border-gray-300 { border-color: rgb(var(--accent) / 0.18) !important; }
.border-gray-100 { border-color: rgb(var(--accent) / 0.10) !important; }
.divide-gray-200 > * + *, .divide-gray-100 > * + * { border-color: rgb(var(--accent) / 0.12) !important; }

/* Tables */
tbody tr:hover { background: rgb(var(--accent) / 0.05) !important; }
thead.bg-gray-50 { background: rgb(var(--surface-sunken)) !important; }
th { font-size: 11px; font-weight: 500 !important; letter-spacing: 0.06em; }
th.text-gray-500 { color: rgb(var(--fg-subtle)) !important; }
td.text-gray-600 { color: rgb(var(--fg-muted)) !important; }
th.px-6, td.px-6 { padding-left: 16px !important; padding-right: 16px !important; }
th.py-3 { padding-top: 8px !important; padding-bottom: 8px !important; }
td.py-4 { padding-top: 9px !important; padding-bottom: 9px !important; }

/* Form controls */
input[type="text"], input[type="email"], input[type="number"], input[type="password"],
input[type="date"], input[type="time"], input[type="url"], input[type="tel"], input[type="search"],
input[type="datetime-local"], input[type="month"], input[type="week"], textarea, select {
    background: rgb(var(--surface-sunken)) !important;
    border: 1px solid rgb(var(--accent) / 0.4) !important;
    color: rgb(var(--fg)) !important;
    -webkit-text-fill-color: rgb(var(--fg)) !important;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 400;
}
input[type="number"] { font-weight: 500; }
input::placeholder, textarea::placeholder {
    color: rgb(var(--fg-subtle)) !important;
    -webkit-text-fill-color: rgb(var(--fg-subtle)) !important;
    opacity: 1 !important;
}
select option { background: rgb(var(--surface)); color: rgb(var(--fg)); }
input:focus, textarea:focus, select:focus {
    border-color: rgb(var(--accent-hover)) !important;
    box-shadow: 0 0 0 2px rgb(var(--accent) / 0.25) !important;
    outline: none;
}
input:disabled, textarea:disabled, select:disabled {
    background: rgb(var(--canvas) / 0.85) !important;
    color: rgb(var(--fg-muted)) !important;
    -webkit-text-fill-color: rgb(var(--fg-muted)) !important;
    opacity: 1 !important;
}
input[readonly], textarea[readonly] {
    background: rgb(var(--canvas) / 0.9) !important;
    color: rgb(var(--fg)) !important;
    -webkit-text-fill-color: rgb(var(--fg)) !important;
}
input:-webkit-autofill, input:-webkit-autofill:hover, input:-webkit-autofill:focus,
textarea:-webkit-autofill, select:-webkit-autofill {
    -webkit-text-fill-color: rgb(var(--fg)) !important;
    box-shadow: 0 0 0 1000px rgb(var(--surface-sunken)) inset !important;
    caret-color: rgb(var(--fg)) !important;
    transition: background-color 9999s ease-out 0s;
}
label { opacity: 1 !important; }
.form-hint, p.text-sm.text-gray-500, p.text-xs.text-gray-500 { color: rgb(var(--fg-muted)) !important; }

input[type="file"] { color: rgb(var(--fg)) !important; }
input[type="file"]::file-selector-button {
    background: rgb(var(--accent) / 0.15) !important;
    color: rgb(var(--fg)) !important;
    border: 1px solid rgb(var(--accent) / 0.4) !important;
    border-radius: 5px;
    padding: 0.3rem 0.65rem;
    margin-right: 0.75rem;
    font-weight: 500;
}
input[type="checkbox"], input[type="radio"] { accent-color: rgb(var(--accent)); }

/* Tinted info boxes */
.bg-blue-50    { background: rgb(59 130 246 / 0.14) !important; }
.bg-indigo-50  { background: rgb(99 102 241 / 0.14) !important; }
.bg-emerald-50, .bg-green-50 { background: rgb(16 185 129 / 0.14) !important; }
.bg-purple-50  { background: rgb(var(--accent) / 0.10) !important; }
.bg-orange-50  { background: rgb(249 115 22 / 0.14) !important; }
.bg-yellow-50  { background: rgb(234 179 8 / 0.14) !important; }
.bg-red-50     { background: rgb(239 68 68 / 0.14) !important; }

.text-blue-800, .text-blue-900     { color: rgb(var(--info)) !important; }
.text-indigo-800, .text-indigo-900 { color: rgb(165 180 252) !important; }
.text-emerald-800, .text-emerald-900, .text-green-600, .text-green-700, .text-green-800 { color: rgb(var(--success)) !important; }
.text-yellow-600, .text-yellow-800 { color: rgb(var(--warning)) !important; }
.text-red-600, .text-red-800       { color: rgb(var(--danger)) !important; }

.border-blue-200   { border-color: rgb(59 130 246 / 0.35) !important; }
.border-indigo-200 { border-color: rgb(99 102 241 / 0.35) !important; }
.border-emerald-200, .border-emerald-300, .border-green-200 { border-color: rgb(16 185 129 / 0.35) !important; }
.border-purple-200, .border-purple-300 { border-color: rgb(var(--accent) / 0.35) !important; }

/* Status badges */
.bg-green-100  { background: rgb(16 185 129 / 0.14) !important; }
.bg-yellow-100 { background: rgb(234 179 8 / 0.14) !important; }
.bg-red-100    { background: rgb(239 68 68 / 0.14) !important; }
.bg-blue-100   { background: rgb(59 130 246 / 0.16) !important; }
.bg-purple-100 { background: rgb(var(--accent) / 0.14) !important; }
.text-purple-800 { color: rgb(var(--accent-hover)) !important; }

/* Primary actions: flat gold (was a gradient with glow) */
button[type="submit"]:not(.btn-plain),
a.bg-purple-600, .bg-purple-600,
a.bg-blue-600, .bg-blue-600 {
    background: rgb(var(--accent)) !important;
    color: rgb(var(--on-accent)) !important;
    border: 1px solid rgb(var(--accent-deep) / 0.6) !important;
    font-weight: 500 !important;
    box-shadow: none !important;
    transform: none !important;
}
button[type="submit"]:not(.btn-plain):hover,
a.bg-purple-600:hover, .bg-purple-600:hover,
a.bg-blue-600:hover, .bg-blue-600:hover {
    background: rgb(var(--accent-hover)) !important;
}
.bg-gray-300, .bg-gray-400 {
    background: rgb(var(--surface-sunken)) !important;
    color: rgb(var(--fg)) !important;
    border: 1px solid rgb(var(--accent) / 0.4) !important;
}

.text-purple-600, .text-purple-700, .text-blue-600, .text-indigo-600 { color: rgb(var(--accent)) !important; }

/* Gradient headings → solid gold text */
.bg-clip-text.text-transparent {
    background: none !important;
    color: rgb(var(--fg)) !important;
    -webkit-text-fill-color: rgb(var(--fg)) !important;
}

/* Links */
a { color: rgb(var(--accent)); }
a:hover { color: rgb(var(--accent-hover)); }

/* Smooth expand/collapse for add-on quantity section */
.addon-quantity {
    max-height: 0; overflow: hidden; padding-top: 0; opacity: 0;
    transition: max-height 0.3s ease, padding-top 0.3s ease, opacity 0.3s ease;
}
.addon-quantity.expanded { max-height: 200px; padding-top: 0.75rem; opacity: 1; }

/* Scrollbar */
::-webkit-scrollbar { width: 8px; height: 8px; }
::-webkit-scrollbar-track { background: rgb(var(--canvas)); }
::-webkit-scrollbar-thumb { background: rgb(var(--accent) / 0.3); border-radius: 4px; }
::-webkit-scrollbar-thumb:hover { background: rgb(var(--accent) / 0.5); }

/* Loading spinner */
.loading {
    display: inline-block; width: 16px; height: 16px;
    border: 2px solid rgb(var(--accent) / 0.3); border-radius: 50%; border-top-color: rgb(var(--accent));
    animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
    </style>
    {{-- Component classes for new markup. In @layer components so Tailwind utilities (pl-8, w-full…) override them. --}}
    <style type="text/tailwindcss">
@layer components {
    /* Heroicons via the x-hi component: sized like a font glyph so text-* classes size them. */
    .hi { width: 1em; height: 1em; display: inline-block; vertical-align: -0.125em; flex-shrink: 0; stroke-width: 1.5; }

    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        height: 32px; padding: 0 12px; border-radius: 6px; border: 1px solid transparent;
        font-size: 13px; font-weight: 500; line-height: 1; white-space: nowrap;
        transition: background-color .15s, border-color .15s, color .15s;
    }
    .btn-sm { height: 28px; padding: 0 10px; font-size: 12px; }
    .btn-primary,
    a.btn-primary {
        background: rgb(var(--accent)) !important;
        border-color: rgb(var(--accent-deep) / 0.6) !important;
        color: rgb(var(--on-accent)) !important;
        font-weight: 500;
    }
    .btn-primary:hover { background: rgb(var(--accent-hover)) !important; }
    .btn-secondary { background: rgb(var(--surface-sunken)); border-color: rgb(var(--accent) / 0.4); color: rgb(var(--fg)); }
    .btn-secondary:hover { background: rgb(var(--surface-raised)); }
    .btn-ghost { background: transparent; color: rgb(var(--fg-muted)); }
    .btn-ghost:hover { background: rgb(var(--accent) / 0.1); color: rgb(var(--fg)); }
    .btn-danger { background: rgb(239 68 68 / 0.12); border-color: rgb(239 68 68 / 0.4); color: rgb(var(--danger)); }
    .btn-danger:hover { background: rgb(239 68 68 / 0.2); }

    .input {
        height: 32px; width: 100%; padding: 0 10px; font-size: 13px;
    }

    .card {
        background: rgb(var(--surface));
        border: 1px solid rgb(var(--accent) / 0.18);
        border-radius: 8px;
    }
    .card-header {
        min-height: 44px; padding: 0 16px; display: flex; align-items: center; justify-content: space-between; gap: 8px;
        border-bottom: 1px solid rgb(var(--accent) / 0.18);
        font-size: 13px; font-weight: 600;
    }

    .table-compact { width: 100%; border-collapse: collapse; font-size: 13px; }
    .table-compact th {
        padding: 8px 12px; text-align: left; font-size: 11px; font-weight: 500;
        text-transform: uppercase; letter-spacing: 0.06em; color: rgb(var(--fg-subtle));
    }
    .table-compact td { padding: 9px 12px; border-top: 1px solid rgb(var(--accent) / 0.12); }

    .tag {
        display: inline-flex; align-items: center; gap: 4px; height: 20px; padding: 0 6px;
        border-radius: 4px; font-size: 11px; font-weight: 500; line-height: 1; white-space: nowrap;
    }
    .tag-success { background: rgb(16 185 129 / 0.14); color: rgb(var(--success)); }
    .tag-warning { background: rgb(234 179 8 / 0.14); color: rgb(var(--warning)); }
    .tag-danger  { background: rgb(239 68 68 / 0.14); color: rgb(var(--danger)); }
    .tag-info    { background: rgb(59 130 246 / 0.16); color: rgb(var(--info)); }
    .tag-neutral { background: rgb(var(--accent) / 0.14); color: rgb(var(--fg-muted)); }
}
    </style>
</head>
<body class="bg-canvas text-fg">
    @yield('content')

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @stack('scripts')
</body>
</html>
