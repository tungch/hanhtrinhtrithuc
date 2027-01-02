<?php
namespace HTT\ReviewAudio;
defined('ABSPATH') || exit;

const FLAGS=[
    'enabled'=>'Bật Audio Review','duration'=>'Hiển thị thời lượng','reader'=>'Hiển thị người đọc',
    'speed'=>'Điều chỉnh tốc độ','resume'=>'Ghi nhớ vị trí nghe','desktop'=>'Mini Player trên máy tính',
    'mobile'=>'Mini Player trên điện thoại','session'=>'Điều khiển từ màn hình khóa',
    'badges'=>'Hiện nhãn audio trong danh sách','next'=>'Tự chuyển sang tập có audio tiếp theo cùng sách',
    'download'=>'Hiện liên kết tải audio',
    'playlist'=>'Danh sách phát theo sách','timer'=>'Hẹn giờ tắt',
    'stats'=>'Thống kê lượt nghe theo bài',
    'global'=>'Trình phát toàn website','seamless'=>'Giữ phiên nghe khi chuyển trang nội dung',
    'listeningOnly'=>'Chỉ chuyển trang bằng AJAX khi có phiên nghe',
    'away'=>'Hiện Mini Player trên trang khác','expand'=>'Mở rộng Mini Player',
    'recent'=>'Ghi nhớ bài nghe gần nhất','skip'=>'Nút tập trước và sau',
    'pauseOther'=>'Tạm dừng khi mở bài có bản thu khác',
];
const RATES=['0.75','1','1.25','1.5','1.75','2'];

function options() {
    return (array)get_option('htt_review_options',[])+['next'=>false,'download'=>false,'pauseOther'=>false,
        'step'=>15,'rate'=>'1','position'=>'tools']+array_fill_keys(array_keys(FLAGS),true);
}

add_action('admin_init',function(){
    register_setting('htt_article','htt_review_options',['sanitize_callback'=>function($raw){
        $out=[];
        foreach (FLAGS as $key=>$label) $out[$key]=!empty($raw[$key]);
        $out['position']=in_array($raw['position'] ?? '',['tools','image','body'],true)?$raw['position']:'tools';
        $out['step']=in_array((int)($raw['step'] ?? 0),[5,10,15,30],true)?(int)$raw['step']:15;
        $out['rate']=in_array($raw['rate'] ?? '',RATES,true)?$raw['rate']:'1';
        return $out;
    }]);
});

function controls() {
    $data=options();
    echo '<hr><h2>Audio Review</h2><p>Áp dụng chung cho các bài có bản thu. Tùy chọn tải chỉ điều khiển việc hiển thị liên kết.</p>';
    foreach (FLAGS as $key=>$label) {
        if ($key==='global') echo '<h3>Trình phát toàn website</h3><p>Điều hướng liên tục áp dụng cho trang nội dung trong cùng tab. Tải lại trang và chuyển sang thanh toán sẽ kết thúc phiên nghe.</p>';
        \HTT\Article\check_field("htt_review_options[$key]",$data[$key],$label);
    }
    echo '<p>';
    \HTT\Article\select_field('Thời gian tua','htt_review_options[step]',$data['step'],[5=>'5 giây',10=>'10 giây',15=>'15 giây',30=>'30 giây']);
    \HTT\Article\select_field('Tốc độ mặc định','htt_review_options[rate]',$data['rate'],array_combine(RATES,RATES));
    \HTT\Article\select_field('Vị trí','htt_review_options[position]',$data['position'],['tools'=>'Dưới thanh công cụ','image'=>'Dưới ảnh đại diện','body'=>'Trước nội dung trong cột đọc']);
    echo '</p>';
}

function duration($seconds) {
    return $seconds?gmdate($seconds>=3600?'H:i:s':'i:s',$seconds):'';
}

add_action('add_meta_boxes_post',function(){
    add_meta_box('htt-review-audio','Audio Review',__NAMESPACE__.'\fields','post','normal','high');
});

function fields($post) {
    $data=(array)get_post_meta($post->ID,'htt_review_audio',true);
    $file=absint($data['file'] ?? 0);
    wp_nonce_field('htt_audio_save','htt_audio_nonce',false);
    \HTT\Article\check_field('htt_review[enabled]',$data['enabled'] ?? true,'Hiện trình phát khi có bản thu');
    echo '<p>';
    \HTT\Article\select_field('Nguồn audio','htt_review[source]',$data['source'] ?? 'file',['file'=>'Thư viện Media','url'=>'URL bên ngoài']);
    ?>
    </p>
    <div data-source="file">
        <input type="hidden" name="htt_review[file]" value="<?php echo $file; ?>" data-url="<?php echo esc_url($file?wp_get_attachment_url($file):''); ?>">
        <button type="button" class="button" data-pick-audio>Chọn audio</button>
        <button type="button" class="button" data-clear-audio>Bỏ chọn</button>
        <span data-filename><?php echo esc_html($file?get_the_title($file):''); ?></span>
    </div>
    <div data-source="url">
        <label>URL trực tiếp đến tệp âm thanh
        <input type="url" class="widefat" placeholder="https://audio.example.com/tap-01.mp3" name="htt_review[url]" value="<?php echo esc_attr($data['url'] ?? ''); ?>"></label>
    </div>
    <p><button type="button" class="button" data-check-audio>Kiểm tra và nghe thử</button>
        <span role="status"></span></p>
    <audio controls hidden preload="none" style="max-width:100%"></audio>
    <p><label>Thời lượng (phút:giây hoặc giờ:phút:giây)
        <input type="text" name="htt_review[time]" size="10" placeholder="24:36" pattern="([0-9]{1,2}:)?[0-9]{1,2}:[0-5][0-9]" value="<?php echo esc_attr(duration($data['seconds'] ?? 0)); ?>"></label></p>
    <?php
    foreach (['reader'=>'Người đọc','title'=>'Tiêu đề tùy chỉnh'] as $key=>$label) {
        printf('<p><label>%s<input class="widefat" type="text" name="htt_review[%s]" value="%s"></label></p>',$label,$key,esc_attr($data[$key] ?? ''));
    }
}

add_action('save_post_post',function($id){
    if (wp_is_post_autosave($id) || wp_is_post_revision($id) || !current_user_can('edit_post',$id)
        || !wp_verify_nonce($_POST['htt_audio_nonce'] ?? '','htt_audio_save') || !is_array($_POST['htt_review'] ?? null)) return;
    $input=array_filter(wp_unslash($_POST['htt_review']),'is_scalar');
    $source=($input['source'] ?? '')==='url'?'url':'file';
    $file=absint($input['file'] ?? 0);
    if (!$file || get_post_type($file)!=='attachment' || !wp_attachment_is('audio',$file) || !current_user_can('read_post',$file)) $file=0;
    $url=trim($input['url'] ?? '');
    $url=preg_match('~^https?://~i',$url) && wp_parse_url($url,PHP_URL_HOST)?esc_url_raw($url,['https','http']):'';
    $seconds=0;
    $time=trim($input['time'] ?? '');
    if (preg_match('/^(?:([0-9]{1,2}):)?([0-9]{1,2}):([0-5][0-9])$/',$time,$m)) {
        $seconds=(int)$m[1]*3600+(int)$m[2]*60+(int)$m[3];
    }
    if ($source==='file' && $file) $seconds=wp_get_attachment_metadata($file)['length'] ?? $seconds;
    $data=compact('file','url','source');
    $data['seconds']=min(86399,absint($seconds));
    $data['enabled']=!empty($input['enabled']);
    foreach (['reader','title'] as $key) $data[$key]=sanitize_text_field($input[$key] ?? '');
    if (!$file && !$url && !$data['reader'] && !$data['title']) delete_post_meta($id,'htt_review_audio');
    else update_post_meta($id,'htt_review_audio',wp_slash($data));
});

function recording($post) {
    if (!options()['enabled'] || !$post || $post->post_password!=='') return null;
    $data=get_post_meta($post->ID,'htt_review_audio',true);
    if (empty($data['enabled'])) return null;
    if ($data['source']==='file') {
        $file=$data['file'];
        $data['url']=$file && get_post_status($file)!=='trash' && wp_attachment_is('audio',$file)?wp_get_attachment_url($file):'';
    }
    return $data['url']?$data:null;
}

require_once __DIR__.'/audio-player.php';
require_once __DIR__.'/audio-library.php';
require_once __DIR__.'/audio-stats.php';
