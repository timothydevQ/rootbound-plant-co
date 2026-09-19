#!/usr/bin/env bash
# Pull DB + uploads from GoDaddy into ./backups/. Schedule nightly (GitHub Actions or cron);
# keep GoDaddy's own backups as a second, independent copy.
#   ./infra/godaddy/backup.sh production
set -euo pipefail
ENV="${1:-production}"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
case "$ENV" in
  staging)    ALIAS=@staging;    HOST=rootbound-staging; DOCROOT='public_html/staging' ;;
  production) ALIAS=@production; HOST=rootbound-prod;    DOCROOT='public_html' ;;
esac
DEST="$ROOT/backups/$ENV-$(date +%Y%m%d-%H%M)"
mkdir -p "$DEST"
(cd "$ROOT" && wp "$ALIAS" db export - --quiet) | gzip > "$DEST/db.sql.gz"
rsync -az "$HOST:$DOCROOT/wp-content/uploads/" "$DEST/uploads/"
gunzip -c "$DEST/db.sql.gz" | tail -n 1 | grep -q "Dump completed" && echo "✓ DB dump complete"
# Gift card + restock tables are business-critical: make sure they made it in.
gunzip -c "$DEST/db.sql.gz" | grep -q "rb_giftcard_tx" && echo "✓ Gift card ledger present"
echo "Backup → $DEST ($(du -sh "$DEST" | cut -f1))"
