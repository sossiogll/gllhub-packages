#!/usr/bin/env bash
# Whether the packages, all at the version about to be released, can be installed together as Composer will see them.
# Usage: check-release.sh <version> <folder of the contracts>   Needs composer and jq. Prints only why not.
set -euo pipefail
version=$1
[[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "The version has to be X.Y.Z." >&2; exit 1; }
contracts=$(cd "$2" && pwd)
contract=$(sed -n "s/.*const VERSION = '\(.*\)';.*/\1/p" "$contracts/src/Contracts.php")
[ -n "$contract" ] || { echo "The version of the contracts is not where it was." >&2; exit 1; }

latest=$(git tag --list 'v[0-9]*.[0-9]*.[0-9]*' | sort -V | tail -n 1)
if [ "$(printf '%s\n' "$latest" "v$version" | sort -V | tail -n 1)" != "v$version" ] || [ "$latest" = "v$version" ]; then
  echo "$version does not come after ${latest#v}, the last one released." >&2; exit 1
fi

trial=$(mktemp -d); trap 'rm -rf "$trial"' EXIT
jq -n --arg version "$version" --arg contract "$contract" --arg contracts "$contracts" --arg here "$PWD" '
  [inputs | {name, folder: (input_filename | split("/")[-2])}] as $packages | {
    repositories: ([{type: "path", url: $contracts, options: {versions: {"gllhub/contracts": $contract}}}]
      + ($packages | map({type: "path", url: "\($here)/\(.folder)", options: {versions: {(.name): $version}}}))),
    require: ($packages | map({(.name): $version}) | add)
  }' ./*/composer.json > "$trial/composer.json"
composer update --working-dir="$trial" --dry-run --no-interaction --no-progress --quiet || {
  # Said again aloud: with --quiet Composer keeps the reason to itself.
  composer update --working-dir="$trial" --dry-run --no-interaction --no-progress; exit 1; }
