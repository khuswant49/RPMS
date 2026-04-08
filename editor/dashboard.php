<?php
/**
 * editor/dashboard.php — Editor Dashboard
 */
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Require editor session
if (empty($_SESSION['editor_id'])) {
    flash('error', 'Please log in as an editor.');
    header('Location: ../login.php?tab=editor');
    exit;
}

$editorId      = (int) $_SESSION['editor_id'];
$editorName    = $_SESSION['editor_name'];
$journalId     = (int) $_SESSION['editor_journal'];
$journalName   = $_SESSION['editor_journal_name'];

// Fetch papers assigned to this editor's journal
$papers = $pdo->prepare(
    'SELECT rp.Paper_ID, rp.Title, rp.Abstract, rp.Status, rp.Submission_Date, rp.file_path,
            GROUP_CONCAT(a.Name ORDER BY a.Name SEPARATOR ", ") AS Authors
     FROM research_paper rp
     LEFT JOIN writes w ON rp.Paper_ID = w.Paper_ID
     LEFT JOIN author a ON w.Author_ID = a.Author_ID
     WHERE rp.Journal_ID = ? OR rp.Editor_ID = ?
     GROUP BY rp.Paper_ID
     ORDER BY rp.Submission_Date DESC'
);
$papers->execute([$journalId, $editorId]);
$papers = $papers->fetchAll();

// Stats
$totalPapers    = count($papers);
$pendingReview  = count(array_filter($papers, fn($p) => $p['Status'] === 'submitted'));
$underReview    = count(array_filter($papers, fn($p) => $p['Status'] === 'under_review'));
$accepted       = count(array_filter($papers, fn($p) => $p['Status'] === 'accepted'));
$rejected       = count(array_filter($papers, fn($p) => $p['Status'] === 'rejected'));

// Handle status update
$updateMsg = '';
$updateError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $paperId   = (int) $_POST['paper_id'];
    $newStatus = $_POST['new_status'] ?? '';
    $validStatuses = ['submitted','under_review','rejected'];

    if (!in_array($newStatus, $validStatuses, true)) {
        $updateError = 'Invalid status selected.';
    } else {
        // Verify paper belongs to this editor's journal
        $checkStmt = $pdo->prepare('SELECT Paper_ID FROM research_paper WHERE Paper_ID = ? AND (Journal_ID = ? OR Editor_ID = ?)');
        $checkStmt->execute([$paperId, $journalId, $editorId]);
        if ($checkStmt->fetch()) {
            $updStmt = $pdo->prepare('UPDATE research_paper SET Status = ? WHERE Paper_ID = ?');
            $updStmt->execute([$newStatus, $paperId]);
            $updateMsg = 'Paper status updated successfully.';
            // Refresh
            header('Location: dashboard.php?updated=1');
            exit;
        } else {
            $updateError = 'You do not have permission to update that paper.';
        }
    }
}
if (isset($_GET['updated'])) {
    $updateMsg = 'Paper status updated successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editor Dashboard · RPMS</title>
<meta name="description" content="Editor dashboard for managing journal papers.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Source+Sans+3:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<style>
body { font-family: 'Source Sans 3', sans-serif; background: #f4f6fc; display: block; }

/* Navbar */
.e-navbar {
    background: #0f2417;
    color: #fff;
    padding: 0 2rem;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 100;
    border-bottom: 1px solid rgba(255,255,255,.08);
    box-shadow: 0 2px 12px rgba(0,0,0,.2);
}
.e-brand { display: flex; align-items: center; gap: .6rem; }
.e-brand-icon { font-size: 1.5rem; }
.e-brand-text { font-family: 'Merriweather', serif; font-size: 1.1rem; font-weight: 700; color: #fff; }
.e-brand-badge {
    background: #16a34a;
    color: #fff;
    font-size: .68rem;
    font-weight: 700;
    padding: .15rem .6rem;
    border-radius: 12px;
    text-transform: uppercase;
    letter-spacing: .06em;
}
.e-nav-right { display: flex; align-items: center; gap: 1rem; font-size: .88rem; }
.e-nav-right span { color: rgba(255,255,255,.65); }
.e-nav-right strong { color: #86efac; }
.btn-logout-editor {
    background: rgba(255,255,255,.1);
    color: #fff;
    border: 1px solid rgba(255,255,255,.15);
    padding: .35rem .9rem;
    border-radius: 6px;
    font-size: .85rem;
    cursor: pointer;
    text-decoration: none;
    transition: all .2s ease;
    font-family: inherit;
}
.btn-logout-editor:hover { background: rgba(255,255,255,.2); color: #fff; }

/* Layout */
.e-content { max-width: 1200px; margin: 0 auto; padding: 2.5rem 2rem; }

/* Welcome */
.e-welcome {
    background: linear-gradient(135deg, #0f2417, #166534);
    color: #fff;
    border-radius: 14px;
    padding: 1.75rem 2rem;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}
.e-welcome h2 { font-family: 'Merriweather', serif; font-size: 1.25rem; color: #fff; margin-bottom: .3rem; }
.e-welcome p  { font-size: .9rem; color: rgba(255,255,255,.7); font-family: 'Source Sans 3', sans-serif; }
.e-welcome-badge {
    background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.2);
    color: #fff;
    padding: .4rem 1rem;
    border-radius: 20px;
    font-size: .82rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: .4rem;
}

/* Stats */
.e-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 1.25rem; margin-bottom: 2rem; }
.e-stat-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(31,45,100,.07);
    padding: 1.25rem 1rem;
    display: flex;
    flex-direction: column;
    gap: .4rem;
    transition: transform .2s, box-shadow .2s;
}
.e-stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(31,45,100,.13); }
.e-stat-icon { font-size: 1.6rem; }
.e-stat-value { font-size: 1.9rem; font-weight: 700; font-family: 'Merriweather', serif; color: #16a34a; }
.e-stat-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .06em; color: #8a93b2; font-weight: 600; }

/* Papers table */
.e-card {
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 2px 12px rgba(31,45,100,.07);
    padding: 1.75rem;
    margin-bottom: 1.5rem;
}
.e-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.25rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e2e6f0;
}
.e-card-title { font-family: 'Merriweather', serif; font-size: 1.05rem; color: #1c2235; }

table { width: 100%; border-collapse: collapse; font-size: .9rem; }
thead th {
    background: #f0fdf4;
    color: #16a34a;
    font-weight: 700;
    padding: .75rem 1rem;
    text-align: left;
    font-size: .78rem;
    text-transform: uppercase;
    letter-spacing: .05em;
}
tbody tr { border-bottom: 1px solid #e2e6f0; transition: background .15s; }
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: #f0fdf4; }
td { padding: .8rem 1rem; vertical-align: middle; }
.table-empty { text-align: center; color: #8a93b2; padding: 2.5rem 1rem; font-style: italic; }

/* Badges */
.badge { display: inline-block; padding: .2rem .65rem; border-radius: 20px; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.badge-submitted    { background: #f3f4f6; color: #6b7280; border: 1px solid #d1d5db; }
.badge-under_review { background: #dbeafe; color: #2563eb; }
.badge-accepted     { background: #dcfce7; color: #16a34a; }
.badge-rejected     { background: #fee2e2; color: #dc2626; }

/* Status update form inline */
.status-form { display: flex; align-items: center; gap: .5rem; }
.status-select {
    padding: .3rem .5rem;
    border: 1.5px solid #e2e6f0;
    border-radius: 6px;
    font-size: .82rem;
    font-family: inherit;
    color: #1c2235;
    cursor: pointer;
    transition: border-color .2s;
}
.status-select:focus { outline: none; border-color: #16a34a; }
.btn-update {
    background: #dcfce7;
    color: #16a34a;
    border: none;
    padding: .3rem .75rem;
    border-radius: 6px;
    font-size: .8rem;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s;
    font-family: inherit;
}
.btn-update:hover { background: #bbf7d0; }

/* Alert */
.alert { display: flex; align-items: center; gap: .75rem; padding: .85rem 1.5rem; margin-bottom: 1.5rem; font-size: .9rem; font-weight: 500; border-radius: 8px; }
.alert-success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
.alert-error   { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }

@keyframes slideUp { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
.e-content > * { animation: slideUp .3s ease; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="e-navbar">
    <div class="e-brand">
        <span class="e-brand-icon">📜</span>
        <span class="e-brand-text">RPMS</span>
        <span class="e-brand-badge">Editor</span>
    </div>
    <div class="e-nav-right">
        <span>Signed in as <strong><?= e($editorName) ?></strong></span>
        <a href="../editor_logout.php" class="btn-logout-editor">🚪 Logout</a>
    </div>
</nav>

<div class="e-content">

    <!-- Welcome -->
    <div class="e-welcome">
        <div>
            <h2>Welcome, <?= e($editorName) ?>!</h2>
            <p>Managing submissions for your assigned journal.</p>
        </div>
        <div class="e-welcome-badge">📚 <?= e($journalName ?? 'Your Journal') ?></div>
    </div>

    <!-- Flash -->
    <?php if ($updateMsg): ?>
    <div class="alert alert-success">✅ <?= e($updateMsg) ?></div>
    <?php endif; ?>
    <?php if ($updateError): ?>
    <div class="alert alert-error">❌ <?= e($updateError) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="e-stats">
        <div class="e-stat-card">
            <span class="e-stat-icon">📄</span>
            <span class="e-stat-value"><?= $totalPapers ?></span>
            <span class="e-stat-label">Total Papers</span>
        </div>
        <div class="e-stat-card">
            <span class="e-stat-icon">📥</span>
            <span class="e-stat-value"><?= $pendingReview ?></span>
            <span class="e-stat-label">Submitted</span>
        </div>
        <div class="e-stat-card">
            <span class="e-stat-icon">🔍</span>
            <span class="e-stat-value"><?= $underReview ?></span>
            <span class="e-stat-label">Under Review</span>
        </div>
        <div class="e-stat-card">
            <span class="e-stat-icon">✅</span>
            <span class="e-stat-value"><?= $accepted ?></span>
            <span class="e-stat-label">Accepted</span>
        </div>
        <div class="e-stat-card">
            <span class="e-stat-icon">❌</span>
            <span class="e-stat-value"><?= $rejected ?></span>
            <span class="e-stat-label">Rejected</span>
        </div>
    </div>

    <!-- Papers Table -->
    <div class="e-card">
        <div class="e-card-header">
            <h2 class="e-card-title">📋 Journal Papers — <?= e($journalName ?? 'All') ?></h2>
        </div>

        <?php if (empty($papers)): ?>
        <p class="table-empty">No papers assigned to your journal yet.</p>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Authors</th>
                    <th>Submitted</th>
                    <th>Current Status</th>
                    <th>Update Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($papers as $i => $p): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td>
                        <div style="font-weight:700; color:#1c2235; font-size:.92rem; max-width:260px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= e($p['Title']) ?>">
                            <?= e($p['Title']) ?>
                            <?php if (!empty($p['file_path'])): ?>
                                <a href="../<?= e($p['file_path']) ?>" target="_blank" style="margin-left: 5px; font-size: 0.8rem;">📥 File</a>
                            <?php endif; ?>
                        </div>
                        <?php if ($p['Abstract']): ?>
                        <div style="font-size:.76rem; color:#8a93b2; margin-top:.2rem; max-width:260px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            <?= e(mb_strimwidth($p['Abstract'], 0, 80, '…')) ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.82rem; color:#5a6482;"><?= e($p['Authors'] ?? '—') ?></td>
                    <td style="font-size:.83rem; color:#5a6482; white-space:nowrap;"><?= e($p['Submission_Date']) ?></td>
                    <td>
                        <span class="badge badge-<?= e($p['Status']) ?>">
                            <?= e(str_replace('_', ' ', $p['Status'])) ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" action="dashboard.php" class="status-form">
                            <input type="hidden" name="paper_id" value="<?= $p['Paper_ID'] ?>">
                            <select name="new_status" class="status-select">
                                <?php foreach (['submitted','under_review','rejected'] as $s): ?>
                                <option value="<?= $s ?>" <?= $p['Status'] === $s ? 'selected' : '' ?>>
                                    <?= ucfirst(str_replace('_', ' ', $s)) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="update_status" class="btn-update">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
