# Architecture

## Current state (as of 2026-11-06)
- Laravel 12, Blade + Tailwind 4 + Vite, MariaDB, Docker Compose.
- Business logic lives in controllers: `Admin/BookingController` (738 lines), `PublicController` (426), `Admin/VenueController` (413). Validation is inline `$request->validate()`, transactions and `Mail::` calls sit in actions.
- No service layer, no FormRequests, no Policies. Authorization is middleware (`AdminMiddleware`, `StaffMiddleware`).
- Shared code worth reusing: `app/Helpers/ImageHelper.php`, `app/Traits/HandlesImageUploads.php`, Mailables in `app/Mail/`, scheduled commands in `routes/console.php`.

## Target architecture (all new code)

```
Route → Controller → FormRequest (validate + authorize)
                   → {Module}Service / Action  → Models, Events, other modules' Services
                   ← Model | DTO
        Controller → View / Redirect / JSON
```

| Layer | Location | Owns |
|---|---|---|
| Controller | `app/Http/Controllers/{Admin}/` | Receive request, call one service method, return response |
| FormRequest | `app/Http/Requests/{Module}/{Verb}{Entity}Request.php` | Validation rules, `authorize()` |
| Service | `app/Services/{Module}/{Name}Service.php` | Use cases, transactions, business rules |
| Action | `app/Actions/{Module}/{Verb}{Entity}.php` | Single-purpose use case (optional) |
| DTO | `app/Data/{Module}/` | Typed data crossing layers |
| Exception | `app/Exceptions/{Module}/` | Domain failures |
| Model | `app/Models/` | Relations, casts, scopes, accessors |
| View | `resources/views/` | Presentation only |

**Modules:** Booking, Venue (venues, suites, packages), Addon, Payment, Client, Staff, Report, Settings, Carousel, Media.

**Built on the target architecture so far:**
- `Services/Staff/AdminAccountService`.
- `Services/Venue/SuiteRateService` with `Admin/RoomRateController` and `Requests/Venue/UpdateRoomRatesRequest`.
- `Services/Settings/BookingPlatformService` with `Admin/BookingPlatformController` and
  `Requests/Settings/*BookingPlatformRequest`.
- `Services/Booking/PastEntryService` with `Admin/PastBookingApprovalController` and
  `Requests/Booking/{Approve,Reject}PastBookingRequest`. The legacy `BookingController` (store/edit/update) and
  `PaymentController::verifyPayment` call into it through targeted edits. See [modules/booking.md](modules/booking.md).

The legacy `BookingController` (store/update) and `ReportController` call into `SuiteRateService` through targeted
edits. See [modules/venue.md](modules/venue.md).
- `Services/ActivityLog/ActivityLogService` with `Admin/ActivityLogController` and
  `Requests/ActivityLog/ActivityLogFilterRequest`. Changes are recorded by **spatie/laravel-activitylog**: the
  `LogsActivity` trait on models, a listener for sign-in events, and explicit `activity()` calls where legacy code
  writes in bulk. See [modules/activity-log.md](modules/activity-log.md).

## Production topology (as of 2026-11-06)
See [deployment.md](deployment.md) and [the decision](decisions/2026-11-06-production-cloud-run.md).

```
Registered tailnet device ──WireGuard──> iconvenue-db: tailscale serve https://iconvenue.tailf0e670.ts.net
  └─> nginx 127.0.0.1:8080 ──HTTPS (Host/SNI = run.app)──> Cloud Run service iconvenue (--ingress internal;
      run.app from the internet = 404; us-central1, php:8.3-apache, 0–2 instances)
                     ├─ /var/www/html/storage/app/public = gs://icon-events-513902-uploads (GCS FUSE mount)
                     ├─ APP_KEY, DB_PASSWORD from Secret Manager
                     └─ Direct VPC egress ──tcp:3306──> VM iconvenue-db 10.128.0.2 (e2-micro, MariaDB 10.11, no external IP)
Cloud Scheduler ──> Cloud Run Jobs: iconvenue-reminders (09:00 Manila), iconvenue-complete-expired (every 15 min)
deploy/cloudrun-deploy.sh ──> Cloud Build ──> Artifact Registry ──> job iconvenue-migrate ──> service
iconvenue-db: nightly mariadb-dump → gs://icon-events-513902-db-backups (via Private Google Access) · daily snapshots (7 days)
```
- **The whole app is reachable only from registered tailnet devices**
  ([decision](decisions/2026-11-06-tailnet-only-access.md), [guide](tailscale-guide.md)).
  - There are no public routes: `/` redirects to `/login` (route name `home`), and signed-in users go on to the
    dashboard. `PublicController`, `views/public/*` and the `public` middleware alias are kept but unrouted
    ([decision](decisions/2026-11-18-disable-public-website.md)).
  - `APP_PUBLIC_HOST` makes the prod entrypoint set `X-Forwarded-Host` in Apache, so Laravel builds every URL and
    redirect on the ts.net host.
  - `POST /login` is rate-limited (`throttle:login`, 5 failed attempts/min per email + IP, successful sign-ins don't count; behind the gateway this is effectively per
    email).
- `trustProxies(at: '*')` in `bootstrap/app.php` gives Laravel the real client IP and scheme behind Cloud Run.
- `QUEUE_CONNECTION=sync` (mail is synchronous). Sessions, cache and the login limiter use the `database` driver,
  shared across instances. There is no Redis in production.
- Logs go to stderr (Cloud Logging). The image caches routes, views and events at build time; config is cached at
  container start because it contains the secrets.
- The production entrypoint never seeds. The first admin comes from `php artisan users:create-admin --password-env=…`
  run as a one-off Cloud Run Job.

## Frontend design system (as of 2026-12-07)

Decisions: [2026-12-07-saas-design-tokens](decisions/2026-12-07-saas-design-tokens.md), [2026-12-07-heroicons-sweep](decisions/2026-12-07-heroicons-sweep.md), [2026-12-07-token-class-migration](decisions/2026-12-07-token-class-migration.md). Mockup: https://claude.ai/artifact/6GqpRaT3CeteJz4YNgVe1i

- **Tokens live in one place:** `resources/views/layouts/app.blade.php`.
  - `:root` holds the CSS variables as RGB channels. The inline `tailwind.config` maps them to Tailwind colors.
  - Tailwind comes from the CDN. There is no Vite build.

| Token class | Variable | Value | Use |
|---|---|---|---|
| `bg-canvas` | `--canvas` | #1a0e05 | page / sidebar background |
| `bg-surface` | `--surface` | #2d1a08 | cards, panels, header |
| `bg-surface-sunken` | `--surface-sunken` | #1f1208 | inputs, wells |
| `bg-surface-raised` | `--surface-raised` | #3a2410 | dropdowns, toasts, hover |
| `text-fg` / `-muted` / `-subtle` | `--fg*` | #fff8e7 / #d4b87a / #a67c2a | text hierarchy |
| `border-line` / `-strong` | `--line*` | gold @ 18% / 40% | dividers, input borders |
| `bg-accent`, `text-accent` | `--accent` | #c9a84c | primary action, active nav |
| `text-on-accent` | `--on-accent` | #1a0e05 | text on gold |
| `*-success` / `warning` / `danger` / `info` | `--success…` | #6ee7b7 / #fde68a / #fca5a5 / #93c5fd | status |

- **Opacity modifiers work.** For example `bg-accent/15` or `border-line-strong`.
- **The compact scale is global.**
  - Type, in px: `text-xs` 11, `sm` 12.5, `base` 13.5, `lg` 15, `xl` 17, `2xl` 20, `3xl` 22, `4xl` 26.
  - Radius, in px: `rounded` 4, `md` 5, `lg` 6, `xl` 8.
  - Controls are 32px tall.
- **Component classes:**
  - `.btn` with `.btn-primary`, `.btn-secondary`, `.btn-ghost`, `.btn-danger` and `.btn-sm`;
  - `.input`, `.card`, `.card-header`, `.table-compact`;
  - `.tag` with `.tag-success`, `.tag-warning`, `.tag-danger`, `.tag-info` and `.tag-neutral`.
- **Icons are Heroicons outline,** from `blade-ui-kit/blade-heroicons`.
  - In pages, write `<x-hi name="calendar-days" class="mr-1" />`. It is sized like a font glyph (1em), so `text-*` sets
    its size and color. Use `:name="$cond ? 'check' : 'x-mark'"` for a Blade-chosen icon.
  - In the shell, fixed sizes are fine: `<x-heroicon-o-… class="size-4" />`.
  - In page scripts that build HTML, use `heroIcon('plus', 'mr-1')`, which reads from `window.ICONS` in
    `layouts/app.blade.php`. Add a name to that list before you use it.
  - `<x-icon>` belongs to blade-icons, not to us. Don't write the literal tag text `<x-hi>` inside CSS or JS comments:
    Blade compiles it.
  - Font Awesome has been removed from the admin (Phase 2). Don't add `fa-` icons.
- **Rules for new markup:**
  - No raw hex values or inline `style` colors. In a `<style>` block, use `rgb(var(--token))`.
  - No Tailwind palette colors (`gray`, `purple`, `blue`, `green`, `red`, `yellow`, …). Use the token classes and
    component classes. Map a color by its meaning:
    - primary → `accent`
    - informational → `info`
    - positive → `success`
    - destructive or error → `danger`
    - caution or pending → `warning`
  - Status buttons and badges are tinted: `bg-success/15 text-success border border-success/30`. Only the primary
    action is solid gold: `bg-accent text-on-accent`. Dots, bars and swatches stay solid (`bg-success`).
  - A bare `border` or `divide-y` already uses the gold hairline, because the theme's default border color is `line`.
  - Don't build class names from pieces (`text-{{ $x }}-600`). Choose whole token classes in the condition instead.
- **No legacy overrides remain.** Phase 3 moved every admin view onto token classes and removed the `!important`
  repaint ([2026-12-07-token-class-migration](decisions/2026-12-07-token-class-migration.md)).
  - `app.blade.php` keeps only base element styles: form controls, `th`, row hover, links, scrollbar.
  - The unrouted `public/*` pages were not migrated.

## Legacy policy
**New code only.** Existing fat controllers are left as they are unless a refactor is explicitly requested and approved. New actions — even inside a legacy controller — follow the target architecture.
