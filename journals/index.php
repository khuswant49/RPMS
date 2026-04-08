<?php
/**
 * journals/index.php — List journals (admin + author can view)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['admin', 'author']);

$pageTitle = 'Journals';
$journals = $pdo->query(
    'SELECT j.*, p.Name AS Publisher
     FROM journal j
     LEFT JOIN publisher p ON j.Publisher_ID = p.Publisher_ID
     ORDER BY j.Name'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📚 Journals</h2>
        <?php if (has_role('admin')): ?>
        <a href="add.php" class="btn btn-primary">+ Add Journal</a>
        <?php endif; ?>
    </div>
    <div class="table-wrap">
    <?php if (empty($journals)): ?>
        <p class="table-empty">No journals found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>ISSN</th>
                <th>Impact Factor</th>
                <th>Publisher</th>
                <?php if (has_role('admin')): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($journals as $i => $j): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($j['Name']) ?></td>
                <td><?= e($j['ISSN'] ?? '—') ?></td>
                <td><?= $j['Impact_Factor'] !== null ? number_format($j['Impact_Factor'], 3) : '—' ?></td>
                <td><?= e($j['Publisher'] ?? '—') ?></td>
                <?php if (has_role('admin')): ?>
                <td>
                    <div class="btn-group">
                        <a href="edit.php?id=<?= $j['Journal_ID'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                        <a href="delete.php?id=<?= $j['Journal_ID'] ?>" class="btn btn-danger btn-sm">🗑️ Delete</a>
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
