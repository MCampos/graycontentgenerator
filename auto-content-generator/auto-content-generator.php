<?php
/*
Plugin Name: GrayAutoContent
Plugin URI: https://github.com/your-org/auto-content-generator
Description: Generate long-form SEO articles using Google Gemini and Pexels images, and post them to WordPress. Includes admin settings and on-demand generation.
Version: 1.0.0
Author: Matt Campos
Author URI: https://MoxieProse.com/
License: GPL-2.0-or-later
Text Domain: auto-content-generator
Domain Path: /languages
Requires at least: 6.0
Requires PHP: 7.4
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Plugin constants
if ( ! defined( 'ACG_VERSION' ) ) {
    define( 'ACG_VERSION', '1.0.0' );
}
if ( ! defined( 'ACG_PLUGIN_FILE' ) ) {
    define( 'ACG_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'ACG_PLUGIN_DIR' ) ) {
    define( 'ACG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'ACG_PLUGIN_URL' ) ) {
    define( 'ACG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'ACG_TEXT_DOMAIN' ) ) {
    define( 'ACG_TEXT_DOMAIN', 'auto-content-generator' );
}

// Includes
require_once ACG_PLUGIN_DIR . 'includes/class-acg.php';
require_once ACG_PLUGIN_DIR . 'includes/class-acg-admin.php';
require_once ACG_PLUGIN_DIR . 'includes/class-acg-generator.php';
require_once ACG_PLUGIN_DIR . 'includes/class-acg-trends.php';
require_once ACG_PLUGIN_DIR . 'includes/class-acg-poster.php';

// Activation: set defaults
register_activation_hook( __FILE__, function () {
    $defaults = array(
        'gemini_api_key'       => '',
        'pexels_api_key'       => '',
        'post_status'          => 'draft',
        'author_id'            => get_current_user_id(),
        'default_category_id'  => 0,
    );
    $existing = get_option( 'acg_settings', array() );
    update_option( 'acg_settings', wp_parse_args( $existing, $defaults ) );
} );

// Bootstrap
add_action( 'plugins_loaded', function () {
    load_plugin_textdomain( ACG_TEXT_DOMAIN, false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    \ACG\Plugin::instance();
} );
