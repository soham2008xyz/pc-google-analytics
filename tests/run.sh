#!/usr/bin/env bash
#
# Installs WordPress in a temporary folder, runs the PHPUnit tests in
# tests/phpunit, then tests the plugin over HTTP.
#
# Usage: tests/run.sh 7.2     (uses the newest 7.2.x release)
#        tests/run.sh nightly (uses the current development version)
#        tests/run.sh 7.2 --filter test_paths
#                             (runs only the PHPUnit tests that match, and
#                             skips the HTTP and browser tests)
#
# Needs php (with mysqli), wp (WP-CLI), curl and a MySQL or MariaDB server.
# Run "composer install" first.
# DROPS AND RECREATES the database named in DB_NAME.
#
# Settings: DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, PORT.
# WP_CACHE names a folder that keeps the WordPress downloads for the next run.
# BROWSER=1 also runs tests/browser.js, which needs Playwright.
# KEEP=1 keeps the temporary folder and the database, which are deleted at the
# end otherwise.

set -uo pipefail

usage='Usage: tests/run.sh WORDPRESS_BRANCH [--filter PATTERN]'
branch=${1:?$usage}
filter=
if [ $# -gt 1 ]; then
	[ $# -eq 3 ] && [ "$2" = --filter ] && [ -n "$3" ] || { echo "$usage" >&2; exit 1; }
	filter=$3
fi
export DB_HOST=${DB_HOST:-127.0.0.1} DB_USER=${DB_USER:-root} DB_PASSWORD=${DB_PASSWORD:-root} DB_NAME=${DB_NAME:-pcga_test}
port=${PORT:-8765}
url=http://127.0.0.1:$port
plugin=$(cd "$(dirname "$0")/.." && pwd)
work=$(mktemp -d) || exit
cache=${WP_CACHE:-$work/cache}
site=$work/site
export NO_PROXY=127.0.0.1 no_proxy=127.0.0.1
failures=0
server=
database=

# Runs however the script ends, and doesn't change its exit code. Leaves the
# database alone if the script stopped before creating it.
cleanup() {
	[ -z "$server" ] || { kill "$server"; wait "$server"; } 2>/dev/null
	if [ "${KEEP:-}" = 1 ]; then
		echo "Kept $work${database:+ and the database $database}"
		return
	fi
	rm -rf "$work"
	[ -z "$database" ] || php -r '
		mysqli_report( MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT );
		$db = new mysqli( getenv( "DB_HOST" ), getenv( "DB_USER" ), getenv( "DB_PASSWORD" ) );
		$db->query( "DROP DATABASE IF EXISTS `" . str_replace( "`", "``", getenv( "DB_NAME" ) ) . "`" );
	' || echo "WARNING: could not drop the database $database" >&2
}
trap cleanup EXIT

die() { echo "ERROR: $1" >&2; exit 1; }
ok() { echo "  ok   $1"; }
bad() { echo "  FAIL $1"; failures=$((failures + 1)); }
has() { if grep -q -- "$3" <<<"$2"; then ok "$1"; else bad "$1"; fi; }
hasnt() { if grep -q -- "$3" <<<"$2"; then bad "$1"; else ok "$1"; fi; }
# Gives up on a download that stays below 250 KB/s for 20 seconds, and tries
# again. A slow download once held up a CI job until it timed out. Saves to a
# file, since a retry in the middle of a pipe would corrupt the data.
download() { curl -fsS --connect-timeout 10 --speed-limit 250000 --speed-time 20 --retry 4 --retry-all-errors -o "$2" "$1"; }
# Prints the path of a download in the cache, fetching it only when missing.
cached() {
	[ -f "$cache/$2" ] || { mkdir -p "$cache" && download "$1" "$work/$2" && mv "$work/$2" "$cache/$2"; } || return
	echo "$cache/$2"
}
site_wp() { wp --allow-root --path="$site" "$@"; }

[ -x "$plugin/vendor/bin/phpunit" ] || die 'run "composer install" first'

for command in php wp curl; do command -v "$command" >/dev/null || die "$command is not installed"; done

while IFS= read -r file; do
	php -d display_errors=1 -d error_reporting=-1 -l "$file" | grep -v '^No syntax errors' && bad "syntax: $file"
done < <(find "$plugin" -name '*.php' -not -path '*/node_modules/*' -not -path '*/vendor/*')

# Set up the site.
if [ "$branch" = nightly ]; then
	# GitHub's copy of the built development version. It changes daily, so
	# WP_CACHE must not keep it.
	version=nightly
	cache=$work/cache
	source=https://codeload.github.com/WordPress/WordPress/tar.gz/refs/heads/master
	library=heads/trunk
else
	download https://api.wordpress.org/core/stable-check/1.0/ "$work/versions.json" || die 'WordPress version list download failed'
	version=$(grep -oE "\"${branch//./\\.}(\.[0-9]+)?\"" "$work/versions.json" | tr -d '"' | sort -V | tail -1)
	[ -n "$version" ] || die "no WordPress release found for $branch"
	source=https://downloads.wordpress.org/release/wordpress-$version.tar.gz
	# The test library's tags always have three numbers: 7.2 is 7.2.0.
	library=tags/$version
	[[ $version == *.*.* ]] || library=$library.0
fi
echo "WordPress $version, PHP $(php -r 'echo PHP_VERSION;')"

mkdir "$site"
archive=$(cached "$source" "wordpress-$version.tar.gz") && tar xzf "$archive" -C "$site" --strip-components=1 || die 'WordPress download failed'

# WordPress's test library.
mkdir "$work/library"
archive=$(cached "https://codeload.github.com/WordPress/wordpress-develop/tar.gz/refs/$library" "library-${library#*/}.tar.gz") && tar xzf "$archive" -C "$work/library" --strip-components=3 --wildcards '*/tests/phpunit/includes' '*/tests/phpunit/data' || die 'WordPress test library download failed'

php -r '
	mysqli_report( MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT );
	$db   = new mysqli( getenv( "DB_HOST" ), getenv( "DB_USER" ), getenv( "DB_PASSWORD" ) );
	$name = "`" . str_replace( "`", "``", getenv( "DB_NAME" ) ) . "`";
	$db->query( "DROP DATABASE IF EXISTS $name" );
	$db->query( "CREATE DATABASE $name" );
' || die 'database setup failed'
database=$DB_NAME
site_wp config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASSWORD" --dbhost="$DB_HOST" --skip-check --extra-php >/dev/null <<'PHP' || die 'wp-config.php setup failed'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISABLE_WP_CRON', true );
define( 'SCRIPT_DEBUG', (bool) getenv( 'BROWSER' ) );
PHP
site_wp core install --url="$url" --title=Test --admin_user=admin --admin_password=pw --admin_email=admin@example.org --skip-email >/dev/null || die 'WordPress install failed'
site_wp user create editor editor@example.org --role=editor --user_pass=pw >/dev/null || die 'user setup failed'
mkdir -p "$site/wp-content/mu-plugins" "$site/wp-content/plugins/pc-google-analytics"
cp -r "$plugin"/*.php "$plugin/includes" "$plugin/assets" "$plugin/lang" "$site/wp-content/plugins/pc-google-analytics/"

# PHPUnit runs before log-diagnostics.php is in place: some of its tests cause
# notices on purpose.
( cd "$plugin" && WP_TESTS_DIR=$work/library WP_CORE_DIR=$site vendor/bin/phpunit --do-not-cache-result ${filter:+--fail-on-empty-test-suite --filter "$filter"} ) || bad 'PHPUnit'
( cd "$plugin" && WP_MULTISITE=1 WP_TESTS_DIR=$work/library WP_CORE_DIR=$site vendor/bin/phpunit --do-not-cache-result ${filter:+--fail-on-empty-test-suite --filter "$filter"} ) || bad 'PHPUnit on multisite'

if [ -n "$filter" ]; then
	echo "$failures failed (HTTP and browser tests skipped)"
	[ "$failures" -eq 0 ]
	exit
fi

cp "$plugin/tests/log-diagnostics.php" "$site/wp-content/mu-plugins/"
log=$site/wp-content/diagnostics.log
: >"$log"

PHP_CLI_SERVER_WORKERS=3 php -d error_reporting=-1 -d display_errors=0 -S "127.0.0.1:$port" -t "$site" >"$work/server.log" 2>&1 &
server=$!
curl -fsS --retry 10 --retry-connrefused --retry-delay 1 -o /dev/null "$url/wp-login.php" 2>/dev/null || die 'web server did not start'

login() { curl -s -o /dev/null -c "$work/$1" -b 'wordpress_test_cookie=WP%20Cookie%20check' -d "log=$1&pwd=pw&wp-submit=1&testcookie=1" "$url/wp-login.php"; }
as() { local user=$1; shift; curl -s -L -b "$work/$user" -c "$work/$user" "$@"; }
settings="$url/wp-admin/options-general.php?page=pc_google_analytics_settings"
save() {
	local nonce
	nonce=$(as admin "$settings" | sed -n 's/.*name="_wpnonce" value="\([^"]*\)".*/\1/p' | head -1)
	as admin -d "option_page=pc_google_analytics_settings&action=update&tab=&_wpnonce=$nonce&_wp_http_referer=/wp-admin/options-general.php?page=pc_google_analytics_settings&$1" "$url/wp-admin/options.php"
}
login admin
login editor

# Activation.
link=$(as admin "$url/wp-admin/plugins.php" | grep -oE 'plugins\.php\?action=activate[^"]*pc-google-analytics\.php[^"]*' | head -1 | sed 's/&amp;/\&/g')
page=$(as admin "$url/wp-admin/$link")
has 'activates' "$page" 'action=deactivate[^"]*pc-google'
hasnt 'no output on activation' "$page" 'unexpected output'
has 'settings link' "$page" 'page=pc_google_analytics_settings'

# Settings and tag.
hasnt 'no tag without an ID' "$(curl -s "$url/")" googletagmanager
page=$(as admin "$settings")
has 'settings page shows fields' "$page" 'Exclude Users From Tracking'
has 'settings page is complete' "$page" '</html>'
has 'unknown tab opens the first one' "$(as admin "$settings&tab=bogus")" 'name="pcga_google_analytics_id"'
has 'list as the tab opens the first one' "$(as admin "$settings&tab%5B%5D=x")" 'name="pcga_google_analytics_id"'
page=$(save 'pcga_google_analytics_id=+g-abc123+')
has 'settings saved' "$page" 'ettings saved'
has 'ID is cleaned up' "$page" 'value="G-ABC123"'
page=$(curl -s "$url/")
has 'tag shown to visitors' "$page" 'gtag/js?id=G-ABC123'
has 'front page is complete' "$page" '</html>'
page=$(save 'pcga_google_analytics_id=UA-1-1')
has 'UA- ID refused' "$page" 'not saved'
has 'earlier ID kept' "$page" 'value="G-ABC123"'
save 'pcga_google_analytics_id=G-ABC123&pcga_exclude_users[]=editor' >/dev/null
hasnt 'excluded role not tracked' "$(as editor "$url/")" googletagmanager
has 'other role tracked' "$(as admin "$url/")" googletagmanager
save 'pcga_google_analytics_id=G-ABC123&pcga_disable_tracking=on' >/dev/null
hasnt 'tracking can be turned off' "$(curl -s "$url/")" googletagmanager
save 'pcga_google_analytics_id=GT-ABC123' >/dev/null
has 'GT- ID works' "$(curl -s "$url/")" 'id=GT-ABC123'
hasnt 'no consent commands by default' "$(curl -s "$url/")" "'consent'"
save 'pcga_google_analytics_id=G-ABC123&pcga_wait_for_consent=on' >/dev/null
has 'consent denied when set to wait' "$(curl -s "$url/")" "gtag('consent', 'default'"
has 'privacy policy text suggested' "$(as admin "$url/wp-admin/options-privacy.php?tab=policyguide")" 'names start with _ga'
site_wp option update pcga_google_analytics_id UA-1-1 >/dev/null
has 'warning for a stored UA- ID' "$(as admin "$url/wp-admin/index.php")" 'not tracking visits'
hasnt 'no tag for a stored UA- ID' "$(curl -s "$url/")" googletagmanager

# Load a few more pages, and a user with no role, to catch notices.
for path in wp-admin/post-new.php wp-admin/users.php '?feed=rss2' '?rest_route=/'; do as admin -o /dev/null "$url/$path"; done
site_wp user set-role editor '' >/dev/null 2>&1
as editor -o /dev/null "$url/"

output=$(site_wp eval-file "$plugin/tests/stored-values.php" 2>&1) && ok 'odd stored values' || { bad 'odd stored values:'; echo "$output"; }

if [ -n "${BROWSER:-}" ]; then
	site_wp option update pcga_google_analytics_id '' >/dev/null
	site_wp option update pcga_wait_for_consent '' >/dev/null
	cp "$plugin/tests/extra-fields.php" "$site/wp-content/mu-plugins/"
	node "$plugin/tests/browser.js" "$url" || failures=$((failures + 1))
fi

site_wp plugin deactivate pc-google-analytics >/dev/null
has 'uninstalls' "$(site_wp plugin uninstall pc-google-analytics 2>&1)" 'Success'

if notices=$(grep -iE 'pc-google|pc_google|pcga|^FATAL' "$log" | sort | uniq -c); then
	bad 'PHP or WordPress notices from the plugin:'
	echo "$notices"
else
	ok 'no PHP or WordPress notices from the plugin'
fi

echo "$failures failed"
[ "$failures" -eq 0 ]
