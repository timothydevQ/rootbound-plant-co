# Cloudflare for rootboundplants.com: DNS → GoDaddy origin, TLS, edge caching tuned for
# WooCommerce, WAF + rate limits, Turnstile (bot protection) and the geo-hint Worker.
# Provider v4 (v5 renamed most resources).

terraform {
  required_version = ">= 1.6"
  required_providers {
    cloudflare = {
      source  = "cloudflare/cloudflare"
      version = "~> 4.40"
    }
  }
}

provider "cloudflare" {
  api_token = var.cloudflare_api_token
}

data "cloudflare_zone" "site" {
  name = var.domain
}

locals {
  zone_id = data.cloudflare_zone.site.id

  # Never serve these from (or store them in) the edge cache.
  dynamic_expression = join(" or ", [
    "starts_with(http.request.uri.path, \"/cart\")",
    "starts_with(http.request.uri.path, \"/checkout\")",
    "starts_with(http.request.uri.path, \"/my-account\")",
    "starts_with(http.request.uri.path, \"/wp-admin\")",
    "http.request.uri.path eq \"/wp-login.php\"",
    "http.request.uri.query contains \"wc-ajax\"",
    "http.request.uri.query contains \"add-to-cart\"",
    "http.request.uri.query contains \"rb_unsub\"",
    "http.cookie contains \"wordpress_logged_in_\"",
    "http.cookie contains \"woocommerce_items_in_cart\"",
    "http.cookie contains \"wp_woocommerce_session_\"",
    "http.request.method ne \"GET\"",
  ])

  # Public, cache-friendly API endpoints (they send their own s-maxage).
  cacheable_api = "(http.request.uri.path eq \"/wp-json/rootbound/v1/plant-finder\" or http.request.uri.path eq \"/wp-json/rootbound/v1/ship-window\")"
}
