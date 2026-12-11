// Read-only stock and machines for the current project (site).
$(function () {
  const projectId = $('#current_project_id').val();
  if (!projectId || !$('#siteStockRows').length) return;
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
  $.getJSON('../../Ajax/php/stock.php', { action: 'site', project_id: projectId }, r => {
    if (r.status !== 'success') return;
    $('#siteStockRows').html(r.data.items.map(i => `<tr><td>${esc(i.name)}</td><td class="text-end">${Number(i.quantity).toLocaleString(undefined, { maximumFractionDigits: 3 })} ${esc(i.unit)}</td></tr>`).join('')
      || '<tr><td colspan="2" class="text-muted">No stock at this site.</td></tr>');
    $('#siteMachineRows').html(r.data.machines.map(m => `<tr><td>${esc(m.code)} · ${esc(m.name)}</td><td>${m.status === 'working' ? '<span class="badge bg-success">Working</span>' : '<span class="badge bg-danger">Repair</span>'}</td></tr>`).join('')
      || '<tr><td colspan="2" class="text-muted">No machines at this site.</td></tr>');
  });
});
