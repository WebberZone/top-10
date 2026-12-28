---
slug: top-10-maintenance-options
title: "Top 10 Settings: Maintenance"
products: [top-10]
sections: ["01-top-10-getting-started"]
tags: [settings, top-10, top-10-settings]
status: publish
order: 0
featured_image: "https://webberzone.com/wp-content/uploads/2019/02/Top-10-Maintenance-options-v2.6.1.png"
toc: true
---

[toc]

The [Top 10](https://webberzone.com/plugins/top-10/) database tables can build up over time, particularly on busy sites. The **Maintenance** section contains options to schedule automatic pruning of old data.

## Enable scheduled maintenance

Enabling maintenance will automatically delete old entries from the database tables on the schedule you configure. It makes use of [WordPress' built-in cron](https://developer.wordpress.org/plugins/cron/).

## Daily table retention period (Pro)

Controls how many days of data are kept in the daily table (`wp_top_ten_daily`). The table stores one row per post per hour, containing that hour's weighted view total. It stays relatively compact. The default is **180 days**.

Enter a number of days and save. Enter `0` to fall back to the default. You can also override the default via **wp-config.php**:

```php
define( 'TOP_TEN_STORE_DATA', 90 );
```

Or via filter in your theme's functions.php or a mu-plugin:

```php
add_filter( 'tptn_maintenance_days', function( $days ) {
    return 90;
} );
```

## Visits log retention period (Pro)

Controls how many days of rows are kept in the visits log table (`wp_top_ten_visits_log`). The log stores one row per accepted tracker request, including its weight. When sampling is active, selected browser views are represented by weighted rows; skipped views create no row. Feed and other unsampled views are recorded individually. The log grows with the volume of recorded requests.

After aggregation, each row's weighted count is reflected in the count tables, while the log remains available as an audit trail. The default retention is **30 days**, deliberately shorter than the daily table's.

The same period applies to [external referrer](https://webberzone.com/support/knowledgebase/referrer-tracking-in-top-10/) counts, which are removed once they are older than the retention period.

Enter a number of days and save. Enter `0` to fall back to the default. You can also override the default via **wp-config.php**:

```php
define( 'TOP_TEN_LOG_STORE_DATA', 7 );
```

Or via filter:

```php
add_filter( 'tptn_log_retention_days', function( $days ) {
    return 7;
} );
```

## Time to run maintenance

The two options allow you to set the Hour and Minute of the day when the cron will run.

## Run maintenance

Choose between Daily, Weekly, Fortnightly or Monthly to run the cron task.

## See also

- [`tptn_maintenance_days`](https://webberzone.dev/top-10/hooks/tptn_maintenance_days/)
- [`tptn_log_retention_days`](https://webberzone.dev/top-10/hooks/tptn_log_retention_days/)
