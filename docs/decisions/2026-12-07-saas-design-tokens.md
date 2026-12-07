# 2026-12-07 — Design tokens and a compact SaaS shell (Phase 1)

**Status:** Implemented

## Context

The user wants the admin to look more like a professional SaaS product: sharper, more compact, with smaller type and
lighter icons. The colors stay: the dark brown surfaces and gold accent are the brand.

The first question was whether the app uses theme tokens properly. An audit of `resources/views` found that it doesn't:

- **The variables in `layouts/app.blade.php` are barely used.** It declares 11 CSS variables (`--gold`, `--bg-card`, …),
  and views reference them only about 5 times.
- **The palette is hard-coded.** `#c9a84c` appears about 50 times and `#8b6914` 26 times, and there are 29 inline
  `style="…"` color attributes.
- **The theme repaints Tailwind's defaults.** About 250 lines of `!important` overrides do it: `.bg-white` becomes brown,
  `.text-purple-600` becomes gold, and every `button[type=submit]` gets a gold gradient. Views still use
  `purple`/`pink`/`indigo` classes 368 times, and they only look gold because of those overrides.
- **There are no token utilities.** The Tailwind CDN build has no `tailwind.config`, so classes like `bg-surface` or
  `text-fg-muted` don't exist.
- **Sizing is loose.** Examples:
  - `px-6`/`p-8` padding, `rounded-lg` 447 times;
  - `text-3xl`/`text-4xl` headings, 48px sidebar rows;
  - gradient buttons with glow and a hover lift, and a gold strip across the top of every card.
- **Icons are heavy.** All 284 are Font Awesome 6 *solid*.

A mockup of the target look was made first:
[design artifact](https://claude.ai/artifact/6GqpRaT3CeteJz4YNgVe1i). It shows the dashboard shell, the token and
component sheet, and the staff sign-in.

## What we discussed

- **Icons:**
  - **Lucide.** Thin outline icons from a CDN. Not chosen.
  - **Font Awesome 6 Regular.** The smallest change, but the free tier has only about 160 regular icons, so many
    would stay solid. Rejected.
  - **Heroicons outline.** Tailwind's own set. **Chosen.** It is delivered with `blade-ui-kit/blade-heroicons`, which
    renders inline SVG through Blade components, with no CDN and no build step.
- **Font:**
  - **Keep Inter and tighten the scale.** **Chosen.** It is low risk, and Inter is already the SaaS standard.
  - Geist and IBM Plex Sans were rejected. Switching the face adds risk and doesn't change the brand.
- **Rollout:**
  - **Foundation and shell first.** **Chosen.** Phase 1 covers the tokens, the type scale, a rewrite of the overrides
    and the shell (sidebar, header, toasts, login). Every page benefits at once because the global overrides and the
    Tailwind theme scale apply everywhere.
  - A full sweep of all 37 views at once was rejected: the diff is too large and visual regressions would be too
    likely.
  - Doing only the audit was rejected: the user wants visible change.
- **Gold style:**
  - **Flat gold accents.** **Chosen.** Solid gold buttons, 1px borders, a 6px radius, and no gradients, glows or
    hover lift.
  - Keeping the gradients was rejected because they read as decorative rather than professional.

## Agreed decision

1. **Token layer** in `layouts/app.blade.php`:
   - **Variables.** CSS variables hold RGB channels: `--canvas`, `--surface`, `--surface-sunken`, `--surface-raised`,
     `--fg`, `--fg-muted`, `--fg-subtle`, `--line`, `--line-strong`, `--accent`, `--accent-hover`, `--accent-deep`,
     `--on-accent` and `--success|warning|danger|info`.
   - **Tailwind mapping.** An inline `tailwind.config` maps the variables to color utilities, so views can write
     `bg-surface text-fg-muted border-line bg-accent/15`.
   - **Global compact theme.** It overrides three Tailwind scales:
     - `fontSize`: `xs` 11, `sm` 12.5, `base` 13.5, `lg` 15, `xl` 17, `2xl` 20, `3xl` 22, `4xl` 26 (px);
     - `borderRadius`: `DEFAULT` 4, `md` 5, `lg` 6, `xl` 8 (px);
     - `boxShadow`: subtle.

     The spacing scale is left alone.
   - **Overrides.** The existing override block is rewritten to read from the variables, and flattened.
   - **Component classes** for later phases: `.btn` (with `-primary`, `-secondary`, `-ghost`, `-danger`, `-sm`),
     `.input`, `.card`, `.card-header`, `.table-compact` and `.tag-*`.
2. **Heroicons outline** replaces the Font Awesome icons in the shell and the login page. Font Awesome stays loaded for
   in-page icons until Phase 2, and it is softened in the meantime to a smaller size and a muted color.
3. **Compact shell:**
   - Sidebar: 224px wide, 32px nav rows, the active item marked by a tinted background and a 2px accent bar.
   - Header: 56px tall, with a 17px title.
   - Main area: `p-6` padding.
   - Toasts: 360px wide.
   - Login: a flat card.

   Every `routeIs` condition and every `dusk=` selector stays.

### Roadmap (each phase gets its own decision entry)

- **Phase 2:** replace the ~250 Font Awesome icons in pages with Heroicons, then remove the Font Awesome CDN.
- **Phase 3 and later:** go module by module. Replace the `purple`/`pink`/`indigo` classes and the inline hex colors
  with token classes, then delete the `!important` override that each one relied on. When no view uses them any more,
  the override block is gone.

## BDD scenarios

Exempt — **visual restyle with no behaviour change**:

- No routes, actions, flows or form fields change.
- Every `dusk=` selector stays, including `nav-room-rates`, `nav-activity-log`, `profile-menu`, `logout-button`,
  `toast-success` and `toast-errors`.
- No Dusk test selects on the classes being changed: `tests/Browser` contains no `fa-`, `purple` or `gradient`
  selectors.

As a regression check, the full existing Dusk suite is run and must stay green.

## Scope / Out of scope

**In scope:**

- `layouts/app.blade.php`: tokens, theme, overrides, component classes.
- `layouts/admin.blade.php`: the shell.
- `auth/login.blade.php`.
- The `blade-ui-kit/blade-heroicons` dependency.

**Out of scope:**

- Icons inside pages and the per-page class cleanup: Phases 2 and 3.
- `layouts/public.blade.php` and `public/*`, which aren't routed because the public site is off.
- The `welcome.blade.php` Vite scaffold.

## Files affected

- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/components/admin/nav-link.blade.php` (new)
- `resources/views/components/admin/toast.blade.php` (new)
- `composer.json`, `composer.lock`
- `docs/architecture.md`, `CLAUDE.md`, `docs/README.md`

## Open questions

None.

## Deviations from plan

- **Two new Blade components.**
  - `x-admin.nav-link` and `x-admin.toast` replace 14 copy-pasted sidebar links and 3 copy-pasted toasts.
  - The `dusk` attributes and the `routeIs` conditions are passed through unchanged.
- **Component classes are in `@layer components`.** They sit in a `<style type="text/tailwindcss">` block, so
  utilities such as `pl-8` and `w-full` override them. Plain CSS would have depended on stylesheet order.
- **`.btn-plain` opt-out.** The legacy rule `button[type=submit]` → gold now skips buttons with `.btn-plain`. The
  logout button in the profile menu uses it: it's a submit button, but it must look like a menu item.
- **Icon mapping changes.**
  - New Booking uses `plus-circle`.
  - Clients uses `user-group`, so it is distinct from Staff, which uses `users`.
- **Extra global compaction:**
  - `.font-bold` and `.font-extrabold` are capped at weight 600.
  - Legacy table cells with `px-6`/`py-3`/`py-4` are tightened to 16px/8px/9px.
  - Headings with gradient text become solid `fg` text.
- **Font Awesome softening is size only** (`0.875em`). A muted color would have hidden the meaning of status icons.
- **Unused animation classes removed.** The price widget's `.show`/`.hide` classes were never used by the page
  scripts.
- **Verification:**
  - Every admin page returns 200 for admin and for staff.
  - The dashboard, bookings list, booking calendar and login were checked in screenshots.
  - PHPUnit shows the same 8 failures as before (`ImageUploadTest`/`ExampleTest`), and no new ones.
  - Dusk passed 56/56.
