#!/usr/bin/env bash
# Deploy to GoDaddy cPanel over SSH, driven by the WP-CLI aliases in wp-cli.yml.
#
#   ./infra/godaddy/deploy.sh staging [--dry-run]
#   ./infra/godaddy/deploy.sh production
#
# Steps: build → preflight (`wp @env rootbound audit`) → backup DB + code → maintenance on →
# rsync our plugin/theme + Composer plugins → DB updates → caches + Cloudflare purge →
# maintenance off → smoke test. Any failure rolls the code back from the backup.
set -euo pipefail

ENV="${1:?usage: deploy.sh staging|production [--dry-run]}"
DRY="${2:-}"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
case "$ENV" in
  staging)    ALIAS=@staging;    HOST=rootbound-staging; DOCROOT='~/public_html/staging'; URL=https://staging.rootboundplants.com ;;
  production) ALIAS=@production; HOST=rootbound-prod;    DOCROOT='~/public_html';         URL=https://rootboundplants.com ;;
  *) echo "unknown env $ENV"; exit 1 ;;
esac
STAMP="$(date +%Y%m%d-%H%M%S)"
wpr() { (cd "$ROOT" && wp "$ALIAS" "$@"); }       # remote WP-CLI through the alias
log() { printf '\033[1;32m==>\033[0m %s\n' "$*"; }

if [[ "$ENV" == production && "$DRY" != --dry-run ]]; then
  read -r -p "Deploy to PRODUCTION ($URL)? Type the domain to confirm: " ok
  [[ "$ok" == "rootboundplants.com" ]] || { echo "aborted"; exit 1; }
fi
