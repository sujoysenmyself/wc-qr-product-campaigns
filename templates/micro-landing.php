<?php
/**
 * Lightweight, theme-bypassed mobile micro-landing page for QR scans.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$atc_url = wp_nonce_url(
	add_query_arg(
		array(
			'wcqpc_atc' => $product->get_id(),
			'wcqpc_cid' => $campaign->id,
		),
		home_url( '/' )
	),
	'wcqpc_atc_action'
);
$image_url = wp_get_attachment_image_url( $product->get_image_id(), 'medium' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo esc_html( $product->get_name() ); ?> — <?php echo esc_html( $campaign->campaign_name ); ?></title>
	<style>
		body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f6f8; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; box-sizing: border-box; color: #1d2327; }
		.card { background: #fff; max-width: 400px; width: 100%; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden; text-align: center; padding: 24px; box-sizing: border-box; }
		.badge { display: inline-block; background: #e6f4ea; color: #137333; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 999px; margin-bottom: 14px; }
		img { max-width: 100%; height: auto; border-radius: 12px; margin-bottom: 16px; }
		h1 { font-size: 20px; margin: 0 0 8px; }
		.price { font-size: 22px; font-weight: 700; color: #111; margin-bottom: 12px; }
		.coupon { background: #fff8e1; border: 1px dashed #f59e0b; padding: 8px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 18px; color: #92400e; }
		.btn { display: block; width: 100%; background: #2271b1; color: #fff; text-decoration: none; font-weight: 600; padding: 14px; border-radius: 10px; box-sizing: border-box; font-size: 16px; }
		.btn:hover { background: #135e96; }
		.footer { margin-top: 14px; font-size: 12px; color: #646970; }
	</style>
</head>
<body>
	<div class="card">
		<div class="badge"><?php echo esc_html( $campaign->campaign_name ); ?></div>
		<?php if ( $image_url ) : ?>
			<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>">
		<?php endif; ?>
		<h1><?php echo esc_html( $product->get_name() ); ?></h1>
		<div class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>

		<?php if ( ! empty( $campaign->coupon_code ) ) : ?>
			<div class="coupon">
				<?php
				/* translators: %s: coupon code */
				printf( esc_html__( 'Coupon %s will be auto-applied at checkout!', 'wc-qr-product-campaigns' ), '<strong>' . esc_html( strtoupper( $campaign->coupon_code ) ) . '</strong>' );
				?>
			</div>
		<?php endif; ?>

		<a href="<?php echo esc_url( $atc_url ); ?>" class="btn"><?php esc_html_e( 'Claim Offer & Checkout', 'wc-qr-product-campaigns' ); ?></a>
		<div class="footer">
			<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" style="color:#646970;"><?php esc_html_e( 'View Full Product Details', 'wc-qr-product-campaigns' ); ?></a>
		</div>
	</div>
</body>
</html>
