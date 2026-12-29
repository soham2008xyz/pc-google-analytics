=== PC Google Analytics ===
Contributors: renderbit, praveenchauhan1984
Tags: google analytics, analytics, ga4, gtag, tracking
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds the Google tag to your site. Enter your Google Analytics ID and choose who to leave out of tracking.

== Description ==

PC Google Analytics adds the Google tag to your site. Enter your Google Analytics ID and choose who to leave out of tracking.

* Takes Google Analytics 4 IDs (`G-`) and Google tag IDs (`GT-`)
* Skips logged-in users by role, and leaves out administrators by default
* Turns tracking off with one checkbox, and keeps your ID
* Can deny Google consent for cookies until visitors agree, through Consent Mode
* Warns you if the saved ID is an old `UA-` one, which Google has shut down

This is a fork. [praveenchauhan1984](http://lifesoftwares.com/) wrote the original plugin and has since abandoned it. [Renderbit Technologies](https://www.renderbit.com) now maintains this version and keeps it up to date.

To suggest a feature, open an issue on [GitHub](https://github.com/soham2008xyz/pc-google-analytics/issues).

== Installation ==

Install the plugin from GitHub. You can't get it from the WordPress.org plugin directory, which closed the listing after the original author abandoned the plugin.

With the zip:

1. Download `pc-google-analytics-<version>.zip` from the [latest release](https://github.com/soham2008xyz/pc-google-analytics/releases/latest). Don't use the "Source code" files.
2. In WordPress, go to Plugins > Add New > Upload Plugin, choose the zip and click Install Now.

With Composer, run these in your site's root folder:

    composer config repositories.pc-google-analytics vcs https://github.com/soham2008xyz/pc-google-analytics
    composer config allow-plugins.composer/installers true
    composer require soham2008xyz/pc-google-analytics

Then set it up:

1. Activate the plugin through the 'Plugins' menu in WordPress.
2. Go to Settings > Google Analytics and enter your ID.


== Frequently Asked Questions ==
= Where can I find my Google Analytics ID? =

In Google Analytics, go to Admin > Data streams and click your stream. Copy the Measurement ID, which starts with "G-". A Google tag ID that starts with "GT-" works too.

= Can I still use my UA- ID? =

No. Google has shut down Universal Analytics, so UA- IDs no longer collect data. Create a Google Analytics 4 property and enter its G- ID instead.

= Can the tag wait for consent? =

Yes. Check "Wait for consent" in the settings. It is off by default. The plugin then tells Google to use no cookies until the visitor agrees. You need a consent banner that works with Google Consent Mode, or with the [WP Consent API](https://wordpress.org/plugins/wp-consent-api/) plugin. Google's script still loads before the visitor agrees, and sends Google data without cookies. To send nothing, use the `pc_google_analytics_print_tag` filter or a banner that blocks scripts.

= Can I change the tag from code? =

Yes. Return false from the `pc_google_analytics_print_tag` filter to leave the tag out of a page. Post previews and the Customizer preview never get it by default. Use the `pc_google_analytics_config` filter to set the parameters of the `config` command. To add a CSP nonce, use WordPress's `wp_script_attributes` and `wp_inline_script_attributes` filters. [README.md](https://github.com/soham2008xyz/pc-google-analytics#change-the-tag-from-code) has examples.

= Which users can I leave out of tracking? =

On the settings page, tick any role on your site, including roles that other plugins add. On multisite, super admins count as administrators.

= How do I get updates? =

While the plugin is active, WordPress checks GitHub for new releases and shows them on the Plugins page, like any other update. You can also turn on auto-updates there. A new release can take up to a day to appear.

Version 1.3.3 and earlier don't have this check, so install the next version by hand. If you installed the plugin with Composer, run `composer update soham2008xyz/pc-google-analytics` instead.

= Where can I get support? =

Ask setup questions in [GitHub Discussions](https://github.com/soham2008xyz/pc-google-analytics/discussions). To report a bug, open an issue on [GitHub](https://github.com/soham2008xyz/pc-google-analytics/issues). The original plugin's WordPress.org listing is closed.

== Screenshots ==

1. The settings page, with the Google Analytics ID, the Disable Tracking checkbox and the roles to leave out of tracking.

== Changelog ==

= 1.3.3 =

* Security - Image fields added with the pc_google_analytics_settings_fields filter now escape their saved value (GHSA-6vc8-xp3p-vc8m)
* Change - Image fields now save an attachment ID only, unless the field sets its own callback

= 1.3.2 =

* Fix - The Google tag now loads from Google's gtag/js address and sends the config command, which records page views. If your site also sends page views another way, such as through Tag Manager, check that it doesn't count them twice

= 1.3.1 =

* Change - The Plugins page now names Renderbit Technologies as the author and links to GitHub
* Fix - Users with several roles are no longer tracked when any one of their roles is excluded
* Fix - Administrators are no longer tracked before the settings are first saved, as the settings page shows
* Fix - Saved text is now escaped in textarea fields
* Tweak - Removed empty scripts and styles that loaded on every page

= 1.3 =

* Change - Now needs WordPress 5.9 and PHP 7.4 or later
* Fix - Fixed a PHP 8 fatal error on the settings page when a multi-select field has no saved value
* Fix - Fixed a PHP 8 fatal error for logged-in users when the excluded roles option is not a list
* Fix - Plugin files now always load from the plugin's own folder

For older versions, see [changelog.txt](https://github.com/soham2008xyz/pc-google-analytics/blob/master/changelog.txt).

