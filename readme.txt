=== QR Product Campaigns for WooCommerce ===
Contributors: sujoysen19
Tags: woocommerce, qr code, marketing, attribution, coupons
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Offline-to-online QR campaign & revenue attribution engine for WooCommerce products.

== Description ==
Create multiple unique QR code campaigns for the same WooCommerce product—each with its own short tracking URL (`/qr/{slug}`), coupon auto-apply, expiry date, smart fallback redirect, printable labeled QR card, and HPOS-compatible scan-to-sale revenue reporting.

== Features ==
* Multiple unique QR campaigns per WooCommerce product.
* Printable labeled QR card PNG downloads with descriptive filenames.
* Dynamic `/qr/{slug}` short URLs with expiry and out-of-stock fallback redirects.
* Lightweight mobile micro-landing page with 1-tap Add to Cart & coupon auto-apply.
* Custom database tables with privacy-friendly hashed visitor deduplication (30-min cooldown).
* Full WooCommerce HPOS (High-Performance Order Storage) compatibility.

== Installation ==
1. Upload the `wc-qr-product-campaigns` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Ensure WooCommerce is active, then edit any product to create your first QR campaign.
4. Note: Before publishing to WordPress.org, include the official MIT-licensed `qrcode.min.js` inside `assets/js/`.

== Changelog ==
= 1.0.0 =
* Initial release.
