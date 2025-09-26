<?php
namespace ACG;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Generator {
    private string $gemini_api_key;
    private string $pexels_api_key;

    public function __construct( string $gemini_api_key, string $pexels_api_key = '' ) {
        $this->gemini_api_key = $gemini_api_key;
        $this->pexels_api_key = $pexels_api_key;
    }

    public function generate_article_gemini( string $category, array $topics ) : ?array {
        $formattedTopics = '';
        foreach ( $topics as $index => $topic ) {
            $formattedTopics .= ( $index + 1 ) . '. ' . $topic . "\n";
        }

        $prompt = <<<EOD
I want to create a comprehensive, SEO-friendly article in the "$category" category, explicitly excluding sports-related topics. Below are several potential topics. Please evaluate them and choose the one with the best SEO potential. Write an engaging, well-structured, and informative article on the selected topic. Additionally, provide a list of keywords and categories, ensuring that each keyword and category is a single word.

Here are the potential topics:
$formattedTopics

Important Requirements:
1. Make this article as long as possible. Ensure each paragraph is at least 4 sentences, and the article should include multiple sections, each with a minimum of 4 paragraphs.
2. Break down the content into the following sections:
   - Introduction: Introduce the topic, its relevance, and why it’s important.
   - Main Content: Cover the topic in-depth, using at least three major headings (<h2>), with each heading having multiple paragraphs. Include background information, current trends, comparisons, or case studies.
   - Conclusion: Summarize the key points and include a call to action for the reader.
3. Use appropriate HTML tags: <h2> for major headings, <p> for paragraphs.
4. Provide a search term for an image, excluding any mention of people's names.
5. Ensure the content is original, well-researched, and includes references for any data, quotes, or statistics used. References should be properly cited and linked using HTML <a> tags.
6. List of Keywords and Categories: Provide a list of keywords and categories relevant to the topic, ensuring each keyword and category is a single word.
7. Format the response strictly as a JSON object with the following structure:
{
  "title": "Title of the Article",
  "articleSearchTerm": "Relevant search term for the article topic",
  "imageSearchTerm": "Relevant search term for finding an image",
  "keywords": ["keyword1", "keyword2", "keyword3"],
  "categories": ["category1", "category2", "category3"],
  "article": [
    { "section": "Introduction", "paragraphs": [ {"content": "..."} ] },
    { "section": "Main Content", "paragraphs": [ {"content": "..."} ] },
    { "section": "Conclusion", "paragraphs": [ {"content": "..."} ] }
  ]
}
EOD;

        return $this->call_gemini_and_decode_json( $prompt );
    }

    public function generate_article_json( string $prompt ) : ?array {
        return $this->call_gemini_and_decode_json( $prompt );
    }

    private function call_gemini_and_decode_json( string $prompt ) : ?array {
        $url  = 'https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=' . rawurlencode( $this->gemini_api_key );
        $data = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [ [ 'text' => $prompt ] ],
                ],
            ],
            'generationConfig' => [
                'maxOutputTokens' => 8192,
                'temperature'     => 0.5,
            ],
        ];

        $response = wp_remote_post( $url, [
            'headers' => [ 'Content-Type' => 'application/json' ],
            'body'    => wp_json_encode( $data ),
            'timeout' => 90,
        ] );

        if ( is_wp_error( $response ) ) {
            $msg = 'ACG Gemini error: ' . $response->get_error_message();
            error_log( $msg );
            set_transient( 'acg_last_error', $msg, 60 );
            return null;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        if ( $code < 200 || $code >= 300 ) {
            $msg = 'ACG Gemini HTTP ' . $code . ': ' . substr( (string) $body, 0, 300 );
            error_log( $msg );
            set_transient( 'acg_last_error', $msg, 60 );
            return null;
        }
        $json = json_decode( $body, true );
        if ( ! isset( $json['candidates'][0]['content']['parts'][0]['text'] ) ) {
            $msg = 'ACG Gemini unexpected response: ' . substr( (string) $body, 0, 300 );
            error_log( $msg );
            set_transient( 'acg_last_error', $msg, 60 );
            return null;
        }

        $text = $json['candidates'][0]['content']['parts'][0]['text'];
        // Strip code fences if present
        $text = preg_replace( '/^```(?:json)?/i', '', trim( $text ) );
        $text = preg_replace( '/```$/', '', $text );
        $text = trim( $text );

        $decoded = json_decode( $text, true );
        if ( null === $decoded ) {
            // Try to find JSON substring
            $start = strpos( $text, '{' );
            $end   = strrpos( $text, '}' );
            if ( false !== $start && false !== $end && $end > $start ) {
                $maybe = substr( $text, $start, $end - $start + 1 );
                $decoded = json_decode( $maybe, true );
            }
        }

        return is_array( $decoded ) ? $decoded : null;
    }

    public function search_pexels_image( string $query ) : ?array {
        if ( empty( $this->pexels_api_key ) ) {
            Plugin::add_error( 'Pexels', __( 'No Pexels API key configured; skipping featured image.', 'auto-content-generator' ) );
            return null;
        }
        $url      = 'https://api.pexels.com/v1/search?per_page=1&query=' . rawurlencode( $query );
        $response = wp_remote_get( $url, [
            'headers' => [ 'Authorization' => $this->pexels_api_key ],
            'timeout' => 30,
        ] );
        if ( is_wp_error( $response ) ) {
            $msg = 'ACG Pexels error: ' . $response->get_error_message();
            error_log( $msg );
            Plugin::add_error( 'Pexels', $msg );
            return null;
        }
        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        if ( $code < 200 || $code >= 300 ) {
            $msg = 'ACG Pexels HTTP ' . $code . ': ' . substr( (string) $body, 0, 200 );
            error_log( $msg );
            Plugin::add_error( 'Pexels', $msg );
            return null;
        }
        $data = json_decode( $body, true );
        if ( isset( $data['photos'][0]['src']['large'] ) ) {
            return [
                'photog_url' => $data['photos'][0]['photographer_url'] ?? '',
                'photog_name'=> $data['photos'][0]['photographer'] ?? '',
                'src'        => $data['photos'][0]['src']['large'],
                'landscape'  => $data['photos'][0]['src']['landscape'] ?? '',
            ];
        }
        Plugin::add_error( 'Pexels', sprintf( __( 'No image results for query: %s', 'auto-content-generator' ), $query ) );
        return null;
    }
}
