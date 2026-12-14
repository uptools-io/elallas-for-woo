<?php
/**
 * Locates the stored withdrawal-statement files of a case.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Pdf;

use LightweightPlugins\Elallas\Database\DocumentRepository;

/**
 * Resolves documents to files inside the protected docs directory.
 *
 * Shared by the token-gated download, the bulk download and the admin
 * notification attachment, so every file leaving the server passes the same
 * path-traversal check.
 */
final class DocumentFiles {

	/**
	 * Whether a resolved path sits inside the protected docs directory.
	 *
	 * @param string $path Absolute file path.
	 * @return bool
	 */
	public static function is_within_docs_dir( string $path ): bool {
		$upload = wp_upload_dir();
		$real   = realpath( $path );
		$root   = realpath( trailingslashit( $upload['basedir'] ) . DocumentService::DIR );

		if ( false === $real || false === $root ) {
			return false;
		}

		return 0 === strpos( $real, trailingslashit( $root ) );
	}

	/**
	 * Absolute path of the case's newest withdrawal statement that still exists.
	 *
	 * Never generates a document.
	 *
	 * @param int $case_id Case ID.
	 * @return string Absolute path, or '' when the case has no usable document.
	 */
	public static function latest_statement_path( int $case_id ): string {
		foreach ( DocumentPicker::statements_newest_first( DocumentRepository::for_case( $case_id ) ) as $doc ) {
			$path = DocumentService::get_file_path( (int) ( $doc->id ?? 0 ) );

			if ( '' !== $path && self::is_within_docs_dir( $path ) ) {
				return $path;
			}
		}

		return '';
	}

	/**
	 * The newest statement of the case, generated once if the case has none yet.
	 *
	 * Normally the customer confirmation has already generated it; this covers
	 * the case where that e-mail is switched off or failed.
	 *
	 * @param int $case_id Case ID.
	 * @return string Absolute path, or '' when no document could be produced.
	 */
	public static function ensure_statement_path( int $case_id ): string {
		$path = self::latest_statement_path( $case_id );

		if ( '' !== $path ) {
			return $path;
		}

		$document_id = DocumentService::generate( $case_id );
		$path        = $document_id > 0 ? DocumentService::get_file_path( $document_id ) : '';

		return ( '' !== $path && self::is_within_docs_dir( $path ) ) ? $path : '';
	}
}
