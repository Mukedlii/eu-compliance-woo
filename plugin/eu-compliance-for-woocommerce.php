<?php
/**
 * Plugin Name:       EU Compliance for WooCommerce
 * Plugin URI:        https://eu-compliance-woo.vercel.app/
 * Description:       EU shop display tools for WooCommerce: a withdrawal button with a two-step form and dated email confirmation, a legal-guarantee badge, Omnibus 30-day lowest-price display, and GPSR product-safety information fields.
 * Version:           1.0.0
 * Author:            Mukedlii
 * Author URI:        https://eu-compliance-woo.vercel.app/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eu-compliance-for-woocommerce
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:      9.0
 *
 * @package EU_Compliance_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EUCW_VERSION', '1.0.0' );
define( 'EUCW_PLUGIN_FILE', __FILE__ );
define( 'EUCW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EUCW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once EUCW_PLUGIN_DIR . 'includes/functions.php';
require_once EUCW_PLUGIN_DIR . 'includes/class-eucw-withdrawal.php';
require_once EUCW_PLUGIN_DIR . 'includes/class-eucw-product.php';
require_once EUCW_PLUGIN_DIR . 'includes/class-eucw-admin.php';

/**
 * Whether WooCommerce is active.
 *
 * @return bool
 */
function eucw_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Admin notice when WooCommerce is missing.
 */
function eucw_missing_woocommerce_notice() {
	if ( eucw_woocommerce_active() ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'EU Compliance for WooCommerce needs WooCommerce to be installed and active. The withdrawal form shortcode still works, but product features stay off until WooCommerce is active.', 'eu-compliance-for-woocommerce' );
	echo '</p></div>';
}
add_action( 'admin_notices', 'eucw_missing_woocommerce_notice' );

/**
 * Boot the plugin parts.
 */
function eucw_init() {
	EUCW_Withdrawal::init();
	EUCW_Product::init();
	if ( is_admin() ) {
		EUCW_Admin::init();
	}
}
add_action( 'plugins_loaded', 'eucw_init' );

/**
 * Front-end styles.
 */
function eucw_enqueue_assets() {
	wp_enqueue_style(
		'eucw-frontend',
		EUCW_PLUGIN_URL . 'assets/eucw.css',
		array(),
		EUCW_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'eucw_enqueue_assets' );
