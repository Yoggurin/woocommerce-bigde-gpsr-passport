<?php
/**
 * Plugin Name:       GPSR Product Safety & Digital Product Passport for WooCommerce – BIGDE
 * Plugin URI:        https://bigde.live/studio
 * Description:       Display EU GPSR (2023/988) Article 19 manufacturer, EU Responsible Person, safety warnings, Store-Wide Defaults, Variable Product & GTIN/GS1 Digital Link support, CSV Import/Export, and optional BIGDE.LIVE 24-language Digital Product Passports.
 * Version:           1.1.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * WC requires at least: 8.0
 * WC tested up to:   11.4
 * Author:            BIGDE
 * Author URI:        https://bigde.live
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bigde-gpsr-passport-for-woocommerce
 * Requires Plugins:  woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BIGDE_GPSR_VERSION', '1.1.2' );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Normalize an 8, 12, 13, or 14 digit EAN/UPC/GTIN barcode into a 14-digit GS1 GTIN-14 string.
 *
 * @param string $raw Raw barcode or batch string.
 * @return string Empty string if not a valid pure GTIN barcode.
 */
function bigde_gpsr_normalize_gtin14( $raw ) {
	$clean = preg_replace( '/[\s\-]+/', '', trim( (string) $raw ) );
	if ( '' === $clean || ! preg_match( '/^[0-9]{8,14}$/', $clean ) ) {
		return '';
	}
	$len = strlen( $clean );
	if ( ! in_array( $len, array( 8, 12, 13, 14 ), true ) ) {
		return '';
	}
	$gtin14 = str_pad( $clean, 14, '0', STR_PAD_LEFT );
	return bigde_gpsr_is_valid_gtin_check_digit( $gtin14 ) ? $gtin14 : '';
}

/**
 * Validate the GS1 Mod-10 check digit of a 14-digit GTIN.
 *
 * @param string $gtin14 14-digit GTIN.
 * @return bool
 */
function bigde_gpsr_is_valid_gtin_check_digit( $gtin14 ) {
	$gtin14 = (string) $gtin14;
	if ( ! preg_match( '/^[0-9]{14}$/', $gtin14 ) || preg_match( '/^0+$/', $gtin14 ) ) {
		return false;
	}
	$sum = 0;
	for ( $i = 0; $i < 13; $i++ ) {
		$sum += (int) $gtin14[ $i ] * ( 0 === $i % 2 ? 3 : 1 );
	}
	return ( ( 10 - ( $sum % 10 ) ) % 10 ) === (int) $gtin14[13];
}

/**
 * Build a masked, display-safe hint for a stored API key (never re-render the secret itself).
 *
 * @param string $key Stored API key.
 * @return string Masked hint such as "bgd_live_ab12…wxyz", or empty string.
 */
function bigde_gpsr_mask_api_key( $key ) {
	$key = (string) $key;
	if ( strlen( $key ) < 17 ) {
		return '' === $key ? '' : 'bgd_live_…';
	}
	return substr( $key, 0, 13 ) . '…' . substr( $key, -4 );
}

/**
 * Whether a raw string has the BIGDE API key format (bgd_live_ + alphanumerics).
 *
 * @param string $key Raw key.
 * @return bool
 */
function bigde_gpsr_is_valid_api_key_format( $key ) {
	return (bool) preg_match( '/^bgd_live_[A-Za-z0-9]{16,128}$/', (string) $key );
}

/**
 * Clean a BIGDE Passport ID or full URL into a safe slug.
 *
 * @param string $raw Raw passport ID or URL.
 * @return string Sanitized slug.
 */
function bigde_gpsr_clean_passport_id( $raw ) {
	$stripped = preg_replace( '#^https?://(?:www\.)?bigde\.live/p/#i', '', trim( (string) $raw ) );
	$stripped = preg_replace( '/\?.*$/', '', (string) $stripped );
	return sanitize_title( trim( (string) $stripped, '/' ) );
}

/**
 * Register product meta keys in WordPress & WooCommerce REST API (`show_in_rest => true`).
 */
function bigde_gpsr_register_rest_meta() {
	$meta_keys = array(
		'_bigde_gpsr_manufacturer',
		'_bigde_gpsr_eu_rp',
		'_bigde_gpsr_batch_id',
		'_bigde_gpsr_warnings',
		'_bigde_gpsr_passport_id',
		'_bigde_gpsr_exempt',
	);
	foreach ( $meta_keys as $key ) {
		register_post_meta(
			'product',
			$key,
			array(
				'show_in_rest'      => true,
				'single'            => true,
				'type'              => 'string',
				'sanitize_callback' => ( '_bigde_gpsr_warnings' === $key ) ? 'sanitize_textarea_field' : 'sanitize_text_field',
				'auth_callback'     => function () {
					return current_user_can( 'edit_products' );
				},
			)
		);
	}
}
add_action( 'init', 'bigde_gpsr_register_rest_meta' );

/**
 * Resolve effective EU GPSR compliance data for a product (and optional variation), applying Store-Wide Defaults & native WooCommerce GTIN fallback.
 *
 * @param int $product_id   Parent product ID.
 * @param int $variation_id Optional variation ID.
 * @return array<string, mixed>
 */
function bigde_gpsr_resolve_product_data( $product_id, $variation_id = 0 ) {
	$product_id   = (int) $product_id;
	$variation_id = (int) $variation_id;

	$exempt = ( 'yes' === get_post_meta( $product_id, '_bigde_gpsr_exempt', true ) );
	if ( $exempt ) {
		return array(
			'exempt'       => true,
			'manufacturer' => '',
			'eu_rp'        => '',
			'batch_id'     => '',
			'gtin14'       => '',
			'warnings'     => '',
			'passport_id'  => '',
		);
	}

	$manufacturer = trim( (string) get_post_meta( $product_id, '_bigde_gpsr_manufacturer', true ) );
	if ( '' === $manufacturer ) {
		$manufacturer = trim( (string) get_option( 'bigde_gpsr_default_manufacturer', '' ) );
	}

	$eu_rp = trim( (string) get_post_meta( $product_id, '_bigde_gpsr_eu_rp', true ) );
	if ( '' === $eu_rp ) {
		$eu_rp = trim( (string) get_option( 'bigde_gpsr_default_eu_rp', '' ) );
	}

	$warnings = trim( (string) get_post_meta( $product_id, '_bigde_gpsr_warnings', true ) );
	if ( '' === $warnings ) {
		$warnings = trim( (string) get_option( 'bigde_gpsr_default_warnings', '' ) );
	}

	$batch_id = '';
	if ( $variation_id > 0 ) {
		$batch_id = trim( (string) get_post_meta( $variation_id, '_bigde_gpsr_batch_id', true ) );
	}
	if ( '' === $batch_id ) {
		$batch_id = trim( (string) get_post_meta( $product_id, '_bigde_gpsr_batch_id', true ) );
	}

	$var_native_gtin    = ( $variation_id > 0 ) ? trim( (string) get_post_meta( $variation_id, '_global_unique_id', true ) ) : '';
	$parent_native_gtin = trim( (string) get_post_meta( $product_id, '_global_unique_id', true ) );
	$native_gtin        = ( '' !== $var_native_gtin ) ? $var_native_gtin : $parent_native_gtin;

	$use_gtin_fallback = ( 'no' !== get_option( 'bigde_gpsr_auto_gtin_fallback', 'yes' ) );
	if ( '' === $batch_id && $use_gtin_fallback ) {
		if ( '' !== $native_gtin ) {
			$batch_id = $native_gtin;
		} else {
			$sku_fallback = ( $variation_id > 0 )
				? trim( (string) get_post_meta( $variation_id, '_sku', true ) )
				: '';
			if ( '' === $sku_fallback ) {
				$sku_fallback = trim( (string) get_post_meta( $product_id, '_sku', true ) );
			}
			if ( '' !== $sku_fallback && ( '' !== $manufacturer || '' !== $eu_rp || '' !== $warnings ) ) {
				$batch_id = $sku_fallback;
			}
		}
	}

	$gtin14 = '';
	if ( $variation_id > 0 ) {
		$gtin14 = bigde_gpsr_normalize_gtin14( $var_native_gtin );
		if ( '' === $gtin14 ) {
			$gtin14 = bigde_gpsr_normalize_gtin14( trim( (string) get_post_meta( $variation_id, '_bigde_gpsr_batch_id', true ) ) );
		}
	}
	if ( '' === $gtin14 ) {
		$gtin14 = bigde_gpsr_normalize_gtin14( $batch_id );
	}
	if ( '' === $gtin14 ) {
		$gtin14 = bigde_gpsr_normalize_gtin14( $parent_native_gtin );
	}

	$passport_id = '';
	if ( $variation_id > 0 ) {
		$passport_id = trim( (string) get_post_meta( $variation_id, '_bigde_gpsr_passport_id', true ) );
	}
	if ( '' === $passport_id ) {
		$passport_id = trim( (string) get_post_meta( $product_id, '_bigde_gpsr_passport_id', true ) );
	}
	if ( '' === $passport_id ) {
		$passport_id = trim( (string) get_post_meta( $product_id, '_bigde_passport_id', true ) );
	}

	return array(
		'exempt'       => false,
		'manufacturer' => $manufacturer,
		'eu_rp'        => $eu_rp,
		'batch_id'     => $batch_id,
		'gtin14'       => $gtin14,
		'warnings'     => $warnings,
		'passport_id'  => $passport_id,
	);
}

/**
 * Add Settings link & helpful documentation links on the Plugins list row.
 *
 * @param array<int, string> $links Existing plugin action links.
 * @return array<int, string>
 */
function bigde_gpsr_plugin_action_links( $links ) {
	$settings_url = admin_url( 'admin.php?page=bigde-eu-gpsr-settings' );
	array_unshift(
		$links,
		'<a href="' . esc_url( $settings_url ) . '" style="font-weight:600;color:#003399;">' . esc_html__( 'Store Defaults & Bulk Sync', 'bigde-gpsr-passport-for-woocommerce' ) . '</a>'
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'bigde_gpsr_plugin_action_links' );

/**
 * Add helpful documentation, free checker, and rating links on the Plugins list row meta.
 *
 * @param array<int, string> $links Existing plugin row meta links.
 * @param string             $file  Plugin basename.
 * @return array<int, string>
 */
function bigde_gpsr_plugin_row_meta( $links, $file ) {
	if ( plugin_basename( __FILE__ ) !== $file ) {
		return $links;
	}
	$links[] = '<a href="' . esc_url( 'https://bigde.live/studio?platform=woocommerce&from=woo-row-meta' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( '24-Lang QR & Amazon PDF Studio', 'bigde-gpsr-passport-for-woocommerce' ) . '</a>';
	$links[] = '<a href="' . esc_url( 'https://bigde.live/checker' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Free GPSR URL Checker', 'bigde-gpsr-passport-for-woocommerce' ) . '</a>';
	$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/bigde-gpsr-passport-for-woocommerce/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Rate ★★★★★', 'bigde-gpsr-passport-for-woocommerce' ) . '</a>';
	return $links;
}
add_filter( 'plugin_row_meta', 'bigde_gpsr_plugin_row_meta', 10, 2 );

/**
 * Enqueue lightweight inline styles for the EU GPSR compliance box on product pages.
 */
function bigde_gpsr_enqueue_styles() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	wp_register_style( 'bigde-gpsr-passport-for-woocommerce', false, array(), BIGDE_GPSR_VERSION );
	wp_enqueue_style( 'bigde-gpsr-passport-for-woocommerce' );
	$css = '.bigde-gpsr-box{margin:16px 0;padding:14px 16px;border:2px solid #141413;border-radius:12px;background:#F5F2EB;color:#141413;font-size:13px;line-height:1.5}'
		. '.bigde-gpsr-title{font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;color:#003399;margin-bottom:8px}'
		. '.bigde-gpsr-list{margin:0 0 10px;padding:0;list-style:none}'
		. '.bigde-gpsr-list li{margin:0 0 4px}'
		. '.bigde-gpsr-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}'
		. '.bigde-gpsr-btn-primary{display:inline-block;background:#003399;color:#ffffff;padding:8px 14px;border-radius:8px;font-weight:700;text-decoration:none;font-size:12px}'
		. '.bigde-gpsr-btn-secondary{display:inline-block;background:#ffffff;color:#141413;border:1.5px solid #141413;padding:8px 14px;border-radius:8px;font-weight:700;text-decoration:none;font-size:12px}';
	wp_add_inline_style( 'bigde-gpsr-passport-for-woocommerce', $css );
}
add_action( 'wp_enqueue_scripts', 'bigde_gpsr_enqueue_styles' );

/**
 * Permanently dismiss the in-panel review prompt for the current user via AJAX.
 */
function bigde_gpsr_ajax_dismiss_review() {
	check_ajax_referer( 'bigde_gpsr_dismiss_review', 'nonce' );
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
	}
	update_user_meta( get_current_user_id(), '_bigde_gpsr_review_dismissed', '1' );
	wp_send_json_success( array( 'dismissed' => true ) );
}
add_action( 'wp_ajax_bigde_gpsr_dismiss_review', 'bigde_gpsr_ajax_dismiss_review' );

/**
 * Register Store-Wide EU GPSR Defaults & Optional Bulk Sync submenu under WooCommerce.
 */
function bigde_gpsr_register_admin_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'EU GPSR & Digital Product Passport Defaults', 'bigde-gpsr-passport-for-woocommerce' ),
		__( 'EU GPSR & DPP', 'bigde-gpsr-passport-for-woocommerce' ),
		'manage_woocommerce',
		'bigde-eu-gpsr-settings',
		'bigde_gpsr_render_settings_page'
	);
}
add_action( 'admin_menu', 'bigde_gpsr_register_admin_menu', 60 );

/**
 * Render the Store-Wide EU GPSR Defaults & Optional 1-Click BIGDE.LIVE Bulk Sync admin page.
 */
function bigde_gpsr_render_settings_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	$saved_notice = false;
	if ( isset( $_POST['bigde_gpsr_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bigde_gpsr_settings_nonce'] ) ), 'bigde_gpsr_save_settings' ) ) {
		$def_mfg  = isset( $_POST['bigde_gpsr_default_manufacturer'] ) ? sanitize_text_field( wp_unslash( $_POST['bigde_gpsr_default_manufacturer'] ) ) : '';
		$def_rp   = isset( $_POST['bigde_gpsr_default_eu_rp'] ) ? sanitize_text_field( wp_unslash( $_POST['bigde_gpsr_default_eu_rp'] ) ) : '';
		$def_warn = isset( $_POST['bigde_gpsr_default_warnings'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bigde_gpsr_default_warnings'] ) ) : '';
		$auto_gtin = isset( $_POST['bigde_gpsr_auto_gtin_fallback'] ) ? 'yes' : 'no';

		update_option( 'bigde_gpsr_default_manufacturer', $def_mfg );
		update_option( 'bigde_gpsr_default_eu_rp', $def_rp );
		update_option( 'bigde_gpsr_default_warnings', $def_warn );
		update_option( 'bigde_gpsr_auto_gtin_fallback', $auto_gtin );

		if ( ! empty( $_POST['bigde_gpsr_api_key_remove'] ) ) {
			update_option( 'bigde_gpsr_api_key', '', false );
		} elseif ( isset( $_POST['bigde_gpsr_api_key'] ) ) {
			$raw_key = trim( sanitize_text_field( wp_unslash( $_POST['bigde_gpsr_api_key'] ) ) );
			// Blank field = keep the stored key (the secret is never echoed back into the form).
			if ( '' !== $raw_key ) {
				if ( bigde_gpsr_is_valid_api_key_format( $raw_key ) ) {
					update_option( 'bigde_gpsr_api_key', $raw_key, false );
				} else {
					add_settings_error(
						'bigde_gpsr_api_key',
						'bigde_gpsr_api_key_invalid',
						__( 'The BIGDE API Key was not saved: it must start with bgd_live_ followed by letters and digits. Your previously saved key (if any) was kept.', 'bigde-gpsr-passport-for-woocommerce' ),
						'error'
					);
				}
			}
		}

		if ( '' !== $def_mfg || '' !== $def_rp || '' !== $def_warn ) {
			$prev = (int) get_option( 'bigde_gpsr_saved_count', 0 );
			update_option( 'bigde_gpsr_saved_count', min( 9999, $prev + 1 ), false );
		}
		$saved_notice = true;
	}

	$def_mfg   = (string) get_option( 'bigde_gpsr_default_manufacturer', '' );
	$def_rp    = (string) get_option( 'bigde_gpsr_default_eu_rp', '' );
	$def_warn  = (string) get_option( 'bigde_gpsr_default_warnings', '' );
	$auto_gtin = ( 'no' !== get_option( 'bigde_gpsr_auto_gtin_fallback', 'yes' ) );
	$api_key   = (string) get_option( 'bigde_gpsr_api_key', '' );
	$api_key_hint = bigde_gpsr_mask_api_key( $api_key );
	$sync_nonce = wp_create_nonce( 'bigde_gpsr_bulk_sync' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'EU GPSR (2023/988) & Digital Product Passport — Store Defaults & Bulk Sync', 'bigde-gpsr-passport-for-woocommerce' ); ?></h1>
		<?php settings_errors( 'bigde_gpsr_api_key' ); ?>
		<?php if ( $saved_notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Store-wide EU GPSR defaults saved. All non-virtual products without custom overrides now inherit these disclosures automatically.', 'bigde-gpsr-passport-for-woocommerce' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="">
			<?php wp_nonce_field( 'bigde_gpsr_save_settings', 'bigde_gpsr_settings_nonce' ); ?>
			<div style="max-width:860px;background:#fff;border:1px solid #c3c4c7;border-radius:8px;padding:20px 24px;margin-top:16px;">
				<h2 style="margin-top:0;"><?php esc_html_e( '1. Free Store-Wide EU GPSR Art. 19 Defaults (100% Local & Standalone)', 'bigde-gpsr-passport-for-woocommerce' ); ?></h2>
				<p style="color:#50575e;">
					<?php esc_html_e( 'Set your default Manufacturer, EU/NI Responsible Person, and Safety Warnings once. Every physical WooCommerce product will inherit these values automatically unless you override them or mark a product exempt in its EU GPSR tab.', 'bigde-gpsr-passport-for-woocommerce' ); ?>
				</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="bigde_gpsr_default_manufacturer"><?php esc_html_e( 'Default Manufacturer & Address', 'bigde-gpsr-passport-for-woocommerce' ); ?></label></th>
						<td>
							<input name="bigde_gpsr_default_manufacturer" id="bigde_gpsr_default_manufacturer" type="text" class="large-text" value="<?php echo esc_attr( $def_mfg ); ?>" placeholder="Your Brand Ltd, Street 1, 10115 Berlin, compliance@yourbrand.eu" />
							<p class="description"><?php esc_html_e( 'EU GPSR Art. 19(a): Name, registered trade name, postal address, and electronic contact.', 'bigde-gpsr-passport-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="bigde_gpsr_default_eu_rp"><?php esc_html_e( 'Default EU / NI Responsible Person', 'bigde-gpsr-passport-for-woocommerce' ); ?></label></th>
						<td>
							<input name="bigde_gpsr_default_eu_rp" id="bigde_gpsr_default_eu_rp" type="text" class="large-text" value="<?php echo esc_attr( $def_rp ); ?>" placeholder="EU Compliance Partner GmbH, Berlin, rp@eu-rep.eu" />
							<p class="description"><?php esc_html_e( 'EU GPSR Art. 16 & 19(b): Mandatory if the manufacturer is established outside the EU / Northern Ireland.', 'bigde-gpsr-passport-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="bigde_gpsr_default_warnings"><?php esc_html_e( 'Default Safety Warnings', 'bigde-gpsr-passport-for-woocommerce' ); ?></label></th>
						<td>
							<textarea name="bigde_gpsr_default_warnings" id="bigde_gpsr_default_warnings" rows="3" class="large-text" placeholder="Use in accordance with product label instructions. Keep packaging away from infants."><?php echo esc_textarea( $def_warn ); ?></textarea>
							<p class="description"><?php esc_html_e( 'EU GPSR Art. 19(d): General safety information inherited when a product has no specific warning.', 'bigde-gpsr-passport-for-woocommerce' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Auto-Detect Native GTIN / SKU', 'bigde-gpsr-passport-for-woocommerce' ); ?></th>
						<td>
							<label>
								<input name="bigde_gpsr_auto_gtin_fallback" type="checkbox" value="yes" <?php checked( $auto_gtin ); ?> />
								<?php esc_html_e( 'Automatically use WooCommerce native GTIN/EAN/UPC (_global_unique_id) or SKU for Art. 19(c) identification & GS1 Digital Links when Batch/Model is blank.', 'bigde-gpsr-passport-for-woocommerce' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<hr style="margin:24px 0;" />

				<h2><?php esc_html_e( '2. Optional 1-Click Cloud Bulk Sync with BIGDE.LIVE (24 EU Languages + GS1 QR)', 'bigde-gpsr-passport-for-woocommerce' ); ?></h2>
				<p style="color:#50575e;">
					<?php esc_html_e( 'This plugin makes zero background API calls. Only if you optionally paste a BIGDE API Key (from bigde.live/dashboard -> Account) and click "Sync Published Catalog Now" below will WordPress send your public product compliance metadata to BIGDE.LIVE to generate 24-EU-language .LIVE QR Passports, GS1 Digital Links (/01/{GTIN}), and Amazon Safety PDFs.', 'bigde-gpsr-passport-for-woocommerce' ); ?>
				</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="bigde_gpsr_api_key"><?php esc_html_e( 'BIGDE.LIVE API Key (Optional)', 'bigde-gpsr-passport-for-woocommerce' ); ?></label></th>
						<td>
							<input name="bigde_gpsr_api_key" id="bigde_gpsr_api_key" type="password" class="regular-text" value="" placeholder="<?php echo esc_attr( '' !== $api_key_hint ? $api_key_hint : 'bgd_live_...' ); ?>" autocomplete="new-password" />
							&nbsp;
							<a href="<?php echo esc_url( 'https://bigde.live/dashboard' ); ?>" target="_blank" rel="noopener noreferrer" class="button"><?php esc_html_e( 'Get API Key in BIGDE Dashboard ↗', 'bigde-gpsr-passport-for-woocommerce' ); ?></a>
							<?php if ( '' !== $api_key_hint ) : ?>
								<p class="description">
									<?php
									/* translators: %s: masked API key prefix such as bgd_live_ab12…wxyz */
									echo esc_html( sprintf( __( 'A key is saved (%s). Leave the field blank to keep it, or paste a new key to replace it.', 'bigde-gpsr-passport-for-woocommerce' ), $api_key_hint ) );
									?>
								</p>
								<label><input type="checkbox" name="bigde_gpsr_api_key_remove" value="1" /> <?php esc_html_e( 'Remove the saved API key', 'bigde-gpsr-passport-for-woocommerce' ); ?></label>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<p class="submit" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Store Defaults', 'bigde-gpsr-passport-for-woocommerce' ); ?></button>
					<button type="button" id="bigde-gpsr-sync-btn" class="button button-secondary" <?php disabled( '' === $api_key ); ?>>
						<?php esc_html_e( '⚡ Sync Published Catalog with BIGDE.LIVE Now', 'bigde-gpsr-passport-for-woocommerce' ); ?>
					</button>
					<span id="bigde-gpsr-sync-status" style="font-weight:600;color:#003399;"></span>
				</p>
			</div>
		</form>
	</div>
	<script>
	(function(){
		var btn = document.getElementById('bigde-gpsr-sync-btn');
		var st = document.getElementById('bigde-gpsr-sync-status');
		if (!btn || !window.ajaxurl) return;
		btn.addEventListener('click', function(){
			btn.disabled = true;
			var totalSynced = 0;
			var totalSkippedQuota = 0;
			var totalGtinConflicts = 0;
			var totalLocked = 0;
			function runPage(page) {
				st.textContent = 'Syncing batch ' + page + '...';
				var fd = new FormData();
				fd.append('action', 'bigde_gpsr_bulk_sync');
				fd.append('nonce', <?php echo wp_json_encode( $sync_nonce ); ?>);
				fd.append('page', String(page));
				fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd })
					.then(function(r){ return r.json(); })
					.then(function(j){
						if (!j || !j.success) {
							st.style.color = '#b91c1c';
							st.textContent = (j && j.data && j.data.message) ? j.data.message : 'Sync failed.';
							btn.disabled = false;
							return;
						}
						totalSynced += (j.data.synced || 0);
						totalSkippedQuota += (j.data.skipped_quota || 0);
						totalGtinConflicts += (j.data.gtin_conflicts || 0);
						totalLocked += (j.data.skipped_locked || 0);
						if (j.data.has_more && page < 50) {
							runPage(page + 1);
						} else {
							var msg = '✓ Synced ' + totalSynced + ' product(s) with 24-language .LIVE QR Passports.';
							var warn = false;
							if (totalSkippedQuota > 0) { msg += ' ' + totalSkippedQuota + ' skipped: plan SKU limit reached (upgrade at bigde.live/pricing).'; warn = true; }
							if (totalGtinConflicts > 0) { msg += ' ' + totalGtinConflicts + ' GTIN(s) already registered by another BIGDE account were not linked (passport created without GS1 Digital Link).'; warn = true; }
							if (totalLocked > 0) { msg += ' ' + totalLocked + ' locked passport(s) skipped.'; warn = true; }
							st.style.color = warn ? '#b45309' : '#008751';
							st.textContent = msg;
							btn.disabled = false;
						}
					})
					.catch(function(e){
						st.style.color = '#b91c1c';
						st.textContent = 'Network error: ' + e.message;
						btn.disabled = false;
					});
			}
			runPage(1);
		});
	})();
	</script>
	<?php
}

/**
 * Opt-in manual AJAX handler to bulk-sync published physical WooCommerce products with BIGDE.LIVE REST API v1.
 */
function bigde_gpsr_ajax_bulk_sync() {
	check_ajax_referer( 'bigde_gpsr_bulk_sync', 'nonce' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
	}

	$api_key = trim( (string) get_option( 'bigde_gpsr_api_key', '' ) );
	if ( '' === $api_key || 0 !== strpos( $api_key, 'bgd_live_' ) ) {
		wp_send_json_error( array( 'message' => 'Save a valid bgd_live_... API Key first.' ), 400 );
	}

	$page     = isset( $_POST['page'] ) ? max( 1, absint( wp_unslash( $_POST['page'] ) ) ) : 1;
	$per_page = 40;

	$query_ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	if ( empty( $query_ids ) ) {
		wp_send_json_success(
			array(
				'synced'   => 0,
				'has_more' => false,
			)
		);
	}

	$items       = array();
	$sku_to_post = array();
	$shop_brand  = (string) get_bloginfo( 'name' );

	foreach ( $query_ids as $pid ) {
		$pid = (int) $pid;
		if ( function_exists( 'wc_get_product' ) ) {
			$wc_prod = wc_get_product( $pid );
			if ( $wc_prod && $wc_prod->is_virtual() ) {
				continue;
			}
		}
		$resolved = bigde_gpsr_resolve_product_data( $pid );
		if ( ! empty( $resolved['exempt'] ) ) {
			continue;
		}
		$sku = trim( (string) get_post_meta( $pid, '_sku', true ) );
		if ( '' === $sku ) {
			$sku = 'WC-' . $pid;
		}
		$sku_to_post[ strtolower( $sku ) ] = $pid;

		$img_url  = '';
		$thumb_id = (int) get_post_thumbnail_id( $pid );
		if ( $thumb_id > 0 ) {
			$src = wp_get_attachment_url( $thumb_id );
			if ( is_string( $src ) ) {
				$img_url = $src;
			}
		}

		$items[] = array(
			'productName'         => get_the_title( $pid ),
			'brandName'           => $shop_brand,
			'sku'                 => $sku,
			'gtin'                => $resolved['gtin14'],
			'batchNumber'         => ( '' !== $resolved['batch_id'] ) ? $resolved['batch_id'] : $sku,
			'warnings'            => $resolved['warnings'],
			'manufacturer'        => $resolved['manufacturer'],
			'euResponsiblePerson' => $resolved['eu_rp'],
			'imageUrl'            => $img_url,
		);
	}

	if ( empty( $items ) ) {
		wp_send_json_success(
			array(
				'synced'   => 0,
				'has_more' => count( $query_ids ) >= $per_page,
			)
		);
	}

	$response = wp_remote_post(
		'https://bigde.live/api/v1/passports/bulk-upsert',
		array(
			'timeout' => 25,
			'headers' => array(
				'Content-Type'    => 'application/json',
				'X-Bigde-Api-Key' => $api_key,
			),
			'body'    => wp_json_encode( array( 'items' => $items ) ),
		)
	);

	if ( is_wp_error( $response ) ) {
		wp_send_json_error( array( 'message' => $response->get_error_message() ), 502 );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( $code < 200 || $code >= 300 || ! is_array( $body ) || empty( $body['ok'] ) ) {
		$err_msg = ( is_array( $body ) && ! empty( $body['error'] ) ) ? (string) $body['error'] : 'BIGDE API returned HTTP ' . $code;
		wp_send_json_error( array( 'message' => $err_msg ), 400 );
	}

	$synced_count = 0;
	$gtin_conflicts = isset( $body['gtinConflicts'] ) ? absint( $body['gtinConflicts'] ) : 0;
	if ( ! empty( $body['results'] ) && is_array( $body['results'] ) ) {
		foreach ( $body['results'] as $row ) {
			if ( ! is_array( $row ) || empty( $row['sku'] ) || empty( $row['passportId'] ) || ! empty( $row['skipped'] ) ) {
				continue;
			}
			$key = strtolower( trim( (string) $row['sku'] ) );
			if ( isset( $sku_to_post[ $key ] ) ) {
				update_post_meta( $sku_to_post[ $key ], '_bigde_gpsr_passport_id', bigde_gpsr_clean_passport_id( (string) $row['passportId'] ) );
				++$synced_count;
			}
		}
	}

	wp_send_json_success(
		array(
			'synced'         => $synced_count,
			'skipped_quota'  => isset( $body['skippedQuota'] ) ? absint( $body['skippedQuota'] ) : 0,
			'skipped_locked' => isset( $body['skippedLocked'] ) ? absint( $body['skippedLocked'] ) : 0,
			'gtin_conflicts' => $gtin_conflicts,
			'has_more'       => count( $query_ids ) >= $per_page,
		)
	);
}
add_action( 'wp_ajax_bigde_gpsr_bulk_sync', 'bigde_gpsr_ajax_bulk_sync' );

/**
 * Add dedicated "EU GPSR & DPP" tab in Product Data so Variable, Simple, Grouped, and External products all display GPSR controls.
 *
 * @param array<string, array<string, mixed>> $tabs Existing tabs.
 * @return array<string, array<string, mixed>>
 */
function bigde_gpsr_product_data_tab( $tabs ) {
	$tabs['bigde_eu_gpsr'] = array(
		'label'    => __( 'EU GPSR & DPP', 'bigde-gpsr-passport-for-woocommerce' ),
		'target'   => 'bigde_eu_gpsr_product_data',
		'class'    => array( 'hide_if_virtual' ),
		'priority' => 65,
	);
	return $tabs;
}
add_filter( 'woocommerce_product_data_tabs', 'bigde_gpsr_product_data_tab' );

/**
 * Render EU GPSR Article 19 fields inside the dedicated EU GPSR & DPP panel (works for Simple & Variable products).
 */
function bigde_gpsr_render_product_data_panel() {
	global $post;

	$def_mfg  = (string) get_option( 'bigde_gpsr_default_manufacturer', '' );
	$def_rp   = (string) get_option( 'bigde_gpsr_default_eu_rp', '' );

	echo '<div id="bigde_eu_gpsr_product_data" class="panel woocommerce_options_panel hidden">';
	echo '<div class="options_group">';

	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_manufacturer',
			'label'       => __( 'GPSR Manufacturer & Address', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => ( '' !== $def_mfg ) ? $def_mfg : 'Brand Name, Street 1, 10115 Berlin, info@brand.com',
			'desc_tip'    => true,
			'description' => __( 'EU GPSR Art. 19(a): Leave blank to inherit your Store-Wide Default Manufacturer.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_eu_rp',
			'label'       => __( 'GPSR EU Responsible Person', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => ( '' !== $def_rp ) ? $def_rp : 'EU RP Name, EU Address, rp@eu-rep.eu',
			'desc_tip'    => true,
			'description' => __( 'EU GPSR Art. 16 & 19(b): Leave blank to inherit your Store-Wide Default EU/NI Responsible Person.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_batch_id',
			'label'       => __( 'GPSR Batch / Model / GTIN', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => 'Auto-inherits native GTIN/EAN or SKU if blank',
			'desc_tip'    => true,
			'description' => __( 'EU GPSR Art. 19(c): Product batch, model, or 8/12/13/14-digit GTIN (enables ISO 18975 GS1 Digital Link).', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_textarea_input(
		array(
			'id'          => '_bigde_gpsr_warnings',
			'label'       => __( 'GPSR Safety Warnings', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => 'Leave blank to inherit Store-Wide Default Safety Warnings.',
			'desc_tip'    => true,
			'description' => __( 'EU GPSR Art. 19(d): Localized safety warnings and usage instructions.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_passport_id',
			'label'       => __( 'BIGDE .LIVE Passport ID (Optional)', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => 'demo-eu-passport',
			'desc_tip'    => true,
			'description' => __( 'Optional: Paste a Passport ID or sync your entire catalog in 1 click under WooCommerce -> EU GPSR & DPP.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_checkbox(
		array(
			'id'          => '_bigde_gpsr_exempt',
			'label'       => __( 'Exempt from EU GPSR Box', 'bigde-gpsr-passport-for-woocommerce' ),
			'description' => __( 'Hide the EU GPSR compliance card on this specific product (e.g. exempt digital item or service).', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);

	$post_id       = ( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) ? (int) $post->ID : 0;
	$product_title = ( $post_id > 0 ) ? get_the_title( $post_id ) : '';
	$wc_sku        = ( $post_id > 0 ) ? (string) get_post_meta( $post_id, '_sku', true ) : '';
	$batch_val     = ( $post_id > 0 ) ? (string) get_post_meta( $post_id, '_bigde_gpsr_batch_id', true ) : '';
	if ( '' === $batch_val && $post_id > 0 ) {
		$batch_val = (string) get_post_meta( $post_id, '_global_unique_id', true );
	}
	$mfg_raw     = ( $post_id > 0 ) ? (string) get_post_meta( $post_id, '_bigde_gpsr_manufacturer', true ) : '';
	if ( '' === $mfg_raw ) {
		$mfg_raw = $def_mfg;
	}
	$brand_guess = '';
	if ( '' !== $mfg_raw ) {
		$parts       = explode( ',', $mfg_raw );
		$brand_guess = trim( $parts[0] );
	}
	if ( '' === $brand_guess ) {
		$brand_guess = (string) get_bloginfo( 'name' );
	}

	$studio_args = array(
		'platform' => 'woocommerce',
		'from'     => 'woo-plugin-112',
	);
	if ( '' !== $product_title ) {
		$studio_args['product'] = $product_title;
	}
	if ( '' !== $brand_guess ) {
		$studio_args['brand'] = $brand_guess;
	}
	if ( '' !== $wc_sku ) {
		$studio_args['sku'] = $wc_sku;
	}
	if ( '' !== $batch_val ) {
		$studio_args['batch'] = $batch_val;
	}
	$studio_url   = add_query_arg( $studio_args, 'https://bigde.live/studio' );
	$defaults_url = admin_url( 'admin.php?page=bigde-eu-gpsr-settings' );

	$saved_count      = (int) get_option( 'bigde_gpsr_saved_count', 0 );
	$user_id          = get_current_user_id();
	$review_dismissed = ( $user_id > 0 ) ? (bool) get_user_meta( $user_id, '_bigde_gpsr_review_dismissed', true ) : true;
	$show_review_ask  = ( $saved_count >= 1 && ! $review_dismissed );
	$dismiss_nonce    = wp_create_nonce( 'bigde_gpsr_dismiss_review' );
	?>
	<div style="margin:10px 12px 14px;padding:12px 14px;border:1px solid #c3c4c7;border-left:4px solid #003399;border-radius:6px;background:#f8fafc;">
		<div style="font-weight:600;color:#1d2327;margin-bottom:4px;">
			<?php esc_html_e( 'Store-Wide Defaults & Optional 24-EU-Language QR Studio', 'bigde-gpsr-passport-for-woocommerce' ); ?>
		</div>
		<p style="margin:0 0 10px;padding:0;font-size:12px;color:#50575e;line-height:1.45;">
			<?php esc_html_e( 'Save hours: set Store-Wide Manufacturer & EU Responsible Person defaults once, import/export via WooCommerce CSV, or optionally sync 24-language .LIVE QR Passports & Amazon Safety PDFs:', 'bigde-gpsr-passport-for-woocommerce' ); ?>
		</p>
		<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
			<a href="<?php echo esc_url( $defaults_url ); ?>" class="button">
				<?php esc_html_e( '⚙ Store Defaults & Bulk Sync', 'bigde-gpsr-passport-for-woocommerce' ); ?>
			</a>
			<a href="<?php echo esc_url( $studio_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
				<?php esc_html_e( 'Pre-fill 24-Lang QR & Amazon PDF in BIGDE Studio ↗', 'bigde-gpsr-passport-for-woocommerce' ); ?>
			</a>
		</div>
		<?php if ( $show_review_ask ) : ?>
			<div id="bigde-gpsr-review-bar" style="margin-top:10px;padding-top:8px;border-top:1px solid #e2e8f0;font-size:12px;color:#334155;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
				<span>
					<?php esc_html_e( '✓ EU GPSR product data saved! Did this free plugin save you time? A 30-second review on WordPress.org helps other EU & UK stores find it.', 'bigde-gpsr-passport-for-woocommerce' ); ?>
				</span>
				<span style="white-space:nowrap;">
					<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/bigde-gpsr-passport-for-woocommerce/reviews/#new-post' ); ?>" target="_blank" rel="noopener noreferrer" style="font-weight:600;color:#003399;text-decoration:underline;">
						<?php esc_html_e( 'Leave a ★★★★★ Review', 'bigde-gpsr-passport-for-woocommerce' ); ?>
					</a>
					&nbsp;&middot;&nbsp;
					<button type="button" class="button-link" style="color:#64748b;text-decoration:underline;cursor:pointer;" onclick="(function(btn){var bar=document.getElementById('bigde-gpsr-review-bar');if(bar){bar.style.display='none';}if(window.ajaxurl){var fd=new FormData();fd.append('action','bigde_gpsr_dismiss_review');fd.append('nonce',btn.getAttribute('data-nonce'));fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',body:fd});}})(this);" data-nonce="<?php echo esc_attr( $dismiss_nonce ); ?>">
						<?php esc_html_e( 'Dismiss', 'bigde-gpsr-passport-for-woocommerce' ); ?>
					</button>
				</span>
			</div>
		<?php endif; ?>
	</div>
	<?php
	echo '</div></div>';
}
add_action( 'woocommerce_product_data_panels', 'bigde_gpsr_render_product_data_panel' );

/**
 * Add per-variation Batch/GTIN and Passport ID override fields for Variable Products.
 *
 * @param int     $loop           Variation loop index.
 * @param array   $variation_data Variation data.
 * @param WP_Post $variation      Variation post object.
 */
function bigde_gpsr_render_variation_fields( $loop, $variation_data, $variation ) {
	$var_id   = ( is_object( $variation ) && isset( $variation->ID ) ) ? (int) $variation->ID : 0;
	$batch_v  = ( $var_id > 0 ) ? (string) get_post_meta( $var_id, '_bigde_gpsr_batch_id', true ) : '';
	$pass_v   = ( $var_id > 0 ) ? (string) get_post_meta( $var_id, '_bigde_gpsr_passport_id', true ) : '';

	echo '<div class="form-row form-row-full" style="border-top:1px solid #e2e8f0;padding-top:8px;margin-top:8px;">';
	woocommerce_wp_text_input(
		array(
			'id'            => '_bigde_gpsr_var_batch[' . (int) $loop . ']',
			'name'          => '_bigde_gpsr_var_batch[' . (int) $loop . ']',
			'label'         => __( 'EU GPSR Variation Batch / GTIN Override', 'bigde-gpsr-passport-for-woocommerce' ),
			'value'         => $batch_v,
			'wrapper_class' => 'form-row form-row-first',
			'placeholder'   => __( 'Inherits parent or variation GTIN if blank', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_text_input(
		array(
			'id'            => '_bigde_gpsr_var_passport[' . (int) $loop . ']',
			'name'          => '_bigde_gpsr_var_passport[' . (int) $loop . ']',
			'label'         => __( 'BIGDE .LIVE Passport ID Override (Optional)', 'bigde-gpsr-passport-for-woocommerce' ),
			'value'         => $pass_v,
			'wrapper_class' => 'form-row form-row-last',
			'placeholder'   => __( 'Inherits parent Passport ID if blank', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	echo '</div>';
}
add_action( 'woocommerce_product_after_variable_attributes', 'bigde_gpsr_render_variation_fields', 10, 3 );

/**
 * Save per-variation GPSR overrides cleanly.
 *
 * @param int $variation_id Variation post ID.
 * @param int $i            Loop index.
 */
function bigde_gpsr_save_variation_fields( $variation_id, $i ) {
	if ( ! current_user_can( 'edit_post', $variation_id ) ) {
		return;
	}
	if ( isset( $_POST['_bigde_gpsr_var_batch'][ $i ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce AJAX variation saver.
		$val = sanitize_text_field( wp_unslash( $_POST['_bigde_gpsr_var_batch'][ $i ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $variation_id, '_bigde_gpsr_batch_id', $val );
	}
	if ( isset( $_POST['_bigde_gpsr_var_passport'][ $i ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw = sanitize_text_field( wp_unslash( $_POST['_bigde_gpsr_var_passport'][ $i ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $variation_id, '_bigde_gpsr_passport_id', bigde_gpsr_clean_passport_id( $raw ) );
	}
}
add_action( 'woocommerce_save_product_variation', 'bigde_gpsr_save_variation_fields', 10, 2 );

/**
 * Save EU GPSR fields and optional BIGDE Passport ID with nonce and capability checks.
 *
 * @param int $post_id Product post ID.
 */
function bigde_gpsr_save_product_fields( $post_id ) {
	if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$has_any_gpsr = false;
	$text_fields  = array(
		'_bigde_gpsr_manufacturer',
		'_bigde_gpsr_eu_rp',
		'_bigde_gpsr_batch_id',
	);
	foreach ( $text_fields as $field_key ) {
		if ( isset( $_POST[ $field_key ] ) ) {
			$val = sanitize_text_field( wp_unslash( $_POST[ $field_key ] ) );
			update_post_meta( $post_id, $field_key, $val );
			if ( '' !== $val ) {
				$has_any_gpsr = true;
			}
		}
	}

	if ( isset( $_POST['_bigde_gpsr_warnings'] ) ) {
		$warn_val = sanitize_textarea_field( wp_unslash( $_POST['_bigde_gpsr_warnings'] ) );
		update_post_meta( $post_id, '_bigde_gpsr_warnings', $warn_val );
		if ( '' !== $warn_val ) {
			$has_any_gpsr = true;
		}
	}

	if ( isset( $_POST['_bigde_gpsr_passport_id'] ) ) {
		$raw      = sanitize_text_field( wp_unslash( $_POST['_bigde_gpsr_passport_id'] ) );
		$clean_id = bigde_gpsr_clean_passport_id( $raw );
		update_post_meta( $post_id, '_bigde_gpsr_passport_id', $clean_id );
		if ( '' !== $clean_id ) {
			$has_any_gpsr = true;
		}
	}

	$exempt_val = isset( $_POST['_bigde_gpsr_exempt'] ) ? 'yes' : 'no';
	update_post_meta( $post_id, '_bigde_gpsr_exempt', $exempt_val );

	if ( $has_any_gpsr ) {
		$prev = (int) get_option( 'bigde_gpsr_saved_count', 0 );
		update_option( 'bigde_gpsr_saved_count', min( 9999, $prev + 1 ), false );
	}
}
add_action( 'woocommerce_process_product_meta', 'bigde_gpsr_save_product_fields' );

/**
 * Native WooCommerce CSV Product Exporter & Importer Integration.
 *
 * @param array<string, string> $columns Existing export columns.
 * @return array<string, string>
 */
function bigde_gpsr_add_csv_export_columns( $columns ) {
	$columns['bigde_gpsr_manufacturer'] = __( 'GPSR Manufacturer & Address', 'bigde-gpsr-passport-for-woocommerce' );
	$columns['bigde_gpsr_eu_rp']        = __( 'GPSR EU Responsible Person', 'bigde-gpsr-passport-for-woocommerce' );
	$columns['bigde_gpsr_batch_id']     = __( 'GPSR Batch / Model / GTIN', 'bigde-gpsr-passport-for-woocommerce' );
	$columns['bigde_gpsr_warnings']     = __( 'GPSR Safety Warnings', 'bigde-gpsr-passport-for-woocommerce' );
	$columns['bigde_gpsr_passport_id']  = __( 'BIGDE Passport ID', 'bigde-gpsr-passport-for-woocommerce' );
	return $columns;
}
add_filter( 'woocommerce_product_export_column_names', 'bigde_gpsr_add_csv_export_columns' );
add_filter( 'woocommerce_product_export_product_default_columns', 'bigde_gpsr_add_csv_export_columns' );

add_filter(
	'woocommerce_product_export_product_column_bigde_gpsr_manufacturer',
	function ( $val, $product ) {
		return is_object( $product ) ? (string) $product->get_meta( '_bigde_gpsr_manufacturer', true ) : $val;
	},
	10,
	2
);
add_filter(
	'woocommerce_product_export_product_column_bigde_gpsr_eu_rp',
	function ( $val, $product ) {
		return is_object( $product ) ? (string) $product->get_meta( '_bigde_gpsr_eu_rp', true ) : $val;
	},
	10,
	2
);
add_filter(
	'woocommerce_product_export_product_column_bigde_gpsr_batch_id',
	function ( $val, $product ) {
		return is_object( $product ) ? (string) $product->get_meta( '_bigde_gpsr_batch_id', true ) : $val;
	},
	10,
	2
);
add_filter(
	'woocommerce_product_export_product_column_bigde_gpsr_warnings',
	function ( $val, $product ) {
		return is_object( $product ) ? (string) $product->get_meta( '_bigde_gpsr_warnings', true ) : $val;
	},
	10,
	2
);
add_filter(
	'woocommerce_product_export_product_column_bigde_gpsr_passport_id',
	function ( $val, $product ) {
		return is_object( $product ) ? (string) $product->get_meta( '_bigde_gpsr_passport_id', true ) : $val;
	},
	10,
	2
);

/**
 * Register mapping options in WooCommerce CSV Importer.
 *
 * @param array<string, string> $options Mapping options.
 * @return array<string, string>
 */
function bigde_gpsr_add_csv_import_options( $options ) {
	return bigde_gpsr_add_csv_export_columns( $options );
}
add_filter( 'woocommerce_csv_product_import_mapping_options', 'bigde_gpsr_add_csv_import_options' );

/**
 * Auto-map CSV column headers during WooCommerce CSV Import.
 *
 * @param array<string, string> $columns Default header mappings.
 * @return array<string, string>
 */
function bigde_gpsr_add_csv_import_default_columns( $columns ) {
	$columns[ __( 'GPSR Manufacturer & Address', 'bigde-gpsr-passport-for-woocommerce' ) ] = 'bigde_gpsr_manufacturer';
	$columns[ __( 'GPSR EU Responsible Person', 'bigde-gpsr-passport-for-woocommerce' ) ]  = 'bigde_gpsr_eu_rp';
	$columns[ __( 'GPSR Batch / Model / GTIN', 'bigde-gpsr-passport-for-woocommerce' ) ]   = 'bigde_gpsr_batch_id';
	$columns[ __( 'GPSR Safety Warnings', 'bigde-gpsr-passport-for-woocommerce' ) ]        = 'bigde_gpsr_warnings';
	$columns[ __( 'BIGDE Passport ID', 'bigde-gpsr-passport-for-woocommerce' ) ]           = 'bigde_gpsr_passport_id';
	return $columns;
}
add_filter( 'woocommerce_csv_product_import_mapping_default_columns', 'bigde_gpsr_add_csv_import_default_columns' );

/**
 * Persist imported GPSR columns onto the WooCommerce product object.
 *
 * @param WC_Product           $object Imported product.
 * @param array<string, mixed> $data   Row data.
 * @return WC_Product
 */
function bigde_gpsr_process_csv_import_product( $object, $data ) {
	if ( ! is_object( $object ) || ! method_exists( $object, 'update_meta_data' ) ) {
		return $object;
	}
	$map = array(
		'bigde_gpsr_manufacturer' => '_bigde_gpsr_manufacturer',
		'bigde_gpsr_eu_rp'        => '_bigde_gpsr_eu_rp',
		'bigde_gpsr_batch_id'     => '_bigde_gpsr_batch_id',
		'bigde_gpsr_warnings'     => '_bigde_gpsr_warnings',
		'bigde_gpsr_passport_id'  => '_bigde_gpsr_passport_id',
	);
	foreach ( $map as $col => $meta_key ) {
		if ( isset( $data[ $col ] ) ) {
			$raw = (string) $data[ $col ];
			if ( 'bigde_gpsr_passport_id' === $col ) {
				$clean = bigde_gpsr_clean_passport_id( $raw );
			} elseif ( 'bigde_gpsr_warnings' === $col ) {
				$clean = sanitize_textarea_field( $raw );
			} else {
				$clean = sanitize_text_field( $raw );
			}
			$object->update_meta_data( $meta_key, $clean );
		}
	}
	return $object;
}
add_filter( 'woocommerce_product_import_pre_insert_product_object', 'bigde_gpsr_process_csv_import_product', 10, 2 );

/**
 * Render standalone EU GPSR Art. 19 Compliance Box on single product summary (with Store-Wide Default inheritance & GS1 Digital Link).
 */
function bigde_gpsr_render_compliance_box() {
	global $product;
	if ( ! $product || ! is_object( $product ) ) {
		return;
	}
	if ( method_exists( $product, 'is_virtual' ) && $product->is_virtual() ) {
		$explicit_mfg = trim( (string) get_post_meta( $product->get_id(), '_bigde_gpsr_manufacturer', true ) );
		if ( '' === $explicit_mfg ) {
			return;
		}
	}

	$resolved = bigde_gpsr_resolve_product_data( $product->get_id() );
	if ( ! empty( $resolved['exempt'] ) ) {
		return;
	}

	$manufacturer = $resolved['manufacturer'];
	$eu_rp        = $resolved['eu_rp'];
	$batch_id     = $resolved['batch_id'];
	$gtin14       = $resolved['gtin14'];
	$warnings     = $resolved['warnings'];
	$passport_id  = $resolved['passport_id'];

	if ( '' === $manufacturer && '' === $eu_rp && '' === $batch_id && '' === $warnings && '' === $passport_id ) {
		return;
	}
	?>
	<div class="bigde-gpsr-box">
		<div class="bigde-gpsr-title">
			<?php esc_html_e( 'EU GPSR (2023/988) Product Safety & Compliance', 'bigde-gpsr-passport-for-woocommerce' ); ?>
		</div>
		<?php if ( '' !== $manufacturer || '' !== $eu_rp || '' !== $batch_id || '' !== $warnings ) : ?>
			<ul class="bigde-gpsr-list">
				<?php if ( '' !== $manufacturer ) : ?>
					<li><strong><?php esc_html_e( 'Manufacturer:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo esc_html( $manufacturer ); ?></li>
				<?php endif; ?>
				<?php if ( '' !== $eu_rp ) : ?>
					<li><strong><?php esc_html_e( 'EU Responsible Person:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo esc_html( $eu_rp ); ?></li>
				<?php endif; ?>
				<?php if ( '' !== $batch_id ) : ?>
					<li><strong><?php esc_html_e( 'Batch / Model / GTIN:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo esc_html( $batch_id ); ?></li>
				<?php endif; ?>
				<?php if ( '' !== $warnings ) : ?>
					<li><strong><?php esc_html_e( 'Safety Warnings:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo wp_kses_post( nl2br( esc_html( $warnings ) ) ); ?></li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
		<?php if ( '' !== $passport_id ) : ?>
			<?php
			$passport_url = ( '' !== $gtin14 )
				? 'https://bigde.live/01/' . rawurlencode( $gtin14 )
				: 'https://bigde.live/p/' . rawurlencode( $passport_id );
			$safety_url   = 'https://bigde.live/p/' . rawurlencode( $passport_id ) . '?doc=safety-pdf';
			?>
			<div class="bigde-gpsr-actions">
				<a href="<?php echo esc_url( $passport_url ); ?>" target="_blank" rel="noopener noreferrer" class="bigde-gpsr-btn-primary">
					<?php esc_html_e( 'Open .LIVE EU Passport', 'bigde-gpsr-passport-for-woocommerce' ); ?> &rarr;
				</a>
				<a href="<?php echo esc_url( $safety_url ); ?>" target="_blank" rel="noopener noreferrer" class="bigde-gpsr-btn-secondary">
					<?php esc_html_e( '24-Lang Safety Sheet (PDF)', 'bigde-gpsr-passport-for-woocommerce' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'bigde_gpsr_render_compliance_box', 35 );
