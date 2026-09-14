#!/usr/bin/env bash
# One US zone running the Rootbound live-plant method (distance zones, climate packs and
# ship windows are calculated inside it), plus free local pickup at the Howell greenhouse.
set -euo pipefail
wp() { command wp --path=/var/www/html --user="${ADMIN_USER:-rootbound_admin}" "$@"; }

zone_id() {
  wp wc shipping_zone list --format=json \
    | php -r '$z=json_decode(stream_get_contents(STDIN),true); foreach($z as $r){ if($r["name"]===$argv[1]) echo $r["id"]; }' "$1"
}
ensure_zone() {
  local id; id="$(zone_id "$1")"
  [[ -z "$id" ]] && id="$(wp wc shipping_zone create --name="$1" --order="$2" --porcelain)"
  echo "$id"
}
add_method() {
  wp wc shipping_zone_method list "$1" --format=csv --fields=method_id | grep -q "^$2$" \
    || wp wc shipping_zone_method create "$1" --method_id="$2" >/dev/null
}

LOCAL="$(ensure_zone 'Greenhouse pickup area' 1)"
wp wc shipping_zone_location update "$LOCAL" --body='[{"code":"48843","type":"postcode"},{"code":"48855","type":"postcode"},{"code":"48116","type":"postcode"}]' >/dev/null 2>&1 || true
add_method "$LOCAL" local_pickup
add_method "$LOCAL" rootbound_live_plants

US="$(ensure_zone 'United States' 2)"
wp wc shipping_zone_location update "$US" --body='[{"code":"US","type":"country"}]' >/dev/null 2>&1 || true
add_method "$US" rootbound_live_plants

echo "Shipping zones: local=$LOCAL us=$US"
