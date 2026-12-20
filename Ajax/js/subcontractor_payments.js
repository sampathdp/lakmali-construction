// Manage (edit / delete) a subcontractor's advances and payments on its own page.
$(function () {
  const endpoint = '../../Ajax/php/project_suborder.php';
  const cid = window.PAY_CONTRACTOR, pid = window.PAY_PROJECT;
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
  const money = n => `Rs. ${Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const toast = (type, msg) => (window.showAlert ? showAlert(type, msg) : alert(msg));
  let data = [];

  $.getJSON(endpoint, { action: 'contractors' }, r => {
    const c = (r.data || []).find(x => x.id == cid);
    $('#contractorName').text(c ? c.name : '');
  });

  function load() {
    $.getJSON(endpoint, { action: 'ledger', subcontractor_id: cid, project_id: pid || 0 }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      const d = r.data;
      $('#ledSubOrders').text(money(d.bills)); $('#ledAdvances').text(money(d.advances)); $('#ledPayments').text(money(d.payments)); $('#ledOutstanding').text(money(d.outstanding));
      data = d.rows.filter(x => x.type !== 'bill');
      const badge = { advance: '<span class="badge bg-info text-dark">Advance</span>', payment: '<span class="badge bg-success">Payment</span>' };
      $('#payRows').html(data.map(x => `<tr><td>${esc(x.date)}</td><td>${esc(x.project_name)}</td><td>${badge[x.type] || esc(x.type)}</td>
        <td class="text-capitalize">${esc(x.payment_method || '')}</td><td>${esc(x.reference || '')}</td><td class="text-end">${money(x.credit)}</td>
        <td>${x.attachment ? `<button class="btn btn-sm btn-link download" data-id="${x.id}">File</button>` : ''}</td>
        <td class="text-end"><div class="btn-group btn-group-sm">${window.PAY_CAN_EDIT ? `<button class="btn btn-outline-primary pay-edit" data-id="${x.id}">Edit</button>` : ''}${window.PAY_CAN_DELETE ? `<button class="btn btn-outline-danger pay-del" data-id="${x.id}">Delete</button>` : ''}</div></td></tr>`).join('')
        || '<tr><td colspan="8" class="text-muted">No advances or payments.</td></tr>');
    });
  }

  $('#payRows').on('click', '.pay-edit', function () {
    const x = data.find(r => r.id == $(this).data('id')), f = $('#payEditForm')[0];
    f.payment_id.value = x.id; f.payment_type.value = x.type; f.payment_method.value = x.payment_method || 'cash';
    f.payment_date.value = x.date; f.amount.value = x.credit; f.reference_number.value = x.reference || ''; f.remarks.value = x.remarks || '';
    bootstrap.Modal.getOrCreateInstance('#payEditModal').show();
  });
  $('#payEditForm').on('submit', function (e) {
    e.preventDefault();
    $.ajax({ url: endpoint, type: 'POST', data: $(this).serialize() + '&action=update_payment', dataType: 'json' })
      .done(r => { if (r.status !== 'success') return toast('error', r.message); bootstrap.Modal.getInstance('#payEditModal').hide(); toast('success', 'Payment updated'); load(); })
      .fail(x => toast('error', x.responseJSON?.message || 'Could not update'));
  });
  $('#payRows').on('click', '.pay-del', function () {
    if (!confirm('Delete this payment? This cannot be undone.')) return;
    $.ajax({ url: endpoint, type: 'POST', data: { action: 'delete_payment', id: $(this).data('id') }, dataType: 'json' })
      .done(r => { if (r.status !== 'success') return toast('error', r.message); toast('success', 'Payment deleted'); load(); })
      .fail(x => toast('error', x.responseJSON?.message || 'Could not delete'));
  });
  $('#payRows').on('click', '.download', function () {
    $.ajax({ url: endpoint, data: { action: 'attachment', table: 'subcontractor_payments', id: $(this).data('id') }, xhrFields: { responseType: 'blob' },
      success(blob) { const u = URL.createObjectURL(blob), a = document.createElement('a'); a.href = u; a.download = 'subcontractor-document'; a.click(); setTimeout(() => URL.revokeObjectURL(u), 1000); } });
  });

  load();
});
