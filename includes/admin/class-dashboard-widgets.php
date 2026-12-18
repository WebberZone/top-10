<?php
/**
 * Dashboard Widgets class.
 *
 * @package WebberZone\Top_Ten\Admin
 */

namespace WebberZone\Top_Ten\Admin;

use WebberZone\Top_Ten\Util\Helpers;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Registers the Top 10 dashboard widgets and At a Glance items.
 *
 * @since 3.3.0
 */
class Dashboard_Widgets {

	/**
	 * Constructor class.
	 *
	 * @since 3.3.0
	 */
	public function __construct() {
		add_filter( 'wp_dashboard_setup', array( $this, 'wp_dashboard_setup' ) );
		add_filter( 'wp_network_dashboard_setup', array( $this, 'wp_network_dashboard_setup' ) );
		add_filter( 'dashboard_glance_items', array( $this, 'dashboard_glance_items' ) );
		add_action( 'admin_head-index.php', array( $this, 'dashboard_glance_styles' ) );
	}

	/**
	 * Clear cached network dashboard widget output.
	 *
	 * @since 4.5.0
	 */
	public static function clear_network_dashboard_cache() {
		update_site_option( 'tptn_network_dashboard_cache_version', wp_generate_uuid4() );
		delete_site_transient( 'tptn_network_popular_posts_count' );
	}

	/**
	 * Add Top 10 views from the current hour to the At a Glance widget.
	 *
	 * @since 4.3.0
	 *
	 * @param string[] $items Array of extra At a Glance items.
	 * @return string[] Modified array of extra At a Glance items.
	 */
	public function dashboard_glance_items( $items ) {
		if ( ! current_user_can( 'manage_options' ) && ! \tptn_get_option( 'show_count_non_admins' ) ) {
			return $items;
		}

		$current_hour = current_time( 'Y-m-d H' );
		$hour_views   = self::get_current_hour_views();
		$day_views    = self::get_views_for_period( current_time( 'Y-m-d 00' ), $current_hour );

		$items[] = self::get_glance_item(
			$hour_views,
			/* translators: %s: Number of views in the last hour. */
			_n( '%s view in the last hour', '%s views in the last hour', $hour_views, 'top-10' ),
			admin_url( 'admin.php?page=tptn_dashboard' )
		);

		$items[] = self::get_glance_item(
			$day_views,
			/* translators: %s: Number of views in the past day. */
			_n( '%s view in the past day', '%s views in the past day', $day_views, 'top-10' ),
			wp_nonce_url(
				add_query_arg(
					array(
						'page'                  => 'tptn_dashboard',
						'post-date-filter-from' => current_time( 'd M Y' ),
						'post-date-filter-to'   => current_time( 'd M Y' ),
					),
					admin_url( 'admin.php' )
				),
				'tptn-dashboard'
			)
		);

		return $items;
	}

	/**
	 * Add a better icon for Top 10 At a Glance items.
	 *
	 * @since 4.3.0
	 */
	public function dashboard_glance_styles() {
		?>
		<style>
			#dashboard_right_now li a.tptn-glance-views:before {
				content: "\f239";
				content: "\f239" / "";
			}
		</style>
		<?php
	}

	/**
	 * Get the number of views recorded in the current hour.
	 *
	 * Top 10 stores daily counts in hourly buckets, so this returns the current
	 * hour bucket rather than a rolling 60-minute window.
	 *
	 * @since 4.3.0
	 *
	 * @return int Number of views in the current hour.
	 */
	public static function get_current_hour_views() {
		return self::get_views_for_period( current_time( 'Y-m-d H' ), current_time( 'Y-m-d H' ) );
	}

	/**
	 * Get the number of views recorded in a period.
	 *
	 * @since 4.3.0
	 *
	 * @param string $from_hour Start hour in Y-m-d H format.
	 * @param string $to_hour   End hour in Y-m-d H format.
	 * @return int Number of views in the period.
	 */
	public static function get_views_for_period( $from_hour, $to_hour ) {
		global $wpdb;

		$table = $wpdb->base_prefix . 'top_ten_daily';
		$sql   = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT SUM(cntaccess) FROM {$table} WHERE dp_date >= %s AND dp_date <= %s AND blog_id = %d",
			$from_hour,
			$to_hour,
			get_current_blog_id()
		);
		$views = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		return (int) $views;
	}

	/**
	 * Build a Top 10 At a Glance item.
	 *
	 * @since 4.3.0
	 *
	 * @param int    $views Views.
	 * @param string $label Label with a %s placeholder for the formatted count.
	 * @param string $url   Link URL.
	 * @return string At a Glance item markup.
	 */
	public static function get_glance_item( $views, $label, $url ) {
		if ( class_exists( '\\WebberZone\\Top_Ten\\Pro\\Visit_Sampling' ) && \WebberZone\Top_Ten\Pro\Visit_Sampling::is_estimated() ) {
			$label .= ' (' . __( 'estimated', 'top-10' ) . ')';
		}
		return sprintf(
			'<a class="tptn-glance-views" href="%1$s">%2$s</a>',
			esc_url( $url ),
			esc_html( sprintf( $label, Helpers::number_format_i18n( $views ) ) )
		);
	}

	/**
	 * Function to add the widgets to the Dashboard.
	 *
	 * @since 3.3.0
	 */
	public static function wp_dashboard_setup() {

		/**
		 * Filter whether to register the dashboard widgets.
		 *
		 * @since 3.3.0
		 *
		 * @param bool $dashboard_setup Whether to register the dashboard widgets.
		 */
		$dashboard_setup = apply_filters( 'tptn_dashboard_setup', true );

		if ( $dashboard_setup && ( current_user_can( 'manage_options' ) || \tptn_get_option( 'show_count_non_admins' ) ) ) {

			// Add the overall popular posts widget.
			wp_add_dashboard_widget(
				'tptn_overall_dashboard',
				__( 'Top 10 - Overall Popular Posts', 'top-10' ),
				array( __CLASS__, 'popular_posts_widget' ),
				array( __CLASS__, 'pop_display' )
			);

			// Add the daily popular posts widget.
			wp_add_dashboard_widget(
				'tptn_daily_dashboard',
				/* translators: %s: Custom period label (e.g. Daily, Custom (7 days)). */
				sprintf( __( 'Top 10 - %s Popular Posts', 'top-10' ), Helpers::get_daily_range_label( 1 ) ),
				array( __CLASS__, 'popular_posts_widget_daily' ),
				array( __CLASS__, 'pop_display' )
			);

			// Add the mini views overview widget.
			wp_add_dashboard_widget(
				'tptn_views_over_time_dashboard',
				__( 'Top 10 Views Overview', 'top-10' ),
				array( __CLASS__, 'views_over_time_widget' ),
			);
		}
	}

	/**
	 * Function to add the widgets to the Network Dashboard.
	 *
	 * @since 4.2.0
	 */
	public static function wp_network_dashboard_setup() {

		/**
		 * Filter whether to register the network dashboard widgets.
		 *
		 * @since 4.2.0
		 *
		 * @param bool $dashboard_setup Whether to register the network dashboard widgets.
		 */
		$dashboard_setup = apply_filters( 'tptn_network_dashboard_setup', true );

		if ( $dashboard_setup && current_user_can( 'manage_network' ) ) {

			// Add the overall popular posts widget.
			wp_add_dashboard_widget(
				'tptn_network_overall_dashboard',
				__( 'Top 10 - Network Popular Posts', 'top-10' ),
				array( __CLASS__, 'network_popular_posts_widget' ),
				array( __CLASS__, 'pop_display' )
			);

			// Add the daily popular posts widget.
			wp_add_dashboard_widget(
				'tptn_network_daily_dashboard',
				/* translators: %s: Custom period label (e.g. Daily, Custom (7 days)). */
				sprintf( __( 'Top 10 - Network %s Popular Posts', 'top-10' ), Helpers::get_daily_range_label( 1 ) ),
				array( __CLASS__, 'network_popular_posts_widget_daily' ),
				array( __CLASS__, 'pop_display' )
			);

			// Add the mini views overview widget to network dashboard.
			wp_add_dashboard_widget(
				'tptn_network_views_over_time_dashboard',
				__( 'Top 10 Network Views Overview', 'top-10' ),
				array( __CLASS__, 'views_over_time_widget' ),
			);
		}
	}

	/**
	 * Format the measured visitor count for one dashboard list row.
	 *
	 * @since 4.7.0
	 *
	 * @param array $result  Statistics row.
	 * @param int   $blog_id Site ID.
	 * @param bool  $daily   Whether the row covers today's period.
	 * @param array $coverage_cache Coverage statuses for this dashboard list.
	 * @return string Visitor suffix, or empty when unmeasured.
	 */
	private static function format_visitor_count( $result, $blog_id, $daily, &$coverage_cache ) {
		$visitor_key = $daily ? 'daily_visitors' : 'total_visitors';
		if ( ! isset( $result[ $visitor_key ] ) || ! class_exists( 'WebberZone\\Top_Ten\\Pro\\Unique_Visitors' ) ) {
			return '';
		}

		$today = $daily ? current_time( 'Y-m-d' ) : null;
		$key   = $blog_id . ':' . (string) $today;
		if ( ! isset( $coverage_cache[ $key ] ) ) {
			$coverage_cache[ $key ] = \WebberZone\Top_Ten\Pro\Unique_Visitors::get_coverage_status( $blog_id, $today, $today, 0 );
		}
		$coverage = $coverage_cache[ $key ];
		if ( 'unavailable' === $coverage ) {
			return '';
		}

		$output = ' · ' . Helpers::number_format_i18n( $result[ $visitor_key ] ) . ' ' . __( 'visitors', 'top-10' );
		return 'partial' === $coverage ? $output . Helpers::get_partial_label( $blog_id ) : $output;
	}

	/**
	 *  Create the Dashboard Widget and content of the Popular pages
	 *
	 * @since 3.3.0
	 *
	 * @param   bool $daily  Switch for Custom Period or Overall popular posts.
	 * @param   int  $page   Which page of the lists are on.
	 * @param   int  $limit  Maximum number of posts per page.
	 * @param   bool $widget Is this a WordPress widget.
	 * @param   bool $network Whether to show network-wide posts.
	 * @return  string Formatted list of popular posts
	 */
	public static function pop_display( $daily = false, $page = 0, $limit = 0, $widget = true, $network = false ) {

		if ( ! $limit ) {
			$limit = \tptn_get_option( 'limit' );
		}

		$cache_key = '';
		$cache_ttl = 0;
		if ( $network && $widget ) {
			/**
			 * Filters how long the network dashboard widget output is cached.
			 *
			 * @since 4.5.0
			 *
			 * @param int $cache_ttl Cache lifetime in seconds. Default 15 minutes.
			 */
			$cache_ttl = max( 0, (int) apply_filters( 'tptn_network_dashboard_cache_ttl', 15 * MINUTE_IN_SECONDS ) );
			$cache_key = 'tptn_network_dashboard_' . md5(
				(string) wp_json_encode(
					array(
						'version'   => get_site_option( 'tptn_network_dashboard_cache_version', '1' ),
						'daily'     => (bool) $daily,
						'orderby'   => $daily ? 'daily_count' : 'total_count',
						'order'     => 'DESC',
						'from_date' => current_time( 'Y-m-d' ),
						'to_date'   => current_time( 'Y-m-d' ),
						'page'      => (int) $page,
						'limit'     => (int) $limit,
					)
				)
			);

			if ( $cache_ttl > 0 ) {
				$cached = get_site_transient( $cache_key );
				if ( false !== $cached ) {
					return $cached;
				}
			}
		}

		$args   = array();
		$visits = 'total_count';
		if ( $daily ) {
			$args['orderby'] = 'daily_count';
			$visits          = 'daily_count';
		}
		$statistics_table = new Statistics_Table( $network );
		$results          = $statistics_table->get_popular_posts( $limit, $page + 1, $args );

		$output = '<div id="tptn_popular_posts' . ( $daily ? '_daily' : '' ) . '">';

		if ( $results ) {
			$visitor_coverage = array();
			$output          .= '<ul>';
			foreach ( $results as $result ) {
				if ( ! absint( $result[ $visits ] ) ) {
					continue;
				}

				$context_key = class_exists( 'WebberZone\\Top_Ten\\Pro\\Sitewide_Database' ) && \WebberZone\Top_Ten\Pro\Sitewide_Database::is_available()
					? \WebberZone\Top_Ten\Pro\Sitewide_Database::get_context_key( $result['ID'], $result['blog_id'] ?? null )
					: '';

				// Handle network context differently.
				if ( $network ) {
					// Check if blog exists.
					$blog_details = get_blog_details( $result['blog_id'] );
					if ( ! $blog_details ) {
						continue; // Skip if blog doesn't exist.
					}

					if ( '' !== $context_key ) {
						$label   = \WebberZone\Top_Ten\Pro\Sitewide_Database::get_context_label( $context_key );
						$output .= '<li>' . esc_html( $label ) . ' <span class="tptn-sitewide-label">(' . esc_html__( 'site-wide', 'top-10' ) . ')</span>';
					} else {
						// Get post from specific blog.
						$post = get_blog_post( $result['blog_id'], $result['ID'] );
						if ( ! $post || 'publish' !== $post->post_status ) {
							continue; // Skip if post doesn't exist or isn't published.
						}

						$output .= '<li><a href="' . get_blog_permalink( $result['blog_id'], $result['ID'] ) . '">' . esc_html( $post->post_title ) . '</a>';
					}
					$output .= ' (' . Helpers::number_format_i18n( $result[ $visits ] ) . ')';
					if ( get_blog_option( (int) $result['blog_id'], 'tptn_sampling_estimates', false ) ) {
						$output .= ' <span class="description">' . esc_html__( '(estimated)', 'top-10' ) . '</span>';
					}
					$output .= self::format_visitor_count( $result, (int) $result['blog_id'], $daily, $visitor_coverage );
					$output .= ' <span class="tptn-blog-name">- ' . esc_html( $blog_details->blogname ) . '</span>';
					$output .= '</li>';
				} else {
					// Single site context.
					if ( '' !== $context_key ) {
						$label   = \WebberZone\Top_Ten\Pro\Sitewide_Database::get_context_label( $context_key );
						$output .= '<li>' . esc_html( $label ) . ' <span class="tptn-sitewide-label">(' . esc_html__( 'site-wide', 'top-10' ) . ')</span>';
					} else {
						if ( ! get_post_status( $result['ID'] ) ) {
							continue;
						}
						$output .= '<li><a href="' . get_permalink( $result['ID'] ) . '">' . get_the_title( $result['ID'] ) . '</a>';
					}
					$output .= ' (' . Helpers::number_format_i18n( $result[ $visits ] ) . ')';
					if ( class_exists( '\\WebberZone\\Top_Ten\\Pro\\Visit_Sampling' ) && \WebberZone\Top_Ten\Pro\Visit_Sampling::is_estimated() ) {
						$output .= ' <span class="description">' . esc_html__( '(estimated)', 'top-10' ) . '</span>';
					}
					$output .= self::format_visitor_count( $result, get_current_blog_id(), $daily, $visitor_coverage );
					$output .= '</li>';
				}
			}
			$output .= '</ul>';
		}

		$output .= '<p style="text-align:center">';

		if ( $daily ) {
			if ( $network ) {
				$output .= '<a href="' . network_admin_url( 'admin.php?page=tptn_network_pop_posts_page&orderby=daily_count&order=desc' ) . '">' . __( 'View all network daily popular posts', 'top-10' ) . '</a>';
			} else {
				$output .= '<a href="' . esc_url(
					add_query_arg(
						array(
							'page'                  => 'tptn_popular_posts',
							'orderby'               => 'daily_count',
							'order'                 => 'desc',
							'post-date-filter-from' => current_time( 'd M Y' ),
							'post-date-filter-to'   => current_time( 'd M Y' ),
						),
						admin_url( 'admin.php' )
					)
				) . '">' . __( 'View all daily popular posts', 'top-10' ) . '</a>';
			}
		} elseif ( $network ) {
				$output .= '<a href="' . network_admin_url( 'admin.php?page=tptn_network_pop_posts_page&orderby=total_count&order=desc' ) . '">' . __( 'View all network popular posts', 'top-10' ) . '</a>';
		} else {
			$output .= '<a href="' . admin_url( 'admin.php?page=tptn_popular_posts&orderby=total_count&order=desc' ) . '">' . __( 'View all popular posts', 'top-10' ) . '</a>';
		}

		$output .= '</p>';

		$output .= '<p style="text-align:center;border-top: #000 1px solid">';

		/* translators: 1: Top 10 page link. */
		$output .= sprintf( __( 'Popular posts by <a href="%s" target="_blank">Top 10 plugin</a>', 'top-10' ), esc_url( 'https://webberzone.com/plugins/top-10/' ) );
		$output .= '</p>';
		$output .= '</div>';

		/**
		 *  Filters the dashboard widget output
		 *
		 * @since   3.3.0
		 *
		 * @param   string   $output  Widget output
		 * @param   bool     $daily   Is this a daily widget
		 * @param   int      $page    Page number
		 * @param   int      $limit   Limit of posts
		 * @param   bool     $widget  Is this a widget
		 * @param   bool     $network Is this network-wide
		 */
		$output = apply_filters( 'tptn_popular_posts_widget_output', $output, $daily, $page, $limit, $widget, $network );

		if ( $network && $widget && $cache_ttl > 0 ) {
			set_site_transient( $cache_key, $output, $cache_ttl );
		}

		return $output;
	}


	/**
	 * Widget for Popular Posts.
	 *
	 * @since 3.3.0
	 */
	public static function popular_posts_widget() {
		echo self::pop_display( false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}


	/**
	 * Widget for Custom Period Popular Posts.
	 *
	 * @since 3.3.0
	 */
	public static function popular_posts_widget_daily() {
		echo self::pop_display( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Widget for Network Popular Posts.
	 *
	 * @since 4.2.0
	 */
	public static function network_popular_posts_widget() {
		echo self::pop_display( false, 0, 0, true, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Widget for Network Custom Period Popular Posts.
	 *
	 * @since 4.2.0
	 */
	public static function network_popular_posts_widget_daily() {
		echo self::pop_display( true, 0, 0, true, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Widget for Views Overview (mini chart).
	 *
	 * @since 4.2.0
	 */
	public static function views_over_time_widget() {
		global $tptn_freemius;

		$output = '<div class="tptn-views-over-time-widget">';

		if ( ! $tptn_freemius->is_paying() ) {
			$output .= sprintf(
				'<div class="tptn-views-over-time-chart-placeholder" style="height:150px;margin-bottom:15px;border:1px dashed #ccd0d4;background:#f8f9fa;display:flex;align-items:center;justify-content:center;color:#6c757d;font-style:italic;">%s</div>',
				esc_html__( 'Upgrade to Top 10 Pro to see your views over time chart here.', 'top-10' )
			);
			$output .= sprintf(
				'<p style="text-align:center;"><a class="button button-primary" href="%s">%s</a></p>',
				esc_url( $tptn_freemius->get_upgrade_url() ),
				esc_html__( 'Upgrade to Pro', 'top-10' )
			);
		}

		$output .= '</div>';

		/**
		 * Filters the views over time widget content.
		 *
		 * @since 4.2.0
		 *
		 * @param string $output The widget content.
		 */
		$output = apply_filters( 'tptn_views_over_time_widget_content', $output );

		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
