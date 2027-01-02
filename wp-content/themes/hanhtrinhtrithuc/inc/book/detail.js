(() => {
    const page = document.querySelector('.hb[data-book]');
    if (!page) return;
    const message = page.querySelector('.hb-message');
    const preview = page.querySelector('[data-preview]');
    if (preview) {
        const dialog = page.querySelector('.hb-dialog:not(.hb-library)');
        const frame = dialog.querySelector('iframe');
        preview.addEventListener('click', () => {
            dialog.showModal();
            frame.src = preview.dataset.preview;
        });
        dialog.addEventListener('close', () => frame.removeAttribute('src'));
    }

    const save = page.querySelector('[data-save]');
    if (save) {
        const library = page.querySelector('[data-library]');
        const dialog = page.querySelector('.hb-library');
        const key = 'htt.savedBooks.' + page.dataset.site;
        const read = () => JSON.parse(localStorage.getItem(key) || '{}');
        function sync() {
            const books = read();
            const saved = !!books[page.dataset.book];
            library.hidden = !Object.keys(books).length;
            save.setAttribute('aria-pressed', String(saved));
            save.textContent = saved ? 'Đã lưu sách' : 'Lưu sách';
            save.hidden = false;
        }
        library.addEventListener('click', () => {
            const list = dialog.querySelector('ul');
            list.replaceChildren();
            for (const book of Object.values(read())) {
                const link = document.createElement('a');
                link.href = book.url;
                if (link.origin !== location.origin || !/^https?:$/.test(link.protocol)) continue;
                link.textContent = book.title;
                const item = document.createElement('li');
                item.append(link);
                list.append(item);
            }
            dialog.showModal();
        });
        try { sync(); } catch { save.hidden = true; }
        save.addEventListener('click', () => {
            try {
                const books = read();
                const id = page.dataset.book;
                if (books[id]) delete books[id];
                else books[id] = { title: page.querySelector('h1').textContent, url: location.href };
                localStorage.setItem(key, JSON.stringify(books));
                sync();
                message.textContent = books[id] ? 'Đã lưu sách trên trình duyệt này.' : 'Đã bỏ lưu sách.';
            } catch { message.textContent = 'Trình duyệt chưa cho phép lưu sách.'; }
        });
        window.addEventListener('storage', event => { if (event.key === key) sync(); }, {signal:window.httView?.signal});
    }

    const share = page.querySelector('[data-url]');
    if (share) {
        share.hidden = false;
        share.addEventListener('click', async () => {
            const url = share.dataset.url;
            try {
                if (navigator.share) await navigator.share({title:page.querySelector('h1').textContent,url});
                else {
                    await navigator.clipboard.writeText(url);
                    message.textContent = 'Đã sao chép liên kết sách.';
                }
            } catch (error) {
                if (error.name !== 'AbortError') window.prompt('Sao chép liên kết sách',url);
            }
        });
    }
})();
