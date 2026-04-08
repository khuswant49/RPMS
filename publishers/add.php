<?php
/**
 * publishers/add.php — Add publisher (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Add Publisher';
$errors = [];
$form = ['Name' => '', 'Address' => '', 'Website' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Name']    = trim($_POST['Name'] ?? '');
    $form['Address'] = trim($_POST['Address'] ?? '');
    $form['Website'] = trim($_POST['Website'] ?? '');

    if ($form['Name'] === '') $errors[] = 'Publisher name is required.';
    if ($form['Website'] !== '' && !filter_var($form['Website'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Website must be a valid URL.';
    }

    if (empty($errors)) {
        $pdo->prepare('INSERT INTO publisher (Name, Address, Website) VALUES (?, ?, ?)')
            ->execute([$form['Name'], $form['Address'] ?: null, $form['Website'] ?: null]);
        flash('success', 'Publisher added successfully.');
        redirect(base_url('publishers/index.php'));
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">🏢 Add Publisher</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>
    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;border-radius:8px;">❌ <?= e(implode(' ', $errors)) ?></div>
    <?php endif; ?>
    <form method="POST" action="add.php" novalidate>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="Name">Publisher Name <span class="required">*</span></label>
                <input type="text" id="Name" name="Name" class="form-control" value="<?= e($form['Name']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="Address">Address</label>
                <textarea id="Address" name="Address" class="form-control" style="min-height:80px;"><?= e($form['Address']) ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label" for="Website">Website URL</label>
                <input type="url" id="Website" name="Website" class="form-control" value="<?= e($form['Website']) ?>" placeholder="https://example.com">
            </div>
        </div>
        <div class="form-actions mt-2">
            <button type="submit" class="btn btn-primary">✅ Add Publisher</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
