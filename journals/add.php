<?php
/**
 * journals/add.php — Add journal (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Add Journal';
$errors = [];
$form = ['Name' => '', 'ISSN' => '', 'Impact_Factor' => '', 'Publisher_ID' => ''];
$publishers = $pdo->query('SELECT Publisher_ID, Name FROM publisher ORDER BY Name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Name']          = trim($_POST['Name'] ?? '');
    $form['ISSN']          = trim($_POST['ISSN'] ?? '');
    $form['Impact_Factor'] = trim($_POST['Impact_Factor'] ?? '');
    $form['Publisher_ID']  = (int) ($_POST['Publisher_ID'] ?? 0);

    if ($form['Name'] === '')        $errors[] = 'Journal name is required.';
    if (!$form['Publisher_ID'])      $errors[] = 'Publisher is required.';
    if ($form['Impact_Factor'] !== '' && !is_numeric($form['Impact_Factor'])) $errors[] = 'Impact factor must be a number.';

    if (empty($errors)) {
        $pdo->prepare('INSERT INTO journal (Name, ISSN, Impact_Factor, Publisher_ID) VALUES (?, ?, ?, ?)')
            ->execute([$form['Name'], $form['ISSN'] ?: null, $form['Impact_Factor'] !== '' ? $form['Impact_Factor'] : null, $form['Publisher_ID']]);
        flash('success', 'Journal added successfully.');
        redirect(base_url('journals/index.php'));
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">📚 Add Journal</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>
    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;border-radius:8px;">❌ <?= e(implode(' ',$errors)) ?></div>
    <?php endif; ?>
    <form method="POST" action="add.php" novalidate>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="Name">Journal Name <span class="required">*</span></label>
                <input type="text" id="Name" name="Name" class="form-control" value="<?= e($form['Name']) ?>" required>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="ISSN">ISSN</label>
                    <input type="text" id="ISSN" name="ISSN" class="form-control" value="<?= e($form['ISSN']) ?>" placeholder="e.g. 1234-5678">
                </div>
                <div class="form-group">
                    <label class="form-label" for="Impact_Factor">Impact Factor</label>
                    <input type="number" step="0.001" id="Impact_Factor" name="Impact_Factor" class="form-control" value="<?= e($form['Impact_Factor']) ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="Publisher_ID">Publisher <span class="required">*</span></label>
                <select id="Publisher_ID" name="Publisher_ID" class="form-control" required>
                    <option value="">— Select Publisher —</option>
                    <?php foreach ($publishers as $p): ?>
                    <option value="<?= $p['Publisher_ID'] ?>" <?= $form['Publisher_ID'] == $p['Publisher_ID'] ? 'selected' : '' ?>><?= e($p['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions mt-2">
            <button type="submit" class="btn btn-primary">✅ Add Journal</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
