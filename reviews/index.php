<?php
/**
 * reviews/index.php — List reviews
 * Admin sees all; reviewer sees only their own
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['admin', 'reviewer']);

$pageTitle = 'Reviews';
$role   = $_SESSION['role'];
$userId = (int) $_SESSION['user_id'];

if ($role === 'reviewer') {
    $revRow = $pdo->prepare('SELECT Reviewer_ID FROM reviewer WHERE user_id = ?');
    $revRow->execute([$userId]);
    $reviewerId = $revRow->fetchColumn();

    if ($reviewerId) {
        $stmt = $pdo->prepare(
            'SELECT r.Review_ID, r.Rating, r.Comments, r.Decision,
                    rv.Name AS Reviewer, rp.Title AS Paper, rp.file_path
             FROM review r
             JOIN reviewer rv ON r.Reviewer_ID = rv.Reviewer_ID
             JOIN research_paper rp ON r.Paper_ID = rp.Paper_ID
             WHERE r.Reviewer_ID = ?
             ORDER BY r.Review_ID DESC'
        );
        $stmt->execute([$reviewerId]);
    } else {
        $stmt = $pdo->query('SELECT * FROM review WHERE 1=0');
    }
} else {
    $stmt = $pdo->query(
        'SELECT r.Review_ID, r.Rating, r.Comments, r.Decision,
                rv.Name AS Reviewer, rp.Title AS Paper, rp.file_path
         FROM review r
         JOIN reviewer rv ON r.Reviewer_ID = rv.Reviewer_ID
         JOIN research_paper rp ON r.Paper_ID = rp.Paper_ID
         ORDER BY r.Review_ID DESC'
    );
}
$reviews = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">⭐ Reviews</h2>
        <a href="add.php" class="btn btn-primary">+ Add Review</a>
    </div>
    <div class="table-wrap">
    <?php if (empty($reviews)): ?>
        <p class="table-empty">No reviews found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Paper</th>
                <th>Reviewer</th>
                <th>Rating</th>
                <th>Decision</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($reviews as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td class="truncate" title="<?= e($r['Paper']) ?>">
                    <?= e($r['Paper']) ?>
                    <?php if (!empty($r['file_path'])): ?>
                        <a href="<?= base_url(e($r['file_path'])) ?>" target="_blank" style="margin-left: 5px; font-size: 0.8rem;">📥 File</a>
                    <?php endif; ?>
                </td>
                <td><?= e($r['Reviewer']) ?></td>
                <td><span class="rating-bar"><?= (int)$r['Rating'] ?></span></td>
                <td><span class="badge badge-<?= e($r['Decision']) ?>"><?= e($r['Decision']) ?></span></td>
                <td>
                    <div class="btn-group">
                        <a href="edit.php?id=<?= $r['Review_ID'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                        <?php if ($role === 'admin'): ?>
                        <a href="delete.php?id=<?= $r['Review_ID'] ?>" class="btn btn-danger btn-sm">🗑️ Delete</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
