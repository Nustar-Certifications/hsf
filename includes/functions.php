<?php

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    return trim($text, '-') ?: 'post';
}

function unique_slug(string $title, ?int $ignoreId = null): string
{
    ensure_trash_schema();
    $base = slugify($title);
    $slug = $base;
    $i = 1;
    while (true) {
        $sql = 'SELECT id FROM posts WHERE slug = ?';
        $params = [$slug];
        if ($ignoreId) {
            $sql .= ' AND id != ?';
            $params[] = $ignoreId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

function published_posts(int $limit = 0): array
{
    ensure_trash_schema();
    $sql = "SELECT * FROM posts WHERE status = 'published' AND deleted_at IS NULL ORDER BY created_at DESC";
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return db()->query($sql)->fetchAll();
}

function find_post_by_slug(string $slug): ?array
{
    ensure_trash_schema();
    $stmt = db()->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'published' AND deleted_at IS NULL");
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function format_date(string $date): string
{
    return date('d M Y', strtotime($date));
}

function excerpt(string $text, int $len = 140): string
{
    $text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8'));
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    $length = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    if ($length <= $len) {
        return $text;
    }
    $cut = function_exists('mb_substr') ? mb_substr($text, 0, $len) : substr($text, 0, $len);
    return $cut . '...';
}

function image_alt_from_text(string $text, string $fallback = 'Humara Shikshalya'): string
{
    $text = trim(strip_tags(html_entity_decode($text, ENT_QUOTES, 'UTF-8')));
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    $text = trim($text);
    if ($text === '') {
        return $fallback;
    }
    return function_exists('mb_substr') ? mb_substr($text, 0, 140) : substr($text, 0, 140);
}

function image_alt_for_page(string $context, string $subject = ''): string
{
    $context = strtolower(trim($context));
    $subject = trim($subject);

    if ($subject === '') {
        return 'Humara Shikshalya';
    }

    $subject = image_alt_from_text($subject, 'Humara Shikshalya');

    if ($context === 'hero') {
        return 'Hero image of ' . $subject;
    }
    if ($context === 'blog') {
        return 'Blog image: ' . $subject;
    }
    if ($context === 'gallery') {
        return 'Gallery photo: ' . $subject;
    }
    if ($context === 'member') {
        return 'Member image: ' . $subject;
    }
    if ($context === 'team') {
        return 'Team member: ' . $subject;
    }

    return $subject;
}

function html_is_empty(string $html): bool
{
    $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
    $text = str_replace("\xC2\xA0", '', $text);
    return $text === '';
}

function sanitize_html(string $html): string
{
    $iframes = [];
    $html = preg_replace_callback('#<iframe\b[^>]*>.*?</iframe>#is', function ($match) use (&$iframes) {
        if (preg_match('/\ssrc\s*=\s*([\'"])(.*?)\1/i', $match[0], $src)
            && preg_match('#^(https?:)?//(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)/#i', $src[2])) {
            $key = '<!--SAFEIFRAME' . count($iframes) . '-->';
            $iframes[$key] = $match[0];
            return $key;
        }
        return '';
    }, $html) ?? $html;

    $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
    $allowed = '<p><br><h1><h2><h3><h4><h5><h6><strong><b><em><i><u><s><strike><sub><sup><blockquote><ul><ol><li><a><img><table><thead><tbody><tfoot><tr><th><td><caption><colgroup><col><hr><span><div><pre><code><figure><figcaption><video><source><audio><mark><small><abbr><cite><q><dl><dt><dd><font>';
    $html = strip_tags($html, $allowed);
    $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $html = preg_replace('/\s(href|src)\s*=\s*([\'"])\s*javascript:[^\'"]*\2/i', ' $1="#"', $html) ?? $html;

    return strtr($html, $iframes);
}

function default_gallery(): array
{
    return [
        ['src' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=900&q=80', 'alt' => 'Children learning together'],
        ['src' => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=900&q=80', 'alt' => 'Classroom session'],
        ['src' => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=900&q=80', 'alt' => 'Community support'],
        ['src' => 'https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&w=900&q=80', 'alt' => 'Students in class'],
        ['src' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=900&q=80', 'alt' => 'School activity'],
        ['src' => 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=900&q=80', 'alt' => 'Books and learning'],
        ['src' => 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&w=900&q=80', 'alt' => 'Happy students'],
        ['src' => 'https://images.unsplash.com/photo-1594608661623-df9d018a64b6?auto=format&fit=crop&w=900&q=80', 'alt' => 'Teaching moment'],
        ['src' => 'https://images.unsplash.com/photo-1588072432836-e10032774350?auto=format&fit=crop&w=900&q=80', 'alt' => 'Classroom desks'],
        ['src' => 'https://images.unsplash.com/photo-1472162072942-cd5147eb3902?auto=format&fit=crop&w=900&q=80', 'alt' => 'Children playing'],
        ['src' => 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&w=900&q=80', 'alt' => 'Workshop'],
        ['src' => 'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&w=900&q=80', 'alt' => 'Young learner'],
    ];
}

function ensure_gallery_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS gallery_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        image VARCHAR(255) NOT NULL,
        alt VARCHAR(180) DEFAULT NULL,
        status ENUM('draft','published') DEFAULT 'published',
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    $count = (int) db()->query('SELECT COUNT(*) FROM gallery_images')->fetchColumn();
    if ($count === 0) {
        $insert = db()->prepare('INSERT INTO gallery_images (image, alt, status, sort_order) VALUES (?, ?, ?, ?)');
        $order = 1;
        $dir = ROOT_PATH . '/assets/img/gallery';
        if (is_dir($dir)) {
            foreach (scandir($dir) as $file) {
                if (preg_match('/\.(jpe?g|png|webp|gif)$/i', $file)) {
                    $insert->execute([
                        url('assets/img/gallery/' . $file),
                        pathinfo($file, PATHINFO_FILENAME),
                        'published',
                        $order++,
                    ]);
                }
            }
        }
        if ((int) db()->query('SELECT COUNT(*) FROM gallery_images')->fetchColumn() === 0) {
            foreach (default_gallery() as $item) {
                $insert->execute([$item['src'], $item['alt'], 'published', $order++]);
            }
        }
    }

    ensure_trash_schema();
    $ready = true;
}

function gallery_images(int $limit = 0): array
{
    ensure_gallery_table();
    $sql = "SELECT * FROM gallery_images WHERE status = 'published' AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC";
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    $rows = db()->query($sql)->fetchAll();
    foreach ($rows as &$row) {
        $row['src'] = $row['image'];
        $row['alt'] = $row['alt'] ?: 'Gallery photo';
    }
    unset($row);
    return $rows;
}

function delete_local_upload(?string $url): void
{
    if (!$url) {
        return;
    }

    $candidates = [
        rtrim(url('uploads/'), '/') . '/',
        '/hsf/uploads/',
        '/uploads/',
    ];

    $matched = false;
    foreach ($candidates as $prefix) {
        if (strpos($url, $prefix) === 0) {
            $matched = true;
            break;
        }
    }
    if (!$matched) {
        return;
    }

    $pathPart = $url;
    if (preg_match('#^/hsf(/|$)#', $pathPart)) {
        $pathPart = substr($pathPart, strlen('/hsf')) ?: '/';
    }
    $rel = ltrim($pathPart, '/');
    $path = ROOT_PATH . '/' . $rel;
    if (is_file($path)) {
        unlink($path);
    }
}

function db_table_exists(string $table): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

function db_has_column(string $table, string $column): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function ensure_trash_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    foreach (['posts', 'testimonials', 'partners', 'gallery_images', 'contact_messages', 'member_applications', 'career_positions', 'career_applications', 'programs', 'team_members'] as $table) {
        if (!db_table_exists($table) || db_has_column($table, 'deleted_at')) {
            continue;
        }
        db()->exec("ALTER TABLE `$table` ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL, ADD INDEX idx_deleted_at (deleted_at)");
    }

    $ready = true;
}

function trashable_types(): array
{
    return [
        'post' => [
            'table' => 'posts',
            'label' => 'Story',
            'plural' => 'Stories',
            'ensure' => null,
            'image' => 'image',
        ],
        'testimonial' => [
            'table' => 'testimonials',
            'label' => 'Testimonial',
            'plural' => 'Testimonials',
            'ensure' => 'ensure_testimonials_table',
            'image' => 'image',
        ],
        'gallery' => [
            'table' => 'gallery_images',
            'label' => 'Photo',
            'plural' => 'Photos',
            'ensure' => 'ensure_gallery_table',
            'image' => 'image',
        ],
        'partner' => [
            'table' => 'partners',
            'label' => 'Partner',
            'plural' => 'Partners',
            'ensure' => 'ensure_partners_table',
            'image' => 'image',
        ],
        'message' => [
            'table' => 'contact_messages',
            'label' => 'Message',
            'plural' => 'Messages',
            'ensure' => 'ensure_contact_messages_table',
            'image' => null,
        ],
        'member' => [
            'table' => 'member_applications',
            'label' => 'Member',
            'plural' => 'Members',
            'ensure' => 'ensure_member_applications_table',
            'image' => null,
        ],
        'career' => [
            'table' => 'career_applications',
            'label' => 'Career application',
            'plural' => 'Career applications',
            'ensure' => 'ensure_career_applications_table',
            'image' => null,
        ],
        'career_position' => [
            'table' => 'career_positions',
            'label' => 'Career position',
            'plural' => 'Career positions',
            'ensure' => 'ensure_career_positions_table',
            'image' => null,
        ],
        'program' => [
            'table' => 'programs',
            'label' => 'Program',
            'plural' => 'Programs',
            'ensure' => 'ensure_programs_table',
            'image' => 'image',
        ],
        'team' => [
            'table' => 'team_members',
            'label' => 'Team member',
            'plural' => 'Team members',
            'ensure' => 'ensure_team_members_table',
            'image' => 'image',
        ],
    ];
}

function trash_type_meta(string $type): ?array
{
    return trashable_types()[$type] ?? null;
}

function trash_item_title(string $type, array $row): string
{
    if ($type === 'post') {
        return $row['title'] ?? 'Untitled story';
    }
    if ($type === 'testimonial' || $type === 'partner' || $type === 'message' || $type === 'member' || $type === 'career' || $type === 'team') {
        return $row['name'] ?? 'Untitled';
    }
    if ($type === 'career_position') {
        return $row['title'] ?? 'Untitled position';
    }
    if ($type === 'program') {
        return $row['title'] ?? 'Untitled program';
    }
    return ($row['alt'] ?? '') !== '' ? $row['alt'] : 'Gallery photo';
}

function trash_item_preview(string $type, array $row): string
{
    if ($type === 'post') {
        return excerpt((string) ($row['excerpt'] ?: $row['content'] ?? ''), 80);
    }
    if ($type === 'testimonial') {
        return excerpt((string) ($row['quote'] ?? ''), 80);
    }
    if ($type === 'partner') {
        return (string) ($row['website'] ?? '');
    }
    if ($type === 'team') {
        $role = (string) ($row['role'] ?? '');
        $bio = excerpt((string) ($row['bio'] ?? ''), 70);
        return trim($role . ($bio !== '' ? ' — ' . $bio : ''));
    }
    if ($type === 'program') {
        return excerpt((string) ($row['description'] ?? ''), 80);
    }
    if ($type === 'message') {
        $subject = ($row['subject'] ?? '') !== '' ? $row['subject'] : 'General query';
        return $subject . ' — ' . excerpt((string) ($row['message'] ?? ''), 70);
    }
    if ($type === 'member') {
        $occupation = (string) ($row['occupation'] ?? '');
        $help = (string) ($row['help_with'] ?? '');
        return trim($occupation . ($help !== '' ? ' — ' . $help : ''));
    }
    if ($type === 'career') {
        $job = (string) ($row['job_title'] ?? $row['job_profile'] ?? '');
        return $job !== '' ? $job . ' — ' . ($row['email'] ?? '') : (string) ($row['email'] ?? '');
    }
    if ($type === 'career_position') {
        $tag = (string) ($row['tag'] ?? '');
        $desc = excerpt((string) ($row['description'] ?? ''), 70);
        return trim($tag . ($desc !== '' ? ' — ' . $desc : ''));
    }
    return 'Order ' . (int) ($row['sort_order'] ?? 0);
}

function move_to_trash(string $type, int $id): bool
{
    ensure_trash_schema();
    $meta = trash_type_meta($type);
    if (!$meta || $id < 1) {
        return false;
    }
    if ($meta['ensure']) {
        ($meta['ensure'])();
    }
    $table = $meta['table'];
    $stmt = db()->prepare("UPDATE `$table` SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

function restore_from_trash(string $type, int $id): bool
{
    ensure_trash_schema();
    $meta = trash_type_meta($type);
    if (!$meta || $id < 1) {
        return false;
    }
    if ($meta['ensure']) {
        ($meta['ensure'])();
    }
    $table = $meta['table'];
    $stmt = db()->prepare("UPDATE `$table` SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

function purge_from_trash(string $type, int $id): bool
{
    ensure_trash_schema();
    $meta = trash_type_meta($type);
    if (!$meta || $id < 1) {
        return false;
    }
    if ($meta['ensure']) {
        ($meta['ensure'])();
    }
    $table = $meta['table'];
    $stmt = db()->prepare("SELECT * FROM `$table` WHERE id = ? AND deleted_at IS NOT NULL");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }
    if (!empty($meta['image']) && !empty($row[$meta['image']])) {
        delete_local_upload($row[$meta['image']]);
    }
    if ($type === 'member') {
        delete_member_uploads($row['aadhar_files'] ?? null);
    }
    if ($type === 'career') {
        delete_local_upload($row['resume_file'] ?? null);
    }
    $del = db()->prepare("DELETE FROM `$table` WHERE id = ?");
    $del->execute([$id]);
    return $del->rowCount() > 0;
}

function trash_items(?string $type = null): array
{
    ensure_trash_schema();
    $items = [];
    $types = $type ? [$type => trash_type_meta($type)] : trashable_types();
    foreach ($types as $key => $meta) {
        if (!$meta) {
            continue;
        }
        if ($meta['ensure']) {
            ($meta['ensure'])();
        }
        if (!db_table_exists($meta['table'])) {
            continue;
        }
        $rows = db()->query("SELECT * FROM `{$meta['table']}` WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC")->fetchAll();
        foreach ($rows as $row) {
            $imageKey = $meta['image'];
            $image = $imageKey ? ($row[$imageKey] ?? '') : '';
            $items[] = [
                'type' => $key,
                'label' => $meta['label'],
                'id' => (int) $row['id'],
                'title' => trash_item_title($key, $row),
                'preview' => trash_item_preview($key, $row),
                'image' => $image,
                'deleted_at' => $row['deleted_at'],
            ];
        }
    }
    usort($items, static function ($a, $b) {
        return strcmp((string) $b['deleted_at'], (string) $a['deleted_at']);
    });
    return $items;
}

function trash_count(): int
{
    ensure_trash_schema();
    $total = 0;
    foreach (trashable_types() as $meta) {
        if (!db_table_exists($meta['table'])) {
            continue;
        }
        $total += (int) db()->query("SELECT COUNT(*) FROM `{$meta['table']}` WHERE deleted_at IS NOT NULL")->fetchColumn();
    }
    return $total;
}

function empty_trash(): int
{
    $removed = 0;
    foreach (trash_items() as $item) {
        if (purge_from_trash($item['type'], $item['id'])) {
            $removed++;
        }
    }
    return $removed;
}

function ensure_testimonials_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS testimonials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        role VARCHAR(120) NOT NULL,
        quote TEXT NOT NULL,
        image VARCHAR(255) DEFAULT NULL,
        status ENUM('draft','published') DEFAULT 'published',
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    $count = (int) db()->query('SELECT COUNT(*) FROM testimonials')->fetchColumn();
    if ($count === 0) {
        $seed = db()->prepare('INSERT INTO testimonials (name, role, quote, image, status, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
        $seed->execute([
            'Meera Devi',
            'Parent',
            'Because of the extra classes, my daughter now reads with confidence. Humara Shikshalya treated us like family.',
            'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=200&q=80',
            'published',
            1,
        ]);
        $seed->execute([
            'Arjun Mehta',
            'Volunteer',
            'Volunteering here showed me how small, consistent care can rewrite a child’s future. The team is deeply committed.',
            'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=200&q=80',
            'published',
            2,
        ]);
        $seed->execute([
            'Ananya Sharma',
            'Student',
            'The library and mentoring sessions helped me dream of college. I want to come back and teach here one day.',
            'https://images.unsplash.com/photo-1544717297-fa95b6ee9643?auto=format&fit=crop&w=200&q=80',
            'published',
            3,
        ]);
    }

    ensure_trash_schema();
    $ready = true;
}

function published_testimonials(): array
{
    ensure_testimonials_table();
    return db()->query("SELECT * FROM testimonials WHERE status = 'published' AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC")->fetchAll();
}

function ensure_team_members_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS team_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        role VARCHAR(120) NOT NULL,
        bio TEXT DEFAULT NULL,
        image VARCHAR(255) DEFAULT NULL,
        social_facebook VARCHAR(255) DEFAULT NULL,
        social_instagram VARCHAR(255) DEFAULT NULL,
        social_linkedin VARCHAR(255) DEFAULT NULL,
        social_twitter VARCHAR(255) DEFAULT NULL,
        social_youtube VARCHAR(255) DEFAULT NULL,
        social_whatsapp VARCHAR(255) DEFAULT NULL,
        status ENUM('draft','published') DEFAULT 'published',
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    foreach ([
        'social_facebook',
        'social_instagram',
        'social_linkedin',
        'social_twitter',
        'social_youtube',
        'social_whatsapp',
    ] as $column) {
        if (!db_has_column('team_members', $column)) {
            db()->exec("ALTER TABLE team_members ADD COLUMN `$column` VARCHAR(255) DEFAULT NULL");
        }
    }

    $count = (int) db()->query('SELECT COUNT(*) FROM team_members')->fetchColumn();
    if ($count === 0) {
        $seed = db()->prepare('INSERT INTO team_members (name, role, bio, image, social_linkedin, status, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $seed->execute([
            'Rahul Sharma',
            'Founder & Director',
            'Leads the foundation with a vision of equal education and dignity for every child.',
            'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=800&q=80',
            'https://www.linkedin.com/in/humara-shikshalya/',
            'published',
            1,
        ]);
        $seed->execute([
            'Priya Kapoor',
            'Programme Lead',
            'Designs learning programmes and mentors teachers across our free education centres.',
            'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=800&q=80',
            null,
            'published',
            2,
        ]);
        $seed->execute([
            'Amit Verma',
            'Community Outreach',
            'Builds trusted relationships with families and partners so every child can stay in school.',
            'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=800&q=80',
            null,
            'published',
            3,
        ]);
        $seed->execute([
            'Neha Singh',
            'Volunteer Coordinator',
            'Welcomes volunteers and keeps classroom support warm, organised and consistent.',
            'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=800&q=80',
            null,
            'published',
            4,
        ]);
    }

    ensure_trash_schema();
    $ready = true;
}

function team_social_fields(): array
{
    return [
        'social_facebook' => 'Facebook',
        'social_instagram' => 'Instagram',
        'social_linkedin' => 'LinkedIn',
        'social_twitter' => 'X (Twitter)',
        'social_youtube' => 'YouTube',
        'social_whatsapp' => 'WhatsApp',
    ];
}

function team_member_social_links(array $member): array
{
    $icon = static function (string $path): string {
        return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $path . '"/></svg>';
    };

    $map = [
        'social_facebook' => [
            'name' => 'Facebook',
            'slug' => 'facebook',
            'icon' => $icon('M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5.02 3.66 9.18 8.44 9.94v-7.03H7.9v-2.91h2.54V9.84c0-2.51 1.49-3.9 3.77-3.9 1.09 0 2.24.2 2.24.2v2.48h-1.26c-1.24 0-1.63.78-1.63 1.57v1.89h2.78l-.44 2.91h-2.34V22C18.34 21.24 22 17.08 22 12.06z'),
        ],
        'social_instagram' => [
            'name' => 'Instagram',
            'slug' => 'instagram',
            'icon' => $icon('M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2zm0 1.8A3.95 3.95 0 0 0 3.8 7.75v8.5A3.95 3.95 0 0 0 7.75 20.2h8.5a3.95 3.95 0 0 0 3.95-3.95v-8.5A3.95 3.95 0 0 0 16.25 3.8h-8.5zm8.88 1.54a1.16 1.16 0 1 1 0 2.32 1.16 1.16 0 0 1 0-2.32zM12 7.05A4.95 4.95 0 1 1 7.05 12 4.95 4.95 0 0 1 12 7.05zm0 1.8A3.15 3.15 0 1 0 15.15 12 3.15 3.15 0 0 0 12 8.85z'),
        ],
        'social_linkedin' => [
            'name' => 'LinkedIn',
            'slug' => 'linkedin',
            'icon' => $icon('M6.94 8.5H3.56V20h3.38V8.5zM5.25 3.5A1.96 1.96 0 1 0 5.24 7.4 1.96 1.96 0 0 0 5.25 3.5zM20.44 20h-3.37v-5.6c0-1.34-.03-3.06-1.87-3.06-1.87 0-2.16 1.46-2.16 2.96V20h-3.37V8.5h3.24v1.57h.05c.45-.85 1.54-1.75 3.17-1.75 3.39 0 4.02 2.23 4.02 5.13V20z'),
        ],
        'social_twitter' => [
            'name' => 'X (Twitter)',
            'slug' => 'twitter',
            'icon' => $icon('M18.24 2H21.5l-7.5 8.57L22.5 22h-6.56l-5.14-6.72L5.2 22H1.94l8.02-9.16L1.5 2h6.72l4.64 6.16L18.24 2zm-1.15 18h1.8L7.01 3.89H5.08L17.09 20z'),
        ],
        'social_youtube' => [
            'name' => 'YouTube',
            'slug' => 'youtube',
            'icon' => $icon('M23.5 6.2a3.05 3.05 0 0 0-2.15-2.16C19.4 3.7 12 3.7 12 3.7s-7.4 0-9.35.34A3.05 3.05 0 0 0 .5 6.2 32.2 32.2 0 0 0 0 12a32.2 32.2 0 0 0 .5 5.8 3.05 3.05 0 0 0 2.15 2.16C4.6 20.3 12 20.3 12 20.3s7.4 0 9.35-.34a3.05 3.05 0 0 0 2.15-2.16A32.2 32.2 0 0 0 24 12a32.2 32.2 0 0 0-.5-5.8zM9.75 15.57V8.43L15.84 12z'),
        ],
        'social_whatsapp' => [
            'name' => 'WhatsApp',
            'slug' => 'whatsapp',
            'icon' => $icon('M12.04 2a9.94 9.94 0 0 0-8.58 15.05L2 22l5.08-1.33A9.94 9.94 0 1 0 12.04 2zm5.74 14.12c-.24.67-1.38 1.23-1.9 1.31-.49.07-1.12.1-1.8-.11a12.3 12.3 0 0 1-1.65-.61c-2.9-1.25-4.78-4.16-4.93-4.34-.14-.18-1.16-1.54-1.16-2.94s.73-2.1.99-2.39c.24-.28.52-.35.7-.35h.5c.16 0 .37-.06.58.45.24.53.79 1.95.86 2.09.07.14.11.3.02.49-.1.18-.14.3-.27.47-.14.16-.29.36-.41.49-.13.13-.27.28-.12.55.16.27.71 1.17 1.52 1.9 1.04.94 1.92 1.23 2.2 1.36.27.14.43.12.59-.07.16-.19.68-.8.87-1.07.18-.28.36-.23.61-.14.26.09 1.62.76 1.9.9.27.13.46.2.53.32.07.11.07.67-.16 1.34z'),
        ],
    ];

    $links = [];
    foreach ($map as $field => $meta) {
        $url = trim((string) ($member[$field] ?? ''));
        if ($url === '') {
            continue;
        }
        $links[] = $meta + ['url' => $url];
    }

    return $links;
}

function published_team_members(): array
{
    ensure_team_members_table();
    return db()->query("SELECT * FROM team_members WHERE status = 'published' AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC")->fetchAll();
}

function render_team_card(array $member, int $index = 0): void
{
    $name = (string) ($member['name'] ?? '');
    $role = (string) ($member['role'] ?? '');
    $bio = trim((string) ($member['bio'] ?? ''));
    $image = trim((string) ($member['image'] ?? ''));
    $initial = $name !== '' ? strtoupper(substr($name, 0, 1)) : '?';
    $tone = ($index % 2 === 0) ? 'is-blue' : 'is-red';
    $socials = team_member_social_links($member);
    ?>
    <article class="team-card <?= $tone ?>" style="--team-delay: <?= (int) $index * 70 ?>ms">
        <div class="team-media">
            <?php if ($image !== ''): ?>
                <img src="<?= e($image) ?>" alt="<?= e($name) ?>" loading="lazy">
            <?php else: ?>
                <span class="team-avatar" aria-hidden="true"><?= e($initial) ?></span>
            <?php endif; ?>
        </div>
        <div class="team-body">
            <p class="team-role"><?= e($role) ?></p>
            <h3><?= e($name) ?></h3>
            <?php if ($bio !== ''): ?>
                <p class="team-bio"><?= e($bio) ?></p>
            <?php endif; ?>
            <?php if ($socials): ?>
                <div class="team-socials" aria-label="<?= e($name) ?> social profiles">
                    <?php foreach ($socials as $social): ?>
                        <a class="team-social <?= e($social['slug']) ?>" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($social['name']) ?>" title="<?= e($social['name']) ?>">
                            <?= $social['icon'] ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

function program_icons(): array
{
    return [
        'education' => 'Education',
        'women' => 'Women empowerment',
        'health' => 'Health',
        'community' => 'Community',
        'nutrition' => 'Nutrition',
        'skills' => 'Skills',
        'scholarship' => 'Scholarship',
        'environment' => 'Environment',
        'awareness' => 'Awareness',
        'care' => 'Care',
    ];
}

function program_icon_svg(string $key): string
{
    $icons = [
        'education' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'women' => '<circle cx="12" cy="7" r="4"/><path d="M6 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M8 11.5c-2 .8-3 2.2-3 4"/><path d="M16 11.5c2 .8 3 2.2 3 4"/>',
        'health' => '<path d="M12 21s-7-4.4-7-10a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 5.6-7 10-7 10z"/><path d="M12 9v5M9.5 11.5h5"/>',
        'community' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'nutrition' => '<path d="M12 22c4-4 8-7.5 8-12a8 8 0 1 0-16 0c0 4.5 4 8 8 12z"/><path d="M12 7v5"/>',
        'skills' => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/>',
        'scholarship' => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1 3 3 6 3s6-2 6-3v-5"/>',
        'environment' => '<path d="M11 20A7 7 0 0 1 9.8 7.1C10 4 13 2 16.5 2 16 8 20 9.5 20 15a6 6 0 0 1-6 5h-3z"/><path d="M7 19c-2 0-4-1.5-4-4 0-3 3-4.5 4-8"/>',
        'awareness' => '<circle cx="12" cy="12" r="3"/><path d="M12 5V3M12 21v-2M5 12H3M21 12h-2M7 7 5.6 5.6M18.4 18.4 17 17M7 17l-1.4 1.4M18.4 5.6 17 7"/>',
        'care' => '<path d="M20.8 5.6a5.5 5.5 0 0 0-7.8 0L12 6.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l8.8 8.9 8.8-8.9a5.5 5.5 0 0 0 0-7.8z"/>',
    ];
    $path = $icons[$key] ?? $icons['education'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function ensure_programs_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS programs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(180) NOT NULL,
        description TEXT NOT NULL,
        image VARCHAR(255) NOT NULL,
        icon VARCHAR(40) DEFAULT 'education',
        link_url VARCHAR(255) DEFAULT NULL,
        status ENUM('draft','published') DEFAULT 'published',
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    $count = (int) db()->query('SELECT COUNT(*) FROM programs')->fetchColumn();
    if ($count === 0) {
        $seed = db()->prepare('INSERT INTO programs (title, description, image, icon, link_url, status, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $seed->execute([
            'Education for Every Child',
            'Free learning centres, books and mentoring so every child can stay in school, grow in confidence and build a brighter future.',
            'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=1200&q=80',
            'education',
            'about.php',
            'published',
            1,
        ]);
        $seed->execute([
            'Empowering Women, Transforming Lives',
            'Skills, awareness and support that help women lead with dignity — strengthening families and the communities around them.',
            'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=1200&q=80',
            'women',
            'about.php',
            'published',
            2,
        ]);
        $seed->execute([
            'Community Health & Nutrition',
            'Health camps, hygiene awareness and nutrition support that keep children well enough to learn and families strong enough to thrive.',
            'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&w=1200&q=80',
            'health',
            'about.php',
            'published',
            3,
        ]);
    }

    ensure_trash_schema();
    $ready = true;
}

function published_programs(int $limit = 0): array
{
    ensure_programs_table();
    $sql = "SELECT * FROM programs WHERE status = 'published' AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC";
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return db()->query($sql)->fetchAll();
}

function render_program_card(array $item, int $index): void
{
    ?>
    <article class="program-card">
        <div class="program-media">
            <img src="<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
        </div>
        <div class="program-body">
            <h3><?= e($item['title']) ?></h3>
        </div>
    </article>
    <?php
}

function ensure_hero_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS hero_settings (
        id INT PRIMARY KEY DEFAULT 1,
        pre_heading VARCHAR(200) NOT NULL DEFAULT '',
        heading TEXT NOT NULL,
        lead_text TEXT NOT NULL,
        banner_image VARCHAR(255) NOT NULL,
        banner_alt VARCHAR(180) DEFAULT NULL,
        btn_primary_text VARCHAR(80) NOT NULL DEFAULT '',
        btn_primary_url VARCHAR(255) NOT NULL DEFAULT '',
        btn_secondary_text VARCHAR(80) DEFAULT NULL,
        btn_secondary_url VARCHAR(255) DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $count = (int) db()->query('SELECT COUNT(*) FROM hero_settings')->fetchColumn();
    if ($count === 0) {
        $seed = db()->prepare('INSERT INTO hero_settings (
            id, pre_heading, heading, lead_text, banner_image, banner_alt,
            btn_primary_text, btn_primary_url, btn_secondary_text, btn_secondary_url
        ) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $seed->execute([
            'Humara Shikshalya (Regd.)',
            'Education that lifts every child forward.',
            'We build classrooms, nurture confidence and open pathways of opportunity for children and families who deserve a fair start.',
            'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1800&q=80',
            'Children studying',
            'Support a child',
            'contact.php',
            'Our story',
            'about.php',
        ]);
    }

    $ready = true;
}

function hero_content(): array
{
    ensure_hero_table();
    $row = db()->query('SELECT * FROM hero_settings WHERE id = 1')->fetch();
    if (!$row) {
        return [
            'pre_heading' => 'Humara Shikshalya (Regd.)',
            'heading' => 'Education that lifts every child forward.',
            'lead_text' => 'We build classrooms, nurture confidence and open pathways of opportunity for children and families who deserve a fair start.',
            'banner_image' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1800&q=80',
            'banner_alt' => 'Children studying',
            'btn_primary_text' => 'Support a child',
            'btn_primary_url' => 'contact.php',
            'btn_secondary_text' => 'Our story',
            'btn_secondary_url' => 'about.php',
        ];
    }
    return $row;
}

function resolve_link(string $href): string
{
    $href = trim($href);
    if ($href === '') {
        return url('index.php');
    }
    if (preg_match('/^https?:\/\//i', $href)) {
        return $href;
    }
    return url(ltrim($href, '/'));
}

function ensure_partners_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS partners (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(160) NOT NULL,
        image VARCHAR(255) NOT NULL,
        website VARCHAR(255) DEFAULT NULL,
        status ENUM('draft','published') DEFAULT 'published',
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    ensure_trash_schema();
    $ready = true;
}

function published_partners(): array
{
    ensure_partners_table();
    return db()->query("SELECT * FROM partners WHERE status = 'published' AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC")->fetchAll();
}

function ensure_contact_messages_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(30) DEFAULT NULL,
        subject VARCHAR(200) DEFAULT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    ensure_trash_schema();
    $ready = true;
}

function career_slugify(string $title): string
{
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'position';
}

function ensure_career_positions_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS career_positions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(80) NOT NULL,
        title VARCHAR(120) NOT NULL,
        description TEXT DEFAULT NULL,
        tag VARCHAR(60) DEFAULT NULL,
        status ENUM('published','draft') NOT NULL DEFAULT 'published',
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL,
        UNIQUE KEY uniq_career_slug (slug)
    ) ENGINE=InnoDB");

    ensure_trash_schema();
    $ready = true;
}

function seed_career_positions(): void
{
    ensure_career_positions_table();
    $count = (int) db()->query('SELECT COUNT(*) FROM career_positions WHERE deleted_at IS NULL')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $defaults = [
        [
            'slug' => 'social-media-intern',
            'title' => 'Social Media Intern',
            'description' => 'Create reels, posts and stories that spread our mission. Perfect for creative students who love social media.',
            'tag' => 'Internship',
        ],
        [
            'slug' => 'sales-executive-intern',
            'title' => 'Sales Executive Intern',
            'description' => 'Connect with partners, donors and communities. Learn outreach, pitching and relationship building on the ground.',
            'tag' => 'Internship',
        ],
        [
            'slug' => 'fund-raising-manager',
            'title' => 'Fund Raising Manager',
            'description' => 'Lead campaigns, corporate tie-ups and donation drives that keep our education centres running for every child.',
            'tag' => 'Full role',
        ],
    ];

    $stmt = db()->prepare('INSERT INTO career_positions (slug, title, description, tag, status, sort_order) VALUES (?, ?, ?, ?, "published", ?)');
    foreach ($defaults as $index => $item) {
        $stmt->execute([
            $item['slug'],
            $item['title'],
            $item['description'],
            $item['tag'],
            $index + 1,
        ]);
    }
}

function published_career_positions(): array
{
    ensure_career_positions_table();
    seed_career_positions();
    return db()->query('SELECT * FROM career_positions WHERE deleted_at IS NULL AND status = "published" ORDER BY sort_order ASC, id ASC')->fetchAll();
}

function career_positions(): array
{
    $map = [];
    foreach (published_career_positions() as $row) {
        $map[$row['slug']] = $row['title'];
    }
    return $map;
}

function career_position_by_slug(string $slug): ?array
{
    ensure_career_positions_table();
    seed_career_positions();
    $stmt = db()->prepare('SELECT * FROM career_positions WHERE slug = ? AND deleted_at IS NULL AND status = "published" LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function career_position_label(string $slug): string
{
    $position = career_position_by_slug($slug);
    if ($position) {
        return (string) $position['title'];
    }
    ensure_career_positions_table();
    $stmt = db()->prepare('SELECT title FROM career_positions WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $title = $stmt->fetchColumn();
    return $title ? (string) $title : $slug;
}

function ensure_career_applications_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS career_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        email VARCHAR(150) NOT NULL,
        job_profile VARCHAR(80) NOT NULL,
        job_title VARCHAR(120) DEFAULT NULL,
        resume_file VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    if (db_table_exists('career_applications') && !db_has_column('career_applications', 'job_title')) {
        db()->exec('ALTER TABLE career_applications ADD COLUMN job_title VARCHAR(120) DEFAULT NULL AFTER job_profile');
    }

    ensure_trash_schema();
    $ready = true;
}

function store_career_resume(array $file): array
{
    $allowed = ['pdf', 'doc', 'docx'];
    $maxBytes = 5 * 1024 * 1024;
    $dir = ROOT_PATH . '/uploads/careers';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $name = (string) ($file['name'] ?? '');
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($name === '' || $error === UPLOAD_ERR_NO_FILE) {
        return [null, ['Please upload your resume.']];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return [null, ['Your resume could not be uploaded. Please try again.']];
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $size = (int) ($file['size'] ?? 0);
    if (!in_array($ext, $allowed, true) || $size > $maxBytes) {
        return [null, ['Resume must be a PDF or Word document under 5 MB.']];
    }

    $fileName = 'resume-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $fileName;
    if (!move_uploaded_file((string) ($file['tmp_name'] ?? ''), $dest)) {
        return [null, ['Could not save your resume. Please try again.']];
    }

    return [url('uploads/careers/' . $fileName), []];
}

function notify_career_application(array $data): bool
{
    $jobLabel = $data['job_title'] ?? career_position_label((string) ($data['job_profile'] ?? ''));
    $mailSubject = '[' . SITE_NAME . '] New career application — ' . $jobLabel;
    $rows = [
        'Name' => $data['name'],
        'Mobile' => $data['phone'],
        'Email' => $data['email'],
        'Position' => $jobLabel,
    ];

    $html = '<div style="font-family:Outfit,Arial,sans-serif;background:#f5f8fc;padding:24px">';
    $html .= '<div style="max-width:640px;margin:0 auto;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #e6edf4">';
    $html .= '<div style="background:#003d73;color:#fff;padding:20px 24px"><strong>' . e(SITE_NAME) . '</strong><br><span style="opacity:.85">New career application</span></div>';
    $html .= '<div style="padding:24px">';
    foreach ($rows as $label => $value) {
        $html .= '<p style="margin:0 0 10px"><strong style="color:#5d6b7c">' . e($label) . ':</strong> ' . e((string) $value) . '</p>';
    }
    if (!empty($data['resume_file'])) {
        $html .= '<p style="margin:16px 0 0"><strong style="color:#5d6b7c">Resume:</strong> <a href="' . e($data['resume_file']) . '">Download resume</a></p>';
    }
    $html .= '</div></div></div>';

    return send_site_mail(SITE_EMAIL, $mailSubject, $html, $data['email']);
}

function member_occupations(): array
{
    return [
        'Working Professional',
        'Freelancer',
        'Entrepreneur',
        'Home Maker',
        'School Student',
        'College Student',
        'Other',
    ];
}

function member_help_options(): array
{
    return [
        'Volunteer for Events and Campaigns',
        'Provide Educational Support (Teaching/Training)',
        'Assist in Fundraising and Donations',
        'Work on Youth Empowerment Initiatives',
        'Spread Awareness on Social Media',
        'Collaborate as a Partner Organization or Sponsor',
        'Spend a Day with Shikshalya K Superstars',
        'Join as a Member with full support',
    ];
}

function ensure_member_applications_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS member_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        email VARCHAR(150) NOT NULL,
        location VARCHAR(180) NOT NULL,
        date_of_birth DATE NOT NULL,
        occupation VARCHAR(80) NOT NULL,
        help_with VARCHAR(180) NOT NULL,
        aadhar_files TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB");

    ensure_trash_schema();
    $ready = true;
}

function member_aadhar_files(?string $json): array
{
    if (!$json) {
        return [];
    }
    $files = json_decode($json, true);
    if (!is_array($files)) {
        return [];
    }
    return array_values(array_filter($files, static function ($item) {
        return is_string($item) && $item !== '';
    }));
}

function delete_member_uploads(?string $json): void
{
    foreach (member_aadhar_files($json) as $url) {
        delete_local_upload($url);
    }
}

function store_member_aadhar_files(array $files): array
{
    $saved = [];
    $errors = [];
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $maxBytes = 8 * 1024 * 1024;
    $dir = ROOT_PATH . '/uploads/members';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $names = $files['name'] ?? [];
    $tmps = $files['tmp_name'] ?? [];
    $sizes = $files['size'] ?? [];
    $errs = $files['error'] ?? [];
    if (!is_array($names)) {
        $names = [$names];
        $tmps = [$tmps];
        $sizes = [$sizes];
        $errs = [$errs];
    }

    $count = 0;
    foreach ($names as $i => $name) {
        $name = (string) $name;
        $error = (int) ($errs[$i] ?? UPLOAD_ERR_NO_FILE);
        if ($name === '' || $error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $count++;
        if ($count > 5) {
            $errors[] = 'You can upload up to 5 Aadhar images.';
            break;
        }
        if ($error !== UPLOAD_ERR_OK) {
            $errors[] = 'One of the Aadhar files could not be uploaded. Please try again.';
            continue;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $size = (int) ($sizes[$i] ?? 0);
        if (!in_array($ext, $allowed, true) || $size > $maxBytes) {
            $errors[] = 'Aadhar files must be JPG, PNG, WEBP or GIF images under 8 MB each.';
            continue;
        }
        $fileName = 'aadhar-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $dir . '/' . $fileName;
        if (!move_uploaded_file((string) ($tmps[$i] ?? ''), $dest)) {
            $errors[] = 'Could not save an Aadhar file. Please try again.';
            continue;
        }
        $saved[] = url('uploads/members/' . $fileName);
    }

    if ($errors) {
        foreach ($saved as $url) {
            delete_local_upload($url);
        }
        return [[], $errors];
    }

    return [$saved, []];
}

function notify_member_application(array $data): bool
{
    $mailSubject = '[' . SITE_NAME . '] New member application';
    $rows = [
        'Name' => $data['name'],
        'Mobile' => $data['phone'],
        'Email' => $data['email'],
        'Location' => $data['location'],
        'Date of birth' => $data['date_of_birth'],
        'Occupation' => $data['occupation'],
        'How they wish to help' => $data['help_with'],
    ];

    $html = '<div style="font-family:Outfit,Arial,sans-serif;background:#f5f8fc;padding:24px">';
    $html .= '<div style="max-width:640px;margin:0 auto;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #e6edf4">';
    $html .= '<div style="background:#003d73;color:#fff;padding:20px 24px"><strong>' . e(SITE_NAME) . '</strong><br><span style="opacity:.85">New membership application</span></div>';
    $html .= '<div style="padding:24px">';
    foreach ($rows as $label => $value) {
        $html .= '<p style="margin:0 0 10px"><strong style="color:#5d6b7c">' . e($label) . ':</strong> ' . e((string) $value) . '</p>';
    }
    $files = member_aadhar_files($data['aadhar_files'] ?? null);
    if ($files) {
        $html .= '<p style="margin:16px 0 6px"><strong style="color:#5d6b7c">Aadhar uploads:</strong></p><ul>';
        foreach ($files as $index => $fileUrl) {
            $html .= '<li><a href="' . e($fileUrl) . '">Aadhar file ' . ($index + 1) . '</a></li>';
        }
        $html .= '</ul>';
    }
    $html .= '<p style="margin:18px 0 0;color:#5d6b7c;font-size:13px">This application is also saved in the admin dashboard.</p>';
    $html .= '</div></div></div>';

    return send_site_mail(SITE_EMAIL, $mailSubject, $html, $data['email']);
}

function send_site_mail(string $to, string $subject, string $html, string $replyTo = ''): bool
{
    $fromEmail = (defined('SMTP_USER') && SMTP_USER) ? SMTP_USER : SITE_EMAIL;
    $fromName = SITE_NAME;
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    if (defined('SMTP_HOST') && SMTP_HOST !== '' && defined('SMTP_USER') && SMTP_USER !== '' && defined('SMTP_PASS') && SMTP_PASS !== '') {
        if (smtp_send($to, $encodedSubject, $html, $fromEmail, $fromName, $replyTo)) {
            return true;
        }
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . sprintf('"%s" <%s>', addcslashes($fromName, '"\\'), $fromEmail),
        'X-Mailer: PHP/' . PHP_VERSION,
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    $prev = error_reporting(0);
    $sent = @mail($to, $encodedSubject, $html, implode("\r\n", $headers));
    error_reporting($prev);
    return (bool) $sent;
}

function smtp_send(string $to, string $subject, string $html, string $fromEmail, string $fromName, string $replyTo = ''): bool
{
    $host = SMTP_HOST;
    $port = (int) SMTP_PORT;
    $secure = strtolower((string) SMTP_SECURE);
    $timeout = 20;
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;

    $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        return false;
    }
    stream_set_timeout($fp, $timeout);

    $ok = false;
    $expect = static function ($fp, $codes) use (&$ok): string {
        $response = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        $ok = in_array($code, (array) $codes, true);
        return $response;
    };
    $cmd = static function ($fp, $line, $codes) use ($expect, &$ok): bool {
        fwrite($fp, $line . "\r\n");
        $expect($fp, $codes);
        return $ok;
    };

    $expect($fp, [220]);
    if (!$ok) {
        fclose($fp);
        return false;
    }

    $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!$cmd($fp, 'EHLO ' . $ehloHost, [250])) {
        fclose($fp);
        return false;
    }

    if ($secure === 'tls') {
        if (!$cmd($fp, 'STARTTLS', [220])) {
            fclose($fp);
            return false;
        }
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return false;
        }
        if (!$cmd($fp, 'EHLO ' . $ehloHost, [250])) {
            fclose($fp);
            return false;
        }
    }

    if (!$cmd($fp, 'AUTH LOGIN', [334])) {
        fclose($fp);
        return false;
    }
    if (!$cmd($fp, base64_encode(SMTP_USER), [334])) {
        fclose($fp);
        return false;
    }
    if (!$cmd($fp, base64_encode(SMTP_PASS), [235])) {
        fclose($fp);
        return false;
    }
    if (!$cmd($fp, 'MAIL FROM:<' . $fromEmail . '>', [250])) {
        fclose($fp);
        return false;
    }
    if (!$cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251])) {
        fclose($fp);
        return false;
    }
    if (!$cmd($fp, 'DATA', [354])) {
        fclose($fp);
        return false;
    }

    $headers = [
        'Date: ' . date('r'),
        'From: "' . addcslashes($fromName, '"\\') . '" <' . $fromEmail . '>',
        'To: <' . $to . '>',
        'Subject: ' . $subject,
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    $payload = implode("\r\n", $headers) . "\r\n\r\n" . trim(chunk_split(base64_encode($html))) . "\r\n.";
    if (!$cmd($fp, $payload, [250])) {
        fclose($fp);
        return false;
    }

    $cmd($fp, 'QUIT', [221]);
    fclose($fp);
    return true;
}

function notify_contact_message(array $data): bool
{
    $subjectLine = $data['subject'] !== '' ? $data['subject'] : 'New website enquiry';
    $mailSubject = '[' . SITE_NAME . '] ' . $subjectLine;

    $rows = [
        'Name' => $data['name'],
        'Email' => $data['email'],
        'Phone' => $data['phone'] !== '' ? $data['phone'] : '—',
        'Subject' => $subjectLine,
    ];

    $html = '<div style="font-family:Outfit,Arial,sans-serif;background:#f5f8fc;padding:24px">';
    $html .= '<div style="max-width:640px;margin:0 auto;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #e6edf4">';
    $html .= '<div style="background:#003d73;color:#fff;padding:20px 24px"><strong>' . e(SITE_NAME) . '</strong><br><span style="opacity:.85">New contact form message</span></div>';
    $html .= '<div style="padding:24px">';
    foreach ($rows as $label => $value) {
        $html .= '<p style="margin:0 0 10px"><strong style="color:#5d6b7c">' . e($label) . ':</strong> ' . e($value) . '</p>';
    }
    $html .= '<p style="margin:16px 0 6px"><strong style="color:#5d6b7c">Message:</strong></p>';
    $html .= '<div style="background:#f5f8fc;border-radius:12px;padding:14px;white-space:pre-wrap">' . nl2br(e($data['message']), false) . '</div>';
    $html .= '<p style="margin:18px 0 0;color:#5d6b7c;font-size:13px">This enquiry is also saved in the admin dashboard.</p>';
    $html .= '</div></div></div>';

    return send_site_mail(SITE_EMAIL, $mailSubject, $html, $data['email']);
}

function flash(string $key, ?string $message = null)
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function render_content(string $content): string
{
    $content = trim($content);
    if ($content === '') {
        return '';
    }
    if ($content !== strip_tags($content)) {
        return sanitize_html($content);
    }
    return '<p>' . nl2br(e($content), false) . '</p>';
}

function social_channels(): array
{
    $icon = static function (string $path): string {
        return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $path . '"/></svg>';
    };

    return [
        [
            'name' => 'Facebook',
            'slug' => 'facebook',
            'url' => 'https://www.facebook.com/HumaraShikshalya',
            'icon' => $icon('M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5.02 3.66 9.18 8.44 9.94v-7.03H7.9v-2.91h2.54V9.84c0-2.51 1.49-3.9 3.77-3.9 1.09 0 2.24.2 2.24.2v2.48h-1.26c-1.24 0-1.63.78-1.63 1.57v1.89h2.78l-.44 2.91h-2.34V22C18.34 21.24 22 17.08 22 12.06z'),
        ],
        [
            'name' => 'Instagram',
            'slug' => 'instagram',
            'url' => 'https://www.instagram.com/humara_shikshalya/',
            'icon' => $icon('M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2zm0 1.8A3.95 3.95 0 0 0 3.8 7.75v8.5A3.95 3.95 0 0 0 7.75 20.2h8.5a3.95 3.95 0 0 0 3.95-3.95v-8.5A3.95 3.95 0 0 0 16.25 3.8h-8.5zm8.88 1.54a1.16 1.16 0 1 1 0 2.32 1.16 1.16 0 0 1 0-2.32zM12 7.05A4.95 4.95 0 1 1 7.05 12 4.95 4.95 0 0 1 12 7.05zm0 1.8A3.15 3.15 0 1 0 15.15 12 3.15 3.15 0 0 0 12 8.85z'),
        ],
        [
            'name' => 'LinkedIn',
            'slug' => 'linkedin',
            'url' => 'https://www.linkedin.com/in/humara-shikshalya/',
            'icon' => $icon('M6.94 8.5H3.56V20h3.38V8.5zM5.25 3.5A1.96 1.96 0 1 0 5.24 7.4 1.96 1.96 0 0 0 5.25 3.5zM20.44 20h-3.37v-5.6c0-1.34-.03-3.06-1.87-3.06-1.87 0-2.16 1.46-2.16 2.96V20h-3.37V8.5h3.24v1.57h.05c.45-.85 1.54-1.75 3.17-1.75 3.39 0 4.02 2.23 4.02 5.13V20z'),
        ],
        [
            'name' => 'X (Twitter)',
            'slug' => 'twitter',
            'url' => 'https://x.com/HShikshalya',
            'icon' => $icon('M18.24 2H21.5l-7.5 8.57L22.5 22h-6.56l-5.14-6.72L5.2 22H1.94l8.02-9.16L1.5 2h6.72l4.64 6.16L18.24 2zm-1.15 18h1.8L7.01 3.89H5.08L17.09 20z'),
        ],
        [
            'name' => 'YouTube',
            'slug' => 'youtube',
            'url' => 'https://www.youtube.com/@humarashikshalya63',
            'icon' => $icon('M23.5 6.2a3.05 3.05 0 0 0-2.15-2.16C19.4 3.7 12 3.7 12 3.7s-7.4 0-9.35.34A3.05 3.05 0 0 0 .5 6.2 32.2 32.2 0 0 0 0 12a32.2 32.2 0 0 0 .5 5.8 3.05 3.05 0 0 0 2.15 2.16C4.6 20.3 12 20.3 12 20.3s7.4 0 9.35-.34a3.05 3.05 0 0 0 2.15-2.16A32.2 32.2 0 0 0 24 12a32.2 32.2 0 0 0-.5-5.8zM9.75 15.57V8.43L15.84 12z'),
        ],
        [
            'name' => 'WhatsApp Channel',
            'slug' => 'whatsapp',
            'url' => 'https://whatsapp.com/channel/0029VaSc9C99WtC8NIWtls47',
            'icon' => $icon('M12.04 2a9.94 9.94 0 0 0-8.58 15.05L2 22l5.08-1.33A9.94 9.94 0 1 0 12.04 2zm5.74 14.12c-.24.67-1.38 1.23-1.9 1.31-.49.07-1.12.1-1.8-.11a12.3 12.3 0 0 1-1.65-.61c-2.9-1.25-4.78-4.16-4.93-4.34-.14-.18-1.16-1.54-1.16-2.94s.73-2.1.99-2.39c.24-.28.52-.35.7-.35h.5c.16 0 .37-.06.58.45.24.53.79 1.95.86 2.09.07.14.11.3.02.49-.1.18-.14.3-.27.47-.14.16-.29.36-.41.49-.13.13-.27.28-.12.55.16.27.71 1.17 1.52 1.9 1.04.94 1.92 1.23 2.2 1.36.27.14.43.12.59-.07.16-.19.68-.8.87-1.07.18-.28.36-.23.61-.14.26.09 1.62.76 1.9.9.27.13.46.2.53.32.07.11.07.67-.16 1.34z'),
        ],
    ];
}

function site_shapes(string $tone = 'light', string $layout = ''): void
{
    $class = 'site-shapes';
    if ($tone === 'dark') {
        $class .= ' is-dark';
    }
    if ($layout === 'flip') {
        $class .= ' is-flip';
    }
    ?>
    <div class="<?= $class ?>" aria-hidden="true">
        <span class="ss-ring ss-ring-a"></span>
        <span class="ss-ring ss-ring-b"></span>
        <span class="ss-blob ss-blob-a"></span>
        <span class="ss-blob ss-blob-b"></span>
        <span class="ss-arc"></span>
        <span class="ss-dots"></span>
    </div>
    <?php
}

function render_social_icons(string $variant = 'default'): void
{
    echo '<nav class="social-links social-' . e($variant) . '" aria-label="Social media">';
    foreach (social_channels() as $channel) {
        echo '<a class="social-btn ' . e($channel['slug']) . '" href="' . e($channel['url']) . '" target="_blank" rel="noopener noreferrer" aria-label="' . e($channel['name']) . '" title="' . e($channel['name']) . '">';
        echo $channel['icon'];
        echo '</a>';
    }
    echo '</nav>';
}
