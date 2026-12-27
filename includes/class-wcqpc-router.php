<?php
/**
 * Handles dynamic short URL routing (/qr/{slug}) and mobile micro-landing page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCQPC_Router {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_qr_request' ) );
	}

	public static function register_rewrite_rules() {
		add_rewrite_rule( '^qr/([^/]+)/?$', 'index.php?wcqpc_slug=$matches[1]', 'top' );
	}

	public static function register_query_vars( $vars ) {
		$vars[] = 'wcqpc_slug';
		return $vars;
	}

	public static function handle_qr_request() {
		$slug = get_query_var( 'wcqpc_slug' );
		if ( empty( $slug ) ) {
			return;
		}

		$campaign = WCQPC_DB::get_campaign_by_slug( sanitize_title( $slug ) );
		if ( ! $campaign ) {
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}

		// Log scan (deduplicated).
		WCQPC_DB::log_scan( $campaign->id );

		// Set attribution cookie (7 days).
		if ( ! headers_sent() ) {
			setcookie( 'wcqpc_campaign_id', (string) absint( $campaign->id ), time() + ( 7 * DAY_IN_SECONDS ), COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		}

		// Check paused, expired, or out-of-stock fallback.
		$is_expired = ( ! empty( $campaign->expiry_date ) && strtotime( $campaign->expiry_date ) < current_time( 'timestamp' ) );
		$product    = wc_get_product( $campaign->product_id );
		$is_oos     = ( ! $product || ! $product->is_in_stock() );

		if ( 'active' !== $campaign->status || $is_expired || $is_oos ) {
			$fallback = ! empty( $campaign->fallback_url ) ? $campaign->fallback_url : wc_get_page_permalink( 'shop' );
			wp_safe_redirect( $fallback );
			exit;
		}

		// Render lightweight mobile micro-landing page.
		include WCQPC_PLUGIN_DIR . 'templates/micro-landing.php';
		exit;
	}
}
