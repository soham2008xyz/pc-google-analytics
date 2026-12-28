# PC Google Analytics

A small WordPress plugin that adds the Google tag to your site. Enter your Google Analytics ID and choose who to leave out of tracking.

- Takes Google Analytics 4 IDs (`G-`) and Google tag IDs (`GT-`)
- Skips logged-in users by role, and leaves out administrators by default
- Turns tracking off with one checkbox, and keeps your ID
- Warns you if the saved ID is an old `UA-` one, which Google has shut down

![The settings page](screenshot-1.png)

## Requirements

- WordPress 5.9 or later (tested up to 7.2)
- PHP 7.4 or later

## Install

1. Copy this repository to `wp-content/plugins/pc-google-analytics`.
2. Activate **Google Analytics for WordPress** on the Plugins page.
3. Go to **Settings > Google Analytics** and enter your ID.

To find your ID in Google Analytics, go to **Admin > Data streams** and click your stream.

## Settings

| Setting | Option name | What it does |
| --- | --- | --- |
| Google Analytics ID | `pcga_google_analytics_id` | The plugin adds no tag until this holds a `G-` or `GT-` ID. |
| Disable Tracking | `pcga_disable_tracking` | `on` removes the tag for everyone. |
| Exclude Users From Tracking by role | `pcga_exclude_users` | List of roles to skip. A user with several roles is skipped if any one is on the list. |

The settings stay in the database after you delete the plugin.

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

[`class-pc-google-analytics-admin-api.php`](includes/lib/class-pc-google-analytics-admin-api.php) lists the field types.

## Development

| Path | Contents |
| --- | --- |
| `pc-google-analytics.php` | Plugin header, start-up and the tag itself |
| `includes/` | Main class, settings page and form fields |
| `assets/js/` | Settings page script |
| `lang/` | Translation template |
| `tests/` | PHPUnit, HTTP and browser tests |

After you edit `assets/js/settings.js`, build the minified copy:

```sh
npm install
npx grunt
```

To run the tests on the newest WordPress 7.2.x:

```sh
composer install
tests/run.sh 7.2
```

The test script **drops and recreates** its database, `pcga_test` by default. See [tests/README.md](tests/README.md) for what it needs. GitHub Actions runs the tests on every WordPress and PHP pair the plugin supports.

For a release, set the same version in `pc-google-analytics.php` (twice), `readme.txt` and `composer.json`, and add it to `changelog.txt`. `readme.txt` describes the plugin in WordPress.org's format.

## Credits and license

By [praveenchauhan1984](http://lifesoftwares.com/), built from Hugh Lashbrooke's [WordPress Plugin Template](https://github.com/hlashbrooke/WordPress-Plugin-Template). Licensed under the [GPL v2](LICENSE) or later. See the [changelog](changelog.txt) for what's new.
