<?php

require_once __DIR__ . '/class-gift-subscription-test-case.php';

class Gift_Subscription_I18n_Test extends Gift_Subscription_Test_Case {
	public function test_portuguese_translation_is_loaded_from_the_plugin_languages_directory() {
		$this->assertSame( 10, has_action( 'init', 'mgs_load_textdomain' ) );
		mgs_load_textdomain();
		unload_textdomain( 'mindello-gift-subscription' );

		$translation_file = dirname( __DIR__ ) . '/src/languages/mindello-gift-subscription-pt_BR.mo';
		$this->assertTrue( load_textdomain( 'mindello-gift-subscription', $translation_file ) );
		$this->assertSame( 'Assinaturas para presente', __( 'Gift Subscriptions', 'mindello-gift-subscription' ) );

		unload_textdomain( 'mindello-gift-subscription' );
	}
}
