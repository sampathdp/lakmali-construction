$(function(){
  const endpoint='../../Ajax/php/reports.php';
  const company=window.REPORT_COMPANY||'Report';
  const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
  const moneyFields=/amount|income|expense|cost|profit|budget|value|bill|paid|payment|received|retention|held|outstanding|receivable|balance|gross|net|advance|materials|labour|subcontractor|other|credit|debit|remaining/i;
  const percentCols=['retention_percentage','budget_utilization'];
  const plainNumberCols=['ot_hours'];
  const noTotal=['balance','daily_rate','ot_rate','retention_percentage','budget_utilization'];
  // Reports that cannot run without a specific selection.
  const required={supplier_ledger:['#filter_supplier','Select a supplier to view the ledger.'],subcontractor_ledger:['#filter_subcontractor','Select a subcontractor to view the ledger.']};
  // Headline figures shown above each report (column keys, summed). '@closing' = last balance.
  const kpiMap={
    pnl:['contract_value','recognized_revenue','total_cost','gross_profit'],project_budget:['budget','total_cost','gross_profit'],
    project_cost_breakdown:['amount'],project_expense:['amount'],project_income:['amount'],income:['amount'],expense:['amount'],
    purchase:['total_amount','advance_paid','pending_amount'],supplier_outstanding:['pending_amount'],supplier_payments:['amount'],outgoing_cheques:['amount'],
    supplier_ledger:['debit','credit','@closing'],subcontractor_ledger:['debit','credit','@closing'],
    attendance:['total_cost','ot_hours'],labour:['total_cost','ot_hours'],salary:['gross_amount','net_amount','amount','remaining_amount'],employee_advances:['amount','deducted_amount'],
    subcontractor_advances:['amount'],subcontractor_payments:['amount'],subcontractor_bills:['amount'],subcontractor_outstanding:['approved_bills','paid','outstanding'],
    incoming_cheques:['amount'],retention:['retention_amount','released_amount','remaining_amount'],monthly:['payments','expense'],
    overall_summary:['recognized_revenue','payments_received','total_cost','gross_profit']
  };
  const badgeClass=s=>{s=String(s||'').toLowerCase();
    if(/paid|approved|realized|realised|completed|released|present|cleared|settled|active/.test(s))return 'bg-success';
    if(/pending|partial|received|deposited|half|draft|held|open/.test(s))return 'bg-warning text-dark';
    if(/bounce|cancel|reject|return|absent|overdue|void/.test(s))return 'bg-danger';
    return 'bg-secondary';};

  let table=null,current={report:'',columns:{},data:[],kpis:[],meta:''};

  const fill=(sel,url,action)=>{if(!$(sel).length)return;$.get(url,{action},r=>{if(r.status==='success')(r.data||[]).forEach(x=>$(sel).append(new Option(x.name,x.id)))});};
  fill('#filter_project','../../Ajax/php/project.php','list');
  fill('#filter_supplier','../../Ajax/php/supplier.php','list_all');
  fill('#filter_subcontractor','../../Ajax/php/project_suborder.php','contractors');
  fill('#filter_employee','../../Ajax/php/employee.php','list_all');

  const kind=k=>percentCols.includes(k)?'percent':plainNumberCols.includes(k)?'number':moneyFields.test(k)?'money':'text';
  const num=v=>Number(v);
  const isNum=v=>v!==null&&v!==''&&v!==undefined&&isFinite(Number(v));
  const fmtNum=n=>Number(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  const fmtMoney=n=>(n<0?'-':'')+'Rs. '+fmtNum(Math.abs(n));
  function fmt(k,v){
    if(v===null||v===undefined||v==='')return '';
    const t=kind(k);if(t==='text'||!isNum(v))return String(v);
    if(t==='percent')return fmtNum(v)+'%';
    if(t==='number')return fmtNum(v);
    return fmtMoney(num(v));
  }
  const summable=k=>kind(k)!=='text'&&kind(k)!=='percent'&&!noTotal.includes(k);

  function clearTable(){if(table){table.destroy();table=null;}$('#reportsTable').empty();$('#reportKpis').empty();}
  function notice(msg){$('#reportNotice').toggleClass('d-none',!msg).text(msg||'');}
  const selText=sel=>{const o=$(sel+' option:selected');return $(sel).length&&$(sel).val()?o.text():'';};

  function filterSummary(){
    const parts=[];
    parts.push(selText('#filter_project')||'All projects');
    ['#filter_supplier','#filter_subcontractor','#filter_employee'].forEach(s=>{const t=selText(s);if(t)parts.push(t);});
    const f=$('#filter_start_date').val(),t=$('#filter_end_date').val();
    parts.push(f&&t?`${f} to ${t}`:f?`From ${f}`:t?`Up to ${t}`:'All dates');
    if($('#filter_date_basis').length&&current.report==='incoming_cheques')parts.push('By '+$('#filter_date_basis option:selected').text().toLowerCase());
    return parts;
  }

  function buildKpis(report,columns,data){
    const out=[{label:'Records',value:String(data.length)}];
    (kpiMap[report]||Object.keys(columns).filter(summable).slice(0,3)).forEach(k=>{
      if(k==='@closing'){const last=data[data.length-1];out.push({label:'Closing balance',value:fmtMoney(last?num(last.balance)||0:0),neg:last&&num(last.balance)<0});return;}
      if(!(k in columns)&&report!=='overall_summary')return;
      const total=report==='overall_summary'?num((current.raw[0]||{})[k]||0):data.reduce((s,r)=>s+(isNum(r[k])?num(r[k]):0),0);
      const label=report==='overall_summary'?current.rawColumns[k]:columns[k];
      out.push({label,value:kind(k)==='number'?fmtNum(total):fmtMoney(total),neg:total<0});
    });
    return out;
  }

  function render(){
    const {report,columns,data}=current;const names=Object.keys(columns);
    const title=$('#reportTabs .nav-link.active').text().trim();
    current.title=title;current.meta=filterSummary();current.kpis=buildKpis(report,columns,data);
    $('#reportTitle').text(title);
    const stamp=new Date().toLocaleString();current.stamp=stamp;
    $('#reportMeta').html(current.meta.map(m=>`<span class="chip">${esc(m)}</span>`).join('')+`<span class="chip"><i class="far fa-clock me-1"></i>${esc(stamp)}</span>`);
    $('#reportKpis').html(current.kpis.map(k=>`<div class="kpi"><div class="kpi-label">${esc(k.label)}</div><div class="kpi-value ${k.neg?'amt-neg':''}">${esc(k.value)}</div></div>`).join(''));

    const totals=names.map(summable);const hasFooter=report!=='overall_summary'&&data.length>1&&totals.some(Boolean);
    const head=$('<thead><tr></tr></thead>');names.forEach(k=>head.find('tr').append($('<th></th>').text(columns[k]).toggleClass('num',kind(k)!=='text')));
    $('#reportsTable').append(head,$('<tbody></tbody>'));
    if(hasFooter){const foot=$('<tfoot><tr></tr></tfoot>');names.forEach((k,i)=>foot.find('tr').append($('<th></th>').text(i===0?'Total':'').toggleClass('num',kind(k)!=='text')));$('#reportsTable').append(foot);}

    const cols=names.map(k=>({data:k,defaultContent:'',className:kind(k)!=='text'?'num':'',render:function(v,type){
      if(v===null||v===undefined)return '';
      if(type==='sort'||type==='type')return kind(k)!=='text'&&isNum(v)?num(v):v;
      if(type==='excel')return kind(k)!=='text'&&isNum(v)?num(v):String(v);
      if(type==='display'){
        if(k==='status'&&v!=='')return `<span class="badge ${badgeClass(v)}">${esc(String(v).replace(/_/g,' '))}</span>`;
        const s=esc(fmt(k,v));return kind(k)!=='text'&&isNum(v)&&num(v)<0?`<span class="amt-neg">${s}</span>`:s;
      }
      return fmt(k,v);
    }}));

    const file=(title+' '+new Date().toISOString().slice(0,10)).replace(/[^\w\- ]+/g,'').replace(/\s+/g,'_');
    const numIdx=names.map((k,i)=>kind(k)!=='text'?i:-1).filter(i=>i>=0);
    const buttons=$.fn.dataTable.Buttons?[
      {extend:'pdfHtml5',name:'pdf',filename:file,title:'',footer:true,exportOptions:{orthogonal:'export'},
        orientation:names.length>6?'landscape':'portrait',pageSize:'A4',customize:doc=>pdfLayout(doc,names,numIdx)},
      {extend:'excelHtml5',name:'excel',filename:file,title:title,messageTop:current.meta.join(' | '),footer:true,exportOptions:{orthogonal:'excel'}},
      {extend:'csvHtml5',name:'csv',filename:file,footer:true,exportOptions:{orthogonal:'excel'}},
      {extend:'print',name:'print',title:'',footer:true,exportOptions:{orthogonal:'export'},customize:win=>printLayout(win,numIdx)}
    ]:[];

    table=$('#reportsTable').DataTable({data,columns:cols,dom:'frtip',buttons,responsive:false,pageLength:25,order:[],
      language:{emptyTable:'No records for the selected filters.'},
      footerCallback:function(){if(!hasFooter)return;const api=this.api();
        names.forEach((k,i)=>{if(!totals[i])return;const sum=api.column(i,{search:'applied'}).data().toArray().reduce((s,v)=>s+(isNum(v)?num(v):0),0);
          $(api.column(i).footer()).text(kind(k)==='number'?fmtNum(sum):fmtMoney(sum)).toggleClass('amt-neg',sum<0);});}
    });
  }

  function pdfLayout(doc,names,numIdx){
    doc.pageMargins=[28,60,28,40];
    doc.defaultStyle={fontSize:8,color:'#1e293b'};
    doc.styles.tableHeader={bold:true,fontSize:8,color:'#ffffff',fillColor:'#0f172a',alignment:'left'};
    doc.styles.tableBodyOdd={fillColor:'#f8fafc'};doc.styles.tableBodyEven={fillColor:'#ffffff'};
    doc.styles.tableFooter={bold:true,fontSize:8,fillColor:'#e2e8f0',color:'#0f172a'};
    doc.header=()=>({margin:[28,22,28,0],columns:[{text:company,bold:true,fontSize:12,color:'#0f172a'},{text:'Generated '+current.stamp,alignment:'right',fontSize:7,color:'#64748b',margin:[0,4,0,0]}]});
    doc.footer=(page,count)=>({margin:[28,12,28,0],columns:[{text:current.title,fontSize:7,color:'#94a3b8'},{text:`Page ${page} of ${count}`,alignment:'right',fontSize:7,color:'#94a3b8'}]});
    const tbl=doc.content.find(c=>c.table);if(!tbl)return;
    const wide=names.findIndex(k=>/description|order_details|material_name|name|project/.test(k));
    tbl.table.widths=names.map((k,i)=>i===wide?'*':'auto');
    if(wide<0)tbl.table.widths=names.map(()=>'*');
    tbl.layout={hLineWidth:(i,node)=>i===0||i===node.table.body.length?0:0.5,vLineWidth:()=>0,hLineColor:()=>'#e2e8f0',paddingLeft:()=>5,paddingRight:()=>5,paddingTop:()=>4,paddingBottom:()=>4};
    tbl.table.body.forEach(row=>{numIdx.forEach(i=>{if(row[i]){row[i].alignment='right';if(/^-/.test(String(row[i].text)))row[i].color='#dc2626';}});});
    const kpiRow={columns:current.kpis.map(k=>({stack:[{text:k.label.toUpperCase(),fontSize:6.5,color:'#64748b',bold:true},{text:k.value,fontSize:11,bold:true,color:k.neg?'#dc2626':'#0f172a',margin:[0,2,0,0]}]})),columnGap:10,margin:[0,0,0,12]};
    doc.content.splice(doc.content.indexOf(tbl),0,
      {text:current.title,fontSize:16,bold:true,color:'#0f172a'},
      {text:$('.report-kicker').text().trim()+'  ·  '+current.meta.join('  ·  '),fontSize:8,color:'#64748b',margin:[0,2,0,10]},
      {canvas:[{type:'line',x1:0,y1:0,x2:(doc.pageOrientation==='landscape'?786:539),y2:0,lineWidth:1,lineColor:'#059669'}],margin:[0,0,0,10]},
      kpiRow);
  }

  function printLayout(win,numIdx){
    const body=$(win.document.body);
    body.css({'font-family':'Inter,Arial,sans-serif','font-size':'10pt',color:'#1e293b'});
    body.prepend(`<div style="display:flex;justify-content:space-between;border-bottom:2px solid #059669;padding-bottom:8px;margin-bottom:12px">
      <div><div style="font-weight:700;font-size:13pt">${esc(company)}</div><div style="font-size:16pt;font-weight:700;margin-top:4px">${esc(current.title)}</div>
      <div style="color:#64748b;font-size:9pt">${esc(current.meta.join(' · '))}</div></div><div style="color:#64748b;font-size:8pt">Generated ${esc(current.stamp)}</div></div>
      <div style="display:flex;gap:24px;margin-bottom:14px">${current.kpis.map(k=>`<div><div style="font-size:7pt;color:#64748b;text-transform:uppercase;font-weight:600">${esc(k.label)}</div><div style="font-size:12pt;font-weight:700;${k.neg?'color:#dc2626':''}">${esc(k.value)}</div></div>`).join('')}</div>`);
    const t=body.find('table').addClass('compact').css({'font-size':'9pt','border-collapse':'collapse',width:'100%'});
    t.find('th').css({background:'#0f172a',color:'#fff',padding:'6px'});t.find('td').css({padding:'5px 6px','border-bottom':'1px solid #e2e8f0'});
    t.find('tfoot th').css({background:'#e2e8f0',color:'#0f172a'});
    numIdx.forEach(i=>t.find(`tr > *:nth-child(${i+1})`).css('text-align','right'));
    $(win.document.head).append('<style>@page{size:auto;margin:12mm} tr:nth-child(even) td{background:#f8fafc} *{-webkit-print-color-adjust:exact;print-color-adjust:exact}</style>');
  }

  function load(){
    const report=$('#report_type').val();
    const need=required[report];
    clearTable();
    if(need&&!$(need[0]).val())return notice(need[1]);
    notice('');$('#reportLoading').removeClass('d-none');
    const filters={report,project_id:$('#filter_project').val(),supplier_id:$('#filter_supplier').val(),subcontractor_id:$('#filter_subcontractor').val(),employee_id:$('#filter_employee').val(),start_date:$('#filter_start_date').val(),end_date:$('#filter_end_date').val(),date_basis:$('#filter_date_basis').val()};
    $.get(endpoint,filters,r=>{
      if(r.status!=='success')return alert(r.message||'Could not load report');
      clearTable();
      current={report,raw:r.data||[],rawColumns:r.columns,columns:r.columns,data:r.data||[]};
      // Single-row summary reads better as an Item / Amount list.
      if(report==='overall_summary'){const row=current.raw[0]||{};current.columns={item:'Item',amount:'Amount'};current.data=Object.keys(r.columns).map(k=>({item:r.columns[k],amount:row[k]??0}));}
      render();
    }).fail(x=>alert(x.responseJSON?.message||'Could not load report')).always(()=>$('#reportLoading').addClass('d-none'));
  }

  $('#exportButtons').on('click','[data-export]',function(){
    if(!table)return alert('Generate a report first.');
    table.button($(this).data('export')+':name').trigger();
  });
  $('#reportTabs').on('click','.nav-link',function(){
    $('#reportTabs .nav-link').removeClass('active');$(this).addClass('active');
    const report=$(this).data('report');$('#report_type').val(report);$('#reportTitle').text($(this).text().trim());
    const url=new URL(location.href);url.searchParams.set('section',$('#reportTabs').data('section'));url.searchParams.set('report',report);history.replaceState(null,'',url);
    load();
  });
  $('#generateReportBtn').on('click',load);
  load();
});
