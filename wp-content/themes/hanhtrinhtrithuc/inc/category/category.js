document.querySelectorAll('.hc').forEach(root => {
 root.querySelectorAll('[data-section]').forEach(section => {
   let page=1, tag='', pending;
   const more=section.querySelector('[data-more]');
   const results=section.querySelector('.hc-results');
   async function load(next) {
     if (pending) pending.abort();
     pending=new AbortController();
     const signal=pending.signal;
     const url=new URL(root.dataset.url);
     url.search=new URLSearchParams({action:'htt_category_page',category:root.dataset.category,
       section:section.dataset.section,number:next,tag});
     more.disabled=true;
     try {
       const response=await fetch(url,{signal});
       const {success,data}=await response.json();
       if (!success) throw Error();
       if (signal.aborted) return;
       if (next===1) results.replaceChildren();
       results.insertAdjacentHTML('beforeend',data.html);
       more.hidden=!data.more;
       more.textContent='Xem thêm';
       page=next;
     } catch (err) {
       if (!signal.aborted) {
         more.hidden=false;
         more.textContent='Không tải được. Thử lại';
       }
     } finally {
       if (!signal.aborted) more.disabled=false;
     }
   }
   section.addEventListener('click',event=>{
     const btn=event.target.closest('button');
     if (!btn) return;
     if (btn===more) return load(page+1);
     if (!btn.closest('.hc-filters')) return;
     section.querySelectorAll('.hc-filters button').forEach(b=>b.setAttribute('aria-pressed',String(b===btn)));
     if (btn.dataset.tag) {
       pending?.abort();
       results.replaceChildren();
       more.hidden=true;
       if (tag===btn.dataset.tag) {
         tag='';
         btn.setAttribute('aria-pressed','false');
         return;
       }
       tag=btn.dataset.tag;
       page=0;
       load(1);
     } else {
       const genre=btn.dataset.genre;
       section.querySelectorAll('[data-genres]').forEach(card=>{
         card.hidden=Boolean(genre && !card.dataset.genres.split(' ').includes(genre));
       });
     }
   });
 });
 root.querySelectorAll('.hc-track').forEach(track=>{
   const line=track.firstElementChild;
   const group=document.createElement('div');
   group.className='hc-track-group';
   group.append(...line.children);
   line.append(group);
   const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
   function resize(){
     if (reduced.matches) {
       line.classList.remove('moving');
       while (line.lastElementChild!==group) line.lastElementChild.remove();
       return;
     }
     line.classList.add('moving');
     if (track.querySelector(':focus-visible')) return;
     // Include the trailing gap so the next copy starts exactly one cycle away.
     const width=group.getBoundingClientRect().width;
     if (!width) return;
     const count=1+Math.ceil(track.clientWidth/width);
     while (line.childElementCount>count) line.lastElementChild.remove();
     while (line.childElementCount<count) {
       const copy=group.cloneNode(true);
       copy.setAttribute('aria-hidden','true');
       copy.querySelectorAll('a').forEach(link=>link.tabIndex=-1);
       line.append(copy);
     }
     line.style.setProperty('--travel',-width+'px');
     line.style.setProperty('--duration',width/36+'s');
   }
   const observer=new ResizeObserver(resize);
   observer.observe(track);
   observer.observe(group);
   reduced.addEventListener('change',resize,{signal:window.httView?.signal});
   window.httView?.signal.addEventListener('abort',()=>observer.disconnect());
   resize();
 });
});
