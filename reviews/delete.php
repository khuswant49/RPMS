<?php
/**
 * reviews/delete.php — Delete a review (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare(
    'SELECT r.*, rp.Title AS Paper FROM review r
     JOIN research_paper rp ON r.Paper_ID = rp.Paper_ID
     WHERE r.Review_ID = ?'
);
$stmt->execute([$id]);
$review = $stmt->fetch();

if (!$review) {
    flash('error', 'Review not found.');
    redirect(base_url('reviews/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $pdo->prepare('DELETE FROM review WHERE Review_ID = ?')->execute([$id]);
    flash('success', 'Review deleted.');
    redirect(base_url('reviews/index.php'));
}

$pageTitle = 'Delete Review';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="confirm-box">
    <h2>🗑️ Delete Review?</h2>
    <p>Delete the review for paper:<br><strong><?= e($review['Paper']) ?></strong></p>
    <form method="POST" action="delete.php?id=<?= $id ?>">
        <div class="btn-group flex-center">
            <button type="submit" name="confirm" class="btn btn-danger">Yes, Delete</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
