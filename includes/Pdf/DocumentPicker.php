<?php
/**
 * Picks withdrawal statements from a case's document rows.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Pdf;

/**
 * Pure ordering of document rows: no database, no file system.
 */
final class DocumentPicker {

	/**
	 * Withdrawal-statement rows, newest first.
	 *
	 * Ordered by creation time, then by ID, so two documents generated in the
	 * same second still resolve to the later one.
	 *
	 * @param array<int, mixed> $docs Document rows (DocumentRepository::for_case()).
	 * @return array<int, object>
	 */
	public static function statements_newest_first( array $docs ): array {
		$statements = array_values(
			array_filter(
				$docs,
				static fn( $doc ): bool => is_object( $doc ) && DocumentService::DOC_TYPE === (string) ( $doc->document_type ?? '' )
			)
		);

		usort(
			$statements,
			static function ( object $a, object $b ): int {
				$by_date = strcmp( (string) ( $b->created_at ?? '' ), (string) ( $a->created_at ?? '' ) );

				return 0 !== $by_date ? $by_date : ( (int) ( $b->id ?? 0 ) <=> (int) ( $a->id ?? 0 ) );
			}
		);

		return $statements;
	}
}
