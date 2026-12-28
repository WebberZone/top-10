---
slug: top-10-settings-feed-options
title: "Top 10 Settings: Feed options"
products: [top-10]
sections: ["01-top-10-getting-started"]
tags: [settings, top-10, top-10-settings]
status: publish
order: 0
toc: true
---

[toc]

[Top 10](https://webberzone.com/plugins/top-10/) adds two RSS feeds to your site: one for overall popular posts and one for daily or custom period popular posts. The **Feed** tab on the settings page controls them. Other list settings, such as post types and exclusions, come from the [Posts list tab](https://webberzone.com/support/knowledgebase/top-10-settings-list-options/).

The feeds need **Popular posts feeds** to be enabled under [Top 10 Settings: Features](https://webberzone.com/support/knowledgebase/top-10-settings-features-options/). It is enabled by default.

## Permalink - Overall

Sets the path of the overall popular posts feed. The default is `popular-posts`, which gives an address such as `https://example.com/feed/popular-posts/` on a site with pretty permalinks. Leave the field empty to turn off this feed.

After you change the path, save your [permalink settings](https://wordpress.org/documentation/article/settings-permalinks-screen/) again so WordPress recognizes the new address.

## Permalink - Daily

Sets the path of the daily or custom period feed. The default is `popular-posts-daily`. The label follows **Custom period in day(s)** and reads **Permalink - Custom (N days)** when the period is longer than one day. Leave the field empty to turn off this feed, and save your permalink settings again after a change.

## Number of posts to display

Maximum number of posts in each feed. The default is `10`.

## Custom period in day(s)

Number of days the daily or custom period feed counts. The default is `1`. This setting is separate from **Default custom period range** under [Counter/Tracker](https://webberzone.com/support/knowledgebase/top-10-settings-counter-tracker-options/), which still supplies the additional hours and the **Start daily counts at midnight** choice.

## Filter Categories *(Pro only)*

Comma-separated list of categories to include in the feeds. Start typing to pick a category from the suggestions. Leave the field empty to include all categories.

## Filter a feed by its address *(Pro only)*

Add query parameters to a feed address to filter that request:

- `category`: a category slug. It replaces the **Filter Categories** setting.
- `post_type`: one post type, or a comma-separated list.

```text
https://example.com/feed/popular-posts/?category=news
https://example.com/feed/popular-posts/?post_type=post,page
```

## Customize the feed

To change the feed markup, copy `includes/frontend/feed-rss2-popular-posts.php` from the plugin into your theme's folder and edit the copy. To change which posts the feeds query, use the `tptn_rss_feed_settings` filter.

```php
add_filter(
	'tptn_rss_feed_settings',
	function ( $settings ) {
		$settings['limit'] = 20;
		return $settings;
	}
);
```

To count views of your content from feed readers, see [Feed vs web statistics](https://webberzone.com/support/knowledgebase/feed-vs-web-statistics/).
