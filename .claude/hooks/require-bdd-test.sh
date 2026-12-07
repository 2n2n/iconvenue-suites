#!/usr/bin/env bash
# Stop hook — Definition of Done gate (.claude/rules/definition-of-done.md).
# Blocks ending a turn ONCE when app/, routes/ or resources/views/ have uncommitted
# changes whose module has no matching tests/Browser/ change. stop_hook_active=true
# (Claude already answered the block, e.g. by stating an exemption) lets the turn end,
# so it never loops.
#
# Module matching: each changed controller, request, service, action, model or view
# folder maps to a module (BookingController -> booking, views/admin/bookings -> booking).
# The module is covered when a changed tests/Browser/ path mentions it, or when a
# tests/Browser/ module folder name is part of it (addon covers venueaddon). Files with
# no clear module (routes, middleware, layouts) are covered by any tests/Browser/ change.
#
# Limitation: compares the working tree with HEAD, so committed work is not checked.

input="$(cat)"

if printf '%s' "$input" | grep -Eq '"stop_hook_active"[[:space:]]*:[[:space:]]*true'; then
  exit 0
fi

cd "${CLAUDE_PROJECT_DIR:-$(git rev-parse --show-toplevel 2>/dev/null)}" 2>/dev/null || exit 0
git rev-parse --is-inside-work-tree >/dev/null 2>&1 || exit 0

changed="$(git status --porcelain --untracked-files=all | sed -E 's/^.{3}//; s/^.* -> //')"

feature_changes="$(printf '%s\n' "$changed" | grep -E '^(app/|routes/|resources/views/)' || true)"
[ -z "$feature_changes" ] && exit 0

bdd_changes="$(printf '%s\n' "$changed" | grep -E '^tests/Browser/' || true)"

# Lowercase, keep letters and digits only, drop a trailing plural "s".
normalize() {
  printf '%s' "$1" | tr '[:upper:]' '[:lower:]' | tr -cd 'a-z0-9' | sed -E 's/s$//'
}

# Module of one changed file, or empty when it has no clear module.
module_of() {
  local name
  name="$(printf '%s' "$1" | sed -nE \
    -e 's#^app/Http/Controllers/(Admin/)?([A-Za-z0-9]+)Controller\.php$#\2#p' \
    -e 's#^app/(Http/Requests|Services|Actions|Data|Events|Listeners|Exceptions)/([A-Za-z0-9]+)/.*#\2#p' \
    -e 's#^app/Models/([A-Za-z0-9]+)\.php$#\1#p' \
    -e 's#^resources/views/(layouts|components|partials|emails|vendor)/.*##p' \
    -e 's#^resources/views/admin/([A-Za-z0-9_-]+)/.*#\1#p' \
    -e 's#^resources/views/admin/([A-Za-z0-9_-]+)\.blade\.php$#\1#p' \
    -e 's#^resources/views/([A-Za-z0-9_-]+)/.*#\1#p' | head -1)"
  normalize "$name"
}

# Normalized test paths, and the module folder names under tests/Browser/ and features/.
test_paths="$(printf '%s\n' "$bdd_changes" | while IFS= read -r p; do [ -n "$p" ] && normalize "$p" && echo; done)"
test_modules="$(printf '%s\n' "$bdd_changes" \
  | sed -nE -e 's#^tests/Browser/features/([^/]+)/.*#\1#p' -e 's#^tests/Browser/([^/]+)/.*#\1#p' \
  | grep -Evi '^(pages|features|screenshots|console|source)$' \
  | while IFS= read -r m; do normalize "$m"; echo; done | sort -u)"

covered() {
  local key="$1" m
  [ -n "$bdd_changes" ] || return 1
  [ -z "$key" ] && return 0
  printf '%s\n' "$test_paths" | grep -q "$key" && return 0
  for m in $test_modules; do
    case "$key" in *"$m"*) return 0 ;; esac
  done
  return 1
}

missing=""
while IFS= read -r f; do
  [ -z "$f" ] && continue
  key="$(module_of "$f")"
  if ! covered "$key"; then
    label="${key:-$f}"
    case " $missing " in *" $label "*) ;; *) missing="$missing $label" ;; esac
  fi
done <<EOF
$feature_changes
EOF

if [ -n "$missing" ]; then
  files="$(printf '%s' "$feature_changes" | head -10 | tr '\n' ' ')"
  cat <<JSON
{"decision":"block","reason":"Definition of Done: no BDD test change covers:${missing}. Changed files: ${files}. Delegate to the bdd-qa-tester agent to add the .feature + Dusk test for each and run them, or state why this change is exempt (refactor with no behaviour change / infra / config) and record the exemption in the docs decision entry."}
JSON
fi

exit 0
