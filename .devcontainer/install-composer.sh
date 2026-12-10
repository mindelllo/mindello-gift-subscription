#!/bin/sh
set -eu

if command -v composer >/dev/null 2>&1; then
	exit 0
fi

curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm -f /tmp/composer-setup.php
