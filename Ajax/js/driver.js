// Drivers page: KM x fuel rate per KM.
$(function () {
  const endpoint = '../../Ajax/php/driver.php';
  const can = window.DRIVER_CAN || {};
  const form = document.getElementById('driverForm');
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
  const num = v => Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const makeKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2, '0')).join('');
  const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
  const toast = (type, message) => window.showAlert ? showAlert(type, message) : alert(message);
  const sum = (list, key) => list.reduce((t, x) => t + Number(x[key]), 0);
  const driverForm = document.getElementById('savedDriverForm');
  const groupKey = x => x.driver_id ? 'd' + x.driver_id : 'n' + x.driver_name.trim().toLowerCase();
  let rows = [], drivers = [], requestKey = makeKey();

  function load() {
    $.getJSON(endpoint, { action: 'list' }).done(r => {
      if (r.status !== 'success') return toast('error', r.message);
      rows = r.data;
      drivers = r.drivers;
      const used = [...new Map(rows.map(x => [groupKey(x), x.driver_name]))].sort((a, b) => a[1].localeCompare(b[1]));
      const selected = $('#driverFilter').val();
      $('#driverFilter').html('<option value="">All drivers</option>' + used.map(([k, n]) => `<option value="${esc(k)}">${esc(n)}</option>`).join('')).val(used.some(u => u[0] === selected) ? selected : '');
      render();
      renderDrivers();
    }).fail(x => {
      $('#driverRows').html('<tr><td colspan="8" class="text-center text-muted py-4">Could not load driver records.</td></tr>');
      toast('error', x.responseJSON?.message || 'Could not load driver records.');
    });
  }

  function render() {
    const driver = $('#driverFilter').val(), from = $('#driverFrom').val(), to = $('#driverTo').val();
    const list = rows.filter(x => (!driver || groupKey(x) === driver) && (!from || x.date >= from) && (!to || x.date <= to));
    $('#driverRows').html(list.map((x, i) => `<tr>
      <td>${i + 1}</td><td class="text-nowrap">${esc(x.date)}</td><td class="fw-semibold">${esc(x.driver_name)}</td>
      <td class="num">${num(x.km)}</td><td class="num">Rs. ${num(x.rate)}</td><td class="num fw-semibold">Rs. ${num(x.total)}</td>
      <td>${esc(x.notes)}</td>
      <td class="text-end text-nowrap">
        ${can.edit ? `<button type="button" class="btn btn-sm btn-outline-primary" data-edit="${x.id}" title="Edit" aria-label="Edit"><i class="fas fa-edit"></i></button>` : ''}
        ${can.delete ? `<button type="button" class="btn btn-sm btn-outline-danger" data-delete="${x.id}" title="Delete" aria-label="Delete"><i class="fas fa-trash"></i></button>` : ''}
      </td></tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No driver records found.</td></tr>');

    const groups = new Map();
    list.forEach(x => { const k = groupKey(x); groups.set(k, [...(groups.get(k) || []), x]); });
    $('#driverSummary').html([...groups.values()].map(g => `<tr><td class="fw-semibold">${esc(g[0].driver_name)}</td><td class="num">${g.length}</td><td class="num">${num(sum(g, 'km'))}</td><td class="num fw-semibold">Rs. ${num(sum(g, 'total'))}</td></tr>`).join('')
      || '<tr><td colspan="4" class="text-center text-muted py-4">No driver records found.</td></tr>');
    $('#driverTotalKm').text(num(sum(list, 'km')) + ' KM');
    $('#driverTotalCost').text('Rs. ' + num(sum(list, 'total')));
  }

  function renderDrivers() {
    $('#savedDriverRows').html(drivers.map(d => `<tr><td class="fw-semibold">${esc(d.name)}</td><td class="num">${d.rate === null ? '-' : 'Rs. ' + num(d.rate)}</td><td class="text-end text-nowrap">
      ${can.edit ? `<button type="button" class="btn btn-sm btn-outline-primary" data-driver-edit="${d.id}" title="Edit" aria-label="Edit"><i class="fas fa-edit"></i></button>` : ''}
      ${can.delete ? `<button type="button" class="btn btn-sm btn-outline-danger" data-driver-remove="${d.id}" title="Remove" aria-label="Remove"><i class="fas fa-trash"></i></button>` : ''}
    </td></tr>`).join('') || '<tr><td colspan="3" class="text-center text-muted py-4">No saved drivers yet.</td></tr>');
  }

  function editDriver(driver) {
    if (!driverForm) return;
    driverForm.reset();
    driverForm.elements.id.value = driver?.id || '';
    driverForm.elements.name.value = driver?.name || '';
    driverForm.rate.value = driver?.rate ?? '';
    $('#savedDriverSave').text(driver ? 'Update' : 'Save driver');
    $('#savedDriverCancel').toggleClass('d-none', !driver);
    $(driverForm).toggleClass('d-none', !(driver ? can.edit : can.create));
  }

  const showTotal = () => $('#driverCalcTotal').val('Rs. ' + num((Number(form.km.value) || 0) * (Number(form.rate.value) || 0)));

  function open(row) {
    form.reset();
    form.elements.id.value = row?.id || '';
    form.date.value = row?.date || today();
    // A removed driver is still offered on their own old records.
    const choices = row?.driver_id && !drivers.some(d => d.id == row.driver_id) ? [...drivers, { id: row.driver_id, name: row.driver_name }] : drivers;
    $(form.driver_id).html('<option value="">Select driver</option>' + choices.map(d => `<option value="${d.id}">${esc(d.name)}</option>`).join('')).val(row?.driver_id || '');
    $('#noDriversHint').toggleClass('d-none', choices.length > 0);
    if (row) ['km', 'rate', 'notes'].forEach(k => form.elements[k].value = row[k] ?? '');
    $('#driverModalLabel').text(row ? 'Edit driver KM' : 'Add driver KM');
    showTotal();
    bootstrap.Modal.getOrCreateInstance('#driverModal').show();
  }

  function send(data, done) {
    const button = $('#driverForm,#savedDriverForm').find('[type="submit"]').prop('disabled', true);
    $.ajax({ url: endpoint, type: 'POST', data, dataType: 'json' })
      .done(r => {
        if (r.status !== 'success') return toast('error', r.message);
        toast('success', r.message);
        done?.();
        load();
      })
      .fail(x => toast('error', x.responseJSON?.message || 'Could not save driver record.'))
      .always(() => button.prop('disabled', false));
  }

  $('#addDriverBtn').on('click', () => { requestKey = makeKey(); open(); });
  $(form).on('input', '[name="km"],[name="rate"]', showTotal);
  $(form).on('submit', e => { e.preventDefault(); send($(form).serialize() + '&' + $.param({ action: 'save', request_key: requestKey }), () => bootstrap.Modal.getInstance('#driverModal').hide()); });
  // The saved driver's usual rate fills in; it can still be changed for this record.
  $(form.driver_id).on('change', function () {
    const rate = drivers.find(d => d.id == this.value)?.rate;
    if (rate) { form.rate.value = rate; showTotal(); }
  });

  $('#savedDriversBtn').on('click', () => { editDriver(); bootstrap.Modal.getOrCreateInstance('#savedDriversModal').show(); });
  $('#savedDriverCancel').on('click', () => editDriver());
  $(driverForm).on('submit', e => { e.preventDefault(); send($(driverForm).serialize() + '&action=save_driver', () => editDriver()); });
  $('#savedDriverRows')
    .on('click', '[data-driver-edit]', function () { editDriver(drivers.find(d => d.id == this.dataset.driverEdit)); })
    .on('click', '[data-driver-remove]', function () {
      const driver = drivers.find(d => d.id == this.dataset.driverRemove);
      if (confirm(`Remove ${driver.name} from saved drivers? Their KM records stay.`)) send({ action: 'remove_driver', id: driver.id }, () => editDriver());
    });

  $('#driverFilter,#driverFrom,#driverTo').on('change', render);
  $('#driverClear').on('click', () => { $('#driverFilter,#driverFrom,#driverTo').val(''); render(); });
  $('#driverRows')
    .on('click', '[data-edit]', function () { open(rows.find(x => x.id == this.dataset.edit)); })
    .on('click', '[data-delete]', function () {
      const row = rows.find(x => x.id == this.dataset.delete);
      if (confirm(`Delete ${row.driver_name}, ${num(row.km)} KM on ${row.date}?`)) send({ action: 'delete', id: row.id });
    });

  load();
});
