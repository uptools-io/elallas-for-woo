<?php
/**
 * Closes withdrawal cases automatically once they are fully refunded.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Woo;

use LightweightPlugins\Elallas\Database\CaseRepository;
use LightweightPlugins\Elallas\Domain\CaseService;
use LightweightPlugins\Elallas\Domain\RefundState;
use LightweightPlugins\Elallas\Models\CaseStatus;
use LightweightPlugins\Elallas\Options;
use LightweightPlugins\Elallas\Support\Logger;

/**
 * Listens to every WooCommerce refund (admin, payment gateway webhooks, our
 * own RefundCreator) and, when the opt-in setting is on, closes each case of
 * the order that is now fully refunded. The close goes through
 * CaseService::change_status() as a system action, so it is logged once.
 */
final class RefundAutoClose {

	/**
	 * Nesting depth of suspensions (RefundCreator handles its own refunds).
	 *
	 * @var int
	 */
	private static int $suspended = 0;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_order_refunded', [ $this, 'on_refunded' ], 10, 2 );
	}

	/**
	 * WooCommerce refund created (fires after the order is saved).
	 *
	 * @param int|string $order_id  Order ID.
	 * @param int|string $refund_id Refund ID.
	 * @return void
	 */
	public function on_refunded( $order_id, $refund_id = 0 ): void {
		unset( $refund_id );

		if ( self::$suspended > 0 ) {
			return;
		}

		self::close_refunded_cases( (int) $order_id );
	}

	/**
	 * Ignore refund hooks until resume() (the caller re-checks itself).
	 *
	 * @return void
	 */
	public static function suspend(): void {
		++self::$suspended;
	}

	/**
	 * End a suspend().
	 *
	 * @return void
	 */
	public static function resume(): void {
		self::$suspended = max( 0, self::$suspended - 1 );
	}

	/**
	 * Whether the setting is on.
	 *
	 * @return bool
	 */
	public static function enabled(): bool {
		return (bool) Options::get( 'auto_close_on_refund' );
	}

	/**
	 * Close every fully refunded, still open case of the order.
	 *
	 * @param int $order_id Order ID.
	 * @return int Number of cases closed.
	 */
	public static function close_refunded_cases( int $order_id ): int {
		if ( $order_id <= 0 || ! self::enabled() ) {
			return 0;
		}

		$order = OrderAdapter::get_order( $order_id );

		if ( null === $order ) {
			return 0;
		}

		$service = new CaseService();
		$closed  = 0;

		foreach ( CaseRepository::find_by_order( $order_id ) as $case ) {
			if ( ! RefundState::is_closable_status( $case->status )
				|| ! RefundState::closes_case( $case->status, CaseRefundStatus::for_case( $case, $order ) ) ) {
				continue;
			}

			// Null actor = system (CaseService logs it as such).
			if ( $service->change_status( $case->id, CaseStatus::CLOSED, null ) ) {
				++$closed;
				Logger::info(
					'Elállási ügy automatikusan lezárva visszatérítés után.',
					[
						'case_id'  => $case->id,
						'order_id' => $order_id,
					]
				);
			}
		}

		return $closed;
	}
}
