<?php
namespace ACG;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Trends {
    public static function get_trending_topics() : array {
        $url      = 'https://trends.google.com/trends/api/dailytrends?hl=en-US&geo=US';
        $response = wp_remote_get( $url, [ 'timeout' => 30 ] );
        if ( is_wp_error( $response ) ) {
            return [];
        }
        $body = wp_remote_retrieve_body( $response );
        // Remove XSSI chars - find first '{'
        $start = strpos( $body, '{' );
        if ( false !== $start ) {
            $body = substr( $body, $start );
        }
        $json = json_decode( $body, true );
        if ( ! $json || ! isset( $json['default']['trendingSearchesDays'][0]['trendingSearches'] ) ) {
            return [];
        }
        $topics = [];
        foreach ( $json['default']['trendingSearchesDays'][0]['trendingSearches'] as $trend ) {
            if ( isset( $trend['title']['query'] ) ) {
                $topics[] = $trend['title']['query'];
            }
        }
        return $topics;
    }
}
