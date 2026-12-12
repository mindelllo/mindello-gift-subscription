<?php

require_once __DIR__ . '/class-gift-subscription-test-case.php';

class Gift_Subscription_Checkout_Test extends Gift_Subscription_Test_Case {
	public function test_checkout_block_recipient_must_be_another_existing_account() {
		$purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		self::factory()->user->create(
			array(
				'role'       => 'subscriber',
				'user_email' => 'recipient@example.com',
			)
		);
		wp_set_current_user( $purchaser_id );

		$this->assertNull( $this->checkout->validate_block_checkout_recipient_email( 'recipient@example.com' ) );

		$self_error = $this->checkout->validate_block_checkout_recipient_email( get_userdata( $purchaser_id )->user_email );
		$this->assertWPError( $self_error );
		$this->assertSame( 'mgws_recipient_is_purchaser', $self_error->get_error_code() );

		$missing_error = $this->checkout->validate_block_checkout_recipient_email( 'missing@example.com' );
		$this->assertWPError( $missing_error );
		$this->assertSame( 'mgws_recipient_not_found', $missing_error->get_error_code() );

		$invalid_error = $this->checkout->validate_block_checkout_recipient_email( sanitize_text_field( 'not-an-email' ) );
		$this->assertWPError( $invalid_error );
		$this->assertSame( 'mgws_invalid_recipient_email', $invalid_error->get_error_code() );
	}

	public function test_checkout_block_rejects_recipient_from_unauthorized_account() {
		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber_id );

		$error = $this->checkout->validate_block_checkout_recipient_email( 'recipient@example.com' );

		$this->assertWPError( $error );
		$this->assertSame( 'mgws_unauthorized_gift', $error->get_error_code() );
	}

	public function test_classic_checkout_validation_requires_valid_nonce() {
		if ( ! function_exists( 'wps_sfw_is_cart_has_subscription_product' ) ) {
			function wps_sfw_is_cart_has_subscription_product() {
				return true;
			}
		}

		$purchaser_id = self::factory()->user->create( array( 'role' => 'customer' ) );
		wp_set_current_user( $purchaser_id );

		$_POST['mgws_recipient_email'] = 'not-an-email';
		unset( $_POST['mgws_recipient_email_nonce'] );

		$errors_without_nonce = new WP_Error();
		$this->checkout->validate_checkout_field( array(), $errors_without_nonce );
		$this->assertFalse( $errors_without_nonce->has_errors() );

		$_POST['mgws_recipient_email_nonce'] = wp_create_nonce( 'mgws_recipient_email' );
		$errors_with_nonce                   = new WP_Error();
		$this->checkout->validate_checkout_field( array(), $errors_with_nonce );
		$this->assertTrue( $errors_with_nonce->has_errors() );
		$this->assertSame( 'mgws_invalid_recipient_email', $errors_with_nonce->get_error_code() );

		unset( $_POST['mgws_recipient_email'], $_POST['mgws_recipient_email_nonce'] );
	}
}
