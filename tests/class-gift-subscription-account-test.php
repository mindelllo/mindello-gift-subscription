<?php

require_once __DIR__ . '/class-gift-subscription-test-case.php';

class Gift_Subscription_Account_Test extends Gift_Subscription_Test_Case {
	public function test_subscriptions_menu_keeps_the_native_endpoint() {
		$purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$subscription = wc_create_order();
		$subscription->set_customer_id( $beneficiary_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$subscription->save();
		wp_set_current_user( $purchaser_id );

		$items = $this->account->add_account_menu_item(
			array(
				'dashboard'         => 'Dashboard',
				'wps_subscriptions' => 'Subscriptions',
				'orders'            => 'Orders',
			)
		);

		$this->assertSame(
			array( 'dashboard', 'wps_subscriptions', Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT, 'orders' ),
			array_keys( $items )
		);
		$this->assertSame( 'Subscriptions', $items['wps_subscriptions'] );
	}

	public function test_given_subscriptions_table_matches_native_style_and_shows_beneficiary_and_actions() {
		$purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create(
			array(
				'role'         => 'subscriber',
				'display_name' => 'Gift Beneficiary',
				'user_email'   => 'beneficiary@example.com',
			)
		);
		$parent_order = wc_create_order();
		$subscription   = wc_create_order();
		$subscription->set_parent_id( $parent_order->get_id() );
		$subscription->set_customer_id( $beneficiary_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$subscription->update_meta_data( 'product_name', 'Premium Plan' );
		$subscription->update_meta_data( 'wps_subscription_status', 'active' );
		$subscription->save();
		wp_set_current_user( $purchaser_id );

		ob_start();
		$this->account->render_gift_subscriptions_endpoint();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'wps_sfw_account_wrap wps_sfw_account_additional_wrap', $output );
		$this->assertStringContainsString( '<table>', $output );
		$this->assertStringNotContainsString( 'shop_table shop_table_responsive my_account_orders', $output );
		$this->assertStringContainsString( 'wps_sfw_account_row woocommerce-orders-table__row', $output );
		$this->assertStringNotContainsString( 'woocommerce-pagination', $output );
		$this->assertStringContainsString( 'Beneficiary', $output );
		$this->assertStringContainsString( 'Gift Beneficiary', $output );
		$this->assertStringContainsString( 'beneficiary@example.com', $output );
		$this->assertStringNotContainsString( 'Premium Plan', $output );
		$this->assertStringContainsString( 'Action', $output );
		$this->assertStringContainsString( 'wps_sfw_account_show_subscription', $output );
		$this->assertStringContainsString( 'Show', $output );
		$this->assertStringContainsString( 'mgws-gift-subscriptions/' . $subscription->get_id(), $output );
	}

	public function test_given_subscriptions_list_excludes_subscriptions_that_are_not_gifts() {
		$purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$subscription_without_meta = wc_create_order();
		$subscription_without_meta->set_customer_id( $purchaser_id );
		$subscription_without_meta->save();

		$subscription_without_meta_other = wc_create_order();
		$subscription_without_meta_other->set_customer_id( $beneficiary_id );
		$subscription_without_meta_other->save();

		$subscription_without_beneficiary = wc_create_order();
		$subscription_without_beneficiary->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription_without_beneficiary->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, '' );
		$subscription_without_beneficiary->save();

		$subscription_for_purchaser = wc_create_order();
		$subscription_for_purchaser->set_customer_id( $purchaser_id );
		$subscription_for_purchaser->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription_for_purchaser->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $purchaser_id );
		$subscription_for_purchaser->save();

		$gift_subscription = wc_create_order();
		$gift_subscription->set_customer_id( $beneficiary_id );
		$gift_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$gift_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$gift_subscription->save();
		wp_set_current_user( $purchaser_id );

		ob_start();
		$this->account->render_gift_subscriptions_endpoint();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'mgws-gift-subscriptions/' . $gift_subscription->get_id(), $output );
		$this->assertStringNotContainsString( 'mgws-gift-subscriptions/' . $subscription_without_beneficiary->get_id(), $output );
		$this->assertStringNotContainsString( 'mgws-gift-subscriptions/' . $subscription_for_purchaser->get_id(), $output );
		$this->assertStringNotContainsString( 'mgws-gift-subscriptions/' . $subscription_without_meta->get_id(), $output );
		$this->assertStringNotContainsString( 'mgws-gift-subscriptions/' . $subscription_without_meta_other->get_id(), $output );
	}

	public function test_pagination_uses_only_valid_gift_subscriptions() {
		$purchaser_id   = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$subscription = wc_create_order();
		$subscription->set_customer_id( $beneficiary_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$subscription->save();

		for ( $i = 0; $i < 10; $i++ ) {
			$invalid_subscription = wc_create_order();
			$invalid_subscription->set_customer_id( $beneficiary_id );
			$invalid_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
			$invalid_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
			$invalid_subscription->update_meta_data( '_test_invalid_subscription', true );
			$invalid_subscription->save();
		}

		$posts_per_page = get_option( 'posts_per_page', 10 );
		update_option( 'posts_per_page', 1 );
		wp_set_current_user( $purchaser_id );

		ob_start();
		$this->account->render_gift_subscriptions_endpoint();
		$output = ob_get_clean();

		update_option( 'posts_per_page', $posts_per_page );
		$this->assertStringContainsString( 'woocommerce-orders-table__row', $output );
		$this->assertStringNotContainsString( 'woocommerce-pagination', $output );
	}

	public function test_given_subscription_is_not_shown_to_another_purchaser() {
		$purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		$other_purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create(
			array(
				'role'       => 'subscriber',
				'user_email' => 'private-beneficiary@example.com',
			)
		);
		$gift_subscription = wc_create_order();
		$gift_subscription->set_customer_id( $beneficiary_id );
		$gift_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$gift_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$gift_subscription->save();
		wp_set_current_user( $other_purchaser_id );

		ob_start();
		$this->account->render_gift_subscriptions_endpoint();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'You have not given any subscriptions yet.', $output );
		$this->assertStringNotContainsString( 'mgws-gift-subscriptions/' . $gift_subscription->get_id(), $output );
		$this->assertStringNotContainsString( 'private-beneficiary@example.com', $output );
	}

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

	public function test_given_subscription_details_use_the_native_details_layout() {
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
		$subscription->update_meta_data( 'product_name', 'Premium Plan' );
		$subscription->update_meta_data( 'wps_subscription_status', 'active' );
		$subscription->save();
		wp_set_current_user( $beneficiary_id );

		ob_start();
		$this->account->render_gift_subscriptions_endpoint( (string) $subscription->get_id() );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'wps_sfw_sub_detail_back', $output );
		$this->assertStringContainsString( 'wps_sfw_details_wrap-parent', $output );
		$this->assertStringContainsString( 'shop_table wps_sfw_details', $output );
		$this->assertStringContainsString( 'shop_table wps_sfw_order_details', $output );
		$this->assertStringContainsString( 'Subscription Details', $output );
		$this->assertStringContainsString( 'Subscription Order Details', $output );
		$this->assertStringContainsString( 'Given by', $output );
		$this->assertStringContainsString( 'purchaser@example.com', $output );
		$this->assertStringContainsString( 'Premium Plan', $output );
		$this->assertStringNotContainsString( 'mgws-gift-subscription-actions', $output );
	}

	public function test_payment_method_action_matches_native_subscription_rule() {
		$purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $purchaser_id );

		$subscription_with_payment_method = wc_create_order();
		$subscription_with_payment_method->set_customer_id( $beneficiary_id );
		$subscription_with_payment_method->set_payment_method( 'stripe' );
		$subscription_with_payment_method->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription_with_payment_method->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$subscription_with_payment_method->update_meta_data( 'wps_subscription_status', 'active' );
		$subscription_with_payment_method->save();

		ob_start();
		$this->account->render_gift_subscriptions_endpoint( (string) $subscription_with_payment_method->get_id() );
		$output = ob_get_clean();

		$this->assertStringNotContainsString( 'wps_sfw_add_payment_url', $output );
		$this->assertStringNotContainsString( 'Update payment method', $output );

		$subscription_without_payment_method = wc_create_order();
		$subscription_without_payment_method->set_customer_id( $beneficiary_id );
		$subscription_without_payment_method->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$subscription_without_payment_method->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$subscription_without_payment_method->update_meta_data( 'wps_subscription_status', 'active' );
		$subscription_without_payment_method->save();

		ob_start();
		$this->account->render_gift_subscriptions_endpoint( (string) $subscription_without_payment_method->get_id() );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'wps_sfw_add_payment_url', $output );
		$this->assertStringContainsString( 'Add payment method', $output );
		$this->assertStringNotContainsString( 'Update payment method', $output );
	}

	public function test_pagination_registers_and_reads_public_query_var() {
		$query_vars = $this->account->add_public_query_vars( array( 'paged' ) );
		$this->assertContains( Mindello_Gift_Subscriptions::ACCOUNT_PAGE_QUERY_VAR, $query_vars );

		$purchaser_id   = self::factory()->user->create( array( 'role' => 'customer' ) );
		$beneficiary_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$first_subscription = wc_create_order();
		$first_subscription->set_customer_id( $beneficiary_id );
		$first_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$first_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$first_subscription->save();

		$second_subscription = wc_create_order();
		$second_subscription->set_customer_id( $beneficiary_id );
		$second_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, $purchaser_id );
		$second_subscription->update_meta_data( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, $beneficiary_id );
		$second_subscription->save();

		$posts_per_page = get_option( 'posts_per_page', 10 );
		update_option( 'posts_per_page', 1 );
		wp_set_current_user( $purchaser_id );
		set_query_var( Mindello_Gift_Subscriptions::ACCOUNT_PAGE_QUERY_VAR, 2 );

		ob_start();
		$this->account->render_gift_subscriptions_endpoint();
		$output = ob_get_clean();

		set_query_var( Mindello_Gift_Subscriptions::ACCOUNT_PAGE_QUERY_VAR, '' );
		update_option( 'posts_per_page', $posts_per_page );

		$this->assertStringContainsString( 'mgws-gift-subscriptions/' . $second_subscription->get_id(), $output );
		$this->assertStringNotContainsString( 'mgws-gift-subscriptions/' . $first_subscription->get_id(), $output );
		$this->assertStringContainsString( 'mgws_gift_page=1', $output );
	}
}
