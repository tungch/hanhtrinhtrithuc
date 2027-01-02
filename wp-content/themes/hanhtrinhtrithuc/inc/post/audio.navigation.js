(() => {
    const config=window.httListening;
    if (!config || !window.AbortController || !history.pushState) return;
    window.httView=new AbortController();
    const modules={
        'htt-post':'inc/post/detail.js','htt-pdf':'inc/post/pdf.js','htt-book-detail':'inc/book/detail.js',
        'htt-author':'inc/author/detail.js','htt-category':'inc/category/category.js',
        'htt-quotes':'assets/js/quotes.js','htt-share':'assets/js/share.js','htt-print':'assets/js/print.js'
    };
    const site=new URL(config.site);
    const base=url=>url.split('#')[0];
    const enabled=()=>!config.only || window.httPlayer?.listening;
    const allowed=url=>url.origin===location.origin && url.pathname.startsWith(site.pathname)
        && !/\/(?:wp-admin|wp-content|wp-includes|wp-json|wp-login\.php|cart|checkout|my-account|gio-hang|thanh-toan|tai-khoan)(?:\/|$)/i.test(url.pathname)
        && !/\.(?!html?$)[a-z0-9]{2,6}$/i.test(url.pathname)
        && ![...url.searchParams.keys()].some(k=>['add-to-cart','remove_item','wc-ajax','preview','action','_wpnonce','customize_changeset_uuid'].includes(k));
    let request, shown=base(location.href), swapped=false;
    const positions=new Map();
    let number=0;
    const token=()=>Date.now()+'-'+(++number);
    function track() {
        if (!history.state?.httPage) history.replaceState({...history.state,httPage:token()},'',location.href);
        positions.set(history.state.httPage,scrollY);
    }
    function anchor(hash) {
        if (!hash) return;
        try {return document.getElementById(decodeURIComponent(hash.slice(1)));} catch {return null;}
    }
    function fallback(url,transfer,pop) {
        window.httPlayer?.save();
        if (transfer) {
            try {sessionStorage.setItem('htt.audio.next',JSON.stringify(transfer));} catch {}
        }
        if (pop) location.replace(url);
        else location.assign(url);
    }
    async function styles(doc) {
        const loads=[];
        for (const link of doc.querySelectorAll('link[rel="stylesheet"][id]')) {
            if (document.getElementById(link.id) || new URL(link.href).origin!==location.origin) continue;
            const copy=document.createElement('link');
            copy.rel='stylesheet';
            copy.id=link.id;
            copy.href=link.href;
            copy.media=link.media || 'all';
            loads.push(new Promise((resolve,reject)=>{
                copy.onload=resolve;
                copy.onerror=()=>{copy.remove(); reject(new Error('CSS'));};
            }));
            document.head.append(copy);
        }
        await Promise.all(loads);
    }
    function metadata(doc) {
        document.title=doc.title;
        for (const selector of ['link[rel=canonical]','meta[name=description]','meta[name=robots]','link[rel=shortlink]']) {
            document.head.querySelector(selector)?.remove();
            const tag=doc.head.querySelector(selector);
            if (tag) document.head.append(document.importNode(tag,true));
        }
        for (const tag of doc.querySelectorAll('style[id$="-inline-css"]')) {
            const old=document.getElementById(tag.id);
            if (!old) document.head.append(document.importNode(tag,true));
            else if (old.textContent!==tag.textContent) old.textContent=tag.textContent;
        }
        for (const name of [...document.body.classList]) {
            if (!name.startsWith('woocommerce-') && !name.startsWith('wc-')) document.body.classList.remove(name);
        }
        document.body.classList.add(...doc.body.classList);
        const menu=doc.querySelectorAll('header .wp-block-navigation-item__content');
        for (const a of document.querySelectorAll('header .wp-block-navigation-item__content')) {
            const current=[...menu].find(b=>b.href===a.href)?.getAttribute('aria-current');
            if (current) a.setAttribute('aria-current',current);
            else a.removeAttribute('aria-current');
            a.parentElement.classList.toggle('current-menu-item',!!current);
        }
        for (const id of ['wp-admin-bar-edit','wp-admin-bar-customize']) {
            const item=doc.getElementById(id);
            const old=document.getElementById(id);
            if (old && item) old.replaceWith(document.importNode(item,true));
            else if (old) old.remove();
        }
    }
    function scripts(doc) {
        // Run only known theme entry points. Never execute scripts embedded in article HTML.
        const loads=[];
        for (const [id,path] of Object.entries(modules)) {
            const source=doc.getElementById(id+'-js');
            if (!source?.src) continue;
            const url=new URL(path,config.theme);
            url.search=new URL(source.src).search;
            document.getElementById(id+'-js')?.remove();
            const script=document.createElement('script');
            script.src=url.href;
            script.id=id+'-js';
            script.async=false;
            loads.push(new Promise((resolve,reject)=>{
                script.onload=resolve;
                script.onerror=()=>reject(new Error('JS'));
            }));
            document.body.append(script);
        }
        return Promise.all(loads);
    }
    async function visit(href,transfer=null,pop=false) {
        let url=new URL(href,location.href);
        if (!allowed(url) || (!enabled() && !transfer && !pop)) return fallback(url.href,transfer,pop);
        request?.abort();
        const job=request=new AbortController();
        const timeout=setTimeout(()=>job.abort('timeout'),15000);
        const top=pop?positions.get(history.state?.httPage):undefined;
        document.documentElement.classList.add('hr-loading');
        try {
            const response=await fetch(url,{signal:job.signal,credentials:'same-origin',headers:{Accept:'text/html'}});
            if (!response.ok || !response.headers.get('Content-Type')?.includes('text/html')) throw Error('HTML');
            const target=new URL(response.url);
            target.hash=url.hash;
            if (!allowed(target)) throw Error('URL');
            const doc=new DOMParser().parseFromString(await response.text(),'text/html');
            // DOMParser treats noscript children as live markup, including fallback styles.
            doc.querySelectorAll('noscript').forEach(node=>node.remove());
            const main=doc.querySelector('main');
            if (!main || !doc.querySelector('script#htt-listening-js') || doc.querySelectorAll('main').length!==1 ||
                !document.querySelector('main') || main.querySelector('.post-password-form,.woocommerce-checkout,.woocommerce-cart-form')) throw Error('Template');
            await styles(doc);
            if (job!==request) return;
            if (job.signal.aborted) throw Error('Timeout');
            if (!pop) {
                track();
                history.pushState({httPage:token()},'',target);
            }
            history.scrollRestoration='manual';
            swapped=true;
            shown=base(target.href);
            window.httPlayer?.detach();
            window.httView.abort();
            window.httView=new AbortController();
            document.querySelector('.wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__responsive-container-close')?.click();
            main.querySelectorAll('script').forEach(node=>node.remove());
            const content=document.importNode(main,true);
            document.querySelector('main').replaceWith(content);
            metadata(doc);
            const auto=transfer && Number(content.querySelector('.ha-page')?.dataset.id)===transfer.id
                && (!transfer.deadline || transfer.deadline>Date.now());
            window.httPlayer?.attach(auto,transfer);
            window.httRefreshLists?.();
            await scripts(doc);
            if (request!==job) return;
            content.tabIndex=-1;
            content.focus({preventScroll:true});
            if (top!==undefined) scrollTo({top,behavior:'instant'});
            else if (anchor(target.hash)) anchor(target.hash).scrollIntoView({behavior:'instant'});
            else scrollTo({top:0,behavior:'instant'});
            positions.set(history.state?.httPage,scrollY);
            if (window.addComment?.init) window.addComment.init();
        } catch {
            if (request===job) fallback(url.href,transfer,pop || shown===base(url.href));
        } finally {
            clearTimeout(timeout);
            if (request===job) {
                document.documentElement.classList.remove('hr-loading');
                request=null;
            }
        }
    }
    window.httNavigate=visit;
    document.addEventListener('click',event=>{
        if (event.defaultPrevented || event.button!==0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || !enabled()) return;
        const link=event.target.closest('a[href]');
        if (!link || (link.target && link.target!=='_self') || link.closest('[download],[data-no-ajax],[data-au-load],#wpadminbar,.add_to_cart_button,.woocommerce,.comment-reply-link,.wp-block-woocommerce-mini-cart')) return;
        const url=new URL(link.href,location.href);
        if (!allowed(url)) return;
        if (base(url.href)===base(location.href) && url.hash) {
            if (!swapped || !anchor(url.hash)) return;
            event.preventDefault();
            track();
            history.pushState({httPage:token()},'',url);
            anchor(url.hash).scrollIntoView();
            return;
        }
        event.preventDefault();
        visit(url.href);
    });
    document.addEventListener('submit',event=>{
        const form=event.target;
        if (!enabled() || event.defaultPrevented || !form.matches('form.wp-block-search') || form.method!=='get' || form.target) return;
        const url=new URL(form.action);
        if (!allowed(url)) return;
        url.search=new URLSearchParams(new FormData(form));
        event.preventDefault();
        visit(url.href);
    });
    window.addEventListener('popstate',event=>{
        if (shown===base(location.href)) {
            if (swapped) {
                event.stopImmediatePropagation();
                const position=positions.get(event.state?.httPage);
                if (position!==undefined) scrollTo({top:position,behavior:'instant'});
                else anchor(location.hash)?.scrollIntoView();
            }
            request?.abort();
            request=null;
            document.documentElement.classList.remove('hr-loading');
            return;
        }
        // WordPress's block router would otherwise reload these history entries.
        if (swapped && event.state?.httPage) {
            event.stopImmediatePropagation();
            visit(location.href,null,true);
        }
    },{capture:true});
    window.addEventListener('scroll',()=>{
        if (!request && history.state?.httPage) positions.set(history.state.httPage,scrollY);
    },{passive:true});
    window.addEventListener('htt-view-url',()=>{shown=base(location.href);});
    document.addEventListener('DOMContentLoaded',()=>{
        if (!config.recent || !document.querySelector('main') || document.querySelector('#review-audio')) return;
        try {
            const recent=JSON.parse(localStorage.getItem('htt.recent.'+config.site));
            if (!recent || !allowed(new URL(recent.url)) || !Number(localStorage.getItem(recent.key))) return;
            const link=document.createElement('a');
            link.className='hr-recent';
            link.href=recent.url;
            link.textContent='Tiếp tục nghe · '+recent.title;
            document.querySelector('main').prepend(link);
        } catch {}
    });
})();
