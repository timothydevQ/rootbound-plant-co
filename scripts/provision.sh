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
