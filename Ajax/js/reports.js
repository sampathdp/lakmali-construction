$(function(){
  const endpoint='../../Ajax/php/reports.php';
  const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
  const moneyFields=/amount|income|expense|cost|profit|budget|value|bill|paid|payment|received|retention|held|outstanding|receivable|balance|gross|net|advance|materials|labour|subcontractor|other|credit|debit|remaining/i;
  // Reports that cannot run without a specific selection.
  const required={supplier_ledger:['#filter_supplier','Select a supplier to view the ledger.'],subcontractor_ledger:['#filter_subcontractor','Select a subcontractor to view the ledger.']};
  let table=null;

  const fill=(sel,url,action)=>{if(!$(sel).length)return;$.get(url,{action},r=>{if(r.status==='success')(r.data||[]).forEach(x=>$(sel).append(new Option(x.name,x.id)))});};
  fill('#filter_project','../../Ajax/php/project.php','list');
  fill('#filter_supplier','../../Ajax/php/supplier.php','list_all');
  fill('#filter_subcontractor','../../Ajax/php/project_suborder.php','contractors');
  fill('#filter_employee','../../Ajax/php/employee.php','list_all');

  function clearTable(){if(table){table.destroy();table=null;}$('#reportsTable').empty();}
  function notice(msg){$('#reportNotice').toggleClass('d-none',!msg).text(msg||'');}

  function load(){
    const report=$('#report_type').val();
    const need=required[report];
    if(need&&!$(need[0]).val()){clearTable();return notice(need[1]);}
    notice('');
    const filters={report,project_id:$('#filter_project').val(),supplier_id:$('#filter_supplier').val(),subcontractor_id:$('#filter_subcontractor').val(),employee_id:$('#filter_employee').val(),start_date:$('#filter_start_date').val(),end_date:$('#filter_end_date').val(),date_basis:$('#filter_date_basis').val()};
    $.get(endpoint,filters,r=>{
      if(r.status!=='success')return alert(r.message||'Could not load report');
      clearTable();
      const names=Object.keys(r.columns);const head=$('<thead><tr></tr></thead>');names.forEach(k=>head.find('tr').append($('<th></th>').text(r.columns[k])));
      $('#reportsTable').append(head,$('<tbody></tbody>'));
      const cols=names.map(k=>({data:k,defaultContent:'',render:function(v,type){if(type!=='display')return v??'';if(v===null||v===undefined)return '';if(moneyFields.test(k)&&!['retention_percentage','budget_utilization','ot_hours'].includes(k)&&isFinite(Number(v)))return 'Rs. '+Number(v).toFixed(2);return esc(v);}}));
      const title=$('#reportTabs .nav-link.active').text().trim();
      const buttons=$.fn.dataTable.Buttons?[{extend:'csvHtml5',title},{extend:'print',title}]:[];
      table=$('#reportsTable').DataTable({data:r.data,columns:cols,dom:buttons.length?'Bfrtip':'frtip',buttons,responsive:true,pageLength:25,order:[]});
    }).fail(x=>alert(x.responseJSON?.message||'Could not load report'));
  }

  $('#reportTabs').on('click','.nav-link',function(){
    $('#reportTabs .nav-link').removeClass('active');$(this).addClass('active');
    const report=$(this).data('report');$('#report_type').val(report);
    const url=new URL(location.href);url.searchParams.set('section',$('#reportTabs').data('section'));url.searchParams.set('report',report);history.replaceState(null,'',url);
    load();
  });
  $('#generateReportBtn').on('click',load);
  load();
});
