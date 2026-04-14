<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_shortcode( 'remark_m3u', 'rcm_m3u_shortcode' );

// Hook early to intercept before any output
add_action( 'wp', 'rcm_maybe_serve_m3u', 1 );

/**
 * Check if the current page has the [remark_m3u] shortcode.
 * If so, serve the M3U and exit.
 */
function rcm_maybe_serve_m3u() {
    if ( ! is_singular() ) return;

    $post = get_queried_object();
    if ( ! $post || ! isset( $post->post_content ) ) return;

    if ( ! has_shortcode( $post->post_content, 'remark_m3u' ) ) return;

    // Parse shortcode attributes from the post content
    $attrs = rcm_extract_shortcode_attrs( $post->post_content );
    if ( ! $attrs ) return;

    rcm_output_m3u( $attrs );
    exit;
}

/**
 * Extract attributes from the first [remark_m3u] shortcode found in content.
 */
function rcm_extract_shortcode_attrs( $content ) {
    $pattern = get_shortcode_regex( [ 'remark_m3u' ] );
    if ( preg_match( '/' . $pattern . '/s', $content, $matches ) ) {
        return shortcode_parse_atts( $matches[3] );
    }
    return false;
}

/**
 * Output the M3U playlist with correct headers and CORS.
 */
function rcm_output_m3u( $attrs ) {
    $filelist = isset( $attrs['filelist'] ) ? $attrs['filelist'] : '';
    $title    = isset( $attrs['title'] )    ? sanitize_text_field( $attrs['title'] ) : get_bloginfo( 'name' ) . ' Playlist';

    $ids = array_filter( array_map( 'absint', explode( ',', $filelist ) ) );

    if ( empty( $ids ) ) {
        status_header( 400 );
        echo "# No attachment IDs specified in shortcode filelist attribute.\n";
        return;
    }

    // CORS headers
    rcm_send_cors_headers();

    // M3U headers
    header( 'Content-Type: audio/x-mpegurl; charset=utf-8' );
    header( 'Content-Disposition: inline; filename="playlist.m3u"' );
    header( 'Cache-Control: no-store' );

    // Output M3U
    echo "#EXTM3U\n";
    echo "# " . esc_html( $title ) . "\n\n";

    foreach ( $ids as $id ) {
        $url  = wp_get_attachment_url( $id );
        $post = get_post( $id );

        if ( ! $url || ! $post ) continue;

        $label    = ! empty( $post->post_title ) ? $post->post_title : basename( $url );
        $duration = rcm_get_attachment_duration( $id );

        echo '#EXTINF:' . intval( $duration ) . ',' . esc_html( $label ) . "\n";
        echo esc_url_raw( $url ) . "\n\n";
    }
}

/**
 * Send CORS headers based on plugin settings.
 */
function rcm_send_cors_headers() {
    $origins = rcm_get_origins_array();
    if ( empty( $origins ) ) return;

    $request_origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? $_SERVER['HTTP_ORIGIN'] : '';

    if ( count( $origins ) === 1 && $origins[0] === '*' ) {
        header( 'Access-Control-Allow-Origin: *' );
    } elseif ( $request_origin && in_array( $request_origin, $origins, true ) ) {
        header( 'Access-Control-Allow-Origin: ' . $request_origin );
        header( 'Vary: Origin' );
    } else {
        header( 'Access-Control-Allow-Origin: ' . $origins[0] );
        header( 'Vary: Origin' );
    }

    header( 'Access-Control-Allow-Methods: GET, HEAD, OPTIONS' );
    header( 'Access-Control-Allow-Headers: Range' );
}

/**
 * Try to get duration metadata for an attachment (seconds).
 * Returns -1 if unknown (standard M3U convention for unknown duration).
 */
function rcm_get_attachment_duration( $attachment_id ) {
    $meta = wp_get_attachment_metadata( $attachment_id );
    if ( isset( $meta['length'] ) ) {
        return intval( $meta['length'] );
    }
    return -1;
}

/**
 * Shortcode render function — only called if somehow the page renders as HTML
 * (shouldn't happen for pages with this shortcode, but provides a fallback).
 */
function rcm_m3u_shortcode( $atts ) {
    $url = get_permalink();
    return '<p>This page is an M3U playlist endpoint. <a href="' . esc_url( $url ) . '">Direct link</a></p>';
}
