(() => {
  const root = document.querySelector('main.ad');
  if (!root) return;
  const all = (selector, parent=root) => Array.from(parent.querySelectorAll(selector));
  all('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!confirm('Confirm this action and save it to the activity history?')) event.preventDefault();
  }));
  all('input[type=file]').forEach(input => {
    const box = input.closest('div'), link = box.querySelector('a');
    input.onchange = () => {
      const file = input.files[0];
      if (link.href) URL.revokeObjectURL(link.href);
      link.hidden = true;
      if (!file) return;
      if (file.size > 5242880 || !['image/png','image/jpeg','application/pdf'].includes(file.type)) {
        input.value = ''; alert('Use a PDF, PNG or JPEG up to 5 MB.'); return;
      }
      link.href = URL.createObjectURL(file); link.hidden = false;
    };
    box.querySelector('[data-remove]').onclick = () => {input.value = ''; input.onchange();};
  });
  const tabs = all('[data-pane]');
  if (tabs.length) {
    const nav = root.querySelector('.ad-tabs');
    tabs.forEach((pane,i) => {
      const btn = document.createElement('button');
      btn.type = 'button'; btn.textContent = pane.dataset.pane;
      btn.onclick = () => {
        tabs.forEach(p => p.hidden = p !== pane);
        all('button',nav).forEach(b => b.setAttribute('aria-pressed',String(b===btn)));
      };
      nav.append(btn);
      pane.hidden = i !== 0;
    });
    nav.firstChild.click();
  }
  root.querySelector('#ad-export')?.addEventListener('click',()=>{
    const csv=all('#ad-report tr').map(row=>Array.from(row.cells).map(cell=>{
      const value=cell.textContent.replace(/^[=+@-]/,"'$&");
      return '"'+value.replace(/"/g,'""')+'"';
    }).join(',')).join('\r\n');
    const a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob(['\ufeff'+csv],{type:'text/csv;charset=utf-8'}));
    a.download='assistive-devices.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);
  });
  const form = root.querySelector('#ad-wizard');
  if (!form) return;
  const steps = all('[data-step]'), prev=form.querySelector('[data-prev]'), next=form.querySelector('[data-next]');
  const submit=form.querySelector('[value="Submit"]'), message=form.querySelector('#ad-message');
  let index=0;
  function update() {
    all('[data-device]').forEach(input => {
      const panel=input.closest('article').querySelector('fieldset');
      panel.hidden=panel.disabled=!input.checked;
    });
    const dob=form.querySelector('input[name$="[Date of Birth]"]').value;
    const now=new Date(), birth=new Date(dob+'T00:00:00');
    const age=now.getFullYear()-birth.getFullYear()-Number(now.getMonth()<birth.getMonth() ||
      (now.getMonth()===birth.getMonth() && now.getDate()<birth.getDate()));
    form.querySelector('#ad-age').textContent=age>=0?'Age today · '+age:'Date of birth needs verification';
    const showAfter = (step,key,limit,condition) => {
      const labels=all('label[data-label]',steps[step]);
      const at=labels.findIndex(l=>l.dataset.label===key);
      if(at<0) return;
      const show=condition(labels[at].querySelector('select').value);
      labels.slice(at+1,at+1+limit).forEach(l=>{
        l.hidden=!show; l.querySelector('input,select,textarea').disabled=!show;
      });
    };
    const yes=v=>v==='Yes';
    showAfter(1,'Registered PWD',3,yes);
    showAfter(2,'Completed by',7,v=>v && !['Senior Citizen Personally','MSWD Officer-Assisted Application'].includes(v));
    showAfter(5,'Consulted professional',6,yes);
    showAfter(6,'Using a device',7,yes);
    showAfter(8,'Representative needed',4,yes);
    all('label[data-label]',steps[2]).forEach(l=>{
      if(['Representative Full Name','Relationship to Senior Citizen','Contact Number','Reason for Representation'].includes(l.dataset.label))
        l.querySelector('input,select').required=!l.hidden;
    });
    const receiver=steps[8].querySelector('[data-label="Representative Full Name"] input');
    receiver.required=!receiver.disabled;
  }
  function summary(){
    const box=form.querySelector('#ad-summary');
    box.replaceChildren();
    steps.slice(0,-1).forEach((step,i)=>{
      const edit=document.createElement('button');
      edit.type='button'; edit.textContent='Edit · '+step.querySelector('h2').textContent;
      edit.onclick=()=>go(i); box.append(edit);
      all('input,select,textarea',step).filter(el=>!el.matches(':disabled') && el.value && (el.type!=='checkbox'||el.checked)).forEach(el=>{
        const row=document.createElement('p');
        row.textContent=el.closest('label').firstChild.textContent.trim()+' '+(el.type==='file'?el.files[0].name:el.type==='checkbox'?el.closest('label').textContent.trim():el.value);
        box.append(row);
      });
    });
  }
  function go(i,focus=true){
    index=i; message.textContent='';
    steps.forEach((step,j)=>step.hidden=i!==j);
    prev.hidden=!i; next.hidden=i===steps.length-1; submit.hidden=!next.hidden;
    form.querySelector('progress').value=i+1;
    if(next.hidden) summary();
    if(focus) steps[i].querySelector('h2').focus();
  }
  function valid(){
    const bad=steps[index].querySelector(':invalid:not(fieldset)');
    if(bad){bad.reportValidity();message.textContent='Check the highlighted field.';return false;}
    if(index===4 && !form.querySelector('[data-device]:checked')){
      message.textContent='Select at least one device or assessment.';return false;
    }
    return true;
  }
  form.onchange=update;
  prev.onclick=()=>go(index-1);
  next.onclick=()=>{if(valid())go(index+1);};
  form.onsubmit=event=>{
    if(event.submitter?.value==='Draft') return;
    if(!next.hidden || !valid() || !confirm('Submit this application to MSWD?')) event.preventDefault();
  };
  update();go(0,false);
})();
