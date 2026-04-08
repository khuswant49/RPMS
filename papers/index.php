<?php
/**
 * papers/index.php — List all papers (admin sees all, author sees own)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['admin', 'author']);

$pageTitle = 'Research Papers';
$role   = $_SESSION['role'];
$userId = (int) $_SESSION['user_id'];

if ($role === 'author') {
    $authorRow = $pdo->prepare('SELECT Author_ID FROM author WHERE user_id = ?');
    $authorRow->execute([$userId]);
    $authorId = $authorRow->fetchColumn();

    if ($authorId) {
        $stmt = $pdo->prepare(
            'SELECT rp.*, j.Name AS Journal, e.Name AS Editor
             FROM research_paper rp
             JOIN writes w ON rp.Paper_ID = w.Paper_ID
             LEFT JOIN journal j ON rp.Journal_ID = j.Journal_ID
             LEFT JOIN editor  e ON rp.Editor_ID  = e.Editor_ID
             WHERE w.Author_ID = ?
             ORDER BY rp.Submission_Date DESC'
        );
        $stmt->execute([$authorId]);
    } else {
        $stmt = $pdo->query('SELECT * FROM research_paper WHERE 1=0'); // empty
    }
} else {
    $stmt = $pdo->query(
        'SELECT rp.*, j.Name AS Journal, e.Name AS Editor,
                GROUP_CONCAT(a.Name ORDER BY a.Name SEPARATOR ", ") AS Authors
         FROM research_paper rp
         LEFT JOIN journal j  ON rp.Journal_ID = j.Journal_ID
         LEFT JOIN editor  e  ON rp.Editor_ID  = e.Editor_ID
         LEFT JOIN writes  w  ON rp.Paper_ID   = w.Paper_ID
         LEFT JOIN author  a  ON w.Author_ID   = a.Author_ID
         GROUP BY rp.Paper_ID
         ORDER BY rp.Submission_Date DESC'
    );
}
$papers = $stmt->fetchAll();

// For admin: check which papers are already published
$publishedPaperIds = [];
if ($role === 'admin') {
    $pubStmt = $pdo->query('SELECT DISTINCT Paper_ID FROM publishes');
    $publishedPaperIds = $pubStmt->fetchAll(PDO::FETCH_COLUMN);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📄 Research Papers</h2>
        <div class="btn-group">
        <?php if ($role === 'author'): ?>
        <a href="publish.php" class="btn btn-primary">📤 Publish a Paper</a>
        <?php endif; ?>
        <?php if ($role === 'admin'): ?>
        <a href="add.php" class="btn btn-primary">+ Add Paper</a>
        <?php endif; ?>
        </div>
    </div>
    <div class="table-wrap">
    <?php if (empty($papers)): ?>
        <p class="table-empty">No papers found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Title</th>
                <th>Journal</th>
                <th>Submitted</th>
                <th>Status</th>
                <?php if ($role === 'admin'): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($papers as $i => $p): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td>
                    <div class="truncate" title="<?= e($p['Title']) ?>">
                        <?= e($p['Title']) ?>
                        <?php if (!empty($p['file_path'])): ?>
                            <a href="<?= base_url(e($p['file_path'])) ?>" target="_blank" style="margin-left: 5px; font-size: 0.8rem;">📥 File</a>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($p['Authors'])): ?>
                    <div class="text-muted" style="font-size:.78rem;">✍️ <?= e($p['Authors']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($p['Editor'])): ?>
                    <div class="text-muted" style="font-size:.78rem;">📝 <?= e($p['Editor']) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= e($p['Journal'] ?? '—') ?></td>
                <td><?= e($p['Submission_Date']) ?></td>
                <td><span class="badge badge-<?= e($p['Status']) ?>"><?= e(str_replace('_',' ',$p['Status'])) ?></span></td>
                <?php if ($role === 'admin'): ?>
                <td>
                    <div class="btn-group">
                        <a href="edit.php?id=<?= $p['Paper_ID'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                        <a href="delete.php?id=<?= $p['Paper_ID'] ?>" class="btn btn-danger btn-sm">🗑️ Delete</a>
                        <?php if ($p['Status'] === 'accepted' && !in_array($p['Paper_ID'], $publishedPaperIds)): ?>
                        <a href="publish_paper.php?id=<?= $p['Paper_ID'] ?>" class="btn btn-sm" style="background:#16a34a;color:#fff;">📤 Publish</a>
                        <?php elseif (in_array($p['Paper_ID'], $publishedPaperIds)): ?>
                        <span class="badge" style="background:#dcfce7;color:#166534;font-size:.75rem;padding:.25rem .6rem;">✅ Published</span>
                        <?php endif; ?>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
