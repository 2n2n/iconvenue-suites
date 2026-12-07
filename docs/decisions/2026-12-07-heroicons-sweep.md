# 2026-12-07 — Replace Font Awesome with Heroicons across the admin (Phase 2)

**Status:** Implemented

## Context

This is Phase 2 of the roadmap in [2026-12-07-saas-design-tokens](2026-12-07-saas-design-tokens.md). The user approved
that roadmap and asked to start Phase 2 after Phase 1 was committed (`487147a`).

Phase 1 moved the shell and the login page to Heroicons outline. 263 Font Awesome icons remain in 31 admin views. They
appear in four forms:

- static `<i class="fas fa-…">` tags (the vast majority);
- Blade-chosen names, such as `fas fa-{{ $x->is_active ? 'times' : 'check' }}` and `fa-toggle-{{ … }}`;
- a PHP icon map in `reports/index.blade.php` (`'icon' => 'fas fa-wallet'`);
- icons built in JavaScript: the template literals in `bookings/calendar.blade.php`, the `innerHTML` swaps in
  `payments/create.blade.php`, and the add-row templates in `venues/packages.blade.php`.

## What we discussed

- **What to convert into.** Two options:
  - Call `<x-heroicon-o-…>` directly everywhere, with an explicit `size-*` class on each icon. This means guessing a
    size for each of the 263 icons. Rejected.
  - A thin **`<x-hi name="…" />` wrapper** that sizes the SVG at **1em × 1em, inline**, the way Font Awesome sized
    its glyphs. Existing classes on the `<i>` (`text-4xl`, `mr-2`, `text-green-600`) keep working unchanged. **Chosen.**
    It's the lowest-risk swap, and the visual size follows the surrounding text as before.
- **JavaScript-built icons.** A Blade component can't run in the browser. Instead, the server renders the few SVGs
  those scripts need into a JS object (`svg('heroicon-o-…')`, from blade-icons), and the scripts insert those strings.
  The other option, keeping Font Awesome for scripts only, was rejected: it would keep the CDN just for 7 icons.
- **Font Awesome CDN.** It is removed from `layouts/app.blade.php` once nothing in the admin or login uses it.
  - The unrouted `layouts/public.blade.php` (the public site is off) gets its own Font Awesome link, so those dormant
    pages still render if they're ever turned back on.
  - The Phase 1 rule that softened Font Awesome icons is removed.

## Agreed decision

1. **`resources/views/components/hi.blade.php`**: `<x-hi name="plus" class="mr-2" />` renders Heroicon outline
   `plus` with the class `hi` and `aria-hidden="true"`. In `@layer components`, `.hi` is
   `width: 1em; height: 1em; display: inline-block; vertical-align: -0.125em; flex-shrink: 0`, so a `size-*` utility
   can still override it.
2. **One mapping table** from Font Awesome to Heroicons for every icon in use. It covers:
   - `info-circle` → `information-circle`, `save` → `check`, `times` → `x-mark`, `edit` → `pencil-square`,
     `trash`/`trash-alt` → `trash`;
   - `building` → `building-office-2`, `bed` → `home-modern`, `history` → `arrow-uturn-left`, `filter` → `funnel`,
     `search` → `magnifying-glass`;
   - `sun`/`cloud-sun`/`moon` → `sun`/`cloud`/`moon`, `spinner` (`fa-spin`) → `arrow-path` (`animate-spin`), and so
     on.

   The full table is in the converter's output and in Deviations below.
3. **A mechanical conversion of the static and Blade-chosen icons** to `<x-hi>`:
   - all non-Font Awesome classes and attributes (`id`, `title`, `dusk`) are kept;
   - Blade-chosen names become `:name="…"` with the mapped literals.
4. **The PHP icon map** in the reports view stores Heroicon names.
5. **JavaScript icons** read from a server-rendered `window.ICONS` map. The small status dot in the calendar becomes a
   CSS dot.
6. **Font Awesome is removed** from `app.blade.php`, and `public.blade.php` gets its own Font Awesome link.

## BDD scenarios

Exempt — **visual change with no behaviour change**:

- Only the icon glyphs change; no routes, actions, form fields, text or `dusk=` selectors do.
- `tests/Browser` has no selectors on `fa-` or `<i>`.

As a regression check, the full Dusk suite is run and must stay green.

**Coverage gap.** One script change goes beyond the icon swap. The time-slot checkbox lookups changed from
`querySelector('i')` to `querySelector('.hi')`, which keeps the existing behaviour. No Dusk test covers the venue
time-slot checkboxes, though, and the dev database has no venues to check them by hand. A future booking-module BDD
scenario should pin this behaviour, for example *Staff selects morning and afternoon slots to book a half-day venue*.

## Scope / Out of scope

**In scope:** every view under `resources/views/admin/`, the shell layouts, and `components/`.

**Out of scope:**

- `resources/views/public/*` and `layouts/public.blade.php` (not routed).
- Emails, which use their own layout and no icons.
- Per-module token cleanup: Phase 3.

## Files affected

- `resources/views/components/hi.blade.php` (new)
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/public.blade.php`
- the 31 admin views that use icons
- `docs/architecture.md`, `CLAUDE.md`

## Open questions

None.

## Deviations from plan

- **The component is `<x-hi>`, not `<x-icon>`.** blade-icons, which blade-heroicons is built on, already registers
  `<x-icon>`, and it took precedence. Every page returned 500 until the component was renamed.
- **Don't write component tags in comments.** Blade compiles a literal `<x-hi>` even inside CSS or JS comments, which
  caused a ParseError. The comments in `app.blade.php` now spell it "the x-hi component". This is noted in
  `docs/architecture.md`.
- **The script icon map is built in an `@php` block.** `@json(...)` can't parse a multi-line expression.
- **JS lookups moved from `<i>` to `.hi`.** The time-slot checkboxes on booking create and edit looked up their check
  icon with `querySelector('i')`. Those 7 lookups are now `querySelector('.hi')`. A pure tag swap would have silently
  broken the checkmark.
- **Calendar status dot.** In the booking modal, `fa-circle` became a CSS dot
  (`span.size-1.5.rounded-full.bg-current`) instead of an icon.
- **Full mapping used:**

  | Font Awesome | Heroicon |
  |---|---|
  | `info-circle` | `information-circle` |
  | `save` | `check` |
  | `times` | `x-mark` |
  | `times-circle` | `x-circle` |
  | `building` | `building-office-2` |
  | `bed` | `home-modern` |
  | `trash`, `trash-alt` | `trash` |
  | `edit` | `pencil-square` |
  | `history` | `arrow-uturn-left` |
  | `money-bill-wave` | `banknotes` |
  | `calendar-plus` | `plus` |
  | `calendar-check` | `calendar-days` |
  | `percent` | `receipt-percent` |
  | `filter` | `funnel` |
  | `cloud-sun` | `cloud` |
  | `ban` | `no-symbol` |
  | `walking` | `user` |
  | `th` | `squares-2x2` |
  | `tags` | `tag` |
  | `search` | `magnifying-glass` |
  | `receipt` | `document-text` |
  | `lock` | `lock-closed` |
  | `globe` | `globe-alt` |
  | `file-csv` | `document-arrow-down` |
  | `file-excel` | `table-cells` |
  | `check-double` | `check-badge` |
  | `box-open` | `archive-box` |
  | `box` | `cube` |
  | `university` | `building-library` |
  | `spinner` (`fa-spin`) | `arrow-path` (`animate-spin`) |
  | `question-circle` | `question-mark-circle` |
  | `print` | `printer` |
  | `mobile-alt` | `device-phone-mobile` |
  | `magic` | `sparkles` |
  | `list` | `list-bullet` |
  | `infinity` | `arrows-right-left` |
  | `images`, `image` | `photo` |
  | `external-link-alt` | `arrow-top-right-on-square` |
  | `door-open` | `key` |
  | `coins` | `circle-stack` |
  | `clipboard-list` | `clipboard-document-list` |
  | `utensils` | `cake` |
  | `palette` | `paint-brush` |
  | `tools` | `wrench-screwdriver` |
  | `concierge-bell` | `bell` |
  | `user-times` | `user-minus` |
  | `user-check` | `user-plus` |
  | `toggle-on` | `check-circle` |
  | `toggle-off` | `no-symbol` |

  Every other icon kept its own name (`plus`, `check`, `clock`, `eye`, `sun`, `moon`, `bolt`, `phone`, `envelope`, …).
- **Verification:**
  - Every admin page returns 200 for admin and staff, including the detail and edit pages.
  - Screenshots checked: dashboard, booking calendar (its icons come from JavaScript), booking details, reports and
    packages.
  - PHPUnit shows the same 8 failures as before, and no new ones.
  - Dusk passed 56/56.
