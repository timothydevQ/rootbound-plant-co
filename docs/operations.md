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
