# 2026-12-07 — `/run-dev` ignores stopped test containers it didn't start

**Status:** Implemented

## Context
`/run-dev` without `--testing` failed with "Service(s) exited: dusk-app selenium" although the app was healthy. The two
containers were left over from an earlier `--testing` run and had stopped (exit 255) when Docker shut down. The script's
final check listed every stopped container in the project, including services this run never started.

## What we discussed
- Remove the leftover containers by hand each time (`docker compose rm -f dusk-app selenium`): a workaround, and
  they come back after the next `--testing` run.
- Fix the check (chosen): only services in this run's profile set (`docker compose config --services` with the same
  `--profile` flags) can fail the run. A crashed `vite` or `queue` still fails it, and with `--testing` so do
  `dusk-app` and `selenium`.

## Agreed decision
Filter the exited-service check in `.claude/skills/run-dev/scripts/run-dev.sh` by the services this run started.

## BDD scenarios
Exempt (infra): dev tooling script, no app behaviour change.

## Scope / Out of scope
- **In:** the exited-service check.
- **Out:** removing stale containers automatically.

## Files affected
`.claude/skills/run-dev/scripts/run-dev.sh`, `docs/README.md`, this file.

## Open questions
None.

## Deviations from plan
None.
