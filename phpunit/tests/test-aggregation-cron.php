<?php
/**
 * Regression tests for the aggregation schedule recovery notices.
 *
 * @package Top_Ten
 */

use WebberZone\Top_Ten\Admin\Cron;

/**
 * Verify recovery through the admin check and its visible notice.
 */
class Aggregation_Cron_Test extends WP_UnitTestCase {
	/**
	 * Only report a repair if WordPress actually has a recurring event.
	 *
	 * @dataProvider schedule_results
	 *
	 * @param true|WP_Error|null $schedule_result Simulated scheduler response, or null to use core.
	 * @param string             $expected_notice Expected notice text.
	 * @param bool               $saved Whether the recurring job should exist.
	 */
	public function test_aggregation_repair_notice( $schedule_result, $expected_notice, $saved ) {
		$hook = 'tptn_aggregation_cron_hook';
		wp_clear_scheduled_hook( $hook );
		$override = static function ( $pre, $event ) use ( $hook, $schedule_result ) {
			return $hook === $event->hook ? $schedule_result : $pre;
		};
		add_filter( 'pre_schedule_event', $override, 10, 2 );

		try {
			$cron = new Cron();
			$cron->check_aggregation_cron();

			$this->assertSame( $saved ? 'two_minutes' : false, wp_get_schedule( $hook ) );
			ob_start();
			$cron->aggregation_cron_missing_notice();
			$notice = ob_get_clean();

			$this->assertStringContainsString( $expected_notice, $notice );
			if ( ! $saved ) {
				$this->assertStringNotContainsString( 'has been rescheduled', $notice );
			}
		} finally {
			remove_filter( 'pre_schedule_event', $override, 10 );
			wp_clear_scheduled_hook( $hook );
		}
	}

	/**
	 * Supply successful and rejected schedule writes.
	 *
	 * @return array
	 */
	public static function schedule_results() {
		return array(
			'saved'           => array( null, 'has been rescheduled automatically', true ),
			'failed'          => array( new WP_Error( 'could_not_set', 'Test: could not save the cron list' ), 'Test: could not save the cron list', false ),
			'false success'   => array( true, 'WordPress did not save a recurring aggregation job', false ),
		);
	}
}
