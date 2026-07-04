<?php
require_once 'config/config.php';
require_once 'classes/Database.php';

$db = new Database();

// 1. Create directory if not exists
if (!is_dir('C:/xampp/htdocs/construction/views/ExpenseCategory')) {
    mkdir('C:/xampp/htdocs/construction/views/ExpenseCategory', 0777, true);
}

// 2. Insert into pages table if not exists
$stmt = $db->prepareSelect("SELECT id FROM pages WHERE page_route = 'views/ExpenseCategory/'");
$page = $stmt->fetch();

if (!$page) {
    $db->prepareExecute(
        "INSERT INTO pages (page_name, page_route, page_category, description, icon, display_order, is_active) 
         VALUES ('Expense Categories', 'views/ExpenseCategory/', 'System Admin', 'Manage Expense Categories', 'fas fa-tags', 10, 1)"
    );
    $pageId = $db->getLastInsertId();
    
    // Grant access to user 1
    $db->prepareExecute("INSERT INTO user_permissions (user_id, company_id, page_id, permission_id, is_granted) VALUES (1, 1, ?, 1, 1)", [$pageId]); // View
    $db->prepareExecute("INSERT INTO user_permissions (user_id, company_id, page_id, permission_id, is_granted) VALUES (1, 1, ?, 2, 1)", [$pageId]); // Create
    $db->prepareExecute("INSERT INTO user_permissions (user_id, company_id, page_id, permission_id, is_granted) VALUES (1, 1, ?, 3, 1)", [$pageId]); // Edit
    $db->prepareExecute("INSERT INTO user_permissions (user_id, company_id, page_id, permission_id, is_granted) VALUES (1, 1, ?, 4, 1)", [$pageId]); // Delete
}

// 3. Create views/ExpenseCategory/index.php
$indexContent = <<<'PHP'
<?php
session_start();
require_once '../../classes/Includes.php';

requirePagePermission('View');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Categories - <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        :root {
            --primary-color: #059669;
            --primary-hover: #047857;
            --secondary-color: #64748b;
            --success-color: #059669;
            --warning-color: #d97706;
            --danger-color: #dc2626;
            --info-color: #0891b2;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        .page-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem; padding: 1.5rem 2rem; color: #fff; }
        .data-card { background: #fff; border: 1px solid var(--border-color); border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; }
        .data-card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); background-color: #fff; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        .data-card-header h5 { margin: 0; font-size: 1rem; font-weight: 600; color: var(--text-dark); }
        .table { margin-bottom: 0; font-size: 0.875rem; }
        .table thead th { background-color: var(--bg-light); border-bottom: 2px solid var(--border-color); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); padding: 1rem; white-space: nowrap; }
        .table tbody td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid var(--border-color); color: var(--text-dark); }
        .table tbody tr:hover { background-color: var(--bg-light); }
        
        .modal-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #fff; border: none; border-radius: 12px 12px 0 0; }
        .modal-header .btn-close { filter: brightness(0) invert(1); }
        .modal-content { border-radius: 12px; border: none; }
        .modal-footer { background-color: var(--bg-light); border-top: 1px solid var(--border-color); }
        .form-label { font-size: 0.8125rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; }
        .form-control { font-size: 0.875rem; border-color: var(--border-color); border-radius: 8px; padding: 0.625rem 0.875rem; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid p-0">
                    <div class="page-header d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="h3 fw-bold mb-0 text-white"><i class="fas fa-tags me-2"></i>Expense Categories</h1>
                            <p class="text-white-50 mb-0 mt-1">Manage categories for project expenses</p>
                        </div>
                        <?php if (hasPagePermission('Create')): ?>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal">
                            <i class="fas fa-plus me-1"></i> Add Category
                        </button>
                        <?php endif; ?>
                    </div>

                    <div class="data-card">
                        <div class="data-card-body p-3">
                            <div class="table-responsive">
                                <table id="categoryTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Created At</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="categoryForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add Expense Category</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="category_id" name="id">
                        <div class="mb-3">
                            <label for="name" class="form-label">Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Travel, Materials, Wages">
                            <div class="invalid-feedback">Please enter a category name.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveBtn">Save Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/expense_category.js'); ?>"></script>
</body>
</html>
PHP;
file_put_contents('C:/xampp/htdocs/construction/views/ExpenseCategory/index.php', $indexContent);

// 4. Create Ajax/php/expense_category.php
$phpAjaxContent = <<<'PHP'
<?php
require_once '../../classes/Includes.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Invalid action'];

try {
    $category = new ExpenseCategory();

    switch ($action) {
        case 'list':
            requirePagePermission('View');
            $categories = $category->all();
            $response = ['status' => 'success', 'data' => $categories];
            break;

        case 'list_active':
            // For dropdowns in expenses
            $categories = $category->all();
            $response = ['status' => 'success', 'data' => $categories];
            break;

        case 'get':
            requirePagePermission('View');
            $id = (int)($_GET['id'] ?? 0);
            $cat = new ExpenseCategory($id);
            if ($cat->id) {
                $response = ['status' => 'success', 'data' => $cat->getData()];
            } else {
                $response = ['status' => 'error', 'message' => 'Category not found'];
            }
            break;

        case 'create':
            requirePagePermission('Create');
            $category->company_id = $_SESSION['company_id'];
            $category->name = sanitizeInput($_POST['name'] ?? '');
            
            if (empty($category->name)) {
                throw new Exception("Name is required");
            }
            
            if ($category->create()) {
                $response = ['status' => 'success', 'message' => 'Category created successfully'];
            } else {
                throw new Exception("Failed to create category");
            }
            break;

        case 'update':
            requirePagePermission('Edit');
            $id = (int)($_POST['id'] ?? 0);
            $cat = new ExpenseCategory($id);
            if (!$cat->id) throw new Exception("Category not found");
            
            $cat->name = sanitizeInput($_POST['name'] ?? '');
            
            if (empty($cat->name)) {
                throw new Exception("Name is required");
            }
            
            if ($cat->update()) {
                $response = ['status' => 'success', 'message' => 'Category updated successfully'];
            } else {
                throw new Exception("Failed to update category");
            }
            break;

        case 'delete':
            requirePagePermission('Delete');
            $id = (int)($_POST['id'] ?? 0);
            $cat = new ExpenseCategory($id);
            if (!$cat->id) throw new Exception("Category not found");
            
            if ($cat->delete()) {
                $response = ['status' => 'success', 'message' => 'Category deleted successfully'];
            } else {
                throw new Exception("Failed to delete category");
            }
            break;
    }
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

echo json_encode($response);
PHP;
file_put_contents('C:/xampp/htdocs/construction/Ajax/php/expense_category.php', $phpAjaxContent);

// 5. Create Ajax/js/expense_category.js
$jsContent = <<<'JS'
$(document).ready(function() {
    const table = $('#categoryTable').DataTable({
        ajax: {
            url: '../../Ajax/php/expense_category.php',
            type: 'POST',
            data: { action: 'list' }
        },
        columns: [
            { data: null, render: function(data, type, row, meta) { return meta.row + 1; } },
            { data: 'name', render: function(data) { return `<span class="fw-bold">${escHtml(data)}</span>`; } },
            { data: 'created_at' },
            {
                data: null,
                orderable: false,
                render: function(data, type, row) {
                    return `
                        <div class="d-flex gap-1 justify-content-end">
                            <button class="btn btn-sm btn-icon btn-outline-primary edit-category" data-id="${row.id}" title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-sm btn-icon btn-outline-danger delete-category" data-id="${row.id}" title="Delete"><i class="fas fa-trash"></i></button>
                        </div>`;
                }
            }
        ]
    });

    $('#categoryForm').on('submit', function(e) {
        e.preventDefault();
        if (!this.checkValidity()) {
            e.stopPropagation();
            $(this).addClass('was-validated');
            return;
        }

        const btn = $('#saveBtn');
        btn.html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        btn.prop('disabled', true);

        const id = $('#category_id').val();
        const action = id ? 'update' : 'create';
        
        $.ajax({
            url: '../../Ajax/php/expense_category.php',
            type: 'POST',
            data: {
                action: action,
                id: id,
                name: $('#name').val()
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#categoryModal').modal('hide');
                    table.ajax.reload();
                } else {
                    alert(response.message || 'Failed to save category');
                }
            },
            error: function() {
                alert('A network error occurred');
            },
            complete: function() {
                btn.html('Save Category');
                btn.prop('disabled', false);
            }
        });
    });

    $('#categoryTable').on('click', '.edit-category', function() {
        const id = $(this).data('id');
        $.get('../../Ajax/php/expense_category.php', { action: 'get', id: id }, function(response) {
            if (response.status === 'success') {
                $('#category_id').val(response.data.id);
                $('#name').val(response.data.name);
                $('#modalTitle').text('Edit Expense Category');
                $('#categoryModal').modal('show');
            }
        });
    });

    $('#categoryTable').on('click', '.delete-category', function() {
        const id = $(this).data('id');
        if (confirm('Are you sure you want to delete this category?')) {
            $.post('../../Ajax/php/expense_category.php', { action: 'delete', id: id }, function(response) {
                if (response.status === 'success') {
                    table.ajax.reload();
                } else {
                    alert(response.message || 'Failed to delete category');
                }
            });
        }
    });

    $('#categoryModal').on('hidden.bs.modal', function () {
        $('#categoryForm')[0].reset();
        $('#category_id').val('');
        $('#categoryForm').removeClass('was-validated');
        $('#modalTitle').text('Add Expense Category');
    });
});
JS;
file_put_contents('C:/xampp/htdocs/construction/Ajax/js/expense_category.js', $jsContent);

echo "Expense Category module created successfully!\n";
?>
