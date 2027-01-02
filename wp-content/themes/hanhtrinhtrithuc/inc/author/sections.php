<?php
namespace HTT\Author;
use HTT\Library;
defined('ABSPATH') || exit;

function portrait($term,$large=false) {
    $url=Library\author_avatar_url($term->term_id,$large?'medium_large':'thumbnail');
    $picture=$url?'<img src="'.esc_url($url).'" alt="'.esc_attr($term->name).'" '.($large?'fetchpriority="high"':'loading="lazy"').'>':'';
    return '<div class="au-portrait"><span aria-hidden="true">'.esc_html(wp_html_excerpt($term->name,1)).'</span>'.$picture.'</div>';
}

function profile($s,$row) {
    $id=$s['id'];
    $labels=[];
    if ($row['role']) $labels[]=get_term_meta($id,'htt_author_role',true) ?: 'Tác giả sách';
    if ($row['country']) $labels[]=get_term_meta($id,'htt_country',true);
    if ($row['years']) {
        $birth=get_term_meta($id,'htt_author_birth',true);
        $death=get_term_meta($id,'htt_author_death',true);
        if ($birth && $death) $labels[]=$birth.' – '.$death;
        elseif ($birth || $death) $labels[]=$birth?'Sinh năm '.$birth:'Mất năm '.$death;
    }
    $specialty=get_term_meta($id,'htt_author_specialty',true);
    $fields=$specialty ?: implode(', ',array_slice(array_column($s['genreMap'],'name'),0,3));
    $html='<div class="au-intro'.($row['portrait']?' au-split':'').'">';
    if ($row['portrait']) $html.=portrait($s['term'],true);
    $html.='<div><div class="au-label">'.esc_html(implode(' · ',array_filter($labels))).'</div><h1>'.esc_html($s['term']->name).'</h1>';
    if ($row['stats']) {
        $html.='<dl><div><dt>Tác phẩm</dt><dd>'.count($s['books']).' cuốn sách</dd></div>';
        $html.='<div><dt>Bài và tập review</dt><dd>'.count($s['posts']).' bài viết</dd></div>';
        if ($fields) $html.='<div><dt>'.($specialty?'Chuyên môn':'Thể loại').'</dt><dd>'.esc_html($fields).'</dd></div>';
        $html.='</dl>';
    }
    if ($row['bio'] && $s['term']->description) $html.='<div class="au-bio">'.wp_kses_post(wpautop($s['term']->description)).'</div>';
    return $html.'</div></div>';
}

function link_button($url,$title,$active) {
    return '<a class="au-chip" '.($active?'aria-current="true" ':'').'href="'.esc_url($url).'">'.esc_html($title).'</a>';
}

function filters($s,$row) {
    $cats=$s['data']['categories'];
    if (!$cats) return '';
    $options=[0=>'Tất cả'];
    $terms=get_terms(['taxonomy'=>'category','include'=>array_keys($cats),'hide_empty'=>false,'orderby'=>'name']);
    if (!is_wp_error($terms)) $options+=wp_list_pluck($terms,'name','term_id');
    $html='<div class="hc-filters">';
    foreach ($options as $id=>$name) {
        $count=$id?count($cats[$id]):count($s['data']['posts']);
        $html.=link_button(add_query_arg(trail(false)+['htt_from'=>$id],$s['base']),$name.($row['counts']?' · '.$count:''),$s['cat']===$id);
    }
    return $html.'</div>';
}

// Each URL is usable without JS. The browser can refresh just the selected section.
function page_args($s) {
    return $s['args']+['au_books'=>param('au_books'),'au_posts'=>param('au_posts'),'au_genre'=>param('au_genre')];
}

function page_slice($s,$row,$key,$ids) {
    $offset=max(1,param('au_'.$key));
    $count=$row['limit']*min($offset,max(1,(int)ceil(count($ids)/$row['limit'])));
    if (!$row['more']) $count=$row['limit'];
    $more='';
    if ($row['more'] && $count<count($ids)) {
        $args=page_args($s);
        $args['au_'.$key]=$offset+1;
        $more='<a class="au-chip au-more" data-au-load href="'.esc_url(add_query_arg($args,$s['base']).'#au-'.$key).'">Xem thêm</a>';
    }
    return [array_slice($ids,0,$count),$more];
}

function books($s,$row) {
    $ids=$s['books'];
    if (!$ids) return '';
    $html='';
    if ($row['filter'] && $s['genreMap']) {
        $genre=param('au_genre');
        if (!isset($s['genreMap'][$genre])) $genre=0;
        $args=page_args($s);
        unset($args['au_books']);
        $html.='<div class="hc-filters">';
        foreach ([0=>['name'=>'Tất cả']]+$s['genreMap'] as $id=>$item) {
            $args['au_genre']=$id;
            $html.=link_button(add_query_arg($args,$s['base']).'#au-books',$item['name'],$id===$genre);
        }
        $html.='</div>';
        if ($genre) $ids=array_values(array_intersect($ids,array_keys($s['genreMap'][$genre]['books'])));
    }
    if ($row['sort']==='year') {
        update_meta_cache('post',$ids);
        usort($ids,function($a,$b){
            return [(int)get_post_meta($b,'htt_year',true),$b] <=> [(int)get_post_meta($a,'htt_year',true),$a];
        });
    } elseif ($row['sort']!=='new') {
        $ids=get_posts(['post_type'=>'htt_book','post__in'=>$ids,'post_status'=>'publish','fields'=>'ids','numberposts'=>-1,
            'orderby'=>$row['sort']==='title'?'title':'modified','order'=>$row['sort']==='title'?'ASC':'DESC']);
    }
    [$visible,$more]=page_slice($s,$row,'books',$ids);
    $html.='<div class="hc-grid">';
    foreach ($visible as $id) {
        $url=add_query_arg(['htt_author'=>$s['id']]+$s['args'],get_permalink($id));
        $html.=\HTT\Category\book_card(get_post($id),$url,[],$row['genre']?'htt_book_genre':'');
    }
    return $html.'</div>'.$more;
}

function articles($s,$row) {
    if (!$s['posts']) return '';
    $ids=array_keys($s['posts']);
    if ($row['sort']==='old') $ids=array_reverse($ids);
    [$visible,$more]=page_slice($s,$row,'posts',$ids);
    $html='<div class="hc-grid">';
    $items=get_posts(['post_type'=>'post','post_status'=>'publish','has_password'=>false,'post__in'=>$visible,'orderby'=>'post__in','numberposts'=>count($visible)]);
    foreach ($items as $article) {
        $id=$article->ID;
        $category=get_the_category($id);
        $label=$category[0]->name ?? 'Bài viết';
        $title=get_the_title($article);
        if (count($s['posts'][$id])===1) {
            $book=key($s['posts'][$id]);
            $episode=get_post_meta($id,'htt_episode_'.$book,true);
            if (!empty($episode['number'])) $label='Tập '.(int)$episode['number'];
            if (!empty($episode['title'])) $title=$episode['title'];
        }
        $url=add_query_arg(['htt_author'=>$s['id']]+$s['args'],get_permalink($article));
        $excerpt=$article->post_excerpt ?: wp_strip_all_tags(strip_shortcodes($article->post_content));
        $html.='<article><a href="'.esc_url($url).'">'.get_the_post_thumbnail($article,'large',['class'=>'hc-photo']);
        $html.=\HTT\ReviewAudio\badge($article);
        $html.='<small>'.esc_html($label).' · '.esc_html(get_the_date('d/m/Y',$article)).'<span> · '.esc_html(\HTT\Article\reading_time($article->post_content)).'</span></small>';
        $html.='<h3>'.esc_html($title).'</h3><p>'.esc_html(wp_trim_words($excerpt,45)).'</p></a></article>';
    }
    return $html.'</div>'.$more;
}

function other_authors($s,$row) {
    $items=others($s['id'],$s['cat'],$row['limit']);
    if (!$items) return '';
    $html='<div class="hc-grid au-'.esc_attr($row['sort']).'">';
    foreach ($items as $item) {
        $id=(int)$item->term_id;
        $term=get_term($id,'htt_book_author');
        if (!$term || is_wp_error($term)) continue;
        $role=get_term_meta($id,'htt_author_role',true) ?: get_term_meta($id,'htt_author_specialty',true);
        $args=array_intersect_key($s['args'],array_flip(['htt_origin','htt_author_row','htt_from']));
        $html.='<a href="'.esc_url(add_query_arg($args,get_term_link($term))).'">'.portrait($term);
        $html.='<span><strong>'.esc_html($term->name).'</strong><small>'.esc_html($role ?: $item->total.' cuốn sách').'</small></span></a>';
    }
    return $html.'</div>';
}
