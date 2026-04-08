<?php
/**
 * header.php — Shared navigation header & sidebar
 * Variables expected: $pageTitle (string)
 */
if (session_status() === PHP_SESSION_NONE) session_start();
$role    = $_SESSION['role']     ?? '';
$uname   = $_SESSION['username'] ?? '';
$current = basename($_SERVER['PHP_SELF']);
$dir     = basename(dirname($_SERVER['PHP_SELF']));

$successMsg = get_flash('success');
$errorMsg   = get_flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Research Paper Management System — manage papers, authors, reviews, journals and publishers.">
<title><?= e($pageTitle ?? 'RPMS') ?> · RPMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Source+Sans+3:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">📜</span>
        <span class="brand-text">RPMS</span>
    </div>
    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($uname, 0, 1)) ?></div>
        <div class="user-info">
            <span class="user-name"><?= e($uname) ?></span>
            <span class="role-badge role-<?= e($role) ?>"><?= ucfirst(e($role)) ?></span>
        </div>
    </div>

    <ul class="nav-menu">
        <li class="nav-item <?= ($current === 'dashboard.php') ? 'active' : '' ?>">
            <a href="<?= base_url('dashboard.php') ?>" class="nav-link">
                <span class="nav-icon">🏠</span> Dashboard
            </a>
        </li>

        <?php if ($role === 'admin' || $role === 'author'): ?>
        <li class="nav-section">Papers</li>
        <li class="nav-item <?= ($dir === 'papers') ? 'active' : '' ?>">
            <a href="<?= base_url('papers/index.php') ?>" class="nav-link">
                <span class="nav-icon">📄</span> Research Papers
            </a>
        </li>
        <?php if ($role === 'author'): ?>
        <li class="nav-item <?= ($dir === 'papers' && $current === 'publish.php') ? 'active' : '' ?>">
            <a href="<?= base_url('papers/publish.php') ?>" class="nav-link">
                <span class="nav-icon">📤</span> Publish a Paper
            </a>
        </li>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
        <li class="nav-item <?= ($dir === 'authors') ? 'active' : '' ?>">
            <a href="<?= base_url('authors/index.php') ?>" class="nav-link">
                <span class="nav-icon">✍️</span> Authors
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role === 'admin' || $role === 'reviewer'): ?>
        <li class="nav-section">Reviews</li>
        <li class="nav-item <?= ($dir === 'reviews') ? 'active' : '' ?>">
            <a href="<?= base_url('reviews/index.php') ?>" class="nav-link">
                <span class="nav-icon">⭐</span> Reviews
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role === 'admin' || $role === 'author'): ?>
        <li class="nav-section">Publishing</li>
        <li class="nav-item <?= ($dir === 'journals') ? 'active' : '' ?>">
            <a href="<?= base_url('journals/index.php') ?>" class="nav-link">
                <span class="nav-icon">📚</span> Journals
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
        <li class="nav-item <?= ($dir === 'publishers') ? 'active' : '' ?>">
            <a href="<?= base_url('publishers/index.php') ?>" class="nav-link">
                <span class="nav-icon">🏢</span> Publishers
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-section">Account</li>
        <li class="nav-item">
            <a href="<?= base_url('logout.php') ?>" class="nav-link nav-logout">
                <span class="nav-icon">🚪</span> Logout
            </a>
        </li>
    </ul>
</nav>

<!-- ===== MAIN WRAPPER ===== -->
<div class="main-wrapper">
    <header class="topbar">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">&#9776;</button>
        <h1 class="page-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
    </header>

    <!-- Flash messages -->
    <?php if ($successMsg): ?>
    <div class="alert alert-success" role="alert">
        <span>✅</span> <?= e($successMsg) ?>
        <button class="alert-close" onclick="this.parentElement.remove()">×</button>
    </div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
    <div class="alert alert-error" role="alert">
        <span>❌</span> <?= e($errorMsg) ?>
        <button class="alert-close" onclick="this.parentElement.remove()">×</button>
    </div>
    <?php endif; ?>

    <main class="content">
