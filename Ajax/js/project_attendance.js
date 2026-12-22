(function () {
    const URL = '../../Ajax/php/attendance.php';
    const projectId = +document.getElementById('current_project_id').value;
    const monthInput = document.getElementById('paMonth');
    if (!monthInput) return;
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const pad = n => String(n).padStart(2, '0');
    let state = { grid: [], employees: [] };
    let modal, editingAdv = null, advRows = [];

    const d = new Date();
    monthInput.value = d.getFullYear() + '-' + pad(d.getMonth() + 1);
    const ym = () => { const [y, m] = monthInput.value.split('-').map(Number); return { y, m }; };

    function load() {
        const { y, m } = ym();
        $.get(URL, { action: 'project_grid', project_id: projectId, month: m, year: y }, r => {
            if (r.status !== 'success') return showAlert('error', r.message);
            state = r.data;
            render();
            fillEmployees();
        }).fail(x => showAlert('error', x.responseJSON?.message || 'Failed to load attendance'));
    }

    function render() {
        const { y, m } = ym();
        const days = new Date(y, m, 0).getDate();
        let h = '<tr><th class="text-start">Employee</th>';
        for (let i = 1; i <= days; i++) h += `<th>${i}</th>`;
        h += '<th>Days</th><th class="text-end">Cost</th></tr>';
        document.getElementById('paHead').innerHTML = h;
        const body = document.getElementById('paBody');
        if (!state.grid.length) { body.innerHTML = `<tr><td colspan="${days + 3}" class="py-4 text-muted">No attendance marked on this project this month</td></tr>`; return; }
        body.innerHTML = '';
        const others = {};
        state.grid.forEach(emp => {
            const tr = body.insertRow();
            tr.insertCell().outerHTML = `<td class="text-start fw-semibold text-nowrap">${esc(emp.name)}</td>`;
            for (let i = 1; i <= days; i++) {
                const ds = `${y}-${pad(m)}-${pad(i)}`;
                const a = emp.attendance[ds];
                const td = tr.insertCell();
                td.style.cursor = 'pointer';
                const other = a && a.project_id !== projectId;
                if (a) {
                    if (other) {
                        const nm = a.project_name || 'Other project';
                        const code = nm.split(/\s+/).map(w => w[0]).join('').slice(0, 3).toUpperCase();
                        let hs = 0; for (const ch of nm) hs = (hs * 31 + ch.charCodeAt(0)) % 360;
                        others[nm] = { code, hs };
                        const st = a.status === 'absent' ? 'Absent' : a.status === 'half_day' ? 'Half day' : 'Present';
                        td.innerHTML = `<span class="badge" style="background:hsl(${hs},55%,92%);color:hsl(${hs},60%,30%);font-size:.65rem" title="${esc(nm)} - ${st}">${esc(code)}${a.status === 'half_day' ? ' &frac12;' : ''}</span>`;
                    }
                    else if (a.status === 'present') td.innerHTML = '<i class="fas fa-check text-success"></i>';
                    else if (a.status === 'half_day') td.innerHTML = '<b class="text-warning">&frac12;</b>';
                    else td.innerHTML = '<i class="fas fa-times text-danger"></i>';
                }
                const adv = emp.advances[ds];
                if (adv) td.innerHTML += `<div class="text-primary" title="Advance Rs. ${adv.toFixed(2)}"><i class="fas fa-coins"></i> ${adv >= 1000 ? +(adv / 1000).toFixed(1) + 'k' : adv.toFixed(0)}</div>`;
                if (!a && !adv) td.innerHTML = '<span class="text-muted">-</span>';
                td.onclick = () => openModal(emp.id, ds);
            }
            tr.insertCell().textContent = emp.days;
            const c = tr.insertCell(); c.className = 'text-end'; c.textContent = emp.cost.toFixed(2);
        });
        document.getElementById('paOtherLegend').innerHTML = Object.entries(others).map(([nm, o]) => `<span class="badge me-1" style="background:hsl(${o.hs},55%,92%);color:hsl(${o.hs},60%,30%)">${esc(o.code)}</span>${esc(nm)}`).join(' &nbsp; ');
    }

    function fillEmployees() {
        const sel = document.getElementById('paEmp'), cur = sel.value;
        sel.innerHTML = '';
        state.employees.forEach(e => sel.add(new Option(e.name, e.id)));
        if (cur) sel.value = cur;
    }

    function empRates(id) {
        const e = state.employees.find(x => +x.id === +id) || {};
        return { rate: e.daily_rate ?? (e.salary_type === 'daily' ? e.rate : 0) ?? 0, ot: e.ot_rate ?? 0 };
    }

    function prefill() {
        const id = document.getElementById('paEmp').value, date = document.getElementById('paDate').value;
        const emp = state.grid.find(x => +x.id === +id);
        const a = emp && emp.attendance[date];
        const r = empRates(id);
        document.getElementById('paRate').value = (a && a.daily_rate != null ? a.daily_rate : r.rate) || 0;
        document.getElementById('paOtRate').value = (a && a.ot_rate != null ? a.ot_rate : r.ot) || 0;
        document.getElementById('paOtHours').value = a ? a.ot_hours : 0;
        document.getElementById('paNotes').value = a ? (a.notes || '') : '';
        document.getElementById('paOtherWarn').classList.toggle('d-none', !(a && a.project_id !== projectId));
    }

    function openModal(empId, date) {
        if (!modal) modal = new bootstrap.Modal(document.getElementById('paModal'));
        if (empId) document.getElementById('paEmp').value = empId;
        document.getElementById('paDate').value = date || new Date().toISOString().slice(0, 10);
        resetAdv();
        prefill();
        loadAdvances();
        modal.show();
    }

    function saveAttendance(status) {
        const id = document.getElementById('paEmp').value;
        $.post(URL, {
            action: 'mark', employee_id: id, date: document.getElementById('paDate').value, status,
            project_id: projectId, daily_rate: document.getElementById('paRate').value, ot_rate: document.getElementById('paOtRate').value,
            ot_hours: status === 'absent' ? 0 : document.getElementById('paOtHours').value, notes: document.getElementById('paNotes').value, csrf_token: csrf()
        }, () => { showAlert('success', 'Attendance saved'); load(); setTimeout(prefill, 400); })
            .fail(x => showAlert('error', x.responseJSON?.message || 'Failed to save attendance'));
    }

    function resetAdv() {
        editingAdv = null;
        ['paAdvAmount', 'paAdvRef', 'paAdvNotes'].forEach(i => document.getElementById(i).value = '');
        document.getElementById('paAdvMethod').value = 'cash';
        document.getElementById('paAdvBtnText').textContent = 'Save advance';
        document.getElementById('paAdvCancel').classList.add('d-none');
    }

    function loadAdvances() {
        const date = document.getElementById('paDate').value;
        const [y, m] = date.split('-').map(Number);
        $.get(URL, { action: 'advances', employee_id: document.getElementById('paEmp').value, month: m, year: y }, r => {
            if (r.status !== 'success') return;
            advRows = r.data.rows;
            document.getElementById('paOutstanding').textContent = 'Rs. ' + r.data.outstanding.toFixed(2);
            document.getElementById('paAdvList').innerHTML = advRows.map(a => {
                const locked = parseFloat(a.deducted_amount) > 0 || a.status === 'deducted';
                return `<div class="d-flex justify-content-between border-bottom py-1"><span>${esc(a.date)} - Rs. ${parseFloat(a.amount).toFixed(2)} (${esc(a.payment_method || '')})${locked ? ' <span class="badge bg-secondary">deducted</span>' : ''}</span>${locked ? '' : `<span><button type="button" class="btn btn-sm btn-link p-0 me-2" data-adv-edit="${+a.id}">Edit</button><button type="button" class="btn btn-sm btn-link text-danger p-0" data-adv-del="${+a.id}">Delete</button></span>`}</div>`;
            }).join('') || '<div class="text-muted">No advances this month</div>';
        });
    }

    function saveAdvance() {
        const amount = parseFloat(document.getElementById('paAdvAmount').value);
        if (!(amount > 0)) return showAlert('error', 'Enter advance amount');
        const data = {
            action: editingAdv ? 'advance_update' : 'advance', employee_id: document.getElementById('paEmp').value,
            date: document.getElementById('paDate').value, amount, payment_method: document.getElementById('paAdvMethod').value,
            reference_number: document.getElementById('paAdvRef').value, notes: document.getElementById('paAdvNotes').value, csrf_token: csrf()
        };
        if (editingAdv) data.id = editingAdv;
        else data.request_key = Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2, '0')).join('');
        $.post(URL, data, r => { showAlert('success', r.message || 'Advance saved'); resetAdv(); loadAdvances(); load(); })
            .fail(x => showAlert('error', x.responseJSON?.message || 'Failed to save advance'));
    }

    document.getElementById('paMarkBtn')?.addEventListener('click', () => openModal(null, null));
    document.getElementById('paMonth').addEventListener('change', load);
    document.getElementById('paPrev').onclick = () => { const { y, m } = ym(); const n = new Date(y, m - 2, 1); monthInput.value = n.getFullYear() + '-' + pad(n.getMonth() + 1); load(); };
    document.getElementById('paNext').onclick = () => { const { y, m } = ym(); const n = new Date(y, m, 1); monthInput.value = n.getFullYear() + '-' + pad(n.getMonth() + 1); load(); };
    document.getElementById('paEmp').addEventListener('change', () => { resetAdv(); prefill(); loadAdvances(); });
    document.getElementById('paDate').addEventListener('change', () => { prefill(); loadAdvances(); });
    document.querySelectorAll('[data-pa-status]').forEach(b => b.onclick = () => saveAttendance(b.dataset.paStatus));
    document.getElementById('paAdvSave').onclick = saveAdvance;
    document.getElementById('paAdvCancelBtn').onclick = resetAdv;
    document.getElementById('paAdvList').addEventListener('click', e => {
        const ed = e.target.closest('[data-adv-edit]'), del = e.target.closest('[data-adv-del]');
        if (ed) {
            const a = advRows.find(x => +x.id === +ed.dataset.advEdit); if (!a) return;
            editingAdv = +a.id;
            document.getElementById('paAdvAmount').value = a.amount;
            document.getElementById('paAdvMethod').value = a.payment_method || 'cash';
            document.getElementById('paAdvRef').value = a.reference_number || '';
            document.getElementById('paAdvNotes').value = a.notes || '';
            document.getElementById('paAdvBtnText').textContent = 'Update advance';
            document.getElementById('paAdvCancel').classList.remove('d-none');
        } else if (del && confirm('Delete this advance?')) {
            $.post(URL, { action: 'advance_delete', id: del.dataset.advDel, csrf_token: csrf() }, r => { showAlert('success', r.message); resetAdv(); loadAdvances(); load(); })
                .fail(x => showAlert('error', x.responseJSON?.message || 'Failed to delete advance'));
        }
    });

    load();
})();
