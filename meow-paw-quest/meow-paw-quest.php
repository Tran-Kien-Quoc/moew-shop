<?php
/**
 * Plugin Name: Meow Paw Quest - Trò Chơi Mèo Đổi Voucher
 * Plugin URI:  https://example.com/meow-paw-quest
 * Description: Trò chơi chibi chăm sóc mèo hằng ngày cho WordPress & WooCommerce. Làm 6 nhiệm vụ nhận EXP & Paw Points, tăng cấp danh hiệu (Người nuôi mèo → Con siêu sen → Hoàng thượng yêu con sen), chuỗi Streak ngày truy cập, và đổi mã giảm giá 15%, 20%, 30% lưu trữ riêng bằng MySQL.
 * Version:     1.2.2
 * Author:      Meow Paw Quest Studio
 * Text Domain: meow-paw-quest
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 9.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPQ_VERSION' ) ) {
	define( 'MPQ_VERSION', '1.2.2' );
}
if ( ! defined( 'MPQ_PLUGIN_FILE' ) ) {
	define( 'MPQ_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'MPQ_PLUGIN_DIR' ) ) {
	define( 'MPQ_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'MPQ_PLUGIN_URL' ) ) {
	define( 'MPQ_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

// Declare WooCommerce High-Performance Order Storage (HPOS) compatibility cleanly.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MPQ_PLUGIN_FILE, true );
		}
	}
);

// Load isolated plugin classes safely.
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-config.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-database.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-points-store.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-level-store.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-streak-store.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-quest-store.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-activity-log.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-voucher-store.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-auth.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-ajax.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-frontend.php';
require_once MPQ_PLUGIN_DIR . 'includes/class-mpq-admin.php';

// Activation hook: create all 7 isolated MySQL tables & register WooCommerce endpoint.
register_activation_hook(
	MPQ_PLUGIN_FILE,
	function () {
		MPQ_Database::install();
		MPQ_Frontend::register_wc_endpoint();
		flush_rewrite_rules( false );
	}
);

// Deactivation hook: cleanly flush rewrite rules without deleting customer data.
register_deactivation_hook(
	MPQ_PLUGIN_FILE,
	function () {
		flush_rewrite_rules( false );
	}
);

// Initialize plugin modules cleanly after plugins load.
add_action(
	'plugins_loaded',
	function () {
		MPQ_Database::maybe_upgrade();
		MPQ_Auth::init();
		MPQ_Ajax::init();
		MPQ_Frontend::init();
		if ( is_admin() ) {
			MPQ_Admin::init();
		}
	}
);
