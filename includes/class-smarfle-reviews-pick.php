<?php
/**
 * Which reviews a page shows (plain PHP, no WordPress calls, so it is tested on its own).
 *
 * 1. The reviews of the service chosen on the block (Smarfle matched each review to the job it came from), else the
 *    reviews of the service the page is about (its title's words in the service's name);
 * 2. then reviews whose words fit the page title ("termite" on the Termite control page); a word many of the
 *    business's service names share ("treatment", "control") counts less than one that names the subject;
 * 3. nothing fits: the latest 5-star reviews.
 * Equal reviews are ordered by the page, so different pages lead with different reviews.
 *
 * @package Smarfle_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * The picker.
 */
final class Smarfle_Reviews_Pick {

	/**
	 * Words that say nothing about a page's subject.
	 *
	 * @var string[]
	 */
	const STOP = array( 'a', 'an', 'and', 'are', 'at', 'best', 'by', 'call', 'company', 'contact', 'for', 'from', 'get', 'home', 'how', 'in', 'is', 'it', 'local', 'me', 'my', 'near', 'of', 'on', 'or', 'our', 'page', 'pro', 'pros', 'professional', 'quote', 'service', 'services', 'the', 'to', 'top', 'us', 'we', 'what', 'with', 'you', 'your', 'free', 'today', 'now', 'cost', 'costs', 'price', 'prices', 'area', 'areas' );

	/**
	 * Picks the reviews for one block.
	 *
	 * @param array $reviews Saved reviews (id, office, rating, text, date, service, sname).
	 * @param array $args    count, min (stars), service (id), office (id), title (page title), seed (page id), exclude (words: the business name), services (the business's service names).
	 * @return array
	 */
	public static function pick( $reviews, $args ) {
		$args = array_merge(
			array(
				'count'    => 6,
				'min'      => 4,
				'service'  => '',
				'office'   => '',
				'title'    => '',
				'seed'     => '0',
				'exclude'  => '',
				'services' => array(),
			),
			$args
		);
		$pool = array();
		foreach ( $reviews as $r ) {
			if ( (int) $r['rating'] < (int) $args['min'] || '' === trim( (string) $r['text'] ) ) {
				continue;
			}
			if ( '' !== $args['office'] && $r['office'] !== $args['office'] ) {
				continue;
			}
			$pool[] = $r;
		}
		if ( empty( $pool ) ) {
			return array();
		}

		$exclude  = self::words( (string) $args['exclude'] );
		$keywords = array_values( array_diff( self::words( (string) $args['title'] ), $exclude ) );
		// How much each page word says: 10, divided by (1 + the number of service names that use it).
		$weight = array();
		foreach ( $keywords as $k ) {
			$uses = 0;
			foreach ( (array) $args['services'] as $name ) {
				if ( in_array( $k, self::words( (string) $name ), true ) ) {
					++$uses;
				}
			}
			$weight[ $k ] = 10 / ( 1 + $uses );
		}
		$scored = array();
		foreach ( $pool as $r ) {
			$score = 0;
			if ( '' !== $args['service'] ) {
				if ( $r['service'] === $args['service'] ) {
					$score += 100;
				}
			} elseif ( '' !== $r['sname'] && $keywords && array_intersect( self::words( $r['sname'] ), $keywords ) ) {
				$score += 60;
			}
			if ( $keywords ) {
				$text = self::words( $r['text'] );
				foreach ( $keywords as $k ) {
					if ( in_array( $k, $text, true ) ) {
						$score += $weight[ $k ];
					}
				}
			}
			$scored[] = array(
				'r'     => $r,
				'score' => $score,
				'five'  => 5 === (int) $r['rating'] ? 1 : 0,
				'time'  => strtotime( (string) $r['date'] ) ? strtotime( (string) $r['date'] ) : 0,
				// The page's own order for equal reviews (md5 mixes well; a checksum like crc32 orders similar ids alike).
				'turn'  => hexdec( substr( md5( $args['seed'] . '|' . $r['id'] ), 0, 7 ) ),
			);
		}

		$fits = array_filter(
			$scored,
			function ( $s ) {
				return $s['score'] > 0;
			}
		);
		if ( empty( $fits ) ) {
			// Nothing fits this page: the latest 5-star reviews (4-star when there are none), in this page's turn.
			$best = array_filter(
				$scored,
				function ( $s ) {
					return 1 === $s['five'];
				}
			);
			$fits = $best ? $best : $scored;
			usort(
				$fits,
				function ( $a, $b ) {
					return $b['time'] <=> $a['time'];
				}
			);
			$fits = array_slice( $fits, 0, max( (int) $args['count'] * 3, 12 ) );
			usort(
				$fits,
				function ( $a, $b ) {
					return $a['turn'] <=> $b['turn'];
				}
			);
		} else {
			usort(
				$fits,
				function ( $a, $b ) {
					return array( $b['score'], $b['five'], $a['turn'] ) <=> array( $a['score'], $a['five'], $b['turn'] );
				}
			);
			// Too few fit: fill up with the latest 5-star reviews.
			if ( count( $fits ) < (int) $args['count'] ) {
				$rest = array_filter(
					$scored,
					function ( $s ) {
						return 0 === $s['score'];
					}
				);
				usort(
					$rest,
					function ( $a, $b ) {
						return array( $b['five'], $b['time'] ) <=> array( $a['five'], $a['time'] );
					}
				);
				$fits = array_merge( $fits, $rest );
			}
		}
		return array_map(
			function ( $s ) {
				return $s['r'];
			},
			array_slice( array_values( $fits ), 0, max( 1, (int) $args['count'] ) )
		);
	}

	/**
	 * Lowercase words of a text, plurals folded ("termites" = "termite"), without filler words.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function words( $text ) {
		$text  = strtolower( (string) $text );
		$parts = preg_split( '/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		foreach ( (array) $parts as $w ) {
			if ( strlen( $w ) < 3 || in_array( $w, self::STOP, true ) ) {
				continue;
			}
			if ( strlen( $w ) > 4 && 'ies' === substr( $w, -3 ) ) {
				$w = substr( $w, 0, -3 ) . 'y';
			} elseif ( strlen( $w ) > 3 && 's' === substr( $w, -1 ) && 'ss' !== substr( $w, -2 ) ) {
				$w = substr( $w, 0, -1 );
			}
			$out[ $w ] = true;
		}
		return array_keys( $out );
	}
}
