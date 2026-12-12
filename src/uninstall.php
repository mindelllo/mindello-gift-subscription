<?php
/**
 * Uninstall routine for Mindello - Gift Subscriptions.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mgws_allowed_roles' );
delete_option( 'mgws_rewrite_version' );
delete_option( 'mgws_db_version' );
delete_option( 'mgs_allowed_roles' );
delete_option( 'mgs_rewrite_version' );
