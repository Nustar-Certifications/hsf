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
ensure_member_applications_table();
$testimonials = (int) db()->query("SELECT COUNT(*) FROM testimonials WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$teamCount = (int) db()->query("SELECT COUNT(*) FROM team_members WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$programCount = (int) db()->query("SELECT COUNT(*) FROM programs WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$galleryCount = (int) db()->query("SELECT COUNT(*) FROM gallery_images WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$partnerCount = (int) db()->query("SELECT COUNT(*) FROM partners WHERE status = 'published' AND deleted_at IS NULL")->fetchColumn();
$messages = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE deleted_at IS NULL')->fetchColumn();
$members = (int) db()->query('SELECT COUNT(*) FROM member_applications WHERE deleted_at IS NULL')->fetchColumn();
$trashTotal = trash_count();
$recent = db()->query('SELECT * FROM posts WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5')->fetchAll();
$recentTestimonials = db()->query('SELECT * FROM testimonials WHERE deleted_at IS NULL ORDER BY sort_order ASC, id DESC LIMIT 5')->fetchAll();
$recentMessages = db()->query('SELECT * FROM contact_messages WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5')->fetchAll();
$recentMembers = db()->query('SELECT * FROM member_applications WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5')->fetchAll();
?>

<h1>Welcome back</h1>
<p class="lead">Manage stories, testimonials, team, programs, gallery, partners, messages and member applications from one place.</p>

<div class="stat-grid">
    <article>
        <span><?= $postCount ?></span>
        <p>Total posts</p>
    </article>
    <article>
        <span><?= $published ?></span>
        <p>Published</p>
    </article>
    <article>
        <span><?= $testimonials ?></span>
        <p>Testimonials</p>
    </article>
    <article>
        <span><?= $teamCount ?></span>
        <p>Team members</p>
    </article>
    <article>
        <span><?= $programCount ?></span>
        <p>Programs</p>
    </article>
    <article>
        <span><?= $galleryCount ?></span>
        <p>Gallery photos</p>
    </article>
    <article>
        <span><?= $partnerCount ?></span>
        <p>Partners</p>
    </article>
    <article>
        <span><?= $messages ?></span>
        <p>Contact messages</p>
    </article>
    <article>
        <span><?= $members ?></span>
        <p>Member applications</p>
    </article>
    <a href="<?= url('admin/trash.php') ?>" class="stat-link">
        <article>
            <span><?= $trashTotal ?></span>
            <p>In trash</p>
        </article>
    </a>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Recent stories</h2>
        <a class="btn" href="<?= url('admin/post-form.php') ?>">Add story</a>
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

<div class="panel">
    <div class="panel-head">
        <h2>Testimonials</h2>
        <a class="btn" href="<?= url('admin/testimonials.php') ?>">Manage</a>
    </div>
    <?php if (!$recentTestimonials): ?>
        <p>No testimonials yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Name</th><th>Role</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentTestimonials as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?></td>
                    <td><?= e($row['role']) ?></td>
                    <td><span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Our Team</h2>
        <a class="btn" href="<?= url('admin/team.php') ?>">Manage</a>
    </div>
    <p><?= $teamCount ?> published team member<?= $teamCount === 1 ? '' : 's' ?> on the Our Team page.</p>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Programs</h2>
        <a class="btn" href="<?= url('admin/programs.php') ?>">Manage</a>
    </div>
    <p><?= $programCount ?> published program<?= $programCount === 1 ? '' : 's' ?>. First 3 appear on the homepage.</p>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Gallery</h2>
        <a class="btn" href="<?= url('admin/gallery.php') ?>">Manage</a>
    </div>
    <p><?= $galleryCount ?> published photo<?= $galleryCount === 1 ? '' : 's' ?>. First 4 appear on the homepage.</p>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Partners</h2>
        <a class="btn" href="<?= url('admin/partners.php') ?>">Manage</a>
    </div>
    <p><?= $partnerCount ?> published partner logo<?= $partnerCount === 1 ? '' : 's' ?> on the homepage.</p>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Latest queries</h2>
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
                    <td><?= e($row['name']) ?><br><span style="color:#5d6b7c;font-size:13px"><?= e($row['email']) ?></span></td>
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
                    <td><?= e($row['name']) ?><br><span style="color:#5d6b7c;font-size:13px"><?= e($row['email']) ?></span></td>
                    <td><?= e($row['occupation']) ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
