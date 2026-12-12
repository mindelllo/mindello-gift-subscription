<?php
/**
 * Data migration from legacy mgs_ prefix to mgws_ prefix.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mindello_Gift_Subscription_Migrator {
	const DB_VERSION = '1';
	const BATCH_SIZE = 100;

	/**
	 * Migrate legacy plugin options when needed.
	 *
	 * @return void
	 */
	public function migrate_options() {
		$legacy_roles = get_option( 'mgs_allowed_roles', null );
		if ( null !== $legacy_roles ) {
			if ( false === get_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES, false ) ) {
				update_option( Mindello_Gift_Subscriptions::OPTION_ALLOWED_ROLES, $legacy_roles );
			}
			delete_option( 'mgs_allowed_roles' );
		}

		if ( false !== get_option( 'mgs_rewrite_version', false ) ) {
			delete_option( 'mgs_rewrite_version' );
		}
	}

	/**
	 * Run one-time migrations for options, orders, and subscriptions.
	 *
	 * @return void
	 */
	public function maybe_migrate() {
		if ( self::DB_VERSION === get_option( Mindello_Gift_Subscriptions::OPTION_DB_VERSION ) ) {
			return;
		}

		$this->migrate_options();

		if ( ! function_exists( 'wc_get_orders' ) ) {
			return;
		}

		$this->migrate_order_meta();
		update_option( Mindello_Gift_Subscriptions::OPTION_DB_VERSION, self::DB_VERSION );
	}

	/**
	 * Migrate legacy _mgs_* order and subscription metadata to _mgws_*.
	 *
	 * @return void
	 */
	private function migrate_order_meta() {
		$meta_map = array(
			'_mgs_recipient_user_id'   => Mindello_Gift_Subscriptions::ORDER_RECIPIENT_META,
			'_mgs_purchaser_user_id'   => Mindello_Gift_Subscriptions::SUBSCRIPTION_PURCHASER_META,
			'_mgs_beneficiary_user_id' => Mindello_Gift_Subscriptions::SUBSCRIPTION_BENEFICIARY_META,
		);
		$order_types = array( 'shop_order', 'wps_subscriptions' );

		foreach ( $order_types as $order_type ) {
			foreach ( $meta_map as $legacy_key => $new_key ) {
				$this->migrate_meta_key_for_order_type( $order_type, $legacy_key, $new_key );
			}
		}
	}

	/**
	 * Migrate a single legacy metadata key in batches for an order type.
	 *
	 * @param string $order_type WooCommerce order/subscription type.
	 * @param string $legacy_key Legacy meta key.
	 * @param string $new_key    New meta key.
	 * @return void
	 */
	private function migrate_meta_key_for_order_type( $order_type, $legacy_key, $new_key ) {
		do {
			$orders = wc_get_orders(
				array(
					'type'       => $order_type,
					'limit'      => self::BATCH_SIZE,
					'paginate'   => false,
					'return'     => 'objects',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-time upgrade migration for legacy metadata keys.
					'meta_query' => array(
						array(
							'key'     => $legacy_key,
							'compare' => 'EXISTS',
						),
					),
				)
			);

			if ( empty( $orders ) || ! is_array( $orders ) ) {
				break;
			}

			$migrated_in_batch = 0;
			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order ) {
					continue;
				}

				$legacy_value = $order->get_meta( $legacy_key, true );
				if ( '' === (string) $order->get_meta( $new_key, true ) && '' !== (string) $legacy_value ) {
					$order->update_meta_data( $new_key, $legacy_value );
				}

				$order->delete_meta_data( $legacy_key );
				$order->save();
				++$migrated_in_batch;
			}
		} while ( $migrated_in_batch >= self::BATCH_SIZE );
	}
}
