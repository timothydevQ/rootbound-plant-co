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

plant RB-POTHOS-4   "Golden Pothos"          18 4  1.5 low    medium 1 false "[{\"id\":$FOLIAGE},{\"id\":$BUNDLE}]" "Trailing, forgiving, and happy almost anywhere."
plant RB-SNAKE-6    "Snake Plant 'Laurentii'" 34 6 3.5 low    low    1 false "[{\"id\":$FOLIAGE},{\"id\":$BUNDLE}]" "Thrives on neglect. Water every 2–3 weeks."
plant RB-CALATHEA-6 "Calathea Medallion"     38 6  3.0 medium high   3 true  "[{\"id\":$FOLIAGE},{\"id\":$PETSAFE}]" "Painted leaves that fold up at night. Loves humidity."
plant RB-SPIDER-4   "Spider Plant"           16 4  1.2 medium medium 1 true  "[{\"id\":$PETSAFE},{\"id\":$BUNDLE}]" "Pet-safe, fast-growing, makes babies you can share."
plant RB-PEPEROMIA-4 "Peperomia 'Hope'"      19 4  1.0 medium low    1 true  "[{\"id\":$PETSAFE},{\"id\":$BUNDLE}]" "Coin-shaped succulent leaves. Perfect desk plant."
plant RB-FIDDLE-10  "Fiddle Leaf Fig"        89 10 14  bright medium 3 false "[{\"id\":$TREES}]" "The statement tree. Wants bright light and consistency."
plant RB-LEMON-8    "Meyer Lemon Tree"       79 8  9   bright medium 2 false "[{\"id\":$TREES}]" "Fragrant blooms and real lemons indoors."

# Example agricultural restriction (illustrative — verify current USDA/state citrus rules before launch).
LEMON="$(wp wc product list --sku=RB-LEMON-8 --field=id)"
wp post meta update "$LEMON" _rb_restricted_states --format=json '["CA","AZ","TX","FL","LA","HI"]' >/dev/null

# Variable product: one plant, three pot sizes (rendered as swatches by the theme).
if ! exists RB-MONSTERA; then
  PID="$(wp wc product create --sku=RB-MONSTERA --name='Monstera Deliciosa' --type=variable \
    --categories="[{\"id\":$FOLIAGE}]" --short_description='Split-leaf icon. Fast-growing in bright, indirect light.' \
    --attributes='[{"name":"Pot size","options":["4 in","6 in","10 in"],"visible":true,"variation":true}]' --porcelain)"
  wp post meta update "$PID" _rb_care --format=json '{"light":"medium","water":"medium","difficulty":2,"pet_safe":false,"pot_inches":6,"humidity":"medium"}' >/dev/null
  for row in "4 in|24|1.5|4" "6 in|48|4|6" "10 in|129|15|10"; do
    IFS='|' read -r size price lb pot <<<"$row"
    wp wc product_variation create "$PID" --regular_price="$price" --weight="$lb" --manage_stock=true --stock_quantity=12 \
      --sku="RB-MONSTERA-${pot}" --attributes="[{\"name\":\"Pot size\",\"option\":\"$size\"}]" >/dev/null
  done
  echo "  + Monstera Deliciosa (3 pot sizes)"
fi

# Out-of-stock plant to demo back-in-stock alerts.
if ! exists RB-STRING-PEARLS; then
  id="$(wp wc product create --sku=RB-STRING-PEARLS --name='String of Pearls' --type=simple --regular_price=26 \
    --weight=1 --categories="[{\"id\":$FOLIAGE}]" --manage_stock=true --stock_quantity=0 --porcelain)"
  wp post meta update "$id" _rb_care --format=json '{"light":"bright","water":"low","difficulty":2,"pet_safe":false,"pot_inches":4,"humidity":"low"}' >/dev/null
  echo "  + String of Pearls (out of stock)"
fi

# Gift card: virtual, variable denominations.
if ! exists RB-GIFTCARD; then
  GC="$(wp wc product create --sku=RB-GIFTCARD --name='Rootbound Gift Card' --type=variable --virtual=true \
    --categories="[{\"id\":$GIFT}]" --short_description='Delivered by email. Never goes out of style, unlike that ZZ plant you forgot to water.' \
    --attributes='[{"name":"Amount","options":["$25","$50","$100"],"visible":true,"variation":true}]' --porcelain)"
  wp post meta update "$GC" _rb_is_giftcard yes >/dev/null
  for a in 25 50 100; do
    wp wc product_variation create "$GC" --regular_price="$a" --virtual=true --sku="RB-GIFTCARD-$a" \
      --attributes="[{\"name\":\"Amount\",\"option\":\"\$$a\"}]" >/dev/null
  done
  echo "  + Gift card (\$25/\$50/\$100)"
fi
echo "Catalog seeded."
