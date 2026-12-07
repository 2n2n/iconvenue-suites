---
paths:
  - "tests/**"
---

# Writing tests

Conventions live in `docs/testing/bdd.md` — read it before writing or renaming a test. The core rule:

Every test case is a **verb + objective from the user's behaviour**: `<Actor> <verb>s <object> to <objective>`.

- Scenario: `Staff checks suite availability to quote a walk-in guest`
- Method: `test_staff_checks_suite_availability_to_quote_a_walk_in_guest`

Actors are **Staff**, **Admin** and **Guest** (a signed-out visitor, who is only ever sent to the staff sign-in). This applies to PHPUnit feature/unit tests as well as Dusk (`test_admin_uploads_venue_images_to_showcase_the_space`, not `test_upload`).
