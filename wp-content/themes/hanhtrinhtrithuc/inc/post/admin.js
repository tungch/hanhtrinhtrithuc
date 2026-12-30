jQuery(function ($) {
    $('.ha-sort,.ha-points').sortable({handle:'.ha-grip'});
    $('.ha-sort').on('click','[data-up],[data-down]',function(){
        const row=$(this).parent();
        if(this.hasAttribute('data-up')) row.prev().before(row);
        else row.next().after(row);
    });
    const box=$('#htt-article-settings');
    box.on('click','[data-add-point]',()=>{
        const copy=document.getElementById('ha-point').content.cloneNode(true);
        box.find('.ha-points').append(copy).find('textarea').eq(-3).trigger('focus');
    });
    box.on('click','[data-remove-point]',function(){ $(this).closest('.ha-highlight').remove(); });
    box.on('click','[data-pdf]',()=>{
        const frame=wp.media({title:'Chọn tài liệu PDF',library:{type:'application/pdf'},multiple:false});
        frame.on('select',()=>{
            const pdf=frame.state().get('selection').first().toJSON();
            box.find('[name=htt_file]').val(pdf.id);
            box.find('[data-file-label]').text(pdf.filename);
            box.find('[name=htt_pdf]').val('file');
        });
        frame.open();
    });
});
