<?php
/**
 * Plugin Name: Remark CORS Media
 * Plugin URI:  https://remark.no
 * Description: CORS headers for media files and M3U playlist shortcode for external players.
 * Version:     1.0.0
 * Author:      REMARK Van-Vliet
 * Author URI:  https://remark.no
 * License:     GPL-2.0+
 * Text Domain: remark-cors-media
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'RCM_VERSION', '1.0.0' );
define( 'RCM_PATH', plugin_dir_path( __FILE__ ) );
define( 'RCM_URL', plugin_dir_url( __FILE__ ) );

require_once RCM_PATH . 'includes/settings.php';
require_once RCM_PATH . 'includes/htaccess.php';
require_once RCM_PATH . 'includes/server-detect.php';
require_once RCM_PATH . 'includes/m3u.php';

register_activation_hook( __FILE__, 'rcm_activate' );
register_deactivation_hook( __FILE__, 'rcm_deactivate' );

function rcm_activate() {
    // Nothing automatic — .htaccess is opt-in via settings
}

function rcm_deactivate() {
    rcm_remove_htaccess_block();
}
