document.addEventListener('DOMContentLoaded', function() {
    const projectId = document.getElementById('current_project_id').value;
    loadSubOrders();

    // Setup form submission
    document.getElementById('subOrderForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!this.checkValidity()) {
            e.stopPropagation();
            this.classList.add('was-validated');
            return;
        }

        const formData = new FormData();
        formData.append('action', 'save');
        formData.append('project_id', projectId);
        formData.append('id', document.getElementById('suborder_id').value);
        formData.append('contractor_name', document.getElementById('suborder_contractor_name').value);
        formData.append('amount', document.getElementById('suborder_amount').value);
        formData.append('date', document.getElementById('suborder_date').value);
        formData.append('order_details', document.getElementById('suborder_details').value);

        const btn = document.getElementById('saveSubOrderBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
        btn.disabled = true;

        fetch('../../Ajax/php/project_suborder.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert('success', data.message);
                bootstrap.Modal.getInstance(document.getElementById('subOrderModal')).hide();
                document.getElementById('subOrderForm').reset();
                document.getElementById('subOrderForm').classList.remove('was-validated');
                document.getElementById('suborder_id').value = '';
                loadSubOrders();
                // Optionally reload the page to update PnL stats
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showAlert('error', data.message || 'Error saving sub order');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'An error occurred while saving.');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    });

    // Reset form on modal close
    document.getElementById('subOrderModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('subOrderForm').reset();
        document.getElementById('subOrderForm').classList.remove('was-validated');
        document.getElementById('suborder_id').value = '';
    });
});

function loadSubOrders() {
    const projectId = document.getElementById('current_project_id').value;
    const tbody = document.querySelector('#subOrdersTable tbody');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></td></tr>';

    fetch(`../../Ajax/php/project_suborder.php?action=get&project_id=${projectId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                tbody.innerHTML = '';
                
                if (data.data.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <div class="empty-state">
                                    <i class="fas fa-truck-loading fa-3x mb-3 text-light"></i>
                                    <h6>No Sub Orders Found</h6>
                                    <p class="small">There are no sub orders recorded for this project yet.</p>
                                </div>
                            </td>
                        </tr>
                    `;
                    return;
                }

                let totalSubOrders = 0;

                data.data.forEach((item, index) => {
                    const amount = parseFloat(item.amount);
                    totalSubOrders += amount;
                    
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${index + 1}</td>
                        <td><span class="fw-medium">${item.date}</span></td>
                        <td><span class="fw-bold">${item.contractor_name}</span></td>
                        <td>${item.order_details || '-'}</td>
                        <td><span class="text-danger fw-bold">Rs. ${parseFloat(amount).toFixed(2)}</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-danger btn-icon" onclick="deleteSubOrder(${item.id})" title="Delete Sub Order">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${data.message || 'Error loading data'}</td></tr>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Failed to connect to server</td></tr>';
        });
}

function deleteSubOrder(id) {
    if (!confirm('Are you sure you want to delete this sub order? This action cannot be undone.')) {
        return;
    }

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    fetch('../../Ajax/php/project_suborder.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            showAlert('success', data.message);
            loadSubOrders();
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showAlert('error', data.message || 'Error deleting sub order');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('error', 'An error occurred while deleting.');
    });
}
