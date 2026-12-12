<?php
/**
 * Gift subscription checkout and recipient validation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mindello_Gift_Subscription_Checkout {
	/**
	 * Settings service used to check purchaser permissions.
	 *
	 * @var Mindello_Gift_Subscription_Settings
	 */
	private $settings;

	/**
	 * @param Mindello_Gift_Subscription_Settings|null $settings Settings service.
	 */
	public function __construct( $settings = null ) {
		$this->settings = $settings ? $settings : new Mindello_Gift_Subscription_Settings();
	}

	/**
	 * Check whether the current cart contains a subscription product.
	 *
	 * @return bool
	 */
	private function cart_has_subscription() {
		return function_exists( 'wps_sfw_is_cart_has_subscription_product' )
			&& wps_sfw_is_cart_has_subscription_product();
	}

	/**
	 * Render the optional recipient email field on the classic checkout.
	 *
	 * @param WC_Checkout $checkout Checkout object.
	 * @return void
	 */
	public function render_checkout_field( $checkout ) {
		if ( ! is_user_logged_in() || ! $this->settings->user_can_purchase_for_others( get_current_user_id() ) || ! $this->cart_has_subscription() ) {
			return;
		}

		echo '<div class="mgws-recipient-field">';
		echo '<h3>' . esc_html__( 'Subscription recipient', 'mindello-gift-subscription' ) . '</h3>';
		wp_nonce_field( 'mgws_recipient_email', 'mgws_recipient_email_nonce' );
		woocommerce_form_field(
			'mgws_recipient_email',
			array(
				'type'         => 'email',
				'class'        => array( 'form-row-wide' ),
				'label'        => __( 'Recipient account email (leave blank to subscribe yourself)', 'mindello-gift-subscription' ),
				'required'     => false,
				'autocomplete' => 'email',
			),
			$checkout->get_value( 'mgws_recipient_email' )
		);
		echo '</div>';
	}

	/**
	 * Register the optional recipient field with the Checkout block API.
	 *
	 * @return void
	 */
	public function register_block_checkout_field() {
		$is_store_api_request = function_exists( 'wp_is_json_request' ) && wp_is_json_request();
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) || ! is_user_logged_in() || ! $this->settings->user_can_purchase_for_others( get_current_user_id() ) || ( ! $this->cart_has_subscription() && ! $is_store_api_request ) ) {
			return;
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'                => Mindello_Gift_Subscriptions::BLOCK_CHECKOUT_FIELD_ID,
				'label'             => __( 'Recipient account email', 'mindello-gift-subscription' ),
				'optionalLabel'     => __( 'Recipient account email (leave blank to subscribe yourself)', 'mindello-gift-subscription' ),
				'location'          => 'contact',
				'type'              => 'text',
				'required'          => false,
				'attributes'        => array(
					'autocomplete' => 'email',
				),
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => array( $this, 'validate_block_checkout_recipient_email' ),
			)
		);
	}

	/**
	 * Validate the recipient email submitted through the Checkout block.
	 *
	 * @param string $email Submitted recipient email.
	 * @return WP_Error|null
	 */
	public function validate_block_checkout_recipient_email( $email ) {
		$email = is_string( $email ) ? $email : '';

		if ( '' === $email ) {
			return null;
		}

		return $this->get_recipient_email_error( $email, get_current_user_id() );
	}

	/**
	 * Validate the submitted recipient before the order is created.
	 *
	 * @param array    $data   Checkout data.
	 * @param WP_Error $errors Validation errors.
	 * @return void
	 */
	public function validate_checkout_field( $data, $errors ) {
		$email = $this->get_submitted_recipient_email();

		if ( '' === $email || ! $this->cart_has_subscription() ) {
			return;
		}

		$error = $this->get_recipient_email_error( $email, get_current_user_id() );
		if ( is_wp_error( $error ) ) {
			$errors->add( $error->get_error_code(), $error->get_error_message() );
		}
	}

	/**
	 * Save the recipient on the purchaser's order.
	 *
	 * @param WC_Order $order Order being checked out.
	 * @param array    $data  Checkout data.
	 * @return void
	 */
	public function save_order_recipient( $order, $data ) {
		$email = $this->get_submitted_recipient_email();

		$this->save_recipient_email_to_order( $order, $email );
	}

	/**
	 * Save the recipient submitted through the Checkout block.
	 *
	 * @param WC_Order $order Order being checked out.
	 * @return void
	 */
	public function save_block_checkout_recipient( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$email = $order->get_meta( '_wc_other/' . Mindello_Gift_Subscriptions::BLOCK_CHECKOUT_FIELD_ID, true );
		$recipient_id = absint( $order->get_meta( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META, true ) );

		if ( is_string( $email ) && '' !== $email ) {
			$this->save_recipient_email_to_order( $order, $email );
		} else {
			$order->delete_meta_data( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META );
		}

		if ( $recipient_id !== absint( $order->get_meta( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META, true ) ) ) {
			$order->save();
		}

		$customer_id = absint( $order->get_customer_id() );
		if ( $customer_id ) {
			delete_user_meta( $customer_id, '_wc_other/' . Mindello_Gift_Subscriptions::BLOCK_CHECKOUT_FIELD_ID );
		}
	}

	/**
	 * Store the recipient user ID on the purchaser's order.
	 *
	 * @param WC_Order $order Order being checked out.
	 * @param string   $email Recipient email.
	 * @return void
	 */
	private function save_recipient_email_to_order( $order, $email ) {
		if ( ! $order instanceof WC_Order || ! is_string( $email ) || '' === $email || ( ! $this->cart_has_subscription() && ! $this->order_has_subscription( $order ) ) || ! $this->settings->user_can_purchase_for_others( $order->get_user_id() ) ) {
			return;
		}

		$recipient = get_user_by( 'email', $email );
		if ( ! $recipient instanceof WP_User || (int) $recipient->ID === (int) $order->get_user_id() ) {
			return;
		}

		$order->update_meta_data( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META, (int) $recipient->ID );
	}

	/**
	 * Check whether an order contains a subscription product.
	 *
	 * @param WC_Order $order Order to inspect.
	 * @return bool
	 */
	private function order_has_subscription( $order ) {
		return $order instanceof WC_Order && 'yes' === $order->get_meta( 'wps_sfw_order_has_subscription', true );
	}

	/**
	 * Return a validation error for an invalid or unauthorized recipient email.
	 *
	 * @param string $email Recipient email.
	 * @param int    $purchaser_id Purchaser user ID.
	 * @return WP_Error|null
	 */
	private function get_recipient_email_error( $email, $purchaser_id ) {
		if ( ! $purchaser_id || ! $this->settings->user_can_purchase_for_others( $purchaser_id ) ) {
			return new WP_Error( 'mgws_unauthorized_gift', __( 'Your account is not allowed to purchase subscriptions for another user.', 'mindello-gift-subscription' ) );
		}

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'mgws_invalid_recipient_email', __( 'Enter a valid email address for the subscription recipient.', 'mindello-gift-subscription' ) );
		}

		$recipient = get_user_by( 'email', $email );
		if ( ! $recipient instanceof WP_User ) {
			return new WP_Error( 'mgws_recipient_not_found', __( 'The recipient must have an existing account on this site.', 'mindello-gift-subscription' ) );
		}

		if ( (int) $recipient->ID === (int) $purchaser_id ) {
			return new WP_Error( 'mgws_recipient_is_purchaser', __( 'Leave the recipient field blank to purchase the subscription for yourself.', 'mindello-gift-subscription' ) );
		}

		return null;
	}

	/**
	 * Read and sanitize the optional checkout email.
	 *
	 * @return string
	 */
	private function get_submitted_recipient_email() {
		$nonce = isset( $_POST['mgws_recipient_email_nonce'] ) && is_string( $_POST['mgws_recipient_email_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['mgws_recipient_email_nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'mgws_recipient_email' ) ) {
			return '';
		}

		if ( ! isset( $_POST['mgws_recipient_email'] ) || ! is_string( $_POST['mgws_recipient_email'] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( $_POST['mgws_recipient_email'] ) );
	}
}
