<?php
$hero_marquee_items = [
    ['emoji' => '🤝', 'label' => 'Volunteer Engagement'],
    ['emoji' => '🌱', 'label' => 'Sustainability Initiatives'],
    ['emoji' => '🏡', 'label' => 'Community Development'],
    ['emoji' => '📚', 'label' => 'Challengers Ki Pathshala'],
    ['emoji' => '🙆', 'label' => 'The Power of SHE'],
    ['emoji' => '🚐', 'label' => 'Pathshala On Wheels'],
    ['emoji' => '♻️', 'label' => 'Plastic Lao, Shiksha Pao'],
    ['emoji' => '🎓', 'label' => 'Education Support Programs'],
];
?>
<section class="hero-marquee" aria-label="Our initiatives">
    <div class="hero-marquee-track">
        <?php for ($copy = 0; $copy < 2; $copy++): ?>
            <div class="hero-marquee-group"<?= $copy ? ' aria-hidden="true"' : '' ?>>
                <?php foreach ($hero_marquee_items as $item): ?>
                    <span class="hero-marquee-item">
                        <span class="hero-marquee-sep" aria-hidden="true">//</span>
                        <span class="hero-marquee-emoji" aria-hidden="true"><?= e($item['emoji']) ?></span>
                        <span class="hero-marquee-text"><?= e($item['label']) ?></span>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
</section>
