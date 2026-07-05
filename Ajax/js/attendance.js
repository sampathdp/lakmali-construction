document.addEventListener('DOMContentLoaded', () => {
    loadAttendanceGrid();
});

function loadAttendanceGrid() {
    $.ajax({
        url: '../../Ajax/php/attendance.php',
        type: 'GET',
        data: { action: 'get_grid', month: CURRENT_MONTH, year: CURRENT_YEAR },
        success: function(res) {
            if(res.status === 'success') {
                renderGrid(res.data);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to load attendance');
        }
    });
}

function renderGrid(employees) {
    const tbody = document.getElementById('attendanceGrid');
    tbody.innerHTML = '';
    
    if(employees.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${DAYS_IN_MONTH + 1}" class="text-center py-4">No active employees found</td></tr>`;
        return;
    }
    
    employees.forEach(emp => {
        let tr = document.createElement('tr');
        
        let nameTd = document.createElement('td');
        nameTd.className = 'emp-name';
        nameTd.textContent = emp.name;
        tr.appendChild(nameTd);
        
        for(let d=1; d<=DAYS_IN_MONTH; d++) {
            let dateStr = `${CURRENT_YEAR}-${String(CURRENT_MONTH).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            let attObj = emp.attendance[dateStr] || { status: 'none', ot_hours: 0 };
            let status = attObj.status || 'none';
            let otHours = attObj.ot_hours || 0;
            
            let td = document.createElement('td');
            td.className = 'attendance-cell';
            td.onclick = () => openModal(emp.id, emp.name, dateStr, status, otHours);
            
            if(status === 'present') {
                td.innerHTML = '<i class="fas fa-check att-present"></i>';
            } else if(status === 'half_day') {
                td.innerHTML = '<span class="att-half">½</span>';
            } else if(status === 'absent') {
                td.innerHTML = '<i class="fas fa-times att-absent"></i>';
            } else {
                td.innerHTML = '<i class="fas fa-minus att-none"></i>';
            }
            tr.appendChild(td);
        }
        tbody.appendChild(tr);
    });
}

let attendanceModal;

function openModal(empId, empName, dateStr, currentStatus, otHours = 0) {
    document.getElementById('attEmpId').value = empId;
    document.getElementById('attDate').value = dateStr;
    document.getElementById('attModalDate').textContent = `${empName} - ${dateStr}`;
    document.getElementById('attOtHours').value = otHours;
    
    if(!attendanceModal) {
        attendanceModal = new bootstrap.Modal(document.getElementById('attendanceModal'));
    }
    attendanceModal.show();
}

function saveAttendance(status) {
    const empId = document.getElementById('attEmpId').value;
    const date = document.getElementById('attDate').value;
    
    $.ajax({
        url: '../../Ajax/php/attendance.php',
        type: 'POST',
        data: {
            action: 'mark',
            employee_id: empId,
            date: date,
            status: status,
            ot_hours: document.getElementById('attOtHours').value,
            csrf_token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        },
        success: function(res) {
            if(res.status === 'success') {
                attendanceModal.hide();
                loadAttendanceGrid();
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to save attendance');
        }
    });
}
