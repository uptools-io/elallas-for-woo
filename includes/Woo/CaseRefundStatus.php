<?php
/**
 * Refund state of a case from its live WooCommerce order.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Woo;

use LightweightPlugins\Elallas\Database\CaseItemRepository;
use LightweightPlugins\Elallas\Domain\RefundState;
use LightweightPlugins\Elallas\Models\WithdrawalCase;

/**
 * Feeds the case lines and the order's refunds to RefundState.
 */
final class CaseRefundStatus {

	/**
	 * Refund state of the case (RefundState::FULL / PARTIAL / NONE).
	 *
	 * @param WithdrawalCase $case  Case.
	 * @param \WC_Order      $order The case's order.
	 * @return string
	 */
	public static function for_case( WithdrawalCase $case, \WC_Order $order ): string {
		$lines = [];

		foreach ( CaseItemRepository::for_case( $case->id ) as $case_item ) {
			$lines[] = [
				'item_id'       => $case_item->order_item_id,
				'qty_withdrawn' => $case_item->qty_withdrawn,
				'excepted'      => $case_item->is_excepted(),
			];
		}

		return RefundState::resolve( $lines, self::refunds( $order ), $case->id, (float) $order->get_total(), (float) $order->get_total_refunded() );
	}

	/**
	 * The order's refunds as case tag + refunded quantity per order item.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int, array<string, mixed>>
	 */
	private static function refunds( \WC_Order $order ): array {
		$rows = [];

		foreach ( $order->get_refunds() as $refund ) {
			$items = [];

			foreach ( $refund->get_items() as $refund_item ) {
				$id = (int) $refund_item->get_meta( '_refunded_item_id', true );

				if ( $id > 0 ) {
					$items[ $id ] = ( $items[ $id ] ?? 0 ) + abs( (int) $refund_item->get_quantity() );
				}
			}

			$rows[] = [
				'case_id' => (int) $refund->get_meta( RefundLines::CASE_META, true ),
				'items'   => $items,
			];
		}

		return $rows;
	}
}
