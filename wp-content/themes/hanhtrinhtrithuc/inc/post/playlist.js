(() => {
    const bound=new WeakSet();
    window.httRefreshLists=()=>{
        for (const list of document.querySelectorAll('.hr-library')) {
            if (bound.has(list)) continue;
            bound.add(list);
            const links=[...list.querySelectorAll('a[data-episode]')];
            const target=list.querySelector('.hr-continue');
            const read=key=>{try{return Number(localStorage.getItem(key)) || 0;} catch{return 0;}};
            function refresh() {
                let latest=null, lastTime=-1;
                for (const link of links) {
                    const key=link.dataset.progress;
                    const seconds=key && read(key);
                    link.querySelector('.hr-saved')?.remove();
                    if (!seconds) continue;
                    const label=document.createElement('span');
                    label.className='hr-saved';
                    label.textContent='Đã nghe đến '+Math.floor(seconds/60)+':'+String(seconds%60).padStart(2,'0');
                    link.firstElementChild.append(label);
                    const time=read(key+'.at');
                    if (time>lastTime) {latest=link;lastTime=time;}
                }
                if (!target) return;
                const link=document.createElement('a');
                const item=latest || links[0];
                link.href=item.href;
                link.dataset.episode=item.dataset.episode;
                link.textContent=(latest?'Tiếp tục nghe · ':'Nghe từ tập đầu · ')+item.firstElementChild.firstChild.textContent;
                target.replaceChildren(link);
            }
            refresh();
            list.querySelector('details').addEventListener('toggle',refresh);
            list.addEventListener('htt-refresh',refresh);
            list.addEventListener('click',event=>{
                const link=event.target.closest('a[data-episode]');
                if (!link || event.ctrlKey || event.shiftKey || event.metaKey || event.altKey) return;
                if (link.hasAttribute('aria-current') || window.httPlayer?.id===Number(link.dataset.episode)) {
                    event.preventDefault();
                    const root=list.closest('.hr-player');
                    if (root?.querySelector('.hr-choose')) root.querySelector('.hr-choose').click();
                    else window.httPlayer?.play();
                    if (root?.matches('dialog')) root.close();
                    if (root?.id==='review-audio') root.scrollIntoView();
                    return;
                }
                if (window.httNavigate && (window.httPlayer?.listening || !window.httListening.only)) {
                    event.preventDefault();
                    window.httNavigate(link.href,{id:Number(link.dataset.episode)});
                    return;
                }
                try {
                    sessionStorage.setItem('htt.audio.next',JSON.stringify({id:Number(link.dataset.episode),at:Date.now()}));
                } catch {}
            });
        }
    };
    const refreshAll=()=>document.querySelectorAll('.hr-library').forEach(el=>el.dispatchEvent(new Event('htt-refresh')));
    window.addEventListener('pageshow',refreshAll);
    window.addEventListener('storage',refreshAll);
    window.httRefreshLists();
})();
