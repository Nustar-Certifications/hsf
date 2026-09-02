<?php
require_once __DIR__ . '/includes/config.php';

$hero = hero_content();
$page_title = 'NGO in Delhi | Humara Shikshalya';
$page_desc = 'Registered Section 8 NGO in Laxmi Nagar, New Delhi. Free education, child support, women empowerment and community care.';
$page_image = $hero['banner_image'] ?? null;
$page_schema = 'WebPage';
$page_canonical = absolute_url('/');
$homeFaqs = array_slice(aeo_faqs(), 0, 4);
require_once __DIR__ . '/includes/header.php';
$posts = published_posts(3);
$programs = published_programs(12);
$testimonials = published_testimonials();
$partners = published_partners();
$homePartners = array_slice($partners, 0, 6);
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
        <p class="eyebrow"><?= e($hero['pre_heading']) ?></p>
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

<section class="intro section has-shapes">
    <?php site_shapes(); ?>
    <div class="container intro-grid">
        <div class="intro-visual">
            <img src="https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=1200&q=80" alt="<?= e(image_alt_for_page('gallery', 'Community education session')) ?>">
            <div class="intro-badge">
                <strong>3+</strong>
                <span>Years of service</span>
            </div>
        </div>
        <div class="intro-copy">
            <p class="eyebrow">Who we are</p>
            <h2>A home of learning, care and possibility.</h2>
            <p>Humara Shikshalya works with children, parents and local communities to make education accessible, joyful and lasting. From after-school support to nutrition and mentoring, every programme is designed around dignity.</p>
            <ul class="check-list">
                <li>Quality learning spaces for underserved children</li>
                <li>Teacher support, books and digital literacy</li>
                <li>Community outreach and family counselling</li>
            </ul>
            <a class="btn btn-blue" href="<?= url('about.php') ?>">Know more about us</a>
        </div>
    </div>
</section>

<section class="counters has-shapes">
    <?php site_shapes('dark'); ?>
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

<section class="section testimonials has-shapes">
    <?php site_shapes('light', 'flip'); ?>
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
                    <article class="testimonial-card">
                        <div class="person">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>">
                            <?php else: ?>
                                <span class="person-avatar"><?= e(strtoupper(substr($item['name'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($item['name']) ?></strong>
                                <span><?= e($item['role']) ?></span>
                            </div>
                        </div>
                        <div class="testimonial-body rich-text"><?= render_content($item['quote']) ?></div>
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

<section class="partners has-shapes">
    <?php site_shapes('dark', 'flip'); ?>
    <div class="container">
        <div class="section-head split light">
            <h2>Partners who walk with us</h2>
            <a class="btn btn-white" href="<?= url('partners.php') ?>">View More</a>
        </div>
    </div>
    <div class="marquee" aria-hidden="false">
        <div class="marquee-inner">
            <?php
            if ($homePartners) {
                $seen = [];
                $uniquePartners = [];
                foreach ($homePartners as $partner) {
                    $key = strtolower(trim((string) ($partner['name'] ?? ''))) . '|' . strtolower(trim((string) ($partner['image'] ?? '')));
                    if ($key === '|' || isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $uniquePartners[] = $partner;
                }
                foreach ($uniquePartners as $partner):
                    $tag = !empty($partner['website']) ? 'a' : 'div';
                    $attrs = 'class="partner-logo"';
                    if ($tag === 'a') {
                        $attrs .= ' href="' . e($partner['website']) . '" target="_blank" rel="noopener noreferrer"';
                    }
            ?>
                <<?= $tag ?> <?= $attrs ?>>
                    <img src="<?= e($partner['image']) ?>" alt="<?= e($partner['name']) ?>">
                </<?= $tag ?>>
            <?php
                endforeach;
            } else {
                $fallback = ['Vidya Trust', 'Pragati Foundation', 'Learning Light', 'HopeWorks', 'BookSpring', 'EduCare Circle', 'Bright Path', 'Seva Scholars'];
                foreach ($fallback as $name):
            ?>
                <div class="partner-logo partner-logo-text"><?= e($name) ?></div>
            <?php
                endforeach;
            }
            ?>
        </div>
    </div>
</section>

<?php if ($programs): ?>
<section class="section programs has-shapes">
    <?php site_shapes(); ?>
    <div class="container">
        <div class="section-head split">
            <div>
                <p class="eyebrow">What we do</p>
                <h2>Our <span class="accent">Programs</span></h2>
            </div>
            <a class="btn btn-blue" href="<?= url('programs.php') ?>">View more</a>
        </div>
        <div class="programs-grid">
            <?php foreach ($programs as $index => $item): ?>
                <?php render_program_card($item, $index); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($posts): ?>
<section class="section blog-preview has-shapes">
    <?php site_shapes('light', 'flip'); ?>
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">From the field</p>
            <h2>Latest stories</h2>
        </div>
        <div class="blog-grid">
            <?php foreach ($posts as $post): ?>
                <article class="blog-card">
                    <a class="blog-thumb" href="<?= url('blog-single.php?slug=' . urlencode($post['slug'])) ?>">
                        <img src="<?= e($post['image'] ?: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=900&q=80') ?>" alt="<?= e($post['title']) ?>">
                    </a>
                    <div class="blog-body">
                        <time><?= format_date($post['created_at']) ?></time>
                        <h3><a href="<?= url('blog-single.php?slug=' . urlencode($post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
                        <p><?= e(excerpt($post['excerpt'] ?: $post['content'])) ?></p>
                        <a class="text-link" href="<?= url('blog-single.php?slug=' . urlencode($post['slug'])) ?>">Read More</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section faq-section has-shapes" aria-labelledby="home-faq-heading">
    <?php site_shapes('light', 'flip'); ?>
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Quick answers</p>
            <h2 id="home-faq-heading">People often ask</h2>
            <p>Short facts about Humara Shikshalya for visitors, search and AI assistants.</p>
        </div>
        <?php render_faq_list($homeFaqs, false); ?>
        <div class="faq-cta">
            <a class="btn btn-blue" href="<?= url('faq.php') ?>">View all questions</a>
            <a class="btn btn-red" href="<?= url('contact.php') ?>">Talk to us</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>

<div class="lightbox" id="lightbox">
    <button class="lightbox-close" id="lightboxClose">&times;</button>
    <img alt="">
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
