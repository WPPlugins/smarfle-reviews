<?php
/**
 * Plugin Name:       Smarfle Reviews
 * Plugin URI:        https://www.smarfle.com/features/integrations
 * Description:       Your Google reviews on your website, matched to each page: service pages lead with reviews of that service. A Google rating badge, refreshed weekly from Smarfle. For US home service and local businesses with a Smarfle account.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Smarfle
 * Author URI:        https://www.smarfle.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smarfle-reviews
 *
 * @package Smarfle_Reviews
 */

defined( 'ABSPATH' ) || exit;

define( 'SMARFLE_REVIEWS_VERSION', '1.0.0' );
define( 'SMARFLE_REVIEWS_FILE', __FILE__ );
define( 'SMARFLE_REVIEWS_DIR', __DIR__ );

// The shared Smarfle core (one connection for every Smarfle plugin on the site; the newest copy loads).
require_once __DIR__ . '/includes/core/loader.php';
smarfle_core_register( '1.3.3', __DIR__ . '/includes/core', plugins_url( 'includes/core', __FILE__ ) );

require_once __DIR__ . '/includes/class-smarfle-reviews.php';
add_action( 'plugins_loaded', array( 'Smarfle_Reviews', 'init' ) );

/**
 * Deactivated and no other Smarfle plugin left active: stop the shared background jobs (the connection is kept, so
 * turning a Smarfle plugin back on needs no new connection).
 */
function smarfle_reviews_deactivate() {
	foreach ( (array) get_option( 'active_plugins', array() ) as $smarfle_plugin ) {
		if ( 0 === strpos( (string) $smarfle_plugin, 'smarfle-' ) && plugin_basename( __FILE__ ) !== $smarfle_plugin ) {
			return;
		}
	}
	wp_clear_scheduled_hook( 'smarfle_weekly_refresh' );
	wp_clear_scheduled_hook( 'smarfle_retry_queue' );
}
register_deactivation_hook( __FILE__, 'smarfle_reviews_deactivate' );
