# Operations

## GoDaddy + Cloudflare setup

1. **GoDaddy cPanel:**
   - Install WordPress, or migrate the site.
   - Enable **SSH Access**, import your public key, and authorize it.
   - Turn on **AutoSSL** so the origin has a valid certificate.
2. **Local SSH:** copy `infra/godaddy/ssh-config.example` into `~/.ssh/config`. Then `wp @production cli info` should work from the repo.
3. **wp-config:** paste in `infra/godaddy/wp-config-production.php`, generate the gift card pepper, and add a cPanel cron job: `*/5 * * * * cd ~/public_html && wp cron event run --due-now`.
4. **Cloudflare:**
   - Add the site.
   - `cd infra/cloudflare`, copy `terraform.tfvars.example` to `terraform.tfvars`, and run `export TF_VAR_cloudflare_api_token=…`.
   - Run `terraform apply`.
5. **GoDaddy domain:** go to DNS → Nameservers → *Enter my own* and paste the `nameservers` output. Disable GoDaddy DNSSEC first.
6. **Put the Terraform outputs into wp-config:** `zone_id`, `turnstile_site_key`, and `terraform output -raw turnstile_secret`.
7. **After DNS is proxied:**
   - Merge `infra/godaddy/htaccess.production`.
   - Uncomment the Cloudflare-only origin lockdown.
   - Set `ROOTBOUND_BEHIND_CLOUDFLARE`.
8. Run `wp @production rootbound audit`.

## Deploys

```bash
./infra/godaddy/deploy.sh staging --dry-run
./infra/godaddy/deploy.sh staging
./infra/godaddy/deploy.sh production      # asks you to type the domain
```

1. **Preflight:** the audit must pass before anything changes.
2. **Backup:** code tarball plus a gzipped DB dump, kept in `~/backups/<stamp>` on the server.
3. **Maintenance on.**
4. **rsync:** only our plugin and theme plus Composer plugins. GoDaddy's own system plugins are excluded.
5. **Database and caches:**
   - DB and WooCommerce updates
   - Elementor CSS regenerated
   - rewrite rules and object cache flushed
6. **Maintenance off.**
7. **Cloudflare purge.**
8. **Smoke test** against the live URL.
