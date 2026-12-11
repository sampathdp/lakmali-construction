(function () {
  const projectId = document.getElementById('current_project_id')?.value;
  if (!projectId) return;
  const endpoint='../../Ajax/php/receivables.php';
  const key=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');
  let billKey=key(),eventKey=key(),chequeKey=key(),settings={};
  const money=n=>`Rs. ${Number(n||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}`;
  const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
  const statusBadge=s=>{const c={Pending:'warning text-dark',Partial:'info text-dark',Released:'success',Closed:'secondary',Received:'warning text-dark',Deposited:'info text-dark',Realized:'success',Bounced:'danger',Cancelled:'secondary'}[s]||'light text-dark';return `<span class="badge bg-${c}">${esc(s)}</span>`};
  const today=()=>{const d=new Date();return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`};
  const notify=(type,message)=>{if(window.showAlert)showAlert(type,message);else alert(message)};
  const post=(form,action,extra,done)=>{const data=new FormData(form);data.append('action',action);data.append('project_id',projectId);Object.entries(extra||{}).forEach(([k,v])=>data.append(k,v));$.ajax({url:endpoint,type:'POST',data,processData:false,contentType:false,success:r=>{if(r.status==='success')done(r);else notify('error',r.message)},error:x=>notify('error',x.responseJSON?.message||'Could not save')});};
  const close=form=>{const m=bootstrap.Modal.getInstance(form.closest('.modal'));if(m)m.hide();form.reset()};
  function loadSettings(){
    $.get(endpoint,{action:'settings',project_id:projectId},r=>{if(r.status!=='success')return;settings=r.data;
      const f=document.getElementById('retentionSettingsForm');['client_name','project_start_date','completion_date','original_value','default_percentage','default_defects_months','release_conditions','remarks'].forEach(name=>f.elements[name].value=settings[name]??'');
      const b=document.getElementById('retentionBillForm');b.elements.retention_percentage.value=settings.default_percentage??0;b.elements.defects_months.value=settings.default_defects_months??0;
      document.querySelector('#incomingChequeForm [name="client_name"]').value=settings.client_name||'';
    });
  }
  function download(table,id){$.ajax({url:endpoint,data:{action:'attachment',table,id},xhrFields:{responseType:'blob'},success(blob){const u=URL.createObjectURL(blob),a=document.createElement('a');a.href=u;a.download='financial-document';a.click();setTimeout(()=>URL.revokeObjectURL(u),1000)}})}
  function loadBills(){
    $.get(endpoint,{action:'bills',project_id:projectId},r=>{if(r.status!=='success')return notify('error',r.message);const body=document.getElementById('retentionBillRows');body.innerHTML='';
      const select=document.getElementById('chequeRetentionBill');const selected=select.value;select.innerHTML='<option value="">Regular project payment</option>';r.data.filter(b=>Number(b.remaining_amount)>0).forEach(b=>select.add(new Option(`${b.bill_reference} · ${money(b.remaining_amount)} remaining`,b.id)));select.value=selected;
      if(!r.data.length)body.innerHTML='<tr><td colspan="11" class="text-muted">No retention bills yet.</td></tr>';
      r.data.forEach(b=>{const tr=body.insertRow();const small=t=>t?`<div class="small text-muted">${esc(t)}</div>`:'';
        tr.innerHTML=`<td class="fw-semibold">${esc(b.bill_reference)}</td><td>${esc(b.bill_date)}</td><td class="text-end">${money(b.gross_amount)}</td>`+
          `<td class="text-end">${money(b.retention_amount)}${small(Number(b.retention_percentage)+'%')}</td><td class="text-end">${money(b.net_payable)}</td><td>${esc(b.expected_release_date||'-')}</td>`+
          `<td class="text-end">${money(b.released_amount)}${small(b.last_release_date&&'on '+b.last_release_date)}</td><td class="text-end">${money(b.deducted_amount)}</td>`+
          `<td class="text-end fw-bold">${money(b.remaining_amount)}</td><td>${statusBadge(b.status)}${small(b.claim_submitted_date&&'Claimed '+b.claim_submitted_date)}</td><td class="text-end"></td>`;
        const cell=tr.lastElementChild,group=document.createElement('div');group.className='btn-group btn-group-sm';cell.appendChild(group);
        const add=(cls,label,fn)=>{const btn=document.createElement('button');btn.type='button';btn.className='btn '+cls;btn.textContent=label;btn.onclick=fn;group.appendChild(btn)};
        add('btn-outline-secondary','History',()=>showEvents(b.id));
        if(Number(b.remaining_amount)>0){add('btn-outline-primary','Claim',()=>recordClaim(b.id));add('btn-outline-success','Release / deduct',()=>{const f=document.getElementById('retentionEventForm');f.elements.retention_bill_id.value=b.id;f.elements.event_date.value=today();f.elements.amount.max=b.remaining_amount;bootstrap.Modal.getOrCreateInstance(document.getElementById('retentionEventModal')).show()});}
      });
    });
    $.get(endpoint,{action:'dashboard',project_id:projectId},r=>{if(r.status==='success'){document.getElementById('projectRetentionHeld').textContent=money(r.data.total_held);document.getElementById('projectRetentionReceived').textContent=money(r.data.received);document.getElementById('projectRetentionRemaining').textContent=money(r.data.remaining)}});
  }
  function showEvents(id){$.get(endpoint,{action:'events',bill_id:id},r=>{if(r.status!=='success')return;const box=document.createElement('div');r.data.forEach(e=>{const row=document.createElement('div');row.textContent=`${e.event_date} · ${e.event_type} · ${money(e.amount)}${e.description?' · '+e.description:''} `;if(e.attachment){const a=document.createElement('button');a.className='btn btn-sm btn-link';a.textContent='Attachment';a.onclick=()=>download('retention_events',e.id);row.appendChild(a)}box.appendChild(row)});Swal.fire({title:'Retention history',html:box})})}
  async function recordClaim(id){const r=await Swal.fire({title:'Claim submitted date',input:'date',inputValue:today(),showCancelButton:true});if(!r.isConfirmed)return;$.post(endpoint,{action:'claim',bill_id:id,claim_submitted_date:r.value},x=>{if(x.status==='success')loadBills();else notify('error',x.message)}).fail(x=>notify('error',x.responseJSON?.message||'Could not record claim'))}
  function loadCheques(){
    $.get(endpoint,{action:'cheques',project_id:projectId},r=>{if(r.status!=='success')return notify('error',r.message);const body=document.getElementById('incomingChequeRows');body.innerHTML='';let pending=0,realized=0;if(!r.data.length)body.innerHTML='<tr><td colspan="9" class="text-muted">No cheques registered.</td></tr>';
      r.data.forEach(c=>{if(c.status==='Realized')realized+=Number(c.amount);else if(['Received','Deposited','Pending'].includes(c.status))pending+=Number(c.amount);const tr=body.insertRow();tr.innerHTML=`<td>${esc(c.client_name)}</td><td>${esc(c.cheque_number)}</td><td>${esc(c.bank_name)}</td><td>${esc(c.received_date)}</td><td>${esc(c.expected_realization_date)}</td><td>${esc(c.actual_realization_date||'-')}</td><td class="text-end fw-semibold">${money(c.amount)}</td><td>${statusBadge(c.status)}</td><td class="text-end"></td>`;const cell=tr.lastElementChild;if(['Received','Deposited','Pending'].includes(c.status)){const btn=document.createElement('button');btn.className='btn btn-sm btn-outline-primary';btn.textContent='Update';btn.onclick=()=>updateCheque(c.id);cell.appendChild(btn);}if(c.attachment){const btn=document.createElement('button');btn.className='btn btn-sm btn-link';btn.textContent='Image';btn.onclick=()=>download('incoming_cheques',c.id);cell.appendChild(btn)}});
      document.getElementById('projectPendingCheques').textContent=money(pending);document.getElementById('projectRealizedCheques').textContent=money(realized);
    });
  }
  async function updateCheque(id){const r=await Swal.fire({title:'Cheque status',input:'select',inputOptions:{Deposited:'Deposited',Pending:'Pending',Realized:'Realized',Bounced:'Bounced',Cancelled:'Cancelled'},showCancelButton:true});if(!r.isConfirmed)return;let date='';if(r.value==='Realized'){const d=await Swal.fire({title:'Actual realization date',input:'date',inputValue:today(),showCancelButton:true});if(!d.isConfirmed)return;date=d.value;}$.post(endpoint,{action:'cheque_status',id,status:r.value,actual_realization_date:date},x=>{if(x.status==='success'){loadCheques();if(r.value==='Realized')location.reload()}else notify('error',x.message)}).fail(x=>notify('error',x.responseJSON?.message||'Could not update cheque'))}
  document.addEventListener('DOMContentLoaded',()=>{
    loadSettings();loadBills();loadCheques();
    ['retentionBillForm','incomingChequeForm'].forEach(id=>{const form=document.getElementById(id);['bill_date','cheque_date','received_date','expected_realization_date'].forEach(name=>{if(form.elements[name]&&!form.elements[name].value)form.elements[name].value=today()})});
    const billForm=document.getElementById('retentionBillForm');const calc=()=>{const gross=Number(billForm.elements.gross_amount.value||0),pct=Number(billForm.elements.retention_percentage.value||0),ret=Math.round(gross*pct)/100;document.getElementById('retentionCalculated').value=ret.toFixed(2);document.getElementById('retentionNet').value=(gross-ret).toFixed(2)};
    billForm.elements.gross_amount.oninput=calc;billForm.elements.retention_percentage.oninput=calc;
    document.getElementById('retentionSettingsForm').onsubmit=e=>{e.preventDefault();const f=e.currentTarget;post(f,'save_settings',{},()=>{close(f);loadSettings();notify('success','Terms saved')})};
    billForm.onsubmit=e=>{e.preventDefault();post(billForm,'bill',{request_key:billKey},()=>{billKey=key();close(billForm);loadBills();loadSettings();notify('success','Bill saved')})};
    document.getElementById('retentionEventForm').onsubmit=e=>{e.preventDefault();const f=e.currentTarget,isRelease=f.elements.event_type.value==='release';post(f,'retention_event',{request_key:eventKey},()=>{eventKey=key();close(f);loadBills();notify('success','Retention updated');if(isRelease)location.reload()})};
    document.getElementById('incomingChequeForm').onsubmit=e=>{e.preventDefault();const f=e.currentTarget;post(f,'cheque',{request_key:chequeKey},()=>{chequeKey=key();close(f);loadCheques();notify('success','Cheque registered')})};
  });
})();
