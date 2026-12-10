FROM wordpress:php8.3-apache

RUN apt-get update \
	&& apt-get install -y --no-install-recommends faketime \
	&& rm -rf /var/lib/apt/lists/* \
	&& pecl install xdebug \
	&& docker-php-ext-enable xdebug
