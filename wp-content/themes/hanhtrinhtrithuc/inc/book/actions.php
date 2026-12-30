<?php
namespace HTT\Book;
defined('ABSPATH') || exit;

$first=null;
$sample=0;
foreach ($items as $entry) {
    if (!$first || ($entry['number'] && (!$first['number'] || $entry['number']<$first['number'])) ||
        (!$entry['number'] && !$first['number'] && $entry['post']->post_date<$first['post']->post_date)) {
        $first=$entry;
    }
}
if ($settings['preview'] && function_exists('htt_book3d_enabled')) {
    foreach ($items as $entry) {
        if (htt_book3d_enabled($entry['post']->ID)) { $sample=$entry['post']->ID; break; }
    }
}
$audio=$settings['listen']?get_post_meta($id,'htt_audio',true):'';
$product_id=$settings['buy']?(int)get_post_meta($id,'htt_product',true):0;
$product=$product_id && function_exists('wc_get_product')?wc_get_product($product_id):null;
?>
<div class="hb-actions">
    <?php if ($first && $settings['read']) : ?>
        <a class="hb-primary" href="<?php echo esc_url(episode_url($first['post'],$id,$origin)); ?>">
            <?php echo $first['number']?'Đọc tập '.(int)$first['number']:($items && count($items)>1?'Đọc bài đầu tiên':'Đọc bài viết'); ?> →
        </a>
    <?php endif; ?>
    <?php if ($audio) : ?><a href="<?php echo esc_url($audio); ?>">Nghe sách</a><?php endif; ?>
    <?php if ($sample) : ?>
        <button type="button" data-preview="<?php echo esc_url(htt_book3d_iframe_url($sample)); ?>" aria-haspopup="dialog">Đọc thử bài viết 3D</button>
    <?php endif; ?>
    <?php if ($product && $product_id!==(int)get_option('htt_print_product_id') && $product->get_status()==='publish' && !post_password_required($product_id) && $product->is_purchasable() && $product->is_in_stock()) : ?>
        <?php if ($product->is_type('simple') && !$product->is_sold_individually()) : ?>
            <form action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">
                <button type="submit" name="add-to-cart" value="<?php echo $product_id; ?>">Thêm vào giỏ · <?php echo wp_kses_post($product->get_price_html()); ?></button>
            </form>
        <?php else : ?>
            <a href="<?php echo esc_url($product->get_permalink()); ?>">Mua sách · <?php echo wp_kses_post($product->get_price_html()); ?></a>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($settings['save']) : ?>
        <button type="button" data-save aria-pressed="false" hidden>Lưu sách</button>
        <button type="button" data-library hidden aria-haspopup="dialog">Sách đã lưu</button>
    <?php endif; ?>
    <?php if ($settings['share']) : ?>
        <button type="button" data-url="<?php echo esc_url(get_permalink($id)); ?>" hidden>Chia sẻ</button>
    <?php endif; ?>
</div>
<div class="hb-message" role="status"></div>
<?php if ($settings['save']) : ?>
    <dialog class="hb-dialog hb-library" aria-label="Sách đã lưu">
        <form method="dialog"><strong>Sách đã lưu trên trình duyệt này</strong><button>Đóng ×</button></form>
        <ul></ul>
    </dialog>
<?php endif; ?>
<?php if ($sample) : ?>
    <dialog class="hb-dialog" aria-label="Đọc thử bài viết 3D">
        <form method="dialog"><strong><?php echo esc_html(get_the_title($sample)); ?></strong><button>Đóng ×</button></form>
        <iframe title="Bản đọc thử bài viết" allowfullscreen></iframe>
    </dialog>
<?php endif; ?>
