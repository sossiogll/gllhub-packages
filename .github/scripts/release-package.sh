#!/usr/bin/env bash
# Publishes one package in the repository Packagist reads: one commit per release, on top of the release before, with the
# files of the folder and none of the history of this repository.
# Usage: release-package.sh <folder> <version> <repository>   Publishes what is committed, not what is on disk.
# Repeating a release that went well changes nothing. A version already published with other files is an error.
set -euo pipefail
folder=$1 version=$2 repository=$3 tag="v$2"
fail() { echo "$folder $version: $1" >&2; exit 1; }

[[ $version =~ ^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$ ]] || fail "the version has to be X.Y.Z."
files=$(git rev-parse --verify --quiet "HEAD:$folder") || fail "the folder is not in this commit."
[ "$(git cat-file -t "$files")" = tree ] || fail "it is a file, not a folder."

# The references of the other repository, kept apart from those of this one.
git fetch --quiet --no-tags "$repository" "+refs/*:refs/releases/$folder/*"
published=$(git rev-parse --verify --quiet "refs/releases/$folder/tags/$tag^{tree}" || true)
if [ "$published" = "$files" ]; then echo "$folder $version: already published."; exit; fi
[ -z "$published" ] || fail "already published with other files. A published version does not change: release a new one."

before=$(git rev-parse --verify --quiet "refs/releases/$folder/heads/main" || true)
export GIT_AUTHOR_NAME="gllHub packages" GIT_AUTHOR_EMAIL="41898282+github-actions[bot]@users.noreply.github.com"
export GIT_COMMITTER_NAME=$GIT_AUTHOR_NAME GIT_COMMITTER_EMAIL=$GIT_AUTHOR_EMAIL
commit=$(git commit-tree "$files" ${before:+-p "$before"} -m "Release $version")
# Both or neither; and without --force, so nothing published is ever overwritten.
git push --quiet --atomic "$repository" "$commit:refs/heads/main" "$commit:refs/tags/$tag"
echo "$folder $version: published."
