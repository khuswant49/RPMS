<?php
/**
 * index.php — Public Home Page
 * Shows all journals and their papers. Signed-in users go to dashboard.
 */
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, go to dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Fetch journals with publisher info
$journals = $pdo->query(
    'SELECT j.*, p.Name AS Publisher, p.Website AS Publisher_Website
     FROM journal j
     LEFT JOIN publisher p ON j.Publisher_ID = p.Publisher_ID
     ORDER BY j.Name'
)->fetchAll();

// Fetch papers grouped by journal (accepted or under_review papers for public display)
$papersStmt = $pdo->query(
    'SELECT rp.Paper_ID, rp.Title, rp.Abstract, rp.Status, rp.Submission_Date,
            rp.Journal_ID, j.Name AS Journal,
            GROUP_CONCAT(a.Name ORDER BY a.Name SEPARATOR ", ") AS Authors
     FROM research_paper rp
     LEFT JOIN journal j ON rp.Journal_ID = j.Journal_ID
     LEFT JOIN writes w  ON rp.Paper_ID   = w.Paper_ID
     LEFT JOIN author a  ON w.Author_ID   = a.Author_ID
     WHERE rp.Status IN ("accepted","under_review","submitted")
     GROUP BY rp.Paper_ID
     ORDER BY rp.Submission_Date DESC'
);
$allPapers = $papersStmt->fetchAll();

// Index papers by journal ID
$papersByJournal = [];
foreach ($allPapers as $paper) {
    $jid = $paper['Journal_ID'] ?? 0;
    $papersByJournal[$jid][] = $paper;
}

// Counts for hero section
$totalPapers   = $pdo->query('SELECT COUNT(*) FROM research_paper')->fetchColumn();
$totalJournals = $pdo->query('SELECT COUNT(*) FROM journal')->fetchColumn();
$totalAuthors  = $pdo->query('SELECT COUNT(*) FROM author')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RPMS — Research Paper Management System</title>
<meta name="description" content="Explore journals, research papers and scholarly publications on the Research Paper Management System.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700&family=Source+Sans+3:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<style>
/* ── Home Page Specific Styles ── */
body.home-body {
    font-family: 'Source Sans 3', 'Segoe UI', sans-serif;
    background: #f4f6fc;
    display: block;
    min-height: 100vh;
}

/* ── Top Navbar ── */
.home-navbar {
    background: rgba(26, 35, 64, 0.97);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    position: sticky;
    top: 0;
    z-index: 999;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.home-navbar-inner {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 2rem;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.home-brand {
    display: flex;
    align-items: center;
    gap: .6rem;
    text-decoration: none;
}
.home-brand-icon { font-size: 1.6rem; }
.home-brand-text {
    font-family: 'Merriweather', serif;
    font-size: 1.25rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: .04em;
}
.home-brand-sub {
    font-size: .72rem;
    color: #8a9bcc;
    font-weight: 400;
    font-family: 'Source Sans 3', sans-serif;
    margin-left: .2rem;
    display: none;
}
.home-nav-right {
    display: flex;
    align-items: center;
    gap: 1rem;
}
.home-nav-link {
    color: #b0bcdc;
    font-size: .9rem;
    font-weight: 600;
    text-decoration: none;
    padding: .4rem .6rem;
    border-radius: 6px;
    transition: color .2s ease, background .2s ease;
}
.home-nav-link:hover { color: #fff; background: rgba(255,255,255,.08); }
.btn-signin {
    background: #4f63d2;
    color: #fff !important;
    padding: .45rem 1.2rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: .9rem;
    text-decoration: none;
    transition: background .2s ease, transform .15s ease, box-shadow .2s ease;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
}
.btn-signin:hover {
    background: #3a4db8;
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(79,99,210,.4);
    color: #fff;
}
.btn-signup-nav {
    background: transparent;
    color: #b0bcdc !important;
    border: 1.5px solid rgba(255,255,255,.2);
    padding: .4rem 1.1rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: .9rem;
    text-decoration: none;
    transition: all .2s ease;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
}
.btn-signup-nav:hover {
    border-color: rgba(255,255,255,.5);
    color: #fff !important;
    background: rgba(255,255,255,.06);
}

/* ── Hero Section ── */
.home-hero {
    background: linear-gradient(135deg, #1a2340 0%, #243060 45%, #2e3d80 75%, #4f63d2 100%);
    color: #fff;
    padding: 5rem 2rem 4rem;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.home-hero::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 400px; height: 400px;
    border-radius: 50%;
    background: rgba(255,255,255,.04);
    pointer-events: none;
}
.home-hero::after {
    content: '';
    position: absolute;
    bottom: -80px; left: -80px;
    width: 350px; height: 350px;
    border-radius: 50%;
    background: rgba(255,255,255,.03);
    pointer-events: none;
}
.hero-inner { position: relative; z-index: 1; max-width: 820px; margin: 0 auto; }
.hero-tag {
    display: inline-block;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.2);
    color: #c8d4f8;
    font-size: .78rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    padding: .3rem 1rem;
    border-radius: 20px;
    margin-bottom: 1.5rem;
}
.hero-title {
    font-family: 'Merriweather', serif;
    font-size: 3rem;
    font-weight: 700;
    line-height: 1.2;
    color: #fff;
    margin-bottom: 1.2rem;
}
.hero-title span { color: #8da3f7; }
.hero-subtitle {
    font-size: 1.1rem;
    color: rgba(255,255,255,.75);
    max-width: 580px;
    margin: 0 auto 2.5rem;
    line-height: 1.65;
    font-family: 'Source Sans 3', sans-serif;
}
.hero-cta {
    display: flex;
    justify-content: center;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 3.5rem;
}
.btn-hero-primary {
    background: #fff;
    color: #1a2340 !important;
    padding: .78rem 2rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: 1rem;
    text-decoration: none;
    transition: all .2s ease;
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    box-shadow: 0 4px 16px rgba(0,0,0,.2);
}
.btn-hero-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 28px rgba(0,0,0,.25);
    color: #2e3d80 !important;
}
.btn-hero-secondary {
    background: rgba(255,255,255,.12);
    color: #fff !important;
    border: 1.5px solid rgba(255,255,255,.3);
    padding: .78rem 2rem;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    text-decoration: none;
    transition: all .2s ease;
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    backdrop-filter: blur(8px);
}
.btn-hero-secondary:hover {
    background: rgba(255,255,255,.2);
    border-color: rgba(255,255,255,.5);
    transform: translateY(-2px);
    color: #fff !important;
}

/* ── Hero Stats ── */
.hero-stats {
    display: flex;
    justify-content: center;
    gap: 3rem;
    border-top: 1px solid rgba(255,255,255,.12);
    padding-top: 2.5rem;
    flex-wrap: wrap;
}
.hero-stat-item { text-align: center; }
.hero-stat-value {
    font-family: 'Merriweather', serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: #fff;
    display: block;
    line-height: 1;
}
.hero-stat-label {
    font-size: .85rem;
    color: rgba(255,255,255,.6);
    margin-top: .4rem;
    display: block;
    text-transform: uppercase;
    letter-spacing: .06em;
    font-weight: 600;
}

/* ── Main Content ── */
.home-content { max-width: 1280px; margin: 0 auto; padding: 3rem 2rem; }

/* ── Section header ── */
.section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e2e6f0;
    flex-wrap: wrap;
    gap: 1rem;
}
.section-title {
    font-family: 'Merriweather', serif;
    font-size: 1.5rem;
    font-weight: 700;
    color: #1c2235;
    display: flex;
    align-items: center;
    gap: .6rem;
}
.section-count {
    background: #eef0fb;
    color: #4f63d2;
    font-size: .78rem;
    font-weight: 700;
    padding: .2rem .7rem;
    border-radius: 20px;
}
.section-search {
    display: flex;
    align-items: center;
    gap: .75rem;
    flex-wrap: wrap;
}
.search-input {
    padding: .5rem 1rem .5rem 2.4rem;
    border: 1.5px solid #e2e6f0;
    border-radius: 8px;
    font-family: inherit;
    font-size: .9rem;
    color: #1c2235;
    background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%238a93b2' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cpath d='m21 21-4.3-4.3'/%3E%3C/svg%3E") no-repeat .8rem 50%;
    width: 220px;
    transition: border-color .2s ease, box-shadow .2s ease;
}
.search-input:focus {
    outline: none;
    border-color: #4f63d2;
    box-shadow: 0 0 0 3px rgba(79,99,210,.1);
}

/* ── Journal Card ── */
.journal-list { display: flex; flex-direction: column; gap: 2rem; }
.journal-card {
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 2px 12px rgba(31,45,100,.07);
    overflow: hidden;
    transition: box-shadow .2s ease, transform .2s ease;
}
.journal-card:hover {
    box-shadow: 0 6px 28px rgba(31,45,100,.13);
    transform: translateY(-2px);
}
.journal-header {
    display: flex;
    align-items: flex-start;
    gap: 1.25rem;
    padding: 1.5rem 1.75rem;
    border-bottom: 1px solid #e2e6f0;
    background: linear-gradient(to right, #f8f9ff, #fff);
}
.journal-icon {
    width: 52px; height: 52px;
    border-radius: 12px;
    background: linear-gradient(135deg, #4f63d2, #2e3d80);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(79,99,210,.25);
}
.journal-meta { flex: 1; min-width: 0; }
.journal-name {
    font-family: 'Merriweather', serif;
    font-size: 1.05rem;
    font-weight: 700;
    color: #1c2235;
    margin-bottom: .4rem;
    line-height: 1.3;
}
.journal-details {
    display: flex;
    flex-wrap: wrap;
    gap: .5rem .75rem;
    font-size: .82rem;
    color: #5a6482;
    align-items: center;
}
.journal-pill {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    background: #eef0fb;
    color: #4f63d2;
    padding: .18rem .65rem;
    border-radius: 20px;
    font-size: .76rem;
    font-weight: 700;
}
.journal-pill.green { background: #dcfce7; color: #16a34a; }
.journal-pill.orange { background: #fff7ed; color: #c2410c; }
.journal-papers-count {
    margin-left: auto;
    text-align: right;
    flex-shrink: 0;
}
.papers-count-num {
    font-family: 'Merriweather', serif;
    font-size: 1.6rem;
    font-weight: 700;
    color: #4f63d2;
    display: block;
    line-height: 1;
}
.papers-count-label {
    font-size: .73rem;
    color: #8a93b2;
    text-transform: uppercase;
    letter-spacing: .05em;
    font-weight: 600;
}

/* ── Paper rows ── */
.journal-papers { padding: 0 1.75rem 1.25rem; }
.journal-papers-header {
    font-size: .75rem;
    font-weight: 700;
    color: #8a93b2;
    text-transform: uppercase;
    letter-spacing: .08em;
    padding: 1rem 0 .6rem;
    border-bottom: 1px solid #f0f2f8;
    display: grid;
    grid-template-columns: 1fr 180px 110px 110px;
    gap: 1rem;
}
.paper-row {
    display: grid;
    grid-template-columns: 1fr 180px 110px 110px;
    gap: 1rem;
    padding: .85rem 0;
    border-bottom: 1px solid #f4f6fc;
    align-items: start;
    transition: background .15s ease;
}
.paper-row:last-child { border-bottom: none; }
.paper-row:hover { background: #f8f9fe; margin: 0 -1.75rem; padding: .85rem 1.75rem; border-radius: 8px; }
.paper-title-cell {}
.paper-title {
    font-size: .93rem;
    font-weight: 700;
    color: #1c2235;
    line-height: 1.35;
    margin-bottom: .25rem;
}
.paper-authors {
    font-size: .78rem;
    color: #5a6482;
    display: flex;
    align-items: center;
    gap: .3rem;
}
.paper-abstract-preview {
    font-size: .78rem;
    color: #8a93b2;
    margin-top: .3rem;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.paper-cell {
    font-size: .83rem;
    color: #5a6482;
    padding-top: .1rem;
}
.no-papers {
    text-align: center;
    color: #8a93b2;
    font-style: italic;
    padding: 1.75rem 1rem;
    font-size: .9rem;
}
.journal-empty {
    text-align: center;
    color: #8a93b2;
    padding: 4rem 2rem;
    font-size: 1rem;
}

/* ── Status badge ── */
.badge { display: inline-block; padding: .2rem .65rem; border-radius: 20px; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.badge-submitted    { background: #f3f4f6; color: #6b7280; border: 1px solid #d1d5db; }
.badge-under_review { background: #dbeafe; color: #2563eb; }
.badge-accepted     { background: #dcfce7; color: #16a34a; }
.badge-rejected     { background: #fee2e2; color: #dc2626; }

/* ── Publish CTA Banner ── */
.publish-cta {
    background: linear-gradient(135deg, #1a2340 0%, #243060 100%);
    border-radius: 14px;
    padding: 2.5rem 2rem;
    margin-bottom: 3rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    flex-wrap: wrap;
    box-shadow: 0 8px 32px rgba(26,35,64,.2);
    position: relative;
    overflow: hidden;
}
.publish-cta::before {
    content: '✍️';
    position: absolute;
    right: 2rem;
    font-size: 8rem;
    opacity: .06;
    line-height: 1;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
}
.publish-cta-text h3 {
    font-family: 'Merriweather', serif;
    font-size: 1.3rem;
    color: #fff;
    margin-bottom: .5rem;
}
.publish-cta-text p {
    font-size: .92rem;
    color: rgba(255,255,255,.65);
    max-width: 480px;
    line-height: 1.6;
    font-family: 'Source Sans 3', sans-serif;
}
.publish-cta-btns { display: flex; gap: .75rem; flex-wrap: wrap; flex-shrink: 0; }
.btn-publish {
    background: #4f63d2;
    color: #fff !important;
    padding: .65rem 1.5rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: .92rem;
    text-decoration: none;
    transition: all .2s ease;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    box-shadow: 0 4px 14px rgba(79,99,210,.3);
}
.btn-publish:hover { background: #3a4db8; transform: translateY(-1px); }
.btn-register-cta {
    background: rgba(255,255,255,.12);
    color: #fff !important;
    border: 1.5px solid rgba(255,255,255,.25);
    padding: .65rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: .92rem;
    text-decoration: none;
    transition: all .2s ease;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
}
.btn-register-cta:hover { background: rgba(255,255,255,.2); color: #fff !important; }

/* ── Home Footer ── */
.home-footer {
    background: #1a2340;
    color: rgba(255,255,255,.5);
    text-align: center;
    padding: 2rem;
    font-size: .84rem;
    margin-top: 3rem;
}
.home-footer a { color: rgba(255,255,255,.6); text-decoration: none; }
.home-footer a:hover { color: #fff; }

/* ── Responsive ── */
@media (max-width: 900px) {
    .hero-title { font-size: 2.2rem; }
    .paper-row, .journal-papers-header { grid-template-columns: 1fr 100px 90px; }
    .paper-row > *:nth-child(3) { display: none; }
    .journal-papers-header > *:nth-child(3) { display: none; }
}
@media (max-width: 640px) {
    .hero-title { font-size: 1.75rem; }
    .hero-stats { gap: 1.5rem; }
    .home-hero { padding: 3.5rem 1.25rem 2.5rem; }
    .home-navbar-inner { padding: 0 1.25rem; }
    .home-content { padding: 2rem 1.25rem; }
    .journal-header { flex-wrap: wrap; }
    .journal-papers-header { display: none; }
    .paper-row { grid-template-columns: 1fr; }
    .paper-row > *:not(.paper-title-cell) { display: none; }
}
</style>
</head>
<body class="home-body">

<!-- ===== NAVBAR ===== -->
<nav class="home-navbar">
    <div class="home-navbar-inner">
        <a href="index.php" class="home-brand">
            <span class="home-brand-icon">📜</span>
            <span class="home-brand-text">RPMS</span>
        </a>
        <div class="home-nav-right">
            <a href="#journals" class="home-nav-link">Journals</a>
            <a href="login.php?tab=signup" class="btn-signup-nav">✍️ Register</a>
            <a href="login.php" class="btn-signin">🔐 Sign In</a>
        </div>
    </div>
</nav>

<!-- ===== HERO ===== -->
<section class="home-hero">
    <div class="hero-inner">
        <span class="hero-tag">🎓 Open Research Platform</span>
        <h1 class="hero-title">Research Paper<br><span>Management System</span></h1>
        <p class="hero-subtitle">
            Discover cutting-edge research, explore scientific journals, and track scholarly publications — all in one unified platform.
        </p>
        <div class="hero-cta">
            <a href="login.php?tab=signup" class="btn-hero-primary">✍️ Become an Author</a>
            <a href="#journals" class="btn-hero-secondary">📚 Browse Journals</a>
        </div>
        <div class="hero-stats">
            <div class="hero-stat-item">
                <span class="hero-stat-value"><?= $totalPapers ?></span>
                <span class="hero-stat-label">Research Papers</span>
            </div>
            <div class="hero-stat-item">
                <span class="hero-stat-value"><?= $totalJournals ?></span>
                <span class="hero-stat-label">Journals</span>
            </div>
            <div class="hero-stat-item">
                <span class="hero-stat-value"><?= $totalAuthors ?></span>
                <span class="hero-stat-label">Authors</span>
            </div>
        </div>
    </div>
</section>

<!-- ===== MAIN CONTENT ===== -->
<div class="home-content">

    <!-- Publish CTA -->
    <div class="publish-cta">
        <div class="publish-cta-text">
            <h3>Ready to share your research?</h3>
            <p>Authors can submit and publish their papers directly to journals on RPMS. Sign up today to get started.</p>
        </div>
        <div class="publish-cta-btns">
            <a href="login.php" class="btn-publish">🔐 Sign In to Publish</a>
            <a href="login.php?tab=signup" class="btn-register-cta">📝 Create Account</a>
        </div>
    </div>

    <!-- Journals Section -->
    <div id="journals">
        <div class="section-header">
            <div class="section-title">
                📚 Journals
                <span class="section-count"><?= count($journals) ?> journals</span>
            </div>
            <div class="section-search">
                <input type="text" class="search-input" id="journalSearch" placeholder="Search journals or papers…">
            </div>
        </div>

        <?php if (empty($journals)): ?>
        <div class="journal-empty">No journals found.</div>
        <?php else: ?>
        <div class="journal-list" id="journalList">
            <?php foreach ($journals as $journal):
                $jid = $journal['Journal_ID'];
                $papers = $papersByJournal[$jid] ?? [];
            ?>
            <div class="journal-card" data-journal-name="<?= strtolower(e($journal['Name'])) ?>">

                <div class="journal-header">
                    <div class="journal-icon">📚</div>
                    <div class="journal-meta">
                        <div class="journal-name"><?= e($journal['Name']) ?></div>
                        <div class="journal-details">
                            <?php if ($journal['ISSN']): ?>
                            <span>ISSN: <strong><?= e($journal['ISSN']) ?></strong></span>
                            <?php endif; ?>
                            <?php if ($journal['Impact_Factor'] !== null): ?>
                            <span class="journal-pill green">⚡ IF <?= number_format($journal['Impact_Factor'], 3) ?></span>
                            <?php endif; ?>
                            <?php if ($journal['Publisher']): ?>
                            <span class="journal-pill">🏢 <?= e($journal['Publisher']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="journal-papers-count">
                        <span class="papers-count-num"><?= count($papers) ?></span>
                        <span class="papers-count-label">Papers</span>
                    </div>
                </div>

                <div class="journal-papers">
                    <?php if (empty($papers)): ?>
                        <div class="no-papers">No papers in this journal yet.</div>
                    <?php else: ?>
                    <div class="journal-papers-header">
                        <span>Title / Authors</span>
                        <span>Date</span>
                        <span>Status</span>
                        <span></span>
                    </div>
                    <?php foreach ($papers as $paper): ?>
                    <div class="paper-row" data-paper-title="<?= strtolower(e($paper['Title'])) ?>" data-paper-authors="<?= strtolower(e($paper['Authors'] ?? '')) ?>">
                        <div class="paper-title-cell">
                            <div class="paper-title"><?= e($paper['Title']) ?></div>
                            <?php if ($paper['Authors']): ?>
                            <div class="paper-authors">✍️ <?= e($paper['Authors']) ?></div>
                            <?php endif; ?>
                            <?php if ($paper['Abstract']): ?>
                            <div class="paper-abstract-preview"><?= e($paper['Abstract']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="paper-cell"><?= e($paper['Submission_Date']) ?></div>
                        <div class="paper-cell">
                            <span class="badge badge-<?= e($paper['Status']) ?>">
                                <?= e(str_replace('_', ' ', $paper['Status'])) ?>
                            </span>
                        </div>
                        <div class="paper-cell"></div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- ===== FOOTER ===== -->
<footer class="home-footer">
    <p>© <?= date('Y') ?> RPMS — Research Paper Management System &nbsp;|&nbsp;
        <a href="login.php">Sign In / Register</a> &nbsp;|&nbsp;
        <a href="login.php?tab=editor">Editor Portal</a>
    </p>
</footer>

<script>
// Live search across journals and papers
document.getElementById('journalSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    const journals = document.querySelectorAll('.journal-card');

    journals.forEach(function (card) {
        if (!q) {
            card.style.display = '';
            card.querySelectorAll('.paper-row').forEach(r => r.style.display = '');
            return;
        }

        const jname  = card.dataset.journalName || '';
        const papers = card.querySelectorAll('.paper-row');
        let anyVisible = false;

        papers.forEach(function (row) {
            const title   = row.dataset.paperTitle   || '';
            const authors = row.dataset.paperAuthors || '';
            const match   = title.includes(q) || authors.includes(q) || jname.includes(q);
            row.style.display = match ? '' : 'none';
            if (match) anyVisible = true;
        });

        // Show journal if name matches or any paper matches
        card.style.display = (jname.includes(q) || anyVisible) ? '' : 'none';
        // If journal name matches alone, show all its papers
        if (jname.includes(q)) {
            papers.forEach(r => r.style.display = '');
        }
    });
});

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});
</script>
</body>
</html>
