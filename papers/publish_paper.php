<?php
/**
 * papers/publish_paper.php — Admin: Publish an accepted paper
 * Inserts into the `publishes` bridge table (publisher ↔ paper).
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role('admin');

$pageTitle = 'Publish Paper';
$errors = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Fetch paper
$pStmt = $pdo->prepare(
    'SELECT rp.*, j.Name AS Journal, j.Publisher_ID AS JournalPublisher
     FROM research_paper rp
     LEFT JOIN journal j ON rp.Journal_ID = j.Journal_ID
     WHERE rp.Paper_ID = ?'
);
$pStmt->execute([$id]);
$paper = $pStmt->fetch();

if (!$paper) {
    flash('error', 'Paper not found.');
    redirect(base_url('papers/index.php'));
}

if ($paper['Status'] !== 'accepted') {
    flash('error', 'Only accepted papers can be published.');
    redirect(base_url('papers/index.php'));
}

// Check if already published
$chk = $pdo->prepare('SELECT 1 FROM publishes WHERE Paper_ID = ?');
$chk->execute([$id]);
if ($chk->fetch()) {
    flash('error', 'This paper has already been published.');
    redirect(base_url('papers/index.php'));
}

// Load publishers
$publishers = $pdo->query('SELECT Publisher_ID, Name FROM publisher ORDER BY Name')->fetchAll();

// Get authors for this paper
$authorStmt = $pdo->prepare(
    'SELECT a.Name FROM author a JOIN writes w ON a.Author_ID = w.Author_ID WHERE w.Paper_ID = ?'
);
$authorStmt->execute([$id]);
$authors = $authorStmt->fetchAll(PDO::FETCH_COLUMN);

$form = [
    'Publisher_ID'     => $paper['JournalPublisher'] ?? '',
    'Publication_Date' => date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['Publisher_ID']     = (int) ($_POST['Publisher_ID'] ?? 0);
    $form['Publication_Date'] = trim($_POST['Publication_Date'] ?? '');

    if (!$form['Publisher_ID'])         $errors[] = 'Please select a publisher.';
    if ($form['Publication_Date'] === '') $errors[] = 'Publication date is required.';

    if (empty($errors)) {
        try {
            $ins = $pdo->prepare(
                'INSERT INTO publishes (Publisher_ID, Paper_ID, Publication_Date) VALUES (?, ?, ?)'
            );
            $ins->execute([$form['Publisher_ID'], $id, $form['Publication_Date']]);
            flash('success', '🎉 Paper "' . $paper['Title'] . '" has been published!');
            redirect(base_url('papers/index.php'));
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Info banner -->
<div style="background: linear-gradient(135deg,#065f46,#16a34a); border-radius: 14px; padding: 1.5rem 2rem; margin-bottom: 2rem; display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
    <div>
        <h2 style="font-family:'Merriweather',serif; color:#fff; font-size:1.15rem; margin-bottom:.3rem;">📤 Publish Accepted Paper</h2>
        <p style="color:rgba(255,255,255,.8); font-size:.88rem; font-family:'Source Sans 3',sans-serif;">
            Record the official publication for this paper.
        </p>
    </div>
    <a href="index.php" class="btn btn-secondary btn-sm">← Back to Papers</a>
</div>

<!-- Paper summary -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header">
        <h2 class="card-title">📄 Paper Details</h2>
        <span class="badge badge-accepted">Accepted</span>
    </div>
    <div style="padding:1.25rem 1.75rem;">
        <table style="width:100%; font-size:.9rem; border-collapse:collapse;">
            <tr>
                <td style="padding:.5rem 0; font-weight:700; color:#5a6482; width:140px;">Title</td>
                <td style="padding:.5rem 0; color:#1c2235;"><?= e($paper['Title']) ?></td>
            </tr>
            <?php if (!empty($authors)): ?>
            <tr>
                <td style="padding:.5rem 0; font-weight:700; color:#5a6482;">Author(s)</td>
                <td style="padding:.5rem 0; color:#1c2235;"><?= e(implode(', ', $authors)) ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td style="padding:.5rem 0; font-weight:700; color:#5a6482;">Journal</td>
                <td style="padding:.5rem 0; color:#1c2235;"><?= e($paper['Journal'] ?? '—') ?></td>
            </tr>
            <tr>
                <td style="padding:.5rem 0; font-weight:700; color:#5a6482;">Submitted</td>
                <td style="padding:.5rem 0; color:#1c2235;"><?= e($paper['Submission_Date']) ?></td>
            </tr>
            <?php if (!empty($paper['Abstract'])): ?>
            <tr>
                <td style="padding:.5rem 0; font-weight:700; color:#5a6482; vertical-align:top;">Abstract</td>
                <td style="padding:.5rem 0; color:#5a6482; font-size:.85rem; line-height:1.6;"><?= e($paper['Abstract']) ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Publish form -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">🏢 Publication Details</h2>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin:1rem 1.75rem 0;border-radius:8px;">
        ❌ <?= e(implode(' ', $errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="publish_paper.php?id=<?= $id ?>" novalidate style="padding:1.25rem 1.75rem 1.5rem;">
        <div class="form-grid form-grid-2">
            <div class="form-group">
                <label class="form-label" for="Publisher_ID">Publisher <span class="required">*</span></label>
                <select id="Publisher_ID" name="Publisher_ID" class="form-control" required>
                    <option value="">— Select Publisher —</option>
                    <?php foreach ($publishers as $pub): ?>
                    <option value="<?= $pub['Publisher_ID'] ?>"
                            <?= $form['Publisher_ID'] == $pub['Publisher_ID'] ? 'selected' : '' ?>><?= e($pub['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="form-hint">The publisher responsible for this publication.</span>
            </div>
            <div class="form-group">
                <label class="form-label" for="Publication_Date">Publication Date <span class="required">*</span></label>
                <input type="date" id="Publication_Date" name="Publication_Date" class="form-control"
                       value="<?= e($form['Publication_Date']) ?>" required>
            </div>
        </div>

        <div class="form-actions mt-2">
            <button type="submit" class="btn btn-primary" style="background:#16a34a;">📤 Publish Paper</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
