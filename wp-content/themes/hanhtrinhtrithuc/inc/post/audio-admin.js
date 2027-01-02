jQuery(function () {
    const box=document.querySelector('#htt-review-audio');
    if (!box) return;
    const field=key=>box.querySelector('[name="htt_review['+key+']"]');
    const source=field('source'), file=field('file'), url=field('url'), time=field('time');
    const status=box.querySelector('[role=status]');
    const audio=box.querySelector('audio');
    function reset(clear=true) {
        audio.pause();
        audio.hidden=true;
        audio.removeAttribute('src');
        audio.load();
        if (clear) time.value='';
        status.textContent='';
        box.querySelectorAll('[data-source]').forEach(el=>el.hidden=el.dataset.source!==source.value);
        url.type=source.value==='url'?'url':'text';
    }
    function check() {
        const src=source.value==='file'?file.dataset.url:url.value.trim();
        if (!/^https?:\/\//i.test(src) || (source.value==='url' && !url.checkValidity())) {
            status.textContent='Hãy chọn tệp hoặc nhập URL trực tiếp hợp lệ.';
            return;
        }
        audio.hidden=false;
        status.textContent='Đang kiểm tra…';
        audio.preload='metadata';
        audio.src=src;
    }
    audio.onloadedmetadata=()=>{
        const seconds=Math.round(audio.duration);
        if (Number.isFinite(seconds) && seconds>0 && seconds<86400) {
            const clock=new Date(seconds*1000).toISOString();
            time.value=clock.slice(seconds>=3600?11:14,19);
            status.textContent='Đã lấy thời lượng. Bấm phát để nghe thử.';
        } else status.textContent='Hãy nhập thời lượng thủ công.';
    };
    audio.onerror=()=>{
        if (audio.hasAttribute('src')) status.textContent='Không đọc được audio. Kiểm tra đường dẫn và định dạng.';
    };
    source.onchange=()=>reset();
    url.oninput=()=>reset();
    box.querySelector('[data-check-audio]').onclick=check;
    function select(item) {
        reset();
        file.value=item?.id || 0;
        file.dataset.url=item?.url || '';
        box.querySelector('[data-filename]').textContent=item?.filename || '';
        if (item) check();
    }
    box.querySelector('[data-clear-audio]').onclick=()=>select(null);
    box.querySelector('[data-pick-audio]').onclick=()=>{
        const frame=wp.media({title:'Chọn bản thu review',library:{type:'audio'},multiple:false});
        frame.on('select',()=>select(frame.state().get('selection').first().toJSON()));
        frame.open();
    };
    reset(false);
});
