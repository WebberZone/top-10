<?php
/**
 * Statistics class.
 *
 * @package WebberZone\Top_Ten\Admin
 */

namespace WebberZone\Top_Ten\Admin;

use WebberZone\Top_Ten\Util\Hook_Registry;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Top_Ten_Statistics class.
 */
class Statistics {

	/**
	 * WP_List_Table object.
	 *
	 * @var \WebberZone\Top_Ten\Admin\Statistics_Table
	 */
	public $pop_posts_table;

	/**
	 * Parent Menu ID.
	 *
	 * @since 3.3.0
	 *
	 * @var string Parent Menu ID.
	 */
	public $parent_id;

	/**
	 * Class constructor.
	 *
	 * @access public
	 * @return void
	 */
	public function __construct() {
		Hook_Registry::add_filter( 'set-screen-option', array( __CLASS__, 'set_screen' ), 10, 3 );
		Hook_Registry::add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		Hook_Registry::add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
	}

	/**
	 * Enqueue scripts in admin area.
	 *
	 * @since 3.0.0
	 *
	 * @param string $hook The current admin page.
	 */
	public function admin_enqueue_scripts( $hook ) {
		if ( $hook === $this->parent_id ) {
			wp_enqueue_script( 'top-ten-admin-js' );
			wp_enqueue_style( 'top-ten-admin-css' );
			self::localize_delete_strings();
		}
	}

	/**
	 * Pass the delete-count confirmation strings to the admin script.
	 *
	 * @since 4.7.2
	 */
	public static function localize_delete_strings() {
		wp_localize_script(
			'top-ten-admin-js',
			'top_ten_admin_data',
			array(
				'strings' => array(
					'cancel_label'         => esc_html__( 'Cancel', 'top-10' ),
					'close_label'          => esc_html__( 'Close', 'top-10' ),
					'delete_count_title'   => esc_html__( 'Delete the view counts for this post?', 'top-10' ),
					'delete_count_message' => esc_html__( 'This permanently deletes the total and daily view counts for this post. It cannot be undone.', 'top-10' ),
					'delete_count_label'   => esc_html__( 'Delete counts', 'top-10' ),
					'bulk_delete_title'    => esc_html__( 'Delete view counts for the selected posts?', 'top-10' ),
					/* translators: %d: number of selected posts. */
					'bulk_delete_message'  => esc_html__( 'This permanently deletes the total and daily view counts for %d selected post(s). It cannot be undone.', 'top-10' ),
				),
			)
		);
	}

	/**
	 * Admin Menu.
	 *
	 * @since 3.0.0
	 */
	public function admin_menu() {
		$this->parent_id = add_submenu_page(
			'tptn_dashboard',
			__( 'Top 10 Popular Posts', 'top-10' ),
			__( 'Popular Posts', 'top-10' ),
			'manage_options',
			'tptn_popular_posts',
			array( $this, 'render_page' )
		);

		add_action( "load-{$this->parent_id}", array( $this, 'screen_option' ) );
	}

	/**
	 * Set screen options.
	 *
	 * @param  string $status Status of screen.
	 * @param  string $option Option name.
	 * @param  string $value  Option value.
	 * @return string Value.
	 */
	public static function set_screen( $status, $option, $value ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		return $value;
	}

	/**
	 * Plugin settings page
	 */
	public function render_page() {

		$page = '';
		if ( isset( $_REQUEST['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Top 10 Popular Posts', 'top-10' ); ?></h1>
			<?php
			/** This action is documented in includes/admin/class-dashboard.php */
			do_action( 'tptn_settings_page_header' );
			?>

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<div class="meta-box-sortables ui-sortable">
							<form method="get">
								<input type="hidden" name="page" value="<?php echo esc_attr( $page ); ?>" />
								<?php
								$this->pop_posts_table->prepare_items();
								$this->pop_posts_table->search_box( __( 'Search Popular Posts', 'top-10' ), 'top-10' );
								$this->pop_posts_table->display();
								?>
							</form>
							<?php do_action( 'tptn_statistics_after_table' ); ?>
						</div>
					</div>
					<div id="postbox-container-1" class="postbox-container">
						<div id="side-sortables" class="meta-box-sortables ui-sortable">
						<?php \WebberZone\Top_Ten\Admin\Admin::display_admin_sidebar(); ?>
						</div><!-- /side-sortables -->
					</div><!-- /postbox-container-1 -->
				</div><!-- /post-body -->
				<br class="clear" />
			</div><!-- /poststuff -->
		</div>
		<?php
	}

	/**
	 * Screen options
	 */
	public function screen_option() {
		$option = 'per_page';
		$args   = array(
			'label'   => __( 'Popular Posts', 'top-10' ),
			'default' => 20,
			'option'  => 'pop_posts_per_page',
		);
		add_screen_option( $option, $args );
		$this->pop_posts_table = new Statistics_Table();
	}
}
