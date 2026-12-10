<?php
/**
 * Gift subscription assignment and renewal handling.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mindello_Gift_Subscription_Lifecycle {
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
	 * Assign a newly created subscription to its recipient.
	 *
	 * The source order remains assigned to the purchaser and holds the payment details.
	 *
	 * @param int $subscription_id Subscription ID from Subscriptions for WooCommerce.
	 * @param int $order_id        Purchaser's checkout order ID.
	 * @return void
	 */
	public function assign_subscription( $subscription_id, $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order ) {
			return;
		}

		$recipient_id = absint( $order->get_meta( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META, true ) );
		$purchaser_id = absint( $order->get_user_id() );

		if ( ! $recipient_id || ! $purchaser_id || $recipient_id === $purchaser_id || ! $this->settings->user_can_purchase_for_others( $purchaser_id ) || ! get_user_by( 'id', $recipient_id ) ) {
			return;
		}

		$subscription = wc_get_order( absint( $subscription_id ) );
		if ( ! $subscription || ! is_callable( array( $subscription, 'set_customer_id' ) ) ) {
			wc_get_logger()->error(
				sprintf( 'Could not assign gift subscription %d to user %d.', absint( $subscription_id ), $recipient_id ),
				array( 'source' => 'mindello-gift-subscription' )
			);
			return;
		}

		$subscription->set_customer_id( $recipient_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $recipient_id );
		$subscription->save();

		wps_sfw_update_meta_data( absint( $subscription_id ), 'wps_customer_id', $recipient_id );
	}

	/**
	 * Keep renewal orders assigned to the original purchaser for payment processing.
	 *
	 * @param WC_Order $renewal_order Renewal order.
	 * @param int      $subscription_id Subscription ID.
	 * @return void
	 */
	public function assign_renewal_order_to_purchaser( $renewal_order, $subscription_id ) {
		if ( ! $renewal_order instanceof WC_Order ) {
			return;
		}

		$subscription = wc_get_order( absint( $subscription_id ) );
		if ( ! $subscription ) {
			return;
		}

		$purchaser_id = absint( $subscription->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, true ) );
		if ( ! $purchaser_id ) {
			return;
		}

		if ( ! get_user_by( 'id', $purchaser_id ) ) {
			wc_get_logger()->error(
				sprintf( 'Could not assign renewal for gift subscription %d to missing purchaser %d.', absint( $subscription_id ), $purchaser_id ),
				array( 'source' => 'mindello-gift-subscription' )
			);
			return;
		}

		$recipient_id = absint( $subscription->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, true ) );
		if ( ! $recipient_id ) {
			$recipient_id = absint( $subscription->get_customer_id() );
		}
		if ( ! $recipient_id ) {
			$recipient_id = absint( $renewal_order->get_customer_id() );
		}

		$renewal_order->set_customer_id( $purchaser_id );
		$renewal_order->update_meta_data( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META, $recipient_id );
		$renewal_order->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$renewal_order->save();
	}
}
