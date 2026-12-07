(()=>{'use strict';
const main=document.querySelector('.main');if(!main)return;
const get=id=>document.getElementById(id);
const ids=['overview','portfolio','renewals','orders','workflow','hosting','customers','bookings','services','payu','mail','readiness','settings'];
const settings=['services','payu','mail','readiness','renewals','hosting'];
const titles={overview:['Agency overview','Your agency at a glance'],orders:['Enquiries','Manage customer enquiries and project follow-up'],customers:['Customers','Maintain your customer register'],bookings:['Bookings & payments','Manage bookings, receipts and outstanding balances'],portfolio:['Projects','Website portfolio and service history'],settings:['Settings','Configuration and administration'],services:['Service pricing','Commercial settings'],payu:['PayU connection','Payment gateway settings'],mail:['Email connection','Email and receipt settings'],readiness:['System readiness','Local system checks and worker activity'],renewals:['Domain renewals','Domain infrastructure settings'],hosting:['Hosting & storage','Infrastructure and resource settings']};
const portfolio=get('portfolio'),groups=['main-websites','subdomain-websites'].map(get);
function route(){
 const hash=location.hash.slice(1),target=get(hash);
 let view='overview';
 if(hash==='workflow')view='orders';
 else if(ids.includes(hash))view=hash;
 else if(target&&portfolio.contains(target))view='portfolio';
 const show=new Set([view]);if(view==='orders')show.add('workflow');
 ids.forEach(id=>{const el=get(id);if(el)el.hidden=!show.has(id)});
 const parent=settings.includes(view)?'settings':view;
 get('settings-navigation').hidden=!settings.includes(view);
 get('portfolio-navigation').hidden=view!=='portfolio';
 groups.forEach(g=>{if(!g)return;g.hidden=view==='portfolio'&&((groups.some(x=>x.id===hash)&&g.id!==hash)||(target&&target.id.startsWith('project-')&&!g.contains(target)))});
 document.querySelectorAll('.sidebar nav a').forEach(a=>{const active=a.getAttribute('href')==='#overview';a.classList.toggle('active',active);if(active)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current')});
 document.querySelectorAll('.workspace-tabs a').forEach(a=>{const active=a.closest('#crm-navigation')?a.hash==='#'+parent:a.hash==='#'+(view==='portfolio'?(groups.some(g=>g.id===hash)?hash:'portfolio'):view);a.classList.toggle('active',active);if(active)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current')});
 const [title,subtitle]=titles[view]||titles.overview;get('view-title').textContent=title;get('view-subtitle').textContent=subtitle;
 main.scrollTop=0;if(matchMedia('(max-width:650px)').matches)window.scrollTo(0,0);
 if(target&&target.tagName==='DETAILS'){target.open=true;target.scrollIntoView({block:'start'});}
 else if(hash==='workflow')get('workflow')?.scrollIntoView({block:'start'});
 if(!matchMedia('(prefers-reduced-motion: reduce)').matches&&get(view)){const el=get(view);el.classList.remove('workspace-enter');void el.offsetWidth;el.classList.add('workspace-enter');}
}
document.documentElement.classList.add('js-ready');window.addEventListener('hashchange',route);route();
})();