<?php
/**
 * Dynamic XML sitemap for search engines.
 */
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow');

$urls = sitemap_public_pages();

try {
    foreach (published_posts() as $post) {
        if (empty($post['slug'])) {
            continue;
        }
        $lastmod = null;
        if (!empty($post['updated_at'])) {
            $lastmod = date('Y-m-d', strtotime($post['updated_at']));
        } elseif (!empty($post['created_at'])) {
            $lastmod = date('Y-m-d', strtotime($post['created_at']));
        }
        $entry = [
            'loc' => absolute_url(route('blog') . '?slug=' . rawurlencode($post['slug'])),
            'priority' => '0.7',
            'changefreq' => 'monthly',
            'lastmod' => $lastmod,
        ];
        if (!empty($post['image'])) {
            $entry['image'] = absolute_url(public_url($post['image']));
            $entry['image_title'] = $post['title'] ?? 'Humara Shikshalya story';
        }
        $urls[] = $entry;
    }
} catch (Throwable $e) {
    // Still emit static pages if DB is unavailable
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<?php foreach ($urls as $entry): ?>
  <url>
    <loc><?= htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></loc>
<?php if (!empty($entry['lastmod'])): ?>
    <lastmod><?= htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></lastmod>
<?php endif; ?>
    <changefreq><?= htmlspecialchars($entry['changefreq'] ?? 'monthly', ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></changefreq>
    <priority><?= htmlspecialchars($entry['priority'] ?? '0.5', ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></priority>
<?php if (!empty($entry['image'])): ?>
    <image:image>
      <image:loc><?= htmlspecialchars($entry['image'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></image:loc>
<?php if (!empty($entry['image_title'])): ?>
      <image:title><?= htmlspecialchars($entry['image_title'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></image:title>
<?php endif; ?>
    </image:image>
<?php endif; ?>
  </url>
<?php endforeach; ?>
</urlset>
