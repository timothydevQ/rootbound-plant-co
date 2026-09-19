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
