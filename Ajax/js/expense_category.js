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