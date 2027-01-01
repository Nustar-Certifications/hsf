<?php
/**
 * Import an image from a link (direct image, Instagram post, Facebook post, or a page
 * with a preview image) and keep a local copy, so expiring CDN links keep working.
 */

const REMOTE_IMAGE_MAX_BYTES = 8 * 1024 * 1024;
const REMOTE_IMAGE_UA_BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const REMOTE_IMAGE_UA_FACEBOOK = 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)';
const REMOTE_IMAGE_UA_PREVIEW = 'WhatsApp/2.23.20.0';
const REMOTE_IMAGE_FALLBACK_HINT = 'You can also right-click the photo, choose "Copy image address" and paste that, or upload the photo file.';

function remote_image_fail(string $error): array
{
    return ['error' => $error];
}

function remote_image_host_is(string $host, array $domains): bool
{
    foreach ($domains as $domain) {
        if ($host === $domain || str_ends_with($host, '.' . $domain)) {
            return true;
        }
    }
    return false;
}

function remote_image_deadline(?int $seconds = null): float
{
    static $deadline = 0.0;
    if ($seconds !== null) {
        $deadline = microtime(true) + $seconds;
    }
    return $deadline;
}

function remote_image_ip_is_public(string $ip): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return false;
    }
    $blocked = [
        ['0.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8], ['169.254.0.0', 16],
        ['192.0.0.0', 24], ['192.0.2.0', 24], ['192.88.99.0', 24], ['198.18.0.0', 15],
        ['198.51.100.0', 24], ['203.0.113.0', 24], ['224.0.0.0', 3],
    ];
    $long = ip2long($ip);
    foreach ($blocked as [$net, $bits]) {
        $mask = -1 << (32 - $bits);
        if (($long & $mask) === (ip2long($net) & $mask)) {
            return false;
        }
    }
    return true;
}

/** Parse and rebuild an http(s) URL. Returns null when it is not acceptable. */
function remote_image_parse_url(string $url): ?array
{
    if ($url === '' || strlen($url) > 4096 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
        return null;
    }
    $parts = parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return null;
    }
    $port = $scheme === 'https' ? 443 : 80;
    if (isset($parts['port']) && (int) $parts['port'] !== $port) {
        return null;
    }
    $host = rtrim(strtolower($parts['host']), '.');
    if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/', $host)) {
        return null;
    }
    $encode = static function (string $s): string {
        return preg_replace_callback('/[^\x21-\x7e]|["<>`{}|^]/', static function ($m) {
            return rawurlencode($m[0]);
        }, $s);
    };
    $path = $encode($parts['path'] ?? '/');
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    $query = isset($parts['query']) ? $encode($parts['query']) : '';

    return [
        'scheme' => $scheme,
        'host' => $host,
        'port' => $port,
        'path' => $path,
        'query' => $query,
        'url' => $scheme . '://' . $host . $path . ($query !== '' ? '?' . $query : ''),
    ];
}

function remote_image_absolute(string $ref, string $base): string
{
    $ref = trim($ref);
    if ($ref === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $ref)) {
        return $ref;
    }
    $b = remote_image_parse_url($base);
    if (!$b) {
        return '';
    }
    if (str_starts_with($ref, '//')) {
        return $b['scheme'] . ':' . $ref;
    }
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $ref)) {
        return '';
    }
    $origin = $b['scheme'] . '://' . $b['host'];
    if ($ref[0] === '/') {
        return $origin . $ref;
    }
    if ($ref[0] === '?') {
        return $origin . $b['path'] . $ref;
    }
    return $origin . substr($b['path'], 0, strrpos($b['path'], '/') + 1) . $ref;
}

/** One HTTP request pinned to a vetted public IP. */
function remote_image_request(array $u, string $ip, string $ua): array
{
    $remaining = (int) ceil(remote_image_deadline() - microtime(true));
    if ($remaining < 1) {
        return ['error' => 'timeout'];
    }
    $timeout = min(12, $remaining);
    $headers = [
        'Accept: image/webp,image/jpeg,image/png,image/gif,text/html;q=0.9,*/*;q=0.5',
        'Accept-Language: en-US,en;q=0.9',
    ];
    $body = '';
    $location = '';
    $type = '';
    $status = 0;

    if (function_exists('curl_init')) {
        $tooBig = false;
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $u['url'],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => [$u['host'] . ':' . $u['port'] . ':' . $ip],
            CURLOPT_CONNECTTIMEOUT => min(6, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => $ua,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function ($ch, $line) use (&$location, &$type) {
                if (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                } elseif (stripos($line, 'content-type:') === 0) {
                    $type = strtolower(trim(substr($line, 13)));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($ch, $chunk) use (&$body, &$tooBig) {
                if (strlen($body) + strlen($chunk) > REMOTE_IMAGE_MAX_BYTES) {
                    $tooBig = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errno = curl_errno($ch);
        if ($tooBig) {
            return ['error' => 'too_big'];
        }
        if ($ok === false) {
            return ['error' => $errno === 28 ? 'timeout' : 'network'];
        }
    } else {
        if (!ini_get('allow_url_fopen')) {
            return ['error' => 'network'];
        }
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", array_merge($headers, ['Host: ' . $u['host'], 'User-Agent: ' . $ua, 'Connection: close'])),
                'follow_location' => 0,
                'ignore_errors' => true,
                'timeout' => $timeout,
            ],
            'ssl' => ['peer_name' => $u['host'], 'verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true],
        ]);
        $target = $u['scheme'] . '://' . $ip . $u['path'] . ($u['query'] !== '' ? '?' . $u['query'] : '');
        $stream = @fopen($target, 'rb', false, $ctx);
        if (!$stream) {
            return ['error' => 'network'];
        }
        $meta = stream_get_meta_data($stream);
        foreach ((array) ($meta['wrapper_data'] ?? []) as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $status = (int) $m[1];
            } elseif (stripos($line, 'location:') === 0) {
                $location = trim(substr($line, 9));
            } elseif (stripos($line, 'content-type:') === 0) {
                $type = strtolower(trim(substr($line, 13)));
            }
        }
        $body = (string) stream_get_contents($stream, REMOTE_IMAGE_MAX_BYTES + 1);
        fclose($stream);
        if (strlen($body) > REMOTE_IMAGE_MAX_BYTES) {
            return ['error' => 'too_big'];
        }
    }

    return ['error' => '', 'status' => $status, 'type' => $type, 'location' => $location, 'body' => $body, 'url' => $u['url']];
}

function remote_image_fetch(string $url, string $ua = REMOTE_IMAGE_UA_BROWSER): array
{
    for ($hop = 0; $hop <= 6; $hop++) {
        $u = remote_image_parse_url($url);
        if (!$u) {
            return ['error' => 'invalid'];
        }
        $ips = @gethostbynamel($u['host']);
        if (!$ips) {
            return ['error' => 'network'];
        }
        foreach ($ips as $ip) {
            if (!remote_image_ip_is_public($ip)) {
                return ['error' => 'blocked'];
            }
        }
        $res = remote_image_request($u, $ips[0], $ua);
        if ($res['error'] !== '') {
            return $res;
        }
        if ($res['status'] >= 300 && $res['status'] < 400 && $res['location'] !== '') {
            $url = remote_image_absolute($res['location'], $u['url']);
            continue;
        }
        if ($res['status'] < 200 || $res['status'] >= 300) {
            return ['error' => 'http', 'status' => $res['status']];
        }
        return $res;
    }
    return ['error' => 'network'];
}

function remote_image_inspect(string $bytes): ?array
{
    if ($bytes === '' || strlen($bytes) > REMOTE_IMAGE_MAX_BYTES) {
        return null;
    }
    $info = @getimagesizefromstring($bytes);
    if (!$info) {
        return null;
    }
    $types = [
        IMAGETYPE_JPEG => ['jpg', 'image/jpeg'],
        IMAGETYPE_PNG => ['png', 'image/png'],
        IMAGETYPE_GIF => ['gif', 'image/gif'],
        IMAGETYPE_WEBP => ['webp', 'image/webp'],
    ];
    if (!isset($types[$info[2]]) || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 60000000) {
        return null;
    }
    return [
        'error' => '',
        'bytes' => $bytes,
        'ext' => $types[$info[2]][0],
        'mime' => $types[$info[2]][1],
        'width' => (int) $info[0],
        'height' => (int) $info[1],
    ];
}

function remote_image_download(string $url, string $ua = REMOTE_IMAGE_UA_BROWSER, int $minSide = 1): ?array
{
    if ($url === '') {
        return null;
    }
    $res = remote_image_fetch($url, $ua);
    if ($res['error'] !== '') {
        return null;
    }
    $img = remote_image_inspect($res['body']);
    if (!$img || min($img['width'], $img['height']) < $minSide) {
        return null;
    }
    $img['source'] = $res['url'];
    return $img;
}

/** Meta CDN transform string, e.g. "c288.0.864.864a_dst-jpg_e35_s640x640". */
function remote_image_meta_transform(string $url): string
{
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if (!remote_image_host_is($host, ['fbcdn.net', 'cdninstagram.com'])) {
        return '';
    }
    parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
    $parts = [];
    foreach (['stp', 'cstp', 'ctp'] as $key) {
        if (isset($q[$key]) && is_string($q[$key])) {
            $parts[] = $q[$key];
        }
    }
    return implode('_', $parts);
}

/** True when Instagram/Facebook cut this copy of the photo (often to a square). */
function remote_image_is_cropped(string $url): bool
{
    return (bool) preg_match('/(?:^|_)c\d+(?:\.\d+){3}[a-z]?(?:_|$)/i', remote_image_meta_transform($url));
}

/** Find uncropped copies of the same Meta photo elsewhere in the page, best size first. */
function remote_image_uncropped_variants(string $url, string $html): array
{
    $file = basename((string) parse_url($url, PHP_URL_PATH));
    if (!preg_match('/^[A-Za-z0-9_.-]{8,}$/', $file) || strpos($html, $file) === false) {
        return [];
    }
    $pattern = '#https:(?:\\\\*/){2}[a-z0-9.-]+(?:(?:\\\\*/)+[A-Za-z0-9_.-]+)*(?:\\\\*/)+' . preg_quote($file, '#') . '\?((?:[^"\'\s<>\\\\,]|\\\\+u00[0-9a-fA-F]{2})+)#';
    if (!preg_match_all($pattern, $html, $m)) {
        return [];
    }
    $found = [];
    foreach (array_unique($m[0]) as $raw) {
        $candidate = preg_replace_callback('/\\\\+u00([0-9a-fA-F]{2})/', static function ($x) {
            return chr(hexdec($x[1]));
        }, $raw);
        $candidate = html_entity_decode(str_replace('\\', '', $candidate), ENT_QUOTES, 'UTF-8');
        $u = remote_image_parse_url($candidate);
        if (!$u || !remote_image_host_is($u['host'], ['fbcdn.net', 'cdninstagram.com']) || remote_image_is_cropped($u['url'])) {
            continue;
        }
        $transform = remote_image_meta_transform($u['url']);
        if (preg_match('/(?:^|_)[sp](\d+)x(\d+)(?:_|$)/', $transform, $s)) {
            $size = max((int) $s[1], (int) $s[2]);
            if ($size < 480) {
                continue;
            }
        } else {
            $size = 1200; // Original upload: used when no copy near 1080px exists.
        }
        $found[$u['url']] = abs($size - 1080);
    }
    asort($found);
    return array_slice(array_keys($found), 0, 2);
}

/** Download a Meta preview image, preferring the full uncropped photo when the page has one. */
function remote_image_download_full(string $url, string $html, string $ua, int $minSide = 100): ?array
{
    if (remote_image_is_cropped($url)) {
        foreach (remote_image_uncropped_variants($url, $html) as $variant) {
            if ($img = remote_image_download($variant, $ua, $minSide)) {
                return $img;
            }
        }
    }
    return remote_image_download($url, $ua, $minSide);
}

function remote_image_attrs(string $tag): array
{
    $attrs = [];
    if (preg_match_all('/([a-zA-Z_:-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/', $tag, $m, PREG_SET_ORDER)) {
        foreach ($m as $a) {
            $value = ($a[2] ?? '') !== '' ? $a[2] : ((($a[3] ?? '') !== '') ? $a[3] : ($a[4] ?? ''));
            $attrs[strtolower($a[1])] = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
    return $attrs;
}

function remote_image_meta(string $html): array
{
    $meta = [];
    if (preg_match_all('/<meta\b[^>]*>/i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            $a = remote_image_attrs($tag);
            $key = strtolower($a['property'] ?? $a['name'] ?? $a['itemprop'] ?? '');
            if ($key !== '' && isset($a['content']) && $a['content'] !== '' && !isset($meta[$key])) {
                $meta[$key] = $a['content'];
            }
        }
    }
    if (preg_match_all('/<link\b[^>]*>/i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            $a = remote_image_attrs($tag);
            if (strtolower($a['rel'] ?? '') === 'image_src' && !empty($a['href'])) {
                $meta['image_src'] = $a['href'];
                break;
            }
        }
    }
    return $meta;
}

function remote_image_meta_candidates(array $meta, string $base): array
{
    $out = [];
    foreach (['og:image:secure_url', 'og:image', 'og:image:url', 'twitter:image', 'twitter:image:src', 'image_src', 'image'] as $key) {
        if (!empty($meta[$key])) {
            $abs = remote_image_absolute($meta[$key], $base);
            if ($abs !== '') {
                $out[] = $abs;
            }
        }
    }
    return array_values(array_unique($out));
}

/** Clean up pasted input and unwrap common redirect / share wrappers. */
function remote_image_normalize(string $input): string
{
    $input = trim(str_replace('&amp;', '&', $input));
    if (preg_match('#https?://[^\s"<>]+#i', $input, $m)) {
        $url = $m[0];
    } elseif (str_starts_with($input, '//')) {
        $url = 'https:' . $input;
    } elseif (preg_match('#^[a-z0-9.-]+\.[a-z]{2,}(/\S*)?$#i', $input)) {
        $url = 'https://' . $input;
    } else {
        return '';
    }

    for ($i = 0; $i < 2; $i++) {
        $u = remote_image_parse_url($url);
        if (!$u) {
            return $url;
        }
        parse_str($u['query'], $q);
        $q = array_filter($q, 'is_string');
        $host = $u['host'];
        $next = '';
        if (preg_match('/(^|\.)google\.[a-z.]{2,6}$/', $host) && $u['path'] === '/imgres' && !empty($q['imgurl'])) {
            $next = $q['imgurl'];
        } elseif (in_array($host, ['l.facebook.com', 'lm.facebook.com', 'l.instagram.com'], true) && !empty($q['u'])) {
            $next = $q['u'];
        } elseif (remote_image_host_is($host, ['facebook.com']) && preg_match('#^/login#', $u['path']) && !empty($q['next'])) {
            $next = $q['next'];
        } elseif ($host === 'drive.google.com') {
            $id = preg_match('#^/file/d/([A-Za-z0-9_-]+)#', $u['path'], $m) ? $m[1] : ($q['id'] ?? '');
            if (preg_match('/^[A-Za-z0-9_-]{10,}$/', $id)) {
                return 'https://drive.google.com/thumbnail?id=' . $id . '&sz=w1600';
            }
        } elseif (remote_image_host_is($host, ['dropbox.com'])) {
            $q['raw'] = '1';
            unset($q['dl']);
            return 'https://' . $host . $u['path'] . '?' . http_build_query($q);
        }
        if ($next === '') {
            break;
        }
        $url = $next;
    }
    return $url;
}

function remote_image_instagram_code(string $path): string
{
    if (preg_match('#^/(?:(?!share/)[A-Za-z0-9._]+/)?(?:p|reel|reels|tv)/([A-Za-z0-9_-]{5,})#', $path, $m)) {
        return $m[1];
    }
    return '';
}

function remote_image_from_instagram(array $u): array
{
    $code = remote_image_instagram_code($u['path']);
    if ($code === '' && str_starts_with($u['path'], '/share/')) {
        $res = remote_image_fetch($u['url'], REMOTE_IMAGE_UA_FACEBOOK);
        if ($res['error'] === '') {
            $code = remote_image_instagram_code((string) parse_url($res['url'], PHP_URL_PATH));
            if ($code === '') {
                $meta = remote_image_meta($res['body']);
                $code = remote_image_instagram_code((string) parse_url($meta['og:url'] ?? '', PHP_URL_PATH));
            }
        }
        if ($code === '') {
            return remote_image_fail('Could not open this Instagram share link. Open the post and copy its link again. ' . REMOTE_IMAGE_FALLBACK_HINT);
        }
    }
    if ($code === '') {
        return remote_image_fail('This looks like an Instagram profile or story link. Please paste the link of a single Instagram post or reel (for example https://www.instagram.com/p/...).');
    }

    $base = 'https://www.instagram.com/p/' . $code . '/';

    // Instagram's link previews are often cut to a square, so a cropped copy is only the last resort.
    $cropped = null;
    $img = remote_image_download($base . 'media/?size=l', REMOTE_IMAGE_UA_FACEBOOK, 100);
    if ($img) {
        if (!remote_image_is_cropped($img['source'])) {
            return $img;
        }
        $cropped = $img;
    }

    $res = remote_image_fetch($base, REMOTE_IMAGE_UA_FACEBOOK);
    if ($res['error'] === '') {
        $meta = remote_image_meta($res['body']);
        if (remote_image_instagram_code((string) parse_url($meta['og:url'] ?? $res['url'], PHP_URL_PATH)) !== '') {
            foreach (remote_image_meta_candidates($meta, $res['url']) as $candidate) {
                if (strpos($candidate, 'rsrc.php') === false && ($img = remote_image_download_full($candidate, $res['body'], REMOTE_IMAGE_UA_FACEBOOK, 100))) {
                    if (!remote_image_is_cropped($img['source'])) {
                        return $img;
                    }
                    $cropped = $cropped ?: $img;
                    break;
                }
            }
        }
    }

    $res = remote_image_fetch($base . 'embed/', REMOTE_IMAGE_UA_PREVIEW);
    if ($res['error'] === '' && preg_match_all('/<img\b[^>]*>/i', $res['body'], $tags)) {
        foreach ($tags[0] as $tag) {
            $a = remote_image_attrs($tag);
            if (strpos($a['class'] ?? '', 'EmbeddedMediaImage') !== false && !empty($a['src'])) {
                // Prefer a web-sized copy; the embed's main src can be several thousand pixels wide.
                $choices = array_merge(remote_image_uncropped_variants($a['src'], $res['body']), [$a['src']]);
                foreach (array_unique($choices) as $choice) {
                    if ($img = remote_image_download($choice, REMOTE_IMAGE_UA_BROWSER, 100)) {
                        if (!remote_image_is_cropped($img['source'])) {
                            return $img;
                        }
                        $cropped = $cropped ?: $img;
                    }
                }
                break;
            }
        }
    }

    if ($cropped) {
        return $cropped;
    }
    return remote_image_fail('Could not get the photo from this Instagram link. Make sure the post is public. ' . REMOTE_IMAGE_FALLBACK_HINT);
}

/** True for Facebook home, profile, page and listing links (no single post). */
function remote_image_facebook_is_listing(string $path): bool
{
    $seg = array_values(array_filter(explode('/', strtolower($path)), 'strlen'));
    $n = count($seg);
    if ($n === 0) {
        return true;
    }
    if (in_array($seg[0], ['profile.php', 'people', 'pages', 'pg', 'home.php', 'login', 'login.php', 'hashtag', 'search'], true)) {
        return true;
    }
    if ($n === 1) {
        return !ctype_digit($seg[0]) && !in_array($seg[0], ['photo', 'photo.php', 'permalink.php', 'story.php', 'watch', 'video.php', 'media'], true);
    }
    if ($seg[0] === 'p' && $n === 2) {
        return true;
    }
    if ($seg[0] === 'groups') {
        return $n === 2 || ($n === 3 && !ctype_digit($seg[2]));
    }
    return $n === 2 && in_array($seg[1], ['photos', 'photos_by', 'posts', 'videos', 'reels', 'about', 'reviews', 'events', 'albums', 'mentions'], true);
}

function remote_image_from_facebook(array $u): array
{
    $listingError = 'This looks like a Facebook profile or page link. Please open a single photo or post on Facebook and paste its link.';
    $isShort = $u['host'] === 'fb.watch' || $u['host'] === 'fb.me' || $u['host'] === 'on.fb.me';
    if (!$isShort && remote_image_facebook_is_listing($u['path'])) {
        return remote_image_fail($listingError);
    }

    $tail = $u['path'] . ($u['query'] !== '' ? '?' . $u['query'] : '');
    $www = $isShort ? $u['url'] : 'https://www.facebook.com' . $tail;
    $isPhoto = (bool) preg_match('#^/photo(\.php)?/?$#i', $u['path']) || stripos($u['path'], '/photos/') !== false;

    $attempts = $isPhoto
        ? [['https://m.facebook.com' . $tail, REMOTE_IMAGE_UA_PREVIEW], [$www, REMOTE_IMAGE_UA_PREVIEW], [$www, REMOTE_IMAGE_UA_FACEBOOK]]
        : [[$www, REMOTE_IMAGE_UA_FACEBOOK], [$www, REMOTE_IMAGE_UA_PREVIEW]];

    $canonical = $www;
    $cropped = null;
    foreach ($attempts as [$page, $ua]) {
        $res = remote_image_fetch($page, $ua);
        if ($res['error'] !== '') {
            continue;
        }
        $meta = remote_image_meta($res['body']);
        $final = remote_image_parse_url($meta['og:url'] ?? $res['url']);
        if ($final && remote_image_host_is($final['host'], ['facebook.com'])) {
            if (preg_match('#^/login#i', $final['path'])) {
                continue;
            }
            if (remote_image_facebook_is_listing($final['path'])) {
                return remote_image_fail($listingError);
            }
            $canonical = 'https://www.facebook.com' . $final['path'] . ($final['query'] !== '' ? '?' . $final['query'] : '');
        }
        foreach (remote_image_meta_candidates($meta, $res['url']) as $candidate) {
            if (remote_image_is_meta_placeholder($candidate, $isPhoto)) {
                continue;
            }
            if ($img = remote_image_download_full($candidate, $res['body'], $ua, 100)) {
                if (!remote_image_is_cropped($img['source'])) {
                    return $img;
                }
                $cropped = $cropped ?: $img;
                break;
            }
        }
    }

    // Fallback: Facebook's public embed for the post.
    $res = remote_image_fetch('https://www.facebook.com/plugins/post.php?href=' . rawurlencode($canonical), REMOTE_IMAGE_UA_PREVIEW);
    if ($res['error'] === '' && preg_match_all('/<img\b[^>]*>/i', $res['body'], $tags)) {
        foreach ($tags[0] as $tag) {
            $src = remote_image_attrs($tag)['src'] ?? '';
            $host = strtolower((string) parse_url($src, PHP_URL_HOST));
            if (remote_image_host_is($host, ['fbcdn.net']) && !remote_image_is_meta_placeholder($src, false)) {
                if ($img = remote_image_download_full($src, $res['body'], REMOTE_IMAGE_UA_BROWSER, 150)) {
                    return remote_image_is_cropped($img['source']) && $cropped ? $cropped : $img;
                }
                break;
            }
        }
    }

    if ($cropped) {
        return $cropped;
    }
    return remote_image_fail('Could not get the photo from this Facebook link. Make sure the post is public and has a photo. ' . REMOTE_IMAGE_FALLBACK_HINT);
}

/** Logos and profile pictures that Meta returns when a post has no photo of its own. */
function remote_image_is_meta_placeholder(string $url, bool $allowAvatar): bool
{
    if (preg_match('#rsrc\.php|static\.[a-z.]*fbcdn\.net|static\.cdninstagram\.com|/images/logos/#i', $url)) {
        return true;
    }
    return !$allowAvatar && (bool) preg_match('#/v/t(?:39\.30808-1|1\.30497-1|1\.6435-1|51\.2885-19)/#', $url);
}

/** Copy an existing public image of this site when its local path is pasted. */
function remote_image_local_path(string $input): ?string
{
    $input = trim($input);
    $path = $input;
    if (preg_match('#^https?://#i', $input)) {
        $host = strtolower((string) parse_url($input, PHP_URL_HOST));
        $own = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        if (!in_array($host, ['localhost', '127.0.0.1'], true) || !in_array($own, ['localhost', '127.0.0.1'], true)) {
            return null;
        }
        $path = (string) parse_url($input, PHP_URL_PATH);
    } elseif (!preg_match('#^/?(?:hsf/)?(?:uploads|assets)/#', $input)) {
        return null;
    }

    $path = ltrim(rawurldecode($path), '/');
    $base = trim(BASE_URL, '/');
    if ($base !== '' && str_starts_with($path, $base . '/')) {
        $path = substr($path, strlen($base) + 1);
    } elseif (str_starts_with($path, 'hsf/')) {
        $path = substr($path, 4);
    }
    $allowed = '#^(?:assets/img|uploads/(?:gallery|programs|blog|team|partners|testimonials|editor|hero))/[A-Za-z0-9 _./-]+\.(?:jpe?g|png|webp|gif)$#i';
    if (!preg_match($allowed, $path) || strpos($path, '..') !== false) {
        return '';
    }
    $file = ROOT_PATH . '/' . $path;
    return is_file($file) ? $file : '';
}

function remote_image_resolve(string $input): array
{
    remote_image_deadline(30);
    if (function_exists('set_time_limit')) {
        @set_time_limit(60);
    }

    $local = remote_image_local_path($input);
    if ($local !== null) {
        $img = $local !== '' && filesize($local) <= REMOTE_IMAGE_MAX_BYTES ? remote_image_inspect((string) file_get_contents($local)) : null;
        return $img ?: remote_image_fail('That image was not found on this website. Please paste a full link starting with https://');
    }

    $u = remote_image_parse_url(remote_image_normalize($input));
    if (!$u) {
        return remote_image_fail('Please paste a valid link starting with https://');
    }

    if (remote_image_host_is($u['host'], ['instagram.com', 'instagr.am'])) {
        return remote_image_from_instagram($u);
    }
    if (remote_image_host_is($u['host'], ['facebook.com', 'fb.com', 'fb.watch', 'fb.me'])) {
        return remote_image_from_facebook($u);
    }

    $isLookaside = str_starts_with($u['host'], 'lookaside.');
    $res = remote_image_fetch($u['url'], $isLookaside ? REMOTE_IMAGE_UA_FACEBOOK : REMOTE_IMAGE_UA_BROWSER);
    if ($res['error'] === 'http' && in_array($res['status'], [400, 401, 403, 406, 429], true)) {
        $retry = remote_image_fetch($u['url'], REMOTE_IMAGE_UA_FACEBOOK);
        if ($retry['error'] === '') {
            $res = $retry;
        }
    }
    if ($res['error'] !== '') {
        switch ($res['error']) {
            case 'too_big':
                return remote_image_fail('This image is larger than 8MB. Please use a smaller image.');
            case 'timeout':
                return remote_image_fail('The link took too long to respond. Please try again.');
            case 'blocked':
            case 'invalid':
                return remote_image_fail('This link cannot be used. Please paste a public link starting with https://');
            case 'http':
                if (remote_image_host_is($u['host'], ['fbcdn.net', 'cdninstagram.com', 'fbsbx.com'])) {
                    return remote_image_fail('This Instagram/Facebook image link has expired or is incomplete. Paste the post link instead, or copy the image address again.');
                }
                return remote_image_fail('Could not open this link (error ' . (int) $res['status'] . '). Please check the link and try again.');
            default:
                return remote_image_fail('Could not reach this link. Please check the link and try again.');
        }
    }

    $img = remote_image_inspect($res['body']);
    if ($img) {
        return $img;
    }
    if (str_starts_with($res['type'], 'image/')) {
        return remote_image_fail('This image format is not supported. Please use a JPG, PNG, WEBP or GIF image.');
    }

    // A short link may have redirected to Instagram or Facebook.
    $final = remote_image_parse_url($res['url']);
    if ($final && remote_image_host_is($final['host'], ['instagram.com'])) {
        return remote_image_from_instagram($final);
    }
    if ($final && remote_image_host_is($final['host'], ['facebook.com'])) {
        return remote_image_from_facebook($final);
    }

    $candidates = remote_image_meta_candidates(remote_image_meta($res['body']), $res['url']);
    foreach (array_slice($candidates, 0, 2) as $candidate) {
        if ($img = remote_image_download($candidate, REMOTE_IMAGE_UA_BROWSER, 100)) {
            return $img;
        }
    }

    return remote_image_fail('No photo was found at this link. ' . REMOTE_IMAGE_FALLBACK_HINT);
}

/** Short-lived cache so saving right after a preview reuses the same image. */
function remote_image_cache_file(string $input): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . '/hsf-img-' . hash('sha256', admin_csrf_token() . '|' . trim($input)) . '.tmp';
}

function remote_image_get(string $input): array
{
    $cache = remote_image_cache_file($input);
    if (is_file($cache) && filemtime($cache) > time() - 900) {
        $img = remote_image_inspect((string) @file_get_contents($cache));
        if ($img) {
            return $img;
        }
    }
    $img = remote_image_resolve($input);
    if ($img['error'] === '') {
        foreach (glob(rtrim(sys_get_temp_dir(), '/\\') . '/hsf-img-*.tmp') ?: [] as $old) {
            if (@filemtime($old) < time() - 900) {
                @unlink($old);
            }
        }
        @file_put_contents($cache, $img['bytes'], LOCK_EX);
    }
    return $img;
}

/** @return array{path: string, error: string} */
function remote_image_save(string $input, string $folder, string $prefix): array
{
    $img = remote_image_get($input);
    if ($img['error'] !== '') {
        return ['path' => '', 'error' => $img['error']];
    }
    $dir = ROOT_PATH . '/uploads/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['path' => '', 'error' => 'Could not save the photo on the server.'];
    }
    $name = $prefix . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $img['ext'];
    if (@file_put_contents($dir . '/' . $name, $img['bytes']) !== strlen($img['bytes'])) {
        @unlink($dir . '/' . $name);
        return ['path' => '', 'error' => 'Could not save the photo on the server.'];
    }
    $saved = $dir . '/' . $name;
    if (!is_file($saved) || filesize($saved) !== strlen($img['bytes']) || !@getimagesize($saved)) {
        @unlink($saved);
        return ['path' => '', 'error' => 'Could not save the photo on the server.'];
    }
    $publicPath = url('uploads/' . $folder . '/' . $name);
    if (function_exists('media_store_bytes')) {
        media_store_bytes('uploads/' . $folder . '/' . $name, $img['bytes'], $input);
    }
    @unlink(remote_image_cache_file($input));
    return ['path' => $publicPath, 'error' => ''];
}
