=== BIGDE EU GPSR & Digital Product Passport for WooCommerce ===
Contributors: yoggu
Tags: gpsr, woocommerce, responsible-person, digital-product-passport, espr
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display EU GPSR (2023/988) Article 19 manufacturer, EU Responsible Person, safety warnings, and BIGDE Digital Product Passports.

== Description ==

Under **Regulation (EU) 2023/988 (General Product Safety Regulation — GPSR Article 19)** and **Regulation (EU) 2024/1781 (ESPR)**, online stores selling physical consumer products into the European Union must display manufacturer details, EU Responsible Person contact information, product/batch traceability, and localized safety warnings before checkout.

This lightweight plugin works **100% standalone** inside WooCommerce and also supports optional linking to **BIGDE.LIVE** 24-language Digital Product Passports:

* Adds standalone **GPSR Manufacturer & Address**, **EU Responsible Person**, **Batch / Model / GTIN**, and **Safety Warnings** fields in **Product Data -> General**.
* Automatically renders an accessible **EU GPSR Product Safety & Compliance** card on single product pages using only your local WordPress database.
* Optionally links to an external 24-language `.LIVE` Digital Product Passport and Safety Sheet PDF if you enter a BIGDE Passport ID.
* Zero external JavaScript, zero tracking, and compatible with WooCommerce HPOS.

= Optional External Tools =

Need help verifying your store's EU GPSR readiness or generating 24-language Digital Product Passports and printable safety labels? You can optionally use our independent web tools:

* [Free EU GPSR Readiness Checker](https://bigde.live/checker) — check product compliance requirements before publishing.
* [Official Chrome Web Store Inspector](https://chromewebstore.google.com/detail/dgpdmkbhhhdhcdfokoodjfnnohpnikmg) — 1-click in-tab EU GPSR Article 19 audit on live product pages.
* [BIGDE Digital Product Passport Studio](https://bigde.live/studio) — create hosted 24-language `.LIVE` safety sheets, Amazon Seller Central PDFs, and Art. 9 Risk Dossiers (with 1-click product pre-fill directly from WooCommerce).

All WooCommerce fields in this plugin remain 100% functional standalone with zero account required.

== External services ==

This plugin works standalone with local WooCommerce product fields and makes **zero** background API calls from your WordPress server. Only if you optionally enter a BIGDE Passport ID on a product does it render outbound links on that product page to the public BIGDE Digital Product Passport viewer (`https://bigde.live/p/{passport_id}`) so shoppers and EU authorities can view the 24-language safety sheet hosted by BIGDE.

* Service Website: [https://bigde.live](https://bigde.live)
* Terms of Service: [https://bigde.live/terms](https://bigde.live/terms)
* Privacy Policy: [https://bigde.live/privacy](https://bigde.live/privacy)

== Installation ==

1. Upload the `bigde-gpsr-passport-for-woocommerce` folder to `/wp-content/plugins/` or upload `bigde-gpsr-passport-for-woocommerce.zip` via **Plugins -> Add New -> Upload Plugin**.
2. Activate **BIGDE EU GPSR & Digital Product Passport for WooCommerce** in WordPress.
3. Edit any WooCommerce product, fill in the EU GPSR fields (and optionally your BIGDE Passport ID), and click **Update**.

== Frequently Asked Questions ==

= Does this plugin work standalone without a BIGDE account? =
Yes. You can fill in the Manufacturer, EU Responsible Person, Batch/Model, and Safety Warnings fields directly inside WooCommerce and they will render on your product page with zero external dependencies.

= Does this apply to UK sellers shipping to the EU or Northern Ireland (Windsor Framework)? =
Yes. Under Regulation (EU) 2023/988 (GPSR) and the **Windsor Framework**, businesses based in Great Britain (UK) or outside the EU that sell physical consumer products to customers in the EU or **Northern Ireland** must appoint an EU/NI-established **Responsible Person** and display their name, postal address, and electronic contact on the product listing. You can enter those details directly in the plugin's **EU Responsible Person** fields.

= Is it compatible with WooCommerce HPOS? =
Yes, it uses standard WooCommerce product meta and summary hooks with zero custom tables.

== Screenshots ==

1. WooCommerce Product Data -> General tab showing standalone EU GPSR Manufacturer, EU Responsible Person, Batch/Model/GTIN, Safety Warnings, and optional BIGDE Passport ID fields.
2. Public WooCommerce product page displaying the accessible EU GPSR Product Safety & Compliance card with zero external JavaScript.

== Changelog ==

= 1.0.3 =
* Added 1-click product pre-fill shortcut inside Product Data -> General to open BIGDE 24-Language QR & Amazon Safety PDF Studio pre-populated with product title, brand, SKU, and batch ID (zero background API calls).
* Added plugin row quick links (24-Lang QR Studio, Free GPSR URL Checker, and review link) plus a non-intrusive, permanently dismissible in-panel feedback prompt after saving GPSR data.

= 1.0.2 =
* Added standalone WooCommerce EU GPSR Article 19 product fields (Manufacturer, EU Responsible Person, Batch/Model, Safety Warnings), updated slug/text-domain under 50 characters, and removed unimplemented local QR claims.

= 1.0.1 =
* Added nonce and capability verification, enqueued styles via wp_enqueue_scripts, and added External Services documentation.

= 1.0.0 =
* Initial release.
