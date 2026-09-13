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

FOLIAGE="$(cat_id foliage 'Foliage')"; PETSAFE="$(cat_id pet-safe 'Pet-safe')"
TREES="$(cat_id trees 'Indoor trees')"; BUNDLE="$(cat_id bundle-eligible 'Mix & match')"; GIFT="$(cat_id gifts 'Gifts')"

# sku | name | price | pot inches | weight lb | light | water | difficulty(1-3) | pet_safe | categories | blurb
plant() {
  local sku=$1 name=$2 price=$3 pot=$4 lb=$5 light=$6 water=$7 diff=$8 pet=$9 cats=${10} blurb=${11}
  exists "$sku" && { echo "  skip $sku"; return; }
  local id
  id="$(wp wc product create --sku="$sku" --name="$name" --type=simple --regular_price="$price" \
    --weight="$lb" --dimensions="{\"length\":\"$((pot+2))\",\"width\":\"$((pot+2))\",\"height\":\"$((pot*2+4))\"}" \
    --categories="$cats" --short_description="$blurb" --manage_stock=true --stock_quantity=25 --porcelain)"
  wp post meta update "$id" _rb_care --format=json \
    "{\"light\":\"$light\",\"water\":\"$water\",\"difficulty\":$diff,\"pet_safe\":$pet,\"pot_inches\":$pot,\"humidity\":\"medium\"}" >/dev/null
  echo "  + $name"
}
