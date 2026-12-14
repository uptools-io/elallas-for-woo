<?php
/**
 * Token-gated PDF download handler.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Pdf;

/**
 * Streams generated documents over a direct, token-gated URL.
 *
 * Files live in a protected upload sub-directory (deny-all .htaccess), so the
 * only way to reach them is this handler. Access requires either a valid HMAC
 * token or the `manage_woocommerce` capability. Path traversal is blocked.
 */
final class DownloadHandler {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', [ $this, 'maybe_download' ] );
	}

	/**
	 * Detect a download request and stream the file, or 403.
	 *
	 * @return void
	 */
	public function maybe_download(): void {
		// This is a shareable GET download link authorized by a per-document
		// token (is_authorised() below), not by a nonce — a nonce would expire
		// and break saved/e-mailed links.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['elallas_doc'] ) ) {
			return;
		}

		$document_id = absint( wp_unslash( $_GET['elallas_doc'] ) );
		$token       = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! $this->is_authorised( $document_id, $token ) ) {
			$this->forbidden();
		}

		$path = DocumentService::get_file_path( $document_id );

		if ( '' === $path || ! DocumentFiles::is_within_docs_dir( $path ) ) {
			$this->forbidden();
		}

		FileStreamer::send( $path, 'application/pdf', basename( $path ) );
	}

	/**
	 * Whether the request may access the document.
	 *
	 * @param int    $document_id Document ID.
	 * @param string $token       Supplied token.
	 * @return bool
	 */
	private function is_authorised( int $document_id, string $token ): bool {
		if ( current_user_can( 'manage_woocommerce' ) ) {
			return true;
		}

		return $document_id > 0 && DocumentService::verify( $document_id, $token );
	}

	/**
	 * Emit a 403 and stop.
	 *
	 * @return void
	 */
	private function forbidden(): void {
		wp_die(
			esc_html__( 'A dokumentum nem érhető el.', 'elallas-for-woo' ),
			esc_html__( 'Hozzáférés megtagadva', 'elallas-for-woo' ),
			[ 'response' => 403 ]
		);
	}
}
