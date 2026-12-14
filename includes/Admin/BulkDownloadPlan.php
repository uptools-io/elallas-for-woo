<?php
/**
 * Decides what the bulk statement download sends.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Admin;

/**
 * Pure decision: nothing, a single PDF or a ZIP, plus the skipped cases.
 */
final class BulkDownloadPlan {

	public const NONE = 'none';
	public const PDF  = 'pdf';
	public const ZIP  = 'zip';

	/**
	 * Build the plan.
	 *
	 * One selected case with a document downloads as the PDF itself; anything
	 * else with at least one document is a ZIP. Cases without a document are
	 * skipped and reported.
	 *
	 * @param array<int|string, string> $paths Case number => newest statement path ('' = none).
	 * @return array{mode: string, files: array<int|string, string>, skipped: array<int, string>}
	 */
	public static function build( array $paths ): array {
		$files   = [];
		$skipped = [];

		foreach ( $paths as $case_number => $path ) {
			if ( '' === $path ) {
				$skipped[] = (string) $case_number;
			} else {
				$files[ $case_number ] = $path;
			}
		}

		if ( [] === $files ) {
			$mode = self::NONE;
		} elseif ( 1 === count( $paths ) ) {
			$mode = self::PDF;
		} else {
			$mode = self::ZIP;
		}

		return [
			'mode'    => $mode,
			'files'   => $files,
			'skipped' => $skipped,
		];
	}
}
