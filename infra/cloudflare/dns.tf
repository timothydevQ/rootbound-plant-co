resource "cloudflare_record" "apex" {
  zone_id = local.zone_id
  name    = "@"
  type    = "A"
  content = var.origin_ip
  proxied = true
  comment = "GoDaddy cPanel origin"
}

resource "cloudflare_record" "www" {
  zone_id = local.zone_id
  name    = "www"
  type    = "CNAME"
  content = var.domain
  proxied = true
}

resource "cloudflare_record" "staging" {
  zone_id = local.zone_id
  name    = "staging"
  type    = "A"
  content = var.staging_ip != "" ? var.staging_ip : var.origin_ip
  proxied = true
}

resource "cloudflare_record" "spf" {
  zone_id = local.zone_id
  name    = "@"
  type    = "TXT"
  content = var.spf
}

resource "cloudflare_record" "dmarc" {
  zone_id = local.zone_id
  name    = "_dmarc"
  type    = "TXT"
  content = "v=DMARC1; p=quarantine; rua=mailto:dmarc@${var.domain}"
}
