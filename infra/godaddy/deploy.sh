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

log "Build"
(cd "$ROOT" && composer install --no-dev --optimize-autoloader --no-interaction --quiet)
(cd "$ROOT/wp-content/themes/rootbound-elementor" && npm ci --silent && npm run build --silent)

log "Preflight"
wpr core is-installed
wpr rootbound audit || { echo "Audit has critical failures on $ENV — fix before deploying."; exit 1; }

log "Backup → ~/backups/$STAMP"
ssh "$HOST" "mkdir -p ~/backups/$STAMP && cd $DOCROOT && tar -czf ~/backups/$STAMP/code.tgz wp-content/plugins wp-content/themes wp-content/mu-plugins"
wpr db export - | gzip > "/tmp/rootbound-$ENV-$STAMP.sql.gz"
scp -q "/tmp/rootbound-$ENV-$STAMP.sql.gz" "$HOST:~/backups/$STAMP/db.sql.gz" && rm -f "/tmp/rootbound-$ENV-$STAMP.sql.gz"

rollback() {
  log "FAILED — restoring code from ~/backups/$STAMP"
  ssh "$HOST" "cd $DOCROOT && tar -xzf ~/backups/$STAMP/code.tgz"
  wpr maintenance-mode deactivate || true
  wpr cache flush || true
  exit 1
}
trap rollback ERR

RSYNC=(-az --delete --checksum --exclude-from="$ROOT/infra/godaddy/rsync-exclude.txt")
[[ "$DRY" == --dry-run ]] && RSYNC+=(--dry-run --itemize-changes) || wpr maintenance-mode activate

log "Sync"
for dir in wp-content/plugins wp-content/themes wp-content/mu-plugins; do
  rsync "${RSYNC[@]}" "$ROOT/$dir/" "$HOST:$DOCROOT/$dir/"
done
if [[ "$DRY" == --dry-run ]]; then trap - ERR; log "Dry run done."; exit 0; fi

log "Migrate"
wpr core update-db --quiet
wpr wc update --quiet || true
wpr plugin activate woocommerce elementor rootbound-core
wpr theme activate rootbound-elementor
wpr elementor flush-css 2>/dev/null || true
wpr rewrite flush
wpr cache flush
wpr maintenance-mode deactivate

log "Edge"
wpr rootbound purge || echo "  (Cloudflare purge not configured on $ENV)"

log "Smoke test"
bash "$ROOT/tests/smoke/storefront.sh" "$URL"

trap - ERR
ssh "$HOST" "find ~/backups -maxdepth 1 -mindepth 1 -type d -mtime +14 -exec rm -rf {} +" || true
log "Deployed $ENV at $STAMP"
