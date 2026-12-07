# 2026-12-07 — Move admin views onto design-token classes (Phase 3)

**Status:** Implemented

## Context

This is Phase 3 of the roadmap in [2026-12-07-saas-design-tokens](2026-12-07-saas-design-tokens.md). The user asked to
start it after Phase 2 was committed (`7761d10`).

The admin views still use about 2,100 Tailwind default color classes. Examples:

- `text-gray-*` (718)
- `ring-purple-*` (140)
- `bg-gray-*` (139)
- `bg-purple-*` (110)
- `bg-white` (107)
- `text-red-*` (97)

They also use 52 gradients (for example `from-purple-600 to-pink-600` and `from-blue-500 to-blue-600`) and
3 `<style>` blocks with hex colors.

The gold theme survives only because about 150 lines of `!important` overrides in `layouts/app.blade.php` repaint
those classes. Some classes slip through. Bright blue "View" buttons, green Export buttons, and blue or purple card
edges show the default Tailwind palette on a dark brown page.

## What we discussed

- **How to migrate:**
  - **Module by module, by hand.** Slow, and 2,100 edits made by hand produce inconsistent results. Rejected.
  - **One rule-based codemod over all admin views, then a review of every page.** **Chosen.** The rules below
    replace each class with the token class that matches its meaning, not its old hue. They read a whole class
    string at once, so `text-white` on a recolored button picks a readable color. Blade class strings, PHP arrays and
    the class strings built in JS all go through the same rules: the Tailwind CDN generates classes added at runtime,
    so token classes work in scripts too.
- **What blue means.** Blue serves two purposes today:
  - `bg-blue-600` / `text-blue-600` act as the primary color (the override already painted them gold). They map to
    `accent`.
  - Other blues are informational ("View", info boxes). They map to `info`.
- **Solid colored buttons and badges.** Green, red and amber solids with white text become **tinted**:
  - `bg-success/15 text-success` (and the same pattern for `danger` and `warning`);
  - plus a subtle border.

  This matches the tags in the mockup. Solid purple (the primary) becomes the solid gold `bg-accent text-on-accent`.
- **Gradients** become flat:
  - purple, pink and blue gradients → `bg-accent`;
  - green, red and orange gradients → the matching status tint;
  - gray gradients → `bg-surface-raised`;
  - light gradients (`-50`/`-100` shades) → `accent/10` or `info/10`.

## Agreed decision

### The codemod's class mapping

Variant prefixes (`hover:`, `focus:`, `group-hover:`, `md:`, …) are kept on the replacement.

| Legacy | Token |
|---|---|
| `bg-white` | `bg-surface`, plus `border border-line` when the string has no border width |
| `bg-gray-50` / `100` | `bg-surface-sunken` |
| `bg-gray-200` … `900` | `bg-surface-raised` |
| `text-gray-900` / `800` / `700` | `text-fg` |
| `text-gray-600` / `500` | `text-fg-muted` |
| `text-gray-400` … `100` | `text-fg-subtle` |
| `border-gray-50` … `200` | `border-line` |
| `border-gray-300`+ | `border-line-strong` |
| `divide-gray-*` | `divide-line` |
| purple / indigo / violet / pink, solid (`500`+) | `bg-accent`, hover `bg-accent-hover` |
| purple / indigo / violet / pink, light (`50`–`200`) | `bg-accent/10` … `/20` |
| purple / indigo / violet / pink, text | `text-accent` (`800`/`900` → `text-accent-hover`) |
| purple / indigo / violet / pink, border | `border-accent/30` (`500`+ → `border-accent`) |
| purple / indigo / violet / pink, ring | `ring-accent/40` |
| `bg-blue-600` / `700`, `text-blue-600` | `accent`, as the override already did |
| other blue, cyan, sky | `info` |
| green, emerald, teal | `success` |
| red, rose | `danger` |
| yellow, amber, orange | `warning` |
| solid status backgrounds (`400`+) | `bg-{status}/15`, plus a `/30` border |
| hover on solid status backgrounds | `bg-{status}/25` |
| `text-white` with `bg-accent` | `text-on-accent` |
| `text-white` with one status family | that status's text color |
| `text-white` otherwise | `text-fg` |
| `bg-gradient-*` `from-*` `via-*` `to-*` | flat background, as described above |
| `bg-clip-text text-transparent` | `text-fg` |

### Then

- Review the three `<style>` blocks by hand and move their hex colors onto `rgb(var(--…))` tokens.
- Delete each legacy `!important` override in `layouts/app.blade.php` that no admin view, auth view or component uses
  any more.
- Keep the base element styles (form controls, `th`, row hover, links). They style elements, not legacy classes.
- Review every admin page in a screenshot, for admin and for staff, and fix anything that reads badly.

## BDD scenarios

Exempt: **visual change with no behaviour change.**

- Only color and background classes change.
- No routes, actions, form fields, visible text or `dusk=` selectors change.
- One test (`ManageRoomRatesTest`) did assert color classes. It now asserts the `is-edited` state marker, and its
  scenarios are unchanged.

As a regression check, the full Dusk suite is run and must stay green.

## Scope / Out of scope

**In scope:**

- `resources/views/admin/**`
- `resources/views/layouts/app.blade.php`: deleting the overrides

**Out of scope:**

- `resources/views/public/*` and `layouts/public.blade.php` (not routed). The overrides they relied on are deleted
  too, so those pages will look like default Tailwind if they're ever turned back on. That's acceptable while the
  public site is off.
- Emails.

## Files affected

- Every view under `resources/views/admin/` that uses a legacy color class
- `resources/views/layouts/app.blade.php`
- `tests/Browser/Rates/ManageRoomRatesTest.php`
- `docs/architecture.md`, `docs/testing/bdd.md`, `CLAUDE.md`

## Open questions

None.

## Deviations from plan

- **Codemod fixes found in review:**
  - Blue gradients (`from-blue-500 to-blue-600`, the "View" buttons) first came out as gold with blue text. They now
    follow the "other blue → info" rule.
  - Small indicators (dots, progress bars, legend swatches: `w-`/`h-` up to 4, no padding) keep a **solid** status
    color instead of a tint, so they stay visible.
  - Removing a token at the start of a class string left a stray leading space. That is now trimmed.
- **One class name built from pieces** (`text-{{ … ? 'red' : 'green' }}-600` in `addons/index`) was rewritten by hand
  as whole token classes.
- **Hand-mapped `<style>` blocks:** `bookings/partials/create-style` and `bookings/edit`.
  - Hex colors now use `rgb(var(--…))`.
  - `color: white` on accent backgrounds became `on-accent`.
  - The `bookings/calendar` block had no colors.
- **New: the default border color is `line`** (`borderColor.DEFAULT` and `divideColor.DEFAULT` in
  `tailwind.config`). A bare `border-b` or `border-t` used to draw Tailwind's light gray line under cards. That line
  predated this change and is now a gold hairline.
- **Room Rates highlight.** `ManageRoomRatesTest` asserted the colors of the edited-cell highlight (`bg-yellow-50`,
  `border-yellow-400`). That class assertion was missed in planning, and the test failed after the migration.
  - The grid script now also toggles an **`is-edited`** marker class, and the test asserts that marker instead of a
    color.
  - The highlight itself is `bg-warning/10` with a solid `border-warning`.
  - The convention is recorded in `docs/testing/bdd.md` ("Asserting UI state").
- **Removed from `app.blade.php`:** the legacy repaint and the unused legacy helpers (`.gradient-bg`, `.gold-card`,
  `.card-hover`, `.glass-effect`, `.shadow-glow`, `.slide-in`).
  - Kept: `.fade-in`, `.badge`, `.addon-quantity`, `.loading`, and the base element styles.
- **Verification:**
  - All admin pages return 200 for admin and staff.
  - Screenshots checked: dashboard, bookings list, calendar, booking details and edit, payments, reports, suites,
    add-ons.
  - PHPUnit shows the same 8 failures as before, and no new ones.
  - Dusk passed 56/56 after the Room Rates test fix.
