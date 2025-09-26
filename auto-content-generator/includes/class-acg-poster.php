<?php
namespace ACG;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Poster {
    private string $post_status;
    private int $author_id;

    public function __construct( array $args = [] ) {
        $this->post_status = in_array( $args['post_status'] ?? 'draft', [ 'draft', 'publish', 'pending' ], true ) ? $args['post_status'] : 'draft';
        $this->author_id   = absint( $args['author_id'] ?? get_current_user_id() );
    }

    public function post_to_wordpress( array $article, array $extra_category_ids = [] ) {
        if ( empty( $article['title'] ) || empty( $article['article_text'] ) ) {
            error_log( 'ACG Poster: invalid article data' );
            return false;
        }

        $title   = $article['title'];
        $content = $article['article_text'];

        // Categories and tags
        $category_ids = [];
        if ( ! empty( $article['categories'] ) && is_array( $article['categories'] ) ) {
            foreach ( $article['categories'] as $category_name ) {
                $category_name = sanitize_text_field( $category_name );
                $category_id   = get_cat_ID( $category_name );
                if ( $category_id ) {
                    $category_ids[] = $category_id;
                } else {
                    $new_id = wp_create_category( $category_name );
                    if ( ! is_wp_error( $new_id ) ) {
                        $category_ids[] = (int) $new_id;
                    }
                }
            }
        }
        // Merge with extra category ids
        $category_ids = array_values( array_unique( array_merge( $category_ids, array_map( 'absint', $extra_category_ids ) ) ) );

        $tags = [];
        if ( ! empty( $article['keywords'] ) && is_array( $article['keywords'] ) ) {
            $tags = array_map( 'sanitize_text_field', $article['keywords'] );
        }

        $post_data = [
            'post_title'   => sanitize_text_field( $title ),
            'post_content' => wp_kses_post( $content ),
            'post_status'  => $this->post_status,
            'post_author'  => $this->author_id,
            'post_category'=> $category_ids,
            'tags_input'   => $tags,
        ];

        $post_id = wp_insert_post( $post_data );
        if ( is_wp_error( $post_id ) ) {
            error_log( 'ACG Poster: failed to insert post - ' . $post_id->get_error_message() );
            return false;
        }

        if ( $post_id && ! empty( $article['article_image_ls'] ) ) {
            $this->upload_image_and_set_featured( (int) $post_id, esc_url_raw( $article['article_image_ls'] ) );
        }

        return $post_id;
    }

    private function upload_image_and_set_featured( int $post_id, string $image_url ) : bool {
        $response = wp_remote_get( $image_url, [ 'timeout' => 60 ] );
        if ( is_wp_error( $response ) ) {
            error_log( 'ACG Poster: image download error - ' . $response->get_error_message() );
            return false;
        }
        $image_data = wp_remote_retrieve_body( $response );
        if ( empty( $image_data ) ) {
            error_log( 'ACG Poster: empty image data for ' . $image_url );
            return false;
        }

        $upload_dir = wp_upload_dir();
        $url_path   = parse_url( $image_url, PHP_URL_PATH );
        $file_name  = basename( $url_path ?: 'image.jpg' );
        $file_path  = trailingslashit( $upload_dir['path'] ) . wp_unique_filename( $upload_dir['path'], $file_name );

        if ( ! wp_mkdir_p( $upload_dir['path'] ) ) {
            error_log( 'ACG Poster: failed to create upload directory' );
            return false;
        }

        $written = file_put_contents( $file_path, $image_data );
        if ( false === $written ) {
            error_log( 'ACG Poster: failed to write image file' );
            return false;
        }

        $wp_filetype = wp_check_filetype( $file_path, null );
        $attachment  = [
            'post_mime_type' => $wp_filetype['type'] ?? 'image/jpeg',
            'post_title'     => sanitize_file_name( $file_name ),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $attach_id = wp_insert_attachment( $attachment, $file_path, $post_id );
        if ( is_wp_error( $attach_id ) ) {
            error_log( 'ACG Poster: failed to insert attachment - ' . $attach_id->get_error_message() );
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attach_data = wp_generate_attachment_metadata( $attach_id, $file_path );
        wp_update_attachment_metadata( $attach_id, $attach_data );

        set_post_thumbnail( $post_id, $attach_id );
        return true;
    }
}
