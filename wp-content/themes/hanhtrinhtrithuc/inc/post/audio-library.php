<?php
namespace HTT\ReviewAudio;
defined('ABSPATH') || exit;

function progress_key($id,$url) {
    return 'htt.audio.'.get_current_blog_id().'.'.$id.'.'.md5($url);
}

function book_list($id,$items,$origin) {
    $opt=options();
    if (!$opt['enabled'] || !$opt['playlist']) return;
    // Editorial display order can differ from the listening sequence.
    usort($items,function($a,$b){
        return [$a['number'] ?: PHP_INT_MAX,$a['post']->post_date,$a['post']->ID]
            <=> [$b['number'] ?: PHP_INT_MAX,$b['post']->post_date,$b['post']->ID];
    });
    render_list(array_column(array_column($items,'post'),'ID'),$id,$origin['args'],0);
}

function article_list($post,$ctx) {
    if (!$ctx['sequence'] || (count($ctx['books'])>1 && $ctx['source']!=='book')) return;
    render_list($ctx['sequence'],key($ctx['books']),$ctx['args'],$post->ID);
}

function render_list($ids,$book,$args,$current) {
    $opt=options();
    $rows=[];
    foreach ($ids as $id) {
        $post=get_post($id);
        if (!$post || $post->post_status!=='publish' || !($data=recording($post))) continue;
        $episode=get_post_meta($id,'htt_episode_'.$book,true);
        $title=$data['title'] ?: ($episode['title'] ?? '');
        $label=empty($episode['number'])?'':'Tập '.absint($episode['number']).' · ';
        $url=add_query_arg(['htt_reading'=>$book]+$args,get_permalink($post)).'#review-audio';
        $key=$opt['resume']?progress_key($id,$data['url']):'';
        $rows[]='<li><a href="'.esc_url($url).'" data-episode="'.(int)$id.'" data-progress="'.esc_attr($key).'"'
            .($id===$current?' aria-current="true"':'').'><span>'.esc_html($label.($title ?: get_the_title($post))).'</span>'
            .'<small>'.esc_html($opt['duration']?duration($data['seconds']):'').'</small></a></li>';
    }
    if (!$rows || ($current && count($rows)<2)) return;
    $base=get_stylesheet_directory_uri().'/inc/post/playlist.';
    wp_enqueue_script('htt-playlist',$base.'js',[],filemtime(__DIR__.'/playlist.js'),true);
    echo '<div class="hr-library">';
    if (!$current) echo '<div class="hr-continue"></div>';
    echo '<details><summary>Danh sách phát · '.count($rows).' tập</summary><ol>'.implode('',$rows).'</ol></details></div>';
}

add_action('wp_enqueue_scripts',function(){
    if (!is_singular(['htt_book','post']) || !options()['playlist'] || !options()['enabled']) return;
    if (is_singular('post') && !recording(get_queried_object())) return;
    wp_enqueue_style('htt-playlist',get_stylesheet_directory_uri().'/inc/post/playlist.css',[],filemtime(__DIR__.'/playlist.css'));
});
