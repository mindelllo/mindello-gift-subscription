<?php

if ( ! class_exists( 'WC_Order' ) ) {
	class WC_Order {
		private $id;
		private $customer_id = 0;
		private $meta_data   = array();

		public function __construct( $id ) {
			$this->id = $id;
		}

		public function get_id() {
			return $this->id;
		}

		public function set_customer_id( $customer_id ) {
			$this->customer_id = absint( $customer_id );
		}

		public function get_customer_id() {
			return $this->customer_id;
		}

		public function update_meta_data( $key, $value ) {
			$this->meta_data[ $key ] = $value;
		}

		public function get_meta( $key, $single = true ) {
			return isset( $this->meta_data[ $key ] ) ? $this->meta_data[ $key ] : '';
		}

		public function save() {
			return $this->id;
		}
	}
}

if ( ! class_exists( 'Gift_Subscription_Test_Order_Store' ) ) {
	class Gift_Subscription_Test_Order_Store {
		private static $orders = array();
		private static $next_id = 1;

		public static function create() {
			$order_id = self::$next_id++;
			$order    = new WC_Order( $order_id );
			self::$orders[ $order_id ] = $order;

			return $order;
		}

		public static function get( $order_id ) {
			return isset( self::$orders[ $order_id ] ) ? self::$orders[ $order_id ] : false;
		}

		public static function reset() {
			self::$orders = array();
			self::$next_id = 1;
		}
	}
}

if ( ! function_exists( 'wc_get_order' ) ) {
	function wc_get_order( $order_id ) {
		return Gift_Subscription_Test_Order_Store::get( absint( $order_id ) );
	}
}

if ( ! function_exists( 'wc_create_order' ) ) {
	function wc_create_order() {
		return Gift_Subscription_Test_Order_Store::create();
	}
}

abstract class Gift_Subscription_Test_Case extends WP_UnitTestCase {
	/** @var Mindello_Gift_Subscription_Settings */
	protected $settings;

	/** @var Mindello_Gift_Subscription_Checkout */
	protected $checkout;

	/** @var Mindello_Gift_Subscription_Lifecycle */
	protected $lifecycle;

	/** @var Mindello_Gift_Subscription_Account */
	protected $account;

	public function set_up() {
		parent::set_up();
		Gift_Subscription_Test_Order_Store::reset();
		add_role( 'customer', 'Customer', array( 'read' => true ) );
		$this->settings  = new Mindello_Gift_Subscription_Settings();
		$this->checkout  = new Mindello_Gift_Subscription_Checkout( $this->settings );
		$this->lifecycle = new Mindello_Gift_Subscription_Lifecycle( $this->settings );
		$this->account   = new Mindello_Gift_Subscription_Account();
		update_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES, array( 'customer' ) );
	}

	public function tear_down() {
		delete_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES );
		remove_role( 'customer' );
		parent::tear_down();
	}
}
