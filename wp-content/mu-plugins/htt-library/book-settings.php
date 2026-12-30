<?php
namespace HTT\Library;
defined('ABSPATH') || exit;

const BOOK_SWITCHES = [
    'cover'=>'Ảnh bìa','authors'=>'Tác giả','genre'=>'Thể loại','facts'=>'Thông số','intro'=>'Giới thiệu',
    'actions'=>'Nhóm nút chức năng','read'=>'Đọc tập đầu tiên','listen'=>'Nghe sách','preview'=>'Đọc thử 3D',
    'buy'=>'Mua sách','save'=>'Lưu sách','share'=>'Chia sẻ','reviews'=>'Bài viết về sách','related'=>'Sách khác',
];
const BOOK_FIELDS = [
    'pages'=>'Số trang','rating'=>'Đánh giá của biên tập viên (0–5)',
    'product'=>'ID sản phẩm WooCommerce của sách gốc','audio'=>'URL nghe sách',
];

function book_defaults() {
    return array_fill_keys(array_keys(BOOK_SWITCHES),true) + [
        'reviews_title'=>'Nội dung Review','reviews_cols'=>2,'reviews_mobile'=>2,
        'related_title'=>'Sách Đã Review Khác','related_cols'=>4,'related_mobile'=>2,
        'limit'=>4,'sort'=>'episode',
    ];
}

function book_settings($id=0) {
    $local = $id ? get_post_meta($id,'htt_book_layout',true) : [];
    return (is_array($local)?$local:[]) + (array)get_option('htt_book_layout',[]) + book_defaults();
}

function clean_layout($data) {
    $out=book_defaults();
    foreach ($out as $key=>$default) {
        $value=$data[$key] ?? null;
        if (is_bool($default)) $out[$key]=!empty($value);
        elseif (is_int($default)) {
            $max=$key==='limit'?12:(strpos($key,'mobile')!==false?2:4);
            $out[$key]=max(1,min($max,intval($value ?? $default)));
        } elseif ($key==='sort') $out[$key]=in_array($value,['episode','new','old'],true)?$value:'episode';
        else $out[$key]=sanitize_text_field($value ?? '') ?: $default;
    }
    return $out;
}

function layout_controls($settings) {
    foreach (BOOK_SWITCHES as $key=>$label) {
        printf('<label style="display:inline-block;margin:6px 20px 6px 0"><input type="checkbox" name="htt_book_layout[%s]" value="1" %s> %s</label>',esc_attr($key),checked($settings[$key],true,false),esc_html($label));
    }
    foreach (['reviews'=>'Bài viết','related'=>'Sách khác'] as $key=>$label) {
        echo '<p><strong>'.esc_html($label).'</strong></p>';
        printf('<label>Tiêu đề <input name="htt_book_layout[%s_title]" value="%s"></label> ',esc_attr($key),esc_attr($settings[$key.'_title']));
        foreach (['cols'=>'Cột máy tính','mobile'=>'Cột điện thoại'] as $field=>$text) {
            printf('<label>%s <input class="small-text" type="number" min="1" max="%d" name="htt_book_layout[%s]" value="%d"></label> ',esc_html($text),$field==='cols'?4:2,esc_attr($key.'_'.$field),$settings[$key.'_'.$field]);
        }
        if ($key==='reviews') {
            echo '<label>Thứ tự <select name="htt_book_layout[sort]">';
            foreach (['episode'=>'Theo số tập','new'=>'Mới nhất','old'=>'Cũ nhất'] as $value=>$text) {
                printf('<option value="%s" %s>%s</option>',esc_attr($value),selected($settings['sort'],$value,false),esc_html($text));
            }
            echo '</select></label>';
        } else printf('<label>Số sách <input class="small-text" type="number" min="1" max="12" name="htt_book_layout[limit]" value="%d"></label>',$settings['limit']);
    }
}

add_action('admin_init',function(){
    register_setting('htt_books','htt_book_layout',['sanitize_callback'=>__NAMESPACE__.'\clean_layout']);
});
add_action('admin_menu',function(){
    add_submenu_page('edit.php?post_type=htt_book','Bố cục trang sách','Bố cục trang sách','manage_options','htt-book-layout',function(){
        echo '<div class="wrap"><h1>Bố cục trang sách</h1><p>Mặc định cho tất cả sách. Các nút cần dữ liệu chỉ xuất hiện khi đã cấu hình.</p><form method="post" action="options.php">';
        settings_fields('htt_books');
        layout_controls(book_settings());
        submit_button();
        echo '</form></div>';
    });
});
add_action('add_meta_boxes_htt_book',function(){
    add_meta_box('htt-book-display','Dữ liệu và bố cục trang sách',function($post){
        wp_nonce_field('htt_display','htt_display_nonce');
        foreach (BOOK_FIELDS as $key=>$label) {
            $attrs=$key==='rating'?'type="number" min="0" max="5" step="0.1"':($key==='audio'?'type="url"':'type="number" min="1"');
            printf('<p><label>%s<input class="widefat" %s name="htt_detail[%s]" value="%s"></label></p>',esc_html($label),$attrs,esc_attr($key),esc_attr(get_post_meta($post->ID,'htt_'.$key,true)));
        }
        echo '<p>Để trống nếu chưa có dữ liệu. Đọc thử 3D dùng bản xem trước của bài viết được liên kết. Nút mua dùng sản phẩm sách gốc.</p>';
        echo '<label><input type="checkbox" name="htt_use_custom" value="1" '.checked(metadata_exists('post',$post->ID,'htt_book_layout'),true,false).'> Dùng bố cục riêng cho sách này</label>';
        echo '<details><summary>Chỉnh bố cục riêng</summary>';
        layout_controls(book_settings($post->ID));
        echo '</details>';
    },'htt_book','normal');
});
add_action('save_post_htt_book',function($id){
    if (!valid('display') || !current_user_can('edit_post',$id) || wp_is_post_autosave($id)) return;
    foreach (BOOK_FIELDS as $key=>$label) {
        $raw=trim(wp_unslash($_POST['htt_detail'][$key] ?? ''));
        if ($raw==='') {delete_post_meta($id,'htt_'.$key);continue;}
        if ($key==='audio') $value=esc_url_raw($raw,['http','https']);
        elseif ($key==='rating') $value=round(max(0,min(5,(float)$raw)),1);
        else $value=absint($raw);
        update_post_meta($id,'htt_'.$key,$value);
    }
    if (!empty($_POST['htt_use_custom'])) update_post_meta($id,'htt_book_layout',clean_layout(wp_unslash($_POST['htt_book_layout'] ?? [])));
    else delete_post_meta($id,'htt_book_layout');
});

function episode_fields($post,$book) {
    $episode=get_post_meta($post,'htt_episode_'.$book,true);
    printf('<div class="htt-episode"><label>Thứ tự tập <input class="small-text" type="number" min="1" name="htt_episode[%d][number]" value="%s"></label><label>Tên tập <input type="text" class="widefat" name="htt_episode[%d][title]" value="%s"></label></div>',
        $book,esc_attr($episode['number'] ?? ''),$book,esc_attr($episode['title'] ?? ''));
}
function save_episodes($id,$links,$old) {
    foreach (array_diff($old,$links) as $book) delete_post_meta($id,'htt_episode_'.$book);
    foreach ($links as $book) {
        if (!isset($_POST['htt_episode'][$book])) continue;
        $row=wp_unslash($_POST['htt_episode'][$book]);
        $number=absint($row['number'] ?? 0);
        $title=sanitize_text_field($row['title'] ?? '');
        if (!$number && !$title) delete_post_meta($id,'htt_episode_'.$book);
        else update_post_meta($id,'htt_episode_'.$book,['number'=>$number ?: '','title'=>$title]);
    }
}
add_action('admin_head-post.php',__NAMESPACE__.'\episode_style');
add_action('admin_head-post-new.php',__NAMESPACE__.'\episode_style');
function episode_style() {
    echo '<style>#htt-library .htt-episode{padding:8px 0 14px}#htt-library label:has(input[type=checkbox]:not(:checked)) + .htt-episode{display:none}</style>';
}
