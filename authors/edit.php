<?php
/**
 * authors/edit.php — Edit author details + emails (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Edit Author';
$errors = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$aStmt = $pdo->prepare('SELECT a.*, u.username FROM author a JOIN users u ON a.user_id = u.user_id WHERE a.Author_ID = ?');
$aStmt->execute([$id]);
$author = $aStmt->fetch();

if (!$author) {
    flash('error', 'Author not found.');
    redirect(base_url('authors/index.php'));
}

$eStmt = $pdo->prepare('SELECT Email FROM author_email WHERE Author_ID = ?');
$eStmt->execute([$id]);
$emails = $eStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($emails)) $emails = [''];

$form = ['Name' => $author['Name'], 'Affiliation' => $author['Affiliation'], 'username' => $author['username']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Name']        = trim($_POST['Name'] ?? '');
    $form['Affiliation'] = trim($_POST['Affiliation'] ?? '');
    $newPassword         = trim($_POST['password'] ?? '');
    $emails = array_filter(array_map('trim', $_POST['emails'] ?? []), fn($e) => $e !== '');

    if ($form['Name'] === '') $errors[] = 'Author name is required.';
    if (empty($emails))       $errors[] = 'At least one email is required.';
    if ($newPassword !== '' && strlen($newPassword) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE author SET Name=?, Affiliation=? WHERE Author_ID=?')
                ->execute([$form['Name'], $form['Affiliation'], $id]);

            if ($newPassword !== '') {
                $pdo->prepare('UPDATE users SET password=? WHERE user_id=?')
                    ->execute([password_hash($newPassword, PASSWORD_BCRYPT), $author['user_id']]);
            }

            $pdo->prepare('DELETE FROM author_email WHERE Author_ID=?')->execute([$id]);
            $insE = $pdo->prepare('INSERT INTO author_email (Author_ID, Email) VALUES (?, ?)');
            foreach ($emails as $email) $insE->execute([$id, $email]);

            $pdo->commit();
            flash('success', 'Author updated successfully.');
            redirect(base_url('authors/index.php'));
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
        <h2 class="card-title">✏️ Edit Author</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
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
                    <label class="form-label" for="Name">Full Name <span class="required">*</span></label>
                    <input type="text" id="Name" name="Name" class="form-control" value="<?= e($form['Name']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="Affiliation">Affiliation</label>
                    <input type="text" id="Affiliation" name="Affiliation" class="form-control" value="<?= e($form['Affiliation']) ?>">
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= e($form['username']) ?>" disabled>
                    <span class="form-hint">Username cannot be changed</span>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">New Password</label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" placeholder="Leave blank to keep current">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Email Addresses <span class="required">*</span></label>
                <div class="email-list" id="emailList">
                    <?php foreach ($emails as $idx => $em): ?>
                    <div class="email-row">
                        <input type="email" name="emails[]" class="form-control" value="<?= e($em) ?>">
                        <?php if ($idx > 0): ?>
                        <button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.remove()">✕</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-secondary btn-sm mt-1" onclick="addEmailRow()">+ Add Email</button>
            </div>
        </div>
        <div class="form-actions mt-2">
            <button type="submit" class="btn btn-primary">💾 Save Changes</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<script>
function addEmailRow() {
    const list = document.getElementById('emailList');
    const row = document.createElement('div');
    row.className = 'email-row';
    row.innerHTML = '<input type="email" name="emails[]" class="form-control" placeholder="author@example.com">'
                  + '<button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.remove()">✕</button>';
    list.appendChild(row);
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
