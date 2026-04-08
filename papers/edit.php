<?php
/**
 * papers/edit.php — Edit an existing paper (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Edit Paper';
$errors = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Fetch paper
$pStmt = $pdo->prepare('SELECT * FROM research_paper WHERE Paper_ID = ?');
$pStmt->execute([$id]);
$paper = $pStmt->fetch();
if (!$paper) {
    flash('error', 'Paper not found.');
    redirect(base_url('papers/index.php'));
}

// Load dropdowns
$journals = $pdo->query('SELECT Journal_ID, Name FROM journal ORDER BY Name')->fetchAll();
$editors  = $pdo->query('SELECT Editor_ID, Name FROM editor ORDER BY Name')->fetchAll();
$authors  = $pdo->query('SELECT Author_ID, Name FROM author ORDER BY Name')->fetchAll();

// Current author from writes
$curAuthorStmt = $pdo->prepare('SELECT Author_ID FROM writes WHERE Paper_ID = ? LIMIT 1');
$curAuthorStmt->execute([$id]);
$curAuthor = $curAuthorStmt->fetchColumn();

$form = $paper;
$form['Author_ID'] = $curAuthor ?: '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Title']           = trim($_POST['Title'] ?? '');
    $form['Abstract']        = trim($_POST['Abstract'] ?? '');
    $form['Submission_Date'] = trim($_POST['Submission_Date'] ?? '');
    $form['Status']          = $_POST['Status'] ?? 'submitted';
    $form['Journal_ID']      = $_POST['Journal_ID'] ?? '';
    $form['Editor_ID']       = $_POST['Editor_ID'] ?? '';
    $form['Author_ID']       = $_POST['Author_ID'] ?? '';

    if ($form['Title'] === '')           $errors[] = 'Title is required.';
    if ($form['Submission_Date'] === '') $errors[] = 'Submission date is required.';

    $filePath = null;
    if (empty($errors) && isset($_FILES['paper_file']) && $_FILES['paper_file']['error'] === UPLOAD_ERR_OK) {
        $allowedExts = ['pdf', 'doc', 'docx'];
        $fileName = $_FILES['paper_file']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (!in_array($fileExt, $allowedExts)) {
            $errors[] = 'Invalid file type. Only PDF, DOC, and DOCX are allowed.';
        } else {
            $newFileName = uniqid('paper_') . '.' . $fileExt;
            $uploadDir = __DIR__ . '/../uploads/papers/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $destPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($_FILES['paper_file']['tmp_name'], $destPath)) {
                $filePath = 'uploads/papers/' . $newFileName;
            } else {
                $errors[] = 'Failed to save the uploaded file.';
            }
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $sql = 'UPDATE research_paper SET Title=?, Abstract=?, Submission_Date=?, Status=?, Journal_ID=?, Editor_ID=?';
            $params = [
                $form['Title'], $form['Abstract'], $form['Submission_Date'], $form['Status'],
                $form['Journal_ID'] ?: null, $form['Editor_ID'] ?: null
            ];
            
            if ($filePath) {
                $sql .= ', file_path=?';
                $params[] = $filePath;
            }
            $sql .= ' WHERE Paper_ID=?';
            $params[] = $id;

            $upd = $pdo->prepare($sql);
            $upd->execute($params);

            // Update writes (simple: delete + re-insert)
            if (!empty($form['Author_ID'])) {
                $pdo->prepare('DELETE FROM writes WHERE Paper_ID = ?')->execute([$id]);
                $pdo->prepare('INSERT INTO writes (Author_ID, Paper_ID, Write_Date) VALUES (?, ?, ?)')
                    ->execute([$form['Author_ID'], $id, $form['Submission_Date']]);
            }

            $pdo->commit();
            flash('success', 'Paper updated successfully.');
            redirect(base_url('papers/index.php'));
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
        <h2 class="card-title">✏️ Edit Paper</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;border-radius:8px;">
        ❌ <?= e(implode(' ', $errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= $id ?>" enctype="multipart/form-data" novalidate>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="Title">Title <span class="required">*</span></label>
                <input type="text" id="Title" name="Title" class="form-control" value="<?= e($form['Title']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="Abstract">Abstract</label>
                <textarea id="Abstract" name="Abstract" class="form-control"><?= e($form['Abstract']) ?></textarea>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="Submission_Date">Submission Date <span class="required">*</span></label>
                    <input type="date" id="Submission_Date" name="Submission_Date" class="form-control" value="<?= e($form['Submission_Date']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="Status">Status</label>
                    <select id="Status" name="Status" class="form-control">
                        <?php foreach (['submitted','under_review','accepted','rejected'] as $s): ?>
                        <option value="<?= $s ?>" <?= $form['Status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="Journal_ID">Journal</label>
                    <select id="Journal_ID" name="Journal_ID" class="form-control">
                        <option value="">— Select Journal —</option>
                        <?php foreach ($journals as $j): ?>
                        <option value="<?= $j['Journal_ID'] ?>" <?= $form['Journal_ID'] == $j['Journal_ID'] ? 'selected' : '' ?>><?= e($j['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="Editor_ID">Editor</label>
                    <select id="Editor_ID" name="Editor_ID" class="form-control">
                        <option value="">— Select Editor —</option>
                        <?php foreach ($editors as $ed): ?>
                        <option value="<?= $ed['Editor_ID'] ?>" <?= $form['Editor_ID'] == $ed['Editor_ID'] ? 'selected' : '' ?>><?= e($ed['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="Author_ID">Author</label>
                <select id="Author_ID" name="Author_ID" class="form-control">
                    <option value="">— Select Author —</option>
                    <?php foreach ($authors as $a): ?>
                    <option value="<?= $a['Author_ID'] ?>" <?= $form['Author_ID'] == $a['Author_ID'] ? 'selected' : '' ?>><?= e($a['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="paper_file">Upload New Paper (Word/PDF)</label>
                <?php if (!empty($paper['file_path'])): ?>
                <div style="margin-bottom: 0.5rem;">
                    Current File: <a href="<?= base_url(e($paper['file_path'])) ?>" target="_blank">Download/View</a>
                </div>
                <?php endif; ?>
                <input type="file" id="paper_file" name="paper_file" class="form-control" accept=".pdf,.doc,.docx">
                <small class="text-muted">Optional. Leave blank to keep current file. Allowed formats: .pdf, .doc, .docx</small>
            </div>
        </div>
        <div class="form-actions mt-2">
            <button type="submit" class="btn btn-primary">💾 Save Changes</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
