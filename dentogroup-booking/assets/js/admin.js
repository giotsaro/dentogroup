/**
 * DentoGroup Booking — Admin Dashboard JS v2
 */
(function(){
'use strict';

// Support both Pretty Permalinks (/wp-json/dcb/v1/) and Plain (?rest_route=/dcb/v1/)
const API_RAW = window.dgbData?.apiBase || '/wp-json/dcb/v1/';
// Detect plain permalink mode (URL contains rest_route=)
const API_PLAIN = API_RAW.indexOf('rest_route') !== -1;
const API = API_RAW;

// Build API URL correctly for both permalink modes
function apiUrl(path){
  if(!API_PLAIN) return API + path;
  // In plain mode: rest_route=/dcb/v1/ is base, params go with &
  // path might be: 'bookings?view=upcoming&search=...'
  var parts = path.split('?');
  var endpoint = parts[0];  // e.g. 'bookings'
  var qs       = parts[1] || '';  // e.g. 'view=upcoming&search=...'
  // Base already has rest_route=/dcb/v1/
  var base = API + endpoint;
  return qs ? base + '&' + qs : base;
}
const NONCE  = window.dgbData?.nonce      || '';
const SL     = window.dgbData?.statusLabels || {};
const STR    = window.dgbData?.strings    || {};
const SVCS   = window.dgbData?.services   || [];
const DOCS   = window.dgbData?.doctors    || [];
const WA     = window.dgbData?.waMode     || 'off';
const EXPORT_URL = window.dgbData?.exportPageUrl || '#';
const TIMES  = ['09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30',
                '13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30',
                '17:00','17:30','18:00','18:30','19:00'];
const DAYS   = ['კვი','ორშ','სამ','ოთხ','ხუთ','პარ','შაბ'];
const MONTHS = ['იანვარი','თებერვალი','მარტი','აპრილი','მაისი','ივნისი',
                'ივლისი','აგვისტო','სექტემბერი','ოქტომბერი','ნოემბერი','დეკემბერი'];
const SC = {confirmed:'dgb-s-confirmed',pending:'dgb-s-pending',cancelled:'dgb-s-cancelled',done:'dgb-s-done'};
const CC = {confirmed:'#e6f1fb|#0c447c|#1a6fa8',pending:'#fefce8|#854f0b|#d97706',
            cancelled:'#fee2e2|#7f1d1d|#dc2626',done:'#dcfce7|#166534|#2aab7e'};

function fmtDate(d){
  if(!d) return '';
  const p=d.split('-');
  if(p.length!==3) return d;
  return `${p[2]}.${p[1]}.${p[0]}`;
}

function getDayKey(dateStr){
  const parts = String(dateStr||'').split('-').map(Number);
  if(parts.length!==3) return '';
  const d = new Date(parts[0], parts[1]-1, parts[2]);
  return ['sunday','monday','tuesday','wednesday','thursday','friday','saturday'][d.getDay()]||'';
}

function buildTimeSlots(open, close, duration=60){
  const [oh,om] = String(open||'').split(':').map(Number);
  const [ch,cm] = String(close||'').split(':').map(Number);
  if(isNaN(oh)||isNaN(om)||isNaN(ch)||isNaN(cm)) return [];
  const start = oh * 60 + om;
  const end = ch * 60 + cm;
  const last = end - duration;
  if(last < start) return [];
  const slots = [];
  for(let m = start; m <= last; m += 30){
    const hh = Math.floor(m/60);
    const mm = m % 60;
    slots.push(`${String(hh).padStart(2,'0')}:${String(mm).padStart(2,'0')}`);
  }
  return slots;
}

function getTimesForDate(dateStr){
  if(state.workingHours === null){
    return TIMES;
  }
  if(state.workingHours && typeof state.workingHours === 'object' && Object.keys(state.workingHours).length){
    const day = getDayKey(dateStr);
    const cfg = state.workingHours[day];
    if(cfg){
      if(cfg.enabled){
        return buildTimeSlots(cfg.open, cfg.close);
      }
      return [];
    }
  }
  return TIMES;
}

function timeOptions(dateStr, selectedTime){
  const times = getTimesForDate(dateStr);
  return times.map(t => `<option value="${t}"${t===selectedTime?' selected':''}>${t}</option>`).join('');
}

let state = {
  view:'list', bookings:[], stats:{}, search:'', isReadOnly:false,
  filterStatus:'', filterDate:'', calMonth:new Date(),
  isHistory:false, loading:false, modal:null, waModal:null,
  workingHours:null, autoRefreshInterval:null,
};

// ── API ───────────────────────────────────────────────────────────────────────
async function api(path, opts={}){
  const r = await fetch(apiUrl(path),{
    headers:{'Content-Type':'application/json','X-WP-Nonce':NONCE,...(opts.headers||{})},
    credentials:'same-origin',...opts,
  });
  if(!r.ok) throw new Error(await r.text());
  return r.json();
}

async function load(){
  state.loading=true; render();
  try{
    const args=new URLSearchParams();
    args.set('view', state.isHistory?'history':'upcoming');
    if(state.search)       args.set('search',state.search);
    if(state.filterStatus) args.set('status',state.filterStatus);
    if(state.filterDate)   args.set('date',state.filterDate);
    // URLSearchParams → e.g. 'view=upcoming&search=foo'
    const qStr = args.toString(); // no leading '?'
    const promises = [api('bookings?'+qStr), api('stats')];
    if(state.workingHours === null) promises.push(api('working-hours'));
    const results = await Promise.all(promises);
    state.bookings = results[0].data||[];
    state.stats = results[1];
    if(state.workingHours === null) state.workingHours = results[2] || {};
  } catch(e) {
    console.error('[DGB] Load error:', e.message);
    // Show error instead of infinite spinner
    state.bookings=[];
    const app=document.getElementById('dgb-app');
    const content=app ? app.querySelector('.dgb-content') : null;
    if(content) content.innerHTML = '<div class="dgb-empty" style="color:#dc2626">⚠ REST API შეცდომა: '+e.message+'<br><small>Permalinks → Save Changes ცადეთ</small></div>';
  } finally {
    state.loading=false;
    render();
    // Auto-refresh every 30 seconds if no modal is open
    if(state.autoRefreshInterval) clearInterval(state.autoRefreshInterval);
    state.autoRefreshInterval = setInterval(() => {
      if(!state.modal && !state.waModal && !state.loading) load();
    }, 30000);
  }
}

// ── Render ────────────────────────────────────────────────────────────────────
function render(){
  const app=document.getElementById('dgb-app');
  if(!app) return;
  const st=state.stats;
  const isH=state.isHistory;

  app.innerHTML=`
    <div class="dgb-layout">
      <div class="dgb-sidebar">
        <div class="dgb-stats-grid">
          ${sc(st.upcoming||0,'მიმდინარე')} ${sc(st.today||0,'დღეს')}
          ${sc(st.pending||0,'მოლოდინში')} ${sc(st.history||0,'ისტორია')}
        </div>
        ${miniCal()}
        <div class="dgb-filter-box">
          <select id="dgb-sf" class="dgb-select">
            <option value="">ყველა სტატუსი</option>
            ${Object.entries(SL).map(([k,v])=>`<option value="${k}"${state.filterStatus===k?' selected':''}>${v}</option>`).join('')}
          </select>
        </div>

      </div>
      <div class="dgb-main">
        <div class="dgb-toolbar">
          <div class="dgb-tl">
            <button class="dgb-view-tab${!isH?' dgb-vt--active':''}" data-history="0">📅 მიმდინარე</button>
            <button class="dgb-view-tab${isH?' dgb-vt--active':''}"  data-history="1">🗂 ისტორია</button>
          </div>
          <div class="dgb-tr">
            <input id="dgb-srch" class="dgb-search" placeholder="ძებნა..." value="${esc(state.search)}">
            ${state.filterDate?`<button id="dgb-clr-date" class="dgb-chip-btn">📅 ${fmtDate(state.filterDate)} ✕</button>`:''}
            <button id="dgb-add" class="dgb-add-btn">+ ახალი</button>
          </div>
        </div>
        <div class="dgb-view-tabs">
          ${['list','week','month'].map(v=>`<button class="dgb-tab${state.view===v?' dgb-tab--active':''}" data-view="${v}">${{list:'📋 სია',week:'📅 კვირა',month:'🗓 თვე'}[v]}</button>`).join('')}
        </div>
        <div class="dgb-content">
          ${state.loading?'<div class="dgb-load-msg">იტვირთება...</div>':renderContent()}
        </div>
      </div>
    </div>
    ${state.modal?renderModal():''}
    ${state.waModal?renderWaModal():''}
  `;
  attachEvents();
}

function sc(n,l){return `<div class="dgb-stat"><div class="dgb-sn">${n}</div><div class="dgb-sl">${l}</div></div>`;}

function miniCal(){
  const m=state.calMonth,y=m.getFullYear(),mo=m.getMonth();
  const first=new Date(y,mo,1),today=new Date().toISOString().slice(0,10);
  const hasDates=new Set(state.bookings.map(b=>b.date));
  let d='';
  for(let i=0;i<first.getDay();i++) d+='<div></div>';
  for(let i=1;i<=new Date(y,mo+1,0).getDate();i++){
    const ds=`${y}-${String(mo+1).padStart(2,'0')}-${String(i).padStart(2,'0')}`;
    let c='dgb-cd';
    if(ds===today) c+=' dgb-cd--today';
    else if(ds===state.filterDate) c+=' dgb-cd--sel';
    if(hasDates.has(ds)) c+=' dgb-cd--dot';
    d+=`<div class="${c}" data-date="${ds}">${i}</div>`;
  }
  return `<div class="dgb-mini-cal">
    <div class="dgb-cn"><button id="dgb-pm">‹</button><span>${MONTHS[mo]} ${y}</span><button id="dgb-nm">›</button></div>
    <div class="dgb-dh">${DAYS.map(x=>`<span>${x}</span>`).join('')}</div>
    <div class="dgb-cdays">${d}</div>
  </div>`;
}

function renderContent(){
  if(state.view==='list')  return renderList();
  if(state.view==='week')  return renderWeek();
  if(state.view==='month') return renderMonth();
  return renderList();
}

function renderList(){
  const b=state.bookings;
  if(!b.length) return '<div class="dgb-empty">ჩაწერა ვერ მოიძებნა</div>';
  let lastDate = null;
  return `<div class="dgb-tbl-wrap"><table class="dgb-tbl">
    <thead><tr><th>პაციენტი</th><th>თარიღი/დრო</th><th>სერვისი</th><th>ექიმი</th><th>სტატუსი</th><th>მოქმედება</th></tr></thead>
    <tbody>${b.map(bk=>{
      let divider = '';
      if(bk.date !== lastDate){
        lastDate = bk.date;
        divider = `<tr class="dgb-date-divider"><td colspan="6"><span>${fmtDate(bk.date)}</span></td></tr>`;
      }
      return divider+`<tr>
      <td><strong>${esc(bk.patient_name)}</strong><br><small>${esc(bk.phone)}</small>${bk.email?`<br><small style="color:#888">${esc(bk.email)}</small>`:''}</td>
      <td>${fmtDate(bk.date)}<br><span class="dgb-time">${esc(bk.time)}</span></td>
      <td><span title="${esc(bk.service)}">${esc((bk.service||'').substring(0,22))}${(bk.service||'').length>22?'…':''}</span></td>
      <td><small>${esc((bk.doctor||'').split(' ').slice(0,2).join(' '))}</small></td>
      <td>
        ${state.isReadOnly
          ? `<span class="dgb-status ${SC[bk.status]||''}">${SL[bk.status]||bk.status}</span>`
          : `<select class="dgb-status-sel ${SC[bk.status]||''}" data-id="${bk.id}" data-cur="${bk.status}">
              ${Object.entries(SL).map(([k,v])=>`<option value="${k}"${k===bk.status?' selected':''}>${v}</option>`).join('')}
             </select>`
        }
      </td>
      <td>
        <div class="dgb-acts">
          <button class="dgb-act" data-act="edit" data-id="${bk.id}" title="${state.isReadOnly?'ნახვა':'რედაქტირება'}">${state.isReadOnly?'👁':'✏️'}</button>
          ${!state.isReadOnly && WA!=='off'?`<button class="dgb-act dgb-act--wa" data-act="wa" data-id="${bk.id}" title="WhatsApp">📱</button>`:''}
          ${!state.isReadOnly?`<button class="dgb-act dgb-act--del" data-act="del" data-id="${bk.id}" title="წაშლა">🗑</button>`:''}
        </div>
      </td>
    </tr>`;}).join('')}</tbody>
  </table></div>`;
}

function renderWeek(){
  const now=new Date(); now.setHours(0,0,0,0);
  const ws=new Date(now); ws.setDate(now.getDate()-now.getDay());
  const days=Array.from({length:7},(_,i)=>{const d=new Date(ws);d.setDate(d.getDate()+i);return d;});
  const today=new Date().toISOString().slice(0,10);
  const bmap={};
  state.bookings.forEach(b=>{const k=`${b.date}_${b.time.slice(0,2)}:00`;(bmap[k]=bmap[k]||[]).push(b);});
  const hrs=['09','10','11','12','13','14','15','16','17','18','19'];
  let hdr=`<div class="dgb-wt"></div>`;
  days.forEach(d=>{const ds=d.toISOString().slice(0,10);hdr+=`<div class="dgb-wh${ds===today?' dgb-wh--t':''}">${DAYS[d.getDay()]}<br><strong>${d.getDate()}</strong></div>`;});
  let rows='';
  hrs.forEach(h=>{
    rows+=`<div class="dgb-wt">${h}:00</div>`;
    days.forEach(d=>{
      const ds=d.toISOString().slice(0,10),k=`${ds}_${h}:00`;
      const bks=bmap[k]||[];
      const chips=bks.map(b=>{const[bg,tc,br]=(CC[b.status]||'#e6f1fb|#0c447c|#1a6fa8').split('|');
        return `<div class="dgb-chip" style="background:${bg};color:${tc};border-left:2px solid ${br}" data-act="edit" data-id="${b.id}">${esc(b.patient_name.split(' ')[0])}</div>`;
      }).join('');
      rows+=`<div class="dgb-wc" data-date="${ds}" data-time="${h}:00">${chips}</div>`;
    });
  });
  return `<div class="dgb-wk">${hdr}${rows}</div>`;
}

function renderMonth(){
  const m=state.calMonth,y=m.getFullYear(),mo=m.getMonth();
  const first=new Date(y,mo,1),last=new Date(y,mo+1,0);
  const today=new Date().toISOString().slice(0,10);
  const bbd={};
  state.bookings.forEach(b=>(bbd[b.date]=bbd[b.date]||[]).push(b));
  let cells='';
  for(let i=0;i<first.getDay();i++) cells+='<div class="dgb-mc dgb-mc--e"></div>';
  for(let d=1;d<=last.getDate();d++){
    const ds=`${y}-${String(mo+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const bks=bbd[ds]||[];
    cells+=`<div class="dgb-mc${ds===today?' dgb-mc--t':''}" data-date="${ds}">
      <span class="dgb-md">${d}</span>
      ${bks.slice(0,3).map(b=>`<div class="dgb-mch" data-act="edit" data-id="${b.id}">${esc(b.patient_name.split(' ')[0])} ${esc(b.time)}</div>`).join('')}
      ${bks.length>3?`<div class="dgb-mmore">+${bks.length-3}</div>`:''}
    </div>`;
  }
  return `<div class="dgb-mh">${DAYS.map(d=>`<div>${d}</div>`).join('')}</div><div class="dgb-mg">${cells}</div>`;
}

function renderModal(){
  const {mode,data:f}=state.modal;
  const isEdit=mode==='edit';
  const tom=new Date(); tom.setDate(tom.getDate()+1);
  const selectedDate = f.date || tom.toISOString().slice(0,10);
  const selectedTime = f.time || getTimesForDate(selectedDate)[0] || '10:00';
  return `<div class="dgb-mbg"><div class="dgb-modal">
    <div class="dgb-mhdr"><span>${isEdit?'ჩაწერის რედაქტირება':'ახალი ჩაწერა'}</span><button id="dgb-mc">✕</button></div>
    <div class="dgb-mgrid">
      <div class="dgb-fg dgb-ff"><label>სახელი და გვარი *</label><input id="f-name" value="${esc(f.patient_name||'')}"></div>
      <div class="dgb-fg"><label>ტელეფონი *</label><input id="f-phone" value="${esc(f.phone||'')}"></div>
      <div class="dgb-fg"><label>ელ-ფოსტა</label><input id="f-email" type="email" value="${esc(f.email||'')}"></div>
      <div class="dgb-fg"><label>სერვისი</label><select id="f-svc">${SVCS.map(s=>`<option${s===f.service?' selected':''}>${esc(s)}</option>`).join('')}</select></div>
      <div class="dgb-fg"><label>ექიმი</label><select id="f-doc">${DOCS.map(d=>`<option${d===f.doctor?' selected':''}>${esc(d)}</option>`).join('')}</select></div>
      <div class="dgb-fg"><label>თარიღი</label><input id="f-date" type="date" value="${esc(selectedDate)}"></div>
      <div class="dgb-fg"><label>დრო</label><select id="f-time">${timeOptions(selectedDate, selectedTime)}</select></div>
      <div class="dgb-fg dgb-ff"><label>სტატუსი</label>
        <select id="f-status">${Object.entries(SL).map(([k,v])=>`<option value="${k}"${k===f.status?' selected':''}>${v}</option>`).join('')}</select>
      </div>
      <div class="dgb-fg dgb-ff"><label>შენიშვნა</label><textarea id="f-note" rows="2">${esc(f.note||'')}</textarea></div>
    </div>
    <div class="dgb-mft">
      <button id="dgb-mcancel">გაუქმება</button>
      <button id="dgb-msave" class="dgb-btn-p">${isEdit?'შენახვა':'დამატება'}</button>
    </div>
  </div></div>`;
}

function renderWaModal(){
  const b=state.bookings.find(x=>String(x.id)===String(state.waModal));
  if(!b) return '';
  return `<div class="dgb-mbg"><div class="dgb-modal">
    <div class="dgb-mhdr"><span>📱 WhatsApp — ${esc(b.patient_name)}</span><button id="dgb-wc">✕</button></div>
    <p style="font-size:13px;color:#555;margin-bottom:16px">WhatsApp-ში პაციენტის ნომერზე გაიხსნება მზა შეტყობინებით.</p>
    <div style="display:flex;flex-direction:column;gap:8px">
      <button class="dgb-wa-btn" data-id="${b.id}" data-type="confirmed">✅ დადასტურების შეტყობინება</button>
      <button class="dgb-wa-btn" data-id="${b.id}" data-type="reminder">⏰ შეხსენება</button>
    </div>
    <div class="dgb-mft"><button id="dgb-wclose">დახურვა</button></div>
  </div></div>`;
}

// ── Events ────────────────────────────────────────────────────────────────────
function attachEvents(){
  const app=document.getElementById('dgb-app');
  if(!app) return;

  app.querySelectorAll('.dgb-view-tab').forEach(btn=>{
    btn.addEventListener('click',()=>{state.isHistory=btn.dataset.history==='1';state.filterDate='';load();});
  });
  app.querySelectorAll('.dgb-tab').forEach(btn=>{
    btn.addEventListener('click',()=>{state.view=btn.dataset.view;render();});
  });
  const srch=app.querySelector('#dgb-srch');
  if(srch){let t;srch.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>{state.search=srch.value;load();},300);});}
  const sf=app.querySelector('#dgb-sf');
  if(sf) sf.addEventListener('change',()=>{state.filterStatus=sf.value;load();});
  app.querySelector('#dgb-clr-date')?.addEventListener('click',()=>{state.filterDate='';load();});
  app.querySelector('#dgb-pm')?.addEventListener('click',()=>{state.calMonth.setMonth(state.calMonth.getMonth()-1);render();});
  app.querySelector('#dgb-nm')?.addEventListener('click',()=>{state.calMonth.setMonth(state.calMonth.getMonth()+1);render();});
  app.querySelectorAll('.dgb-cd[data-date]').forEach(el=>{
    el.addEventListener('click',()=>{state.filterDate=el.dataset.date===state.filterDate?'':el.dataset.date;state.view='list';load();});
  });
  app.querySelector('#dgb-add')?.addEventListener('click',()=>{state.modal={mode:'add',data:{status:'confirmed'}};render();});
  app.querySelectorAll('.dgb-wc,.dgb-mc').forEach(el=>{
    el.addEventListener('click',e=>{
      if(e.target.closest('[data-act]')) return;
      state.modal={mode:'add',data:{date:el.dataset.date,time:el.dataset.time||'10:00',status:'confirmed'}};render();
    });
  });
  app.querySelectorAll('[data-act]').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.stopPropagation();
      const {act,id}=btn.dataset;
      if(act==='edit') openEdit(id);
      if(act==='del')  deleteBk(id);
      if(act==='wa')   openWa(id);
    });
  });
  app.querySelectorAll('.dgb-status-sel').forEach(sel=>{
    sel.addEventListener('change',async function(){
      const id=this.dataset.id,status=this.value,cur=this.dataset.cur;
      if(status===cur) return;
      const msg=status==='confirmed'?(STR.confirmStatus||'სტატუსი შეიცვლება და შეტყობინება გაიგზავნება. გაგრძელება?'):'სტატუსი შეიცვლება?';
      if(!confirm(msg)){this.value=cur;return;}
      try{await api(`bookings/${id}/status`,{method:'PUT',body:JSON.stringify({status})});await load();}
      catch(e){alert(STR.error||'შეცდომა');this.value=cur;}
    });
  });
  app.querySelector('#dgb-mc')?.addEventListener('click',()=>{state.modal=null;render();});
  app.querySelector('#dgb-mcancel')?.addEventListener('click',()=>{state.modal=null;render();});
  app.querySelector('#dgb-msave')?.addEventListener('click',saveBk);
  app.querySelector('#f-date')?.addEventListener('change',()=>{
    const date = app.querySelector('#f-date')?.value || '';
    const times = getTimesForDate(date);
    const selected = times[0] || '';
    const timeSelect = app.querySelector('#f-time');
    if(timeSelect){
      timeSelect.innerHTML = timeOptions(date, selected);
      timeSelect.value = selected;
    }
  });
  app.querySelector('#dgb-wc')?.addEventListener('click',()=>{state.waModal=null;render();});
  app.querySelector('#dgb-wclose')?.addEventListener('click',()=>{state.waModal=null;render();});
  app.querySelectorAll('.dgb-wa-btn').forEach(btn=>{
    btn.addEventListener('click',async function(){
      const id=this.dataset.id,type=this.dataset.type;
      try{const r=await api(`wa-url/${id}?type=${type}`);if(r.url)window.open(r.url,'_blank');state.waModal=null;render();}
      catch(e){alert(STR.error);}
    });
  });
  app.querySelectorAll('.dgb-mbg').forEach(bg=>{
    bg.addEventListener('click',e=>{if(e.target===bg){state.modal=null;state.waModal=null;render();}});
  });
}

function openEdit(id){const b=state.bookings.find(x=>String(x.id)===String(id));if(b){state.modal={mode:'edit',data:{...b}};render();}}
function openWa(id){state.waModal=id;render();}
async function deleteBk(id){
  if(!confirm(STR.confirmDelete||'ნამდვილად გსურთ წაშლა?')) return;
  await api(`bookings/${id}`,{method:'DELETE'});await load();
}
async function saveBk(){
  const app=document.getElementById('dgb-app');
  const name=app.querySelector('#f-name')?.value.trim();
  const phone=app.querySelector('#f-phone')?.value.trim();
  if(!name||!phone){alert('სახელი და ტელეფონი სავალდებულოა');return;}
  const data={
    patient_name:name,phone,
    email:  app.querySelector('#f-email')?.value.trim()||'',
    service:app.querySelector('#f-svc')?.value||'',
    doctor: app.querySelector('#f-doc')?.value||'',
    date:   app.querySelector('#f-date')?.value||'',
    time:   app.querySelector('#f-time')?.value||'',
    status: app.querySelector('#f-status')?.value||'confirmed',
    note:   app.querySelector('#f-note')?.value||'',
  };
  const btn=app.querySelector('#dgb-msave');
  if(btn){btn.disabled=true;btn.textContent='...';}
  try{
    if(state.modal.mode==='edit'){
      const id=state.modal.data.id;
      if(data.status!==state.modal.data.status&&data.status==='confirmed'){
        await api(`bookings/${id}`,{method:'PUT',body:JSON.stringify(data)});
        await api(`bookings/${id}/status`,{method:'PUT',body:JSON.stringify({status:'confirmed'})});
      } else {
        await api(`bookings/${id}`,{method:'PUT',body:JSON.stringify(data)});
      }
    } else {
      await api('bookings',{method:'POST',body:JSON.stringify(data)});
    }
    state.modal=null; await load();
  }catch(e){
    alert(STR.error||'შეცდომა');
    if(btn){btn.disabled=false;btn.textContent=state.modal?.mode==='edit'?'შენახვა':'დამატება';}
  }
}

function esc(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}

// ── Email Template Editor (Settings page) ───────────────────────────────────
function initTemplateEditor(){
  var langSel  = document.getElementById('dgb-tpl-lang');
  var typeSel  = document.getElementById('dgb-tpl-type');
  var loadBtn  = document.getElementById('dgb-tpl-load');
  var saveBtn  = document.getElementById('dgb-tpl-save');
  var resetBtn = document.getElementById('dgb-tpl-reset');
  var subj     = document.getElementById('dgb-tpl-subject');
  var body     = document.getElementById('dgb-tpl-body');
  var msgEl    = document.getElementById('dgb-tpl-msg');
  var statusEl = document.getElementById('dgb-tpl-status');
  if(!langSel || !typeSel || !subj || !body) return;

  function showMsg(txt, ok){
    if(!msgEl) return;
    msgEl.textContent = txt;
    msgEl.style.color = ok ? '#166534' : '#dc2626';
    setTimeout(function(){ msgEl.textContent = ''; }, 3000);
  }

  // Build URL safe for both pretty and plain permalinks
  function tplUrl(method, lang, type){
    if(method === 'GET' || method === 'DELETE'){
      // params as query string
      return apiUrl('email-template?lang='+lang+'&type='+type);
    }
    return apiUrl('email-template');
  }

  async function loadTpl(){
    var lang = langSel.value, type = typeSel.value;
    if(statusEl) statusEl.textContent = 'იტვირთება...';
    subj.value = ''; body.value = '';
    try{
      var r = await fetch(tplUrl('GET', lang, type), {
        headers:{'X-WP-Nonce': NONCE, 'Content-Type':'application/json'},
        credentials:'same-origin',
      });
      var d = await r.json();
      subj.value = d.subject || '';
      body.value = d.body    || '';
      if(statusEl) statusEl.textContent = d.is_default ? '(default)' : '(შეცვლილია)';
    }catch(e){
      if(statusEl) statusEl.textContent = '⚠ ჩატვირთვა ვერ მოხდა';
    }
  }

  // Auto-load on page open (default: ka, confirmed)
  loadTpl();

  // Reload when lang or type changes
  langSel.addEventListener('change', loadTpl);
  typeSel.addEventListener('change', loadTpl);
  loadBtn && loadBtn.addEventListener('click', loadTpl);

  // Save
  saveBtn && saveBtn.addEventListener('click', async function(){
    var lang = langSel.value, type = typeSel.value;
    saveBtn.disabled = true; saveBtn.textContent = '...';
    try{
      var r = await fetch(tplUrl('POST', lang, type), {
        method:'POST',
        headers:{'Content-Type':'application/json','X-WP-Nonce':NONCE},
        credentials:'same-origin',
        body: JSON.stringify({lang:lang, type:type, subject:subj.value, body:body.value}),
      });
      var d = await r.json();
      showMsg(d.success ? '✅ შენახულია!' : '❌ შეცდომა', d.success);
      if(statusEl) statusEl.textContent = '(შეცვლილია)';
    }catch(e){ showMsg('❌ '+e.message, false); }
    saveBtn.disabled = false; saveBtn.textContent = '💾 შაბლონის შენახვა';
  });

  // Reset to default
  resetBtn && resetBtn.addEventListener('click', async function(){
    if(!confirm('Default ტექსტზე დაბრუნება? ცვლილებები წაიშლება.')) return;
    var lang = langSel.value, type = typeSel.value;
    resetBtn.disabled = true; resetBtn.textContent = '...';
    try{
      var r = await fetch(tplUrl('DELETE', lang, type), {
        method:'DELETE',
        headers:{'X-WP-Nonce':NONCE},
        credentials:'same-origin',
      });
      var d = await r.json();
      if(d.success){
        subj.value = d.subject || '';
        body.value = d.body    || '';
        showMsg('✅ Default-ზე დაბრუნდა!', true);
        if(statusEl) statusEl.textContent = '(default)';
      } else {
        showMsg('❌ შეცდომა', false);
      }
    }catch(e){ showMsg('❌ '+e.message, false); }
    resetBtn.disabled = false; resetBtn.textContent = '🔄 Default-ზე დაბრუნება';
  });
}

document.addEventListener('DOMContentLoaded',()=>{
  // Always init template editor (settings page has no #dgb-app)
  initTemplateEditor();

  const app=document.getElementById('dgb-app');
  if(!app) return;
  state.isHistory = app.dataset.view==='history';
  state.isReadOnly = app.dataset.readonly==='1';
  load();
});
})();
