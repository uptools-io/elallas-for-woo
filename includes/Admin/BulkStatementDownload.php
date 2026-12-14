<?php
/**
 * Bulk action: download the selected cases' withdrawal statements.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas\Admin;

use LightweightPlugins\Elallas\Database\CaseRepository;
use LightweightPlugins\Elallas\Pdf\DocumentFiles;
use LightweightPlugins\Elallas\Pdf\FileStreamer;
use LightweightPlugins\Elallas\Support\Logger;

/**
 * Streams one PDF or a ZIP of the newest statements before the page renders.
 *
 * Runs on the cases page's load-{hook}, before any output, because the list
 * table processes its other bulk actions while rendering (headers sent).
 */
final class BulkStatementDownload {

	public const ACTION = 'download_statements';

	private const NOTICE_ARG = 'elallas_bulk_download';

	/**
	 * Hook the handler to the cases page load.
	 *
	 * @param string $page_hook Hook suffix returned by add_submenu_page().
	 * @return void
	 */
	public static function register( string $page_hook ): void {
		if ( '' !== $page_hook ) {
			add_action( 'load-' . $page_hook, [ self::class, 'maybe_handle' ] );
		}
	}

	/**
	 * Handle the bulk download request, if this is one.
	 *
	 * @return void
	 */
	public static function maybe_handle(): void {
		if ( self::ACTION !== self::requested_action() ) {
			return;
		}

		check_admin_referer( 'bulk-cases' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Nincs jogosultságod.', 'elallas-for-woo' ), '', [ 'response' => 403 ] );
		}

		$ids  = isset( $_REQUEST['case'] ) ? array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_REQUEST['case'] ) ) ) ) : [];
		$plan = BulkDownloadPlan::build( self::paths( $ids ) );

		if ( BulkDownloadPlan::PDF === $plan['mode'] ) {
			$case_number = (string) array_key_first( $plan['files'] );
			FileStreamer::send( (string) reset( $plan['files'] ), 'application/pdf', self::pdf_name( $case_number ) );
		}

		if ( BulkDownloadPlan::ZIP === $plan['mode'] ) {
			self::send_zip( $plan['files'], $plan['skipped'] );
		}

		self::redirect( 'none' );
	}

	/**
	 * Admin notice after a download that could not be served.
	 *
	 * @return void
	 */
	public static function render_notice(): void {
		$code = isset( $_GET[ self::NOTICE_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::NOTICE_ARG ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag.

		$messages = [
			'none'  => __( 'A kijelölt ügyekhez nincs letölthető elállási nyilatkozat, ezért nem készült letöltés.', 'elallas-for-woo' ),
			'nozip' => __( 'Több nyilatkozat letöltéséhez ZIP-tömörítés kell, de a szerveren nem érhető el a PHP ZipArchive bővítmény. Jelölj ki egyszerre egy ügyet, vagy kérd a tárhelyszolgáltatótól a zip bővítményt.', 'elallas-for-woo' ),
			'error' => __( 'A ZIP-fájl elkészítése nem sikerült. Próbáld újra, vagy töltsd le a nyilatkozatokat ügyenként.', 'elallas-for-woo' ),
		];

		if ( isset( $messages[ $code ] ) ) {
			printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $messages[ $code ] ) );
		}
	}

	/**
	 * Bulk action from the top or bottom selector, like WP_List_Table::current_action().
	 *
	 * @return string
	 */
	private static function requested_action(): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The nonce is verified in maybe_handle() once the action matches.
		if ( ! empty( $_REQUEST['filter_action'] ) ) {
			return '';
		}

		foreach ( [ 'action', 'action2' ] as $key ) {
			$value = isset( $_REQUEST[ $key ] ) ? sanitize_key( wp_unslash( $_REQUEST[ $key ] ) ) : '';

			if ( '' !== $value && '-1' !== $value ) {
				return $value;
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return '';
	}

	/**
	 * Newest statement path per selected case, keyed by case number.
	 *
	 * @param array<int, int> $ids Case IDs.
	 * @return array<int|string, string>
	 */
	private static function paths( array $ids ): array {
		$paths = [];

		foreach ( $ids as $id ) {
			$case = CaseRepository::find( $id );

			if ( null !== $case ) {
				$paths[ $case->case_number ] = DocumentFiles::latest_statement_path( $case->id );
			}
		}

		return $paths;
	}

	/**
	 * Build the ZIP in a temp file, stream it and delete it.
	 *
	 * @param array<int|string, string> $files   Case number => statement path.
	 * @param array<int, string>        $skipped Case numbers without a document.
	 * @return void
	 */
	private static function send_zip( array $files, array $skipped ): void {
		if ( ! class_exists( '\ZipArchive' ) ) {
			self::redirect( 'nozip' );
		}

		$tmp = trailingslashit( get_temp_dir() ) . 'elallas-' . wp_generate_password( 16, false ) . '.zip';
		$zip = new \ZipArchive();

		if ( true !== $zip->open( $tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
			Logger::error( 'A tömeges letöltés ZIP-fájlja nem hozható létre.' );
			self::redirect( 'error' );
		}

		foreach ( $files as $case_number => $path ) {
			$zip->addFile( $path, self::pdf_name( (string) $case_number ) );
		}

		if ( [] !== $skipped ) {
			$zip->addFromString( 'kihagyott-ugyek.txt', self::skipped_note( $skipped ) );
		}

		if ( ! $zip->close() || ! file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
			Logger::error( 'A tömeges letöltés ZIP-fájlja nem hozható létre.' );
			self::redirect( 'error' );
		}

		FileStreamer::send( $tmp, 'application/zip', 'elallasi-nyilatkozatok-' . current_time( 'Y-m-d' ) . '.zip', true );
	}

	/**
	 * Text file listing the cases that had no statement.
	 *
	 * @param array<int, string> $skipped Case numbers.
	 * @return string
	 */
	private static function skipped_note( array $skipped ): string {
		return __( 'Ezekhez az ügyekhez nincs elkészült elállási nyilatkozat, ezért kimaradtak:', 'elallas-for-woo' ) . "\n\n" . implode( "\n", $skipped ) . "\n";
	}

	/**
	 * Download name of one statement.
	 *
	 * @param string $case_number Case number.
	 * @return string
	 */
	private static function pdf_name( string $case_number ): string {
		return sanitize_file_name( 'elallasi-nyilatkozat-' . $case_number . '.pdf' );
	}

	/**
	 * Back to the cases list with an error notice.
	 *
	 * @param string $code Notice code.
	 * @return void
	 */
	private static function redirect( string $code ): void {
		wp_safe_redirect(
			add_query_arg(
				[
					'page'           => AdminMenu::SLUG,
					self::NOTICE_ARG => $code,
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
