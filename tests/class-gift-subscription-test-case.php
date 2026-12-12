<?php

if ( ! class_exists( 'WC_Order' ) ) {
	class WC_Order {
		private $id;
		private $customer_id = 0;
		private $parent_id = 0;
		private $meta_data   = array();
		private $total       = 0;
		private $payment_method = '';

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

		public function set_parent_id( $parent_id ) {
			$this->parent_id = absint( $parent_id );
		}

		public function get_parent_id() {
			return $this->parent_id;
		}

		public function update_meta_data( $key, $value ) {
			$this->meta_data[ $key ] = $value;
		}

		public function delete_meta_data( $key ) {
			unset( $this->meta_data[ $key ] );
		}

		public function get_meta( $key, $single = true ) {
			return isset( $this->meta_data[ $key ] ) ? $this->meta_data[ $key ] : '';
		}

		public function meta_exists( $key ) {
			return isset( $this->meta_data[ $key ] );
		}

		public function get_total() {
			return $this->total;
		}

		public function get_currency() {
			return 'USD';
		}

		public function set_payment_method( $payment_method ) {
			$this->payment_method = (string) $payment_method;
		}

		public function get_payment_method() {
			return $this->payment_method;
		}

		public function get_payment_method_title() {
			return $this->payment_method ? 'Credit Card' : '';
		}

		public function get_checkout_payment_url() {
			return '/checkout/order-pay/' . $this->id . '/?pay_for_order=true';
		}

		public function get_items() {
			return array();
		}

		public function get_total_tax() {
			return 0;
		}

		public function get_shipping_total() {
			return 0;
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

		public static function all() {
			return self::$orders;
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

if ( ! function_exists( 'wc_get_orders' ) ) {
	function wc_get_orders( $args ) {
		$orders = Gift_Subscription_Test_Order_Store::all();
		if ( isset( $args['customer_id'] ) ) {
			$orders = array_filter(
				$orders,
				static function ( $order ) use ( $args ) {
					return (int) $args['customer_id'] === (int) $order->get_customer_id();
				}
			);
		}

		if ( ! empty( $args['meta_query'] ) ) {
			foreach ( $args['meta_query'] as $condition ) {
				if ( ! is_array( $condition ) ) {
					continue;
				}

				$orders = array_filter(
					$orders,
					static function ( $order ) use ( $condition ) {
						$meta_value = (string) $order->get_meta( $condition['key'], true );
						$value      = isset( $condition['value'] ) ? (string) $condition['value'] : '';
						$compare    = isset( $condition['compare'] ) ? $condition['compare'] : '=';

						if ( 'EXISTS' === $compare ) {
							return $order->meta_exists( $condition['key'] );
						}

						if ( '!=' === $compare ) {
							return $order->meta_exists( $condition['key'] ) && $value !== $meta_value;
						}

						return $value === $meta_value;
					}
				);
			}
		}

		$ids = array_map(
			static function ( $order ) {
				return $order->get_id();
			},
			array_values( $orders )
		);
		if ( ! empty( $args['paginate'] ) ) {
			$limit = max( 1, (int) $args['limit'] );
			$page  = max( 1, (int) $args['page'] );
			return (object) array(
				'orders'        => array_slice( $ids, ( $page - 1 ) * $limit, $limit ),
				'total'         => count( $ids ),
				'max_num_pages' => (int) ceil( count( $ids ) / $limit ),
			);
		}

		return 'ids' === $args['return'] ? $ids : array_values( $orders );
	}
}

if ( ! function_exists( 'wps_sfw_get_meta_data' ) ) {
	function wps_sfw_get_meta_data( $order_id, $key, $single = true ) {
		$order = wc_get_order( $order_id );
		return $order ? $order->get_meta( $key, $single ) : '';
	}
}

if ( ! function_exists( 'wps_sfw_check_valid_subscription' ) ) {
	function wps_sfw_check_valid_subscription( $subscription_id ) {
		$order = wc_get_order( $subscription_id );
		return $order && ! $order->get_meta( '_test_invalid_subscription', true );
	}
}

if ( ! function_exists( 'wc_price' ) ) {
	function wc_price( $price, $args = array() ) {
		return (string) $price;
	}
}

if ( ! function_exists( 'wc_get_page_permalink' ) ) {
	function wc_get_page_permalink( $page ) {
		return '/my-account/';
	}
}

if ( ! function_exists( 'wc_get_endpoint_url' ) ) {
	function wc_get_endpoint_url( $endpoint, $value = '', $permalink = '' ) {
		return rtrim( $permalink, '/' ) . '/' . $endpoint . ( $value ? '/' . $value : '' ) . '/';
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
		delete_option( Mindello_Gift_Subscriptions::OPTION_REWRITE_VERSION );
		delete_option( Mindello_Gift_Subscriptions::OPTION_DB_VERSION );
		delete_option( 'mgs_allowed_roles' );
		delete_option( 'mgs_rewrite_version' );
		remove_role( 'customer' );
		parent::tear_down();
	}
}
