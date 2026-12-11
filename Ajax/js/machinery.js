// Machinery page. Site 0 = Main Store, other ids = projects.
$(function () {
  const endpoint = '../../Ajax/php/stock.php';
  const can = window.STOCK_CAN || {};
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
  const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
  const toast = (type, msg) => (window.showAlert ? showAlert(type, msg) : alert(msg));
  const post = (data, done) => $.ajax({ url: endpoint, type: 'POST', data, dataType: 'json' })
    .done(r => (r.status === 'success' ? done(r) : toast('error', r.message)))
    .fail(x => toast('error', x.responseJSON?.message || 'Could not save'));

  let sites = [], machines = [];
  const siteName = id => sites.find(s => s.id === Number(id))?.name ?? `#${id}`;

  function loadSites() {
    return $.getJSON(endpoint, { action: 'sites' }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      sites = r.data.map(s => ({ ...s, id: Number(s.id) }));
      const options = sites.filter(s => Number(s.active)).map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
      $('.site-select').html(options);
      $('#machineSiteFilter').html('<option value="">All sites</option>' + sites.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join(''));
    });
  }

  function render() {
    const term = $('#machineSearch').val().toLowerCase(), site = $('#machineSiteFilter').val();
    const list = machines.filter(m => (m.code + ' ' + m.name).toLowerCase().includes(term) && (site === '' || Number(m.site) === Number(site)));
    $('#machineRows').html(list.map(m => `<tr><td class="fw-semibold">${esc(m.code)}</td><td>${esc(m.name)}</td><td>${esc(siteName(m.site))}</td>
      <td>${m.status === 'working' ? '<span class="badge bg-success">Working</span>' : '<span class="badge bg-danger">Under repair</span>'}</td>
      <td class="text-end">${can.edit ? `<div class="btn-group btn-group-sm"><button class="btn btn-outline-primary move-machine" data-id="${m.id}">Move</button><button class="btn btn-outline-secondary edit-machine" data-id="${m.id}">Edit</button></div>` : ''}</td></tr>`).join('')
      || '<tr><td colspan="5" class="text-muted">No machines found.</td></tr>');
  }

  function loadMachines() {
    $.getJSON(endpoint, { action: 'machines' }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      machines = r.data; render();
    });
  }

  $('#machineSearch').on('input', render);
  $('#machineSiteFilter').on('change', render);

  $('#addMachineBtn').on('click', () => { const f = $('#machineForm')[0]; f.reset(); f.id.value = ''; $('#machineSiteWrap').show(); bootstrap.Modal.getOrCreateInstance('#machineModal').show(); });
  $('#machineRows').on('click', '.edit-machine', function () {
    const m = machines.find(x => x.id == $(this).data('id')), f = $('#machineForm')[0];
    f.id.value = m.id; f.code.value = m.code; f.name.value = m.name; f.status.value = m.status;
    $('#machineSiteWrap').hide(); // location changes only through Move, so history stays complete
    bootstrap.Modal.getOrCreateInstance('#machineModal').show();
  });
  $('#machineForm').on('submit', function (e) {
    e.preventDefault();
    post($(this).serialize() + '&action=save_machine', r => { bootstrap.Modal.getInstance('#machineModal').hide(); toast('success', r.message); loadMachines(); });
  });

  $('#machineRows').on('click', '.move-machine', function () {
    const m = machines.find(x => x.id == $(this).data('id')), f = $('#machineMoveForm')[0];
    f.reset(); f.machine_id.value = m.id; f.move_date.value = today();
    $('#machineMoveName').text(`${m.code} (now at ${siteName(m.site)})`);
    $('#machineMoveHistory').html('<li class="text-muted">Loading…</li>');
    $.getJSON(endpoint, { action: 'machine_history', id: m.id }, r => {
      $('#machineMoveHistory').html((r.data || []).map(h => `<li>${esc(h.move_date)}: ${esc(siteName(h.from_site))} → ${esc(siteName(h.to_site))}${h.notes ? ' · ' + esc(h.notes) : ''}</li>`).join('') || '<li class="text-muted">No moves yet.</li>');
    });
    bootstrap.Modal.getOrCreateInstance('#machineMoveModal').show();
  });
  $('#machineMoveForm').on('submit', function (e) {
    e.preventDefault();
    post($(this).serialize() + '&action=move_machine', r => { bootstrap.Modal.getInstance('#machineMoveModal').hide(); toast('success', r.message); loadMachines(); });
  });

  loadSites().then(loadMachines);
});
