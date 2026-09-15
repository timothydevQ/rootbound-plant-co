# ---------- Zone settings ----------
resource "cloudflare_zone_settings_override" "site" {
  zone_id = local.zone_id
  settings {
    ssl                      = "strict" # needs a valid cert on GoDaddy (AutoSSL or Cloudflare Origin CA)
    always_use_https         = "on"
    automatic_https_rewrites = "on"
    min_tls_version          = "1.2"
    tls_1_3                  = "on"
    http3                    = "on"
    brotli                   = "on"
    early_hints              = "on"
    rocket_loader            = "off" # breaks checkout/payment iframes
    browser_cache_ttl        = 0     # respect origin headers
    security_level           = "medium"
  }
}

resource "cloudflare_tiered_cache" "site" {
  zone_id    = local.zone_id
  cache_type = "smart"
}
