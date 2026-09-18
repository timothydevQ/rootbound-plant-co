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

# ---------- Cache rules ----------
resource "cloudflare_ruleset" "cache" {
  zone_id = local.zone_id
  name    = "Rootbound cache"
  kind    = "zone"
  phase   = "http_request_cache_settings"

  rules {
    description = "Bypass: carts, checkout, accounts, admin, sessions"
    expression  = local.dynamic_expression
    action      = "set_cache_settings"
    action_parameters { cache = false }
  }

  rules {
    description = "Public APIs: honour origin s-maxage (Plant Finder, ship window)"
    expression  = "${local.cacheable_api} and not (${local.dynamic_expression})"
    action      = "set_cache_settings"
    action_parameters {
      cache = true
      edge_ttl { mode = "respect_origin" }
    }
  }

  rules {
    description = "Hashed assets + uploads: 1 year"
    expression  = "http.request.uri.path.extension in {\"css\" \"js\" \"woff2\" \"webp\" \"avif\" \"jpg\" \"jpeg\" \"png\" \"svg\"}"
    action      = "set_cache_settings"
    action_parameters {
      cache = true
      edge_ttl {
        mode    = "override_origin"
        default = 31536000
      }
      browser_ttl {
        mode    = "override_origin"
        default = 31536000
      }
    }
  }

  rules {
    description = "Anonymous HTML"
    expression  = "not starts_with(http.request.uri.path, \"/wp-json\") and not (${local.dynamic_expression})"
    action      = "set_cache_settings"
    action_parameters {
      cache = true
      edge_ttl {
        mode    = "override_origin"
        default = var.edge_html_ttl
      }
      browser_ttl { mode = "bypass" }
      cache_key {
        ignore_query_strings_order = true
        custom_key {
          query_string {
            exclude = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "utm_term", "gclid", "fbclid"]
          }
        }
      }
    }
  }
}

# ---------- Geo-hint Worker ----------
resource "cloudflare_workers_script" "geo_hint" {
  account_id = var.account_id
  name       = "rootbound-geo-hint"
  content    = file("${path.module}/workers/geo-hint.js")
  module     = true
}

resource "cloudflare_workers_route" "geo_hint" {
  zone_id     = local.zone_id
  pattern     = "*${var.domain}/*" # apex, www and staging
  script_name = cloudflare_workers_script.geo_hint.name
}

# Don't run the Worker on assets/APIs/admin (saves invocations; only HTML needs the hint).
resource "cloudflare_workers_route" "skip_assets" {
  for_each = toset(["wp-content/*", "wp-includes/*", "wp-json/*", "wp-admin/*"])
  zone_id  = local.zone_id
  pattern  = "*${var.domain}/${each.value}"
  # no script_name = Worker disabled on this route
}

# ---------- Turnstile (back-in-stock form, can be reused for login/contact) ----------
resource "cloudflare_turnstile_widget" "forms" {
  account_id = var.account_id
  name       = "Rootbound forms"
  domains    = [var.domain, "staging.${var.domain}"]
  mode       = "managed"
}
