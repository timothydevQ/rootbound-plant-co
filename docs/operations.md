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

**Any failure restores the code from the backup automatically.** Production deploys run through GitHub Actions `workflow_dispatch`, gated by an environment with required reviewers. A nightly job pulls an encrypted backup off-site; it is opt-in (repository variable `BACKUPS_ENABLED=true`) so it does not fail before the production secrets exist.

## Security layers

| Layer | Controls |
|---|---|
| Cloudflare | TLS 1.2+ (Full Strict), WAF (xmlrpc, secrets, PHP in uploads, user enumeration), country challenge on admin, non-US checkout challenge, rate limits on login, checkout and gift-card attempts, Turnstile |
| Origin | Cloudflare-only IP allowlist, no directory listing, sensitive files denied, PHP blocked in uploads |
| WordPress | `DISALLOW_FILE_EDIT/MODS`, Two-Factor plugin, login token buckets (per IP **and** per username), generic login errors, users API hidden |
| Application | Nonces + capability checks, all output escaped, prepared SQL, honeypot + Turnstile on public forms, gift codes hashed with a pepper and checked by checksum before lookup, atomic balance updates |
| Headers | CSP (report-only, then enforced), nosniff, frame-options, referrer and permissions policies, HSTS, `no-store` on cart/checkout/account |

**Incident playbook:**

1. Turn on Cloudflare "Under Attack" mode.
2. Turn on maintenance mode.
3. Rotate salts, API tokens and the Turnstile secret. **Do not rotate the gift card pepper.**
4. Run `wp core verify-checksums && wp plugin verify-checksums --all`.
5. Restore from the last clean backup if needed.
6. Review the Cloudflare security events.

## Performance budgets

| Metric | Budget | How |
|---|---|---|
| TTFB (cached HTML) | < 150 ms | Cloudflare edge plus tiered cache |
| LCP (mobile p75) | < 2.5 s | Hero image preload + `fetchpriority`, WebP sub-sizes, 2048px upload cap |
| CLS | < 0.05 | Fixed 4:5 image ratio, `font-display: swap` with preloads |
| INP | < 200 ms | No jQuery in theme JS, deferred scripts, no scroll handlers |
| Theme JS / CSS | ≤ 12 KB / ≤ 32 KB (minified) | CI bundle budget |
| Origin load from the countdown | ~50 req / 5 min | Ship-window API cached per state at the edge |

## Plugin management

- Every third-party plugin is declared in `composer.json` (WPackagist) and locked in `composer.lock`.
- `DISALLOW_FILE_MODS` in production means no wp-admin installs or updates.
- **Weekly:** `composer outdated` (`composer run outdated`).
- **Within 48 h:** security releases.
- **Major WooCommerce/Elementor releases:** wait for the .1, test on staging, and check WooCommerce → Status → Templates.
- **Keep the plugin count low.** Gift cards, back-in-stock, swatches, bundles and the quiz are usually five separate plugins; here they're about 1,500 lines of code we own and have tested.

| Plugin | Purpose |
|---|---|
| WooCommerce | Commerce engine (HPOS) |
| Elementor | Marketing pages |
| Stripe / PayPal Payments | Payment rails |
| Redis Object Cache | Persistent object cache (when the plan has Redis) |
| WP Mail SMTP | Authenticated transactional email (SPF/DMARC set in Terraform) |
| Two-Factor | 2FA for every admin and shop manager |

## Launch checklist

- [ ] `wp @production rootbound audit` passes
- [ ] Real-card test order → refund → gift card purchase → redemption → cancel (balance restored)
- [ ] Ship-window bar shows the right state (check the `X-RB-Geo` response header)
- [ ] `cf-cache-status: HIT` on a product page; `BYPASS`/`DYNAMIC` on checkout
- [ ] Back-in-stock: subscribe, restock, receive the email, unsubscribe link works
- [ ] Restricted-state list verified with current USDA/state rules
- [ ] Transactional email passes SPF/DKIM/DMARC
- [ ] `blog_public` set to 1
- [ ] CSP report-only reviewed for a week, then enforced
