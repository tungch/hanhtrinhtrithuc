<?php
namespace HTT\Book;

use HTT\Category as Category;
use HTT\Library as Library;
defined('ABSPATH') || exit;

add_action('init',function(){
    register_block_type('htt/book-detail',['api_version'=>3,'render_callback'=>__NAMESPACE__.'\render']);
});

add_action('wp_enqueue_scripts',function(){
    if (!is_singular('htt_book')) return;
    $url=get_stylesheet_directory_uri().'/inc/';
    wp_enqueue_style('htt-category',$url.'category/category.css',[],filemtime(__DIR__.'/../category/category.css'));
    wp_enqueue_style('htt-book-detail',$url.'book/detail.css',['htt-category'],filemtime(__DIR__.'/detail.css'));
    wp_enqueue_script('htt-book-detail',$url.'book/detail.js',[],filemtime(__DIR__.'/detail.js'),true);
});

function reviews($id,$sort) {
    $posts=get_posts([
        'post_type'=>'post','post_status'=>'publish','has_password'=>false,
        'meta_key'=>'htt_book_id','meta_value'=>$id,'posts_per_page'=>-1,
        'orderby'=>['date'=>$sort==='new'?'DESC':'ASC','ID'=>'ASC'],
    ]);
    $items=[];
    foreach ($posts as $position=>$post) {
        $meta=get_post_meta($post->ID,'htt_episode_'.$id,true);
        $items[]=['post'=>$post,'number'=>absint($meta['number'] ?? 0),'title'=>$meta['title'] ?? '','position'=>$position];
    }
    if ($sort==='episode') {
        usort($items,function($a,$b){
            return [$a['number'] ?: PHP_INT_MAX,$a['position']] <=> [$b['number'] ?: PHP_INT_MAX,$b['position']];
        });
    }
    return $items;
}

// Pass only numeric category and section identifiers through the reading journey.
function origin($items) {
    $from=absint($_GET['htt_from'] ?? 0);
    $index=absint($_GET['htt_shelf'] ?? 0);
    $categories=$from?[$from]:[];
    foreach ($items as $item) {
        foreach (get_the_category($item['post']->ID) as $term) {
            $categories[]=$term->term_id;
            $categories=array_merge($categories,get_ancestors($term->term_id,'category'));
        }
    }
    foreach (array_unique($categories) as $id) {
        $layout=Category\layout($id);
        if ($id===$from && isset($layout[$index])) $layout=[$index=>$layout[$index]]+$layout;
        foreach ($layout as $i=>$row) {
            if (!$row['enabled'] || $row['type']!=='books') continue;
            return [
                'url'=>get_category_link($id).'#htt-shelf-'.$i,
                'label'=>$row['title'] ?: get_cat_name($id),
                'args'=>['htt_from'=>$id,'htt_shelf'=>$i],
                'scope'=>Category\scope($id,$row),
            ];
        }
    }
    $term=$categories?get_category(reset($categories)):null;
    return ['url'=>$term && !is_wp_error($term)?get_category_link($term):home_url('/'),
        'label'=>$term && !is_wp_error($term)?$term->name:'Trang chủ','args'=>[],'scope'=>[]];
}

function related($id,$limit,$scope) {
    $books=[];
    $fetch=function($args) use (&$books,$id,$limit) {
        if (count($books)>=$limit) return;
        $next=get_posts($args+[
            'post_type'=>'htt_book','post_status'=>'publish','has_password'=>false,
            'posts_per_page'=>$limit-count($books),'post__not_in'=>array_merge([$id],array_keys($books)),
            'orderby'=>['date'=>'DESC','ID'=>'DESC'],
        ]);
        foreach ($next as $book) $books[$book->ID]=$book;
    };
    foreach (['htt_book_genre','htt_book_author'] as $taxonomy) {
        $terms=get_the_terms($id,$taxonomy);
        if ($terms && !is_wp_error($terms)) {
            $fetch(['tax_query'=>[['taxonomy'=>$taxonomy,'terms'=>wp_list_pluck($terms,'term_id')]]]);
        }
    }
    if ($scope && count($books)<$limit) {
        $shelf=Category\aggregate($scope,['type'=>'books','limit'=>$limit+1,'mode'=>'mixed']);
        // WP_Query ignores post__not_in when post__in is present.
        $remaining=array_diff(array_column($shelf,'ID'),[$id],array_keys($books));
        if ($remaining) $fetch(['post__in'=>array_values($remaining),'orderby'=>'post__in','post__not_in'=>[]]);
    }
    $fetch([]);
    return $books;
}

function episode_url($post,$id,$origin) {
    return add_query_arg(['htt_reading'=>$id]+$origin['args'],get_permalink($post));
}

add_filter('render_block_core/post-title',function($html){
    if (!is_singular('post') || empty($_GET['htt_reading']) || get_the_ID()!==get_queried_object_id()) return $html;
    $id=absint($_GET['htt_reading']);
    if (!in_array($id,get_post_meta(get_the_ID(),'htt_book_id',false)) || get_post_type($id)!=='htt_book'
        || get_post_status($id)!=='publish' || post_password_required($id)) return $html;
    $url=add_query_arg(['htt_from'=>absint($_GET['htt_from'] ?? 0),'htt_shelf'=>absint($_GET['htt_shelf'] ?? 0)],get_permalink($id));
    return '<a class="hb-return" href="'.esc_url($url).'">← Quay lại sách '.esc_html(get_the_title($id)).'</a>'.$html;
});

function render() {
    if (!is_singular('htt_book')) return '';
    $id=get_queried_object_id();
    if (post_password_required($id)) return get_the_password_form($id);
    $settings=Library\book_settings($id);
    $items=reviews($id,$settings['sort']);
    $origin=origin($items);
    $backUrl=$origin['url'];
    $backLabel=$origin['label'];
    $authorId=\HTT\Author\param('htt_author');
    if ($authorId && has_term($authorId,'htt_book_author',$id)) {
        $returnAuthor=get_term($authorId,'htt_book_author');
        $backUrl=\HTT\Author\author_url($returnAuthor,\HTT\Author\param('htt_from')).'#au-books';
        $backLabel=$returnAuthor->name;
    }
    $title=get_the_title($id);
    $cover=$settings['cover']?get_the_post_thumbnail($id,'large',['loading'=>'eager']):'';
    $genre=$settings['genre']?get_the_term_list($id,'htt_book_genre','',', '):'';
    $names=[];
    if ($settings['authors']) {
        $terms=get_the_terms($id,'htt_book_author');
        if ($terms && !is_wp_error($terms)) foreach ($terms as $term) {
            $url=add_query_arg(['htt_source_book'=>$id,'htt_origin'=>\HTT\Author\param('htt_from')],get_term_link($term));
            $names[]='<a href="'.esc_url($url).'">'.esc_html($term->name).'</a>';
        }
    }
    $authors=implode(', ',$names);
    $rating=get_post_meta($id,'htt_rating',true);
    $pages=get_post_meta($id,'htt_pages',true);
    $isbn=get_post_meta($id,'htt_isbn',true);
    $facts=array_filter([
        'Đánh giá'=>$rating!==''?number_format_i18n((float)$rating,1).' / 5':'',
        'Độ dài'=>$pages?number_format_i18n($pages).' trang':'',
        'Xuất bản'=>get_post_meta($id,'htt_year',true),
        'Nội dung'=>$items?count($items).' tập':'',
    ]);
    $others=$settings['related']?related($id,$settings['limit'],$origin['scope']):[];
    ob_start();
    require __DIR__.'/view.php';
    return ob_get_clean();
}
