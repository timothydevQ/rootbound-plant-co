<?php
/**
 * Plant Finder quiz scoring (pure, unit tested).
 *
 * Hard filters: pet-safety when the shopper has pets, light the plant can't live in.
 * Soft scoring: light match, difficulty vs. experience, watering vs. how often they're home.
 * Every recommendation carries human reasons — "why this plant" converts better than a list.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Catalog;

final class PlantFinder {

	private const LIGHT_RANK = array(
		'low'    => 0,
		'medium' => 1,
		'bright' => 2,
	);
	private const EXPERIENCE = array(
		'beginner' => 1,
		'some'     => 2,
		'expert'   => 3,
	);
	private const WATER_RANK = array(
		'low'    => 0,
		'medium' => 1,
		'high'   => 2,
	);

	/**
	 * @param array{light:string,pets:bool,experience:string,away:bool} $answers
	 */
	public static function validate( array $answers ): array {
		$light      = (string) ( $answers['light'] ?? '' );
		$experience = (string) ( $answers['experience'] ?? '' );
		if ( ! isset( self::LIGHT_RANK[ $light ] ) || ! isset( self::EXPERIENCE[ $experience ] ) ) {
			throw new \InvalidArgumentException( 'light must be low|medium|bright and experience beginner|some|expert.' );
		}
		return array(
			'light'      => $light,
			'pets'       => filter_var( $answers['pets'] ?? false, FILTER_VALIDATE_BOOLEAN ),
			'experience' => $experience,
			'away'       => filter_var( $answers['away'] ?? false, FILTER_VALIDATE_BOOLEAN ),
		);
	}

	/**
	 * @param array<int,CareProfile>                                  $catalog product_id => profile
	 * @param array{light:string,pets:bool,experience:string,away:bool} $answers
	 * @return list<array{id:int,score:int,reasons:list<string>}>
	 */
	public function recommend( array $catalog, array $answers, int $limit = 3 ): array {
		$a       = self::validate( $answers );
		$results = array();

		foreach ( $catalog as $id => $p ) {
			if ( $a['pets'] && ! $p->pet_safe ) {
				continue;
			}
			$light_gap = self::LIGHT_RANK[ $a['light'] ] - self::LIGHT_RANK[ $p->light ];
			if ( $light_gap < 0 ) {
				continue; // plant needs more light than the space has — it will decline
			}

			$score   = 0;
			$reasons = array();

			if ( 0 === $light_gap ) {
				$score    += 4;
				$reasons[] = 'Made for ' . $a['light'] . ' light';
			} elseif ( 1 === $light_gap ) {
				$score += 2; // tolerates more light than it needs
			}

			$skill = self::EXPERIENCE[ $a['experience'] ];
			if ( $p->difficulty <= $skill ) {
				$score += 3 - max( 0, $skill - $p->difficulty ); // prefer plants that match, not bore
				if ( 1 === $p->difficulty && 1 === $skill ) {
					$reasons[] = 'Very forgiving for a first plant';
				}
			} else {
				$score -= 3 * ( $p->difficulty - $skill );
			}

			if ( $a['away'] ) {
				$score += 2 - self::WATER_RANK[ $p->water ] * 2;
				if ( 'low' === $p->water ) {
					$reasons[] = 'Fine if you travel — water every few weeks';
				}
			}

			if ( $a['pets'] ) {
				$reasons[] = 'Non-toxic to cats and dogs';
			}

			$results[] = array(
				'id'      => (int) $id,
				'score'   => $score,
				'reasons' => $reasons,
			);
		}

		usort( $results, static fn( $x, $y ) => array( $y['score'], $x['id'] ) <=> array( $x['score'], $y['id'] ) ); // score desc, then id asc
		return array_slice( $results, 0, max( 1, $limit ) );
	}
}
