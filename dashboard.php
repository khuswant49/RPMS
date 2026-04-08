<?php
/**
 * dashboard.php — Role-based dashboard with stats
 */
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$role   = $_SESSION['role'];
$userId = (int) $_SESSION['user_id'];
$pageTitle = 'Dashboard';

/* ── Fetch stats based on role ── */
if ($role === 'admin') {
    $stats = [];
    $stats['papers']     = $pdo->query('SELECT COUNT(*) FROM research_paper')->fetchColumn();
    $stats['authors']    = $pdo->query('SELECT COUNT(*) FROM author')->fetchColumn();
    $stats['reviewers']  = $pdo->query('SELECT COUNT(*) FROM reviewer')->fetchColumn();
    $stats['journals']   = $pdo->query('SELECT COUNT(*) FROM journal')->fetchColumn();
    $stats['publishers'] = $pdo->query('SELECT COUNT(*) FROM publisher')->fetchColumn();
    $stats['reviews']    = $pdo->query('SELECT COUNT(*) FROM review')->fetchColumn();

    // Recent papers
    $recentPapers = $pdo->query(
        'SELECT rp.Paper_ID, rp.Title, rp.Status, rp.Submission_Date, j.Name AS Journal, rp.file_path
         FROM research_paper rp
         LEFT JOIN journal j ON rp.Journal_ID = j.Journal_ID
         ORDER BY rp.Submission_Date DESC
         LIMIT 5'
    )->fetchAll();

} elseif ($role === 'author') {
    // Find author linked to user
    $authorRow = $pdo->prepare('SELECT Author_ID FROM author WHERE user_id = ?');
    $authorRow->execute([$userId]);
    $authorId  = $authorRow->fetchColumn();

    $stats = ['total' => 0, 'accepted' => 0, 'rejected' => 0, 'pending' => 0];
    $recentPapers = [];

    if ($authorId) {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM writes WHERE Author_ID = ?'
        );
        $st->execute([$authorId]);
        $stats['total'] = (int) $st->fetchColumn();

        foreach (['accepted','rejected'] as $s) {
            $st2 = $pdo->prepare(
                'SELECT COUNT(*) FROM research_paper rp
                 JOIN writes w ON rp.Paper_ID = w.Paper_ID
                 WHERE w.Author_ID = ? AND rp.Status = ?'
            );
            $st2->execute([$authorId, $s]);
            $stats[$s] = (int) $st2->fetchColumn();
        }
        $stats['pending'] = $stats['total'] - $stats['accepted'] - $stats['rejected'];

        $stR = $pdo->prepare(
            'SELECT rp.Paper_ID, rp.Title, rp.Status, rp.Submission_Date, j.Name AS Journal, rp.file_path
             FROM research_paper rp
             JOIN writes w ON rp.Paper_ID = w.Paper_ID
             LEFT JOIN journal j ON rp.Journal_ID = j.Journal_ID
             WHERE w.Author_ID = ?
             ORDER BY rp.Submission_Date DESC
             LIMIT 5'
        );
        $stR->execute([$authorId]);
        $recentPapers = $stR->fetchAll();
    }

} elseif ($role === 'reviewer') {
    $revRow = $pdo->prepare('SELECT Reviewer_ID FROM reviewer WHERE user_id = ?');
    $revRow->execute([$userId]);
    $reviewerId = $revRow->fetchColumn();

    $stats = ['assigned' => 0, 'pending' => 0, 'completed' => 0];
    $recentPapers = [];

    if ($reviewerId) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM review WHERE Reviewer_ID = ?');
        $st->execute([$reviewerId]);
        $stats['completed'] = (int) $st->fetchColumn();

        // Papers not yet reviewed by this reviewer
        $st2 = $pdo->prepare(
            'SELECT COUNT(*) FROM research_paper rp
             WHERE rp.Paper_ID NOT IN (SELECT Paper_ID FROM review WHERE Reviewer_ID = ?)'
        );
        $st2->execute([$reviewerId]);
        $stats['assigned']  = (int) $st2->fetchColumn();
        $stats['pending']   = 0;

        $stR = $pdo->prepare(
            'SELECT rp.Paper_ID, rp.Title, rp.Status, r.Rating, r.Decision, rp.file_path
             FROM review r
             JOIN research_paper rp ON r.Paper_ID = rp.Paper_ID
             WHERE r.Reviewer_ID = ?
             ORDER BY r.Review_ID DESC
             LIMIT 5'
        );
        $stR->execute([$reviewerId]);
        $recentPapers = $stR->fetchAll();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="welcome-banner">
    <div class="welcome-text">
        <h2>Welcome back, <?= e($_SESSION['username']) ?>!</h2>
        <p>Here's an overview of your Research Paper Management workspace.</p>
    </div>
    <span class="welcome-badge"><?= ucfirst(e($role)) ?></span>
</div>

<!-- ── ADMIN STATS ── -->
<?php if ($role === 'admin'): ?>
<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">📄</span>
        <span class="stat-value"><?= $stats['papers'] ?></span>
        <span class="stat-label">Total Papers</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">✍️</span>
        <span class="stat-value"><?= $stats['authors'] ?></span>
        <span class="stat-label">Authors</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">⭐</span>
        <span class="stat-value"><?= $stats['reviewers'] ?></span>
        <span class="stat-label">Reviewers</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">📚</span>
        <span class="stat-value"><?= $stats['journals'] ?></span>
        <span class="stat-label">Journals</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">🏢</span>
        <span class="stat-value"><?= $stats['publishers'] ?></span>
        <span class="stat-label">Publishers</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">📝</span>
        <span class="stat-value"><?= $stats['reviews'] ?></span>
        <span class="stat-label">Reviews</span>
    </div>
</div>

<?php elseif ($role === 'author'): ?>
<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">📄</span>
        <span class="stat-value"><?= $stats['total'] ?></span>
        <span class="stat-label">My Papers</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">✅</span>
        <span class="stat-value"><?= $stats['accepted'] ?></span>
        <span class="stat-label">Accepted</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">❌</span>
        <span class="stat-value"><?= $stats['rejected'] ?></span>
        <span class="stat-label">Rejected</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">⏳</span>
        <span class="stat-value"><?= $stats['pending'] ?></span>
        <span class="stat-label">Pending</span>
    </div>
</div>

<?php elseif ($role === 'reviewer'): ?>
<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">📋</span>
        <span class="stat-value"><?= $stats['assigned'] ?></span>
        <span class="stat-label">Assigned Papers</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">✅</span>
        <span class="stat-value"><?= $stats['completed'] ?></span>
        <span class="stat-label">Reviews Done</span>
    </div>
</div>
<?php endif; ?>

<!-- ── Recent activity table ── -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <?= $role === 'reviewer' ? '📋 Recent Reviews' : '📄 Recent Papers' ?>
        </h2>
        <div>
            <?php if ($role !== 'reviewer'): ?>
            <a href="<?= base_url('papers/index.php') ?>" class="btn btn-secondary btn-sm">View All</a>
            <?php else: ?>
            <a href="<?= base_url('reviews/add.php') ?>" class="btn btn-primary btn-sm" style="margin-right:8px;">+ Submit New Review</a>
            <a href="<?= base_url('reviews/index.php') ?>" class="btn btn-secondary btn-sm">View All</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-wrap">
    <?php if (empty($recentPapers)): ?>
        <p class="table-empty">No records found yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <?php if ($role !== 'reviewer'): ?>
                    <th>Journal</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <?php else: ?>
                    <th>Rating</th>
                    <th>Decision</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentPapers as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="truncate">
                        <?= e($row['Title']) ?>
                        <?php if (!empty($row['file_path'])): ?>
                            <a href="<?= base_url(e($row['file_path'])) ?>" target="_blank" style="margin-left: 5px; font-size: 0.8rem;">📥 File</a>
                        <?php endif; ?>
                    </td>
                    <?php if ($role !== 'reviewer'): ?>
                    <td><?= e($row['Journal'] ?? '—') ?></td>
                    <td><?= e($row['Submission_Date']) ?></td>
                    <td><span class="badge badge-<?= e($row['Status']) ?>"><?= e(str_replace('_', ' ', $row['Status'])) ?></span></td>
                    <?php else: ?>
                    <td><span class="rating-bar"><?= (int)$row['Rating'] ?></span></td>
                    <td><span class="badge badge-<?= e($row['Decision']) ?>"><?= e($row['Decision']) ?></span></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
