<?php
namespace HTT\Author;
defined('ABSPATH') || exit;

// Cache only IDs and counts. Names, images and titles are read from WordPress at render time.
function cached($params,$callback) {
    $key='htt_author_'.md5(serialize($params));
    $version=get_option('htt_category_generation','0');
    $cache=get_transient($key);
    if (is_array($cache) && $cache['version']===$version) return $cache['result'];
    $result=$callback();
    set_transient($key,['version'=>$version,'result'=>$result],HOUR_IN_SECONDS);
    return $result;
}

foreach (['added','updated','deleted'] as $op) {
    add_action($op.'_term_meta',function($mid,$id,$key){
        if ($key==='htt_author_specialty') \HTT\Category\changed();
    },10,3);
    add_action($op.'_post_meta',function($mid,$id,$key){
        if ($key==='htt_year') \HTT\Category\changed();
    },10,3);
}

function catalogue($author) {
    return cached(['catalogue',$author],function() use ($author){
        global $wpdb;
        $books=$wpdb->get_col($wpdb->prepare(
            "SELECT b.ID FROM $wpdb->posts b
             INNER JOIN $wpdb->term_relationships r ON r.object_id=b.ID
             INNER JOIN $wpdb->term_taxonomy t ON t.term_taxonomy_id=r.term_taxonomy_id
             WHERE b.post_type='htt_book' AND b.post_status='publish' AND b.post_password=''
               AND t.taxonomy='htt_book_author' AND t.term_id=%d
             ORDER BY b.post_date DESC,b.ID DESC",$author));
        $books=array_map('intval',$books);
        $posts=$categories=[];
        if (!$books) return compact('books','posts','categories');
        $ids=implode(',',$books);
        $rows=$wpdb->get_results(
            "SELECT p.ID,m.meta_value AS book,ct.term_id AS category
             FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID
             JOIN $wpdb->term_relationships rel ON rel.object_id=p.ID
             JOIN $wpdb->term_taxonomy ct ON ct.term_taxonomy_id=rel.term_taxonomy_id
             WHERE p.post_type='post' AND p.post_status='publish' AND p.post_password=''
             AND m.meta_key='htt_book_id' AND m.meta_value IN ($ids) AND ct.taxonomy='category'
             ORDER BY p.post_date DESC,p.ID DESC");
        $branches=[];
        foreach ($rows as $row) {
            $id=(int)$row->ID;
            $book=(int)$row->book;
            $cat=(int)$row->category;
            $posts[$id][$book]=$book;
            if (!isset($branches[$cat])) $branches[$cat]=array_merge([$cat],get_ancestors($cat,'category'));
            foreach ($branches[$cat] as $branch) $categories[$branch][$id]=true;
        }
        return compact('books','posts','categories');
    });
}

function filtered($catalogue,$cat) {
    if (!$cat) return [$catalogue['books'],$catalogue['posts']];
    $posts=array_intersect_key($catalogue['posts'],$catalogue['categories'][$cat] ?? []);
    $books=[];
    foreach ($posts as $related) $books+=$related;
    return [array_values(array_intersect($catalogue['books'],$books)),$posts];
}

function genres($books) {
    if (!$books) return [];
    $terms=wp_get_object_terms($books,'htt_book_genre',['fields'=>'all_with_object_id']);
    if (is_wp_error($terms)) return [];
    $genres=[];
    foreach ($terms as $term) {
        $genres[$term->term_id]['name']=$term->name;
        $genres[$term->term_id]['books'][$term->object_id]=true;
    }
    return $genres;
}

function others($author,$cat,$limit) {
    return cached(['others',$author,$cat,$limit],function() use ($author,$cat,$limit){
        global $wpdb;
        $specialty=(string)get_term_meta($author,'htt_author_specialty',true);
        $all=catalogue($author);
        $genres=implode(',',array_map('intval',array_keys(genres($all['books'])))) ?: '0';
        $cats=$cat?array_merge([$cat],get_term_children($cat,'category')):[0];
        $cats=implode(',',array_map('intval',$cats));
        // Rank by shared genre, specialty, category, then number of public books.
        $sql="SELECT a.term_id,COUNT(DISTINCT b.ID) AS total,
            MAX(g.object_id IS NOT NULL) AS same_genre,
            MAX(s.meta_value IS NOT NULL) AS same_field,
            MAX(c.book IS NOT NULL) AS same_category
            FROM $wpdb->term_taxonomy a
            JOIN $wpdb->term_relationships rel ON rel.term_taxonomy_id=a.term_taxonomy_id
            JOIN $wpdb->posts b ON b.ID=rel.object_id
            LEFT JOIN (SELECT DISTINCT r.object_id FROM $wpdb->term_relationships r
                JOIN $wpdb->term_taxonomy t ON t.term_taxonomy_id=r.term_taxonomy_id
                WHERE t.taxonomy='htt_book_genre' AND t.term_id IN ($genres)) g ON g.object_id=b.ID
            LEFT JOIN $wpdb->termmeta s ON s.term_id=a.term_id AND s.meta_key='htt_author_specialty'
                AND s.meta_value<>'' AND s.meta_value=%s
            LEFT JOIN (SELECT DISTINCT m.meta_value AS book FROM $wpdb->postmeta m
                JOIN $wpdb->posts p ON p.ID=m.post_id
                JOIN $wpdb->term_relationships r ON r.object_id=p.ID
                JOIN $wpdb->term_taxonomy t ON t.term_taxonomy_id=r.term_taxonomy_id
                WHERE m.meta_key='htt_book_id' AND p.post_type='post' AND p.post_status='publish'
                AND p.post_password='' AND t.taxonomy='category' AND t.term_id IN ($cats)) c ON c.book=b.ID
            WHERE b.post_type='htt_book' AND b.post_status='publish' AND b.post_password=''
              AND a.taxonomy='htt_book_author' AND a.term_id<>%d
            GROUP BY a.term_id ORDER BY same_genre DESC,same_field DESC,same_category DESC,total DESC,a.term_id ASC LIMIT %d";
        return $wpdb->get_results($wpdb->prepare($sql,$specialty,$author,$limit));
    });
}

function featured_comments($posts,$limit) {
    if (!$posts) return [];
    $ids=implode(',',array_map('intval',array_keys($posts)));
    return cached(['comments',$ids,$limit],function() use ($ids,$limit){
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT c.comment_ID ID FROM $wpdb->comments c
             WHERE c.comment_post_ID IN ($ids) AND c.comment_type IN ('','comment') AND c.comment_approved='1'
             ORDER BY EXISTS (SELECT 1 FROM $wpdb->commentmeta m WHERE m.comment_id=c.comment_ID AND m.meta_key='htt_star') DESC,
             c.comment_date_gmt DESC,c.comment_ID DESC LIMIT %d",$limit));
    });
}
