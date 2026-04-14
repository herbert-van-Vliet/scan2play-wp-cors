<?php
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'RCM_HTACCESS_START', '# BEGIN Remark CORS Media' );
define( 'RCM_HTACCESS_END',   '# END Remark CORS Media' );

function rcm_htaccess_path() {
    $uploads = wp_upload_dir();
    return trailingslashit( $uploads['basedir'] ) . '.htaccess';
}

/**
 * Write (or overwrite) the CORS block in uploads/.htaccess.
 * Returns ['type' => 'success'|'error', 'message' => string]
 */
function rcm_write_htaccess_block() {
    $path       = rcm_htaccess_path();
    $origins    = rcm_get_origins_array();
    $extensions = rcm_get_extensions_array();

    if ( empty( $origins ) ) {
        return [ 'type' => 'error', 'message' => '.htaccess not written: no allowed origins configured.' ];
    }
    if ( empty( $extensions ) ) {
        return [ 'type' => 'error', 'message' => '.htaccess not written: no file extensions configured.' ];
    }

    $block = rcm_build_htaccess_block( $origins, $extensions );

    // Read existing file content (if any)
    $existing = '';
    if ( file_exists( $path ) ) {
        $existing = file_get_contents( $path );
        if ( $existing === false ) {
            return [ 'type' => 'error', 'message' => 'Could not read existing .htaccess at: ' . esc_html( $path ) ];
        }
    }

    // Remove any existing plugin block
    $existing = rcm_strip_htaccess_block( $existing );

    // Prepend our block
    $new_content = $block . "\n" . ltrim( $existing );

    if ( file_put_contents( $path, $new_content ) === false ) {
        return [ 'type' => 'error', 'message' => 'Could not write .htaccess at: ' . esc_html( $path ) . '. Check directory permissions.' ];
    }

    return [ 'type' => 'success', 'message' => '.htaccess updated at: ' . esc_html( $path ) ];
}

/**
 * Remove the plugin block from uploads/.htaccess.
 */
function rcm_remove_htaccess_block() {
    $path = rcm_htaccess_path();
    if ( ! file_exists( $path ) ) return;

    $content = file_get_contents( $path );
    if ( $content === false ) return;

    $stripped = rcm_strip_htaccess_block( $content );

    if ( trim( $stripped ) === '' ) {
        // Nothing left — remove the file entirely
        @unlink( $path );
    } else {
        file_put_contents( $path, $stripped );
    }
}

function rcm_strip_htaccess_block( $content ) {
    $pattern = '/' . preg_quote( RCM_HTACCESS_START, '/' ) . '.*?' . preg_quote( RCM_HTACCESS_END, '/' ) . '\s*/s';
    return preg_replace( $pattern, '', $content );
}

function rcm_build_htaccess_block( $origins, $extensions ) {
    $ext_pattern = implode( '|', array_map( 'preg_quote', $extensions ) );

    // Build origin matching
    if ( count( $origins ) === 1 && $origins[0] === '*' ) {
        $origin_directives = '    Header set Access-Control-Allow-Origin "*"';
    } elseif ( count( $origins ) === 1 ) {
        $origin_directives = '    Header set Access-Control-Allow-Origin "' . $origins[0] . '"';
    } else {
        // Multiple origins: use SetEnvIf to echo back the matched origin
        $lines = [];
        foreach ( $origins as $origin ) {
            $escaped = preg_quote( $origin, '/' );
            $lines[] = '    SetEnvIf Origin "^' . $escaped . '$" CORS_ALLOW_ORIGIN=$0';
        }
        $lines[] = '    Header set Access-Control-Allow-Origin "%{CORS_ALLOW_ORIGIN}e" env=CORS_ALLOW_ORIGIN';
        $origin_directives = implode( "\n", $lines );
    }

    return RCM_HTACCESS_START . "\n" .
        '<IfModule mod_headers.c>' . "\n" .
        '  <FilesMatch "\.(' . $ext_pattern . ')$">' . "\n" .
        $origin_directives . "\n" .
        '    Header set Access-Control-Allow-Methods "GET, HEAD, OPTIONS"' . "\n" .
        '    Header set Access-Control-Allow-Headers "Range"' . "\n" .
        '    Header set Access-Control-Expose-Headers "Content-Length, Content-Range"' . "\n" .
        '  </FilesMatch>' . "\n" .
        '</IfModule>' . "\n" .
        RCM_HTACCESS_END . "\n";
}
