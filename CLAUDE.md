# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

A small WordPress plugin that prints the Google tag in `wp_head`. It supports WordPress 5.9+ and PHP 7.4+, so don't use newer PHP syntax or WordPress functions. It is a maintained fork, installed from GitHub releases or Composer, not from WordPress.org.

## Commands

```sh
composer install          # PHPUnit and PHPCS; needed before tests/run.sh
tests/run.sh 7.2          # all PHPUnit and HTTP tests on the newest WordPress 7.2.x
npm ci && npx grunt       # rebuild assets/js/settings.min.js after editing settings.js; commit both
vendor/bin/phpcs          # PHP coding standard (phpcs.xml.dist)
npm run lint              # Oxlint (.oxlintrc.json); needs npm ci
tests/check-template.sh --update   # rebuild lang/*.pot after changing a translatable string; commit it
php tests/check-versions.php   # compare tests/versions.json with WordPress's supported versions
```

CI runs both linters (`.github/workflows/lint.yml`), and `tests/run.sh` runs `php -l` on every PHP file. `phpcs.xml.dist` turns off the sniffs that older code fails, and says how to shrink that list. Don't run `phpcbf` on whole files as part of other work.

`tests/run.sh` needs WP-CLI and MySQL or MariaDB at `127.0.0.1` (`root`/`root`). `docker compose -f tests/compose.yml up -d` starts one. It **drops and recreates** the database `DB_NAME` (default `pcga_test`). Useful variables:

- `WP_CACHE=<folder>` keeps the WordPress downloads for later runs.
- `BROWSER=1` adds the Playwright tests (first run `npm ci --prefix tests` and `tests/node_modules/.bin/playwright install chromium`).
- `KEEP=1` keeps the work folder and the database, which are deleted at the end otherwise.
- To run several at once, give each its own `DB_NAME` and `PORT`.

### Run a single test

```sh
WP_CACHE=/tmp/wordpress tests/run.sh 7.2 --filter test_prints_the_google_tag
```

This skips the HTTP and browser tests. The filter takes a class (`Test_Tag`) or method name. PHPUnit doesn't run on its own, as it needs the WordPress that `tests/run.sh` sets up.

## Architecture

- `pc-google-analytics.php` starts the plugin and holds `pc_google_analytics_front()`, which decides whether to print the tag. It reads the options directly, not through the settings class.
- `Pc_Google_Analytics` is the main singleton. Its `$admin` (the form field renderer, `Pc_Google_Analytics_Admin_API`) is null outside the admin area.
- `Pc_Google_Analytics_Settings` builds the settings page from one array of sections and fields. That array drives registration, display and saving.

Things that are easy to miss:

- An option's name is `pcga_` plus the field's `id`. The page slug, settings group and filter names start with `pc_google_analytics` instead.
- The `pc_google_analytics_settings_fields` filter is public: site owners add fields and tabs with it (see `README.md`). The built-in fields don't use the colour, image and other extra field types, or `settings.js`, but added fields can, so they aren't dead code.
- The filter runs on `wp_loaded`, after translations load and other plugins add their roles on `init`.
- `register_settings()` registers only the current tab's fields (the first tab by default). This stops WordPress from blanking the other tabs' options on save.
- `is_valid_tag_id()` checks the ID both on save and before printing, as old `UA-` IDs may still be in the database.
- `DEFAULT_EXCLUDED_ROLES` applies only until `pcga_exclude_users` is first saved. A saved empty value means no role is excluded. The front end and the settings page must use the same default.
- Options can hold odd values such as `''` or a string in place of a list. `tests/stored-values.php` checks that none cause PHP errors.

## Tests and CI

- `tests/run.sh` tests a copy of the plugin: the root `*.php` files, `includes`, `assets` and `lang`. If the plugin needs a new top-level folder, add it to the `cp` line there.
- Any PHP or WordPress notice from the plugin during the HTTP tests is a failure.
- CI tests every pair in `tests/versions.json`. The "Version list is up to date" job fails when WordPress changes its supported versions; fix it by editing that file.
- Changes to only the files in `paths-ignore` (`.github/workflows/tests.yml`), such as Markdown, don't start the tests.
- `tests/check-archive.sh` checks that `git archive`, which Composer installs, holds the same files as the zip. For a new top-level file, add it to `.gitattributes` (`export-ignore`) or to the list in `bin/build-zip.sh`. It checks the last commit, and runs on every push (`archive.yml`).
- Keep PHPUnit at 9.x, which WordPress's test library needs.

## Releases

Set the same version in `pc-google-analytics.php` (header and `instance()` call) and `readme.txt` (`Stable tag`), and add it to `changelog.txt` and to the changelog in `readme.txt`. Run `npm ci && bin/check-release.sh` to check this and that `settings.min.js` is up to date. `composer.json` has no version, as Composer reads it from the tag.

After the change is on `master` and its tests pass, push a tag that is the version alone (`1.4`, not `v1.4`). `.github/workflows/release.yml` then repeats the checks, builds the zip and publishes the GitHub release, with the changelog entry as its notes. It doesn't wait for the tests. Pull requests run the same checks and build, but publish nothing. `tests/check-release.sh` tests the check script.

Put changes that users will see in both `README.md` and `readme.txt`.
