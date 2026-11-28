<?php
/**
 * Smarfle Reviews: keeps the business's Google reviews from Smarfle (one call a week), and shows them as a block,
 * an Elementor widget or a shortcode, matched to each page. Also a Google rating badge.
 *
 * @package Smarfle_Reviews
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-smarfle-reviews-pick.php';
require_once __DIR__ . '/class-smarfle-reviews-render.php';

/**
 * The plugin.
 */
final class Smarfle_Reviews {

	const SLUG     = 'smarfle-reviews';
	const OPTION   = 'smarfle_reviews';
	const MAX_AGE  = 30 * DAY_IN_SECONDS;
	const MANUAL   = 'smarfle_reviews_manual_refresh';
	const AUTOLOAD = 'smarfle_reviews_first_fetch';

	/**
	 * Hooks, once the shared core has loaded.
	 */
	public static function init() {
		$core = class_exists( 'Smarfle_Core', false ) ? Smarfle_Core::instance() : null;
		if ( ! $core ) {
			return;
		}
		$core->register_plugin(
			self::SLUG,
			array(
				'name'            => 'Reviews',
				'version'         => SMARFLE_REVIEWS_VERSION,
				'section'         => array( __CLASS__, 'render_section' ),
				'credit_question' => array( __CLASS__, 'credit_question' ),
			)
		);
		add_action( 'init', array( __CLASS__, 'register_blocks' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor' ) );
		add_action( 'smarfle_after_connect', array( __CLASS__, 'refresh' ) );
		add_action( 'smarfle_weekly', array( __CLASS__, 'refresh' ) );
		add_action( 'smarfle_disconnected', array( __CLASS__, 'forget' ) );
		add_action( 'admin_init', array( __CLASS__, 'first_fetch' ) );
		add_action( 'admin_post_smarfle_reviews_refresh', array( __CLASS__, 'handle_refresh' ) );
		add_filter( 'smarfle_page_notices', array( __CLASS__, 'page_notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SMARFLE_REVIEWS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * The question asked before the "Powered by Smarfle" line can show under this plugin's blocks.
	 *
	 * @return string
	 */
	public static function credit_question() {
		return __( 'Show a small "Powered by Smarfle" line under your Smarfle reviews?', 'smarfle-reviews' );
	}

	/**
	 * "Settings" next to Deactivate on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . Smarfle_Core::PAGE ) ) . '">' . esc_html__( 'Settings', 'smarfle-reviews' ) . '</a>' );
		return $links;
	}

	/* ------------------------------------------------------------------ The saved reviews */

	/**
	 * The saved reviews: data (Smarfle's answer), fetched_at.
	 *
	 * @return array
	 */
	public static function saved() {
		$s = get_option( self::OPTION, array() );
		return is_array( $s ) ? $s : array();
	}

	/**
	 * The saved answer, or an empty array when there is none or it is older than 30 days (then nothing is shown).
	 *
	 * @return array
	 */
	public static function data() {
		$s = self::saved();
		if ( empty( $s['data'] ) || empty( $s['fetched_at'] ) || (int) $s['fetched_at'] < time() - self::MAX_AGE ) {
			return array();
		}
		return $s['data'];
	}

	/**
	 * Fetches the reviews from Smarfle (the weekly call). Keeps the saved copy when Smarfle cannot answer.
	 *
	 * @return array The API answer.
	 */
	public static function refresh() {
		$core = Smarfle_Core::instance();
		if ( ! $core->is_connected() ) {
			return array( 'ok' => false );
		}
		$res = Smarfle_Api::call( 'GET', '/reviews', null, array( 'type' => 'reviews' ) );
		if ( $res['ok'] && isset( $res['data']['reviews'] ) && is_array( $res['data']['reviews'] ) ) {
			$data = self::clean( $res['data'] );
			update_option(
				self::OPTION,
				array(
					'data'       => $data,
					'fetched_at' => time(),
				),
				false
			);
			// New reviews this week, for the "From your website this week" box.
			$week_start = strtotime( 'monday this week', time() );
			$new        = 0;
			foreach ( $data['reviews'] as $r ) {
				if ( ! empty( $r['date'] ) && strtotime( $r['date'] ) >= $week_start ) {
					++$new;
				}
			}
			$core->set_count( 'reviews', $new );
		}
		return $res;
	}

	/**
	 * Keeps only the fields the plugin shows, sanitized.
	 *
	 * @param array $d Smarfle's answer.
	 * @return array
	 */
	private static function clean( $d ) {
		$reviews = array();
		foreach ( $d['reviews'] as $r ) {
			if ( ! is_array( $r ) || empty( $r['text'] ) ) {
				continue;
			}
			$photo     = isset( $r['photo'] ) ? esc_url_raw( (string) $r['photo'] ) : '';
			$reviews[] = array(
				'id'      => isset( $r['id'] ) ? sanitize_text_field( (string) $r['id'] ) : '',
				'office'  => isset( $r['office_id'] ) ? sanitize_text_field( (string) $r['office_id'] ) : '',
				'name'    => isset( $r['name'] ) ? sanitize_text_field( (string) $r['name'] ) : '',
				'photo'   => $photo && 'https' === wp_parse_url( $photo, PHP_URL_SCHEME ) ? $photo : '',
				'rating'  => max( 0, min( 5, (int) ( isset( $r['rating'] ) ? $r['rating'] : 0 ) ) ),
				'text'    => sanitize_textarea_field( (string) $r['text'] ),
				'date'    => isset( $r['date'] ) ? sanitize_text_field( (string) $r['date'] ) : '',
				'reply'   => isset( $r['reply'] ) ? sanitize_textarea_field( (string) $r['reply'] ) : '',
				'service' => isset( $r['service_id'] ) ? sanitize_text_field( (string) $r['service_id'] ) : '',
				'sname'   => isset( $r['service_name'] ) ? sanitize_text_field( (string) $r['service_name'] ) : '',
			);
		}
		$offices = array();
		foreach ( isset( $d['offices'] ) && is_array( $d['offices'] ) ? $d['offices'] : array() as $o ) {
			if ( is_array( $o ) && ! empty( $o['id'] ) ) {
				$offices[ sanitize_text_field( $o['id'] ) ] = array(
					'name'        => isset( $o['name'] ) ? sanitize_text_field( $o['name'] ) : '',
					'rating'      => isset( $o['rating'] ) ? (float) $o['rating'] : null,
					'count'       => isset( $o['count'] ) ? absint( $o['count'] ) : null,
					'review_url'  => isset( $o['review_url'] ) ? esc_url_raw( (string) $o['review_url'] ) : '',
					'profile_url' => isset( $o['profile_url'] ) ? esc_url_raw( (string) $o['profile_url'] ) : '',
				);
			}
		}
		return array(
			'business' => array(
				'name'        => isset( $d['business']['name'] ) ? sanitize_text_field( $d['business']['name'] ) : '',
				'review_url'  => isset( $d['business']['review_url'] ) ? esc_url_raw( (string) $d['business']['review_url'] ) : '',
				'profile_url' => isset( $d['business']['profile_url'] ) ? esc_url_raw( (string) $d['business']['profile_url'] ) : '',
			),
			'summary'  => array(
				'rating' => isset( $d['summary']['rating'] ) ? (float) $d['summary']['rating'] : null,
				'count'  => isset( $d['summary']['count'] ) ? absint( $d['summary']['count'] ) : null,
			),
			'offices'  => $offices,
			'reviews'  => $reviews,
		);
	}

	/**
	 * The connection is gone: drop the saved reviews.
	 */
	public static function forget() {
		delete_option( self::OPTION );
	}

	/**
	 * Installed on a site that is already connected (another Smarfle plugin connected it): fetch once, on the next
	 * admin page, at most once an hour.
	 */
	public static function first_fetch() {
		$core = Smarfle_Core::instance();
		if ( ! current_user_can( 'manage_options' ) || ! $core->is_connected() || ! empty( self::saved() ) || get_transient( self::AUTOLOAD ) ) {
			return;
		}
		set_transient( self::AUTOLOAD, 1, HOUR_IN_SECONDS );
		self::refresh();
	}

	/* ------------------------------------------------------------------ Blocks, shortcodes, Elementor */

	/**
	 * Registers the blocks (drawn on the server) and the shortcodes.
	 */
	public static function register_blocks() {
		$url = plugins_url( 'assets/', SMARFLE_REVIEWS_FILE );
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		wp_register_style( 'smarfle-reviews', $url . 'reviews' . $min . '.css', array(), SMARFLE_REVIEWS_VERSION );
		wp_register_script( 'smarfle-reviews-carousel', $url . 'carousel' . $min . '.js', array(), SMARFLE_REVIEWS_VERSION, array( 'in_footer' => true ) );
		wp_register_script(
			'smarfle-reviews-editor',
			$url . 'editor' . $min . '.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			SMARFLE_REVIEWS_VERSION,
			array( 'in_footer' => true )
		);
		if ( is_admin() ) {
			wp_add_inline_script( 'smarfle-reviews-editor', 'window.smarfleReviews = ' . wp_json_encode( Smarfle_Reviews_Render::editor_data() ) . ';', 'before' );
		}
		wp_set_script_translations( 'smarfle-reviews-editor', 'smarfle-reviews' );
		register_block_type( SMARFLE_REVIEWS_DIR . '/blocks/reviews', array( 'render_callback' => array( 'Smarfle_Reviews_Render', 'reviews_block' ) ) );
		register_block_type( SMARFLE_REVIEWS_DIR . '/blocks/review-badge', array( 'render_callback' => array( 'Smarfle_Reviews_Render', 'badge_block' ) ) );
		add_shortcode( 'smarfle_reviews', array( 'Smarfle_Reviews_Render', 'reviews_shortcode' ) );
		add_shortcode( 'smarfle_review_badge', array( 'Smarfle_Reviews_Render', 'badge_shortcode' ) );
	}

	/**
	 * Elementor widgets (only when Elementor is active).
	 *
	 * @param object $widgets_manager Elementor's widgets manager.
	 */
	public static function register_elementor( $widgets_manager ) {
		require_once __DIR__ . '/elementor/class-smarfle-reviews-elementor-list.php';
		require_once __DIR__ . '/elementor/class-smarfle-reviews-elementor-badge.php';
		$widgets_manager->register( new Smarfle_Reviews_Elementor_List() );
		$widgets_manager->register( new Smarfle_Reviews_Elementor_Badge() );
	}

	/* ------------------------------------------------------------------ The Smarfle page */

	/**
	 * Messages for this plugin's buttons.
	 *
	 * @param array $notices Notices.
	 * @return array
	 */
	public static function page_notices( $notices ) {
		$notices['reviews_refreshed'] = array( 'success', __( 'Reviews refreshed from Smarfle.', 'smarfle-reviews' ) );
		$notices['reviews_wait']      = array( 'warning', __( 'Reviews can be refreshed once a week; they also refresh by themselves every week.', 'smarfle-reviews' ) );
		$notices['reviews_failed']    = array( 'error', __( 'Smarfle did not answer. Your saved reviews stay; try again later.', 'smarfle-reviews' ) );
		return $notices;
	}

	/**
	 * The Reviews checklist.
	 *
	 * @param Smarfle_Core $core The core.
	 */
	public static function render_section( $core ) {
		$saved = self::saved();
		$data  = self::data();
		echo '<h2>' . esc_html__( 'Reviews', 'smarfle-reviews' ) . '</h2>';
		echo '<ol class="smarfle-checklist">';

		echo '<li><strong>' . esc_html__( 'Your Google reviews', 'smarfle-reviews' ) . '</strong><br>';
		if ( ! $core->is_connected() ) {
			echo esc_html__( 'Connect to Smarfle above. Until then, the blocks show sample reviews to you only; visitors see nothing.', 'smarfle-reviews' );
		} elseif ( empty( $data['reviews'] ) ) {
			if ( ! empty( $saved['fetched_at'] ) && (int) $saved['fetched_at'] < time() - self::MAX_AGE ) {
				echo esc_html__( 'Your saved reviews are over 30 days old, so they are hidden. Smarfle has not answered since.', 'smarfle-reviews' );
			} else {
				echo esc_html__( 'No Google reviews in Smarfle yet. Connect your Google Business Profile in Smarfle, then press Refresh reviews.', 'smarfle-reviews' ) . ' <a href="' . esc_url( $core->app_url( '/gbp' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Connect Google in Smarfle', 'smarfle-reviews' ) . '</a>';
			}
		} else {
			$count   = count( $data['reviews'] );
			$matched = count(
				array_filter(
					$data['reviews'],
					function ( $r ) {
						return '' !== $r['service'];
					}
				)
			);
			echo '<span class="smarfle-checklist__done">' . esc_html(
				sprintf(
					/* translators: 1: number of reviews kept, 2: how long ago they were refreshed. */
					__( '%1$d reviews saved, refreshed %2$s ago.', 'smarfle-reviews' ),
					$count,
					human_time_diff( (int) $saved['fetched_at'] )
				)
			) . '</span> ';
			if ( $matched > 0 ) {
				echo esc_html(
					sprintf(
						/* translators: %d: number of reviews matched to a service. */
						_n( '%d of them is matched to the service of the job it came from.', '%d of them are matched to the service of the job they came from.', $matched, 'smarfle-reviews' ),
						$matched
					)
				);
			}
		}
		if ( $core->is_connected() ) {
			echo '<div class="smarfle-checklist__step-actions">';
			$core->post_button( 'smarfle_reviews_refresh', __( 'Refresh reviews', 'smarfle-reviews' ) );
			echo '</div>';
		}
		echo '</li>';

		echo '<li><strong>' . esc_html__( 'Show them', 'smarfle-reviews' ) . '</strong><br>';
		echo esc_html__( 'Add the "Smarfle reviews" block to any page (also an Elementor widget and the [smarfle_reviews] shortcode). On a service page it leads with reviews of that service; set a service on the block to choose yourself. The "Smarfle review badge" block shows your Google rating.', 'smarfle-reviews' ) . '</li>';

		echo '<li><strong>' . esc_html__( 'Why no review stars in Google results', 'smarfle-reviews' ) . '</strong><br>';
		echo esc_html__( 'Google does not show stars for reviews a business puts on its own website about itself, and treats that markup as spam. So this plugin adds none: your stars stay on your Google listing, where they count.', 'smarfle-reviews' ) . '</li>';
		echo '</ol>';
	}

	/**
	 * Refresh reviews (once a week).
	 */
	public static function handle_refresh() {
		$core = Smarfle_Core::instance();
		$core->guard_admin_post( 'smarfle_reviews_refresh' );
		if ( get_transient( self::MANUAL ) ) {
			$core->redirect_page( 'reviews_wait' );
		}
		set_transient( self::MANUAL, 1, WEEK_IN_SECONDS );
		$res = self::refresh();
		$core->redirect_page( $res['ok'] ? 'reviews_refreshed' : 'reviews_failed' );
	}
}
