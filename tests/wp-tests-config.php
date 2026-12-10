<?php

$database_environment = array(
	'DB_NAME'     => 'WORDPRESS_DB_NAME',
	'DB_USER'     => 'WORDPRESS_DB_USER',
	'DB_PASSWORD' => 'WORDPRESS_DB_PASSWORD',
	'DB_HOST'     => 'WORDPRESS_DB_HOST',
);

foreach ( $database_environment as $constant => $environment_variable ) {
	$value = getenv( $environment_variable );
	if ( false === $value || '' === $value ) {
		throw new RuntimeException( 'Missing required environment variable: ' . $environment_variable );
	}
	define( $constant, $value );
}

define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Mindello Gift Subscription Tests' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );

$wordpress_abspath = getenv( 'WP_TESTS_ABSPATH' );
if ( false === $wordpress_abspath || '' === $wordpress_abspath ) {
	$wordpress_abspath = '/var/www/html/';
}
define( 'ABSPATH', $wordpress_abspath );
