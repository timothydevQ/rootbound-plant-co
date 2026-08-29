<?php
/**
 * Token-bucket rate limiter (pure, unit tested). Protects the REST endpoints (plant finder,
 * back-in-stock signups), gift-card redemption (stops code guessing) and logins.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

final class RateLimiter {

	/** @var callable():float */
	private $clock;
