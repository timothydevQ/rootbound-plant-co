<?php
/**
 * TTL key-value storage contract (transients in WordPress, memory in tests).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

interface KeyValueStore {
	public function get( string $key ): mixed;
	public function set( string $key, mixed $value, int $ttl ): void;
	public function delete( string $key ): void;
}
