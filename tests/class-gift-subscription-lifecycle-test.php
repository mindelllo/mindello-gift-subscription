<?php

require_once __DIR__ . '/class-gift-subscription-test-case.php';

class Gift_Subscription_Lifecycle_Test extends Gift_Subscription_Test_Case {
	public function test_gift_renewal_order_is_assigned_to_the_purchaser() {
		$purchaser_id   = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$subscription   = wc_create_order();
		$subscription->set_customer_id( $beneficiary_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$subscription->save();

		$renewal_order = wc_create_order();
		$renewal_order->set_customer_id( $beneficiary_id );
		$renewal_order->save();

		$this->lifecycle->assign_renewal_order_to_purchaser( $renewal_order, $subscription->get_id() );

		$renewal_order = wc_get_order( $renewal_order->get_id() );
		$this->assertSame( $purchaser_id, (int) $renewal_order->get_customer_id() );
		$this->assertSame( $purchaser_id, (int) $renewal_order->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, true ) );
		$this->assertSame( $beneficiary_id, (int) $renewal_order->get_meta( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META, true ) );
	}
}
