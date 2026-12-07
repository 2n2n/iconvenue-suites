---
name: deploy
description: Deploy the app to production (Cloud Run + MariaDB) safely. Runs a read-only pre-flight that lists the commits and the migrations pending on production and flags any that change existing data, gets the user's confirmation, then runs deploy/cloudrun-deploy.sh, which backs up the database before migrating. Use for "deploy", "ship to production", "push to prod", "release".
argument-hint: ""
---

Deploys production through `deploy/cloudrun-deploy.sh`, the only allowed way (`.claude/rules/production.md`).

The script's order is fixed:
1. pre-deploy DB backup (aborts the deploy if it fails);
2. build;
3. `migrate --force`;
4. service deploy;
5. scheduled jobs;
6. deploy record.

Decision: `docs/decisions/2026-12-07-deploy-skill.md`.

## Steps

1. **Pre-flight.** It is read-only:
   ```bash
   .claude/skills/deploy/scripts/preflight.sh
   ```
   If it prints **NOT READY**, report the BLOCKING items and stop. Don't fix git state (commit, pull, stash) without asking.
2. **Review every pending migration it lists.** Read each file. For each one, tell the user in one line what it does to **existing rows**:
   - **Additive** (new nullable column, column with a default, new table): existing data is untouched. Say how the code reads old rows.
   - **FLAG**ged (`update`, `statement`, `->change()`, drop or rename): explain exactly which rows change and how. Check that the change is backward compatible: the previous build must still work on the new schema until a restore. If it isn't, or it rewrites booking or payment records without an approved decision entry, stop and raise it.
   - **A data correction is needed but missing.** This happens when a new column must be filled for old rows and the code has no fallback. Say so and stop. The fix belongs in a new migration (or an approved plan), not in a manual SQL run.
3. **Show the summary:** the commits to deploy, the pending migrations with your one-line verdicts, and that a pre-deploy backup is taken first (kept 30 days). Then **ask for an explicit "yes" to deploy now**. Approval from an earlier deploy or conversation doesn't count.
4. **Deploy.** Use a Bash timeout of 600000 ms; it takes several minutes:
   ```bash
   deploy/cloudrun-deploy.sh
   ```
5. **Report:**
   - the deployed tag;
   - the backup object;
   - how many migrations were applied;
   - the health-check result.

   On failure, report the stage it failed at and offer `/rollback-prod <tag>` (the script prints the tag). Don't retry or patch production by hand.

## Rules

- Never skip the pre-flight or the confirmation. Never run `deploy/cloudrun-deploy.sh` with edits to bypass the backup.
- Never run `db:seed`, `migrate:fresh/refresh/rollback`, Dusk or raw writes against production.
- IAP SSH and gcloud must work from this machine: the pre-flight reads the production `migrations` table over IAP.
