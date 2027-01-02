<?php
namespace HTT\Article;
defined('ABSPATH') || exit;
require_once __DIR__.'/settings.php';
require_once __DIR__.'/data.php';
require_once __DIR__.'/audio.php';

add_action('init',function(){
    register_block_type('htt/article',['api_version'=>3,'render_callback'=>__NAMESPACE__.'\article']);
    register_block_type('htt/article-related',['api_version'=>3,'render_callback'=>__NAMESPACE__.'\related']);
});

function current_article() {
    static $cache=[];
    if (!is_singular('post')) return null;
    $post=get_queried_object();
    if (!isset($cache[$post->ID])) {
        $ctx=context($post);
        $cache[$post->ID]=[$post,$ctx,settings($post->ID,$ctx['cat'])];
    }
    return $cache[$post->ID];
}

add_action('wp_enqueue_scripts',function(){
    if (!is_singular('post')) return;
    $url=get_stylesheet_directory_uri().'/inc/post/';
    wp_enqueue_style('htt-post',$url.'detail.css',[],filemtime(__DIR__.'/detail.css'));
    wp_enqueue_script('htt-post',$url.'detail.js',[],filemtime(__DIR__.'/detail.js'),true);
    [$post,$ctx,$layout]=current_article();
    $tools=get_post_meta($post->ID,'htt_reading_tools',true);
    if ($layout['pdf'] && ($tools['pdf'] ?? '')==='auto' && !post_password_required($post)) {
        wp_enqueue_script('htt-pdf',$url.'pdf.js',['htt-post'],filemtime(__DIR__.'/pdf.js'),true);
    }
});

add_filter('render_block_core/comments',function($html){
    if (!is_singular('post')) return $html;
    [$post,$ctx,$layout]=current_article();
    return $layout['comments'] && !post_password_required($post)?$html:'';
});
add_filter('post_link',function($link,$post){
    if (!is_admin() && $post->post_type==='post' && !is_feed()) {
        if (is_category()) return add_query_arg('htt_from',get_queried_object_id(),$link);
        if (is_tax('htt_book_author')) return add_query_arg('htt_author',get_queried_object_id(),$link);
    }
    return $link;
},10,2);

function article() {
    if (!is_singular('post')) return '';
    [$article,$ctx,$layout]=current_article();
    $id=$article->ID;
    if (post_password_required($article)) return get_the_password_form($article);
    $tools=(array)get_post_meta($id,'htt_reading_tools',true);
    $points=$layout['quick']?highlights($article,$tools):[];
    $minutes=reading_time($article->post_content);
    $shortTime=reading_time(implode(' ',array_map(function($point){return implode(' ',$point);},$points)));
    $image=$layout['image']!=='off'?get_the_post_thumbnail($id,'full',['loading'=>'eager','fetchpriority'=>'high']):'';
    $preview=$layout['preview'] && htt_book3d_enabled($id)?htt_book3d_iframe_url($id):'';
    $media=$layout['media']?get_post_meta($id,'htt_video_url',true):'';
    if ($layout['media'] && !$media && count($ctx['books'])===1) {
        $media=get_post_meta(key($ctx['books']),'htt_audio',true);
    }
    $pdf=$layout['pdf']?($tools['pdf'] ?? 'off'):'off';
    $file=absint($tools['file'] ?? 0);
    $pdfUrl=$pdf==='file' && $file && get_post_mime_type($file)==='application/pdf'?wp_get_attachment_url($file):'';
    $bio=get_userdata($article->post_author);
    $cat=$ctx['cat'];
    $share=$layout['share']?htt_share_buttons():'';
    $columns=$layout['columns'];
    $toolsUrl=get_stylesheet_directory_uri().'/inc/post/';
    ob_start();
    require __DIR__.'/view.php';
    return ob_get_clean();
}

function related() {
    if (!is_singular('post')) return '';
    [$post,$ctx,$layout]=current_article();
    if (!$layout['related'] || post_password_required($post)) return '';
    $posts=related_posts($post->ID,$ctx);
    if (!$posts) return '';
    $out='<section class="ha-related"><h2>Bài viết liên quan</h2><div>';
    foreach ($posts as $item) {
        $url=get_permalink($item);
        if ($ctx['source']==='book' && in_array($item->ID,$ctx['sequence'],true)) $url=add_query_arg($ctx['args'],$url);
        $out.='<a href="'.esc_url($url).'">'.get_the_post_thumbnail($item,'large').'<small>'.esc_html(get_the_date('d/m/Y',$item)).'</small><h3>'.esc_html(get_the_title($item)).'</h3></a>';
    }
    return $out.'</div></section>';
}
