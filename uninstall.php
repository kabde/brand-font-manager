<?php
/**
 * Brand Font Manager — Uninstall
 *
 * Fired when the plugin is uninstalled.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete options
delete_option( 'bfm_settings' );
delete_option( 'bfm_license_key' );
delete_option( 'bfm_license_status' );
delete_option( 'bfm_license_domain' );
delete_option( 'bfm_license_expires_at' );
delete_option( 'bfm_custom_fonts' );
delete_option( 'bfm_premium_files' );

// Delete transients
delete_transient( 'bfm_license_valid' );
delete_transient( 'bfm_license_attempts' );
delete_transient( 'bfm_premium_fresh' );

// Clear cron
wp_clear_scheduled_hook( 'bfm_validate_license_cron' );

// Remove capability from all roles
foreach ( [ 'administrator', 'editor', 'author' ] as $role_name ) {
    $role = get_role( $role_name );
    if ( $role && $role->has_cap( 'manage_bfm' ) ) {
        $role->remove_cap( 'manage_bfm' );
    }
}

// Delete uploads/brand-fonts/ folder
$upload_dir = wp_upload_dir();
$fonts_dir  = $upload_dir['basedir'] . '/brand-fonts';
if ( is_dir( $fonts_dir ) ) {
    $files = glob( $fonts_dir . '/*' );
    if ( $files ) {
        foreach ( $files as $file ) {
            if ( is_file( $file ) ) {
                unlink( $file );
            }
        }
    }
    rmdir( $fonts_dir );
}
