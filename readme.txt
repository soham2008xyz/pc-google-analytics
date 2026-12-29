=== Google Analytics === 
Contributors: renderbit, praveenchauhan1984
Tags: analyticator, analytics, analytics dashboard, anlytics, api, Audience Overview, autotrack, better google analytics, charts, counter, dashboard, demographics, Easy Analytics, ga, GA code, gogle, google, google analytic, google analytics, google analytics autotrack, google analytics dashboard, Google analytics for wordpress, Google Analytics Manager, google analytics plugin, Google Analytics tracking code, google analytics widget, head, hit, hit counter, hits website, install analytics, interests, javascript, keywords, marketing, pageview counter, pageviews, reports, Simple analytics, stats, stats counter, statscounter, statistic, track, tracker, tracking, tracking code, universal tracking, Visit, visitor tracker, Web Statistics, web stats, website visitors, wordpress analytics, WSAnalytics
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.3
License: GPLv2 or later

License URI: http://www.gnu.org/licenses/gpl-2.0.html

Google analytics for WordPress plugin adds the google tracking code on your website.

== Description ==

The Google Analytics plugin easily adds and enables Google Analytics tracking code on your website. 



Features of the plugins

*   Enables Google Analytics for your site.
*   Can deny Google consent for cookies until visitors agree, through Consent Mode.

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

1. An example of the admin dashboard displaying how to add Google Analytics tracking code.

