<?php
/**
 * Settings class.
 *
 * @package WebberZone\Top_Ten\Admin
 */

namespace WebberZone\Top_Ten\Admin;

use WebberZone\Top_Ten\Admin\Settings\Settings_API;
use WebberZone\Top_Ten\Admin\Settings\Settings_Sanitize;
use WebberZone\Top_Ten\Frontend\Display;
use WebberZone\Top_Ten\Frontend\Media_Handler;
use WebberZone\Top_Ten\Integrations\Koko_Analytics;
use WebberZone\Top_Ten\Util\Helpers;
use WebberZone\Top_Ten\Util\Hook_Registry;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class to register the settings.
 *
 * @since 3.3.0
 */
class Settings {


	/**
	 * Settings API.
	 *
	 * @since 3.3.0
	 *
	 * @var Settings_API Settings API.
	 */
	public $settings_api;

	/**
	 * Statistics table.
	 *
	 * @since 3.3.0
	 *
	 * @var object Statistics table.
	 */
	public $statistics;

	/**
	 * Prefix which is used for creating the unique filters and actions.
	 *
	 * @since 3.3.0
	 *
	 * @var string Prefix.
	 */
	public static $prefix = 'tptn';

	/**
	 * Settings Key.
	 *
	 * @since 3.3.0
	 *
	 * @var string Settings Key.
	 */
	public $settings_key = 'tptn_settings';

	/**
	 * The slug name to refer to this menu by (should be unique for this menu).
	 *
	 * @since 3.3.0
	 *
	 * @var string Menu slug.
	 */
	public $menu_slug = 'tptn_options_page';

	/**
	 * Main constructor class.
	 *
	 * @since 3.3.0
	 */
	public function __construct() {
		Hook_Registry::add_action( 'admin_menu', array( $this, 'initialise_settings' ) );
		Hook_Registry::add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 11, 2 );
		Hook_Registry::add_filter( 'plugin_action_links_' . plugin_basename( TOP_TEN_PLUGIN_FILE ), array( $this, 'plugin_actions_links' ) );
		Hook_Registry::add_filter( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ), 99 );
		Hook_Registry::add_filter( self::$prefix . '_settings_sanitize', array( $this, 'change_settings_on_save' ), 99 );
		Hook_Registry::add_filter( self::$prefix . '_after_setting_output', array( $this, 'display_admin_thumbnail' ), 10, 2 );
		Hook_Registry::add_filter( self::$prefix . '_setting_field_description', array( $this, 'reset_default_thumb_setting' ), 10, 2 );
		Hook_Registry::add_filter( self::$prefix . '_settings_page_header', array( $this, 'settings_page_header' ) );
		Hook_Registry::add_filter( self::$prefix . '_after_setting_output', array( $this, 'after_setting_output' ), 10, 2 );
		Hook_Registry::add_action( self::$prefix . '_settings_form_buttons', array( $this, 'add_wizard_button' ) );

		Hook_Registry::add_action( 'wp_ajax_' . self::$prefix . '_taxonomy_search_tom_select', array( __CLASS__, 'taxonomy_search_tom_select' ) );
	}

	/**
	 * Initialise the settings API.
	 *
	 * @since 3.3.0
	 */
	public function initialise_settings() {
		$props = array(
			'default_tab'       => 'features',
			'help_sidebar'      => $this->get_help_sidebar(),
			'help_tabs'         => $this->get_help_tabs(),
			'admin_footer_text' => $this->get_admin_footer_text(),
			'menus'             => $this->get_menus(),
			'version'           => TOP_TEN_VERSION,
		);

		$args = array(
			'props'               => $props,
			'translation_strings' => $this->get_translation_strings(),
			'settings_sections'   => $this->get_settings_sections(),
			'registered_settings' => $this->get_registered_settings(),
			'upgraded_settings'   => array(),
		);

		$this->settings_api = new Settings_API( $this->settings_key, self::$prefix, $args );
	}

	/**
	 * Array containing the settings' sections.
	 *
	 * @since 1.8.0
	 *
	 * @return array Settings array
	 */
	public function get_translation_strings() {
		$strings = array(
			'page_header'           => esc_html__( 'Top 10 Settings', 'top-10' ),
			'reset_message'         => esc_html__( 'Settings have been reset to their default values. Reload this page to view the updated settings.', 'top-10' ),
			'success_message'       => esc_html__( 'Settings updated.', 'top-10' ),
			'save_changes'          => esc_html__( 'Save Changes', 'top-10' ),
			'reset_settings'        => esc_html__( 'Reset all settings', 'top-10' ),
			'reset_button_confirm'  => esc_html__( 'Do you really want to reset all these settings to their default values?', 'top-10' ),
			'reset_button_title'    => __( 'Reset settings?', 'top-10' ),
			'reset_confirm_label'   => __( 'Reset all settings', 'top-10' ),
			'cancel_label'          => esc_html__( 'Cancel', 'top-10' ),
			'button_label'          => esc_html__( 'Choose File', 'top-10' ),
			'previous_saved'        => esc_html__( 'Previously saved', 'top-10' ),
			'repeater_new_item'     => esc_html__( 'New Item', 'top-10' ),
			'repeater_move_up'      => esc_html__( 'Move item up', 'top-10' ),
			'repeater_move_down'    => esc_html__( 'Move item down', 'top-10' ),
			'repeater_remove_item'  => esc_html__( 'Remove item', 'top-10' ),
			'required_label'        => esc_html__( 'Required', 'top-10' ),
			/* translators: %s: Search query. */
			'tom_select_no_results' => __( 'No results found for "%s"', 'top-10' ),
			'search_placeholder'    => esc_attr__( 'Search settings', 'top-10' ),
			'search_no_results'     => esc_html__( 'No settings found. Try a different search term.', 'top-10' ),
			'search_clear'          => esc_attr__( 'Clear search', 'top-10' ),
			'search_results_single' => esc_html__( '%d setting found.', 'top-10' ),
			'search_results_plural' => esc_html__( '%d settings found.', 'top-10' ),
			'search_matches_label'  => esc_html__( 'matching settings', 'top-10' ),
			'modified_field'        => esc_html__( 'Modified from default setting', 'top-10' ),
			'modified_legend'       => esc_html__( 'Setting modified from its default value', 'top-10' ),
			'default_label'         => esc_html__( 'Default', 'top-10' ),
			'default_none'          => esc_html__( 'None', 'top-10' ),
		);

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 1.8.0
		 *
		 * @param array $strings Translation strings.
		 */
		return apply_filters( self::$prefix . '_translation_strings', $strings );
	}

	/**
	 * Translation strings for the shared dialog script.
	 *
	 * @since 4.8.0
	 *
	 * @return array Dialog UI strings.
	 */
	public static function get_dialog_strings() {
		$strings = array(
			'cancel'      => __( 'Cancel', 'top-10' ),
			'close'       => __( 'Close', 'top-10' ),
			'continue'    => __( 'Continue', 'top-10' ),
			'unavailable' => __( 'Something went wrong.', 'top-10' ),
		);

		/**
		 * Filter dialog UI strings localized for wz-dialog-v1.
		 *
		 * @since 4.8.0
		 *
		 * @param array $strings Dialog UI strings.
		 */
		return apply_filters( self::$prefix . '_dialog_strings', $strings );
	}

	/**
	 * Get the admin menus.
	 *
	 * @return array Admin menus.
	 */
	public function get_menus() {
		$menus = array();

		// Settings menu.
		$menus[] = array(
			'settings_page' => true,
			'type'          => 'submenu',
			'parent_slug'   => 'tptn_dashboard',
			'page_title'    => esc_html__( 'Top 10 Settings', 'top-10' ),
			'menu_title'    => esc_html__( 'Settings', 'top-10' ),
			'menu_slug'     => $this->menu_slug,
		);

		return $menus;
	}

	/**
	 * Array containing the settings' sections.
	 *
	 * @since 3.3.0
	 *
	 * @return array Settings array
	 */
	public static function get_settings_sections() {
		$settings_sections = array(
			'features'    => __( 'Features', 'top-10' ),
			'general'     => __( 'General', 'top-10' ),
			'counter'     => __( 'Counter/Tracker', 'top-10' ),
			'list'        => __( 'Posts list', 'top-10' ),
			'thumbnail'   => __( 'Thumbnail', 'top-10' ),
			'styles'      => __( 'Styles', 'top-10' ),
			'maintenance' => __( 'Maintenance', 'top-10' ),
			'feed'        => __( 'Feed', 'top-10' ),
		);

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 1.2.0
		 *
		 * @param array $settings_sections Settings array
		 */
		return apply_filters( self::$prefix . '_settings_sections', $settings_sections );
	}


	/**
	 * Raw defaults for every registered setting, keyed by option ID.
	 *
	 * Must exactly match what `tptn_settings_defaults()` computes from
	 * {@see self::get_registered_settings()}, but without building the full
	 * (translated) field definitions. Values are pre-normalized: checkboxes are
	 * `1`/`0`, not `true`/`false`. Computed defaults (e.g. `thumb_default`) are
	 * represented as `''` here since their real value cannot be known statically.
	 *
	 * @since 4.4.2
	 *
	 * @return array<string, mixed> Default value for every option ID.
	 */
	public static function get_defaults() {
		return array(
			'features_header'                => '',
			'features_display_header'        => '',
			'features_performance_header'    => '',
			'enable_blocks'                  => 1,
			'enable_legacy_widgets'          => 1,
			'enable_rest_api'                => 1,
			'enable_abilities_api'           => 1,
			'enable_advanced_block'          => 1,
			'enable_query_block'             => 1,
			'enable_featured_image_block'    => 1,
			'enable_popular_posts_pro_block' => 1,
			'enable_page_builders'           => 1,
			'enable_popular_authors'         => 1,
			'features_tracking_header'       => '',
			'enable_feed'                    => 1,
			'enable_fast_tracker'            => 1,
			'enable_sitewide_tracking'       => 1,
			'features_data_header'           => '',
			'enable_daily_table_rollup'      => 1,
			'features_admin_header'          => '',
			'features_api_header'            => '',
			'enable_pro_dashboard_widgets'   => 1,
			'enable_lazy_load'               => 1,
			'cache'                          => 1,
			'cache_time'                     => HOUR_IN_SECONDS,
			'lazy_load'                      => 0,
			'uninstall_clean_options'        => 1,
			'uninstall_clean_tables'         => 0,
			'show_credit'                    => 0,
			'admin_header'                   => '',
			'show_metabox'                   => 1,
			'show_metabox_admins'            => 0,
			'pv_in_admin'                    => 1,
			'admin_column_post_types'        => 'post,page',
			'show_count_non_admins'          => 1,
			'show_dashboard_to_roles'        => 'administrator',
			'show_admin_bar'                 => 1,
			'query_optimization'             => '',
			'max_execution_time'             => 3000,
			'counter_header'                 => '',
			'add_to'                         => 'single,page',
			'count_disp_form'                => 'Visited %totalcount% times, %dailycount% visit(s) today',
			'count_disp_form_zero'           => 'No visits yet',
			'number_format_count'            => 1,
			'number_format_style'            => 'full',
			'daily_midnight'                 => 1,
			'range_desc'                     => '',
			'daily_range'                    => '1',
			'hour_range'                     => '0',
			'dynamic_post_count'             => 0,
			'exclude_on_post_ids'            => '',
			'data_mode'                      => 'top10',
			'tracker_header'                 => '',
			'trackers'                       => 'overall,daily',
			'tracker_type'                   => 'query_based',
			'track_engagement'               => 0,
			'engagement_dwell_time'          => 3,
			'visit_sampling_rate'            => 1,
			'tracking_method'                => 'funnel',
			'tracker_all_pages'              => 0,
			'track_sitewide'                 => 0,
			'track_feed_views'               => 0,
			'track_unique_visitors'          => 0,
			'track_referrers'                => 0,
			'track_users'                    => 'authors,editors,admins',
			'logged_in'                      => 1,
			'no_bots'                        => 0,
			'debug_mode'                     => 0,
			'use_global_settings'            => 0,
			'limit'                          => '10',
			'how_old'                        => '0',
			'post_types'                     => 'post',
			'exclusion_header'               => '',
			'exclude_front'                  => 0,
			'exclude_current_post'           => 0,
			'exclude_post_ids'               => '',
			'exclude_cat_slugs'              => '',
			'exclude_categories'             => '',
			'exclude_terms_include_parents'  => 'none',
			'exclude_on_cat_slugs'           => '',
			'customize_output_header'        => '',
			'title'                          => '<h3>Popular posts:</h3>',
			'title_daily'                    => '<h3>Currently trending:</h3>',
			'blank_output'                   => 'blank',
			'blank_output_text'              => 'No top posts yet',
			'show_excerpt'                   => 0,
			'excerpt_length'                 => '10',
			'show_date'                      => 0,
			'show_author'                    => 0,
			'disp_list_count'                => 0,
			'show_ratings'                   => '',
			'title_length'                   => '60',
			'link_new_window'                => 0,
			'link_nofollow'                  => 0,
			'html_wrapper_header'            => '',
			'before_list'                    => '<ul>',
			'after_list'                     => '</ul>',
			'before_list_item'               => '<li>',
			'after_list_item'                => '</li>',
			'post_thumb_op'                  => 'text_only',
			'thumb_size'                     => 'tptn_thumbnail',
			'thumb_width'                    => '250',
			'thumb_height'                   => '250',
			'thumb_crop'                     => 1,
			'thumb_create_sizes'             => 1,
			'thumb_html'                     => 'html',
			'thumb_meta'                     => 'post-image',
			'scan_images'                    => 1,
			'thumb_default_show'             => 1,
			'thumb_default'                  => '',
			'tptn_styles'                    => 'no_style',
			'custom_css'                     => '',
			'cron_on'                        => 0,
			'maintenance_days'               => 0,
			'log_retention_days'             => 0,
			'cron_range_desc'                => '',
			'cron_hour'                      => '0',
			'cron_min'                       => '0',
			'cron_recurrence'                => 'weekly',
			'feed_permalink_overall'         => 'popular-posts',
			'feed_permalink_daily'           => 'popular-posts-daily',
			'feed_limit'                     => '10',
			'feed_daily_range'               => '1',
			'feed_category_slugs'            => '',
			'wzpa_number'                    => 10,
			'wzpa_daily_range'               => 1,
			'wzpa_hour_range'                => 0,
			'wzpa_optioncount'               => 0,
			'wzpa_show_postcount'            => 0,
			'wzpa_show_fullname'             => 0,
			'wzpa_show_avatar'               => 0,
			'wzpa_exclude_admin'             => 0,
			'wzpa_post_type'                 => 'post',
			'wzpa_cache'                     => 1,
			'wzpa_styles_desc'               => '',
			'wzpa_styles'                    => 'no_style',
			'wzpa_html_wrapper_header'       => '',
			'wzpa_before_list'               => '<ul>',
			'wzpa_after_list'                => '</ul>',
			'wzpa_before_list_item'          => '<li>',
			'wzpa_after_list_item'           => '</li>',
		);
	}

	/**
	 * Retrieve the array of plugin settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Settings array
	 */
	public static function get_registered_settings() {
		$settings = array();
		$sections = self::get_settings_sections();

		foreach ( $sections as $section => $value ) {
			$method_name = 'settings_' . $section;
			if ( method_exists( __CLASS__, $method_name ) ) {
				$settings[ $section ] = self::$method_name();
			}
		}

		/**
		 * Filters the settings array
		 *
		 * @since 1.2.0
		 *
		 * @param array $tptn_setings Settings array
		 */
		return apply_filters( self::$prefix . '_registered_settings', $settings );
	}

	/**
	 * Retrieve the array of General settings
	 *
	 * @since 3.3.0
	 *
	 * @return array General settings array
	 */
	public static function settings_general() {
		$settings = array(
			'cache'                   => array(
				'id'      => 'cache',
				'name'    => esc_html__( 'Enable cache', 'top-10' ),
				'desc'    => esc_html__( 'If activated, Top 10 will use the Transients API to cache the popular posts output for the time specified below.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'cache_time'              => array(
				'id'      => 'cache_time',
				'name'    => esc_html__( 'Time to cache', 'top-10' ),
				'desc'    => esc_html__( 'Enter the number of seconds to cache the output.', 'top-10' ),
				'type'    => 'text',
				'default' => HOUR_IN_SECONDS,
			),
			'lazy_load'               => array(
				'id'      => 'lazy_load',
				'name'    => esc_html__( 'Lazy load popular posts', 'top-10' ),
				'desc'    => esc_html__( 'Load popular posts using JavaScript when the list is about to enter the viewport. This speeds up initial page loads and lets full-page caches serve fresh lists. Search engines may not index links loaded this way. Applies to content, shortcodes, widgets and the Popular Posts block. Use lazy_load="0" in the shortcode or block attributes to disable it per instance. Not applied on feeds or AMP pages.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'uninstall_clean_options' => array(
				'id'      => 'uninstall_clean_options',
				'name'    => esc_html__( 'Delete options on uninstall', 'top-10' ),
				'desc'    => esc_html__( 'If this is checked, all settings related to Top 10 are removed from the database if you choose to uninstall/delete the plugin.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'uninstall_clean_tables'  => array(
				'id'      => 'uninstall_clean_tables',
				'name'    => esc_html__( 'Delete counter data on uninstall', 'top-10' ),
				'desc'    => esc_html__( 'If this is checked, the tables containing the counter statistics are removed from the database if you choose to uninstall/delete the plugin. Keep this unchecked if you choose to reinstall the plugin and do not want to lose your counter data.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'show_credit'             => array(
				'id'      => 'show_credit',
				'name'    => esc_html__( 'Link to Top 10 plugin page', 'top-10' ),
				'desc'    => esc_html__( 'A no-follow link to the plugin homepage will be added as the last item of the popular posts.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'admin_header'            => array(
				'id'   => 'admin_header',
				'name' => '<h3>' . esc_html__( 'Admin settings', 'top-10' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'show_metabox'            => array(
				'id'      => 'show_metabox',
				'name'    => esc_html__( 'Show metabox', 'top-10' ),
				'desc'    => esc_html__( 'This will add the Top 10 metabox on Edit Posts or Add New Posts screens. Also applies to Pages and Custom Post Types.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'show_metabox_admins'     => array(
				'id'      => 'show_metabox_admins',
				'name'    => esc_html__( 'Limit meta box to Admins', 'top-10' ),
				'desc'    => esc_html__( 'If selected, the meta box will be hidden from anyone who is not an Admin. By default, Contributors and above will be able to see the meta box. Applies only if the above option is selected.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'pv_in_admin'             => array(
				'id'      => 'pv_in_admin',
				'name'    => esc_html__( 'Display admin columns', 'top-10' ),
				/* translators: %s: Custom period label (e.g. Daily, Custom (7 days)). */
				'desc'    => sprintf( esc_html__( 'Adds three columns called Total Views, %s Views and Views. You can selectively disable these by pulling down the Screen Options from the top right of the respective screens.', 'top-10' ), Helpers::get_daily_range_label() ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'admin_column_post_types' => array(
				'id'      => 'admin_column_post_types',
				'name'    => esc_html__( 'Display columns on post types', 'top-10' ),
				'desc'    => esc_html__( 'Select which post types to display the admin columns. Unselect the above option if you would like to disable the columns.', 'top-10' ),
				'type'    => 'posttypes',
				'default' => 'post,page',
				'pro'     => true,
			),
			'show_count_non_admins'   => array(
				'id'      => 'show_count_non_admins',
				'name'    => esc_html__( 'Show views to non-admins', 'top-10' ),
				'desc'    => esc_html__( "If you disable this then non-admins won't see the above columns or view the independent pages with the top posts.", 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'show_dashboard_to_roles' => array(
				'id'      => 'show_dashboard_to_roles',
				'name'    => esc_html__( 'Also show dashboard to', 'top-10' ),
				'desc'    => esc_html__( 'Choose the user roles that should have access to the Top 10 dashboard, which showcases popular posts over time. These roles are linked to specific capabilities, and selecting a lower role will automatically grant access to higher roles.', 'top-10' ),
				'type'    => 'multicheck',
				'default' => 'administrator',
				'options' => self::get_user_roles( array( 'administrator' ) ),
				'pro'     => true,
			),
			'show_admin_bar'          => array(
				'id'      => 'show_admin_bar',
				'name'    => esc_html__( 'Show Admin Bar menu', 'top-10' ),
				'desc'    => esc_html__( 'Display the Top 10 menu in the WordPress admin bar with quick access to popular posts stats and tools.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'query_optimization'      => array(
				'id'   => 'query_optimization',
				'name' => '<h3>' . esc_html__( 'Query Optimization', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Settings for optimizing database queries', 'top-10' ),
				'type' => 'header',
			),
			'max_execution_time'      => array(
				'id'      => 'max_execution_time',
				'name'    => esc_html__( 'Max Execution Time', 'top-10' ),
				'desc'    => esc_html__( 'Maximum execution time for MySQL queries in milliseconds. Set to 0 to disable. Default is 3000 (3 seconds).', 'top-10' ),
				'type'    => 'number',
				'default' => 3000,
				'min'     => 0,
				'step'    => 100,
				'pro'     => true,
			),
		);

		/**
		 * Filters the General settings array
		 *
		 * @since 3.3.0
		 *
		 * @param array $settings General settings array
		 */
		return apply_filters( self::$prefix . '_settings_general', $settings );
	}


	/**
	 * Retrieve the array of Counter settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Counter settings array
	 */
	public static function settings_counter() {
		$settings = array(
			'counter_header'        => array(
				'id'   => 'counter_header',
				'name' => '<h3>' . esc_html__( 'Counter settings', 'top-10' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'add_to'                => array(
				'id'      => 'add_to',
				'name'    => esc_html__( 'Display number of views on', 'top-10' ) . ':',
				/* translators: 1: Code. */
				'desc'    => sprintf( esc_html__( 'If you choose to disable this, please add the following code to your template file where you want it displayed: %1$s', 'top-10' ), "<code>&lt;?php if ( function_exists( 'echo_tptn_post_count' ) ) { echo_tptn_post_count(); } ?&gt;</code>" ),
				'type'    => 'multicheck',
				'default' => 'single,page',
				'options' => array(
					'single'            => esc_html__( 'Posts', 'top-10' ),
					'page'              => esc_html__( 'Pages', 'top-10' ),
					'home'              => esc_html__( 'Home page', 'top-10' ),
					'feed'              => esc_html__( 'Feeds', 'top-10' ),
					'category_archives' => esc_html__( 'Category archives', 'top-10' ),
					'tag_archives'      => esc_html__( 'Tag archives', 'top-10' ),
					'other_archives'    => esc_html__( 'Other archives', 'top-10' ),
				),
			),
			'count_disp_form'       => array(
				'id'      => 'count_disp_form',
				'name'    => esc_html__( 'Format to display the post views', 'top-10' ),
				/* translators: 1: Opening a tag, 2: Closing a tag, 3: Opening code tage, 4. Closing code tag. */
				'desc'    => sprintf( esc_html__( 'Use %1$s to display the total count, %2$s for daily count and %3$s for overall counts across all posts. Default display is %4$s', 'top-10' ), '<code>%totalcount%</code>', '<code>%dailycount%</code>', '<code>%overallcount%</code>', '<code>Visited %totalcount% times, %dailycount% visit(s) today</code>' ),
				'type'    => 'textarea',
				'default' => 'Visited %totalcount% times, %dailycount% visit(s) today',
			),
			'count_disp_form_zero'  => array(
				'id'      => 'count_disp_form_zero',
				'name'    => esc_html__( 'No visits text', 'top-10' ),
				'desc'    => esc_html__( "This text is displayed when there are no hits for the post and it isn't a single page. For example, if you display post views on the Homepage or Archives, this text will be used. To override this, simply enter the same text as the above option.", 'top-10' ),
				'type'    => 'textarea',
				'default' => 'No visits yet',
			),
			'number_format_count'   => array(
				'id'      => 'number_format_count',
				'name'    => esc_html__( 'Number format post count', 'top-10' ),
				'desc'    => esc_html__( 'Activating this option will convert the post counts into a number format based on the locale', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'number_format_style'   => array(
				'id'      => 'number_format_style',
				'name'    => esc_html__( 'Number format style', 'top-10' ),
				'desc'    => esc_html__( 'Select Abbreviated to display large view counts in a compact form, e.g. 1.2k or 3.4M, wherever counts are displayed. Full displays the complete number.', 'top-10' ),
				'type'    => 'select',
				'default' => 'full',
				'options' => array(
					'full'        => esc_html__( 'Full', 'top-10' ),
					'abbreviated' => esc_html__( 'Abbreviated (1.2k, 3.4M)', 'top-10' ),
				),
			),
			'daily_midnight'        => array(
				'id'      => 'daily_midnight',
				'name'    => esc_html__( 'Start daily counts at midnight', 'top-10' ),
				'desc'    => esc_html__( 'The daily counter displays visits starting at midnight. This option is enabled by default, similar to most standard counters. If you disable this option, you can use the hourly setting in the next option.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'range_desc'            => array(
				'id'   => 'range_desc',
				'name' => esc_html__( 'Default custom period range', 'top-10' ),
				'desc' => esc_html__( 'The following two options let you set the default range for the custom period. This can be overridden in the widget settings.', 'top-10' ),
				'type' => 'descriptive_text',
			),
			'daily_range'           => array(
				'id'      => 'daily_range',
				'name'    => esc_html__( 'Day(s)', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '1',
				'min'     => '0',
				'size'    => 'small',
			),
			'hour_range'            => array(
				'id'      => 'hour_range',
				'name'    => esc_html__( 'Hour(s)', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '0',
				'min'     => '0',
				'max'     => '23',
				'size'    => 'small',
			),
			'dynamic_post_count'    => array(
				'id'      => 'dynamic_post_count',
				'name'    => esc_html__( 'Always display latest post count', 'top-10' ),
				'desc'    => esc_html__( 'This option uses JavaScript and will increase your page load time. Turn this off if you are not using caching plugins or are OK with displaying older cached counts.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'exclude_on_post_ids'   => array(
				'id'      => 'exclude_on_post_ids',
				'name'    => esc_html__( 'Exclude display on these post IDs', 'top-10' ),
				'desc'    => esc_html__( 'Comma-separated list of post or page IDs to exclude displaying the top posts on. e.g. 188,320,500', 'top-10' ),
				'type'    => 'numbercsv',
				'default' => '',
			),
			'data_mode'             => array(
				'id'      => 'data_mode',
				'name'    => esc_html__( 'Data source', 'top-10' ),
				'desc'    => self::get_data_mode_description(),
				'type'    => 'radiodesc',
				'default' => Koko_Analytics::MODE_TOP10,
				'options' => self::get_data_modes(),
			),
			'tracker_header'        => array(
				'id'   => 'tracker_header',
				'name' => '<h3>' . esc_html__( 'Tracker settings', 'top-10' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'trackers'              => array(
				'id'      => 'trackers',
				'name'    => esc_html__( 'Enable trackers', 'top-10' ),
				/* translators: 1: Code. */
				'desc'    => esc_html__( 'Top 10 tracks hits in two tables in the database. The overall table only tracks the total hits per post. The daily table tracks hits per post on an hourly basis.', 'top-10' ),
				'type'    => 'multicheck',
				'default' => 'overall,daily',
				'options' => array(
					'overall' => esc_html__( 'Overall', 'top-10' ),
					'daily'   => esc_html__( 'Daily range', 'top-10' ),
				),
			),
			'tracker_type'          => array(
				'id'      => 'tracker_type',
				'name'    => esc_html__( 'Tracker type', 'top-10' ),
				'desc'    => '',
				'type'    => 'radiodesc',
				'default' => 'query_based',
				'options' => self::get_tracker_types(),
			),
			'track_engagement'      => array(
				'id'      => 'track_engagement',
				'name'    => esc_html__( 'Count a view only after engagement', 'top-10' ),
				'desc'    => esc_html__( 'Wait for a trusted interaction or visible time before counting a view. Very short visits and link scanners may not be counted.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'engagement_dwell_time' => array(
				'id'      => 'engagement_dwell_time',
				'name'    => esc_html__( 'Visible time before counting a view', 'top-10' ),
				'desc'    => esc_html__( 'Seconds the page must stay visible before counting a view. Set to 0 to count as soon as the page is visible. Trusted pointer, touch, keyboard, and wheel interactions count immediately.', 'top-10' ),
				'type'    => 'number',
				'default' => 3,
				'min'     => 0,
				'max'     => 60,
				'step'    => 1,
			),
			'visit_sampling_rate'   => array(
				'id'      => 'visit_sampling_rate',
				'name'    => esc_html__( 'Sample recorded views', 'top-10' ),
				'desc'    => esc_html__( 'Record one in every selected number of eligible views and estimate the total. Available with Query, AJAX, and REST trackers when Pro entitlement and weighted storage are active. Fast and High-traffic trackers record every eligible view. Sampling is paused while unique visitor tracking is enabled. Purge page and CDN caches after changing this setting.', 'top-10' ),
				'type'    => 'select',
				'default' => 1,
				'options' => array(
					1   => esc_html__( 'Off (record every view)', 'top-10' ),
					2   => esc_html__( '1 in 2 views', 'top-10' ),
					5   => esc_html__( '1 in 5 views', 'top-10' ),
					10  => esc_html__( '1 in 10 views', 'top-10' ),
					20  => esc_html__( '1 in 20 views', 'top-10' ),
					50  => esc_html__( '1 in 50 views', 'top-10' ),
					100 => esc_html__( '1 in 100 views', 'top-10' ),
				),
				'pro'     => true,
			),
			'tracking_method'       => array(
				'id'      => 'tracking_method',
				'name'    => esc_html__( 'Tracking method', 'top-10' ),
				'desc'    => esc_html__( 'Funnel tracking buffers views in a staging table that is merged into the count tables by a background job every few minutes and is recommended for most sites. Switch to Legacy tracking if view counts are not updating on your site, e.g. when WP-Cron is disabled or unreliable. Legacy tracking does not populate the visits log table.', 'top-10' ),
				'type'    => 'radiodesc',
				'default' => 'funnel',
				'options' => self::get_tracking_methods(),
			),
			'tracker_all_pages'     => array(
				'id'      => 'tracker_all_pages',
				'name'    => esc_html__( 'Load tracker on all pages', 'top-10' ),
				'desc'    => esc_html__( 'This will load the tracker js on all pages. Helpful if you are running minification/concatenation plugins.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'track_sitewide'        => array(
				'id'      => 'track_sitewide',
				'name'    => esc_html__( 'Track site-wide views', 'top-10' ),
				'desc'    => esc_html__( 'Track views for the front page, posts page, archives, and search results in addition to individual posts and pages. Site-wide contexts use fixed reserved IDs in the shared Top 10 tables: front page = PHP_INT_MAX; home page = PHP_INT_MAX - 1; search = PHP_INT_MAX - 2; category = PHP_INT_MAX - 4; tag = PHP_INT_MAX - 5; taxonomy = PHP_INT_MAX - 6; author = PHP_INT_MAX - 7; post type archive = PHP_INT_MAX - 8; date archive = PHP_INT_MAX - 9; archive = PHP_INT_MAX - 10; other = PHP_INT_MAX - 11. These IDs are the same on every site and counts remain separate by site (blog ID).', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'track_feed_views'      => array(
				'id'      => 'track_feed_views',
				'name'    => esc_html__( 'Track feed views', 'top-10' ),
				'desc'    => esc_html__( 'Count post views from RSS/Atom feed readers via a tracking pixel. Views are added to the post\'s regular view count and also reported separately in the Feed vs web tab of the Top 10 dashboard. Note: some feed readers block remote images by default; views are only counted when the reader loads images.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'track_users'           => array(
				'id'      => 'track_users',
				'name'    => esc_html__( 'Track user groups', 'top-10' ) . ':',
				'desc'    => esc_html__( 'Uncheck above to disable tracking if the current user falls into any one of these groups.', 'top-10' ),
				'type'    => 'multicheck',
				'default' => 'authors,editors,admins',
				'options' => array(
					'authors' => esc_html__( 'Authors', 'top-10' ),
					'editors' => esc_html__( 'Editors', 'top-10' ),
					'admins'  => esc_html__( 'Admins', 'top-10' ),
				),
			),
			'logged_in'             => array(
				'id'      => 'logged_in',
				'name'    => esc_html__( 'Track logged-in users', 'top-10' ),
				'desc'    => esc_html__( 'Uncheck to stop tracking logged in users. Only logged out visitors will be tracked if this is disabled. Unchecking this will override the above setting.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'no_bots'               => array(
				'id'      => 'no_bots',
				'name'    => esc_html__( 'Do not track bots', 'top-10' ),
				'desc'    => esc_html__( 'Enable this if you want Top 10 to attempt to stop tracking bots. The plugin includes a comprehensive set of known bot user agents but in some cases this might not be enough to stop tracking bots.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'debug_mode'            => array(
				'id'      => 'debug_mode',
				'name'    => esc_html__( 'Debug mode', 'top-10' ),
				'desc'    => esc_html__( 'Setting this to true will force the tracker to display an output in the browser. This is useful if you are having issues and are seeking support.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
		);

		/**
		 * Filters the Counter settings array
		 *
		 * @since 3.3.0
		 *
		 * @param array $settings Counter settings array
		 */
		return apply_filters( self::$prefix . '_settings_counter', $settings );
	}


	/**
	 * Retrieve the array of List settings
	 *
	 * @since 3.3.0
	 *
	 * @return array List settings array
	 */
	public static function settings_list() {
		$settings = array(
			'use_global_settings'           => array(
				'id'      => 'use_global_settings',
				'name'    => esc_html__( 'Use global settings in block', 'top-10' ),
				'desc'    => esc_html__( 'If activated, the settings from this page are automatically inserted in the Popular Posts block. This also applies to existing blocks which do not have any attributes set if the post is edited.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'limit'                         => array(
				'id'      => 'limit',
				'name'    => esc_html__( 'Number of posts to display', 'top-10' ),
				'desc'    => esc_html__( 'Maximum number of posts that will be displayed in the list. This option is used if you do not specify the number of posts in the widget or shortcodes', 'top-10' ),
				'type'    => 'number',
				'default' => '10',
				'size'    => 'small',
			),
			'how_old'                       => array(
				'id'      => 'how_old',
				'name'    => esc_html__( 'Published age of posts', 'top-10' ),
				'desc'    => esc_html__( 'This options allows you to only show posts that have been published within the above day range. Applies to both overall posts and daily posts lists. e.g. 365 days will only show posts published in the last year in the popular posts lists. Enter 0 for no restriction.', 'top-10' ),
				'type'    => 'number',
				'default' => '0',
				'size'    => 'small',
			),
			'post_types'                    => array(
				'id'      => 'post_types',
				'name'    => esc_html__( 'Post types to include', 'top-10' ),
				'desc'    => esc_html__( 'At least one option should be selected above. Select which post types you want to include in the list of posts. This field can be overridden using a comma separated list of post types when using the manual display.', 'top-10' ),
				'type'    => 'posttypes',
				'default' => 'post',
			),
			'exclusion_header'              => array(
				'id'   => 'exclusion_header',
				'name' => '<h3>' . esc_html__( 'Exclusion settings', 'top-10' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'exclude_front'                 => array(
				'id'      => 'exclude_front',
				'name'    => esc_html__( 'Exclude Front page and Posts page', 'top-10' ),
				'desc'    => esc_html__( 'If you have designated specific pages for your Front page and Posts page via Settings > Reading, they will be tracked like any other page. Enable this option to exclude them from appearing in the popular posts lists. Note that tracking will still occur.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'exclude_current_post'          => array(
				'id'      => 'exclude_current_post',
				'name'    => esc_html__( 'Exclude current post', 'top-10' ),
				'desc'    => esc_html__( 'Enabling this will exclude the current post being browsed from being displayed in the popular posts list.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'exclude_post_ids'              => array(
				'id'      => 'exclude_post_ids',
				'name'    => esc_html__( 'Post/page IDs to exclude', 'top-10' ),
				'desc'    => esc_html__( 'Comma-separated list of post or page IDs to exclude from the list. e.g. 188,320,500', 'top-10' ),
				'type'    => 'numbercsv',
				'default' => '',
				'size'    => 'large',
			),
			'exclude_cat_slugs'             => array(
				'id'               => 'exclude_cat_slugs',
				'name'             => esc_html__( 'Exclude Categories', 'top-10' ),
				'desc'             => esc_html__( 'Comma separated list of category slugs. The field above has an autocomplete so simply start typing in the starting letters and it will prompt you with options. Does not support custom taxonomies.', 'top-10' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'category' ),
			),
			'exclude_categories'            => array(
				'id'       => 'exclude_categories',
				'name'     => esc_html__( 'Exclude category IDs', 'top-10' ),
				'desc'     => esc_html__( 'This is a readonly field that is automatically populated based on the above input when the settings are saved. These might differ from the IDs visible in the Categories page which use the term_id. Top 10 uses the term_taxonomy_id which is unique to this taxonomy.', 'top-10' ),
				'type'     => 'text',
				'default'  => '',
				'size'     => 'large',
				'readonly' => true,
			),
			'exclude_terms_include_parents' => array(
				'id'      => 'exclude_terms_include_parents',
				'name'    => esc_html__( 'Include parent categories', 'top-10' ),
				'desc'    => esc_html__( 'Exclude popular posts from parent categories or all ancestors for nested categories.', 'top-10' ),
				'type'    => 'radio',
				'default' => 'none',
				'options' => array(
					'none'   => esc_html__( 'None', 'top-10' ),
					'parent' => esc_html__( 'Only parent categories', 'top-10' ),
					'all'    => esc_html__( 'All ancestors', 'top-10' ),
				),
				'pro'     => true,
			),
			'exclude_on_cat_slugs'          => array(
				'id'               => 'exclude_on_cat_slugs',
				'name'             => esc_html__( 'Exclude on Categories', 'top-10' ),
				'desc'             => esc_html__( 'Comma separated list of category slugs. The field above has an autocomplete so simply start typing in the starting letters and it will prompt you with options. Does not support custom taxonomies.', 'top-10' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'category' ),
			),
			'customize_output_header'       => array(
				'id'   => 'customize_output_header',
				'name' => '<h3>' . esc_html__( 'Customize the output', 'top-10' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'title'                         => array(
				'id'      => 'title',
				'name'    => esc_html__( 'Heading of posts', 'top-10' ),
				'desc'    => esc_html__( 'Displayed before the list of the posts as a the master heading', 'top-10' ),
				'type'    => 'text',
				'default' => '<h3>' . esc_html__( 'Popular posts:', 'top-10' ) . '</h3>',
				'size'    => 'large',
			),
			'title_daily'                   => array(
				'id'      => 'title_daily',
				'name'    => esc_html__( 'Heading of posts for daily/custom period lists', 'top-10' ),
				'desc'    => esc_html__( 'Displayed before the list of the posts as a the master heading', 'top-10' ),
				'type'    => 'text',
				'default' => '<h3>' . esc_html__( 'Currently trending:', 'top-10' ) . '</h3>',
				'size'    => 'large',
			),
			'blank_output'                  => array(
				'id'      => 'blank_output',
				'name'    => esc_html__( 'Show when no posts are found', 'top-10' ),
				/* translators: 1: Code. */
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'blank',
				'options' => array(
					'blank'       => esc_html__( 'Blank output', 'top-10' ),
					'custom_text' => esc_html__( 'Display custom text', 'top-10' ),
				),
			),
			'blank_output_text'             => array(
				'id'      => 'blank_output_text',
				'name'    => esc_html__( 'Custom text', 'top-10' ),
				'desc'    => esc_html__( 'Enter the custom text that will be displayed if the second option is selected above', 'top-10' ),
				'type'    => 'textarea',
				'default' => esc_html__( 'No top posts yet', 'top-10' ),
			),
			'show_excerpt'                  => array(
				'id'      => 'show_excerpt',
				'name'    => esc_html__( 'Show post excerpt', 'top-10' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'excerpt_length'                => array(
				'id'      => 'excerpt_length',
				'name'    => esc_html__( 'Length of excerpt (in words)', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '10',
				'size'    => 'small',
			),
			'show_date'                     => array(
				'id'      => 'show_date',
				'name'    => esc_html__( 'Show date', 'top-10' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'show_author'                   => array(
				'id'      => 'show_author',
				'name'    => esc_html__( 'Show author', 'top-10' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'disp_list_count'               => array(
				'id'      => 'disp_list_count',
				'name'    => esc_html__( 'Show number of views', 'top-10' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'show_ratings'                  => array(
				'id'      => 'show_ratings',
				'name'    => esc_html__( 'Show WP-PostRatings rating', 'top-10' ),
				'desc'    => esc_html__( 'Display the rating from the WP-PostRatings plugin with each post in the list. This option only takes effect when the WP-PostRatings plugin is active. The Star rating output, including the text shown alongside the stars, comes from the "Ratings Voted Text" template which you can edit under WP-PostRatings » Settings » Templates.', 'top-10' ),
				'type'    => 'select',
				'default' => '',
				'options' => array(
					''      => esc_html__( 'Do not display', 'top-10' ),
					'stars' => esc_html__( 'Star rating', 'top-10' ),
					'score' => esc_html__( 'Average score, e.g. 4.25', 'top-10' ),
				),
			),
			'title_length'                  => array(
				'id'      => 'title_length',
				'name'    => esc_html__( 'Limit post title length (in characters)', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '60',
				'size'    => 'small',
			),
			'link_new_window'               => array(
				'id'      => 'link_new_window',
				'name'    => esc_html__( 'Open links in new window', 'top-10' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'link_nofollow'                 => array(
				'id'      => 'link_nofollow',
				'name'    => esc_html__( 'Add nofollow to links', 'top-10' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'html_wrapper_header'           => array(
				'id'   => 'html_wrapper_header',
				'name' => '<h3>' . esc_html__( 'HTML to display', 'top-10' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'before_list'                   => array(
				'id'      => 'before_list',
				'name'    => esc_html__( 'Before the list of posts', 'top-10' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '<ul>',
				'size'    => 'large',
			),
			'after_list'                    => array(
				'id'      => 'after_list',
				'name'    => esc_html__( 'After the list of posts', 'top-10' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '</ul>',
				'size'    => 'large',
			),
			'before_list_item'              => array(
				'id'      => 'before_list_item',
				'name'    => esc_html__( 'Before each list item', 'top-10' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '<li>',
				'size'    => 'large',
			),
			'after_list_item'               => array(
				'id'      => 'after_list_item',
				'name'    => esc_html__( 'After each list item', 'top-10' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '</li>',
				'size'    => 'large',
			),
		);

		/**
		 * Filters the List settings array
		 *
		 * @since 3.3.0
		 *
		 * @param array $settings List settings array
		 */
		return apply_filters( self::$prefix . '_settings_list', $settings );
	}


	/**
	 * Retrieve the array of Thumbnail settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Thumbnail settings array
	 */
	public static function settings_thumbnail() {
		$settings = array(
			'post_thumb_op'      => array(
				'id'      => 'post_thumb_op',
				'name'    => esc_html__( 'Location of the post thumbnail', 'top-10' ),
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'text_only',
				'options' => array(
					'inline'      => esc_html__( 'Display thumbnails inline with posts, before title', 'top-10' ),
					'after'       => esc_html__( 'Display thumbnails inline with posts, after title', 'top-10' ),
					'thumbs_only' => esc_html__( 'Display only thumbnails, no text', 'top-10' ),
					'text_only'   => esc_html__( 'Do not display thumbnails, only text', 'top-10' ),
				),
			),
			'thumb_size'         => array(
				'id'      => 'thumb_size',
				'name'    => esc_html__( 'Thumbnail size', 'top-10' ),
				'desc'    => esc_html__( 'You can choose from existing image sizes above or create a custom size (tptn_thumbnail). If you select a custom size, enter the width, height, and crop settings below. For best results, use a cropped image. Note that changing the width and/or height below will not automatically resize existing images. You will need to regenerate the images using a plugin or WP CLI: wp media regenerate.', 'top-10' ),
				'type'    => 'thumbsizes',
				'default' => 'tptn_thumbnail',
				'options' => Media_Handler::get_all_image_sizes(),
			),
			'thumb_width'        => array(
				'id'      => 'thumb_width',
				'name'    => esc_html__( 'Thumbnail width', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '250',
				'size'    => 'small',
			),
			'thumb_height'       => array(
				'id'      => 'thumb_height',
				'name'    => esc_html__( 'Thumbnail height', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '250',
				'size'    => 'small',
			),
			'thumb_crop'         => array(
				'id'      => 'thumb_crop',
				'name'    => esc_html__( 'Hard crop thumbnails', 'top-10' ),
				'desc'    => esc_html__( 'Check this box to hard crop the thumbnails. i.e. force the width and height above vs. maintaining proportions.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_create_sizes' => array(
				'id'      => 'thumb_create_sizes',
				'name'    => esc_html__( 'Generate thumbnail sizes', 'top-10' ),
				'desc'    => esc_html__( 'If you select this option and tptn_thumbnail is chosen above, the plugin will register the image size with WordPress to create new thumbnails. Note that this does not update old images, as explained above.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_html'         => array(
				'id'      => 'thumb_html',
				'name'    => esc_html__( 'Thumbnail size attributes', 'top-10' ),
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'html',
				'options' => array(
					/* translators: %s: Code. */
					'css'  => sprintf( esc_html__( 'Use CSS to set the width and height: e.g. %s', 'top-10' ), '<code>style="max-width:250px;max-height:250px"</code>' ),
					/* translators: %s: Code. */
					'html' => sprintf( esc_html__( 'Use HTML attributes to set the width and height: e.g. %s', 'top-10' ), '<code>width="250" height="250"</code>' ),
					'none' => esc_html__( 'No width or height set. You will need to use external styles to force any width or height of your choice.', 'top-10' ),
				),
			),
			'thumb_meta'         => array(
				'id'      => 'thumb_meta',
				'name'    => esc_html__( 'Thumbnail meta field name', 'top-10' ),
				'desc'    => esc_html__( 'The value of this field should contain the URL of the image and can be set in the metabox in the Edit Post screen', 'top-10' ),
				'type'    => 'text',
				'default' => 'post-image',
			),
			'scan_images'        => array(
				'id'      => 'scan_images',
				'name'    => esc_html__( 'Get first image', 'top-10' ),
				'desc'    => esc_html__( 'If enabled, the plugin will fetch the first image in the post content. Note that this might slow down your page loading time if the first image in the posts is large in file size.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_default_show' => array(
				'id'      => 'thumb_default_show',
				'name'    => esc_html__( 'Use default thumbnail', 'top-10' ),
				'desc'    => esc_html__( 'Check this box to show the default thumbnail from the next option if no thumbnail is found from the post.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_default'      => array(
				'id'                 => 'thumb_default',
				'name'               => esc_html__( 'Default thumbnail', 'top-10' ),
				'desc'               => esc_html__( 'Enter the full URL of the image that you wish to display if no thumbnail is found. This image will be displayed below.', 'top-10' ),
				'type'               => 'file',
				'default'            => Display::get_default_thumbnail(),
				'size'               => 'large',
				'modified_indicator' => false,
			),
		);

		/**
		 * Filters the Thumbnail settings array
		 *
		 * @since 3.3.0
		 *
		 * @param array $settings Thumbnail settings array
		 */
		return apply_filters( self::$prefix . '_settings_thumbnail', $settings );
	}


	/**
	 * Retrieve the array of Styles settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Styles settings array
	 */
	public static function settings_styles() {
		$settings = array(
			'tptn_styles' => array(
				'id'      => 'tptn_styles',
				'name'    => esc_html__( 'Popular posts style', 'top-10' ),
				'desc'    => '',
				'type'    => 'select',
				'default' => 'no_style',
				'options' => wp_list_pluck( self::get_styles(), 'name', 'id' ),
			),
			'custom_css'  => array(
				'id'          => 'custom_css',
				'name'        => esc_html__( 'Custom CSS', 'top-10' ),
				'desc'        => sprintf(
							/* translators: 1: Opening a tag, 2: Closing a tag, 3: Opening code tage, 4. Closing code tag. */
					esc_html__( 'Do not include %3$sstyle%4$s tags. Check out %1$sthis article%2$s for available CSS classes to style.', 'top-10' ),
					'<a href="' . esc_url( 'https://webberzone.com/support/knowledgebase/using-and-customising-top-10/' ) . '" target="_blank">',
					'</a>',
					'<code>',
					'</code>'
				),
				'type'        => 'css',
				'default'     => '',
				'field_class' => 'codemirror_css',
			),
		);

		/**
		 * Filters the Styles settings array
		 *
		 * @since 3.3.0
		 *
		 * @param array $settings Styles settings array
		 */
		return apply_filters( self::$prefix . '_settings_styles', $settings );
	}


	/**
	 * Retrieve the array of Maintenance settings
	 *
	 * @since 3.3.0
	 *
	 * @return array Maintenance settings array
	 */
	public static function settings_maintenance() {
		$settings = array(
			'cron_on'            => array(
				'id'      => 'cron_on',
				'name'    => esc_html__( 'Enable scheduled maintenance', 'top-10' ),
				'desc'    => sprintf(
				/* translators: 1: Constant holding number of days data is stored. */
					esc_html__( 'Regularly cleaning the database can enhance performance, especially for high-traffic blogs. Enabling maintenance will automatically delete entries older than %s days from the daily tables.', 'top-10' ),
					/** This filter is documented in includes/admin/class-cron.php */
					'<strong>' . (int) apply_filters( 'tptn_maintenance_days', TOP_TEN_STORE_DATA ) . '</strong>'
				),
				'type'    => 'checkbox',
				'default' => false,
			),
			'maintenance_days'   => array(
				'id'      => 'maintenance_days',
				'name'    => esc_html__( 'Daily table retention period', 'top-10' ),
				'desc'    => sprintf(
							/* translators: 1: Constant holding number of days data is stored. */
					esc_html__( 'Enter the number of days to retain data in the daily tables before scheduled maintenance removes older entries. Enter 0 to use the default value of %s days.', 'top-10' ),
					'<strong>' . TOP_TEN_STORE_DATA . '</strong>'
				),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'log_retention_days' => array(
				'id'      => 'log_retention_days',
				'name'    => esc_html__( 'Visits log retention period', 'top-10' ),
				'desc'    => sprintf(
							/* translators: 1: Default number of days for visits log retention. */
					esc_html__( 'Enter the number of days to retain raw visit rows in the visits log table. The log stores one row per visit and grows faster than the daily table, so a shorter window is recommended. Enter 0 to use the default value of %s days.', 'top-10' ),
					'<strong>' . TOP_TEN_LOG_STORE_DATA . '</strong>'
				),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'cron_range_desc'    => array(
				'id'   => 'cron_range_desc',
				'name' => esc_html__( 'Time to run maintenance', 'top-10' ),
				'desc' => esc_html__( 'The next two options allow you to set the time to run the cron.', 'top-10' ),
				'type' => 'descriptive_text',
			),
			'cron_hour'          => array(
				'id'      => 'cron_hour',
				'name'    => esc_html__( 'Hour', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '0',
				'min'     => '0',
				'max'     => '23',
				'size'    => 'small',
			),
			'cron_min'           => array(
				'id'      => 'cron_min',
				'name'    => esc_html__( 'Minute', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '0',
				'min'     => '0',
				'max'     => '59',
				'size'    => 'small',
			),
			'cron_recurrence'    => array(
				'id'      => 'cron_recurrence',
				'name'    => esc_html__( 'Run maintenance', 'top-10' ),
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'weekly',
				'options' => array(
					'daily'       => esc_html__( 'Daily', 'top-10' ),
					'weekly'      => esc_html__( 'Weekly', 'top-10' ),
					'fortnightly' => esc_html__( 'Fortnightly', 'top-10' ),
					'monthly'     => esc_html__( 'Monthly', 'top-10' ),
				),
			),
		);

		/**
		 * Filters the Maintenance settings array
		 *
		 * @since 3.3.0
		 *
		 * @param array $settings Maintenance settings array
		 */
		return apply_filters( self::$prefix . '_settings_maintenance', $settings );
	}


	/**
	 * Retrieve the array of Feed settings
	 *
	 * @since 2.8.0
	 *
	 * @return array Feed settings array
	 */
	public static function settings_feed() {
		$settings = array(
			'feed_permalink_overall' => array(
				'id'      => 'feed_permalink_overall',
				'name'    => esc_html__( 'Permalink - Overall', 'top-10' ),
				/* translators: 1: Opening link tag, 2: Closing link tag. */
				'desc'    => sprintf( esc_html__( 'This will set the path of the custom feed generated by the plugin for overall popular posts. You might need to %1$srefresh your permalinks%2$s when changing this option.', 'top-10' ), '<a href="' . admin_url( 'options-permalink.php' ) . '" target="_blank">', '</a>' ),
				'type'    => 'text',
				'default' => 'popular-posts',
				'size'    => 'large',
			),
			'feed_permalink_daily'   => array(
				'id'      => 'feed_permalink_daily',
				/* translators: %s: Custom period label (e.g. Daily, Custom (7 days)). */
				'name'    => sprintf( esc_html__( 'Permalink - %s', 'top-10' ), Helpers::get_daily_range_label( (int) \tptn_get_option( 'feed_daily_range', 1 ) ) ),
				/* translators: 1: Opening link tag, 2: Closing link tag. */
				'desc'    => sprintf( esc_html__( 'This will set the path of the custom feed generated by the plugin for daily/custom period popular posts. You might need to %1$srefresh your permalinks%2$s when changing this option.', 'top-10' ), '<a href="' . admin_url( 'options-permalink.php' ) . '" target="_blank">', '</a>' ),
				'type'    => 'text',
				'default' => 'popular-posts-daily',
				'size'    => 'large',
			),
			'feed_limit'             => array(
				'id'      => 'feed_limit',
				'name'    => esc_html__( 'Number of posts to display', 'top-10' ),
				'desc'    => esc_html__( 'Maximum number of posts that will be displayed in the custom feed.', 'top-10' ),
				'type'    => 'number',
				'default' => '10',
				'size'    => 'small',
			),
			'feed_daily_range'       => array(
				'id'      => 'feed_daily_range',
				'name'    => esc_html__( 'Custom period in day(s)', 'top-10' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '1',
				'min'     => '0',
				'size'    => 'small',
			),
			'feed_category_slugs'    => array(
				'id'               => 'feed_category_slugs',
				'name'             => esc_html__( 'Filter Categories', 'top-10' ),
				'desc'             => esc_html__( 'Comma separated list of category slugs to include in the feed. The field has an autocomplete so simply start typing the starting letters and it will prompt you with options. Leave blank to include all categories.', 'top-10' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'category' ),
				'pro'              => true,
			),
		);

		/**
		 * Filters the Feed settings array
		 *
		 * @since 2.8.0
		 *
		 * @param array $settings Feed settings array
		 */
		return apply_filters( self::$prefix . '_settings_feed', $settings );
	}

	/**
	 * Retrieve the array of Features settings
	 *
	 * All features are enabled by default. Disabling a feature stops its
	 * classes from being loaded on any request.
	 *
	 * @since 4.4.0
	 *
	 * @return array Features settings array
	 */
	public static function settings_features() {
		$settings = array(
			'features_header'                => array(
				'id'   => 'features_header',
				'name' => '<h3>' . esc_html__( 'Features', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Turn off any features you do not use and the plugin will not load their code. All features are enabled by default. Blocks that are disabled will render as empty on the front end and show an unavailable notice in the block editor.', 'top-10' ),
				'type' => 'header',
			),
			'features_display_header'        => array(
				'id'   => 'features_display_header',
				'name' => '<h3>' . esc_html__( 'Content and display', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Control the blocks, widgets, page builders, and author tools registered by Top 10.', 'top-10' ),
				'type' => 'header',
			),
			'enable_blocks'                  => array(
				'id'      => 'enable_blocks',
				'name'    => esc_html__( 'Popular Posts and Post Count blocks', 'top-10' ),
				'desc'    => esc_html__( 'Registers the free Popular Posts and Post Count blocks for the block editor.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_legacy_widgets'          => array(
				'id'      => 'enable_legacy_widgets',
				'name'    => esc_html__( 'Legacy widgets', 'top-10' ),
				'desc'    => esc_html__( 'Registers the classic Popular Posts and Views Count widgets. Disable this if you use blocks instead of classic widgets.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_advanced_block'          => array(
				'id'      => 'enable_advanced_block',
				'name'    => esc_html__( 'Top 10 Popular Posts — Advanced block', 'top-10' ),
				'desc'    => esc_html__( 'Registers the Advanced Popular Posts block with editable cards and layout patterns.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_query_block'             => array(
				'id'      => 'enable_query_block',
				'name'    => esc_html__( 'Query block', 'top-10' ),
				'desc'    => esc_html__( 'Registers the Top 10 Query block and the pre-built block patterns.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_featured_image_block'    => array(
				'id'      => 'enable_featured_image_block',
				'name'    => esc_html__( 'Featured Image block', 'top-10' ),
				'desc'    => esc_html__( 'Extends the core Featured Image block with Top 10 options.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_popular_posts_pro_block' => array(
				'id'      => 'enable_popular_posts_pro_block',
				'name'    => esc_html__( 'Popular Posts Pro block', 'top-10' ),
				'desc'    => esc_html__( 'Registers the Popular Posts Pro block for the block editor.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_page_builders'           => array(
				'id'      => 'enable_page_builders',
				'name'    => esc_html__( 'Page builder integrations', 'top-10' ),
				'desc'    => esc_html__( 'Registers the Popular Posts elements for Elementor, Bricks Builder, and WPBakery Page Builder.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_popular_authors'         => array(
				'id'      => 'enable_popular_authors',
				'name'    => esc_html__( 'Popular Authors', 'top-10' ),
				'desc'    => esc_html__( 'Enables the Popular Authors blocks, shortcodes, widgets and settings.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'features_performance_header'    => array(
				'id'   => 'features_performance_header',
				'name' => '<h3>' . esc_html__( 'Performance', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Control optional output performance modules.', 'top-10' ),
				'type' => 'header',
			),
			'enable_lazy_load'               => array(
				'id'      => 'enable_lazy_load',
				'name'    => esc_html__( 'Lazy-load module', 'top-10' ),
				'desc'    => esc_html__( 'Loads the lazy-loading module and its REST endpoint. Disable this to remove lazy-loading support, including per-shortcode and per-block lazy_load overrides. Requires REST API endpoints to be enabled.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'features_tracking_header'       => array(
				'id'   => 'features_tracking_header',
				'name' => '<h3>' . esc_html__( 'Tracking and feeds', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Control how Top 10 records views and provides popular posts feeds.', 'top-10' ),
				'type' => 'header',
			),
			'enable_feed'                    => array(
				'id'      => 'enable_feed',
				'name'    => esc_html__( 'Popular posts feeds', 'top-10' ),
				'desc'    => esc_html__( 'Adds custom RSS feeds for overall and daily popular posts. The feed settings are on the Feed tab.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_fast_tracker'            => array(
				'id'      => 'enable_fast_tracker',
				'name'    => esc_html__( 'Fast and High-traffic trackers', 'top-10' ),
				'desc'    => esc_html__( 'Adds the Fast tracker and High-traffic tracker options to the Tracker type setting. If this is disabled while one of these trackers is in use, the tracker type will be reset to the default.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_sitewide_tracking'       => array(
				'id'      => 'enable_sitewide_tracking',
				'name'    => esc_html__( 'Site-wide tracking', 'top-10' ),
				'desc'    => esc_html__( 'Enables the site-wide tracking feature. When enabled, turn on Track site-wide views under Counter/Tracker to count front pages, posts pages, archives, and searches.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'features_data_header'           => array(
				'id'   => 'features_data_header',
				'name' => '<h3>' . esc_html__( 'Data and maintenance', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Control tools that manage and reduce stored view data.', 'top-10' ),
				'type' => 'header',
			),
			'enable_daily_table_rollup'      => array(
				'id'      => 'enable_daily_table_rollup',
				'name'    => esc_html__( 'Daily table size reduction', 'top-10' ),
				'desc'    => esc_html__( 'Enables the Reduce Daily Table Size tool and the wp top10 db rollup command for combining older hourly records.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'features_admin_header'          => array(
				'id'   => 'features_admin_header',
				'name' => '<h3>' . esc_html__( 'Administration', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Control additional Top 10 administration features.', 'top-10' ),
				'type' => 'header',
			),
			'enable_pro_dashboard_widgets'   => array(
				'id'      => 'enable_pro_dashboard_widgets',
				'name'    => esc_html__( 'Pro dashboard widgets', 'top-10' ),
				'desc'    => esc_html__( 'Adds the enhanced Top 10 Pro widgets to the WordPress dashboard.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'features_api_header'            => array(
				'id'   => 'features_api_header',
				'name' => '<h3>' . esc_html__( 'API integrations', 'top-10' ) . '</h3>',
				'desc' => esc_html__( 'Control the Top 10 REST API endpoints used by integrations, tracking, blocks, and lazy loading.', 'top-10' ),
				'type' => 'header',
			),
			'enable_abilities_api'           => array(
				'id'      => 'enable_abilities_api',
				'name'    => esc_html__( 'Abilities API', 'top-10' ),
				'desc'    => esc_html__( 'Expose popular posts and view counts to authenticated integrations on WordPress 6.9+. Pro also exposes count editing and cache clearing. These abilities work independently of the Top 10 REST API endpoints.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_rest_api'                => array(
				'id'      => 'enable_rest_api',
				'name'    => esc_html__( 'REST API endpoints', 'top-10' ),
				'desc'    => esc_html__( 'Registers the top-10/v1 endpoints for popular posts, tracking, counters, blocks, and lazy loading. Keep enabled if your tracker type is REST-based or if your integrations or blocks use these endpoints.', 'top-10' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
		);

		/**
		 * Filters the Features settings array
		 *
		 * @since 4.4.0
		 *
		 * @param array $settings Features settings array
		 */
		return apply_filters( self::$prefix . '_settings_features', $settings );
	}

	/**
	 * Get the various styles.
	 *
	 * @since  2.5.0
	 * @return array Style options.
	 */
	public static function get_styles() {
		$styles = array(
			array(
				'id'          => 'no_style',
				'name'        => esc_html__( 'No styles', 'top-10' ),
				'description' => esc_html__( 'Select this option if you plan to add your own styles', 'top-10' ) . '<br />',
			),
			array(
				'id'          => 'text_only',
				'name'        => esc_html__( 'Text only', 'top-10' ),
				'description' => esc_html__( 'Disable thumbnails and no longer include the default style sheet included in the plugin', 'top-10' ) . '<br />',
			),
			array(
				'id'          => 'left_thumbs',
				'name'        => esc_html__( 'Left thumbnails', 'top-10' ),
				'description' => esc_html__( 'Enabling this option will set the post thumbnail to be before text. Disabling this option will not revert any settings.', 'top-10' ),
			),
		);

		/**
		 * Filter the array containing the types of styles to add your own.
		 *
		 * @since 2.5.0
		 *
		 * @param array $styles Different styles.
		 */
		return apply_filters( self::$prefix . '_get_styles', $styles );
	}

	/**
	 * Get User Roles.
	 *
	 * @since 4.0.0
	 *
	 * @param  array $remove_roles Roles to remove.
	 * @return array User roles in the format 'role' => 'name'.
	 */
	public static function get_user_roles( $remove_roles = array() ) {
		// Get the global $wp_roles object using the wp_roles() function.
		$wp_roles = wp_roles();

		// Initialize the array to store roles in the desired format.
		$roles_array = array();

		if ( ! empty( $wp_roles->roles ) ) {
			// Loop through all roles and store them in 'role' => 'name' format.
			foreach ( $wp_roles->roles as $role_key => $role_details ) {
				if ( in_array( $role_key, $remove_roles, true ) ) {
					continue;
				}
				$roles_array[ $role_key ] = esc_html( $role_details['name'] );
			}
		} else {
			// Fallback to default WordPress roles.
			$default_roles = array(
				'administrator' => esc_html__( 'Administrator' ),
				'editor'        => esc_html__( 'Editor' ),
				'author'        => esc_html__( 'Author' ),
				'contributor'   => esc_html__( 'Contributor' ),
				'subscriber'    => esc_html__( 'Subscriber' ),
			);

			foreach ( $default_roles as $role_key => $role_name ) {
				if ( ! in_array( $role_key, $remove_roles, true ) ) {
					$roles_array[ $role_key ] = $role_name;
				}
			}
		}

		return $roles_array;
	}

	/**
	 * Adding WordPress plugin action links.
	 *
	 * @since 3.3.0
	 *
	 * @param  array $links Array of links.
	 * @return array
	 */
	public function plugin_actions_links( $links ) {

		return array_merge(
			array(
				'settings' => '<a href="' . admin_url( 'admin.php?page=' . $this->menu_slug ) . '">' . esc_html__( 'Settings', 'top-10' ) . '</a>',
			),
			$links
		);
	}

	/**
	 * Add meta links on Plugins page.
	 *
	 * @since 3.3.0
	 *
	 * @param  array  $links Array of Links.
	 * @param  string $file  Current file.
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {

		if ( false !== strpos( $file, 'top-10.php' ) ) {
			$new_links = array(
				'support'    => '<a href = "https://wordpress.org/support/plugin/top-10">' . esc_html__( 'Support', 'top-10' ) . '</a>',
				'donate'     => '<a href = "https://webberzone.com/go/donate-wz">' . esc_html__( 'Donate', 'top-10' ) . '</a>',
				'contribute' => '<a href = "https://github.com/WebberZone/top-10">' . esc_html__( 'Contribute', 'top-10' ) . '</a>',
			);

			$links = array_merge( $links, $new_links );
		}
		return $links;
	}

	/**
	 * Get the help sidebar content to display on the plugin settings page.
	 *
	 * @since 1.8.0
	 */
	public function get_help_sidebar() {
		$help_sidebar =
		/* translators: 1: Plugin support site link. */
		'<p>' . sprintf( __( 'For more information or how to get support visit the <a href="%s">support site</a>.', 'top-10' ), esc_url( 'https://webberzone.com/support/' ) ) . '</p>' .
		/* translators: 1: WordPress.org support forums link. */
		'<p>' . sprintf( __( 'Support queries should be posted in the <a href="%s">WordPress.org support forums</a>.', 'top-10' ), esc_url( 'https://wordpress.org/support/plugin/top-10' ) ) . '</p>' .
		'<p>' . sprintf(
		/* translators: 1: Github issues link, 2: Github plugin page link. */
			__( '<a href="%1$s">Post an issue</a> on <a href="%2$s">GitHub</a> (bug reports only).', 'top-10' ),
			esc_url( 'https://github.com/ajaydsouza/top-10/issues' ),
			esc_url( 'https://github.com/ajaydsouza/top-10' )
		) . '</p>';

		/**
		 * Filter to modify the help sidebar content.
		 *
		 * @since 1.8.0
		 *
		 * @param string $help_sidebar Help sidebar content.
		 */
		return apply_filters( self::$prefix . '_settings_help', $help_sidebar );
	}

	/**
	 * Get the help tabs to display on the plugin settings page.
	 *
	 * @since 1.8.0
	 */
	public function get_help_tabs() {
		$help_tabs = array(
			array(
				'id'      => 'tptn-settings-general-help',
				'title'   => esc_html__( 'General', 'top-10' ),
				'content' =>
				'<p><strong>' . esc_html__( 'This tab provides global settings for how Top 10 works across your site.', 'top-10' ) . '</strong></p>' .
				'<p>' . esc_html__( 'Configure caching, uninstall behaviour, admin columns, the dashboard, and other high-level options. You must click the Save Changes button at the bottom of the screen for new settings to take effect.', 'top-10' ) . '</p>',
			),
			array(
				'id'      => 'tptn-settings-counter-help',
				'title'   => esc_html__( 'Counter / Tracker', 'top-10' ),
				'content' =>
				'<p><strong>' . esc_html__( 'This tab controls how Top 10 tracks and displays view counts.', 'top-10' ) . '</strong></p>' .
							'<p>' . esc_html__( 'Choose where to display view counts, how they are formatted, which visits are tracked, and how the tracker works (REST API, query variables, or Ajax).', 'top-10' ) . '</p>',
			),
			array(
				'id'      => 'tptn-settings-list-help',
				'title'   => esc_html__( 'Posts list', 'top-10' ),
				'content' =>
				'<p><strong>' . esc_html__( 'This tab controls the popular posts list output.', 'top-10' ) . '</strong></p>' .
							'<p>' . esc_html__( 'Configure the number of posts, age of posts, post types, exclusions, and what information is shown (title, date, author, views, excerpts, and HTML wrappers).', 'top-10' ) . '</p>',
			),
			array(
				'id'      => 'tptn-settings-thumbnail-help',
				'title'   => esc_html__( 'Thumbnail', 'top-10' ),
				'content' =>
				'<p><strong>' . esc_html__( 'This tab manages thumbnail settings for the popular posts list.', 'top-10' ) . '</strong></p>' .
							'<p>' . esc_html__( 'Choose whether thumbnails are displayed, select the image size, configure custom dimensions, cropping, the default thumbnail, and fallback behaviour when no thumbnail is found.', 'top-10' ) . '</p>',
			),
			array(
				'id'      => 'tptn-settings-styles-help',
				'title'   => esc_html__( 'Styles', 'top-10' ),
				'content' =>
				'<p><strong>' . esc_html__( 'This tab controls how the popular posts list is styled.', 'top-10' ) . '</strong></p>' .
							'<p>' . esc_html__( 'Select a built-in style or disable styles if you want to fully control the look using your own CSS.', 'top-10' ) . '</p>',
			),
			array(
				'id'      => 'tptn-settings-maintenance-help',
				'title'   => esc_html__( 'Maintenance', 'top-10' ),
				'content' =>
				'<p><strong>' . esc_html__( 'This tab handles tools and maintenance-related options.', 'top-10' ) . '</strong></p>' .
							'<p>' . esc_html__( 'Use this screen to reset settings, clear cached popular posts, and manage database-related options such as pruning or rebuilding counts.', 'top-10' ) . '</p>',
			),
			array(
				'id'      => 'tptn-settings-feed-help',
				'title'   => esc_html__( 'Feed', 'top-10' ),
				'content' =>
				'<p><strong>' . esc_html__( 'This tab controls how Top 10 content appears in your site feed.', 'top-10' ) . '</strong></p>' .
							'<p>' . esc_html__( 'Configure copyright text and additional HTML that is added before or after the content in your feeds.', 'top-10' ) . '</p>',
			),
		);

		/**
		 * Filter to add more help tabs.
		 *
		 * @since 1.8.0
		 *
		 * @param array $help_tabs Associative array of help tabs.
		 */
		return apply_filters( self::$prefix . '_settings_help', $help_tabs );
	}

	/**
	 * Function returns the different types of trackers.
	 *
	 * @since  3.3.0
	 * @return array Tracker types.
	 */
	public static function get_tracker_types() {

		$trackers = array(
			array(
				'id'          => 'rest_based',
				'name'        => __( 'REST API based', 'top-10' ),
				'description' => __( 'Uses the REST API to record visits', 'top-10' ),
			),
			array(
				'id'          => 'query_based',
				'name'        => __( 'Query variable based', 'top-10' ),
				'description' => __( 'Uses query variables to record visits', 'top-10' ),
			),
			array(
				'id'          => 'ajaxurl',
				'name'        => __( 'Ajaxurl based', 'top-10' ),
				'description' => __( 'Uses admin-ajax.php which is inbuilt within WordPress to process the tracker', 'top-10' ),
			),
		);

		/**
		 * Filter the array containing the types of trackers to add your own.
		 *
		 * @since 2.4.0
		 *
		 * @param array $trackers Different trackers.
		 */
		return apply_filters( self::$prefix . '_get_tracker_types', $trackers );
	}

	/**
	 * Function returns the different data modes.
	 *
	 * @since  4.6.0
	 * @return array Data modes.
	 */
	public static function get_data_modes() {

		$modes = array(
			array(
				'id'          => Koko_Analytics::MODE_TOP10,
				'name'        => __( 'Top 10', 'top-10' ),
				'description' => __( 'Top 10 tracks views and powers the popular posts (default)', 'top-10' ),
			),
			array(
				'id'          => Koko_Analytics::MODE_HYBRID,
				'name'        => __( 'Hybrid', 'top-10' ),
				'description' => __( 'Koko Analytics powers the popular posts while Top 10 keeps tracking views and counts', 'top-10' ),
			),
			array(
				'id'          => Koko_Analytics::MODE_KOKO,
				'name'        => __( 'Koko Analytics only', 'top-10' ),
				'description' => __( 'Koko Analytics powers the popular posts. Top 10 stops tracking and hides the view counts it adds to posts and the admin post lists', 'top-10' ),
			),
		);

		/**
		 * Filter the array containing the data modes.
		 *
		 * @since 4.6.0
		 *
		 * @param array $modes Data modes.
		 */
		return apply_filters( self::$prefix . '_get_data_modes', $modes );
	}

	/**
	 * Get the description for the data source setting.
	 *
	 * @since 4.6.0
	 *
	 * @return string Description.
	 */
	public static function get_data_mode_description() {
		$labels = wp_list_pluck( self::get_data_modes(), 'name', 'id' );
		$mode   = Koko_Analytics::get_effective_mode();
		$status = '<strong>' . sprintf(
			/* translators: %s: Data mode name. */
			esc_html__( 'In use: %s.', 'top-10' ),
			esc_html( $labels[ $mode ] ?? $mode )
		) . '</strong> ';
		if ( Koko_Analytics::is_available() ) {
			/* translators: %s: Koko Analytics version. */
			$status .= sprintf( esc_html__( 'Koko Analytics %s detected.', 'top-10' ), esc_html( Koko_Analytics::get_version() ) ) . ' ';
		}

		$desc = $status . esc_html__( 'Koko Analytics counts page views per day, so custom periods are rounded to whole days and overall counts cover the data Koko Analytics keeps. In network-wide lists, each site uses its own Koko Analytics data, or Top 10 counts where Koko Analytics is not active.', 'top-10' );

		if ( ! Koko_Analytics::is_available() ) {
			$desc .= ' <strong>' . sprintf(
				/* translators: %s: Link to the Koko Analytics plugin. */
				esc_html__( 'Install and activate %s to use the Hybrid or Koko Analytics only modes.', 'top-10' ),
				'<a href="https://wordpress.org/plugins/koko-analytics/" target="_blank">Koko Analytics</a>'
			) . '</strong>';
		}

		return $desc;
	}

	/**
	 * Function returns the different tracking methods.
	 *
	 * @since  4.3.3
	 * @return array Tracking methods.
	 */
	public static function get_tracking_methods() {

		$methods = array(
			array(
				'id'          => 'funnel',
				'name'        => __( 'Funnel tracking', 'top-10' ),
				'description' => __( 'Views are buffered and merged into the count tables every few minutes (default)', 'top-10' ),
			),
			array(
				'id'          => 'legacy',
				'name'        => __( 'Legacy tracking', 'top-10' ),
				'description' => __( 'Views are written directly to the count tables on every visit (behaviour of versions before 4.3)', 'top-10' ),
			),
		);

		/**
		 * Filter the array containing the tracking methods.
		 *
		 * @since 4.3.3
		 *
		 * @param array $methods Tracking methods.
		 */
		return apply_filters( self::$prefix . '_get_tracking_methods', $methods );
	}




	/**
	 * Add footer text on the plugin page.
	 *
	 * @since 2.0.0
	 */
	public static function get_admin_footer_text() {
		return sprintf(
		/* translators: 1: Opening achor tag with Plugin page link, 2: Closing anchor tag, 3: Opening anchor tag with review link. */
			__( 'Thank you for using %1$sWebberZone Top 10%2$s! Please %3$srate us%2$s on WordPress.org', 'top-10' ),
			'<a href="https://webberzone.com/plugins/top-10/" target="_blank">',
			'</a>',
			'<a href="https://wordpress.org/support/plugin/top-10/reviews/#new-post" target="_blank">'
		);
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @since 3.3.0
	 *
	 * @param string $hook Current hook.
	 */
	public function admin_enqueue_scripts( $hook ) {

		if ( ! isset( $this->settings_api->settings_page ) || $this->settings_api->settings_page !== $hook ) {
			return;
		}

		wp_enqueue_script( 'top-ten-admin-js' );
		wp_enqueue_style( 'top-ten-admin-css' );
		wp_enqueue_style( 'wp-spinner' );
		wp_localize_script(
			'top-ten-admin-js',
			'tptn_admin',
			array(
				'thumb_default' => Display::get_default_thumbnail(),
			)
		);
		wp_localize_script(
			'top-ten-admin-js',
			'top_ten_admin_data',
			array(
				'security' => wp_create_nonce( 'tptn-admin' ),
				'strings'  => array(
					'confirm_message'            => esc_html__( 'Are you sure you want to clear the cache?', 'top-10' ),
					'confirm_title'              => esc_html__( 'Clear the cache?', 'top-10' ),
					'confirm_label'              => esc_html__( 'Clear cache', 'top-10' ),
					'cancel_label'               => esc_html__( 'Cancel', 'top-10' ),
					'clearing_text'              => esc_html__( 'Clearing...', 'top-10' ),
					'success_message'            => esc_html__( 'Cache cleared successfully!', 'top-10' ),
					'fail_message'               => esc_html__( 'Failed to clear cache. Please try again.', 'top-10' ),
					'request_fail_message'       => esc_html__( 'Request failed: ', 'top-10' ),
					'result_title'               => esc_html__( 'Cache clear complete', 'top-10' ),
					'fast_config_generate_title' => esc_html__( 'Generate the High-traffic config?', 'top-10' ),
					'fast_config_delete_title'   => esc_html__( 'Delete the High-traffic config?', 'top-10' ),
					'fast_config_result_title'   => esc_html__( 'High-traffic config', 'top-10' ),
					'error_title'                => esc_html__( 'The action could not be completed', 'top-10' ),
					'close_label'                => esc_html__( 'Close', 'top-10' ),
					'continue_label'             => esc_html__( 'Continue', 'top-10' ),
					'delete_label'               => esc_html__( 'Delete', 'top-10' ),
					'left_thumbs_message'        => esc_html__( 'Note: This setting cannot be changed as the Popular posts style is set to Left thumbnails. You can change the style in the Styles tab.', 'top-10' ),
					'grid_thumbs_message'        => esc_html__( 'Note: This setting cannot be changed as the Popular posts style is set to Grid thumbnails. You can change the style in the Styles tab.', 'top-10' ),
					'text_only_message'          => esc_html__( 'Note: This setting cannot be changed as the Popular posts style is set to Text only. You can change the style in the Styles tab.', 'top-10' ),
				),
			)
		);
	}

	/**
	 * Modify settings when they are being saved.
	 *
	 * @since 3.3.0
	 *
	 * @param  array $settings Settings array.
	 * @return array Sanitized settings array.
	 */
	public function change_settings_on_save( $settings ) {
		if ( isset( $settings['visit_sampling_rate'] ) ) {
			$rate                            = absint( $settings['visit_sampling_rate'] );
			$settings['visit_sampling_rate'] = in_array( $rate, array( 1, 2, 5, 10, 20, 50, 100 ), true ) ? $rate : 1;
		}

		Settings_Sanitize::sanitize_tax_slugs( $settings, 'exclude_cat_slugs', 'exclude_categories' );
		Settings_Sanitize::sanitize_tax_slugs( $settings, 'exclude_on_cat_slugs', 'exclude_on_categories' );
		Settings_Sanitize::sanitize_tax_slugs( $settings, 'feed_category_slugs', 'feed_categories' );
		$settings['engagement_dwell_time'] = min( 60, max( 0, (int) ( $settings['engagement_dwell_time'] ?? 3 ) ) );

		// Save cron settings.
		$settings['cron_hour'] = min( 23, absint( $settings['cron_hour'] ) );
		$settings['cron_min']  = min( 59, absint( $settings['cron_min'] ) );

		if ( ! empty( $settings['cron_on'] ) ) {
			\WebberZone\Top_Ten\Admin\Cron::enable_run( $settings['cron_hour'], $settings['cron_min'], $settings['cron_recurrence'] );
		} else {
			\WebberZone\Top_Ten\Admin\Cron::disable_run();
		}

		// Force thumb_width and thumb_height if either are zero.
		if ( empty( $settings['thumb_width'] ) || empty( $settings['thumb_height'] ) ) {
			list( $settings['thumb_width'], $settings['thumb_height'] ) = Media_Handler::get_thumb_size( $settings['thumb_size'] );
		}

		// Overwrite settings based on selected style; guard against missing keys on reset.
		$style = $settings['tptn_styles'] ?? '';

		$inline_thumb_styles = array(
			'left_thumbs' => esc_html__( 'Note: Thumbnail location can only be Inline, After, or Thumbnails only when the Popular posts style is set to Left thumbnails. You can change the style in the Styles tab.', 'top-10' ),
			'grid_thumbs' => esc_html__( 'Note: Thumbnail location can only be Inline, After, or Thumbnails only when the Popular posts style is set to Grid thumbnails. You can change the style in the Styles tab.', 'top-10' ),
		);

		if ( array_key_exists( $style, $inline_thumb_styles ) ) {
			$post_thumb_op = $settings['post_thumb_op'] ?? '';
			if ( 'inline' !== $post_thumb_op && 'after' !== $post_thumb_op && 'thumbs_only' !== $post_thumb_op ) {
				$settings['post_thumb_op'] = 'inline';
			}

			add_settings_error(
				self::$prefix . '-notices',
				'',
				$inline_thumb_styles[ $style ],
				'warning'
			);
		}
		// Overwrite settings if text_only style is selected.
		if ( 'text_only' === $style ) {
			$settings['post_thumb_op'] = 'text_only';

			add_settings_error(
				self::$prefix . '-notices',
				'',
				esc_html__( 'Note: Thumbnail location set to Text only as the Popular posts style is set to Text only. You can change the style in the Styles tab.', 'top-10' ),
				'warning'
			);
		}

		// If the fast/high-traffic trackers are disabled, reset the tracker type to the default.
		if ( isset( $settings['enable_fast_tracker'] ) && empty( $settings['enable_fast_tracker'] ) && isset( $settings['tracker_type'] ) && in_array( $settings['tracker_type'], array( 'fast_tracker', 'high_traffic_tracker' ), true ) ) {
			$settings['tracker_type'] = 'query_based';

			add_settings_error(
				self::$prefix . '-notices',
				'',
				esc_html__( 'Note: Tracker type has been reset to the default as the Fast and High-traffic trackers feature is disabled.', 'top-10' ),
				'warning'
			);
		}

		// Delete the cache.
		\WebberZone\Top_Ten\Util\Cache::delete();

		return $settings;
	}

	/**
	 * Display the default thumbnail below the setting.
	 *
	 * @since 3.3.0
	 *
	 * @param  string $html Current HTML.
	 * @param  array  $args Argument array of the setting.
	 * @return string
	 */
	public function display_admin_thumbnail( $html, $args ) {

		$thumb_default = \tptn_get_option( 'thumb_default' );

		if ( 'thumb_default' === $args['id'] && '' !== $thumb_default ) {
			$html .= '<br />';
			$html .= sprintf( '<img src="%1$s" style="max-width:200px" title="%2$s" alt="%2$s" />', esc_attr( $thumb_default ), esc_html__( 'Default thumbnail', 'top-10' ) );
		}

		return $html;
	}

	/**
	 * Display the default thumbnail below the setting.
	 *
	 * @since 3.3.0
	 *
	 * @param  string $html Current HTML.
	 * @param  array  $args Argument array of the setting.
	 * @return string
	 */
	public function reset_default_thumb_setting( $html, $args ) {

		$thumb_default = \tptn_get_option( 'thumb_default' );

		if ( 'thumb_default' === $args['id'] && Display::get_default_thumbnail() !== $thumb_default ) {
			$html = '<span class="dashicons dashicons-undo reset-default-thumb" style="cursor: pointer;" title="' . esc_attr__( 'Reset', 'top-10' ) . '"></span> <br />' . $html;
		}

		return $html;
	}

	/**
	 * Add a link to the Tools page from the settings page.
	 *
	 * @since 3.5.0
	 */
	public static function settings_page_header() {
		global $tptn_freemius;
		?>
		<p>
		<?php if ( ! $tptn_freemius->is_paying() ) { ?>
			<a class="tptn_button tptn_button_gold" href="<?php echo esc_url( $tptn_freemius->get_upgrade_url() ); ?>">
			<?php esc_html_e( 'Upgrade to Pro', 'top-10' ); ?>
			</a>
		<?php } ?>
		</p>

		<?php
	}

	/**
	 * Updated the settings fields to display a pro version link.
	 *
	 * @param  string $output Settings field HTML.
	 * @param  array  $args   Settings field arguments.
	 * @return string Updated HTML.
	 */
	public static function after_setting_output( $output, $args ) {
		if ( isset( $args['pro'] ) && $args['pro'] ) {
			$output .= sprintf(
				'<a class="tptn_button tptn_button_gold" target="_blank" href="%s" title="%s">%s</a>',
				esc_url( \WebberZone\Top_Ten\tptn_freemius()->get_upgrade_url() ),
				esc_attr__( 'Upgrade to Pro', 'top-10' ),
				esc_html__( 'Upgrade to Pro', 'top-10' )
			);
		}

		if ( isset( $args['id'] ) && 'tptn_styles' === $args['id'] ) {
			$post_thumb_op = \tptn_get_option( 'post_thumb_op' );
			$tptn_style    = \tptn_get_option( 'tptn_styles' );

			if ( 'text_only' === $post_thumb_op && 'text_only' !== $tptn_style ) {
				$output .= sprintf(
					'<p class="description" style="color:#9B0800;">%s</p>',
					esc_html__( 'Note: Thumbnail location is set to "Do not display thumbnails, only text". This may override the selected style.', 'top-10' )
				);
			}
		}

		return $output;
	}

	/**
	 * Add a button to the settings page to start the settings wizard.
	 *
	 * @since 4.2.0
	 */
	public function add_wizard_button() {
		printf(
			'<br /><a aria-label="%s" class="button button-secondary" href="%s" title="%s" style="margin-top: 10px;">%s</a>',
			esc_attr__( 'Start Settings Wizard', 'top-10' ),
			esc_url( admin_url( 'admin.php?page=tptn_wizard' ) ),
			esc_attr__( 'Start Settings Wizard', 'top-10' ),
			esc_html__( 'Start Settings Wizard', 'top-10' )
		);
	}

	/**
	 * Handle Tom Select taxonomy search AJAX requests.
	 *
	 * @since 4.2.0
	 *
	 * @return void
	 */
	public static function taxonomy_search_tom_select() {
		// Verify nonce.
		if ( ! isset( $_REQUEST['nonce'] ) ) {
			wp_send_json_error( array( 'message' => 'Missing nonce' ) );
		}

		$nonce_valid = wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), self::$prefix . '_taxonomy_search_tom_select' );

		if ( ! $nonce_valid ) {
			wp_send_json_error(
				array(
					'message'         => 'Invalid nonce',
					'received_nonce'  => sanitize_key( $_REQUEST['nonce'] ),
					'expected_action' => self::$prefix . '_taxonomy_search_tom_select',
				)
			);
		}

		if ( ! isset( $_REQUEST['endpoint'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_send_json_error( 'Missing endpoint' );
		}

		$endpoint = sanitize_key( $_REQUEST['endpoint'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$search_term = isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$comma = _x( ',', 'tag delimiter', 'top-10' );
		if ( ',' !== $comma ) {
			$search_term = str_replace( $comma, ',', $search_term );
		}
		if ( false !== strpos( $search_term, ',' ) ) {
			$search_term = explode( ',', $search_term );
			$search_term = $search_term[ count( $search_term ) - 1 ];
		}
		$search_term = trim( $search_term, " \t\n\r\0\x0B" );

		if ( 'public_taxonomies' === $endpoint ) {
			$taxonomies = (array) get_taxonomies( array( 'public' => true ), 'objects' );
			$taxonomy   = array();
			$tax        = null;

			foreach ( $taxonomies as $taxonomy_name => $taxonomy_object ) {
				if ( empty( $taxonomy_object->cap->assign_terms ) ) {
					continue;
				}

				if ( ! current_user_can( $taxonomy_object->cap->assign_terms ) ) {
					continue;
				}

				$taxonomy[] = $taxonomy_object->name;
			}

			if ( empty( $taxonomy ) ) {
				wp_send_json_success( array() );
			}

			$tax = get_taxonomy( $taxonomy[0] );
		} else {
			$taxonomy = $endpoint;
			$tax      = get_taxonomy( $taxonomy );

			if ( ! $tax ) {
				wp_send_json_error( 'Invalid taxonomy' );
			}

			if ( ! current_user_can( $tax->cap->assign_terms ) ) {
				wp_send_json_error( 'Insufficient permissions' );
			}
		}

		/**
	* This filter has been defined in /wp-admin/includes/ajax-actions.php
*/
		$term_search_min_chars = (int) apply_filters( 'term_search_min_chars', 2, $tax, $search_term );

		/*
		* Require $term_search_min_chars chars for matching (default: 2)
		* ensure it's a non-negative, non-zero integer.
		*/
		if ( ( 0 === $term_search_min_chars ) || ( strlen( $search_term ) < $term_search_min_chars ) ) {
			wp_send_json_success( array() );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'name__like' => $search_term,
				'hide_empty' => false,
			)
		);

		$results = array();
		foreach ( (array) $terms as $term ) {
			$formatted_string = "{$term->name} ({$term->taxonomy}:{$term->term_taxonomy_id})";
			$results[]        = array(
				'value' => $formatted_string,
				'text'  => $term->name,
			);
		}

		wp_send_json_success( $results );
	}

	/**
	 * Get field attributes for Tom Select taxonomy search fields.
	 *
	 * @since 4.2.0
	 *
	 * @param  string $taxonomy  The taxonomy to search.
	 * @param  array  $ts_config Optional Tom Select configuration.
	 * @return array Field attributes array.
	 */
	private static function get_taxonomy_search_field_attributes( $taxonomy, $ts_config = array() ) {
		$attributes = array(
			'data-wp-prefix'   => strtoupper( (string) self::$prefix ),
			'data-wp-action'   => self::$prefix . '_taxonomy_search_tom_select',
			'data-wp-nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
			'data-wp-endpoint' => $taxonomy,
		);

		if ( ! empty( $ts_config ) ) {
			$attributes['data-ts-config'] = wp_json_encode( $ts_config );
		}

		return $attributes;
	}

	/**
	 * Get field attributes for Tom Select meta key search fields.
	 *
	 * @since 4.2.0
	 *
	 * @param  array $ts_config Optional Tom Select configuration.
	 * @return array Field attributes array.
	 */
	private static function get_meta_keys_search_field_attributes( $ts_config = array() ) {
		$attributes = array(
			'data-wp-prefix'   => strtoupper( (string) self::$prefix ),
			'data-wp-action'   => self::$prefix . '_taxonomy_search_tom_select',
			'data-wp-nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
			'data-wp-endpoint' => 'meta_keys',
		);

		if ( ! empty( $ts_config ) ) {
			$attributes['data-ts-config'] = wp_json_encode( $ts_config );
		}

		return $attributes;
	}
}
