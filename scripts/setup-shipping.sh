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
