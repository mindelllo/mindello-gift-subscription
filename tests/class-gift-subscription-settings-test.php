<?php

require_once __DIR__ . '/class-gift-subscription-test-case.php';

class Gift_Subscription_Settings_Test extends Gift_Subscription_Test_Case {
	public function test_only_users_with_a_configured_role_can_purchase_for_others() {
		$customer_id   = self::factory()->user->create( array( 'role' => 'customer' ) );
		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->assertTrue( $this->settings->user_can_purchase_for_others( $customer_id ) );
		$this->assertFalse( $this->settings->user_can_purchase_for_others( $subscriber_id ) );
		$this->assertFalse( $this->settings->user_can_purchase_for_others( 987654 ) );
	}

	public function test_role_settings_discard_unknown_roles_and_duplicates() {
		$roles = $this->settings->sanitize_allowed_roles( array( 'customer', 'not-a-real-role', 'customer' ) );

		$this->assertSame( array( 'customer' ), $roles );
		$this->assertSame( array(), $this->settings->sanitize_allowed_roles( 'customer' ) );
	}

	public function test_uninstall_removes_plugin_options() {
		update_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES, array( 'customer' ) );
		update_option( Mindello_Gift_Subscriptions::OPTION_REWRITE_VERSION, Mindello_Gift_Subscriptions::REWRITE_VERSION );
		update_option( Mindello_Gift_Subscriptions::OPTION_DB_VERSION, Mindello_Gift_Subscription_Migrator::DB_VERSION );
		update_option( 'mgs_allowed_roles', array( 'customer' ) );
		update_option( 'mgs_rewrite_version', '1' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'mindello-gift-subscription/mindello-gift-subscription.php' );
		}

		require dirname( __DIR__ ) . '/src/uninstall.php';

		$this->assertFalse( get_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES, false ) );
		$this->assertFalse( get_option( Mindello_Gift_Subscriptions::OPTION_REWRITE_VERSION, false ) );
		$this->assertFalse( get_option( Mindello_Gift_Subscriptions::OPTION_DB_VERSION, false ) );
		$this->assertFalse( get_option( 'mgs_allowed_roles', false ) );
		$this->assertFalse( get_option( 'mgs_rewrite_version', false ) );
	}
}
