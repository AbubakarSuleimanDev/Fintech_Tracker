<?php
/**
 * HTML shell for public pages and admin pages.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/calculations.php';

/**
 * Return the file modification time as an automatic cache-busting version.
 * Paths are relative to the project root, e.g. assets/css/app.css.
 */
function asset_version(string $relativePath): string
{
    $filePath = dirname(__DIR__) . '/' . ltrim($relativePath, '/\\');
    clearstatcache(true, $filePath);
    $modifiedAt = is_file($filePath) ? filemtime($filePath) : false;

    return ($modifiedAt !== false) ? (string) $modifiedAt : '1';
}

/* ============================================================
 * SHARED PWA ASSETS
 * ============================================================ */
function render_pwa_head(): void {
    $basePath = BASE_URL; 
    ?>
    <meta name="google-site-verification" content="CfieBhCmjoCS_IrIXw3gdYSB_SOXYf2vpOLGtgPczDA" />
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <!-- Fallback for iOS which doesn't always read manifests perfectly -->
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $basePath ?>/assets/img/apple-touch-icon.png">
    <?php
}

/* ============================================================
 * PUBLIC LAYOUT
 * ============================================================ */

function public_header(string $title, bool $showPayNow = false): void
{
    $cycle = get_active_cycle();
    $flash = pop_flash();
    $basePath = BASE_URL; 
    $current = basename($_SERVER['PHP_SELF']);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title><?= e($title) ?> · FINTECH</title>
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/app.css?v=<?= asset_version('assets/css/app.css') ?>">
    <?php render_pwa_head(); ?>
</head>
<body class="public">
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= $basePath ?>/index.php" class="brand">
                <span class="brand-mark">FT</span>
                <span class="brand-text">
                    <strong style="font-size: 1.1rem; line-height: 1.1;">FINTECH <span style="color: var(--navy-2); font-style: italic;">Tracker</span></strong>
                    <!-- <small style="font-size: 0.75rem; color: var(--gray-400); line-height: 1;">Fil Madrasatil Imam Hassan</small> -->
                </span>
            </a>
            <nav class="desktop-nav" aria-label="Main navigation">
                <a href="<?= $basePath ?>/index.php"<?= $current === 'index.php' ? ' class="active"' : '' ?>>Overview</a>
                <a href="<?= $basePath ?>/members.php"<?= $current === 'members.php' ? ' class="active"' : '' ?>>Members</a>
                <a href="<?= $basePath ?>/contributions.php"<?= $current === 'contributions.php' ? ' class="active"' : '' ?>>Contributions</a>
                <a href="<?= $basePath ?>/rankings.php"<?= $current === 'rankings.php' ? ' class="active"' : '' ?>>Rankings</a>
                <a href="<?= $basePath ?>/admin/dashboard.php"<?= $current === 'admin/dashboard.php' ? ' class="active"' : '' ?>>Admin</a>
            </nav>
            <?php if ($showPayNow): ?>
                <button type="button" class="pay-now-trigger" id="pay-now-open" aria-haspopup="dialog" aria-controls="pay-now-modal">
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20"></path><path d="M6 15h3"></path></svg>
                    <span>Pay Now</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>">
            <div class="container"><?= e($flash['message']) ?></div>
        </div>
    <?php endif; ?>

    <main class="site-main">
        <div class="container">
    <?php
}

function public_footer(): void
{
    $basePath = BASE_URL; 
    $current = basename($_SERVER['PHP_SELF']);
    ?>
        </div>
    </main>

    <!-- Sticky Bottom Tab Bar with SVG Icons -->
    <nav class="bottom-nav">
        <a href="<?= $basePath ?>/index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
            Home
        </a>
        <a href="<?= $basePath ?>/members.php" class="<?= $current === 'members.php' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            Members
        </a>
        <a href="<?= $basePath ?>/contributions.php" class="<?= $current === 'contributions.php' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
            Matrix
        </a>
        <a href="<?= $basePath ?>/rankings.php" class="<?= $current === 'rankings.php' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path><path d="M4 22h16"></path><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path></svg>
            Rankings
        </a>
        <a href="<?= $basePath ?>/admin/dashboard.php" class="<?= (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
            Admin
        </a>
    </nav>

    <script src="<?= $basePath ?>/assets/js/app.js?v=<?= asset_version('assets/js/app.js') ?>" data-base-path="<?= e($basePath) ?>"></script>
</body>
</html>
    <?php
}

/* ============================================================
 * ADMIN LAYOUT
 * ============================================================ */

function admin_header(string $title): void
{
    $admin = current_admin();
    $flash = pop_flash();
    $current = basename($_SERVER['PHP_SELF']);
    $basePath = BASE_URL; 

    $nav = [
        $basePath.'/admin/dashboard.php'   => 'Dashboard',
        $basePath.'/admin/members.php'     => 'Members',
        $basePath.'/admin/payments.php'    => 'Record Payment',
        $basePath.'/admin/matrix.php'      => 'Payment Matrix',
        $basePath.'/admin/reversals.php'   => 'Reversals',
        $basePath.'/admin/settings.php'    => 'Settings',
        $basePath.'/index.php'             => 'View Public Site ↗'
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title><?= e($title) ?> · Admin · FINTECH Tracher</title>
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/app.css?v=<?= asset_version('assets/css/app.css') ?>">
    <?php render_pwa_head(); ?>
</head>
<body class="admin">
    <div class="admin-shell">
        <aside class="admin-sidebar" data-admin-sidebar>
            <a href="<?= $basePath ?>/admin/dashboard.php" class="admin-brand">
                <span class="brand-mark">FT</span>
                <span class="brand-text">
                    <strong>Admin</strong>
                    <small>FINTECH Tracher</small>
                </span>
            </a>
            <nav class="admin-nav">
                <?php foreach ($nav as $file => $label): ?>
                    <a href="<?= e($file) ?>"<?= $current === basename($file) ? ' class="active"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="admin-footer-nav">
                <p class="admin-user">Signed in as<br><strong><?= e($admin['display_name']) ?></strong></p>
                <a href="<?= $basePath ?>/admin/logout.php" class="btn btn-sm" style="background: var(--navy-2)">Logout</a>
            </div>
        </aside>
        <div class="admin-main">
            <header class="admin-topbar">
                <button class="nav-toggle" aria-label="Toggle sidebar" data-admin-toggle>
                    <span></span><span></span><span></span>
                </button>
                <h1><?= e($title) ?></h1>
            </header>
            <?php if ($flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
            <div class="admin-content">
    <?php
}

function admin_footer(): void
{
    $basePath = BASE_URL; 
    ?>
            </div>
        </div>
    </div>
    <script src="<?= $basePath ?>/assets/js/app.js?v=<?= asset_version('assets/js/app.js') ?>" data-base-path="<?= e($basePath) ?>"></script>
</body>
</html>
    <?php
}