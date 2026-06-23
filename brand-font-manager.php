<?php
/**
 * Plugin Name: Brand Font Manager
 * Description: Manage your site fonts with 3 modes: Simple, Advanced, and Strict. Includes font scanner and custom font upload.
 * Version:     2.1.0
 * Author:      Abderrahim KHALID
 * Text Domain: brand-font-manager
 * Domain Path: /languages
 * Network:     true
 * Requires at least: 5.0
 * Tested up to: 7.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'BFM_VERSION', '2.1.0' );
define( 'BFM_FILE', __FILE__ );
define( 'BFM_BASENAME', plugin_basename( __FILE__ ) );
define( 'BFM_PATH', plugin_dir_path( __FILE__ ) );
define( 'BFM_URL',  plugin_dir_url( __FILE__ ) );
define( 'BFM_CAPABILITY', 'manage_bfm' );
define( 'BFM_API_URL', 'https://dp-starter.khalid.digital' );

// Load translations
function bfm_load_textdomain() {
    load_plugin_textdomain( 'brand-font-manager', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'bfm_load_textdomain' );

// License system FIRST
require_once BFM_PATH . 'inc/license.php';

// Settings page (always loaded — includes license tab)
require_once BFM_PATH . 'admin/class-bfm-settings.php';
new BFM_Settings();

// AJAX handlers (always loaded — local code)
require_once BFM_PATH . 'admin/class-bfm-ajax.php';
new BFM_Ajax();

// Only load premium code if licensed
if ( bfm_is_licensed() ) {
    bfm_load_premium_code();
}

// ─── Activation ──────────────────────────────────────────────────────────────

function bfm_add_caps_for_blog() {
    $role = get_role( 'administrator' );
    if ( ! $role ) return;
    $role->add_cap( BFM_CAPABILITY );
}

function bfm_activate( $network_wide = false ) {
    if ( is_multisite() && $network_wide ) {
        $site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
        foreach ( $site_ids as $site_id ) {
            switch_to_blog( $site_id );
            bfm_add_caps_for_blog();
            restore_current_blog();
        }
    } else {
        bfm_add_caps_for_blog();
    }

    // Initialize settings defaults if not set
    if ( function_exists( 'bfm_settings_defaults' ) ) {
        $defaults = bfm_settings_defaults();
        $current  = get_option( 'bfm_settings', [] );
        if ( empty( $current ) ) {
            update_option( 'bfm_settings', $defaults );
        }
    }

    // Create uploads/brand-fonts/ folder
    $upload_dir = wp_upload_dir();
    $fonts_dir  = $upload_dir['basedir'] . '/brand-fonts';
    if ( ! file_exists( $fonts_dir ) ) {
        wp_mkdir_p( $fonts_dir );
    }

    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'bfm_activate' );

function bfm_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'bfm_deactivate' );

function bfm_add_caps_on_new_blog( $blog_id ) {
    if ( ! is_multisite() ) return;
    switch_to_blog( $blog_id );
    bfm_add_caps_for_blog();
    restore_current_blog();
}
add_action( 'wpmu_new_blog', 'bfm_add_caps_on_new_blog' );

function bfm_maybe_add_caps() {
    $role = get_role( 'administrator' );
    if ( $role && ! $role->has_cap( BFM_CAPABILITY ) ) {
        $role->add_cap( BFM_CAPABILITY );
    }
}
add_action( 'admin_init', 'bfm_maybe_add_caps' );
