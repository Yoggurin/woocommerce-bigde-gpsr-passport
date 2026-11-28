<?php
/**
 * Plugin Name: BIGDE EU GPSR & Digital Product Passport (.LIVE) for WooCommerce
 * Plugin URI: https://bigde.live/tools
 * Description: Displays your live EU GPSR (2023/988) Article 19 compliance badge, QR Digital Product Passport, and 24-language Safety PDF link directly on WooCommerce product pages.
 * Version: 1.0.0
 * Author: BIGDE.LIVE
 * Author URI: https://bigde.live
 * License: GPLv2 or later
 * Text Domain: bigde-eu-passport
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add BIGDE Passport ID field in WooCommerce Product Data -> General tab.
 */
add_action( 'woocommerce_product_options_general_product_data', function() {
	echo '<div class="options_group">';
	woocommerce_wp_text_input( array(
		'id'          => '_bigde_passport_id',
		'label'       => __( 'BIGDE .LIVE Passport ID', 'bigde-eu-passport' ),
		'placeholder' => 'e.g. demo-eu-passport or full https://bigde.live/p/... URL',
		'desc_tip'    => true,
		'description' => __( 'Paste the Passport ID or URL generated in BIGDE Studio (https://bigde.live/studio) to display EU GPSR Art. 19 compliance info.', 'bigde-eu-passport' ),
	) );
	echo '</div>';
} );

/**
 * Save BIGDE Passport ID meta field.
 */
add_action( 'woocommerce_process_product_meta', function( $post_id ) {
	if ( isset( $_POST['_bigde_passport_id'] ) ) {
		$raw = sanitize_text_field( wp_unslash( $_POST['_bigde_passport_id'] ) );
		$raw = preg_replace( '#^https?://(?:www\.)?bigde\.live/p/#i', '', trim( $raw ) );
		$clean_id = sanitize_title( trim( $raw, '/' ) );
		update_post_meta( $post_id, '_bigde_passport_id', $clean_id );
	}
} );

/**
 * Render EU GPSR Art. 19 Compliance Box on single product summary.
 */
add_action( 'woocommerce_single_product_summary', function() {
	global $product;
	if ( ! $product ) {
		return;
	}
	$passport_id = get_post_meta( $product->get_id(), '_bigde_passport_id', true );
	if ( empty( $passport_id ) ) {
		return;
	}

	$passport_url = 'https://bigde.live/p/' . rawurlencode( $passport_id );
	$safety_url   = $passport_url . '?doc=safety-pdf';
	?>
	<div class="bigde-gpsr-box" style="margin:16px 0;padding:14px 16px;border:2px solid #141413;border-radius:12px;background:#F5F2EB;color:#141413;font-size:13px;line-height:1.5;">
		<div style="font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:0.04em;color:#003399;margin-bottom:6px;">
			&#127466;&#127482; <?php esc_html_e( 'EU GPSR (2023/988) Safety & Digital Product Passport', 'bigde-eu-passport' ); ?>
		</div>
		<p style="margin:0 0 10px;">
			<?php esc_html_e( 'Manufacturer, EU Responsible Person, batch traceability, and safety warnings in 24 official EU languages:', 'bigde-eu-passport' ); ?>
		</p>
		<div style="display:flex;flex-wrap:wrap;gap:8px;">
			<a href="<?php echo esc_url( $passport_url ); ?>" target="_blank" rel="noopener noreferrer"
			   style="display:inline-block;background:#003399;color:#ffffff;padding:8px 14px;border-radius:8px;font-weight:700;text-decoration:none;font-size:12px;">
				<?php esc_html_e( 'Open .LIVE EU Passport', 'bigde-eu-passport' ); ?> &rarr;
			</a>
			<a href="<?php echo esc_url( $safety_url ); ?>" target="_blank" rel="noopener noreferrer"
			   style="display:inline-block;background:#ffffff;color:#141413;border:1.5px solid #141413;padding:8px 14px;border-radius:8px;font-weight:700;text-decoration:none;font-size:12px;">
				<?php esc_html_e( '24-Lang Safety Sheet (PDF)', 'bigde-eu-passport' ); ?>
			</a>
		</div>
	</div>
	<?php
}, 35 );
