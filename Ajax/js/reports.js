$(function(){
  const endpoint='../../Ajax/php/reports.php';
  const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
  const moneyFields=/amount|income|expense|cost|profit|budget|value|bill|paid|payment|received|retention|held|outstanding|receivable|balance|gross|net|advance|materials|labour|subcontractor|other|credit|debit|remaining/i;
  let table=null;
  $.get('../../Ajax/php/project.php',{action:'list'},r=>{if(r.status==='success')(r.data||[]).forEach(x=>$('#filter_project').append(new Option(x.name,x.id)))});
  $.get('../../Ajax/php/supplier.php',{action:'list_all'},r=>{if(r.status==='success')(r.data||[]).forEach(x=>$('#filter_supplier').append(new Option(x.name,x.id)))});
  $.get('../../Ajax/php/project_suborder.php',{action:'contractors'},r=>{if(r.status==='success')(r.data||[]).forEach(x=>$('#filter_subcontractor').append(new Option(x.name,x.id)))});
  $.get('../../Ajax/php/employee.php',{action:'list_all'},r=>{if(r.status==='success')(r.data||[]).forEach(x=>$('#filter_employee').append(new Option(x.name,x.id)))});
  function load(){
    const filters={report:$('#report_type').val(),project_id:$('#filter_project').val(),supplier_id:$('#filter_supplier').val(),subcontractor_id:$('#filter_subcontractor').val(),employee_id:$('#filter_employee').val(),start_date:$('#filter_start_date').val(),end_date:$('#filter_end_date').val(),date_basis:$('#filter_date_basis').val()};
    $.get(endpoint,filters,r=>{
      if(r.status!=='success')return alert(r.message||'Could not load report');
      if(table){table.destroy();table=null;}
      const names=Object.keys(r.columns);const head=$('<thead><tr></tr></thead>');names.forEach(k=>head.find('tr').append($('<th></th>').text(r.columns[k])));
      $('#reportsTable').empty().append(head,$('<tbody></tbody>'));
      const cols=names.map(k=>({data:k,defaultContent:'',render:function(v,type){if(type!=='display')return v??'';if(v===null||v===undefined)return '';if(moneyFields.test(k)&&!['retention_percentage','budget_utilization','ot_hours'].includes(k)&&isFinite(Number(v)))return 'Rs. '+Number(v).toFixed(2);return esc(v);}}));
      const buttons=$.fn.dataTable.Buttons?['csvHtml5','print']:[];
      table=$('#reportsTable').DataTable({data:r.data,columns:cols,dom:buttons.length?'Bfrtip':'frtip',buttons,responsive:true,pageLength:25,order:[]});
    }).fail(x=>alert(x.responseJSON?.message||'Could not load report'));
  }
  $('#generateReportBtn').on('click',load);load();
});
