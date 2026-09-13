#!/usr/bin/env bash
# Seeds plants with structured care profiles (drive the Plant Finder, care tab, badges and
# care-reminder emails), a pot-size variable product, a state-restricted citrus, and a gift card.
set -euo pipefail
wp() { command wp --path=/var/www/html --user="${ADMIN_USER:-rootbound_admin}" "$@"; }

exists() { [[ -n "$(wp wc product list --sku="$1" --field=id 2>/dev/null)" ]]; }
cat_id() {
  local slug="$1" name="$2" id
  id="$(wp wc product_cat list --slug="$slug" --field=id | head -n1)"
  [[ -z "$id" ]] && id="$(wp wc product_cat create --name="$name" --slug="$slug" --porcelain)"
  echo "$id"
}
