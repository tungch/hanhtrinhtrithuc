<?php
namespace HTT\Author;
use HTT\AuthorSettings as Settings;
defined('ABSPATH') || exit;

require_once __DIR__.'/queries.php';
require_once __DIR__.'/sections.php';

add_action('init',function(){
    register_block_type('htt/author-detail',['api_version'=>3,'render_callback'=>__NAMESPACE__.'\render']);
});
add_action('wp_enqueue_scripts',function(){
    if (!is_tax('htt_book_author')) return;
    $url=get_stylesheet_directory_uri().'/inc/';
    wp_enqueue_style('htt-category',$url.'category/category.css',[],filemtime(__DIR__.'/../category/category.css'));
    wp_enqueue_style('htt-author',$url.'author/detail.css',['htt-category'],filemtime(__DIR__.'/detail.css'));
    wp_enqueue_script('htt-author',$url.'author/detail.js',[],filemtime(__DIR__.'/detail.js'),true);
    $layout=Settings\layout(get_queried_object_id());
    if ($layout['quotes']['enabled']) {
        wp_enqueue_script('htt-quotes',get_stylesheet_directory_uri().'/assets/js/quotes.js',[],filemtime(__DIR__.'/../../assets/js/quotes.js'),true);
    }
});

function param($name) {
    return isset($_GET[$name]) && is_scalar($_GET[$name])?absint($_GET[$name]):0;
}

function trail($keepPages=true) {
    $args=[];
    $keys=['htt_origin','htt_author_row','htt_source_book','htt_source_post'];
    if ($keepPages) $keys=array_merge($keys,['au_books','au_posts','au_genre']);
    foreach ($keys as $key) {
        if (isset($_GET[$key])) $args[$key]=param($key);
    }
    return $args;
}

function author_url($term,$cat=0) {
    return add_query_arg(trail()+['htt_from'=>$cat],get_term_link($term,'htt_book_author'));
}

function back_link($data) {
    $book=param('htt_source_book');
    $post=param('htt_source_post');
    if ($post && isset($data['posts'][$post])) {
        $args=['htt_from'=>param('htt_origin')];
        if ($book && isset($data['posts'][$post][$book])) $args['htt_reading']=$book;
        return [add_query_arg($args,remove_query_arg('htt_author',get_permalink($post))),'Quay lại bài viết'];
    }
    if ($book && in_array($book,$data['books'],true)) {
        return [add_query_arg('htt_from',param('htt_origin'),get_permalink($book)),'Quay lại sách '.get_the_title($book)];
    }
    $origin=param('htt_origin');
    $cats=array_unique(array_merge([$origin,param('htt_from')],array_keys($data['categories'])));
    foreach ($cats as $cat) {
        if (!$cat || !get_term($cat,'category') || is_wp_error(get_term($cat,'category'))) continue;
        $rows=\HTT\Category\layout($cat);
        $index=param('htt_author_row');
        if ($origin===$cat && isset($rows[$index])) $rows=[$index=>$rows[$index]]+$rows;
        foreach ($rows as $i=>$row) {
            if ($row['enabled'] && $row['type']==='authors') {
                return [get_category_link($cat).'#htt-authors-'.$i,'Quay lại danh sách tác giả '.get_cat_name($cat)];
            }
        }
    }
    return [home_url('/'),'Về trang chủ'];
}

function render() {
    if (!is_tax('htt_book_author')) return '';
    $term=get_queried_object();
    $id=$term->term_id;
    $config=Settings\layout($id);
    $data=catalogue($id);
    $cat=0;
    if ($config['filters']['enabled']) {
        $requested=isset($_GET['htt_from'])?param('htt_from'):($config['filters']['auto']?param('htt_origin'):0);
        if (isset($data['categories'][$requested])) $cat=$requested;
    }
    [$books,$posts]=filtered($data,$cat);
    $args=trail()+['htt_from'=>$cat];
    $genreMap=genres($books);
    $base=get_term_link($term);
    $state=compact('id','term','config','data','cat','books','posts','args','genreMap','base');
    [$url,$label]=back_link($data);
    $html='<div class="hc au"><a class="au-back" href="'.esc_url($url).'">← '.esc_html($label).'</a>';
    if (!$config['profile']['enabled']) $html.='<h1>'.esc_html($term->name).'</h1>';
    foreach ($config['order'] as $type) {
        $row=$config[$type];
        if (!$row['enabled']) continue;
        $subtitle='';
        switch ($type) {
            case 'profile': $body=profile($state,$row); break;
            case 'filters': $body=filters($state,$row); break;
            case 'books':
                $subtitle='Sách của '.$term->name;
                $body=books($state,$row);
                break;
            case 'posts':
                $subtitle=($row['sort']==='old'?'Cũ nhất':'Mới nhất').' · '.count($posts).' bài viết';
                $body=articles($state,$row);
                break;
            case 'others': $body=other_authors($state,$row); break;
            case 'quotes': $body=htt_quotes_slider(['author_id'=>$id,'limit'=>$row['limit']]); break;
            case 'comments':
                $items=featured_comments($posts,$row['limit']);
                $body=$items?\HTT\Category\collection(['type'=>'comments'],[],$items):'';
                break;
            default: continue 2;
        }
        if (!$body && $config['hide_empty']) continue;
        $class='hc-section au-'.$type;
        if ($type==='comments') $class.=' hc-comments hc-layout-list';
        if ($type==='quotes') $class.=' hc-quotes';
        if ($type==='books') $class.=' hc-books';
        if ($type==='posts') $class.=' hc-posts';
        $style='--cols:'.(int)($row['columns'] ?? 1).';--mobile:'.(int)($row['mobile'] ?? 1);
        $html.='<section id="au-'.$type.'" class="'.$class.'" style="'.$style.'">';
        if ($type!=='profile') $html.='<header><h2>'.esc_html($row['title']).'</h2><span>'.esc_html($subtitle).'</span></header>';
        $html.=($body ?: '<p>Chưa có nội dung.</p>').'</section>';
    }
    return $html.'</div>';
}
