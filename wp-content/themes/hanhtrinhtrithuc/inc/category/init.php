<?php
namespace HTT\Category;
defined( 'ABSPATH' ) || exit;

const TYPES = [
    'hero'=>'Giới thiệu', 'posts'=>'Nội dung Review', 'books'=>'Sách Đã Review',
    'authors'=>'Tác giả', 'comments'=>'Bình Luận Nổi Bật', 'tags'=>'Tags Phổ Biến',
    'quotes'=>'Trích dẫn', 'newsletter'=>'Đăng ký nhận tin',
];

function normalize( $row ) {
    $type = $row['type'];
    $default = [ 'books'=>8, 'authors'=>18, 'tags'=>24 ];
    $defaults = [
        'enabled'=> $type !== 'newsletter', 'children'=>true, 'hideEmpty'=>true,
        'image'=>true, 'date'=>true, 'excerpt'=>true, 'reading'=>true, 'more'=>true,
        'filters'=>true, 'fallback'=>false,
    ];
    $result = [ 'type'=>$type ];
    foreach ( $defaults as $key=>$value ) {
        $result[$key] = (bool) ( $row[$key] ?? $value );
    }
    foreach ( [
        'limit'=>[1,60,$default[$type] ?? 6], 'columns'=>[1,6,$type==='books'?4:2],
        'mobile'=>[1,2,2], 'interval'=>[2,60,5], 'rows'=>[1,3,3],
    ] as $key=>$range ) {
        $result[$key] = min( $range[1], max( $range[0], intval( $row[$key] ?? $range[2] ) ) );
    }
    foreach ( ['title','subtitle','form','background','ids'] as $key ) {
        $result[$key] = sanitize_text_field( $row[$key] ?? ( $key==='title' && $type!=='hero' ? TYPES[$type] : '' ) );
    }
    $result['background'] = esc_url_raw( $result['background'] );
    $result['ids'] = implode( ',', wp_parse_id_list( $result['ids'] ) );
    $result['category'] = absint( $row['category'] ?? 0 );
    foreach ( ['layout'=>['grid','list','slider','marquee'], 'mode'=>['mixed','latest','featured'], 'order'=>['new','old','title']] as $key=>$options ) {
        $layouts = ['authors'=>'marquee','comments'=>'list'];
        $choice = $row[$key] ?? ( $key==='layout' ? ($layouts[$type] ?? 'grid') : '' );
        $result[$key] = in_array( $choice,$options,true ) ? $choice : $options[0];
    }
    return $result;
}

function defaults() {
    return array_map( function( $type ) { return normalize( compact('type') ); }, array_keys(TYPES) );
}

function layout( $id ) {
    foreach ( array_merge( [$id], get_ancestors($id,'category') ) as $term ) {
        $config = get_term_meta($term,'htt_layout',true);
        if ( ($config['mode'] ?? '') !== 'inherit' ) {
            if ( ($config['mode'] ?? '') !== 'custom' ) return [];
            return $config['sections'];
        }
    }
    return [];
}

function assets( $name ) {
    $url = get_stylesheet_directory_uri().'/inc/category/';
    foreach ( ['css','js'] as $ext ) {
        $file = "$name.$ext";
        $version = filemtime(__DIR__.'/'.$file);
        if ( $ext==='css' ) wp_enqueue_style('htt-'.$name,$url.$file,[],$version);
        else wp_enqueue_script('htt-'.$name,$url.$file,$name==='category-admin'?['jquery-ui-sortable']:[],$version,true);
    }
}

add_action('category_edit_form_fields', function( $term ) {
    $config = get_term_meta($term->term_id,'htt_layout',true);
    $children = get_categories(['child_of'=>$term->term_id,'hide_empty'=>false]);
    $data = [
        'types'=>TYPES, 'defaults'=>defaults(), 'children'=>wp_list_pluck($children,'name','term_id'),
        'config'=>$config ?: ['mode'=>'default','sections'=>defaults()],
    ];
    echo '<tr><th>Bố cục chuyên mục</th><td>';
    wp_nonce_field('htt_layout','htt_layout_nonce',false);
    echo '<div id="htt-builder" data-settings="'.esc_attr(wp_json_encode($data)).'"></div></td></tr>';
});

add_action('admin_enqueue_scripts', function() {
    $screen = get_current_screen();
    if ( $screen && $screen->base==='term' && $screen->taxonomy==='category' ) assets('category-admin');
});

add_action('edited_category', function( $id ) {
    if ( !isset($_POST['htt_layout_nonce'],$_POST['htt_layout']) || !current_user_can('edit_term',$id)
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['htt_layout_nonce'])),'htt_layout') ) return;
    $data = json_decode(wp_unslash($_POST['htt_layout']),true);
    if ( !in_array($data['mode'] ?? '',['default','custom','inherit'],true) || !is_array($data['sections'] ?? null) ) return;
    $sections = [];
    foreach ( $data['sections'] as $row ) {
        if ( !is_array($row) || !isset(TYPES[$row['type'] ?? '']) ) continue;
        if ( $row['type']==='newsletter' && !current_user_can('manage_options') ) {
            $saved = get_term_meta($id,'htt_layout',true);
            $allowed = array_column($saved['sections'] ?? [],'form');
            if ( !in_array($row['form'] ?? '',$allowed,true) ) $row['form']='';
        }
        $sections[] = normalize($row);
    }
    update_term_meta($id,'htt_layout',wp_slash(['mode'=>$data['mode'],'sections'=>$sections]));
});

require_once __DIR__.'/queries.php';
require_once __DIR__.'/render.php';
require_once __DIR__.'/../book/detail.php';
