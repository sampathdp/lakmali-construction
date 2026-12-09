document.addEventListener('DOMContentLoaded',function(){
  const endpoint='../../Ajax/php/receivables.php';
  const money=n=>`Rs. ${Number(n||0).toFixed(2)}`;
  $.get(endpoint,{action:'dashboard'},r=>{
    if(r.status!=='success')return;const d=r.data;
    [['globalRetentionHeld',d.total_held],['globalRetentionUpcoming',d.upcoming],['globalRetentionEligible',d.eligible],['globalRetentionOverdue',d.overdue],['globalRetentionClaims',d.claims_submitted],['globalRetentionReceived',d.received],['globalRetentionRemaining',d.remaining]].forEach(([id,value])=>document.getElementById(id).textContent=money(value));
    const reminders=document.getElementById('retentionReminders');reminders.innerHTML='';d.reminders.forEach(x=>{const item=document.createElement('div');item.textContent=`${x.project_name} · ${x.bill_reference} · ${x.expected_release_date} · ${money(x.remaining_amount)}`;reminders.appendChild(item)});
    if(!d.reminders.length)reminders.textContent='No releases due in the next 30 days.';
    const body=document.getElementById('retentionProjectRows');body.innerHTML='';d.projects.forEach(x=>{const tr=body.insertRow(),link=document.createElement('a');link.href=`../Project/view.php?id=${x.project_id}`;link.textContent=x.project_name;tr.insertCell().appendChild(link);[x.held,x.received,x.remaining].forEach(v=>tr.insertCell().textContent=money(v))});
  });
  $.get('../../Ajax/php/project.php',{action:'list'},r=>{if(r.status==='success')(r.data||[]).forEach(p=>document.getElementById('chequeReportProject').add(new Option(p.name,p.id)))});
  function loadCheques(){
    $.get(endpoint,{action:'cheques',project_id:document.getElementById('chequeReportProject').value,status:document.getElementById('chequeReportStatus').value,date_basis:document.getElementById('chequeReportBasis').value,from:document.getElementById('chequeReportFrom').value,to:document.getElementById('chequeReportTo').value},r=>{
      if(r.status!=='success')return;let pending=0,realized=0;const body=document.getElementById('chequeReportRows');body.innerHTML='';
      r.data.forEach(c=>{if(c.status==='Realized')realized+=Number(c.amount);else if(['Received','Deposited','Pending'].includes(c.status))pending+=Number(c.amount);const tr=body.insertRow();[c.project_name,c.client_name,c.cheque_number,c.bank_name,c.received_date,c.actual_realization_date||'',money(c.amount),c.status].forEach(v=>tr.insertCell().textContent=v)});
      document.getElementById('globalChequePending').textContent=money(pending);document.getElementById('globalChequeRealized').textContent=money(realized);
    });
  }
  document.getElementById('filterChequeReport').onclick=loadCheques;loadCheques();
});
