<?php
/**
 * papers/publish.php — Author Paper Submission / Publishing
 * Authors can submit their own papers to journals.
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role('author');

$pageTitle = 'Publish a Paper';
$userId    = (int) $_SESSION['user_id'];

// Get this author's record
$authorRow = $pdo->prepare('SELECT Author_ID, Name FROM author WHERE user_id = ?');
$authorRow->execute([$userId]);
$author = $authorRow->fetch();

if (!$author) {
    flash('error', 'Author profile not found. Please contact the administrator.');
    redirect(base_url('dashboard.php'));
}

$authorId   = $author['Author_ID'];
$authorName = $author['Name'];

$errors = [];
$form   = [
    'Title'           => '',
    'Abstract'        => '',
    'Submission_Date' => date('Y-m-d'),
    'Journal_ID'      => '',
    'Editor_ID'       => '',
];

// Load journals and editors for dropdowns
$journals = $pdo->query('SELECT Journal_ID, Name, Impact_Factor FROM journal ORDER BY Name')->fetchAll();
$editors  = $pdo->query(
    'SELECT e.Editor_ID, e.Name, e.Journal_ID, j.Name AS JournalName
     FROM editor e
     LEFT JOIN journal j ON e.Journal_ID = j.Journal_ID
     ORDER BY j.Name, e.Name'
)->fetchAll();

// Index editors by journal for dynamic filtering
$editorsByJournal = [];
foreach ($editors as $ed) {
    $editorsByJournal[$ed['Journal_ID']][] = $ed;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Title']           = trim($_POST['Title'] ?? '');
    $form['Abstract']        = trim($_POST['Abstract'] ?? '');
    $form['Submission_Date'] = trim($_POST['Submission_Date'] ?? '');
    $form['Journal_ID']      = $_POST['Journal_ID'] ?? '';
    $form['Editor_ID']       = $_POST['Editor_ID'] ?? '';

    if ($form['Title'] === '')           $errors[] = 'Paper title is required.';
    if ($form['Submission_Date'] === '') $errors[] = 'Submission date is required.';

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
            // Insert paper
            $ins = $pdo->prepare(
                'INSERT INTO research_paper (Title, Abstract, Submission_Date, Status, Journal_ID, Editor_ID, file_path)
                 VALUES (?, ?, ?, "submitted", ?, ?, ?)'
            );
            $ins->execute([
                $form['Title'],
                $form['Abstract'] ?: null,
                $form['Submission_Date'],
                $form['Journal_ID'] ?: null,
                $form['Editor_ID']  ?: null,
                $filePath
            ]);
            $paperId = (int) $pdo->lastInsertId();

            // Link to author in writes table
            $wri = $pdo->prepare('INSERT INTO writes (Author_ID, Paper_ID, Write_Date) VALUES (?, ?, ?)');
            $wri->execute([$authorId, $paperId, $form['Submission_Date']]);

            $pdo->commit();
            flash('success', '🎉 Your paper "' . $form['Title'] . '" has been submitted successfully!');
            redirect(base_url('papers/index.php'));
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page intro banner -->
<div style="background: linear-gradient(135deg,#1a2340,#2e3d80); border-radius: 14px; padding: 1.5rem 2rem; margin-bottom: 2rem; display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
    <div>
        <h2 style="font-family:'Merriweather',serif; color:#fff; font-size:1.2rem; margin-bottom:.3rem;">📤 Submit Your Research Paper</h2>
        <p style="color:rgba(255,255,255,.7); font-size:.9rem; font-family:'Source Sans 3',sans-serif;">
            Submitting as: <strong style="color:#8da3f7;"><?= e($authorName) ?></strong>
        </p>
    </div>
    <a href="index.php" class="btn btn-secondary btn-sm">← My Papers</a>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📄 Paper Details</h2>
        <span style="font-size:.82rem; color:#8a93b2;">Fields marked <span style="color:#dc2626;">*</span> are required</span>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom:1.25rem;border-radius:8px;">
        ❌ <?= e(implode(' ', $errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="publish.php" enctype="multipart/form-data" novalidate>
        <div class="form-grid">

            <!-- Title -->
            <div class="form-group">
                <label class="form-label" for="Title">Paper Title <span class="required">*</span></label>
                <input type="text" id="Title" name="Title" class="form-control"
                       value="<?= e($form['Title']) ?>"
                       placeholder="Enter the full title of your research paper"
                       required autofocus>
            </div>

            <!-- Abstract -->
            <div class="form-group">
                <label class="form-label" for="Abstract">Abstract</label>
                <textarea id="Abstract" name="Abstract" class="form-control" rows="5"
                          placeholder="Provide a concise abstract of your research (recommended: 150–300 words)"><?= e($form['Abstract']) ?></textarea>
                <span class="form-hint">A clear abstract helps editors and reviewers understand your work quickly.</span>
            </div>

            <div class="form-grid form-grid-2">
                <!-- Journal -->
                <div class="form-group">
                    <label class="form-label" for="Journal_ID">Target Journal</label>
                    <select id="Journal_ID" name="Journal_ID" class="form-control" onchange="filterEditors(this.value)">
                        <option value="">— Select a Journal (optional) —</option>
                        <?php foreach ($journals as $j): ?>
                        <option value="<?= $j['Journal_ID'] ?>"
                                <?= $form['Journal_ID'] == $j['Journal_ID'] ? 'selected' : '' ?>>
                            <?= e($j['Name']) ?>
                            <?php if ($j['Impact_Factor'] !== null): ?>
                                (IF: <?= number_format($j['Impact_Factor'], 3) ?>)
                            <?php endif; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-hint">Select the journal you'd like to submit to.</span>
                </div>

                <!-- Submission Date -->
                <div class="form-group">
                    <label class="form-label" for="Submission_Date">Submission Date <span class="required">*</span></label>
                    <input type="date" id="Submission_Date" name="Submission_Date" class="form-control"
                           value="<?= e($form['Submission_Date']) ?>"
                           max="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <!-- Editor -->
            <div class="form-group" id="editorGroup">
                <label class="form-label" for="Editor_ID">Preferred Editor</label>
                <select id="Editor_ID" name="Editor_ID" class="form-control">
                    <option value="">— Select Editor (optional) —</option>
                    <?php foreach ($editors as $ed): ?>
                    <option value="<?= $ed['Editor_ID'] ?>"
                            data-journal="<?= $ed['Journal_ID'] ?>"
                            <?= $form['Editor_ID'] == $ed['Editor_ID'] ? 'selected' : '' ?>>
                        <?= e($ed['Name']) ?> — <?= e($ed['JournalName'] ?? '') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <span class="form-hint" id="editorHint">Choose an editor from your selected journal, or leave blank.</span>
            </div>
            
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="form-label" for="paper_file">Upload Paper (Word/PDF) <span class="required">*</span></label>
                <input type="file" id="paper_file" name="paper_file" class="form-control" accept=".pdf,.doc,.docx" required>
                <span class="form-hint">Required. Allowed formats: .pdf, .doc, .docx</span>
            </div>

        </div><!-- /form-grid -->

        <!-- Info box -->
        <div style="background:#eef0fb; border-radius:10px; padding:1rem 1.25rem; margin:1.5rem 0; font-size:.87rem; color:#4f63d2; border-left:4px solid #4f63d2;">
            <strong>📋 Submission Process:</strong> Your paper will be submitted with status <em>"Submitted"</em>. The editor will review it and update the status. You can track the status in <a href="index.php" style="color:#2e3d80; font-weight:700;">My Papers</a>.
        </div>

        <div class="form-actions">
            <button type="submit" id="submitPaperBtn" class="btn btn-primary">📤 Submit Paper</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
// Build editor data from PHP
const editorsByJournal = <?= json_encode($editorsByJournal) ?>;

function filterEditors(journalId) {
    const select = document.getElementById('Editor_ID');
    const hint   = document.getElementById('editorHint');
    // Clear except first option
    while (select.options.length > 1) select.remove(1);

    if (!journalId) {
        // Show all editors
        <?php foreach ($editors as $ed): ?>
        select.add(new Option(
            "<?= addslashes(e($ed['Name'])) ?> — <?= addslashes(e($ed['JournalName'] ?? '')) ?>",
            "<?= $ed['Editor_ID'] ?>"
        ));
        <?php endforeach; ?>
        hint.textContent = 'Choose an editor from your selected journal, or leave blank.';
        return;
    }

    const filtered = editorsByJournal[journalId] || [];
    if (filtered.length === 0) {
        const opt = new Option('No editors for this journal', '');
        opt.disabled = true;
        select.add(opt);
        hint.textContent = 'No editors registered for this journal.';
    } else {
        filtered.forEach(function(ed) {
            select.add(new Option(ed.Name, ed.Editor_ID));
        });
        hint.textContent = 'Showing editors for the selected journal.';
    }
}

// Init on load with pre-selected journal
document.addEventListener('DOMContentLoaded', function () {
    const jid = document.getElementById('Journal_ID').value;
    if (jid) filterEditors(jid);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
