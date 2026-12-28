#!/usr/bin/env bash
#
# Builds dist/pc-google-analytics-<version>.zip, ready to install in WordPress.
# Takes the files as they are now, including changes you haven't committed.
#
# Usage: npm run zip     (minifies assets/js first)

set -euo pipefail

cd "$(dirname "$0")/.."
slug=pc-google-analytics
# Only these go in the zip. Add any new file or folder the plugin needs.
files=(assets includes lang index.php "$slug.php" composer.json LICENSE readme.txt changelog.txt icon-128x128.png screenshot-1.png)

die() { echo "ERROR: $1" >&2; exit 1; }

command -v zip >/dev/null || die 'zip is not installed'
version=$(sed -n 's/^ \* Version: *\([0-9][0-9A-Za-z.-]*\).*/\1/p' "$slug.php")
[ -n "$version" ] || die "no version found in $slug.php"

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
mkdir "$work/$slug"
cp -R "${files[@]}" "$work/$slug/"

# zip adds to a file that exists, so remove the old one.
zip=$PWD/dist/$slug-$version.zip
mkdir -p dist
rm -f "$zip"
( cd "$work" && zip -qrX "$zip" "$slug" -x '*/.*' )
echo "Built dist/$slug-$version.zip"
