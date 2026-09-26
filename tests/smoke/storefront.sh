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
