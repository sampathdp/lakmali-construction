document.addEventListener('DOMContentLoaded', () => {
    loadAttendanceGrid();
    $.get('../../Ajax/php/project.php',{action:'list'},function(r){if(r.status==='success') (r.data||[]).forEach(p=>{document.getElementById('attProject').add(new Option(p.name,p.id));document.getElementById('reportProject').add(new Option(p.name,p.id));});});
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

let employeeRates={};
function renderBulk(employees) {
    employeeRates={};employees.forEach(emp=>{employeeRates[emp.id]={daily_rate:emp.daily_rate??(emp.salary_type==='daily'?emp.rate:0),ot_rate:emp.ot_rate??0};});
    const sel=document.getElementById('reportEmployee');sel.innerHTML='<option value="">All employees</option>';employees.forEach(emp=>sel.add(new Option(emp.name,emp.id)));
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
            td.onclick = () => openModal(emp.id, emp.name, dateStr, status, otHours, attObj);
            
            if(status === 'present') {
                td.innerHTML = '<i class="fas fa-check att-present"></i>';
            } else if(status === 'half_day') {
                td.innerHTML = '<span class="att-half">½</span>';
            } else if(status === 'absent') {
                td.innerHTML = '<i class="fas fa-times att-absent"></i>';
            } else {
                td.innerHTML = '<i class="fas fa-minus att-none"></i>';
            }
            const adv = emp.advances && emp.advances[dateStr];
            if (adv) td.innerHTML += `<div class="small text-primary" title="Advance Rs. ${adv.toFixed(2)}"><i class="fas fa-coins"></i> ${adv >= 1000 ? (adv/1000).toFixed(adv%1000?1:0)+'k' : adv.toFixed(0)}</div>`;
            tr.appendChild(td);
        }
        tbody.appendChild(tr);
    });
}

let attendanceModal;

function openModal(empId, empName, dateStr, currentStatus, otHours = 0, rec = {}) {
    document.getElementById('attEmpId').value = empId;
    document.getElementById('attDate').value = dateStr;
    document.getElementById('attModalDate').textContent = `${empName} - ${dateStr}`;
    document.getElementById('attOtHours').value = otHours;
    resetAdvanceForm();
    loadAdvances(empId);
    const emp=employeeRates[empId];
    const has = rec && rec.status && rec.status !== 'none';
    document.getElementById('attDailyRate').value=(has && rec.daily_rate!=null ? rec.daily_rate : emp?.daily_rate)||0;
    document.getElementById('attOtRate').value=(has && rec.ot_rate!=null ? rec.ot_rate : emp?.ot_rate)||0;
    document.getElementById('attProject').value=(has && rec.project_id) ? String(rec.project_id) : (new URLSearchParams(location.search).get('project_id')||'');
    document.getElementById('attNotes').value=has ? (rec.notes||'') : '';
    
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


function newAdvanceKey() {
    return Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2,'0')).join('');
}

let editingAdvanceId = null;
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function resetAdvanceForm() {
    editingAdvanceId = null;
    ['advAmount','advRef','advNotes'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('advMethod').value = 'cash';
    document.getElementById('advBtnText').textContent = 'Save Advance';
    document.getElementById('advCancelEdit').classList.add('d-none');
}

let advanceRows = [];
function loadAdvances(empId) {
    const box = document.getElementById('advList');
    box.innerHTML = '';
    $.get('../../Ajax/php/attendance.php', {action:'advances', employee_id: empId, month: CURRENT_MONTH, year: CURRENT_YEAR}, r => {
        if (r.status !== 'success') return;
        advanceRows = r.data.rows;
        document.getElementById('advOutstanding').textContent = 'Rs. ' + r.data.outstanding.toFixed(2);
        box.innerHTML = advanceRows.map(a => {
            const locked = parseFloat(a.deducted_amount) > 0 || a.status === 'deducted';
            return `<div class="d-flex justify-content-between align-items-center border-bottom py-1">
                <span>${esc(a.date)} - Rs. ${parseFloat(a.amount).toFixed(2)} (${esc(a.payment_method||'')})${locked ? ' <span class="badge bg-secondary">deducted</span>' : ''}</span>
                ${locked ? '' : `<span><button type="button" class="btn btn-sm btn-link p-0 me-2" onclick="editAdvance(${+a.id})">Edit</button><button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="deleteAdvance(${+a.id})">Delete</button></span>`}
            </div>`;
        }).join('') || '<div class="text-muted">No advances this month</div>';
    });
}

function editAdvance(id) {
    const a = advanceRows.find(x => +x.id === id);
    if (!a) return;
    editingAdvanceId = id;
    document.getElementById('advAmount').value = a.amount;
    document.getElementById('advMethod').value = a.payment_method || 'cash';
    document.getElementById('advRef').value = a.reference_number || '';
    document.getElementById('advNotes').value = a.notes || '';
    document.getElementById('advBtnText').textContent = 'Update Advance';
    document.getElementById('advCancelEdit').classList.remove('d-none');
}

function deleteAdvance(id) {
    if (!confirm('Delete this advance?')) return;
    $.post('../../Ajax/php/attendance.php', {action:'advance_delete', id: id, csrf_token: csrf()}, res => {
        showAlert('success', res.message);
        resetAdvanceForm();
        loadAdvances(document.getElementById('attEmpId').value);
        loadAttendanceGrid();
    }).fail(xhr => showAlert('error', xhr.responseJSON?.message || 'Failed to delete advance'));
}

function saveAdvance() {
    const amount = parseFloat(document.getElementById('advAmount').value);
    if (!(amount > 0)) { showAlert('error', 'Enter advance amount'); return; }
    const editing = editingAdvanceId;
    const data = {
        action: editing ? 'advance_update' : 'advance',
        employee_id: document.getElementById('attEmpId').value,
        date: document.getElementById('attDate').value,
        amount: amount,
        payment_method: document.getElementById('advMethod').value,
        reference_number: document.getElementById('advRef').value,
        notes: document.getElementById('advNotes').value,
        csrf_token: csrf()
    };
    if (editing) data.id = editing; else data.request_key = newAdvanceKey();
    $.post('../../Ajax/php/attendance.php', data, res => {
        showAlert('success', res.message || 'Advance saved');
        resetAdvanceForm();
        loadAdvances(data.employee_id);
        loadAttendanceGrid();
    }).fail(xhr => showAlert('error', xhr.responseJSON?.message || 'Failed to save advance'));
}
