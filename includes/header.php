<?php
// Load required files
require_once __DIR__ . '/../classes/Includes.php';

// Initialize user if logged in
$user = null;
if (isLoggedIn()) {
    try {
        $user = new User($_SESSION['id']);
        // Redirect if session exists but user record/username is missing
        if (empty($user->username)) {
            session_unset();
            session_destroy();
            if (!headers_sent()) {
                header('Location: ' . BASE_URL . 'views/auth/login.php?error=invalid_user');
                exit;
            } else {
                echo '<script>window.location.href = "' . BASE_URL . 'views/auth/login.php?error=invalid_user";</script>';
                exit;
            }
        }
    } catch (Exception $e) {
        error_log('User initialization error: ' . $e->getMessage());
    }
}

// Load company profile for header
$companyProfile = new CompanyProfile();
$companyProfile->loadActive($_SESSION['company_id'] ?? 1);
$companyLogo = $companyProfile->image_name ? BASE_URL . 'uploads/company/' . $companyProfile->image_name : null;
$companyName = $companyProfile->name ?: (APP_NAME ?? 'GaragePulse');

// Theme gradient mapping (used as the accent line and brand mark, so the company theme setting still applies)
$themeGradients = [
    'default' => 'linear-gradient(135deg, #1a1a2e 0%, #16213e 100%)',
    'purple' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
    'blue' => 'linear-gradient(135deg, #2193b0 0%, #6dd5ed 100%)',
    'green' => 'linear-gradient(135deg, #11998e 0%, #38ef7d 100%)',
    'red' => 'linear-gradient(135deg, #cb2d3e 0%, #ef473a 100%)',
    'orange' => 'linear-gradient(135deg, #f46b45 0%, #eea849 100%)',
    'dark' => 'linear-gradient(135deg, #232526 0%, #414345 100%)',
    'teal' => 'linear-gradient(135deg, #0f2027 0%, #2c5364 100%)',
];
$headerGradient = $themeGradients[$companyProfile->theme] ?? $themeGradients['default'];

$usernameSafe = htmlspecialchars($user->username ?? '', ENT_QUOTES, 'UTF-8');
$emailSafe = htmlspecialchars($user->email ?? '', ENT_QUOTES, 'UTF-8');
$userInitial = $user && !empty($user->username) ? strtoupper(mb_substr($user->username, 0, 1)) : '';
$csrfToken = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<meta name="csrf-token" content="<?php echo $csrfToken; ?>">

<style>
    /* =========================================================
       Top header
       ========================================================= */
    .top-header {
        --hd-bg: #ffffff;
        --hd-ink: #1f2933;
        --hd-muted: #5b6670;
        --hd-line: #e5e9ee;
        --hd-hover: #f4f6f9;
        --hd-accent: #2563eb;
        --hd-accent-tint: #eaf1ff;

        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 60px;
        background: var(--hd-bg);
        border-bottom: 1px solid var(--hd-line);
        display: flex;
        align-items: stretch;
        justify-content: space-between;
        padding: 0;
        z-index: 1030;
        font-family: 'Manrope', 'Outfit', 'Inter', system-ui, sans-serif;
    }

    /* Company theme colour shows as a thin line along the top edge */
    .top-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: <?php echo $headerGradient; ?>;
    }

    .header-left { display: flex; align-items: center; min-width: 0; }

    .header-brand {
        display: flex;
        align-items: center;
        gap: .7rem;
        height: 100%;
        padding: 3px 1rem 0 1.1rem;
        text-decoration: none;
        color: var(--hd-ink);
        min-width: 0;
    }
    .header-brand:hover { color: var(--hd-ink); text-decoration: none; }

    @media (min-width: 992px) {
        /* Brand block lines up with the 265px sidebar below it */
        .header-brand { width: 265px; border-right: 1px solid var(--hd-line); }
    }

    .header-logo { height: 34px; max-width: 120px; object-fit: contain; flex: none; }
    .header-logo-fallback {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: <?php echo $headerGradient; ?>;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: none;
        font-size: .95rem;
    }

    .header-title {
        font-weight: 800;
        font-size: 1rem;
        letter-spacing: -.01em;
        color: var(--hd-ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .header-actions { display: flex; align-items: center; gap: .35rem; padding: 3px 1rem 0 0; }

    .header-btn {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: transparent;
        border: 1px solid transparent;
        color: var(--hd-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
        position: relative;
    }
    .header-btn:hover { background: var(--hd-hover); color: var(--hd-ink); }

    .header-btn .badge {
        position: absolute;
        top: 3px;
        right: 3px;
        min-width: 16px;
        font-size: .62rem;
        font-weight: 700;
        padding: 2px 4px;
        border-radius: 999px;
        border: 2px solid var(--hd-bg);
        box-sizing: content-box;
    }

    .header-divider { width: 1px; height: 24px; background: var(--hd-line); margin: 0 .4rem; }

    .user-dropdown {
        display: flex;
        align-items: center;
        gap: .55rem;
        padding: .25rem .6rem .25rem .3rem;
        border-radius: 999px;
        background: transparent;
        border: 1px solid var(--hd-line);
        color: var(--hd-ink);
        cursor: pointer;
        transition: background-color .15s ease;
        text-decoration: none;
    }
    .user-dropdown:hover { background: var(--hd-hover); color: var(--hd-ink); text-decoration: none; }

    .user-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: var(--hd-accent-tint);
        color: var(--hd-accent);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .82rem;
        font-weight: 800;
    }
    .user-name { font-weight: 600; font-size: .88rem; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .top-header :focus-visible { outline: 2px solid var(--hd-accent); outline-offset: 2px; }

    /* Mobile sidebar toggle */
    .sidebar-toggle {
        display: none;
        width: 38px;
        height: 38px;
        margin: 3px 0 0 .75rem;
        border-radius: 10px;
        background: transparent;
        border: 1px solid var(--hd-line);
        color: var(--hd-ink);
        cursor: pointer;
        align-items: center;
        justify-content: center;
    }
    .sidebar-toggle:hover { background: var(--hd-hover); }

    /* Dropdown menus */
    .top-header .dropdown-menu {
        border: 1px solid var(--hd-line);
        box-shadow: 0 12px 32px -8px rgba(18, 32, 43, .18);
        border-radius: 12px;
        padding: .4rem;
        min-width: 230px;
        margin-top: .5rem !important;
    }
    .top-header .dropdown-item { border-radius: 8px; padding: .55rem .8rem; font-size: .9rem; font-weight: 500; display: flex; align-items: center; gap: .6rem; }
    .top-header .dropdown-item i { width: 16px; text-align: center; color: var(--hd-muted); }
    .top-header .dropdown-item:hover { background: var(--hd-hover); }
    .top-header .dropdown-item.text-danger i { color: inherit; }
    .menu-user { padding: .6rem .8rem .7rem; border-bottom: 1px solid var(--hd-line); margin-bottom: .35rem; }
    .menu-user .menu-name { font-weight: 700; font-size: .92rem; }
    .menu-user .menu-email { font-size: .8rem; color: var(--hd-muted); word-break: break-all; }

    @media (max-width: 991.98px) {
        .sidebar-toggle { display: flex; }
        .header-brand { padding-left: .75rem; }
    }
    @media (max-width: 575.98px) {
        .header-title { display: none; }
        .user-name, .user-dropdown .fa-chevron-down { display: none; }
        .user-dropdown { padding: .25rem; }
        .header-divider { display: none; }
    }

    /* =========================================================
       Preloader
       ========================================================= */
    #global-preloader {
        position: fixed;
        inset: 0;
        z-index: 2000;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: opacity .35s ease, visibility .35s ease;
    }
    #global-preloader.fade-out { opacity: 0; visibility: hidden; pointer-events: none; }
    #global-preloader .loader-pulse {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        border: 3px solid #e5e9ee;
        border-top-color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: hdSpin .9s linear infinite;
    }
    #global-preloader .loader-pulse i { display: none; }
    @keyframes hdSpin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { #global-preloader .loader-pulse { animation-duration: 2.5s; } }

    /* =========================================================
       Dark mode
       ========================================================= */
    :root {
        --bg-light: #f8fafc;
        --bg-card: #ffffff;
        --text-primary: #1e293b;
        --text-secondary: #64748b;
        --border-color: #e2e8f0;
    }

    body.dark-mode {
        --bg-light: #0f172a;
        --bg-card: #1e293b;
        --text-primary: #f1f5f9;
        --text-secondary: #94a3b8;
        --border-color: #334155;
        --primary: #818cf8;
        --bg-main: var(--bg-light);

        /* Variables used by the redesigned dashboard page */
        --surface: #1e293b;
        --line: #334155;
        --canvas: #0f172a;
        --ink: #f1f5f9;
        --ink-soft: #cbd5e1;
        --muted: #94a3b8;
        --brand-tint: rgba(15, 118, 110, .22);

        background-color: var(--bg-light) !important;
        color: var(--text-primary) !important;
    }

    /* Header */
    body.dark-mode .top-header {
        --hd-bg: #111c2e;
        --hd-ink: #f1f5f9;
        --hd-muted: #94a3b8;
        --hd-line: #263449;
        --hd-hover: #1e293b;
        --hd-accent: #7aa2ff;
        --hd-accent-tint: rgba(122, 162, 255, .16);
    }
    body.dark-mode .top-header .dropdown-menu { background: #111c2e !important; }
    body.dark-mode #global-preloader { background: #0f172a; }
    body.dark-mode #global-preloader .loader-pulse { border-color: #263449; border-top-color: #7aa2ff; }

    /* Sidebar (redesigned .sb-modern sidebar reads these variables) */
    body.dark-mode .sidebar.sb-modern {
        --sb-accent: #7aa2ff;
        --sb-accent-tint: rgba(122, 162, 255, .16);
        --sb-accent-line: rgba(122, 162, 255, .4);
        --sb-ink: #e2e8f0;
        --sb-label: #94a3b8;
        --sb-icon: #94a3b8;
        --sb-border: #263449;
        --sb-hover: #1e293b;
        background: #111c2e !important;
    }

    /* Cards & containers */
    body.dark-mode .card,
    body.dark-mode .company-card,
    body.dark-mode .module-section,
    body.dark-mode .page-header,
    body.dark-mode .selector-card,
    body.dark-mode .stat-card,
    body.dark-mode .chart-card,
    body.dark-mode .table-card,
    body.dark-mode .qr-card,
    body.dark-mode .quick-nav-card,
    body.dark-mode .quick-actions-card,
    body.dark-mode .data-card {
        background-color: var(--bg-card) !important;
        border-color: var(--border-color) !important;
        color: var(--text-primary) !important;
        box-shadow: none !important;
    }
    body.dark-mode .data-card-header { background-color: var(--bg-light) !important; border-bottom-color: var(--border-color) !important; }
    body.dark-mode .card-body { background-color: transparent !important; color: var(--text-primary) !important; }

    /* Headings and text */
    body.dark-mode h1, body.dark-mode h2, body.dark-mode h3,
    body.dark-mode h4, body.dark-mode h5, body.dark-mode h6,
    body.dark-mode .card-title, body.dark-mode .page-title,
    body.dark-mode .data-card-header h5,
    body.dark-mode label, body.dark-mode .form-label,
    body.dark-mode .modal-title, body.dark-mode th { color: #f8fafc !important; }

    body.dark-mode .text-muted, body.dark-mode .text-secondary,
    body.dark-mode .form-text, body.dark-mode .card-category,
    body.dark-mode p { color: #cbd5e1 !important; }

    /* Forms */
    body.dark-mode .form-control,
    body.dark-mode .form-select,
    body.dark-mode .input-group-text {
        background-color: #0f172a !important;
        border-color: #475569 !important;
        color: var(--text-primary) !important;
    }
    body.dark-mode .form-control:focus,
    body.dark-mode .form-select:focus { background-color: #0f172a !important; border-color: var(--primary) !important; color: #fff !important; }
    body.dark-mode .form-control::placeholder { color: #64748b !important; opacity: 1; }

    /* Tables */
    body.dark-mode .table { color: var(--text-primary) !important; background-color: var(--bg-card) !important; }
    body.dark-mode .table thead th { background-color: #0f172a !important; color: #e2e8f0 !important; border-bottom-color: var(--border-color) !important; }
    body.dark-mode .table tbody td, body.dark-mode .table th { border-color: var(--border-color) !important; }
    body.dark-mode .table > :not(caption) > * > * { background-color: var(--bg-card) !important; color: var(--text-primary) !important; border-color: var(--border-color) !important; }
    body.dark-mode .table-striped > tbody > tr:nth-of-type(odd) > * { background-color: rgba(255, 255, 255, .03) !important; }
    body.dark-mode .table-hover > tbody > tr:hover > * { background-color: rgba(255, 255, 255, .06) !important; color: #fff !important; }

    /* Modals, dropdowns, alerts */
    body.dark-mode .modal-content { background-color: var(--bg-card) !important; border-color: var(--border-color) !important; }
    body.dark-mode .modal-header, body.dark-mode .modal-footer { border-color: var(--border-color) !important; }
    body.dark-mode .close { color: var(--text-primary) !important; }
    body.dark-mode .dropdown-menu { background-color: var(--bg-card) !important; border-color: var(--border-color) !important; }
    body.dark-mode .dropdown-item { color: var(--text-primary) !important; }
    body.dark-mode .dropdown-item:hover, body.dark-mode .dropdown-item:focus { background-color: rgba(255, 255, 255, .08) !important; color: #fff !important; }
    body.dark-mode .btn-outline-secondary { border-color: var(--text-secondary) !important; color: var(--text-secondary) !important; }
    body.dark-mode .btn-outline-secondary:hover { background-color: var(--text-secondary) !important; color: #fff !important; }
    body.dark-mode .swal2-popup { background: var(--bg-card) !important; color: var(--text-primary) !important; }
    body.dark-mode .swal2-title, body.dark-mode .swal2-content { color: var(--text-primary) !important; }

    /* DataTables & pagination */
    body.dark-mode .dataTables_wrapper .dataTables_length,
    body.dark-mode .dataTables_wrapper .dataTables_filter,
    body.dark-mode .dataTables_wrapper .dataTables_info,
    body.dark-mode .dataTables_wrapper .dataTables_processing,
    body.dark-mode .dataTables_wrapper .dataTables_paginate { color: var(--text-primary) !important; }
    body.dark-mode .dataTables_wrapper .dataTables_length select,
    body.dark-mode .dataTables_wrapper .dataTables_filter input { background-color: var(--bg-light) !important; border: 1px solid var(--border-color) !important; color: var(--text-primary) !important; }
    body.dark-mode .page-item .page-link { background-color: var(--bg-card) !important; border-color: var(--border-color) !important; color: var(--text-primary) !important; }
    body.dark-mode .page-item.disabled .page-link { background-color: var(--bg-light) !important; color: var(--text-secondary) !important; }
    body.dark-mode .page-item.active .page-link { background-color: var(--primary) !important; border-color: var(--primary) !important; color: #fff !important; }

    /* Quick nav */
    body.dark-mode .quick-nav-title { color: #fff !important; }
    body.dark-mode .quick-nav-desc { color: var(--text-secondary) !important; }
</style>

<!-- Global preloader -->
<div id="global-preloader" class="preloader" aria-hidden="true">
    <div class="loader-pulse"><i class="fas fa-circle-notch"></i></div>
</div>

<header class="top-header">
    <!-- Left: sidebar toggle + brand -->
    <div class="header-left">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Open menu">
            <i class="fas fa-bars"></i>
        </button>
        <a href="<?php echo BASE_URL; ?>" class="header-brand">
            <?php if ($companyLogo): ?>
                <img src="<?php echo htmlspecialchars($companyLogo, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?php echo htmlspecialchars($companyName); ?>" class="header-logo">
            <?php else: ?>
                <span class="header-logo-fallback"><i class="fas fa-building"></i></span>
            <?php endif; ?>
            <span class="header-title"><?php echo htmlspecialchars($companyName); ?></span>
        </a>
    </div>

    <!-- Right: actions -->
    <div class="header-actions">
        <!-- Dark mode toggle -->
        <button class="header-btn" id="darkModeToggle" type="button" title="Toggle dark mode" aria-label="Toggle dark mode">
            <i class="fas fa-moon"></i>
        </button>

        <!-- Notifications -->
        <div class="dropdown">
            <button class="header-btn" type="button" data-bs-toggle="dropdown" aria-label="Notifications">
                <i class="fas fa-bell"></i>
                <span class="badge bg-danger" id="notifBadge">0</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-3 text-muted text-center small">
                    <i class="fas fa-bell-slash me-2"></i>No new notifications
                </li>
            </ul>
        </div>

        <?php if ($user): ?>
            <span class="header-divider"></span>
            <!-- User menu -->
            <div class="dropdown">
                <a href="#" class="user-dropdown" data-bs-toggle="dropdown" aria-label="Account menu">
                    <span class="user-avatar"><?php echo htmlspecialchars($userInitial); ?></span>
                    <span class="user-name"><?php echo $usernameSafe; ?></span>
                    <i class="fas fa-chevron-down" style="font-size: .65rem; opacity: .7;"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <div class="menu-user">
                            <div class="menu-name"><?php echo $usernameSafe; ?></div>
                            <div class="menu-email"><?php echo $emailSafe; ?></div>
                        </div>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?php echo BASE_URL; ?>views/User/change_password.php">
                            <i class="fas fa-key"></i>Change password
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?php echo BASE_URL; ?>Ajax/php/user.php" method="post">
                            <input type="hidden" name="action" value="logout">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <button type="submit" class="dropdown-item text-danger w-100">
                                <i class="fas fa-sign-out-alt"></i>Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</header>

<script>
    (function () {
        var darkModeToggle = document.getElementById('darkModeToggle');
        var darkIcon = darkModeToggle ? darkModeToggle.querySelector('i') : null;

        function setDarkIcon(isDark) {
            if (!darkIcon) return;
            darkIcon.classList.toggle('fa-sun', isDark);
            darkIcon.classList.toggle('fa-moon', !isDark);
        }

        // Apply the saved theme immediately to avoid a flash of light mode
        var savedDark = false;
        try { savedDark = localStorage.getItem('theme') === 'dark'; } catch (e) {}
        if (savedDark) document.body.classList.add('dark-mode');
        setDarkIcon(savedDark);

        if (darkModeToggle) {
            darkModeToggle.addEventListener('click', function () {
                var isDark = document.body.classList.toggle('dark-mode');
                setDarkIcon(isDark);
                try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) {}
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            // Preloader
            var preloader = document.getElementById('global-preloader');
            if (preloader) {
                var hide = function () { setTimeout(function () { preloader.classList.add('fade-out'); }, 300); };
                if (document.readyState === 'complete') hide();
                else window.addEventListener('load', hide);
            }

            // Hide the notification badge while the count is zero
            var badge = document.getElementById('notifBadge');
            if (badge && badge.textContent.trim() === '0') badge.style.display = 'none';

            // Mobile sidebar
            var sidebarToggle = document.getElementById('sidebarToggle');
            var sidebar = document.querySelector('.sidebar');
            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    sidebar.classList.toggle('show');
                    document.body.classList.toggle('sidebar-open');
                });

                // Close sidebar when clicking outside on mobile
                document.addEventListener('click', function (e) {
                    if (window.innerWidth <= 991 && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                        sidebar.classList.remove('show');
                        document.body.classList.remove('sidebar-open');
                    }
                });
            }
        });
    })();
</script>