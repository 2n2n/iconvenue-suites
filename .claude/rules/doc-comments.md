---
paths:
  - "app/**/*.php"
  - "database/**/*.php"
  - "routes/**/*.php"
  - "resources/views/**/*.blade.php"
---

# Doc comments trace code to requirements

Every function or method you create gets a doc block: **PHPDoc** in PHP, **JSDoc** in Blade page scripts. So does any existing function whose behaviour you change. The block is the link from code back to `docs/`: searching for a decision's file name finds every function that implements it.

## What goes in the block

1. **Summary**: one line in domain terms, saying what it does for staff or the business (not the function name in other words).
2. **Rules**: the business rules it enforces, one short line each, when there are any.
3. **`@see`**: where the requirement comes from, as a repo path: the decision entry (`docs/decisions/YYYY-MM-DD-<slug>.md`) and/or the `docs/BUSINESS_RULES.md` section. Pre-docs legacy behaviour → `@see CLAUDE.md Domain rules`.
4. **`@param` / `@return`**: only where the type hint leaves something out: array shapes (`array{morning: bool, ...}`), collection types (`Collection<int, Booking>`), units (₱, days, hours), what `null` means.
5. **`@throws`**: exceptions the caller must handle.

```php
/**
 * Prices a suite stay from the rate source staff picked (Regular or a booking platform).
 *
 * - A platform without a rate for this suite falls back to the regular rate.
 * - The rate used is stored on the booking, so later rate changes never alter it.
 *
 * @see docs/decisions/2026-11-17-suite-platform-rates.md
 * @see docs/BUSINESS_RULES.md "Booking rules — Suites"
 *
 * @return float Total in ₱ before add-ons and discount.
 */
public function quoteSuite(Venue $suite, ?BookingPlatform $platform, int $nights): float
```

```js
/**
 * Shows the estimated total while staff fill in the booking form.
 * Mirrors BookingService::quoteSuite(); the server re-prices on save.
 *
 * @see docs/decisions/2026-11-17-suite-platform-rates.md
 */
function updateSuiteEstimate() { … }
```

## Framework hooks

Relations, `$casts`, FormRequest `rules()`/`authorize()` and migration `up()`/`down()` have self-explanatory names: put the summary and `@see` on the **class** doc block and leave the hooks bare.

## Finding code for a requirement

`grep -rn "2026-11-17-suite-platform-rates" app resources database routes` lists the functions behind that decision; a requirement with no hits is a gap to check.
