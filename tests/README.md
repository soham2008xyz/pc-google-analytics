# Tests

`tests/run.sh 7.2` installs the newest WordPress 7.2.x in a temporary folder and tests the plugin on it:

1. **PHPUnit** (`tests/phpunit`): tests each class with WordPress's own test library, first on a single site, then on multisite.
2. **HTTP:** activates the plugin, saves settings, checks the tag and uninstalls. Any PHP or WordPress notice from the plugin is a failure.
3. **Browser** (`tests/browser.js`, only with `BROWSER=1`): checks the settings page scripts in Chromium.

You need PHP with `mysqli` and `gd`, WP-CLI, curl, and MySQL or MariaDB. Run `composer install` first. `docker compose -f tests/compose.yml up -d` starts MariaDB if you have Docker. The browser tests also need Playwright: run `npm ci --prefix tests`, then `tests/node_modules/.bin/playwright install chromium`.

The script **drops and recreates** the database named in `DB_NAME` (`pcga_test` by default). It logs in with `DB_HOST`, `DB_USER` and `DB_PASSWORD`, which default to `127.0.0.1`, `root` and `root`.

To run only some of the PHPUnit tests, add `--filter` and a class or method name, such as `tests/run.sh 7.2 --filter test_paths`. This skips the HTTP and browser tests.

Set `WP_CACHE` to a folder to keep the WordPress downloads there and reuse them on the next run.

`tests/run.sh nightly` tests the current development version of WordPress.

The script deletes its temporary folder and the database when it ends, even after a failure. Set `KEEP=1` to keep both for debugging. It then prints where they are.

## Versions

GitHub Actions tests every WordPress and PHP pair in `tests/versions.json`. Each job takes one PHP version and up to five WordPress versions. The list holds every pair WordPress supports, from the plugin's minimum versions up. `php tests/check-versions.php` compares it with WordPress's own list, and fails on GitHub when they differ. To fix that, edit `tests/versions.json`.

Every run also tests the WordPress nightly build on the newest PHP version. A failure there is only a warning on pushes and pull requests.

The tests also run every Monday, and you can start them by hand from the Actions tab. When the Monday run fails, on the nightly build too, it opens an issue titled "Weekly test run failed", or comments on the one still open. Close it once fixed. GitHub turns off the schedule after 60 days with no activity in the repository; turn it back on from the Actions tab.

Changes to only documentation, screenshots or build tools don't start the tests. `paths-ignore` in `.github/workflows/tests.yml` lists those files.

## Archive

Composer installs GitHub's archive of the repository. `tests/check-archive.sh` checks that the archive of your last commit holds the same files as the plugin zip. It needs `zip` and `unzip`, and runs on GitHub for every push.
