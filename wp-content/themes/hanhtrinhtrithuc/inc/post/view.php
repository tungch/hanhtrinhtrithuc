<?php
namespace HTT\Article;
defined('ABSPATH') || exit;
?>
<article class="ha-page ha-cols-<?php echo (int)$columns; ?>" data-id="<?php echo (int)$id; ?>" data-site="<?php echo esc_url(home_url('/')); ?>" data-url="<?php echo esc_url(get_permalink($id)); ?>">
    <header class="ha-head">
        <?php if ($layout['back']) : ?><a class="ha-back" href="<?php echo esc_url($ctx['back']); ?>">← Quay lại <?php echo esc_html($ctx['label']); ?></a><?php endif; ?>
        <div class="ha-kicker">
            <?php if ($layout['category'] && $cat) : ?><a href="<?php echo esc_url(get_category_link($cat)); ?>"><?php echo esc_html(get_cat_name($cat)); ?></a><?php endif; ?>
            <?php if ($layout['episode'] && $ctx['episode']) : ?><span><?php echo esc_html($ctx['episode']); ?></span><?php endif; ?>
            <?php if ($layout['date']) : ?><time datetime="<?php echo esc_attr(get_the_date('c',$id)); ?>"><?php echo esc_html(get_the_date('d/m/Y',$id)); ?></time><?php endif; ?>
        </div>
        <h1><?php echo esc_html(get_the_title($article)); ?></h1>
        <?php if ($layout['excerpt'] && has_excerpt($article)) : ?><p><?php echo esc_html(wp_strip_all_tags(get_the_excerpt($article))); ?></p><?php endif; ?>
    </header>
    <div class="ha-tools" aria-label="Công cụ đọc">
        <div class="ha-primary">
            <button type="button" data-mode="full" aria-pressed="true">Đọc toàn bài</button>
            <?php if ($points) : ?><button type="button" data-mode="quick" aria-pressed="false" hidden>Đọc nhanh</button><?php endif; ?>
        </div>
        <div class="ha-extra">
            <?php if ($media) : ?><a href="<?php echo esc_url($media); ?>" target="_blank" rel="noopener">Nghe sách</a><?php endif; ?>
            <?php if ($preview) : ?><button type="button" data-3d="<?php echo esc_url($preview); ?>" hidden>Sách 3D</button><?php endif; ?>
            <?php if ($pdfUrl) : ?><a href="<?php echo esc_url($pdfUrl); ?>" download>Tải PDF</a><?php elseif ($pdf==='auto') : ?>
                <button type="button" hidden data-pdf="<?php echo esc_url($toolsUrl.'jspdf.umd.min.js'); ?>" data-config="<?php echo esc_attr(wp_json_encode(array_intersect_key($tools,array_flip(['images','cover','site','numbers']))+['name'=>get_bloginfo('name'),'slug'=>$article->post_name])); ?>">Tải PDF</button>
            <?php endif; ?>
            <?php if ($layout['save']) : ?>
                <button type="button" data-bookmark hidden>Lưu bài</button>
                <button type="button" data-saved hidden>Bài đã lưu</button>
            <?php endif; ?>
        </div>
        <button type="button" data-menu aria-expanded="false" hidden>Thêm ▾</button>
    </div>
    <div class="ha-status" role="status"></div>
    <?php \HTT\ReviewAudio\player('tools',$article,$ctx); ?>
    <?php if ($image) : ?><figure class="ha-hero ha-<?php echo esc_attr($layout['image']); ?>"><?php echo $image; ?></figure><?php endif; ?>
    <?php \HTT\ReviewAudio\player('image',$article,$ctx); ?>
    <div class="ha-body" id="ha-reading">
        <div class="ha-main">
            <?php \HTT\ReviewAudio\player('body',$article,$ctx); ?>
            <?php if ($layout['media'] && !$media) echo htt_youtube_button(); ?>
            <div class="ha-full wp-block-post-content is-layout-flow">
                <?php
                echo apply_filters('the_content',get_the_content(null,false,$article));
                wp_link_pages();
                ?>
            </div>
            <?php if ($points) : ?>
                <div class="ha-quick" hidden>
                    <small>Đọc nhanh · <?php echo esc_html($shortTime); ?></small>
                    <h2>Trích dẫn và điểm nhấn</h2>
                    <?php foreach ($points as $i=>$point) : ?>
                        <section>
                            <h3><?php echo esc_html(sprintf('%02d · %s',$i+1,$point['heading'] ?: 'Trích dẫn')); ?></h3>
                            <blockquote><?php echo nl2br(esc_html($point['quote'])); ?>
                            <?php if (!empty($point['source'])) : ?><cite><?php echo esc_html($point['source']); ?></cite><?php endif; ?></blockquote>
                            <?php if ($point['lesson']) : ?><p><?php echo nl2br(esc_html($point['lesson'])); ?></p><?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                    <button type="button" data-mode="full">Đọc toàn bộ nội dung ↑</button>
                </div>
            <?php endif; ?>
            <?php if ($layout['tags'] && get_the_tags($id)) : ?><div class="htt-tags"><?php echo get_the_tag_list('', ' ', '',$id); ?></div><?php endif; ?>
            <?php if ($layout['navigation']) echo links($id,$ctx); ?>
        </div>
        <?php if ($share) : ?><aside class="ha-share"><?php echo $share; ?></aside><?php endif; ?>
        <aside class="ha-side" aria-label="Thông tin bổ sung">
        <?php foreach ($layout['order'] as $key) :
            if (empty($layout[$key])) continue;
            if ($key==='info') : ?>
                <section class="ha-panel">
                    <h2>Thông tin bài viết</h2>
                    <dl>
                        <div><dt>Ngày đăng</dt><dd><?php echo esc_html(get_the_date('d/m/Y',$id)); ?></dd></div>
                        <?php if ($cat) : ?><div><dt>Chuyên mục</dt><dd><a href="<?php echo esc_url(get_category_link($cat)); ?>"><?php echo esc_html(get_cat_name($cat)); ?></a></dd></div><?php endif; ?>
                        <div><dt>Thời gian đọc</dt><dd data-full="<?php echo esc_attr($minutes); ?>" data-quick="<?php echo esc_attr($shortTime); ?>"><?php echo esc_html($minutes); ?></dd></div>
                        <?php if ($ctx['episode']) : ?><div><dt>Trong sách</dt><dd><?php echo esc_html($ctx['episode']); ?></dd></div><?php endif; ?>
                    </dl>
                </section>
            <?php elseif ($key==='toc') : ?>
                <details class="ha-panel ha-toc" hidden><summary>Mục lục bài viết</summary><nav aria-label="Mục lục"></nav></details>
            <?php elseif ($key==='books' && $ctx['books']) : ?>
                <section class="ha-panel ha-books">
                    <h2>Sách liên quan</h2>
                    <?php foreach ($ctx['books'] as $book) :
                        $bookUrl=add_query_arg(array_intersect_key($ctx['args'],array_flip(['htt_from','htt_shelf'])),get_permalink($book));
                        $names=get_the_term_list($book->ID,'htt_book_author','',', ');
                        ?>
                        <div><a href="<?php echo esc_url($bookUrl); ?>"><?php echo get_the_post_thumbnail($book,'medium'); ?><strong><?php echo esc_html(get_the_title($book)); ?></strong></a>
                        <?php if ($names && !is_wp_error($names)) : ?><small><?php echo wp_kses_post($names); ?></small><?php endif; ?>
                        <a href="<?php echo esc_url($bookUrl.'#htt-episodes'); ?>">Danh sách tập →</a></div>
                    <?php endforeach; ?>
                </section>
            <?php elseif ($key==='authors' && $ctx['authors']) : ?>
                <section class="ha-panel">
                    <h2>Tác giả sách</h2>
                    <?php foreach ($ctx['authors'] as $term) :
                        $avatar=\HTT\Library\author_avatar_url($term->term_id);
                        $intro=get_term_meta($term->term_id,'htt_author_excerpt',true) ?: wp_trim_words($term->description,35);
                        $authorUrl=add_query_arg(['htt_source_post'=>$id,'htt_origin'=>$cat,'htt_source_book'=>$ctx['args']['htt_reading'] ?? 0],get_term_link($term));
                        ?>
                        <div class="ha-bio"><a href="<?php echo esc_url($authorUrl); ?>">
                            <?php if ($avatar) : ?><img src="<?php echo esc_url($avatar); ?>" loading="lazy" alt=""><?php endif; ?>
                            <?php echo esc_html($term->name); ?> →</a>
                            <?php if ($intro) : ?><p><?php echo esc_html($intro); ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php elseif ($key==='writer' && $bio) : ?>
                <section class="ha-panel"><h2>Người viết bài</h2><div class="ha-bio">
                    <a href="<?php echo esc_url(get_author_posts_url($bio->ID)); ?>"><?php echo get_avatar($bio->ID,44).esc_html($bio->display_name); ?> →</a>
                    <p><?php echo esc_html($bio->description); ?></p>
                </div></section>
            <?php endif; ?>
        <?php endforeach; ?>
        </aside>
    </div>
    <dialog class="ha-dialog"><form method="dialog"><strong></strong><button>Đóng ×</button></form><div></div></dialog>
</article>
<?php if ($layout['print']) echo htt_print_button(); ?>
