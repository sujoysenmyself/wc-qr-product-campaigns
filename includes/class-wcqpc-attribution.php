<?php
/**
 * Handles auto-applying coupons and saving HPOS-safe campaign attribution on WooCommerce orders.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCQPC_Attribution {

	public static function init() {
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'attach_campaign_to_order' ), 10, 2 );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_quick_add_to_cart' ) );
	}

	/**
	 * Handles 1-tap Add to Cart from micro-landing page with optional auto-coupon.
	 */
	public static function handle_quick_add_to_cart() {
		if ( ! isset( $_GET['wcqpc_atc'], $_GET['wcqpc_cid'], $_GET['_wpnonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wcqpc_atc_action' ) ) {
			return;
		}

		$product_id  = absint( wp_unslash( $_GET['wcqpc_atc'] ) );
		$campaign_id = absint( wp_unslash( $_GET['wcqpc_cid'] ) );
		$campaign    = WCQPC_DB::get_campaign_by_id( $campaign_id );

		if ( $product_id && WC()->cart ) {
			WC()->cart->add_to_cart( $product_id, 1 );

			if ( $campaign && ! empty( $campaign->coupon_code ) && ! WC()->cart->has_discount( $campaign->coupon_code ) ) {
				WC()->cart->apply_coupon( $campaign->coupon_code );
			}

			if ( ! headers_sent() ) {
				setcookie( 'wcqpc_campaign_id', (string) $campaign_id, time() + ( 7 * DAY_IN_SECONDS ), COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
			}

			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}
	}

	/**
	 * Saves campaign attribution metadata to the WooCommerce order (HPOS compatible).
	 */
	public static function attach_campaign_to_order( $order, $data ) {
		if ( empty( $_COOKIE['wcqpc_campaign_id'] ) ) {
			return;
		}

		$campaign_id = absint( wp_unslash( $_COOKIE['wcqpc_campaign_id'] ) );
		if ( $campaign_id > 0 ) {
			$order->update_meta_data( '_wcqpc_campaign_id', $campaign_id );
		}
	}
}
