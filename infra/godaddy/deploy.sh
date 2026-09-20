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
