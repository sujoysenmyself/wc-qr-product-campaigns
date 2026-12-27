<?php
/**
 * Plugin Name:       QR Product Campaigns for WooCommerce
 * Plugin URI:        https://wordpress.org/plugins/wc-qr-product-campaigns/
 * Description:       Offline-to-online QR campaign & revenue attribution engine for WooCommerce. Create multiple unique QR campaigns per product with custom coupons, smart expiry fallbacks, printable labeled QR cards, and HPOS-compatible scan-to-sale analytics.
 * Version:           1.0.0
 * Author:            Sujoy Sen
 * Author URI:        https://profiles.wordpress.org/sujoysen19/
 * Text Domain:       wc-qr-product-campaigns
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Tested up to:      6.7
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   9.4
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCQPC_VERSION', '1.0.0' );
define( 'WCQPC_PLUGIN_FILE', __FILE__ );
define( 'WCQPC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCQPC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Declare WooCommerce HPOS compatibility.
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// Require core classes.
require_once WCQPC_PLUGIN_DIR . 'includes/class-wcqpc-installer.php';
require_once WCQPC_PLUGIN_DIR . 'includes/class-wcqpc-db.php';
require_once WCQPC_PLUGIN_DIR . 'includes/class-wcqpc-router.php';
require_once WCQPC_PLUGIN_DIR . 'includes/class-wcqpc-attribution.php';
require_once WCQPC_PLUGIN_DIR . 'includes/class-wcqpc-admin.php';

register_activation_hook( __FILE__, array( 'WCQPC_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WCQPC_Installer', 'deactivate' ) );

/**
 * Check if WooCommerce is active before bootstrapping.
 */
function wcqpc_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'wcqpc_woocommerce_missing_notice' );
		return;
	}

	WCQPC_Router::init();
	WCQPC_Attribution::init();

	if ( is_admin() ) {
		WCQPC_Admin::init();
	}
}
add_action( 'plugins_loaded', 'wcqpc_init' );

/**
 * Admin notice if WooCommerce is not active.
 */
function wcqpc_woocommerce_missing_notice() {
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'QR Product Campaigns for WooCommerce requires WooCommerce to be installed and active.', 'wc-qr-product-campaigns' );
	echo '</p></div>';
}
