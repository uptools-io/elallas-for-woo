# Changelog

## [1.3.0] - 2026-12-14

### Added
- Bulk action "Download statements (PDF / ZIP)" in the cases list: one selected case downloads as its PDF, several as a ZIP of each case's newest statement. Cases without a statement are listed in a text file inside the ZIP; with no statement at all, or when the server lacks the PHP ZipArchive extension, the list shows an error notice.
- "Payment method" column in the cases list (the order's payment method).
- "Refund" column in the cases list: Refunded, Partially refunded or Not refunded, judged on the case's own items. A case counts as refunded when every withdrawn (non-excepted) item is refunded in full quantity or the whole order is refunded; refunds made in WooCommerce or by the payment provider count, refunds recorded for another case of the same order do not.
- Optional setting on the E-mails tab: attach the withdrawal statement PDF to the admin notification (off by default, needs PDF generation on). It attaches the statement already generated for the case and generates one only if the case has none yet.
- Optional setting on the General tab: close the case automatically on refund (off by default). When a refund made in WooCommerce, by the payment provider (e.g. a card refund) or from the case page leaves the case fully refunded, a confirmed or accepted, still open case is closed and the close is logged as a system event.
- English, Czech, Romanian and Slovak translations for the new strings.

## [1.2.1] - 2026-10-24

### Fixed
- Stricter validation when confirming a withdrawal case.
- Stricter e-mail validation when identifying an order.

### Changed
- More consistent attempt limits across the withdrawal form.
- The bundled PDF library (Dompdf) is updated to 3.1.6, which includes its latest security fixes.

## [1.2.0] - 2026-09-30

### Added
- "Record refund in WooCommerce" on the case page: per-line refund quantity and restock choice, shipping and fee amounts (prefilled on full withdrawal, 0 on partial), live gross total and an optional "close the case". It records a WooCommerce refund (no payment gateway call), restocks only the chosen lines, logs a case event, and never refunds the same line twice for a case. A fully refunded order becomes "Refunded".
- English, Czech, Romanian and Slovak translations for the new strings.

### Fixed
- The optional custom order statuses "Withdrawal requested" and "Withdrawal approved" did not fit the 20-character status column: with legacy order storage the status change was silently not saved, under HPOS the order ended up in an unregistered, truncated status. New slugs `wc-withdrawal-new` and `wc-withdrawal-accept`; a database upgrade repairs orders left in the truncated status.
- A closed case no longer moves a fully refunded order from "Refunded" to "Withdrawal closed".

### Changed
- The settings, readme and docs no longer promise the block, widget and product-info features for 1.1.1; they arrive in a later version.

## [1.1.0] - 2026-09-25

### Added
- Harmonised EU legal-guarantee notice (Implementing Regulation (EU) 2025/1960, mandatory from 27 September 2026): the official Commission notice in 24 languages with its Your Europe link, on the product page, header, footer, before the order button (classic checkout, block checkout, "Pay for order" page), in the order view and in customer order e-mails (image, colour PNG attachment or both), plus a one-click standalone notice page.
- GARAN durability label: product and variation fields (period, manufacturer, model identifier) with fit checks and an editor preview, the filled official label on the product page (nested, full, or under the description), in the cart, on product lists and in order e-mails (PNG image with GD FreeType, otherwise text), and always before the order / pay button while the module is on. The label data is stored on the order line at checkout.
- `[elallas_guarantee_notice]` and `[elallas_garan_label]` shortcodes.
- "Szavatosság és GARAN" settings tab with goods-only scope, virtual-product exclusion and B2B hiding.
- Compliance admin notice for the 27 September 2026 deadline (notice off or not placed, checkout placement off, GARAN label off, GARAN hidden by a filter, settings not reviewed), with a 30-day dismiss; errors for tampered official GARAN files and a misplaced block-checkout slot.
- Block theme support for the product-page output after the `woocommerce/add-to-cart-form` and `woocommerce/add-to-cart-with-options` blocks and inside the classic product template block; several products on one page each get their own output.
- Official European Commission notice and GARAN files and the Inter 3.19 font (SIL OFL 1.1), verified by SHA-256 checksums.
- English, Czech, Romanian and Slovak translations for the new strings.

### Changed
- Declared WooCommerce cart and checkout blocks compatibility; WC tested up to 11.1.

## [1.0.14] - 2026-09-06

### Fixed
- The release package and the Composer/Packagist dist no longer ship tests, docs or development configuration (`.gitattributes` export-ignore plus unified release excludes). A hosting malware scanner had flagged a unit-test fixture on a customer site

## [1.0.13] - 2026-07-18

### Added
- English (`en_US`), Romanian (`ro_RO`), Czech (`cs_CZ`) and Slovak (`sk_SK`) translations (~342 strings each, PHP + block-editor JS), plus a regenerated `.pot`.

### Fixed
- **Admin notification e-mail now reaches every recipient, not just the first** (issue #25). The admin-recipient option was handed to WooCommerce verbatim; `WC_Email` only splits on commas and drops anything that fails `is_email()`, so a list separated by semicolons/spaces — or one containing a malformed entry — silently collapsed to the first (or no) address. A new `Options::sanitize_email_list()` normalises comma/semicolon/space separated input into a validated, de-duplicated, comma-separated list, applied both when the admin recipient is saved and when the notification is sent.

### Changed
- **Quality gates now actually run.** `includes/functions.php` (loaded via Composer's `files` autoload) carried an `if ( ! defined( ABSPATH ) ) exit;` guard that silently terminated phpcs/phpunit/phpstan at their bootstrap — so CI's "green" checks executed nothing. The guard is removed (the file only declares functions), PHPStan is wired into CI with WooCommerce/WP-CLI stubs and a `composer analyse` script, and the codebase was brought to a clean PHPCS + PHPStan level 5 pass. No runtime behaviour change beyond the fix above.

## [1.0.12] - 2026-07-07

### Fixed
- **WPML/Polylang: dynamic strings are now translated on every output path.** The admin-entered strings (`button_label`, `confirm_label`, `legal_declaration`, `legal_confirmation`, `email_customer_extra`) were registered for translation but printed raw from the database, so the `[elallas_button]` label, the confirmation button, the withdrawal declaration, and the extra e-mail text always appeared in the source language. A single `Integrations\Multilingual::translate_option_string()` helper (WPML `wpml_translate_single_string` / Polylang `pll__`, graceful passthrough when neither is active) is now used by the shortcode, the WooCommerce order/e-mail button, the confirm step, the customer e-mail (HTML + plain) and the PDF.
- **WPML: the stored `withdrawal_page_id` is resolved to the translated page.** The `[elallas_button]`/order button link and the front-end asset loading (`is_page()`) now run the page ID through `wpml_object_id`, so on a translated page the button points to the right language's withdrawal page and the CSS/JS still loads.
- **WPML: e-mails and the PDF now render in the case's language.** The submission language is stored as the WPML/Polylang language code (was `determine_locale()`), and the customer confirmation + status-update e-mails and the withdrawal-statement PDF switch to that language while rendering (the admin notification renders in the shop's default language). The PDF `<html lang>` is no longer hard-coded to `hu`.
- **`confirm_label` option is now actually used** — the confirmation step button rendered a hard-coded gettext string and ignored the configured (and translatable) label.
- **Early-translation notice fixed.** `Options::get_defaults()` (read from module constructors on `plugins_loaded`) no longer calls `__()`, which triggered WordPress 6.7's "translation loading was triggered too early" notice for the `elallas-for-woo` text domain.
- **WooCommerce Sequential Order Numbers (Pro) compatibility** (issue #19). The customer sees and types the plugin's sequential order number (e.g. `1436`), which is *not* the WooCommerce order ID — so identifying the order by the typed value always failed. `OrderAdapter::get_order_by_number()` now resolves the entered number via `wc_seq_order_number_pro()->find_order_by_order_number()` (also handles the free plugin and a new `elallas_resolve_order_number` filter for other numbering plugins), and only falls back to the native order ID when no numbering plugin is active. The value is no longer digit-stripped, so prefixes/suffixes in the order number are preserved.
- **The withdrawal button now carries the display order number** (issue #19 follow-up). `Woo\Hooks::order_details_button()` linked to `?order=<native WC id>` and `WithdrawalForm::identify_prefill()` cast it with `absint()`, so on a Sequential Order Numbers (Pro) store the identify step was pre-filled with the internal ID and could not be resolved. The button now passes `$order->get_order_number()` (matching the logged-in order picker), and the prefill is read with `sanitize_text_field()` so a non-numeric display number is preserved.

- **Admin case detail now surfaces the full context** (issue #22). The eligibility flag is shown translated ("Kizárt – ellenőrizendő" / "Jogosult") instead of the raw `excepted`/`eligible`, together with the exclusion reason; the customer note is shown under a clear heading; and each product name links to the product editor.
- **The plugin action link label** is now Hungarian ("Beállítások" instead of "Settings").

### Added
- `wpml-config.xml` declaring the product/category/tag withdrawal-exception meta as `copy` and the `[elallas_button]` `label` attribute as translatable.
- JavaScript translation support for the block editor script (`editor.asset.php` dependency manifest + `wp_set_script_translations()`).
- **Admin notification e-mail warning** (issue #22): a prominent banner and per-item flag when the case contains products excluded from withdrawal, with the reason for each.
- **Sender e-mail settings** (issue #22): "Feladó neve" / "Feladó e-mail címe" (`email_from_name`, `email_from_address`) so the plugin's e-mails can be sent from — and replied to at — a monitored mailbox.
- **Status-change note to the customer** (issue #22): an optional message field on the admin decision form that is logged and included in the status-update e-mail (e.g. the reason for a rejection).
- **Order-screen withdrawal panel** (issue #22): a prominent panel on the WooCommerce order edit screen (legacy + HPOS) listing the order's withdrawal case(s), status, date, a link to the case, and an excluded-item flag.
- **Excluded-items listing** on the Exceptions settings tab (issue #21): the products, categories and tags currently excluded from withdrawal, each with its reason and an edit link.
- **WooCommerce-native logging** (issue #20): a new `Support\Logger` writes to WooCommerce → Status → Logs under the `elallas-for-woo` source. Warnings/errors (failed case insert, failed/exception PDF render, unavailable Dompdf) are always recorded; verbose info/debug (case created/confirmed, status changed, e-mails triggered, rejected identification) are gated behind a new "Debug naplózás" option (default off). Context is scrubbed of PII. `PdfRenderer` now also catches Dompdf exceptions so a PDF failure can no longer break case creation or e-mail sending.
- Regenerated `languages/elallas-for-woo.pot` with all new strings.

## [1.0.11] - 2026-06-26

### Fixed
- PDF generation fatally errored with `Class "FontLib\TrueType\File" not found` as soon as dompdf had to parse a font file (issue #16) — a regression from the 1.0.10 Dompdf scoping. Strauss prefixes namespaces but not the namespaces embedded in dompdf/php-font-lib's *interpolated* class-name strings (`"FontLib\\$class"`) or its index-based type lookup (`getFontType()` returning `$class_parts[1]`). A new post-Strauss build step (`bin/strauss-fixups.php`, run in `release.yml`) rewrites those so the scoped FontLib classes resolve; it self-verifies and fails the build if any unprefixed reference remains. (Simple PDFs using cached core-font metrics were unaffected, which is why earlier tests passed.)
- The admin notification email (`elallas_admin_notification`) was never sent (issues #17, #18). `AdminNotification::trigger()` set `$this->recipient = $this->get_recipient()`, which returns the already-set (empty) recipient — the constructor never sets one and `WC_Email` has no automatic `get_default_recipient()` call. With an empty recipient the send condition was false, so `send()` never ran (no attempt even reached the mail log) and the WooCommerce Emails screen showed an empty recipient. It now uses `get_default_recipient()` (the configured "Admin recipient", falling back to `admin_email`). The customer confirmation and status-update emails were unaffected (they set the recipient from the order).

## [1.0.10] - 2026-06-22

### Fixed
- The bundled Dompdf is now **namespace-scoped** with [Strauss](https://github.com/BrianHenryIE/strauss) under `LightweightPlugins\Elallas\Vendor\`, so it can no longer collide with a Dompdf bundled by another active plugin (issue #15). Before, two plugins shipping Dompdf in the global `\Dompdf\` namespace could mix classes across versions and fatal with e.g. `Call to undefined method Dompdf\LineBox::reset_float_reflow_limit()`. `PdfRenderer` now uses the scoped class and falls back to the global `\Dompdf\Dompdf` when the plugin is installed as a Composer dependency (unscoped). Scoping runs in the release build (`release.yml`); the original global packages are removed from `vendor/`.

## [1.0.9] - 2026-06-22

### Added
- Withdrawal exceptions by **product category** and **product tag**, in addition to the existing per-product exclusion (issue #14). The exclusion is set directly on the category/tag edit screen (a new `Admin\TermFields` adds an "Elállásból kizárt" checkbox + reason, stored as term meta). A new `Domain\ProductExclusion` resolver combines per-product meta with the product's term meta, and `OrderSnapshotBuilder` flags matching items as `excepted` (per-product settings take precedence). The Exceptions settings tab now just explains where to set both. Consistent with product-level exceptions, this flags for review and never auto-blocks.

## [1.0.8] - 2026-06-22

### Fixed
- Logged-in customers could not identify an order that is not linked to their account — e.g. a guest order placed with a different email — because the identify step rendered the order-number field as a dropdown of only their own orders, with no free-text fallback. The order number is now always a free-text input; for logged-in users their own eligible orders are offered as an optional JS quick-pick that fills the field. The ownership binding in `EligibilityChecker` still blocks orders that belong to a *different* registered account.
- The confirm-step double-submit guard in `frontend.js` no longer depends on a select-step element being present (it never ran on the confirm step before).

## [1.0.7] - 2026-06-22

### Fixed
- The WooCommerce email preview (WooCommerce → Settings → Emails) no longer shows a rendering error for the three withdrawal emails. WooCommerce renders the preview without calling `trigger()`, so `$this->object` was not a `WithdrawalCase` (it is a dummy `WC_Order`), and the case-specific templates threw. The emails are now preview-aware: a shared `PreviewableEmailTrait` substitutes a sample `WithdrawalCase` + `CaseItem` when no real case is set. Actual email delivery was never affected.

## [1.0.6] - 2026-06-19

### Changed
- Plugin display name is now "Elállás for WooCommerce" (with the Hungarian accent). The slug (`elallas-for-woo`), text domain, namespace and Composer package name are unchanged.

## [1.0.5] - 2026-06-19

### Added
- Optional bank account / IBAN field on the withdrawal form for the refund destination — encrypted at rest (AES-256-GCM), shown to admins and on the PDF, and cleared by the retention anonymization
- My Account: customers can download their own withdrawal-statement PDF (token-gated)
- Logged-in customers can select from their eligible orders (with the email pre-filled); opening the form from an order (`?order=ID`) pre-selects it. A logged-in owner is verified by ownership, so the email match is not required for them
- Editable extra text appended to the customer confirmation email (Emails settings tab)

### Changed
- Generated document filename is Hungarian (`elallasi-nyilatkozat-…`); the admin and My Account labels show "Elállási nyilatkozat"

## [1.0.4] - 2026-06-19

### Fixed
- Admin case-detail document download link pointed at an unhandled `download_doc` parameter (dead since the initial build). It now uses the token-gated `DownloadHandler` (`?elallas_doc=ID`), with admins authorised via the `manage_woocommerce` capability.

## [1.0.3] - 2026-06-19

### Removed
- The automatic header/footer link (`DisplayLinks`, `display_header`/`display_footer` options). It injected a stray, unstyled link above the theme header. Use the `[elallas_form]`/`[elallas_button]` shortcode, the Gutenberg block, the Elementor widget, a menu item, or the My Account / order-details / order-email surfaces instead.

## [1.0.2] - 2026-06-19

### Changed
- Minimum PHP lowered to 8.0; dependencies pinned to 8.0-compatible versions (`composer config platform.php = 8.0.30`, dompdf with `thecodingmachine/safe` v2, PHPUnit 9.6)

### Build
- The Release workflow now runs a PHP 8.0 validation job (PHPCompatibility ruleset + PHPUnit) first and only publishes the build if it passes
- CI test matrix expanded to PHP 8.0–8.4

## [1.0.1] - 2026-06-18

### Security
- PDF statements use an unguessable filename so they cannot be enumerated on servers that ignore `.htaccess` (Nginx/LiteSpeed)
- Document download tokens are now random, per-document and revocable (no longer derived only from the document ID)
- Authenticated encryption (AES-256-GCM) for PII at rest, with `wp_salt`-derived, purpose-separated keys
- The `confirm` REST endpoint is now rate-limited; added a cross-IP per-order throttle across the public flow
- Honeypot uses a rotating field name plus a signed minimum form-fill-time check
- Logged-in users may only act on their own orders

### Fixed
- The withdrawal-statement PDF is now correctly attached to the customer confirmation email

### Removed
- Unused `immutable_audit` option (the audit log is already append-only)

## [1.0.0] - 2026-06-18

### Added
- Online withdrawal page and button ("Elállás a szerződéstől") with the `[elallas_form]` shortcode
- Two-step flow with the "Elállás megerősítése" confirmation step and explicit consent checkboxes
- Durable-medium customer acknowledgement email with optional PDF attachment
- Reachable-in-two-clicks surfaces: My Account endpoint, order-details button, header/footer link
- Full, partial, per-line and per-quantity withdrawal
- Eligibility checking with deadline flagging (within / expired / unknown), never auto-blocking
- Order snapshot so cases stay reconstructable after product or price changes
- Append-only audit log
- Case management admin: filterable cases list and detailed case view (summary, declaration, order snapshot, audit log, admin decision, documents)
- CSV export of the cases matching the current filters
- PDF withdrawal statement (dompdf) with SHA-256 file hash and token-gated, protected download
- Neutral identification error to prevent order-number brute forcing
- Privacy controls: IP/UA stored full/hash/off, email hashing and optional encryption, configurable retention with scheduled anonymization (daily cron + `wp elallas cleanup`)
- B2B detection and product-level withdrawal exceptions
- Master enable switch, configurable eligible order statuses, and optional custom `wc-withdrawal-*` order statuses
- Onboarding wizard (shop data, page creation, display, deadline, test)
- Gutenberg "Elállási űrlap" block and Elementor widget
- Multilingual integration (WPML / Polylang / TranslatePress)
- Invoicing detection (Számlázz.hu / Billingo / NAV VAT) and carrier delivery-date integration (GLS, Packeta/Foxpost, MPL, DPD, Shipment Tracking)
- REST API under `elallas-for-woo/v1`
- LW Site Manager Abilities API integration
- WP-CLI commands: `wp elallas list / get / status / stats / pdf / cleanup`
- HPOS (custom order tables) compatibility
- Developer hooks: actions `elallas_case_created`, `elallas_case_confirmed`, `elallas_case_status_changed`, `elallas_invoicing_case_created`; filters `elallas_is_order_eligible`, `elallas_deadline_days`, `elallas_is_order_b2b`, `elallas_delivery_date`, `elallas_pdf_html`
