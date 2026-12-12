<?php

require_once __DIR__ . '/class-gift-subscription-test-case.php';

class Gift_Subscription_Migrator_Test extends Gift_Subscription_Test_Case {
	public function test_migrate_options_moves_legacy_roles_and_deletes_old_options() {
		delete_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES );
		update_option( 'mgs_allowed_roles', array( 'customer' ) );
		update_option( 'mgs_rewrite_version', '1' );

		$migrator = new Mindello_Gift_Subscription_Migrator();
		$migrator->migrate_options();

		$this->assertSame( array( 'customer' ), get_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES ) );
		$this->assertFalse( get_option( 'mgs_allowed_roles', false ) );
		$this->assertFalse( get_option( 'mgs_rewrite_version', false ) );
	}

	public function test_migrate_options_preserves_existing_mgws_roles() {
		update_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES, array( 'administrator' ) );
		update_option( 'mgs_allowed_roles', array( 'customer' ) );

		$migrator = new Mindello_Gift_Subscription_Migrator();
		$migrator->migrate_options();

		$this->assertSame( array( 'administrator' ), get_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES ) );
		$this->assertFalse( get_option( 'mgs_allowed_roles', false ) );
	}

	public function test_maybe_migrate_moves_legacy_order_and_subscription_meta_once() {
		delete_option( Mindello_Gift_Subscriptions::OPTION_DB_VERSION );

		$order = wc_create_order();
		$order->update_meta_data( '_mgs_recipient_user_id', 42 );
		$order->update_meta_data( '_mgs_purchaser_user_id', 10 );
		$order->save();

		$subscription = wc_create_order();
		$subscription->update_meta_data( '_mgs_purchaser_user_id', 10 );
		$subscription->update_meta_data( '_mgs_beneficiary_user_id', 42 );
		$subscription->save();

		$migrator = new Mindello_Gift_Subscription_Migrator();
		$migrator->maybe_migrate();

		$this->assertSame( 42, (int) $order->get_meta( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META, true ) );
		$this->assertSame( 10, (int) $order->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, true ) );
		$this->assertFalse( $order->meta_exists( '_mgs_recipient_user_id' ) );
		$this->assertFalse( $order->meta_exists( '_mgs_purchaser_user_id' ) );

		$this->assertSame( 10, (int) $subscription->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, true ) );
		$this->assertSame( 42, (int) $subscription->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, true ) );
		$this->assertFalse( $subscription->meta_exists( '_mgs_purchaser_user_id' ) );
		$this->assertFalse( $subscription->meta_exists( '_mgs_beneficiary_user_id' ) );

		$this->assertSame(
			Mindello_Gift_Subscription_Migrator::DB_VERSION,
			get_option( Mindello_Gift_Subscriptions::OPTION_DB_VERSION )
		);

		// Calling maybe_migrate() again does not re-run once DB_VERSION is stored.
		$late_order = wc_create_order();
		$late_order->update_meta_data( '_mgs_recipient_user_id', 99 );
		$late_order->save();

		$migrator->maybe_migrate();
		$this->assertTrue( $late_order->meta_exists( '_mgs_recipient_user_id' ) );
		$this->assertFalse( $late_order->meta_exists( Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META ) );
	}
}
