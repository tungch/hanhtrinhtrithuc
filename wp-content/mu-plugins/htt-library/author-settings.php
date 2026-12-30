<?php
namespace HTT\AuthorSettings;
defined('ABSPATH') || exit;

const SECTIONS=[
    'profile'=>'Giới thiệu tác giả','filters'=>'Chuyên mục','books'=>'Tác phẩm của tác giả',
    'posts'=>'Các tập và nội dung review','quotes'=>'Trích dẫn','comments'=>'Bình luận nổi bật','others'=>'Tác giả khác',
];
const FLAGS=[
    'profile'=>['portrait'=>'Ảnh chân dung','country'=>'Quốc gia','role'=>'Nghề nghiệp','years'=>'Năm sinh và mất','stats'=>'Thống kê','bio'=>'Tiểu sử'],
    'filters'=>['auto'=>'Chọn theo nguồn truy cập','counts'=>'Hiện số bài viết'],
    'books'=>['genre'=>'Hiện thể loại','filter'=>'Lọc theo thể loại','more'=>'Xem thêm'],
    'posts'=>['more'=>'Xem thêm'],
];
const SORTS=[
    'books'=>['new'=>'Mới đăng','updated'=>'Mới cập nhật','year'=>'Năm xuất bản mới nhất','title'=>'Tên sách'],
    'posts'=>['new'=>'Mới nhất','old'=>'Cũ nhất'],
    'others'=>['grid'=>'Lưới','list'=>'Danh sách'],
];

function defaults() {
    $out=['hide_empty'=>true,'order'=>array_keys(SECTIONS)];
    foreach (SECTIONS as $key=>$title) {
        $row=['enabled'=>!in_array($key,['quotes','comments'],true),'title'=>$title];
        foreach (FLAGS[$key] ?? [] as $flag=>$label) $row[$flag]=$flag!=='filter';
        if (isset(SORTS[$key])) {
            $row['sort']=$key==='others'?'grid':'new';
            $row['columns']=['books'=>4,'posts'=>2,'others'=>3][$key];
            $row['mobile']=$key==='others'?1:2;
        }
        if (!in_array($key,['profile','filters'],true)) $row['limit']=$key==='books'?8:6;
        $out[$key]=$row;
    }
    return $out;
}

function clean($data) {
    $out=defaults();
    $out['hide_empty']=!empty($data['hide_empty']);
    $order=array_filter((array)($data['order'] ?? []),'is_string');
    $out['order']=array_values(array_unique(array_merge(array_intersect($order,$out['order']),$out['order'])));
    foreach (SECTIONS as $key=>$label) {
        $input=$data[$key] ?? [];
        foreach ($out[$key] as $field=>$default) {
            $value=$input[$field] ?? $default;
            if (is_bool($default)) $value=!empty($input[$field]);
            elseif ($field==='title') $value=sanitize_text_field($value) ?: $label;
            elseif ($field==='sort') $value=isset(SORTS[$key][$value])?$value:$default;
            else $value=max(1,min((int)$value,['columns'=>6,'mobile'=>2,'limit'=>48][$field]));
            $out[$key][$field]=$value;
        }
    }
    return $out;
}

function layout($id=0) {
    $config=$id?get_term_meta($id,'htt_author_layout',true):null;
    if (!is_array($config)) $config=get_option('htt_author_layout');
    return is_array($config)?array_replace_recursive(defaults(),$config):defaults();
}

function checkbox($name,$value,$text) {
    printf('<label><input type="checkbox" name="%s" value="1" %s> %s</label>',esc_attr($name),checked($value,true,false),esc_html($text));
}

function controls($config) {
    echo '<div class="htt-author-builder">';
    checkbox('htt_author_layout[hide_empty]',$config['hide_empty'],'Ẩn các mục trống');
    echo '<p>Kéo tay nắm hoặc dùng nút Lên, Xuống để đổi thứ tự.</p><div class="hau-sort">';
    foreach ($config['order'] as $key) {
        $row=$config[$key];
        $prefix='htt_author_layout['.$key.']';
        echo '<div class="hau-row"><input type="hidden" name="htt_author_layout[order][]" value="'.esc_attr($key).'">';
        echo '<div class="hau-top"><span class="hau-grip">⠿</span>';
        checkbox($prefix.'[enabled]',$row['enabled'],SECTIONS[$key]);
        echo '<button class="button" type="button" data-up>Lên</button><button class="button" type="button" data-down>Xuống</button></div>';
        echo '<details><summary>Thiết lập</summary>';
        if ($key!=='profile') printf('<p><label>Tiêu đề <input type="text" name="%s[title]" value="%s"></label></p>',esc_attr($prefix),esc_attr($row['title']));
        foreach (FLAGS[$key] ?? [] as $flag=>$label) checkbox($prefix.'['.$flag.']',$row[$flag],$label);
        echo '<p>';
        foreach (['limit'=>['Số lượng',48],'columns'=>['Cột máy tính',6],'mobile'=>['Cột điện thoại',2]] as $field=>$option) {
            if (isset($row[$field])) printf('<label>%s <input type="number" class="small-text" name="%s[%s]" min="1" max="%d" value="%d"></label>',esc_html($option[0]),esc_attr($prefix),esc_attr($field),$option[1],$row[$field]);
        }
        if (isset(SORTS[$key])) {
            echo '<label>'.($key==='others'?'Kiểu':'Thứ tự').' <select name="'.esc_attr($prefix).'[sort]">';
            foreach (SORTS[$key] as $value=>$label) printf('<option value="%s" %s>%s</option>',esc_attr($value),selected($row['sort'],$value,false),esc_html($label));
            echo '</select></label>';
        }
        echo '</p></details></div>';
    }
    echo '</div></div>';
}

add_action('admin_init',function(){
    register_setting('htt_author_options','htt_author_layout',['sanitize_callback'=>__NAMESPACE__.'\clean']);
});
add_action('admin_menu',function(){
    $GLOBALS['htt_author_settings_page']=add_submenu_page('edit.php?post_type=htt_book','Bố cục trang tác giả','Bố cục trang tác giả','manage_options','htt-author-layout',function(){
        echo '<div class="wrap"><h1>Bố cục trang tác giả</h1><form action="options.php" method="post">';
        settings_fields('htt_author_options');
        controls(layout());
        submit_button();
        echo '</form></div>';
    });
});
add_action('admin_enqueue_scripts',function($hook){
    $edit=$hook==='term.php' && get_current_screen()->taxonomy==='htt_book_author';
    if (!$edit && $hook!==($GLOBALS['htt_author_settings_page'] ?? null)) return;
    if ($edit) wp_enqueue_editor();
    wp_enqueue_script('htt-author-admin',plugins_url('author-admin.js',__FILE__),['jquery-ui-sortable'],filemtime(__DIR__.'/author-admin.js'),true);
    wp_add_inline_style('common','.htt-author-builder{max-width:760px}.hau-row{background:white;border:1px solid #c3c4c7;margin:8px 0;padding:12px}.hau-top{display:flex;align-items:center;gap:8px}.hau-top label{flex:1;font-weight:600}.hau-grip{font-size:22px;cursor:move}.hau-row summary{cursor:pointer;color:#2271b1;margin-top:6px}.hau-row label{display:inline-block;margin:4px 12px 4px 0}.hau-row input.small-text{width:5em}');
});
