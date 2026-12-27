<?php
/**
 * Database CRUD and analytics queries for QR campaigns.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCQPC_DB {

	public static function campaigns_table() {
		global $wpdb;
		return $wpdb->prefix . 'wcqpc_campaigns';
	}

	public static function scans_table() {
		global $wpdb;
		return $wpdb->prefix . 'wcqpc_scans';
	}

	public static function get_campaigns_by_product( $product_id ) {
		global $wpdb;
		$table = self::campaigns_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE product_id = %d ORDER BY id DESC", $product_id )
		);
	}

	public static function get_campaign_by_slug( $slug ) {
		global $wpdb;
		$table = self::campaigns_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s LIMIT 1", $slug )
		);
	}

	public static function get_campaign_by_id( $id ) {
		global $wpdb;
		$table = self::campaigns_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id )
		);
	}

	public static function insert_campaign( $data ) {
		global $wpdb;
		$table = self::campaigns_table();

		$inserted = $wpdb->insert(
			$table,
			array(
				'product_id'    => absint( $data['product_id'] ),
				'campaign_name' => sanitize_text_field( $data['campaign_name'] ),
				'slug'          => sanitize_title( $data['slug'] ),
				'coupon_code'   => sanitize_text_field( $data['coupon_code'] ),
				'expiry_date'   => ! empty( $data['expiry_date'] ) ? sanitize_text_field( $data['expiry_date'] ) : null,
				'fallback_url'  => ! empty( $data['fallback_url'] ) ? esc_url_raw( $data['fallback_url'] ) : '',
				'status'        => in_array( $data['status'], array( 'active', 'paused' ), true ) ? $data['status'] : 'active',
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $inserted ? $wpdb->insert_id : false;
	}

	public static function delete_campaign( $id ) {
		global $wpdb;
		$id = absint( $id );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( self::scans_table(), array( 'campaign_id' => $id ), array( '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->delete( self::campaigns_table(), array( 'id' => $id ), array( '%d' ) );
	}

	public static function toggle_status( $id, $status ) {
		global $wpdb;
		$status = in_array( $status, array( 'active', 'paused' ), true ) ? $status : 'paused';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->update(
			self::campaigns_table(),
			array( 'status' => $status ),
			array( 'id' => absint( $id ) ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Log a scan with privacy-friendly hashed visitor ID and 30-minute deduplication.
	 */
	public static function log_scan( $campaign_id ) {
		global $wpdb;
		$scans_table = self::scans_table();
		$ip          = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ua          = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( substr( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ), 0, 250 ) ) : '';
		$hash        = hash( 'sha256', $ip . '|' . $ua . '|' . wp_salt( 'auth' ) );
		$device      = wp_is_mobile() ? 'mobile' : 'desktop';

		// Skip duplicate scan within 30 minutes.
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( 30 * MINUTE_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$recent = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$scans_table} WHERE campaign_id = %d AND visitor_hash = %s AND scanned_at >= %s LIMIT 1",
				$campaign_id,
				$hash,
				$cutoff
			)
		);

		if ( $recent ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$scans_table,
			array(
				'campaign_id'  => absint( $campaign_id ),
				'visitor_hash' => $hash,
				'user_agent'   => $ua,
				'device_type'  => $device,
				'scanned_at'   => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);

		return true;
	}

	/**
	 * Get all campaigns with aggregated scan counts and HPOS-compatible WooCommerce order revenue.
	 */
	public static function get_all_campaigns_report() {
		global $wpdb;
		$campaigns_table = self::campaigns_table();
		$scans_table     = self::scans_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$campaigns = $wpdb->get_results(
			"SELECT c.*, COUNT(s.id) AS total_scans
			 FROM {$campaigns_table} c
			 LEFT JOIN {$scans_table} s ON s.campaign_id = c.id
			 GROUP BY c.id
			 ORDER BY c.id DESC"
		);

		if ( empty( $campaigns ) ) {
			return array();
		}

		// Fetch HPOS-safe attributed orders.
		foreach ( $campaigns as $campaign ) {
			$orders = wc_get_orders(
				array(
					'limit'      => -1,
					'status'     => array( 'wc-processing', 'wc-completed' ),
					'meta_query' => array(
						array(
							'key'   => '_wcqpc_campaign_id',
							'value' => $campaign->id,
						),
					),
				)
			);

			$order_count = 0;
			$revenue     = 0.0;

			foreach ( $orders as $order ) {
				$order_count++;
				$revenue += (float) $order->get_total();
			}

			$campaign->total_orders = $order_count;
			$campaign->total_revenue = $revenue;
		}

		return $campaigns;
	}
}
