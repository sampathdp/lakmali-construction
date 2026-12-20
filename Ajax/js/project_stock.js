// Stock and machines for the current project (site).
$(function () {
  const projectId = $('#current_project_id').val();
  if (!projectId || !$('#siteStockRows').length) return;
  const endpoint = '../../Ajax/php/stock.php';
  const can = window.PROJECT_STOCK_CAN || {};
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
  const today = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  };
  const toast = (type, message) => window.showAlert ? showAlert(type, message) : alert(message);

  function loadSite() {
    $.getJSON(endpoint, { action: 'site', project_id: projectId }, r => {
    if (r.status !== 'success') return;
    const empty = (icon, msg) => `<div class="site-empty"><i class="fas ${icon}"></i><span>${msg}</span></div>`;
    const items = r.data.items || [], machines = r.data.machines || [];
    $('#siteStockCount').text(items.length);
    $('#siteMachineCount').text(machines.length);
    $('#siteStockRows').html(items.map(i => `<div class="site-row"><div class="site-row-main"><div class="site-row-name">${esc(i.name)}</div></div><div class="site-qty">${Number(i.quantity).toLocaleString(undefined, { maximumFractionDigits: 3 })} <small>${esc(i.unit)}</small></div></div>`).join('')
      || empty('fa-box-open', 'No stock at this site yet.'));
    $('#siteMachineRows').html(machines.map(m => `<div class="site-row"><div class="site-row-main"><div class="site-row-name">${esc(m.name)}</div><div class="site-row-sub">${esc(m.code)}</div></div>${m.status === 'working' ? '<span class="site-pill site-pill-ok">Working</span>' : '<span class="site-pill site-pill-bad">Repair</span>'}</div>`).join('')
      || empty('fa-truck-monster', 'No machines at this site yet.'));
    });
  }

  function loadMachineChoices() {
    $.getJSON(endpoint, { action: 'machines' }, r => {
      if (r.status !== 'success') return toast('error', r.message);
      const options = r.data
        .filter(m => Number(m.site) !== Number(projectId))
        .map(m => `<option value="${m.id}">${esc(m.code)} · ${esc(m.name)} (currently at site ${esc(m.site)})</option>`)
        .join('');
      $('#siteMachineForm select[name="machine_id"]').html(options || '<option value="">No other machines available</option>');
    });
  }

  $('#addSiteMachineBtn').on('click', function () {
    const form = $('#siteMachineForm')[0];
    form.reset();
    form.move_date.value = today();
    $('#siteMachineModeMove').prop('disabled', !can.edit);
    $('#siteMachineModeNew').prop('disabled', !can.create);
    if (!can.edit && can.create) $('#siteMachineModeNew').prop('checked', true);
    if (!can.create && can.edit) $('#siteMachineModeMove').prop('checked', true);
    loadMachineChoices();
    $('input[name="mode"]:checked').trigger('change');
    bootstrap.Modal.getOrCreateInstance('#siteMachineModal').show();
  });

  $('input[name="mode"]').on('change', function () {
    const isNew = this.value === 'new';
    $('#siteMachineMoveFields').toggle(!isNew);
    $('#siteMachineNewFields').toggle(isNew);
    $('#siteMachineForm select[name="machine_id"]').prop('required', !isNew);
    $('#siteMachineForm input[name="move_date"]').prop('required', !isNew);
    $('#siteMachineForm input[name="code"], #siteMachineForm input[name="name"]').prop('required', isNew);
  });

  $('#siteMachineForm').on('submit', function (e) {
    e.preventDefault();
    const form = this;
    const isNew = form.mode.value === 'new';
    const action = isNew ? 'save_machine' : 'move_machine';
    const data = $(form).serializeArray().filter(field => field.name !== 'mode');
    data.push({ name: 'action', value: action });
    if (isNew) data.push({ name: 'site', value: projectId });
    else data.push({ name: 'to_site', value: projectId });

    $.ajax({ url: endpoint, type: 'POST', data, dataType: 'json' })
      .done(r => {
        if (r.status !== 'success') return toast('error', r.message);
        bootstrap.Modal.getInstance(document.getElementById('siteMachineModal'))?.hide();
        toast('success', r.message);
        loadSite();
      })
      .fail(x => toast('error', x.responseJSON?.message || 'Could not add machine.'));
  });

  loadSite();
});
