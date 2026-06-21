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
        if ( ! current_user_can( defined('BFM_CAPABILITY') ? BFM_CAPABILITY : 'manage_options' ) ) {
            wp_send_json_error( 'Permission refusée.' );
        }

        if ( empty( $_FILES['font_file'] ) ) {
            wp_send_json_error( 'Aucun fichier envoyé.' );
        }

        $file = $_FILES['font_file'];
        $name = isset( $_POST['font_name'] ) ? sanitize_text_field( wp_unslash( $_POST['font_name'] ) ) : '';
        $weight = isset( $_POST['font_weight'] ) ? sanitize_text_field( wp_unslash( $_POST['font_weight'] ) ) : '400';

        if ( empty( $name ) ) {
            wp_send_json_error( 'Le nom de la police est requis.' );
        }

        // Validate extension
        $allowed = [ 'woff2', 'woff', 'ttf', 'otf' ];
        $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, $allowed, true ) ) {
            wp_send_json_error( 'Format non supporté. Utilisez woff2, woff, ttf ou otf.' );
        }

        // Validate size (25MB)
        if ( $file['size'] > 25 * 1024 * 1024 ) {
            wp_send_json_error( 'Le fichier dépasse la taille maximum de 25 Mo.' );
        }

        // Validate no upload error
        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            wp_send_json_error( 'Erreur lors de l\'upload du fichier.' );
        }

        // Create target directory
        $upload_dir = wp_upload_dir();
        $fonts_dir  = $upload_dir['basedir'] . '/brand-fonts';
        if ( ! file_exists( $fonts_dir ) ) {
            wp_mkdir_p( $fonts_dir );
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
            wp_send_json_error( 'Impossible de sauvegarder le fichier.' );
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
            'message' => 'Police "' . $name . '" uploadée avec succès.',
            'font'    => end( $fonts ),
        ] );
    }

    /**
     * Delete a custom font file.
     */
    public function delete_font() {
        check_ajax_referer( 'bfm_nonce', 'nonce' );
        if ( ! current_user_can( defined('BFM_CAPABILITY') ? BFM_CAPABILITY : 'manage_options' ) ) {
            wp_send_json_error( 'Permission refusée.' );
        }

        $index = isset( $_POST['font_index'] ) ? (int) $_POST['font_index'] : -1;

        $fonts = json_decode( get_option( 'bfm_custom_fonts', '[]' ), true );
        if ( ! is_array( $fonts ) || ! isset( $fonts[ $index ] ) ) {
            wp_send_json_error( 'Police introuvable.' );
        }

        // Delete file
        $upload_dir = wp_upload_dir();
        $filepath   = $upload_dir['basedir'] . '/brand-fonts/' . $fonts[ $index ]['file'];
        if ( file_exists( $filepath ) ) {
            unlink( $filepath );
        }

        // Remove from array
        array_splice( $fonts, $index, 1 );
        update_option( 'bfm_custom_fonts', wp_json_encode( array_values( $fonts ) ) );

        wp_send_json_success( 'Police supprimée.' );
    }

    /**
     * Scan site fonts (premium feature).
     */
    public function scan_fonts() {
        check_ajax_referer( 'bfm_nonce', 'nonce' );
        if ( ! current_user_can( defined('BFM_CAPABILITY') ? BFM_CAPABILITY : 'manage_options' ) ) {
            wp_send_json_error( 'Permission refusée.' );
        }

        if ( ! function_exists( 'bfm_scan_site_fonts' ) ) {
            wp_send_json_error( 'Fonctionnalité premium requise. Veuillez activer votre licence.' );
        }

        $results = bfm_scan_site_fonts();
        wp_send_json_success( $results );
    }

    /**
     * Get Google Fonts list with weights.
     */
    public function get_google_fonts() {
        check_ajax_referer( 'bfm_nonce', 'nonce' );

        $fonts = [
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
            'Quicksand'           => [ '300','400','500','600','700' ],
            'Mulish'              => [ '200','300','400','500','600','700','800','900' ],
            'Barlow'              => [ '100','200','300','400','500','600','700','800','900' ],
            'DM Sans'             => [ '100','200','300','400','500','600','700','800','900' ],
            'Manrope'             => [ '200','300','400','500','600','700','800' ],
            'Space Grotesk'       => [ '300','400','500','600','700' ],
            'Outfit'              => [ '100','200','300','400','500','600','700','800','900' ],
            'Plus Jakarta Sans'   => [ '200','300','400','500','600','700','800' ],
            'Urbanist'            => [ '100','200','300','400','500','600','700','800','900' ],
            'Sora'                => [ '100','200','300','400','500','600','700','800' ],
            'Figtree'             => [ '300','400','500','600','700','800','900' ],
            'Geist'               => [ '100','200','300','400','500','600','700','800','900' ],
            'Lexend'              => [ '100','200','300','400','500','600','700','800','900' ],
            'Onest'               => [ '100','200','300','400','500','600','700','800','900' ],
            'Bricolage Grotesque' => [ '200','300','400','500','600','700','800' ],
            'JetBrains Mono'      => [ '100','200','300','400','500','600','700','800' ],
        ];

        wp_send_json_success( $fonts );
    }
}
