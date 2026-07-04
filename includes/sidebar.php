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
    $sidebarTree[$cat]['pages'][] = [
        'id' => $p['id'],
        'name' => $p['page_name'],
        'route' => $p['page_route'],
        'icon' => $p['icon']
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
?>
<style>
    :root {
        --sidebar-bg: #ffffff;
        --sidebar-hover: #f8f9fa;
        --sidebar-active: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --sidebar-text: #2d3748;
        --sidebar-text-muted: #718096;
        --sidebar-divider: #e2e8f0;
        --sidebar-section-text: #a0aec0;
        --sidebar-active-shadow: rgba(102, 126, 234, 0.2);
        /* Icon Colors */
        --icon-dashboard: #667eea;
        --icon-customer: #48bb78;
        --icon-vehicle: #ed8936;
        --icon-service: #4299e1;
        --icon-service-list: #38b2ac;
        --icon-service-package: #9f7aea;
        --icon-service-stage: #ed64a6;
        --icon-booking: #10b981;
        --icon-system: #805ad5;
        --icon-users: #667eea;
        --icon-roles: #ed8936;
        --icon-pages: #4299e1;
        --icon-permissions: #48bb78;
        --icon-time-slot: #ff9f43;
        --icon-inventory: #e74c3c;
        --icon-supplier: #3498db;
        --icon-category: #9b59b6;
        --icon-item: #27ae60;
        --icon-grn: #e67e22;
        --icon-invoice: #8e44ad;
        --icon-expense: #ef4444;
        --icon-reports: #f59e0b;
        --icon-finance: #2ecc71;
        --icon-rent: #4f46e5;
    }

    .sidebar {
        background: var(--sidebar-bg) !important;
        color: var(--sidebar-text);
        transition: all 0.3s ease;
        box-shadow: 2px 0 20px rgba(0, 0, 0, 0.08);
        border-right: 1px solid var(--sidebar-divider);
        top: 60px !important;
        height: calc(100vh - 60px) !important;
        z-index: 1000;
    }

    .sidebar .nav-section {
        margin: 1.5rem 0 0.5rem;
        padding: 0 20px;
    }

    .sidebar .nav-section .text-section {
        color: var(--sidebar-section-text);
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 0.5rem;
    }

    .sidebar .nav-item>a {
        color: var(--sidebar-text);
        padding: 0.75rem 1.25rem;
        margin: 0.2rem 0.75rem;
        border-radius: 12px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        position: relative;
    }

    .sidebar .nav-item>a:hover {
        background: var(--sidebar-hover);
        transform: translateX(5px);
    }

    .sidebar .nav-item>a i {
        margin-right: 12px;
        width: 24px;
        height: 24px;
        text-align: center;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        padding: 4px;
    }

    .sidebar .nav-item.active>a {
        background: var(--sidebar-active);
        color: white;
        font-weight: 600;
        box-shadow: 0 4px 15px var(--sidebar-active-shadow);
    }
    
    .sidebar .nav-item.active>a i {
        color: white !important;
        background: rgba(255, 255, 255, 0.2);
    }

    .sidebar .nav-collapse .sub-item {
        font-size: 0.9em;
        color: var(--sidebar-text-muted);
    }
    
    .sidebar .nav-collapse .nav-item a { padding: 0.6rem 1.25rem 0.6rem 3rem; }
    .sidebar .nav-collapse .nav-item a:hover .sub-item { color: var(--sidebar-text); }
    
    .sidebar .logo-header { padding: 1.5rem 1rem; border-bottom: 1px solid var(--sidebar-divider); background: #ffffff; }
    .sidebar .logo { display: flex; align-items: center; }
    .sidebar .logo img { max-height: 28px; width: auto; }
    .sidebar .nav-item>a p { margin: 0; font-size: 0.95rem; font-weight: 500; }
    .sidebar .caret { margin-left: auto; }
    .sidebar .sidebar-logo { display: none; }

    @media (max-width: 991px) {
        .sidebar { position: fixed !important; left: 0; transform: translateX(-100%); transition: transform 0.3s ease; z-index: 1050; }
        .sidebar.show { transform: translateX(0) !important; }
        body.sidebar-open::before { content: ''; position: fixed; top: 60px; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1040; }
    }
</style>

<div class="sidebar sidebar-style-2" data-background-color="light">
    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <ul class="nav nav-secondary" style="padding-top: 1rem;">
                <?php foreach ($sidebarTree as $category => $catData): ?>
                    <?php 
                    $visiblePages = $catData['pages'];
                    
                    if (empty($visiblePages)) continue;

                    // Special Render for flat item (if there's exactly 1 page in the category)
                    if (count($visiblePages) === 1): 
                        $p = $visiblePages[0];
                        $isActive = ($currentRoute == $p['route']);
                    ?>
                        <li class="nav-item <?php echo $isActive ? 'active' : ''; ?>">
                            <a href="<?php echo BASE_URL . ltrim($p['route'], '/'); ?>">
                                <i class="<?php echo $catData['icon'] ?? $p['icon']; ?>"></i>
                                <p><?php echo $category === 'Dashboard' ? $p['name'] : $category; ?></p>
                            </a>
                        </li>
                    <?php else: ?>
                        <?php 
                        $catId = preg_replace('/[^a-zA-Z0-9]/', '', $category); 
                        $isOpen = isCategoryActive($visiblePages, $currentRoute);
                        ?>
                        <li class="nav-item <?php echo $isOpen ? 'active submenu' : ''; ?>">
                            <a data-bs-toggle="collapse" href="#<?php echo $catId; ?>" aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>">
                                <i class="<?php echo $catData['icon']; ?>"></i>
                                <p><?php echo $category; ?></p>
                                <span class="caret"></span>
                            </a>
                            <div class="collapse <?php echo $isOpen ? 'show' : ''; ?>" id="<?php echo $catId; ?>">
                                <ul class="nav nav-collapse">
                                    <?php foreach ($visiblePages as $page): ?>
                                        <li class="<?php echo ($currentRoute == $page['route']) ? 'active' : ''; ?>">
                                            <a href="<?php echo BASE_URL . ltrim($page['route'], '/'); ?>">
                                                <i class="<?php echo $page['icon']; ?> me-2"></i>
                                                <span class="sub-item"><?php echo $page['name']; ?></span>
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
