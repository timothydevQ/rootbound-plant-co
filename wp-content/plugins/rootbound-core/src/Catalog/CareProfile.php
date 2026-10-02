<?php
/**
 * Structured plant care data stored on each product (`_rb_care` meta). Pure + validated, so the
 * same profile drives the Plant Finder, the care tab, catalog badges and care-reminder emails.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

final class CareProfile {

	public const LIGHT    = array( 'low', 'medium', 'bright' );
	public const WATER    = array( 'low', 'medium', 'high' );
	public const HUMIDITY = array( 'low', 'medium', 'high' );

	public function __construct(
		public readonly string $light,
		public readonly string $water,
		public readonly int $difficulty,
		public readonly bool $pet_safe,
		public readonly int $pot_inches,
		public readonly string $humidity = 'medium'
	) {
		if ( ! in_array( $light, self::LIGHT, true ) || ! in_array( $water, self::WATER, true ) || ! in_array( $humidity, self::HUMIDITY, true ) ) {
			throw new \InvalidArgumentException( 'Invalid care profile value.' );
		}
		if ( $difficulty < 1 || $difficulty > 3 || $pot_inches < 2 || $pot_inches > 24 ) {
			throw new \InvalidArgumentException( 'Difficulty must be 1–3 and pot size 2–24 inches.' );
		}
	}

	/** Lenient factory for stored meta: returns null instead of throwing on bad/missing data. */
	public static function from_array( mixed $data ): ?self {
		if ( ! is_array( $data ) ) {
			return null;
		}
		try {
			return new self(
				(string) ( $data['light'] ?? '' ),
				(string) ( $data['water'] ?? '' ),
				(int) ( $data['difficulty'] ?? 0 ),
				filter_var( $data['pet_safe'] ?? false, FILTER_VALIDATE_BOOLEAN ),
				(int) ( $data['pot_inches'] ?? 0 ),
				(string) ( $data['humidity'] ?? 'medium' )
			);
		} catch ( \InvalidArgumentException ) {
			return null;
		}
	}

	/** @return array<string,mixed> */
	public function to_array(): array {
		return array(
			'light'      => $this->light,
			'water'      => $this->water,
			'difficulty' => $this->difficulty,
			'pet_safe'   => $this->pet_safe,
			'pot_inches' => $this->pot_inches,
			'humidity'   => $this->humidity,
		);
	}

	public function light_label(): string {
		return array(
			'low'    => 'Low light — north window or a few feet from any window',
			'medium' => 'Medium, indirect light — near an east window',
			'bright' => 'Bright light — south or west window, some direct sun',
		)[ $this->light ];
	}

	public function water_label(): string {
		return array(
			'low'    => 'Water every 2–3 weeks; let soil dry out completely',
			'medium' => 'Water weekly, when the top inch of soil is dry',
			'high'   => 'Keep soil lightly moist; never let it fully dry',
		)[ $this->water ];
	}

	public function difficulty_label(): string {
		return array(
			1 => 'Easy',
			2 => 'Moderate',
			3 => 'Expert',
		)[ $this->difficulty ];
	}

	/**
	 * Short badges for product cards.
	 *
	 * @return list<array{key:string,label:string}>
	 */
	public function badges(): array {
		$badges = array();
		if ( $this->pet_safe ) {
			$badges[] = array(
				'key'   => 'pet-safe',
				'label' => 'Pet-safe',
			);
		}
		if ( 1 === $this->difficulty ) {
			$badges[] = array(
				'key'   => 'easy',
				'label' => 'Easy care',
			);
		}
		if ( 'low' === $this->light ) {
			$badges[] = array(
				'key'   => 'low-light',
				'label' => 'Low light OK',
			);
		}
		return $badges;
	}
}
