<?php
namespace HTT\AuthorSettings;
defined('ABSPATH') || exit;

const FIELDS=[
    'role'=>'Nghề nghiệp','specialty'=>'Lĩnh vực chuyên môn','birth'=>'Năm sinh',
    'death'=>'Năm mất','excerpt'=>'Giới thiệu ngắn',
];

add_action('htt_book_author_edit_form_fields',function($term){
    foreach (FIELDS as $field=>$label) {
        $key='htt_author_'.$field;
        $value=get_term_meta($term->term_id,$key,true);
        printf('<tr class="form-field"><th><label for="%s">%s</label></th><td>',esc_attr($key),esc_html($label));
        if ($field==='excerpt') {
            printf('<textarea rows="3" id="%1$s" name="%1$s">%2$s</textarea><p class="description">Dùng trong bài viết. Để trống để rút gọn từ tiểu sử.</p>',esc_attr($key),esc_textarea($value));
        } else {
            printf('<input type="text" id="%1$s" name="%1$s" value="%2$s">',esc_attr($key),esc_attr($value));
        }
        echo '</td></tr>';
    }
    echo '<tr><th>Bố cục trang tác giả</th><td>';
    $custom=metadata_exists('term',$term->term_id,'htt_author_layout');
    checkbox('htt_author_custom',$custom,'Dùng bố cục riêng cho tác giả này');
    echo '<details><summary>Chỉnh bố cục riêng</summary>';
    controls(layout($term->term_id));
    echo '</details><p class="description">Bỏ chọn và cập nhật để kế thừa thiết lập chung của thư viện.</p></td></tr>';
},20);

add_action('edited_htt_book_author',function($id){
    if (!current_user_can('edit_term',$id) || !\HTT\Library\valid('author')) return;
    foreach (FIELDS as $field=>$label) {
        $key='htt_author_'.$field;
        if (!isset($_POST[$key])) continue;
        $value=sanitize_textarea_field(wp_unslash($_POST[$key]));
        if ($value==='') delete_term_meta($id,$key);
        else update_term_meta($id,$key,wp_slash($value));
    }
    if (!isset($_POST['htt_author_layout'])) return;
    if (!empty($_POST['htt_author_custom'])) update_term_meta($id,'htt_author_layout',wp_slash(clean(wp_unslash($_POST['htt_author_layout']))));
    else delete_term_meta($id,'htt_author_layout');
});

add_action('add_meta_boxes_htt_quote',function(){
    add_meta_box('htt-quote-source','Tác giả và nguồn trích dẫn',function($post){
        wp_nonce_field('htt_quote_source','htt_quote_source_nonce');
        $authors=get_terms(['taxonomy'=>'htt_book_author','hide_empty'=>false]);
        $books=get_posts(['post_type'=>'htt_book','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
        foreach (['author'=>['Tác giả sách',wp_list_pluck($authors,'name','term_id')],'book'=>['Nguồn sách',wp_list_pluck($books,'post_title','ID')]] as $field=>$options) {
            $key='htt_quote_'.$field;
            $value=get_post_meta($post->ID,$key,true);
            echo '<p><label>'.esc_html($options[0]).'<select class="widefat" name="'.esc_attr($key).'"><option value="0">Chưa chọn</option>';
            foreach ($options[1] as $id=>$name) printf('<option value="%d" %s>%s</option>',$id,selected($id,$value,false),esc_html($name));
            echo '</select></label></p>';
        }
        checkbox('htt_quote_profile',get_post_meta($post->ID,'htt_quote_profile',true),'Hiện trên trang tác giả đã chọn');
    },'htt_quote','side');
});
add_action('save_post_htt_quote',function($id){
    if (!current_user_can('edit_post',$id) || wp_is_post_autosave($id) || !\HTT\Library\valid('quote_source')) return;
    $author=absint($_POST['htt_quote_author'] ?? 0);
    $book=absint($_POST['htt_quote_book'] ?? 0);
    if (!$author || !term_exists($author,'htt_book_author')) $author=0;
    if (!$book || get_post_type($book)!=='htt_book') $book=0;
    update_post_meta($id,'htt_quote_author',$author);
    update_post_meta($id,'htt_quote_book',$book);
    update_post_meta($id,'htt_quote_profile',$author && !empty($_POST['htt_quote_profile'])?1:0);
});
