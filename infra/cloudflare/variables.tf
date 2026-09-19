variable "cloudflare_api_token" {
  description = "Token: Zone Read, DNS Edit, Zone Settings Edit, Cache Rules Edit, Zone WAF Edit, Workers Scripts Edit, Workers Routes Edit, Turnstile Edit."
  type        = string
  sensitive   = true
}

variable "account_id" {
  description = "Cloudflare account ID (dashboard sidebar) — needed for Workers and Turnstile."
  type        = string
}

variable "domain" {
  description = "Apex domain registered at GoDaddy, e.g. rootboundplants.com"
  type        = string
}

variable "origin_ip" {
  description = "GoDaddy hosting IPv4 (cPanel → General Information → Shared IP Address)."
  type        = string
}

variable "staging_ip" {
  description = "Optional separate staging server; empty = staging lives on the production host."
  type        = string
  default     = ""
}
