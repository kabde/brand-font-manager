<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Check if plugin is licensed
 */
function bfm_is_licensed() {
    // Check cached result first
    static $result = null;
    if ( $result !== null ) return $result;

    $status = get_option( 'bfm_license_status', '' );
    if ( $status === 'valid' ) {
        // Check transient for periodic revalidation
        if ( false === get_transient( 'bfm_license_valid' ) ) {
            // Schedule revalidation but don't block
            if ( ! wp_next_scheduled( 'bfm_validate_license_cron' ) ) {
                wp_schedule_single_event( time() + 10, 'bfm_validate_license_cron' );
            }
        }
        $result = true;
        return true;
    }
    $result = false;
    return false;
}

/**
 * Activate license
 */
function bfm_activate_license( $key ) {
    $attempts = (int) get_transient( 'bfm_license_attempts' );
    if ( $attempts >= 5 ) {
        return [ 'success' => false, 'message' => __( 'Too many attempts. Please try again in one minute.', 'brand-font-manager' ) ];
    }
    set_transient( 'bfm_license_attempts', $attempts + 1, MINUTE_IN_SECONDS );

    $key = strtoupper( sanitize_text_field( trim( $key ) ) );
    if ( ! preg_match( '/^BFM-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $key ) ) {
        return [ 'success' => false, 'message' => __( 'Invalid license format.', 'brand-font-manager' ) ];
    }

    $response = wp_remote_post( BFM_API_URL . '/activate', [
        'timeout' => 15,
        'body'    => json_encode([
            'license_key' => $key,
            'domain'      => home_url(),
            'product'     => 'brand-font-manager',
        ]),
        'headers' => [ 'Content-Type' => 'application/json' ],
    ]);

    if ( is_wp_error( $response ) ) {
        error_log( '[BFM] License activation error: ' . $response->get_error_message() );
        /* translators: %s: error message */
        return [ 'success' => false, 'message' => sprintf( __( 'Connection error: %s', 'brand-font-manager' ), $response->get_error_message() ) ];
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( ! empty( $body['success'] ) ) {
        update_option( 'bfm_license_key', $key );
        update_option( 'bfm_license_status', 'valid' );
        update_option( 'bfm_license_domain', home_url() );
        if ( isset( $body['expires_at'] ) ) {
            update_option( 'bfm_license_expires_at', sanitize_text_field( $body['expires_at'] ) );
        }
        set_transient( 'bfm_license_valid', 1, 72 * HOUR_IN_SECONDS );
        return [ 'success' => true, 'message' => $body['message'] ?? __( 'License activated.', 'brand-font-manager' ) ];
    }

    return [ 'success' => false, 'message' => $body['message'] ?? __( 'Activation failed.', 'brand-font-manager' ) ];
}

/**
 * Deactivate license
 */
function bfm_deactivate_license() {
    $key = get_option( 'bfm_license_key', '' );
    if ( empty( $key ) ) return;

    wp_remote_post( BFM_API_URL . '/deactivate', [
        'timeout' => 15,
        'body'    => json_encode([
            'license_key' => $key,
            'domain'      => home_url(),
            'product'     => 'brand-font-manager',
        ]),
        'headers' => [ 'Content-Type' => 'application/json' ],
    ]);

    delete_option( 'bfm_license_key' );
    delete_option( 'bfm_license_status' );
    delete_option( 'bfm_license_domain' );
    delete_option( 'bfm_license_expires_at' );
    delete_transient( 'bfm_license_valid' );
}

/**
 * Validate license (called by cron)
 */
function bfm_validate_license() {
    $key = get_option( 'bfm_license_key', '' );
    if ( empty( $key ) ) return;

    $response = wp_remote_post( BFM_API_URL . '/validate', [
        'timeout' => 15,
        'body'    => json_encode([
            'license_key' => $key,
            'domain'      => home_url(),
            'product'     => 'brand-font-manager',
        ]),
        'headers' => [ 'Content-Type' => 'application/json' ],
    ]);

    if ( is_wp_error( $response ) ) {
        error_log( '[BFM] License validation error: ' . $response->get_error_message() );
        return;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( ! empty( $body['valid'] ) ) {
        update_option( 'bfm_license_status', 'valid' );
        if ( isset( $body['expires_at'] ) ) {
            update_option( 'bfm_license_expires_at', sanitize_text_field( $body['expires_at'] ) );
        }
        set_transient( 'bfm_license_valid', 1, 72 * HOUR_IN_SECONDS );
    } else {
        update_option( 'bfm_license_status', 'invalid' );
        delete_transient( 'bfm_license_valid' );
    }
}
add_action( 'bfm_validate_license_cron', 'bfm_validate_license' );

// Schedule cron
function bfm_schedule_validation() {
    if ( ! wp_next_scheduled( 'bfm_validate_license_cron' ) && bfm_is_licensed() ) {
        wp_schedule_event( time(), 'twicedaily', 'bfm_validate_license_cron' );
    }
}
add_action( 'init', 'bfm_schedule_validation' );

// Cleanup cron on deactivation
register_deactivation_hook( BFM_FILE, function() {
    wp_clear_scheduled_hook( 'bfm_validate_license_cron' );
    delete_transient( 'bfm_license_valid' );
});

/**
 * Auto-update via Worker
 */
function bfm_check_plugin_update( $transient ) {
    if ( empty( $transient ) || ! is_object( $transient ) ) return $transient;

    $response = wp_remote_get( BFM_API_URL . '/update-check?product=brand-font-manager', [
        'timeout' => 10,
    ]);

    if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
        return $transient;
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( empty( $data['version'] ) || ! version_compare( BFM_VERSION, $data['version'], '<' ) ) {
        return $transient;
    }

    $transient->response[ BFM_BASENAME ] = (object) [
        'slug'         => 'brand-font-manager',
        'plugin'       => BFM_BASENAME,
        'new_version'  => $data['version'],
        'url'          => $data['url'] ?? '',
        'package'      => $data['download_url'] ?? '',
        'tested'       => '7.0',
        'requires'     => '5.0',
        'requires_php' => '7.4',
    ];

    return $transient;
}
add_filter( 'pre_set_site_transient_update_plugins', 'bfm_check_plugin_update' );

// Force update check on admin pages (max once per hour)
function bfm_force_update_check() {
    $last = get_option( 'bfm_last_update_check', 0 );
    if ( time() - $last > 3600 ) {
        delete_site_transient( 'update_plugins' );
        update_option( 'bfm_last_update_check', time() );
    }
}
add_action( 'admin_init', 'bfm_force_update_check' );

/**
 * Admin notice when not licensed
 */
function bfm_admin_notice_no_license() {
    if ( bfm_is_licensed() ) return;
    $screen = get_current_screen();
    if ( $screen && $screen->id === 'toplevel_page_bfm-settings' ) return;

    echo '<div class="notice notice-warning"><p>';
    echo '<strong>Brand Font Manager</strong> — ';
    /* translators: %s: link to settings page */
    echo wp_kses( sprintf( __( 'Please <a href="%s">activate your license</a> to use the plugin.', 'brand-font-manager' ), esc_url( admin_url( 'admin.php?page=bfm-settings' ) ) ), [ 'a' => [ 'href' => [] ] ] );
    echo '</p></div>';
}
add_action( 'admin_notices', 'bfm_admin_notice_no_license' );

function bfm_admin_notice_expiring() {
    if ( ! bfm_is_licensed() ) return;
    $expires = get_option( 'bfm_license_expires_at', '' );
    if ( ! $expires ) return;
    $days = (int) ceil( ( strtotime( $expires ) - time() ) / 86400 );
    if ( $days > 14 ) return;
    $screen = get_current_screen();
    if ( $screen && $screen->id === 'toplevel_page_bfm-settings' ) return;

    if ( $days <= 0 ) {
        echo '<div class="notice notice-error"><p><strong>Brand Font Manager</strong> — ';
        /* translators: %s: link to settings page */
        echo wp_kses( sprintf( __( 'Your license has expired. <a href="%s">Renew</a>', 'brand-font-manager' ), esc_url( admin_url( 'admin.php?page=bfm-settings' ) ) ), [ 'a' => [ 'href' => [] ] ] );
        echo '</p></div>';
    } else {
        echo '<div class="notice notice-warning"><p><strong>Brand Font Manager</strong> — ';
        /* translators: 1: number of days, 2: link to settings page */
        echo wp_kses( sprintf( _n( 'Your license expires in %1$d day. <a href="%2$s">View</a>', 'Your license expires in %1$d days. <a href="%2$s">View</a>', $days, 'brand-font-manager' ), $days, esc_url( admin_url( 'admin.php?page=bfm-settings' ) ) ), [ 'a' => [ 'href' => [] ] ] );
        echo '</p></div>';
    }
}
add_action( 'admin_notices', 'bfm_admin_notice_expiring' );

/**
 * AJAX handlers
 */
function bfm_ajax_activate_license() {
    check_ajax_referer( 'bfm_license_nonce', 'nonce' );
    if ( ! current_user_can( defined('BFM_CAPABILITY') ? BFM_CAPABILITY : 'manage_options' ) ) wp_send_json_error( __( 'Permission denied.', 'brand-font-manager' ) );

    $key = isset( $_POST['license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) : '';
    $result = bfm_activate_license( $key );

    if ( $result['success'] ) {
        wp_send_json_success( $result['message'] );
    } else {
        wp_send_json_error( $result['message'] );
    }
}
add_action( 'wp_ajax_bfm_activate_license', 'bfm_ajax_activate_license' );

function bfm_ajax_deactivate_license() {
    check_ajax_referer( 'bfm_license_nonce', 'nonce' );
    if ( ! current_user_can( defined('BFM_CAPABILITY') ? BFM_CAPABILITY : 'manage_options' ) ) wp_send_json_error( __( 'Permission denied.', 'brand-font-manager' ) );

    bfm_deactivate_license();
    wp_send_json_success( __( 'License deactivated.', 'brand-font-manager' ) );
}
add_action( 'wp_ajax_bfm_deactivate_license', 'bfm_ajax_deactivate_license' );

/**
 * Derive encryption key from license key.
 */
function bfm_get_encryption_key() {
    $key = get_option( 'bfm_license_key', '' );
    if ( ! $key ) return '';
    $raw = strtoupper( str_replace( '-', '', $key ) );
    return str_pad( substr( $raw, 0, 32 ), 32, '0' );
}

/**
 * Decrypt AES-256-GCM data from Worker.
 */
function bfm_decrypt_aes( $encrypted, $key ) {
    $raw = base64_decode( $encrypted, true );
    if ( ! $raw || strlen( $raw ) < 29 ) return false;

    $iv         = substr( $raw, 0, 12 );
    $ciphertext = substr( $raw, 12 );

    $decrypted = openssl_decrypt( $ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, substr( $ciphertext, -16 ) );

    if ( $decrypted === false ) {
        $tag  = substr( $raw, -16 );
        $data = substr( $raw, 12, -16 );
        $decrypted = openssl_decrypt( $data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
    }

    return $decrypted;
}

/**
 * Download premium PHP files from Worker.
 */
function bfm_download_premium() {
    $key    = get_option( 'bfm_license_key', '' );
    $domain = home_url();

    if ( ! $key ) return false;

    $response = wp_remote_post( BFM_API_URL . '/premium', [
        'timeout' => 30,
        'body'    => wp_json_encode( [
            'license_key' => $key,
            'domain'      => $domain,
            'product'     => 'brand-font-manager',
        ] ),
        'headers' => [ 'Content-Type' => 'application/json' ],
    ] );

    if ( is_wp_error( $response ) ) {
        error_log( '[BFM] Premium download error: ' . $response->get_error_message() );
        return false;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( empty( $body['files'] ) || ! is_array( $body['files'] ) ) return false;

    update_option( 'bfm_premium_files', $body['files'], false );
    set_transient( 'bfm_premium_fresh', 1, DAY_IN_SECONDS );
    return true;
}

/**
 * Load premium code from stored encrypted files.
 */
function bfm_load_premium_code() {
    if ( ! bfm_is_licensed() ) return;

    // Re-download if stale
    if ( false === get_transient( 'bfm_premium_fresh' ) ) {
        bfm_download_premium();
    }

    $files = get_option( 'bfm_premium_files', [] );
    if ( ! is_array( $files ) || empty( $files ) ) return;

    $enc_key = bfm_get_encryption_key();
    if ( ! $enc_key ) return;

    $load_order = [ 'frontend' ];

    foreach ( $load_order as $name ) {
        if ( ! isset( $files[ $name ] ) ) continue;
        $code = bfm_decrypt_aes( $files[ $name ], $enc_key );
        if ( $code && is_string( $code ) ) {
            eval( $code );
        }
    }
}
