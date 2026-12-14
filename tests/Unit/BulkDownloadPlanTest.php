<?php
/**
 * BulkDownloadPlan tests.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Tests\Unit;

use PHPUnit\Framework\TestCase;
use LightweightPlugins\Elallas\Admin\BulkDownloadPlan;

/**
 * @covers \LightweightPlugins\Elallas\Admin\BulkDownloadPlan
 */
final class BulkDownloadPlanTest extends TestCase {

	public function test_nothing_selected(): void {
		$plan = BulkDownloadPlan::build( [] );

		$this->assertSame( BulkDownloadPlan::NONE, $plan['mode'] );
		$this->assertSame( [], $plan['files'] );
		$this->assertSame( [], $plan['skipped'] );
	}

	public function test_single_case_with_document_is_a_pdf(): void {
		$plan = BulkDownloadPlan::build( [ 'EL-1' => '/docs/a.pdf' ] );

		$this->assertSame( BulkDownloadPlan::PDF, $plan['mode'] );
		$this->assertSame( [ 'EL-1' => '/docs/a.pdf' ], $plan['files'] );
	}

	public function test_single_case_without_document(): void {
		$plan = BulkDownloadPlan::build( [ 'EL-1' => '' ] );

		$this->assertSame( BulkDownloadPlan::NONE, $plan['mode'] );
		$this->assertSame( [ 'EL-1' ], $plan['skipped'] );
	}

	public function test_several_cases_are_a_zip(): void {
		$plan = BulkDownloadPlan::build(
			[
				'EL-1' => '/docs/a.pdf',
				'EL-2' => '/docs/b.pdf',
			]
		);

		$this->assertSame( BulkDownloadPlan::ZIP, $plan['mode'] );
		$this->assertCount( 2, $plan['files'] );
		$this->assertSame( [], $plan['skipped'] );
	}

	public function test_cases_without_document_are_skipped_and_reported(): void {
		$plan = BulkDownloadPlan::build(
			[
				'EL-1' => '/docs/a.pdf',
				'EL-2' => '',
				'EL-3' => '',
			]
		);

		$this->assertSame( BulkDownloadPlan::ZIP, $plan['mode'] );
		$this->assertSame( [ 'EL-1' => '/docs/a.pdf' ], $plan['files'] );
		$this->assertSame( [ 'EL-2', 'EL-3' ], $plan['skipped'] );
	}

	public function test_no_documents_at_all(): void {
		$plan = BulkDownloadPlan::build(
			[
				'EL-1' => '',
				'EL-2' => '',
			]
		);

		$this->assertSame( BulkDownloadPlan::NONE, $plan['mode'] );
		$this->assertSame( [ 'EL-1', 'EL-2' ], $plan['skipped'] );
	}

	public function test_numeric_case_numbers_stay_strings(): void {
		$plan = BulkDownloadPlan::build( [ '1001' => '' ] );

		$this->assertSame( [ '1001' ], $plan['skipped'] );
	}
}
