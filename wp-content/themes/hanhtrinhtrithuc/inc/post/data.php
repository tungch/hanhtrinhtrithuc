<?php
namespace HTT\Article;
use HTT\Book;
defined('ABSPATH') || exit;

function reading_time($text) {
    $words=preg_split('/\s+/u',wp_strip_all_tags(strip_shortcodes($text)), -1,PREG_SPLIT_NO_EMPTY);
    return max(1,(int)ceil(count($words)/220)).' phút đọc';
}

function highlights($post,$tools) {
    $mode=$tools['mode'] ?? 'auto';
    if ($mode==='off') return [];
    $points=[];
    if ($mode!=='auto') {
        foreach ($tools['points'] ?? [] as $point) $points[$point['quote']]=$point;
    }
    if ($mode==='manual') return array_values($points);
    $heading='';
    $walk=function($blocks) use (&$walk,&$heading,&$points) {
        foreach ($blocks as $block) {
            $name=$block['blockName'];
            if ($name==='core/heading') $heading=wp_strip_all_tags($block['innerHTML']);
            elseif (in_array($name,['core/quote','core/pullquote'],true)) {
                $html=serialize_block($block);
                preg_match('~<cite\b[^>]*>(.*?)</cite>~is',$html,$source);
                $html=str_replace($source[0] ?? '','',$html);
                $quote=trim(html_entity_decode(wp_strip_all_tags(str_replace('</p>'," </p>",$html)),ENT_QUOTES,'UTF-8'));
                if ($quote!=='' && !isset($points[$quote])) $points[$quote]=[
                    'heading'=>$heading,'quote'=>$quote,'lesson'=>'','source'=>wp_strip_all_tags($source[1] ?? ''),
                ];
            } elseif ($block['innerBlocks']) $walk($block['innerBlocks']);
        }
    };
    $walk(parse_blocks($post->post_content));
    return array_values($points);
}

function author_books($authors) {
    if (!$authors) return [];
    return get_posts(['post_type'=>'htt_book','post_status'=>'publish','has_password'=>false,'fields'=>'ids','numberposts'=>-1,
        'tax_query'=>[['taxonomy'=>'htt_book_author','terms'=>array_keys($authors)]]]);
}

function context($post) {
    $cats=get_the_category($post->ID);
    $valid=[];
    foreach ($cats as $category) {
        $valid[]=$category->term_id;
        $valid=array_merge($valid,get_ancestors($category->term_id,'category'));
    }
    $from=absint($_GET['htt_from'] ?? 0);
    $cat=in_array($from,$valid,true)?$from:($cats[0]->term_id ?? 0);
    $books=[];
    $authors=[];
    foreach (get_post_meta($post->ID,'htt_book_id',false) as $id) {
        $book=get_post((int)$id);
        if (!$book || $book->post_type!=='htt_book' || $book->post_status!=='publish' || $book->post_password!=='') continue;
        $books[$book->ID]=$book;
        $terms=get_the_terms($book,'htt_book_author');
        if ($terms && !is_wp_error($terms)) foreach ($terms as $term) $authors[$term->term_id]=$term;
    }
    $selected=absint($_GET['htt_reading'] ?? 0);
    $author=absint($_GET['htt_author'] ?? 0);
    $categoryOrigin=$from && $cat===$from && !isset($books[$selected]);
    $bookId=isset($books[$selected])?$selected:(int)key($books);
    $args=$cat?['htt_from'=>$cat]:[];
    if (isset($_GET['htt_shelf'])) $args['htt_shelf']=absint($_GET['htt_shelf']);
    $back=$cat?get_category_link($cat):home_url('/');
    $label=$cat?get_cat_name($cat):'Trang chủ';
    $source='category';
    $sequence=[];
    $episode='';
    if ($bookId) {
        $books=[$bookId=>$books[$bookId]]+$books;
        $items=Book\reviews($bookId,'episode');
        foreach ($items as $item) {
            $sequence[]=$item['post']->ID;
            if ($post->ID===$item['post']->ID && $item['number']) {
                $episode='Tập '.$item['number'];
                if (array_column($items,'number')===range(1,count($items))) $episode.=' / '.count($items);
            }
        }
        if (!$categoryOrigin) {
            $source='book';
            $back=add_query_arg($args,get_permalink($bookId));
            $label=get_the_title($bookId);
            $args['htt_reading']=$bookId;
        }
    }
    if (isset($authors[$author])) {
        $source='author';
        $filter=$from===$cat?$cat:0;
        $back=\HTT\Author\author_url($authors[$author],$filter).'#au-posts';
        $label=$authors[$author]->name;
        $args=['htt_author'=>$author,'htt_from'=>$filter]+\HTT\Author\trail();
    }
    return compact('books','authors','cat','args','back','label','source','sequence','episode');
}

function links($id,$ctx) {
    $series=$ctx['source']==='book';
    $ids=$ctx['sequence'];
    if ($ctx['source']==='author') {
        $author=$ctx['args']['htt_author'];
        $data=\HTT\Author\catalogue($author);
        list(,$posts)=\HTT\Author\filtered($data,$ctx['args']['htt_from']);
        $ids=array_keys($posts);
        if (\HTT\AuthorSettings\layout($author)['posts']['sort']==='old') $ids=array_reverse($ids);
    } elseif (!$series) {
        $query=['post_type'=>'post','numberposts'=>-1,'post_status'=>'publish','has_password'=>false,'fields'=>'ids','orderby'=>['date'=>'DESC','ID'=>'DESC']];
        $query['cat']=$ctx['cat'];
        $ids=array_values(array_unique(get_posts($query)));
    }
    $pos=array_search($id,$ids,true);
    if ($pos===false) return '';
    $out='';
    foreach ([-1,1] as $step) {
        $next=$ids[$pos+$step] ?? 0;
        if ($step===1 && $series) $out.='<a class="ha-all" href="'.esc_url($ctx['back'].'#htt-episodes').'">Danh sách tập</a>';
        if (!$next) continue;
        $url=add_query_arg($ctx['args'],get_permalink($next));
        $text=($series?'Tập':'Bài').($step===1?' sau →':' trước');
        $out.='<a class="'.($step===1?'ha-next':'ha-prev').'" href="'.esc_url($url).'"><small>'.($step===-1?'← ':'').$text.'</small>'.esc_html(get_the_title($next)).'</a>';
    }
    return $out?'<nav class="ha-nav" aria-label="Điều hướng bài viết">'.$out.'</nav>':'';
}

function related_posts($id,$ctx) {
    $chosen=[];
    $fetch=function($args) use (&$chosen,$id) {
        if (count($chosen)>=4) return;
        $posts=get_posts($args+['post_type'=>'post','post_status'=>'publish','has_password'=>false,
            'post__not_in'=>array_merge([$id],array_keys($chosen)),'numberposts'=>4-count($chosen)]);
        foreach ($posts as $item) $chosen[$item->ID]=$item;
    };
    foreach ($ctx['sequence'] as $other) {
        if ($other!==$id && count($chosen)<4) $chosen[$other]=get_post($other);
    }
    if (count($chosen)<4 && $ctx['authors']) {
        $ids=author_books($ctx['authors']);
        if ($ids) $fetch(['meta_query'=>[['key'=>'htt_book_id','compare'=>'IN','value'=>$ids]]]);
    }
    $tags=wp_get_post_tags($id,['fields'=>'ids']);
    if ($tags && !is_wp_error($tags)) $fetch(['tag__in'=>$tags]);
    if ($ctx['cat']) $fetch(['cat'=>$ctx['cat']]);
    $fetch([]);
    return $chosen;
}
