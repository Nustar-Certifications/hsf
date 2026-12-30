<?php

/**
 * Blog schema, admin save helpers, and small content utilities.
 */

function ensure_posts_blog_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    ensure_trash_schema();
    if (!db_table_exists('posts')) {
        return;
    }

    $columns = [
        'image_alt' => 'VARCHAR(255) DEFAULT NULL AFTER image',
        'meta_title' => 'VARCHAR(255) DEFAULT NULL AFTER author',
        'meta_description' => 'TEXT DEFAULT NULL AFTER meta_title',
        'meta_keywords' => 'VARCHAR(500) DEFAULT NULL AFTER meta_description',
        'published_at' => 'DATETIME DEFAULT NULL AFTER status',
    ];

    foreach ($columns as $column => $definition) {
        if (db_table_exists('posts') && !db_has_column('posts', $column)) {
            db()->exec("ALTER TABLE posts ADD COLUMN $column $definition");
        }
    }

    $ready = true;
}

function post_resolve_slug(string $slugInput, string $title, ?int $excludeId = null): string
{
    $base = trim($slugInput) !== '' ? slugify($slugInput) : slugify($title);
    $slug = $base;
    $i = 1;
    while (true) {
        $sql = 'SELECT id FROM posts WHERE slug = ? AND deleted_at IS NULL';
        $params = [$slug];
        if ($excludeId) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

function post_auto_excerpt(string $content, int $len = 160): string
{
    $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($content)) ?? '');
    if ($plain === '') {
        return '';
    }
    if ((function_exists('mb_strlen') ? mb_strlen($plain) : strlen($plain)) <= $len) {
        return $plain;
    }
    return (function_exists('mb_substr') ? mb_substr($plain, 0, $len) : substr($plain, 0, $len)) . '…';
}

function post_fill_img_alts(string $html, string $fallbackTitle): string
{
    if ($html === '' || stripos($html, '<img') === false) {
        return $html;
    }
    $fallback = image_alt_from_text($fallbackTitle, SITE_NAME);
    return preg_replace_callback('/<img\b[^>]*>/i', static function (array $match) use ($fallback) {
        $tag = $match[0];
        if (preg_match('/\salt\s*=\s*(["\'])(.*?)\1/i', $tag, $altMatch)) {
            $alt = trim($altMatch[2]);
            $looksFile = $alt === '' || preg_match('/\.(jpe?g|png|gif|webp|svg)$/i', $alt) || str_contains($alt, '/');
            if (!$looksFile) {
                return $tag;
            }
        }
        if (preg_match('/\salt\s*=/i', $tag)) {
            return preg_replace('/\salt\s*=\s*(["\']).*?\1/i', ' alt="' . htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') . '"', $tag) ?? $tag;
        }
        return rtrim(substr($tag, 0, -1)) . ' alt="' . htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') . '">';
    }, $html) ?? $html;
}

function post_upload_featured_image(?array $file, string $currentImage = ''): array
{
    if (!$file || empty($file['name'])) {
        return ['path' => $currentImage, 'error' => ''];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['path' => $currentImage, 'error' => 'Featured image upload failed.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true) || $file['size'] > 4 * 1024 * 1024) {
        return ['path' => $currentImage, 'error' => 'Use JPG, PNG or WEBP under 4MB for the featured image.'];
    }

    $dir = ROOT_PATH . '/uploads/blog';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['path' => $currentImage, 'error' => 'Could not save featured image.'];
    }

    $name = 'post-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['path' => $currentImage, 'error' => 'Could not save featured image.'];
    }

    if ($currentImage !== '') {
        delete_local_upload($currentImage);
    }

    return ['path' => url('uploads/blog/' . $name), 'error' => ''];
}

function post_published_datetime(array $row): ?string
{
    $published = trim((string) ($row['published_at'] ?? ''));
    if ($published !== '' && $published !== '0000-00-00 00:00:00') {
        return $published;
    }
    $created = trim((string) ($row['created_at'] ?? ''));
    return $created !== '' ? $created : null;
}

function post_collect_from_request(?array $editRow = null): array
{
    $title = trim($_POST['title'] ?? '');
    $slugInput = trim($_POST['slug'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $excerptRaw = sanitize_html(trim($_POST['excerpt'] ?? ''));
    if (html_is_empty($excerptRaw)) {
        $excerptRaw = '';
    }
    $content = sanitize_html(trim($_POST['content'] ?? ''));
    $imageAlt = trim($_POST['image_alt'] ?? '');
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDescription = trim($_POST['meta_description'] ?? '');
    $metaKeywords = trim($_POST['meta_keywords'] ?? '');
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $image = $editRow['image'] ?? '';

    if (isset($_POST['SaveDraft']) || isset($_POST['UpdtDraft'])) {
        $status = 'draft';
    } elseif (isset($_POST['Publish']) || isset($_POST['UpdtPublish'])) {
        $status = 'published';
    }

    if (trim($_POST['image_url'] ?? '') !== '') {
        $newUrl = trim($_POST['image_url']);
        if ($newUrl !== $image) {
            delete_local_upload($image);
            $image = $newUrl;
        }
    } else {
        $upload = post_upload_featured_image($_FILES['image'] ?? null, $image);
        if ($upload['error'] !== '') {
            return ['error' => $upload['error']];
        }
        $image = $upload['path'];
    }

    if ($title === '') {
        return ['error' => 'Blog title is required.'];
    }
    if (html_is_empty($content)) {
        return ['error' => 'Blog content is required.'];
    }

    $excludeId = $editRow ? (int) $editRow['id'] : null;
    $slug = post_resolve_slug($slugInput, $title, $excludeId);

    if ($imageAlt === '') {
        $imageAlt = image_alt_from_text($title, SITE_NAME);
    }
    $content = post_fill_img_alts($content, $title);

    $excerpt = $excerptRaw !== '' ? $excerptRaw : post_auto_excerpt($content);
    if ($metaTitle === '') {
        $metaTitle = $title;
    }
    if ($metaDescription === '') {
        $metaDescription = post_auto_excerpt($content, 155);
    }

    $publishedAt = null;
    if ($status === 'published') {
        $existing = $editRow['published_at'] ?? null;
        if ($existing && $existing !== '0000-00-00 00:00:00') {
            $publishedAt = $existing;
        } else {
            $publishedAt = date('Y-m-d H:i:s');
        }
    }

    return [
        'title' => $title,
        'slug' => $slug,
        'excerpt' => $excerpt,
        'content' => $content,
        'image' => $image,
        'image_alt' => $imageAlt,
        'author' => $author !== '' ? $author : null,
        'meta_title' => $metaTitle,
        'meta_description' => $metaDescription,
        'meta_keywords' => $metaKeywords,
        'status' => $status,
        'published_at' => $publishedAt,
    ];
}

function post_form_from_row(?array $row = null): array
{
    return [
        'title' => $row['title'] ?? '',
        'slug' => $row['slug'] ?? '',
        'excerpt' => $row['excerpt'] ?? '',
        'content' => $row['content'] ?? '',
        'image' => $row['image'] ?? '',
        'image_alt' => $row['image_alt'] ?? '',
        'author' => $row['author'] ?? '',
        'meta_title' => $row['meta_title'] ?? '',
        'meta_description' => $row['meta_description'] ?? '',
        'meta_keywords' => $row['meta_keywords'] ?? '',
        'status' => $row['status'] ?? 'draft',
    ];
}

function post_save_row(array $data, ?int $id = null): int
{
    if ($id) {
        $stmt = db()->prepare(
            'UPDATE posts SET title=?, slug=?, excerpt=?, content=?, image=?, image_alt=?, author=?, meta_title=?, meta_description=?, meta_keywords=?, status=?, published_at=? WHERE id=?'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['excerpt'],
            $data['content'],
            $data['image'] !== '' ? $data['image'] : null,
            $data['image_alt'],
            $data['author'],
            $data['meta_title'],
            $data['meta_description'],
            $data['meta_keywords'] !== '' ? $data['meta_keywords'] : null,
            $data['status'],
            $data['published_at'],
            $id,
        ]);
        return $id;
    }

    $stmt = db()->prepare(
        'INSERT INTO posts (title, slug, excerpt, content, image, image_alt, author, meta_title, meta_description, meta_keywords, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['title'],
        $data['slug'],
        $data['excerpt'],
        $data['content'],
        $data['image'] !== '' ? $data['image'] : null,
        $data['image_alt'],
        $data['author'],
        $data['meta_title'],
        $data['meta_description'],
        $data['meta_keywords'] !== '' ? $data['meta_keywords'] : null,
        $data['status'],
        $data['published_at'],
    ]);
    return (int) db()->lastInsertId();
}

function recent_published_posts(int $limit = 5, ?int $excludeId = null): array
{
    ensure_posts_schema();
    $sql = "SELECT * FROM posts WHERE status = 'published' AND deleted_at IS NULL";
    $params = [];
    if ($excludeId) {
        $sql .= ' AND id != ?';
        $params[] = $excludeId;
    }
    $sql .= ' ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT ' . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function post_featured_alt(array $post): string
{
    $alt = trim((string) ($post['image_alt'] ?? ''));
    return $alt !== '' ? $alt : image_alt_for_page('blog', $post['title']);
}

function post_author_initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return 'HS';
    }
    $parts = preg_split('/\s+/u', $name) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $letters .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($part, 0, 1)) : strtoupper($part[0]);
        if (strlen($letters) >= 2) {
            break;
        }
    }
    return $letters !== '' ? $letters : 'HS';
}

function post_author_profile(array $post): array
{
    $name = post_author($post);
    $customAuthor = trim((string) ($post['author'] ?? ''));
    $bio = $customAuthor !== ''
        ? $customAuthor . ' shares stories and updates from Humara Shikshalya programmes — education, dignity and opportunity for every child we serve.'
        : 'Updates from Humara Shikshalya Foundation (Regd.), a Section 8 NGO in Delhi working through free education, child support and community care.';
    $role = $customAuthor !== '' ? 'Contributor' : 'Humara Shikshalya Foundation';

    return [
        'name' => $name,
        'role' => $role,
        'bio' => $bio,
        'initials' => post_author_initials($name),
        'image' => url('assets/img/logo.png'),
    ];
}

function blog_share_channels(string $pageUrl, string $title): array
{
    $icon = static function (string $path): string {
        return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $path . '"/></svg>';
    };

    $waText = $title . ' ' . $pageUrl;

    return [
        [
            'name' => 'Share on Facebook',
            'slug' => 'facebook',
            'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($pageUrl),
            'icon' => $icon('M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5.02 3.66 9.18 8.44 9.94v-7.03H7.9v-2.91h2.54V9.84c0-2.51 1.49-3.9 3.77-3.9 1.09 0 2.24.2 2.24.2v2.48h-1.26c-1.24 0-1.63.78-1.63 1.57v1.89h2.78l-.44 2.91h-2.34V22C18.34 21.24 22 17.08 22 12.06z'),
        ],
        [
            'name' => 'Share on X',
            'slug' => 'twitter',
            'url' => 'https://twitter.com/intent/tweet?url=' . rawurlencode($pageUrl) . '&text=' . rawurlencode($title),
            'icon' => $icon('M18.24 2H21.5l-7.5 8.57L22.5 22h-6.56l-5.14-6.72L5.2 22H1.94l8.02-9.16L1.5 2h6.72l4.64 6.16L18.24 2zm-1.15 18h1.8L7.01 3.89H5.08L17.09 20z'),
        ],
        [
            'name' => 'Share on LinkedIn',
            'slug' => 'linkedin',
            'url' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($pageUrl),
            'icon' => $icon('M6.94 8.5H3.56V20h3.38V8.5zM5.25 3.5A1.96 1.96 0 1 0 5.24 7.4 1.96 1.96 0 0 0 5.25 3.5zM20.44 20h-3.37v-5.6c0-1.34-.03-3.06-1.87-3.06-1.87 0-2.16 1.46-2.16 2.96V20h-3.37V8.5h3.24v1.57h.05c.45-.85 1.54-1.75 3.17-1.75 3.39 0 4.02 2.23 4.02 5.13V20z'),
        ],
        [
            'name' => 'Share on WhatsApp',
            'slug' => 'whatsapp',
            'url' => 'https://api.whatsapp.com/send?text=' . rawurlencode($waText),
            'icon' => $icon('M12.04 2a9.94 9.94 0 0 0-8.58 15.05L2 22l5.08-1.33A9.94 9.94 0 1 0 12.04 2zm5.74 14.12c-.24.67-1.38 1.23-1.9 1.31-.49.07-1.12.1-1.8-.11a12.3 12.3 0 0 1-1.65-.61c-2.9-1.25-4.78-4.16-4.93-4.34-.14-.18-1.16-1.54-1.16-2.94s.73-2.1.99-2.39c.24-.28.52-.35.7-.35h.5c.16 0 .37-.06.58.45.24.53.79 1.95.86 2.09.07.14.11.3.02.49-.1.18-.14.3-.27.47-.14.16-.29.36-.41.49-.13.13-.27.28-.12.55.16.27.71 1.17 1.52 1.9 1.04.94 1.92 1.23 2.2 1.36.27.14.43.12.59-.07.16-.19.68-.8.87-1.07.18-.28.36-.23.61-.14.26.09 1.62.76 1.9.9.27.13.46.2.53.32.07.11.07.67-.16 1.34z'),
        ],
        [
            'name' => 'Share by email',
            'slug' => 'email',
            'url' => 'mailto:?subject=' . rawurlencode($title) . '&body=' . rawurlencode($pageUrl),
            'icon' => $icon('M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z'),
        ],
    ];
}

function render_post_breadcrumb(array $post): void
{
    ?>
    <nav class="post-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= route('/') ?>">Home</a>
        <span aria-hidden="true">/</span>
        <a href="<?= url('blog.php') ?>">Blog</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page"><?= e($post['title']) ?></span>
    </nav>
    <?php
}

function render_blog_share(string $pageUrl, string $title): void
{
    ?>
    <div class="post-share">
        <h2 class="post-share-title">Share this story</h2>
        <nav class="social-links social-blog-share" aria-label="Share this story">
            <?php foreach (blog_share_channels($pageUrl, $title) as $channel): ?>
                <a
                    class="social-btn <?= e($channel['slug']) ?>"
                    href="<?= e($channel['url']) ?>"
                    <?php if ($channel['slug'] !== 'email'): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>
                    aria-label="<?= e($channel['name']) ?>"
                    title="<?= e($channel['name']) ?>"
                ><?= $channel['icon'] ?></a>
            <?php endforeach; ?>
            <button type="button" class="social-btn copy-link" data-share-url="<?= e($pageUrl) ?>" aria-label="Copy link" title="Copy link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 18H8V7h11v16z"/></svg>
            </button>
        </nav>
        <p class="post-share-hint" id="post-share-hint" role="status" aria-live="polite"></p>
    </div>
    <?php
}

function render_post_author_card(array $post): void
{
    $author = post_author_profile($post);
    ?>
    <section class="post-author-card" id="author" aria-labelledby="post-author-heading">
        <div class="post-author-avatar" aria-hidden="true">
            <span class="post-author-initials"><?= e($author['initials']) ?></span>
        </div>
        <div class="post-author-body">
            <p class="post-author-eyebrow"><?= e($author['role']) ?></p>
            <h2 class="post-author-name" id="post-author-heading"><?= e($author['name']) ?></h2>
            <p class="post-author-bio"><?= e($author['bio']) ?></p>
            <a class="text-link" href="<?= url('blog.php') ?>">More stories from our blog →</a>
        </div>
    </section>
    <?php
}

function render_blog_recent_widget(array $posts): void
{
    if (!$posts) {
        return;
    }
    ?>
    <div class="post-widget">
        <h2 class="post-widget-title">Recent stories</h2>
        <ul class="post-widget-recent">
            <?php foreach ($posts as $item): ?>
                <li>
                    <a class="post-widget-recent-link" href="<?= blog_post_url($item['slug']) ?>">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= e(public_url($item['image'])) ?>" alt="<?= e(post_featured_alt($item)) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="post-widget-recent-fallback" aria-hidden="true"></span>
                        <?php endif; ?>
                        <span class="post-widget-recent-text">
                            <strong><?= e($item['title']) ?></strong>
                            <time datetime="<?= e(date('c', strtotime(post_published_datetime($item) ?? $item['created_at']))) ?>"><?= format_date(post_published_datetime($item) ?? $item['created_at']) ?></time>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}