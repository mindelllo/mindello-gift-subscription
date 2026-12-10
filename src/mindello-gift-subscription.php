<?php
/**
 * Plugin Name: Mindello - Gift Subscriptions
 * Description: Permite que perfis autorizados comprem assinaturas para outros usuários usando Subscriptions for WooCommerce.
 * Version: 1.0.0
 * Author: Mindello
 * License: GPL-3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: mindello-gift-subscription
 * Domain Path: /languages
 * Requires Plugins: woocommerce, subscriptions-for-woocommerce
 * Requires at least: 6.7
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MGS_VERSION', '1.0.0' );
define( 'MGS_PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-gift-subscription-settings.php';
require_once __DIR__ . '/includes/class-gift-subscription-checkout.php';
require_once __DIR__ . '/includes/class-gift-subscription-lifecycle.php';
require_once __DIR__ . '/includes/class-gift-subscription-account.php';
require_once __DIR__ . '/includes/class-gift-subscriptions.php';

function mgs_load_textdomain() {
	load_plugin_textdomain( 'mindello-gift-subscription', false, dirname( plugin_basename( MGS_PLUGIN_FILE ) ) . '/languages' );
}

register_activation_hook( MGS_PLUGIN_FILE, array( 'Mindello_Gift_Subscriptions', 'activate' ) );

add_action( 'plugins_loaded', array( 'Mindello_Gift_Subscriptions', 'bootstrap' ) );
add_action( 'init', 'mgs_load_textdomain' );
