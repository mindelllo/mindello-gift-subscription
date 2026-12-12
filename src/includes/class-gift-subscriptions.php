<?php
/**
 * Gift subscription integration bootstrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mindello_Gift_Subscriptions {
	const OPTION_ALLOWED_ROLES = 'mgws_allowed_roles';
	const OPTION_REWRITE_VERSION = 'mgws_rewrite_version';
	const OPTION_DB_VERSION = 'mgws_db_version';
	const ORDER_RECIPIENT_META = '_mgws_recipient_user_id';
	const SUBSCRIPTION_PURCHASER_META = '_mgws_purchaser_user_id';
	const SUBSCRIPTION_BENEFICIARY_META = '_mgws_beneficiary_user_id';
	const BLOCK_CHECKOUT_FIELD_ID = 'mindello-gift-subscription/recipient-email';
	const ACCOUNT_ENDPOINT = 'mgws-gift-subscriptions';
	const ACCOUNT_PAGE_QUERY_VAR = 'mgws_gift_page';
	const REWRITE_VERSION = '1';

	/**
	 * Register plugin integrations.
	 *
	 * @return void
	 */
	public static function bootstrap() {
		$plugin    = new self();
		$migrator  = new Mindello_Gift_Subscription_Migrator();
		$settings  = new Mindello_Gift_Subscription_Settings();
		$checkout  = new Mindello_Gift_Subscription_Checkout( $settings );
		$lifecycle = new Mindello_Gift_Subscription_Lifecycle( $settings );
		$account   = new Mindello_Gift_Subscription_Account();

		$migrator->migrate_options();

		add_action( 'admin_menu', array( $settings, 'add_settings_page' ) );
		add_action( 'admin_init', array( $settings, 'register_settings' ) );
		add_action( 'admin_notices', array( $plugin, 'dependency_notice' ) );

		if ( ! $plugin->dependencies_are_available() ) {
			return;
		}

		add_action( 'init', array( $migrator, 'maybe_migrate' ), 20 );

		add_action( 'woocommerce_after_order_notes', array( $checkout, 'render_checkout_field' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $checkout, 'validate_checkout_field' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $checkout, 'save_order_recipient' ), 10, 2 );
		add_action( 'wp_loaded', array( $checkout, 'register_block_checkout_field' ), 20 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $checkout, 'save_block_checkout_recipient' ) );
		add_action( 'wps_sfw_after_created_subscription', array( $lifecycle, 'assign_subscription' ), 10, 2 );
		add_action( 'wps_sfw_renewal_order_creation', array( $lifecycle, 'assign_renewal_order_to_purchaser' ), 10, 2 );
		add_action( 'init', array( $account, 'register_account_endpoint' ) );
		add_filter( 'query_vars', array( $account, 'add_public_query_vars' ) );
		add_filter( 'woocommerce_get_query_vars', array( $account, 'add_account_query_var' ) );
		add_filter( 'woocommerce_account_menu_items', array( $account, 'add_account_menu_item' ), 20 );
		add_action( 'woocommerce_account_' . self::ACCOUNT_ENDPOINT . '_endpoint', array( $account, 'render_gift_subscriptions_endpoint' ) );
		add_action( 'template_redirect', array( $account, 'redirect_native_gift_subscription_details' ) );
		add_action( 'wp_loaded', array( $account, 'protect_gift_payment_method' ), 19 );
		add_action( 'init', array( $account, 'handle_gift_subscription_cancellation' ), 98 );
		add_action( 'wps_sfw_after_subscription_details', array( $account, 'render_subscription_parties' ) );
	}

	/**
	 * Flush rewrite rules after registering the account endpoint.
	 *
	 * @return void
	 */
	public static function activate() {
		add_rewrite_endpoint( self::ACCOUNT_ENDPOINT, EP_PAGES );
		flush_rewrite_rules();
		update_option( self::OPTION_REWRITE_VERSION, self::REWRITE_VERSION );
	}

	/**
	 * Flush rewrite rules on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
	 *
	 * @return void
	 */
	public static function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MGWS_PLUGIN_FILE, true );
		}
	}

	/**
	 * Check dependencies required by this integration.
	 *
	 * @return bool
	 */
	public function dependencies_are_available() {
		return class_exists( 'WooCommerce' )
			&& function_exists( 'wps_sfw_is_cart_has_subscription_product' )
			&& function_exists( 'wps_sfw_update_meta_data' );
	}

	/**
	 * Display a notice when a required plugin is unavailable.
	 *
	 * @return void
	 */
	public function dependency_notice() {
		if ( $this->dependencies_are_available() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Mindello - Gift Subscriptions requires WooCommerce and Subscriptions for WooCommerce to be active.', 'mindello-gift-subscription' )
		);
	}
}
