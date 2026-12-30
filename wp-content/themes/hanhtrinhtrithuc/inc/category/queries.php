<?php
namespace HTT\Category;
defined('ABSPATH') || exit;

// Invalidate aggregates even when only a relationship or a moderation flag changes.
function changed() {
    update_option('htt_category_generation',wp_generate_uuid4(),false);
}
foreach ( ['clean_post_cache','clean_term_cache','clean_comment_cache','set_object_terms','deleted_term_relationships'] as $hook ) {
    add_action($hook,__NAMESPACE__.'\changed');
}
foreach ( ['added','updated','deleted'] as $op ) {
    foreach ( ['post','comment'] as $kind ) {
        add_action($op.'_'.$kind.'_meta',function($mid,$id,$key){
            if (in_array($key,['htt_book_id','htt_star'],true)) changed();
        },10,3);
    }
}

function scope($id,$row) {
    $sub = (int)$row['category'];
    if ( $sub && term_is_ancestor_of($id,$sub,'category') ) $id=$sub;
    $ids = [$id];
    if ( $row['children'] ) $ids = array_merge($ids,get_term_children($id,'category'));
    return array_map('intval',$ids);
}

function articles($ids,$row,$page=1,$tag=0) {
    $args = [
        'post_type'=>'post','post_status'=>'publish','has_password'=>false,'ignore_sticky_posts'=>true,
        'posts_per_page'=>$row['limit'],'paged'=>$page,
        'tax_query'=>[['taxonomy'=>'category','terms'=>$ids,'include_children'=>false]],
        'orderby'=>[$row['order']==='title'?'title':'date'=>$row['order']==='new'?'DESC':'ASC','ID'=>'DESC'],
    ];
    if ( $tag ) $args['tax_query'][]=['taxonomy'=>'post_tag','terms'=>[$tag]];
    if ( !empty($row['ids']) ) {
        $args['post__in']=wp_parse_id_list($row['ids']);
        $args['orderby']='post__in';
    }
    return new \WP_Query($args);
}

// Build the category set in SQL so large archives do not materialize all post IDs in PHP.
function aggregate($ids,$row) {
    global $wpdb;
    $type = $row['type'];
    $limit = (int)$row['limit'];
    $key = 'htt_cat_'.md5(serialize([$ids,$type,$limit,$row['mode']]));
    $generation = get_option('htt_category_generation','0');
    $cache = get_transient($key);
    if ( $cache && $cache['version']===$generation ) return $cache['items'];
    $terms = implode(',',array_map('intval',$ids));
    $posts = "SELECT DISTINCT p.ID FROM $wpdb->posts p
        JOIN $wpdb->term_relationships r ON r.object_id=p.ID
        JOIN $wpdb->term_taxonomy ct ON ct.term_taxonomy_id=r.term_taxonomy_id
        WHERE ct.taxonomy='category' AND ct.term_id IN ($terms)
        AND p.post_type='post' AND p.post_status='publish' AND p.post_password=''";
    $books = "SELECT b.ID, MAX(p.post_date) recent FROM $wpdb->posts b
        JOIN $wpdb->postmeta m ON m.meta_key='htt_book_id' AND m.meta_value=b.ID
        JOIN $wpdb->posts p ON p.ID=m.post_id
        WHERE b.post_type='htt_book' AND b.post_status='publish' AND b.post_password=''
        AND p.ID IN ($posts) GROUP BY b.ID";
    if ( $type==='books' ) {
        $sql = "$books ORDER BY recent DESC,b.ID DESC";
    } elseif ( $type==='comments' ) {
        $condition = $row['mode']==='featured' ? 'AND s.meta_id IS NOT NULL' : '';
        $priority = $row['mode']==='mixed' ? 'starred DESC,' : '';
        $sql = "SELECT DISTINCT c.comment_ID ID,c.comment_date_gmt, (s.meta_id IS NOT NULL) starred
            FROM $wpdb->comments c LEFT JOIN $wpdb->commentmeta s ON s.comment_id=c.comment_ID AND s.meta_key='htt_star'
            WHERE c.comment_post_ID IN ($posts) AND c.comment_approved='1' AND c.comment_type IN ('','comment')
            $condition ORDER BY $priority c.comment_date_gmt DESC,ID DESC";
    } else {
        $taxonomy = $type==='tags'?'post_tag':'htt_book_author';
        $objects = $type==='tags' ? $posts : "SELECT ID FROM ($books) library";
        $sql = "SELECT t.term_id ID,COUNT(DISTINCT r.object_id) total FROM $wpdb->term_taxonomy t
            JOIN $wpdb->term_relationships r ON r.term_taxonomy_id=t.term_taxonomy_id
            WHERE t.taxonomy='$taxonomy' AND r.object_id IN ($objects)
            GROUP BY t.term_id ORDER BY total DESC, ID ASC";
    }
    $items = $wpdb->get_results("$sql LIMIT $limit");
    if ( $wpdb->last_error ) return [];
    set_transient($key,['version'=>$generation,'items'=>$items],HOUR_IN_SECONDS);
    return $items;
}
