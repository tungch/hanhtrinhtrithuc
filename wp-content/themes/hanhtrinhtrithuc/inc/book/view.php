<?php
namespace HTT\Book;
defined('ABSPATH') || exit;
?>
<div class="hc hb" data-book="<?php echo (int)$id; ?>" data-site="<?php echo esc_attr(home_url('/')); ?>">
<section class="hc-section hb-intro">
    <a class="hb-back" href="<?php echo esc_url($backUrl); ?>">← Quay lại <?php echo esc_html($backLabel); ?></a>
    <div class="hb-overview<?php echo $cover?' has-cover':''; ?>">
        <?php if ($cover) : ?><div class="hb-cover"><?php echo $cover; ?></div><?php endif; ?>
        <div class="hb-description">
            <?php if ($genre && !is_wp_error($genre)) : ?><div class="hb-genre"><?php echo wp_kses_post($genre); ?></div><?php endif; ?>
            <h1><?php echo esc_html($title); ?></h1>
            <?php if ($authors && !is_wp_error($authors)) : ?>
                <p class="hb-byline">Tác giả · <?php echo wp_kses_post($authors); ?></p>
            <?php endif; ?>
            <?php if ($settings['facts'] && $facts) : ?>
                <dl class="hb-facts">
                    <?php foreach ($facts as $label=>$value) : ?>
                        <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
            <?php if ($settings['intro']) : ?>
                <div class="hb-copy"><?php echo apply_filters('the_content',get_the_content(null,false,$id)); ?></div>
            <?php endif; ?>
            <?php if ($settings['facts'] && $isbn) : ?><small>ISBN · <?php echo esc_html($isbn); ?></small><?php endif; ?>
            <?php if ($settings['actions']) require __DIR__.'/actions.php'; ?>
        </div>
    </div>
</section>
<?php if ($settings['reviews'] && $items) : ?>
    <?php \HTT\ReviewAudio\book_list($id,$items,$origin); ?>
    <section id="htt-episodes" class="hc-section hc-posts hb-episodes" style="--cols:<?php echo (int)$settings['reviews_cols']; ?>;--mobile:<?php echo (int)$settings['reviews_mobile']; ?>">
        <header><h2><?php echo esc_html($settings['reviews_title']); ?></h2><span>Các bài viết về <?php echo esc_html($title); ?></span></header>
        <div class="hc-grid">
        <?php foreach ($items as $i=>$item) :
            $article=$item['post'];
            $text=wp_strip_all_tags(strip_shortcodes($article->post_content));
            $minutes=max(1,ceil(count(preg_split('/\s+/u',$text))/220));
            $label=$item['number']?'Tập '.$item['number']:'';
            if (!$label) {
                $categories=get_the_category($article->ID);
                $label=$categories[0]->name ?? 'Bài viết';
            }
            ?>
            <article>
                <a href="<?php echo esc_url(episode_url($article,$id,$origin)); ?>">
                    <?php echo get_the_post_thumbnail($article,'large',['class'=>'hc-photo']); ?>
                    <?php echo \HTT\ReviewAudio\badge($article); ?>
                    <small><?php echo esc_html($label); ?> · <time datetime="<?php echo esc_attr(get_the_date('Y-m-d',$article)); ?>"><?php echo esc_html(get_the_date('d/m/Y',$article)); ?></time><span> · <?php echo (int)$minutes; ?> phút đọc</span></small>
                    <h3><?php echo esc_html($item['title'] ?: get_the_title($article)); ?></h3>
                    <p><?php echo esc_html(wp_trim_words($article->post_excerpt ?: $text,40)); ?></p>
                </a>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
<?php if ($others) : ?>
    <section class="hc-section hc-books hb-related" style="--cols:<?php echo (int)$settings['related_cols']; ?>;--mobile:<?php echo (int)$settings['related_mobile']; ?>">
        <header><h2><?php echo esc_html($settings['related_title']); ?></h2>
        <?php if ($origin['args']) : ?><a href="<?php echo esc_url($origin['url']); ?>">Xem tất cả →</a><?php endif; ?></header>
        <div class="hc-grid">
            <?php foreach ($others as $book) echo \HTT\Category\book_card($book,add_query_arg($origin['args'],get_permalink($book))); ?>
        </div>
    </section>
<?php endif; ?>
</div>
