document.addEventListener('DOMContentLoaded', () => {
    loadPayroll();
    loadHistory();
    loadEmployees();
    document.getElementById('filterSalaryHistory').onclick=loadHistory;
});

let allEmployees = [];

function loadEmployees() {
    $.ajax({
        url: '../../Ajax/php/employee.php', // Assuming there's a script to fetch employees, or I'll just use the payroll endpoint to get employees
        type: 'GET',
        data: { action: 'list_all' }, // Or we can use the existing `generate_payroll` endpoint since it returns all active employees
        success: function(res) {
            // we'll handle this in loadPayroll instead for simplicity
        }
    });
}

function loadPayroll() {
    $.ajax({
        url: '../../Ajax/php/salary.php',
        type: 'GET',
        data: { action: 'generate_payroll', month: CURRENT_MONTH, year: CURRENT_YEAR },
        success: function(res) {
            if(res.status === 'success') {
                allEmployees = res.data;
                populateEmployeeSelect(res.data);
                renderPayroll(res.data);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to load payroll');
        }
    });
}

function populateEmployeeSelect(employees) {
    const select = document.getElementById('manualEmpSelect');
    select.innerHTML = '<option value="">Select Employee...</option>';
    const filter=document.getElementById('salaryEmployee');filter.innerHTML='<option value="">All employees</option>';
    employees.forEach(emp => { filter.add(new Option(emp.name,emp.employee_id));
        select.innerHTML += `<option value="${emp.employee_id}">${emp.name}</option>`;
    });
}

function renderPayroll(employees) {
    const tbody = document.querySelector('#payrollTable tbody');
    tbody.innerHTML = '';
    
    if(employees.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4">No active employees found</td></tr>`;
        return;
    }
    
    employees.forEach(emp => {
        let actionBtn = '';
        if (emp.is_paid) {
            actionBtn = `<span class="badge ${emp.remaining > 0 ? 'bg-warning' : 'bg-success'}">${emp.remaining > 0 ? 'Part paid' : 'Paid'}</span>`;
        } else {
            // Encode data into the button safely by using single quotes and escaping
            let empData = JSON.stringify(emp).replace(/'/g, "\\'").replace(/"/g, '&quot;');
            actionBtn = `<button class="btn btn-sm btn-primary" onclick="openPaymentModal(${empData})">Pay Salary</button>`;
        }

        tbody.innerHTML += `
            <tr>
                <td class="fw-bold">${emp.name}</td>
                <td><span class="badge bg-secondary">${emp.type}</span></td>
                <td>Rs. ${parseFloat(emp.rate).toLocaleString('en-US', {minimumFractionDigits:2})}</td>
                <td>${emp.days_worked}</td>
                <td class="text-info fw-bold">Rs. ${parseFloat(emp.ot_amount).toLocaleString('en-US', {minimumFractionDigits:2})}</td>
                <td>Rs. ${parseFloat(emp.gross).toLocaleString('en-US', {minimumFractionDigits:2})}</td>
                <td class="text-success fw-bold">Rs. ${parseFloat(emp.net).toLocaleString('en-US', {minimumFractionDigits:2})}</td>
                <td class="text-end">${actionBtn}</td>
            </tr>
        `;
    });
}

let paymentModal;

function openPaymentModal(emp) {
    document.getElementById('paymentModalTitle').textContent = 'Confirm Salary Payment';
    document.getElementById('autoPayInfo').classList.remove('d-none');
    document.getElementById('autoPayAmounts').classList.remove('d-none');
    document.getElementById('manualPaySelect').classList.add('d-none');

    document.getElementById('payEmpId').value = emp.employee_id;
    document.getElementById('payEmpName').textContent = emp.name;
    document.getElementById('payDays').value = emp.days_worked;
    document.getElementById('payGross').value = emp.gross;
    document.getElementById('payNet').value = emp.net;
    document.getElementById('payAdvances').value = emp.advances;
    
    document.getElementById('paymentForm').reset();
    document.getElementById('payEmpId').value = emp.employee_id;
    document.getElementById('payDays').value = emp.days_worked;
    
    // Restore specific values
    document.getElementById('payMonth').value = CURRENT_MONTH;
    document.getElementById('payYear').value = CURRENT_YEAR;
    document.querySelector('#paymentForm [name="payment_date"]').value = new Date().toISOString().split('T')[0];
    document.getElementById('payGross').value = emp.gross;
    document.getElementById('payNet').value = emp.net;
    document.getElementById('payAdvances').value = emp.advances;
    
    if(!paymentModal) {
        paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
    }
    paymentModal.show();
}

function openManualPaymentModal() {
    document.getElementById('paymentModalTitle').textContent = 'Add Custom Salary Payment';
    document.getElementById('autoPayInfo').classList.add('d-none');
    document.getElementById('autoPayAmounts').classList.add('d-none');
    document.getElementById('manualPaySelect').classList.remove('d-none');

    document.getElementById('paymentForm').reset();
    
    document.getElementById('payEmpId').value = '';
    document.getElementById('payDays').value = 0;
    document.getElementById('payGross').value = 0;
    
    document.getElementById('payMonth').value = CURRENT_MONTH;
    document.getElementById('payYear').value = CURRENT_YEAR;
    document.querySelector('#paymentForm [name="payment_date"]').value = new Date().toISOString().split('T')[0];

    if(!paymentModal) {
        paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
    }
    paymentModal.show();
}

function confirmPayment() {
    const form = document.getElementById('paymentForm');
    
    if(!document.getElementById('payEmpId').value) {
        showAlert('error', 'Please select an employee.');
        return;
    }
    
    if(!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const formData = new FormData(form);
    formData.append('action', 'pay');
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'));
    
    $.ajax({
        url: '../../Ajax/php/salary.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(res) {
            if(res.status === 'success') {
                paymentModal.hide();
                loadPayroll();
                loadHistory();
                showAlert('success', res.message);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to process payment');
        }
    });
}

function loadHistory() {
    $.ajax({
        url: '../../Ajax/php/salary.php',
        type: 'GET',
        data: { action: 'history', from:document.getElementById('salaryFrom').value, to:document.getElementById('salaryTo').value, employee_id:document.getElementById('salaryEmployee').value },
        success: function(res) {
            if(res.status === 'success') {
                renderHistory(res.data);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to load history');
        }
    });
}

function renderHistory(history) {
    const tbody = document.querySelector('#historyTable tbody');
    tbody.innerHTML = '';
    
    if(history.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4">No payment history found</td></tr>`;
        return;
    }
    
    history.forEach(pay => {
        let gross = pay.gross_amount ? parseFloat(pay.gross_amount) : parseFloat(pay.amount || 0);
        let net = pay.net_amount ? parseFloat(pay.net_amount) : parseFloat(pay.amount || 0);
        let advance = pay.advance_deducted ? parseFloat(pay.advance_deducted) : 0;
        
        tbody.innerHTML += `
            <tr>
                <td>${pay.payment_date}</td>
                <td class="fw-bold">${pay.employee_name}</td>
                <td><span class="badge bg-info text-dark">${pay.period_note || '-'}</span></td>
                <td>Rs. ${gross.toLocaleString('en-US', {minimumFractionDigits:2})}</td>
                <td class="text-success fw-bold">Rs. ${parseFloat(pay.amount||0).toLocaleString('en-US', {minimumFractionDigits:2})} / ${net.toLocaleString('en-US', {minimumFractionDigits:2})} ${parseFloat(pay.remaining_amount||0)>0 ? `(Remaining Rs. ${parseFloat(pay.remaining_amount).toFixed(2)})` : ''}</td>
                <td>${pay.notes || ''}</td>
                <td class="text-end">
                    ${parseFloat(pay.remaining_amount||0)>0 ? `<button class="btn btn-sm btn-outline-primary" onclick="settleSalary(${pay.id},${parseFloat(pay.remaining_amount)})">Pay balance</button>` : ''}
                    <a href="../../views/Salary/payslip.php?id=${pay.id}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Payslip">
                        <i class="fas fa-print"></i>
                    </a>
                </td>
            </tr>
        `;
    });
}
function settleSalary(id,remaining) {
    Swal.fire({title:'Pay remaining salary',input:'number',inputValue:remaining,inputAttributes:{min:0.01,max:remaining,step:0.01},showCancelButton:true}).then(r=>{
        if(!r.isConfirmed) return;
        $.post('../../Ajax/php/salary.php',{action:'settle',id,amount:r.value,payment_date:new Date().toISOString().slice(0,10)},res=>{if(res.status==='success'){loadHistory();loadPayroll();showAlert('success',res.message);}else showAlert('error',res.message);}).fail(x=>showAlert('error',x.responseJSON?.message||'Payment failed'));
    });
}
