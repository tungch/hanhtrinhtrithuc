<?php
namespace HTT\Category;
defined('ABSPATH') || exit;

add_filter('category_template_hierarchy',function($templates){
    if ( !is_paged() && layout(get_queried_object_id()) ) array_unshift($templates,'category-htt-sections.php');
    return $templates;
});

add_action('wp_enqueue_scripts',function(){
    if ( !is_category() || is_paged() ) return;
    $rows = array_filter(layout(get_queried_object_id()),function($r){return $r['enabled'];});
    if (!$rows) return;
    assets('category');
    if (in_array('quotes',array_column($rows,'type'),true)) {
        wp_enqueue_script('htt-quotes',get_stylesheet_directory_uri().'/assets/js/quotes.js',[],filemtime(get_stylesheet_directory().'/assets/js/quotes.js'),true);
    }
});

function cards($query,$row,$from=0) {
    $html='';
    foreach ($query->posts as $article) {
        $text = wp_strip_all_tags(strip_shortcodes($article->post_content));
        $meta = [];
        if ($row['date']) $meta[]=get_the_date('',$article);
        if ($row['reading']) $meta[]=max(1,ceil(count(preg_split('/\s+/u',$text))/220)).' phút đọc';
        $url=get_permalink($article);
        if ($from) $url=add_query_arg('htt_from',$from,$url);
        $html.='<article><a href="'.esc_url($url).'">';
        if ($row['image']) $html.=get_the_post_thumbnail($article,'large',['class'=>'hc-photo']);
        $html.=\HTT\ReviewAudio\badge($article);
        $html.='<small>'.esc_html(implode(' · ',$meta)).'</small><h3>'.esc_html(get_the_title($article)).'</h3></a>';
        if ($row['excerpt']) $html.='<p>'.esc_html(wp_trim_words($article->post_excerpt ?: $text,28)).'</p>';
        $html.='</article>';
    }
    return $html;
}

function page_response() {
    $id=absint($_GET['category'] ?? 0);
    $index=absint($_GET['section'] ?? 0);
    $row=layout($id)[$index] ?? null;
    if (!$id || !$row || !$row['enabled'] || !in_array($row['type'],['posts','tags'],true)) wp_send_json_error(null,404);
    $page=max(1,min(10000,intval($_GET['number'] ?? 1)));
    $tag=$row['type']==='tags'?absint($_GET['tag'] ?? 0):0;
    $ids=scope($id,$row);
    if ($row['type']==='tags') {
        if (!$tag || !in_array($tag,array_column(aggregate($ids,$row),'ID'))) wp_send_json_error(null,404);
        $row=normalize(['type'=>'posts']);
    }
    $q=articles($ids,$row,$page,$tag);
    wp_send_json_success(['html'=>cards($q,$row,$id),'more'=>$page<$q->max_num_pages]);
}
add_action('wp_ajax_htt_category_page',__NAMESPACE__.'\page_response');
add_action('wp_ajax_nopriv_htt_category_page',__NAMESPACE__.'\page_response');

function more_button($hidden=false) {
    return '<button type="button" data-more '.($hidden?'hidden':'').'>Xem thêm</button>';
}

function book_card($book,$url,$terms=[],$taxonomy='htt_book_author') {
    $names=$taxonomy?get_the_terms($book,$taxonomy):[];
    $names=$names && !is_wp_error($names)?implode(', ',wp_list_pluck($names,'name')):'';
    $cover=get_the_post_thumbnail($book,'medium_large') ?: '<span>'.esc_html($book->post_title).'</span>';
    return '<a data-genres="'.esc_attr(implode(' ',wp_list_pluck($terms,'term_id'))).'" href="'.esc_url($url).'"><div class="hc-cover">'.$cover.'</div><h3>'.esc_html($book->post_title).'</h3><small>'.esc_html($names).'</small></a>';
}

function collection($row,$ids,$items=null) {
    $type=$row['type'];
    if ($items===null) $items=aggregate($ids,$row);
    $cards=[];
    $genres=[];
    foreach ($items as $item) {
        $id=(int)$item->ID;
        if ($type==='books') {
            $book=get_post($id);
            if (!$book || $book->post_status!=='publish') continue;
            $terms=get_the_terms($id,'htt_book_genre') ?: [];
            if (is_wp_error($terms)) $terms=[];
            $genres+=wp_list_pluck($terms,'name','term_id');
            $url=add_query_arg(['htt_from'=>get_queried_object_id(),'htt_shelf'=>$row['index']],get_permalink($book));
            $cards[]=book_card($book,$url,$terms);
        } elseif ($type==='comments') {
            $comment=get_comment($id);
            if (!$comment || $comment->comment_approved!=='1') continue;
            $name=$comment->comment_author ?: 'Bạn đọc';
            $initial=wp_html_excerpt($name,1);
            $avatar='<span class="hc-avatar" aria-hidden="true">'.esc_html($initial).'</span>';
            $date = get_comment_date('d/m/Y',$comment);
            $time = get_comment_time('H:i',false,true,$comment);
            $timestamp = get_comment_time('c',true,false,$comment);
            $title = get_the_title($comment->comment_post_ID) ?: 'Xem bài viết';
            $cards[] = '<article><div class="hc-comment-meta">'
                . '<strong>'.$avatar.'<span>'.esc_html($name).'</span></strong>'
                . '<time datetime="'.esc_attr($timestamp).'">'.esc_html($date).'<span>'.esc_html($time).'</span></time>'
                . '</div><p>'.esc_html(wp_trim_words($comment->comment_content,45)).'</p>'
                . '<div class="hc-comment-source"><span>Nguồn bài viết:</span> '
                . '<a href="'.esc_url(get_comment_link($comment)).'">'.esc_html($title).'</a></div></article>';
        } else {
            $term=get_term($id,$type==='tags'?'post_tag':'htt_book_author');
            if (!$term || is_wp_error($term)) continue;
            $name=esc_html($term->name);
            $count=intval($item->total);
            if ($type==='tags') {
                $cards[]='<button type="button" aria-pressed="false" data-tag="'.$id.'">'.$name.' <small>'.$count.'</small></button>';
            } else {
                $avatar=\HTT\Library\author_avatar_url($id);
                $picture=$avatar?'<img loading="lazy" src="'.esc_url($avatar).'" alt="">':'';
                $url=add_query_arg(['htt_origin'=>get_queried_object_id(),'htt_author_row'=>$row['index']],get_term_link($term));
                $cards[]='<a href="'.esc_url($url).'">'.$picture.'<span>'.$name.'<small>'.$count.' cuốn sách</small></span></a>';
            }
        }
    }
    if (!$cards) return '';
    if ($type==='tags') return '<div class="hc-filters">'.implode('',$cards).'</div><div class="hc-grid hc-results" aria-live="polite"></div>'.more_button(true);
    $bar='';
    if ($genres && $row['filters']) {
        $bar='<div class="hc-filters"><button type="button" aria-pressed="true" data-genre="">Tất cả</button>';
        foreach ($genres as $id=>$name) $bar.='<button type="button" aria-pressed="false" data-genre="'.intval($id).'">'.esc_html($name).'</button>';
        $bar.='</div>';
    }
    if ($type==='authors' && $row['layout']==='marquee') {
        $output='';
        foreach (array_chunk($cards,(int)ceil(count($cards)/$row['rows'])) as $group) {
            $output.='<div class="hc-track"><div>'.implode('',$group).'</div></div>';
        }
        return $output;
    }
    return $bar.'<div class="hc-grid">'.implode('',$cards).'</div>';
}

function content($row,$id) {
    switch ($row['type']) {
        case 'hero':
            $bg=$row['background']?'<img class="hc-bg" src="'.esc_url($row['background']).'" alt="">':'';
            return $bg.htt_category_image().'<h1>'.esc_html($row['title'] ?: get_cat_name($id)).'</h1>'.($row['subtitle']?'<p>'.esc_html($row['subtitle']).'</p>':wp_kses_post(category_description($id)));
        case 'newsletter':
            if ( !preg_match('/^\[([a-zA-Z0-9_-]+)(?:\s+[^\[\]]*)?\]$/D',$row['form'],$match)
                || $match[1]==='htt_category_sections' || !shortcode_exists($match[1]) ) return '';
            return do_shortcode($row['form']);
        case 'quotes':
            $args=['limit'=>$row['limit'],'interval'=>$row['interval']*1000];
            $html=htt_quotes_slider($args+['category_id'=>$id]);
            return !$html && $row['fallback']?htt_quotes_slider($args):$html;
        case 'posts':
            $q=articles(scope($id,$row),$row);
            if (!$q->posts) return '';
            return '<div class="hc-grid hc-results" aria-live="polite">'.cards($q,$row).'</div>'.($row['more'] && $q->max_num_pages>1?more_button():'');
        default:
            return collection($row,scope($id,$row));
    }
}

// Render the complete grid directly. The core shortcode block runs wpautop
// on the expanded markup and splits a book link into separate grid cells.
add_action('init',function(){
    register_block_type('htt/category-sections',[
        'api_version'=>3,
        'render_callback'=>__NAMESPACE__.'\\render_sections',
    ]);
});
add_shortcode('htt_category_sections',__NAMESPACE__.'\\render_sections');

function render_sections(){
    if (!is_category()) return '';
    $id=get_queried_object_id();
    $html='';
    foreach(layout($id) as $i=>$row) {
        if (!$row['enabled']) continue;
        $row['index']=$i;
        $body=content($row,$id);
        if (!$body && $row['hideEmpty']) continue;
        $title='';
        if ($row['type']!=='hero') {
            $title='<header><h2>'.esc_html($row['title']).'</h2><span>'.esc_html($row['subtitle']).'</span></header>';
        }
        $class='hc-section hc-'.$row['type'].' hc-layout-'.$row['layout'];
        $anchor=$row['type']==='books'?' id="htt-shelf-'.intval($i).'"':'';
        if ($row['type']==='authors') $anchor=' id="htt-authors-'.intval($i).'"';
        $html.='<section'.$anchor.' class="'.esc_attr($class).'" data-section="'.intval($i).'" style="--cols:'.intval($row['columns']).';--mobile:'.intval($row['mobile']).'">'.$title.($body ?: '<p>Chưa có nội dung.</p>').'</section>';
    }
    return '<div class="hc" data-category="'.intval($id).'" data-url="'.esc_url(admin_url('admin-ajax.php')).'">'.($html ?: '<p>Chưa có nội dung.</p>').'</div>';
}
