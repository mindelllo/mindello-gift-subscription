<?php
/**
 * Gift subscription account endpoint and customer actions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mindello_Gift_Subscription_Account {
	/**
	 * Register the account endpoint.
	 *
	 * @return void
	 */
	public function register_account_endpoint() {
		add_rewrite_endpoint( Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT, EP_PAGES );
		if ( Mindello_Gift_Subscriptions::REWRITE_VERSION !== get_option( Mindello_Gift_Subscriptions::OPTION_REWRITE_VERSION ) ) {
			flush_rewrite_rules();
			update_option( Mindello_Gift_Subscriptions::OPTION_REWRITE_VERSION, Mindello_Gift_Subscriptions::REWRITE_VERSION );
		}
	}

	/**
	 * Register public query vars used for gift subscription pagination.
	 *
	 * @param string[] $query_vars Public query vars.
	 * @return string[]
	 */
	public function add_public_query_vars( $query_vars ) {
		$query_vars[] = Mindello_Gift_Subscriptions::ACCOUNT_PAGE_QUERY_VAR;

		return $query_vars;
	}

	/**
	 * Add the account endpoint to WooCommerce's query vars.
	 *
	 * @param array $query_vars WooCommerce query vars.
	 * @return array
	 */
	public function add_account_query_var( $query_vars ) {
		$query_vars[ Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT ] = Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT;

		return $query_vars;
	}

	/**
	 * Add a menu link for purchasers who have given subscriptions.
	 *
	 * @param array $items Account menu items.
	 * @return array
	 */
	public function add_account_menu_item( $items ) {
		if ( ! is_user_logged_in() || ! $this->user_has_gift_subscriptions( get_current_user_id() ) ) {
			return $items;
		}

		$menu_items = array();
		foreach ( $items as $key => $label ) {
			$menu_items[ $key ] = $label;

			if ( 'wps_subscriptions' === $key ) {
				$menu_items[ Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT ] = __( 'Subscriptions given', 'mindello-gift-subscription' );
			}
		}

		if ( ! isset( $menu_items[ Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT ] ) ) {
			$menu_items[ Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT ] = __( 'Subscriptions given', 'mindello-gift-subscription' );
		}

		return $menu_items;
	}

	/**
	 * Render the other party's details for the current subscription viewer.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return void
	 */
	public function render_subscription_parties( $subscription_id ) {
		$parties = $this->get_subscription_parties( $subscription_id );
		if ( ! $parties ) {
			return;
		}

		$current_user_id = get_current_user_id();
		$people          = array();

		if ( $current_user_id === $parties['purchaser_id'] ) {
			$people[] = array(
				'label'  => __( 'Beneficiary', 'mindello-gift-subscription' ),
				'user'   => get_user_by( 'id', $parties['beneficiary_id'] ),
			);
		} elseif ( $current_user_id === $parties['beneficiary_id'] ) {
			$people[] = array(
				'label'  => __( 'Given by', 'mindello-gift-subscription' ),
				'user'   => get_user_by( 'id', $parties['purchaser_id'] ),
			);
		} elseif ( current_user_can( 'manage_woocommerce' ) ) {
			$people[] = array(
				'label' => __( 'Beneficiary', 'mindello-gift-subscription' ),
				'user'  => get_user_by( 'id', $parties['beneficiary_id'] ),
			);
			$people[] = array(
				'label' => __( 'Purchaser', 'mindello-gift-subscription' ),
				'user'  => get_user_by( 'id', $parties['purchaser_id'] ),
			);
		}

		$people = array_filter(
			$people,
			static function ( $person ) {
				return $person['user'] instanceof WP_User;
			}
		);
		if ( ! $people ) {
			return;
		}
		?>
		<div class="wps_sfw_account_additional_wrap">
			<h3><?php esc_html_e( 'Subscription parties', 'mindello-gift-subscription' ); ?></h3>
			<table class="shop_table wps_sfw_details">
				<tbody>
					<?php foreach ( $people as $person ) : ?>
						<tr>
							<td><?php echo esc_html( $person['label'] ); ?></td>
							<td>
								<strong><?php echo esc_html( $person['user']->display_name ); ?></strong><br />
								<?php echo esc_html( $person['user']->user_email ); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render the purchaser's subscription list or a gift subscription detail.
	 *
	 * @param string $endpoint_value Endpoint value, containing a subscription ID on detail views.
	 * @return void
	 */
	public function render_gift_subscriptions_endpoint( $endpoint_value = '' ) {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$subscription_id = absint( $endpoint_value );
		if ( $subscription_id ) {
			$this->render_gift_subscription_detail( $subscription_id );
			return;
		}

		$page = max( 1, absint( get_query_var( Mindello_Gift_Subscriptions::ACCOUNT_PAGE_QUERY_VAR ) ) );
		$list = $this->query_gift_subscriptions( get_current_user_id(), $page );
		if ( ! is_object( $list ) || ! isset( $list->orders, $list->total, $list->max_num_pages ) ) {
			wc_print_notice( __( 'We could not load your subscriptions. Please try again later.', 'mindello-gift-subscription' ), 'error' );
			return;
		}

		?>
		<h2><?php esc_html_e( 'Subscriptions given', 'mindello-gift-subscription' ); ?></h2>
		<div class="wps_sfw_account_wrap wps_sfw_account_additional_wrap">
			<?php if ( empty( $list->orders ) ) : ?>
				<p><?php esc_html_e( 'You have not given any subscriptions yet.', 'mindello-gift-subscription' ); ?></p>
			<?php else : ?>
				<table>
					<thead>
						<tr>
							<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-date"><span class="nobr"><?php esc_html_e( 'Beneficiary', 'mindello-gift-subscription' ); ?></span></th>
							<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-status"><span class="nobr"><?php esc_html_e( 'Status', 'mindello-gift-subscription' ); ?></span></th>
							<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-date"><span class="nobr"><?php esc_html_e( 'Next payment', 'mindello-gift-subscription' ); ?></span></th>
							<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-total"><span class="nobr"><?php esc_html_e( 'Total', 'mindello-gift-subscription' ); ?></span></th>
							<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-actions"><?php esc_html_e( 'Action', 'mindello-gift-subscription' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $list->orders as $gift_subscription_id ) : ?>
							<?php
							$gift_subscription_id = absint( $gift_subscription_id );
							$subscription         = wc_get_order( $gift_subscription_id );
							$parties              = $this->get_valid_gift_subscription_parties( $gift_subscription_id );
							if ( ! $subscription || ! $parties || get_current_user_id() !== $parties['purchaser_id'] ) {
								continue;
							}
							$beneficiary     = get_user_by( 'id', $parties['beneficiary_id'] );
							$status          = (string) wps_sfw_get_meta_data( $gift_subscription_id, 'wps_subscription_status', true );
							$next_payment    = absint( wps_sfw_get_meta_data( $gift_subscription_id, 'wps_next_payment_date', true ) );
							if ( 'cancelled' === $status ) {
								$next_payment = 0;
							}
							?>
							<tr class="wps_sfw_account_row woocommerce-orders-table__row woocommerce-orders-table__row--status-processing order">
								<td class="wps_sfw_account_col woocommerce-orders-table__cell woocommerce-orders-table__cell-order-date">
									<?php if ( $beneficiary instanceof WP_User ) : ?>
										<strong><?php echo esc_html( $beneficiary->display_name ); ?></strong><br />
										<?php echo esc_html( $beneficiary->user_email ); ?>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td class="wps_sfw_account_col woocommerce-orders-table__cell woocommerce-orders-table__cell-order-status wps_sfw_<?php echo esc_attr( sanitize_html_class( $status ) ); ?>"><span>
									<?php echo esc_html( $this->get_subscription_status_label( $status ) ); ?>
								</span></td>
								<td class="wps_sfw_account_col woocommerce-orders-table__cell woocommerce-orders-table__cell-order-date">
									<?php echo esc_html( $next_payment ? wp_date( get_option( 'date_format' ), $next_payment ) : '' ); ?>
								</td>
								<td class="wps_sfw_account_col woocommerce-orders-table__cell woocommerce-orders-table__cell-order-total">
									<?php echo wp_kses_post( wc_price( $subscription->get_total(), array( 'currency' => $subscription->get_currency() ) ) ); ?>
								</td>
								<td class="wps_sfw_account_col woocommerce-orders-table__cell woocommerce-orders-table__cell-order-actions">
									<span class="wps_sfw_account_show_subscription">
										<a href="<?php echo esc_url( $this->get_gift_subscription_url( $gift_subscription_id ) ); ?>">
											<?php esc_html_e( 'Show', 'mindello-gift-subscription' ); ?>
										</a>
									</span>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php $this->render_gift_subscription_pagination( $page, absint( $list->max_num_pages ) ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Redirect native gift details to the role-aware account view.
	 *
	 * @return void
	 */
	public function redirect_native_gift_subscription_details() {
		$subscription_id = absint( get_query_var( 'show-subscription' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect for Subscriptions for WooCommerce native endpoint fallback.
		if ( ! $subscription_id && isset( $_GET['show-subscription'] ) && is_scalar( $_GET['show-subscription'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect for Subscriptions for WooCommerce native endpoint fallback.
			$subscription_id = absint( wp_unslash( $_GET['show-subscription'] ) );
		}
		if ( ! $subscription_id ) {
			return;
		}

		$parties         = $this->get_subscription_parties( $subscription_id );
		if ( ! $parties ) {
			return;
		}

		$current_user_id = get_current_user_id();
		if ( in_array( $current_user_id, array( $parties['purchaser_id'], $parties['beneficiary_id'] ), true ) ) {
			wp_safe_redirect( $this->get_gift_subscription_url( $subscription_id ) );
			exit;
		}
	}

	/**
	 * Prevent beneficiaries from changing a gift subscription's payment method.
	 *
	 * @return void
	 */
	public function protect_gift_payment_method() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Intercepting Subscriptions for WooCommerce payment method URL to block beneficiaries.
		$subscription_id = isset( $_GET['wps_add_payment_method'] ) && is_scalar( $_GET['wps_add_payment_method'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Intercepting Subscriptions for WooCommerce payment method URL to block beneficiaries.
			? absint( wp_unslash( $_GET['wps_add_payment_method'] ) )
			: 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Intercepting Subscriptions for WooCommerce payment method form to block beneficiaries.
		if ( ! $subscription_id && isset( $_POST['wps_change_change_payment'] ) && is_scalar( $_POST['wps_change_change_payment'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Intercepting Subscriptions for WooCommerce payment method form to block beneficiaries.
			$subscription_id = absint( wp_unslash( $_POST['wps_change_change_payment'] ) );
		}
		if ( ! $subscription_id ) {
			return;
		}

		$parties = $this->get_subscription_parties( $subscription_id );
		if ( ! $parties || get_current_user_id() === $parties['purchaser_id'] || current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		wc_add_notice( __( 'Only the purchaser can manage the payment method for this gift subscription.', 'mindello-gift-subscription' ), 'error' );
		wp_safe_redirect( $this->get_gift_subscription_url( $subscription_id ) );
		exit;
	}

	/**
	 * Handle gift cancellation for the purchaser and reject beneficiary attempts.
	 *
	 * @return void
	 */
	public function handle_gift_subscription_cancellation() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below after resolving the action name.
		$is_addon_request  = isset( $_GET['mgws_cancel_gift_subscription'] ) && is_scalar( $_GET['mgws_cancel_gift_subscription'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below after resolving the action name.
		$is_native_request = isset( $_GET['wps_subscription_id'], $_GET['wps_subscription_status'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below.
			&& is_scalar( $_GET['wps_subscription_id'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below.
			&& is_scalar( $_GET['wps_subscription_status'] );
		if ( ! $is_addon_request && ! $is_native_request ) {
			return;
		}

		$subscription_id = $is_addon_request
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below.
			? absint( wp_unslash( $_GET['mgws_cancel_gift_subscription'] ) )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below.
			: absint( wp_unslash( $_GET['wps_subscription_id'] ) );
		$parties = $this->get_subscription_parties( $subscription_id );
		if ( ! $parties ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below.
		$requested_status = $is_native_request ? sanitize_text_field( wp_unslash( $_GET['wps_subscription_status'] ) ) : '';
		$nonce_action     = $is_addon_request
			? 'mgws_cancel_gift_subscription_' . $subscription_id
			: $subscription_id . $requested_status;
		$nonce = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			wp_die( esc_html__( 'This cancellation link is invalid or has expired.', 'mindello-gift-subscription' ), '', array( 'response' => 403 ) );
		}

		$current_user_id = get_current_user_id();
		if ( $current_user_id !== $parties['purchaser_id'] && ! current_user_can( 'manage_woocommerce' ) ) {
			wc_add_notice( __( 'Only the purchaser can manage this gift subscription.', 'mindello-gift-subscription' ), 'error' );
			wp_safe_redirect( $this->get_gift_subscription_url( $subscription_id ) );
			exit;
		}

		$status = (string) wps_sfw_get_meta_data( $subscription_id, 'wps_subscription_status', true );
		if ( 'active' !== $status ) {
			wc_add_notice( __( 'This subscription cannot be cancelled in its current status.', 'mindello-gift-subscription' ), 'error' );
			wp_safe_redirect( $this->get_gift_subscription_url( $subscription_id ) );
			exit;
		}

		if ( 'wps_wsp_manual_method' === wps_sfw_get_meta_data( $subscription_id, 'wps_wsp_payment_type', true ) && function_exists( 'wps_sfw_send_email_for_cancel_susbcription' ) ) {
			wps_sfw_send_email_for_cancel_susbcription( $subscription_id );
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin hook required for payment gateway cancellation.
		do_action( 'wps_sfw_subscription_cancel', $subscription_id, 'Cancel' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin hook required for cancellation listeners.
		do_action( 'wps_sfw_cancel_susbcription', $subscription_id, $current_user_id );

		if ( 'cancelled' !== wps_sfw_get_meta_data( $subscription_id, 'wps_subscription_status', true ) ) {
			wps_sfw_update_meta_data( $subscription_id, 'wps_subscription_status', 'cancelled' );
		}
		wps_sfw_update_meta_data( $subscription_id, 'wps_subscription_cancelled_by', 'by_user' );
		wps_sfw_update_meta_data( $subscription_id, 'wps_subscription_cancelled_date', time() );

		wc_add_notice( __( 'Subscription cancelled successfully.', 'mindello-gift-subscription' ), 'success' );
		wp_safe_redirect( $this->get_gift_subscription_url( $subscription_id ) );
		exit;
	}

	/**
	 * Render an authorized gift subscription detail page.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return void
	 */
	private function render_gift_subscription_detail( $subscription_id ) {
		$parties = $this->get_valid_gift_subscription_parties( $subscription_id );
		if ( ! $parties ) {
			wc_print_notice( __( 'This is not a valid gift subscription.', 'mindello-gift-subscription' ), 'error' );
			return;
		}

		$current_user_id = get_current_user_id();
		$is_purchaser    = $current_user_id === $parties['purchaser_id'];
		if ( ! $is_purchaser && $current_user_id !== $parties['beneficiary_id'] && ! current_user_can( 'manage_woocommerce' ) ) {
			wc_print_notice( __( 'You are not allowed to view this subscription.', 'mindello-gift-subscription' ), 'error' );
			return;
		}

		$subscription = wc_get_order( $subscription_id );
		if ( ! $subscription ) {
			wc_print_notice( __( 'This subscription could not be loaded.', 'mindello-gift-subscription' ), 'error' );
			return;
		}

		$status           = (string) wps_sfw_get_meta_data( $subscription_id, 'wps_subscription_status', true );
		$next_payment     = absint( wps_sfw_get_meta_data( $subscription_id, 'wps_next_payment_date', true ) );
		$start_date       = absint( wps_sfw_get_meta_data( $subscription_id, 'wps_schedule_start', true ) );
		$expiry_date      = absint( wps_sfw_get_meta_data( $subscription_id, 'wps_susbcription_end', true ) );
		$trial_end_date   = absint( wps_sfw_get_meta_data( $subscription_id, 'wps_susbcription_trial_end', true ) );
		$product_quantity = wps_sfw_get_meta_data( $subscription_id, 'product_qty', true );
		$subtotal         = wps_sfw_get_meta_data( $subscription_id, 'line_subtotal', true );
		?>
		<p>
			<a class="wps_sfw_sub_detail_back" href="<?php echo esc_url( $this->get_gift_subscriptions_url() ); ?>">
				<?php esc_html_e( 'Back to subscriptions given', 'mindello-gift-subscription' ); ?>
			</a>
		</p>
		<div class="wps_sfw_details_wrap-parent">
			<div class="wps_sfw_details_wrap">
				<div class="wps_sfw_account_additional_wrap">
					<h3><?php esc_html_e( 'Subscription Details', 'mindello-gift-subscription' ); ?></h3>
					<table class="shop_table wps_sfw_details">
						<tbody>
							<tr>
								<td><?php esc_html_e( 'Status', 'mindello-gift-subscription' ); ?></td>
								<td class="woocommerce-orders-table__cell-order-status wps_sfw_<?php echo esc_attr( sanitize_html_class( $status ) ); ?>"><span><?php echo esc_html( $this->get_subscription_status_label( $status ) ); ?></span></td>
							</tr>
							<tr>
								<td><?php esc_html_e( 'Created', 'mindello-gift-subscription' ); ?></td>
								<td><?php echo esc_html( $start_date ? wp_date( get_option( 'date_format' ), $start_date ) : '—' ); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e( 'Next payment', 'mindello-gift-subscription' ); ?></td>
								<td><?php echo esc_html( 'cancelled' === $status || ! $next_payment ? '—' : wp_date( get_option( 'date_format' ), $next_payment ) ); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e( 'Expiry', 'mindello-gift-subscription' ); ?></td>
								<td><?php echo esc_html( $expiry_date ? wp_date( get_option( 'date_format' ), $expiry_date ) : '—' ); ?></td>
							</tr>
							<?php if ( $trial_end_date ) : ?>
								<tr>
									<td><?php esc_html_e( 'Trial End Date', 'mindello-gift-subscription' ); ?></td>
									<td><?php echo esc_html( wp_date( get_option( 'date_format' ), $trial_end_date ) ); ?></td>
								</tr>
							<?php endif; ?>
							<?php if ( $is_purchaser || current_user_can( 'manage_woocommerce' ) ) : ?>
								<tr>
									<td><?php esc_html_e( 'Payment method', 'mindello-gift-subscription' ); ?></td>
									<td><?php echo esc_html( $subscription->get_payment_method_title() ? $subscription->get_payment_method_title() : __( 'Not set', 'mindello-gift-subscription' ) ); ?></td>
								</tr>
								<tr>
									<td><?php esc_html_e( 'Actions', 'mindello-gift-subscription' ); ?></td>
									<td>
										<?php
										// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin compatibility hook.
										do_action( 'wps_sfw_order_details_html_before_cancel', $subscription_id );
										?>
										<?php if ( ! $subscription->get_payment_method() && $subscription->get_checkout_payment_url() ) : ?>
											<?php
											$payment_url = wp_nonce_url(
												add_query_arg(
													'wps_add_payment_method',
													$subscription_id,
													$subscription->get_checkout_payment_url()
												)
											);
											?>
											<a class="button wps_sfw_add_payment_url" href="<?php echo esc_url( $payment_url ); ?>">
												<?php esc_html_e( 'Add payment method', 'mindello-gift-subscription' ); ?>
											</a>
										<?php endif; ?>
										<?php
										// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin compatibility hook.
										do_action( 'wps_sfw_order_details_html_after_cancel_button', $subscription_id );
										// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin compatibility hook.
										do_action( 'wps_sfw_order_details_html_after_cancel', $subscription_id );
										// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin compatibility hook.
										do_action( 'wps_sfw_subscription_details_html', $subscription_id );
										?>
										<?php if ( 'active' === $status && 'on' === get_option( 'wps_sfw_cancel_subscription_for_customer', '' ) ) : ?>
											<?php
											$cancel_url = wp_nonce_url(
												add_query_arg(
													'mgws_cancel_gift_subscription',
													$subscription_id,
													$this->get_gift_subscription_url( $subscription_id )
												),
												'mgws_cancel_gift_subscription_' . $subscription_id
											);
											?>
											<a class="button wps_sfw_cancel_subscription" href="<?php echo esc_url( $cancel_url ); ?>">
												<?php esc_html_e( 'Cancel', 'mindello-gift-subscription' ); ?>
											</a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
				<div class="wps_sfw_account_additional_wrap">
					<h3><?php esc_html_e( 'Subscription Order Details', 'mindello-gift-subscription' ); ?></h3>
					<table class="shop_table wps_sfw_order_details">
						<tbody>
							<tr>
								<td><?php esc_html_e( 'Product Name', 'mindello-gift-subscription' ); ?></td>
								<td>
									<?php
									echo esc_html( $this->get_subscription_product_name( $subscription_id, $subscription ) );
									if ( $product_quantity ) {
										echo ' x ' . esc_html( $product_quantity );
									}
									// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin compatibility hook.
									do_action( 'wps_sfw_product_details_html', $subscription_id );
									?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e( 'Subtotal', 'mindello-gift-subscription' ); ?></td>
								<td><?php echo wp_kses_post( wc_price( $subtotal, array( 'currency' => $subscription->get_currency() ) ) ); ?></td>
							</tr>
							<?php if ( $subscription->get_total_tax() > 0 ) : ?>
								<tr>
									<td><?php esc_html_e( 'Tax', 'mindello-gift-subscription' ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $subscription->get_total_tax(), array( 'currency' => $subscription->get_currency() ) ) ); ?></td>
								</tr>
							<?php endif; ?>
							<?php if ( $subscription->get_shipping_total() ) : ?>
								<tr>
									<td><?php esc_html_e( 'Shipping', 'mindello-gift-subscription' ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $subscription->get_shipping_total(), array( 'currency' => $subscription->get_currency() ) ) ); ?></td>
								</tr>
							<?php endif; ?>
							<tr>
								<td><strong><?php esc_html_e( 'Total', 'mindello-gift-subscription' ); ?></strong></td>
								<td><strong><?php echo wp_kses_post( wc_price( $subscription->get_total(), array( 'currency' => $subscription->get_currency() ) ) ); ?></strong></td>
							</tr>
						</tbody>
					</table>
				</div>
				<?php if ( $is_purchaser || current_user_can( 'manage_woocommerce' ) ) : ?>
					<?php
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Parent plugin compatibility hook.
					do_action( 'wps_sfw_after_subscription_details', $subscription_id );
					?>
				<?php else : ?>
					<?php $this->render_subscription_parties( $subscription_id ); ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Query gift subscriptions for a purchaser.
	 *
	 * @param int  $purchaser_id Purchaser user ID.
	 * @param int  $page         Page number.
	 * @param bool $paginate     Whether to return pagination totals.
	 * @return object|array
	 */
	private function query_gift_subscriptions( $purchaser_id, $page = 1, $paginate = true ) {
		$orders = wc_get_orders(
			array(
				'type'      => 'wps_subscriptions',
				'limit'     => $paginate ? -1 : 1,
				'page'      => 1,
				'paginate'  => false,
				'return'    => 'ids',
				'orderby'   => 'date',
				'order'     => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to filter gift subscriptions by purchaser and beneficiary.
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key'   => Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META,
						'value' => absint( $purchaser_id ),
					),
					array(
						'key'     => Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META,
						'value'   => absint( $purchaser_id ),
						'compare' => '!=',
					),
				),
			)
		);

		if ( ! $paginate ) {
			return $orders;
		}

		$orders = array_values(
			array_filter(
				(array) $orders,
				function ( $subscription_id ) use ( $purchaser_id ) {
					$parties = $this->get_valid_gift_subscription_parties( $subscription_id );
					return $parties && absint( $purchaser_id ) === $parties['purchaser_id'];
				}
			)
		);
		$per_page = max( 1, absint( get_option( 'posts_per_page', 10 ) ) );
		$total    = count( $orders );
		$page     = max( 1, absint( $page ) );

		return (object) array(
			'orders'        => array_slice( $orders, ( $page - 1 ) * $per_page, $per_page ),
			'total'         => $total,
			'max_num_pages' => (int) ceil( $total / $per_page ),
		);
	}

	/**
	 * Check whether a user has subscriptions they gave to other accounts.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	private function user_has_gift_subscriptions( $user_id ) {
		if ( ! function_exists( 'wc_get_orders' ) || ! absint( $user_id ) ) {
			return false;
		}

		return ! empty( $this->query_gift_subscriptions( $user_id, 1, false ) );
	}

	/**
	 * Return the purchaser and beneficiary IDs for a gift subscription.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return array
	 */
	private function get_subscription_parties( $subscription_id ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return array();
		}

		$subscription = wc_get_order( absint( $subscription_id ) );
		if ( ! $subscription || ! is_callable( array( $subscription, 'get_meta' ) ) || ! is_callable( array( $subscription, 'get_customer_id' ) ) ) {
			return array();
		}

		$purchaser_id   = absint( $subscription->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META, true ) );
		$beneficiary_id = $this->get_subscription_beneficiary_id( $subscription );
		if ( ! $purchaser_id || ! $beneficiary_id || $purchaser_id === $beneficiary_id ) {
			return array();
		}

		return array(
			'purchaser_id'   => $purchaser_id,
			'beneficiary_id' => $beneficiary_id,
		);
	}

	/**
	 * Return the parties only when the order is a valid subscription.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return array
	 */
	private function get_valid_gift_subscription_parties( $subscription_id ) {
		$parties = $this->get_subscription_parties( $subscription_id );
		if ( ! $parties || ! function_exists( 'wps_sfw_check_valid_subscription' ) || ! wps_sfw_check_valid_subscription( absint( $subscription_id ) ) ) {
			return array();
		}

		return $parties;
	}

	/**
	 * Get the beneficiary ID, falling back to the subscription's customer ID for older gifts.
	 *
	 * @param WC_Order $subscription Subscription order.
	 * @return int
	 */
	private function get_subscription_beneficiary_id( $subscription ) {
		if ( ! is_object( $subscription ) || ! is_callable( array( $subscription, 'get_customer_id' ) ) ) {
			return 0;
		}

		$beneficiary_id = is_callable( array( $subscription, 'get_meta' ) )
			? absint( $subscription->get_meta( Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META, true ) )
			: 0;

		return $beneficiary_id ? $beneficiary_id : absint( $subscription->get_customer_id() );
	}

	/**
	 * Get a subscription's display name.
	 *
	 * @param int     $subscription_id Subscription ID.
	 * @param WC_Order $subscription   Subscription order.
	 * @return string
	 */
	private function get_subscription_product_name( $subscription_id, $subscription ) {
		$name = wps_sfw_get_meta_data( $subscription_id, 'product_name', true );
		if ( is_array( $name ) ) {
			$name = implode( ', ', array_map( 'sanitize_text_field', array_filter( $name, 'is_string' ) ) );
		}
		if ( is_string( $name ) && '' !== $name ) {
			return $name;
		}

		$item_names = array();
		foreach ( $subscription->get_items() as $item ) {
			$item_names[] = $item->get_name();
		}

		return $item_names ? implode( ', ', $item_names ) : __( 'Subscription', 'mindello-gift-subscription' );
	}

	/**
	 * Format a subscription status for account pages.
	 *
	 * @param string $status Subscription status.
	 * @return string
	 */
	private function get_subscription_status_label( $status ) {
		$labels = array(
			'active'    => __( 'Active', 'mindello-gift-subscription' ),
			'on-hold'   => __( 'On hold', 'mindello-gift-subscription' ),
			'paused'    => __( 'Paused', 'mindello-gift-subscription' ),
			'cancelled' => __( 'Cancelled', 'mindello-gift-subscription' ),
			'expired'   => __( 'Expired', 'mindello-gift-subscription' ),
			'pending'   => __( 'Pending', 'mindello-gift-subscription' ),
		);

		return isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( str_replace( '-', ' ', $status ) );
	}

	/**
	 * Render pagination links for the purchaser's gift subscription list.
	 *
	 * @param int $current_page Current page.
	 * @param int $max_pages    Number of pages.
	 * @return void
	 */
	private function render_gift_subscription_pagination( $current_page, $max_pages ) {
		if ( 1 >= $max_pages ) {
			return;
		}

		$base_url = $this->get_gift_subscriptions_url();
		?>
		<nav class="woocommerce-pagination">
			<?php if ( 1 < $current_page ) : ?>
				<a class="woocommerce-button button" href="<?php echo esc_url( add_query_arg( Mindello_Gift_Subscriptions::ACCOUNT_PAGE_QUERY_VAR, $current_page - 1, $base_url ) ); ?>">
					<?php esc_html_e( 'Previous', 'mindello-gift-subscription' ); ?>
				</a>
			<?php endif; ?>
			<?php if ( $current_page < $max_pages ) : ?>
				<a class="woocommerce-button button" href="<?php echo esc_url( add_query_arg( Mindello_Gift_Subscriptions::ACCOUNT_PAGE_QUERY_VAR, $current_page + 1, $base_url ) ); ?>">
					<?php esc_html_e( 'Next', 'mindello-gift-subscription' ); ?>
				</a>
			<?php endif; ?>
		</nav>
		<?php
	}

	/**
	 * Build the base URL for the purchaser's gift subscription list.
	 *
	 * @return string
	 */
	private function get_gift_subscriptions_url() {
		return wc_get_endpoint_url( Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT, '', wc_get_page_permalink( 'myaccount' ) );
	}

	/**
	 * Build the purchaser's or beneficiary's detail URL.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return string
	 */
	private function get_gift_subscription_url( $subscription_id ) {
		return wc_get_endpoint_url( Mindello_Gift_Subscriptions::ACCOUNT_ENDPOINT, absint( $subscription_id ), wc_get_page_permalink( 'myaccount' ) );
	}
}
