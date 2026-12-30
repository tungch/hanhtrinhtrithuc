(() => {
    const root = document.getElementById('htt-author-avatar');
    if (!root) return;
    const preview = root.querySelector('img');
    const field = root.querySelector('[name="htt_avatar_id"]');
    const pick = root.querySelector('[data-pick]');
    const remove = root.querySelector('[data-remove]');
    let frame;

    function show(image) {
        field.value = image ? image.id : '0';
        if (image) preview.src = image.sizes?.thumbnail?.url || image.url;
        else preview.removeAttribute('src');
        preview.hidden = remove.hidden = !image;
        pick.textContent = image ? 'Đổi ảnh' : 'Chọn ảnh';
    }

    pick.addEventListener('click', () => {
        if (!frame) {
            frame = wp.media({
                title: 'Chọn ảnh đại diện tác giả',
                button: { text: 'Dùng ảnh này' },
                library: { type: 'image' },
                multiple: false
            });
            frame.on('select', () => show(frame.state().get('selection').first().toJSON()));
        }
        frame.open();
    });
    remove.addEventListener('click', () => show(null));
})();
