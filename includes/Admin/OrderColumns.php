<?php
/**
 * Order-based columns of the cases list table.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Admin;

use LightweightPlugins\Elallas\Models\WithdrawalCase;
use LightweightPlugins\Elallas\Woo\OrderAdapter;

/**
 * Renders the cells that read the case's WooCommerce order.
 *
 * Each order is loaded once per request, however many columns use it.
 */
final class OrderColumns {

	/**
	 * Loaded orders by ID (null = missing).
	 *
	 * @var array<int, \WC_Order|null>
	 */
	private static array $orders = [];

	/**
	 * Payment method title of the order.
	 *
	 * @param WithdrawalCase $case Case row.
	 * @return string
	 */
	public static function payment_method( WithdrawalCase $case ): string {
		$order = self::order( $case->order_id );
		$title = null !== $order ? trim( (string) $order->get_payment_method_title() ) : '';

		return '' !== $title ? esc_html( $title ) : '&mdash;';
	}

	/**
	 * The case's order, loaded once (HPOS-safe).
	 *
	 * @param int $order_id Order ID.
	 * @return \WC_Order|null
	 */
	private static function order( int $order_id ): ?\WC_Order {
		if ( $order_id <= 0 ) {
			return null;
		}

		if ( ! array_key_exists( $order_id, self::$orders ) ) {
			self::$orders[ $order_id ] = OrderAdapter::get_order( $order_id );
		}

		return self::$orders[ $order_id ];
	}
}
