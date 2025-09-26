<?php
namespace ACG;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Plugin {
    private static $instance = null;
    /**
     * Collect stage-specific errors to surface in admin notices.
     */
    public static function add_error( string $stage, string $message ) : void {
        $errors   = get_transient( 'acg_last_errors' );
        if ( ! is_array( $errors ) ) {
            $errors = [];
        }
        $errors[] = [ 'stage' => $stage, 'message' => $message ];
        set_transient( 'acg_last_errors', $errors, 300 );
    }

    public static function instance() : self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Bootstrap admin hooks early so settings register on admin_init
        Admin::instance();
        add_action( 'admin_init', [ $this, 'register_assets' ] );

        // Handle generation requests
        add_action( 'admin_post_acg_generate', [ $this, 'handle_generate_request' ] );
    }

    public function register_assets() : void {
        // Reserved for styles/scripts if needed later
    }

    

    public function handle_generate_request() : void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'auto-content-generator' ) );
        }

        check_admin_referer( 'acg_generate_nonce' );

        $category_id = isset( $_POST['custom_category'] ) ? absint( $_POST['custom_category'] ) : 0;
        $topic       = isset( $_POST['custom_topic'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_topic'] ) ) : '';

        $ok = $this->auto_generate_and_post_articles( $category_id, $topic );

        $redirect = isset( $_POST['_wp_http_referer'] ) ? esc_url_raw( wp_unslash( $_POST['_wp_http_referer'] ) ) : admin_url( 'admin.php?page=acg-admin-page' );
        $redirect = add_query_arg( 'acg_generated', $ok ? 1 : 0, $redirect );
        wp_safe_redirect( $redirect );
        exit;
    }

    public function auto_generate_and_post_articles( int $category_id = 0, string $custom_topic = '' ) : bool {
        $settings   = get_option( 'acg_settings', [] );
        $gemini_key = $settings['gemini_api_key'] ?? '';
        $pexels_key = $settings['pexels_api_key'] ?? '';

        if ( empty( $gemini_key ) ) {
            error_log( 'ACG: Missing Gemini API key' );
            self::add_error( 'Gemini', __( 'Missing Gemini API key. Add it in Settings and try again.', 'auto-content-generator' ) );
            return false;
        }

        $category_name = __( 'General', 'auto-content-generator' );
        if ( $category_id ) {
            $term = get_term( $category_id, 'category' );
            if ( $term && ! is_wp_error( $term ) ) {
                $category_name = $term->name;
            }
        }

        $topics = [];
        if ( '' !== $custom_topic ) {
            $topics = [ $custom_topic ];
        } else {
            $topics = Trends::get_trending_topics();
            if ( empty( $topics ) ) {
                // Fallback topics if Google Trends returns empty
                $topics = [
                    __( 'Artificial intelligence', 'auto-content-generator' ),
                    __( 'Technology innovation', 'auto-content-generator' ),
                    __( 'Digital marketing', 'auto-content-generator' ),
                    __( 'Home energy efficiency', 'auto-content-generator' ),
                    __( 'Mental health', 'auto-content-generator' ),
                    __( 'Small business finance', 'auto-content-generator' ),
                ];
                // Non-fatal notice for visibility
                self::add_error( 'Trends', __( 'Google Trends returned no topics; using fallback topics.', 'auto-content-generator' ) );
            }
        }

        $generator      = new Generator( $gemini_key, $pexels_key );
        $initialArticle = $generator->generate_article_gemini( $category_name, $topics );

        if ( ! $initialArticle || empty( $initialArticle['article'] ) ) {
            if ( empty( $topics ) ) {
                self::add_error( 'Trends', __( 'No topics available (Google Trends empty) and no custom topic provided.', 'auto-content-generator' ) );
            } else {
                self::add_error( 'Gemini', __( 'Failed to generate the initial article. Check your API key, quota, or logs.', 'auto-content-generator' ) );
            }
            return false;
        }

        // Expand each section
        $prompts = [];
        foreach ( $initialArticle['article'] as $section ) {
            $section_title       = $section['section'];
            $existing_paragraphs = [];
            foreach ( $section['paragraphs'] as $paragraph ) {
                $existing_paragraphs[] = $paragraph['content'];
            }

            $formatted_paragraphs = wp_json_encode( $existing_paragraphs, JSON_PRETTY_PRINT );
            $prompts[]            = "You are a skilled writer tasked with expanding and enriching the content of an article section. Below is the current content of the section titled \"{$section_title}\". Your goal is to make this section longer and more detailed by adding relevant information, examples, and explanations while maintaining the original context and tone.\n" .
                "Article Title: {$initialArticle['title']}\n" .
                "Section Title: {$section_title}\n\n" .
                "Current Content:\n{$formatted_paragraphs}\n\n" .
                "Instructions:\n" .
                "1. Expand on the existing content by adding more detail, explanations, and context where appropriate.\n" .
                "2. Keep the tone consistent with the original content.\n" .
                "3. Ensure that any new information added is relevant and adds value to the reader.\n" .
                "4. Add at least 2-3 new paragraphs to the section. Each paragraph should be at least 3-4 sentences long.\n" .
                "5. Maintain the structure and flow of the section while enhancing the depth of the content.\n" .
                "6. Include examples, case studies, or statistics to support your points.\n" .
                "7. Provide references or citations for any data or quotes used in the expanded content.\n" .
                "8. Try to get to a word count of at least 400 words. Make this section as long as possible.\n" .
                "9. Return the updated section content strictly as valid JSON with the following structure: {\"section\": \"{$section_title}\", \"paragraphs\": [{\"content\": \"...\"}, ...]}";
        }

        foreach ( $prompts as $existing_prompt ) {
            $new_section = $generator->generate_article_json( $existing_prompt );
            if ( ! $new_section || empty( $new_section['section'] ) ) {
                continue;
            }
            foreach ( $initialArticle['article'] as &$article_section ) {
                if ( $article_section['section'] === $new_section['section'] ) {
                    $article_section['paragraphs'] = $new_section['paragraphs'] ?? $article_section['paragraphs'];
                    break;
                }
            }
            unset( $article_section );
        }

        $ignore  = [ 'Introduction', 'Main Content', 'Conclusion' ];
        $article = "<h1>" . esc_html( $initialArticle['title'] ) . "</h1>\n";
        foreach ( $initialArticle['article'] as $section ) {
            if ( ! in_array( $section['section'], $ignore, true ) ) {
                $article .= "<h2>" . esc_html( $section['section'] ) . "</h2>\n";
            }
            foreach ( $section['paragraphs'] as $paragraph ) {
                $article .= "<p>" . wp_kses_post( $paragraph['content'] ) . "</p>\n";
            }
        }

        // Image from Pexels
        $image = null;
        if ( ! empty( $initialArticle['imageSearchTerm'] ) ) {
            $image = $generator->search_pexels_image( $initialArticle['imageSearchTerm'] );
        }
        if ( empty( $image ) && ! empty( $initialArticle['articleSearchTerm'] ) ) {
            $image = $generator->search_pexels_image( $initialArticle['articleSearchTerm'] );
        }
        if ( ! empty( $image ) && ! empty( $image['src'] ) ) {
            $initialArticle['article_image']    = $image['src'];
            $initialArticle['article_image_ls'] = $image['src'];
            $article                           .= "<br><br><img src='" . esc_url( $image['src'] ) . "' alt='" . esc_attr__( 'Related image', 'auto-content-generator' ) . "' />";
            if ( ! empty( $image['photog_url'] ) && ! empty( $image['photog_name'] ) ) {
                $article .= "<br><br>" . sprintf(
                    /* translators: 1: photographer url, 2: photographer name */
                    esc_html__( 'Photo by %2$s on %1$s', 'auto-content-generator' ),
                    '<a target="_blank" href="https://www.pexels.com/">Pexels</a>',
                    '<a target="_blank" href="' . esc_url( $image['photog_url'] ) . '">' . esc_html( $image['photog_name'] ) . '</a>'
                ) . '<br><br>';
            }
        }
        $initialArticle['article_text'] = ( $initialArticle['article_text'] ?? '' ) . $article;

        $poster   = new Poster([
            'post_status' => $settings['post_status'] ?? 'draft',
            'author_id'   => absint( $settings['author_id'] ?? get_current_user_id() ),
        ]);
        $posted   = $poster->post_to_wordpress( $initialArticle, $category_id ? [ $category_id ] : [] );

        return (bool) $posted;
    }
}
