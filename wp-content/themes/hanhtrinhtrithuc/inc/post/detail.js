(() => {
    const page = document.querySelector('.ha-page');
    if (!page) return;
    const find = selector => page.querySelector(selector);
    const full = find('.ha-main .ha-full');
    const quick = find('.ha-quick');
    const reading = find('.ha-body');
    const side = find('.ha-side');
    const toc = find('.ha-toc');
    const time = find('[data-full]');
    const dialog = find('.ha-dialog');
    const message = find('.ha-status');
    const tools = find('.ha-tools');
    const extra = find('.ha-extra');
    const menu = find('[data-menu]');
    const small = matchMedia('(max-width:639px)');
    const narrow = matchMedia('(max-width:1023px)');
    const modes = tools.querySelectorAll('[data-mode]');
    const scroll = () => reading.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});
    function closeMenu() {
        extra.classList.remove('is-open');
        menu.setAttribute('aria-expanded','false');
    }
    function adjustMenu() {
        const available = extra.querySelectorAll('a, button:not([hidden])');
        const collapse = small.matches && available.length > 3 - modes.length;
        menu.hidden = !collapse;
        extra.classList.toggle('is-menu',collapse);
        closeMenu();
        if (collapse) tools.insertBefore(menu,extra);
        else tools.append(menu);
    }
    menu.onclick = () => menu.setAttribute('aria-expanded',String(extra.classList.toggle('is-open')));
    const signal=window.httView?.signal;
    document.addEventListener('click',e=>{ if (!menu.contains(e.target)) closeMenu(); },{signal});
    tools.addEventListener('keydown',e=>{
        if (e.key==='Escape') { closeMenu(); menu.focus(); }
    });
    small.addEventListener('change',adjustMenu,{signal});
    function measure() { page.style.setProperty('--ha-window',document.documentElement.clientWidth+'px'); }
    window.addEventListener('resize',measure,{signal});
    measure();

    const headings = [...full.querySelectorAll('h2,h3')].filter(h=>h.textContent.trim());
    if (toc && headings.length) {
        const position = document.createComment('toc');
        toc.before(position);
        function place() {
            const stacked = narrow.matches || page.classList.contains('ha-cols-1');
            if (stacked) reading.prepend(toc);
            else position.after(toc);
            toc.open = !stacked;
            side.hidden = !side.querySelector('section,details');
        }
        narrow.addEventListener('change',place,{signal});
        place();
        toc.hidden = false;
        const entries = headings.map((h,index)=>{
            if (!h.id) {
                let slug='htt-heading-'+(index+1);
                while(document.getElementById(slug)) slug+='-';
                h.id=slug;
            }
            const a=document.createElement('a');
            a.href='#'+encodeURIComponent(h.id);
            a.textContent=h.textContent.trim();
            if(h.tagName==='H3') a.classList.add('ha-sub');
            toc.querySelector('nav').append(a);
            return a;
        });
        let active=-1;
        function mark() {
            let index=0;
            headings.forEach((h,i)=>{if(h.getBoundingClientRect().top<=140) index=i;});
            if(index===active) return;
            entries[active]?.removeAttribute('aria-current');
            entries[index].setAttribute('aria-current','location');
            active=index;
        }
        document.addEventListener('scroll',mark,{passive:true,signal});
        mark();
    }
    if (!side.querySelector('section,details:not([hidden])')) side.hidden=true;
    page.querySelectorAll('[data-mode]').forEach(btn=>{
        btn.hidden=false;
        btn.onclick=()=>{
            const brief=btn.dataset.mode==='quick';
            full.hidden=brief;
            if(quick) quick.hidden=!brief;
            if(toc) toc.hidden=brief || !headings.length;
            if(time) time.textContent=time.dataset[btn.dataset.mode];
            modes.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.mode===btn.dataset.mode)));
            scroll();
        };
    });
    function show(title,content,isReader=false) {
        dialog.classList.toggle('ha-reader',isReader);
        dialog.querySelector('strong').textContent=title;
        dialog.querySelector('div').replaceChildren(content);
        dialog.showModal();
    }
    dialog.onclose=()=>dialog.querySelector('div').replaceChildren();
    const book=find('[data-3d]');
    if(book) {
        book.hidden=false;
        book.onclick=()=>{
            const frame=document.createElement('iframe');
            frame.src=book.getAttribute('data-3d');
            frame.title='Đọc sách 3D';
            frame.allowFullscreen=true;
            show(frame.title,frame,true);
        };
    }
    const save=find('[data-bookmark]');
    if(save) {
        const key='htt.savedArticles.'+page.dataset.site;
        const saved=find('[data-saved]');
        const read=()=>JSON.parse(localStorage.getItem(key)||'{}');
        const id=page.dataset.id;
        function sync() {
            const list=read();
            save.hidden=false;
            saved.hidden=!Object.keys(list).length;
            save.textContent=list[id]?'Đã lưu bài':'Lưu bài';
            save.setAttribute('aria-pressed',String(!!list[id]));
            adjustMenu();
        }
        try { sync(); } catch { save.hidden=true; }
        save.onclick=()=>{
            try {
                const list=read();
                if(list[id]) delete list[id];
                else list[id]={title:find('h1').textContent,url:page.dataset.url};
                localStorage.setItem(key,JSON.stringify(list));
                sync();
                message.textContent=list[id]?'Đã lưu bài trên trình duyệt này.':'Đã bỏ lưu bài.';
            } catch { message.textContent='Không thể lưu trên trình duyệt này.'; }
        };
        saved.onclick=()=>{
            const content=document.createElement('div');
            Object.values(read()).forEach(item=>{
                const a=document.createElement('a');
                a.href=item.url;
                if(a.origin!==location.origin || !/^https?:$/.test(a.protocol)) return;
                a.textContent=item.title;
                content.append(a);
            });
            show('Bài đã lưu trên trình duyệt này',content);
        };
    }
    adjustMenu();
    new MutationObserver(adjustMenu).observe(extra,{subtree:true,attributes:true,attributeFilter:['hidden']});
})();
