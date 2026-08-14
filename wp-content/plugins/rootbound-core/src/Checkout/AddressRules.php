<?php
/**
 * Address checks (pure, unit tested).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Checkout;

final class AddressRules {

	/**
	 * Detects PO Boxes in all the ways people type them ("P.O. Box 12", "PO BOX", "Post Office Box",
	 * "POB 4", "Box 12") without flagging real streets like "Pobox Lane" or "Boxwood Dr".
	 */
	public static function is_po_box( string $line ): bool {
		$line = strtolower( trim( $line ) );
		// "PO Box 12", "P.O. Box #12", "POB 12", "Post Office Box 12" anywhere in the line …
		if ( preg_match( '/(?:^|[\s,])(?:p\.?\s*o\.?\s*b(?:ox)?\.?|post\s+office\s+box)\s*#?\s*\d+/', $line ) ) {
			return true;
		}
		// … or a line that is just "Box 12".
		return (bool) preg_match( '/^box\s*#?\s*\d+$/', $line );
	}

	/** US ZIP or ZIP+4. */
	public static function is_us_zip( string $zip ): bool {
		return (bool) preg_match( '/^\d{5}(?:-\d{4})?$/', trim( $zip ) );
	}
}
