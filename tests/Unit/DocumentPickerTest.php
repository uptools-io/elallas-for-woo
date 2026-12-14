<?php
/**
 * DocumentPicker tests.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Tests\Unit;

use PHPUnit\Framework\TestCase;
use LightweightPlugins\Elallas\Pdf\DocumentPicker;

/**
 * @covers \LightweightPlugins\Elallas\Pdf\DocumentPicker
 */
final class DocumentPickerTest extends TestCase {

	private function doc( int $id, string $created, string $type = 'withdrawal_statement' ): object {
		return (object) [
			'id'            => $id,
			'document_type' => $type,
			'created_at'    => $created,
		];
	}

	public function test_no_documents(): void {
		$this->assertSame( [], DocumentPicker::statements_newest_first( [] ) );
	}

	public function test_newest_first_by_creation_time(): void {
		$docs = [
			$this->doc( 1, '2026-12-01 10:00:00' ),
			$this->doc( 3, '2026-12-03 10:00:00' ),
			$this->doc( 2, '2026-12-02 10:00:00' ),
		];

		$ids = array_map( static fn( object $d ): int => (int) $d->id, DocumentPicker::statements_newest_first( $docs ) );

		$this->assertSame( [ 3, 2, 1 ], $ids );
	}

	public function test_same_second_falls_back_to_higher_id(): void {
		$docs = [
			$this->doc( 4, '2026-12-01 10:00:00' ),
			$this->doc( 9, '2026-12-01 10:00:00' ),
		];

		$this->assertSame( 9, (int) DocumentPicker::statements_newest_first( $docs )[0]->id );
	}

	public function test_other_document_types_are_ignored(): void {
		$docs = [
			$this->doc( 5, '2026-12-05 10:00:00', 'something_else' ),
			$this->doc( 2, '2026-12-01 10:00:00' ),
		];

		$result = DocumentPicker::statements_newest_first( $docs );

		$this->assertCount( 1, $result );
		$this->assertSame( 2, (int) $result[0]->id );
	}

	public function test_non_objects_are_ignored(): void {
		$this->assertSame( [], DocumentPicker::statements_newest_first( [ 'x', null, 3 ] ) );
	}
}
