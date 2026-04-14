<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', 'rcm_add_settings_page' );
add_action( 'admin_init', 'rcm_register_settings' );
add_action( 'admin_notices', 'rcm_admin_notices' );

function rcm_add_settings_page() {
    add_options_page(
        'Remark CORS Media',
        'CORS Media',
        'manage_options',
        'remark-cors-media',
        'rcm_render_settings_page'
    );
}

function rcm_register_settings() {
    register_setting( 'rcm_settings_group', 'rcm_allowed_origins', [
        'sanitize_callback' => 'rcm_sanitize_origins',
        'default'           => '',
    ]);
    register_setting( 'rcm_settings_group', 'rcm_allowed_extensions', [
        'sanitize_callback' => 'rcm_sanitize_extensions',
        'default'           => 'mp3,m4a,ogg,wav',
    ]);
    register_setting( 'rcm_settings_group', 'rcm_write_htaccess', [
        'sanitize_callback' => 'absint',
        'default'           => 0,
    ]);
}

function rcm_sanitize_origins( $value ) {
    $value = str_replace( [ "\r\n", "\r" ], "\n", $value );
    $lines = explode( "\n", $value );
    $clean = [];
    foreach ( $lines as $line ) {
        $line = trim( $line );
        if ( $line === '' ) continue;
        if ( $line === '*' ) {
            $clean[] = '*';
        } else {
            $clean[] = esc_url_raw( $line );
        }
    }
    return implode( "\n", $clean );
}

function rcm_sanitize_extensions( $value ) {
    $parts = explode( ',', $value );
    $clean = [];
    foreach ( $parts as $part ) {
        $ext = strtolower( preg_replace( '/[^a-z0-9]/', '', trim( $part ) ) );
        if ( $ext !== '' ) {
            $clean[] = $ext;
        }
    }
    return implode( ',', $clean );
}

function rcm_get_origins_array() {
    $raw = get_option( 'rcm_allowed_origins', '' );
    $raw = str_replace( [ "\r\n", "\r" ], "\n", $raw );
    $lines = explode( "\n", $raw );
    $origins = [];
    foreach ( $lines as $line ) {
        $line = trim( $line );
        if ( $line !== '' ) {
            $origins[] = $line;
        }
    }
    return $origins;
}

function rcm_get_extensions_array() {
    $raw = get_option( 'rcm_allowed_extensions', 'mp3,m4a,ogg,wav' );
    return array_filter( array_map( 'trim', explode( ',', $raw ) ) );
}

function rcm_admin_notices() {
    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'settings_page_remark-cors-media' ) return;

    // Show htaccess write result notice
    if ( get_transient( 'rcm_htaccess_notice' ) ) {
        $notice = get_transient( 'rcm_htaccess_notice' );
        delete_transient( 'rcm_htaccess_notice' );
        $type = $notice['type'];
        $msg  = $notice['message'];
        echo "<div class='notice notice-{$type} is-dismissible'><p>{$msg}</p></div>";
    }
}

// Re-write .htaccess when settings are saved
add_action( 'update_option_rcm_write_htaccess', 'rcm_on_settings_saved', 10, 2 );
add_action( 'update_option_rcm_allowed_origins', 'rcm_on_settings_saved_any' );
add_action( 'update_option_rcm_allowed_extensions', 'rcm_on_settings_saved_any' );

function rcm_on_settings_saved( $old, $new ) {
    if ( $new ) {
        $result = rcm_write_htaccess_block();
        set_transient( 'rcm_htaccess_notice', $result, 30 );
    } else {
        rcm_remove_htaccess_block();
    }
}

function rcm_on_settings_saved_any() {
    if ( get_option( 'rcm_write_htaccess' ) ) {
        $result = rcm_write_htaccess_block();
        set_transient( 'rcm_htaccess_notice', $result, 30 );
    }
}

function rcm_render_settings_page() {
    $detection   = rcm_detect_server();
    $origins     = get_option( 'rcm_allowed_origins', '' );
    $extensions  = get_option( 'rcm_allowed_extensions', 'mp3,m4a,ogg,wav' );
    $write_htacc = get_option( 'rcm_write_htaccess', 0 );
    $exts_array  = rcm_get_extensions_array();
    $origins_arr = rcm_get_origins_array();
    $uploads_dir = wp_upload_dir();
    $uploads_url = $uploads_dir['baseurl'];

    ?>
    <div class="wrap">
        <h1>Remark CORS Media</h1>

        <?php if ( $detection['nginx_serving_static'] ) : ?>
        <div class="notice notice-warning">
            <p><strong>Nginx is serving your static files directly.</strong>
            The <code>.htaccess</code> option below will have no effect on media files.
            Add the following block to your Nginx site configuration (typically in <code>/etc/nginx/conf.d/yoursite.conf</code>):</p>
            <pre style="background:#1e1e1e;color:#d4d4d4;padding:16px;overflow:auto;border-radius:4px;"><?php echo esc_html( rcm_nginx_snippet( $origins_arr, $exts_array, $uploads_url ) ); ?></pre>
        </div>
        <?php endif; ?>

        <div class="notice notice-info" style="padding:10px 12px;">
            <strong>Server detection:</strong>
            PHP handler: <code><?php echo esc_html( $detection['php_server'] ); ?></code> &nbsp;|&nbsp;
            Static files served by: <code><?php echo esc_html( $detection['static_server'] ); ?></code>
            <?php if ( $detection['tested_url'] ) : ?>
                &nbsp;(tested: <a href="<?php echo esc_url( $detection['tested_url'] ); ?>" target="_blank"><?php echo esc_html( $detection['tested_url'] ); ?></a>)
            <?php endif; ?>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields( 'rcm_settings_group' ); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="rcm_allowed_origins">Allowed Origins</label></th>
                    <td>
                        <textarea id="rcm_allowed_origins" name="rcm_allowed_origins" rows="5" cols="50" class="large-text code"><?php echo esc_textarea( $origins ); ?></textarea>
                        <p class="description">One origin per line. Use <code>*</code> to allow all. Example: <code>https://player.metafor.no</code></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rcm_allowed_extensions">File Extensions</label></th>
                    <td>
                        <input type="text" id="rcm_allowed_extensions" name="rcm_allowed_extensions" value="<?php echo esc_attr( $extensions ); ?>" class="regular-text code" />
                        <p class="description">Comma-separated. CORS rules will only apply to these file types. Example: <code>mp3,m4a,ogg,wav</code></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Write .htaccess</th>
                    <td>
                        <label>
                            <input type="checkbox" name="rcm_write_htaccess" value="1" <?php checked( $write_htacc, 1 ); ?> />
                            Write CORS rules to <code><?php echo esc_html( $uploads_dir['basedir'] ); ?>/.htaccess</code>
                        </label>
                        <p class="description">Apache only. Adds a <code>FilesMatch</code> block scoped to the configured extensions. Safe to enable — does nothing on Nginx.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>

        <hr>
        <h2>M3U Shortcode</h2>
        <p>Add the following shortcode to any page or post. That page will always serve as an M3U playlist — no query parameters needed.</p>
        <pre style="background:#f6f7f7;padding:12px;display:inline-block;">[remark_m3u filelist="42,57,63,91" title="My Playlist"]</pre>
        <ul>
            <li><code>filelist</code> — comma-separated WordPress attachment IDs (required)</li>
            <li><code>title</code> — playlist title in the M3U header (optional)</li>
        </ul>
        <p>The page URL itself is the M3U endpoint. Point <code>player.metafor.no</code> directly at it.</p>
    </div>
    <?php
}
