<?php
/**
 * One renderer for the reviews and the badge: Gutenberg blocks, Elementor widgets and shortcodes. Honest by design:
 * Google's own rating and count, names and photos as Google shows them, a link to the listing, a "Write a review"
 * button, and no review star markup.
 *
 * @package Smarfle_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders reviews and the badge.
 */
final class Smarfle_Reviews_Render {

	/* ------------------------------------------------------------------ Entry points */

	/**
	 * Block render callback: reviews.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function reviews_block( $attributes ) {
		return Smarfle_Core::block_wrap( self::reviews( is_array( $attributes ) ? $attributes : array() ) );
	}

	/**
	 * Block render callback: badge.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function badge_block( $attributes ) {
		return Smarfle_Core::block_wrap( self::badge( is_array( $attributes ) ? $attributes : array() ) );
	}

	/**
	 * [smarfle_reviews layout="grid" count="6" service="" office="" stars="4" heading="" photos="yes" write="yes" replies="no"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function reviews_shortcode( $atts ) {
		$a = shortcode_atts(
			array(
				'layout'  => 'grid',
				'count'   => 6,
				'service' => '',
				'office'  => '',
				'stars'   => 4,
				'heading' => '',
				'photos'  => 'yes',
				'write'   => 'yes',
				'replies' => 'no',
			),
			$atts,
			'smarfle_reviews'
		);
		return self::reviews(
			array(
				'layout'      => $a['layout'],
				'count'       => $a['count'],
				'service'     => $a['service'],
				'office'      => $a['office'],
				'minStars'    => $a['stars'],
				'heading'     => $a['heading'],
				'showPhotos'  => 'no' !== $a['photos'],
				'showWrite'   => 'no' !== $a['write'],
				'showReplies' => 'yes' === $a['replies'],
			)
		);
	}

	/**
	 * [smarfle_review_badge office=""]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function badge_shortcode( $atts ) {
		return self::badge( shortcode_atts( array( 'office' => '' ), $atts, 'smarfle_review_badge' ) );
	}

	/**
	 * Services and offices for the block editor and Elementor (names only).
	 *
	 * @return array
	 */
	public static function editor_data() {
		$core     = Smarfle_Core::instance();
		$site     = $core ? $core->site_data() : array();
		$services = array();
		foreach ( isset( $site['services'] ) && is_array( $site['services'] ) ? $site['services'] : array() as $s ) {
			if ( is_array( $s ) && ! empty( $s['id'] ) && ! empty( $s['name'] ) ) {
				$services[] = array(
					'id'   => sanitize_text_field( $s['id'] ),
					'name' => sanitize_text_field( $s['name'] ),
				);
			}
		}
		$offices = array();
		foreach ( Smarfle_Reviews::data()['offices'] ?? array() as $id => $o ) {
			$offices[] = array(
				'id'   => (string) $id,
				'name' => (string) $o['name'],
			);
		}
		return array(
			'connected' => $core && $core->is_connected(),
			'services'  => $services,
			'offices'   => $offices,
		);
	}

	/* ------------------------------------------------------------------ Reviews */

	/**
	 * The reviews block.
	 *
	 * @param array $a layout, count, service, office, minStars, heading, showPhotos, showWrite, showReplies.
	 * @return string
	 */
	public static function reviews( $a ) {
		$core   = Smarfle_Core::instance();
		$layout = isset( $a['layout'] ) && in_array( $a['layout'], array( 'grid', 'carousel', 'list' ), true ) ? $a['layout'] : 'grid';
		$count  = max( 1, min( 12, (int) ( isset( $a['count'] ) ? $a['count'] : 6 ) ) );
		$min    = isset( $a['minStars'] ) && 5 === (int) $a['minStars'] ? 5 : 4;
		$office = isset( $a['office'] ) ? sanitize_text_field( $a['office'] ) : '';
		$data   = Smarfle_Reviews::data();
		$sample = false;

		if ( ! $core->is_connected() || empty( $data['reviews'] ) ) {
			// Owners see sample reviews (marked) so they can place and style the block; visitors see nothing.
			if ( ! current_user_can( 'edit_posts' ) ) {
				return '';
			}
			$data   = self::sample();
			$sample = true;
		}

		$post  = get_post();
		$title = $post ? get_the_title( $post ) : wp_get_document_title();
		$pick  = Smarfle_Reviews_Pick::pick(
			$data['reviews'],
			array(
				'count'    => $count,
				'min'      => $min,
				'service'  => isset( $a['service'] ) ? sanitize_text_field( $a['service'] ) : '',
				'office'   => $office,
				'title'    => wp_strip_all_tags( (string) $title ),
				'seed'     => $post ? (string) $post->ID : (string) get_queried_object_id(),
				'exclude'  => $data['business']['name'],
				'services' => self::service_names(),
			)
		);
		if ( empty( $pick ) ) {
			return '';
		}

		wp_enqueue_style( 'smarfle-reviews' );
		if ( 'carousel' === $layout ) {
			wp_enqueue_script( 'smarfle-reviews-carousel' );
		}
		$photos  = ! isset( $a['showPhotos'] ) || (bool) $a['showPhotos'];
		$replies = ! empty( $a['showReplies'] );
		$heading = isset( $a['heading'] ) ? sanitize_text_field( $a['heading'] ) : '';
		$listing = self::listing( $data, $office );

		$html = '<section class="smarfle-reviews smarfle-reviews--' . esc_attr( $layout ) . '"' . ( '' !== $heading ? ' aria-label="' . esc_attr( $heading ) . '"' : '' ) . '>';
		if ( $sample ) {
			$html .= '<p class="smarfle-reviews__sample">' . esc_html(
				$core->is_connected()
					? __( 'Sample reviews, shown only to you: Smarfle has no Google reviews for you yet (connect your Google Business Profile in Smarfle). Visitors see nothing until then.', 'smarfle-reviews' )
					: __( 'Sample reviews, shown only to you: connect Smarfle (Smarfle menu) to show your Google reviews. Visitors see nothing until then.', 'smarfle-reviews' )
			) . '</p>';
		}
		if ( '' !== $heading ) {
			$html .= '<h2 class="smarfle-reviews__heading">' . esc_html( $heading ) . '</h2>';
		}
		$html .= self::summary_line( $listing );
		$html .= '<div class="smarfle-reviews__track"' . ( 'carousel' === $layout ? ' tabindex="0"' : '' ) . '>';
		foreach ( $pick as $r ) {
			$html .= self::card( $r, $photos, $replies, $listing['profile_url'] );
		}
		$html .= '</div>';
		if ( 'carousel' === $layout ) {
			$html .= '<div class="smarfle-reviews__nav"><button type="button" class="smarfle-reviews__prev" aria-label="' . esc_attr__( 'Previous reviews', 'smarfle-reviews' ) . '">&#8592;</button><button type="button" class="smarfle-reviews__next" aria-label="' . esc_attr__( 'Next reviews', 'smarfle-reviews' ) . '">&#8594;</button></div>';
		}
		$links = array();
		if ( ( ! isset( $a['showWrite'] ) || (bool) $a['showWrite'] ) && '' !== $listing['review_url'] ) {
			$links[] = '<a class="smarfle-reviews__write wp-element-button" href="' . esc_url( $listing['review_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Write a review', 'smarfle-reviews' ) . '</a>';
		}
		if ( '' !== $listing['profile_url'] ) {
			$links[] = '<a class="smarfle-reviews__all" href="' . esc_url( $listing['profile_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'See all reviews on Google', 'smarfle-reviews' ) . '</a>';
		}
		if ( $links ) {
			$html .= '<p class="smarfle-reviews__links">' . implode( ' ', $links ) . '</p>';
		}
		$html .= '</section>' . $core->credit_html( 'smarfle-reviews' );
		return $html;
	}

	/**
	 * One review.
	 *
	 * @param array  $r       Review.
	 * @param bool   $photos  Show the reviewer's photo.
	 * @param bool   $replies Show the owner's reply.
	 * @param string $profile The Google listing, for "on Google".
	 * @return string
	 */
	private static function card( $r, $photos, $replies, $profile ) {
		$name  = '' !== $r['name'] ? $r['name'] : __( 'A Google user', 'smarfle-reviews' );
		$html  = '<figure class="smarfle-review">';
		$html .= self::stars( (int) $r['rating'] );
		$html .= '<blockquote class="smarfle-review__text"><p>' . nl2br( esc_html( $r['text'] ) ) . '</p></blockquote>';
		if ( $replies && '' !== $r['reply'] ) {
			$html .= '<p class="smarfle-review__reply"><strong>' . esc_html__( 'Reply from the owner', 'smarfle-reviews' ) . '</strong> ' . esc_html( $r['reply'] ) . '</p>';
		}
		$html .= '<figcaption class="smarfle-review__who">';
		if ( $photos && '' !== $r['photo'] ) {
			$html .= '<img class="smarfle-review__photo" src="' . esc_url( $r['photo'] ) . '" alt="" width="40" height="40" loading="lazy" decoding="async" referrerpolicy="no-referrer">';
		} else {
			$html .= '<span class="smarfle-review__initial" aria-hidden="true">' . esc_html( strtoupper( substr( $name, 0, 1 ) ) ) . '</span>';
		}
		$html .= '<span class="smarfle-review__meta"><span class="smarfle-review__name">' . esc_html( $name ) . '</span>';
		$when  = strtotime( (string) $r['date'] );
		$html .= '<span class="smarfle-review__date">' . ( $when ? esc_html( date_i18n( 'F Y', $when ) ) . ' &middot; ' : '' );
		$html .= '' !== $profile ? '<a href="' . esc_url( $profile ) . '" target="_blank" rel="noopener">' . esc_html__( 'on Google', 'smarfle-reviews' ) . '</a>' : esc_html__( 'on Google', 'smarfle-reviews' );
		$html .= '</span></span></figcaption></figure>';
		return $html;
	}

	/* ------------------------------------------------------------------ Badge */

	/**
	 * The rating badge: Google's own rating and count, linking to the listing.
	 *
	 * @param array $a office.
	 * @return string
	 */
	public static function badge( $a ) {
		$core   = Smarfle_Core::instance();
		$data   = Smarfle_Reviews::data();
		$sample = false;
		if ( ! $core->is_connected() || empty( $data['reviews'] ) ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return '';
			}
			$data   = self::sample();
			$sample = true;
		}
		$listing = self::listing( $data, isset( $a['office'] ) ? sanitize_text_field( $a['office'] ) : '' );
		if ( null === $listing['rating'] || ! $listing['count'] ) {
			return '';
		}
		wp_enqueue_style( 'smarfle-reviews' );
		$inner = self::stars( (int) round( $listing['rating'] ) ) . '<span class="smarfle-badge__rating">' . esc_html( number_format_i18n( $listing['rating'], 1 ) ) . '</span> <span class="smarfle-badge__count">' . esc_html(
			sprintf(
				/* translators: %s: number of Google reviews. */
				_n( '%s review on Google', '%s reviews on Google', $listing['count'], 'smarfle-reviews' ),
				number_format_i18n( $listing['count'] )
			)
		) . '</span>';
		// A block-level wrapper, so themes place the badge in the content column like any block.
		$html  = '<div class="smarfle-badge-wrap"><p class="smarfle-badge">';
		$html .= '' !== $listing['profile_url'] ? '<a href="' . esc_url( $listing['profile_url'] ) . '" target="_blank" rel="noopener">' . $inner . '</a>' : $inner;
		$html .= '</p>';
		if ( $sample ) {
			$html .= '<p class="smarfle-reviews__sample">' . esc_html__( 'Sample badge, shown only to you: connect Smarfle to show your Google rating.', 'smarfle-reviews' ) . '</p>';
		}
		return $html . '</div>';
	}

	/* ------------------------------------------------------------------ Pieces */

	/**
	 * The business's service names (from the weekly business info), to tell subject words from shared ones.
	 *
	 * @return string[]
	 */
	private static function service_names() {
		$site  = Smarfle_Core::instance()->site_data();
		$names = array();
		foreach ( isset( $site['services'] ) && is_array( $site['services'] ) ? $site['services'] : array() as $s ) {
			if ( is_array( $s ) && ! empty( $s['name'] ) ) {
				$names[] = (string) $s['name'];
			}
		}
		return $names;
	}

	/**
	 * Rating, count and links for the business or one office.
	 *
	 * @param array  $data   Saved reviews.
	 * @param string $office Office id ('' = the business).
	 * @return array rating, count, review_url, profile_url.
	 */
	private static function listing( $data, $office ) {
		$out = array(
			'rating'      => $data['summary']['rating'],
			'count'       => $data['summary']['count'],
			'review_url'  => $data['business']['review_url'],
			'profile_url' => $data['business']['profile_url'],
		);
		if ( '' !== $office && isset( $data['offices'][ $office ] ) ) {
			$o = $data['offices'][ $office ];
			if ( null !== $o['rating'] && $o['count'] ) {
				$out['rating'] = $o['rating'];
				$out['count']  = $o['count'];
			}
			if ( '' !== $o['review_url'] ) {
				$out['review_url'] = $o['review_url'];
			}
			if ( ! empty( $o['profile_url'] ) ) {
				$out['profile_url'] = $o['profile_url'];
			}
		}
		return $out;
	}

	/**
	 * "4.9 · 1,562 reviews on Google" above the cards.
	 *
	 * @param array $listing Listing numbers.
	 * @return string
	 */
	private static function summary_line( $listing ) {
		if ( null === $listing['rating'] || ! $listing['count'] ) {
			return '';
		}
		return '<p class="smarfle-reviews__summary">' . self::stars( (int) round( $listing['rating'] ) ) . ' <strong>' . esc_html( number_format_i18n( $listing['rating'], 1 ) ) . '</strong> ' . esc_html(
			sprintf(
				/* translators: %s: number of Google reviews. */
				_n( 'from %s review on Google', 'from %s reviews on Google', $listing['count'], 'smarfle-reviews' ),
				number_format_i18n( $listing['count'] )
			)
		) . '</p>';
	}

	/**
	 * Star rating, readable by screen readers.
	 *
	 * @param int $n Stars.
	 * @return string
	 */
	private static function stars( $n ) {
		$n = max( 0, min( 5, $n ) );
		return '<span class="smarfle-stars" role="img" aria-label="' . esc_attr(
			sprintf(
				/* translators: %d: number of stars. */
				_n( '%d out of 5 stars', '%d out of 5 stars', $n, 'smarfle-reviews' ),
				$n
			)
		) . '"><span aria-hidden="true">' . str_repeat( '&#9733;', $n ) . '<span class="smarfle-stars__off">' . str_repeat( '&#9733;', 5 - $n ) . '</span></span></span>';
	}

	/**
	 * Sample reviews for the owner's preview before connecting (never shown to visitors).
	 *
	 * @return array
	 */
	private static function sample() {
		$texts = array(
			__( 'They came the same day and fixed it fast. Fair price and very friendly. Highly recommend!', 'smarfle-reviews' ),
			__( 'On time, explained everything, and left the place clean. We will call them again.', 'smarfle-reviews' ),
			__( 'Great communication from booking to the final visit. Five stars.', 'smarfle-reviews' ),
		);
		$names = array( 'Jordan R.', 'Sam P.', 'Alex M.' );
		$out   = array();
		foreach ( $texts as $i => $t ) {
			$out[] = array(
				'id'      => 'sample-' . $i,
				'office'  => '',
				'name'    => $names[ $i ],
				'photo'   => '',
				'rating'  => 5,
				'text'    => $t,
				'date'    => gmdate( 'c', time() - ( $i + 1 ) * 9 * DAY_IN_SECONDS ),
				'reply'   => '',
				'service' => '',
				'sname'   => '',
			);
		}
		return array(
			'business' => array(
				'name'        => '',
				'review_url'  => '',
				'profile_url' => '',
			),
			'summary'  => array(
				'rating' => 4.9,
				'count'  => 128,
			),
			'offices'  => array(),
			'reviews'  => $out,
		);
	}
}
