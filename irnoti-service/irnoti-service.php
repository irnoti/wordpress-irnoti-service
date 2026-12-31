<?php
/**
 * Plugin Name:       IRNoti Service
 * Description:       پیامک، ربات (بله/تلگرام) با همگام‌سازی محصولات ووکامرس، ایمیل، ویجت سایت، سئو و محتوای هوش مصنوعی، اتصال به رتبهٔ سایت و VoIP/سافت‌فون IRNoti روی وردپرس.
 * Version:           1.3.0
 * Requires at least: 6.3
 * Requires PHP:      8.0
 * Author:            IRNoti
 * License:           GPL-2.0-or-later
 * Text Domain:       irnoti-service
 */

defined( 'ABSPATH' ) || exit;

define( 'IRNOTI_VERSION', '1.3.0' );
define( 'IRNOTI_FILE', __FILE__ );
define( 'IRNOTI_DIR', plugin_dir_path( __FILE__ ) );
define( 'IRNOTI_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'settings', 'api-client', 'jalali', 'mobile', 'otp', 'sms', 'sms-rules', 'order', 'bulk', 'stock-notify', 'forms', 'email', 'bot-sync', 'bot-orders', 'voip', 'webhooks', 'auth', 'widget', 'account', 'health', 'seo', 'ai', 'rank', 'promo', 'admin-sms', 'admin-seo', 'admin' ) as $irnoti_part ) {
	require_once IRNOTI_DIR . 'includes/class-irnoti-' . $irnoti_part . '.php';
}

add_action( 'plugins_loaded', static function () {
	IRNoti_SMS::init();
	IRNoti_Email::init();
	IRNoti_Bot_Sync::init();
	IRNoti_VoIP::init();
	IRNoti_Webhooks::init();
	IRNoti_Bot_Orders::init();
	IRNoti_Auth::init();
	IRNoti_Order::init();
	IRNoti_Bulk::init();
	IRNoti_Stock_Notify::init();
	IRNoti_Forms::init();
	IRNoti_Widget::init();
	IRNoti_Account::init();
	IRNoti_SEO::init();
	IRNoti_Rank::init();
	if ( is_admin() ) {
		IRNoti_Admin_SMS::init();
		IRNoti_Admin_SEO::init();
		IRNoti_Promo::init();
		IRNoti_Admin::init();
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( array $links ): array {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=irnoti' ) ) . '">' . esc_html__( 'تنظیمات', 'irnoti-service' ) . '</a>' );
	$links[] = '<a style="color:#FF3300;font-weight:600" href="' . esc_url( IRNoti_Promo::url( IRNoti_API::configured(), 'plugins-list' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'یک ماه رایگان', 'irnoti-service' ) . '</a>';
	$links[] = '<a href="' . esc_url( 'https://irnoti.com/?utm_source=wp-plugin&utm_medium=plugins-list' ) . '" target="_blank" rel="noopener">' . esc_html__( 'سایت IRNoti', 'irnoti-service' ) . '</a>';
	return $links;
} );

register_deactivation_hook( __FILE__, static function () {
	wp_clear_scheduled_hook( 'irnoti_pull_orders' );
	wp_clear_scheduled_hook( 'irnoti_low_balance' );
	wp_clear_scheduled_hook( IRNoti_Rank::CRON );
	wp_clear_scheduled_hook( IRNoti_Bulk::CRON );
} );

add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', IRNOTI_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', IRNOTI_FILE, true );
	}
} );
