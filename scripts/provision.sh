#!/usr/bin/env bash
# Idempotent store setup. Run inside the cli container:  make provision
set -euo pipefail

: "${SITE_URL:=http://localhost:8090}"
: "${SITE_TITLE:=Rootbound Plant Co.}"
: "${ADMIN_USER:=rootbound_admin}"
: "${ADMIN_EMAIL:=admin@rootbound.local}"
: "${ADMIN_PASSWORD:?Set ADMIN_PASSWORD in .env}"

wp() { command wp --path=/var/www/html "$@"; }
step() { printf '\n\033[1;32m==>\033[0m %s\n' "$*"; }

step "WordPress core"
wp core is-installed 2>/dev/null || wp core install --url="$SITE_URL" --title="$SITE_TITLE" \
  --admin_user="$ADMIN_USER" --admin_email="$ADMIN_EMAIL" --admin_password="$ADMIN_PASSWORD" --skip-email
wp option update timezone_string 'America/Detroit'
wp option update blog_public 0
wp option update default_comment_status closed
wp plugin delete hello akismet 2>/dev/null || true

step "Apache hardening (.htaccess) — same file GoDaddy production uses"
if [[ -f /config/htaccess.production ]] && ! grep -q 'Rootbound hardening' /var/www/html/.htaccess 2>/dev/null; then
  { cat /config/htaccess.production; echo; cat /var/www/html/.htaccess 2>/dev/null || true; } > /tmp/htaccess && cp /tmp/htaccess /var/www/html/.htaccess
fi
wp rewrite structure '/%postname%/' --hard

step "Plugins + theme (installed by Composer)"
wp plugin activate woocommerce elementor redis-cache two-factor
wp plugin activate woocommerce-gateway-stripe woocommerce-paypal-payments 2>/dev/null || echo "  (gateway plugins missing — run composer install)"
wp plugin activate rootbound-core
wp theme activate rootbound-elementor
wp redis enable 2>/dev/null || true
