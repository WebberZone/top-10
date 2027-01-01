=== WebberZone Top 10 — Popular Posts ===
Tags: popular posts, post views, page views, most viewed posts, popular posts widget
Contributors: webberzone, ajay
Donate link: https://webberzone.com/go/donate-wz
Stable tag: 4.8.0
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Track post views and page views, and display popular posts and trending content on your WordPress site.

== Description ==

[Top 10](https://webberzone.com/plugins/top-10/) is a post views counter and popular posts plugin for WordPress. It counts daily and total page views on posts, pages and custom post types, then displays your most viewed and trending posts with blocks, widgets and shortcodes.

All tracking data stays in your WordPress database, with no external analytics services or tracking cookies. Top 10 Pro can optionally measure daily unique visitors by processing the request IP address and user agent transiently; it stores only daily, post-scoped digests, not raw IP addresses or user agents. Views are queued in a lightweight table and counted in the background, so tracking works behind page caches without slowing down your pages.

Top 10 also offers thumbnails with fallbacks, flexible display options and a built-in cache. Developers can customize queries, tracking and output with WordPress actions and filters.

= Features =

* **Page Counter**: Tracks hourly post views on posts, pages, and custom post types. Display counts automatically using blocks, shortcodes, or template functions
* **Popular Posts**: Display most viewed posts by total counts or within custom time periods
* **Blocks**: Popular Posts and Post Count blocks with configurable display options
* **Widgets**: Sidebar widgets for daily and overall popular posts
* **Shortcodes**: Use `[tptn_list]` to display popular post lists and `[tptn_views]` to show view counts
* **Thumbnails**: Featured images, the first image in the post, or a default image
* **Exclusions and Styling**: Exclude posts by category or ID, and use the included styles or your own CSS
* **Admin Dashboard**: Daily and overall popular posts with a views chart, plus sortable view-count columns on post lists
* **Multisite Dashboard**: Network-wide statistics across all sites in a multisite network
* **Bot Filtering**: Optionally skip known bots when counting views
* **Koko Analytics Data Source**: Build popular posts lists from Koko Analytics page views, optionally switching off Top 10 tracking
* **Import and Export**: Export and import view counts and settings, and migrate view data from WordPress Popular Posts
* **Popular Posts Feed**: RSS feeds of your daily and overall popular posts
* **REST API and Abilities API**: Popular posts and view counts for integrations, including the Abilities API on WordPress 6.9+
* **Caching Compatibility**: Works with WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, and similar plugins
* **Developer-Friendly**: Filters and actions to customize queries, tracking, and output

= Features in Top 10 Pro =

[Top 10 Pro](https://webberzone.com/plugins/top-10/pro/) adds the following. See [Free vs Pro](https://webberzone.com/support/knowledgebase/free-vs-pro-top-10/) for a full comparison.

* **Faster Tracking**: [Fast and High-traffic trackers](https://webberzone.com/support/knowledgebase/trackers-in-top-10/), site-wide tracking of archives and searches, and feed view counting
* **Advanced Blocks**: [Advanced Popular Posts block](https://webberzone.com/support/knowledgebase/popular-posts-blocks/) with editable cards and six layouts, plus the Query, Featured Image and Popular Posts Pro blocks
* **Page Builders**: [Elementor, Bricks and WPBakery elements](https://webberzone.com/support/knowledgebase/top-10-page-builder-integrations/)
* **Popular Authors**: [Popular authors](https://webberzone.com/support/product/popular-authors/) blocks, shortcodes and widgets, built in
* **Performance**: [Lazy-loaded lists](https://webberzone.com/support/knowledgebase/top-10-settings-general-options/), a query time limit, and [configurable data retention](https://webberzone.com/support/knowledgebase/top-10-maintenance-options/)
* **Admin Tools**: [Admin bar menu, Feed vs web report, dashboard access by role and more](https://webberzone.com/support/knowledgebase/admin-enhancements-in-top-10-pro/)
* **Multisite**: [Network-wide popular posts lists](https://webberzone.com/support/knowledgebase/top-10-multisite-network-performance/), including Koko Analytics data, and copying settings between sites
* **Daily Unique Visitors**: Cookieless daily visitor counts and sorting in popular post lists, reports, dashboards, blocks and WP-CLI, with coverage labels for historical or capped periods
* **Display Options**: Grid Thumbs style, lists restricted to taxonomy terms, and RSS feeds filtered by category or post type
* **WP-CLI**: [`wp top10` commands](https://webberzone.com/support/knowledgebase/top-10-cli-commands/) for counts, database, cache, settings, cron and status
* **Abilities API**: [Count editing and cache clearing](https://webberzone.com/support/knowledgebase/top-10-abilities-api/) for integrations

= Privacy and GDPR =

Top 10 does not use tracking cookies. The Free plugin does not store IP addresses or user agents. Top 10 Pro can optionally measure daily unique visitors by hashing the request IP address and user agent with a rotating daily salt and a post-specific value. The raw IP address and user agent are used only during the request and are not stored. Pro marker storage is capped per site and day; reports identify periods with incomplete or unavailable coverage.


You are responsible for ensuring GDPR compliance on your website.

= Multilingual sites =

Top 10 works with WPML, Polylang and TranslatePress without extra configuration, and caches popular posts separately for each language. See [Multilingual support](https://webberzone.com/support/knowledgebase/multilingual-support-top-10/).

= Translations and contributions =

Help [translate Top 10](https://translate.wordpress.org/projects/wp-plugins/top-10) on WordPress.org. Top 10 is developed on [GitHub](https://github.com/WebberZone/top-10), where pull requests are welcome. Please use the support forum, not GitHub, for support requests.

== Other WebberZone Plugins ==

* [Contextual Related Posts](https://wordpress.org/plugins/contextual-related-posts/) – Related posts for your site and feeds
* [Better Search](https://wordpress.org/plugins/better-search/) – Relevance-based WordPress search
* [Knowledge Base](https://wordpress.org/plugins/knowledgebase/) – Knowledge base and FAQ sections
* [WebberZone Snippetz](https://wordpress.org/plugins/add-to-all/) – HTML, CSS and JavaScript snippets
* [Auto-Close](https://wordpress.org/plugins/autoclose/) – Close comments, pingbacks and trackbacks
* [WebberZone Link Warnings](https://wordpress.org/plugins/webberzone-link-warnings/) – Accessible warnings for external links

== Screenshots ==

1. Top 10 – Popular posts overview in the WordPress admin
2. Top 10 – Popular posts list with thumbnails

== Installation ==

= WordPress install (easy way) =
1. Go to Plugins → Add New in your WordPress Admin
2. Search for “Top 10”
3. Click Install Now and then Activate
4. Configure settings under Top 10 → Settings

= Manual install =
1. Download the `top-10.zip` file
2. Go to Plugins → Add New → Upload Plugin
3. Upload the ZIP file and click Install Now
4. Activate the plugin
5. Configure settings under Top 10 → Settings

= WP-CLI install =
Run `wp plugin install top-10 --activate`. On a multisite network, use `--activate-network` instead.

== Frequently Asked Questions ==

= Where can I get help and support? =

Check the [Top 10 documentation](https://webberzone.com/support/product/top-10/), then ask in the [WordPress.org support forum](https://wordpress.org/support/plugin/top-10/). Top 10 Pro users with an active license can [request support](https://webberzone.com/request-support/).

= How do I display popular posts? =

Add the Popular Posts block, the Popular Posts widget, or the `[tptn_list]` shortcode. Developers can call `tptn_show_pop_posts()` in a theme template. See [Top 10 shortcodes](https://webberzone.com/support/knowledgebase/top-10-shortcodes/) for the shortcode options.

= How do I show the view count on posts? =

Choose where to show the count under Top 10 → Settings → Counter/Tracker. You can also use the Post Count block or the `[tptn_views]` shortcode.

= How does tracking work? =

Each visit is queued in a lightweight funnel table and added to the count tables every two minutes by a cron job, so tracking never blocks page loads and works correctly behind page caches.

For tracker types and how to change the interval, see [Trackers in Top 10](https://webberzone.com/support/knowledgebase/trackers-in-top-10/).

= Does Top 10 work with page caching plugins? =

Yes. Views are recorded by a JavaScript tracker, so cached pages are still counted. Top 10 Pro can also lazy-load popular posts lists so cached pages show fresh lists.

Top 10 Pro can optionally sample eligible views and estimate totals. Sampling is off by default and does not apply while unique visitor tracking is enabled. Purge page and CDN caches after changing the sampling rate.

= Can I import views from WordPress Popular Posts? =

Yes. Go to Top 10 → Import/Export and use the WordPress Popular Posts importer. The WordPress Popular Posts tables must still be in your database.

= Does Top 10 count bots? =

Turn on "Do not track bots" under Top 10 → Settings → Counter/Tracker to skip known bots.

= Can I use Koko Analytics data? =

Yes. Set the Data source under Top 10 → Settings → Counter/Tracker. See [Use Koko Analytics as the data source for Top 10](https://webberzone.com/support/knowledgebase/koko-analytics-data-source/).

= Does it work on multisite? =

Yes. Each site keeps its own counts, and the Network Admin dashboard shows statistics across all sites. Popular posts lists that combine several sites need Top 10 Pro.

= Can this plugin replace Google Analytics? =

No. Top 10 tracks page views and displays popular posts. It is not designed to replace analytics platforms.

= How can I report security bugs? =

Report security bugs through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/top-10). The Patchstack team helps validate, triage and handle any security vulnerabilities.

== Changelog ==

= 4.9.0 =

**Added**

* [Pro] Referrers screen drill-down from websites to referring pages and destination posts.
* [Pro] Button to empty the current site's referrer log, keeping view counts.
* [Pro] Search, sort and delete records on the Referrers screen.
* [Pro] Last seen and page count columns on the Referrers screen.
* [Pro] Top 10 navigation banner on the Referrers screen.

**Changed**

* [Pro] Referrer tracking recorded page URLs without query strings, instead of only domains.

**Fixed**

* [Pro] Disabled referrer tracking could retain a referrer when recording views through the Query, AJAX, or REST tracker.
* WP-Cron reschedule errors for Top 10 cron jobs could be cleared before an admin notice appeared when only a one-off catch-up event was scheduled.
* Pressing Enter in the setup wizard went back to the previous step.
* [Pro] Unique visitor counts for posts published after counting started could be marked as partial.
* Invalid entries in the Top 10 metabox could overwrite saved view counts or post settings.

= 4.8.0 =

Release date: 29 December 2026
Release post: https://webberzone.com/announcements/top-10-v4-8/

**Added**

* Opt in under Counter/Tracker to count post views after a trusted interaction or three cumulative visible seconds, helping filter some automated and very short visits.
* [Pro] Multisite WP-CLI commands accept `--site-url` to target a site by its URL.
* [Pro] Optional visit sampling estimates browser view totals with Query, AJAX, and REST trackers. It is off by default and pauses while unique visitor tracking is enabled.

**Changed**

* Selected admin notices can now appear on network admin screens.
* Web tracker responses now distinguish recorded, queued, skipped, and failed visits.
* Hovering "(partial)" on unique visitor counts explains when coverage started and why counts may be incomplete.

**Fixed**

* Block `other_attributes` no longer lose every parameter after the first when the post was saved by a user without the `unfiltered_html` capability.
* Cron schedule labels no longer trigger translations before the `init` action.
* Cached popular post lists could display another list's title, styling, or context-specific results.
* Tools reset database button labels and confirmations were missing from the `top-10` translation template.
* Settings search, file upload, thumbnail reset, and shared confirmation dialog strings could not be translated through `top-10`.

= 4.7.7 =

Release date: 26 December 2026

**Security**

* [Pro] Hardened REST API parameters used by the Query Loop preview.
* Shortcodes and blocks no longer filter or sort by protected custom fields, or names with spaces or non-English characters. Use `tptn_content_allowed_meta_keys` to allow specific keys.
* Shortcodes and blocks no longer filter posts by password or set date query columns.

= 4.7.6 =

Release date: 15 December 2026

**Security**

* Fixed a stored cross-site scripting vulnerability in the Post Count block.

= 4.7.5 =

Release date: 12 December 2026

**Fixed**

* The admin notice could report a successful aggregation schedule repair when WordPress failed to save it.

= 4.7.4 =

**Security**

* Prevented dynamic view counters from fetching arbitrary URLs or rendering returned markup.

= 4.7.3 =

**Fixed**

* Post views could go uncounted on cached pages when WP Rocket delayed the tracker until visitor interaction.

= 4.7.2 =

**Changed**

* [Pro] The Fast and High-traffic trackers return distinct HTTP statuses for queued views, direct writes, skipped requests, blocked bots, and write failures.
* Admin confirmations and operation results now use accessible dialogs. Recreating the primary key and deleting post counts from the Popular Posts screen now ask for confirmation.
* Updated the bot detection list to CrawlerDetect 1.4.3.

**Fixed**

* The data mode, unique visitor tracking, and referrer tracking settings had no registered defaults.

= 4.7.1 =

Release date: 21 November 2026

**Security**

* [Pro] Hardened the popular posts image blocks against reading protected custom fields.
* Hardened the post count block's SVG icon filtering.
* Escaped post titles in the statistics table.

= 4.7.0 =

Release date: 18 November 2026
Release post: https://webberzone.com/announcements/top-10-v4-7/

**Added**

* Save Changes button in settings navigation.
* [Pro] Daily unique visitor counts and sorting in popular posts lists, widgets, blocks, statistics, WP-CLI and the Abilities API, with coverage labels for unmeasured periods.
* [Pro] External referrer tracking in statistics and post metaboxes, storing normalized source hosts only.

**Changed**

* Multisite WordPress Popular Posts imports now require `manage_network_options` for cross-site targets.
* Popular posts lists avoid unnecessary post metadata lookups when preparing ranked posts, reducing database work.

**Fixed**

* Thumbnails without alt text now output an empty `alt` attribute so screen readers skip decorative images.
* Settings import ran imported values through settings sanitization before saving.
* Multisite site administrators could export or import another site's view counts through the network-wide tables option.
* Saving an array to a single-value setting caused a fatal error.
* Settings import from a partial file deleted keys missing from the file.
* Backslashes in Custom CSS, such as icon font codes, were removed on the front end and on settings import.

= Earlier versions =

For the changelog of earlier versions, please refer to the [releases page on GitHub](https://github.com/WebberZone/top-10/releases).

== Upgrade Notice ==

= 4.8.0 =
Engagement-based view tracking is off by default. Enable it under Counter/Tracker to filter some automated and very short visits.
