<?php
/**
 * papers/delete.php — Delete paper with confirmation (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM research_paper WHERE Paper_ID = ?');
$stmt->execute([$id]);
$paper = $stmt->fetch();

if (!$paper) {
    flash('error', 'Paper not found.');
    redirect(base_url('papers/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $pdo->prepare('DELETE FROM research_paper WHERE Paper_ID = ?')->execute([$id]);
    flash('success', 'Paper deleted successfully.');
    redirect(base_url('papers/index.php'));
}

$pageTitle = 'Delete Paper';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="confirm-box">
    <h2>🗑️ Delete Paper?</h2>
    <p>You are about to permanently delete the paper:<br>
       <strong><?= e($paper['Title']) ?></strong></p>
    <p class="text-muted" style="font-size:.85rem;">This will also remove all associated reviews and writes records.</p>
    <form method="POST" action="delete.php?id=<?= $id ?>">
        <div class="btn-group flex-center">
            <button type="submit" name="confirm" class="btn btn-danger">Yes, Delete</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
