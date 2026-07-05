FROM wordpress:6-php8.3-apache

# Redis for the object cache, msmtp so WooCommerce mail goes to Mailpit,
# and the Apache modules GoDaddy cPanel enables (expires, headers, rewrite).
RUN pecl install redis \
 && docker-php-ext-enable redis \
 && apt-get update && apt-get install -y --no-install-recommends msmtp && rm -rf /var/lib/apt/lists/* \
 && printf 'account default\nhost mailpit\nport 1025\nfrom shop@rootbound.local\n' > /etc/msmtprc \
 && a2enmod expires headers rewrite

COPY php.ini /usr/local/etc/php/conf.d/zz-rootbound.ini
