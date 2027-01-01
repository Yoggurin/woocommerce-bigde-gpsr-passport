=== GPSR Product Safety & Digital Product Passport for WooCommerce – BIGDE ===
Contributors: yoggu
Tags: gpsr, product-safety, digital-product-passport, responsible-person, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

GPSR Product Safety (EU 2023/988) & Digital Product Passport for WooCommerce: Manufacturer, EU Responsible Person, GTIN/GS1 QR & safety warnings.

== Description ==

[youtube https://www.youtube.com/watch?v=UBB1Gmy5vLM]

Under **Regulation (EU) 2023/988 (General Product Safety Regulation — GPSR Article 19)** and **Regulation (EU) 2024/1781 (ESPR)**, online stores selling physical consumer products into the European Union must display manufacturer details, EU Responsible Person contact information, product/batch traceability, and localized safety warnings before checkout.

This lightweight plugin works **100% standalone** inside WooCommerce and also supports optional linking to **BIGDE.LIVE** 24-language Digital Product Passports:

* **Store-Wide Defaults & Automatic Inheritance (New in v1.1.0):** Set your default Manufacturer, EU/NI Responsible Person, and Safety Warnings once under **WooCommerce -> EU GPSR & DPP**. Every physical product inherits them automatically unless overridden or marked exempt!
* **Variable Products, Native GTIN & ISO 18975 GS1 Digital Link:** Dedicated **EU GPSR & DPP** Product Data tab for Simple & Variable products, variation-level batch/GTIN overrides, automatic WooCommerce `_global_unique_id` (GTIN/EAN/UPC) fallback, and GS1 Digital Link (`/01/{GTIN14}`) routing.
* **Native WooCommerce CSV Import/Export, WP REST API & WPML/Polylang:** Export and bulk-import all 5 EU GPSR fields in WooCommerce's built-in CSV tool, query/update via `WP REST API`, and translate seamlessly with `wpml-config.xml`.
* **Optional 1-Click Cloud Bulk Sync:** Optionally paste a `BIGDE.LIVE` API Key to bulk-generate 24-EU-language `.LIVE` Digital Product Passports and Amazon Safety Sheet PDFs across your entire catalog in 1 click.
* Zero external JavaScript on your storefront, zero background tracking, and 100% compatible with WooCommerce HPOS.

= Optional External Tools =

Need help verifying your store's EU GPSR readiness or generating 24-language Digital Product Passports and printable safety labels? You can optionally use our independent web tools:

* [Free EU GPSR Readiness Checker](https://bigde.live/checker) — check product compliance requirements before publishing.
* [Official Chrome Web Store Inspector](https://chromewebstore.google.com/detail/dgpdmkbhhhdhcdfokoodjfnnohpnikmg) — 1-click in-tab EU GPSR Article 19 audit on live product pages.
* [BIGDE Digital Product Passport Studio](https://bigde.live/studio) — create hosted 24-language `.LIVE` safety sheets, Amazon Seller Central PDFs, and Art. 9 Risk Dossiers (with 1-click product pre-fill directly from WooCommerce).

All WooCommerce fields in this plugin remain 100% functional standalone with zero account required.

== External services ==

This plugin works 100% standalone with local WooCommerce product fields and Store-Wide Defaults, and makes **zero** background or unsolicited API calls from your WordPress server.

External communication with `https://bigde.live` occurs **only** if the store administrator explicitly opts in:
1. If you optionally enter a BIGDE Passport ID on a product, the public product page renders outbound links to `https://bigde.live/p/{passport_id}` (or ISO 18975 GS1 Digital Link `https://bigde.live/01/{gtin14}`) so shoppers and EU authorities can view the 24-language safety sheet hosted by BIGDE.
2. If you optionally paste a `bgd_live_...` API Key under **WooCommerce -> EU GPSR & DPP** and manually click **Sync Published Catalog with BIGDE.LIVE Now**, WordPress sends your public product compliance fields (title, SKU, GTIN, batch, manufacturer, EU Responsible Person, safety warnings, and featured image URL) to `https://bigde.live/api/v1/passports/bulk-upsert` to generate hosted 24-language Passports and save their Passport IDs back onto your products.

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

1. WooCommerce Product Data -> EU GPSR & DPP tab with Store-Wide Inheritance, Manufacturer, EU/NI Responsible Person, GS1 Digital Link (/01/{GTIN14}), Variable Product overrides, and 1-Click BIGDE 24-Language QR Studio shortcut.
2. Storefront EU GPSR Article 19 Product Safety & Digital Product Passport compliance card with ISO/IEC 18975 GS1 Digital Link verification and zero external JavaScript.

== Changelog ==

= 1.1.2 =
* Compatibility: added explicit `WC requires at least: 8.0` and `WC tested up to: 11.4` headers for WooCommerce 11.4.2 HPOS & admin compatibility.
* Studio Pre-fill: updated WooCommerce -> BIGDE Studio pre-fill attribution (`woo-plugin-112`) for streamlined category & 24-language QR generation.

= 1.1.1 =
* Security: the saved BIGDE API Key is no longer re-rendered inside the settings form. A masked hint (prefix + last 4 characters) is shown instead; leave the field blank to keep the stored key, paste a new one to replace it, or tick "Remove the saved API key".
* Validation: invalid API Key formats (not bgd_live_...) now show an admin error and never overwrite the stored key.
* GS1: GTIN/EAN/UPC values are now validated with the GS1 Mod-10 check digit before building ISO/IEC 18975 Digital Links (/01/{GTIN14}).
* Bulk Sync: the summary now reports products skipped because the BIGDE plan SKU limit was reached, GTINs already registered by another BIGDE account (not linked), and locked passports.

= 1.1.0 =
* Added **Store-Wide EU GPSR Defaults & Automatic Inheritance** (**WooCommerce -> EU GPSR & DPP**): configure default Manufacturer, EU/NI Responsible Person, and Safety Warnings once for your entire catalog (virtual products automatically excluded, plus per-product exemption checkbox).
* Added dedicated **EU GPSR & DPP** Product Data tab supporting **Variable**, Simple, Grouped, and External products, plus variation-level Batch/GTIN and Passport ID overrides.
* Added automatic fallback to WooCommerce native `_global_unique_id` (GTIN/EAN/UPC) and **ISO/IEC 18975 GS1 Digital Link (`/01/{GTIN14}`)** URL support.
* Added native **WooCommerce CSV Product Importer & Exporter** columns, **WP REST API (`show_in_rest`)** registration, and **`wpml-config.xml`** for WPML & Polylang multilingual stores.
* Added optional, explicit opt-in **1-Click Bulk Catalog Sync** via `BIGDE.LIVE` API Key (`zero` background requests).

= 1.0.3 =
* Added 1-click product pre-fill shortcut inside Product Data -> General to open BIGDE 24-Language QR & Amazon Safety PDF Studio pre-populated with product title, brand, SKU, and batch ID (zero background API calls).
* Added plugin row quick links (24-Lang QR Studio, Free GPSR URL Checker, and review link) plus a non-intrusive, permanently dismissible in-panel feedback prompt after saving GPSR data.

= 1.0.2 =
* Added standalone WooCommerce EU GPSR Article 19 product fields (Manufacturer, EU Responsible Person, Batch/Model, Safety Warnings), updated slug/text-domain under 50 characters, and removed unimplemented local QR claims.

= 1.0.1 =
* Added nonce and capability verification, enqueued styles via wp_enqueue_scripts, and added External Services documentation.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.1.1 =
Security hardening: the BIGDE API Key is no longer echoed back into the settings page HTML. Recommended update.
