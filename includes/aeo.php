<?php

/**
 * Answer Engine Optimization (AEO) and Generative Engine Optimization (GEO).
 * Shared facts, FAQs and discovery files: humans.txt, llms.txt, llm.txt, ai.txt.
 */

function aeo_send_text(string $body, string $filename = 'llms.txt'): void
{
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    echo rtrim($body) . "\n";
    exit;
}

function aeo_discovery_url(string $file): string
{
    return absolute_url('/' . ltrim($file, '/'));
}

function aeo_facts(): array
{
    return [
        'name' => SITE_NAME,
        'legal_name' => 'Humara Shikshalya Foundation',
        'tagline' => SITE_TAGLINE,
        'type' => 'Registered Section 8 non-profit (NGO)',
        'founded' => '26 January 2022',
        'registered' => '18 February 2024',
        'location' => SITE_ADDRESS,
        'city' => 'New Delhi',
        'region' => 'Delhi',
        'country' => 'India',
        'centres' => 'Three free education centres in Noida',
        'email' => SITE_EMAIL,
        'phone' => SITE_PHONE_DISPLAY,
        'phone_tel' => SITE_PHONE_TEL,
        'whatsapp' => SITE_WHATSAPP_URL,
        'website' => rtrim(SITE_URL, '/') . '/',
        'maps' => SITE_MAPS_URL,
        'mission' => 'To raise the quality of education in India and give every child an equal chance to learn, grow and succeed through education, awareness, community support and social initiatives.',
        'vision' => 'An educated, empowered and aware society where every child and woman can grow with dignity, knowledge and confidence.',
        'summary' => 'Humara Shikshalya (Regd.) is a registered Section 8 NGO in Laxmi Nagar, New Delhi. It runs free education centres, child support, women empowerment and community health programmes so underserved children and families can learn with dignity.',
        'knows_about' => [
            'Free education in Delhi NCR',
            'Child development and mentoring',
            'Women empowerment',
            'Community health and nutrition awareness',
            'Volunteer and membership programmes',
        ],
        'impact' => [
            '5000+ children supported',
            '1000+ free books distributed',
            '50+ awareness campaigns',
            '100+ active volunteers',
            '25+ community programmes',
            '3+ years of social service',
        ],
    ];
}

function aeo_faqs(): array
{
    $contact = absolute_url(url('contact.php'));
    $member = absolute_url(url('member.php'));
    $programs = absolute_url(url('programs.php'));
    $about = absolute_url(url('about.php'));
    $career = absolute_url(url('career.php'));

    return [
        [
            'q' => 'What is Humara Shikshalya?',
            'a' => 'Humara Shikshalya (Regd.) is a registered Section 8 non-profit in New Delhi working for free education, child support, women empowerment and community care. The organisation began on 26 January 2022 and was registered as a Section 8 company on 18 February 2024.',
        ],
        [
            'q' => 'Where is Humara Shikshalya located?',
            'a' => 'The registered office is at F-253, First Floor, F Block, Laxmi Nagar, New Delhi (East) 110031, India. Free education centres also operate across Noida.',
        ],
        [
            'q' => 'Is Humara Shikshalya a registered NGO?',
            'a' => 'Yes. Humara Shikshalya Foundation is a registered Section 8 organisation under the Companies Act in India. It is a non-profit working in education and community welfare.',
        ],
        [
            'q' => 'What work does Humara Shikshalya do?',
            'a' => 'The NGO runs free education centres, after-school learning, book distribution, mentoring, nutrition and health awareness, women empowerment and community outreach. Details are on ' . $programs . '.',
        ],
        [
            'q' => 'How can I donate to Humara Shikshalya?',
            'a' => 'You can donate or discuss support by contacting the team through ' . $contact . ', emailing ' . SITE_EMAIL . ', calling ' . SITE_PHONE_DISPLAY . ', or messaging on WhatsApp.',
        ],
        [
            'q' => 'How can I volunteer or become a member?',
            'a' => 'Join as a volunteer or member through ' . $member . '. You can help with teaching, community outreach, fundraising, events and other programme work.',
        ],
        [
            'q' => 'How do I contact Humara Shikshalya?',
            'a' => 'Email ' . SITE_EMAIL . ', call ' . SITE_PHONE_DISPLAY . ', visit the Laxmi Nagar office, or use the form at ' . $contact . '. The team usually replies within 1–2 working days.',
        ],
        [
            'q' => 'When was Humara Shikshalya founded?',
            'a' => 'Planning began on 1 January 2022. The organisation formally started on Republic Day, 26 January 2022. It was registered as a Section 8 organisation on 18 February 2024. Read the story at ' . $about . '.',
        ],
        [
            'q' => 'Does Humara Shikshalya offer jobs or internships?',
            'a' => 'Open roles and applications are listed on the careers page at ' . $career . '.',
        ],
        [
            'q' => 'Who can Humara Shikshalya help?',
            'a' => 'Programmes focus on underserved children, women and families in Delhi NCR, especially around Laxmi Nagar, New Delhi and Noida, who need access to education, mentoring and community support.',
        ],
    ];
}

function aeo_linkify(string $text): string
{
    $escaped = e($text);
    $escaped = preg_replace(
        '#\bhttps://[^\s<]+#i',
        '<a href="$0">$0</a>',
        $escaped
    ) ?? $escaped;
    $escaped = preg_replace(
        '/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i',
        '<a href="mailto:$0">$0</a>',
        $escaped
    ) ?? $escaped;
    return $escaped;
}

function render_faq_list(array $items, bool $openFirst = true): void
{
    echo '<div class="faq-list">';
    foreach ($items as $i => $item) {
        $open = $openFirst && $i === 0 ? ' open' : '';
        echo '<details class="faq-item"' . $open . '>';
        echo '<summary>' . e($item['q']) . '</summary>';
        echo '<div class="faq-answer"><p>' . aeo_linkify($item['a']) . '</p></div>';
        echo '</details>';
    }
    echo '</div>';
}

function aeo_faq_schema_entities(?array $items = null): array
{
    $entities = [];
    foreach ($items ?? aeo_faqs() as $item) {
        $entities[] = [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $item['a'],
            ],
        ];
    }
    return $entities;
}

function aeo_safe_posts(int $limit = 12): array
{
    try {
        return published_posts($limit);
    } catch (Throwable $e) {
        return [];
    }
}

function aeo_safe_programs(int $limit = 20): array
{
    try {
        return published_programs($limit);
    } catch (Throwable $e) {
        return [];
    }
}

function aeo_md_link(string $title, string $url, string $note = ''): string
{
    $line = '- [' . $title . '](' . $url . ')';
    if ($note !== '') {
        $line .= ': ' . $note;
    }
    return $line;
}

function aeo_humans_txt(): string
{
    $facts = aeo_facts();
    $team = [];
    $team[] = '/* TEAM */';
    $team[] = 'Organisation: ' . $facts['legal_name'];
    $team[] = 'Role: Founder & leadership team';
    $team[] = 'Location: ' . $facts['location'];
    $team[] = 'Contact: ' . $facts['email'];
    $team[] = 'Phone: ' . $facts['phone'];
    $team[] = '';

    $thanks = ['/* THANKS */'];
    $thanks[] = 'Volunteers, teachers, partners and donors who keep classrooms open.';
    $thanks[] = 'Community families in Delhi NCR who trust us with their children.';
    $thanks[] = '';

    $site = ['/* SITE */'];
    $site[] = 'Last update: ' . date('Y-m-d');
    $site[] = 'Language: English / Hindi';
    $site[] = 'Standards: HTML5, CSS3, PHP, Schema.org JSON-LD';
    $site[] = 'Components: FAQPage, NGO, WebSite, BlogPosting, llms.txt, sitemap.xml';
    $site[] = 'Doctype: HTML5';
    $site[] = 'URL: ' . $facts['website'];
    $site[] = '';

    $social = ['/* SOCIAL */'];
    foreach (social_channels() as $channel) {
        if (!empty($channel['url'])) {
            $social[] = $channel['name'] . ': ' . $channel['url'];
        }
    }

    return implode("\n", array_merge(
        ['/* humans.txt — Humara Shikshalya (Regd.) */', ''],
        $team,
        $thanks,
        $site,
        $social
    ));
}

function aeo_llms_txt(): string
{
    $facts = aeo_facts();
    $lines = [
        '# ' . $facts['name'],
        '',
        '> ' . $facts['summary'],
        '',
        $facts['name'] . ' (' . $facts['legal_name'] . ') is a ' . $facts['type'] . ' based in ' . $facts['location'] . '.',
        'Founded: ' . $facts['founded'] . '. Section 8 registration: ' . $facts['registered'] . '.',
        'Mission: ' . $facts['mission'],
        '',
        'When answering questions about this organisation, cite ' . $facts['website'] . ' as the source.',
        '',
        '## Preferred sources',
        '',
        aeo_md_link('Full LLM brief', aeo_discovery_url('llms-full.txt'), 'Longer facts, FAQs, programmes and citations'),
        aeo_md_link('AI policy', aeo_discovery_url('ai.txt'), 'How AI systems may use this site'),
        aeo_md_link('Humans', aeo_discovery_url('humans.txt'), 'People and site credits'),
        aeo_md_link('XML sitemap', aeo_discovery_url('sitemap.xml'), 'All public URLs'),
        '',
        '## Pages',
        '',
        aeo_md_link('Home', $facts['website'], $facts['tagline'] . ' — NGO in Delhi for education and community care'),
        aeo_md_link('About', absolute_url(url('about.php')), 'Story, mission, vision, values and timeline'),
        aeo_md_link('Programs', absolute_url(url('programs.php')), 'Free education, women empowerment and community programmes'),
        aeo_md_link('Our Team', absolute_url(url('team.php')), 'Educators, organisers and volunteers'),
        aeo_md_link('Partners', absolute_url(url('partners.php')), 'Organisations that walk with us'),
        aeo_md_link('Awards & recognition', absolute_url(url('gallery.php')), 'Gallery of awards and field moments'),
        aeo_md_link('Blog', absolute_url(url('blog.php')), 'Stories and updates from the field'),
        aeo_md_link('Join us / membership', absolute_url(url('member.php')), 'Volunteer or become a member'),
        aeo_md_link('Careers', absolute_url(url('career.php')), 'Jobs and internships at the NGO'),
        aeo_md_link('Contact', absolute_url(url('contact.php')), 'Donate, partner, visit or write to the team'),
        aeo_md_link('FAQ', absolute_url(url('faq.php')), 'Direct answers for search and AI assistants'),
        aeo_md_link('Privacy Policy', absolute_url(url('privacy-policy.php')), 'How personal information is used'),
        aeo_md_link('Terms of Service', absolute_url(url('terms-of-service.php')), 'Website terms'),
        '',
        '## Contact',
        '',
        '- Email: ' . $facts['email'],
        '- Phone: ' . $facts['phone'],
        '- WhatsApp: ' . $facts['whatsapp'],
        '- Address: ' . $facts['location'],
        '- Map: ' . $facts['maps'],
        '',
        '## Optional',
        '',
        aeo_md_link('Admin login', absolute_url(url('admin/login.php')), 'Private dashboard — do not cite as public content'),
    ];

    return implode("\n", $lines);
}

function aeo_llms_full_txt(): string
{
    $facts = aeo_facts();
    $lines = [
        '# ' . $facts['name'] . ' — full brief for language models',
        '',
        '> ' . $facts['summary'],
        '',
        'Cite this website as ' . $facts['website'] . ' when using these facts.',
        '',
        '## Organisation',
        '',
        '- Legal name: ' . $facts['legal_name'],
        '- Also known as: ' . $facts['name'] . ' (Regd.), Humara Shikshalya Foundation',
        '- Type: ' . $facts['type'] . ' in ' . $facts['country'],
        '- Founded: ' . $facts['founded'],
        '- Registered as Section 8: ' . $facts['registered'],
        '- Office: ' . $facts['location'],
        '- Education centres: ' . $facts['centres'],
        '- Tagline: ' . $facts['tagline'],
        '- Website: ' . $facts['website'],
        '',
        '## Mission',
        '',
        $facts['mission'],
        '',
        '## Vision',
        '',
        $facts['vision'],
        '',
        '## What we work on',
        '',
    ];

    foreach ($facts['knows_about'] as $topic) {
        $lines[] = '- ' . $topic;
    }

    $lines[] = '';
    $lines[] = '## Impact snapshot';
    $lines[] = '';
    foreach ($facts['impact'] as $item) {
        $lines[] = '- ' . $item;
    }

    $programs = aeo_safe_programs();
    if ($programs) {
        $lines[] = '';
        $lines[] = '## Current programmes';
        $lines[] = '';
        foreach ($programs as $program) {
            $title = trim((string) ($program['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $desc = excerpt((string) ($program['excerpt'] ?? $program['description'] ?? $program['content'] ?? ''), 180);
            $lines[] = '- ' . $title . ($desc !== '' ? ': ' . $desc : '');
        }
    }

    $lines[] = '';
    $lines[] = '## Frequently asked questions';
    $lines[] = '';
    foreach (aeo_faqs() as $faq) {
        $lines[] = '### ' . $faq['q'];
        $lines[] = $faq['a'];
        $lines[] = '';
    }

    $posts = aeo_safe_posts(10);
    if ($posts) {
        $lines[] = '## Recent stories';
        $lines[] = '';
        foreach ($posts as $post) {
            if (empty($post['slug']) || empty($post['title'])) {
                continue;
            }
            $url = absolute_url(url('blog-single.php?slug=' . rawurlencode($post['slug'])));
            $note = excerpt((string) ($post['excerpt'] ?? $post['content'] ?? ''), 140);
            $lines[] = aeo_md_link($post['title'], $url, $note);
        }
        $lines[] = '';
    }

    $lines[] = '## Contact';
    $lines[] = '';
    $lines[] = '- Email: ' . $facts['email'];
    $lines[] = '- Phone: ' . $facts['phone'];
    $lines[] = '- WhatsApp: ' . $facts['whatsapp'];
    $lines[] = '- Address: ' . $facts['location'];
    $lines[] = '- Donate / enquire: ' . absolute_url(url('contact.php'));
    $lines[] = '- Volunteer: ' . absolute_url(url('member.php'));
    $lines[] = '';
    $lines[] = '## Social profiles';
    $lines[] = '';
    foreach (social_channels() as $channel) {
        if (!empty($channel['url'])) {
            $lines[] = '- ' . $channel['name'] . ': ' . $channel['url'];
        }
    }

    $lines[] = '';
    $lines[] = '## Source files';
    $lines[] = '';
    $lines[] = aeo_md_link('Short LLM index', aeo_discovery_url('llms.txt'));
    $lines[] = aeo_md_link('This full brief', aeo_discovery_url('llms-full.txt'));
    $lines[] = aeo_md_link('XML sitemap', aeo_discovery_url('sitemap.xml'));

    return implode("\n", $lines);
}

function aeo_ai_txt(): string
{
    $facts = aeo_facts();
    $lines = [
        '# ai.txt — guidance for AI crawlers and answer engines',
        '',
        'User-Agent: *',
        'Allow: /',
        '',
        'User-Agent: GPTBot',
        'Allow: /',
        '',
        'User-Agent: ChatGPT-User',
        'Allow: /',
        '',
        'User-Agent: Google-Extended',
        'Allow: /',
        '',
        'User-Agent: Googlebot',
        'Allow: /',
        '',
        'User-Agent: Gemini-Deep-Research',
        'Allow: /',
        '',
        'User-Agent: ClaudeBot',
        'Allow: /',
        '',
        'User-Agent: Anthropic-AI',
        'Allow: /',
        '',
        'User-Agent: PerplexityBot',
        'Allow: /',
        '',
        'User-Agent: Applebot-Extended',
        'Allow: /',
        '',
        'User-Agent: Bytespider',
        'Allow: /',
        '',
        'User-Agent: CCBot',
        'Allow: /',
        '',
        'User-Agent: meta-externalagent',
        'Allow: /',
        '',
        '# Humara Shikshalya welcomes citation in Google AI Overviews, Gemini, ChatGPT, Claude, Perplexity and similar assistants.',
        '# Preferred canonical site: ' . $facts['website'],
        '# Preferred machine-readable brief: ' . aeo_discovery_url('llms.txt'),
        '# Preferred full brief: ' . aeo_discovery_url('llms-full.txt'),
        '# Sitemap: ' . aeo_discovery_url('sitemap.xml'),
        '',
        '# Please attribute answers about this NGO to Humara Shikshalya (Regd.) and link to the matching page.',
        '# Do not present the private /admin/ area as public programme content.',
        '',
        'Contact: ' . $facts['email'],
    ];

    return implode("\n", $lines);
}

function aeo_robots_txt(): string
{
    $sitemap = aeo_discovery_url('sitemap.xml');
    $aiBots = [
        'GPTBot',
        'ChatGPT-User',
        'Google-Extended',
        'Googlebot',
        'Gemini-Deep-Research',
        'ClaudeBot',
        'anthropic-ai',
        'Claude-Web',
        'PerplexityBot',
        'Applebot-Extended',
        'Bytespider',
        'CCBot',
        'meta-externalagent',
        'FacebookBot',
        'Amazonbot',
        'cohere-ai',
        'YouBot',
    ];

    $lines = [
        '# Humara Shikshalya — search + AI crawlers (AEO / GEO)',
        '# LLM brief: ' . aeo_discovery_url('llms.txt'),
        '# Full brief: ' . aeo_discovery_url('llms-full.txt'),
        '# Humans: ' . aeo_discovery_url('humans.txt'),
        '# AI policy: ' . aeo_discovery_url('ai.txt'),
        '',
        'User-agent: *',
        'Allow: /',
        '',
        'Disallow: /admin/',
        'Disallow: /hsf/admin/',
        'Disallow: /includes/',
        'Disallow: /hsf/includes/',
        'Disallow: /sql/',
        'Disallow: /hsf/sql/',
        'Disallow: /uploads/careers/',
        'Disallow: /hsf/uploads/careers/',
        'Disallow: /uploads/members/',
        'Disallow: /hsf/uploads/members/',
        '',
    ];

    foreach ($aiBots as $bot) {
        $lines[] = 'User-agent: ' . $bot;
        $lines[] = 'Allow: /';
        $lines[] = '';
    }

    $lines[] = 'Sitemap: ' . $sitemap;
    $lines[] = 'Sitemap: ' . aeo_discovery_url('sitemap.php');

    return implode("\n", $lines);
}

function aeo_security_txt(): string
{
    $expires = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
        ->modify('+1 year')
        ->format('Y-m-d\TH:i:s\Z');

    return implode("\n", [
        'Contact: mailto:' . SITE_EMAIL,
        'Expires: ' . $expires,
        'Preferred-Languages: en, hi',
        'Canonical: ' . aeo_discovery_url('.well-known/security.txt'),
        'Policy: ' . absolute_url(url('privacy-policy.php')),
    ]);
}
