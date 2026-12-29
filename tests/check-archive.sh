#!/usr/bin/env bash
#
# Fails when "git archive", which GitHub and Composer installs use, holds
# different files from the plugin zip. Checks the last commit, not your
# uncommitted changes.
#
# Usage: tests/check-archive.sh     (needs git, zip and unzip)

set -euo pipefail

cd "$(dirname "$0")/.."
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

git clone -q . "$work/plugin"
cd "$work/plugin"
git archive --prefix=pc-google-analytics/ HEAD | tar t | grep -v '/$' | LC_ALL=C sort >"$work/archive"
bash bin/build-zip.sh >/dev/null
unzip -Z1 dist/*.zip | grep -v '/$' | LC_ALL=C sort >"$work/zip"

if ! diff -U0 --label 'plugin zip' "$work/zip" --label 'git archive' "$work/archive"; then
	echo 'The archive and the zip differ. Edit .gitattributes, or the file list in bin/build-zip.sh.' >&2
	exit 1
fi
echo "The archive and the zip hold the same $(wc -l <"$work/zip") files."
