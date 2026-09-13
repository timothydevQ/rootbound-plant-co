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

step "WooCommerce"
wp option update woocommerce_store_address "214 Greenhouse Rd"
wp option update woocommerce_store_city "Howell"
wp option update woocommerce_default_country "US:MI"
wp option update woocommerce_store_postcode "48843"
wp option update woocommerce_currency "USD"
wp option update woocommerce_weight_unit "lbs"
wp option update woocommerce_dimension_unit "in"
wp option update woocommerce_calc_taxes "yes"
wp option update woocommerce_enable_guest_checkout "yes"
wp option update woocommerce_enable_ajax_add_to_cart "yes"
wp option update woocommerce_custom_orders_table_enabled "yes"
wp option update woocommerce_ship_to_countries "specific"
wp option update woocommerce_specific_ship_to_countries --format=json '["US"]'   # live plants: domestic only
wp option update woocommerce_coming_soon "no" 2>/dev/null || true
wp wc tool run install_pages --user="$ADMIN_USER" >/dev/null || true

step "Classic cart + checkout (gift card field, gift options and checkout rules hook into them)"
wp post update "$(wp option get woocommerce_cart_page_id)" --post_content='<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->'
wp post update "$(wp option get woocommerce_checkout_page_id)" --post_content='<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->'

step "Plant Finder page"
if [[ -z "$(wp post list --post_type=page --name=plant-finder --field=ID)" ]]; then
  wp post create --post_type=page --post_status=publish --post_title='Find your plant' --post_name=plant-finder \
    --post_content='<!-- wp:shortcode -->[rootbound_plant_finder]<!-- /wp:shortcode -->' >/dev/null
fi

step "Shipping"
bash /scripts/setup-shipping.sh

step "Payments (sandbox)"
wp option update woocommerce_cod_settings --format=json '{"enabled":"no"}'
if [[ -n "${STRIPE_TEST_SECRET_KEY:-}" ]]; then
  STRIPE_JSON="$(php -r 'echo json_encode(["enabled"=>"yes","testmode"=>"yes","test_publishable_key"=>getenv("STRIPE_TEST_PUBLISHABLE_KEY"),"test_secret_key"=>getenv("STRIPE_TEST_SECRET_KEY"),"payment_request"=>"yes"]);')"
  wp option update woocommerce_stripe_settings --format=json "$STRIPE_JSON"
fi

step "Rootbound settings"
wp option update rootbound_core --format=json '{
  "ship_days": [1, 2, 3],
  "ship_cutoff_hour": 12,
  "max_transit_days": 3,
  "holidays": ["2026-11-26", "2026-12-25", "2027-01-01"],
  "bundle_category": "bundle-eligible",
  "bundle_tiers": {"3": 10, "5": 15},
  "care_reminder_days": 10,
  "giftcard_expiry_years": 5
}'

step "Catalog"
bash /scripts/seed-catalog.sh

wp cache flush
printf '\nDone → %s  |  admin: %s/wp-admin  |  mail: http://localhost:8026\n' "$SITE_URL" "$SITE_URL"
