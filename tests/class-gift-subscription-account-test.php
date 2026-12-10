<?php

require_once __DIR__ . '/class-gift-subscription-test-case.php';

class Gift_Subscription_Account_Test extends Gift_Subscription_Test_Case {
	public function test_subscription_details_show_the_other_party_to_each_gift_participant() {
		$purchaser_id = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'purchaser@example.com',
			)
		);
		$beneficiary_id = self::factory()->user->create(
			array(
				'role'       => 'subscriber',
				'user_email' => 'beneficiary@example.com',
			)
		);
		$subscription   = wc_create_order();
		$subscription->set_customer_id( $beneficiary_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$subscription->save();

		wp_set_current_user( $beneficiary_id );
		ob_start();
		$this->account->render_subscription_parties( $subscription->get_id() );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'Given by', $output );
		$this->assertStringContainsString( 'purchaser@example.com', $output );
		$this->assertStringNotContainsString( 'Beneficiary', $output );

		wp_set_current_user( $purchaser_id );
		ob_start();
		$this->account->render_subscription_parties( $subscription->get_id() );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'Beneficiary', $output );
		$this->assertStringContainsString( 'beneficiary@example.com', $output );
		$this->assertStringNotContainsString( 'Given by', $output );

		wp_set_current_user( 0 );
		ob_start();
		$this->account->render_subscription_parties( $subscription->get_id() );
		$output = ob_get_clean();

		$this->assertSame( '', $output );
	}
}
