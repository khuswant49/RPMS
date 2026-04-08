<?php
/**
 * publishers/index.php — List publishers (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Publishers';
$publishers = $pdo->query('SELECT * FROM publisher ORDER BY Name')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">🏢 Publishers</h2>
        <a href="add.php" class="btn btn-primary">+ Add Publisher</a>
    </div>
    <div class="table-wrap">
    <?php if (empty($publishers)): ?>
        <p class="table-empty">No publishers found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Address</th>
                <th>Website</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($publishers as $i => $p): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($p['Name']) ?></td>
                <td><?= e($p['Address'] ?? '—') ?></td>
                <td>
                    <?php if (!empty($p['Website'])): ?>
                    <a href="<?= e($p['Website']) ?>" target="_blank" rel="noopener">🔗 Visit</a>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                    <div class="btn-group">
                        <a href="edit.php?id=<?= $p['Publisher_ID'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                        <a href="delete.php?id=<?= $p['Publisher_ID'] ?>" class="btn btn-danger btn-sm">🗑️ Delete</a>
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
