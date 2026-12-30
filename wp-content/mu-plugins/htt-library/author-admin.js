jQuery(function ($) {
    $('.hau-sort').sortable({handle:'.hau-grip'}).on('click','[data-up],[data-down]',function(){
        const row=$(this).closest('.hau-row');
        if(this.hasAttribute('data-up')) row.prev().before(row);
        else row.next().after(row);
    });
    if (!document.querySelector('.term-description-wrap #description')) return;
    $('label[for=description]').text('Tiểu sử đầy đủ');
    $('#description-description').text('Dùng nhiều đoạn văn, danh sách hoặc liên kết để giới thiệu tác giả.');
    if (window.wp?.editor?.initialize) {
        wp.editor.initialize('description',{
            tinymce:{toolbar1:'bold italic bullist numlist link unlink undo redo',height:240,wpautop:true},
            quicktags:true,mediaButtons:false
        });
    }
});
