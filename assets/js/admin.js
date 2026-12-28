(() => {
const $=(s,c=document)=>c.querySelector(s), $$=(s,c=document)=>[...c.querySelectorAll(s)];
const base=document.body.dataset.base, token=document.body.dataset.token;
document.addEventListener('submit',e=>{const m=e.target.dataset.confirm;if(m&&!confirm(m))e.preventDefault()});
$$('.table-search').forEach(i=>i.oninput=()=>$$('.content tbody tr').forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(i.value.toLowerCase())));
// quick pick fills the link of a menu item
$('select[name=pick]')?.addEventListener('change',e=>{if(e.target.value)$('input[name=url]').value=e.target.value});

// HTML editor toolbar
const tools=[['H2','<h2 id="section-name">','</h2>'],['H3','<h3>','</h3>'],['P','<p>','</p>'],['Bold','<strong>','</strong>'],['Italic','<em>','</em>'],['List','<ul>\n<li>','</li>\n</ul>'],['Link','<a href="https://">','</a>'],['Table','<table class="table">\n<tr><th>Item</th><th>Detail</th></tr>\n<tr><td>','</td><td></td></tr>\n</table>'],['Image','',''],['Preview','','']];
let insertAt=null;
function wire(root){
  $$('.html-field',root).forEach(f=>{const bar=$('.toolbar',f),ta=$('textarea',f),pv=$('.preview',f);
    tools.forEach(([name,a,b])=>{const btn=document.createElement('button');btn.type='button';btn.className='btn btn-outline-secondary';btn.textContent=name;bar.append(btn);
      const put=(x,y)=>{const s=ta.selectionStart,n=ta.selectionEnd,sel=ta.value.slice(s,n);ta.setRangeText(x+sel+y,s,n,'end');ta.focus()};
      btn.onclick=()=>{
        if(name==='Preview'){const d=new DOMParser().parseFromString(ta.value,'text/html');d.querySelectorAll('script,style,iframe,object,embed').forEach(x=>x.remove());
          d.querySelectorAll('*').forEach(el=>[...el.attributes].forEach(at=>{if(/^on/i.test(at.name)||/^\s*javascript:/i.test(at.value))el.removeAttribute(at.name)}));
          pv.innerHTML=d.body.innerHTML;pv.classList.toggle('d-none');return}
        if(name==='Image'){openMedia(path=>put('<img src="/'+path+'" alt="','">'));return}
        put(a,b)}})});
  $$('.pick-media',root).forEach(b=>b.onclick=()=>{const box=b.closest('.image-field');openMedia(path=>{const i=$('input',box),img=$('img',box);i.value=path;img.src=base+path;img.hidden=false})});
}
wire(document);

// repeaters
document.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const rep=b.closest('.repeater'),row=b.closest('.rep-row');
  if(b.classList.contains('rep-add')){const i=rep.dataset.next++,t=document.createElement('template');t.innerHTML=$('template',rep).innerHTML.replaceAll('__i__',i);
    const el=t.content.firstElementChild;$('.card-body',el).classList.remove('d-none');$('.rep-rows',rep).append(el);wire(el)}
  else if(b.classList.contains('rep-del')){if(confirm('Remove this item?'))row.remove()}
  else if(b.classList.contains('rep-up')){row.previousElementSibling?.before(row)}
  else if(b.classList.contains('rep-down')){row.nextElementSibling?.after(row)}
  else if(b.classList.contains('rep-toggle'))$('.card-body',row).classList.toggle('d-none')});
// the server reads rows in document order, so reordering needs no renaming

// media picker
async function loadMedia(){const g=$('#mediaGrid');g.textContent='Loading…';
  const list=await (await fetch(base+'admin/media/list')).json();g.textContent=list.length?'':'No images yet. Upload one above.';
  list.forEach(m=>{const b=document.createElement('button');b.type='button';const i=document.createElement('img');i.src=m.url;i.alt=m.path;i.title=m.path;b.append(i);
    b.onclick=()=>{insertAt?.(m.path);bootstrap.Modal.getInstance('#mediaModal').hide()};g.append(b)})}
function openMedia(cb){insertAt=cb;$('#uploadError').textContent='';bootstrap.Modal.getOrCreateInstance('#mediaModal').show();loadMedia()}
$('#quickUpload')?.addEventListener('change',async e=>{const d=new FormData();d.append('_token',token);d.append('ajax','1');[...e.target.files].forEach(f=>d.append('files[]',f));
  const out=$('#uploadError');out.textContent='Uploading…';
  try{const r=await (await fetch(base+'admin/media/upload',{method:'POST',body:d})).json();out.textContent=(r.errors||[]).join(' ')}catch(_){out.textContent='Upload failed. The file may be too large.'}
  e.target.value='';loadMedia()});
})();

(() => {
const $=(s,c=document)=>c.querySelector(s), $$=(s,c=document)=>[...c.querySelectorAll(s)];
const base=document.body.dataset.base, token=document.body.dataset.token;
function toast(html,ms=3500){const d=document.createElement('div');d.innerHTML=html;$('#toasts')?.append(d);setTimeout(()=>d.remove(),ms)}
setTimeout(()=>$$('.auto-hide').forEach(a=>a.remove()),5000);

// search over cards
const filter=()=>{const q=($('.card-search')?.value||'').toLowerCase(),f=$('.seo-filter')?.value||'';
  $$('.search-item').forEach(el=>{const okf=!f||(f==='warn'?el.dataset.warn==='1':el.dataset.type===f);el.hidden=!(okf&&el.textContent.toLowerCase().includes(q))})};
$('.card-search')?.addEventListener('input',filter);$('.seo-filter')?.addEventListener('change',filter);

// drag and drop + arrows; the new order is saved at once
async function saveOrder(list){const d=new FormData();d.append('_token',token);[...list.children].forEach(li=>d.append('ids[]',li.dataset.id));
  try{const r=await fetch(list.dataset.sortable,{method:'POST',body:d});if(!(await r.json()).ok)throw 0;toast('Order saved')}catch(_){toast('Could not save the order. Reload the page.')}}
$$('[data-sortable]').forEach(list=>{let item=null;
  [...list.children].forEach(li=>{const g=li.querySelector('.grip');if(!g)return;
    g.addEventListener('pointerdown',()=>li.draggable=true);g.addEventListener('pointerup',()=>li.draggable=false);
    li.addEventListener('dragstart',e=>{e.stopPropagation();item=li;li.classList.add('dragging');e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',li.dataset.id)});
    li.addEventListener('dragend',e=>{e.stopPropagation();li.classList.remove('dragging');li.draggable=false;item=null;saveOrder(list)})});
  list.addEventListener('dragover',e=>{if(!item||item.parentElement!==list)return;e.preventDefault();e.stopPropagation();
    const next=[...list.children].find(c=>c!==item&&e.clientY<c.getBoundingClientRect().top+c.getBoundingClientRect().height/2);
    list.insertBefore(item,next||null)})});
document.addEventListener('click',e=>{const b=e.target.closest('.move-up,.move-down');if(!b)return;const li=b.closest('.menu-item'),list=li.parentElement;
  const other=b.classList.contains('move-up')?li.previousElementSibling:li.nextElementSibling;if(!other)return;
  b.classList.contains('move-up')?other.before(li):other.after(li);saveOrder(list)});

// menu quick pick fills label too
$('select[name=pick]')?.addEventListener('change',e=>{const l=$('input[name=label]');if(e.target.value&&l&&!l.value)l.value=e.target.selectedOptions[0].textContent.replace(/^[^:]+: /,'')});

// character counters and Google preview
const counted=(el,max)=>{const c=document.createElement('span');c.className='char';el.after(c);
  const run=()=>{c.textContent=el.value.length+' / '+max;c.classList.toggle('over',el.value.length>max)};el.addEventListener('input',run);run()};
$$('[data-count]').forEach(el=>counted(el,+el.dataset.count));
const paint=(box,title,desc)=>{$('small',box).textContent=box.dataset.url;$('b',box).textContent=title;$('p',box).textContent=desc};
$$('.seo-row').forEach(row=>{const t=$('.seo-title',row),d=$('.seo-desc',row),box=$('.serp',row);
  const run=()=>paint(box,(t.value||t.placeholder)+" | "+box.dataset.site,d.value||d.placeholder);t.addEventListener('input',run);d.addEventListener('input',run);run()});
const mt=$('input[name=meta_title]'),md=$('textarea[name=meta_description]');
if(mt&&md){counted(mt,60);counted(md,160);
  const box=document.createElement('div');box.className='serp mb-3';box.innerHTML='<small></small><b></b><p></p>';md.closest('.mb-3').after(box);
  const title=$('input[name=title]');
  const run=()=>{const slug=$('input[name=slug]')?.value||'';box.dataset.url=location.origin+base+slug;paint(box,mt.value||title?.value||'Page title',md.value||'Add a meta description so you control this text.')};
  [mt,md,title].forEach(el=>el?.addEventListener('input',run));run()}

// unsaved changes warning and Ctrl+S
let dirty=false;
$$('.content form .save-bar').forEach(bar=>{const f=bar.closest('form');f.addEventListener('input',()=>dirty=true);f.addEventListener('change',()=>dirty=true)});
document.addEventListener('submit',e=>{if(!e.defaultPrevented)dirty=false});
addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){const btn=$('.save-bar .btn-primary');if(btn){e.preventDefault();btn.click()}}});

// tell the signed-in user about new enquiries
if(document.body.dataset.poll!==undefined){let known=+document.body.dataset.poll;
  setInterval(async()=>{if(document.hidden)return;try{const r=await fetch(base+'admin/enquiries/count');if(!r.ok||r.redirected)return;const n=(await r.json()).new;
    $$('.new-count').forEach(b=>{b.textContent=n;b.hidden=!n});
    if(n>known)toast('New enquiry received. <a href="'+base+'admin/enquiries">Open</a>',8000);known=n}catch(_){}},30000)}
})();

// live thumbnail under a YouTube link field
(() => {
const id=v=>(v.trim().match(/^([\w-]{11})$|youtu\.be\/([\w-]{11})|youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|live\/|v\/)([\w-]{11})/)||[]).slice(1).find(Boolean);
function show(i){let box=i.parentElement.querySelector('.yt');if(!box){box=document.createElement('div');box.className='yt form-text';i.parentElement.append(box)}
  const v=id(i.value);box.textContent='';box.classList.toggle('text-danger',!!i.value.trim()&&!v);if(!i.value.trim())return;
  if(!v){box.textContent='This is not a YouTube video link.';return}
  const img=document.createElement('img');img.src='https://i.ytimg.com/vi/'+v+'/mqdefault.jpg';img.alt='Video preview';img.className='thumb mt-1';box.append(img)}
document.addEventListener('input',e=>{if(e.target.matches('input[name$="[youtube]"]'))show(e.target)});
document.querySelectorAll('input[name$="[youtube]"]').forEach(i=>{if(i.value)show(i)});
})();
