<?php
/**
 * papers/add.php — Add a new research paper (admin only)
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Add Research Paper';
$errors = [];
$form = ['Title' => '', 'Abstract' => '', 'Submission_Date' => date('Y-m-d'), 'Status' => 'submitted', 'Journal_ID' => '', 'Editor_ID' => '', 'Author_ID' => ''];

// Load dropdowns
$journals = $pdo->query('SELECT Journal_ID, Name FROM journal ORDER BY Name')->fetchAll();
$editors  = $pdo->query('SELECT Editor_ID, Name, Journal_ID FROM editor ORDER BY Name')->fetchAll();
$authors  = $pdo->query('SELECT Author_ID, Name FROM author ORDER BY Name')->fetchAll();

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
    if ($form['Author_ID'] === '')       $errors[] = 'At least one author is required.';

    $validStatuses = ['submitted','under_review','accepted','rejected'];
    if (!in_array($form['Status'], $validStatuses, true)) $errors[] = 'Invalid status.';

    $filePath = null;
    if (empty($_FILES['paper_file']['name']) || $_FILES['paper_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'A paper file (PDF/Word) is required.';
    } elseif (empty($errors)) {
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
            $ins = $pdo->prepare(
                'INSERT INTO research_paper (Title, Abstract, Submission_Date, Status, Journal_ID, Editor_ID, file_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $form['Title'],
                $form['Abstract'],
                $form['Submission_Date'],
                $form['Status'],
                $form['Journal_ID'] ?: null,
                $form['Editor_ID']  ?: null,
                $filePath
            ]);
            $paperId = (int) $pdo->lastInsertId();

            // Insert into writes
            $wri = $pdo->prepare('INSERT INTO writes (Author_ID, Paper_ID, Write_Date) VALUES (?, ?, ?)');
            $wri->execute([$form['Author_ID'], $paperId, $form['Submission_Date']]);

            $pdo->commit();
            flash('success', 'Paper "' . $form['Title'] . '" added successfully.');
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
        <h2 class="card-title">📄 Add Research Paper</h2>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1rem;border-radius:8px;">
        ❌ <?= e(implode(' ', $errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="add.php" enctype="multipart/form-data" novalidate>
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
                    <label class="form-label" for="Status">Status <span class="required">*</span></label>
                    <select id="Status" name="Status" class="form-control" required>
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
                <label class="form-label" for="Author_ID">Author <span class="required">*</span></label>
                <select id="Author_ID" name="Author_ID" class="form-control" required>
                    <option value="">— Select Author —</option>
                    <?php foreach ($authors as $a): ?>
                    <option value="<?= $a['Author_ID'] ?>" <?= $form['Author_ID'] == $a['Author_ID'] ? 'selected' : '' ?>><?= e($a['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="paper_file">Upload Paper (Word/PDF) <span class="required">*</span></label>
                <input type="file" id="paper_file" name="paper_file" class="form-control" accept=".pdf,.doc,.docx" required>
                <small class="text-muted">Required. Allowed formats: .pdf, .doc, .docx</small>
            </div>
        </div>

        <div class="form-actions mt-2">
            <button type="submit" class="btn btn-primary">✅ Add Paper</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
