<?php
/**
 * Cloudflare Turnstile verification (privacy-friendly CAPTCHA alternative).
 * Keys come from Terraform (`cloudflare_turnstile_widget`) via wp-config constants.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

defined( 'ABSPATH' ) || exit;

final class Turnstile {
