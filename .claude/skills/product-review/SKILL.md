---
name: product-review
description: Product-owner review of the booking system — analyze the codebase and update docs/BUSINESS_RULES.md, leaving code untouched. Use for "product review", "review the business rules", or questions about how a booking process works today and what an initiative would change.
argument-hint: "<topic or question>"
---

Review the Icon Venue & Suites booking system from a product-owner view.

Topic or question for this review: $ARGUMENTS

## Working agreement

- Role: solutions architect / senior developer reviewing the system from a product-owner view.
- Base every statement on code you have read; mark anything you could not verify as an open question.
- Edit only `docs/BUSINESS_RULES.md`; the code stays as it is.
- Where a process or area looks inconsistent, point to where to look and leave the decision to the team.
- Write at the level of business process, rules and unique constraints; technical detail stays in `CLAUDE.md` and `docs/architecture.md`.
- Goal: evolve the product for different hotel/inn processes while staying backward compatible with existing features.

## Steps

1. Read `docs/BUSINESS_RULES.md` first; it is the current source of truth.
2. Investigate the topic in the codebase and verify each statement you add against the code. Done when every statement you add has been checked against the code.
3. Update the relevant sections of `docs/BUSINESS_RULES.md` (rules, observations, open questions), bump "Last updated", and add a dated entry to the "Decision log" when a decision or new initiative is recorded.
4. Summarize what changed in the document and list any open questions that need a business decision.
