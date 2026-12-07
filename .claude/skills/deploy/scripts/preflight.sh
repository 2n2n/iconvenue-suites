#!/usr/bin/env bash
# Read-only pre-flight for a production deploy. Changes nothing anywhere. Run from the repo root:
#   .claude/skills/deploy/scripts/preflight.sh
# Prints: git state, last deploy, commits since it, migrations pending on production (repo files not yet in
# the production `migrations` table) and any data-changing / non-additive code in them.
# Exits 1 when a blocking check fails (dirty tree, not on main, behind origin).
# Decision: docs/decisions/2026-12-07-deploy-skill.md
set -uo pipefail

P=icon-events-513902
BACKUP_BUCKET="gs://$P-db-backups"
DB_VM=iconvenue-db
DB_ZONE=us-central1-a

cd "$(dirname "${BASH_SOURCE[0]}")/../../../.."
g() { gcloud --project "$P" --quiet "$@"; }
blocking=0
block() { echo "  BLOCKING: $*"; blocking=1; }

echo "==> Git"
branch="$(git rev-parse --abbrev-ref HEAD)"
echo "  branch: $branch @ $(git rev-parse --short HEAD)"
[ "$branch" = main ] || block "not on main"
if [ -n "$(git status --porcelain)" ]; then
  block "working tree is not clean (the deploy builds the working tree; the tag would be -dirty)"
  git status --short | sed 's/^/    /'
fi
if git fetch --quiet origin main 2>/dev/null; then
  behind="$(git rev-list --count HEAD..origin/main)"; ahead="$(git rev-list --count origin/main..HEAD)"
  echo "  vs origin/main: $ahead ahead, $behind behind"
  [ "$behind" = 0 ] || block "behind origin/main by $behind commit(s): pull first"
  [ "$ahead" = 0 ] || echo "  note: $ahead local commit(s) not pushed"
else
  echo "  (could not fetch origin; skipped the ahead/behind check)"
fi

echo "==> Last deploy"
last_sha=""
record="$(g storage ls "$BACKUP_BUCKET/deploys/" 2>/dev/null | sort | tail -n 1)"
if [ -n "$record" ]; then
  json="$(g storage cat "$record" 2>/dev/null)"
  field() { printf '%s\n' "$json" | sed -n "s/^ *\"$1\": *\"\{0,1\}\([^\",]*\)\"\{0,1\},\{0,1\}$/\1/p" | head -n 1; }
  last_sha="$(field git_sha)"
  echo "  $(field tag): status=$(field status), deployed_at=$(field deployed_at), git_sha=${last_sha:0:7}"
  [ "$(field status)" = deployed ] || echo "  WARNING: the last deploy did not finish (status above); consider /rollback-prod first"
else
  echo "  no deploy record found (records are kept 30 days)"
fi

echo "==> Commits to deploy"
if [ -n "$last_sha" ] && git cat-file -e "$last_sha^{commit}" 2>/dev/null; then
  git log --oneline --no-merges "$last_sha..HEAD" | sed 's/^/  /'
  [ -n "$(git log --oneline "$last_sha..HEAD")" ] || echo "  none: HEAD is what production runs"
else
  echo "  (last deployed commit unknown locally; skipped)"
fi

echo "==> Migrations pending on production"
applied="$(g compute ssh "$DB_VM" --zone "$DB_ZONE" --tunnel-through-iap \
  --command "sudo mariadb -N -B iconvenue -e 'SELECT migration FROM migrations'" 2>/dev/null | tr -d '\r')"
if [ -z "$applied" ]; then
  block "could not read the production migrations table over IAP SSH"
  exit 1
fi
pending=()
for f in database/migrations/*.php; do
  name="$(basename "$f" .php)"
  grep -qxF "$name" <<<"$applied" || pending+=("$f")
done
if [ "${#pending[@]}" -eq 0 ]; then
  echo "  none: the deploy will not change the schema"
else
  pattern='DB::table|DB::statement|DB::update|DB::delete|->update\(|->delete\(|->change\(|dropColumn|renameColumn|Schema::rename|Schema::drop|->drop'
  for f in "${pending[@]}"; do
    echo "  $f"
    # Only the up() method runs on deploy.
    hits="$(awk '/function up\(/{on=1} /function down\(/{on=0} on' "$f" | grep -nE "$pattern")"
    if [ -n "$hits" ]; then
      echo "    FLAG: changes existing data or schema in up(), review before deploying:"
      printf '%s\n' "$hits" | sed 's/^/      /'
    else
      echo "    additive (no data-changing code in up())"
    fi
  done
fi

echo "==> Result"
if [ "$blocking" -ne 0 ]; then echo "  NOT READY: fix the BLOCKING items above"; exit 1; fi
echo "  READY: deploy/cloudrun-deploy.sh will back up the database before running migrations"
