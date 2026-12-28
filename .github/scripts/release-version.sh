#!/usr/bin/env bash
# What a merge into main releases, from the labels of the pull requests merged into dev since the last release, as gllHub
# does: breaking → MAJOR, feature → MINOR, fix → PATCH, chore alone → no release. The first release is 1.0.0.
# Writes the notes in the file given, and prints the version, or nothing when there is no release.
# Usage: release-version.sh <notes file>   Needs the full history with its tags, gh and jq.
set -euo pipefail
file=$1 notes=$(mktemp -d); trap 'rm -rf "$notes"' EXIT
touch "$notes"/{breaking,feature,fix,chore,upgrade}.md

last=$(git tag --list --merged HEAD 'v[0-9]*.[0-9]*.[0-9]*' | sort -V | tail -n 1)
for number in $(git log --format=%s "${last:+$last..}HEAD" | sed -n 's/^Merge pull request #\([0-9]*\) from .*/\1/p' | sort -nu); do
  pr=$(gh pr view "$number" --json number,title,url,labels,body,baseRefName)
  [ "$(jq -r .baseRefName <<<"$pr")" = dev ] || continue # dev → main carries no change of its own
  kind=$(jq -r '[.labels[].name | select(IN("breaking", "feature", "fix", "chore"))][0] // "chore"' <<<"$pr")
  jq -r '"- \(.title) ([#\(.number)](\(.url)))"' <<<"$pr" >> "$notes/$kind.md"
  # The "Upgrade notes" section of its description, with the headings below it; comments and blank lines left out.
  upgrade=$(jq -r '.body // ""' <<<"$pr" | tr -d '\r' |
    awk '/^```/ {code = !code}
      {level = !code && match($0, /^#+[[:space:]]/) ? RLENGTH : 0}
      level && level <= on {on = 0}
      level && /^#+[[:space:]]+Upgrade notes/ {on = level; next}
      on' |
    sed -e 's/<!--.*-->//' -e '/<!--/,/-->/d' | sed '/^[[:space:]]*$/d')
  if [ -n "$upgrade" ]; then
    { jq -r '"### \(.title) ([#\(.number)](\(.url)))"' <<<"$pr"; echo; echo "$upgrade"; echo; } >> "$notes/upgrade.md"
  fi
done

section() { if [ -s "$notes/$1.md" ]; then printf '## %s\n\n' "$2"; cat "$notes/$1.md"; echo; fi; }
{
  section breaking "Breaking changes"
  section upgrade "Upgrade notes"
  section feature "Features"
  section fix "Fixes"
  section chore "Other changes"
} > "$file"

if [ -z "$last" ]; then echo 1.0.0; exit; fi
IFS=. read -r major minor patch <<<"${last#v}"
if [ -s "$notes/breaking.md" ]; then echo "$((major + 1)).0.0"
elif [ -s "$notes/feature.md" ]; then echo "$major.$((minor + 1)).0"
elif [ -s "$notes/fix.md" ]; then echo "$major.$minor.$((patch + 1))"; fi
