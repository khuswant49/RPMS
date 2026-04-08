<?php
/**
 * authors/index.php — List all authors (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Authors';

$authors = $pdo->query(
    'SELECT a.Author_ID, a.Name, a.Affiliation,
            GROUP_CONCAT(ae.Email ORDER BY ae.Email SEPARATOR ", ") AS Emails
     FROM author a
     LEFT JOIN author_email ae ON a.Author_ID = ae.Author_ID
     GROUP BY a.Author_ID
     ORDER BY a.Name'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">✍️ Authors</h2>
        <a href="add.php" class="btn btn-primary">+ Add Author</a>
    </div>
    <div class="table-wrap">
    <?php if (empty($authors)): ?>
        <p class="table-empty">No authors found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Affiliation</th>
                <th>Emails</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($authors as $i => $a): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($a['Name']) ?></td>
                <td><?= e($a['Affiliation'] ?? '—') ?></td>
                <td style="font-size:.85rem;"><?= e($a['Emails'] ?? '—') ?></td>
                <td>
                    <div class="btn-group">
                        <a href="edit.php?id=<?= $a['Author_ID'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                        <a href="delete.php?id=<?= $a['Author_ID'] ?>" class="btn btn-danger btn-sm">🗑️ Delete</a>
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
