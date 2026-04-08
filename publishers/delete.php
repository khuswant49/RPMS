<?php
/**
 * publishers/delete.php — Delete publisher (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pStmt = $pdo->prepare('SELECT * FROM publisher WHERE Publisher_ID = ?');
$pStmt->execute([$id]);
$publisher = $pStmt->fetch();
if (!$publisher) { flash('error','Publisher not found.'); redirect(base_url('publishers/index.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $pdo->prepare('DELETE FROM publisher WHERE Publisher_ID = ?')->execute([$id]);
    flash('success','Publisher deleted.');
    redirect(base_url('publishers/index.php'));
}

$pageTitle = 'Delete Publisher';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="confirm-box">
    <h2>🗑️ Delete Publisher?</h2>
    <p>Delete publisher: <strong><?= e($publisher['Name']) ?></strong>?</p>
    <p class="text-muted" style="font-size:.85rem;">Associated journals will also be removed.</p>
    <form method="POST" action="delete.php?id=<?= $id ?>">
        <div class="btn-group flex-center">
            <button type="submit" name="confirm" class="btn btn-danger">Yes, Delete</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
