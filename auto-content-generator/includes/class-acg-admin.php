<?php
namespace ACG;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Admin {
    private static $instance = null;

    public static function instance() : self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_notices', [ $this, 'maybe_admin_notice' ] );
    }

    public function register_menu() : void {
        add_menu_page(
            __( 'Auto Content Generator', 'auto-content-generator' ),
            __( 'Auto Content Generator', 'auto-content-generator' ),
            'manage_options',
            'acg-admin-page',
            [ $this, 'render_page' ],
            'dashicons-admin-post',
            6
        );
    }

    public function register_settings() : void {
        register_setting( 'acg_settings_group', 'acg_settings', [ $this, 'sanitize_settings' ] );

        add_settings_section(
            'acg_settings_section',
            __( 'API & Publishing Settings', 'auto-content-generator' ),
            function () {
                echo '<p>' . esc_html__( 'Configure API keys and default publishing options.', 'auto-content-generator' ) . '</p>';
            },
            'acg_settings_page'
        );

        add_settings_field(
            'gemini_api_key',
            __( 'Gemini API Key', 'auto-content-generator' ),
            [ $this, 'field_gemini_api_key' ],
            'acg_settings_page',
            'acg_settings_section'
        );

        add_settings_field(
            'pexels_api_key',
            __( 'Pexels API Key', 'auto-content-generator' ),
            [ $this, 'field_pexels_api_key' ],
            'acg_settings_page',
            'acg_settings_section'
        );

        add_settings_field(
            'post_status',
            __( 'Default Post Status', 'auto-content-generator' ),
            [ $this, 'field_post_status' ],
            'acg_settings_page',
            'acg_settings_section'
        );

        add_settings_field(
            'author_id',
            __( 'Default Author ID', 'auto-content-generator' ),
            [ $this, 'field_author_id' ],
            'acg_settings_page',
            'acg_settings_section'
        );

        add_settings_field(
            'default_category_id',
            __( 'Default Category', 'auto-content-generator' ),
            [ $this, 'field_default_category' ],
            'acg_settings_page',
            'acg_settings_section'
        );
    }

    public function sanitize_settings( array $input ) : array {
        $out                        = [];
        $out['gemini_api_key']      = isset( $input['gemini_api_key'] ) ? sanitize_text_field( $input['gemini_api_key'] ) : '';
        $out['pexels_api_key']      = isset( $input['pexels_api_key'] ) ? sanitize_text_field( $input['pexels_api_key'] ) : '';
        $out['post_status']         = in_array( $input['post_status'] ?? 'draft', [ 'draft', 'publish', 'pending' ], true ) ? $input['post_status'] : 'draft';
        $out['author_id']           = isset( $input['author_id'] ) ? absint( $input['author_id'] ) : get_current_user_id();
        $out['default_category_id'] = isset( $input['default_category_id'] ) ? absint( $input['default_category_id'] ) : 0;
        return $out;
    }

    public function field_gemini_api_key() : void {
        $settings = get_option( 'acg_settings', [] );
        printf(
            '<input type="text" name="acg_settings[gemini_api_key]" value="%s" class="regular-text" autocomplete="off" />',
            esc_attr( $settings['gemini_api_key'] ?? '' )
        );
    }

    public function field_pexels_api_key() : void {
        $settings = get_option( 'acg_settings', [] );
        printf(
            '<input type="text" name="acg_settings[pexels_api_key]" value="%s" class="regular-text" autocomplete="off" />',
            esc_attr( $settings['pexels_api_key'] ?? '' )
        );
    }

    public function field_post_status() : void {
        $settings   = get_option( 'acg_settings', [] );
        $postStatus = $settings['post_status'] ?? 'draft';
        ?>
        <select name="acg_settings[post_status]">
            <option value="draft" <?php selected( $postStatus, 'draft' ); ?>><?php esc_html_e( 'Draft', 'auto-content-generator' ); ?></option>
            <option value="publish" <?php selected( $postStatus, 'publish' ); ?>><?php esc_html_e( 'Publish', 'auto-content-generator' ); ?></option>
            <option value="pending" <?php selected( $postStatus, 'pending' ); ?>><?php esc_html_e( 'Pending', 'auto-content-generator' ); ?></option>
        </select>
        <?php
    }

    public function field_author_id() : void {
        $settings = get_option( 'acg_settings', [] );
        printf(
            '<input type="number" min="1" name="acg_settings[author_id]" value="%d" class="small-text" />',
            absint( $settings['author_id'] ?? get_current_user_id() )
        );
    }

    public function field_default_category() : void {
        $settings    = get_option( 'acg_settings', [] );
        $current_cat = absint( $settings['default_category_id'] ?? 0 );
        $categories  = get_categories( [ 'hide_empty' => 0 ] );
        echo '<select name="acg_settings[default_category_id]">';
        echo '<option value="0">' . esc_html__( '— None —', 'auto-content-generator' ) . '</option>';
        foreach ( $categories as $category ) {
            printf(
                '<option value="%d" %s>%s</option>',
                absint( $category->term_id ),
                selected( $current_cat, $category->term_id, false ),
                esc_html( $category->name )
            );
        }
        echo '</select>';
    }

    public function render_page() : void {
        $settings = get_option( 'acg_settings', [] );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Auto Content Generator', 'auto-content-generator' ); ?></h1>

            <h2><?php esc_html_e( 'Settings', 'auto-content-generator' ); ?></h2>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'acg_settings_group' );
                do_settings_sections( 'acg_settings_page' );
                submit_button( __( 'Save Settings', 'auto-content-generator' ) );
                ?>
            </form>

            <hr />

            <h2><?php esc_html_e( 'Generate Article', 'auto-content-generator' ); ?></h2>
            <p><?php esc_html_e( 'Select a category and optionally enter a topic to generate an article.', 'auto-content-generator' ); ?></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'acg_generate_nonce' ); ?>
                <input type="hidden" name="action" value="acg_generate" />
                <?php
                $categories = get_categories( [ 'hide_empty' => 0 ] );
                $default    = absint( $settings['default_category_id'] ?? 0 );
                ?>
                <select name="custom_category" style="width: 100%; max-width: 420px; padding: 6px; margin-bottom: 6px;">
                    <?php foreach ( $categories as $category ) : ?>
                        <option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( $default, $category->term_id ); ?>>
                            <?php echo esc_html( $category->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <br />
                <input type="text" name="custom_topic" placeholder="<?php esc_attr_e( 'Enter an optional topic', 'auto-content-generator' ); ?>" style="width: 100%; max-width: 420px; padding: 6px; margin-bottom: 6px;" />
                <?php submit_button( __( 'Generate Article', 'auto-content-generator' ) ); ?>
            </form>
        </div>
        <?php
    }

    public function maybe_admin_notice() : void {
        if ( isset( $_GET['page'] ) && 'acg-admin-page' === $_GET['page'] && isset( $_GET['acg_generated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $ok = absint( $_GET['acg_generated'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( $ok ) {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Article generated successfully.', 'auto-content-generator' ) . '</p></div>';
            } else {
                $errors = get_transient( 'acg_last_errors' );
                $single = get_transient( 'acg_last_error' );
                if ( is_array( $errors ) && ! empty( $errors ) ) {
                    delete_transient( 'acg_last_errors' );
                    echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'Failed to generate article. Details:', 'auto-content-generator' ) . '</strong></p><ul>';
                    foreach ( $errors as $err ) {
                        $stage = isset( $err['stage'] ) ? $err['stage'] : 'General';
                        $msg   = isset( $err['message'] ) ? $err['message'] : '';
                        echo '<li>[' . esc_html( $stage ) . '] ' . esc_html( $msg ) . '</li>';
                    }
                    echo '</ul></div>';
                } elseif ( $single ) {
                    delete_transient( 'acg_last_error' );
                    echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Failed to generate article. Check logs and settings.', 'auto-content-generator' ) . ' ' . esc_html( $single ) . '</p></div>';
                } else {
                    echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Failed to generate article. Check logs and settings.', 'auto-content-generator' ) . '</p></div>';
                }
            }
        }
    }
}
