<?php
/**
 * Plugin Name:       WP AJAX Shortcode
 * Plugin URI:        https://github.com/SyedFaizanHussainAbidi/wp-ajax-shortcode
 * Description:       [ajax_posts] shortcode: filter posts by term, search and "load more" without page reloads, through a validated read-only REST endpoint.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Syed Faizan Hussain Abidi
 * Author URI:        https://github.com/SyedFaizanHussainAbidi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-ajax-shortcode
 *
 * @package WPAS
 */

declare( strict_types=1 );

namespace WPAS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPAS_VERSION', '1.0.0' );
define( 'WPAS_FILE', __FILE__ );
define( 'WPAS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPAS_URL', plugin_dir_url( __FILE__ ) );

require_once WPAS_DIR . 'includes/class-query-args.php';
require_once WPAS_DIR . 'includes/class-post-formatter.php';
require_once WPAS_DIR . 'includes/class-rest-controller.php';
require_once WPAS_DIR . 'includes/class-assets.php';
require_once WPAS_DIR . 'includes/class-shortcode.php';

Rest_Controller::init();
Assets::init();
Shortcode::init();
