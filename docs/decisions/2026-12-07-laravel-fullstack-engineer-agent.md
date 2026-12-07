# 2026-12-07 — `laravel-fullstack-engineer` agent

**Status:** Implemented

## Context
The project had a QA agent (`bdd-qa-tester`) and a read-only `researcher`, but no agent that implements features. The
user asked for a senior developer agent modelled on `vendrr-mobile/.claude/agents/backend-engineer.md` (ground rules →
understand → design note → implement → test → self-review → verify and document → report back), adapted to this Laravel app.

## What we discussed
- **Backend-only vs. full-stack.** The first draft copied the reference as a backend engineer. We then checked the
  frontend: there is no Vue or React. Pages are Blade with Tailwind from a CDN, Alpine.js 3 from a CDN
  (`cdn.jsdelivr.net/npm/alpinejs@3.x.x`), jQuery and Font Awesome. Page scripts are inline in Blade partials
  (e.g. `admin/bookings/partials/create-script.blade.php`, included with `@include`).
  → **Full-stack.** One agent owns a feature from migration to Blade view and page script.
- **Vue.js.** We considered it and rejected it for now. The app uses Blade templating only, with the CDN stack above.
  Adding Vue, React or another JS/CSS library needs its own approved plan.
- **Architecture depth.** We weighed the reference's strict layering (ports and adapters, a design-pattern skill)
  against a simple approach. → **Simple MVC:** a thin controller, a FormRequest, a model and, when there is business
  logic, one concrete service class that gets its collaborators through constructor or method **dependency injection**.
  Actions, DTOs, Events/Listeners, interface bindings and Policies are used only when the task needs them, and the
  design note says why. This fits `service-modules.md`, which already says to inject the concrete class unless there is
  an external integration or a second implementation.
- **Firestore cost rules** from the reference became database and performance rules for Eloquent and MariaDB
  (eager loading, no queries in loops, pagination, transactions, `Venue::isAvailable()`).
- **BDD tests.** The agent can't start other agents, so it hands scenario names back and the main agent runs
  `bdd-qa-tester`.

## Agreed decision
New agent `.claude/agents/laravel-fullstack-engineer.md` (model `opus`; tools Read, Edit, Write, Bash, Glob, Grep,
Skill), with:
- ground rules that point to `CLAUDE.md` and `.claude/rules/` rather than copying them;
- a **simplicity ladder** for the backend (the lowest rung that fits wins);
- **frontend rules** for Blade + CDN Tailwind + Alpine.js 3 + jQuery + Font Awesome, with page scripts in inline Blade partials;
- a workflow (understand, design note, implement, database and performance, test, self-review, verify and document) and a report-back format.

`CLAUDE.md` → "Where things are" lists the agent.

## BDD scenarios
Exempt (config): this adds a Claude Code agent definition and docs. App behaviour doesn't change.

## Scope / Out of scope
- **In:** the agent file, the `CLAUDE.md` pointer, this entry and the index line.
- **Out:** changes to rule files, any app code, adding Vue or a JS build step.

## Files affected
`.claude/agents/laravel-fullstack-engineer.md` (new), `CLAUDE.md`, `docs/README.md`, this file.

## Open questions
None.

## Deviations from plan
None.
