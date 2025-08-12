(function(){
  const $ = (sel, ctx=document) => ctx.querySelector(sel);
  const $$ = (sel, ctx=document) => Array.from(ctx.querySelectorAll(sel));

  function isDesktopPointer(){
    try { return matchMedia('(pointer:fine)').matches && window.innerWidth >= 1024; } catch(e){ return false; }
  }
  function isMobileUA(){
    return /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent);
  }

  function setDesktopButtonVisibility(){
    const btn = $('#ulp-read-specs');
    if (!btn) return;
    const visible = isDesktopPointer() && !isMobileUA();
    btn.style.display = visible ? '' : 'none';
  }

  function showModal(){
    const tpl = $('#ulp-modal-template');
    if (!tpl) return;
    const node = tpl.content.cloneNode(true);
    document.body.appendChild(node);
    const backdrop = $('.ulp-modal-backdrop');
    backdrop.addEventListener('click', ()=>{
      backdrop.remove(); $('.ulp-modal').remove();
    })
  }

  async function rest(path, opts={}){
    opts.headers = Object.assign({ 'X-WP-Nonce': ULP_SETTINGS.nonce, 'Content-Type': 'application/json' }, opts.headers||{});
    const res = await fetch(ULP_SETTINGS.restUrl + path, opts);
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Request failed');
    return data;
  }

  let cpuList = [], gpuList = [];
  async function setupAutocomplete(){
    // prefetch some items if user starts typing
    const cpuInput = $('#ulp-cpu');
    const gpuInput = $('#ulp-gpu');
    function attach(input, type){
      const list = document.createElement('div'); list.className = 'ulp-datalist'; input.parentNode.appendChild(list);
      input.addEventListener('input', async ()=>{
        const q = input.value.trim();
        if (!q) { list.innerHTML=''; return; }
        try {
          const items = await rest('/search?type='+type+'&q='+encodeURIComponent(q));
          list.innerHTML = '';
          items.forEach(it=>{
            const opt = document.createElement('div');
            opt.textContent = it.name; opt.tabIndex = 0; opt.className='ulp-option';
            opt.addEventListener('click', ()=>{ input.value = it.name; list.innerHTML=''; });
            list.appendChild(opt);
          });
        } catch(_){}
      });
      document.addEventListener('click', (e)=>{ if (!list.contains(e.target) && e.target!==input) list.innerHTML=''; });
    }
    attach(cpuInput, 'cpu');
    attach(gpuInput, 'gpu');
  }

  async function calc(){
    const payload = collectPayload();
    const res = await rest('/calc', { method: 'POST', body: JSON.stringify(payload) });
    renderResult(res);
  }

  function collectPayload(){
    const type = $('#ulp-storage-type').value;
    const payload = {
      cpu: $('#ulp-cpu').value.trim(),
      ram: parseInt($('#ulp-ram').value || '0', 10) || undefined,
      gpu: $('#ulp-gpu').value.trim(),
      storage_type: type
    };
    if (type === 'BOTH'){
      payload.ssd_size = parseInt($('#ulp-ssd-size').value || '0', 10) || undefined;
      payload.hdd_size = parseInt($('#ulp-hdd-size').value || '0', 10) || undefined;
    } else {
      payload.storage_size = parseInt($('#ulp-storage-size').value || '0', 10) || undefined;
    }
    return payload;
  }

  function renderResult(res){
    const box = $('#ulp-result');
    box.hidden = false;
    $('.ulp-price', box).textContent = res.formatted;
    const bd = res.breakdown;
    $('.ulp-breakdown', box).textContent = `CPU: ${bd.cpu} | RAM: ${bd.ram} | GPU: ${bd.gpu} | Storage: ${bd.storage}`;
  }

  async function readSpecs(){
    if (!(isDesktopPointer() && !isMobileUA())){ return; }
    try {
      const tokenRes = await rest('/token', { method: 'GET' });
      const { desktop_app_host, desktop_app_port } = ULP_SETTINGS.desktop;
      const url = `http://${desktop_app_host}:${desktop_app_port}/specs?token=${encodeURIComponent(tokenRes.token)}`;
      const res = await fetch(url, { method: 'GET' });
      if (!res.ok) throw new Error('Desktop app not reachable');
      const data = await res.json();
      if (data.cpu && data.cpu.name) $('#ulp-cpu').value = data.cpu.name;
      if (data.ram && data.ram.total_gb) selectOptionByValue($('#ulp-ram'), String(data.ram.total_gb));
      if (data.gpu && data.gpu.name) $('#ulp-gpu').value = data.gpu.name;
      if (Array.isArray(data.storage)){
        const ssd = data.storage.find(s=>s.type==='SSD');
        const hdd = data.storage.find(s=>s.type==='HDD');
        if (ssd && hdd) {
          $('#ulp-storage-type').value = 'BOTH';
          $('#ulp-both-wrapper').style.display = '';
          selectOptionByValue($('#ulp-ssd-size'), String(ssd.size_gb));
          selectOptionByValue($('#ulp-hdd-size'), String(hdd.size_gb));
        } else if (ssd){
          $('#ulp-storage-type').value = 'SSD';
          selectOptionByValue($('#ulp-storage-size'), String(ssd.size_gb));
        } else if (hdd){
          $('#ulp-storage-type').value = 'HDD';
          selectOptionByValue($('#ulp-storage-size'), String(hdd.size_gb));
        }
      }
    } catch(e){
      showModal();
    }
  }

  function selectOptionByValue(sel, val){
    const opt = $$("option", sel).find(o=>o.value==val);
    if (opt){ sel.value = val; }
  }

  async function populate(){
    // RAM sizes
    const rams = await rest('/search?type=ram&q=');
    const ramSel = $('#ulp-ram'); ramSel.innerHTML = '<option value="">—</option>';
    rams.forEach(r=>{
      const opt = document.createElement('option');
      opt.value = r.size_gb; opt.textContent = r.size_gb + ' GB';
      ramSel.appendChild(opt);
    });
    // Storage sizes generic; show all sizes, filter by type on selection
    const storages = await rest('/search?type=storage&q=');
    const uniqueSizes = { SSD: new Set(), HDD: new Set() };
    storages.forEach(s=>{ if (s.type && s.size_gb){ uniqueSizes[s.type].add(String(s.size_gb)); } });
    function fillSizes(type){
      const sizes = Array.from(uniqueSizes[type]||[]).sort((a,b)=>parseInt(a)-parseInt(b));
      const sel = $('#ulp-storage-size'); sel.innerHTML='';
      sizes.forEach(sz=>{ const opt=document.createElement('option'); opt.value=sz; opt.textContent=sz+' GB'; sel.appendChild(opt); });
    }
    function fillBoth(){
      const ssd = $('#ulp-ssd-size'), hdd=$('#ulp-hdd-size');
      ssd.innerHTML=''; hdd.innerHTML='';
      Array.from(uniqueSizes['SSD']).sort((a,b)=>parseInt(a)-parseInt(b)).forEach(sz=>{ const o=document.createElement('option'); o.value=sz; o.textContent=sz+' GB'; ssd.appendChild(o); });
      Array.from(uniqueSizes['HDD']).sort((a,b)=>parseInt(a)-parseInt(b)).forEach(sz=>{ const o=document.createElement('option'); o.value=sz; o.textContent=sz+' GB'; hdd.appendChild(o); });
    }
    $('#ulp-storage-type').addEventListener('change', (e)=>{
      const t = e.target.value;
      if (t==='BOTH'){ $('#ulp-both-wrapper').style.display=''; fillBoth(); }
      else { $('#ulp-both-wrapper').style.display='none'; fillSizes(t); }
    });
    // Init default
    fillSizes('SSD');
  }

  function bind(){
    $('#ulp-calc').addEventListener('click', async ()=>{
      try { await calc(); } catch(e){ alert(e.message); }
    });
    $('#ulp-read-specs').addEventListener('click', async ()=>{
      if (isDesktopPointer() && !isMobileUA()) { await readSpecs(); }
      else { showModal(); }
    });
    window.addEventListener('resize', setDesktopButtonVisibility);
  }

  document.addEventListener('DOMContentLoaded', ()=>{
    populate().then(()=>{ setupAutocomplete(); setDesktopButtonVisibility(); }).then(bind);
  });
})();