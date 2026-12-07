# 2026-12-07 — Claude Code config follow-ups: one source per rule, business rules on demand, sharper BDD gate

**Status:** Implemented

## Context
These are items 4–7 from the `.claude/` review. Items 1–3 are in
[2026-12-07-claude-config-cleanup.md](2026-12-07-claude-config-cleanup.md). The user asked to go ahead with them.

## What we discussed
- **4. Duplication.** `CLAUDE.md` repeated the production runbook from `.claude/rules/production.md`, and the new
  `laravel-fullstack-engineer` agent copied the domain traps from `CLAUDE.md`. When a rule changes, the copies drift
  (the stale Guest actor was an example). → Each rule is written once; other places link to it.
- **5. `@docs/BUSINESS_RULES.md` loaded every session.** Options: keep the import (always correct, about 140 lines
  of context on every turn and growing with the decision log); move the decision log out; or replace the import
  with a pointer that says when to read it. → **Pointer.** `CLAUDE.md` → Domain rules already covers how the current
  code behaves. The business document is needed when work touches bookings, pricing, suites, payments or an approved
  initiative, and the pointer names exactly those cases. The decision log stays where it is, because `/product-review`
  maintains it. This is easy to undo: put the `@` import back.
- **6. BDD Stop hook gap.** One change anywhere under `tests/Browser/` satisfied the gate for every changed app
  file. → The hook now works out a **module** for each changed controller, request, service, model or view folder, and
  each module needs a changed `tests/Browser/` path that mentions it. Files with no clear module (routes, middleware,
  layouts) still need just any `tests/Browser/` change. It still blocks only once, so a wrong guess costs one reply.
- **7. Consistency.** `/product-review` moves from `.claude/commands/` to `.claude/skills/product-review/` (same
  `/product-review` name), and its prohibitions are rewritten as positive instructions. The `researcher` agent runs on
  `sonnet`: it is read-only and mostly reads web pages.

## Agreed decision
As above.

## BDD scenarios
Exempt (config/docs): Claude Code tooling only, no app behaviour change.

## Scope / Out of scope
- **In:** the files below.
- **Out:** app code; changes to the content of `docs/BUSINESS_RULES.md`.

## Files affected
`CLAUDE.md`, `.claude/agents/laravel-fullstack-engineer.md`, `.claude/agents/researcher.md`,
`.claude/hooks/require-bdd-test.sh`, `.claude/rules/definition-of-done.md`, `docs/testing/bdd.md` (hook description), `.claude/commands/product-review.md` (removed),
`.claude/skills/product-review/SKILL.md` (new), `docs/README.md`, this file.

## Open questions
None.

## Deviations from plan
None.
