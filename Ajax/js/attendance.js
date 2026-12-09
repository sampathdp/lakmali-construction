document.addEventListener('DOMContentLoaded', () => {
    loadAttendanceGrid();
    $.get('../../Ajax/php/project.php',{action:'list'},function(r){if(r.status==='success') (r.data||[]).forEach(p=>{document.getElementById('bulkProject').add(new Option(p.name,p.id));document.getElementById('attProject').add(new Option(p.name,p.id));document.getElementById('reportProject').add(new Option(p.name,p.id));});});
    document.getElementById('saveBulkAttendance').onclick=saveBulkAttendance;
    document.getElementById('loadLabourReport').onclick=loadLabourReport;
    document.getElementById('labourGroup').onchange=renderLabourGroups;
    const requestedProject=new URLSearchParams(location.search).get('project_id');if(requestedProject){const pick=()=>{const select=document.getElementById('reportProject');if([...select.options].some(x=>x.value===requestedProject)){select.value=requestedProject;loadLabourReport();}else setTimeout(pick,150)};pick();}
});

function loadAttendanceGrid() {
    $.ajax({
        url: '../../Ajax/php/attendance.php',
        type: 'GET',
        data: { action: 'get_grid', month: CURRENT_MONTH, year: CURRENT_YEAR },
        success: function(res) {
            if(res.status === 'success') {
                renderGrid(res.data);
                renderBulk(res.data);
            } else {
                showAlert('error', res.message);
            }
        },
        error: function() {
            showAlert('error', 'Failed to load attendance');
        }
    });
}

function renderBulk(employees) {
    const tbody=document.getElementById('bulkAttendanceRows');tbody.innerHTML='';
    const sel=document.getElementById('reportEmployee');sel.innerHTML='<option value="">All employees</option>';employees.forEach(emp=>sel.add(new Option(emp.name,emp.id)));
    employees.forEach(emp=>{const tr=document.createElement('tr');tr.dataset.id=emp.id;tr.innerHTML=`<td></td><td><select class="form-select bulk-status"><option value="">Skip</option><option value="present">Full day</option><option value="half_day">Half day</option><option value="absent">Absent</option></select></td><td><input type="number" class="form-control bulk-rate" min="0" step="0.01"></td><td><input type="number" class="form-control bulk-hours" min="0" max="24" step="0.5" value="0"></td><td><input type="number" class="form-control bulk-ot-rate" min="0" step="0.01"></td><td><input class="form-control bulk-notes"></td>`;tr.cells[0].textContent=emp.name;tr.querySelector('.bulk-rate').value=emp.daily_rate??(emp.salary_type==='daily'?emp.rate:0);tr.querySelector('.bulk-ot-rate').value=emp.ot_rate??0;tbody.appendChild(tr);});
}
function saveBulkAttendance() {
    const project=document.getElementById('bulkProject').value;
    const entries=[...document.querySelectorAll('#bulkAttendanceRows tr')].filter(tr=>tr.querySelector('.bulk-status').value).map(tr=>({employee_id:tr.dataset.id,project_id:project,status:tr.querySelector('.bulk-status').value,daily_rate:tr.querySelector('.bulk-rate').value,ot_hours:tr.querySelector('.bulk-hours').value,ot_rate:tr.querySelector('.bulk-ot-rate').value,notes:tr.querySelector('.bulk-notes').value}));
    if (!entries.length || (entries.some(e=>e.status!=='absent')&&!project)) {showAlert('error','Select a project and employees');return;}
    $.post('../../Ajax/php/attendance.php',{action:'batch',date:document.getElementById('bulkDate').value,entries:JSON.stringify(entries)},r=>{if(r.status==='success'){showAlert('success',r.message);loadAttendanceGrid();}else showAlert('error',r.message);}).fail(x=>showAlert('error',x.responseJSON?.message||'Could not save attendance'));
}
let labourRows=[];
function renderLabourGroups() {
    const type=document.getElementById('labourGroup').value;const groups={};
    labourRows.forEach(x=>{let key=type==='day'?x.date:type==='month'?x.date.slice(0,7):type==='employee'?x.employee_name:type==='project'?(x.project_name||'Unassigned'):(()=>{const d=new Date(x.date+'T00:00:00');d.setDate(d.getDate()-((d.getDay()+6)%7));return d.toISOString().slice(0,10);})();groups[key]=(groups[key]||0)+(parseFloat(x.total_cost)||0);});
    const box=document.getElementById('labourGrouped');box.innerHTML='';Object.entries(groups).sort().forEach(([key,value])=>{const row=document.createElement('div');row.textContent=`${key}: Rs. ${value.toFixed(2)}`;box.appendChild(row);});
}
function loadLabourReport() {
    $.get('../../Ajax/php/attendance.php',{action:'report',from:document.getElementById('reportFrom').value,to:document.getElementById('reportTo').value,project_id:document.getElementById('reportProject').value,employee_id:document.getElementById('reportEmployee').value},r=>{
        if(r.status!=='success') return showAlert('error',r.message);
        labourRows=r.data;renderLabourGroups();
        const body=document.getElementById('labourReportRows');body.innerHTML='';let total=0;
        r.data.forEach(x=>{const tr=body.insertRow();[x.date,x.employee_name,x.project_name||'',x.status,x.daily_rate||x.rate,x.ot_hours,x.total_cost||0].forEach(v=>{const td=tr.insertCell();td.textContent=v;});total+=parseFloat(x.total_cost)||0;});
        document.getElementById('reportTotal').textContent=total.toFixed(2);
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
    const emp=[...document.querySelectorAll('#bulkAttendanceRows tr')].find(tr=>tr.dataset.id==empId);
    document.getElementById('attDailyRate').value=emp?.querySelector('.bulk-rate').value||0;
    document.getElementById('attOtRate').value=emp?.querySelector('.bulk-ot-rate').value||0;
    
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
            project_id: document.getElementById('attProject').value,
            daily_rate: document.getElementById('attDailyRate').value,
            ot_rate: document.getElementById('attOtRate').value,
            notes: document.getElementById('attNotes').value,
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
