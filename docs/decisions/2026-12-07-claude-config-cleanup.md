# 2026-12-07 — Claude Code config cleanup: Guest actor, shared permissions, rule scoping

**Status:** Implemented

## Context
A review of `.claude/` found three issues worth fixing now:
1. Since the public website was turned off (2026-11-18), the "Guest" actor in the test conventions still described a
   public visitor who browses venues and checks availability. The QA agent could write scenarios for pages that no
   longer exist.
2. `settings.local.json` pre-approved `docker compose *` and `docker exec *`. That covers `docker compose down -v`
   (deletes the dev database volume) and `migrate:fresh` inside `app`, which is how the dev database was wiped on
   2026-11-06. Production deploys and confirmed rollbacks also had no tool-level gate. Meanwhile, safe everyday commands
   (PHPUnit, Pint) were only allowed in one person's local settings.
3. `.claude/rules/senior-laravel.md` had no `paths:` scope, so it loaded on every turn, even for docs or deploy work.

## What we discussed
The review listed seven improvements. The user chose items 1–3. Not in scope for now: trimming duplication between
`CLAUDE.md` and the rule files, replacing the `@docs/BUSINESS_RULES.md` import with a pointer, tightening the BDD Stop
hook, and moving `/product-review` to a skill.

## Agreed decision
1. **Guest** now means a signed-out visitor; the only Guest behaviour is being sent to the staff sign-in. Examples use
   Staff/Admin. Updated in `bdd-qa-tester.md`, `.claude/rules/testing-bdd.md` and `docs/testing/bdd.md`.
2. **Shared permissions** in `.claude/settings.json`:
   - `deny` for commands that destroy data: `docker compose down -v`, `migrate:fresh`, `migrate:refresh`, `migrate:reset`,
     `db:wipe`.
   - `ask` for production actions: `deploy/cloudrun-deploy.sh` and `rollback-prod.sh … --yes`. Claude Code asks every
     time, even if a broader allow rule matches.
   - `allow` for safe everyday commands: PHPUnit, Pint and `docker compose ps`/`logs`.
   - Removed `php artisan *` (host, unused) from `settings.local.json`.
3. **`senior-laravel.md`** is scoped to `app/**`, `database/**`, `routes/**`, `config/**` and `tests/**`.

## BDD scenarios
Exempt (config/docs): Claude Code settings and test conventions only, no app behaviour change.

## Scope / Out of scope
- **In:** the files below.
- **Out:** review items 4–7.

## Files affected
`.claude/settings.json`, `.claude/settings.local.json`, `.claude/rules/senior-laravel.md`,
`.claude/rules/testing-bdd.md`, `.claude/agents/bdd-qa-tester.md`, `docs/testing/bdd.md`, `docs/README.md`, this file.

## Open questions
None.

## Deviations from plan
None.
