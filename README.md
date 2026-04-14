# Remark CORS Media

A WordPress plugin that enables CORS headers for media files and serves M3U playlists via shortcode, allowing external players like [player.metafor.no](https://player.metafor.no) to access your audio files.

---

## Features

- Serves M3U playlists directly from WordPress pages via shortcode
- Sends CORS headers on M3U responses
- Writes CORS rules to `wp-content/uploads/.htaccess` for Apache setups (opt-in)
- Detects whether Nginx or Apache is serving your static files
- Displays the correct Nginx `location` block to paste into your server config when Nginx is detected

---

## Requirements

- WordPress 5.0+
- PHP 7.4+
- Apache or Nginx (FastPanel-style Nginx+Apache stack supported)

---

## Installation

1. Download or clone this repository into `wp-content/plugins/remark-cors-media/`
2. Activate the plugin in **Plugins → Installed Plugins**
3. Go to **Settings → CORS Media** to configure

---

## Settings

### Allowed Origins
One origin per line. These are the domains permitted to access your media files and M3U playlists via CORS. Use `*` to allow all origins.

```
https://player.metafor.no
https://yourotherdomain.com
```

### File Extensions
Comma-separated list of file extensions that CORS rules apply to.

Default: `mp3,m4a,ogg,wav`

### Write .htaccess
When enabled, the plugin writes a `FilesMatch` CORS block to `wp-content/uploads/.htaccess`. This works on Apache only. On Nginx-fronted setups (e.g. FastPanel), this option has no effect on static file serving — see the Nginx section below.

---

## Nginx Configuration

On a typical FastPanel or Nginx+Apache stack, Nginx serves static files (mp3, m4a, etc.) directly without passing through Apache or PHP. The `.htaccess` option will not apply to these files.

The settings page detects this automatically and displays a snippet to add to your Nginx site configuration (typically `/etc/nginx/conf.d/yoursite.conf`).

**Single origin:**
```nginx
# 2026-01-01: Added by Remark CORS Media

proxy_pass_header Access-Control-Allow-Origin;

location ~* ^/wp-content/uploads/.*\.(mp3|m4a|ogg|wav)$ {
    add_header Access-Control-Allow-Origin "https://player.metafor.no" always;
    add_header Access-Control-Allow-Methods "GET, HEAD, OPTIONS" always;
    add_header Access-Control-Allow-Headers "Range" always;
    add_header Access-Control-Expose-Headers "Content-Length, Content-Range" always;
}

# 2026-01-01: End of addition by Remark CORS Media
```

**Multiple origins:**
```nginx
# 2026-01-01: Added by Remark CORS Media

proxy_pass_header Access-Control-Allow-Origin;

location ~* ^/wp-content/uploads/.*\.(mp3|m4a|ogg|wav)$ {
    if ($http_origin ~* ^(https://player\.metafor\.no|https://other\.example\.com)$) {
        add_header Access-Control-Allow-Origin $http_origin always;
    }
    add_header Access-Control-Allow-Methods "GET, HEAD, OPTIONS" always;
    add_header Access-Control-Allow-Headers "Range" always;
    add_header Access-Control-Expose-Headers "Content-Length, Content-Range" always;
}

# 2026-01-01: End of addition by Remark CORS Media
```

The `proxy_pass_header` directive ensures CORS headers set by PHP (for the M3U endpoint) are passed through Nginx to the client.

> **Note:** The exact snippet with your configured origins and extensions is generated automatically on the settings page.

---

## M3U Shortcode

Add the `[remark_m3u]` shortcode to any WordPress page or post. That page will always serve as an M3U playlist endpoint — no query parameters needed. The page URL itself is the endpoint.

```
[remark_m3u filelist="42,57,63,91" title="My Playlist"]
```

### Attributes

| Attribute | Required | Description |
|-----------|----------|-------------|
| `filelist` | Yes | Comma-separated WordPress attachment IDs |
| `title` | No | Playlist title in the M3U header. Defaults to the site name. |

### Usage

1. Upload your audio files via **Media → Add New**
2. Note the attachment IDs (visible in the URL when editing a media item)
3. Create a new page and add the shortcode with those IDs
4. Point your player at the page URL

**Example:** if your page lives at `https://yoursite.com/playlist/`, that URL serves the M3U directly with the correct `Content-Type: audio/x-mpegurl` header.

---

## Troubleshooting

**CORS error on the M3U endpoint**
- Check that your allowed origins are saved correctly in Settings → CORS Media
- On Nginx+Apache stacks, ensure `proxy_pass_header Access-Control-Allow-Origin;` is present in your Nginx site config
- Verify with: `curl -I -H "Origin: https://yourplayer.com" -H "Host: yoursite.com" http://127.0.0.1:81/your-playlist-slug`

**CORS error on audio files**
- On Apache: enable the Write .htaccess option in settings
- On Nginx: add the location block from the settings page to your Nginx site config

**M3U page returns HTML instead of playlist**
- Ensure the shortcode is the only content on the page, or at least present in the post content
- Check that the plugin is active

---

## License

GPL-2.0+

---

## Author

[REMARK Van-Vliet](https://remark.no)
