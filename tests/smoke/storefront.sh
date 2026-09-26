#!/usr/bin/env bash
# End-to-end smoke test against a running site (local Docker, staging, or production).
#   tests/smoke/storefront.sh http://localhost:8090
set -uo pipefail
BASE="${1:-http://localhost:8090}"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
pass=0; fail=0
ok()   { echo "  ✓ $1"; pass=$((pass + 1)); }
bad()  { echo "  ✗ $1"; fail=$((fail + 1)); }
check() { if eval "$2" >/dev/null 2>&1; then ok "$1"; else bad "$1"; fi; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

echo "Pages"
for p in / /shop/ /plant-finder/ /product/golden-pothos/ /cart/ /checkout/; do
  c=$(code -L "$BASE$p"); [[ "$c" == 200 ]] && ok "$p 200" || bad "$p → $c"
done

echo "Security"
H="$(curl -sI "$BASE/")"
check "nosniff header"        "grep -qi '^x-content-type-options: nosniff' <<<\"\$H\""
check "CSP (report-only)"     "grep -qi 'content-security-policy' <<<\"\$H\""
check "xmlrpc blocked"        "[[ \$(code -X POST $BASE/xmlrpc.php) =~ ^(403|404|405)$ ]]"
check "users API hidden"      "[[ \$(code $BASE/wp-json/wp/v2/users) =~ ^(401|403|404)$ ]]"
check "wp-config not served"  "[[ \$(code $BASE/wp-config.php) =~ ^(403|404)$ ]]"

echo "APIs"
SW="$(curl -s "$BASE/wp-json/rootbound/v1/ship-window?state=TX")"
check "ship-window returns a ship date"    "grep -q '\"ship_date\":\"20' <<<\"\$SW\""
check "ship-window is edge-cacheable"      "curl -sI '$BASE/wp-json/rootbound/v1/ship-window?state=TX' | grep -qi 's-maxage=300'"
PF="$(curl -s "$BASE/wp-json/rootbound/v1/plant-finder?light=medium&experience=beginner&pets=1")"
check "plant finder recommends pet-safe plants" "grep -q 'Non-toxic' <<<\"\$PF\""
check "plant finder validates input"       "[[ \$(code '$BASE/wp-json/rootbound/v1/plant-finder?light=dark&experience=x') == 400 ]]"
check "restock honeypot swallows bots"     "[[ \$(code -X POST -H 'Content-Type: application/json' -d '{\"product_id\":1,\"email\":\"a@b.co\",\"website\":\"spam\"}' $BASE/wp-json/rootbound/v1/restock) == 200 ]]"

echo "Cart + checkout"
PID=$(curl -s "$BASE/wp-json/wc/store/v1/products?search=Pothos" | php -r '$j=json_decode(stream_get_contents(STDIN),true); echo $j[0]["id"] ?? "";')
check "Store API finds Golden Pothos" "[[ -n '$PID' ]]"
curl -s -c "$JAR" -b "$JAR" -o /dev/null "$BASE/?add-to-cart=$PID&quantity=2"
CART="$(curl -s -c "$JAR" -b "$JAR" "$BASE/cart/")"
check "item in cart"                 "grep -q 'Golden Pothos' <<<\"\$CART\""
check "bundle nudge shown"           "grep -q 'rb-bundle' <<<\"\$CART\""
CO="$(curl -s -b "$JAR" "$BASE/checkout/")"
check "checkout uncacheable"         "curl -sI -b '$JAR' $BASE/checkout/ | grep -qi 'cache-control:.*no-store'"
check "gift card field present"      "grep -q 'rb_gc_code' <<<\"\$CO\""
check "gift options present"         "grep -q 'rb_is_gift' <<<\"\$CO\""
check "care-tips opt-in unticked"    "grep -q 'name=\"rb_care_optin\"' <<<\"\$CO\" && ! grep -q 'name=\"rb_care_optin\"[^>]*checked' <<<\"\$CO\""

echo; echo "passed=$pass failed=$fail"
[[ $fail -eq 0 ]]
