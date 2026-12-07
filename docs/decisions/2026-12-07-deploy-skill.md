# 2026-12-07 — `/deploy` skill (pre-flight review of pending migrations, then the deploy script)

**Status:** Implemented

## Context
Before deploying the "encode past events" release (merge `2124961`), the user asked three things:
1. Do we have a deploy skill?
2. Is the database backed up before migrations run?
3. When a migration changes an existing table, does it also correct the existing data?

What we found:
1. **No deploy skill existed.** Only `/run-dev`, `/rollback-prod` and `/product-review`. Deploys meant running `deploy/cloudrun-deploy.sh` by hand.
2. **Yes, and the script enforces the order.** `deploy/cloudrun-deploy.sh`:
   - reads the applied migration count;
   - pipes `deploy/backup-db.sh` to the DB VM (`mariadb-dump --single-transaction`, gzip and "Dump completed" check, upload to `gs://icon-events-513902-db-backups`);
   - only then builds and runs the `iconvenue-migrate` job.

   A failed backup aborts the deploy before anything changes. The service runs with `RUN_MIGRATIONS=false`, so no container migrates on boot ([2026-11-17 decision](2026-11-17-predeploy-backup-and-rollback.md)).
3. **When a fix is needed, it lives inside the migration.** For example, `2026_01_27_010840_update_time_slot…` runs `UPDATE … JSON_ARRAY(time_slot)`, and `2026_11_17_000001` inserts reference rows. The standing rule (`.claude/rules/production.md`, CLAUDE.md) is still additive migrations that don't rewrite booking records, with code falling back when new columns are empty. This release's migrations need no data fix:
   - `2026_12_07_000001` adds `is_past_entry` with default false, plus nullable approval columns;
   - `2026_12_07_000002` creates a new table.

The gap: nobody was prompted to check which migrations are pending, or whether they touch existing rows, before confirming a deploy.

## What we discussed
- **Keep deploying with the bare script.** It is safe for backups, but it relies on memory to review migrations and to ask for confirmation. Not chosen.
- **Put the checks inside `cloudrun-deploy.sh`.** Rejected: it would grow a script that already works and is shared with the rollback flow. The review step also needs judgement ("what does this do to existing rows?"), which suits Claude better than a shell script.
- **A thin `/deploy` skill wrapping the unchanged script** (chosen). It mirrors `/rollback-prod`: a read-only pre-flight, then the user's explicit confirmation, then the script.

## Agreed decision
`.claude/skills/deploy/SKILL.md` plus a read-only `scripts/preflight.sh`:
1. Check that the working tree is clean and on `main`, level with `origin/main`.
2. Read the newest successful deploy record in `gs://…-db-backups/deploys/` to get the last deployed `git_sha`.
3. List the commits and the migrations between that SHA and `HEAD`.
4. Flag data-changing or non-additive code in those migrations: `DB::table`, `DB::statement`, `->update(`, `->delete(`, `->change()`, `dropColumn`, `rename`, `drop`.
5. Claude summarises what each migration does to existing rows, states that a pre-deploy backup will be taken, and asks the user to confirm.
6. Run `deploy/cloudrun-deploy.sh`. On failure, point to `/rollback-prod <tag>`.

## BDD scenarios
Exempt (infra/tooling): a Claude Code skill and a read-only script. No app behaviour changes.

## Scope / Out of scope
- In scope: the skill, the pre-flight script, CLAUDE.md and `docs/deployment.md` mentions.
- Out of scope: any change to `deploy/cloudrun-deploy.sh` or `deploy/backup-db.sh`.

## Files affected
- `.claude/skills/deploy/SKILL.md`, `.claude/skills/deploy/scripts/preflight.sh` (new)
- `CLAUDE.md`, `docs/deployment.md`, `docs/README.md`

## Open questions
None.

## Deviations from plan
- Pending migrations are found by comparing the repo's migration files with the production `migrations` table (read over IAP), not by a `git diff` against the last deployed SHA. This is exact even when deploy records have expired after 30 days. The SHA is still used to list the commits.
- Added a read-only `scripts/preflight.sh` so the checks are deterministic, instead of leaving them as prose in the skill.
