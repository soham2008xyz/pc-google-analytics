#!/usr/bin/env bash
#
# Checks that lang/pc-google-analytics.pot lists the same strings as the code.
# Ignores their order, comments and the file header.
#
# Usage: tests/check-template.sh
#        tests/check-template.sh --update     (rebuilds the template)
#
# Needs wp (WP-CLI).

set -euo pipefail

cd "$(dirname "$0")/.."
template=lang/pc-google-analytics.pot

# Leaves out line numbers, which would go out of date with most code changes.
build() {
	wp --allow-root i18n make-pot . "$1" --slug=pc-google-analytics --exclude=tests,dist --no-location \
		--headers='{"Report-Msgid-Bugs-To":"https://github.com/soham2008xyz/pc-google-analytics/issues"}'
}
# Prints each entry on one line, without comments or the header entry.
strings() {
	grep -v '^#' "$1" | awk 'BEGIN { RS = ""; FS = "\n"; OFS = " " } $1 == "msgid \"\"" && $2 == "msgstr \"\"" { next } { $1 = $1; print }' | LC_ALL=C sort
}

if [ "${1:-}" = --update ]; then
	build "$template"
	exit
fi

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
build "$work/new.pot" >/dev/null
strings "$template" >"$work/old"
strings "$work/new.pot" >"$work/new"
[ -s "$work/new" ] || { echo 'ERROR: found no strings in the code' >&2; exit 1; }

if ! diff "$work/old" "$work/new"; then
	echo "$template is out of date (< only in the template, > only in the code)." >&2
	echo 'Run "tests/check-template.sh --update" and commit the result.' >&2
	exit 1
fi
echo "$template is up to date."
