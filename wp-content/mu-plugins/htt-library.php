<?php
/**
 * Plugin Name: Hành Trình Tri Thức – Thư viện sách
 * Description: Quản lý sách, tác giả, thể loại và liên kết bài viết.
 */
namespace HTT\Library;
defined('ABSPATH') || exit;
require_once __DIR__.'/htt-library/book-settings.php';
require_once __DIR__.'/htt-library/author-settings.php';
require_once __DIR__.'/htt-library/author-fields.php';

add_action('init', function() {
    register_post_type('htt_book',[
        'labels'=>['name'=>'Sách','singular_name'=>'Sách','add_new_item'=>'Thêm sách','edit_item'=>'Chỉnh sửa sách','featured_image'=>'Bìa sách','set_featured_image'=>'Chọn bìa sách'],
        'public'=>true,'show_in_rest'=>true,'rewrite'=>false,'menu_icon'=>'dashicons-book-alt',
        'supports'=>['title','editor','thumbnail','excerpt'],
    ]);
    foreach ( ['htt_book_author'=>'Tác giả sách','htt_book_genre'=>'Thể loại sách'] as $key=>$label ) {
        register_taxonomy($key,'htt_book',[
            'label'=>$label,'hierarchical'=>true,'show_in_rest'=>true,'public'=>true,'rewrite'=>false,
        ]);
    }
});

function author_avatar_url($id,$size='thumbnail') {
    $image = (int) get_term_meta($id,'htt_avatar_id',true);
    return $image ? wp_get_attachment_image_url($image,$size) : get_term_meta($id,'htt_avatar',true);
}

add_action('admin_enqueue_scripts',function($page){
    if ($page !== 'term.php' || get_current_screen()->taxonomy !== 'htt_book_author' || !current_user_can('upload_files')) return;
    wp_enqueue_media();
    wp_enqueue_script('htt-author-avatar',plugins_url('htt-author-avatar.js',__FILE__),['media-editor'],filemtime(__DIR__.'/htt-author-avatar.js'),true);
});

add_action('htt_book_author_edit_form_fields',function($term){
    $url = author_avatar_url($term->term_id);
    ?>
    <tr class="form-field">
        <th><label for="htt-country">Quốc gia</label></th>
        <td><input type="text" id="htt-country" name="htt_country" value="<?php echo esc_attr(get_term_meta($term->term_id,'htt_country',true)); ?>"></td>
    </tr>
    <tr class="form-field">
        <th scope="row">Ảnh đại diện</th>
        <td id="htt-author-avatar">
            <?php wp_nonce_field('htt_author','htt_author_nonce',false); ?>
            <img alt="Ảnh đại diện tác giả" width="96" height="96" style="object-fit:cover;border-radius:50%"
                <?php if ($url) : ?>src="<?php echo esc_url($url); ?>"<?php else : ?>hidden<?php endif; ?>>
            <?php if (current_user_can('upload_files')) : ?>
                <input type="hidden" name="htt_avatar_id" value="">
                <p>
                    <button type="button" class="button" data-pick><?php echo $url ? 'Đổi ảnh' : 'Chọn ảnh'; ?></button>
                    <button type="button" class="button-link-delete" data-remove <?php if (!$url) echo 'hidden'; ?>>Gỡ ảnh</button>
                </p>
                <p class="description">Chọn ảnh từ thư viện hoặc tải ảnh mới lên. Nhấn Cập nhật để lưu.</p>
            <?php else : ?>
                <p class="description">Bạn cần quyền tải tệp lên để thay đổi ảnh.</p>
            <?php endif; ?>
        </td>
    </tr>
    <?php
});
add_action('edited_htt_book_author',function($id){
    if ( !current_user_can('edit_term',$id) || !valid('author') ) return;
    update_term_meta($id,'htt_country',sanitize_text_field(wp_unslash($_POST['htt_country'] ?? '')));
    // Empty means unchanged, including for authors with a legacy URL.
    $value = $_POST['htt_avatar_id'] ?? '';
    if (!current_user_can('upload_files') || !is_string($value) || !ctype_digit($value)) return;
    $image = (int) $value;
    if ($image) {
        if (get_post_type($image)!=='attachment' || !wp_attachment_is_image($image) || !current_user_can('read_post',$image)) return;
        update_term_meta($id,'htt_avatar_id',$image);
    } else {
        delete_term_meta($id,'htt_avatar_id');
    }
    delete_term_meta($id,'htt_avatar');
});

function valid($key) {
    if ( !isset($_POST['htt_'.$key.'_nonce']) ) return false;
    return wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['htt_'.$key.'_nonce'] ?? '')),'htt_'.$key);
}

add_shortcode('htt_book_details',function(){
    if (!is_singular('htt_book')) return '';
    $id=get_queried_object_id();
    $html='';
    foreach (['htt_year'=>'Năm xuất bản','htt_isbn'=>'ISBN'] as $key=>$label) {
        $value=get_post_meta($id,$key,true);
        if ($value) $html.='<p>'.esc_html($label.' · '.$value).'</p>';
    }
    $reviews=get_posts([
        'post_type'=>'post','post_status'=>'publish','has_password'=>false,
        'meta_key'=>'htt_book_id','meta_value'=>$id,'posts_per_page'=>20,
    ]);
    if (!$reviews) return $html;
    $html.='<h2>Bài viết về cuốn sách</h2><ul>';
    foreach ($reviews as $review) {
        $html.='<li><a href="'.esc_url(get_permalink($review)).'">'.esc_html(get_the_title($review)).'</a></li>';
    }
    return $html.'</ul>';
});

add_action('add_meta_boxes',function(){
    foreach (['htt_book'=>'Thông tin sách','post'=>'Sách liên quan','htt_quote'=>'Nơi hiển thị câu nói'] as $type=>$title) {
        add_meta_box('htt-library',$title,__NAMESPACE__.'\fields',$type,'side');
    }
});

function fields($post) {
    wp_nonce_field('htt_library','htt_library_nonce');
    if ( $post->post_type==='htt_book' ) {
        foreach (['year'=>'Năm xuất bản','isbn'=>'ISBN'] as $field=>$label) {
            printf('<p><label>%s<input class="widefat" name="htt_%s" value="%s"></label></p>',esc_html($label),esc_attr($field),esc_attr(get_post_meta($post->ID,'htt_'.$field,true)));
        }
        return;
    }
    $quote = $post->post_type==='htt_quote';
    if ( $quote ) {
        echo '<label><input type="checkbox" name="htt_home" '.checked(get_post_meta($post->ID,'htt_hide_home',true),'',false).'> Trang chủ</label><hr>';
        $options = wp_list_pluck(get_categories(['hide_empty'=>false]),'name','term_id');
    } else {
        $options = wp_list_pluck(get_posts(['post_type'=>'htt_book','posts_per_page'=>-1,'orderby'=>'title','order'=>'ASC']),'post_title','ID');
        echo '<p><a target="_blank" rel="noopener" href="'.esc_url(admin_url('post-new.php?post_type=htt_book')).'">Thêm sách mới</a> · Lưu bài và tải lại sau khi thêm sách.</p>';
    }
    $selected = get_post_meta($post->ID,$quote?'htt_quote_category':'htt_book_id',false);
    echo '<div style="max-height:240px;overflow:auto">';
    foreach ($options as $id=>$name) {
        echo '<div><label><input type="checkbox" name="htt_links[]" value="'.intval($id).'" '.checked(in_array($id,$selected),true,false).'> '.esc_html($name).'</label>';
        if (!$quote) episode_fields($post->ID,$id);
        echo '</div>';
    }
    echo '</div>';
}

add_action('save_post',function($id,$post){
    if ( !valid('library') || wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post',$id) ) return;
    if ( $post->post_type==='htt_book' ) {
        foreach (['htt_year','htt_isbn'] as $key) update_post_meta($id,$key,sanitize_text_field(wp_unslash($_POST[$key] ?? '')));
        return;
    }
    if ( !in_array($post->post_type,['htt_quote','post'],true) ) return;
    $quote = $post->post_type==='htt_quote';
    if ( $quote ) {
        if (isset($_POST['htt_home'])) delete_post_meta($id,'htt_hide_home');
        else update_post_meta($id,'htt_hide_home',1);
    }
    $key = $quote?'htt_quote_category':'htt_book_id';
    $links = [];
    foreach ( wp_parse_id_list(wp_unslash($_POST['htt_links'] ?? [])) as $link ) {
        if ( $link && ($quote ? term_exists($link,'category') : get_post_type($link)==='htt_book') ) $links[]=$link;
    }
    $old = get_post_meta($id,$key,false);
    foreach (array_diff($old,$links) as $link) delete_post_meta($id,$key,$link);
    foreach (array_diff($links,$old) as $link) add_post_meta($id,$key,$link);
    if (!$quote) save_episodes($id,$links,$old);
},10,2);

add_filter('comment_row_actions',function($actions,$comment){
    $id = $comment->comment_ID;
    if ( current_user_can('edit_comment',$id) && current_user_can('moderate_comments') ) {
        $url = admin_url('admin-post.php?action=htt_star&id='.$id);
        $actions['htt_star']='<a href="'.esc_url(wp_nonce_url($url,'htt_star_'.$id)).'">'.(get_comment_meta($id,'htt_star',true)?'Bỏ nổi bật':'★ Đánh dấu nổi bật').'</a>';
    }
    return $actions;
},10,2);

add_action('admin_post_htt_star',function(){
    $id = absint($_GET['id'] ?? 0);
    check_admin_referer('htt_star_'.$id);
    if ( !current_user_can('moderate_comments') || !current_user_can('edit_comment',$id) ) wp_die('Không có quyền.');
    if (get_comment_meta($id,'htt_star',true)) delete_comment_meta($id,'htt_star');
    else update_comment_meta($id,'htt_star',1);
    wp_safe_redirect(wp_get_referer() ?: admin_url('edit-comments.php'));
    exit;
});
