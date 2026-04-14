<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Detect what is serving PHP requests and what is serving static files.
 * Returns an array with:
 *   php_server           — SOFTWARE string for the PHP handler
 *   static_server        — Server header from a HEAD request to a media file
 *   nginx_serving_static — bool
 *   tested_url           — the URL used for the HEAD check (or null)
 */
function rcm_detect_server() {
    $php_server = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( $_SERVER['SERVER_SOFTWARE'] ) : 'unknown';

    // Find a recent media attachment to test with
    $tested_url    = null;
    $static_server = 'unknown';

    $extensions = rcm_get_extensions_array();
    $mime_types = rcm_extensions_to_mime_types( $extensions );

    $args = [
        'post_type'      => 'attachment',
        'post_mime_type' => $mime_types,
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ];

    $query = new WP_Query( $args );
    if ( $query->have_posts() ) {
        $query->the_post();
        $tested_url = wp_get_attachment_url( get_the_ID() );
        wp_reset_postdata();
    }

    if ( $tested_url ) {
        $response = wp_remote_head( $tested_url, [ 'timeout' => 5, 'redirection' => 2 ] );
        if ( ! is_wp_error( $response ) ) {
            $server_header = wp_remote_retrieve_header( $response, 'server' );
            if ( $server_header ) {
                $static_server = sanitize_text_field( $server_header );
            }
        }
    }

    $nginx_serving_static = ( stripos( $static_server, 'nginx' ) !== false );

    return [
        'php_server'           => $php_server,
        'static_server'        => $static_server,
        'nginx_serving_static' => $nginx_serving_static,
        'tested_url'           => $tested_url,
    ];
}

function rcm_extensions_to_mime_types( $extensions ) {
    $map = [
        'mp3' => 'audio/mpeg',
        'm4a' => 'audio/mp4',
        'ogg' => 'audio/ogg',
        'wav' => 'audio/wav',
        'flac'=> 'audio/flac',
        'aac' => 'audio/aac',
    ];
    $types = [];
    foreach ( $extensions as $ext ) {
        if ( isset( $map[ $ext ] ) ) {
            $types[] = $map[ $ext ];
        }
    }
    return empty( $types ) ? [ 'audio/mpeg' ] : $types;
}

/**
 * Build the Nginx location snippet to display in the admin notice.
 */
function rcm_nginx_snippet( $origins, $extensions, $uploads_url ) {
    $ext_pattern  = implode( '|', array_map( 'preg_quote', $extensions ) );
    $uploads_path = parse_url( $uploads_url, PHP_URL_PATH );

    // Build using concatenation throughout to prevent PHP interpolating Nginx variables
    if ( count( $origins ) === 1 && $origins[0] === '*' ) {
        $origin_block = '    add_header Access-Control-Allow-Origin "*" always;';
    } elseif ( count( $origins ) === 1 ) {
        $origin_block = '    add_header Access-Control-Allow-Origin "' . $origins[0] . '" always;';
    } else {
        // Multiple origins: regex match on $http_origin inside location{} — no map needed
        $escaped = array_map( function( $origin ) {
            return preg_quote( $origin, '/' );
        }, $origins );
        $regex = '^(' . implode( '|', $escaped ) . ')$';

        $origin_block  = '    if ($' . 'http_origin ~* ' . $regex . ') {' . "\n";
        $origin_block .= '        add_header Access-Control-Allow-Origin $' . 'http_origin always;' . "\n";
        $origin_block .= '    }';
    }

    $date = date( 'Y-m-d' );

    return '# ' . $date . ': Added by Remark CORS Media' . "\n\n"
        . 'proxy_pass_header Access-Control-Allow-Origin;' . "\n\n"
        . 'location ~* ^' . $uploads_path . '/.*\.(' . $ext_pattern . ')$ {' . "\n"
        . $origin_block . "\n"
        . '    add_header Access-Control-Allow-Methods "GET, HEAD, OPTIONS" always;' . "\n"
        . '    add_header Access-Control-Allow-Headers "Range" always;' . "\n"
        . '    add_header Access-Control-Expose-Headers "Content-Length, Content-Range" always;' . "\n"
        . '}' . "\n\n"
        . '# ' . $date . ': End of addition by Remark CORS Media';
}
