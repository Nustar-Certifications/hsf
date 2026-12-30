<?php
$adminTitle = 'Dashboard';
$adminPage = 'dashboard';
require_once __DIR__ . '/header.php';

$postCount = (int) db()->query('SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL')->fetchColumn();
$published = (int) db()->query("SELECT COUNT(*) FROM posts WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
ensure_testimonials_table();
ensure_team_members_table();
ensure_programs_table();
ensure_hero_table();
ensure_gallery_table();
ensure_partners_table();
ensure_contact_messages_table();
ensure_celebration_requests_table();
ensure_member_applications_table();
ensure_donation_receipt_requests_table();
$testimonials = (int) db()->query("SELECT COUNT(*) FROM testimonials WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$teamCount = (int) db()->query("SELECT COUNT(*) FROM team_members WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$programCount = (int) db()->query("SELECT COUNT(*) FROM programs WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$galleryCount = (int) db()->query("SELECT COUNT(*) FROM gallery_images WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$partnerCount = (int) db()->query("SELECT COUNT(*) FROM partners WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$messages = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE deleted_at IS NULL')->fetchColumn();
$celebrations = (int) db()->query('SELECT COUNT(*) FROM celebration_requests WHERE deleted_at IS NULL')->fetchColumn();
$members = (int) db()->query('SELECT COUNT(*) FROM member_applications WHERE deleted_at IS NULL')->fetchColumn();
$donationReceipts = (int) db()->query('SELECT COUNT(*) FROM donation_receipt_requests WHERE deleted_at IS NULL')->fetchColumn();
$pendingReceipts = (int) db()->query("SELECT COUNT(*) FROM donation_receipt_requests WHERE deleted_at IS NULL AND receipt_status != 'sent'")->fetchColumn();
ensure_career_applications_table();
$careerApps = (int) db()->query('SELECT COUNT(*) FROM career_applications WHERE deleted_at IS NULL')->fetchColumn();
$trashTotal = trash_count();
$recent = db()->query('SELECT * FROM posts WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5')->fetchAll();
$recentMessages = db()->query('SELECT * FROM contact_messages WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5')->fetchAll();
$recentMembers = db()->query('SELECT * FROM member_applications WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5')->fetchAll();
?>

<h1>Welcome back</h1>
<p class="lead">Stories, programs, and public pages on one side — contact, membership, and career enquiries on the other. Export any enquiry list to Excel, CSV, or PDF.</p>

<div class="dashboard-quick-links">
    <a href="<?= url('admin/messages.php') ?>">Contact enquiries</a>
    <a href="<?= url('admin/members.php') ?>">Member applications</a>
    <a href="<?= url('admin/careers.php#applications') ?>">Career applications</a>
    <a href="<?= url('admin/celebrations.php') ?>">Celebrations</a>
    <a href="<?= url('admin/donation-receipts.php') ?>">Donation receipts</a>
    <a href="<?= url('admin/donation-receipt-view.php?new=1') ?>">Generate receipt</a>
</div>

<section class="stat-section" aria-labelledby="dash-enquiries-label">
<p class="stat-section-label" id="dash-enquiries-label">Website enquiries</p>
<div class="stat-grid">
    <a href="<?= url('admin/messages.php') ?>" class="stat-link">
        <article class="stat-inbox">
            <span><?= $messages ?></span>
            <p>Contact messages</p>
        </article>
    </a>
    <a href="<?= url('admin/members.php') ?>" class="stat-link">
        <article class="stat-inbox">
            <span><?= $members ?></span>
            <p>Member applications</p>
        </article>
    </a>
    <a href="<?= url('admin/careers.php#applications') ?>" class="stat-link">
        <article class="stat-inbox">
            <span><?= $careerApps ?></span>
            <p>Career applications</p>
        </article>
    </a>
    <a href="<?= url('admin/celebrations.php') ?>" class="stat-link">
        <article>
            <span><?= $celebrations ?></span>
            <p>Celebration requests</p>
        </article>
    </a>
    <a href="<?= url('admin/donation-receipts.php') ?>" class="stat-link">
        <article class="stat-inbox">
            <span><?= $donationReceipts ?></span>
            <p>Donation receipts<?php if ($pendingReceipts > 0): ?> <em class="subtle">(<?= $pendingReceipts ?> open)</em><?php endif; ?></p>
        </article>
    </a>
</div>
</section>

<section class="stat-section" aria-labelledby="dash-content-label">
<p class="stat-section-label" id="dash-content-label">Content &amp; media</p>
<div class="stat-grid">
    <a href="<?= url('admin/blog.php') ?>" class="stat-link">
        <article>
            <span><?= $postCount ?></span>
            <p>Total posts</p>
        </article>
    </a>
    <a href="<?= url('admin/blog.php') ?>" class="stat-link">
        <article>
            <span><?= $published ?></span>
            <p>Published</p>
        </article>
    </a>
    <a href="<?= url('admin/testimonials.php') ?>" class="stat-link">
        <article>
            <span><?= $testimonials ?></span>
            <p>Testimonials</p>
        </article>
    </a>
    <a href="<?= url('admin/team.php') ?>" class="stat-link">
        <article>
            <span><?= $teamCount ?></span>
            <p>Team members</p>
        </article>
    </a>
    <a href="<?= url('admin/programs.php') ?>" class="stat-link">
        <article>
            <span><?= $programCount ?></span>
            <p>Programs</p>
        </article>
    </a>
    <a href="<?= url('admin/gallery.php') ?>" class="stat-link">
        <article>
            <span><?= $galleryCount ?></span>
            <p>Gallery photos</p>
        </article>
    </a>
    <a href="<?= url('admin/partners.php') ?>" class="stat-link">
        <article>
            <span><?= $partnerCount ?></span>
            <p>Partners</p>
        </article>
    </a>
    <a href="<?= url('admin/trash.php') ?>" class="stat-link">
        <article>
            <span><?= $trashTotal ?></span>
            <p>In trash</p>
        </article>
    </a>
</div>
</section>

<div class="dashboard-panels">
<div class="panel">
    <div class="panel-head">
        <h2>Latest contact enquiries</h2>
        <a class="btn" href="<?= url('admin/messages.php') ?>">View all</a>
    </div>
    <?php if (!$recentMessages): ?>
        <p>No contact messages yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Name</th><th>Subject</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentMessages as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?><br><span class="subtle"><?= e($row['email']) ?></span></td>
                    <td><?= e($row['subject'] ?: 'General query') ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Latest member applications</h2>
        <a class="btn" href="<?= url('admin/members.php') ?>">View all</a>
    </div>
    <?php if (!$recentMembers): ?>
        <p>No membership applications yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Name</th><th>Occupation</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentMembers as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?><br><span class="subtle"><?= e($row['email']) ?></span></td>
                    <td><?= e($row['occupation']) ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Recent stories</h2>
        <a class="btn" href="<?= url('admin/blog.php') ?>">Add story</a>
    </div>
    <?php if (!$recent): ?>
        <p>No posts yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Title</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recent as $row): ?>
                <tr>
                    <td><?= e($row['title']) ?></td>
                    <td><span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td><?= format_date($row['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>