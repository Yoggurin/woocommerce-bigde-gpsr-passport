<?php
/**
 * Plugin Name:       BIGDE EU GPSR & Digital Product Passport (.LIVE) for WooCommerce
 * Plugin URI:        https://bigde.live/studio
 * Description:       Embed live 24-language EU GPSR (2023/988) & ESPR Digital Product Passports on WooCommerce product pages.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            BIGDE
 * Author URI:        https://bigde.live
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bigde-eu-gpsr-digital-product-passport-live-for-woocommerce
 * Requires Plugins:  woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue lightweight inline styles for the EU GPSR compliance box on product pages.
 */
function bigde_gpsr_enqueue_styles() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	wp_register_style( 'bigde-eu-gpsr-passport', false, array(), '1.0.1' );
	wp_enqueue_style( 'bigde-eu-gpsr-passport' );
	$css = '.bigde-gpsr-box{margin:16px 0;padding:14px 16px;border:2px solid #141413;border-radius:12px;background:#F5F2EB;color:#141413;font-size:13px;line-height:1.5}'
		. '.bigde-gpsr-title{font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;color:#003399;margin-bottom:6px}'
		. '.bigde-gpsr-desc{margin:0 0 10px}'
		. '.bigde-gpsr-actions{display:flex;flex-wrap:wrap;gap:8px}'
		. '.bigde-gpsr-btn-primary{display:inline-block;background:#003399;color:#ffffff;padding:8px 14px;border-radius:8px;font-weight:700;text-decoration:none;font-size:12px}'
		. '.bigde-gpsr-btn-secondary{display:inline-block;background:#ffffff;color:#141413;border:1.5px solid #141413;padding:8px 14px;border-radius:8px;font-weight:700;text-decoration:none;font-size:12px}';
	wp_add_inline_style( 'bigde-eu-gpsr-passport', $css );
}
add_action( 'wp_enqueue_scripts', 'bigde_gpsr_enqueue_styles' );

/**
 * Add BIGDE Passport ID field in WooCommerce Product Data -> General tab.
 */
function bigde_gpsr_add_product_field() {
	echo '<div class="options_group">';
	woocommerce_wp_text_input(
		array(
			'id'          => '_bigde_gpsr_passport_id',
			'label'       => __( 'BIGDE .LIVE Passport ID', 'bigde-eu-gpsr-digital-product-passport-live-for-woocommerce' ),
			'placeholder' => 'demo-eu-passport',
			'desc_tip'    => true,
			'description' => __( 'Paste the Passport ID or URL generated in BIGDE Studio (https://bigde.live/studio) to display EU GPSR Art. 19 compliance info.', 'bigde-eu-gpsr-digital-product-passport-live-for-woocommerce' ),
		)
	);
	echo '</div>';
}
add_action( 'woocommerce_product_options_general_product_data', 'bigde_gpsr_add_product_field' );

/**
 * Save BIGDE Passport ID meta field with nonce and capability checks.
 *
 * @param int $post_id Product post ID.
 */
function bigde_gpsr_save_product_field( $post_id ) {
	if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['_bigde_gpsr_passport_id'] ) ) {
		$raw      = sanitize_text_field( wp_unslash( $_POST['_bigde_gpsr_passport_id'] ) );
		$raw      = preg_replace( '#^https?://(?:www\.)?bigde\.live/p/#i', '', trim( $raw ) );
		$clean_id = sanitize_title( trim( $raw, '/' ) );
		update_post_meta( $post_id, '_bigde_gpsr_passport_id', $clean_id );
	}
}
add_action( 'woocommerce_process_product_meta', 'bigde_gpsr_save_product_field' );

/**
 * Render EU GPSR Art. 19 Compliance Box on single product summary.
 */
function bigde_gpsr_render_compliance_box() {
	global $product;
	if ( ! $product ) {
		return;
	}
	$passport_id = get_post_meta( $product->get_id(), '_bigde_gpsr_passport_id', true );
	if ( empty( $passport_id ) ) {
		$passport_id = get_post_meta( $product->get_id(), '_bigde_passport_id', true );
	}
	if ( empty( $passport_id ) ) {
		return;
	}

	$passport_url = 'https://bigde.live/p/' . rawurlencode( $passport_id );
	$safety_url   = $passport_url . '?doc=safety-pdf';
	?>
	<div class="bigde-gpsr-box">
		<div class="bigde-gpsr-title">
			<?php esc_html_e( 'EU GPSR (2023/988) Safety & Digital Product Passport', 'bigde-eu-gpsr-digital-product-passport-live-for-woocommerce' ); ?>
		</div>
		<p class="bigde-gpsr-desc">
			<?php esc_html_e( 'Manufacturer, EU Responsible Person, batch traceability, and safety warnings in 24 official EU languages:', 'bigde-eu-gpsr-digital-product-passport-live-for-woocommerce' ); ?>
		</p>
		<div class="bigde-gpsr-actions">
			<a href="<?php echo esc_url( $passport_url ); ?>" target="_blank" rel="noopener noreferrer" class="bigde-gpsr-btn-primary">
				<?php esc_html_e( 'Open .LIVE EU Passport', 'bigde-eu-gpsr-digital-product-passport-live-for-woocommerce' ); ?> &rarr;
			</a>
			<a href="<?php echo esc_url( $safety_url ); ?>" target="_blank" rel="noopener noreferrer" class="bigde-gpsr-btn-secondary">
				<?php esc_html_e( '24-Lang Safety Sheet (PDF)', 'bigde-eu-gpsr-digital-product-passport-live-for-woocommerce' ); ?>
			</a>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'bigde_gpsr_render_compliance_box', 35 );
