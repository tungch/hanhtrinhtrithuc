(() => {
    const button=document.querySelector('.ha-tools [data-pdf]');
    if (!button) return;
    const page=button.closest('.ha-page');
    const options=JSON.parse(button.dataset.config);
    const status=page.querySelector('.ha-status');
    button.hidden=false;
    function library() {
        if(window.jspdf?.jsPDF) return Promise.resolve();
        return new Promise((resolve,reject)=>{
            const script=document.createElement('script');
            script.src=button.dataset.pdf;
            script.onload=resolve;
            script.onerror=reject;
            document.head.append(script);
        });
    }

    // Render a single canvas at a time to preserve Vietnamese glyphs on all browsers.
    async function generate() {
        await library();
        await document.fonts.ready;
        const pdf=new window.jspdf.jsPDF({format:'a4',unit:'mm'});
        const canvas=document.createElement('canvas');
        canvas.width=1240;
        canvas.height=1754;
        const pen=canvas.getContext('2d');
        const margin=96, width=canvas.width-2*margin, bottom=canvas.height-135;
        let y=margin, number=0, skipped=0;
        function reset() {
            pen.fillStyle='#fff';
            pen.fillRect(0,0,canvas.width,canvas.height);
            y=margin;
        }
        function finish() {
            if(number++) pdf.addPage();
            pen.fillStyle='#525866';
            pen.font='22px sans-serif';
            if(options.site) pen.fillText(options.name,margin,bottom+68,width-160);
            if(options.numbers) pen.fillText('Trang '+number,canvas.width-margin-120,bottom+68);
            pdf.addImage(canvas.toDataURL('image/jpeg',0.91),'JPEG',0,0,210,297);
            reset();
        }
        function text(raw,size=29,bold=false) {
            const words=raw.trim().split(/\s+/);
            let line='';
            function style() {
                pen.fillStyle=bold?'#51030e':'#191c24';
                pen.font=(bold?'bold ':'')+size+'px sans-serif';
            }
            function draw() {
                if(y+size*1.5>bottom) { finish(); style(); }
                pen.fillText(line,margin,y+size,width);
                y+=size*1.5;
                line='';
            }
            style();
            for(const word of words) {
                if(line && pen.measureText(line+' '+word).width>width) draw();
                line+=(line?' ':'')+word;
            }
            if(line) draw();
            y+=18;
        }
        async function picture(src) {
            if(!src) return;
            const image=new Image();
            image.crossOrigin='anonymous';
            image.src=src;
            try { await image.decode(); }
            catch { skipped++; return; }
            const factor=Math.min(width/image.width,850/image.height,1);
            const w=image.width*factor,h=image.height*factor;
            if(y+h>bottom) finish();
            pen.drawImage(image,margin+(width-w)/2,y,w,h);
            y+=h+28;
        }
        reset();
        text(page.querySelector('h1').textContent,46,true);
        text(page.querySelector('.ha-kicker').textContent,24);
        if(options.cover) await picture(page.querySelector('.ha-hero img')?.src);
        const content=page.querySelector('.ha-main .ha-full');
        // Walk text nodes so nested list items and Gutenberg groups are not repeated.
        let buffer='';
        function flush() { if(buffer.trim()) text(buffer); buffer=''; }
        async function visit(node) {
            if(node.nodeType===3) { buffer+=node.textContent; return; }
            if(node.nodeType!==1 || node.matches('script,style,noscript,form,button,iframe,video,audio,nav,template')) return;
            if(node.matches('h1,h2,h3,h4,h5,h6')) {
                flush(); text(node.textContent,35,true); return;
            }
            if(node.matches('img')) {
                if(options.images) {flush(); await picture(node.currentSrc||node.src);}
                return;
            }
            const block=node.matches('p,div,section,li,blockquote,figure,figcaption,br,tr,pre');
            if(block) flush();
            if(node.matches('li')) buffer='• ';
            for(const child of node.childNodes) await visit(child);
            if(node.matches('td,th')) buffer+='  ';
            if(block) flush();
        }
        await visit(content);
        flush();
        finish();
        pdf.save((options.slug||'bai-viet')+'.pdf');
        return skipped;
    }
    button.onclick=async()=>{
        button.disabled=true;
        button.textContent='Đang tạo…';
        status.textContent='';
        try {
            const missing=await generate();
            status.textContent=missing?'Đã tạo PDF, có '+missing+' ảnh không tải được.':'Đã tạo PDF toàn bài.';
        } catch {
            status.textContent='Không tạo được PDF. Vui lòng thử lại.';
        } finally {
            button.disabled=false;
            button.textContent='Tải PDF';
        }
    };
})();
