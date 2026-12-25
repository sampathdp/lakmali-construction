<?php
// Fetch all active pages the user has permission to see
$db = new Database();
$userId = $_SESSION['id'] ?? 0;
$companyId = $_SESSION['company_id'] ?? 1;
$role_id = $_SESSION['role_id'] ?? 0;

// Fetch all active pages the user has permission to see based on 'View' right
$query = "SELECT p.id, p.page_name, p.page_route, p.page_category, p.icon, p.display_order
          FROM pages p
          JOIN user_permissions up ON p.id = up.page_id
          JOIN permissions perm ON up.permission_id = perm.id
          WHERE p.is_active = 1 
            AND up.user_id = ? 
            AND up.company_id = ? 
            AND perm.permission_name = 'View'
            AND up.is_granted = 1";
$params = [$userId, $companyId];

$query .= " ORDER BY 
            CASE 
                WHEN p.page_category = 'Dashboard' THEN 1
                WHEN p.page_category = 'Project' THEN 2
                WHEN p.page_category = 'Employee' THEN 3
                WHEN p.page_category = 'Drivers' THEN 3.5
                WHEN p.page_category = 'Report' THEN 4
                WHEN p.page_category = 'Expenses' THEN 5
                WHEN p.page_category = 'System' THEN 6
                ELSE 10
            END,
            p.display_order ASC";

$stmt = $db->prepareSelect($query, $params);
$pages = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

// Group pages by category
$sidebarTree = [];
$categoryIcons = [
    'Dashboard' => 'fas fa-th-large',
    'Project' => 'fas fa-brush',
    'Employee' => 'fas fa-users',
    'Drivers' => 'fas fa-gas-pump',
    'Report' => 'fas fa-chart-line',
    'Expenses' => 'fas fa-file-invoice-dollar',
    'System' => 'fas fa-cogs',
    'Customer & Vehicle' => 'fas fa-id-card',
    'Service Management' => 'fas fa-cogs',
    'Sales & Billing' => 'fas fa-file-invoice-dollar',
    'Inventory' => 'fas fa-boxes',
    'Finance' => 'fas fa-chart-pie',
    'DAG Module' => 'fas fa-shield-alt',
    'Rent Management' => 'fas fa-hand-holding-heart'
];

foreach ($pages as $p) {
    $cat = $p['page_category'] ?? 'Other';
    if (!isset($sidebarTree[$cat])) {
        $sidebarTree[$cat] = [
            'icon' => $categoryIcons[$cat] ?? 'fas fa-folder',
            'pages' => []
        ];
    }
    // Keep construction pages recognizable even when their database icon is blank.
    $pageIcon = trim((string)($p['icon'] ?? ''));
    $route = trim((string)($p['page_route'] ?? ''), '/');
    if (stripos($p['page_name'] ?? '', 'subcontract') !== false || stripos($route, 'Subcontractor') !== false) {
        $pageIcon = 'fas fa-handshake';
    } elseif (stripos($p['page_name'] ?? '', 'machinery') !== false || stripos($route, 'Machinery') !== false) {
        $pageIcon = 'fas fa-industry';
    }

    $sidebarTree[$cat]['pages'][] = [
        'id' => $p['id'],
        'name' => $p['page_name'],
        'route' => $p['page_route'],
        'icon' => $pageIcon ?: $sidebarTree[$cat]['icon']
    ];
}

$currentRoute = UserPermission::getCurrentPageRoute();

// Helper to check if any page in a category is active to keep menu open
function isCategoryActive($pages, $currentRoute) {
    foreach ($pages as $page) {
        if ($page['route'] == $currentRoute) return true;
    }
    return false;
}

// Output escaping helper
function sb_e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<style>
    /* Change --sb-accent / --sb-accent-tint / --sb-accent-line to re-theme the whole sidebar */
    .sidebar.sb-modern {
        --sb-accent: #2563eb;
        --sb-accent-tint: #eaf1ff;
        --sb-accent-line: #a9c1f5;
        --sb-ink: #1f2933;
        --sb-label: #5b6670;
        --sb-icon: #4b5563;
        --sb-border: #e5e9ee;
        --sb-hover: #f4f6f9;
    }

    .sidebar.sb-modern {
        background: #ffffff !important;
        font-family: 'Manrope', 'Outfit', 'Inter', system-ui, sans-serif;
        border-right: 1px solid var(--sb-border);
        box-shadow: none !important;
        top: 60px !important;
        height: calc(100vh - 60px) !important;
        z-index: 1000;
    }

    .sidebar.sb-modern .nav { padding: .85rem .75rem 2rem; }
    .sidebar.sb-modern .nav > .nav-item { margin: 0 0 .1rem; list-style: none; }

    /* ---------- Shared link reset (kills the template's purple gradient / slide effect) ---------- */
    .sidebar.sb-modern .nav-item > a,
    .sidebar.sb-modern .nav-collapse li > a {
        display: flex;
        align-items: center;
        gap: .75rem;
        margin: 0 !important;
        border: 1px solid transparent;
        border-radius: 9px;
        background: transparent !important;
        box-shadow: none !important;
        transform: none !important;
        color: var(--sb-ink);
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .sidebar.sb-modern .nav-item > a p { margin: 0; }

    /* ---------- Dashboard / plain items (icon + name) ---------- */
    .sidebar.sb-modern .nav-item > a.sb-item,
    .sidebar.sb-modern .nav-collapse li > a {
        padding: .55rem .8rem;
        font-size: .92rem;
        font-weight: 500;
    }
    .sidebar.sb-modern .nav-item > a.sb-item > i,
    .sidebar.sb-modern .nav-collapse li > a > i {
        flex: none;
        width: 20px;
        height: auto;
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
        border-radius: 0;
        font-size: .95rem;
        text-align: center;
        color: var(--sb-icon) !important;
    }
    .sidebar.sb-modern .nav-item > a.sb-item:hover,
    .sidebar.sb-modern .nav-collapse li > a:hover { background: var(--sb-hover) !important; }

    /* Active pill: light tint, thin border, accent text */
    .sidebar.sb-modern .nav-item.active > a.sb-item,
    .sidebar.sb-modern .nav-collapse li.active > a {
        background: var(--sb-accent-tint) !important;
        border-color: var(--sb-accent-line);
        color: var(--sb-accent) !important;
        font-weight: 600;
    }
    .sidebar.sb-modern .nav-item.active > a.sb-item > i,
    .sidebar.sb-modern .nav-collapse li.active > a > i { color: var(--sb-accent) !important; background: transparent !important; }

    /* ---------- Category headers: small spaced label + chevron ---------- */
    .sidebar.sb-modern .nav-item > a.sb-label {
        justify-content: space-between;
        padding: .7rem .8rem;
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--sb-label);
    }
    .sidebar.sb-modern .nav-item > a.sb-label > i { display: none; }
    .sidebar.sb-modern .nav-item > a.sb-label:hover { background: var(--sb-hover) !important; color: var(--sb-ink); }
    .sidebar.sb-modern .nav-item.submenu.active > a.sb-label,
    .sidebar.sb-modern .nav-item.active > a.sb-label { background: transparent !important; border-color: transparent; color: var(--sb-ink) !important; }

    /* Chevron: points right when closed, down when open */
    .sidebar.sb-modern .caret { margin-left: auto; flex: none; position: relative; width: 7px; height: 7px; }
    .sidebar.sb-modern .caret::before { display: none !important; }
    .sidebar.sb-modern .caret::after {
        content: '';
        position: absolute;
        inset: 0;
        margin: 0;
        border: 0;
        border-right: 1.5px solid var(--sb-label);
        border-bottom: 1.5px solid var(--sb-label);
        transform: rotate(-45deg);
        transition: transform .18s ease;
    }
    .sidebar.sb-modern a[aria-expanded="true"] .caret::after { transform: rotate(45deg); }

    /* ---------- Items inside an open category ---------- */
    .sidebar.sb-modern .nav-collapse { margin: 0 0 .35rem; padding: 0; border: 0; }
    .sidebar.sb-modern .nav-collapse li { list-style: none; margin: 0 0 .1rem; }
    .sidebar.sb-modern .nav-collapse .sub-item { margin: 0; font-size: inherit; color: inherit; }

    .sidebar.sb-modern a:focus-visible { outline: 2px solid var(--sb-accent); outline-offset: 1px; }

    .sidebar.sb-modern .sidebar-wrapper::-webkit-scrollbar { width: 6px; }
    .sidebar.sb-modern .sidebar-wrapper::-webkit-scrollbar-thumb { background: var(--sb-border); border-radius: 3px; }

    @media (max-width: 991px) {
        .sidebar.sb-modern { position: fixed !important; left: 0; transform: translateX(-100%); transition: transform 0.3s ease; z-index: 1050; box-shadow: 8px 0 30px rgba(18, 32, 43, .15) !important; }
        .sidebar.sb-modern.show { transform: translateX(0) !important; }
        body.sidebar-open::before { content: ''; position: fixed; top: 60px; left: 0; right: 0; bottom: 0; background: rgba(18, 32, 43, 0.45); z-index: 1040; }
    }
    @media (prefers-reduced-motion: reduce) { .sidebar.sb-modern * { transition: none !important; } }
</style>

<div class="sidebar sidebar-style-2 sb-modern" data-background-color="light">
    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <ul class="nav nav-secondary">
                <?php foreach ($sidebarTree as $category => $catData): ?>
                    <?php 
                    $visiblePages = $catData['pages'];
                    
                    if (empty($visiblePages)) continue;

                    // Flat item when the category holds exactly one page
                    if (count($visiblePages) === 1): 
                        $p = $visiblePages[0];
                        $isActive = ($currentRoute == $p['route']);
                        $isDashboard = ($category === 'Dashboard');
                    ?>
                        <li class="nav-item <?php echo $isActive ? 'active' : ''; ?>">
                            <a class="<?php echo $isDashboard ? 'sb-item' : 'sb-label'; ?>" href="<?php echo sb_e(BASE_URL . ltrim($p['route'], '/')); ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>>
                                <i class="<?php echo sb_e($p['icon'] ?: $catData['icon']); ?>"></i>
                                <p><?php echo sb_e($isDashboard ? $p['name'] : $category); ?></p>
                            </a>
                        </li>
                    <?php else: ?>
                        <?php 
                        $catId = preg_replace('/[^a-zA-Z0-9]/', '', $category); 
                        $isOpen = isCategoryActive($visiblePages, $currentRoute);
                        ?>
                        <li class="nav-item <?php echo $isOpen ? 'active submenu' : ''; ?>">
                            <a class="sb-label" data-bs-toggle="collapse" href="#<?php echo sb_e($catId); ?>" aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>">
                                <i class="<?php echo sb_e($catData['icon']); ?>"></i>
                                <p><?php echo sb_e($category); ?></p>
                                <span class="caret"></span>
                            </a>
                            <div class="collapse <?php echo $isOpen ? 'show' : ''; ?>" id="<?php echo sb_e($catId); ?>">
                                <ul class="nav nav-collapse">
                                    <?php foreach ($visiblePages as $page): ?>
                                        <?php $pageActive = ($currentRoute == $page['route']); ?>
                                        <li class="<?php echo $pageActive ? 'active' : ''; ?>">
                                            <a href="<?php echo sb_e(BASE_URL . ltrim($page['route'], '/')); ?>"<?php echo $pageActive ? ' aria-current="page"' : ''; ?>>
                                                <i class="<?php echo sb_e($page['icon']); ?>"></i>
                                                <span class="sub-item"><?php echo sb_e($page['name']); ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>