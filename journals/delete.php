<?php
/**
 * journals/delete.php — Delete journal (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM journal WHERE Journal_ID = ?');
$stmt->execute([$id]);
$journal = $stmt->fetch();
if (!$journal) { flash('error','Journal not found.'); redirect(base_url('journals/index.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $pdo->prepare('DELETE FROM journal WHERE Journal_ID = ?')->execute([$id]);
    flash('success','Journal deleted.');
    redirect(base_url('journals/index.php'));
}

$pageTitle = 'Delete Journal';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="confirm-box">
    <h2>🗑️ Delete Journal?</h2>
    <p>This will delete journal: <strong><?= e($journal['Name']) ?></strong></p>
    <form method="POST" action="delete.php?id=<?= $id ?>">
        <div class="btn-group flex-center">
            <button type="submit" name="confirm" class="btn btn-danger">Yes, Delete</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
