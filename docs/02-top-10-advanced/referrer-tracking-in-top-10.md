---
slug: referrer-tracking-in-top-10
title: "How to track referrers in WordPress using Top 10 Pro"
products: [top-10]
sections: ["02-top-10-advanced"]
tags: [pro, referrers, statistics, top-10]
status: publish
order: 0
toc: true
---

[toc]

To see where your visitors come from, you can track referrers in WordPress with [Top 10 Pro](https://webberzone.com/plugins/top-10/pro/). It records which external websites and pages send traffic to each post, and keeps the data in your own database. Use it to find the sites, search engines and social networks that drive your views.

## How to turn on referrer tracking in WordPress

**Track external referrers** is a Pro setting in [Counter and tracker options](https://webberzone.com/support/knowledgebase/top-10-settings-counter-tracker-options/). It is off by default and needs an active Top 10 Pro license. See [How to turn referrer tracking on or off](turn-referrer-tracking-on-or-off-in-top-10.md).

It works with both **Funnel** and **Legacy** tracking methods. Top 10 only records referrers for views that it counts, so your tracker, user group and bot settings still apply.

## What referrer data is stored

Top 10 stores a daily count of views for each post and referring page, for example `https://news.example.com/reviews/top-10`. Query strings, fragments, credentials and port numbers are discarded before anything is saved. Versions before 4.9.0 stored only the scheme and host, and records made by those versions stay that way.

Many sites send only their domain. Top 10 counts these visits as the homepage of that site. It also stores only the domain for `android-app` and `ios-app` sources and for addresses longer than 320 characters.

- A leading `www.` is removed, so `www.example.com` and `example.com` are one website.
- Referrers from your own site are ignored.
- Only `http`, `https`, `android-app` and `ios-app` sources are recorded.
- Invalid values, and values longer than 512 characters, are ignored.

Visits with no referrer, such as direct visits and links from sources that hide the referrer, are not recorded as a source.

## Why search terms are not shown

Google, Bing, DuckDuckGo and most other search engines send only their domain, such as `https://www.google.com/`, when a visitor clicks a result. The words the visitor searched for are not part of the referrer, so Top 10 cannot record or display them.

For a visit from a search engine, Top 10 shows the engine and the post the visitor reached. To see which searches lead to your site, use [Google Search Console](https://search.google.com/search-console) or [Bing Webmaster Tools](https://www.bing.com/webmasters). They report totals for searches and pages, not the term behind an individual visit.

## Where to see your referral traffic

- **Referrers screen:** the **Referrers** item in the Top 10 admin menu lists your referring websites with their views. Click a website to see its pages, the posts each page sent visitors to and the views for each. The website list also shows how many referring pages each website has, and both lists show the date each one last sent a visitor. You can search both lists, sort them by any column, and delete single or selected rows. Search covers the referring address, and on a website's list the destination post title. The lists show 50 rows per page, which you can change under **Screen Options**, up to 100. It is visible to users with the `manage_options` capability.
- **Statistics screen:** an **External referrers** panel below the table shows the top 20 websites for the date range selected in the statistics filter. It is visible to users with the `manage_options` capability.
- **Post editor:** the Top 10 metabox shows up to 10 top external referrers for that post, to users who can edit it.

## Retention

Referrer counts are kept for the **Visits log retention period** set in [Maintenance options](https://webberzone.com/support/knowledgebase/top-10-maintenance-options/). The default is 30 days. The scheduled maintenance job removes older rows and any source that no longer has counts. Each screen notes that it shows referrers recorded within that period.

Use the `tptn_log_retention_days` filter to change the period in code.

## Privacy

Top 10 does not use tracking cookies and does not store IP addresses or user agents for referrer tracking. The stored data is limited to the referring page address, the post, the site and the date. A page path can contain personal information, such as a username. Review your site's privacy information for the features you enable. This description does not determine your site's legal obligations.

## Removing the data

Turning the setting off stops new referrers from being recorded and keeps the counts already stored until retention removes them. To delete them sooner, delete rows on the **Referrers** screen, or click **Empty referrer log** above the list to delete them all. This affects the current site only and does not change view counts. Uninstalling Top 10 removes the referrer tables only when **Delete counter data on uninstall** is enabled.

## See also

- [Unique visitors in Top 10 Pro](https://webberzone.com/support/knowledgebase/unique-visitors-in-top-10/)
- [Trackers in Top 10](https://webberzone.com/support/knowledgebase/trackers-in-top-10/)
