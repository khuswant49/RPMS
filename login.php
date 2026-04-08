<?php
/**
 * login.php — Universal Sign In / Sign Up Portal
 * Handles: Admin, Author, Reviewer (username login)
 *          Editor (email login — toggled within Sign In)
 *          New Author Registration
 */
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Already logged in as regular user → dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php'); exit;
}
// Already logged in as editor → editor dashboard
if (!empty($_SESSION['editor_id'])) {
    header('Location: editor/dashboard.php'); exit;
}

// ── Which tab to show ──
$tab = $_GET['tab'] ?? 'signin';
if (!in_array($tab, ['signin','signup','editor'], true)) $tab = 'signin';
// Map legacy "editor" tab to signin with editor mode
$editorMode = ($tab === 'editor');
if ($editorMode) $tab = 'signin';

// ════════════════════════════════════════════
//  SIGN IN (regular users)
// ════════════════════════════════════════════
$signinErrors = [];
$signinIdentifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signin') {
    $tab = 'signin';
    $signinIdentifier = trim($_POST['identifier'] ?? '');
    $password         = $_POST['password'] ?? '';

    if ($signinIdentifier === '') $signinErrors[] = 'Username is required.';
    if ($password === '')          $signinErrors[] = 'Password is required.';

    if (empty($signinErrors)) {
        $stmt = $pdo->prepare('SELECT user_id, username, password, role FROM users WHERE username = ?');
        $stmt->execute([$signinIdentifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            header('Location: dashboard.php'); exit;
        } else {
            $signinErrors[] = 'Invalid username or password.';
        }
    }
}

// ════════════════════════════════════════════
//  EDITOR LOGIN
// ════════════════════════════════════════════
$editorErrors = [];
$editorEmail  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editor') {
    $tab         = 'signin';
    $editorMode  = true;
    $editorEmail = trim($_POST['editor_email'] ?? '');
    $password    = $_POST['password'] ?? '';

    if ($editorEmail === '') $editorErrors[] = 'Email is required.';
    if ($password === '')     $editorErrors[] = 'Password is required.';

    if (empty($editorErrors)) {
        $stmt = $pdo->prepare(
            'SELECT e.Editor_ID, e.Name, e.Email, e.Journal_ID, j.Name AS JournalName
             FROM editor e
             LEFT JOIN journal j ON e.Journal_ID = j.Journal_ID
             WHERE e.Email = ?'
        );
        $stmt->execute([$editorEmail]);
        $editor = $stmt->fetch();

        if ($editor) {
            // Check editor_accounts table first; fallback to demo password
            $ok = false;
            try {
                $chk = $pdo->prepare('SELECT password FROM editor_accounts WHERE editor_id = ?');
                $chk->execute([$editor['Editor_ID']]);
                $acc = $chk->fetch();
                if ($acc && password_verify($password, $acc['password'])) $ok = true;
            } catch (Exception $ignored) {}
            if (!$ok && $password === 'editor123') $ok = true;

            if ($ok) {
                session_regenerate_id(true);
                $_SESSION['editor_id']           = $editor['Editor_ID'];
                $_SESSION['editor_name']         = $editor['Name'];
                $_SESSION['editor_email']        = $editor['Email'];
                $_SESSION['editor_journal']      = $editor['Journal_ID'];
                $_SESSION['editor_journal_name'] = $editor['JournalName'];
                header('Location: editor/dashboard.php'); exit;
            } else {
                $editorErrors[] = 'Invalid password.';
            }
        } else {
            $editorErrors[] = 'No editor account found with that email.';
        }
    }
}

// ════════════════════════════════════════════
//  SIGN UP (new user / editor registration)
// ════════════════════════════════════════════
$signupErrors = [];
$sf = ['username'=>'','name'=>'','email'=>'','affiliation'=>'','journal_id'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signup') {
    $tab             = 'signup';
    $sf['username']  = trim($_POST['username']    ?? '');
    $sf['name']      = trim($_POST['name']        ?? '');
    $sf['email']     = trim($_POST['email']       ?? '');
    $sf['affiliation']= trim($_POST['affiliation'] ?? '');
    $sf['journal_id'] = $_POST['journal_id'] ?? '';
    $role_type       = $_POST['role_type'] ?? 'author';
    if (!in_array($role_type, ['author', 'reviewer', 'editor'])) $role_type = 'author';
    $password        = $_POST['password']  ?? '';
    $confirm         = $_POST['confirm']   ?? '';

    // Validation — common
    if ($sf['name'] === '')     $signupErrors[] = 'Full name is required.';
    if (!filter_var($sf['email'], FILTER_VALIDATE_EMAIL)) $signupErrors[] = 'A valid email is required.';
    if ($password === '')       $signupErrors[] = 'Password is required.';
    if ($password !== $confirm) $signupErrors[] = 'Passwords do not match.';

    // Role-specific validation
    if ($role_type === 'editor') {
        if (empty($sf['journal_id'])) $signupErrors[] = 'Please select a journal.';
        // Check if email already used by another editor
        if (empty($signupErrors)) {
            $ck = $pdo->prepare('SELECT 1 FROM editor WHERE Email = ?');
            $ck->execute([$sf['email']]);
            if ($ck->fetch()) $signupErrors[] = 'An editor with this email already exists.';
        }
    } else {
        if ($sf['username'] === '') $signupErrors[] = 'Username is required.';
        if (empty($signupErrors)) {
            $ck = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
            $ck->execute([$sf['username']]);
            if ($ck->fetch()) $signupErrors[] = 'Username already taken. Try another.';
        }
    }

    if (empty($signupErrors)) {
        try {
            $pdo->beginTransaction();

            if ($role_type === 'editor') {
                // Editor registration → editor + editor_accounts tables
                $e = $pdo->prepare('INSERT INTO editor (Name, Email, Journal_ID) VALUES (?, ?, ?)');
                $e->execute([$sf['name'], $sf['email'], (int)$sf['journal_id']]);
                $eid = $pdo->lastInsertId();

                $ea = $pdo->prepare('INSERT INTO editor_accounts (editor_id, password) VALUES (?, ?)');
                $ea->execute([$eid, password_hash($password, PASSWORD_BCRYPT)]);
            } else {
                // Author / Reviewer → users table
                $u = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
                $u->execute([$sf['username'], password_hash($password, PASSWORD_BCRYPT), $role_type]);
                $uid = $pdo->lastInsertId();

                if ($role_type === 'author') {
                    $a = $pdo->prepare('INSERT INTO author (Name, Affiliation, user_id) VALUES (?, ?, ?)');
                    $a->execute([$sf['name'], $sf['affiliation'] ?: null, $uid]);
                    $aid = $pdo->lastInsertId();

                    $em = $pdo->prepare('INSERT INTO author_email (Author_ID, Email) VALUES (?, ?)');
                    $em->execute([$aid, $sf['email']]);
                } else {
                    $r = $pdo->prepare('INSERT INTO reviewer (Name, Email, Expertise_Area, user_id) VALUES (?, ?, ?, ?)');
                    $r->execute([$sf['name'], $sf['email'], $sf['affiliation'] ?: null, $uid]);
                }
            }

            $pdo->commit();
            $signInTab = ($role_type === 'editor') ? 'editor' : 'signin';
            flash('success', '🎉 Account created! You can now sign in.');
            header('Location: login.php?tab=' . $signInTab); exit;
        } catch (Exception $ex) {
            $pdo->rollBack();
            $signupErrors[] = 'Registration error: ' . $ex->getMessage();
        }
    }
}

// Flash messages
$flashError   = get_flash('error');
$flashSuccess = get_flash('success');

// Fetch editors for demo hint
$demoEditors = $pdo->query(
    'SELECT e.Email, j.Name AS JournalName FROM editor e LEFT JOIN journal j ON e.Journal_ID = j.Journal_ID LIMIT 4'
)->fetchAll();

// Fetch journals for editor sign-up dropdown
$journals = $pdo->query('SELECT Journal_ID, Name FROM journal ORDER BY Name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In · RPMS</title>
<meta name="description" content="Sign in or create an account on the Research Paper Management System.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Source+Sans+3:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<style>
/* ── Page shell ── */
body.portal-body {
    font-family: 'Source Sans 3', sans-serif;
    background: linear-gradient(135deg, #0d1b3e 0%, #1a2340 40%, #2e3d80 75%, #4f63d2 100%);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem;
}

/* ── Back link ── */
.portal-back {
    align-self: flex-start;
    margin-left: calc(50% - 260px);
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    color: rgba(255,255,255,.6);
    font-size: .88rem;
    text-decoration: none;
    margin-bottom: .75rem;
    transition: color .2s;
}
.portal-back:hover { color: #fff; }

/* ── Card ── */
.portal-card {
    width: 100%;
    max-width: 520px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 32px 80px rgba(10,20,60,.45);
    overflow: hidden;
    animation: portalUp .4s ease;
}
@keyframes portalUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── Logo strip ── */
.portal-logo {
    background: linear-gradient(135deg, #1a2340, #2e3d80);
    text-align: center;
    padding: 2rem 2rem 1.6rem;
    position: relative;
}
.portal-logo-icon { font-size: 2.8rem; display: block; margin-bottom: .4rem; }
.portal-logo h1 {
    font-family: 'Merriweather', serif;
    font-size: 1.35rem;
    color: #fff;
    margin-bottom: .2rem;
}
.portal-logo p { font-size: .82rem; color: rgba(255,255,255,.55); }

/* ── Tabs ── */
.portal-tabs {
    display: flex;
    background: #f0f2f8;
    border-bottom: 2px solid #e2e6f0;
}
.ptab {
    flex: 1;
    padding: .85rem .5rem;
    text-align: center;
    font-size: .88rem;
    font-weight: 700;
    color: #8a93b2;
    cursor: pointer;
    border: none;
    background: transparent;
    font-family: inherit;
    transition: color .2s, background .2s;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: .35rem;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
}
.ptab:hover { color: #4f63d2; background: #e8eaf6; }
.ptab.active {
    color: #4f63d2;
    background: #fff;
    border-bottom-color: #4f63d2;
}
.ptab-icon { font-size: 1.05rem; }

/* ── Tab panels ── */
.portal-body-inner { padding: 2rem 2.25rem 2.25rem; }
.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* ── Forms ── */
.u-form-group { margin-bottom: 1.1rem; }
.u-label {
    display: block;
    font-size: .82rem;
    font-weight: 700;
    color: #5a6482;
    margin-bottom: .35rem;
}
.u-label .req { color: #dc2626; margin-left: .15rem; }
.u-input {
    width: 100%;
    padding: .62rem .95rem;
    border: 1.5px solid #dde1ee;
    border-radius: 9px;
    font-family: inherit;
    font-size: .95rem;
    color: #1c2235;
    background: #fff;
    transition: border-color .2s, box-shadow .2s;
}
.u-input:focus { outline: none; border-color: #4f63d2; box-shadow: 0 0 0 3px rgba(79,99,210,.1); }
.u-input.error { border-color: #dc2626; }
.u-hint { font-size: .76rem; color: #8a93b2; margin-top: .25rem; }
.u-grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }

/* ── Submit button ── */
.u-btn {
    width: 100%;
    padding: .8rem;
    border-radius: 10px;
    border: none;
    font-family: inherit;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: .45rem;
    margin-top: .75rem;
    transition: background .2s, transform .15s, box-shadow .2s;
}
.u-btn:hover { transform: translateY(-1px); }
.u-btn-primary { background: #4f63d2; color: #fff; box-shadow: 0 4px 14px rgba(79,99,210,.3); }
.u-btn-primary:hover { background: #3a4db8; box-shadow: 0 6px 20px rgba(79,99,210,.4); }
.u-btn-editor { background: #16a34a; color: #fff; box-shadow: 0 4px 14px rgba(22,163,74,.25); }
.u-btn-editor:hover { background: #15803d; }

/* ── Alert ── */
.u-alert {
    display: flex;
    align-items: flex-start;
    gap: .6rem;
    padding: .8rem 1rem;
    border-radius: 9px;
    font-size: .875rem;
    font-weight: 500;
    margin-bottom: 1.25rem;
    line-height: 1.5;
}
.u-alert-error   { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
.u-alert-success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }

/* ── Demo box ── */
.demo-box {
    background: #f8f9ff;
    border: 1px solid #e2e6f0;
    border-radius: 10px;
    padding: .9rem 1.1rem;
    margin-top: 1.5rem;
    font-size: .8rem;
    color: #5a6482;
}
.demo-box strong { display: block; color: #4f63d2; font-size: .82rem; margin-bottom: .4rem; }
.demo-box code {
    background: #dce0f4;
    border-radius: 4px;
    padding: 1px 5px;
    font-family: 'Courier New', monospace;
    font-size: .82rem;
}
.demo-box-editor { background: #f0fdf4; border-color: #bbf7d0; }
.demo-box-editor strong { color: #16a34a; }
.demo-box-editor code { background: #bbf7d0; color: #14532d; }
.demo-box ul { margin: .3rem 0 0; padding: 0; list-style: none; }
.demo-box li { margin-bottom: .2rem; }

/* ── Divider ──  */
.u-divider {
    text-align: center;
    font-size: .8rem;
    color: #b0b8d0;
    margin: 1.4rem 0 0;
    position: relative;
}
.u-divider::before, .u-divider::after {
    content: '';
    position: absolute;
    top: 50%;
    height: 1px;
    width: 40%;
    background: #e8eaf0;
}
.u-divider::before { left: 0; }
.u-divider::after  { right: 0; }

/* ── Sign-up section label ── */
.section-break {
    font-size: .73rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .09em;
    color: #8a93b2;
    margin: 1.4rem 0 .9rem;
    padding-top: 1rem;
    border-top: 1px solid #e2e6f0;
}

/* ── Login-mode toggle ── */
.login-mode-toggle {
    display: flex;
    background: #f0f2f8;
    border-radius: 10px;
    padding: 4px;
    margin-bottom: 1.3rem;
    gap: 4px;
}
.login-mode-btn {
    flex: 1;
    text-align: center;
    padding: .55rem .5rem;
    border-radius: 8px;
    font-family: inherit;
    font-size: .82rem;
    font-weight: 700;
    color: #8a93b2;
    cursor: pointer;
    border: none;
    background: transparent;
    transition: all .25s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: .35rem;
}
.login-mode-btn:hover { color: #5a6482; }
.login-mode-btn.active-user {
    background: #fff;
    color: #4f63d2;
    box-shadow: 0 2px 8px rgba(79,99,210,.15);
}
.login-mode-btn.active-editor {
    background: #fff;
    color: #16a34a;
    box-shadow: 0 2px 8px rgba(22,163,74,.15);
}

/* ── Login form sections ── */
.login-section { display: none; }
.login-section.active { display: block; }

/* Smooth slide animation */
.login-section {
    opacity: 0;
    transform: translateY(8px);
    transition: opacity .25s ease, transform .25s ease;
}
.login-section.active {
    opacity: 1;
    transform: translateY(0);
}

/* ── Responsive ── */
@media (max-width: 600px) {
    .portal-back { margin-left: 1rem; }
    .portal-body-inner { padding: 1.5rem 1.25rem; }
    .u-grid2 { grid-template-columns: 1fr; }
    .ptab { font-size: .8rem; padding: .75rem .25rem; }
}
</style>
</head>
<body class="portal-body">

<a href="index.php" class="portal-back">← Back to Home</a>

<div class="portal-card">

    <!-- Logo strip -->
    <div class="portal-logo">
        <span class="portal-logo-icon">📜</span>
        <h1>RPMS Portal</h1>
        <p>Research Paper Management System</p>
    </div>

    <!-- Tabs (only 2 now) -->
    <div class="portal-tabs" role="tablist">
        <button class="ptab <?= $tab === 'signin' ? 'active' : '' ?>"
                onclick="switchTab('signin')" role="tab" id="tab-signin" aria-controls="panel-signin">
            <span class="ptab-icon">🔐</span> Sign In
        </button>
        <button class="ptab <?= $tab === 'signup' ? 'active' : '' ?>"
                onclick="switchTab('signup')" role="tab" id="tab-signup" aria-controls="panel-signup">
            <span class="ptab-icon">✍️</span> Sign Up
        </button>
    </div>

    <div class="portal-body-inner">

        <?php if ($flashSuccess): ?>
        <div class="u-alert u-alert-success">✅ <?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
        <div class="u-alert u-alert-error">❌ <?= e($flashError) ?></div>
        <?php endif; ?>

        <!-- ════ SIGN IN PANEL ════ -->
        <div id="panel-signin" class="tab-panel <?= $tab === 'signin' ? 'active' : '' ?>" role="tabpanel">

            <?php if (!empty($signinErrors)): ?>
            <div class="u-alert u-alert-error">
                ❌ <?= e(implode(' ', $signinErrors)) ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($editorErrors)): ?>
            <div class="u-alert u-alert-error">
                ❌ <?= e(implode(' ', $editorErrors)) ?>
            </div>
            <?php endif; ?>

            <!-- Login mode toggle -->
            <div class="login-mode-toggle">
                <button type="button" class="login-mode-btn <?= !$editorMode ? 'active-user' : '' ?>" id="mode-user-btn" onclick="switchLoginMode('user')">
                    🔐 User Login
                </button>
                <button type="button" class="login-mode-btn <?= $editorMode ? 'active-editor' : '' ?>" id="mode-editor-btn" onclick="switchLoginMode('editor')">
                    ✒️ Editor Login
                </button>
            </div>

            <!-- User login form -->
            <div id="login-user" class="login-section <?= !$editorMode ? 'active' : '' ?>">
                <form method="POST" action="login.php" novalidate>
                    <input type="hidden" name="action" value="signin">

                    <div class="u-form-group">
                        <label class="u-label" for="identifier">Username</label>
                        <input type="text" id="identifier" name="identifier" class="u-input <?= !empty($signinErrors) ? 'error' : '' ?>"
                               value="<?= e($signinIdentifier) ?>" placeholder="Enter your username"
                               autocomplete="username" autofocus required>
                    </div>

                    <div class="u-form-group">
                        <label class="u-label" for="password_signin">Password</label>
                        <input type="password" id="password_signin" name="password" class="u-input"
                               placeholder="Enter your password" autocomplete="current-password" required>
                    </div>

                    <button type="submit" class="u-btn u-btn-primary">🔐 Sign In</button>
                </form>

                <div class="demo-box">
                    <strong>Demo Credentials</strong>
                    Admin: <code>admin</code> / <code>admin123</code><br>
                    Author: <code>aditi_auth</code> / <code>author123</code><br>
                    Reviewer: <code>kavita_rev</code> / <code>reviewer123</code>
                </div>
            </div>

            <!-- Editor login form -->
            <div id="login-editor" class="login-section <?= $editorMode ? 'active' : '' ?>">
                <form method="POST" action="login.php" novalidate>
                    <input type="hidden" name="action" value="editor">

                    <div class="u-form-group">
                        <label class="u-label" for="editor_email">Editor Email Address</label>
                        <input type="email" id="editor_email" name="editor_email" class="u-input <?= !empty($editorErrors) ? 'error' : '' ?>"
                               value="<?= e($editorEmail) ?>" placeholder="your@journal.org"
                               autocomplete="email" required>
                        <span class="u-hint">Use the email registered as your journal editor address.</span>
                    </div>

                    <div class="u-form-group">
                        <label class="u-label" for="password_editor">Password</label>
                        <input type="password" id="password_editor" name="password" class="u-input"
                               placeholder="Enter your editor password" required>
                    </div>

                    <button type="submit" class="u-btn u-btn-editor">✒️ Sign In as Editor</button>
                </form>

                <div class="demo-box demo-box-editor">
                    <strong>Demo Editor Credentials (password: <code>editor123</code>)</strong>
                    <ul>
                        <?php foreach ($demoEditors as $de): ?>
                        <li>📧 <code><?= e($de['Email']) ?></code> — <?= e($de['JournalName']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="u-divider">New to RPMS? <a href="#" onclick="switchTab('signup'); return false;" style="color:#4f63d2;font-weight:700;">Create a free account →</a></div>
        </div>

        <!-- ════ SIGN UP PANEL ════ -->
        <div id="panel-signup" class="tab-panel <?= $tab === 'signup' ? 'active' : '' ?>" role="tabpanel">

            <?php if (!empty($signupErrors)): ?>
            <div class="u-alert u-alert-error">
                ❌ <?= e(implode('<br>', array_map('htmlspecialchars', $signupErrors))) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <input type="hidden" name="action" value="signup">

                <div class="u-form-group">
                    <label class="u-label">Account Type <span class="req">*</span></label>
                    <div style="display:flex; gap:1.5rem; margin-top:0.4rem; padding-left:.25rem; font-size:.9rem;">
                        <label style="cursor:pointer;"><input type="radio" name="role_type" value="author" <?= (!isset($_POST['role_type']) || $_POST['role_type'] === 'author') ? 'checked' : '' ?> onchange="handleRoleChange(this.value)"> Author</label>
                        <label style="cursor:pointer;"><input type="radio" name="role_type" value="reviewer" <?= (isset($_POST['role_type']) && $_POST['role_type'] === 'reviewer') ? 'checked' : '' ?> onchange="handleRoleChange(this.value)"> Reviewer</label>
                        <label style="cursor:pointer;"><input type="radio" name="role_type" value="editor" <?= (isset($_POST['role_type']) && $_POST['role_type'] === 'editor') ? 'checked' : '' ?> onchange="handleRoleChange(this.value)"> Editor</label>
                    </div>
                </div>

                <div class="u-form-group">
                    <label class="u-label" for="reg_name">Full Name <span class="req">*</span></label>
                    <input type="text" id="reg_name" name="name" class="u-input"
                           value="<?= e($sf['name']) ?>" placeholder="Dr. Jane Smith" required>
                </div>

                <div class="u-form-group">
                    <label class="u-label" for="reg_email">Email Address <span class="req">*</span></label>
                    <input type="email" id="reg_email" name="email" class="u-input"
                           value="<?= e($sf['email']) ?>" placeholder="jane@university.edu" required>
                </div>

                <!-- Affiliation / Expertise (hidden for editor) -->
                <div class="u-form-group" id="group_affiliation">
                    <label class="u-label" for="reg_affiliation" id="lbl_affiliation">University / Affiliation</label>
                    <input type="text" id="reg_affiliation" name="affiliation" class="u-input"
                           value="<?= e($sf['affiliation']) ?>" placeholder="IIT Bombay, ML, Healthcare…">
                </div>

                <!-- Journal dropdown (editor only) -->
                <div class="u-form-group" id="group_journal" style="display:none;">
                    <label class="u-label" for="reg_journal">Assign to Journal <span class="req">*</span></label>
                    <select id="reg_journal" name="journal_id" class="u-input">
                        <option value="">— Select a Journal —</option>
                        <?php foreach ($journals as $j): ?>
                        <option value="<?= $j['Journal_ID'] ?>" <?= ($sf['journal_id'] == $j['Journal_ID']) ? 'selected' : '' ?>><?= e($j['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <p class="section-break">Account Credentials</p>

                <!-- Username (hidden for editor) -->
                <div class="u-form-group" id="group_username">
                    <label class="u-label" for="reg_username">Choose Username <span class="req">*</span></label>
                    <input type="text" id="reg_username" name="username" class="u-input"
                           value="<?= e($sf['username']) ?>" placeholder="jane_smith" autocomplete="username">
                </div>

                <div class="u-grid2">
                    <div class="u-form-group">
                        <label class="u-label" for="reg_password">Password <span class="req">*</span></label>
                        <input type="password" id="reg_password" name="password" class="u-input"
                               placeholder="Min 8 characters" autocomplete="new-password" required>
                    </div>
                    <div class="u-form-group">
                        <label class="u-label" for="reg_confirm">Confirm Password <span class="req">*</span></label>
                        <input type="password" id="reg_confirm" name="confirm" class="u-input"
                               placeholder="Repeat password" autocomplete="new-password" required>
                    </div>
                </div>

                <button type="submit" class="u-btn u-btn-primary">📝 Create Account</button>
            </form>

            <div class="u-divider">Already have an account? <a href="#" onclick="switchTab('signin'); return false;" style="color:#4f63d2;font-weight:700;">Sign In →</a></div>
        </div>

    </div><!-- /portal-body-inner -->
</div><!-- /portal-card -->

<script>
function switchTab(name) {
    // Panels
    document.querySelectorAll('.tab-panel').forEach(function(p) { p.classList.remove('active'); });
    document.querySelectorAll('.ptab').forEach(function(t) { t.classList.remove('active'); });
    document.getElementById('panel-' + name).classList.add('active');
    document.getElementById('tab-' + name).classList.add('active');
    // Update URL without reload
    const url = new URL(window.location);
    url.searchParams.set('tab', name);
    window.history.replaceState({}, '', url);
    // Focus first input
    const first = document.getElementById('panel-' + name).querySelector('input:not([type=hidden])');
    if (first) setTimeout(() => first.focus(), 50);
}

function switchLoginMode(mode) {
    var userSection = document.getElementById('login-user');
    var editorSection = document.getElementById('login-editor');
    var userBtn = document.getElementById('mode-user-btn');
    var editorBtn = document.getElementById('mode-editor-btn');

    if (mode === 'editor') {
        userSection.classList.remove('active');
        editorSection.classList.add('active');
        userBtn.classList.remove('active-user');
        editorBtn.classList.add('active-editor');
        var url = new URL(window.location);
        url.searchParams.set('tab', 'editor');
        window.history.replaceState({}, '', url);
        var emailField = document.getElementById('editor_email');
        if (emailField) setTimeout(function() { emailField.focus(); }, 50);
    } else {
        editorSection.classList.remove('active');
        userSection.classList.add('active');
        editorBtn.classList.remove('active-editor');
        userBtn.classList.add('active-user');
        var url = new URL(window.location);
        url.searchParams.set('tab', 'signin');
        window.history.replaceState({}, '', url);
        var idField = document.getElementById('identifier');
        if (idField) setTimeout(function() { idField.focus(); }, 50);
    }
}

// ── Sign-up: toggle fields based on role ──
function handleRoleChange(role) {
    var affiliationGroup = document.getElementById('group_affiliation');
    var journalGroup     = document.getElementById('group_journal');
    var usernameGroup    = document.getElementById('group_username');
    var lblAffiliation   = document.getElementById('lbl_affiliation');
    var regUsername       = document.getElementById('reg_username');

    if (role === 'editor') {
        affiliationGroup.style.display = 'none';
        journalGroup.style.display     = 'block';
        usernameGroup.style.display    = 'none';
        if (regUsername) regUsername.removeAttribute('required');
    } else {
        affiliationGroup.style.display = 'block';
        journalGroup.style.display     = 'none';
        usernameGroup.style.display    = 'block';
        if (regUsername) regUsername.setAttribute('required', '');
        lblAffiliation.innerText = (role === 'reviewer') ? 'Expertise Area' : 'University / Affiliation';
    }
}

// Activate correct tab from URL on load
(function() {
    var params = new URLSearchParams(window.location.search);
    var t = params.get('tab');
    if (t === 'editor') {
        switchTab('signin');
        switchLoginMode('editor');
    } else if (t && ['signin','signup'].includes(t)) {
        switchTab(t);
    }
    // Apply role-based field visibility on page load (for form re-submission)
    var checkedRole = document.querySelector('input[name="role_type"]:checked');
    if (checkedRole) handleRoleChange(checkedRole.value);
})();
</script>
</body>
</html>
