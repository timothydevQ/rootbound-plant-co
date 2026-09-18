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
