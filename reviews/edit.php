<?php
/**
 * reviews/edit.php — Edit a review
 * Reviewer can edit only their own; Admin can edit any
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['admin', 'reviewer']);

$pageTitle = 'Edit Review';
$role   = $_SESSION['role'];
$userId = (int) $_SESSION['user_id'];
$errors = [];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    'SELECT r.*, rv.user_id AS reviewer_user_id, rv.Name AS Reviewer, rp.Title AS Paper
     FROM review r
     JOIN reviewer rv ON r.Reviewer_ID = rv.Reviewer_ID
     JOIN research_paper rp ON r.Paper_ID = rp.Paper_ID
     WHERE r.Review_ID = ?'
);
$stmt->execute([$id]);
$review = $stmt->fetch();

if (!$review) {
    flash('error', 'Review not found.');
    redirect(base_url('reviews/index.php'));
}

// Reviewers can only edit their own
if ($role === 'reviewer' && (int) $review['reviewer_user_id'] !== $userId) {
    flash('error', 'You cannot edit this review.');
    redirect(base_url('reviews/index.php'));
}

$form = $review;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Rating']   = (int) ($_POST['Rating'] ?? 5);
    $form['Comments'] = trim($_POST['Comments'] ?? '');
    $form['Decision'] = $_POST['Decision'] ?? 'revise';

    if ($form['Rating'] < 1 || $form['Rating'] > 10) $errors[] = 'Rating must be 1–10.';
    if (!in_array($form['Decision'], ['accept','reject','revise'], true)) $errors[] = 'Invalid decision.';

    if (empty($errors)) {
        $pdo->prepare('UPDATE review SET Rating=?, Comments=?, Decision=? WHERE Review_ID=?')
            ->execute([$form['Rating'], $form['Comments'], $form['Decision'], $id]);
        flash('success', 'Review updated successfully.');
        redirect(base_url('reviews/index.php'));
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">✏️ Edit Review</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>

    <div style="background:var(--accent-light);border-radius:var(--radius-sm);padding:.85rem 1rem;margin-bottom:1.2rem;font-size:.88rem;color:var(--text-secondary);">
        📄 <strong>Paper:</strong> <?= e($review['Paper']) ?> &nbsp;|&nbsp;
        👤 <strong>Reviewer:</strong> <?= e($review['Reviewer']) ?>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;border-radius:8px;">
        ❌ <?= e(implode(' ', $errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= $id ?>" novalidate>
        <div class="form-grid">
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="Rating">Rating (1–10) <span class="required">*</span></label>
                    <input type="number" id="Rating" name="Rating" class="form-control" min="1" max="10" value="<?= (int)$form['Rating'] ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="Decision">Decision <span class="required">*</span></label>
                    <select id="Decision" name="Decision" class="form-control" required>
                        <?php foreach (['accept','reject','revise'] as $d): ?>
                        <option value="<?= $d ?>" <?= $form['Decision'] === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="Comments">Comments</label>
                <textarea id="Comments" name="Comments" class="form-control"><?= e($form['Comments']) ?></textarea>
            </div>
        </div>
        <div class="form-actions mt-2">
            <button type="submit" class="btn btn-primary">💾 Save Changes</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
