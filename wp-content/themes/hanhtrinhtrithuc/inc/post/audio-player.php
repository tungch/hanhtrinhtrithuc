<?php
namespace HTT\ReviewAudio;
defined('ABSPATH') || exit;

function supported_page() {
    if (is_preview() || is_customize_preview() || is_404() || is_feed() ||
        (is_singular() && post_password_required()) ||
        (function_exists('is_woocommerce') && (is_woocommerce() || is_cart() || is_checkout() || is_account_page()))) return false;
    return is_singular(['post','htt_book']) || is_tax('htt_book_author') || is_category() || is_search() || is_home() || is_front_page();
}

add_action('wp_enqueue_scripts',function(){
    $options=options();
    if (!$options['enabled']) return;
    $base=get_stylesheet_directory_uri().'/inc/post/audio.';
    $global=$options['global'] && $options['seamless'] && supported_page();
    if ($global) {
        wp_enqueue_script('htt-listening',$base.'navigation.js',[],filemtime(__DIR__.'/audio.navigation.js'),false);
        wp_add_inline_script('htt-listening','window.httListening='.wp_json_encode([
            'only'=>$options['listeningOnly'],'recent'=>$options['recent'] && $options['resume'],
            'site'=>home_url('/'),'theme'=>get_stylesheet_directory_uri().'/',
        ],JSON_HEX_TAG).';','before');
    }
    if ((!$global || $options['listeningOnly']) && (!is_singular('post') || !recording(get_queried_object()))) return;
    wp_enqueue_style('htt-review',$base.'css',[],filemtime(__DIR__.'/audio.css'));
    wp_enqueue_script('htt-playlist',get_stylesheet_directory_uri().'/inc/post/playlist.js',[],filemtime(__DIR__.'/playlist.js'),true);
    wp_enqueue_script('htt-review',$base.'js',[],filemtime(__DIR__.'/audio.js'),true);
});

function headphones() {
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 16v-4a9 9 0 0 1 18 0v4M3 14h5v7H6a3 3 0 0 1-3-3zm18 0h-5v7h2a3 3 0 0 0 3-3z"/></svg>';
}

function badge($post) {
    $opt=options();
    if (!$opt['badges'] || !($data=recording($post))) return '';
    $time=$opt['duration']?duration($data['seconds']):'';
    return '<span class="hr-badge" aria-label="Có bản thu review">'.headphones().esc_html($time ?: 'Audio').'</span>';
}

function next_episode($id,$ctx,$step=1) {
    $pos=array_search($id,$ctx['sequence'],true);
    if ($pos===false || (count($ctx['books'])>1 && $ctx['source']!=='book')) return null;
    $ids=$step===1?array_slice($ctx['sequence'],$pos+1):array_reverse(array_slice($ctx['sequence'],0,$pos));
    foreach ($ids as $next) {
        if (!recording(get_post($next))) continue;
        return ['id'=>$next,'url'=>add_query_arg(['htt_reading'=>key($ctx['books'])]+$ctx['args'],get_permalink($next)).'#review-audio'];
    }
    return null;
}

function player($position,$post,$ctx) {
    $opt=options();
    if ($position!==$opt['position'] || !($data=recording($post))) return;
    $opt['id']=$post->ID;
    $opt['forward']=($opt['skip'] || $opt['next'])?next_episode($post->ID,$ctx):null;
    $opt['previous']=$opt['skip']?next_episode($post->ID,$ctx,-1):null;
    $opt['next']=$opt['next']?$opt['forward']:null;
    $opt['bookTitle']=$ctx['books']?get_the_title(key($ctx['books'])):'';
    $opt['authors']=implode(', ',array_column($ctx['authors'],'name'));
    $title=$data['title'] ?: get_the_title($post);
    $reader=$opt['reader']?$data['reader']:'';
    $step=$opt['step'];
    $opt['key']=progress_key($post->ID,$data['url']);
    $opt['report']=$opt['stats'] && $post->post_status==='publish'?report_config($post->ID):null;
    $opt['cover']=get_the_post_thumbnail_url($post,'thumbnail') ?: '';
    ?>
    <section id="review-audio" class="hr-player" aria-label="Nghe bài review"
        data-config="<?php echo esc_attr(wp_json_encode($opt)); ?>" data-src="<?php echo esc_url($data['url']); ?>">
        <audio preload="none"></audio>
        <div class="hr-heading">
            <?php echo headphones(); ?><strong>Nghe bài review</strong>
            <?php if ($reader) : ?><span>Giọng đọc · <?php echo esc_html($reader); ?></span><?php endif; ?>
            <?php if ($opt['download']) : ?><a href="<?php echo esc_url($data['url']); ?>" download>Tải audio</a><?php endif; ?>
        </div>
        <div class="hr-title"><?php echo esc_html($title); ?></div>
        <div class="hr-controls" hidden>
            <div class="hr-buttons">
            <?php foreach ([-1,1] as $direction) : ?>
                <?php if ($direction===1) : ?>
                    <button type="button" class="hr-play" aria-label="Phát">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M6 3v18L21 12Z"/><path d="M5 4h5v16H5zM14 4h5v16h-5z"/>
                        </svg>
                    </button>
                <?php endif; ?>
                <button type="button" data-jump="<?php echo $direction*$step; ?>" aria-label="<?php echo ($direction<0?'Lùi ':'Tiến ').$step.' giây'; ?>">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path transform="<?php echo $direction<0?'translate(32 0) scale(-1 1)':'scale(1)'; ?>" d="M21 2v6h-6m6 0a12 12 0 1 0 6 7"/>
                    </svg><?php echo $step; ?>
                </button>
            <?php endforeach; ?>
            </div>
            <div class="hr-track">
                <input type="range" min="0" step="1" value="0" max="0" disabled aria-label="Vị trí nghe">
                <div><span class="hr-current">0:00</span>
                <?php if ($opt['duration']) : ?><span class="hr-length"><?php echo esc_html(duration($data['seconds'])); ?></span><?php endif; ?></div>
            </div>
            <?php if ($opt['speed']) : ?><select aria-label="Tốc độ nghe">
                <?php foreach (RATES as $rate) printf('<option value="%s" %s>%s×</option>',$rate,selected($opt['rate'],$rate,false),$rate); ?>
            </select><?php endif; ?>
            <button type="button" class="hr-mute" aria-label="Tắt tiếng" aria-pressed="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 9h4l5-4v14l-5-4H3zM16 8q4 4 0 8M19 5q7 7 0 14"/></svg>
            </button>
        </div>
        <div class="hr-resume" hidden><span></span> <button type="button">Nghe từ đầu</button></div>
        <div class="hr-message" role="status"></div>
        <div class="hr-notice" role="status"></div>
        <?php if ($opt['timer']) : ?>
        <div class="hr-sleep">
            <label>Hẹn giờ tắt
                <select data-sleep>
                    <option value="">Tắt hẹn giờ</option>
                    <?php foreach ([5,10,15,30,45,60] as $minutes) printf('<option value="%d">%d phút</option>',$minutes,$minutes); ?>
                    <option value="end">Hết tập này</option>
                </select>
            </label>
            <span data-countdown></span>
        </div>
        <?php endif; ?>
        <?php if ($opt['playlist']) article_list($post,$ctx); ?>
        <noscript><a href="<?php echo esc_url($data['url']); ?>">Mở bản thu</a></noscript>
    </section>
    <?php
}
