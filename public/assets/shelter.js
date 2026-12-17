(()=>{
 const form=document.querySelector('#shelter'), q=(s,root=form)=>root.querySelector(s);
 const all=(s,root=form)=>[...root.querySelectorAll(s)];
 const field=(k,r)=>q('[data-field="'+k+'"]',r), val=(k,r)=>field(k,r).value;
 const steps=all('.step'), jump=q('#jump'), incidents=JSON.parse(q('#sh-incidents').dataset.list);
 const cents=v=>/^\d+(\.\d{1,2})?$/.test(v)?BigInt(v.split('.')[0])*100n+BigInt((v.split('.')[1]||'').padEnd(2,'0')):null;
 const php=n=>n===null?'For assessment':'₱'+(n/100n).toLocaleString('en-PH')+'.'+String(n%100n).padStart(2,'0');
 const age=date=>{
   if(!date)return '';
   const now=new Date(),dob=new Date(date+'T00:00');
   return now.getFullYear()-dob.getFullYear()-Number(now.getMonth()<dob.getMonth()||(now.getMonth()===dob.getMonth()&&now.getDate()<dob.getDate()));
 };
 for(const table of all('table')){
   const template=q('tr[hidden]',table);
   template.remove();
   let index=table.rows.length;
   q('.add',table.closest('.wide')).onclick=()=>{
     const row=template.cloneNode(true);row.hidden=false;
     for(const input of all('[name]',row)) input.name=input.name.replace(/\[\d+\]/,'['+index+']');
     index++;table.tBodies[0].append(row);update();
   };
 }
 q('#affected').onclick=()=>{all('[data-field=Affected]').forEach(c=>c.checked=true);update()};
 form.onclick=e=>{
   if(e.target.matches('.remove')){e.target.closest('tr').remove();update()}
   if(e.target.matches('.clear')){const f=q('input',e.target.parentNode);f.value='';f.dispatchEvent(new Event('change',{bubbles:true}))}
 };
 form.onchange=e=>{
   const f=e.target;
   if(f.type==='file'){
     const a=f.nextElementSibling;
     if(a.href)URL.revokeObjectURL(a.href);
     a.removeAttribute('href');a.textContent='';
     if(f.files.length){
       const file=f.files[0];
       if(file.size>5242880||!['application/pdf','image/jpeg','image/png'].includes(file.type)){alert('Select PDF, JPG or PNG up to 5 MB.');f.value='';return}
       a.href=URL.createObjectURL(file);a.textContent='Preview';
     }
   }
   if(f===field('Incident')){
     const info=incidents.find(i=>i.incident_name===f.value);
     if(info)for(const [key,v] of Object.entries({'Disaster date':info.start_date,'Disaster type':info.disaster_type,'Location details':info.location,'Previous reference':info.previous_ref}))if(v)field(key).value=v;
   }
   update();
 };
 function update(){
   const show=(keys,on)=>keys.forEach(k=>{field(k).closest('label').hidden=!on;field(k).disabled=!on});
   show(['Monthly rent','Rental start','Current rental expenses','Estimated duration'],val('Paying rent')==='Yes');
   show(['Evacuation center'],val('Living arrangement').includes('Evacuation'));
   show(['Assessing Office','Assessment Date','Assessment Reference Number','Official Damage Classification','Available Assessment Report'],val('Previously assessed')==='Yes');
   show(['Agency','Assistance type','Amount received','Received date','Prior purpose','Reference','Assistance status'],val('Previous shelter support')==='Yes');
   show(['Representative name','Representative relationship','Representative contact','Representative address','Reason for representation'],val('Representative required')==='Yes'||val('Personally claiming')==='No'||val('Application').startsWith('Authorized'));
   show(['Requested amount'],!field('Amount subject to assessment').checked);
   show(['Other purpose'],all('[name="answers[Purposes][]"]:checked').some(c=>c.value.startsWith('Others')));
   if(field('Same as permanent address').checked)for(const k of ['Purok','Barangay','Municipality','Province','Permanent address'])field(k==='Permanent address'?'Street':'Property '+k.toLowerCase()).value=val(k);
   const members=all('[data-rows=members] tbody tr');
   const counts={Members:members.length,Affected:0,Displaced:0,Adults:0,Children:0,Infants:0,Seniors:0,PWD:0,Dependent:0,Earner:0};
   for(const r of members){
     const n=age(val('Birthdate',r));q('.computed',r).textContent=n;
     if(n!==''){counts[n>=18?'Adults':'Children']++;if(n<1)counts.Infants++;if(n>=60)counts.Seniors++}
     for(const k of ['Affected','Displaced','PWD','Dependent','Earner'])if(field(k,r).checked)counts[k]++;
   }
   q('output',q('[data-rows=members]').closest('.wide')).textContent=Object.entries(counts).map(pair=>pair.join(' ')).join(' · ');
   const rows=all('[data-rows=expenses] tbody tr');
   let total=0n,covered=0n,known=rows.length&&!field('Estimates subject to assessment').checked;
   for(const r of rows){
     const a=cents(val('Estimated',r)),b=cents(val('Covered',r));
     if(a===null||b===null||b>a)known=false;
     else {total+=a;covered+=b}
     q('.computed',r).textContent=a===null||b===null?'Unknown':b>a?'Check coverage':php(a-b);
   }
   const funds=cents(val('Personal funds')),support=cents(val('Expected family support'));
   const need=known&&funds!==null&&support!==null?total-covered-funds-support:null;
   const date=val('Displacement date');
   q('#financial').textContent='Age '+(age(val('Date of birth'))||'—')+(date?' · Days displaced '+Math.max(0,Math.floor((Date.now()-Date.parse(date+'T00:00'))/86400000)):'')+
     (known?' · Expenses '+php(total)+' · Covered '+php(covered)+' · Remaining '+php(total-covered):'')+
     ' · Need '+php(need!==null&&need<0n?0n:need)+' · Requested '+php(field('Requested amount').disabled?null:cents(val('Requested amount')));
 }
 function go(i){
   jump.selectedIndex=i;steps.forEach((s,j)=>s.hidden=i!==j);q('progress').value=i+1;
   q('#prev').disabled=!i;q('#next').hidden=i===steps.length-1;q('#send').hidden=!q('#next').hidden;
   if(q('#next').hidden)q('#summary').textContent=[...new FormData(form)].filter(([k,v])=>/^(answers|proofs)/.test(k)&&(v instanceof File?v.name:v)).map(([k,v])=>k.replace(/^(answers|proofs)\[/,'').replaceAll('][',' · ').replaceAll(']','')+' — '+(v instanceof File?v.name:v)).join('\n');
 }
 jump.onchange=()=>go(jump.selectedIndex);
 q('#prev').onclick=()=>go(jump.selectedIndex-1);
 q('#next').onclick=()=>go(jump.selectedIndex+1);
 form.oninput=update;
 form.addEventListener('invalid',e=>go(steps.indexOf(e.target.closest('.step'))),true);
 form.onsubmit=e=>{if(e.submitter!==q('[value=draft]')&&(q('#send').hidden||all('[name="agree[]"]:checked').length!==5||!confirm('Submit this application for MSWD review?'))){e.preventDefault();go(steps.length-1)}};
 update();go(0);
})();
