<?php
namespace HTT\ReviewAudio;
defined('ABSPATH') || exit;

function stats_table() {
    global $wpdb;
    return $wpdb->prefix.'htt_audio_daily';
}

// Aggregate by site-local date and article. No individual listener records.
function setup_stats() {
    if (get_option('htt_audio_schema')==='1') return true;
    global $wpdb;
    $table=stats_table();
    $charset=$wpdb->get_charset_collate();
    $success=$wpdb->query("CREATE TABLE IF NOT EXISTS $table (
        listen_day date NOT NULL,
        post_id bigint unsigned NOT NULL,
        plays bigint unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY (listen_day,post_id)
    ) $charset");
    if ($success===false) return false;
    update_option('htt_audio_schema','1',false);
    return true;
}

add_action('admin_init',function(){
    if (!wp_doing_ajax() && current_user_can('manage_options') && options()['stats']) setup_stats();
});

function report_config($id) {
    return ['url'=>admin_url('admin-ajax.php','relative'),'id'=>$id,'site'=>get_current_blog_id(),
        'token'=>wp_hash('htt-review-play:'.$id)];
}

function count_play($id,$token) {
    global $wpdb;
    if (!$id || !options()['stats'] || !hash_equals(report_config($id)['token'],$token)) return false;
    $post=get_post($id);
    if (!$post || $post->post_type!=='post' || $post->post_status!=='publish' || !recording($post)) return false;
    if (!setup_stats()) return false;
    $table=stats_table();
    return false!==$wpdb->query($wpdb->prepare(
        "INSERT INTO $table (listen_day,post_id,plays) VALUES (%s,%d,1)
         ON DUPLICATE KEY UPDATE plays=plays+1",current_time('Y-m-d'),$id
    ));
}

function receive_play() {
    $id=$_POST['id'] ?? '';
    $token=$_POST['token'] ?? '';
    if (!is_string($id) || !ctype_digit($id) || !is_string($token) || !count_play((int)$id,$token)) {
        wp_send_json_error(null,400);
    }
    wp_send_json_success();
}
add_action('wp_ajax_htt_review_play',__NAMESPACE__.'\receive_play');
add_action('wp_ajax_nopriv_htt_review_play',__NAMESPACE__.'\receive_play');

add_action('admin_menu',function(){
    add_posts_page('Thống kê Audio Review','Thống kê Audio Review','manage_options','htt-audio-stats',__NAMESPACE__.'\stats_page');
});

function stats_page() {
    if (!current_user_can('manage_options')) return;
    global $wpdb;
    echo '<div class="wrap"><h1>Thống kê Audio Review</h1>';
    if (!options()['stats'] || !options()['enabled']) echo '<p>Đang tắt tính năng ghi nhận lượt nghe trong Bố cục trang bài viết.</p>';
    if (!setup_stats()) {
        echo '<p>Không thể tạo bảng thống kê. Kiểm tra quyền tạo bảng của tài khoản cơ sở dữ liệu WordPress.</p></div>';
        return;
    }
    $periods=['1'=>'Hôm nay','7'=>'7 ngày','30'=>'30 ngày','90'=>'90 ngày','all'=>'Toàn bộ'];
    $period=$_GET['days'] ?? '30';
    if (!is_string($period) || !isset($periods[$period])) $period='30';
    echo '<p>Một lượt được tính sau 10 giây phát thực tế hoặc khi nghe hết một bản ngắn hơn. Cùng bài trên cùng trình duyệt được tính tối đa một lần trong 30 phút nếu có bộ nhớ cục bộ. Số liệu ước tính theo múi giờ website.</p>';
    foreach ($periods as $days=>$label) {
        $url=add_query_arg(['page'=>'htt-audio-stats','days'=>$days],admin_url('edit.php'));
        echo '<a class="button '.selected_class($period,$days).'" href="'.esc_url($url).'">'.esc_html($label).'</a> ';
    }
    $table=stats_table();
    $where='';
    if ($period!=='all') {
        $first=current_datetime()->modify('-'.((int)$period-1).' days')->format('Y-m-d');
        $where=$wpdb->prepare('WHERE listen_day >= %s',$first);
    }
    $totals=$wpdb->get_row("SELECT SUM(plays) plays, COUNT(DISTINCT post_id) articles FROM $table $where");
    echo '<h2>'.esc_html(number_format_i18n((int)$totals->plays)).' lượt nghe · '.(int)$totals->articles.' bài viết</h2>';
    if (!$totals->articles) {
        echo '<p>Chưa có lượt nghe trong khoảng thời gian này.</p></div>';
        return;
    }
    $page=isset($_GET['paged']) && is_string($_GET['paged'])?absint($_GET['paged']):1;
    $pages=(int)ceil($totals->articles/25);
    $page=min($pages,max(1,$page));
    $offset=($page-1)*25;
    $rows=$wpdb->get_results("SELECT post_id, SUM(plays) total, MAX(listen_day) recent
        FROM $table $where GROUP BY post_id ORDER BY total DESC,post_id ASC LIMIT 25 OFFSET $offset");
    echo '<table class="widefat striped"><thead><tr><th>Bài viết</th><th>Lượt nghe</th><th>Ngày nghe gần nhất</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $id=(int)$row->post_id;
        $url=get_edit_post_link($id);
        $label=esc_html(get_the_title($id) ?: 'Bài #'.$id);
        echo '<tr><td>'.($url?'<a href="'.esc_url($url).'">'.$label.'</a>':$label).'</td><td>'
            .esc_html(number_format_i18n($row->total)).'</td><td>'.esc_html($row->recent).'</td></tr>';
    }
    echo '</tbody></table>';
    echo wp_kses_post(paginate_links(['base'=>add_query_arg('paged','%#%'),'format'=>'','total'=>$pages,'current'=>$page]));
    echo '</div>';
}

function selected_class($period,$days) {
    return $period===(string)$days?'button-primary':'';
}
