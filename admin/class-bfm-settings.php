<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class BFM_Settings {

    const OPTION_KEY = 'bfm_settings';

    /** @var string Settings page hook suffix */
    private $hook = '';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu' ], 20 );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    /* --- Menu --- */

    public function add_menu() {
        $this->hook = add_menu_page(
            'Brand Font Manager',
            'Brand Fonts',
            defined('BFM_CAPABILITY') ? BFM_CAPABILITY : 'manage_options',
            'bfm-settings',
            [ $this, 'render' ],
            'dashicons-editor-textcolor',
            26
        );
    }

    /* --- Register --- */

    public function register_settings() {
        register_setting( 'bfm_settings_group', self::OPTION_KEY, [
            'sanitize_callback' => [ $this, 'sanitize' ],
        ] );

        add_filter( 'allowed_options', function ( $allowed ) {
            $allowed['bfm_settings_group'] = [ 'bfm_settings' ];
            return $allowed;
        } );
    }

    /* --- Sanitize --- */

    public function sanitize( $input ) {
        $input = is_array( $input ) ? $input : [];
        $clean = [];

        $clean['mode']           = in_array( $input['mode'] ?? '', [ 'simple', 'advanced', 'strict' ], true ) ? $input['mode'] : 'simple';
        $clean['font_body']      = sanitize_text_field( $input['font_body'] ?? 'Inter' );
        $clean['font_heading']   = sanitize_text_field( $input['font_heading'] ?? 'Poppins' );
        $clean['font_button']    = sanitize_text_field( $input['font_button'] ?? 'Inter' );
        $clean['font_code']      = sanitize_text_field( $input['font_code'] ?? 'JetBrains Mono' );
        $clean['font_quote']     = sanitize_text_field( $input['font_quote'] ?? 'Merriweather' );
        $clean['font_menu']      = sanitize_text_field( $input['font_menu'] ?? 'Inter' );
        $clean['body_weight']    = in_array( $input['body_weight'] ?? '', [ '100','200','300','400','500','600','700','800','900' ], true ) ? $input['body_weight'] : '400';
        $clean['heading_weight'] = in_array( $input['heading_weight'] ?? '', [ '100','200','300','400','500','600','700','800','900' ], true ) ? $input['heading_weight'] : '700';
        $clean['button_weight']  = in_array( $input['button_weight'] ?? '', [ '100','200','300','400','500','600','700','800','900' ], true ) ? $input['button_weight'] : '600';
        $clean['strict_enabled'] = empty( $input['strict_enabled'] ) ? '0' : '1';
        $clean['strict_level']   = in_array( $input['strict_level'] ?? '', [ 'normal', 'aggressive', 'total' ], true ) ? $input['strict_level'] : 'normal';
        $adv_raw = wp_unslash( $input['advanced_config'] ?? '[]' );
        $adv_parsed = json_decode( $adv_raw, true );
        $clean['advanced_config'] = ( is_array( $adv_parsed ) && json_last_error() === JSON_ERROR_NONE ) ? wp_json_encode( $adv_parsed ) : '[]';
        $custom_css = wp_strip_all_tags( $input['custom_css'] ?? '' );
        $clean['custom_css'] = preg_replace( '/(javascript:|behavior:|expression\s*\()/i', '', $custom_css );

        return $clean;
    }

    /* --- Assets --- */

    public function enqueue_assets( $hook ) {
        if ( $hook !== $this->hook ) {
            return;
        }

        wp_enqueue_style( 'bfm-admin', BFM_URL . 'admin/css/bfm-admin.css', [], BFM_VERSION );
        wp_enqueue_script( 'bfm-admin', BFM_URL . 'admin/js/bfm-admin.js', [ 'jquery', 'wp-i18n' ], BFM_VERSION, true );
        wp_set_script_translations( 'bfm-admin', 'brand-font-manager', BFM_PATH . 'languages' );
        wp_localize_script( 'bfm-admin', 'bfmAdmin', [
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'bfm_nonce' ),
        ] );
    }

    /* --- Render --- */

    public function render() {
        if ( ! current_user_can( defined('BFM_CAPABILITY') ? BFM_CAPABILITY : 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions.', 'brand-font-manager' ) );
        }

        $licensed      = bfm_is_licensed();
        $license_key   = get_option( 'bfm_license_key', '' );
        $settings      = get_option( self::OPTION_KEY, [] );
        $defaults      = bfm_settings_defaults();
        $s             = wp_parse_args( $settings, $defaults );
        $custom_fonts  = json_decode( get_option( 'bfm_custom_fonts', '[]' ), true );
        if ( ! is_array( $custom_fonts ) ) $custom_fonts = [];

        $tabs = [
            'license'      => [ 'label' => esc_html__( 'License', 'brand-font-manager' ),       'icon' => 'dashicons-lock' ],
            'simple'       => [ 'label' => esc_html__( 'Simple', 'brand-font-manager' ),        'icon' => 'dashicons-editor-textcolor' ],
            'advanced'     => [ 'label' => esc_html__( 'Advanced', 'brand-font-manager' ),      'icon' => 'dashicons-admin-generic' ],
            'strict'       => [ 'label' => esc_html__( 'Strict', 'brand-font-manager' ),        'icon' => 'dashicons-shield' ],
            'scanner'      => [ 'label' => esc_html__( 'Scanner', 'brand-font-manager' ),       'icon' => 'dashicons-search' ],
            'custom-fonts' => [ 'label' => esc_html__( 'Custom Fonts', 'brand-font-manager' ),  'icon' => 'dashicons-upload' ],
            'docs'         => [ 'label' => esc_html__( 'Documentation', 'brand-font-manager' ), 'icon' => 'dashicons-book' ],
        ];

        // Only show non-license tabs when licensed
        if ( ! $licensed ) {
            $tabs = [ 'license' => $tabs['license'] ];
        }

        $nonce = wp_create_nonce( 'bfm_license_nonce' );

        // Font lists
        $system_fonts = [ 'Arial', 'Georgia', 'Times New Roman', 'Verdana', 'Courier New', 'Trebuchet MS', 'Impact', 'Comic Sans MS' ];
        $google_fonts = [ 'Inter', 'Poppins', 'Roboto', 'Open Sans', 'Montserrat', 'Lato', 'Oswald', 'Raleway', 'Merriweather', 'Playfair Display', 'Nunito', 'Ubuntu', 'Rubik', 'Work Sans', 'Quicksand', 'Mulish', 'Barlow', 'DM Sans', 'Manrope', 'Space Grotesk', 'Outfit', 'Plus Jakarta Sans', 'Urbanist', 'Sora', 'Figtree', 'Geist', 'Lexend', 'Onest', 'Bricolage Grotesque', 'JetBrains Mono' ];
        $weights = [ '100', '200', '300', '400', '500', '600', '700', '800', '900' ];
        ?>
        <style>
        /* -- Layout -- */
        #bfm-settings-wrap { max-width: 1140px; margin-top: 20px; }
        .bfm-settings-header { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
        .bfm-settings-header h1 { margin: 0; font-size: 1.6rem; font-weight: 800; color: #1d2327; }
        .bfm-settings-version { background: #f0f0f1; color: #787c82; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 10px; }
        .bfm-settings-layout { display: grid; grid-template-columns: 220px 1fr; gap: 0; min-height: 600px; border: 1px solid #c3c4c7; border-radius: 8px; overflow: hidden; background: #f6f7f7; }

        /* -- Sidebar -- */
        .bfm-settings-sidebar { background: #1d2327; padding: 12px 0; display: flex; flex-direction: column; }
        .bfm-sidebar-item { display: flex; align-items: center; gap: 10px; padding: 11px 20px; color: #bbc8d4; text-decoration: none; font-size: 13px; font-weight: 500; transition: all 120ms; border-left: 3px solid transparent; cursor: pointer; }
        .bfm-sidebar-item:hover { color: #fff; background: rgba(255,255,255,0.06); }
        .bfm-sidebar-item:focus { color: #fff; box-shadow: none; outline: none; }
        .bfm-sidebar-item.is-active { color: #fff; background: rgba(255,255,255,0.08); border-left-color: #ffc45e; }
        .bfm-sidebar-item .dashicons { font-size: 16px; width: 16px; height: 16px; opacity: 0.65; }
        .bfm-sidebar-item.is-active .dashicons { opacity: 1; color: #ffc45e; }

        /* -- Panel -- */
        .bfm-settings-panel { background: #fff; padding: 28px 32px; overflow-y: auto; }
        .bfm-tab-content { display: none; }
        .bfm-tab-content.is-active { display: block; animation: bfmFadeIn 200ms ease; }
        @keyframes bfmFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        /* -- Sections -- */
        .bfm-admin-section { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px 28px; margin: 0 0 20px; }
        .bfm-admin-section h2 { margin: 0 0 16px; padding: 0 0 12px; border-bottom: 1px solid #e5e7eb; font-size: 1.05em; font-weight: 700; color: #1d2327; }
        .bfm-admin-section .form-table th { font-weight: 600; color: #374151; padding-top: 16px; }
        .bfm-admin-section .form-table td { padding-top: 12px; }

        /* -- Submit button -- */
        .bfm-settings-panel .submit { margin-top: 8px; padding-top: 20px; border-top: 1px solid #e5e7eb; }
        .bfm-settings-panel #submit { background: #1d2327; border-color: #1d2327; color: #fff; border-radius: 6px; padding: 6px 24px; font-weight: 600; transition: background 120ms; }
        .bfm-settings-panel #submit:hover { background: #2c3338; }

        /* -- License card -- */
        .bfm-license-card { max-width: 600px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 30px; }
        .bfm-license-active { display: inline-block; background: #00a32a; color: #fff; padding: 6px 16px; border-radius: 20px; font-weight: 600; }
        .bfm-license-inactive { display: inline-block; background: #dba617; color: #fff; padding: 6px 16px; border-radius: 20px; font-weight: 600; }

        /* -- Responsive -- */
        @media (max-width: 960px) {
            .bfm-settings-layout { grid-template-columns: 1fr; }
            .bfm-settings-sidebar { flex-direction: row; flex-wrap: wrap; padding: 8px; gap: 4px; }
            .bfm-sidebar-item { padding: 8px 12px; border-left: none; border-bottom: 2px solid transparent; font-size: 12px; }
            .bfm-sidebar-item.is-active { border-left: none; border-bottom-color: #ffc45e; }
            .bfm-sidebar-item .dashicons { display: none; }
            .bfm-settings-panel { padding: 20px 16px; }
        }
        </style>

        <div id="bfm-settings-wrap" class="wrap">

            <!-- Header -->
            <div class="bfm-settings-header">
                <h1>Brand Font Manager</h1>
                <span class="bfm-settings-version">v<?php echo esc_html( BFM_VERSION ); ?></span>
            </div>

            <div class="bfm-settings-layout">

                <!-- Sidebar -->
                <nav class="bfm-settings-sidebar">
                    <?php foreach ( $tabs as $slug => $tab ) : ?>
                        <a href="#<?php echo esc_attr( $slug ); ?>" class="bfm-sidebar-item" data-tab="<?php echo esc_attr( $slug ); ?>">
                            <span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>"></span>
                            <?php echo $tab['label']; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <!-- Panel -->
                <div class="bfm-settings-panel">

                    <!-- License Tab -->
                    <div id="bfm-tab-license" class="bfm-tab-content">
                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'License', 'brand-font-manager' ); ?></h2>
                            <div class="bfm-license-card">
                                <?php if ( $licensed ) : ?>
                                    <div style="text-align:center;margin-bottom:20px;">
                                        <span class="bfm-license-active">&#10003; <?php esc_html_e( 'License Active', 'brand-font-manager' ); ?></span>
                                    </div>
                                    <table class="form-table" style="margin:0;">
                                        <tr>
                                            <th><?php esc_html_e( 'License key', 'brand-font-manager' ); ?></th>
                                            <td><?php
$masked = substr($license_key, 0, 4) . '-****-****-' . substr($license_key, -4);
?><code style="font-size:14px;"><?php echo esc_html($masked); ?></code></td>
                                        </tr>
                                        <tr>
                                            <th><?php esc_html_e( 'Domain', 'brand-font-manager' ); ?></th>
                                            <td><?php echo esc_html( home_url() ); ?></td>
                                        </tr>
                                        <tr>
                                            <th><?php esc_html_e( 'Expiration', 'brand-font-manager' ); ?></th>
                                            <td>
                                                <?php
                                                $expires = get_option( 'bfm_license_expires_at', '' );
                                                if ( $expires ) {
                                                    $days = (int) ceil( ( strtotime( $expires ) - time() ) / 86400 );
                                                    $date_formatted = wp_date( 'd F Y', strtotime( $expires ) );
                                                    if ( $days <= 0 ) {
                                                        /* translators: %s: expiration date */
                                                        echo '<span style="color:#dc2626;font-weight:600;">' . esc_html( sprintf( __( 'Expired on %s', 'brand-font-manager' ), $date_formatted ) ) . '</span>';
                                                    } elseif ( $days <= 30 ) {
                                                        /* translators: 1: expiration date, 2: number of days remaining */
                                                        echo '<span style="color:#d97706;font-weight:600;">' . esc_html( sprintf( _n( '%1$s (%2$d day remaining)', '%1$s (%2$d days remaining)', $days, 'brand-font-manager' ), $date_formatted, $days ) ) . '</span>';
                                                    } else {
                                                        /* translators: 1: expiration date, 2: number of days remaining */
                                                        echo '<span style="color:#16a34a;">' . esc_html( sprintf( __( '%1$s (%2$d days remaining)', 'brand-font-manager' ), $date_formatted, $days ) ) . '</span>';
                                                    }
                                                } else {
                                                    echo '<span style="color:#16a34a;">' . esc_html__( 'Lifetime (no expiration)', 'brand-font-manager' ) . '</span>';
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                    </table>
                                    <p style="margin-top:20px;">
                                        <button type="button" id="bfm-deactivate-btn" class="button button-secondary" style="color:#d63638;"><?php esc_html_e( 'Deactivate license', 'brand-font-manager' ); ?></button>
                                    </p>
                                <?php else : ?>
                                    <h2 style="margin-top:0;"><?php esc_html_e( 'Activate your license', 'brand-font-manager' ); ?></h2>
                                    <p><?php esc_html_e( 'Enter your license key to activate Brand Font Manager.', 'brand-font-manager' ); ?></p>
                                    <p>
                                        <input type="text" id="bfm-license-key" placeholder="BFM-XXXX-XXXX-XXXX" style="width:100%;font-size:16px;padding:8px 12px;font-family:monospace;text-transform:uppercase;" maxlength="19">
                                    </p>
                                    <p>
                                        <button type="button" id="bfm-activate-btn" class="button button-primary button-hero" style="width:100%;"><?php esc_html_e( 'Activate license', 'brand-font-manager' ); ?></button>
                                    </p>
                                    <div id="bfm-license-message" style="margin-top:15px;display:none;"></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ( $licensed ) : ?>

                    <!-- Form wraps Simple + Advanced + Strict -->
                    <form method="post" action="options.php" id="bfm-settings-form">
                        <?php settings_fields( 'bfm_settings_group' ); ?>
                        <input type="hidden" id="bfm_active_tab" name="bfm_active_tab" value="">
                        <input type="hidden" name="bfm_settings[mode]" id="bfm-mode" value="<?php echo esc_attr( $s['mode'] ); ?>">
                        <input type="hidden" name="bfm_settings[advanced_config]" id="bfm-advanced-config" value="<?php echo esc_attr( $s['advanced_config'] ); ?>">

                        <!-- Simple Tab -->
                        <div id="bfm-tab-simple" class="bfm-tab-content">
                            <div class="bfm-admin-section">
                                <h2><?php esc_html_e( 'Simple Mode', 'brand-font-manager' ); ?></h2>
                                <p style="color:#6b7280;margin-bottom:16px;"><?php esc_html_e( 'Choose your main fonts. They will be applied automatically across the entire site.', 'brand-font-manager' ); ?></p>
                                <table class="form-table">
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Heading font', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <select name="bfm_settings[font_heading]" id="bfm-font-heading" class="bfm-font-select">
                                                <optgroup label="<?php esc_attr_e( 'System', 'brand-font-manager' ); ?>">
                                                    <?php foreach ( $system_fonts as $f ) : ?>
                                                        <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $s['font_heading'], $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <optgroup label="Google Fonts">
                                                    <?php foreach ( $google_fonts as $f ) : ?>
                                                        <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $s['font_heading'], $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <?php if ( ! empty( $custom_fonts ) ) : ?>
                                                <optgroup label="<?php esc_attr_e( 'Custom', 'brand-font-manager' ); ?>">
                                                    <?php foreach ( $custom_fonts as $cf ) : ?>
                                                        <option value="<?php echo esc_attr( $cf['name'] ); ?>" <?php selected( $s['font_heading'], $cf['name'] ); ?>><?php echo esc_html( $cf['name'] ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <?php endif; ?>
                                            </select>
                                            <select name="bfm_settings[heading_weight]" id="bfm-heading-weight" class="bfm-weight-select">
                                                <?php foreach ( $weights as $w ) : ?>
                                                    <option value="<?php echo esc_attr( $w ); ?>" <?php selected( $s['heading_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Body font', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <select name="bfm_settings[font_body]" id="bfm-font-body" class="bfm-font-select">
                                                <optgroup label="<?php esc_attr_e( 'System', 'brand-font-manager' ); ?>">
                                                    <?php foreach ( $system_fonts as $f ) : ?>
                                                        <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $s['font_body'], $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <optgroup label="Google Fonts">
                                                    <?php foreach ( $google_fonts as $f ) : ?>
                                                        <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $s['font_body'], $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <?php if ( ! empty( $custom_fonts ) ) : ?>
                                                <optgroup label="<?php esc_attr_e( 'Custom', 'brand-font-manager' ); ?>">
                                                    <?php foreach ( $custom_fonts as $cf ) : ?>
                                                        <option value="<?php echo esc_attr( $cf['name'] ); ?>" <?php selected( $s['font_body'], $cf['name'] ); ?>><?php echo esc_html( $cf['name'] ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <?php endif; ?>
                                            </select>
                                            <select name="bfm_settings[body_weight]" id="bfm-body-weight" class="bfm-weight-select">
                                                <?php foreach ( $weights as $w ) : ?>
                                                    <option value="<?php echo esc_attr( $w ); ?>" <?php selected( $s['body_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Button font', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <select name="bfm_settings[font_button]" id="bfm-font-button" class="bfm-font-select">
                                                <optgroup label="<?php esc_attr_e( 'System', 'brand-font-manager' ); ?>">
                                                    <?php foreach ( $system_fonts as $f ) : ?>
                                                        <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $s['font_button'], $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <optgroup label="Google Fonts">
                                                    <?php foreach ( $google_fonts as $f ) : ?>
                                                        <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $s['font_button'], $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <?php if ( ! empty( $custom_fonts ) ) : ?>
                                                <optgroup label="<?php esc_attr_e( 'Custom', 'brand-font-manager' ); ?>">
                                                    <?php foreach ( $custom_fonts as $cf ) : ?>
                                                        <option value="<?php echo esc_attr( $cf['name'] ); ?>" <?php selected( $s['font_button'], $cf['name'] ); ?>><?php echo esc_html( $cf['name'] ); ?></option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <?php endif; ?>
                                            </select>
                                            <select name="bfm_settings[button_weight]" id="bfm-button-weight" class="bfm-weight-select">
                                                <?php foreach ( $weights as $w ) : ?>
                                                    <option value="<?php echo esc_attr( $w ); ?>" <?php selected( $s['button_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                </table>

                                <!-- Font Pairings -->
                                <div class="bfm-admin-section" style="margin-top:16px;">
                                    <h2><?php esc_html_e( 'Recommended pairings', 'brand-font-manager' ); ?></h2>
                                    <p class="description" style="margin-bottom:12px;"><?php esc_html_e( 'Click a pairing to apply it instantly.', 'brand-font-manager' ); ?></p>
                                    <div id="bfm-pairings" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;">
                                    </div>
                                </div>

                                <!-- Preview -->
                                <div id="bfm-preview" style="border:1px solid #e5e7eb;border-radius:8px;padding:24px;margin-top:16px;">
                                    <h2 id="bfm-preview-heading" style="margin:0 0 12px;"><?php esc_html_e( 'Sample heading', 'brand-font-manager' ); ?></h2>
                                    <p id="bfm-preview-body" style="margin:0 0 12px;color:#6b7280;">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt.</p>
                                    <button id="bfm-preview-button" style="background:#ffc45e;border:none;padding:8px 20px;border-radius:6px;font-weight:600;cursor:pointer;"><?php esc_html_e( 'Sample button', 'brand-font-manager' ); ?></button>
                                </div>

                                <!-- Performance Score -->
                                <div class="bfm-admin-section" style="margin-top:16px;">
                                    <h2><?php esc_html_e( 'Typography performance score', 'brand-font-manager' ); ?></h2>
                                    <div id="bfm-perf-score" style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;">
                                        <div id="bfm-score-circle" style="width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:800;color:#fff;flex-shrink:0;">&mdash;</div>
                                        <div id="bfm-score-details" style="flex:1;min-width:200px;">
                                            <div id="bfm-score-items" style="font-size:13px;color:#374151;line-height:2;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bfm-admin-section">
                                <h2><?php esc_html_e( 'Custom CSS', 'brand-font-manager' ); ?></h2>
                                <table class="form-table">
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Custom CSS', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <textarea name="bfm_settings[custom_css]" rows="6" style="width:100%;font-family:monospace;"><?php echo esc_textarea( $s['custom_css'] ); ?></textarea>
                                            <p class="description"><?php esc_html_e( 'Custom CSS added after font rules.', 'brand-font-manager' ); ?></p>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="submit">
                                <?php submit_button( __( 'Save', 'brand-font-manager' ), 'primary', 'submit', false ); ?>
                            </div>
                        </div>

                        <!-- Advanced Tab -->
                        <div id="bfm-tab-advanced" class="bfm-tab-content">
                            <div class="bfm-admin-section">
                                <h2><?php esc_html_e( 'Advanced Mode', 'brand-font-manager' ); ?></h2>
                                <p style="color:#6b7280;margin-bottom:16px;"><?php esc_html_e( 'Configure the font, weight, and size for each element individually.', 'brand-font-manager' ); ?></p>

                                <table class="widefat bfm-advanced-table" id="bfm-advanced-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Element', 'brand-font-manager' ); ?></th>
                                            <th><?php esc_html_e( 'Font', 'brand-font-manager' ); ?></th>
                                            <th><?php esc_html_e( 'Weight', 'brand-font-manager' ); ?></th>
                                            <th><?php esc_html_e( 'Size', 'brand-font-manager' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $elements = [
                                            'body'    => __( 'Body', 'brand-font-manager' ),
                                            'h1'      => 'H1',
                                            'h2'      => 'H2',
                                            'h3'      => 'H3',
                                            'h4_h6'   => 'H4-H6',
                                            'menu'    => __( 'Menu', 'brand-font-manager' ),
                                            'buttons' => __( 'Buttons', 'brand-font-manager' ),
                                            'forms'   => __( 'Forms', 'brand-font-manager' ),
                                            'quotes'  => __( 'Quotes', 'brand-font-manager' ),
                                            'code'    => __( 'Code', 'brand-font-manager' ),
                                            'woo'     => 'WooCommerce',
                                            'footer'  => 'Footer',
                                        ];
                                        $adv = json_decode( $s['advanced_config'], true );
                                        if ( ! is_array( $adv ) ) $adv = [];
                                        foreach ( $elements as $key => $label ) :
                                            $el_font   = $adv[$key]['font'] ?? 'Inter';
                                            $el_weight = $adv[$key]['weight'] ?? '400';
                                            $el_size   = $adv[$key]['size'] ?? '';
                                        ?>
                                        <tr data-element="<?php echo esc_attr( $key ); ?>">
                                            <td><strong><?php echo esc_html( $label ); ?></strong></td>
                                            <td>
                                                <select class="bfm-adv-font">
                                                    <optgroup label="<?php esc_attr_e( 'System', 'brand-font-manager' ); ?>">
                                                        <?php foreach ( $system_fonts as $f ) : ?>
                                                            <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $el_font, $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                    <optgroup label="Google Fonts">
                                                        <?php foreach ( $google_fonts as $f ) : ?>
                                                            <option value="<?php echo esc_attr( $f ); ?>" <?php selected( $el_font, $f ); ?>><?php echo esc_html( $f ); ?></option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                    <?php if ( ! empty( $custom_fonts ) ) : ?>
                                                    <optgroup label="<?php esc_attr_e( 'Custom', 'brand-font-manager' ); ?>">
                                                        <?php foreach ( $custom_fonts as $cf ) : ?>
                                                            <option value="<?php echo esc_attr( $cf['name'] ); ?>" <?php selected( $el_font, $cf['name'] ); ?>><?php echo esc_html( $cf['name'] ); ?></option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                    <?php endif; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <select class="bfm-adv-weight">
                                                    <?php foreach ( $weights as $w ) : ?>
                                                        <option value="<?php echo esc_attr( $w ); ?>" <?php selected( $el_weight, $w ); ?>><?php echo esc_html( $w ); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="bfm-adv-size" value="<?php echo esc_attr( $el_size ); ?>" placeholder="<?php esc_attr_e( 'e.g. 16px, 1rem', 'brand-font-manager' ); ?>" style="width:100px;">
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="submit">
                                <?php submit_button( __( 'Save', 'brand-font-manager' ), 'primary', 'submit', false ); ?>
                            </div>
                        </div>

                        <!-- Strict Tab -->
                        <div id="bfm-tab-strict" class="bfm-tab-content">
                            <div class="bfm-admin-section">
                                <h2><?php esc_html_e( 'Strict Mode', 'brand-font-manager' ); ?></h2>
                                <p style="color:#6b7280;margin-bottom:16px;"><?php esc_html_e( 'Strict mode forces your fonts by overriding those loaded by the theme and plugins.', 'brand-font-manager' ); ?></p>

                                <table class="form-table">
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Enable strict mode', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" name="bfm_settings[strict_enabled]" value="1" <?php checked( $s['strict_enabled'], '1' ); ?>>
                                                <?php esc_html_e( 'Enable', 'brand-font-manager' ); ?>
                                            </label>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Level', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <label style="display:block;margin-bottom:12px;">
                                                <input type="radio" name="bfm_settings[strict_level]" value="normal" <?php checked( $s['strict_level'], 'normal' ); ?>>
                                                <strong><?php esc_html_e( 'Normal', 'brand-font-manager' ); ?></strong>
                                                <p class="description" style="margin-left:24px;"><?php esc_html_e( 'Applies your fonts with high CSS specificity. Themes using !important may still override.', 'brand-font-manager' ); ?></p>
                                            </label>
                                            <label style="display:block;margin-bottom:12px;">
                                                <input type="radio" name="bfm_settings[strict_level]" value="aggressive" <?php checked( $s['strict_level'], 'aggressive' ); ?>>
                                                <strong><?php esc_html_e( 'Aggressive', 'brand-font-manager' ); ?></strong>
                                                <p class="description" style="margin-left:24px;"><?php esc_html_e( 'Uses !important on all font rules. Overrides everything except inline styles.', 'brand-font-manager' ); ?></p>
                                            </label>
                                            <label style="display:block;margin-bottom:12px;">
                                                <input type="radio" name="bfm_settings[strict_level]" value="total" <?php checked( $s['strict_level'], 'total' ); ?>>
                                                <strong><?php esc_html_e( 'Total', 'brand-font-manager' ); ?></strong>
                                                <p class="description" style="margin-left:24px;"><?php
                                                    echo wp_kses(
                                                        __( 'Like Aggressive + disables Google Fonts loaded by other themes/plugins. <span style="color:#dc2626;font-weight:600;">May break some icons.</span>', 'brand-font-manager' ),
                                                        [ 'span' => [ 'style' => [] ] ]
                                                    );
                                                ?></p>
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="submit">
                                <?php submit_button( __( 'Save', 'brand-font-manager' ), 'primary', 'submit', false ); ?>
                            </div>
                        </div>

                    </form>

                    <!-- Scanner Tab (outside form — AJAX only) -->
                    <div id="bfm-tab-scanner" class="bfm-tab-content">
                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'Font Scanner', 'brand-font-manager' ); ?></h2>
                            <p style="color:#6b7280;margin-bottom:16px;"><?php esc_html_e( 'Analyze the fonts used by your theme and plugins.', 'brand-font-manager' ); ?></p>
                            <button type="button" id="bfm-scan-btn" class="button button-primary" style="margin-bottom:16px;"><?php esc_html_e( 'Scan site', 'brand-font-manager' ); ?></button>
                            <div id="bfm-scan-results" style="display:none;"></div>
                        </div>
                    </div>

                    <!-- Custom Fonts Tab (outside form — AJAX only) -->
                    <div id="bfm-tab-custom-fonts" class="bfm-tab-content">
                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'Custom Fonts', 'brand-font-manager' ); ?></h2>
                            <p style="color:#6b7280;margin-bottom:16px;"><?php esc_html_e( 'Upload your own font files (woff2, woff, ttf, otf). Max 25 MB per file.', 'brand-font-manager' ); ?></p>

                            <div class="bfm-upload-area" id="bfm-upload-area">
                                <table class="form-table">
                                    <tr>
                                        <th><?php esc_html_e( 'Font name', 'brand-font-manager' ); ?></th>
                                        <td><input type="text" id="bfm-font-name" placeholder="<?php esc_attr_e( 'e.g. My Font', 'brand-font-manager' ); ?>" style="width:300px;"></td>
                                    </tr>
                                    <tr>
                                        <th><?php esc_html_e( 'Weight', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <select id="bfm-font-weight">
                                                <?php foreach ( $weights as $w ) : ?>
                                                    <option value="<?php echo esc_attr( $w ); ?>" <?php selected( $w, '400' ); ?>><?php echo esc_html( $w ); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><?php esc_html_e( 'File', 'brand-font-manager' ); ?></th>
                                        <td>
                                            <input type="file" id="bfm-font-file" accept=".woff2,.woff,.ttf,.otf">
                                        </td>
                                    </tr>
                                </table>
                                <button type="button" id="bfm-upload-btn" class="button button-primary"><?php esc_html_e( 'Upload font', 'brand-font-manager' ); ?></button>
                                <div id="bfm-upload-message" style="margin-top:12px;display:none;"></div>
                            </div>
                        </div>

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'Installed fonts', 'brand-font-manager' ); ?></h2>
                            <div id="bfm-font-list">
                                <?php if ( empty( $custom_fonts ) ) : ?>
                                    <p style="color:#6b7280;"><?php esc_html_e( 'No custom fonts installed.', 'brand-font-manager' ); ?></p>
                                <?php else : ?>
                                    <table class="widefat striped">
                                        <thead>
                                            <tr>
                                                <th><?php esc_html_e( 'Name', 'brand-font-manager' ); ?></th>
                                                <th><?php esc_html_e( 'File', 'brand-font-manager' ); ?></th>
                                                <th><?php esc_html_e( 'Weight', 'brand-font-manager' ); ?></th>
                                                <th><?php esc_html_e( 'Actions', 'brand-font-manager' ); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ( $custom_fonts as $i => $cf ) : ?>
                                            <tr>
                                                <td><strong><?php echo esc_html( $cf['name'] ); ?></strong></td>
                                                <td><code><?php echo esc_html( $cf['file'] ); ?></code></td>
                                                <td><?php echo esc_html( $cf['weight'] ); ?></td>
                                                <td><button type="button" class="button button-small bfm-delete-font" data-index="<?php echo (int) $i; ?>" style="color:#d63638;"><?php esc_html_e( 'Delete', 'brand-font-manager' ); ?></button></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Documentation Tab -->
                    <div id="bfm-tab-docs" class="bfm-tab-content">

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'User Guide', 'brand-font-manager' ); ?></h2>
                            <ol style="line-height:2;font-size:14px;color:#374151;">
                                <li><?php echo wp_kses( __( 'Go to the <strong>Simple</strong> tab to quickly set up your 3 main fonts (headings, body, buttons).', 'brand-font-manager' ), [ 'strong' => [] ] ); ?></li>
                                <li><?php echo wp_kses( __( 'Use the <strong>Advanced</strong> tab to configure each element individually (H1, H2, menu, footer, etc.).', 'brand-font-manager' ), [ 'strong' => [] ] ); ?></li>
                                <li><?php echo wp_kses( __( 'Enable <strong>Strict mode</strong> if your theme or plugins override your font choices.', 'brand-font-manager' ), [ 'strong' => [] ] ); ?></li>
                                <li><?php echo wp_kses( __( 'Use the <strong>Scanner</strong> to detect which fonts are loaded on your site.', 'brand-font-manager' ), [ 'strong' => [] ] ); ?></li>
                                <li><?php echo wp_kses( __( 'Upload your own fonts in the <strong>Custom Fonts</strong> tab.', 'brand-font-manager' ), [ 'strong' => [] ] ); ?></li>
                            </ol>
                        </div>

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'The 3 modes', 'brand-font-manager' ); ?></h2>
                            <table class="widefat striped" style="max-width:700px;">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'Mode', 'brand-font-manager' ); ?></th>
                                        <th><?php esc_html_e( 'Description', 'brand-font-manager' ); ?></th>
                                        <th><?php esc_html_e( 'Ideal for', 'brand-font-manager' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong><?php esc_html_e( 'Simple', 'brand-font-manager' ); ?></strong></td>
                                        <td><?php esc_html_e( '3 fonts: headings, body, buttons. Automatic application.', 'brand-font-manager' ); ?></td>
                                        <td><?php esc_html_e( 'Most websites', 'brand-font-manager' ); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong><?php esc_html_e( 'Advanced', 'brand-font-manager' ); ?></strong></td>
                                        <td><?php esc_html_e( 'Per-element configuration (H1, H2, menu, etc.) with custom sizes.', 'brand-font-manager' ); ?></td>
                                        <td><?php esc_html_e( 'Sites with precise design', 'brand-font-manager' ); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong><?php esc_html_e( 'Strict', 'brand-font-manager' ); ?></strong></td>
                                        <td><?php esc_html_e( 'Forces your fonts by overriding those from themes/plugins.', 'brand-font-manager' ); ?></td>
                                        <td><?php esc_html_e( 'Themes that load their own fonts', 'brand-font-manager' ); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'Font Scanner', 'brand-font-manager' ); ?></h2>
                            <p style="color:#374151;"><?php echo wp_kses( __( 'The scanner analyzes CSS files registered in WordPress (<code>wp_styles</code>) and detects:', 'brand-font-manager' ), [ 'code' => [] ] ); ?></p>
                            <ul style="list-style:disc;padding-left:20px;color:#374151;line-height:2;">
                                <li><?php echo wp_kses( __( 'Google Fonts loaded via <code>fonts.googleapis.com</code>', 'brand-font-manager' ), [ 'code' => [] ] ); ?></li>
                                <li><?php echo wp_kses( __( 'Custom fonts loaded via <code>@font-face</code>', 'brand-font-manager' ), [ 'code' => [] ] ); ?></li>
                                <li><?php esc_html_e( 'The source of each font (theme, plugin, core)', 'brand-font-manager' ); ?></li>
                            </ul>
                            <p style="color:#6b7280;margin-top:8px;font-size:13px;"><?php esc_html_e( 'Premium feature.', 'brand-font-manager' ); ?></p>
                        </div>

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'Custom Fonts', 'brand-font-manager' ); ?></h2>
                            <p style="color:#374151;"><?php esc_html_e( 'Upload your own font files to use them in the Simple and Advanced selectors.', 'brand-font-manager' ); ?></p>
                            <table class="widefat striped" style="max-width:700px;">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'Format', 'brand-font-manager' ); ?></th>
                                        <th><?php esc_html_e( 'Recommendation', 'brand-font-manager' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td><code>.woff2</code></td><td><?php esc_html_e( 'Recommended — best compression, universal support', 'brand-font-manager' ); ?></td></tr>
                                    <tr><td><code>.woff</code></td><td><?php esc_html_e( 'Good compatibility, slightly heavier', 'brand-font-manager' ); ?></td></tr>
                                    <tr><td><code>.ttf</code></td><td><?php esc_html_e( 'Compatible everywhere, heavier than woff2', 'brand-font-manager' ); ?></td></tr>
                                    <tr><td><code>.otf</code></td><td><?php esc_html_e( 'OpenType, broad support', 'brand-font-manager' ); ?></td></tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'CSS Variables', 'brand-font-manager' ); ?></h2>
                            <p style="color:#374151;"><?php echo wp_kses( __( 'Brand Font Manager generates CSS variables in <code>:root</code>:', 'brand-font-manager' ), [ 'code' => [] ] ); ?></p>
                            <table class="widefat striped" style="max-width:700px;">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'Variable', 'brand-font-manager' ); ?></th>
                                        <th><?php esc_html_e( 'Usage', 'brand-font-manager' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td><code>--bfm-font-body</code></td><td><?php esc_html_e( 'Body text font', 'brand-font-manager' ); ?></td></tr>
                                    <tr><td><code>--bfm-font-heading</code></td><td><?php esc_html_e( 'Heading font (H1-H6)', 'brand-font-manager' ); ?></td></tr>
                                    <tr><td><code>--bfm-font-button</code></td><td><?php esc_html_e( 'Button and CTA font', 'brand-font-manager' ); ?></td></tr>
                                </tbody>
                            </table>
                            <p style="color:#6b7280;margin-top:12px;font-size:13px;"><?php echo wp_kses( __( 'You can use these variables in your custom CSS: <code>font-family: var(--bfm-font-heading);</code>', 'brand-font-manager' ), [ 'code' => [] ] ); ?></p>
                        </div>

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'Strict Mode — Levels', 'brand-font-manager' ); ?></h2>
                            <table class="widefat striped" style="max-width:700px;">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'Level', 'brand-font-manager' ); ?></th>
                                        <th><?php esc_html_e( 'Behavior', 'brand-font-manager' ); ?></th>
                                        <th><?php esc_html_e( 'Risk', 'brand-font-manager' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong><?php esc_html_e( 'Normal', 'brand-font-manager' ); ?></strong></td>
                                        <td><?php esc_html_e( 'High CSS specificity', 'brand-font-manager' ); ?></td>
                                        <td style="color:#16a34a;"><?php esc_html_e( 'None', 'brand-font-manager' ); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong><?php esc_html_e( 'Aggressive', 'brand-font-manager' ); ?></strong></td>
                                        <td><?php echo wp_kses( __( '<code>!important</code> on all rules', 'brand-font-manager' ), [ 'code' => [] ] ); ?></td>
                                        <td style="color:#d97706;"><?php esc_html_e( 'Low', 'brand-font-manager' ); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong><?php esc_html_e( 'Total', 'brand-font-manager' ); ?></strong></td>
                                        <td><?php echo wp_kses( __( '<code>!important</code> + disables third-party Google Fonts', 'brand-font-manager' ), [ 'code' => [] ] ); ?></td>
                                        <td style="color:#dc2626;"><?php esc_html_e( 'May break icons (FontAwesome, etc.)', 'brand-font-manager' ); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="bfm-admin-section">
                            <h2><?php esc_html_e( 'License', 'brand-font-manager' ); ?></h2>
                            <ul style="list-style:disc;padding-left:20px;color:#374151;line-height:2;">
                                <li><?php echo wp_kses( __( 'The plugin requires a license key in the format <code>BFM-XXXX-XXXX-XXXX</code>', 'brand-font-manager' ), [ 'code' => [] ] ); ?></li>
                                <li><?php esc_html_e( 'The license is validated automatically every 72 hours', 'brand-font-manager' ); ?></li>
                                <li><?php esc_html_e( 'Plugin updates are automatic via the WordPress admin', 'brand-font-manager' ); ?></li>
                            </ul>
                        </div>

                        <div class="bfm-admin-section" style="background:#fefce8;border-color:#fde68a;">
                            <h2 style="border-color:#fde68a;"><?php esc_html_e( 'Support', 'brand-font-manager' ); ?></h2>
                            <p style="color:#374151;"><?php esc_html_e( 'For any question or issue:', 'brand-font-manager' ); ?></p>
                            <ul style="list-style:none;padding:0;line-height:2.2;">
                                <li><?php /* translators: %s: email link */ echo wp_kses( sprintf( __( 'Email: %s', 'brand-font-manager' ), '<a href="mailto:contact@khalid.digital">contact@khalid.digital</a>' ), [ 'a' => [ 'href' => [] ] ] ); ?></li>
                            </ul>
                        </div>

                    </div>

                    <?php endif; ?>

                </div><!-- .bfm-settings-panel -->
            </div><!-- .bfm-settings-layout -->
        </div><!-- #bfm-settings-wrap -->

        <script>
        jQuery(function($) {
            /* -- Tab switching -- */
            var $items = $('.bfm-sidebar-item');
            var $tabs  = $('.bfm-tab-content');

            function activateTab(slug) {
                $items.removeClass('is-active');
                $tabs.removeClass('is-active');
                $items.filter('[data-tab="' + slug + '"]').addClass('is-active');
                $('#bfm-tab-' + slug).addClass('is-active');
                $('#bfm_active_tab').val(slug);
                if (history.replaceState) {
                    history.replaceState(null, null, '#' + slug);
                }
            }

            $items.on('click', function(e) {
                e.preventDefault();
                activateTab($(this).data('tab'));
            });

            // Determine initial tab
            var hash = window.location.hash.replace('#', '');
            var validTabs = [];
            $items.each(function() { validTabs.push($(this).data('tab')); });

            if (hash && validTabs.indexOf(hash) !== -1) {
                activateTab(hash);
            } else {
                activateTab(validTabs[0] || 'license');
            }

            /* -- License AJAX -- */
            var licenseNonce = '<?php echo esc_js( $nonce ); ?>';

            $('#bfm-activate-btn').on('click', function() {
                var btn = $(this);
                var key = $('#bfm-license-key').val().trim();
                if (!key) return;

                btn.prop('disabled', true).text(wp.i18n.__('Activating...', 'brand-font-manager'));

                $.post(ajaxurl, {
                    action: 'bfm_activate_license',
                    nonce: licenseNonce,
                    license_key: key
                }, function(response) {
                    if (response.success) {
                        $('#bfm-license-message').html('<div class="notice notice-success inline"><p>' + response.data + '</p></div>').show();
                        setTimeout(function() { location.reload(); }, 1000);
                    } else {
                        $('#bfm-license-message').html('<div class="notice notice-error inline"><p>' + response.data + '</p></div>').show();
                        btn.prop('disabled', false).text(wp.i18n.__('Activate license', 'brand-font-manager'));
                    }
                }).fail(function() {
                    $('#bfm-license-message').html('<div class="notice notice-error inline"><p>' + wp.i18n.__('Connection error.', 'brand-font-manager') + '</p></div>').show();
                    btn.prop('disabled', false).text(wp.i18n.__('Activate license', 'brand-font-manager'));
                });
            });

            $('#bfm-deactivate-btn').on('click', function() {
                if (!confirm(wp.i18n.__('Deactivate the license on this domain?', 'brand-font-manager'))) return;
                var btn = $(this);
                btn.prop('disabled', true).text(wp.i18n.__('Deactivating...', 'brand-font-manager'));

                $.post(ajaxurl, {
                    action: 'bfm_deactivate_license',
                    nonce: licenseNonce
                }, function(response) {
                    if (response.success) {
                        location.reload();
                    }
                });
            });

            /* -- Advanced table: sync to hidden JSON field -- */
            function syncAdvancedConfig() {
                var config = {};
                $('#bfm-advanced-table tbody tr').each(function() {
                    var el = $(this).data('element');
                    config[el] = {
                        font: $(this).find('.bfm-adv-font').val(),
                        weight: $(this).find('.bfm-adv-weight').val(),
                        size: $(this).find('.bfm-adv-size').val()
                    };
                });
                $('#bfm-advanced-config').val(JSON.stringify(config));
            }
            $('#bfm-advanced-table').on('change input', 'select, input', syncAdvancedConfig);
            syncAdvancedConfig();
        });
        </script>
        <?php
    }
}

/* --- Defaults --- */

function bfm_settings_defaults() {
    return [
        'mode'              => 'simple',
        'font_body'         => 'Inter',
        'font_heading'      => 'Poppins',
        'font_button'       => 'Inter',
        'font_code'         => 'JetBrains Mono',
        'font_quote'        => 'Merriweather',
        'font_menu'         => 'Inter',
        'body_weight'       => '400',
        'heading_weight'    => '700',
        'button_weight'     => '600',
        'strict_enabled'    => '0',
        'strict_level'      => 'normal',
        'advanced_config'   => '[]',
        'custom_css'        => '',
    ];
}

/* --- Helper --- */

function bfm_get_setting( $key ) {
    static $settings = null;
    if ( $settings === null ) {
        $settings = get_option( BFM_Settings::OPTION_KEY, [] );
    }
    $defaults = bfm_settings_defaults();
    return isset( $settings[ $key ] ) && $settings[ $key ] !== '' ? $settings[ $key ] : ( $defaults[ $key ] ?? '' );
}
