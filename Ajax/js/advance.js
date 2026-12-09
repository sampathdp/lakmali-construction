let advanceKey = Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2,'0')).join('');
document.addEventListener('DOMContentLoaded', () => {
    loadAdvances();
    document.getElementById('filterAdvances').onclick=loadAdvances;
});

function loadAdvances() {
    $.ajax({
        url: '../../Ajax/php/advance.php',
        type: 'GET',
        data: { action: 'list', from:document.getElementById('advanceFrom').value, to:document.getElementById('advanceTo').value, employee_id:document.getElementById('advanceEmployee').value },
        success: function(res) {
            if(res.status === 'success') {
                renderTable(res.data);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to load advances');
        }
    });
}

function renderTable(advances) {
    const tbody = document.querySelector('#advancesTable tbody');
    tbody.innerHTML = '';
    
    if(advances.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4">No advance payments found</td></tr>`;
        return;
    }
    
    advances.forEach(adv => {
        let badge = `<span class="badge bg-success">Approved</span>`;
            
        let actionBtn = '';
            
        tbody.innerHTML += `
            <tr>
                <td>${adv.date}</td>
                <td class="fw-bold">${adv.employee_name}</td>
                <td>Rs. ${parseFloat(adv.amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                <td>${badge}</td>
                <td>${adv.notes || ''}</td>
                <td class="text-end">${actionBtn}</td>
            </tr>
        `;
    });
}

function saveAdvance() {
    const form = document.getElementById('advanceForm');
    const formData = new FormData(form);
    formData.append('action', 'add');
    formData.append('request_key',advanceKey);
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'));
    
    $.ajax({
        url: '../../Ajax/php/advance.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(res) {
            if(res.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('advanceModal')).hide();
                advanceKey = Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2,'0')).join('');
                form.reset();
                form.querySelector('[name="date"]').value = new Date().toISOString().split('T')[0];
                loadAdvances();
                showAlert('success', res.message);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to save advance');
        }
    });
}

function deleteAdvance(id) {
    if(!confirm("Are you sure you want to delete this advance payment?")) return;
    
    $.ajax({
        url: '../../Ajax/php/advance.php',
        type: 'POST',
        data: { action: 'delete', id: id, csrf_token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') },
        success: function(res) {
            if(res.status === 'success') {
                loadAdvances();
                showAlert('success', res.message);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to delete advance');
        }
    });
}
