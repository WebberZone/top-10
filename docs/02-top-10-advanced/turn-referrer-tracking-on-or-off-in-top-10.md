---
slug: turn-referrer-tracking-on-or-off-in-top-10
title: "How to turn referrer tracking on or off in Top 10 Pro"
products: [top-10]
sections: ["02-top-10-advanced"]
tags: [pro, privacy, referrers, top-10]
status: publish
order: 0
---

Referrer tracking in [Top 10 Pro](https://webberzone.com/plugins/top-10/pro/) records which external pages send visitors to your posts. It is off by default, and you need an active Top 10 Pro license to use it. On a multisite network, you set it for each site.

## Turn referrer tracking on

1. In your WordPress admin, go to **Top 10 → Settings** and open the **Counter/Tracker** tab.
2. Check **Track external referrers**.
3. Save your changes.
4. Clear your page cache and CDN cache. Cached pages do not send referrers until they are rebuilt.

The **Referrers** item then appears in the Top 10 menu. It fills as visitors arrive from other sites.

## Turn referrer tracking off

1. Go to **Top 10 → Settings** and open the **Counter/Tracker** tab.
2. Uncheck **Track external referrers**.
3. Save your changes.

Top 10 stops recording new referrers. View counting continues as before.

## Delete the recorded referrers

Turning the setting off does not delete what Top 10 has already recorded. To delete it, go to **Top 10 → Referrers**, click **Empty referrer log** and confirm. This removes the referrer log for the current site only and does not change your view counts. You cannot undo it.

If you do not empty the log and **Enable scheduled maintenance** is on, Top 10 removes old records after the [visits log retention period](https://webberzone.com/support/knowledgebase/top-10-maintenance-options/).

## What Top 10 records

Top 10 records the address of the referring page without its query string or fragment. Page paths can contain personal information, such as a username, so check your site's privacy notice before you turn tracking on. See [How to track referrers in WordPress using Top 10 Pro](https://webberzone.com/support/knowledgebase/referrer-tracking-in-top-10/) for the storage rules and reports.
