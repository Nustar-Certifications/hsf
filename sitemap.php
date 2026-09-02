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
        $urls[] = [
            'loc' => absolute_url(url('blog-single.php?slug=' . rawurlencode($post['slug']))),
            'priority' => '0.7',
            'changefreq' => 'monthly',
            'lastmod' => $lastmod,
        ];
    }
} catch (Throwable $e) {
    // Still emit static pages if DB is unavailable
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $entry): ?>
  <url>
    <loc><?= htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></loc>
<?php if (!empty($entry['lastmod'])): ?>
    <lastmod><?= htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></lastmod>
<?php endif; ?>
    <changefreq><?= htmlspecialchars($entry['changefreq'] ?? 'monthly', ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></changefreq>
    <priority><?= htmlspecialchars($entry['priority'] ?? '0.5', ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
