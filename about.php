<?php
$page_title = 'About';
$page_title_full = 'About Humara Shikshalya | Section 8 NGO Delhi';
$page_desc = 'Humara Shikshalya is a Section 8 NGO founded on 26 January 2022 in New Delhi. Mission, vision and the story behind free education.';
$page_schema = 'AboutPage';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">About our NGO</p>
        <h1>Built on care, driven by education.</h1>
        <p class="aeo-answer">Humara Shikshalya (Regd.) is a Section 8 NGO in New Delhi, founded on 26 January 2022, so that no child is left outside the classroom — or outside hope.</p>
    </div>
</section>

<section class="section about-foundation">
    <div class="container about-story">
        <div class="about-copy">
            <h2>About Humara Shikshalya Foundation</h2>
            <p><strong>Humara Shikshalya Foundation</strong> is a non-profit organization committed to transforming lives through education, women empowerment, social awareness, and community development across Delhi NCR. We believe that every child deserves access to quality education, regardless of their financial background, and that an empowered community is the foundation of a stronger and more inclusive society.</p>
            <p>Established on <strong>26 January 2022</strong> and officially registered as a <strong>Section 8 Company on 18 February 2024</strong>, Humara Shikshalya Foundation is dedicated to creating meaningful and sustainable social impact. Through our free education centre in <strong>Sector 63, Noida</strong>, we provide underprivileged children with free education, learning materials, books, and nutritious meals in a safe, supportive, and encouraging environment.</p>
            <p>Beyond education, we actively work towards social development through various initiatives, including tree plantation drives, women's empowerment programmes, gender equality campaigns, government welfare scheme awareness, and community outreach activities. These initiatives aim to promote environmental responsibility, equal opportunities, social inclusion, and awareness among different sections of society.</p>
        </div>
        <div class="about-photo">
            <img src="<?= url('assets/img/about-foundation.jpg') ?>" alt="Outdoor class at Humara Shikshalya Foundation — a teacher with children learning together" loading="lazy" decoding="async">
        </div>
    </div>
</section>

<section class="founder" aria-labelledby="founder-heading">
    <div class="container">
        <div class="founder-card">
            <div class="founder-photo">
                <img src="<?= url('assets/img/founder-ashish-sharma.jpg') ?>" alt="Ashish Sharma — Founder, Humara Shikshalya Foundation" loading="lazy" decoding="async">
            </div>
            <div class="founder-copy">
                <p class="eyebrow">From the Founder’s desk</p>
                <h2 id="founder-heading">A Vision for a Better Tomorrow</h2>
                <p><strong>Ashish Sharma</strong> is a self-made and passionate social worker dedicated to creating positive change through education and awareness. A postgraduate by qualification and currently working as a Digital Marketer in a reputed corporate firm in Noida, he brings multidimensional exposure from various sectors in India and abroad.</p>
                <p>With a strong belief in humanity and equal opportunities, he founded Humara Shikshalya Foundation to support underprivileged children and empower society through education, awareness, and community welfare programs. Apart from social work, he enjoys travelling, singing, writing poetry, and inspiring people with honest thoughts and creative ideas.</p>
                <footer class="founder-sign">
                    <div class="founder-sign-text">
                        <strong>Ashish Sharma</strong>
                        <span>Founder, Humara Shikshalya Foundation</span>
                    </div>
                    <?php render_personal_social_icons(founder_personal_social_links(), 'Ashish Sharma on social media', 'founder-socials'); ?>
                </footer>
            </div>
        </div>
    </div>
</section>

<section class="sector-origin" aria-labelledby="sector-origin-heading">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Youth of Noida</p>
            <h2 id="sector-origin-heading">From a Slum Area to a Free Education Centre</h2>
            <p><strong>So many times we have seen the youth of Noida give their hundred and one percent in social work. With that same energy, we opened a free education centre in Sector 63, Noida — and an honest conversation with children in a local park became the reason we began.</strong></p>
        </div>

        <div class="sector-origin-grid">
            <div class="sector-origin-narrative">
                <div class="sector-origin-question" role="group" aria-label="How we started">
                    <span class="sector-origin-question-label">The question people ask</span>
                    <h3>Why did you start — and how?</h3>
                </div>
                <p>We found some children playing in a neighbourhood fun park. They were smoking and using abusive language while talking to each other. When we tried to speak with them, they agreed they wanted to study — but their parents did not have such facilities, and their income was too low to send their children to school.</p>
                <p>That sight stayed with us. It became the main motive behind opening this free education centre: to reach children who cannot go to school because of poverty, access, or circumstance — and to stand with families who dream of a better future for their kids.</p>
            </div>
            <figure class="sector-origin-visual">
                <img src="<?= url('assets/img/celebrate-kids.jpg') ?>" alt="Children learning together at Humara Shikshalya — free education in Noida" loading="lazy" decoding="async">
                <figcaption class="sector-origin-caption">
                    <strong>Every child deserves a classroom.</strong>
                    <span>Sector 63, Noida</span>
                </figcaption>
            </figure>
        </div>

        <div class="sector-objectives" aria-label="What we work for">
            <article class="sector-objective-card">
                <span class="sector-objective-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                </span>
                <h3>Opportunity for every child</h3>
                <p>We give learning access to those who cannot attend school because of financial or social barriers — free teaching, materials, and a safe place to grow.</p>
            </article>
            <article class="sector-objective-card">
                <span class="sector-objective-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="5"/><path d="M7 21v-2a5 5 0 0 1 10 0v2"/></svg>
                </span>
                <h3>Personality &amp; literacy</h3>
                <p>Along with academics, we work on personality development so India gains more aware citizens — a real step toward higher literacy and responsible youth.</p>
            </article>
            <article class="sector-objective-card">
                <span class="sector-objective-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3v18"/><path d="M5 7h14"/><path d="M5 7 2.4 13.2a3.2 3.2 0 0 0 5.2 0L5 7z"/><path d="M19 7l-2.6 6.2a3.2 3.2 0 0 0 5.2 0L19 7z"/></svg>
                </span>
                <h3>Women empowerment</h3>
                <p>We promote gender equality through awareness programmes, community activities, and initiatives that work for the benefit and dignity of women.</p>
            </article>
        </div>

        <p class="sector-unity">
            All of this is for making our society a better place to live — with unity, understanding, and without the problems that hold children and families back.
        </p>

        <div class="sector-appeal">
            <div class="sector-appeal-copy">
                <p class="eyebrow">Join our mission</p>
                <h3>Your dedication makes this work possible</h3>
                <p>If you wish to offer your dedication or cooperation in this pious work, it will be deeply valuable in promoting the cultural values of our country and lifting lives on the ground in Noida and beyond.</p>
            </div>
            <aside class="sector-appeal-aside">
                <div class="sector-tax-card">
                    <span class="sector-tax-badge" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 15 2 2 4-4"/></svg>
                    </span>
                    <h4>Registered under 12A &amp; 80G</h4>
                    <p>This organisation is registered under <strong>12A</strong> and <strong>80G</strong> with the Income Tax Department. Eligible donors may claim tax exemption under <strong>Section 80G</strong> of the Income Tax Act.</p>
                </div>
                <div class="sector-appeal-actions">
                    <a class="btn btn-red" href="<?= url('donation.php') ?>">Donate &amp; support</a>
                    <a class="btn btn-blue" href="<?= url('become-a-member.php') ?>">Volunteer with us</a>
                </div>
            </aside>
        </div>
    </div>
</section>

<section class="history has-shapes" aria-labelledby="history-heading">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <div class="section-head">
            <p class="eyebrow light">Our journey</p>
            <h2 id="history-heading">From a volunteer’s spark to a registered foundation.</h2>
            <p>Humara Shikshalya began when our Founder volunteered with a well-known social organisation. Inspired to create a deeper, lasting impact, he gathered a dedicated team committed to humanity, education and community welfare. That vision grew into Humara Shikshalya Foundation — working for positive social change and equal opportunity for every child.</p>
        </div>

        <div class="timeline-shell">
            <p class="timeline-track" aria-hidden="true"><span class="timeline-track-fill"></span></p>
            <ol class="timeline" id="journeyTimeline">
                <li class="timeline-item timeline-item--left" data-timeline-order="1">
                    <span class="timeline-step" aria-hidden="true">01</span>
                    <article class="timeline-card">
                        <header class="timeline-card-top">
                            <span class="timeline-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><path d="M8 7h8M8 11h5"/></svg>
                            </span>
                            <time datetime="2022-01-01">1 January 2022</time>
                        </header>
                        <h3>Planning a free education centre</h3>
                        <p>The idea took shape: a welcoming space where children could learn freely, with dignity, care and a fair start.</p>
                    </article>
                </li>
                <li class="timeline-item timeline-item--right" data-timeline-order="2">
                    <span class="timeline-step" aria-hidden="true">02</span>
                    <article class="timeline-card">
                        <header class="timeline-card-top">
                            <span class="timeline-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                            </span>
                            <time datetime="2022-01-26">26 January 2022</time>
                        </header>
                        <h3>Humara Shikshalya begins</h3>
                        <p>On Republic Day, the organisation formally commenced its work — turning a shared vision into service on the ground.</p>
                    </article>
                </li>
                <li class="timeline-item timeline-item--left" data-timeline-order="3">
                    <span class="timeline-step" aria-hidden="true">03</span>
                    <article class="timeline-card">
                        <header class="timeline-card-top">
                            <span class="timeline-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="6"/><path d="M8.2 13.2 7 22l5-3 5 3-1.2-8.8"/></svg>
                            </span>
                            <time datetime="2022-10-16">16 October 2022</time>
                        </header>
                        <h3>First award &amp; recognition</h3>
                        <p>Early efforts were honoured with our first achievement and award — a milestone that strengthened the mission and the team.</p>
                    </article>
                </li>
                <li class="timeline-item timeline-item--right" data-timeline-order="4">
                    <span class="timeline-step" aria-hidden="true">04</span>
                    <article class="timeline-card">
                        <header class="timeline-card-top">
                            <span class="timeline-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
                            </span>
                            <time datetime="2024-01-01">1 January 2024</time>
                        </header>
                        <h3>Three centres across Noida</h3>
                        <p>Two years on, three free education centres were successfully operating across Noida — bringing learning closer to more children.</p>
                    </article>
                </li>
                <li class="timeline-item timeline-item--left" data-timeline-order="5">
                    <span class="timeline-step" aria-hidden="true">05</span>
                    <article class="timeline-card featured">
                        <header class="timeline-card-top">
                            <span class="timeline-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 15 2 2 4-4"/></svg>
                            </span>
                            <time datetime="2024-02-18">18 February 2024</time>
                        </header>
                        <h3>Registered as a Section 8 organisation</h3>
                        <p>Officially registered under the Companies Act as a Section 8 organisation — giving the work a lasting legal foundation.</p>
                    </article>
                </li>
                <li class="timeline-item timeline-item--right timeline-item--last" data-timeline-order="6">
                    <span class="timeline-step" aria-hidden="true">06</span>
                    <article class="timeline-card">
                        <header class="timeline-card-top">
                            <span class="timeline-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            <time datetime="2027-01-26">26 January 2027</time>
                        </header>
                        <h3>Strengthening Our Team &amp; Expanding Our Social Impact</h3>
                        <p>We continue to grow by strengthening our internal team, welcoming more dedicated volunteers, and expanding our social initiatives to reach and positively impact more communities across India.</p>
                    </article>
                </li>
            </ol>
        </div>
    </div>
</section>

<section class="mvv" aria-labelledby="mvv-heading">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">What guides us</p>
            <h2 id="mvv-heading">Mission, vision and the values we live by.</h2>
        </div>

        <div class="mvv-pair">
            <article class="mvv-card is-mission">
                <span class="mvv-watermark" aria-hidden="true">01</span>
                <span class="mvv-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                </span>
                <p class="mvv-kicker">Purpose</p>
                <h3>Our mission</h3>
                <p>To raise the quality of education in India and give every child an equal chance to learn, grow and succeed. Through education, awareness, community support and social initiatives, we work toward a more developed and progressive India.</p>
            </article>
            <article class="mvv-card is-vision">
                <span class="mvv-watermark" aria-hidden="true">02</span>
                <span class="mvv-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <p class="mvv-kicker">Horizon</p>
                <h3>Our vision</h3>
                <p>An educated, empowered and aware society — where every child and woman can grow with dignity, knowledge and confidence. We aim for lasting change through free education, women empowerment and social awareness.</p>
            </article>
        </div>

        <article class="mvv-values">
            <div class="mvv-values-copy">
                <span class="mvv-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3 13.6 8.2 19 10l-5.4 1.8L12 17l-1.6-5.2L5 10l5.4-1.8L12 3z"/><path d="M19.2 15.2 20 18l2.8.8-2.8.8-.8 2.8-.8-2.8-2.8-.8 2.8-.8.8-2.8z"/><path d="M4.8 14.5 5.4 16.6 7.5 17.2 5.4 17.8 4.8 20 4.2 17.8 2.1 17.2 4.2 16.6 4.8 14.5z"/></svg>
                </span>
                <div>
                    <p class="mvv-kicker">Beliefs</p>
                    <h3>Core values</h3>
                    <p>We believe in empowering communities through quality education, compassion, teamwork, honesty and meaningful social work that builds a stronger, more united society. These values guide every centre we run, every child we teach, and every outreach we lead — so that support is delivered with respect, transparency, and lasting care, not just for today but for generations ahead.</p>
                </div>
            </div>
            <ul class="mvv-value-list">
                <li>
                    <span class="mvv-value-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                    </span>
                    <strong>Education</strong>
                    <span>Quality learning for every child</span>
                </li>
                <li>
                    <span class="mvv-value-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3v18"/><path d="M5 7h14"/><path d="M5 7 2.4 13.2a3.2 3.2 0 0 0 5.2 0L5 7z"/><path d="M19 7l-2.6 6.2a3.2 3.2 0 0 0 5.2 0L19 7z"/></svg>
                    </span>
                    <strong>Equality</strong>
                    <span>Equal opportunity, equal dignity</span>
                </li>
                <li>
                    <span class="mvv-value-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M20.8 5.6a5.5 5.5 0 0 0-7.8 0L12 6.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l8.8 8.9 8.8-8.9a5.5 5.5 0 0 0 0-7.8z"/></svg>
                    </span>
                    <strong>Humanity</strong>
                    <span>Compassion at the centre</span>
                </li>
                <li>
                    <span class="mvv-value-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <strong>Social responsibility</strong>
                    <span>Action that lifts communities</span>
                </li>
            </ul>
        </article>
    </div>
</section>

<section class="section">
    <div class="container about-story reverse">
        <div class="about-photo">
            <img src="https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&w=1200&q=80" alt="<?= e(image_alt_for_page('gallery', 'Classroom session at Humara Shikshalya')) ?>">
        </div>
        <div class="about-copy">
            <h2>How We Work</h2>
            <p>At Humara Shikshalya Foundation, we believe that every small effort can create a meaningful difference in society. Through education, empowerment, awareness and community participation, we work together to build a more educated, inclusive and responsible India.</p>
            <p>Our work focuses on six key areas:</p>
            <ul class="check-list">
                <li>Free Education &amp; Learning Support</li>
                <li>Child Development &amp; Personality Building</li>
                <li>Women Empowerment &amp; Health Awareness</li>
                <li>Community Awareness &amp; Social Responsibility</li>
                <li>Community Welfare &amp; Humanitarian Support</li>
                <li>Volunteer Engagement &amp; Collaborative Initiatives</li>
            </ul>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
