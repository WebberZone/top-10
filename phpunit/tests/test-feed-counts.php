<?php

use WebberZone\Top_Ten\Admin\Activator;
use WebberZone\Top_Ten\Database;
use WebberZone\Top_Ten\Feed_Counts;
use WebberZone\Top_Ten\Util\Csv_Helper;

class FeedCountsTest extends WP_UnitTestCase {

	public static function set_up_before_class() {
		parent::set_up_before_class();
		Activator::create_tables();
		Activator::single_activate();
	}

	public function set_up() {
		parent::set_up();
		Feed_Counts::maybe_upgrade();
	}

	private function counts( int $post_id, bool $daily = false ): array {
		global $wpdb;
		$table = Database::get_table( $daily );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(cntaccess) AS total, SUM(feedcnt) AS feed FROM {$table} WHERE postnumber = %d AND blog_id = %d", $post_id, get_current_blog_id() ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( (int) $row['total'], (int) $row['feed'] );
	}

	private function clear_post_rows( int $post_id ): void {
		global $wpdb;
		$blog_id = get_current_blog_id();
		foreach ( array( Database::get_funnel_table(), Database::get_log_table(), Database::get_table( false ), Database::get_table( true ) ) as $table ) {
			$wpdb->delete( $table, array( 'postnumber' => $post_id, 'blog_id' => $blog_id ), array( '%d', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	public function test_aggregation_counts_feed_views_separately() {
		$id = self::factory()->post->create();
		$this->clear_post_rows( $id );
		Database::append_to_funnel( $id, get_current_blog_id(), 11, 1 );
		Database::append_to_funnel( $id, get_current_blog_id(), 11, 1 );
		Database::append_to_funnel( $id, get_current_blog_id(), 11, 0 );
		$this->assertTrue( Database::aggregate_visit_log( 10000, get_current_blog_id() ) );
		$this->assertSame( array( 3, 2 ), $this->counts( $id ) );
		$this->assertSame( array( 3, 2 ), $this->counts( $id, true ) );
	}

	public function test_weighted_funnel_aggregation_scales_views_and_feed_counts() {
		global $wpdb;
		$id = self::factory()->post->create();
		$this->clear_post_rows( $id );
		Database::append_to_funnel( $id, get_current_blog_id(), 11, 1, null, null, null, '', 5 );
		Database::append_to_funnel( $id, get_current_blog_id(), 11, 0, null, null, null, '', 3 );
		$this->assertTrue( Database::aggregate_visit_log( 10000, get_current_blog_id() ) );
		$this->assertSame( array( 8, 5 ), $this->counts( $id ) );
		$this->assertSame( array( 8, 5 ), $this->counts( $id, true ) );
		$this->assertSame( array( 5, 3 ), array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT weight FROM %i WHERE postnumber = %d ORDER BY id ASC', Database::get_log_table(), $id ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public function test_funnel_write_uses_unit_weight_until_schema_is_verified() {
		global $wpdb, $tptn_db_version;
		$id = self::factory()->post->create();
		$this->clear_post_rows( $id );
		delete_site_option( 'tptn_weight_schema_version' );
		try {
			$this->assertFalse( Database::has_weight_schema() );
			$this->assertSame( 1, Database::append_to_funnel( $id, get_current_blog_id(), 11, 0, null, null, null, '', 9 ) );
			$this->assertSame( 1, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT weight FROM %i WHERE postnumber = %d', Database::get_funnel_table(), $id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$this->assertTrue( Database::aggregate_visit_log( 10000, get_current_blog_id() ) );
			$this->assertSame( array( 1, 0 ), $this->counts( $id ) );
		} finally {
			update_site_option( 'tptn_weight_schema_version', (string) $tptn_db_version );
		}
	}

	public function test_legacy_direct_writes_count_feed_views() {
		$id = self::factory()->post->create();
		$this->clear_post_rows( $id );
		Database::update_counts_direct( $id, get_current_blog_id(), 11, 1 );
		Database::update_counts_direct( $id, get_current_blog_id(), 11, 0 );
		$this->assertSame( array( 2, 1 ), $this->counts( $id ) );
		$this->assertSame( array( 2, 1 ), $this->counts( $id, true ) );
	}

	public function test_weighted_legacy_writes_scale_views_and_feed_counts() {
		$id = self::factory()->post->create();
		$this->clear_post_rows( $id );
		Database::update_counts_direct( $id, get_current_blog_id(), 11, 1, null, null, null, 4 );
		Database::update_counts_direct( $id, get_current_blog_id(), 11, 0, null, null, null, 2 );
		$this->assertSame( array( 6, 4 ), $this->counts( $id ) );
		$this->assertSame( array( 6, 4 ), $this->counts( $id, true ) );
	}

	public function test_feed_backfill_uses_weighted_log_events() {
		global $wpdb;
		$id = self::factory()->post->create();
		$this->clear_post_rows( $id );
		Database::update_counts_direct( $id, get_current_blog_id(), 11, 0, null, null, null, 10 );
		$log = Database::get_log_table();
		foreach ( array( 4, 2 ) as $weight ) {
			$wpdb->insert(
				$log,
				array(
					'postnumber' => $id,
					'blog_id'    => get_current_blog_id(),
					'visited_at' => current_time( 'mysql' ),
					'source'     => 1,
					'weight'     => $weight,
				),
				array( '%d', '%d', '%s', '%d', '%d' )
			);
		}
		$this->assertTrue( Feed_Counts::enable() );
		Feed_Counts::run_backfill();
		$this->assertSame( array( 10, 6 ), $this->counts( $id ) );
		$this->assertSame( array( 10, 6 ), $this->counts( $id, true ) );
	}

	public function test_feed_backfill_counts_rows_when_log_weight_schema_is_missing() {
		global $wpdb;
		$id  = self::factory()->post->create();
		$log = Database::get_log_table();
		$this->clear_post_rows( $id );
		Database::update_counts_direct( $id, get_current_blog_id(), 11, 0 );
		Database::update_counts_direct( $id, get_current_blog_id(), 11, 0 );
		$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP COLUMN weight', $log ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		Database::clear_table_installation_cache();
		try {
			for ( $index = 0; $index < 2; $index++ ) {
				$wpdb->insert(
					$log,
					array(
						'postnumber' => $id,
						'blog_id'    => get_current_blog_id(),
						'visited_at' => current_time( 'mysql' ),
						'source'     => 1,
					),
					array( '%d', '%d', '%s', '%d' )
				);
			}
			$this->assertTrue( Feed_Counts::enable() );
			Feed_Counts::run_backfill();
			$this->assertSame( array( 2, 2 ), $this->counts( $id ) );
			$this->assertSame( array( 2, 2 ), $this->counts( $id, true ) );
		} finally {
			Database::clear_table_installation_cache();
			if ( ! Database::table_has_column( $log, 'weight' ) ) {
				$wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN weight bigint(20) UNSIGNED NOT NULL DEFAULT '1'", $log ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			}
			Database::clear_table_installation_cache();
		}
	}

	public function test_set_count_clamps_feed_views_to_the_new_total() {
		$id = self::factory()->post->create();
		Database::update_counts_direct( $id, get_current_blog_id(), 1, 1 );
		Database::update_counts_direct( $id, get_current_blog_id(), 1, 1 );
		Database::set_count( $id, 1 );
		$this->assertSame( array( 1, 1 ), $this->counts( $id ) );
		Database::set_count( $id, 0 );
		$this->assertSame( array( 0, 0 ), $this->counts( $id ) );
	}

	public function test_csv_round_trip_keeps_feed_visits_and_reads_old_files() {
		$file = tempnam( sys_get_temp_dir(), 'tptn-feed' );
		$fh   = fopen( $file, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		Csv_Helper::write_export_csv(
			$fh,
			array(
				array( 'postnumber' => 7, 'cntaccess' => 12, 'blog_id' => 1, 'feedcnt' => 5 ),
			),
			false
		);
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$parsed = Csv_Helper::parse_import_file( $file );
		$this->assertSame( 5, $parsed['rows'][0]['feedcnt'] );
		$this->assertSame( 12, $parsed['rows'][0]['cntaccess'] );

		$fh = fopen( $file, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		Csv_Helper::write_export_csv( $fh, array( array( 'postnumber' => 7, 'cntaccess' => 12, 'blog_id' => 1 ) ), false );
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$parsed = Csv_Helper::parse_import_file( $file );
		$this->assertArrayNotHasKey( 'feedcnt', $parsed['rows'][0] );
		unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}
