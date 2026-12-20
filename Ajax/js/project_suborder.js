(function () {
  const endpoint = '../../Ajax/php/project_suborder.php';
  const projectId = document.getElementById('current_project_id')?.value;
  if (!projectId) return;
  const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const makeKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2, '0')).join('');
  let costKey = makeKey(), paymentKey = makeKey();
  let contractors = [], projects = [];
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
  const toast = (type, message) => { if (window.showAlert) showAlert(type, message); else alert(message); };
  const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`; };
  const post = (data, done) => $.ajax({url:endpoint,type:'POST',data,processData:false,contentType:false,headers:{'X-CSRF-Token':token},success:r=>{if(r.status==='success') done(r); else toast('error',r.message)},error:x=>toast('error',x.responseJSON?.message||'Could not save record')});
  function close(form) { const modal=bootstrap.Modal.getInstance(form.closest('.modal'));if(modal)modal.hide();form.reset(); }
  function loadContractors() {
    $.get(endpoint,{action:'contractors'},r=>{
      if(r.status!=='success')return;contractors=r.data;
      document.querySelectorAll('.contractor-select').forEach(select=>{const current=select.value;select.innerHTML='<option value="">Select subcontractor</option>';contractors.forEach(c=>select.add(new Option(c.name,c.id)));select.value=current;});
    });
  }
  function loadProjects() {
    $.get('../../Ajax/php/project.php',{action:'list'},r=>{
      if(r.status!=='success')return;projects=r.data||[];const select=document.getElementById('ledgerProject');
      projects.forEach(p=>select.add(new Option(p.name,p.id)));select.value=projectId;
    });
  }
  function loadOverview() {
    $.get(endpoint,{action:'overview',project_id:projectId},r=>{
      if(r.status!=='success')return;const body=document.getElementById('subOverviewRows');body.innerHTML='';
      r.data.forEach(c=>{const l=c.ledger,tr=body.insertRow();[c.name,l.bills,l.advances,l.payments,l.outstanding].forEach((v,i)=>tr.insertCell().textContent=i?`Rs. ${Number(v).toFixed(2)}`:v);
        const btn=document.createElement('button');btn.className='btn btn-sm btn-outline-primary';btn.textContent='Manage payments';
        btn.onclick=()=>{document.getElementById('ledgerContractor').value=c.id;bootstrap.Modal.getOrCreateInstance(document.getElementById('subLedgerModal')).show();};
        tr.insertCell().appendChild(btn);});
    });
  }
  function loadCosts() {
    $.get(endpoint,{action:'get',project_id:projectId},r=>{
      const body=document.querySelector('#subOrdersTable tbody');body.innerHTML='';if(r.status!=='success')return toast('error',r.message);
      if(!r.data.length){body.innerHTML='<tr><td colspan="6">No subcontractor costs recorded.</td></tr>';return;}
      r.data.forEach((item,i)=>{const tr=body.insertRow();
        [i+1,item.date,item.subcontractor_name||item.contractor_name,item.order_details||'',`Rs. ${Number(item.amount).toFixed(2)}`,'Recognized cost'].forEach(value=>{const td=tr.insertCell();td.textContent=value;});
      });
    });
  }
  function loadLedger() {
    const id=document.getElementById('ledgerContractor').value;if(!id)return;
    $.get(endpoint,{action:'ledger',subcontractor_id:id,project_id:document.getElementById('ledgerProject').value,from:document.getElementById('ledgerFrom').value,to:document.getElementById('ledgerTo').value},r=>{
      if(r.status!=='success')return toast('error',r.message);
      const d=r.data;[['subBillTotal',d.bills],['subAdvanceTotal',d.advances],['subOtherTotal',d.payments],['subOutstanding',d.outstanding]].forEach(([id,value])=>document.getElementById(id).textContent=Number(value).toFixed(2));
      const body=document.getElementById('subLedgerRows');body.innerHTML='';d.rows.forEach(row=>{const tr=body.insertRow();const project=projects.find(p=>p.id==row.project_id)?.name||row.project_id;
        [row.date,project,row.type==='bill'?'sub order':row.type,row.reference||'',Number(row.debit).toFixed(2),Number(row.credit).toFixed(2),Number(row.balance).toFixed(2)].forEach(value=>{tr.insertCell().textContent=value;});
        const cell=tr.insertCell();if(row.attachment){const btn=document.createElement('button');btn.className='btn btn-sm btn-link';btn.textContent='Download';btn.onclick=()=>download(row.type==='bill'?'subcontractor_bills':'subcontractor_payments',row.id);cell.appendChild(btn);}
        const act=tr.insertCell();
        if(row.type!=='bill'){
          const ed=document.createElement('button');ed.className='btn btn-sm btn-outline-primary me-1';ed.textContent='Edit';ed.onclick=()=>editPayment(row,id);
          const de=document.createElement('button');de.className='btn btn-sm btn-outline-danger';de.textContent='Delete';de.onclick=()=>deletePayment(row.id);
          act.append(ed,de);
        }
      });
    });
  }
  function editPayment(row,contractorId) {
    const f=document.getElementById('subPaymentForm');f.reset();
    document.getElementById('subPaymentId').value=row.id;
    f.elements.subcontractor_id.value=contractorId;f.elements.subcontractor_id.disabled=true;
    f.elements.action.value=row.type;f.elements.payment_date.value=row.date;f.elements.amount.value=row.credit;
    f.elements.payment_method.value=row.payment_method||'cash';f.elements.reference_number.value=row.reference||'';f.elements.remarks.value=row.remarks||'';
    document.getElementById('subPaymentTitle').textContent='Edit advance / payment';
    f.querySelector('.modal-footer button').textContent='Update payment';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('subPaymentModal')).show();
  }
  function deletePayment(id) {
    if(!confirm('Delete this payment? This cannot be undone.'))return;
    const d=new FormData();d.append('action','delete_payment');d.append('id',id);
    post(d,()=>{loadLedger();loadOverview();toast('success','Payment deleted');});
  }
  function download(table,id) {
    $.ajax({url:endpoint,data:{action:'attachment',table,id},xhrFields:{responseType:'blob'},success(blob){const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download='subcontractor-document';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}});
  }
  document.addEventListener('DOMContentLoaded',()=>{
    loadContractors();loadProjects();loadCosts();loadOverview();
    document.getElementById('contractorManageSelect').onchange=function(){const c=contractors.find(x=>x.id==this.value),f=document.getElementById('contractorForm');f.reset();document.getElementById('contractorEditId').value=c?.id||'';if(c){['name','phone','address','notes','status'].forEach(k=>f.elements[k].value=c[k]||'');this.value=c.id;}};
    document.querySelectorAll('#subPaymentForm [name="payment_date"],#subOrderForm [name="date"]').forEach(i=>i.value=today());
    document.getElementById('loadSubLedger').onclick=loadLedger;
    document.getElementById('subLedgerModal').addEventListener('shown.bs.modal',loadLedger);
    document.getElementById('contractorForm').addEventListener('submit',e=>{e.preventDefault();const f=e.currentTarget,d=new FormData(f);d.append('action','contractor');post(d,()=>{close(f);loadContractors();toast('success','Subcontractor saved')});});
    document.getElementById('subOrderForm').addEventListener('submit',e=>{e.preventDefault();const f=e.currentTarget,d=new FormData(f);d.append('action','save');d.append('project_id',projectId);d.append('request_key',costKey);post(d,()=>{costKey=makeKey();close(f);loadCosts();toast('success','Sub order and bill saved');setTimeout(()=>location.reload(),500)});});
    document.getElementById('subPaymentForm').addEventListener('submit',e=>{e.preventDefault();const f=e.currentTarget,editing=!!document.getElementById('subPaymentId').value;f.elements.subcontractor_id.disabled=false;const d=new FormData(f);
      if(editing){d.set('payment_type',f.elements.action.value);d.set('action','update_payment');}
      d.append('project_id',projectId);d.append('request_key',paymentKey);post(d,()=>{paymentKey=makeKey();close(f);loadLedger();loadOverview();toast('success',editing?'Payment updated':'Payment saved')});});
    document.getElementById('subPaymentModal').addEventListener('hidden.bs.modal',()=>{const f=document.getElementById('subPaymentForm');f.reset();document.getElementById('subPaymentId').value='';f.elements.subcontractor_id.disabled=false;document.getElementById('subPaymentTitle').textContent='Subcontractor advance / payment';f.querySelector('.modal-footer button').textContent='Record payment';f.elements.payment_date.value=today();});
  });
})();
