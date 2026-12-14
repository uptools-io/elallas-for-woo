<?php
/**
 * Refund state of a withdrawal case.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Domain;

use LightweightPlugins\Elallas\Models\CaseStatus;

/**
 * Pure refund-state decision on the case's own items.
 *
 * A case counts as refunded ("full") when every withdrawn, non-excepted line
 * has been refunded in at least the withdrawn quantity, or when the whole
 * order has been refunded. Refund quantities count when the refund was
 * recorded for this case or carries no case tag (a refund made directly in
 * WooCommerce or by a payment gateway); refunds recorded for another case of
 * the same order do not count.
 */
final class RefundState {

	public const FULL    = 'full';
	public const PARTIAL = 'partial';
	public const NONE    = 'none';

	/**
	 * Tolerance for comparing money amounts.
	 */
	private const EPSILON = 0.005;

	/**
	 * Resolve the state.
	 *
	 * @param array<int, array<string, mixed>> $lines          Case lines: item_id, qty_withdrawn, excepted.
	 * @param array<int, array<string, mixed>> $refunds        Refunds: case_id (0 = untagged), items (order item ID => qty).
	 * @param int                              $case_id        Case ID.
	 * @param float                            $order_total    Order total.
	 * @param float                            $order_refunded Total refunded on the order.
	 * @return string One of the state constants.
	 */
	public static function resolve( array $lines, array $refunds, int $case_id, float $order_total, float $order_refunded ): string {
		if ( $order_total > 0 && $order_refunded >= $order_total - self::EPSILON ) {
			return self::FULL;
		}

		$refunded = [];
		$any      = false;

		foreach ( $refunds as $refund ) {
			$tag = (int) ( $refund['case_id'] ?? 0 );

			if ( 0 !== $tag && $tag !== $case_id ) {
				continue;
			}

			$any = true;

			foreach ( (array) ( $refund['items'] ?? [] ) as $item_id => $qty ) {
				$refunded[ (int) $item_id ] = ( $refunded[ (int) $item_id ] ?? 0 ) + abs( (int) $qty );
			}
		}

		return self::lines_covered( $lines, $refunded ) ? self::FULL : ( $any ? self::PARTIAL : self::NONE );
	}

	/**
	 * Whether every withdrawn, non-excepted line is refunded in full.
	 *
	 * @param array<int, array<string, mixed>> $lines    Case lines.
	 * @param array<int, int>                  $refunded Refunded quantity per order item ID.
	 * @return bool False when the case has no such line.
	 */
	private static function lines_covered( array $lines, array $refunded ): bool {
		$checked = 0;

		foreach ( $lines as $line ) {
			$qty = (int) ( $line['qty_withdrawn'] ?? 0 );

			if ( ! empty( $line['excepted'] ) || $qty <= 0 ) {
				continue;
			}

			if ( ( $refunded[ (int) ( $line['item_id'] ?? 0 ) ] ?? 0 ) < $qty ) {
				return false;
			}

			++$checked;
		}

		return $checked > 0;
	}

	/**
	 * Human label of a state.
	 *
	 * @param string $state State constant.
	 * @return string
	 */
	public static function label( string $state ): string {
		$labels = [
			self::FULL    => __( 'Visszatérítve', 'elallas-for-woo' ),
			self::PARTIAL => __( 'Részben visszatérítve', 'elallas-for-woo' ),
			self::NONE    => __( 'Nincs visszatérítve', 'elallas-for-woo' ),
		];

		return $labels[ $state ] ?? $state;
	}

	/**
	 * Whether a refund in this state should close a case in this status.
	 *
	 * Only a fully refunded case whose withdrawal stands (confirmed, accepted
	 * or later, not yet closed) is closed; received, manual-review, rejected
	 * and cancelled cases are left for the merchant.
	 *
	 * @param string $status Case status.
	 * @param string $state  Refund state.
	 * @return bool
	 */
	public static function closes_case( string $status, string $state ): bool {
		return self::FULL === $state && self::is_closable_status( $status );
	}

	/**
	 * Whether a case in this status may be closed automatically on refund.
	 *
	 * @param string $status Case status.
	 * @return bool
	 */
	public static function is_closable_status( string $status ): bool {
		return CaseStatus::CLOSED !== $status && CaseStatus::allows_refund( $status );
	}
}
