(() => {
    // One media element lives outside the document fragment replaced on navigation.
    const audio=document.querySelector('#review-audio audio') || new Audio();
    audio.preload='none';
    audio.hidden=true;
    audio.id='htt-session-audio';
    document.body.append(audio);
    let active=null;
    const current=()=>document.querySelector('main #review-audio') || document.getElementById('review-audio');
    const sourceUrl=()=>location.href.split('#')[0]+'#review-audio';
    function mount(root,auto=false,carry=null) {
        active?.dispose();
        active=create(root,sourceUrl(),carry);
        window.httRefreshLists?.();
        if (auto) active.play();
    }
    function attach(auto=false,carry=null) {
        const root=current();
        root?.querySelector('audio')?.remove();
        if (!active) {
            if (root) mount(root,auto,carry);
            return;
        }
        active.hideSheet();
        if (root && JSON.parse(root.dataset.config).key===active.key) {
            if (root!==active.root) root.replaceWith(active.root);
            if (auto && audio.paused) active.play();
        } else if (root && (auto || !active.started)) {
            mount(root,auto,carry);
        } else if (root) {
            if (active.pauseOther) audio.pause();
            const choose=document.createElement('button');
            choose.type='button';
            choose.className='hr-choose';
            choose.textContent='▶ Phát bản thu này';
            const pending=root.querySelectorAll('.hr-sleep,.hr-track');
            pending.forEach(el=>el.hidden=true);
            root.querySelector('.hr-title').after(choose);
            choose.onclick=()=>{
                pending.forEach(el=>el.hidden=false);
                choose.remove();
                mount(root,true);
            };
        }
        active.watch();
    }
    window.httPlayer={
        get listening(){return !!active?.started;},
        get id(){return active?.id;},
        attach, save:()=>active?.save(),
        detach:()=>{active?.save(); active?.root.remove();},
        play:()=>{if (audio.paused) active?.play();}
    };
    function create(root,original,carry) {
        const life=new AbortController();
        const signal=life.signal;
        const cfg=JSON.parse(root.dataset.config);
        const title=root.querySelector('.hr-title').textContent;
        const message=root.querySelector('.hr-message');
        const notice=root.querySelector('.hr-notice');
        const resume=root.querySelector('.hr-resume');
        const rates=[0.75,1,1.25,1.5,1.75,2];
        const speedKey='htt.audio.speed';
        const queueKey='htt.audio.next';
        const read=key=>{try {return localStorage.getItem(key);} catch {return null;}};
        function store(key,value) {
            try {
                if (value===null) localStorage.removeItem(key);
                else localStorage.setItem(key,value);
            } catch {} // Private browsing may restrict storage.
        }
        function clock(seconds) {
            const n=Math.max(0,Math.floor(seconds || 0));
            const pad=v=>String(v).padStart(2,'0');
            return (n>=3600?Math.floor(n/3600)+':'+pad(Math.floor(n/60)%60):Math.floor(n/60))+':'+pad(n%60);
        }
        let pending=cfg.resume?Math.max(0,Number(read(cfg.key)) || 0):0;
        let rate=cfg.speed?Number(read(speedKey)):0;
        if (!rates.includes(rate)) rate=Number(cfg.rate);
        audio.defaultPlaybackRate=audio.playbackRate=rate;
        const controls=root.querySelector('.hr-controls');
        controls.hidden=false;
        const mini=document.createElement('div');
        mini.className='hr-player hr-mini';
        mini.hidden=true;
        mini.setAttribute('role','region');
        mini.setAttribute('aria-label','Trình phát thu gọn');
        const caption=document.createElement('a');
        caption.className='hr-title';
        caption.href=original;
        caption.textContent=title;
        const close=document.createElement('button');
        close.className='hr-close';
        close.type='button';
        close.setAttribute('aria-label','Dừng và đóng trình phát thu gọn');
        close.textContent='×';
        mini.append(caption,controls.cloneNode(true),close);
        const spacer=document.createElement('div');
        spacer.setAttribute('aria-hidden','true');
        document.body.append(mini,spacer);
        const panels=[root,mini];
        const sheet=document.createElement('dialog');
        sheet.className='hr-player hr-sheet';
        sheet.setAttribute('aria-label','Đang nghe');
        function switchEpisode(item) {
            const transfer={id:item.id,at:Date.now(),deadline,minutes:timer?.value};
            sheet.close();
            if (window.httNavigate) return window.httNavigate(item.url,transfer);
            try {sessionStorage.setItem(queueKey,JSON.stringify(transfer));} catch {}
            location.assign(item.url);
        }
        function skipButton(item,previous) {
            const button=document.createElement('button');
            button.type='button';
            button.className='hr-skip';
            button.textContent=previous?'⏮':'⏭';
            button.setAttribute('aria-label',previous?'Tập trước':'Tập sau');
            button.onclick=()=>switchEpisode(item);
            return button;
        }
        if (cfg.skip) {
            for (const panel of panels) {
                const buttons=panel.querySelector('.hr-buttons');
                if (cfg.previous) buttons.prepend(skipButton(cfg.previous,true));
                if (cfg.forward) buttons.append(skipButton(cfg.forward,false));
            }
        }
        if (cfg.expand) {
            const back=document.createElement('a');
            back.href=original;
            back.textContent='Xem bài viết gốc →';
            back.onclick=()=>sheet.close();
            const collapse=document.createElement('button');
            collapse.type='button';
            collapse.className='hr-collapse';
            collapse.setAttribute('aria-label','Thu gọn');
            collapse.textContent='⌄';
            collapse.onclick=()=>sheet.close();
            const info=document.createElement('div');
            info.className='hr-info';
            info.textContent=cfg.authors || cfg.bookTitle || 'Đang phát';
            sheet.append(collapse,root.querySelector('.hr-title').cloneNode(true),info);
            const copy=controls.cloneNode(true);
            copy.querySelectorAll('.hr-skip').forEach(btn=>btn.remove());
            if (cfg.skip && cfg.previous) copy.querySelector('.hr-buttons').prepend(skipButton(cfg.previous,true));
            if (cfg.skip && cfg.forward) copy.querySelector('.hr-buttons').append(skipButton(cfg.forward,false));
            sheet.append(copy);
            const sleep=root.querySelector('.hr-sleep');
            if (sleep) sheet.append(sleep.cloneNode(true));
            const list=root.querySelector('.hr-library');
            if (list) sheet.append(list.cloneNode(true));
            sheet.append(back);
            document.body.append(sheet);
            panels.push(sheet);
            caption.setAttribute('aria-haspopup','dialog');
            caption.onclick=event=>{
                event.preventDefault();
                if (!sheet.querySelector('img') && cfg.cover) {
                    const image=new Image();
                    image.src=cfg.cover;
                    image.alt='';
                    collapse.after(image);
                }
                sheet.showModal();
            };
        }
        const mobile=matchMedia('(max-width:639px)');
        let started=false, dismissed=false, outside=false, lastSave=0;
        function toggleMini() {
            mini.hidden=!(started && !dismissed && outside && (root.isConnected || cfg.away) && (mobile.matches?cfg.mobile:cfg.desktop));
            if (!mini.hidden && cfg.cover && !mini.querySelector('img')) {
                const image=new Image();
                image.alt='';
                image.src=cfg.cover;
                mini.prepend(image);
            }
            spacer.style.height=mini.offsetHeight+'px';
        }
        close.onclick=()=>{dismissed=true; audio.pause(); toggleMini();};
        function watch() {
            const tools=document.querySelector('.ha-tools');
            const offset=tools && getComputedStyle(tools).position==='sticky'?tools.offsetHeight:0;
            const box=root.getBoundingClientRect();
            outside=!root.isConnected || box.bottom<=offset || box.top>innerHeight;
            toggleMini();
        }
        let frame=0;
        function schedule() {
            if (!started || frame) return;
            frame=requestAnimationFrame(()=>{frame=0;watch();});
        }
        window.addEventListener('scroll',schedule,{passive:true,signal});
        window.addEventListener('resize',schedule,{signal});
        function save() {
            if (!cfg.resume || !started || pending || audio.error || audio.seeking) return;
            const t=audio.currentTime;
            const done=audio.ended || t<1 || audio.duration-t<1;
            store(cfg.key,done?null:Math.floor(t));
            store(cfg.key+'.at',done?null:Date.now());
            if (cfg.recent && window.httListening) {
                const recent='htt.recent.'+window.httListening.site;
                store(recent,done?null:JSON.stringify({title,url:original,key:cfg.key}));
            }
            lastSave=Date.now();
        }
        window.addEventListener('pagehide',save,{signal});
        document.addEventListener('visibilitychange',()=>{if(document.hidden) save();},{signal});
        const widgets=panels.map(panel=>({
            play:panel.querySelector('.hr-play'), bar:panel.querySelector('input'),
            current:panel.querySelector('.hr-current'), length:panel.querySelector('.hr-length'),
            mute:panel.querySelector('.hr-mute'), speed:panel.querySelector('select')
        }));
        function progress() {
            const t=pending || audio.currentTime;
            const duration=Number.isFinite(audio.duration)?audio.duration:0;
            for (const w of widgets) {
                w.current.textContent=clock(t);
                w.bar.disabled=!duration;
                w.bar.max=Math.ceil(duration);
                w.bar.value=Math.floor(t);
                w.bar.setAttribute('aria-valuetext',clock(t));
                if (duration && w.length) w.length.textContent=clock(duration);
            }
            if (Date.now()-lastSave>5000 && !audio.paused) save();
        }
        function reflect() {
            for (const w of widgets) {
                w.play.classList.toggle('playing',!audio.paused);
                w.play.setAttribute('aria-label',audio.paused?'Phát':'Tạm dừng');
                w.mute.setAttribute('aria-pressed',String(audio.muted));
                w.mute.setAttribute('aria-label',audio.muted?'Bật tiếng':'Tắt tiếng');
                if (w.speed) w.speed.value=String(rate);
            }
            resume.hidden=!pending;
            resume.querySelector('span').textContent='Tiếp tục nghe từ '+clock(pending);
            progress();
        }
        function seek(t) {
            if (!Number.isFinite(audio.duration)) return;
            const target=Math.max(0,Math.min(t,audio.duration));
            audio.currentTime=target;
            notice.textContent=Math.abs(audio.currentTime-target)>1
                ?'Nguồn audio chưa hỗ trợ tua tới vị trí này. Hãy thử lại sau khi tải thêm.':'';
            progress();
        }
        audio.onseeked=save;
        async function play() {
            dismissed=false;
            message.textContent='Đang tải bản thu…';
            if (!audio.hasAttribute('src') || audio.error) audio.src=root.dataset.src;
            audio.playbackRate=rate;
            try {await audio.play();}
            catch (e) {
                if (e.name!=='AbortError') message.textContent=e.name==='NotAllowedError'
                    ?'Bấm Phát để tiếp tục nghe.':'Không phát được bản thu. Kiểm tra kết nối và bấm Phát để thử lại.';
                reflect();
            }
        }
        for (const [i,w] of widgets.entries()) {
            w.play.onclick=()=>audio.paused?play():audio.pause();
            w.mute.onclick=()=>{audio.muted=!audio.muted;};
            w.bar.oninput=()=>seek(Number(w.bar.value));
            for (const btn of panels[i].querySelectorAll('[data-jump]')) {
                btn.onclick=()=>seek(audio.currentTime+Number(btn.dataset.jump));
            }
            if (w.speed) w.speed.onchange=()=>{
                rate=Number(w.speed.value);
                audio.defaultPlaybackRate=audio.playbackRate=rate;
                store(speedKey,rate);
                reflect();
            };
        }
        resume.querySelector('button').onclick=()=>{
            pending=0;
            store(cfg.key,null);
            seek(0);
            reflect();
            play();
        };
        audio.onloadedmetadata=()=>{
            const start=pending;
            pending=0;
            if (start>0 && start<audio.duration-1) seek(start);
            reflect();
        };
        audio.ondurationchange=progress;
        audio.ontimeupdate=()=>{progress(); if (deadline) checkTimer();};
        audio.onvolumechange=reflect;
        audio.onplay=reflect;
        audio.onpause=()=>{message.textContent=''; save(); reflect();};
        audio.onwaiting=()=>{message.textContent='Đang tải bản thu…';};
        audio.onerror=()=>{
            mini.hidden=true;
            dismissed=true;
            toggleMini();
            message.textContent='Không phát được bản thu. Kiểm tra kết nối và bấm Phát để thử lại.';
            reflect();
        };
        audio.onplaying=()=>{
            if (deadline && checkTimer()) return;
            started=true;
            message.textContent='';
            watch();
            reflect();
            if (!cfg.session || !navigator.mediaSession) return;
            const session=navigator.mediaSession;
            if (window.MediaMetadata) session.metadata=new MediaMetadata({
                title,artist:root.querySelector('.hr-heading span')?.textContent || document.title,
                artwork:cfg.cover?[{src:cfg.cover}]:[]
            });
            const actions={
                play,pause:()=>audio.pause(),seekto:e=>seek(e.seekTime),
                seekbackward:e=>seek(audio.currentTime-(e.seekOffset || cfg.step)),
                seekforward:e=>seek(audio.currentTime+(e.seekOffset || cfg.step))
            };
            for (const [name,fn] of Object.entries(actions)) {
                try {session.setActionHandler(name,fn);} catch {} // Device support varies by action.
            }
        };
        // Count elapsed playback time. Seeking and waiting do not advance the counter.
        if (cfg.report) {
            const report=cfg.report;
            const key='htt.audio.play.'+report.site+'.'+report.id;
            let since=null, heard=0, sent=false;
            function measure() {
                const now=performance.now();
                if (since!==null) heard+=(now-since)/1000;
                since=now;
                const short=audio.ended && audio.duration<10 && heard*rate>=audio.duration-0.25;
                if (sent || (heard<10 && !short)) return;
                if (Date.now()-Number(read(key))<1800000) return;
                sent=true;
                const stamp=Date.now();
                store(key,stamp);
                const body=new URLSearchParams({action:'htt_review_play',id:report.id,token:report.token});
                fetch(report.url,{method:'POST',body,keepalive:true}).then(async response=>{
                    if (!response.ok || !(await response.json()).success) throw new Error();
                }).catch(()=>{
                    if (Number(read(key))===stamp) store(key,null);
                });
            }
            audio.addEventListener('playing',()=>{since=performance.now();},{signal});
            audio.addEventListener('timeupdate',()=>{if (since!==null) measure();},{signal});
            for (const event of ['pause','waiting','seeking','ended','error']) {
                audio.addEventListener(event,()=>{
                    if (since!==null || event==='ended') measure();
                    since=null;
                },{signal});
            }
        }
        const timer=root.querySelector('[data-sleep]');
        const countdown=root.querySelector('[data-countdown]');
        let deadline=0, tick=0;
        function cancelTimer() {
            deadline=0;
            clearInterval(tick);
            if (timer) timer.value=countdown.textContent='';
        }
        function checkTimer() {
            if (!deadline) return false;
            const left=Math.ceil((deadline-Date.now())/1000);
            if (left>0) {
                countdown.textContent='Còn '+clock(left);
                return false;
            }
            cancelTimer();
            audio.pause();
            countdown.textContent='Đã dừng theo hẹn giờ.';
            return true;
        }
        function setTimer(until) {
            clearInterval(tick);
            deadline=until;
            if (deadline && !checkTimer()) tick=setInterval(checkTimer,1000);
        }
        if (timer) {
            timer.onchange=()=>{
                countdown.textContent=timer.value==='end'?'Dừng trước tập tiếp theo.':'';
                setTimer(Number(timer.value)>0?Date.now()+Number(timer.value)*60000:0);
            };
            document.addEventListener('visibilitychange',checkTimer,{signal});
            const mirror=sheet.querySelector('[data-sleep]');
            if (mirror) {
                mirror.onchange=()=>{timer.value=mirror.value;timer.onchange();};
                const sync=()=>{
                    mirror.value=timer.value;
                    sheet.querySelector('[data-countdown]').textContent=countdown.textContent;
                };
                const observer=new MutationObserver(sync);
                observer.observe(countdown,{childList:true});
                signal.addEventListener('abort',()=>observer.disconnect());
                timer.addEventListener('change',sync);
                sync();
            }
            if (carry?.deadline>Date.now()) {
                timer.value=carry.minutes;
                setTimer(carry.deadline);
            }
        }
        audio.onended=()=>{
            save();
            started=false;
            toggleMini();
            if (timer?.value==='end' || checkTimer() || !cfg.next) {
                cancelTimer();
                return;
            }
            switchEpisode(cfg.next);
        };
        reflect();
        function dispose() {
            save();
            cancelTimer();
            life.abort();
            cancelAnimationFrame(frame);
            sheet.close();
            sheet.remove();
            mini.remove();
            spacer.remove();
            audio.pause();
            audio.removeAttribute('src');
            audio.load();
        }
        return {root,key:cfg.key,id:cfg.id,get started(){return !dismissed && (started || !audio.paused);},
            pauseOther:cfg.pauseOther,save,watch,play,dispose,hideSheet:()=>sheet.close()};
    }
    // Only continue a recent, user-started listening session in this tab.
    let initial=null;
    try {
        const queueKey='htt.audio.next';
        const next=JSON.parse(sessionStorage.getItem(queueKey));
        sessionStorage.removeItem(queueKey);
        if (next && next.id===Number(current()?.closest('.ha-page')?.dataset.id) &&
            location.hash==='#review-audio' && Date.now()-next.at<60000 &&
            (!next.deadline || next.deadline>Date.now())) initial=next;
    } catch {}
    attach(!!initial,initial);
})();
