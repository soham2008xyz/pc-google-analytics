#!/usr/bin/env bash
#
# Checks that the plugin is ready to release: every file has the same version,
# changelog.txt has an entry for it, as does readme.txt if it has a changelog,
# and the minified scripts are up to date.
# Writes the changelog entry to dist/release-notes.md.
#
# Usage: bin/check-release.sh [tag]     (first run npm ci)
#
# With a tag, also checks that it is the version. Rebuilds the minified scripts,
# so if they were out of date, commit them.

set -euo pipefail

cd "$(dirname "$0")/.."
tag=${1:-}
main=pc-google-analytics.php
failed=0

error() { echo "ERROR: $1" >&2; failed=1; }

version=$(sed -n 's/^ \* Version: *//p' "$main")
[ -n "$version" ] || { error "no version found in $main"; exit 1; }

# same <place> <version found there>
same() { [ "$2" = "$version" ] || error "$1 has ${2:-nothing}, but the header of $main has $version"; }

same "the instance() call" "$(sed -n "s/.*::instance( __FILE__, '\([^']*\)'.*/\1/p" "$main")"
same readme.txt "$(sed -n 's/^Stable tag: *//p' readme.txt)"
# Composer can take the version from the tag, so composer.json may leave it out.
composer=$(node -p 'JSON.parse(fs.readFileSync("composer.json")).version ?? ""')
[ -z "$composer" ] || same composer.json "$composer"
[ -z "$tag" ] || [ "$tag" = "$version" ] || error "the tag is $tag, but the header of $main has $version"

# The lines from "<date> - version <version>" to the next blank line.
notes=$(awk -v suffix=" - version $version" '
	found && !NF { exit }
	found { print }
	substr($0, length($0) - length(suffix) + 1) == suffix { found = 1 }' changelog.txt)
if [ -n "$notes" ]; then
	mkdir -p dist
	echo "$notes" > dist/release-notes.md
else
	error "changelog.txt has no entry for $version"
fi

if grep -qx '== Changelog ==' readme.txt && ! grep -qxF "= $version =" readme.txt; then
	error "the readme.txt changelog has no entry for $version"
fi

before=$(mktemp -d)
trap 'rm -rf "$before"' EXIT
cp -R assets/js "$before"
if ! node_modules/.bin/grunt; then
	error 'grunt failed (run npm ci first)'
elif ! diff -r "$before/js" assets/js >/dev/null; then
	error 'the minified scripts in assets/js were out of date; commit the rebuilt files'
fi

[ "$failed" = 0 ] || exit 1
echo "Version $version is ready to release"
