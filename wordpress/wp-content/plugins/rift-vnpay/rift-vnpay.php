<?php
/**
 * Plugin Name: RIFT VNPAY Sandbox
 * Description: VNPAY Sandbox 2.1.0 cho trang thanh toán WooCommerce cổ điển của RIFT.
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 */

defined( 'ABSPATH' ) || exit;

add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	require_once __DIR__ . '/class-rift-vnpay-gateway.php';
	add_filter( 'woocommerce_payment_gateways', static function ( $gateways ) {
		$gateways[] = RIFT_VNPAY_Gateway::class;
		return $gateways;
	} );
} );
