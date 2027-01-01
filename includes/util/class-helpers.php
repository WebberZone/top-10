<?php
/**
 * Helpers class.
 *
 * @package WebberZone\Top_Ten\Util
 */

namespace WebberZone\Top_Ten\Util;

use Jaybizzle\CrawlerDetect\CrawlerDetect;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Helpers class.
 *
 * @since 3.3.0
 */
class Helpers {

	/**
	 * Constructor class.
	 *
	 * @since 3.3.0
	 */
	public function __construct() {
	}

	/**
	 * Retrieve the from date for the query
	 *
	 * @since 2.6.0
	 *
	 * @param string    $time        A date/time string.
	 * @param int       $daily_range Daily range.
	 * @param int       $hour_range  Hour range.
	 * @param bool|null $daily_midnight Whether to use calendar days. Null uses the global setting.
	 * @return string From date
	 */
	public static function get_from_date( $time = null, $daily_range = null, $hour_range = null, $daily_midnight = null ) {

		$current_time = isset( $time ) ? strtotime( $time ) : strtotime( current_time( 'mysql' ) );
		$daily_range  = isset( $daily_range ) ? absint( $daily_range ) : (int) \tptn_get_option( 'daily_range' );
		$hour_range   = isset( $hour_range ) ? absint( $hour_range ) : (int) \tptn_get_option( 'hour_range' );

		if ( $daily_midnight ?? \tptn_get_option( 'daily_midnight' ) ) {
			$from_date = $current_time - ( max( 0, ( $daily_range - 1 ) ) * DAY_IN_SECONDS );
			$from_date = gmdate( 'Y-m-d 0:0:0', $from_date );
		} else {
			$from_date = $current_time - ( $daily_range * DAY_IN_SECONDS + $hour_range * HOUR_IN_SECONDS );
			$format    = isset( $time ) && false === $daily_midnight ? 'Y-m-d H:i:s' : 'Y-m-d H:0:0';
			$from_date = gmdate( $format, $from_date );
		}

		/**
		 * Retrieve the from date for the query
		 *
		 * @since 2.6.0
		 *
		 * @param string $from_date   From date.
		 * @param string $time        A date/time string.
		 * @param int    $daily_range Daily range.
		 * @param int    $hour_range  Hour range.
		 * @param bool|null $daily_midnight Whether to use calendar days. Null uses the global setting.
		 */
		return apply_filters( 'tptn_get_from_date', $from_date, $time, $daily_range, $hour_range, $daily_midnight );
	}

	/**
	 * Get a human-readable label for a custom period range.
	 *
	 * @since 4.3.2
	 *
	 * @param int|null $daily_range Number of days. Defaults to the 'daily_range' option.
	 * @return string 'Daily' when the range is 1 day, else 'Custom (N days)'.
	 */
	public static function get_daily_range_label( $daily_range = null ) {
		$daily_range = isset( $daily_range ) ? absint( $daily_range ) : (int) \tptn_get_option( 'daily_range', 1 );

		if ( 1 === $daily_range ) {
			return __( 'Daily', 'top-10' );
		}

		return sprintf(
			/* translators: %d: Number of days. */
			__( 'Custom (%d days)', 'top-10' ),
			$daily_range
		);
	}


	/**
	 * Get the "(partial)" suffix for unique visitor counts, with an explanatory tooltip.
	 *
	 * @since 4.8.0
	 *
	 * @param int $blog_id Optional. Site ID. Default current site.
	 * @return string HTML suffix.
	 */
	public static function get_partial_label( $blog_id = 0 ) {
		static $titles = array();

		$blog_id = $blog_id ? (int) $blog_id : get_current_blog_id();
		if ( ! isset( $titles[ $blog_id ] ) ) {
			$start = get_current_blog_id() === $blog_id ? get_option( 'tptn_unique_visitor_coverage_start' ) : get_blog_option( $blog_id, 'tptn_unique_visitor_coverage_start' );

			$titles[ $blog_id ] = empty( $start['started_at'] )
				? __( 'Some days in this period were not counted, so the real number may be higher.', 'top-10' )
				: sprintf(
					/* translators: %s: Date unique visitor counting started. */
					__( 'Unique visitors are counted from %s. Earlier visits, and days when counting was off, are not included.', 'top-10' ),
					mysql2date( get_option( 'date_format' ), $start['started_at'] )
				);
		}

		return sprintf(
			' <span title="%1$s" style="cursor:help">(%2$s)</span>',
			esc_attr( $titles[ $blog_id ] ),
			esc_html__( 'partial', 'top-10' )
		);
	}

	/**
	 * Convert float number to format based on the locale if number_format_count is true.
	 *
	 * @since 2.6.0
	 * @since 4.4.0 Added the `$style` parameter.
	 *
	 * @param float       $number   The number to convert based on locale.
	 * @param int         $decimals Optional. Precision of the number of decimal places. Default 0.
	 * @param string|null $style    Optional. 'full' or 'abbreviated'. Default null, which uses the
	 *                              `number_format_style` setting.
	 * @return string Converted number in string format.
	 */
	public static function number_format_i18n( $number, $decimals = 0, $style = null ) {

		$formatted = (float) $number;
		$style     = $style ? $style : \tptn_get_option( 'number_format_style', 'full' );

		if ( 'abbreviated' === $style ) {
			$formatted = self::abbreviate_number( $formatted );
		} elseif ( \tptn_get_option( 'number_format_count' ) ) {
			$formatted = number_format_i18n( (float) $formatted );
		}

		/**
		 * Filters the number formatted based on the locale.
		 *
		 * @since 2.6.0
		 *
		 * @param string $formatted Converted number in string format.
		 * @param float  $number    The number to convert based on locale.
		 * @param int    $decimals  Precision of the number of decimal places.
		 */
		return apply_filters( 'number_format_i18n', $formatted, $number, $decimals );
	}

	/**
	 * Abbreviate a number, e.g. 1200 becomes 1.2k and 3400000 becomes 3.4M.
	 *
	 * The decimal separator is locale-aware via number_format_i18n().
	 *
	 * @since 4.4.0
	 *
	 * @param float|int $number   The number to abbreviate.
	 * @param int       $decimals Optional. Maximum number of decimal places. Default 1.
	 * @return string Abbreviated number, e.g. 1.2k, 3.4M. Numbers below the lowest
	 *                threshold are returned locale-formatted without a suffix.
	 */
	public static function abbreviate_number( $number, $decimals = 1 ) {
		$number   = (float) $number;
		$decimals = absint( $decimals );

		/**
		 * Filters the abbreviation thresholds and suffixes.
		 *
		 * @since 4.4.0
		 *
		 * @param array $abbreviations Array of divisor => suffix pairs, checked in descending order of divisor.
		 * @param float $number        The number being abbreviated.
		 */
		$abbreviations = apply_filters(
			'tptn_number_format_abbreviations',
			array(
				1000000000 => 'B',
				1000000    => 'M',
				1000       => 'k',
			),
			$number
		);
		krsort( $abbreviations, SORT_NUMERIC );

		/**
		 * Filters the number of decimal places used when abbreviating a number.
		 *
		 * @since 4.4.0
		 *
		 * @param int   $decimals Maximum number of decimal places.
		 * @param float $number   The number being abbreviated.
		 */
		$decimals = absint( apply_filters( 'tptn_abbreviate_number_decimals', $decimals, $number ) );

		$divisors = array_keys( $abbreviations );

		foreach ( $divisors as $i => $divisor ) {
			if ( abs( $number ) >= $divisor ) {
				$value = round( $number / $divisor, $decimals );

				// Rounding can push the value into the next tier, e.g. 999950 => 1000k. Bump it to 1M instead.
				if ( $i > 0 && abs( $value ) * $divisor >= $divisors[ $i - 1 ] ) {
					$divisor = $divisors[ $i - 1 ];
					$value   = round( $number / $divisor, $decimals );
				}

				$suffix    = $abbreviations[ $divisor ];
				$precision = ( floor( $value ) === $value ) ? 0 : $decimals;

				return number_format_i18n( $value, $precision ) . $suffix;
			}
		}

		return number_format_i18n( $number );
	}

	/**
	 * Convert a string to CSV.
	 *
	 * @since 2.9.0
	 *
	 * @param array  $input Input string.
	 * @param string $delimiter Delimiter.
	 * @param string $enclosure Enclosure.
	 * @param string $terminator Terminating string.
	 * @return string CSV string.
	 */
	public static function str_putcsv( $input, $delimiter = ',', $enclosure = '"', $terminator = "\n" ) {
		// First convert associative array to numeric indexed array.
		$work_array = array();
		foreach ( $input as $key => $value ) {
			$work_array[] = $value;
		}

		$string     = '';
		$input_size = count( $work_array );

		for ( $i = 0; $i < $input_size; $i++ ) {
			// Nested array, process nest item.
			if ( is_array( $work_array[ $i ] ) ) {
				$string .= self::str_putcsv( $work_array[ $i ], $delimiter, $enclosure, $terminator );
			} else {
				switch ( gettype( $work_array[ $i ] ) ) {
					case 'NULL':
						$formatted = '';
						break;
					case 'boolean':
						$formatted = ( true === $work_array[ $i ] ) ? 'true' : 'false';
						break;
					case 'integer':
						$formatted = (string) (int) $work_array[ $i ];
						break;
					case 'double':
						$formatted = number_format( (float) $work_array[ $i ], 2, '.', '' );
						break;
					case 'string':
						$formatted = str_replace( $enclosure, $enclosure . $enclosure, (string) $work_array[ $i ] );
						break;
					default:
						$formatted = '';
						break;
				}
				$string .= $enclosure . $formatted . $enclosure;
				$string .= ( $i < ( $input_size - 1 ) ) ? $delimiter : $terminator;
			}
		}

		return $string;
	}

	/**
	 * Truncate a string to a certain length.
	 *
	 * @since 2.5.4
	 *
	 * @param  string $input String to truncate.
	 * @param  int    $count Maximum number of characters to take.
	 * @param  string $more What to append if $input needs to be trimmed.
	 * @param  bool   $break_words Optionally choose to break words.
	 * @return string Truncated string.
	 */
	public static function trim_char( $input, $count = 60, $more = '&hellip;', $break_words = false ) {
		$input = wp_strip_all_tags( $input, true );
		if ( 0 === $count ) {
			return '';
		}
		if ( mb_strlen( $input ) > $count && $count > 0 ) {
			$count -= min( $count, mb_strlen( $more ) );
			if ( ! $break_words ) {
				$input = preg_replace( '/\s+?(\S+)?$/u', '', mb_substr( $input, 0, $count + 1 ) );
			}
			$input = mb_substr( $input, 0, $count ) . $more;
		}
		/**
		 * Filters truncated string.
		 *
		 * @since 2.4.0
		 *
		 * @param string $input String to truncate.
		 * @param int $count Maximum number of characters to take.
		 * @param string $more What to append if $input needs to be trimmed.
		 * @param bool $break_words Optionally choose to break words.
		 */
		return apply_filters( 'tptn_trim_char', $input, $count, $more, $break_words );
	}

	/**
	 * Get the WP_Query arguments.
	 *
	 * @return array WP_Query arguments.
	 */
	public static function get_wp_query_arguments() {
		$arguments = array(
			// Author Parameters.
			'author'              => '',
			'author_name'         => '',
			'author__in'          => array(),
			'author__not_in'      => array(),

			// Category Parameters.
			'cat'                 => '',
			'category_name'       => '',
			'category__and'       => array(),
			'category__in'        => array(),
			'category__not_in'    => array(),

			// Tag Parameters.
			'tag'                 => '',
			'tag_id'              => '',
			'tag__and'            => array(),
			'tag__in'             => array(),
			'tag__not_in'         => array(),
			'tag_slug__and'       => array(),
			'tag_slug__in'        => array(),

			// Search Parameters.
			'search_columns'      => array(),
			'exact'               => false,
			'sentence'            => false,

			// Post & Page Parameters.
			'p'                   => '',
			'name'                => '',
			'page_id'             => '',
			'pagename'            => '',
			'post__in'            => array(),
			'post__not_in'        => array(),
			'post_parent'         => '',
			'post_parent__in'     => array(),
			'post_parent__not_in' => array(),
			'post_name__in'       => array(),

			// Password Parameters.
			'has_password'        => false,
			'post_password'       => null,

			// Post Type Parameters.
			'post_type'           => '',

			// Status Parameters.
			'post_status'         => '',

			// Comment Parameters.
			'comment_count'       => '',

			// Pagination Parameters.
			'posts_per_page'      => '',

			// Order & Orderby Parameters.
			'orderby'             => '',
			'order'               => '',

			// Date Parameters.
			'year'                => '',
			'monthnum'            => '',
			'day'                 => '',
			'hour'                => '',
			'minute'              => '',
			'second'              => '',

			// Custom Field (post meta) Parameters.
			'meta_key'            => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'          => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'meta_value_num'      => '',
			'meta_compare'        => '',
		);

		return $arguments;
	}

	/**
	 * Parse WP_Query variables to parse comma separated list of IDs and convert them to arrays as needed by WP_Query.
	 *
	 * @param array $query_vars Defined query variables.
	 * @return array Complete query variables with undefined ones filled in empty.
	 */
	public static function parse_wp_query_arguments( $query_vars ) {

		$array_keys = array(
			'category__in',
			'category__not_in',
			'category__and',
			'post__in',
			'post__not_in',
			'post_name__in',
			'tag__in',
			'tag__not_in',
			'tag__and',
			'tag_slug__in',
			'tag_slug__and',
			'post_parent__in',
			'post_parent__not_in',
			'author__in',
			'author__not_in',
		);

		foreach ( $array_keys as $key ) {
			if ( isset( $query_vars[ $key ] ) ) {
				$query_vars[ $key ] = wp_parse_list( $query_vars[ $key ] );
			}
		}

		return $query_vars;
	}

	/**
	 * Check if the user agent matches known bots.
	 *
	 * Uses the jaybizzle/crawler-detect library for the primary check, and falls back to
	 * a filterable list of patterns for bots that library doesn't recognise (or if the
	 * library isn't available at all).
	 *
	 * @since 3.3.0
	 * @since 4.4.0 Switched to jaybizzle/crawler-detect for the primary detection.
	 * @link https://github.com/JayBizzle/Crawler-Detect
	 *
	 * @return bool True if the user agent matches a known bot pattern, false otherwise.
	 */
	public static function is_bot() {
		if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return false;
		}

		if ( class_exists( CrawlerDetect::class ) ) {
			$crawler_detect = new CrawlerDetect();

			if ( $crawler_detect->isCrawler() ) {
				return true;
			}
		}

		$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

		/**
		 * Filter the list of known bot user agent patterns to check against.
		 *
		 * Defaults to a bundled list, used as a fallback alongside (or instead of, if the
		 * jaybizzle/crawler-detect library failed to load) the library's own detection.
		 *
		 * @since 3.3.0
		 *
		 * @param array $bot_user_agents List of bot user agent patterns.
		 */
		$bot_user_agents = apply_filters( 'tptn_bots', self::get_default_bot_user_agents() );

		foreach ( $bot_user_agents as $bot_user_agent ) {
			if ( preg_match( '/' . preg_quote( strtolower( $bot_user_agent ), '/' ) . '/i', strtolower( $user_agent ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Default list of bot user agent patterns, used as a fallback for is_bot().
	 *
	 * @since 4.4.0
	 *
	 * @return array List of bot user agent patterns.
	 */
	protected static function get_default_bot_user_agents() {
		return array(
			'11A465',
			'AddThis.com',
			'AdsBot-Google',
			'Ahrefs',
			'alexa site audit',
			'AlipesNewsBot',
			'Amazonbot',
			'Amazon-Route53-Health-Check-Service',
			'ApacheBench',
			'AppDynamics',
			'Applebot',
			'ArchiveBot',
			'Archive-It',
			'AspiegelBot',
			'Assetnote',
			'axios',
			'azure-logic-apps',
			'Baiduspider',
			'Barkrowler',
			'bingbot',
			'BLEXBot',
			'BLP_bbot',
			'BluechipBacklinks',
			'Buck',
			'Bytespider',
			'CCBot',
			'check_http',
			'CloudFlare-Prefetch',
			'cludo.com bot',
			'colly',
			'contentkingapp',
			'Cookiebot',
			'CopperEgg',
			'crawler4j',
			'Csnibot',
			'Curebot',
			'curl',
			'CyotekWebCopy',
			'Daum',
			'Datadog Agent',
			'DataForSeoBot',
			'Detectify',
			'DotBot',
			'Dow Jones Searchbot',
			'DuckDuckBot',
			'facebookexternalhit',
			'Faraday',
			'FeedBurner',
			'FeedFetcher-Google',
			'feedonomics',
			'Fess',
			'Funnelback',
			'Fuzz Faster U Fool',
			'GAChecker',
			'Ghost Inspector',
			'Grapeshot',
			'gobuster',
			'gocolly',
			'Googlebot',
			'GoogleStackdriverMonitoring',
			'Go-http-client',
			'go-resty',
			'GuzzleHttp',
			'HeadlessChrome',
			'heritrix',
			'hokifyBot',
			'Honolulu-bot',
			'HTTrack',
			'HubSpot Crawler',
			'ICC-Crawler',
			'Imperva',
			'IonCrawl',
			'jooble',
			'KauaiBot',
			'Kinza',
			'LieBaoFast',
			'linabot',
			'Linespider',
			'Linguee',
			'LinkChecker',
			'LinkedInBot',
			'LinkUpBot',
			'LinuxGetUrl',
			'LMY47V',
			'MacOutlook',
			'Magnet.me',
			'Magus Bot',
			'Mail.RU_Bot',
			'MauiBot',
			'Mb2345Browser',
			'MegaIndex',
			'Microsoft Office',
			'Microsoft Outlook',
			'Microsoft Word',
			'MicroMessenger',
			'mindbreeze-crawler',
			'mirrorweb.com',
			'MJ12bot',
			'monitoring-plugins',
			'Monsidobot',
			'MQQBrowser',
			'msnbot',
			'MSOffice',
			'MTRobot',
			'nagios-plugins',
			'nettle',
			'Neevabot',
			'NewsCred',
			'newspaper',
			'Nuclei',
			'NukeScan',
			'OnCrawl',
			'Orbbot',
			'PageFreezer',
			'panscient.com',
			'PetalBot',
			'Pingdom.com',
			'Pinterestbot',
			'PiplBot',
			'python-requests',
			'Qwantify',
			'Re-re Studio',
			'Riddler',
			'RocketValidator',
			'rogerbot',
			'RustBot',
			'Safeassign',
			'Scrapy',
			'Screaming Frog',
			'SeobilityBot',
			'Search365bot',
			'SearchBlox',
			'searchunify',
			'Seekport',
			'SemanticScholarBot',
			'SemrushBot',
			'SEOkicks',
			'seoscanners',
			'serpstatbot',
			'SessionCam',
			'SeznamBot',
			'Site24x7',
			'SiteAuditBot',
			'siteimprove',
			'SiteLockSpider',
			'SiteSucker',
			'SkypeRoom',
			'Slackbot',
			'Slurp',
			'Sogou web spider',
			'special_archiver',
			'SpiderLing',
			'StatusCake',
			'Swiftbot',
			'Synack',
			'Turnitin',
			'trendictionbot',
			'trendkite-akashic-crawler',
			'UCBrowser',
			'Uptime',
			'UptimeRobot',
			'UT-Dorkbot',
			'weborama-fetcher',
			'WhiteHat Security',
			'Wget',
			'WTWBot',
			'www.loc.gov',
			'Xenu Link Sleuth',
			'Vagabondo',
			'VelenPublicWebCrawler',
			'Yeti',
			'Veracode Security Scan',
			'YandexBot',
			'YandexImages',
			'YisouSpider',
			'Zabbix',
			'ZoominfoBot',
			'ZoomSpider',
		);
	}

	/**
	 * Get all terms of a post.
	 *
	 * @since 4.0.0
	 *
	 * @param int|\WP_Post $post Post ID or WP_Post object.
	 * @return array Array of taxonomies.
	 */
	public static function get_all_terms( $post ) {
		$taxonomies = array();

		if ( ! empty( $post ) ) {
			$post = get_post( $post );
		}

		if ( ! empty( $post ) ) {
			$taxonomies = get_object_taxonomies( $post );
		}

		$all_terms = array();

		// Loop through the taxonomies and get the terms for the post for each taxonomy.
		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_the_terms( $post, $taxonomy );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$all_terms = array_merge( $all_terms, $terms );
			}
		}

		return $all_terms;
	}

	/**
	 * Remove protected custom-field and password conditions from query arguments authored in content.
	 *
	 * Apply to shortcode and block attributes only; PHP callers are trusted.
	 *
	 * @since 4.7.7
	 *
	 * @param array $args Query arguments.
	 * @return array Arguments without disallowed conditions.
	 */
	public static function sanitize_content_args( array $args ): array {
		// As in WP_Query, an empty key (including '0') leaves a value that matches every custom field.
		$key = $args['meta_key'] ?? '';
		if ( empty( $key ) || ! self::is_content_meta_key_allowed( $key ) ) {
			unset( $args['meta_key'], $args['meta_value'], $args['meta_value_num'], $args['meta_compare'] );
		}

		// Matching on a password would let a list confirm a guess; a falsy has_password only hides protected posts.
		unset( $args['post_password'] );
		if ( ! empty( $args['has_password'] ) ) {
			unset( $args['has_password'] );
		}

		// Key comparisons such as LIKE would let an allowed key match a protected one.
		unset( $args['meta_compare_key'], $args['meta_type_key'] );

		if ( isset( $args['meta_query'] ) ) {
			$args['meta_query'] = self::sanitize_content_meta_query( $args['meta_query'] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		if ( isset( $args['date_query'] ) ) {
			$args['date_query'] = self::sanitize_date_query( $args['date_query'], false );
		}

		return $args;
	}

	/**
	 * Validate date clauses before handing them to WordPress.
	 *
	 * @param mixed  $query Date query.
	 * @param bool   $trusted Whether the arguments were supplied by PHP.
	 * @param int    $depth Current nesting depth.
	 * @param string $inherited_compare Parent comparison.
	 * @return array Valid clauses and groups.
	 */
	public static function sanitize_date_query( $query, bool $trusted = true, int $depth = 0, string $inherited_compare = '=' ): array {
		if ( ! is_array( $query ) || ( ! $trusted && $depth >= 10 ) ) {
			return array();
		}

		$bounds    = array(
			'year'          => array( 1, 9999 ),
			'month'         => array( 1, 12 ),
			'monthnum'      => array( 1, 12 ),
			'week'          => array( 1, 53 ),
			'w'             => array( 1, 53 ),
			'dayofyear'     => array( 1, 366 ),
			'day'           => array( 1, 31 ),
			'dayofweek'     => array( 1, 7 ),
			'dayofweek_iso' => array( 1, 7 ),
			'hour'          => array( 0, 23 ),
			'minute'        => array( 0, 59 ),
			'second'        => array( 0, 59 ),
		);
		$parts     = array_keys( $bounds );
		$operators = array( '=', '!=', '>', '>=', '<', '<=', 'IN', 'NOT IN', 'BETWEEN', 'NOT BETWEEN' );
		$compare   = isset( $query['compare'] ) && is_string( $query['compare'] ) ? strtoupper( $query['compare'] ) : $inherited_compare;
		$compare   = in_array( $compare, $operators, true ) ? $compare : $inherited_compare;
		$clean     = array();

		foreach ( $query as $key => $value ) {
			if ( in_array( $key, $parts, true ) ) {
				$values = is_array( $value ) ? array_values( $value ) : array( $value );
				$valid  = array_filter(
					$values,
					static function ( $part ) use ( $bounds, $key ) {
						return self::is_date_integer( $part, $bounds[ $key ] );
					}
				);
				$range  = in_array( $compare, array( 'BETWEEN', 'NOT BETWEEN' ), true );
				$list   = in_array( $compare, array( 'IN', 'NOT IN' ), true );
				if ( $values && $values === $valid && ( $range ? 2 === count( $values ) : ( $list || ! is_array( $value ) ) ) ) {
					$clean[ $key ] = is_array( $value ) ? $values : $value;
				}
			} elseif ( 'after' === $key || 'before' === $key ) {
				if ( is_array( $value ) ) {
					$date = array_intersect_key( $value, array_fill_keys( array( 'year', 'month', 'day', 'hour', 'minute', 'second' ), true ) );
					foreach ( $date as $part => $number ) {
						if ( ! self::is_date_integer( $number, $bounds[ $part ] ) ) {
							continue 2;
						}
					}
					if ( $date && $date === $value && self::is_valid_calendar_date( $date ) ) {
						$clean[ $key ] = $date;
					}
				} elseif ( is_string( $value ) && '' !== trim( $value, ' ' ) && ! preg_match( '/[[:cntrl:]]/', $value ) ) {
					$date = date_parse( $value );
					if ( 0 === $date['error_count'] && 0 === $date['warning_count'] ) {
						$clean[ $key ] = $value;
					}
				}
			} elseif ( 'inclusive' === $key && in_array( $value, array( true, false, 0, 1, '0', '1' ), true ) ) {
				$clean[ $key ] = (bool) $value;
			} elseif ( 'relation' === $key && is_string( $value ) && in_array( strtoupper( $value ), array( 'AND', 'OR' ), true ) ) {
				$clean[ $key ] = strtoupper( $value );
			} elseif ( 'compare' === $key && in_array( $compare, $operators, true ) && is_string( $value ) ) {
				$clean[ $key ] = $compare;
			} elseif ( 'column' === $key && $trusted && is_string( $value ) ) {
				$clean[ $key ] = $value;
			} elseif ( ( ( is_int( $key ) && $key >= 0 ) || ( $trusted && ! in_array( $key, array_merge( $parts, array( 'before', 'after', 'inclusive', 'relation', 'compare', 'column' ) ), true ) ) ) && is_array( $value ) ) {
				$child = self::sanitize_date_query( $value, $trusted, $depth + 1, $compare );
				if ( $child ) {
					$clean[ $key ] = $child;
				}
			}
		}

		return self::is_valid_calendar_date( $clean ) && array_diff_key( $clean, array_fill_keys( array( 'relation', 'compare', 'inclusive', 'column' ), true ) ) ? $clean : array();
	}

	/**
	 * Check calendar limits that depend on other components.
	 *
	 * @param array $date Date components.
	 * @return bool Whether the calendar date is valid.
	 */
	private static function is_valid_calendar_date( array $date ): bool {
		$years = (array) ( $date['year'] ?? 2012 );
		$year  = (int) reset( $years );
		$month = $date['month'] ?? $date['monthnum'] ?? null;
		$day   = $date['day'] ?? null;
		if ( is_numeric( $month ) && is_numeric( $day ) && ! checkdate( (int) $month, (int) $day, is_array( $date['year'] ?? null ) ? 2012 : $year ) ) {
			return false;
		}

		$last_day  = new \DateTimeImmutable( sprintf( '%04d-12-31', $year ), new \DateTimeZone( 'UTC' ) );
		$last_week = $last_day->modify( '-3 days' );
		return max( (array) ( $date['dayofyear'] ?? 0 ) ) <= 1 + (int) $last_day->format( 'z' )
			&& max( (array) ( $date['week'] ?? $date['w'] ?? 0 ) ) <= ( isset( $date['year'] ) ? (int) $last_week->format( 'W' ) : 53 );
	}

	/**
	 * Check numeric date components without coercing other value types.
	 *
	 * @param mixed $value Date component.
	 * @param array $bounds Minimum and maximum values.
	 * @return bool Whether the component is an integer in bounds.
	 */
	private static function is_date_integer( $value, array $bounds ): bool {
		return ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ) && $value >= $bounds[0] && $value <= $bounds[1];
	}

	/**
	 * Keep only the meta query clauses that content may use.
	 *
	 * @since 4.7.7
	 *
	 * @param mixed $meta_query Meta query, possibly with nested groups.
	 * @return array Allowed clauses.
	 */
	public static function sanitize_content_meta_query( $meta_query ): array {
		$clauses = array();
		foreach ( is_array( $meta_query ) ? $meta_query : array() as $index => $clause ) {
			if ( ! is_array( $clause ) ) {
				continue;
			}
			if ( isset( $clause['key'] ) ) {
				if ( self::is_content_meta_key_allowed( $clause['key'] ) ) {
					$clauses[ $index ] = array_intersect_key( $clause, array_flip( array( 'key', 'value', 'compare', 'type' ) ) );
				}
				continue;
			}
			$group = isset( $clause['value'] ) || isset( $clause['compare'] ) ? array() : self::sanitize_content_meta_query( $clause );
			if ( $group ) {
				$clauses[ $index ] = $group;
			}
		}

		if ( $clauses && isset( $meta_query['relation'] ) && is_string( $meta_query['relation'] ) ) {
			$clauses['relation'] = 'OR' === strtoupper( $meta_query['relation'] ) ? 'OR' : 'AND';
		}

		return $clauses;
	}

	/**
	 * Whether content may filter or sort by a custom field.
	 *
	 * @since 4.7.7
	 *
	 * @param mixed $meta_key Meta key.
	 * @return bool Whether the key is allowed.
	 */
	public static function is_content_meta_key_allowed( $meta_key ): bool {
		if ( ! is_string( $meta_key ) ) {
			return false;
		}
		$meta_key = trim( $meta_key, " \t\n\r\0\x0B" );
		if ( empty( $meta_key ) ) {
			return false;
		}

		// Plain ASCII only: the case-insensitive collation can fold other characters onto a protected key.
		if ( preg_match( '/^[A-Za-z0-9][A-Za-z0-9_.:-]*$/', $meta_key ) && ! is_protected_meta( $meta_key, 'post' ) && ! is_protected_meta( strtolower( $meta_key ), 'post' ) ) {
			return true;
		}

		/**
		 * Filters the otherwise refused custom fields that shortcodes and blocks may query.
		 *
		 * @since 4.7.7
		 *
		 * @param string[] $allowed Meta keys. Default empty.
		 */
		return in_array( $meta_key, (array) apply_filters( 'tptn_content_allowed_meta_keys', array() ), true );
	}

	/**
	 * Sanitize args.
	 *
	 * @since 4.1.1
	 *
	 * @param array $args Array of arguments.
	 * @return array Sanitized array of arguments.
	 */
	public static function sanitize_args( $args ): array {
		foreach ( $args as $key => $value ) {
			if ( is_string( $value ) ) {
				switch ( $key ) {
					case 'class':
					case 'className':
					case 'extra_class':
					case 'instance_id':
						$classes           = explode( ' ', $value );
						$sanitized_classes = array_map( 'sanitize_html_class', $classes );
						$args[ $key ]      = implode( ' ', $sanitized_classes );
						break;
					default:
						$args[ $key ] = wp_kses_post( $value );
						break;
				}
			}
		}
		return $args;
	}
}
