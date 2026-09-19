output "nameservers" {
  description = "Set these at GoDaddy: Domain → DNS → Nameservers → Change → Enter my own."
  value       = data.cloudflare_zone.site.name_servers
}

output "zone_id" {
  description = "ROOTBOUND_CF_ZONE_ID in wp-config.php"
  value       = local.zone_id
}

output "turnstile_site_key" {
  description = "ROOTBOUND_TURNSTILE_SITE_KEY"
  value       = cloudflare_turnstile_widget.forms.id
}

output "turnstile_secret" {
  description = "ROOTBOUND_TURNSTILE_SECRET (terraform output -raw turnstile_secret)"
  value       = cloudflare_turnstile_widget.forms.secret
  sensitive   = true
}
