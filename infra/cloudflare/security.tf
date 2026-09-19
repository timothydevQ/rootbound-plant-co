resource "cloudflare_ruleset" "waf" {
  zone_id = local.zone_id
  name    = "Rootbound WAF"
  kind    = "zone"
  phase   = "http_request_firewall_custom"

  rules {
    description = "Block XML-RPC"
    expression  = "http.request.uri.path eq \"/xmlrpc.php\""
    action      = "block"
  }

  rules {
    description = "Block secrets, VCS dirs and PHP in uploads"
    expression  = "(http.request.uri.path contains \"/.env\") or (http.request.uri.path contains \"/.git\") or (http.request.uri.path contains \"wp-config\") or (starts_with(http.request.uri.path, \"/wp-content/uploads/\") and http.request.uri.path.extension eq \"php\")"
    action      = "block"
  }

  rules {
    description = "Challenge admin + login from outside allowed countries"
    expression  = "((starts_with(http.request.uri.path, \"/wp-admin\") and http.request.uri.path ne \"/wp-admin/admin-ajax.php\") or http.request.uri.path eq \"/wp-login.php\") and not ip.geoip.country in {${join(" ", formatlist("\"%s\"", var.admin_countries))}}"
    action      = "managed_challenge"
  }

  rules {
    description = "Block user enumeration"
    expression  = "(starts_with(http.request.uri.path, \"/wp-json/wp/v2/users\") and not http.cookie contains \"wordpress_logged_in_\") or (http.request.uri.query contains \"author=\" and not starts_with(http.request.uri.path, \"/wp-admin\"))"
    action      = "block"
  }

  rules {
    description = "Live plants ship US-only: challenge non-US checkout traffic (card-testing is mostly foreign)"
    expression  = "(http.request.uri.query contains \"wc-ajax=checkout\" or http.request.uri.query contains \"wc-ajax=rb_apply_giftcard\") and ip.geoip.country ne \"US\""
    action      = "managed_challenge"
  }
}

# Plan limits: Free = 1 rule / 10s window; Pro = 2 rules / 60s. Tune to your plan.
resource "cloudflare_ruleset" "rate_limits" {
  zone_id = local.zone_id
  name    = "Rootbound rate limits"
  kind    = "zone"
  phase   = "http_ratelimit"

  rules {
    description = "Checkout + gift card guessing"
    expression  = "(http.request.uri.query contains \"wc-ajax=checkout\" or http.request.uri.query contains \"wc-ajax=rb_apply_giftcard\" or http.request.uri.path eq \"/wp-login.php\") and http.request.method eq \"POST\""
    action      = "managed_challenge"
    ratelimit {
      characteristics     = ["ip.src", "cf.colo.id"]
      period              = 60
      requests_per_period = 8
      mitigation_timeout  = 600
    }
  }
}
