#!/usr/bin/env bash
# Publishes one package in the repository Packagist reads: one commit per release, on top of the release before, with the
# files of the folder and none of the history of this repository.
# Usage: release-package.sh <folder> <version> <repository>   Publishes what is committed, not what is on disk.
# Repeating a release that went well changes nothing. A version already published with other files is an error. One that comes
# late, after a newer one, only gets its tag: main stays on the newest.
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

versions=$({ git for-each-ref --format='%(refname:lstrip=4)' "refs/releases/$folder/tags/v*"; echo "$tag"; } | sort -V)
before=$(awk -v tag="$tag" '$0 == tag {print last; exit} {last = $0}' <<< "$versions")
export GIT_AUTHOR_NAME="gllHub packages" GIT_AUTHOR_EMAIL="41898282+github-actions[bot]@users.noreply.github.com"
export GIT_COMMITTER_NAME=$GIT_AUTHOR_NAME GIT_COMMITTER_EMAIL=$GIT_AUTHOR_EMAIL
commit=$(git commit-tree "$files" ${before:+-p "refs/releases/$folder/tags/$before^{commit}"} -m "Release $version")
to=("$commit:refs/tags/$tag")
if [ "$tag" = "$(tail -n 1 <<< "$versions")" ]; then to+=("$commit:refs/heads/main"); fi
# All or nothing; and without --force, so nothing published is ever overwritten.
git push --quiet --atomic "$repository" "${to[@]}"
echo "$folder $version: published."
