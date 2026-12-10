#!/bin/sh
set -eu

cd /var/www/html

wp() {
	command wp --allow-root "$@"
}

until [ -f wp-config.php ]; do
	sleep 2
done

until wp db check --skip-ssl; do
	echo "Waiting for the WordPress database..." >&2
	sleep 2
done

if ! wp core is-installed; then
	wp core install \
		--url="http://localhost:8080" \
		--title="Mindello Gift Subscriptions" \
		--admin_user="admin" \
		--admin_password="admin" \
		--admin_email="admin@example.com" \
		--locale="en_US" \
		--skip-email
fi

for plugin in woocommerce subscriptions-for-woocommerce; do
	if ! wp plugin is-installed "$plugin"; then
		wp plugin install "$plugin"
	fi

	if ! wp plugin is-active "$plugin"; then
		wp plugin activate "$plugin"
	fi
done

wp plugin activate mindello-gift-subscription
echo "WordPress and required plugins are ready."
