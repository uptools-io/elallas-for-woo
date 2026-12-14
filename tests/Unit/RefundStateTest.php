<?php
/**
 * RefundState tests.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Tests\Unit;

use PHPUnit\Framework\TestCase;
use LightweightPlugins\Elallas\Domain\RefundState;
use LightweightPlugins\Elallas\Models\CaseStatus;

/**
 * @covers \LightweightPlugins\Elallas\Domain\RefundState
 */
final class RefundStateTest extends TestCase {

	private const CASE_ID = 7;

	/**
	 * Case line.
	 *
	 * @return array<string, mixed>
	 */
	private function line( int $item_id, int $qty, bool $excepted = false ): array {
		return [
			'item_id'       => $item_id,
			'qty_withdrawn' => $qty,
			'excepted'      => $excepted,
		];
	}

	/**
	 * Refund row.
	 *
	 * @param array<int, int> $items Order item ID => refunded qty.
	 * @return array<string, mixed>
	 */
	private function refund( array $items, int $case_id = 0 ): array {
		return [
			'case_id' => $case_id,
			'items'   => $items,
		];
	}

	public function test_no_refunds(): void {
		$state = RefundState::resolve( [ $this->line( 11, 1 ) ], [], self::CASE_ID, 100.0, 0.0 );

		$this->assertSame( RefundState::NONE, $state );
	}

	public function test_all_case_lines_refunded_through_the_case(): void {
		$state = RefundState::resolve(
			[ $this->line( 11, 2 ), $this->line( 12, 1 ) ],
			[ $this->refund( [ 11 => 2, 12 => 1 ], self::CASE_ID ) ],
			self::CASE_ID,
			300.0,
			150.0
		);

		$this->assertSame( RefundState::FULL, $state );
	}

	public function test_lines_refunded_in_woocommerce_without_case_tag_count(): void {
		$state = RefundState::resolve(
			[ $this->line( 11, 1 ) ],
			[ $this->refund( [ 11 => 1 ] ) ],
			self::CASE_ID,
			300.0,
			100.0
		);

		$this->assertSame( RefundState::FULL, $state );
	}

	public function test_quantities_add_up_over_several_refunds(): void {
		$state = RefundState::resolve(
			[ $this->line( 11, 3 ) ],
			[ $this->refund( [ 11 => 1 ], self::CASE_ID ), $this->refund( [ 11 => 2 ] ) ],
			self::CASE_ID,
			300.0,
			300.0 - 0.01
		);

		$this->assertSame( RefundState::FULL, $state );
	}

	public function test_some_lines_refunded_is_partial(): void {
		$state = RefundState::resolve(
			[ $this->line( 11, 2 ), $this->line( 12, 1 ) ],
			[ $this->refund( [ 11 => 2 ], self::CASE_ID ) ],
			self::CASE_ID,
			300.0,
			100.0
		);

		$this->assertSame( RefundState::PARTIAL, $state );
	}

	public function test_amount_only_refund_is_partial(): void {
		$state = RefundState::resolve( [ $this->line( 11, 1 ) ], [ $this->refund( [] ) ], self::CASE_ID, 300.0, 20.0 );

		$this->assertSame( RefundState::PARTIAL, $state );
	}

	public function test_refunds_of_another_case_do_not_count(): void {
		$state = RefundState::resolve(
			[ $this->line( 11, 1 ) ],
			[ $this->refund( [ 11 => 1 ], 99 ) ],
			self::CASE_ID,
			300.0,
			100.0
		);

		$this->assertSame( RefundState::NONE, $state );
	}

	public function test_fully_refunded_order_is_full_even_without_lines(): void {
		$state = RefundState::resolve( [ $this->line( 11, 1 ) ], [ $this->refund( [] ) ], self::CASE_ID, 300.0, 300.0 );

		$this->assertSame( RefundState::FULL, $state );
	}

	public function test_excepted_lines_are_not_required(): void {
		$state = RefundState::resolve(
			[ $this->line( 11, 1 ), $this->line( 12, 1, true ) ],
			[ $this->refund( [ 11 => 1 ], self::CASE_ID ) ],
			self::CASE_ID,
			300.0,
			100.0
		);

		$this->assertSame( RefundState::FULL, $state );
	}

	public function test_case_without_refundable_lines_follows_the_order(): void {
		$lines = [ $this->line( 12, 1, true ) ];

		$this->assertSame( RefundState::PARTIAL, RefundState::resolve( $lines, [ $this->refund( [] ) ], self::CASE_ID, 300.0, 50.0 ) );
		$this->assertSame( RefundState::NONE, RefundState::resolve( $lines, [], self::CASE_ID, 300.0, 0.0 ) );
	}

	public function test_free_order_without_refunds_is_none(): void {
		$this->assertSame( RefundState::NONE, RefundState::resolve( [], [], self::CASE_ID, 0.0, 0.0 ) );
	}

	public function test_labels(): void {
		$this->assertSame( 'Visszatérítve', RefundState::label( RefundState::FULL ) );
		$this->assertSame( 'Részben visszatérítve', RefundState::label( RefundState::PARTIAL ) );
		$this->assertSame( 'Nincs visszatérítve', RefundState::label( RefundState::NONE ) );
	}

	public function test_closes_only_a_fully_refunded_standing_case(): void {
		foreach ( [ CaseStatus::AUTO_CONFIRMED, CaseStatus::ACCEPTED, CaseStatus::AWAITING_RETURN, CaseStatus::GOODS_RECEIVED, CaseStatus::REFUND_PENDING ] as $status ) {
			$this->assertTrue( RefundState::closes_case( $status, RefundState::FULL ), $status );
			$this->assertFalse( RefundState::closes_case( $status, RefundState::PARTIAL ), $status );
			$this->assertFalse( RefundState::closes_case( $status, RefundState::NONE ), $status );
		}
	}

	public function test_never_closes_closed_rejected_cancelled_or_undecided_cases(): void {
		foreach ( [ CaseStatus::CLOSED, CaseStatus::REJECTED, CaseStatus::CANCELLED, CaseStatus::RECEIVED, CaseStatus::MANUAL_REVIEW ] as $status ) {
			$this->assertFalse( RefundState::closes_case( $status, RefundState::FULL ), $status );
		}
	}
}
