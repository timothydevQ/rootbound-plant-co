<?php
/**
 * Agricultural shipping restrictions per product (pure, unit tested).
 * Some plants (e.g. citrus) can't legally ship into certain states; the list lives on each
 * product as `_rb_restricted_states` so it's maintained by staff, not code.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;

final class StateRestrictions {

	/**
	 * @param list<array{name:string,restricted:list<string>}> $items
	 * @return list<string> Names of items that cannot ship to $state.
	 */
	public static function blocked( array $items, string $state ): array {
		$state   = strtoupper( trim( $state ) );
		$blocked = array();
		if ( '' === $state ) {
			return $blocked;
		}
		foreach ( $items as $item ) {
			$list = array_map( static fn( $s ) => strtoupper( trim( (string) $s ) ), $item['restricted'] ?? array() );
			if ( in_array( $state, $list, true ) ) {
				$blocked[] = $item['name'];
			}
		}
		return array_values( array_unique( $blocked ) );
	}

	/** Human message for checkout. */
	public static function message( array $blocked, string $state ): string {
		$names = count( $blocked ) > 1
			? implode( ', ', array_slice( $blocked, 0, -1 ) ) . ' and ' . end( $blocked )
			: (string) ( $blocked[0] ?? '' );
		return sprintf( '%s can\'t be shipped to %s because of state agricultural rules. Please remove %s to continue.', $names, strtoupper( $state ), count( $blocked ) > 1 ? 'them' : 'it' );
	}
}
