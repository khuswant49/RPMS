<?php
/**
 * reviews/add.php — Add a new review
 * Admin: select any paper & reviewer
 * Reviewer: paper dropdown, reviewer pre-selected to self
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['admin', 'reviewer']);

$pageTitle = 'Add Review';
$role   = $_SESSION['role'];
$userId = (int) $_SESSION['user_id'];
$errors = [];
$form   = ['Paper_ID' => '', 'Reviewer_ID' => '', 'Rating' => 5, 'Comments' => '', 'Decision' => 'revise'];

// Reviewer's own ID
$selfReviewerId = null;
if ($role === 'reviewer') {
    $rStmt = $pdo->prepare('SELECT Reviewer_ID FROM reviewer WHERE user_id = ?');
    $rStmt->execute([$userId]);
    $selfReviewerId = $rStmt->fetchColumn();
}

if ($role === 'reviewer') {
    $pStmt = $pdo->prepare('SELECT Paper_ID, Title FROM research_paper WHERE Paper_ID NOT IN (SELECT Paper_ID FROM review WHERE Reviewer_ID = ?) ORDER BY Title');
    $pStmt->execute([$selfReviewerId]);
    $papers = $pStmt->fetchAll();
} else {
    $papers = $pdo->query('SELECT Paper_ID, Title FROM research_paper ORDER BY Title')->fetchAll();
}
$reviewers = $role === 'admin'
    ? $pdo->query('SELECT Reviewer_ID, Name FROM reviewer ORDER BY Name')->fetchAll()
    : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Paper_ID']    = (int) ($_POST['Paper_ID'] ?? 0);
    $form['Reviewer_ID'] = $role === 'admin' ? (int) ($_POST['Reviewer_ID'] ?? 0) : (int) $selfReviewerId;
    $form['Rating']      = (int) ($_POST['Rating'] ?? 5);
    $form['Comments']    = trim($_POST['Comments'] ?? '');
    $form['Decision']    = $_POST['Decision'] ?? 'revise';

    if (!$form['Paper_ID'])    $errors[] = 'Please select a paper.';
    if (!$form['Reviewer_ID']) $errors[] = 'Reviewer is required.';
    if ($form['Rating'] < 1 || $form['Rating'] > 10) $errors[] = 'Rating must be 1–10.';
    if (!in_array($form['Decision'], ['accept','reject','revise'], true)) $errors[] = 'Invalid decision.';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                'INSERT INTO review (Reviewer_ID, Paper_ID, Rating, Comments, Decision) VALUES (?, ?, ?, ?, ?)'
            );
            $ins->execute([$form['Reviewer_ID'], $form['Paper_ID'], $form['Rating'], $form['Comments'], $form['Decision']]);

            // Update paper status based on review decision
            if ($form['Decision'] === 'accept') {
                $upd = $pdo->prepare('UPDATE research_paper SET Status = "accepted" WHERE Paper_ID = ?');
                $upd->execute([$form['Paper_ID']]);
            } elseif ($form['Decision'] === 'reject') {
                $upd = $pdo->prepare('UPDATE research_paper SET Status = "rejected" WHERE Paper_ID = ?');
                $upd->execute([$form['Paper_ID']]);
            }
            // 'revise' keeps the paper in its current status (under_review)

            $pdo->commit();
            flash('success', 'Review submitted successfully.');
            redirect(base_url('reviews/index.php'));
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">⭐ Add Review</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;border-radius:8px;">
        ❌ <?= e(implode(' ', $errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="add.php" novalidate>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="Paper_ID">Paper <span class="required">*</span></label>
                <select id="Paper_ID" name="Paper_ID" class="form-control" required>
                    <option value="">— Select Paper —</option>
                    <?php foreach ($papers as $p): ?>
                    <option value="<?= $p['Paper_ID'] ?>" <?= $form['Paper_ID'] == $p['Paper_ID'] ? 'selected' : '' ?>><?= e($p['Title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($role === 'admin'): ?>
            <div class="form-group">
                <label class="form-label" for="Reviewer_ID">Reviewer <span class="required">*</span></label>
                <select id="Reviewer_ID" name="Reviewer_ID" class="form-control" required>
                    <option value="">— Select Reviewer —</option>
                    <?php foreach ($reviewers as $rv): ?>
                    <option value="<?= $rv['Reviewer_ID'] ?>" <?= $form['Reviewer_ID'] == $rv['Reviewer_ID'] ? 'selected' : '' ?>><?= e($rv['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="Rating">Rating (1–10) <span class="required">*</span></label>
                    <input type="number" id="Rating" name="Rating" class="form-control" min="1" max="10"
                           value="<?= (int)$form['Rating'] ?>" required>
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
            <button type="submit" class="btn btn-primary">✅ Submit Review</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
