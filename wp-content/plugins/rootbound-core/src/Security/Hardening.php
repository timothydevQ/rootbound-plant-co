<?php
/**
 * WordPress hardening: security headers, XML-RPC off, user enumeration blocked,
 * login rate limiting (token bucket per IP and per username).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

defined( 'ABSPATH' ) || exit;

final class Hardening {
