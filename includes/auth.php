<?php
/**
 * auth.php — Session & Role-Based Access Helper
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require the user to be logged in.
 * If not, redirect to login with an optional message.
 */
function require_login(string $message = 'You must be logged in to access that page.'): void {
    if (empty($_SESSION['user_id'])) {
        $_SESSION['flash_error'] = $message;
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/**
 * Require the logged-in user to have one of the given roles.
 * @param string|array $roles  e.g. 'admin' or ['admin','author']
 */
function require_role($roles): void {
    require_login();
    $roles = (array) $roles;
    if (!in_array($_SESSION['role'], $roles, true)) {
        $_SESSION['flash_error'] = 'You do not have permission to access that page.';
        header('Location: ' . base_url('dashboard.php'));
        exit;
    }
}

/**
 * Check if the current user has one of the given roles (non-redirecting).
 */
function has_role($roles): bool {
    $roles = (array) $roles;
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles, true);
}

/**
 * Return the current user's role, or null if not logged in.
 */
function current_role(): ?string {
    return $_SESSION['role'] ?? null;
}

/**
 * Return the current user's ID.
 */
function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * Store a flash message (success or error).
 */
function flash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Retrieve and clear a flash message.
 */
function get_flash(string $type): ?string {
    if (isset($_SESSION['flash_' . $type])) {
        $msg = $_SESSION['flash_' . $type];
        unset($_SESSION['flash_' . $type]);
        return $msg;
    }
    return null;
}

/**
 * Build an absolute-root-relative URL for this project.
 * Adjust $base if deployed to a subdirectory.
 */
function base_url(string $path = ''): string {
    $scriptDir = dirname($_SERVER['SCRIPT_FILENAME']);
    $projectRoot = dirname(__DIR__); // __DIR__ is includes/
    
    // Normalize slashes for Windows/Linux
    $scriptDir = str_replace('\\', '/', $scriptDir);
    $projectRoot = str_replace('\\', '/', $projectRoot);
    
    $relative = str_replace($projectRoot, '', $scriptDir);
    $relative = trim($relative, '/');
    
    $depth = $relative === '' ? 0 : substr_count($relative, '/') + 1;
    $prefix = str_repeat('../', $depth);
    
    return $prefix . ltrim($path, '/');
}

/**
 * Sanitize output for HTML display.
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect helper.
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}
