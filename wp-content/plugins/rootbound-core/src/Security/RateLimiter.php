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

	/**
	 * @param int                  $capacity       Burst size.
	 * @param float                $refill_per_sec Sustained rate.
	 * @param callable():float|null $clock         Injected for tests.
	 */
	public function __construct(
		private KeyValueStore $store,
		private int $capacity,
		private float $refill_per_sec,
		?callable $clock = null
	) {
		$this->clock = $clock ?? static fn(): float => microtime( true );
	}
