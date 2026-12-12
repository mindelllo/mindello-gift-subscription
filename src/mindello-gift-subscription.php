<?php
/**
 * Plugin Name: Mindello - Gift Subscriptions
 * Plugin URI: https://github.com/mindelllo/mindello-gift-subscription
 * Description: Allows authorized user roles to purchase subscriptions for other existing users with Subscriptions for WooCommerce.
 * Version: 1.0.0
 * Author: Mindello
 * Author URI: https://github.com/mindelllo
 * License: GPL-3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: mindello-gift-subscription
 * Requires Plugins: woocommerce, subscriptions-for-woocommerce
 * Requires at least: 6.7
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MGWS_VERSION', '1.0.0' );
define( 'MGWS_PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-gift-subscription-settings.php';
require_once __DIR__ . '/includes/class-gift-subscription-migrator.php';
require_once __DIR__ . '/includes/class-gift-subscription-checkout.php';
require_once __DIR__ . '/includes/class-gift-subscription-lifecycle.php';
require_once __DIR__ . '/includes/class-gift-subscription-account.php';
require_once __DIR__ . '/includes/class-gift-subscriptions.php';

register_activation_hook( MGWS_PLUGIN_FILE, array( 'Mindello_Gift_Subscriptions', 'activate' ) );
register_deactivation_hook( MGWS_PLUGIN_FILE, array( 'Mindello_Gift_Subscriptions', 'deactivate' ) );

add_action( 'before_woocommerce_init', array( 'Mindello_Gift_Subscriptions', 'declare_hpos_compatibility' ) );
add_action( 'plugins_loaded', array( 'Mindello_Gift_Subscriptions', 'bootstrap' ) );
