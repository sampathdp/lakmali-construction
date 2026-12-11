// Stock page. Site 0 = Main Store, other ids = projects.
$(function () {
  const endpoint = '../../Ajax/php/stock.php';
  const can = window.STOCK_CAN || {};
  const makeKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2, '0')).join('');
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
  const fmt = n => Number(n).toLocaleString(undefined, { maximumFractionDigits: 3 });
  const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
  const toast = (type, msg) => (window.showAlert ? showAlert(type, msg) : alert(msg));
  const post = (data, done) => $.ajax({ url: endpoint, type: 'POST', data, dataType: 'json' })
    .done(r => (r.status === 'success' ? done(r) : toast('error', r.message)))
    .fail(x => toast('error', x.responseJSON?.message || 'Could not save'));

  let sites = [], items = [], balances = {}, moveKey = makeKey();
  const siteName = id => sites.find(s => s.id === Number(id))?.name ?? (id === null ? '-' : `#${id}`);
  const qtyAt = (itemId, site) => balances[itemId]?.[site] || 0;

  function fillSelects() {
    const active = sites.filter(s => s.active);
    $('.site-select').each(function () {
      const v = this.value;
      this.innerHTML = active.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
      if (v !== '') this.value = v;
    });
    $('.item-select').each(function () {
      const v = this.value;
      this.innerHTML = '<option value="">Select item</option>' + items.map(i => `<option value="${i.id}">${esc(i.name)} (${esc(i.unit)})</option>`).join('');
      this.value = v;
    });
    const hs = $('#historySite').val(), hi = $('#historyItem').val();
    $('#historySite').html('<option value="">All sites</option>' + sites.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('')).val(hs);
    $('#historyItem').html('<option value="">All items</option>' + items.map(i => `<option value="${i.id}">${esc(i.name)}</option>`).join('')).val(hi);
  }

  function loadOverview() {
    return $.getJSON(endpoint, { action: 'overview' }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      ({ sites, items, balances } = r.data);
      sites.forEach(s => (s.id = Number(s.id)));
      fillSelects();
      renderGrid();
    });
  }

  // Columns: Main Store plus every site that holds stock.
  function renderGrid() {
    const used = new Set([0]);
    Object.values(balances).forEach(b => Object.keys(b).forEach(k => used.add(Number(k))));
    const cols = sites.filter(s => used.has(s.id));
    const term = $('#stockSearch').val().toLowerCase();
    $('#stockGrid thead').html('<tr><th>Item</th><th>Unit</th>' + cols.map(s => `<th class="num">${esc(s.name)}</th>`).join('') + '<th class="num">Total</th>' + (can.edit ? '<th></th>' : '') + '</tr>');
    const rows = items.filter(i => i.name.toLowerCase().includes(term)).map(i => {
      const total = cols.reduce((t, s) => t + qtyAt(i.id, s.id), 0);
      const cells = cols.map(s => { const q = qtyAt(i.id, s.id); return `<td class="num${q ? '' : ' zero'}">${q ? fmt(q) : '0'}</td>`; }).join('');
      return `<tr><td class="fw-semibold">${esc(i.name)}</td><td>${esc(i.unit)}</td>${cells}<td class="num fw-bold">${fmt(total)}</td>` +
        (can.edit ? `<td class="text-end"><button class="btn btn-sm btn-link edit-item" data-id="${i.id}">Edit</button></td>` : '') + '</tr>';
    });
    $('#stockGrid tbody').html(rows.join('') || `<tr><td colspan="${cols.length + 4}" class="text-muted">No items yet. Add an item, then use Stock in.</td></tr>`);
  }

  const typeLabel = { in: '<span class="badge bg-success">In</span>', transfer: '<span class="badge bg-primary">Transfer</span>', use: '<span class="badge bg-warning text-dark">Used</span>' };
  function loadHistory() {
    $.getJSON(endpoint, { action: 'history', site: $('#historySite').val(), item_id: $('#historyItem').val() }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      $('#historyRows').html(r.data.map(m => `<tr><td>${esc(m.move_date)}</td><td>${esc(m.item_name)}</td><td>${typeLabel[m.type]}</td>
        <td>${m.from_site === null ? '-' : esc(siteName(m.from_site))}</td><td>${m.to_site === null ? '-' : esc(siteName(m.to_site))}</td>
        <td class="num">${fmt(m.quantity)} ${esc(m.unit)}</td><td>${esc(m.notes || '')}</td></tr>`).join('')
        || '<tr><td colspan="7" class="text-muted">No movements.</td></tr>');
    });
  }

  function refreshAll() { loadOverview().then(loadHistory); }

  // Stock movement modal
  const moveTitles = { in: 'Stock in', transfer: 'Transfer stock', use: 'Use / damage' };
  function updateAvailable() {
    const f = $('#moveForm')[0], item = items.find(i => i.id == f.item_id.value);
    $('#moveUnit').text(item ? item.unit : '');
    $('#moveAvailable').text(item && f.type.value !== 'in' ? `Available at ${siteName(f.from_site.value)}: ${fmt(qtyAt(item.id, Number(f.from_site.value)))} ${item.unit}` : '');
  }
  $('[data-move]').on('click', function () {
    const type = $(this).data('move'), f = $('#moveForm')[0];
    f.reset(); f.type.value = type; f.move_date.value = today();
    $('#moveTitle').text(moveTitles[type]);
    $('#fromWrap').toggle(type !== 'in'); $(f.from_site).prop('required', type !== 'in');
    $('#toWrap').toggle(type !== 'use'); $(f.to_site).prop('required', type !== 'use');
    if (type === 'transfer' && f.to_site.options.length > 1) f.to_site.selectedIndex = 1;
    updateAvailable();
    bootstrap.Modal.getOrCreateInstance('#moveModal').show();
  });
  $('#moveForm').on('change', '[name=item_id],[name=from_site]', updateAvailable);
  $('#moveForm').on('submit', function (e) {
    e.preventDefault();
    const d = $(this).serializeArray(); d.push({ name: 'action', value: 'move' }, { name: 'request_key', value: moveKey });
    post($.param(d), r => { moveKey = makeKey(); bootstrap.Modal.getInstance('#moveModal').hide(); toast('success', r.message); refreshAll(); });
  });

  // Items
  $('#addItemBtn').on('click', () => { $('#itemForm')[0].reset(); $('#itemForm [name=id]').val(''); bootstrap.Modal.getOrCreateInstance('#itemModal').show(); });
  $('#stockGrid').on('click', '.edit-item', function () {
    const i = items.find(x => x.id == $(this).data('id')), f = $('#itemForm')[0];
    f.id.value = i.id; f.name.value = i.name; f.unit.value = i.unit;
    bootstrap.Modal.getOrCreateInstance('#itemModal').show();
  });
  $('#itemForm').on('submit', function (e) {
    e.preventDefault();
    post($(this).serialize() + '&action=save_item', r => { bootstrap.Modal.getInstance('#itemModal').hide(); toast('success', r.message); loadOverview(); });
  });

  $('#stockSearch').on('input', renderGrid);
  $('#historySite, #historyItem').on('change', loadHistory);
  refreshAll();
});
