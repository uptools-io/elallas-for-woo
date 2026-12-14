<?php
/**
 * Streams a file to the browser as a download.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Pdf;

/**
 * Sends download headers and the file body, then ends the request.
 */
final class FileStreamer {

	/**
	 * Stream the file as an attachment and exit.
	 *
	 * @param string $path          Absolute file path.
	 * @param string $mime          Content type.
	 * @param string $filename      Download file name.
	 * @param bool   $delete_after  Delete the file once sent (temporary files).
	 * @return void
	 */
	public static function send( string $path, string $mime, string $filename, bool $delete_after = false ): void {
		if ( $delete_after ) {
			// Finish (and clean up) even if the browser aborts the download.
			ignore_user_abort( true );
		}

		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $path ) );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		readfile( $path );

		if ( $delete_after ) {
			wp_delete_file( $path );
		}

		exit;
	}
}
