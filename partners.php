<?php
$page_title = 'Partners';
$page_desc = 'Partners and supporters standing with Humara Shikshalya to expand education and community care across Delhi.';
require_once __DIR__ . '/includes/header.php';
$partners = published_partners();
?>

<section class="page-hero">
    <div class="container">
        <div class="post-excerpt">
            <p class="eyebrow light">Our supporters</p>
            <h1>Partners</h1>
            <p>These partners help us keep classrooms active, support children, and strengthen the communities we serve.</p>
        </div>
    </div>
</section>

<section class="section partners-page">
    <div class="container">
        <?php if (!$partners): ?>
            <p class="empty-state">No partners are published yet.</p>
        <?php else: ?>
            <div class="partners-grid">
                <?php foreach ($partners as $partner): ?>
                    <?php
                    $name = trim((string) ($partner['name'] ?? ''));
                    $alt = $name !== '' ? $name : 'Partner logo';
                    $tag = !empty($partner['website']) ? 'a' : 'div';
                    $attrs = 'class="partner-grid-card"';
                    if ($tag === 'a') {
                        $attrs .= ' href="' . e($partner['website']) . '" target="_blank" rel="noopener noreferrer"';
                    }
                    ?>
                    <<?= $tag ?> <?= $attrs ?>>
                        <img src="<?= e($partner['image']) ?>" alt="<?= e($alt) ?>" loading="lazy">
                    </<?= $tag ?>>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
