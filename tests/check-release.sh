#!/usr/bin/env bash
#
# Tests bin/check-release.sh on copies of the plugin, each with one change.
#
# Usage: tests/check-release.sh     (first run npm ci)

set -euo pipefail

root=$(cd "$(dirname "$0")/.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
version=$(sed -n 's/^ \* Version: *//p' "$root/pc-google-analytics.php")
failed=0

# check <name> <expected text, or "pass"> <tag> [command that changes the copy]
check() {
	local name=$1 expected=$2 tag=$3 output result=0
	shift 3
	rm -rf "$work/copy"
	mkdir "$work/copy"
	cd "$work/copy"
	cp -R "$root"/{assets,bin,Gruntfile.js,package.json,composer.json,pc-google-analytics.php,readme.txt,changelog.txt} .
	ln -s "$root/node_modules" node_modules
	[ $# = 0 ] || "$@"
	output=$(bin/check-release.sh "$tag" 2>&1) || result=$?
	if [ "$expected" = pass ] && [ "$result" = 0 ]; then
		echo "ok: $name"
	elif [ "$expected" != pass ] && [ "$result" = 1 ] && [[ $output == *"$expected"* ]]; then
		echo "ok: $name"
	else
		printf 'FAILED: %s (exit code %s)\n%s\n' "$name" "$result" "$output"
		failed=1
	fi
}

composer_version() {
	node -e 'const fs = require("fs"), data = JSON.parse(fs.readFileSync("composer.json"));
		data.version = process.argv[1]; fs.writeFileSync("composer.json", JSON.stringify(data));' "$@"
}
empty_changelog_entry() { printf '2026.01.01 - version %s\n\n2025.01.01 - version 0.1\n * Old\n' "$version" > changelog.txt; }
# Replaces the changelog in readme.txt, if it has one, with one that lists only this version.
readme_changelog() {
	sed -i.bak '/^== Changelog ==$/,$d' readme.txt
	[ -z "$1" ] || printf '== Changelog ==\n\n= %s =\n\n* Change\n' "$1" >> readme.txt
}
new_script() { echo 'window.pcga = 1;' > assets/js/new.js; }

check 'no tag' pass ''
check 'matching tag' pass "$version"
check 'composer.json without a version' pass "$version" composer_version
check 'other tag' 'tag is 9.9.9' 9.9.9
check 'tag with a v' "tag is v$version" "v$version"
check 'other header version' 'instance() call has' '' sed -i.bak 's/^ \* Version: .*/ * Version: 9.9.9/' pc-google-analytics.php
check 'no header version' 'no version' '' sed -i.bak '/^ \* Version:/d' pc-google-analytics.php
check 'other instance() version' 'instance() call has 9.9.9' '' sed -i.bak "s/__FILE__, '[^']*'/__FILE__, '9.9.9'/" pc-google-analytics.php
check 'other stable tag' 'readme.txt has 9.9.9' '' sed -i.bak 's/^Stable tag: .*/Stable tag: 9.9.9/' readme.txt
check 'no stable tag' 'readme.txt has nothing' '' sed -i.bak '/^Stable tag:/d' readme.txt
check 'other composer.json version' 'composer.json has 9.9.9' '' composer_version 9.9.9
check 'no changelog entry' 'changelog.txt has no entry' '' sed -i.bak "s/ - version $version\$/ - version ${version}0/" changelog.txt
check 'empty changelog entry' 'changelog.txt has no entry' '' empty_changelog_entry
check 'readme.txt without a changelog' pass '' readme_changelog ''
check 'readme.txt changelog entry' pass '' readme_changelog "$version"
check 'no readme.txt changelog entry' 'readme.txt changelog has no entry' '' readme_changelog "${version}0"
check 'stale settings.min.js' 'out of date' '' sed -i.bak '1s/^/window.pcga = 1;/' assets/js/settings.js
check 'edited settings.min.js' 'out of date' '' sed -i.bak '1s/^/window.pcga = 1;/' assets/js/settings.min.js
check 'script with no minified file' 'out of date' '' new_script
check 'broken script' 'grunt failed' '' sed -i.bak '1s/^/(((/' assets/js/settings.js

exit "$failed"
