<?php
/**
 * Options management class.
 *
 * @package LightweightPlugins\Elallas
 */

declare(strict_types=1);

namespace LightweightPlugins\Elallas;

use LightweightPlugins\Elallas\Data\DefaultTexts;

/**
 * Handles plugin options and post/order meta.
 */
final class Options {

	/**
	 * Option name in database.
	 */
	public const OPTION_NAME = 'lw_elallas_options';

	/**
	 * Meta key prefix.
	 */
	public const META_PREFIX = '_lw_elallas_';

	/**
	 * Cached options.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $options = null;

	/**
	 * Get default options.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		// Note: user-facing string defaults are intentionally raw (no __()) so
		// this can run before init/textdomain load (Options::get() is called
		// from module constructors on plugins_loaded). These values are the
		// Hungarian source strings; translation happens at output time through
		// the multilingual string mechanism (see Integrations\Multilingual).
		return [
			// General.
			'enabled'                    => true,
			'withdrawal_page_id'         => 0,
			'button_label'               => 'Elállás a szerződéstől',
			'confirm_label'              => 'Elállás megerősítése',
			'display_account'            => true,
			'display_order_details'      => true,
			'display_order_email'        => true,

			// Deadline.
			'deadline_days'              => 14,
			'deadline_start'             => 'order_completed', // order_created|order_completed|delivery|manual.
			'expired_handling'           => 'allow_with_warning', // allow_with_warning|block|require_approval.

			// Order statuses eligible for withdrawal.
			'eligible_statuses'          => [ 'processing', 'completed' ],
			'use_wc_statuses'            => false,

			// Cases.
			'auto_close_on_refund'       => false, // Close a fully refunded case automatically.

			// Privacy.
			'store_ip'                   => 'hash', // full|hash|off.
			'store_user_agent'           => 'hash', // full|hash|off.
			'encrypt_email'              => true,
			'retention_days'             => 0, // 0 = keep forever.

			// Documents.
			'pdf_enabled'                => true,

			// Emails.
			'email_customer_enabled'     => true,
			'email_admin_enabled'        => true,
			'email_status_enabled'       => true,
			'email_admin_recipient'      => '',
			'email_admin_attach_pdf'     => false, // Attach the case's statement PDF to the admin notification.
			'email_from_name'            => '',
			'email_from_address'         => '',
			'email_customer_extra'       => '',

			// Legal texts.
			'legal_declaration'          => DefaultTexts::declaration(),
			'legal_confirmation'         => DefaultTexts::confirmation(),

			// Compliance – harmonised legal-guarantee notice (raw strings, no __()).
			'notice_enabled'             => true,
			'notice_label'               => DefaultTexts::notice_label(),
			'notice_display_product'     => true,
			'notice_display_header'      => false,
			'notice_display_footer'      => false,
			'notice_display_checkout'    => true, // Classic + block checkout + order-pay + order view.
			'notice_display_email'       => true,
			'notice_email_mode'          => 'image', // image|attachment|both (attachment/both: P1).
			'notice_page_id'             => 0,

			// Compliance – GARAN durability label.
			'garan_enabled'              => true,
			'garan_product_mode'         => 'nested', // nested|full|description|gallery (description: P1, gallery: later).
			'garan_display_archive'      => false, // P1.
			'garan_display_cart'         => true, // Classic cart, before the express-pay and checkout buttons.
			'garan_display_email'        => true,
			// No garan_display_checkout: the GARAN before the order button is mandatory (filter: elallas_garan_checkout_visible).

			// Compliance – common.
			'compliance_hide_b2b'        => false,
			'compliance_exclude_virtual' => true,
			'compliance_reviewed'        => false, // Set to true by the tab's hidden input on save.
			'product_info_enabled'       => true, // Reserved for a later version.

			// Diagnostics.
			'logging_enabled'            => false,

			// Uninstall.
			'uninstall_remove_data'      => false,
		];
	}

	/**
	 * Get all options merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		if ( null === self::$options ) {
			$saved         = get_option( self::OPTION_NAME, [] );
			self::$options = wp_parse_args( is_array( $saved ) ? $saved : [], self::get_defaults() );
		}

		return self::$options;
	}

	/**
	 * Get a single option.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get( string $key, mixed $default = null ): mixed {
		$options = self::get_all();

		if ( array_key_exists( $key, $options ) ) {
			return $options[ $key ];
		}

		return $default ?? ( self::get_defaults()[ $key ] ?? null );
	}

	/**
	 * Set a single option.
	 *
	 * @param string $key   Option key.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	public static function set( string $key, mixed $value ): bool {
		$options         = self::get_all();
		$options[ $key ] = $value;

		return self::save( $options );
	}

	/**
	 * Save all options.
	 *
	 * @param array<string, mixed> $options Options.
	 * @return bool
	 */
	public static function save( array $options ): bool {
		self::$options = $options;
		return update_option( self::OPTION_NAME, $options );
	}

	/**
	 * Get order meta value (without prefix).
	 *
	 * @param int    $order_id Order ID.
	 * @param string $key      Meta key without prefix.
	 * @param mixed  $default  Default value.
	 * @return mixed
	 */
	public static function get_order_meta( int $order_id, string $key, mixed $default = '' ): mixed {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

		if ( ! $order ) {
			return $default;
		}

		$value = $order->get_meta( self::META_PREFIX . $key );

		return '' !== $value ? $value : $default;
	}

	/**
	 * Normalise a raw address list into a validated, comma-separated string.
	 *
	 * Accepts comma, semicolon and/or whitespace separators, drops anything
	 * that is not a valid e-mail, and removes case-insensitive duplicates —
	 * so every configured admin recipient is notified, not only the first.
	 *
	 * @param string $raw Raw list as entered by the merchant.
	 * @return string Comma-separated list of valid, unique addresses (may be empty).
	 */
	public static function sanitize_email_list( string $raw ): string {
		$parts = preg_split( '/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );

		if ( ! is_array( $parts ) ) {
			return '';
		}

		$valid = array();

		foreach ( $parts as $part ) {
			$email = sanitize_email( $part );
			$key   = strtolower( $email );

			if ( '' !== $email && is_email( $email ) && ! isset( $valid[ $key ] ) ) {
				$valid[ $key ] = $email;
			}
		}

		return implode( ', ', $valid );
	}

	/**
	 * Clear options cache.
	 *
	 * @return void
	 */
	public static function clear_cache(): void {
		self::$options = null;
	}
}
