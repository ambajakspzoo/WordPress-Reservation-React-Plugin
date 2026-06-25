<?php
/**
 * Verification tests.
 *
 * @package Reservation
 */

use PHPUnit\Framework\TestCase;

/**
 * Tests for RVN_Verification.
 */
class Test_RVN_Verification extends TestCase {

	/**
	 * Created reservation IDs for cleanup.
	 *
	 * @var int[]
	 */
	private $reservation_ids = array();

	/**
	 * Created item IDs for cleanup.
	 *
	 * @var int[]
	 */
	private $item_ids = array();

	/**
	 * Original settings option value.
	 *
	 * @var array|false
	 */
	private $original_settings;

	/**
	 * Set up each test.
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->original_settings = get_option( RVN_Settings::OPTION_KEY );
		update_option(
			RVN_Settings::OPTION_KEY,
			array_merge(
				RVN_Settings::defaults(),
				array(
					'verification_timeout_minutes' => 30,
				)
			)
		);
	}

	/**
	 * Tear down each test.
	 */
	protected function tearDown(): void {
		foreach ( $this->reservation_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		foreach ( $this->item_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		if ( false === $this->original_settings ) {
			delete_option( RVN_Settings::OPTION_KEY );
		} else {
			update_option( RVN_Settings::OPTION_KEY, $this->original_settings );
		}

		parent::tearDown();
	}

	/**
	 * Create a test reservable item.
	 *
	 * @return int
	 */
	private function create_item() {
		$post_id = wp_insert_post(
			array(
				'post_type'   => RVN_Item_Post_Type::POST_TYPE,
				'post_title'  => 'Test item ' . wp_generate_password( 6, false ),
				'post_status' => 'publish',
			),
			true
		);

		$this->item_ids[] = $post_id;

		return $post_id;
	}

	/**
	 * Create a pending reservation.
	 *
	 * @param array $overrides Reservation data overrides.
	 * @return int
	 */
	private function create_pending_reservation( array $overrides = array() ) {
		$item_id = $overrides['item_id'] ?? $this->create_item();

		$data = array_merge(
			array(
				'item_id'    => $item_id,
				'name'       => 'Test Guest',
				'email'      => 'guest@example.com',
				'phone'      => '5551234567',
				'date'       => gmdate( 'Y-m-d', strtotime( '+2 days' ) ),
				'start_time' => '10:00',
				'end_time'   => '11:00',
				'duration'   => '60',
				'status'     => 'pending',
			),
			$overrides
		);

		$post_id = RVN_Post_Type::create( $data );
		$this->reservation_ids[] = $post_id;

		return $post_id;
	}

	/**
	 * Pending reservations block slots until verified.
	 */
	public function test_pending_reservation_blocks_slot() {
		$item_id = $this->create_item();
		$date    = gmdate( 'Y-m-d', strtotime( '+2 days' ) );

		$post_id = $this->create_pending_reservation(
			array(
				'item_id' => $item_id,
				'date'    => $date,
			)
		);

		$this->assertTrue( RVN_Verification::blocks_slot( $post_id ) );

		$reservations = RVN_Post_Type::get_for_date( $date, $item_id );
		$this->assertCount( 1, $reservations );
		$this->assertSame( $post_id, $reservations[0]['id'] );
	}

	/**
	 * Expired pending reservations no longer block slots.
	 */
	public function test_expired_pending_does_not_block_slot() {
		$item_id = $this->create_item();
		$date    = gmdate( 'Y-m-d', strtotime( '+2 days' ) );

		$post_id = $this->create_pending_reservation(
			array(
				'item_id' => $item_id,
				'date'    => $date,
			)
		);

		update_post_meta( $post_id, RVN_Verification::META_EXPIRES, time() - 60 );

		$this->assertTrue( RVN_Verification::is_expired( $post_id ) );
		$this->assertFalse( RVN_Verification::blocks_slot( $post_id ) );

		$reservations = RVN_Post_Type::get_for_date( $date, $item_id );
		$this->assertCount( 0, $reservations );
	}

	/**
	 * Verifying a token confirms the reservation.
	 */
	public function test_verify_token_confirms_reservation() {
		$post_id = $this->create_pending_reservation();
		$token   = get_post_meta( $post_id, RVN_Verification::META_TOKEN, true );

		$result = RVN_Verification::verify_token( $token );

		$this->assertTrue( $result['success'] );
		$this->assertSame( 'confirmed', get_post_meta( $post_id, 'rvn_status', true ) );
		$this->assertTrue( RVN_Verification::blocks_slot( $post_id ) );
		$this->assertSame( '', get_post_meta( $post_id, RVN_Verification::META_TOKEN, true ) );
	}

	/**
	 * Expire cron cancels stale pending reservations.
	 */
	public function test_expire_stale_pending_cancels_reservations() {
		$post_id = $this->create_pending_reservation();
		update_post_meta( $post_id, RVN_Verification::META_EXPIRES, time() - 60 );

		$expired = RVN_Verification::expire_stale_pending();

		$this->assertSame( 1, $expired );
		$this->assertSame( 'cancelled', get_post_meta( $post_id, 'rvn_status', true ) );
		$this->assertFalse( RVN_Verification::blocks_slot( $post_id ) );
	}

	/**
	 * Verification timeout respects global settings.
	 */
	public function test_timeout_uses_global_settings() {
		$settings = RVN_Settings::get();
		$settings['verification_timeout_minutes'] = 90;
		update_option( RVN_Settings::OPTION_KEY, $settings );

		$post_id = $this->create_pending_reservation();
		$expires = (int) get_post_meta( $post_id, RVN_Verification::META_EXPIRES, true );

		$this->assertGreaterThanOrEqual( time() + ( 89 * MINUTE_IN_SECONDS ), $expires );
		$this->assertLessThanOrEqual( time() + ( 91 * MINUTE_IN_SECONDS ), $expires );
	}
}
