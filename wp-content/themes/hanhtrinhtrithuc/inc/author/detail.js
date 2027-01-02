(() => {
    const page=document.querySelector('.au');
    if (!page) return;
    page.querySelectorAll('.au-portrait img').forEach(img=>{
        img.addEventListener('error',()=>img.remove());
        if (img.complete && !img.naturalWidth) img.remove();
    });
    // Navigation remains available if the request fails or JavaScript is disabled.
    page.addEventListener('click',async event=>{
        const link=event.target.closest('[data-au-load]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (page.getAttribute('aria-busy')==='true') return;
        page.setAttribute('aria-busy','true');
        link.textContent='Đang tải…';
        const section=link.closest('section');
        const count=section.querySelector('.hc-grid').children.length;
        try {
            const response=await fetch(link.href);
            if (!response.ok) throw new Error();
            const doc=new DOMParser().parseFromString(await response.text(),'text/html');
            const updated=doc.getElementById(section.id);
            if (!updated) throw new Error();
            section.replaceWith(updated);
            // Keep the other section's page and genre when loading either list again.
            for (const a of page.querySelectorAll('.au-books a,.au-posts a')) {
                if (a.closest('section')===updated || !a.href) continue;
                const url=new URL(a.href);
                const key=section.id==='au-books'?'au_books':'au_posts';
                if (url.searchParams.has('htt_author') || a.matches('.au-chip')) {
                    url.searchParams.set(key,new URL(link.href).searchParams.get(key));
                    a.href=url.href;
                }
            }
            if (!page.isConnected) return;
            history.replaceState(history.state,'',link.href);
            window.dispatchEvent(new Event('htt-view-url'));
            const item=updated.querySelector('.hc-grid').children[count];
            (item?.matches('a')?item:item?.querySelector('a'))?.focus({preventScroll:true});
        } catch {
            if (page.isConnected) location.assign(link.href);
        } finally {
            page.removeAttribute('aria-busy');
        }
    });
})();
