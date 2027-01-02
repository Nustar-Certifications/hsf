<?php
/**
 * Keep a database copy of uploaded photos so they can be restored if the file
 * on disk is later missing (for example after a site re-upload).
 */

const MEDIA_STORE_CHUNK_BYTES = 240000;

function ensure_media_store(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;

    try {
        db()->exec("CREATE TABLE IF NOT EXISTS media_files (
            path VARCHAR(190) NOT NULL PRIMARY KEY,
            mime VARCHAR(80) NOT NULL,
            source_url VARCHAR(1000) DEFAULT NULL,
            byte_size INT UNSIGNED NOT NULL DEFAULT 0,
            chunk_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        db()->exec("CREATE TABLE IF NOT EXISTS media_chunks (
            path VARCHAR(190) NOT NULL,
            chunk_index SMALLINT UNSIGNED NOT NULL,
            data MEDIUMBLOB NOT NULL,
            PRIMARY KEY (path, chunk_index)
        ) ENGINE=InnoDB");
    } catch (Throwable $e) {
        // The public site should still load if the backup tables cannot be created.
    }
}

function media_rel_path(?string $src): ?string
{
    $src = trim((string) $src);
    if ($src === '' || preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $src)) {
        return null;
    }

    $path = ltrim(rawurldecode((string) parse_url($src, PHP_URL_PATH)), '/');
    $base = trim(BASE_URL, '/');
    if ($base !== '' && str_starts_with($path, $base . '/')) {
        $path = substr($path, strlen($base) + 1);
    } elseif (str_starts_with($path, 'hsf/')) {
        $path = substr($path, 4);
    }

    if (!preg_match('#^uploads/(?:gallery|programs|blog|team|partners|testimonials|editor|hero)/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp|gif|svg)$#i', $path)) {
        return null;
    }
    if (strpos($path, '..') !== false) {
        return null;
    }
    return $path;
}

function media_abs_path(string $rel): string
{
    return ROOT_PATH . '/' . $rel;
}

function media_mime_for_path(string $rel, string $bytes = ''): string
{
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    $map = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
    ];
    if ($bytes !== '' && $ext !== 'svg') {
        $info = @getimagesizefromstring($bytes);
        if (!empty($info['mime'])) {
            return (string) $info['mime'];
        }
    }
    return $map[$ext] ?? 'application/octet-stream';
}

function media_store_bytes(string $rel, string $bytes, string $sourceUrl = ''): bool
{
    if ($rel === '' || $bytes === '') {
        return false;
    }
    ensure_media_store();

    $mime = media_mime_for_path($rel, $bytes);
    $size = strlen($bytes);
    $chunks = str_split($bytes, MEDIA_STORE_CHUNK_BYTES);
    $count = count($chunks);
    $sourceUrl = trim($sourceUrl);
    if (strlen($sourceUrl) > 1000) {
        $sourceUrl = substr($sourceUrl, 0, 1000);
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM media_chunks WHERE path = ?')->execute([$rel]);
        $insert = $pdo->prepare('INSERT INTO media_chunks (path, chunk_index, data) VALUES (?, ?, ?)');
        foreach ($chunks as $index => $chunk) {
            $insert->bindValue(1, $rel, PDO::PARAM_STR);
            $insert->bindValue(2, $index, PDO::PARAM_INT);
            $insert->bindValue(3, $chunk, PDO::PARAM_STR);
            $insert->execute();
        }
        $save = $pdo->prepare('INSERT INTO media_files (path, mime, source_url, byte_size, chunk_count)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE mime = VALUES(mime), source_url = IF(VALUES(source_url) IS NULL OR VALUES(source_url) = "", source_url, VALUES(source_url)), byte_size = VALUES(byte_size), chunk_count = VALUES(chunk_count)');
        $save->execute([$rel, $mime, $sourceUrl !== '' ? $sourceUrl : null, $size, $count]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        return false;
    }
}

function media_store_file(?string $publicUrl, string $sourceUrl = ''): bool
{
    $rel = media_rel_path($publicUrl);
    if (!$rel) {
        return false;
    }
    $file = media_abs_path($rel);
    if (!is_file($file) || filesize($file) < 1) {
        return false;
    }
    $bytes = (string) file_get_contents($file);
    return $bytes !== '' && media_store_bytes($rel, $bytes, $sourceUrl);
}

function media_read_bytes(string $rel): ?array
{
    ensure_media_store();
    try {
        $stmt = db()->prepare('SELECT mime, source_url, byte_size, chunk_count FROM media_files WHERE path = ?');
        $stmt->execute([$rel]);
        $meta = $stmt->fetch();
        if (!$meta || (int) $meta['chunk_count'] < 1) {
            return $meta ? ['bytes' => '', 'mime' => (string) $meta['mime'], 'source_url' => (string) ($meta['source_url'] ?? '')] : null;
        }
        $chunks = db()->prepare('SELECT data FROM media_chunks WHERE path = ? ORDER BY chunk_index ASC');
        $chunks->execute([$rel]);
        $bytes = '';
        foreach ($chunks->fetchAll(PDO::FETCH_COLUMN) as $chunk) {
            $bytes .= $chunk;
        }
        if ($bytes === '' || ((int) $meta['byte_size'] > 0 && strlen($bytes) !== (int) $meta['byte_size'])) {
            return ['bytes' => '', 'mime' => (string) $meta['mime'], 'source_url' => (string) ($meta['source_url'] ?? '')];
        }
        return [
            'bytes' => $bytes,
            'mime' => (string) $meta['mime'],
            'source_url' => (string) ($meta['source_url'] ?? ''),
        ];
    } catch (Throwable $e) {
        return null;
    }
}

function media_write_file(string $rel, string $bytes): bool
{
    $file = media_abs_path($rel);
    $dir = dirname($file);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    return @file_put_contents($file, $bytes, LOCK_EX) === strlen($bytes);
}

function media_reimport(string $rel, string $sourceUrl): bool
{
    $sourceUrl = trim($sourceUrl);
    if ($sourceUrl === '' || !preg_match('#^https?://#i', $sourceUrl)) {
        return false;
    }
    if (!function_exists('remote_image_resolve')) {
        $remote = ROOT_PATH . '/includes/remote_image.php';
        if (!is_file($remote)) {
            return false;
        }
        require_once $remote;
    }
    $img = remote_image_resolve($sourceUrl);
    if (($img['error'] ?? '') !== '' || empty($img['bytes'])) {
        return false;
    }
    if (!media_write_file($rel, $img['bytes'])) {
        return false;
    }
    media_store_bytes($rel, $img['bytes'], $sourceUrl);
    return true;
}

function media_restore_file(?string $publicUrl, string $sourceUrl = ''): bool
{
    $rel = media_rel_path($publicUrl);
    if (!$rel) {
        return false;
    }
    $file = media_abs_path($rel);
    if (is_file($file) && filesize($file) > 0) {
        return true;
    }

    $stored = media_read_bytes($rel);
    if ($stored && $stored['bytes'] !== '') {
        @media_write_file($rel, $stored['bytes']);
        return true;
    }

    $reimportSource = trim($sourceUrl);
    if ($reimportSource === '' && $stored) {
        $reimportSource = trim((string) ($stored['source_url'] ?? ''));
    }
    if ($reimportSource !== '') {
        return media_reimport($rel, $reimportSource);
    }

    return false;
}

/**
 * @return array{bytes: string, mime: string}|null
 */
function media_payload_for_rel(string $rel, string $sourceUrl = ''): ?array
{
    if ($rel === '' || strpos($rel, '..') !== false) {
        return null;
    }

    $file = media_abs_path($rel);
    if (is_file($file) && filesize($file) > 0) {
        $bytes = (string) file_get_contents($file);
        if ($bytes !== '') {
            return [
                'bytes' => $bytes,
                'mime' => media_mime_for_path($rel, $bytes),
            ];
        }
    }

    $stored = media_read_bytes($rel);
    if ($stored && $stored['bytes'] !== '') {
        @media_write_file($rel, $stored['bytes']);
        return [
            'bytes' => $stored['bytes'],
            'mime' => (string) $stored['mime'],
        ];
    }

    $reimportSource = trim($sourceUrl);
    if ($reimportSource === '' && $stored) {
        $reimportSource = trim((string) ($stored['source_url'] ?? ''));
    }
    if ($reimportSource !== '' && media_reimport($rel, $reimportSource)) {
        if (is_file($file) && filesize($file) > 0) {
            $bytes = (string) file_get_contents($file);
            if ($bytes !== '') {
                return [
                    'bytes' => $bytes,
                    'mime' => media_mime_for_path($rel, $bytes),
                ];
            }
        }
        $stored = media_read_bytes($rel);
        if ($stored && $stored['bytes'] !== '') {
            return [
                'bytes' => $stored['bytes'],
                'mime' => (string) $stored['mime'],
            ];
        }
    }

    return null;
}

/**
 * Public URL for a stored upload, or empty if the file cannot be served.
 * External URLs are returned unchanged.
 */
function media_public_src(string $stored, string $sourceUrl = ''): string
{
    $stored = trim($stored);
    if ($stored === '') {
        return '';
    }
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $stored)) {
        return $stored;
    }

    $public = public_url($stored);
    $sourceUrl = trim($sourceUrl);
    media_ensure($public, $sourceUrl);

    $rel = media_rel_path($public);
    if ($rel === null) {
        return $public;
    }

    $file = media_abs_path($rel);
    if (is_file($file) && filesize($file) > 0) {
        return $public;
    }
    if (media_payload_for_rel($rel, $sourceUrl)) {
        return $public;
    }

    return '';
}

function media_ensure(?string $publicUrl, string $sourceUrl = ''): void
{
    $rel = media_rel_path($publicUrl);
    if (!$rel) {
        return;
    }
    $file = media_abs_path($rel);
    $sourceUrl = trim($sourceUrl);
    if ($sourceUrl === '') {
        $stored = media_read_bytes($rel);
        if ($stored) {
            $sourceUrl = trim((string) ($stored['source_url'] ?? ''));
        }
    }

    if (is_file($file) && filesize($file) > 0) {
        $stored = media_read_bytes($rel);
        if (!$stored || $stored['bytes'] === '') {
            media_store_file($publicUrl, $sourceUrl);
        }
        return;
    }

    media_restore_file($publicUrl, $sourceUrl);
}

/** Save every on-disk upload under uploads/* into the database backup. */
function media_backfill_from_disk(): array
{
    $stats = ['stored' => 0, 'skipped' => 0, 'errors' => 0];
    $root = ROOT_PATH . '/uploads';
    if (!is_dir($root)) {
        return $stats;
    }

    $folders = ['gallery', 'programs', 'blog', 'team', 'partners', 'testimonials', 'editor', 'hero'];
    foreach ($folders as $folder) {
        $dir = $root . '/' . $folder;
        if (!is_dir($dir)) {
            continue;
        }
        foreach (scandir($dir) ?: [] as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $rel = 'uploads/' . $folder . '/' . $file;
            if (!preg_match('#^uploads/(?:gallery|programs|blog|team|partners|testimonials|editor|hero)/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp|gif|svg)$#i', $rel)) {
                continue;
            }
            $filePath = $dir . '/' . $file;
            if (!is_file($filePath) || filesize($filePath) < 1) {
                $stats['skipped']++;
                continue;
            }
            $public = url($rel);
            $stored = media_read_bytes($rel);
            if ($stored && $stored['bytes'] !== '') {
                $stats['skipped']++;
                continue;
            }
            if (media_store_file($public)) {
                $stats['stored']++;
            } else {
                $stats['errors']++;
            }
        }
    }

    return $stats;
}

/**
 * @param iterable<int, array<string, mixed>> $rows rows with image + optional image_source
 */
function media_repair_rows(iterable $rows): array
{
    $stats = ['restored' => 0, 'missing' => 0, 'external' => 0];
    foreach ($rows as $row) {
        $image = trim((string) ($row['image'] ?? ''));
        if ($image === '') {
            continue;
        }
        if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $image)) {
            $stats['external']++;
            continue;
        }
        $source = trim((string) ($row['image_source'] ?? ''));
        $rel = media_rel_path($image);
        if ($source === '' && $rel) {
            $stored = media_read_bytes($rel);
            if ($stored) {
                $source = trim((string) ($stored['source_url'] ?? ''));
            }
        }
        media_ensure($image, $source);
        if (!$rel) {
            continue;
        }
        if (media_payload_for_rel($rel, $source)) {
            $stats['restored']++;
        } else {
            $stats['missing']++;
        }
    }
    return $stats;
}

function media_delete(?string $publicUrl): void
{
    $rel = media_rel_path($publicUrl);
    if (!$rel) {
        return;
    }
    ensure_media_store();
    try {
        db()->prepare('DELETE FROM media_chunks WHERE path = ?')->execute([$rel]);
        db()->prepare('DELETE FROM media_files WHERE path = ?')->execute([$rel]);
    } catch (Throwable $e) {
        // Ignore backup cleanup errors after the file itself is gone.
    }
}

function media_serve_request(): void
{
    $uri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
    $rel = media_rel_path($uri);
    if (!$rel) {
        http_response_code(404);
        exit;
    }

    $payload = media_payload_for_rel($rel);
    if (!$payload || $payload['bytes'] === '') {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not found';
        exit;
    }

    header('Content-Type: ' . $payload['mime']);
    header('Content-Length: ' . strlen($payload['bytes']));
    header('Cache-Control: public, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    echo $payload['bytes'];
    exit;
}
