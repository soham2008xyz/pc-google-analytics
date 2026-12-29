# PC Google Analytics

[![Tests](https://github.com/soham2008xyz/pc-google-analytics/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/soham2008xyz/pc-google-analytics/actions/workflows/tests.yml)
[![Latest release](https://img.shields.io/github/v/release/soham2008xyz/pc-google-analytics)](https://github.com/soham2008xyz/pc-google-analytics/releases/latest)
[![WordPress 5.9+](https://img.shields.io/badge/WordPress-5.9%2B-21759B?logo=wordpress&logoColor=white)](#requirements)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](#requirements)
[![jQuery](https://img.shields.io/badge/jQuery-0769AD?logo=jquery&logoColor=white)](https://github.com/soham2008xyz/pc-google-analytics/blob/master/assets/js/settings.js)
[![Google Analytics 4](https://img.shields.io/badge/Google%20Analytics-4-E37400?logo=googleanalytics&logoColor=white)](#settings)
[![Composer](https://img.shields.io/badge/Composer-885630?logo=composer&logoColor=white)](#with-composer)
[![PHPUnit 9.6](https://img.shields.io/badge/PHPUnit-9.6-3C9CD7)](https://github.com/soham2008xyz/pc-google-analytics/blob/master/tests/README.md)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](https://github.com/soham2008xyz/pc-google-analytics/blob/master/LICENSE)

A small WordPress plugin that adds the Google tag to your site. Enter your Google Analytics ID and choose who to leave out of tracking.

- Takes Google Analytics 4 IDs (`G-`) and Google tag IDs (`GT-`)
- Skips logged-in users by role, and leaves out administrators by default
- Turns tracking off with one checkbox, and keeps your ID
- Can deny Google consent for cookies until visitors agree, through Consent Mode
- Warns you if the saved ID is an old `UA-` one, which Google has shut down

> **Note:** This is a fork. praveenchauhan1984 wrote the original plugin and has since abandoned it, and WordPress.org closed its listing in 2017. [Renderbit Technologies](https://www.renderbit.com) now maintains this version and keeps it up to date.

![The settings page](screenshot-1.png)

## Requirements

- WordPress 5.9 or later (tested up to 7.2)
- PHP 7.4 or later

## Install

Install the plugin from GitHub. You can't get it from the WordPress.org plugin directory, which closed the listing after the original author abandoned the plugin.

### With the zip

1. Download `pc-google-analytics-<version>.zip` from the [latest release](https://github.com/soham2008xyz/pc-google-analytics/releases/latest). Don't use the "Source code" files.
2. In WordPress, go to **Plugins > Add New > Upload Plugin**, choose the zip and click **Install Now**.

### With Composer

In your site's root folder, run:

```sh
composer config repositories.pc-google-analytics vcs https://github.com/soham2008xyz/pc-google-analytics
composer config allow-plugins.composer/installers true
composer require soham2008xyz/pc-google-analytics
```

Composer puts the plugin in `wp-content/plugins/pc-google-analytics`, unless your project sets another path.

### Set it up

1. Activate **PC Google Analytics** on the Plugins page.
2. Go to **Settings > Google Analytics** and enter your ID.

To find your ID in Google Analytics, go to **Admin > Data streams** and click your stream.

### Updates

While the plugin is active, WordPress checks GitHub for new releases and shows them on the Plugins page, like any other update. You can also turn on auto-updates there. A new release can take up to a day to appear.

Version 1.3.3 and earlier don't have this check, so install the latest version by hand. If you installed the plugin with Composer, run `composer update soham2008xyz/pc-google-analytics` instead.

## Settings

| Setting | Option name | What it does |
| --- | --- | --- |
| Google Analytics ID | `pcga_google_analytics_id` | The plugin adds no tag until this holds a `G-` or `GT-` ID. |
| Disable Tracking | `pcga_disable_tracking` | `on` removes the tag for everyone. |
| Wait for consent | `pcga_wait_for_consent` | `on` denies Google consent for cookies until the visitor agrees. Off by default. See [Consent](#consent). |
| Exclude Users From Tracking by role | `pcga_exclude_users` | List of roles to skip. A user with several roles is skipped if any one is on the list. Roles from other plugins are included. On multisite, super admins count as administrators. |

The settings stay in the database after you delete the plugin.

The plugin also leaves the tag out of post previews and the Customizer preview.

### Consent

**Wait for consent** sends Google's [Consent Mode](https://developers.google.com/tag-platform/security/guides/consent) defaults before the tag. They deny all ad and analytics storage. The plugin has no banner of its own, so you need one that does either of these:

- calls `gtag('consent', 'update', ...)` when the visitor chooses
- works with the [WP Consent API](https://wordpress.org/plugins/wp-consent-api/) plugin, which must be active too. "Statistics" consent then allows analytics, and "marketing" consent allows ads. If no banner sets a consent type, consent stays denied.

> **Note:** Google's script still loads before the visitor agrees, and sends Google data without cookies. If your site may send nothing before consent, use the `pc_google_analytics_print_tag` filter below, or a banner that blocks scripts.

The plugin suggests text for your privacy policy under **Settings > Privacy > Policy Guide**.

### Change the tag from code

`pc_google_analytics_print_tag` decides whether a page gets the tag. It can't add the tag where a setting turns it off.

```php
add_filter( 'pc_google_analytics_print_tag', function ( $print ) {
	return $print && 'production' === wp_get_environment_type();
} );
```

`pc_google_analytics_config` sets the parameters of the `config` command. It also passes the ID as a second argument.

```php
add_filter( 'pc_google_analytics_config', function ( $config ) {
	$config['send_page_view'] = false;
	return $config;
} );
```

To add a CSP nonce, use WordPress's own filters. They cover every script printed with WordPress's script functions, not just this tag:

```php
$add_nonce = function ( $attributes ) {
	$attributes['nonce'] = my_csp_nonce(); // Your function
	return $attributes;
};
add_filter( 'wp_script_attributes', $add_nonce );
add_filter( 'wp_inline_script_attributes', $add_nonce );
```

### Add your own fields

Use the `pc_google_analytics_settings_fields` filter to add fields or tabs to the settings page. WordPress saves each one as an option, with `pcga_` before its `id`:

```php
add_filter( 'pc_google_analytics_settings_fields', function ( $settings ) {
	$settings['standard']['fields'][] = array(
		'id'          => 'note',
		'label'       => 'Note',
		'description' => 'A note for other admins',
		'type'        => 'text',
		'default'     => '',
		'placeholder' => '',
		'callback'    => 'sanitize_text_field',
	);
	return $settings;
} );
```

Each field needs an `id` and a `type`; the plugin skips fields without them. The other keys are optional:

| Key | What it does |
| --- | --- |
| `label` | Name shown beside the field |
| `description` | Help text shown with the field |
| `default` | Value shown until the option is first saved |
| `callback` | Function that cleans the value before WordPress saves it |
| `placeholder` | Hint shown in an empty text field |
| `options` | Choices, as `value => label` |
| `min`, `max` | Limits for a number |

| Type | What it shows | Extra keys it uses |
| --- | --- | --- |
| `text`, `url`, `email`, `password`, `hidden` | Input of that type | `placeholder` |
| `number` | Number input | `placeholder`, `min`, `max` |
| `text_secret` | Text input that never shows the saved value | `placeholder` |
| `textarea` | Larger text box | `placeholder` |
| `checkbox` | One checkbox, saved as `on` when ticked | |
| `checkbox_multi` | Checkboxes, saved as a list | `options` |
| `radio` | Radio buttons | `options` |
| `select` | Drop-down list | `options` |
| `select_multi` | List with several choices, saved as a list | `options` |
| `image` | Media library picker, saved as an attachment ID | |
| `color` | Colour picker | |

Labels and descriptions can hold the same HTML as a post, such as links. Labels in a `select` or `select_multi` list are plain text.

To add a tab, add a section to `$settings` under its own key. A section takes a `title` (the tab's name), a `description` and a list of `fields`, all optional.

`callback` cleans the value before WordPress saves it. Without one, the plugin makes only basic checks: choice fields accept only their own `options`, number fields only numbers, and text fields only text. It doesn't change the text, so set a `callback` if you need stricter rules, and escape the value when you print it. Types the plugin doesn't know get no checks.

A `text_secret` field never shows its saved value. Saving it empty keeps the value, unless the field has its own `callback`. To clear it, delete the option.

## Development

| Path | Contents |
| --- | --- |
| `pc-google-analytics.php` | Plugin header, start-up and the tag itself |
| `includes/` | Main class, settings page, form fields and update check |
| `assets/js/` | Settings page script |
| `lang/` | Translation template |
| `bin/` | Scripts that check a release and build the plugin zip |
| `tests/` | PHPUnit, HTTP and browser tests |

After you edit `assets/js/settings.js`, build the minified copy:

```sh
npm ci
npx grunt
```

To build the plugin zip, run:

```sh
npm ci
npm run zip
```

This minifies the script, then writes `dist/pc-google-analytics-<version>.zip` from your working files. It needs `zip` and Bash.

To run the tests on the newest WordPress 7.2.x:

```sh
composer install
tests/run.sh 7.2
```

The test script **drops and recreates** its database, `pcga_test` by default. See [tests/README.md](https://github.com/soham2008xyz/pc-google-analytics/blob/master/tests/README.md) for what it needs. GitHub Actions runs the tests on every WordPress and PHP pair the plugin supports.

To check the coding standards, which GitHub Actions also does:

```sh
vendor/bin/phpcs
npm ci
npm run lint
```

`phpcs.xml.dist` lists the rules the older code does not pass yet, and how to shrink that list.

After you add or change a translatable string, rebuild the template, `lang/pc-google-analytics.pot`. This needs [WP-CLI](https://wp-cli.org/):

```sh
tests/check-template.sh --update
```

Without `--update`, the script only checks that the template lists the same strings as the code. GitHub Actions runs this check.

### Add a translation

1. Copy `lang/pc-google-analytics.pot` to `lang/pc-google-analytics-<locale>.po`, such as `pc-google-analytics-fr_FR.po`.
2. Translate it, with [Poedit](https://poedit.net/) for example.
3. Run `wp i18n make-mo lang` to build the `.mo` file, which WordPress reads.
4. Open a pull request with both files.

To translate only your own site, put the `.mo` file in `wp-content/languages/pc-google-analytics/`, where plugin updates don't overwrite it.

For a release, set the same version in `pc-google-analytics.php` (twice) and `readme.txt`, and add it to `changelog.txt` and to the changelog in `readme.txt`. Check it with `npm ci && bin/check-release.sh`. Once it is on `master` and its tests pass, push a tag with the version, such as `1.4`. GitHub Actions then builds the zip and publishes the release, which the install steps rely on. Composer reads the version from the tag. `readme.txt` describes the plugin in the WordPress.org format.

## Support

Ask setup questions in [GitHub Discussions](https://github.com/soham2008xyz/pc-google-analytics/discussions). Report bugs and suggest features in the [GitHub issues](https://github.com/soham2008xyz/pc-google-analytics/issues).

## Credits and license

Maintained by [Renderbit Technologies](https://www.renderbit.com) ([renderbit](https://profiles.wordpress.org/renderbit/) on WordPress.org) since version 1.2. [praveenchauhan1984](http://lifesoftwares.com/) wrote the original plugin, up to version 1.1, from Hugh Lashbrooke's [WordPress Plugin Template](https://github.com/hlashbrooke/WordPress-Plugin-Template). Licensed under [GPL-2.0-or-later](https://github.com/soham2008xyz/pc-google-analytics/blob/master/LICENSE). See the [changelog](https://github.com/soham2008xyz/pc-google-analytics/blob/master/changelog.txt) for what's new.
