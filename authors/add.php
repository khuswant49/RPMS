<?php
/**
 * authors/add.php — Add a new author (admin only)
 * Creates a linked user account + author record + emails
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Add Author';
$errors = [];
$form = ['Name' => '', 'Affiliation' => '', 'username' => '', 'password' => ''];
$emails = [''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Name']        = trim($_POST['Name'] ?? '');
    $form['Affiliation'] = trim($_POST['Affiliation'] ?? '');
    $form['username']    = trim($_POST['username'] ?? '');
    $form['password']    = trim($_POST['password'] ?? '');
    $emails = array_filter(array_map('trim', $_POST['emails'] ?? []), fn($e) => $e !== '');

    if ($form['Name'] === '')     $errors[] = 'Author name is required.';
    if ($form['username'] === '') $errors[] = 'Username is required.';
    if (strlen($form['password']) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (empty($emails))           $errors[] = 'At least one email is required.';

    // Check username uniqueness
    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $chk->execute([$form['username']]);
        if ($chk->fetchColumn() > 0) $errors[] = 'Username already taken.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // Create user
            $insU = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, "author")');
            $insU->execute([$form['username'], password_hash($form['password'], PASSWORD_BCRYPT)]);
            $userId = (int) $pdo->lastInsertId();

            // Create author
            $insA = $pdo->prepare('INSERT INTO author (Name, Affiliation, user_id) VALUES (?, ?, ?)');
            $insA->execute([$form['Name'], $form['Affiliation'], $userId]);
            $authorId = (int) $pdo->lastInsertId();

            // Create emails
            $insE = $pdo->prepare('INSERT INTO author_email (Author_ID, Email) VALUES (?, ?)');
            foreach ($emails as $email) {
                $insE->execute([$authorId, $email]);
            }

            $pdo->commit();
            flash('success', 'Author "' . $form['Name'] . '" added successfully.');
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
        <h2 class="card-title">✍️ Add Author</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;border-radius:8px;">
        ❌ <?= e(implode(' ', $errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="add.php" novalidate>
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
                    <label class="form-label" for="username">Login Username <span class="required">*</span></label>
                    <input type="text" id="username" name="username" class="form-control" value="<?= e($form['username']) ?>" autocomplete="off" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password <span class="required">*</span></label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" required>
                    <span class="form-hint">Minimum 6 characters</span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Addresses <span class="required">*</span></label>
                <div class="email-list" id="emailList">
                    <?php foreach ($emails as $idx => $em): ?>
                    <div class="email-row">
                        <input type="email" name="emails[]" class="form-control" value="<?= e($em) ?>" placeholder="author@example.com">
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
            <button type="submit" class="btn btn-primary">✅ Add Author</button>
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
