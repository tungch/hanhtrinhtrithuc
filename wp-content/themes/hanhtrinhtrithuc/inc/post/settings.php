<?php
namespace HTT\Article;
defined('ABSPATH') || exit;

const PANELS = ['info'=>'Thông tin bài viết','toc'=>'Mục lục','books'=>'Sách liên quan','authors'=>'Tác giả sách','writer'=>'Người viết bài'];
const SWITCHES = [
    'Phần đầu'=>['back'=>'Quay lại','category'=>'Chuyên mục','episode'=>'Số tập','date'=>'Ngày đăng','excerpt'=>'Mô tả ngắn'],
    'Công cụ'=>['quick'=>'Đọc nhanh','media'=>'YouTube và nghe sách','preview'=>'Sách 3D','pdf'=>'Cho phép nút PDF khi bài đã bật','save'=>'Lưu bài viết','share'=>'Chia sẻ'],
    'Cuối bài'=>['tags'=>'Thẻ','print'=>'In theo yêu cầu','navigation'=>'Điều hướng','comments'=>'Bình luận','related'=>'Bài viết liên quan'],
];
const CHOICES = [
    'columns'=>['3'=>'Ba cột','2'=>'Hai cột','1'=>'Một cột'],
    'image'=>['contained'=>'Trong khung 16:9','full'=>'Toàn chiều rộng','natural'=>'Giữ tỷ lệ gốc','off'=>'Ẩn ảnh'],
];

function defaults() {
    $out=['columns'=>'3','image'=>'contained','order'=>array_keys(PANELS)];
    foreach (SWITCHES as $group) $out+=array_fill_keys(array_keys($group),true);
    $out+=array_fill_keys(array_keys(PANELS),true);
    $out['writer']=false;
    return $out;
}

function clean($raw) {
    $out=defaults();
    foreach ($out as $key=>$value) {
        if (is_bool($value)) $out[$key]=!empty($raw[$key]);
        elseif ($key==='order') {
            $keys=is_array($raw[$key] ?? null)?$raw[$key]:[];
            $out[$key]=array_values(array_unique(array_merge(array_intersect($keys,$value),$value)));
        } elseif (isset(CHOICES[$key][$raw[$key] ?? ''])) $out[$key]=(string)$raw[$key];
    }
    return $out;
}

function settings($post=0,$cat=0) {
    $own=$post?get_post_meta($post,'htt_article_layout',true):null;
    if (is_array($own)) return $own+defaults();
    if ($cat) {
        foreach (array_merge([$cat],get_ancestors($cat,'category')) as $term) {
            $custom=get_term_meta($term,'htt_article_layout',true);
            if (is_array($custom)) return $custom+defaults();
        }
    }
    return (array)get_option('htt_article_layout',[])+defaults();
}

function select_field($label,$name,$value,$choices) {
    echo '<label>'.esc_html($label).' <select name="'.esc_attr($name).'">';
    foreach ($choices as $key=>$text) printf('<option value="%s" %s>%s</option>',esc_attr($key),selected($key,$value,false),esc_html($text));
    echo '</select></label> ';
}

function check_field($name,$enabled,$text) {
    printf('<label style="display:inline-block;margin:5px 16px 5px 0"><input type="checkbox" name="%s" value="1" %s> %s</label>',esc_attr($name),checked($enabled,true,false),esc_html($text));
}

function controls($data,$override=null) {
    echo '<div class="ha-controls">';
    if ($override!==null) {
        check_field('htt_article_custom',$override,'Dùng bố cục riêng');
        echo '<details><summary>Chỉnh bố cục riêng</summary><p>Bỏ chọn bố cục riêng và lưu để dùng lại thiết lập kế thừa.</p>';
    }
    echo '<p>';
    foreach (CHOICES as $key=>$choices) select_field($key==='image'?'Ảnh đại diện':'Bố cục',"htt_article_layout[$key]",$data[$key],$choices);
    echo '</p>';
    foreach (SWITCHES as $title=>$group) {
        echo '<p><strong>'.esc_html($title).'</strong></p>';
        foreach ($group as $key=>$label) check_field("htt_article_layout[$key]",$data[$key],$label);
    }
    echo '<p><strong>Thứ tự các khối thông tin</strong></p><div class="ha-sort">';
    foreach ($data['order'] as $key) {
        echo '<div style="padding:6px;border-bottom:1px solid #ddd"><span class="ha-grip" style="cursor:move;padding:8px">⠿</span>';
        echo '<input type="hidden" name="htt_article_layout[order][]" value="'.esc_attr($key).'">';
        check_field("htt_article_layout[$key]",$data[$key],PANELS[$key]);
        echo '<button type="button" class="button" data-up>Lên</button> <button type="button" class="button" data-down>Xuống</button></div>';
    }
    echo '</div>';
    if ($override!==null) echo '</details>';
    echo '</div>';
}

add_action('admin_init',function(){
    register_setting('htt_article','htt_article_layout',['sanitize_callback'=>__NAMESPACE__.'\clean']);
});
add_action('admin_menu',function(){
    add_posts_page('Bố cục trang bài viết','Bố cục trang bài viết','manage_options','htt-article',function(){
        echo '<div class="wrap"><h1>Bố cục trang bài viết</h1><form action="options.php" method="post">';
        settings_fields('htt_article');
        controls(settings());
        \HTT\ReviewAudio\controls();
        submit_button();
        echo '</form></div>';
    });
});
add_action('admin_enqueue_scripts',function($hook){
    $screen=get_current_screen();
    if ($hook!=='posts_page_htt-article' && !($hook==='term.php' && $screen->taxonomy==='category')
        && !(in_array($hook,['post.php','post-new.php'],true) && $screen->post_type==='post')) return;
    wp_enqueue_media();
    if (in_array($hook,['post.php','post-new.php'],true)) {
        wp_enqueue_script('htt-audio-admin',get_stylesheet_directory_uri().'/inc/post/audio-admin.js',['media-editor'],filemtime(__DIR__.'/audio-admin.js'),true);
    }
    wp_enqueue_script('htt-article-admin',get_stylesheet_directory_uri().'/inc/post/admin.js',['jquery-ui-sortable','media-editor'],filemtime(__DIR__.'/admin.js'),true);
});

add_action('category_edit_form_fields',function($term){
    echo '<tr><th>Bố cục bài viết trong chuyên mục</th><td>';
    wp_nonce_field('htt_article_term','htt_article_term_nonce',false);
    controls(settings(0,$term->term_id),metadata_exists('term',$term->term_id,'htt_article_layout'));
    echo '</td></tr>';
});
add_action('edited_category',function($id){
    if (!current_user_can('edit_term',$id) || !wp_verify_nonce($_POST['htt_article_term_nonce'] ?? '','htt_article_term')) return;
    if (!empty($_POST['htt_article_custom'])) update_term_meta($id,'htt_article_layout',clean(wp_unslash($_POST['htt_article_layout'] ?? [])));
    else delete_term_meta($id,'htt_article_layout');
});

function highlight_fields($item=[]) {
    echo '<div class="ha-highlight" style="padding:12px;border:1px solid #ccc;margin:10px 0"><span class="ha-grip" style="cursor:move">⠿ Trích dẫn</span>';
    foreach (['heading'=>'Tên mục','quote'=>'Trích dẫn','lesson'=>'Ý nghĩa / Bài học'] as $key=>$label) {
        printf('<label style="display:block">%s<textarea rows="%d" class="widefat" name="htt_highlights[%s][]">%s</textarea></label>',esc_html($label),$key==='heading'?1:2,$key,esc_textarea($item[$key] ?? ''));
    }
    echo '<button class="button" type="button" data-remove-point>Xóa mục</button></div>';
}

add_action('add_meta_boxes_post',function(){
    add_meta_box('htt-article-settings','Trải nghiệm đọc và bố cục bài viết',function($post){
        wp_nonce_field('htt_article_save','htt_article_nonce');
        $data=get_post_meta($post->ID,'htt_reading_tools',true);
        $cats=get_the_category($post->ID);
        controls(settings($post->ID,$cats[0]->term_id ?? 0),metadata_exists('post',$post->ID,'htt_article_layout'));
        echo '<hr><h3>Đọc nhanh</h3>';
        select_field('Nguồn','htt_quick',$data['mode'] ?? 'auto',['auto'=>'Khối Trích dẫn và Trích dẫn nổi bật','manual'=>'Nhập thủ công','both'=>'Kết hợp','off'=>'Tắt']);
        echo '<div class="ha-points">';
        foreach ($data['points'] ?? [] as $row) highlight_fields($row);
        echo '</div><template id="ha-point">';
        highlight_fields();
        echo '</template><button type="button" class="button" data-add-point>Thêm trích dẫn</button>';
        echo '<hr><h3>Tài liệu PDF</h3>';
        select_field('Tải PDF','htt_pdf',$data['pdf'] ?? 'off',['off'=>'Tắt','file'=>'Tệp từ thư viện','auto'=>'Tạo từ bài viết']);
        $pdf=absint($data['file'] ?? 0);
        echo '<input type="hidden" name="htt_file" value="'.$pdf.'"><button type="button" class="button" data-pdf>Chọn PDF</button> <span data-file-label>'.esc_html($pdf?get_the_title($pdf):'').'</span><p>';
        foreach (['cover'=>'Ảnh đại diện','images'=>'Ảnh trong bài','numbers'=>'Số trang','site'=>'Tên website'] as $key=>$label) check_field('htt_pdf_'.$key,$data[$key] ?? true,$label);
        echo '</p><p>Chỉ bật PDF cho bài muốn cho phép tải. Các tùy chọn ảnh và đánh số dùng khi tạo tự động.</p>';
    },'post','normal');
});
add_action('save_post_post',function($id){
    if (!current_user_can('edit_post',$id) || wp_is_post_autosave($id) || wp_is_post_revision($id)
        || !wp_verify_nonce($_POST['htt_article_nonce'] ?? '','htt_article_save')) return;
    if (!empty($_POST['htt_article_custom'])) update_post_meta($id,'htt_article_layout',clean(wp_unslash($_POST['htt_article_layout'] ?? [])));
    else delete_post_meta($id,'htt_article_layout');
    $data=['mode'=>in_array($_POST['htt_quick'] ?? '',['auto','both','manual','off'],true)?$_POST['htt_quick']:'auto',
        'pdf'=>in_array($_POST['htt_pdf'] ?? '',['off','auto','file'],true)?$_POST['htt_pdf']:'off','points'=>[]];
    $pdf=absint($_POST['htt_file'] ?? 0);
    if ($pdf && get_post_type($pdf)==='attachment' && get_post_mime_type($pdf)==='application/pdf' && current_user_can('read_post',$pdf)) $data['file']=$pdf;
    foreach (['cover','images','numbers','site'] as $key) $data[$key]=!empty($_POST['htt_pdf_'.$key]);
    $raw=wp_unslash($_POST['htt_highlights'] ?? []);
    foreach ($raw['quote'] ?? [] as $i=>$quote) {
        $quote=sanitize_textarea_field($quote);
        if ($quote!=='') $data['points'][]=['heading'=>sanitize_text_field($raw['heading'][$i] ?? ''),'quote'=>$quote,'lesson'=>sanitize_textarea_field($raw['lesson'][$i] ?? '')];
    }
    update_post_meta($id,'htt_reading_tools',wp_slash($data));
});
