=== BIGDE EU GPSR & Digital Product Passport (.LIVE) for WooCommerce ===
Contributors: yoggu
Tags: gpsr, eu-compliance, digital-product-passport, woocommerce, product-safety
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed live 24-language EU GPSR (2023/988) & ESPR Digital Product Passports on WooCommerce product pages in 1 click.

== Description ==

Under **Regulation (EU) 2023/988 (General Product Safety Regulation — GPSR Article 19)** and **Regulation (EU) 2024/1781 (ESPR)**, online stores selling physical consumer products into the European Union must display manufacturer details, EU Responsible Person contact information, product/batch traceability, and localized safety warnings before checkout.

This lightweight plugin connects your WooCommerce products to your **BIGDE .LIVE** Digital Product Passport (`https://bigde.live`):

* Adds a **BIGDE .LIVE Passport ID** field in **Product Data -> General**.
* Automatically renders an accessible **EU GPSR & Digital Product Passport** compliance card on single product pages.
* Links shoppers and EU market surveillance authorities directly to your live 24-EU-language `.LIVE` Passport and official Safety Sheet PDF.
* Zero external JavaScript, zero tracking, and compatible with WooCommerce HPOS.

== External services ==

This plugin does not make background API calls from your WordPress server. When a Passport ID is configured on a product, it renders outbound links on the product page to the public BIGDE Digital Product Passport service (`https://bigde.live/p/{passport_id}`) so customers and EU authorities can view the 24-language safety sheet and traceability record hosted by BIGDE.

* Service Website: [https://bigde.live](https://bigde.live)
* Terms of Service: [https://bigde.live/terms](https://bigde.live/terms)
* Privacy Policy: [https://bigde.live/privacy](https://bigde.live/privacy)

== Installation ==

1. Upload the `bigde-eu-gpsr-digital-product-passport-live-for-woocommerce` folder to `/wp-content/plugins/` or upload `bigde-eu-gpsr-digital-product-passport-live-for-woocommerce.zip` via **Plugins -> Add New -> Upload Plugin**.
2. Activate **BIGDE EU GPSR & Digital Product Passport (.LIVE) for WooCommerce** in WordPress.
3. Edit any WooCommerce product, paste your BIGDE Passport ID (generated at [bigde.live/studio](https://bigde.live/studio)), and click **Update**.

== Frequently Asked Questions ==

= Do I need an API key to use this plugin? =
No. Simply paste your BIGDE Passport ID (or full `https://bigde.live/p/...` URL) into the product's General tab.

= Is it compatible with WooCommerce HPOS? =
Yes, it uses standard WooCommerce product meta and summary hooks with zero custom tables.

== Changelog ==

= 1.0.1 =
* Added nonce and capability verification when saving product meta, enqueued styles via wp_enqueue_scripts, and added External Services documentation.

= 1.0.0 =
* Initial release.
