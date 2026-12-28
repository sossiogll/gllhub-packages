#!/usr/bin/env bash
# release-package.sh against repositories made here. Usage: test-release-package.sh
set -euo pipefail
finish() { [ "$1" = 0 ] || cat "$work/said"; rm -rf "$work"; exit "$1"; }
script=$(cd "$(dirname "$0")" && pwd)/release-package.sh
work=$(mktemp -d); trap 'finish $?' EXIT
export GIT_CONFIG_GLOBAL=/dev/null GIT_CONFIG_NOSYSTEM=1
git init --quiet --bare "$work/public"; git init --quiet "$work/all"; cd "$work/all"
git config user.name Someone; git config user.email someone@example.test

commit() { mkdir -p films/src songs; echo "$1" > films/src/a.php; echo x > songs/b; git add -A; git commit --quiet -m "$1"; }
release() { "$script" films "$1" "$work/public" > "$work/said" 2>&1; }
public() { git -C "$work/public" "$@"; }
check() { if [ "$2" = "$3" ]; then echo "ok   $1"; else echo "FAIL $1: «$2» is not «$3»"; exit 1; fi; }
refused() { if release "$2"; then echo "FAIL $1: it was accepted"; exit 1; fi; check "$1" "$(grep -c "$3" "$work/said")" 1; }

commit one; commit two; release 0.1.0
check "only the files of the folder" "$(public ls-tree -r --name-only v0.1.0)" src/a.php
check "without the history" "$(public rev-list --count main)" 1
check "without its authors" "$(public log --format='%ae %ce' --all | grep -c someone || true)" 0
check "main is the release" "$(public rev-parse main)" "$(public rev-parse 'v0.1.0^{commit}')"

first=$(public rev-parse main); release 0.1.0
check "repeating changes nothing" "$(public rev-parse main)" "$first"

echo local > films/src/a.php
release 0.1.0; check "what is not committed does not count" "$(public rev-parse main)" "$first"

commit three; refused "a published version does not change" 0.1.0 "already published with other files"
check "and nothing moved" "$(public rev-parse main v0.1.0)" "$first"$'\n'"$first"

release 0.2.0
check "the next one is on top" "$(public rev-parse main^)" "$first"
check "one commit each" "$(public rev-list --count main)" 2
check "with its files" "$(public show v0.2.0:src/a.php)" three
release 0.3.0; check "an unchanged package gets the version too" "$(public rev-parse 'v0.3.0^{tree}')" "$(public rev-parse 'v0.2.0^{tree}')"

if "$script" films/src/a.php 1.0.0 "$work/public" 2> /dev/null; then echo "FAIL a file is not a folder"; exit 1; fi
main=$(public rev-parse main)
commit four; release 0.2.1
check "one that comes late gets its tag" "$(public show v0.2.1:src/a.php)" four
check "after the version before it" "$(public rev-parse v0.2.1^)" "$(public rev-parse 'v0.2.0^{commit}')"
check "and main stays on the newest" "$(public rev-parse main)" "$main"
release 0.10.0; check "0.10 is newer than 0.3" "$(public rev-parse main^)" "$main"

for wrong in 1 v1.0.0 1.0.0-beta 01.0.0 "1.0.0;id"; do refused "«$wrong» is not a version" "$wrong" "has to be X.Y.Z"; done
if "$script" nothing 1.0.0 "$work/public" 2> /dev/null; then echo "FAIL a folder that is not there"; exit 1; fi
if "$script" films 1.0.0 "$work/nowhere" 2> /dev/null; then echo "FAIL a repository that does not answer"; exit 1; fi
check "nothing else was published" "$(public tag | tr '\n' ' ')" "v0.1.0 v0.10.0 v0.2.0 v0.2.1 v0.3.0 "
