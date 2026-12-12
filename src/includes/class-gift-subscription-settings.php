<?php
/**
 * Gift subscription settings and purchaser permissions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mindello_Gift_Subscription_Settings {
	/**
	 * Add the role configuration page under WooCommerce.
	 *
	 * @return void
	 */
	public function add_settings_page() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_submenu_page(
			'woocommerce',
			__( 'Gift Subscriptions', 'mindello-gift-subscription' ),
			__( 'Gift Subscriptions', 'mindello-gift-subscription' ),
			'manage_woocommerce',
			'mindello-gift-subscription',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register the list of roles allowed to purchase for another user.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'mgws_settings',
			Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_allowed_roles' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize configured roles against the roles registered on this site.
	 *
	 * @param mixed $roles Submitted role list.
	 * @return string[]
	 */
	public function sanitize_allowed_roles( $roles ) {
		if ( ! is_array( $roles ) ) {
			return array();
		}

		$known_roles = wp_roles()->roles;
		$roles       = array_map( 'sanitize_key', $roles );

		return array_values( array_unique( array_intersect( $roles, array_keys( $known_roles ) ) ) );
	}

	/**
	 * Render the role configuration page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$allowed_roles = $this->get_allowed_roles();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Gift Subscriptions', 'mindello-gift-subscription' ); ?></h1>
			<p><?php esc_html_e( 'Choose which account roles can purchase a subscription for another existing user.', 'mindello-gift-subscription' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'mgws_settings' ); ?>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Allowed roles', 'mindello-gift-subscription' ); ?></legend>
					<input type="hidden" name="<?php echo esc_attr( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES ); ?>" value="" />
					<?php foreach ( wp_roles()->roles as $role_key => $role_data ) : ?>
						<label>
							<input
								type="checkbox"
								name="<?php echo esc_attr( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES ); ?>[]"
								value="<?php echo esc_attr( $role_key ); ?>"
								<?php checked( in_array( $role_key, $allowed_roles, true ) ); ?>
							/>
							<?php echo esc_html( translate_user_role( $role_data['name'] ) ); ?>
						</label><br />
					<?php endforeach; ?>
				</fieldset>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Return the currently configured and still-existing roles.
	 *
	 * @return string[]
	 */
	public function get_allowed_roles() {
		$roles = get_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES, array() );

		return $this->sanitize_allowed_roles( $roles );
	}

	/**
	 * Check whether a user is allowed to purchase for another account.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public function user_can_purchase_for_others( $user_id ) {
		$user = get_user_by( 'id', absint( $user_id ) );

		if ( ! $user instanceof WP_User ) {
			return false;
		}

		return (bool) array_intersect( $this->get_allowed_roles(), $user->roles );
	}
}
