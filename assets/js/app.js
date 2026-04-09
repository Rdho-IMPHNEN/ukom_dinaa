function appBasePath(){
  const p = window.location.pathname || '';
  const i = p.indexOf('/api/');
  if(i >= 0) return p.slice(0, i);
  const m = p.match(/^(.*)\/(admin|user)\//);
  if(m && m[1]) return m[1];
  return '';
}
function appUrl(path){
  const base = appBasePath().replace(/\/+$/, '');
  const clean = String(path || '').replace(/^\/+/, '');
  return `${base}/${clean}`;
}
function normalizeAppUrl(url){
  const u = String(url || '').trim();
  if(!u) return '';
  if(/^https?:\/\//i.test(u) || u.startsWith('data:') || u.startsWith('blob:')) return u;
  if(u.startsWith('/')) return appUrl(u.slice(1));
  return appUrl(u);
}
function ensureToastRoot(){ let r=document.querySelector('.toast-container'); if(!r){ r=document.createElement('div'); r.className='toast-container'; document.body.appendChild(r);} return r;}
function toast(msg,type,durationMs){ const r=ensureToastRoot(); const t=document.createElement('div'); t.className='toast'+(type?(' '+type):''); t.setAttribute('role','status'); t.textContent=msg; r.appendChild(t); const ms=durationMs!=null?durationMs:4000; setTimeout(()=>{ t.style.opacity='0'; t.style.transform='translateY(-8px)'; setTimeout(()=>t.remove(),250); },ms); }
const THEME_KEY='pk_theme'; function applyTheme(theme){ document.documentElement.setAttribute('data-theme',theme); try{localStorage.setItem(THEME_KEY,theme);}catch(e){} }
function initTheme(){ let t='dark'; try{ t=localStorage.getItem(THEME_KEY)||'dark'; }catch(e){} applyTheme(t);} 
function requireFields(form, fields){ for(const f of fields){ const el=form.querySelector(`[name="${f}"]`); if(!el||!el.value.trim()){ toast('Mohon lengkapi field: '+f,'bad'); el&&el.focus(); return false; } } return true; }
async function pollOverdue(){ try{ const res=await fetch(appUrl('api/check_overdue.php'),{credentials:'include'}); if(!res.ok) return; const d=await res.json(); if(d&&d.current_user_overdue){ if(window.Notification&&Notification.permission==='granted'){ new Notification('Pengingat Pengembalian',{ body:'Anda memiliki barang yang melewati tanggal kembali.'}); } } }catch(e){} }
if(window.Notification&&Notification.permission!=='granted'){ Notification.requestPermission(); }
setInterval(pollOverdue,60*60*1000);
document.addEventListener('DOMContentLoaded',()=>{ initTheme(); pollOverdue(); });

function previewImage(input, targetId){
  try{
    const f = input.files && input.files[0];
    if(!f) return;
    const url = URL.createObjectURL(f);
    const img = document.getElementById(targetId);
    if(img){ img.src = url; img.style.display='block'; }
  }catch(e){}
}

function ensureImageModal(){
  let m = document.getElementById('img-modal');
  if(!m){
    m = document.createElement('div');
    m.className='modal'; m.id='img-modal';
    m.innerHTML = '<div class="modal-content"><img id="img-modal-src" alt="preview"></div>';
    m.addEventListener('click', (e)=>{ if(e.target===m){ m.classList.remove('open'); } });
    document.body.appendChild(m);
  }
  return m;
}
function showImageModal(url){
  const m = ensureImageModal();
  const img = document.getElementById('img-modal-src');
  img.src = normalizeAppUrl(url); m.classList.add('open');
}

function ensureDetailModal(){
  let m = document.getElementById('detail-modal');
  if(!m){
    m = document.createElement('div');
    m.className='modal'; m.id='detail-modal';
    m.innerHTML = '<div class="modal-content" style="background:#fff;padding:16px;max-width:720px;width:92vw;box-shadow:0 20px 40px rgba(0,0,0,.35);display:flex;flex-direction:column;max-height:90vh">\
      <h3 id="detail-modal-title" style="margin:0 0 10px;flex:0 0 auto">Detail Peminjaman</h3>\
      <div id="detail-modal-body" class="modal-body" style="flex:1 1 auto;overflow:auto"></div>\
      <div class="modal-footer" style="flex:0 0 auto;margin-top:14px;text-align:right"><button class="btn secondary" type="button" onclick="document.getElementById(\'detail-modal\').classList.remove(\'open\')">Tutup</button></div>\
    </div>';
    m.addEventListener('click', (e)=>{ if(e.target===m){ m.classList.remove('open'); } });
    document.body.appendChild(m);
  }
  return m;
}
function showDetailModal(data){
  const m = ensureDetailModal();
  const body = document.getElementById('detail-modal-body');
  const titleEl = document.getElementById('detail-modal-title');
  const safe = (v)=> (v==null||v==='')? '': String(v);
  const beforeUrl = normalizeAppUrl(data && data.before ? data.before : '');
  const afterUrl = normalizeAppUrl(data && data.after ? data.after : '');
  titleEl.textContent = data && data.title ? data.title : 'Detail Riwayat Peminjaman';
  body.innerHTML = `
    <div class="filter-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
      <div><div class="label">Nama Barang</div><div>${safe(data.nama)}</div></div>
      <div><div class="label">Jenis</div><div>${safe(data.jenis)}</div></div>
      <div><div class="label">Nomor Aset</div><div>${safe(data.asset)}</div></div>
      <div><div class="label">No Seri</div><div>${safe(data.sn)}</div></div>
      <div><div class="label">Status</div><div>${safe(data.status)}</div></div>
      <div><div class="label">Tanggal Pinjam</div><div>${safe(data.tpinjam)}</div></div>
      <div><div class="label">Tanggal Kembali (Rencana)</div><div>${safe(data.tkembali)}</div></div>
      <div><div class="label">Tanggal Pengembalian (Aktual)</div><div>${data.tkembaliAktual?safe(data.tkembaliAktual):''}</div></div>
      <div style="grid-column:1/-1"><div class="label">Alasan Peminjaman</div><div>${safe(data.alasan)}</div></div>
      ${ (String(data.catatanAdmin||'').trim()!=='')
          ? `<div style="grid-column:1/-1"><div class="label">Catatan Admin</div><div>${safe(data.catatanAdmin)}</div></div>`
          : '' }
      ${ (String(data.status||'').toLowerCase()==='ditolak' && String(data.alasanPenolakan||'').trim()!=='')
          ? `<div style="grid-column:1/-1"><div class="label">Alasan Penolakan</div><div>${safe(data.alasanPenolakan)}</div></div>`
          : '' }
      <div>
        <div class="label">Foto Peminjaman</div>
        ${beforeUrl?`<img src="${beforeUrl}" class="img-click" onclick="showImageModal('${beforeUrl}')">`:''}
      </div>
      <div>
        <div class="label">Foto Pengembalian</div>
        ${afterUrl?`<img src="${afterUrl}" class="img-click" onclick="showImageModal('${afterUrl}')">`:''}
      </div>
    </div>`;
  m.classList.add('open');
}
function openDetail(btn){
  const d = btn.dataset||{};
  showDetailModal({
    title:d.title,
    nama:d.nama, jenis:d.jenis, asset:d.asset, sn:d.sn, status:d.status,
    tpinjam:d.tpinjam, tkembali:d.tkembali, tkembaliAktual:d.tkembaliaktual,
    before:d.before?d.before:'', after:d.after?d.after:'',
    alasan:d.alasan,
    catatanAdmin:d.catatanadmin,
    alasanPenolakan:d.alasanpenolakan
  });
}

async function uploadReturn(peminjamanId){
  const input = document.getElementById('file_'+peminjamanId);
  if(!input || !input.files || !input.files.length){ toast('Pilih foto terlebih dahulu','bad'); return; }
  const fd = new FormData();
  fd.append('type', 'pengembalian');
  fd.append('id', peminjamanId);
  fd.append('foto', input.files[0]);
  const btn = document.getElementById('btn_kembali_'+peminjamanId);
  const bar = document.querySelector('#prog_'+peminjamanId+' .bar');
  try{
    if(btn){ btn.disabled=true; btn.textContent='Mengunggah...'; btn.style.opacity='0.8'; }
    if(bar){ bar.style.width='0%'; }
    await new Promise((resolve,reject)=>{
      const xhr = new XMLHttpRequest();
      xhr.open('POST',appUrl('api/upload_foto.php'));
      xhr.withCredentials = true;
      xhr.upload.onprogress = (e)=>{
        if(e.lengthComputable && bar){ const pct = Math.round((e.loaded/e.total)*100); bar.style.width=pct+'%'; }
      };
      xhr.onload = ()=>{
        try{
          const data = JSON.parse(xhr.responseText||'{}');
          if(xhr.status>=200 && xhr.status<300 && data.ok){ resolve(data); }
          else { reject(new Error(data.error||'Gagal upload')); }
        }catch(err){ reject(err); }
      };
      xhr.onerror = ()=>reject(new Error('Network error'));
      xhr.send(fd);
    });
    toast('Permintaan pengembalian terkirim','ok');
    try { input.value = ''; } catch (e) {}
    if(btn){ btn.textContent='Terkirim ✓'; btn.style.opacity='1'; btn.disabled=true; }
    input.disabled = true;
    if(bar){ bar.style.width='100%'; }
  }catch(err){
    toast(String(err.message||err),'bad');
    if(btn){ btn.disabled=false; btn.style.opacity='1'; btn.textContent='Kembalikan Barang'; }
    if(bar){ bar.style.width='0%'; }
  }
}
