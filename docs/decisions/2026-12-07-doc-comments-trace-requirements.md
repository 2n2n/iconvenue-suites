# 2026-12-07 — Doc comments on new functions, linked to their requirement

**Status:** Implemented

## Context
When checking code against requirements in `docs/`, there's no quick way to find which functions implement a decision
or business rule. The user asked for a rule: every function we create gets a doc comment, so code and docs can be
compared quickly.

## What we discussed
- **Format.** The user asked for "typedoc"; TypeDoc is for TypeScript. This app is PHP with inline JS in Blade partials,
  so the format is **PHPDoc** for PHP and **JSDoc** for page scripts.
- **What a block contains.** We rejected blocks that repeat the type hints (`@param int $days` on an `int $days`
  parameter): they add noise and drift. → A summary in domain terms, the business rules the function enforces,
  an **`@see` link to the requirement** (decision entry or `docs/BUSINESS_RULES.md` section), and
  `@param`/`@return` only when the type hint doesn't say enough (array shapes, units, what `null` means).
- **Scope.** New functions and methods, plus legacy functions whose behaviour we change. Untouched legacy code stays as
  it is, as with the MVC policy. Framework hooks with obvious names (relations, FormRequest `rules()`/`authorize()`,
  migration `up()`/`down()`) are covered by an `@see` on the class's doc block.

## Agreed decision
New rule `.claude/rules/doc-comments.md`, scoped to `app/`, `database/`, `routes/` and `resources/views/`. The
`laravel-fullstack-engineer` agent checks it in its self-review.

## BDD scenarios
Exempt (config/docs): a coding convention, no app behaviour change.

## Scope / Out of scope
- **In:** the rule, the agent's checklist, `CLAUDE.md` rule list, this entry.
- **Out:** adding doc blocks to existing code that isn't being changed.

## Files affected
`.claude/rules/doc-comments.md` (new), `.claude/agents/laravel-fullstack-engineer.md`, `CLAUDE.md`, `docs/README.md`,
this file.

## Open questions
None.

## Deviations from plan
None.
