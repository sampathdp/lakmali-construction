// Subcontractors page: list with totals across all projects, add/edit, ledger.
$(function () {
  const endpoint = '../../Ajax/php/project_suborder.php';
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
  const money = n => `Rs. ${Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const toast = (type, msg) => (window.showAlert ? showAlert(type, msg) : alert(msg));
  let rows = [];

  function render() {
    const term = $('#contractorSearch').val().toLowerCase();
    const list = rows.filter(c => (c.name + ' ' + (c.phone || '')).toLowerCase().includes(term));
    $('#contractorRows').html(list.map(c => `<tr>
      <td class="fw-semibold">${esc(c.name)}</td><td>${esc(c.phone || '-')}</td><td class="text-end">${c.projects}</td>
      <td class="text-end">${money(c.sub_orders)}</td><td class="text-end">${money(c.advances)}</td><td class="text-end">${money(c.payments)}</td>
      <td class="text-end fw-bold ${Number(c.outstanding) > 0 ? 'text-danger' : ''}">${money(c.outstanding)}</td>
      <td>${c.status === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'}</td>
      <td class="text-end"><div class="btn-group btn-group-sm"><button class="btn btn-outline-primary ledger" data-id="${c.id}">Ledger</button><a class="btn btn-outline-success" href="payments.php?id=${c.id}">Payments</a>${window.SUB_CAN_EDIT ? `<button class="btn btn-outline-secondary edit" data-id="${c.id}">Edit</button>` : ''}</div></td>
    </tr>`).join('') || '<tr><td colspan="9" class="text-muted">No subcontractors found.</td></tr>');
  }

  function load() {
    $.getJSON(endpoint, { action: 'summary' }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      rows = r.data;
      const sum = k => rows.reduce((t, c) => t + Number(c[k]), 0);
      $('#totSubOrders').text(money(sum('sub_orders')));
      $('#totPaid').text(money(sum('advances') + sum('payments')));
      $('#totOutstanding').text(money(sum('outstanding')));
      render();
    });
  }

  $('#contractorSearch').on('input', render);

  $('#addContractorBtn').on('click', () => {
    const f = $('#contractorForm')[0]; f.reset(); f.id.value = '';
    bootstrap.Modal.getOrCreateInstance('#contractorModal').show();
  });
  $('#contractorRows').on('click', '.edit', function () {
    const c = rows.find(x => x.id == $(this).data('id')), f = $('#contractorForm')[0];
    ['id', 'name', 'phone', 'address', 'notes', 'status'].forEach(k => (f[k].value = c[k] ?? ''));
    bootstrap.Modal.getOrCreateInstance('#contractorModal').show();
  });
  $('#contractorForm').on('submit', function (e) {
    e.preventDefault();
    $.ajax({ url: endpoint, type: 'POST', data: $(this).serialize() + '&action=contractor', dataType: 'json' })
      .done(r => { if (r.status !== 'success') return toast('error', r.message); bootstrap.Modal.getInstance('#contractorModal').hide(); toast('success', 'Subcontractor saved'); load(); })
      .fail(x => toast('error', x.responseJSON?.message || 'Could not save'));
  });

  let ledgerRowsData = [], currentContractor = null;
  function loadLedger() {
    const c = currentContractor;
    $.getJSON(endpoint, { action: 'ledger', subcontractor_id: c.id }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      const d = r.data; ledgerRowsData = d.rows;
      $('#ledSubOrders').text(money(d.bills)); $('#ledAdvances').text(money(d.advances)); $('#ledPayments').text(money(d.payments)); $('#ledOutstanding').text(money(d.outstanding));
      const type = { bill: '<span class="badge bg-warning text-dark">Sub order</span>', advance: '<span class="badge bg-info text-dark">Advance</span>', payment: '<span class="badge bg-success">Payment</span>' };
      $('#ledgerRows').html(d.rows.map(x => `<tr><td>${esc(x.date)}</td><td>${esc(x.project_name)}</td><td>${type[x.type] || esc(x.type)}</td><td>${esc(x.reference || '')}</td>
        <td class="text-end">${Number(x.debit) ? money(x.debit) : ''}</td><td class="text-end">${Number(x.credit) ? money(x.credit) : ''}</td><td class="text-end fw-semibold">${money(x.balance)}</td>
        <td class="text-end">${x.attachment ? `<button class="btn btn-sm btn-link download" data-table="${x.type === 'bill' ? 'subcontractor_bills' : 'subcontractor_payments'}" data-id="${x.id}">File</button>` : ''}<div class="btn-group btn-group-sm"><button class="btn btn-outline-primary row-view" data-id="${x.id}" data-type="${x.type}">View</button>${window.SUB_CAN_DELETE ? `<button class="btn btn-outline-danger row-del" data-id="${x.id}" data-type="${x.type}">Delete</button>` : ''}</div></td>
        </tr>`).join('')
        || '<tr><td colspan="8" class="text-muted">No entries yet.</td></tr>');
    });
  }
  $('#contractorRows').on('click', '.ledger', function () {
    currentContractor = rows.find(x => x.id == $(this).data('id'));
    $('#ledgerName').text(currentContractor.name);
    $('#ledgerRows').html('<tr><td colspan="9" class="text-muted">Loading…</td></tr>');
    bootstrap.Modal.getOrCreateInstance('#ledgerModal').show();
    loadLedger();
  });
  $('#ledgerRows').on('click', '.download', function () {
    $.ajax({ url: endpoint, data: { action: 'attachment', table: $(this).data('table'), id: $(this).data('id') }, xhrFields: { responseType: 'blob' },
      success(blob) { const u = URL.createObjectURL(blob), a = document.createElement('a'); a.href = u; a.download = 'subcontractor-document'; a.click(); setTimeout(() => URL.revokeObjectURL(u), 1000); } });
  });

  // Bills and payments have separate id sequences, so match on type too.
  const findRow = btn => ledgerRowsData.find(x => x.id == $(btn).data('id') && x.type === $(btn).data('type'));
  const typeName = { bill: 'Sub order', advance: 'Advance', payment: 'Payment' };

  $('#ledgerRows').on('click', '.row-view', function () {
    const x = findRow(this);
    const fields = [['Date', x.date], ['Project', x.project_name], ['Reference', x.reference], ['Method', x.payment_method], ['Amount', money(Number(x.debit) || x.credit)], ['Details', x.remarks]];
    Swal.fire({ title: typeName[x.type] || x.type, html: `<table class="table table-sm text-start mb-0">${fields.filter(f => f[1]).map(([k, v]) => `<tr><th>${k}</th><td style="white-space:pre-wrap">${esc(v)}</td></tr>`).join('')}</table>` });
  });

  $('#ledgerRows').on('click', '.row-del', function () {
    const x = findRow(this), bill = x.type === 'bill';
    Swal.fire({ title: `Delete this ${typeName[x.type].toLowerCase()}?`, text: `${x.date} - ${money(Number(x.debit) || x.credit)}. This cannot be undone.`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc3545' }).then(res => {
      if (!res.isConfirmed) return;
      $.ajax({ url: endpoint, type: 'POST', data: { action: bill ? 'delete_bill' : 'delete_payment', id: x.id }, dataType: 'json' })
        .done(r => { if (r.status !== 'success') return toast('error', r.message); toast('success', r.message); loadLedger(); load(); })
        .fail(xhr => toast('error', xhr.responseJSON?.message || 'Could not delete'));
    });
  });

  load();
});
