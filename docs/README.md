# Project docs

The written record of what we planned, discussed and agreed. Every approved plan gets a decision entry **before** code is written (see `.claude/rules/docs-workflow.md`).

## Index
- [Business rules](BUSINESS_RULES.md): business process, booking rules, approved initiatives, business decision log. Maintained with `/product-review`.
- [Architecture](architecture.md): MVC plus modular services, and the legacy policy
- [BDD testing](testing/bdd.md) — Gherkin + Dusk conventions, how to run
- [Deployment](deployment.md): production on GCP (Cloud Run + MariaDB on a free-tier VM, tailnet-only via a Tailscale gateway), the deploy, backup and restore runbook
- [Tailscale guide](tailscale-guide.md): registering the server, inviting staff and approving devices (Personal plan)
- [Research briefs](research/README.md): approved outside context from the `researcher` agent
- `modules/<module>.md` — living docs per module (create when a module first changes)

### Decisions (newest first)
- [2026-12-07 — Move admin views onto design-token classes (Phase 3)](decisions/2026-12-07-token-class-migration.md)
- [2026-12-07 — Replace Font Awesome with Heroicons across the admin (Phase 2)](decisions/2026-12-07-heroicons-sweep.md)
- [2026-12-07 — Design tokens and a compact SaaS shell (Phase 1: tokens, Heroicons, flat gold)](decisions/2026-12-07-saas-design-tokens.md)
- [2026-12-07 — Activity Log (admin only, spatie/laravel-activitylog)](decisions/2026-12-07-activity-log.md)
- [2026-12-07 — Activity Log: admin-only UI mockup (design artifact)](decisions/2026-12-07-activity-log-ui-mockup.md)
- [2026-12-07 — `/deploy` skill (pre-flight review of pending migrations, then the deploy script)](decisions/2026-12-07-deploy-skill.md)
- [2026-12-07 — Encode past events (staff entries need admin approval, admin edits are logged)](decisions/2026-12-07-encode-past-events.md)
- [2026-12-07 — `/run-dev` ignores stopped test containers it didn't start](decisions/2026-12-07-run-dev-ignores-stale-test-containers.md)
- [2026-12-07 — Doc comments on new functions, linked to their requirement](decisions/2026-12-07-doc-comments-trace-requirements.md)
- [2026-12-07 — Claude Code config follow-ups: one source per rule, business rules on demand, sharper BDD gate](decisions/2026-12-07-claude-config-followups.md)
- [2026-12-07 — Claude Code config cleanup: Guest actor, shared permissions, rule scoping](decisions/2026-12-07-claude-config-cleanup.md)
- [2026-12-07 — `laravel-fullstack-engineer` agent (senior full-stack Laravel developer)](decisions/2026-12-07-laravel-fullstack-engineer-agent.md)
- [2026-11-18 — Public website turned off; the home page is the staff sign-in](decisions/2026-11-18-disable-public-website.md)
- [2026-11-18 — The login lockout counts failed sign-ins only](decisions/2026-11-18-login-throttle-counts-failures-only.md)
- [2026-11-18 — Only admins can update client details](decisions/2026-11-18-admin-only-client-update.md)
- [2026-11-18 — Editing a pending booking keeps it Pending](decisions/2026-11-18-edit-keeps-pending-status.md)
- [2026-11-17 — Client email optional on bookings](decisions/2026-11-17-optional-client-email.md)
- [2026-11-17 — Pre-deploy database backup and `/rollback-prod`](decisions/2026-11-17-predeploy-backup-and-rollback.md)
- [2026-11-17 — Room Rates workspace (edit all suite and platform rates on one screen)](decisions/2026-11-17-room-rates-workspace.md)
- [2026-11-17 — Per-platform room rates (Regular / Agoda / Booking.com)](decisions/2026-11-17-suite-platform-rates.md)
- [2026-11-06 — Tailnet-only access: Tailscale gateway on the DB VM → Cloud Run](decisions/2026-11-06-tailnet-only-access.md)
- [2026-11-06 — Production on Cloud Run + MariaDB on a free-tier VM (public, no Tailscale)](decisions/2026-11-06-production-cloud-run.md)
- [2026-11-06 — Production deployment on GCP (private, Tailscale-only)](decisions/2026-11-06-production-deployment-gcp.md) — superseded
- [2026-11-06: Reconcile with the remote CLAUDE.md (Dusk over Playwright, services for new code)](decisions/2026-11-06-reconcile-remote-claude-md.md)
- [2026-11-06 — AI rules, BDD QA agent, docs workflow, `/run-dev`](decisions/2026-11-06-ai-rules-bdd-agent-docs-workflow.md)

## Decision entry template
File: `docs/decisions/YYYY-MM-DD-<slug>.md`. Add it to the index above, newest first.

```markdown
# YYYY-MM-DD — <Title>

**Status:** Approved | Implemented | Superseded by <link>

## Context
Why this change: the problem, what prompted it, the intended outcome.

## What we discussed
Each option considered → what was chosen and why; rejected options and the reason.

## Agreed decision
The approach, as approved.

## BDD scenarios
- <Actor> <verb>s <object> to <objective>
(or: "Exempt — <refactor | infra | config>: <reason>")

## Scope / Out of scope

## Files affected

## Open questions

## Deviations from plan
Filled in when implementation finishes.
```
