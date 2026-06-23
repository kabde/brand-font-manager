<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class BFM_Ajax {

    public function __construct() {
        add_action( 'wp_ajax_bfm_upload_font',    [ $this, 'upload_font' ] );
        add_action( 'wp_ajax_bfm_delete_font',    [ $this, 'delete_font' ] );
        add_action( 'wp_ajax_bfm_scan_fonts',     [ $this, 'scan_fonts' ] );
        add_action( 'wp_ajax_bfm_get_google_fonts', [ $this, 'get_google_fonts' ] );
    }

    /**
     * Upload a custom font file.
     */
    public function upload_font() {
        check_ajax_referer( 'bfm_nonce', 'nonce' );
        if ( ! current_user_can( BFM_CAPABILITY ) ) {
            wp_send_json_error( __( 'Permission denied.', 'brand-font-manager' ) );
        }

        if ( empty( $_FILES['font_file'] ) ) {
            wp_send_json_error( __( 'No file uploaded.', 'brand-font-manager' ) );
        }

        $file = $_FILES['font_file'];
        $name = isset( $_POST['font_name'] ) ? sanitize_text_field( wp_unslash( $_POST['font_name'] ) ) : '';
        $weight = isset( $_POST['font_weight'] ) ? sanitize_text_field( wp_unslash( $_POST['font_weight'] ) ) : '400';

        if ( empty( $name ) ) {
            wp_send_json_error( __( 'Font name is required.', 'brand-font-manager' ) );
        }

        // Validate extension
        $allowed = [ 'woff2', 'woff', 'ttf', 'otf' ];
        $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, $allowed, true ) ) {
            wp_send_json_error( __( 'Unsupported format. Use woff2, woff, ttf, or otf.', 'brand-font-manager' ) );
        }

        // Validate MIME type
        $allowed_mimes = [
            'woff2' => 'font/woff2',
            'woff'  => 'font/woff',
            'ttf'   => 'font/sfnt',
            'otf'   => 'font/otf',
        ];
        $filetype = wp_check_filetype( $file['name'], $allowed_mimes );
        if ( ! $filetype['ext'] && ! $filetype['type'] ) {
            // Fallback: some servers don't recognize font MIME types
            // Verify the extension is still in our allowed list
            if ( ! in_array( $ext, $allowed, true ) ) {
                wp_send_json_error( __( 'Invalid file type.', 'brand-font-manager' ) );
            }
        }

        // Validate size (25MB)
        if ( $file['size'] > 25 * 1024 * 1024 ) {
            wp_send_json_error( __( 'File exceeds the maximum size of 25 MB.', 'brand-font-manager' ) );
        }

        // Validate no upload error
        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            wp_send_json_error( __( 'Error during file upload.', 'brand-font-manager' ) );
        }

        // Create target directory
        $upload_dir = wp_upload_dir();
        $fonts_dir  = $upload_dir['basedir'] . '/brand-fonts';
        if ( ! file_exists( $fonts_dir ) ) {
            if ( ! wp_mkdir_p( $fonts_dir ) ) {
                wp_send_json_error( __( 'Unable to create the fonts directory. Check permissions.', 'brand-font-manager' ) );
            }
        }

        // Sanitize filename
        $safe_name = sanitize_file_name( $name );
        $filename  = $safe_name . '-' . $weight . '.' . $ext;
        $filepath  = $fonts_dir . '/' . $filename;

        // Avoid overwriting
        $counter = 1;
        while ( file_exists( $filepath ) ) {
            $filename = $safe_name . '-' . $weight . '-' . $counter . '.' . $ext;
            $filepath = $fonts_dir . '/' . $filename;
            $counter++;
        }

        if ( ! move_uploaded_file( $file['tmp_name'], $filepath ) ) {
            wp_send_json_error( __( 'Unable to save the file.', 'brand-font-manager' ) );
        }

        // Save to option
        $fonts = json_decode( get_option( 'bfm_custom_fonts', '[]' ), true );
        if ( ! is_array( $fonts ) ) $fonts = [];

        $fonts[] = [
            'name'   => $name,
            'file'   => $filename,
            'weight' => $weight,
            'style'  => 'normal',
        ];

        update_option( 'bfm_custom_fonts', wp_json_encode( $fonts ) );

        wp_send_json_success( [
            /* translators: %s: font name */
            'message' => sprintf( __( 'Font "%s" uploaded successfully.', 'brand-font-manager' ), esc_html( $name ) ),
            'font'    => end( $fonts ),
        ] );
    }

    /**
     * Delete a custom font file.
     */
    public function delete_font() {
        check_ajax_referer( 'bfm_nonce', 'nonce' );
        if ( ! current_user_can( BFM_CAPABILITY ) ) {
            wp_send_json_error( __( 'Permission denied.', 'brand-font-manager' ) );
        }

        $index = isset( $_POST['font_index'] ) ? (int) $_POST['font_index'] : -1;

        $fonts = json_decode( get_option( 'bfm_custom_fonts', '[]' ), true );
        if ( ! is_array( $fonts ) || ! isset( $fonts[ $index ] ) ) {
            wp_send_json_error( __( 'Font not found.', 'brand-font-manager' ) );
        }

        // Delete file — use basename to prevent path traversal
        $upload_dir = wp_upload_dir();
        $fonts_dir  = realpath( $upload_dir['basedir'] . '/brand-fonts' );
        $safe_file  = basename( $fonts[ $index ]['file'] );
        $filepath   = $fonts_dir . '/' . $safe_file;

        // Verify the file is inside the brand-fonts directory
        if ( $fonts_dir && file_exists( $filepath ) && strpos( realpath( $filepath ), $fonts_dir ) === 0 ) {
            wp_delete_file( $filepath );
        }

        // Remove from array
        array_splice( $fonts, $index, 1 );
        update_option( 'bfm_custom_fonts', wp_json_encode( array_values( $fonts ) ) );

        wp_send_json_success( __( 'Font deleted.', 'brand-font-manager' ) );
    }

    /**
     * Scan site fonts (premium feature).
     */
    public function scan_fonts() {
        check_ajax_referer( 'bfm_nonce', 'nonce' );
        if ( ! current_user_can( BFM_CAPABILITY ) ) {
            wp_send_json_error( __( 'Permission denied.', 'brand-font-manager' ) );
        }

        if ( ! function_exists( 'bfm_scan_site_fonts' ) ) {
            wp_send_json_error( __( 'Premium feature required. Please activate your license.', 'brand-font-manager' ) );
        }

        $results = bfm_scan_site_fonts();
        wp_send_json_success( $results );
    }

    /**
     * Get Google Fonts list with weights — fetches full catalog from Google Fonts API.
     * Cached in transient for 30 days.
     */
    public function get_google_fonts() {
        check_ajax_referer( 'bfm_nonce', 'nonce' );

        // Check cache first
        $cached = get_transient( 'bfm_google_fonts_list' );
        if ( $cached && is_array( $cached ) ) {
            wp_send_json_success( $cached );
        }

        // Fetch from Google Fonts API (free, no key required for this endpoint)
        $response = wp_remote_get( 'https://fonts.google.com/metadata/fonts', [
            'timeout' => 15,
        ] );

        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            // Fallback to hardcoded top fonts if API fails
            wp_send_json_success( $this->get_fallback_fonts() );
        }

        $body = wp_remote_retrieve_body( $response );
        // Google returns JSON with a ")]}'" prefix — strip it
        $body = preg_replace( '/^\)\]\}\'\s*/', '', $body );
        $data = json_decode( $body, true );

        if ( ! $data || ! isset( $data['familyMetadataList'] ) ) {
            wp_send_json_success( $this->get_fallback_fonts() );
        }

        $fonts = [];
        foreach ( $data['familyMetadataList'] as $font ) {
            $family = $font['family'] ?? '';
            if ( ! $family ) continue;

            // Get available weights
            $weights = [];
            if ( isset( $font['fonts'] ) && is_array( $font['fonts'] ) ) {
                foreach ( array_keys( $font['fonts'] ) as $variant ) {
                    // Variants like "400", "400i", "700", "700i"
                    $w = preg_replace( '/[^0-9]/', '', $variant );
                    if ( $w && strlen( $w ) === 3 ) {
                        $weights[] = $w;
                    }
                }
            }

            if ( empty( $weights ) ) {
                $weights = [ '400' ];
            }

            $weights = array_unique( $weights );
            sort( $weights );

            $fonts[ $family ] = $weights;
        }

        // Cache for 30 days
        if ( ! empty( $fonts ) ) {
            set_transient( 'bfm_google_fonts_list', $fonts, 30 * DAY_IN_SECONDS );
        }

        wp_send_json_success( $fonts );
    }

    /**
     * Fallback fonts if Google API is unavailable.
     */
    private function get_fallback_fonts() {
        return [
            'Inter'               => [ '100','200','300','400','500','600','700','800','900' ],
            'Poppins'             => [ '100','200','300','400','500','600','700','800','900' ],
            'Roboto'              => [ '100','300','400','500','700','900' ],
            'Open Sans'           => [ '300','400','500','600','700','800' ],
            'Montserrat'          => [ '100','200','300','400','500','600','700','800','900' ],
            'Lato'                => [ '100','300','400','700','900' ],
            'Oswald'              => [ '200','300','400','500','600','700' ],
            'Raleway'             => [ '100','200','300','400','500','600','700','800','900' ],
            'Merriweather'        => [ '300','400','700','900' ],
            'Playfair Display'    => [ '400','500','600','700','800','900' ],
            'Nunito'              => [ '200','300','400','500','600','700','800','900' ],
            'Ubuntu'              => [ '300','400','500','700' ],
            'Rubik'               => [ '300','400','500','600','700','800','900' ],
            'Work Sans'           => [ '100','200','300','400','500','600','700','800','900' ],
            'DM Sans'             => [ '100','200','300','400','500','600','700','800','900' ],
            'Space Grotesk'       => [ '300','400','500','600','700' ],
            'Outfit'              => [ '100','200','300','400','500','600','700','800','900' ],
            'Plus Jakarta Sans'   => [ '200','300','400','500','600','700','800' ],
            'JetBrains Mono'      => [ '100','200','300','400','500','600','700','800' ],
            'Merriweather'        => [ '300','400','700','900' ],
        ];
    }
}
