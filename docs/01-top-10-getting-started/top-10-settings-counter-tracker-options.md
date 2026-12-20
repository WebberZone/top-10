---
slug: top-10-settings-counter-tracker-options
title: "Top 10 Settings: Counter and tracker options"
products: [top-10]
sections: ["01-top-10-getting-started"]
tags: [settings, top-10, top-10-settings]
status: publish
order: 0
toc: true
featured_image: "https://webberzone.com/wp-content/uploads/2016/12/Top-10-Counter-Tracker-options-v2.6.1.png"
---

[toc]

The **Counter and Tracker options** is the second tab in the Top 10 settings page and allows you to tweak the counter and tracker.

## Counter settings

### Display number of views on

This option lets you select where you'd like to display the views of the current post. By default Posts and Pages are enabled.

If you choose to disable this, please add `<?php if ( function_exists ( 'echo_tptn_post_count' ) ) echo_tptn_post_count(); ?>` to your template file where you want it displayed.

### Format to display the post views

Customize the text used to display the post count when you have the above setting enabled or if you're using the function as above.

Use `%totalcount%` to display the total count, `%dailycount%` for daily count and `%overallcount%`for overall counts across all posts.

Default display is: `Visited %totalcount% times, %dailycount% visit(s) today`

### No visits text

This text is displayed when there are no hits for the post and it isn't a single page. For example, if you display post views on the Homepage or Archives, this text will be used. To override this, enter the same text as the above option.

### Number format post count

Activating this option will convert the post counts into a <a href="https://developer.wordpress.org/reference/functions/number_format_i18n/" target="_blank" rel="noreferrer noopener">number format based on the locale</a>.

### Number format style

Select Abbreviated to display large view counts in a compact form, e.g. 1.2k or 3.4M, wherever counts are displayed. Full displays the complete number. Only applies when **Number format post count** is enabled.

### Start daily counts at midnight

The daily counter displays visits starting at midnight. This option is enabled by default, similar to most standard counters. If you disable this option, you can use the hourly setting in the next option.

### Default custom period range

Set the number of days and hours that will be used for the custom period display. The day field is labeled **Day(s)** in the settings.

### Always display latest post count

This option uses JavaScript to fetch the latest count from a JSON endpoint and will increase your page load time. Turn this off if you are not using caching plugins or are OK with displaying older cached counts.

### Exclude display on these post IDs

Enter a comma-separated list of post, page or custom post type IDs to exclude displaying the top posts on. e.g. 188,320,500

### Data source

Choose where popular posts lists get their view counts. **Top 10** (default) uses Top 10's own counts. **Hybrid** uses [Koko Analytics](https://wordpress.org/plugins/koko-analytics/) page views for the lists while Top 10 keeps tracking. **Koko Analytics only** uses Koko Analytics page views and switches off Top 10 tracking and the view counts it adds to posts and admin lists.

Hybrid and Koko Analytics only need Koko Analytics to be active; without it, Top 10 keeps tracking and powering the lists. The description shows the mode in use. See [Use Koko Analytics as the data source for Top 10](https://webberzone.com/support/knowledgebase/koko-analytics-data-source/).

## Tracker settings

### Enable trackers

Top 10 tracks hits in two tables in the database. The overall table only tracks the total hits per post. The daily table tracks hits per post on an hourly basis. The daily tracker also powers the chart in the Top 10 Dashboard and is recommended to leave on.

### Tracker type

Top 10 includes three tracker types in the free plugin (REST API based, Query variable based, and Ajaxurl based) plus two additional high-performance options in Pro.

All tracker types share the same underlying recording mechanism, set by **Tracking method** below. With Funnel tracking (the default), each page view writes a single row to the visits funnel table and returns immediately, and a background cron job aggregates the funnel into the main count tables every two minutes. With Legacy tracking, each view is written straight to the count tables. See [Trackers in Top 10](https://webberzone.com/support/knowledgebase/trackers-in-top-10/) for a full explanation of this flow.

[Top 10 Pro](https://webberzone.com/plugins/top-10/pro/) adds two additional trackers:

- **Fast Tracker**: a standalone PHP endpoint that loads a minimal WordPress environment, reducing server overhead per tracked visit.
- **High-traffic Tracker**: bypasses WordPress entirely using a pre-generated config file. Requires generating the config from the Settings page before use.

### Sample recorded views *(Pro only)*

Choose how many eligible browser views to record. **Off** records every eligible view and is the default. At **1 in 10**, the browser makes one independent draw after the usual eligibility checks. A selected view sends the existing tracker request and is weighted to estimate the total. A skipped view sends no tracking request. Available rates are 1 in 2, 1 in 5, 1 in 10, 1 in 20, 1 in 50, and 1 in 100. Sampling applies to the Query, AJAX, and REST trackers when Pro entitlement is active and weighted storage is verified. Fast and High-traffic trackers record every eligible view.

The server accepts a sampled weight only when it matches the site's configured rate. Feed and other non-browser views remain exact. If referrer tracking is enabled, its browser view totals are sampled along with post counts. Sampled totals are estimates, not exact counts. Random variation means they can differ from the actual number of views, especially for posts with few views. If Pro entitlement is inactive or weighted storage is not verified, browser views are counted exactly.

Purge page and CDN caches after enabling sampling, changing its rate, or turning it off. Cached pages can contain an older rate until you purge them.

When sampling has been enabled, Top 10 labels the site’s view counts and reports as estimated. The label applies to all counts, including exact counts imported from another plugin. It remains after you turn sampling off or replace counts because existing totals may still include estimates. New views are then recorded without sampling.

Sampling is paused while **Count unique visitors** is enabled. Unique visitor tracking needs each eligible view, so Top 10 records every eligible view during that time. On multisite, configure sampling separately for each site.

### Count a view only after engagement

Enable this option to count a view after a trusted interaction or after the page has been visible for the configured time. This can reduce counts from link scanners and other automated visits. It can also exclude legitimate visits that end before either condition is met. This option is off by default for new and existing installations.

### Visible time before counting a view

Set the number of visible seconds required before a view is counted when **Count a view only after engagement** is enabled. The default is 3 seconds, and the allowed range is 0 to 60 seconds. Time spent in a hidden tab does not count toward the threshold. Set this to 0 to count as soon as the page is visible. A trusted pointer, touch, keyboard, or wheel interaction counts the view immediately.

### Tracking method

Funnel tracking buffers views in a staging table that is merged into the count tables by a background job every few minutes and is recommended for most sites. Switch to Legacy tracking if view counts are not updating on your site, e.g. when WP-Cron is disabled or unreliable. Legacy tracking does not populate the visits log table. The Fast and High-traffic trackers respect this setting; regenerate the High-traffic config file after changing it.

### Track site-wide views *(Pro only)*

Tracks views for the front page, posts page, archives, and search results, in addition to individual posts and pages. Requires the **Site-wide tracking** feature to be enabled on the Features tab. Each context (front page, search, category, tag, author, and so on) is counted using a reserved ID that is the same on every site; counts still remain separate per site on a multisite network.

### Track feed views *(Pro only)*

Counts post views from RSS and Atom feed readers using a tracking pixel. Feed views are added to the post's regular view count and also reported separately in the **Feed vs web** tab of the Top 10 dashboard. Some feed readers block remote images by default, so views are only counted when the reader loads images. Disabled by default. See [Feed vs web statistics](https://webberzone.com/support/knowledgebase/feed-vs-web-statistics/) for report setup and historical-data limits.

### Count unique visitors *(Pro only)*

Counts each visitor once per post per day, without cookies. Only a daily salted digest is stored, and it cannot be linked across days or posts. Off by default. Periods when this is off are shown as partial or unavailable in reports. See [Unique visitors in Top 10 Pro](https://webberzone.com/support/knowledgebase/unique-visitors-in-top-10/).

### Track external referrers *(Pro only)*

Stores daily counts by external host for each post. Referrer paths, query strings and credentials are discarded. Disabled by default. Counts are kept for the visits log retention period. See [Referrer tracking in Top 10 Pro](https://webberzone.com/support/knowledgebase/referrer-tracking-in-top-10/).

### Load tracker on all pages

This will load the tracker js on all pages. Helpful if you are running minification/concatenation plugins.

### Track user groups

Turn on posts for Admins, Editors or Authors of their own posts. If the current user falls into any one of the three groups when browsing a post, then the tracker is disabled.

### Track logged-in users

Uncheck to stop tracking logged in users. Only logged out visitors will be tracked if this is disabled. Unchecking this will override the above setting.

### Page views in admin

Adds three columns called Total Views, Custom period Views and Views to All Posts and All Pages. The middle column label is dynamic: it shows **Daily Views** when the custom period is set to 1 day, or **Custom (N days) Views** when the range is longer. You can selectively disable these by pulling down the Screen Options from the top right of the respective screens.

### Show views to non-admins

If you disable this then non-admins won't see the above columns or browse the Popular Posts screen under the Top 10 admin menu.

### Do not track bots

Enable this to exclude requests Top 10 identifies as bots. Detection uses the browser identification sent with the request and can miss bots that imitate a browser. In 4.7.2, the Fast and High-traffic trackers return `403` when the bot filter rejects a tracking request. See [Trackers in Top 10](https://webberzone.com/support/knowledgebase/trackers-in-top-10/#read-tracker-responses).

### Debug mode

Enable this while troubleshooting to include response details where the tracker provides them. Open your browser’s developer tools, load a post, and inspect the tracker request in the **Network** panel. Turn off **Debug mode** when you finish testing.
