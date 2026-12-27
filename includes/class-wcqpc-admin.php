<?php
/**
 * Admin UI: Product Edit Meta Box, Reports Dashboard, and AJAX handlers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCQPC_Admin {

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_product_metabox' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );

		add_action( 'wp_ajax_wcqpc_create_campaign', array( __CLASS__, 'ajax_create_campaign' ) );
		add_action( 'wp_ajax_wcqpc_delete_campaign', array( __CLASS__, 'ajax_delete_campaign' ) );
		add_action( 'wp_ajax_wcqpc_toggle_campaign', array( __CLASS__, 'ajax_toggle_campaign' ) );
	}

	public static function register_product_metabox() {
		add_meta_box(
			'wcqpc_product_campaigns',
			__( 'QR Product Campaigns', 'wc-qr-product-campaigns' ),
			array( __CLASS__, 'render_product_metabox' ),
			'product',
			'normal',
			'default'
		);
	}

	public static function register_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'QR Campaigns', 'wc-qr-product-campaigns' ),
			__( 'QR Campaigns', 'wc-qr-product-campaigns' ),
			'manage_woocommerce',
			'wcqpc-reports',
			array( __CLASS__, 'render_reports_page' )
		);
	}

	public static function enqueue_admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		if ( 'product' === $screen->id || 'woocommerce_page_wcqpc-reports' === $screen->id ) {
			wp_enqueue_style( 'wcqpc-admin-css', WCQPC_PLUGIN_URL . 'assets/css/admin.css', array(), WCQPC_VERSION );
			wp_enqueue_script( 'wcqpc-qrcode-js', WCQPC_PLUGIN_URL . 'assets/js/qrcode.min.js', array(), '1.0.0', true );
			wp_enqueue_script( 'wcqpc-admin-js', WCQPC_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'wcqpc-qrcode-js' ), WCQPC_VERSION, true );

			wp_localize_script(
				'wcqpc-admin-js',
				'wcqpcData',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'wcqpc_admin_nonce' ),
					'siteUrl' => home_url( '/qr/' ),
				)
			);
		}
	}

	public static function render_product_metabox( $post ) {
		$campaigns = WCQPC_DB::get_campaigns_by_product( $post->ID );
		$coupons   = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'posts_per_page' => 50,
				'post_status'    => 'publish',
			)
		);
		?>
		<div class="wcqpc-metabox-wrap" data-product-id="<?php echo esc_attr( $post->ID ); ?>">
			<p class="description">
				<?php esc_html_e( 'Create unique QR code campaigns for different physical placements (e.g., Shop Poster, Box Flyer). Each gets its own tracking URL, coupon, and downloadable labeled QR card.', 'wc-qr-product-campaigns' ); ?>
			</p>

			<div class="wcqpc-form-grid">
				<div>
					<label for="wcqpc_name"><?php esc_html_e( 'Campaign Name', 'wc-qr-product-campaigns' ); ?></label>
					<input type="text" id="wcqpc_name" placeholder="e.g. Shop Entrance Poster" class="widefat" />
				</div>
				<div>
					<label for="wcqpc_slug"><?php esc_html_e( 'Short URL Slug (/qr/...)', 'wc-qr-product-campaigns' ); ?></label>
					<input type="text" id="wcqpc_slug" placeholder="e.g. poster-10" class="widefat" />
				</div>
				<div>
					<label for="wcqpc_coupon"><?php esc_html_e( 'WooCommerce Coupon (Optional)', 'wc-qr-product-campaigns' ); ?></label>
					<select id="wcqpc_coupon" class="widefat">
						<option value=""><?php esc_html_e( '— No Coupon —', 'wc-qr-product-campaigns' ); ?></option>
						<?php foreach ( $coupons as $coupon ) : ?>
							<option value="<?php echo esc_attr( $coupon->post_title ); ?>"><?php echo esc_html( strtoupper( $coupon->post_title ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="wcqpc_expiry"><?php esc_html_e( 'Expiry Date (Optional)', 'wc-qr-product-campaigns' ); ?></label>
					<input type="date" id="wcqpc_expiry" class="widefat" />
				</div>
				<div class="wcqpc-col-span-2">
					<label for="wcqpc_fallback"><?php esc_html_e( 'Fallback URL (if expired or out of stock)', 'wc-qr-product-campaigns' ); ?></label>
					<input type="url" id="wcqpc_fallback" placeholder="<?php echo esc_attr( wc_get_page_permalink( 'shop' ) ); ?>" class="widefat" />
				</div>
			</div>

			<p>
				<button type="button" id="wcqpc_add_btn" class="button button-primary"><?php esc_html_e( '+ Add QR Campaign', 'wc-qr-product-campaigns' ); ?></button>
				<span id="wcqpc_notice" class="wcqpc-inline-notice"></span>
			</p>

			<table class="widefat striped wcqpc-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Campaign', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Tracking URL', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Coupon', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Expiry', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Status', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'wc-qr-product-campaigns' ); ?></th>
					</tr>
				</thead>
				<tbody id="wcqpc_campaign_rows">
					<?php if ( empty( $campaigns ) ) : ?>
						<tr class="wcqpc-empty-row"><td colspan="6"><?php esc_html_e( 'No QR campaigns created for this product yet.', 'wc-qr-product-campaigns' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $campaigns as $c ) : ?>
							<?php self::render_single_row( $c ); ?>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_single_row( $c ) {
		$url    = home_url( '/qr/' . $c->slug );
		$coupon = ! empty( $c->coupon_code ) ? strtoupper( $c->coupon_code ) : '—';
		$expiry = ! empty( $c->expiry_date ) ? gmdate( 'Y-m-d', strtotime( $c->expiry_date ) ) : __( 'Never', 'wc-qr-product-campaigns' );
		$label  = $c->campaign_name . ( ! empty( $c->coupon_code ) ? ' • Code: ' . strtoupper( $c->coupon_code ) : '' );
		?>
		<tr data-id="<?php echo esc_attr( $c->id ); ?>">
			<td><strong><?php echo esc_html( $c->campaign_name ); ?></strong></td>
			<td><a href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( '/qr/' . $c->slug ); ?></a></td>
			<td><?php echo esc_html( $coupon ); ?></td>
			<td><?php echo esc_html( $expiry ); ?></td>
			<td>
				<button type="button" class="button-link wcqpc-toggle-status" data-id="<?php echo esc_attr( $c->id ); ?>" data-status="<?php echo esc_attr( $c->status ); ?>">
					<span class="wcqpc-badge wcqpc-badge-<?php echo esc_attr( $c->status ); ?>"><?php echo esc_html( ucfirst( $c->status ) ); ?></span>
				</button>
			</td>
			<td>
				<button type="button" class="button button-small wcqpc-download-qr"
					data-url="<?php echo esc_attr( $url ); ?>"
					data-slug="<?php echo esc_attr( $c->slug ); ?>"
					data-label="<?php echo esc_attr( $label ); ?>">
					<?php esc_html_e( 'Download QR Card', 'wc-qr-product-campaigns' ); ?>
				</button>
				<button type="button" class="button button-small wcqpc-delete-btn" data-id="<?php echo esc_attr( $c->id ); ?>">
					<?php esc_html_e( 'Delete', 'wc-qr-product-campaigns' ); ?>
				</button>
			</td>
		</tr>
		<?php
	}

	public static function render_reports_page() {
		$rows = WCQPC_DB::get_all_campaigns_report();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'QR Product Campaigns — Performance Report', 'wc-qr-product-campaigns' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Track scans, completed WooCommerce orders, and attributed revenue per physical QR placement.', 'wc-qr-product-campaigns' ); ?>
			</p>

			<table class="widefat striped wcqpc-table" style="margin-top: 16px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Campaign Name', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Product', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Short URL', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Unique Scans', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Orders', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Revenue', 'wc-qr-product-campaigns' ); ?></th>
						<th><?php esc_html_e( 'Status', 'wc-qr-product-campaigns' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="7"><?php esc_html_e( 'No campaigns found. Edit any WooCommerce product to create your first QR campaign.', 'wc-qr-product-campaigns' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $r ) : ?>
							<?php $product = wc_get_product( $r->product_id ); ?>
							<tr>
								<td><strong><?php echo esc_html( $r->campaign_name ); ?></strong></td>
								<td><?php echo $product ? '<a href="' . esc_url( get_edit_post_link( $r->product_id ) ) . '">' . esc_html( $product->get_name() ) . '</a>' : '#' . esc_html( $r->product_id ); ?></td>
								<td><code>/qr/<?php echo esc_html( $r->slug ); ?></code></td>
								<td><?php echo esc_html( number_format_i18n( $r->total_scans ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( $r->total_orders ) ); ?></td>
								<td><strong><?php echo wp_kses_post( wc_price( $r->total_revenue ) ); ?></strong></td>
								<td><span class="wcqpc-badge wcqpc-badge-<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( ucfirst( $r->status ) ); ?></span></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function ajax_create_campaign() {
		check_ajax_referer( 'wcqpc_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-qr-product-campaigns' ) ) );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$name       = isset( $_POST['campaign_name'] ) ? sanitize_text_field( wp_unslash( $_POST['campaign_name'] ) ) : '';
		$slug       = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$coupon     = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
		$expiry     = isset( $_POST['expiry_date'] ) ? sanitize_text_field( wp_unslash( $_POST['expiry_date'] ) ) : '';
		$fallback   = isset( $_POST['fallback_url'] ) ? esc_url_raw( wp_unslash( $_POST['fallback_url'] ) ) : '';

		if ( ! $product_id || empty( $name ) || empty( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'Campaign name and short slug are required.', 'wc-qr-product-campaigns' ) ) );
		}

		if ( WCQPC_DB::get_campaign_by_slug( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'That short slug is already in use. Please choose a unique slug.', 'wc-qr-product-campaigns' ) ) );
		}

		$id = WCQPC_DB::insert_campaign(
			array(
				'product_id'    => $product_id,
				'campaign_name' => $name,
				'slug'          => $slug,
				'coupon_code'   => $coupon,
				'expiry_date'   => $expiry ? $expiry . ' 23:59:59' : null,
				'fallback_url'  => $fallback,
				'status'        => 'active',
			)
		);

		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Failed to save campaign.', 'wc-qr-product-campaigns' ) ) );
		}

		$campaign = WCQPC_DB::get_campaign_by_id( $id );
		ob_start();
		self::render_single_row( $campaign );
		$row_html = ob_get_clean();

		wp_send_json_success( array( 'row_html' => $row_html ) );
	}

	public static function ajax_delete_campaign() {
		check_ajax_referer( 'wcqpc_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-qr-product-campaigns' ) ) );
		}

		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( $id && WCQPC_DB::delete_campaign( $id ) ) {
			wp_send_json_success();
		}
		wp_send_json_error();
	}

	public static function ajax_toggle_campaign() {
		check_ajax_referer( 'wcqpc_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-qr-product-campaigns' ) ) );
		}

		$id     = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'paused';
		$next   = ( 'active' === $status ) ? 'paused' : 'active';

		if ( $id ) {
			WCQPC_DB::toggle_status( $id, $next );
			wp_send_json_success( array( 'status' => $next ) );
		}
		wp_send_json_error();
	}
}
