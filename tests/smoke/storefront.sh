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
