<?php
/**
 * Handles plugin activation, custom DB tables, and rewrite rules.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCQPC_Installer {

	public static function activate() {
		self::create_tables();
		WCQPC_Router::register_rewrite_rules();
		flush_rewrite_rules();
		update_option( 'wcqpc_db_version', WCQPC_VERSION );
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public static function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$campaigns_table = $wpdb->prefix . 'wcqpc_campaigns';
		$scans_table     = $wpdb->prefix . 'wcqpc_scans';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql_campaigns = "CREATE TABLE {$campaigns_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			campaign_name varchar(191) NOT NULL,
			slug varchar(100) NOT NULL,
			coupon_code varchar(100) DEFAULT '',
			expiry_date datetime DEFAULT NULL,
			fallback_url text DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY product_id (product_id),
			KEY status (status)
		) {$charset_collate};";

		$sql_scans = "CREATE TABLE {$scans_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_id bigint(20) unsigned NOT NULL,
			visitor_hash varchar(64) NOT NULL,
			user_agent varchar(255) DEFAULT '',
			device_type varchar(20) DEFAULT 'mobile',
			scanned_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY campaign_id (campaign_id),
			KEY visitor_lookup (campaign_id, visitor_hash, scanned_at)
		) {$charset_collate};";

		dbDelta( $sql_campaigns );
		dbDelta( $sql_scans );
	}
}
