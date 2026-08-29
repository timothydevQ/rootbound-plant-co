<?php
/**
 * KeyValueStore backed by transients (Redis when the object cache is enabled).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

defined( 'ABSPATH' ) || exit;

final class TransientStore implements KeyValueStore {

	public function get( string $key ): mixed {
		$v = get_transient( $key );
		return false === $v ? null : $v;
	}

	public function set( string $key, mixed $value, int $ttl ): void {
		set_transient( $key, $value, $ttl );
	}

	public function delete( string $key ): void {
		delete_transient( $key );
	}
}
