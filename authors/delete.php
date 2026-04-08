<?php
/**
 * authors/delete.php — Delete author (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM author WHERE Author_ID = ?');
$stmt->execute([$id]);
$author = $stmt->fetch();

if (!$author) {
    flash('error', 'Author not found.');
    redirect(base_url('authors/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    // Delete user (cascades to author → author_email, writes)
    $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$author['user_id']]);
    flash('success', 'Author deleted successfully.');
    redirect(base_url('authors/index.php'));
}

$pageTitle = 'Delete Author';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="confirm-box">
    <h2>🗑️ Delete Author?</h2>
    <p>This will permanently delete author <strong><?= e($author['Name']) ?></strong> and their login account.</p>
    <form method="POST" action="delete.php?id=<?= $id ?>">
        <div class="btn-group flex-center">
            <button type="submit" name="confirm" class="btn btn-danger">Yes, Delete</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
