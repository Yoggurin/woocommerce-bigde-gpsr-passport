<?php
/**
 * Plugin Name:       BIGDE EU GPSR & Digital Product Passport for WooCommerce
 * Plugin URI:        https://bigde.live/studio
 * Description:       Display EU GPSR (2023/988) Article 19 manufacturer, EU Responsible Person, safety warnings, and BIGDE Digital Product Passports.
 * Version:           1.0.3
 * Requires at least: 6.5
 * Requires PHP:      7.4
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

define( 'BIGDE_GPSR_VERSION', '1.0.3' );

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
 * Add helpful documentation, free checker, and rating links on the Plugins list row.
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
 * Add standalone EU GPSR Article 19 fields + optional BIGDE Passport ID & 1-click Studio prefill helper in Product Data -> General.
 */
function bigde_gpsr_add_product_fields() {
	global $post;

	echo '<div class="options_group">';
	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_manufacturer',
			'label'       => __( 'GPSR Manufacturer & Address', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => 'Brand Name, Street 1, 10115 Berlin, info@brand.com',
			'desc_tip'    => true,
			'description' => __( 'EU GPSR Art. 19(a): Manufacturer name, postal address, and electronic contact displayed on the product page.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_eu_rp',
			'label'       => __( 'GPSR EU Responsible Person', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => 'EU RP Name, EU Address, rp@eu-rep.eu',
			'desc_tip'    => true,
			'description' => __( 'EU GPSR Art. 16 & 19(b): Designated EU-27 Responsible Person name, postal address, and electronic contact.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_batch_id',
			'label'       => __( 'GPSR Batch / Model / GTIN', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => 'Model-2026 / Batch-A1',
			'desc_tip'    => true,
			'description' => __( 'EU GPSR Art. 19(c): Product type, batch, serial number, or GTIN identifier.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);
	woocommerce_wp_textarea_input(
		array(
			'id'          => '_bigde_gpsr_warnings',
			'label'       => __( 'GPSR Safety Warnings', 'bigde-gpsr-passport-for-woocommerce' ),
			'placeholder' => 'Keep away from children under 3 years.',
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
			'description' => __( 'Optional: Paste a Passport ID or URL from BIGDE Studio (https://bigde.live/studio) to link to a 24-language Digital Product Passport.', 'bigde-gpsr-passport-for-woocommerce' ),
		)
	);

	$post_id       = ( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) ? (int) $post->ID : 0;
	$product_title = ( $post_id > 0 ) ? get_the_title( $post_id ) : '';
	$wc_sku        = ( $post_id > 0 ) ? (string) get_post_meta( $post_id, '_sku', true ) : '';
	$batch_val     = ( $post_id > 0 ) ? (string) get_post_meta( $post_id, '_bigde_gpsr_batch_id', true ) : '';
	$mfg_raw       = ( $post_id > 0 ) ? (string) get_post_meta( $post_id, '_bigde_gpsr_manufacturer', true ) : '';
	$brand_guess   = '';
	if ( '' !== $mfg_raw ) {
		$parts       = explode( ',', $mfg_raw );
		$brand_guess = trim( $parts[0] );
	}
	if ( '' === $brand_guess ) {
		$brand_guess = (string) get_bloginfo( 'name' );
	}

	$studio_args = array(
		'platform' => 'woocommerce',
		'from'     => 'woo-plugin-103',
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
	$studio_url = add_query_arg( $studio_args, 'https://bigde.live/studio' );

	$saved_count      = (int) get_option( 'bigde_gpsr_saved_count', 0 );
	$user_id          = get_current_user_id();
	$review_dismissed = ( $user_id > 0 ) ? (bool) get_user_meta( $user_id, '_bigde_gpsr_review_dismissed', true ) : true;
	$show_review_ask  = ( $saved_count >= 1 && ! $review_dismissed );
	$dismiss_nonce    = wp_create_nonce( 'bigde_gpsr_dismiss_review' );
	?>
	<div style="margin:10px 12px 14px;padding:12px 14px;border:1px solid #c3c4c7;border-left:4px solid #003399;border-radius:6px;background:#f8fafc;">
		<div style="font-weight:600;color:#1d2327;margin-bottom:4px;">
			<?php esc_html_e( 'Optional Multi-Channel & 24-EU-Language Companion (BIGDE Studio)', 'bigde-gpsr-passport-for-woocommerce' ); ?>
		</div>
		<p style="margin:0 0 10px;padding:0;font-size:12px;color:#50575e;line-height:1.45;">
			<?php esc_html_e( 'All fields above work 100% free & standalone in WooCommerce. Need a hosted 24-language .LIVE QR Passport, Amazon Seller Central Safety PDF, GPSR Art. 9 Risk Dossier, or printable thermal QR labels? Open BIGDE Studio pre-filled with this product:', 'bigde-gpsr-passport-for-woocommerce' ); ?>
		</p>
		<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
			<a href="<?php echo esc_url( $studio_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
				<?php esc_html_e( 'Pre-fill 24-Lang QR & Amazon PDF in BIGDE Studio ↗', 'bigde-gpsr-passport-for-woocommerce' ); ?>
			</a>
			<a href="<?php echo esc_url( 'https://bigde.live/checker' ); ?>" target="_blank" rel="noopener noreferrer" class="button">
				<?php esc_html_e( 'Free GPSR Art. 19 URL Checker ↗', 'bigde-gpsr-passport-for-woocommerce' ); ?>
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
	echo '</div>';
}
add_action( 'woocommerce_product_options_general_product_data', 'bigde_gpsr_add_product_fields' );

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
		$raw      = preg_replace( '#^https?://(?:www\.)?bigde\.live/p/#i', '', trim( $raw ) );
		$clean_id = sanitize_title( trim( $raw, '/' ) );
		update_post_meta( $post_id, '_bigde_gpsr_passport_id', $clean_id );
		if ( '' !== $clean_id ) {
			$has_any_gpsr = true;
		}
	}

	if ( $has_any_gpsr ) {
		$prev = (int) get_option( 'bigde_gpsr_saved_count', 0 );
		update_option( 'bigde_gpsr_saved_count', min( 9999, $prev + 1 ), false );
	}
}
add_action( 'woocommerce_process_product_meta', 'bigde_gpsr_save_product_fields' );

/**
 * Render standalone EU GPSR Art. 19 Compliance Box on single product summary.
 */
function bigde_gpsr_render_compliance_box() {
	global $product;
	if ( ! $product ) {
		return;
	}
	$product_id   = $product->get_id();
	$manufacturer = get_post_meta( $product_id, '_bigde_gpsr_manufacturer', true );
	$eu_rp        = get_post_meta( $product_id, '_bigde_gpsr_eu_rp', true );
	$batch_id     = get_post_meta( $product_id, '_bigde_gpsr_batch_id', true );
	$warnings     = get_post_meta( $product_id, '_bigde_gpsr_warnings', true );
	$passport_id  = get_post_meta( $product_id, '_bigde_gpsr_passport_id', true );
	if ( empty( $passport_id ) ) {
		$passport_id = get_post_meta( $product_id, '_bigde_passport_id', true );
	}

	if ( empty( $manufacturer ) && empty( $eu_rp ) && empty( $batch_id ) && empty( $warnings ) && empty( $passport_id ) ) {
		return;
	}
	?>
	<div class="bigde-gpsr-box">
		<div class="bigde-gpsr-title">
			<?php esc_html_e( 'EU GPSR (2023/988) Product Safety & Compliance', 'bigde-gpsr-passport-for-woocommerce' ); ?>
		</div>
		<?php if ( ! empty( $manufacturer ) || ! empty( $eu_rp ) || ! empty( $batch_id ) || ! empty( $warnings ) ) : ?>
			<ul class="bigde-gpsr-list">
				<?php if ( ! empty( $manufacturer ) ) : ?>
					<li><strong><?php esc_html_e( 'Manufacturer:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo esc_html( $manufacturer ); ?></li>
				<?php endif; ?>
				<?php if ( ! empty( $eu_rp ) ) : ?>
					<li><strong><?php esc_html_e( 'EU Responsible Person:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo esc_html( $eu_rp ); ?></li>
				<?php endif; ?>
				<?php if ( ! empty( $batch_id ) ) : ?>
					<li><strong><?php esc_html_e( 'Batch / Model:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo esc_html( $batch_id ); ?></li>
				<?php endif; ?>
				<?php if ( ! empty( $warnings ) ) : ?>
					<li><strong><?php esc_html_e( 'Safety Warnings:', 'bigde-gpsr-passport-for-woocommerce' ); ?></strong> <?php echo wp_kses_post( nl2br( esc_html( $warnings ) ) ); ?></li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
		<?php if ( ! empty( $passport_id ) ) : ?>
			<?php
			$passport_url = 'https://bigde.live/p/' . rawurlencode( $passport_id );
			$safety_url   = $passport_url . '?doc=safety-pdf';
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
