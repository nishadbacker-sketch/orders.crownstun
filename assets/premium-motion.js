
(()=>{'use strict';
const stage=document.getElementById('heroShowcase');
const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
if(stage){
 const slides=[...stage.querySelectorAll('.showcase-slide')],dots=[...stage.querySelectorAll('[data-project-index]')],pause=document.getElementById('showcasePause');
 let idx=0,timer=null,paused=motion.matches,visible=true,focused=false;
 const set=(n)=>{idx=(n+slides.length)%slides.length;slides.forEach((s,i)=>{s.classList.toggle('is-active',i===idx);s.setAttribute('aria-hidden',String(i!==idx))});dots.forEach((d,i)=>d.setAttribute('aria-pressed',String(i===idx)));document.getElementById('showcaseName').textContent=dots[idx].dataset.name;document.getElementById('showcaseCategory').textContent=dots[idx].dataset.category;};
 const stop=()=>{if(timer!==null)clearInterval(timer);timer=null};
 const sync=()=>{stop();pause.textContent=paused?'▶':'Ⅱ';pause.setAttribute('aria-label',paused?'Play project animation':'Pause project animation');if(!paused&&!motion.matches&&visible&&!focused&&!document.hidden)timer=setInterval(()=>set(idx+1),3800)};
 const step=(n)=>{set(n);sync()};
 document.getElementById('showcasePrev').addEventListener('click',()=>step(idx-1));document.getElementById('showcaseNext').addEventListener('click',()=>step(idx+1));dots.forEach((d,i)=>d.addEventListener('click',()=>step(i)));pause.addEventListener('click',()=>{paused=!paused;sync()});
 stage.addEventListener('focusin',()=>{focused=true;sync()});stage.addEventListener('focusout',e=>{if(!stage.contains(e.relatedTarget)){focused=false;sync()}});document.addEventListener('visibilitychange',sync);
 motion.addEventListener?.('change',()=>{if(motion.matches)paused=true;sync()});
 if('IntersectionObserver'in window)new IntersectionObserver(([e])=>{visible=e.isIntersecting;sync()},{threshold:.1}).observe(stage);
 set(0);sync();
}
const runway=document.getElementById('projectRunway');if(runway){const move=(d)=>runway.scrollBy({left:d*(runway.firstElementChild.getBoundingClientRect().width+15),behavior:motion.matches?'auto':'smooth'});document.getElementById('projectPrev').addEventListener('click',()=>move(-1));document.getElementById('projectNext').addEventListener('click',()=>move(1));}
const choice=document.getElementById('packageChoice');const cards=[...document.querySelectorAll('.pricing-card')];const select=()=>cards.forEach(card=>card.classList.toggle('is-selected',card.querySelector('[data-package]')?.dataset.package===choice?.value));choice?.addEventListener('change',select);document.querySelectorAll('.package-select').forEach(el=>el.addEventListener('click',()=>requestAnimationFrame(select)));select();
if('IntersectionObserver'in window){
 const bar=document.getElementById('mobileBookingBar'),form=document.getElementById('order-builder');if(bar&&form&&!form.hidden)new IntersectionObserver(([e])=>{bar.hidden=e.isIntersecting},{threshold:.05}).observe(form);
 if(!motion.matches){const reveal=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('motion-reveal');reveal.unobserve(e.target)}}),{threshold:.12});document.documentElement.classList.add('motion-ready');document.querySelectorAll('.pricing-card,.project-card,.journey-step').forEach(el=>reveal.observe(el));}
}
})();
