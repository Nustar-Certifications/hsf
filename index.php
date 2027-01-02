<?php
require_once __DIR__ . '/includes/config.php';

$hero = hero_content();
$page_title = 'Home';
$page_title_full = 'Humara Shikshalya | NGO for Free Education in Delhi';
$page_desc = 'Humara Shikshalya (Regd.) is a Section 8 NGO in Laxmi Nagar, New Delhi. Free education centres in Noida, child support and women empowerment.';
$page_schema = 'WebPage';
$page_canonical = absolute_url('/');
require_once __DIR__ . '/includes/header.php';
$posts = published_posts(3);
$programs = published_programs(5);
$programsTotal = published_programs_count();
$testimonials = published_testimonials();
$partners = published_partners();
?>

<section class="hero">
    <div class="hero-media">
        <img
            src="<?= e($hero['banner_image']) ?>"
            alt="<?= e(image_alt_for_page('hero', $hero['banner_alt'] ?? 'Education and community support')) ?>"
            width="1920"
            height="1080"
            fetchpriority="high"
            decoding="async"
        >
    </div>
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <h1><?= nl2br(e($hero['heading'])) ?></h1>
        <p class="hero-lead"><?= e($hero['lead_text']) ?></p>
        <div class="hero-actions">
            <a class="btn btn-red" href="<?= e(resolve_link($hero['btn_primary_url'])) ?>"><?= e($hero['btn_primary_text']) ?></a>
            <?php if (!empty($hero['btn_secondary_text'])): ?>
                <a class="btn btn-ghost" href="<?= e(resolve_link($hero['btn_secondary_url'] ?? '')) ?>"><?= e($hero['btn_secondary_text']) ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/hero-marquee.php'; ?>

<section class="intro section">
    <div class="container intro-grid">
        <div class="intro-visual">
            <img src="https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=1200&q=80" alt="<?= e(image_alt_for_page('gallery', 'Community education session')) ?>" width="1200" height="800" loading="lazy" decoding="async">
            <div class="intro-badge">
                <strong>3+</strong>
                <span>Years of service</span>
            </div>
        </div>
        <div class="intro-copy">
            <p class="eyebrow">Section 8 NGO in New Delhi</p>
            <h2>A home of learning, care and possibility.</h2>
            <p class="aeo-answer">Humara Shikshalya (Regd.) is a registered Section 8 NGO in Laxmi Nagar, New Delhi. It runs free education centres in Noida, with child support, women empowerment and community care, so underserved children can learn with dignity.</p>
            <p>From after-school support to nutrition and mentoring, every programme is built around the child and the family.</p>
            <ul class="check-list">
                <li>Quality learning spaces for underserved children</li>
                <li>Teacher support, books and digital literacy</li>
                <li>Community outreach and family counselling</li>
            </ul>
            <a class="btn btn-blue" href="<?= url('about.php') ?>">Know more about us</a>
        </div>
    </div>
</section>

<section class="counters">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow light">Impact</p>
            <h2>Our Impact in Numbers</h2>
        </div>
        <div class="counter-grid">
            <article>
                <span class="count" data-count="5000">0</span>
                <p>Children Supported</p>
            </article>
            <article>
                <span class="count" data-count="1000">0</span>
                <p>Free Books Distributed</p>
            </article>
            <article>
                <span class="count" data-count="50">0</span>
                <p>Awareness Campaigns</p>
            </article>
            <article>
                <span class="count" data-count="100">0</span>
                <p>Active Volunteers</p>
            </article>
            <article>
                <span class="count" data-count="25">0</span>
                <p>Community Programs</p>
            </article>
            <article>
                <span class="count" data-count="3">0</span>
                <p>Years of Social Service</p>
            </article>
        </div>
    </div>
</section>

<section class="section testimonials">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Voices of change</p>
            <h2>Stories from our community</h2>
        </div>
        <?php if (!$testimonials): ?>
            <p class="muted-note">Community stories will appear here soon.</p>
        <?php else: ?>
        <?php $isTestimonialSlider = count($testimonials) > 3; ?>
        <div class="testimonial-slider<?= $isTestimonialSlider ? ' is-slider' : '' ?>">
            <?php if ($isTestimonialSlider): ?>
            <button type="button" class="testimonial-nav prev" aria-label="Previous testimonials">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.5 5.5 9 12l6.5 6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <?php endif; ?>
            <div class="testimonial-viewport">
                <div class="testimonial-track" id="testimonialTrack">
                    <?php foreach ($testimonials as $item): ?>
                    <?php $quotePreview = testimonial_quote_preview((string) ($item['quote'] ?? '')); ?>
                    <article class="testimonial-card<?= $quotePreview['needs_more'] ? ' has-more' : '' ?>" data-testimonial-id="<?= (int) $item['id'] ?>">
                        <div class="person">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>"<?= image_dimension_attrs($item['image'], 52, 52) ?> loading="lazy" decoding="async">
                            <?php else: ?>
                                <span class="person-avatar"><?= e(strtoupper(substr($item['name'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($item['name']) ?></strong>
                                <span><?= e($item['role']) ?></span>
                            </div>
                        </div>
                        <div class="testimonial-body rich-text<?= $quotePreview['needs_more'] ? ' has-more' : '' ?>">
                            <?php if ($quotePreview['needs_more']): ?>
                                <div class="testimonial-excerpt"><p><?= e($quotePreview['excerpt']) ?></p></div>
                                <div class="testimonial-full" hidden><?= $quotePreview['html'] ?></div>
                                <button type="button" class="testimonial-more" aria-expanded="false">Read more</button>
                            <?php else: ?>
                                <?= $quotePreview['html'] ?>
                            <?php endif; ?>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($isTestimonialSlider): ?>
            <button type="button" class="testimonial-nav next" aria-label="Next testimonials">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 5.5 15 12l-6.5 6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($programs): ?>
<section class="section programs">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">What we do</p>
            <h2>Our <span class="accent">Programs</span></h2>
        </div>
        <div class="programs-grid">
            <?php foreach ($programs as $index => $item): ?>
                <?php render_program_card($item, $index); ?>
            <?php endforeach; ?>
            <?php render_programs_more_card(); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="celebrate-kids" aria-labelledby="celebrate-kids-heading">
    <div class="container">
        <div class="celebrate-stage-wrap">
            <div class="celebrate-stage">
                <img
                    class="celebrate-stage-bg"
                    src="<?= url('assets/img/celebrate-home.jpg') ?>"
                    alt="<?= e(image_alt_for_page('gallery', 'Children celebrating with NGO kids at Humara Shikshalya')) ?>"
                    width="1024"
                    height="682"
                    decoding="async"
                    aria-hidden="true"
                >
                <div class="celebrate-copy celebrate-reveal">
                    <div class="celebrate-fit">
                        <p class="eyebrow celebrate-piece">Birthdays &amp; joy</p>
                        <h2 id="celebrate-kids-heading">Celebrate with NGO kids</h2>
                        <p class="celebrate-body">Share a cake, a song and a day they will remember. Celebrate your birthday or anniversary with the children at our centres.</p>
                        <a class="btn btn-celebrate celebrate-piece" href="<?= url('celebrate-with-ngo-kids.php') ?>">
                            Celebrate with NGO kids
                            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 12h12M13 6l6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($posts): ?>
<section class="section blog-preview">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">From the field</p>
            <h2>Latest stories</h2>
        </div>
        <div class="blog-grid">
            <?php foreach ($posts as $post): ?>
                <article class="blog-card">
                    <a class="blog-thumb" href="<?= blog_post_url($post['slug']) ?>">
                        <?php $blogThumb = $post['image'] ? public_url($post['image']) : 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=900&q=80'; ?>
                        <img src="<?= e($blogThumb) ?>" alt="<?= e(trim((string) ($post['image_alt'] ?? '')) !== '' ? $post['image_alt'] : image_alt_for_page('blog', $post['title'])) ?>"<?= image_dimension_attrs($blogThumb, 900, 600) ?> loading="lazy" decoding="async">
                    </a>
                    <div class="blog-body">
                        <?php render_blog_meta($post); ?>
                        <h3><a href="<?= blog_post_url($post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                        <p><?= e(excerpt($post['excerpt'] ?: $post['content'])) ?></p>
                        <?php render_blog_read_more_link($post); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="partners">
    <div class="container">
        <div class="section-head light">
            <h2>Partners who walk with us</h2>
        </div>
    </div>
    <div class="marquee" aria-hidden="false">
        <div class="marquee-inner">
            <?php
            $uniquePartners = [];
            if ($partners) {
                $seen = [];
                foreach ($partners as $partner) {
                    if (trim((string) ($partner['image'] ?? '')) === '') {
                        continue;
                    }
                    $key = strtolower(trim((string) ($partner['name'] ?? ''))) . '|' . strtolower(trim((string) ($partner['image'] ?? '')));
                    if ($key === '|' || isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $uniquePartners[] = $partner;
                }
            }
            if ($uniquePartners):
                for ($copy = 0; $copy < 2; $copy++):
                    foreach ($uniquePartners as $partner):
                        $tag = !empty($partner['website']) ? 'a' : 'div';
                        $attrs = 'class="partner-logo"';
                        if ($copy) {
                            $attrs .= ' aria-hidden="true"';
                            if ($tag === 'a') {
                                $attrs .= ' tabindex="-1"';
                            }
                        }
                        if ($tag === 'a') {
                            $attrs .= ' href="' . e($partner['website']) . '" target="_blank" rel="noopener noreferrer"';
                        }
            ?>
                <<?= $tag ?> <?= $attrs ?>>
                    <img src="<?= e($partner['image']) ?>" alt="<?= e(image_alt_for_page('gallery', $partner['name'] ?: 'Partner logo')) ?>"<?= image_dimension_attrs($partner['image'], 160, 80) ?> loading="lazy" decoding="async"<?= $copy ? ' aria-hidden="true"' : '' ?>>
                </<?= $tag ?>>
            <?php
                    endforeach;
                endfor;
            else:
                $fallback = ['Vidya Trust', 'Pragati Foundation', 'Learning Light', 'HopeWorks', 'BookSpring', 'EduCare Circle', 'Bright Path', 'Seva Scholars'];
                for ($copy = 0; $copy < 2; $copy++):
                    foreach ($fallback as $name):
            ?>
                <div class="partner-logo partner-logo-text"<?= $copy ? ' aria-hidden="true"' : '' ?>><?= e($name) ?></div>
            <?php
                    endforeach;
                endfor;
            endif;
            ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>

<div class="lightbox" id="lightbox">
    <button class="lightbox-close" id="lightboxClose">&times;</button>
    <img alt="Enlarged photo" decoding="async">
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
